<?php

namespace App\Http\Controllers;

use App\Models\DocumentRequest;
use App\Services\ResidentService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentRequestController extends Controller
{
    public function __construct(protected ResidentService $residentService) {}

    /**
     * Verify admin session and ensure the logged-in official is not a BHW.
     */
    private function authorizeDocumentAccess()
    {
        if (! session('is_admin')) {
            abort(redirect()->route('admin.login'));
        }

        $currentUser = DB::table('system_user')
            ->where('User_ID', session('admin_user_id'))
            ->first();

        $role = strtolower(trim((string) ($currentUser->Role ?? session('admin_role', ''))));

        if (in_array($role, ['bhw', 'barangay health worker'], true)) {
            abort(403, 'Access denied: Barangay Health Workers are not authorized to manage, approve, or print document requests.');
        }

        return $currentUser;
    }

    public function approveDocumentRequest(Request $request)
    {
        $this->authorizeDocumentAccess();

        $payload = $request->validate([
            'request_id' => ['required', 'integer'],
        ]);

        $updated = $this->residentService->approveDocumentRequest((int) $payload['request_id']);

        if (! $updated) {
            return redirect()->route('admin.dashboard', ['tab' => 'requests'])
                ->withErrors(['document_request' => 'The selected request could not be approved.']);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'requests'])
            ->with('status', 'Document request approved successfully.');
    }

    public function updateDocumentStatus(Request $request)
    {
        $currentUser = $this->authorizeDocumentAccess();

        $validated = $request->validate([
            'request_id' => ['required', 'integer'],
            'status'     => ['required', 'string', 'in:Pending,For Pick Up,Not Approved,Released'],
        ]);

        $updateData = ['Status' => $validated['status']];

        if ($currentUser && in_array($validated['status'], ['For Pick Up', 'Released', 'Not Approved'], true)) {
            $updateData['Processed_By'] = $currentUser->User_ID;
        }

        DocumentRequest::query()
            ->whereKey($validated['request_id'])
            ->update($updateData);

        return redirect()->route('admin.dashboard', ['tab' => 'requests'])
            ->with('status', 'Document request status updated to ' . $validated['status'] . '.');
    }

    public function printDocument(int $request_id)
    {
        $currentUser = $this->authorizeDocumentAccess();

        $document = DB::table('document_request')
            ->leftJoin('resident', 'document_request.Resident_ID', '=', 'resident.Resident_ID')
            ->leftJoin('household', 'resident.Household_Index', '=', 'household.Household_Index')
            ->where('document_request.Request_ID', $request_id)
            ->select([
                'document_request.*',
                'resident.First_Name',
                'resident.Middle_Name',
                'resident.Last_Name',
                'resident.Civil_Status',
                'resident.Contact_Number',
                'household.Zone_Purok',
                DB::raw("TRIM(CONCAT(COALESCE(resident.First_Name, ''), ' ', COALESCE(resident.Middle_Name, ''), ' ', COALESCE(resident.Last_Name, ''))) as resident_name"),
            ])
            ->first();

        abort_if(! $document, 404, 'Document request record not found.');

        if (empty($document->QR_Hash)) {
            $qrHash = hash('sha256', $document->Request_ID . '-' . $document->Resident_ID . '-' . Str::random(16));

            DB::table('document_request')
                ->where('Request_ID', $document->Request_ID)
                ->update(['QR_Hash' => $qrHash]);

            $document->QR_Hash = $qrHash;
        }

        $verifyUrl = rtrim(config('app.url'), '/') . '/verify/document/' . $document->QR_Hash;

        $staffName = $currentUser->Full_Name ?? session('admin_username') ?? 'Francis Julius G. Castuera';
        $staffRole = ucfirst($currentUser->Role ?? 'Staff-in-Charge');

        $captainUser = DB::table('system_user')
            ->whereIn('Role', ['Punong Barangay'])
            ->orWhere('Username', 'kap')
            ->orWhere('User_ID', 3)
            ->first();

        $captainName = $captainUser->Full_Name ?? 'Prince Marvin E. Azul';

        return view('dashboards.document_print', [
            'document'    => $document,
            'staffName'   => $staffName,
            'staffRole'   => $staffRole,
            'captainName' => $captainName,
            'verifyUrl'   => $verifyUrl,
        ]);
    }

    public function verifyPublicDocument(string $hash)
    {
        $document = DB::table('document_request')
            ->leftJoin('resident', 'document_request.Resident_ID', '=', 'resident.Resident_ID')
            ->leftJoin('household', 'resident.Household_Index', '=', 'household.Household_Index')
            ->where('document_request.QR_Hash', $hash)
            ->select([
                'document_request.*',
                'resident.First_Name',
                'resident.Middle_Name',
                'resident.Last_Name',
                'resident.Civil_Status',
                'household.Zone_Purok',
                DB::raw("TRIM(CONCAT(COALESCE(resident.First_Name, ''), ' ', COALESCE(resident.Middle_Name, ''), ' ', COALESCE(resident.Last_Name, ''))) as resident_name"),
            ])
            ->first();

        if (! $document) {
            return view('public.document_verification', [
                'isValid' => false,
                'message' => 'Invalid or counterfeit document. This QR code is not registered in the Barangay Bagumbayan database.',
            ]);
        }

        $captain = DB::table('system_user')
            ->whereIn('Role', ['Punong Barangay'])
            ->orWhere('Username', 'kap')
            ->orWhere('User_ID', 3)
            ->first();

        return view('public.document_verification', [
            'isValid'     => true,
            'document'    => $document,
            'captainName' => $captain->Full_Name ?? 'Prince Marvin E. Azul',
        ]);
    }

    /**
     * Public Document Request Status Lookup by Request ID (e.g. 22, DOC-022, or #DOC-022).
     */
    public function trackDocumentStatus(Request $request)
    {
        try {
            $rawInput = trim((string) $request->input('request_id', ''));
            $numericId = (int) preg_replace('/[^0-9]/', '', $rawInput);

            if ($numericId <= 0) {
                return response()->json([
                    'found'   => false,
                    'message' => 'Please enter a valid Request ID (e.g., DOC-001 or 1).',
                ], 422);
            }

            $record = DB::table('document_request')
                ->leftJoin('resident', 'document_request.Resident_ID', '=', 'resident.Resident_ID')
                ->where('document_request.Request_ID', $numericId)
                ->select([
                    'document_request.*',
                    'resident.First_Name',
                    'resident.Last_Name',
                ])
                ->first();

            if (! $record) {
                return response()->json([
                    'found'   => false,
                    'message' => 'No document request found matching #DOC-' . str_pad((string) $numericId, 3, '0', STR_PAD_LEFT) . '.',
                ], 404);
            }

            $maskedName = trim(($record->First_Name ?? 'Resident') . ' ' . substr((string) ($record->Last_Name ?? ''), 0, 1) . '.');

            $rawStatus = $record->Status ?? 'Pending';
            $displayStatus = $rawStatus === 'Not Approved' ? 'Declined' : $rawStatus;

            $statusDescriptions = [
                'Pending'     => 'Your request has been received and is currently under review by barangay staff.',
                'For Pick Up' => 'Your document is approved and ready for pick up at the Barangay Bagumbayan Hall. Please bring a valid ID and your Request ID.',
                'Released'    => 'This document has already been claimed and released.',
                'Declined'    => 'Your request was declined. Please visit the Barangay Hall or submit a new request with complete details.',
            ];

            $rawDate = $record->Date_Requested ?? $record->Request_Date ?? $record->created_at ?? null;
            $docType = $record->Document_Type ?? $record->document_name ?? 'Barangay Document';

            $formattedDate = 'N/A';
            if ($rawDate) {
                try {
                    $formattedDate = Carbon::parse($rawDate)->format('M d, Y h:i A');
                } catch (\Throwable $dateErr) {
                    $formattedDate = (string) $rawDate;
                }
            }

            return response()->json([
                'found'         => true,
                'formatted_id'  => '#DOC-' . str_pad((string) $record->Request_ID, 3, '0', STR_PAD_LEFT),
                'resident_name' => $maskedName,
                'document_type' => $docType,
                'purpose'       => $record->Purpose ?? $record->purpose ?? 'General Use',
                'date_filed'    => $formattedDate,
                'status'        => $displayStatus,
                'description'   => $statusDescriptions[$displayStatus] ?? 'Status updated.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'found'   => false,
                'message' => 'Lookup error: ' . $e->getMessage(),
            ], 500);
        }
    }
}
