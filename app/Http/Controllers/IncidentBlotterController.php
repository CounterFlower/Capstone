<?php

namespace App\Http\Controllers;

use App\Services\ResidentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class IncidentBlotterController extends Controller
{
    public function __construct(protected ResidentService $residentService) {}

    /**
     * Verify admin session and ensure the logged-in official is not a BHW.
     */
    private function authorizeBlotterAccess()
    {
        if (! session('is_admin')) {
            abort(redirect()->route('admin.login'));
        }

        $currentUser = DB::table('system_user')
            ->where('User_ID', session('admin_user_id'))
            ->first();

        $role = strtolower(trim((string) ($currentUser->Role ?? session('admin_role', ''))));

        if (in_array($role, ['bhw', 'barangay health worker'], true)) {
            abort(403, 'Access denied: Barangay Health Workers are not authorized to access or modify incident blotter records.');
        }

        return $currentUser;
    }

    /**
     * Verify that the current user is the Punong Barangay (Super Admin).
     */
    protected function authorizeSuperAdmin()
    {
        if (! session('is_admin')) {
            abort(403, 'Unauthorized.');
        }

        $currentUser = DB::table('system_user')
            ->where('User_ID', session('admin_user_id'))
            ->first();

        $role = strtolower(trim((string) ($currentUser->Role ?? session('admin_role', ''))));
        $username = strtolower(trim((string) ($currentUser->Username ?? session('admin_username', ''))));

        $isSuperAdmin = in_array($role, ['super admin', 'superadmin', 'punong barangay', 'captain', 'barangay captain'], true)
            || $username === 'kap'
            || (int) session('admin_user_id') === 3;

        if (! $isSuperAdmin) {
            abort(403, 'Access denied: Only the Punong Barangay (Super Admin) can configure severity levels.');
        }

        return $currentUser;
    }

    public function reviewIncident(int $incident_id)
    {
        $this->authorizeBlotterAccess();

        $incident = DB::table('incident_blotter')
            ->leftJoin('incident_types', 'incident_blotter.Category_Id', '=', 'incident_types.Category_Id')
            ->leftJoin('resident as complainant', 'incident_blotter.Complainant_Id', '=', 'complainant.Resident_ID')
            ->leftJoin('resident as respondent', 'incident_blotter.Respondent_Id', '=', 'respondent.Resident_ID')
            ->leftJoin('guest', 'incident_blotter.Guest_Id', '=', 'guest.Guest_Id')
            ->where('incident_blotter.Incident_ID', $incident_id)
            ->select([
                'incident_blotter.*',
                'incident_types.Category as category_name',
                DB::raw("TRIM(CONCAT(COALESCE(complainant.First_Name, ''), ' ', COALESCE(complainant.Middle_Name, ''), ' ', COALESCE(complainant.Last_Name, ''))) as complainant_name"),
                DB::raw("TRIM(CONCAT(COALESCE(respondent.First_Name, ''), ' ', COALESCE(respondent.Middle_Name, ''), ' ', COALESCE(respondent.Last_Name, ''))) as respondent_name"),
                DB::raw("TRIM(CONCAT(COALESCE(guest.First_Name, ''), ' ', COALESCE(guest.Middle_Name, ''), ' ', COALESCE(guest.Last_Name, ''))) as guest_name"),
            ])
            ->first();

        abort_if(! $incident, 404, 'Incident case record not found.');

        return view('dashboards.incident_review', [
            'incident' => $incident,
        ]);
    }

    public function printIncident(int $incident_id)
    {
        $this->authorizeBlotterAccess();

        $incident = DB::table('incident_blotter')
            ->leftJoin('incident_types', 'incident_blotter.Category_Id', '=', 'incident_types.Category_Id')
            ->leftJoin('resident as complainant', 'incident_blotter.Complainant_Id', '=', 'complainant.Resident_ID')
            ->leftJoin('resident as respondent', 'incident_blotter.Respondent_Id', '=', 'respondent.Resident_ID')
            ->leftJoin('guest', 'incident_blotter.Guest_Id', '=', 'guest.Guest_Id')
            ->where('incident_blotter.Incident_ID', $incident_id)
            ->select([
                'incident_blotter.*',
                'incident_types.Category as category_name',
                DB::raw("TRIM(CONCAT(COALESCE(complainant.First_Name, ''), ' ', COALESCE(complainant.Middle_Name, ''), ' ', COALESCE(complainant.Last_Name, ''))) as complainant_name"),
                DB::raw("TRIM(CONCAT(COALESCE(respondent.First_Name, ''), ' ', COALESCE(respondent.Middle_Name, ''), ' ', COALESCE(respondent.Last_Name, ''))) as respondent_name"),
                DB::raw("TRIM(CONCAT(COALESCE(guest.First_Name, ''), ' ', COALESCE(guest.Middle_Name, ''), ' ', COALESCE(guest.Last_Name, ''))) as guest_name"),
            ])
            ->first();

        abort_if(! $incident, 404, 'Incident case record not found.');

        return view('dashboards.incident_print', [
            'incident' => $incident,
        ]);
    }

    public function updateIncidentStatus(Request $request, int $incident_id)
    {
        $currentUser = $this->authorizeBlotterAccess();

        $payload = $request->validate([
            'status' => ['required', 'string', 'in:Pending,Active,Resolved,Escalated'],
        ]);

        $this->residentService->reviewIncident(
            (int) $incident_id,
            $payload['status'],
            (int) ($currentUser->User_ID ?? session('admin_user_id') ?? 1)
        );

        return redirect()->route('admin.dashboard', ['tab' => 'cases'])
            ->with('status', 'Case status updated successfully to ' . $payload['status'] . '.');
    }

    /**
     * Add a new custom preset severity level (e.g., Minor, Critical, Emergency).
     */
    public function storeSeverityPreset(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:50'],
            'rank_order'  => ['required', 'integer', 'min:1', 'max:10'],
            'color_theme' => ['required', 'string', 'in:red,orange,yellow,green,blue,slate'],
        ]);

        try {
            if (! Schema::hasTable('incident_severity_presets')) {
                DB::statement("CREATE TABLE incident_severity_presets (
                    Severity_ID BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    Name VARCHAR(50) NOT NULL UNIQUE,
                    Rank_Order TINYINT UNSIGNED NOT NULL DEFAULT 2,
                    Color_Theme VARCHAR(20) NOT NULL DEFAULT 'yellow',
                    created_at TIMESTAMP NULL,
                    updated_at TIMESTAMP NULL
                )");
            }

            DB::table('incident_severity_presets')->updateOrInsert(
                ['Name' => trim($validated['name'])],
                [
                    'Rank_Order'  => (int) $validated['rank_order'],
                    'Color_Theme' => $validated['color_theme'],
                    'updated_at'  => now(),
                    'created_at'  => now(),
                ]
            );

            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->with('status', 'Preset severity "' . trim($validated['name']) . '" saved (Rank ' . $validated['rank_order'] . ').');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->withErrors(['severity_config' => 'Failed to save preset severity: ' . $e->getMessage()]);
        }
    }

    /**
     * Modify an existing preset severity's rank order or badge color.
     */
    public function updateSeverityPreset(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'severity_id' => ['required', 'integer'],
            'name'        => ['required', 'string', 'max:50'],
            'rank_order'  => ['required', 'integer', 'min:1', 'max:10'],
            'color_theme' => ['required', 'string', 'in:red,orange,yellow,green,blue,slate'],
        ]);

        try {
            $existing = DB::table('incident_severity_presets')
                ->where('Severity_ID', (int) $validated['severity_id'])
                ->first();

            DB::table('incident_severity_presets')
                ->where('Severity_ID', (int) $validated['severity_id'])
                ->update([
                    'Name'        => trim($validated['name']),
                    'Rank_Order'  => (int) $validated['rank_order'],
                    'Color_Theme' => $validated['color_theme'],
                    'updated_at'  => now(),
                ]);

            if ($existing && $existing->Name !== trim($validated['name'])) {
                if (Schema::hasColumn('incident_blotter', 'Severity')) {
                    DB::table('incident_blotter')
                        ->where('Severity', $existing->Name)
                        ->update(['Severity' => trim($validated['name'])]);
                }
                if (Schema::hasTable('incident_types') && Schema::hasColumn('incident_types', 'Default_Severity')) {
                    DB::table('incident_types')
                        ->where('Default_Severity', $existing->Name)
                        ->update(['Default_Severity' => trim($validated['name'])]);
                }
            }

            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->with('status', 'Updated preset severity "' . trim($validated['name']) . '".');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->withErrors(['severity_config' => 'Failed to update preset severity: ' . $e->getMessage()]);
        }
    }

    /**
     * Assign a default preset severity to a pre-defined incident category.
     */
    public function updateCategoryDefaultSeverity(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'category_id'      => ['required', 'integer'],
            'default_severity' => ['required', 'string', 'max:50'],
        ]);

        try {
            if (! Schema::hasColumn('incident_types', 'Default_Severity')) {
                DB::statement("ALTER TABLE incident_types ADD COLUMN Default_Severity VARCHAR(50) NOT NULL DEFAULT 'Medium'");
            }

            $pkCol = Schema::hasColumn('incident_types', 'Category_Id') ? 'Category_Id' : 'Category_ID';

            DB::table('incident_types')
                ->where($pkCol, (int) $validated['category_id'])
                ->update(['Default_Severity' => $validated['default_severity']]);

            if (Schema::hasColumn('incident_blotter', 'Category_Id') && Schema::hasColumn('incident_blotter', 'Severity')) {
                DB::table('incident_blotter')
                    ->where('Category_Id', (int) $validated['category_id'])
                    ->whereIn('Resolution_Status', ['Pending', 'Active'])
                    ->update(['Severity' => $validated['default_severity']]);
            }

            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->with('status', 'Updated incident type default severity to "' . $validated['default_severity'] . '".');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->withErrors(['severity_config' => 'Failed to update incident category severity: ' . $e->getMessage()]);
        }
    }

    /**
     * Allow Super Admin to override the severity of an individual blotter case.
     */
    public function updateSeverity(Request $request)
    {
        $currentUser = $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'incident_id' => ['required', 'integer'],
            'severity'    => ['required', 'string', 'max:50'],
        ]);

        try {
            if (! Schema::hasColumn('incident_blotter', 'Severity')) {
                DB::statement("ALTER TABLE incident_blotter ADD COLUMN Severity VARCHAR(50) NOT NULL DEFAULT 'Medium'");
            }

            $updateData = ['Severity' => $validated['severity']];

            if (Schema::hasColumn('incident_blotter', 'Handled_By')) {
                $updateData['Handled_By'] = $currentUser->User_ID ?? session('admin_user_id');
            }

            DB::table('incident_blotter')
                ->where('Incident_ID', (int) $validated['incident_id'])
                ->update($updateData);

            return redirect()->route('admin.dashboard', ['tab' => 'cases'])
                ->with('status', 'Incident #' . $validated['incident_id'] . ' severity updated to ' . $validated['severity'] . '.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard', ['tab' => 'cases'])
                ->withErrors(['incident' => 'Could not update severity: ' . $e->getMessage()]);
        }
    }
    /**
     * Add a new pre-defined incident category with an assigned default severity.
     */
    public function storeIncidentCategory(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'category'         => ['required', 'string', 'max:100'],
            'default_severity' => ['required', 'string', 'max:50'],
        ]);

        try {
            if (! Schema::hasTable('incident_types')) {
                return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                    ->withErrors(['severity_config' => 'The incident_types table does not exist.']);
            }

            if (! Schema::hasColumn('incident_types', 'Default_Severity')) {
                DB::statement("ALTER TABLE incident_types ADD COLUMN Default_Severity VARCHAR(50) NOT NULL DEFAULT 'Medium'");
            }

            $categoryName = trim($validated['category']);

            $exists = DB::table('incident_types')
                ->whereRaw('LOWER(Category) = ?', [strtolower($categoryName)])
                ->exists();

            if ($exists) {
                return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                    ->withErrors(['severity_config' => 'Incident type "' . $categoryName . '" already exists.']);
            }

            DB::table('incident_types')->insert([
                'Category'         => $categoryName,
                'Default_Severity' => $validated['default_severity'],
            ]);

            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->with('status', 'Added pre-defined incident type "' . $categoryName . '" (' . $validated['default_severity'] . ').');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->withErrors(['severity_config' => 'Failed to add incident type: ' . $e->getMessage()]);
        }
    }

    /**
     * Edit a pre-defined incident category's name and default preset severity.
     */
    public function updateCategoryDefaultSeverity(Request $request)
    {
        $this->authorizeSuperAdmin();

        $validated = $request->validate([
            'category_id'      => ['required', 'integer'],
            'category'         => ['required', 'string', 'max:100'],
            'default_severity' => ['required', 'string', 'max:50'],
        ]);

        try {
            if (! Schema::hasColumn('incident_types', 'Default_Severity')) {
                DB::statement("ALTER TABLE incident_types ADD COLUMN Default_Severity VARCHAR(50) NOT NULL DEFAULT 'Medium'");
            }

            $pkCol = Schema::hasColumn('incident_types', 'Category_Id') ? 'Category_Id' : 'Category_ID';
            $categoryName = trim($validated['category']);

            DB::table('incident_types')
                ->where($pkCol, (int) $validated['category_id'])
                ->update([
                    'Category'         => $categoryName,
                    'Default_Severity' => $validated['default_severity'],
                ]);

            if (Schema::hasColumn('incident_blotter', 'Category_Id') && Schema::hasColumn('incident_blotter', 'Severity')) {
                DB::table('incident_blotter')
                    ->where('Category_Id', (int) $validated['category_id'])
                    ->whereIn('Resolution_Status', ['Pending', 'Active'])
                    ->update(['Severity' => $validated['default_severity']]);
            }

            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->with('status', 'Updated "' . $categoryName . '" (Default Severity: ' . $validated['default_severity'] . ').');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->withErrors(['severity_config' => 'Failed to update incident category: ' . $e->getMessage()]);
        }
    }

    /**
     * Delete a pre-defined incident category if it is not referenced by existing blotter cases.
     */
    public function destroyIncidentCategory(int $category_id)
    {
        $this->authorizeSuperAdmin();

        try {
            $inUseCount = Schema::hasColumn('incident_blotter', 'Category_Id')
                ? DB::table('incident_blotter')->where('Category_Id', $category_id)->count()
                : 0;

            if ($inUseCount > 0) {
                return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                    ->withErrors(['severity_config' => "Cannot delete this incident type because it is currently used by {$inUseCount} blotter record(s)."]);
            }

            $pkCol = Schema::hasColumn('incident_types', 'Category_Id') ? 'Category_Id' : 'Category_ID';

            DB::table('incident_types')
                ->where($pkCol, $category_id)
                ->delete();

            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->with('status', 'Pre-defined incident type deleted.');
        } catch (\Throwable $e) {
            return redirect()->route('admin.dashboard', ['tab' => 'accounts'])
                ->withErrors(['severity_config' => 'Failed to delete incident type: ' . $e->getMessage()]);
        }
    }
}
