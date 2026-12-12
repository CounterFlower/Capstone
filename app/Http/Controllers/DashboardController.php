<?php

namespace App\Http\Controllers;

use App\Repositories\ResidentRepository;
use App\Services\PrototypeEventService;
use App\Services\ResidentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function __construct(
        protected PrototypeEventService $prototypeEventService,
        protected ResidentService $residentService,
        protected ResidentRepository $residentRepository
    ) {}

    public function dashboard(Request $request)
    {
        if (! session('is_admin')) {
            return redirect()->route('admin.login');
        }

        $lastActivity = session('admin_last_activity');
        $timeoutSeconds = 120;

        if ($lastActivity && (time() - $lastActivity > $timeoutSeconds)) {
            $request->session()->forget([
                'is_admin',
                'admin_user_id',
                'admin_username',
                'admin_full_name',
                'admin_role',
                'admin_last_activity',
            ]);

            return redirect()->route('admin.login')
                ->with('status', 'You have been logged out due to 2 minutes of inactivity.');
        }

        session(['admin_last_activity' => time()]);

        // Verify current user & resolve RBAC role flags
        $currentUser = DB::table('system_user')
            ->where('User_ID', session('admin_user_id'))
            ->first();

        $currentRole = strtolower(trim((string) ($currentUser->Role ?? session('admin_role', ''))));

        $isSuperAdmin = in_array($currentRole, ['super admin', 'superadmin', 'punong barangay'], true);
        $isBhw        = in_array($currentRole, ['bhw', 'barangay health worker'], true);
        $isStaff      = ! $isSuperAdmin && ! $isBhw; // Barangay Secretary / Staff / legacy admin

        // Define allowed tabs per role
        if ($isSuperAdmin) {
            $allowedTabs = ['overview', 'cases', 'residents', 'requests', 'documents', 'events', 'events-attendees', 'accounts'];
        } elseif ($isStaff) {
            $allowedTabs = ['overview', 'cases', 'residents', 'requests', 'documents', 'events', 'events-attendees'];
        } else {
            // BHW: Overview, Resident Profiles, and Event Sign-Ups only
            $allowedTabs = ['overview', 'residents', 'events', 'events-attendees'];
        }

        // Load all official accounts only if the logged-in user is Super Admin
        $officialAccounts = $isSuperAdmin
            ? DB::table('system_user')->orderBy('User_ID', 'asc')->get()
            : collect();

        $dashboardData = $this->residentService->getDashboardData();

        // Load Super Admin severity presets (ordered from highest rank to lowest)
        if (Schema::hasTable('incident_severity_presets')) {
            $severityPresets = DB::table('incident_severity_presets')
                ->orderBy('Rank_Order', 'desc')
                ->orderBy('Name', 'asc')
                ->get();
        } else {
            $severityPresets = collect([
                (object) ['Severity_ID' => 1, 'Name' => 'Critical', 'Rank_Order' => 4, 'Color_Theme' => 'red'],
                (object) ['Severity_ID' => 2, 'Name' => 'High',     'Rank_Order' => 3, 'Color_Theme' => 'orange'],
                (object) ['Severity_ID' => 3, 'Name' => 'Medium',   'Rank_Order' => 2, 'Color_Theme' => 'yellow'],
                (object) ['Severity_ID' => 4, 'Name' => 'Low',      'Rank_Order' => 1, 'Color_Theme' => 'green'],
            ]);
        }

        // Compute Daily Incident Report metrics (total filed today + breakdown by active severity presets)
        $hasSeverityCol = Schema::hasColumn('incident_blotter', 'Severity');
        $dateCol = Schema::hasColumn('incident_blotter', 'Date_Reported')
            ? 'Date_Reported'
            : (Schema::hasColumn('incident_blotter', 'Date_Filed') ? 'Date_Filed' : 'created_at');

        $todayIncidentsQuery = DB::table('incident_blotter')
            ->whereDate($dateCol, now()->setTimezone('Asia/Manila')->toDateString());

        $dailyIncidentTotal = (clone $todayIncidentsQuery)->count();

        // Initialize counts exclusively from active severity presets (ordered highest rank to lowest)
        $dailySeverityCounts = [];
        foreach ($severityPresets as $preset) {
            $dailySeverityCounts[$preset->Name] = 0;
        }

        if ($hasSeverityCol) {
            $groupedToday = (clone $todayIncidentsQuery)
                ->select('Severity', DB::raw('COUNT(*) as total'))
                ->groupBy('Severity')
                ->pluck('total', 'Severity');

            foreach ($groupedToday as $sevName => $count) {
                $matchedKey = null;
                foreach ($dailySeverityCounts as $presetName => $existingVal) {
                    if (strcasecmp(trim((string) $presetName), trim((string) $sevName)) === 0) {
                        $matchedKey = $presetName;
                        break;
                    }
                }

                if ($matchedKey !== null) {
                    $dailySeverityCounts[$matchedKey] += (int) $count;
                } else {
                    // Fallback if an older blotter still holds a renamed/legacy severity
                    $dailySeverityCounts[$sevName] = (int) $count;
                }
            }
        }

        // Compute Overall (All-Time) Incident Report metrics broken down by active severity presets
        $overallIncidentTotal = DB::table('incident_blotter')->count();

        $overallSeverityCounts = [];
        foreach ($severityPresets as $preset) {
            $overallSeverityCounts[$preset->Name] = 0;
        }

        if ($hasSeverityCol) {
            $groupedOverall = DB::table('incident_blotter')
                ->select('Severity', DB::raw('COUNT(*) as total'))
                ->groupBy('Severity')
                ->pluck('total', 'Severity');

            foreach ($groupedOverall as $sevName => $count) {
                $matchedKey = null;
                foreach ($overallSeverityCounts as $presetName => $existingVal) {
                    if (strcasecmp(trim((string) $presetName), trim((string) $sevName)) === 0) {
                        $matchedKey = $presetName;
                        break;
                    }
                }

                if ($matchedKey !== null) {
                    $overallSeverityCounts[$matchedKey] += (int) $count;
                } else {
                    $overallSeverityCounts[$sevName] = (int) $count;
                }
            }
        }

        // Fetch pre-defined incident categories for Case Monitoring filtering & Super Admin mapping
        $incidentCategories = Schema::hasTable('incident_types')
            ? DB::table('incident_types')->orderBy('Category', 'asc')->get()
            : collect();

        $events = DB::table('event')
            ->leftJoin('event_rsvp', 'event.Event_ID', '=', 'event_rsvp.Event_ID')
            ->select([
                'event.Event_ID',
                'event.Event_Name',
                'event.Event_Date',
                'event.End_Date',
                'event.Location',
                'event.Available_Slots',
                'event.Cover_Image',
                DB::raw('COUNT(event_rsvp.RSVP_ID) as registered_count'),
            ])
            ->groupBy(
                'event.Event_ID',
                'event.Event_Name',
                'event.Event_Date',
                'event.End_Date',
                'event.Location',
                'event.Available_Slots',
                'event.Cover_Image'
            )
            ->orderBy('event.Event_Date', 'asc')
            ->get();

        $selectedEventFilter = $request->filled('event_filter')
            ? (int) $request->input('event_filter')
            : null;

        $requestedTab = $request->filled('event_filter')
            ? 'events'
            : $request->query('tab', 'overview');

        // Block unauthorized tab access via URL parameter
        $activeTab = in_array($requestedTab, $allowedTabs, true)
            ? $requestedTab
            : 'overview';

        return view('admin.dashboard', array_merge($dashboardData, [
            'caseRecords'           => $isBhw ? collect() : $this->residentService->getIncidentCases(),
            'dailyIncidentTotal'    => $dailyIncidentTotal,
            'dailySeverityCounts'   => $dailySeverityCounts,
            'overallIncidentTotal'  => $overallIncidentTotal,
            'overallSeverityCounts' => $overallSeverityCounts,
            'incidentCategories'    => $incidentCategories,
            'severityPresets'       => $severityPresets,
            'events'                => $events,
            'eventsList'          => $events,
            'eventRegistrations'  => $this->residentRepository->getEventRegistrations($selectedEventFilter),
            'selectedEventFilter' => $selectedEventFilter,
            'activeTab'           => $activeTab,
            'isSuperAdmin'        => $isSuperAdmin,
            'isStaff'             => $isStaff,
            'isBhw'               => $isBhw,
            'officialAccounts'    => $officialAccounts,
        ]));
    }
}
