@php
    use Carbon\Carbon;
@endphp

@extends('layouts.admin')

@section('content')
    @php
        $analyticsBlocks = [
            ['label' => 'Document requests completed', 'value' => '78%', 'width' => '78%'],
            ['label' => 'Resident profiles completed', 'value' => '92%', 'width' => '92%'],
            ['label' => 'Cases resolved this month', 'value' => '63%', 'width' => '63%'],
            ['label' => 'Event participation fill rate', 'value' => count($registrations ?? []) > 0 ? 'Live' : '0%', 'width' => min(count($registrations ?? []) * 12, 100) . '%'],
        ];

        $badgeMap = [
            'Pending' => 'warn',
            'Active' => 'good',
            'Resolved' => 'good',
            'Escalated' => 'alert',
        ];
    @endphp

    <header class="topbar">
        <div>
            <p class="eyebrow">Administrative Dashboard</p>
            <h1>Barangay Management Control Panel</h1>
        </div>
        <div class="pill">{{ session('admin_full_name', 'Official') }} ({{ session('admin_role', 'Admin') }})</div>
    </header>

    <section class="tabs">
        {{-- Visible to All Roles (Super Admin, Staff, BHW) --}}
        <button type="button" class="tab {{ ($activeTab ?? 'overview') === 'overview' ? 'active' : '' }}" data-tab-target="overview">
            Overview<small>Operational metrics and summary</small>
        </button>

        {{-- Visible to Super Admin & Staff Only (Hidden from BHW) --}}
        @if (! ($isBhw ?? false))
            <button type="button" class="tab {{ ($activeTab ?? '') === 'cases' ? 'active' : '' }}" data-tab-target="cases">
                Case Monitoring<small>Incident reports and status flow</small>
            </button>
        @endif

        {{-- Visible to All Roles (Super Admin, Staff, BHW) --}}
        <button type="button" class="tab {{ ($activeTab ?? '') === 'residents' ? 'active' : '' }}" data-tab-target="residents">
            Resident Profiles<small>Sample records table</small>
        </button>

        {{-- Visible to Super Admin & Staff Only (Hidden from BHW) --}}
        @if (! ($isBhw ?? false))
            <button type="button" class="tab {{ in_array(($activeTab ?? ''), ['requests', 'documents']) ? 'active' : '' }}" data-tab-target="requests">
                Document Requests<small>Service request monitoring</small>
            </button>
        @endif

        {{-- Visible to All Roles (Super Admin, Staff, BHW) --}}
        <button type="button" class="tab {{ in_array(($activeTab ?? ''), ['events', 'events-attendees']) ? 'active' : '' }}" data-tab-target="events">
            Event Sign-Ups<small>View resident activity registrations</small>
        </button>

        {{-- Visible to Super Admin / Punong Barangay Only --}}
        @if ($isSuperAdmin ?? false)
            <button type="button" class="tab {{ ($activeTab ?? '') === 'accounts' ? 'active' : '' }}" data-tab-target="accounts">
                Official Accounts<small>Manage barangay staff & passwords</small>
            </button>
        @endif
    </section>

    <!-- OVERVIEW TAB -->
    <section class="tab-panel {{ ($activeTab ?? 'overview') === 'overview' ? 'active' : '' }}" data-tab-panel="overview">
        <!-- Top Live Stats Counters -->
        <section class="stats" id="overview">
            <article class="stat">
                <span>Total Residents</span>
                <strong>{{ number_format(count($residentProfiles ?? [])) }}</strong>
            </article>
            <article class="stat">
                <span>Pending Document Requests</span>
                <strong>{{ number_format(collect($pendingDocumentRequests ?? [])->where('Status', 'Pending')->count()) }}</strong>
            </article>
            <article class="stat">
                <span>Open Incident Cases</span>
                <strong>{{ number_format(max(0, ($totalCases ?? 0) - ($resolvedCases ?? 0))) }}</strong>
            </article>
            <article class="stat">
                <span>Event Sign-Ups</span>
                <strong>{{ number_format(count($registrations ?? [])) }}</strong>
            </article>
        </section>

    <!-- Daily Incident Report Summary (Dynamic Breakdown by Active Severity Presets) -->
        <article class="card" style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                <div>
                    <h2 style="margin: 0 0 4px 0;">Daily Incident Report ({{ now()->setTimezone('Asia/Manila')->format('F d, Y') }})</h2>
                    <p class="subtext" style="margin: 0;">Live summary of blotter reports submitted today categorized by severity level.</p>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 10px; background: #eff6ff; border: 1px solid #bfdbfe; padding: 8px 16px; border-radius: 10px;">
                    <span style="font-size: 0.84rem; font-weight: 600; color: #1e3a8a;">Incidents Reported Today:</span>
                    <strong style="font-size: 1.3rem; color: #1d4ed8;">{{ $dailyIncidentTotal ?? 0 }}</strong>
                </div>
            </div>

            @php
                $cardThemes = [
                    'red'    => ['bg' => '#fef2f2', 'border' => '#fecaca', 'title' => '#991b1b', 'num' => '#b91c1c', 'sub' => '#7f1d1d'],
                    'orange' => ['bg' => '#fff7ed', 'border' => '#fed7aa', 'title' => '#9a3412', 'num' => '#c2410c', 'sub' => '#7c2d12'],
                    'yellow' => ['bg' => '#fefce8', 'border' => '#fef08a', 'title' => '#854d0e', 'num' => '#a16207', 'sub' => '#713f12'],
                    'green'  => ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'title' => '#166534', 'num' => '#15803d', 'sub' => '#14532d'],
                    'blue'   => ['bg' => '#eff6ff', 'border' => '#bfdbfe', 'title' => '#1e40af', 'num' => '#1d4ed8', 'sub' => '#1e3a8a'],
                    'slate'  => ['bg' => '#f8fafc', 'border' => '#cbd5e1', 'title' => '#334155', 'num' => '#0f172a', 'sub' => '#475569'],
                ];
            @endphp

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 14px;">
                @foreach ($severityPresets ?? [] as $preset)
                    @php
                        $themeKey = $preset->Color_Theme ?? 'yellow';
                        $palette = $cardThemes[$themeKey] ?? $cardThemes['yellow'];
                        $countVal = $dailySeverityCounts[$preset->Name] ?? 0;
                    @endphp
                    <div style="padding: 14px 16px; border-radius: 10px; background: {{ $palette['bg'] }}; border: 1px solid {{ $palette['border'] }};">
                        <div style="font-size: 0.76rem; font-weight: 700; text-transform: uppercase; color: {{ $palette['title'] }}; letter-spacing: 0.04em;">
                            {{ $preset->Name }}
                        </div>
                        <div style="font-size: 1.7rem; font-weight: 800; color: {{ $palette['num'] }}; margin: 4px 0;">
                            {{ $countVal }}
                        </div>
                        <div style="font-size: 0.75rem; color: {{ $palette['sub'] }};">
                            Priority Rank {{ $preset->Rank_Order }}
                        </div>
                    </div>
                @endforeach
            </div>
        </article>
                    <!-- Overall Incident Report Summary (All-Time Breakdown by Active Severity Presets) -->
        <article class="card" style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                <div>
                    <h2 style="margin: 0 0 4px 0;">Overall Incident Report (All-Time)</h2>
                    <p class="subtext" style="margin: 0;">Cumulative summary of all blotter reports recorded in the system categorized by severity level.</p>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 10px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 10px;">
                    <span style="font-size: 0.84rem; font-weight: 600; color: #334155;">Total Incidents Recorded:</span>
                    <strong style="font-size: 1.3rem; color: #0f172a;">{{ $overallIncidentTotal ?? ($totalCases ?? 0) }}</strong>
                </div>
            </div>

            @php
                $overallCardThemes = [
                    'red'    => ['bg' => '#fef2f2', 'border' => '#fecaca', 'title' => '#991b1b', 'num' => '#b91c1c', 'sub' => '#7f1d1d'],
                    'orange' => ['bg' => '#fff7ed', 'border' => '#fed7aa', 'title' => '#9a3412', 'num' => '#c2410c', 'sub' => '#7c2d12'],
                    'yellow' => ['bg' => '#fefce8', 'border' => '#fef08a', 'title' => '#854d0e', 'num' => '#a16207', 'sub' => '#713f12'],
                    'green'  => ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'title' => '#166534', 'num' => '#15803d', 'sub' => '#14532d'],
                    'blue'   => ['bg' => '#eff6ff', 'border' => '#bfdbfe', 'title' => '#1e40af', 'num' => '#1d4ed8', 'sub' => '#1e3a8a'],
                    'slate'  => ['bg' => '#f8fafc', 'border' => '#cbd5e1', 'title' => '#334155', 'num' => '#0f172a', 'sub' => '#475569'],
                ];
                $totalRecorded = max(1, (int) ($overallIncidentTotal ?? ($totalCases ?? 0)));
            @endphp

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 14px;">
                @foreach ($severityPresets ?? [] as $preset)
                    @php
                        $themeKey = $preset->Color_Theme ?? 'yellow';
                        $palette = $overallCardThemes[$themeKey] ?? $overallCardThemes['yellow'];
                        $countVal = $overallSeverityCounts[$preset->Name] ?? 0;
                        $sharePct = ($overallIncidentTotal ?? 0) > 0 ? round(($countVal / $totalRecorded) * 100, 1) : 0;
                    @endphp
                    <div style="padding: 14px 16px; border-radius: 10px; background: {{ $palette['bg'] }}; border: 1px solid {{ $palette['border'] }};">
                        <div style="font-size: 0.76rem; font-weight: 700; text-transform: uppercase; color: {{ $palette['title'] }}; letter-spacing: 0.04em;">
                            {{ $preset->Name }}
                        </div>
                        <div style="font-size: 1.7rem; font-weight: 800; color: {{ $palette['num'] }}; margin: 4px 0;">
                            {{ $countVal }}
                        </div>
                        <div style="font-size: 0.75rem; color: {{ $palette['sub'] }};">
                            {{ $sharePct }}% of all cases • Rank {{ $preset->Rank_Order }}
                        </div>
                    </div>
                @endforeach
            </div>
        </article>

        <!-- Side-by-Side Accomplishment Line Charts (0-100%) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 20px; margin-bottom: 24px;">
            
            <!-- Document Requests Accomplished Trend -->
            <article class="card" style="padding: 22px; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 16px;">
                    <div>
                        <h3 style="margin: 0; font-size: 1.15rem; color: #1e293b;">Document Requests Accomplished</h3>
                        <small style="color: #64748b;">Chronological issuance rate</small>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-size: 1.6rem; font-weight: 800; color: #10b981;">{{ $docRate ?? 0 }}%</span>
                        <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">
                            {{ $releasedDocRequests ?? 0 }} of {{ $totalDocRequests ?? 0 }} Released
                        </div>
                    </div>
                </div>
                <div style="position: relative; height: 260px; width: 100%;">
                    <canvas id="documentLineChart"></canvas>
                </div>
            </article>

            <!-- Incident Cases Solved Trend -->
            <article class="card" style="padding: 22px; background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 16px;">
                    <div>
                        <h3 style="margin: 0; font-size: 1.15rem; color: #1e293b;">Incident Cases Solved</h3>
                        <small style="color: #64748b;">Chronological case resolution rate</small>
                    </div>
                    <div style="text-align: right;">
                        <span style="font-size: 1.6rem; font-weight: 800; color: #2563eb;">{{ $caseRate ?? 0 }}%</span>
                        <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">
                            {{ $resolvedCases ?? 0 }} of {{ $totalCases ?? 0 }} Settled
                        </div>
                    </div>
                </div>
                <div style="position: relative; height: 260px; width: 100%;">
                    <canvas id="caseLineChart"></canvas>
                </div>
            </article>
        </div>

        <!-- Administrative Snapshot & Notes -->
        <section class="grid">
            <article class="card">
                <h2>Administrative Snapshot</h2>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Current Load</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Incident Reporting</td>
                            <td>{{ max(0, ($totalCases ?? 0) - ($resolvedCases ?? 0)) }} active pending blotters</td>
                            <td>
                                <span class="badge {{ (($totalCases ?? 0) - ($resolvedCases ?? 0)) > 5 ? 'alert' : 'warn' }}">
                                    {{ (($totalCases ?? 0) - ($resolvedCases ?? 0)) > 0 ? 'Active' : 'Settled' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td>Document Requests</td>
                            <td>{{ $totalDocRequests ?? 0 }} requests logged ({{ $releasedDocRequests ?? 0 }} released)</td>
                            <td>
                                <span class="badge {{ ($docRate ?? 0) >= 70 ? 'good' : 'warn' }}">
                                    {{ ($docRate ?? 0) >= 70 ? 'Optimal' : 'Review' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td>Resident Records</td>
                            <td>{{ number_format(count($residentProfiles ?? [])) }} profiles on file</td>
                            <td><span class="badge good">Stable</span></td>
                        </tr>
                        <tr>
                            <td>Event Registrations</td>
                            <td>{{ count($registrations ?? []) }} current sign-ups</td>
                            <td><span class="badge good">Tracked</span></td>
                        </tr>
                    </tbody>
                </table>
            </article>

            <article class="card">
                <h2>Quick Notes</h2>
                <div class="list">
                    <div class="list-item">
                        <strong>Document Handling</strong>
                        Clearance and residency certificates are tracked dynamically per status update.
                    </div>
                    <div class="list-item">
                        <strong>Resolution Metric</strong>
                        Incidents count as settled once recorded as resolved, settled, or closed.
                    </div>
                    <div class="list-item">
                        <strong>Operational Goal</strong>
                        Maintain both document issuance and blotter settlements above 80%.
                    </div>
                </div>
            </article>
        </section>
    </section>

    <!-- Chart.js CDN & Rendering -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const commonYAxis = {
            min: 0,
            max: 100,
            ticks: {
                stepSize: 20,
                callback: function(value) {
                    return value + '%';
                }
            },
            grid: {
                color: '#f1f5f9'
            }
        };

        // 1. Document Request Accomplished Trend
        const docCtx = document.getElementById('documentLineChart');
        if (docCtx) {
            new Chart(docCtx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($docChartLabels ?? []) !!},
                    datasets: [{
                        label: 'Accomplished (%)',
                        data: {!! json_encode($docChartRates ?? []) !!},
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.12)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#10b981'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Accomplished: ' + context.parsed.y + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: commonYAxis,
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }

        // 2. Incident Case Resolution Trend
        const caseCtx = document.getElementById('caseLineChart');
        if (caseCtx) {
            new Chart(caseCtx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($caseChartLabels ?? []) !!},
                    datasets: [{
                        label: 'Resolved (%)',
                        data: {!! json_encode($caseChartRates ?? []) !!},
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.12)',
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#2563eb'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return 'Resolved: ' + context.parsed.y + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: commonYAxis,
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        }
    });
    </script>

    @if (! ($isBhw ?? false))
        <!-- CASES TAB (SUPER ADMIN & STAFF ONLY) -->
 <section class="tab-panel {{ ($activeTab ?? 'overview') === 'cases' ? 'active' : '' }}" data-tab-panel="cases">
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
            <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
            <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
            <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
            <script src="{{ asset('js/barangay-map-data.js') }}"></script>

            <article class="card" style="width: 100%; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                    <div>
                        <h2 style="margin: 0;">Geographic Incident Distribution</h2>
                        <p class="subtext" style="margin: 4px 0 0 0;">Visualized incident pins across Barangay Bagumbayan puroks.</p>
                    </div>
                    <div style="display: flex; gap: 10px; font-size: 0.75rem; flex-wrap: wrap;">
                        <span style="display: inline-flex; align-items: center;"><span style="width: 8px; height: 8px; border-radius: 50%; background: #eab308; margin-right: 5px;"></span> Pending</span>
                        <span style="display: inline-flex; align-items: center;"><span style="width: 8px; height: 8px; border-radius: 50%; background: #3b82f6; margin-right: 5px;"></span> Active / Review</span>
                        <span style="display: inline-flex; align-items: center;"><span style="width: 8px; height: 8px; border-radius: 50%; background: #dc2626; margin-right: 5px;"></span> Escalated</span>
                        <span style="display: inline-flex; align-items: center;"><span style="width: 8px; height: 8px; border-radius: 50%; background: #22c55e; margin-right: 5px;"></span> Resolved</span>
                    </div>
                </div>
                <div id="cases-incident-map" style="width: 100%; height: 360px; border-radius: 12px; border: 1px solid #d5d8de; z-index: 0;"></div>
            </article>

            <section class="panels" id="cases" style="display: grid; grid-template-columns: 1fr; width: 100%; gap: 20px;">
                <article class="card" style="width: 100%; max-width: 100%; overflow: hidden;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                        <div>
                            <h2 style="margin: 0;">Case Monitoring</h2>
                            <p class="subtext">Live incident reports pulled from the barangay system. {{ ($isSuperAdmin ?? false) ? 'Punong Barangay can update severity tags directly.' : 'Status can be modified inside the case review page.' }}</p>
                        </div>
                    </div>

                    @if (session('status'))
                        <p class="badge good" style="margin-bottom: 14px;">{{ session('status') }}</p>
                    @endif
                    @if ($errors->has('incident'))
                        <p class="badge alert" style="margin-bottom: 14px;">{{ $errors->first('incident') }}</p>
                    @endif

                    @php
                        $presetList = $severityPresets ?? collect([
                            (object) ['Name' => 'Critical', 'Rank_Order' => 4, 'Color_Theme' => 'red'],
                            (object) ['Name' => 'High',     'Rank_Order' => 3, 'Color_Theme' => 'orange'],
                            (object) ['Name' => 'Medium',   'Rank_Order' => 2, 'Color_Theme' => 'yellow'],
                            (object) ['Name' => 'Low',      'Rank_Order' => 1, 'Color_Theme' => 'green'],
                        ]);

                        $rankLookup = [];
                        $themeLookup = [];
                        foreach ($presetList as $p) {
                            $rankLookup[strtolower($p->Name)] = (int) $p->Rank_Order;
                            $themeLookup[strtolower($p->Name)] = $p->Color_Theme ?? 'yellow';
                        }

                        $themeCssMap = [
                            'red'    => 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;',
                            'orange' => 'background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa;',
                            'yellow' => 'background: #fefce8; color: #a16207; border: 1px solid #fef08a;',
                            'green'  => 'background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;',
                            'blue'   => 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;',
                            'slate'  => 'background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1;',
                        ];
                    @endphp

                    <!-- Pre-Defined Incident Filter & Severity Ranking Toolbar -->
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                            <label style="font-size: 0.82rem; font-weight: 600; color: #334155;">
                                Pre-defined Incident:
                                <select id="caseCategoryFilter" style="margin-left: 6px; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; font-size: 0.82rem; background: #ffffff;">
                                    <option value="all">All Incident Types</option>
                                    @foreach ($incidentCategories ?? [] as $cat)
                                        <option value="{{ strtolower($cat->Category) }}">{{ $cat->Category }}</option>
                                    @endforeach
                                </select>
                            </label>

                            <label style="font-size: 0.82rem; font-weight: 600; color: #334155;">
                                Severity:
                                <select id="caseSeverityFilter" style="margin-left: 6px; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; font-size: 0.82rem; background: #ffffff;">
                                    <option value="all">All Severities</option>
                                    @foreach ($presetList as $preset)
                                        <option value="{{ strtolower($preset->Name) }}">{{ $preset->Name }}</option>
                                    @endforeach
                                </select>
                            </label>

                            <button type="button" id="rankBySeverityBtn" class="form-submit" style="padding: 6px 14px; font-size: 0.82rem;">
                                Rank by Severity (Highest First)
                            </button>
                            <button type="button" id="resetCaseSortBtn" style="padding: 6px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #ffffff; color: #475569; font: inherit; font-size: 0.82rem; font-weight: 600; cursor: pointer;">
                                Reset
                            </button>
                        </div>

                        <div id="caseFilterCount" style="font-size: 0.82rem; color: #334155; font-weight: 600;">
                            Showing {{ count($caseRecords ?? []) }} cases
                        </div>
                    </div>

                    <div class="table-wrap" style="width: 100%; overflow-x: auto;">
                        <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.84rem;">
                            <thead>
                                <tr>
                                    <th style="width: 72px; white-space: nowrap;">Case ID</th>
                                    <th style="width: 140px;">Type</th>
                                    <th style="width: 165px;">Reporter</th>
                                    <th>Complaint Details</th>
                                    <th style="width: 140px; white-space: nowrap;">Reported (Time Ago)</th>
                                    <th style="width: 125px; white-space: nowrap;">Severity</th>
                                    <th style="width: 105px; white-space: nowrap;">Status</th>
                                    <th style="width: 145px; text-align: center; white-space: nowrap;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="caseMonitoringBody">
                                @forelse ($caseRecords as $case)
                                    @php
                                        $rawDate = $case->Date_Reported ?? $case->Date_Filed ?? $case->created_at ?? null;
                                        $parsedDate = $rawDate ? \Carbon\Carbon::parse($rawDate, 'Asia/Manila') : null;
                                        $timeAgo = $parsedDate ? $parsedDate->diffForHumans(\Carbon\Carbon::now('Asia/Manila')) : 'Unknown';
                                        $formattedDate = $parsedDate ? $parsedDate->format('M d, Y h:i A') : 'N/A';

                                        $severity = $case->Severity ?? 'Medium';
                                        $sevKey = strtolower($severity);
                                        $severityRank = $rankLookup[$sevKey] ?? 2;
                                        $themeName = $themeLookup[$sevKey] ?? 'yellow';
                                        $sevBadgeStyle = $themeCssMap[$themeName] ?? $themeCssMap['yellow'];
                                        $caseCategory = $case->Category ?? 'Uncategorized';
                                    @endphp
                                    <tr class="case-row"
                                        data-category="{{ strtolower($caseCategory) }}"
                                        data-severity="{{ $sevKey }}"
                                        data-severity-rank="{{ $severityRank }}">
                                        <td style="white-space: nowrap;"><strong>#{{ $case->Incident_ID }}</strong></td>
                                        <td>{{ $caseCategory }}</td>
                                        <td>{{ $case->Reporter_Name ?? 'Unknown' }}</td>
                                        <td style="max-width: 280px; word-break: break-word;">
                                            {{ Str::limit($case->Description ?? ($case->complaint_details ?? 'No description provided'), 80) }}
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <div style="font-weight: 600; color: #0f172a;">{{ $timeAgo }}</div>
                                            <div style="font-size: 0.74rem; color: #64748b;">{{ $formattedDate }}</div>
                                        </td>
                                        <td style="white-space: nowrap;">
                                            @if ($isSuperAdmin ?? false)
                                                <form method="POST" action="{{ route('admin.incidents.severity') }}" style="display: inline-flex; align-items: center; margin: 0;">
                                                    @csrf
                                                    <input type="hidden" name="incident_id" value="{{ $case->Incident_ID }}">
                                                    <select name="severity" onchange="this.form.submit()" aria-label="Change case severity" style="padding: 4px 8px; border-radius: 6px; font-size: 0.76rem; font-weight: 700; cursor: pointer; {{ $sevBadgeStyle }}">
                                                        @foreach ($presetList as $preset)
                                                            <option value="{{ $preset->Name }}" {{ strcasecmp($severity, $preset->Name) === 0 ? 'selected' : '' }}>
                                                                {{ $preset->Name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                            @else
                                                <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; {{ $sevBadgeStyle }}">
                                                    {{ $severity }}
                                                </span>
                                            @endif
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <span class="badge {{ $badgeMap[$case->Resolution_Status ?? $case->status ?? 'Pending'] ?? 'warn' }}">
                                                {{ $case->Resolution_Status ?? $case->status ?? 'Pending' }}
                                            </span>
                                        </td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            <a href="{{ route('admin.incidents.review', $case->Incident_ID) }}" class="button primary" style="display: inline-block; padding: 6px 12px; text-decoration: none; border-radius: 6px; font-size: 0.78rem; font-weight: 600;">
                                                Review
                                            </a>
                                            <a href="{{ route('admin.incidents.print', $case->Incident_ID) }}" target="_blank" rel="noopener" class="button secondary" style="display: inline-block; padding: 6px 12px; text-decoration: none; border-radius: 6px; font-size: 0.78rem; font-weight: 600; margin-left: 4px;">
                                                Print
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" style="text-align: center; color: #64748b; padding: 20px;">No incident cases found.</td>
                                    </tr>
                                @endforelse
                                <tr id="caseNoMatchRow" style="display: none;">
                                    <td colspan="8" style="text-align: center; color: #64748b; padding: 20px; font-style: italic;">
                                        No incident cases match the selected filter.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>

            <script>
            document.addEventListener("DOMContentLoaded", function () {
                const geo = window.BagumbayanGeoData;
                const defaultBounds = (geo && geo.bounds) ? geo.bounds : [[13.139103, 123.713817], [13.146194, 123.719259]];

                const map = L.map('cases-incident-map').fitBounds(defaultBounds, { padding: [20, 20] });

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);

                if (geo && geo.puroks) {
                    geo.puroks.forEach(function (purok) {
                        L.polygon(purok.coords, {
                            color: purok.color,
                            weight: 1.5,
                            fillOpacity: 0.12,
                            dashArray: '3, 4'
                        }).bindTooltip(purok.name, { sticky: true }).addTo(map);
                    });
                }

                if (geo && geo.landmarks) {
                    geo.landmarks.forEach(function (landmark) {
                        L.circleMarker(landmark.coords, {
                            radius: 4,
                            fillColor: "#0f172a",
                            color: "#ffffff",
                            weight: 1.5,
                            fillOpacity: 0.9
                        }).bindTooltip(landmark.name, { direction: 'top' }).addTo(map);
                    });
                }

                const clusterGroup = L.markerClusterGroup({
                    maxClusterRadius: 35,
                    spiderfyOnMaxZoom: true
                });

                const cases = @json($caseRecords ?? []);

                const statusColorMap = {
                    'Pending': '#eab308',
                    'Active': '#3b82f6',
                    'Under Review': '#3b82f6',
                    'Under Investigation': '#3b82f6',
                    'Escalated': '#dc2626',
                    'Resolved': '#22c55e'
                };

                if (Array.isArray(cases)) {
                    cases.forEach(function (c) {
                        const lat = parseFloat(c.latitude || c.Latitude);
                        const lng = parseFloat(c.longitude || c.Longitude);

                        if (isNaN(lat) || isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                            return;
                        }

                        const currentStatus = c.Resolution_Status || c.status || 'Pending';
                        const markerColor = statusColorMap[currentStatus] || '#64748b';

                        const marker = L.circleMarker([lat, lng], {
                            radius: 7,
                            fillColor: markerColor,
                            color: '#ffffff',
                            weight: 2,
                            fillOpacity: 0.95
                        });

                        const caseId = c.Incident_ID || c.id;
                        const caseCategory = c.Category || 'Complaint';
                        const reviewUrl = "{{ url('admin/incidents') }}/" + caseId + "/review";

                        const popupContent = `
                            <div style="font-size: 12px; line-height: 1.4; min-width: 140px;">
                                <strong style="color:#0f172a;">#${caseId}</strong> - ${caseCategory}<br>
                                Status: <strong style="color:${markerColor};">${currentStatus}</strong><br>
                                <div style="margin-top: 6px;">
                                    <a href="${reviewUrl}" style="color: #2563eb; text-decoration: underline; font-weight: 600;">Open Review</a>
                                </div>
                            </div>
                        `;

                        marker.bindPopup(popupContent);
                        clusterGroup.addLayer(marker);
                    });
                }

                map.addLayer(clusterGroup);

                const tabTrigger = document.querySelector('[data-tab-target="cases"]');
                if (tabTrigger) {
                    tabTrigger.addEventListener('click', function () {
                        setTimeout(function () { map.invalidateSize(); }, 200);
                    });
                }
                setTimeout(function () { map.invalidateSize(); }, 250);

                // Case Monitoring Filter & Severity Ranking Logic
                const caseTbody = document.getElementById('caseMonitoringBody');
                const categoryFilter = document.getElementById('caseCategoryFilter');
                const severityFilter = document.getElementById('caseSeverityFilter');
                const rankBtn = document.getElementById('rankBySeverityBtn');
                const resetCaseBtn = document.getElementById('resetCaseSortBtn');
                const caseCountLabel = document.getElementById('caseFilterCount');
                const caseNoMatchRow = document.getElementById('caseNoMatchRow');

                if (caseTbody) {
                    const originalCaseRows = Array.from(caseTbody.querySelectorAll('tr.case-row'));

                    function applyCaseFilters() {
                        const selectedCat = categoryFilter ? categoryFilter.value : 'all';
                        const selectedSev = severityFilter ? severityFilter.value : 'all';
                        let visibleCount = 0;

                        Array.from(caseTbody.querySelectorAll('tr.case-row')).forEach(row => {
                            const rowCat = row.dataset.category || '';
                            const rowSev = row.dataset.severity || '';

                            const matchCat = selectedCat === 'all' || rowCat.includes(selectedCat);
                            const matchSev = selectedSev === 'all' || rowSev === selectedSev;

                            const show = matchCat && matchSev;
                            row.style.display = show ? '' : 'none';
                            if (show) visibleCount++;
                        });

                        if (caseNoMatchRow) {
                            caseNoMatchRow.style.display = (originalCaseRows.length > 0 && visibleCount === 0) ? '' : 'none';
                        }

                        if (caseCountLabel) {
                            caseCountLabel.textContent = `Showing ${visibleCount} of ${originalCaseRows.length} ${originalCaseRows.length === 1 ? 'case' : 'cases'}`;
                        }
                    }

                    if (categoryFilter) categoryFilter.addEventListener('change', applyCaseFilters);
                    if (severityFilter) severityFilter.addEventListener('change', applyCaseFilters);

                    if (rankBtn) {
                        rankBtn.addEventListener('click', function () {
                            const sortedRows = Array.from(caseTbody.querySelectorAll('tr.case-row')).sort((a, b) => {
                                return parseInt(b.dataset.severityRank || '2', 10) - parseInt(a.dataset.severityRank || '2', 10);
                            });
                            sortedRows.forEach(row => caseTbody.appendChild(row));
                            if (caseNoMatchRow) caseTbody.appendChild(caseNoMatchRow);
                            applyCaseFilters();
                        });
                    }

                    if (resetCaseBtn) {
                        resetCaseBtn.addEventListener('click', function () {
                            if (categoryFilter) categoryFilter.value = 'all';
                            if (severityFilter) severityFilter.value = 'all';
                            originalCaseRows.forEach(row => caseTbody.appendChild(row));
                            if (caseNoMatchRow) caseTbody.appendChild(caseNoMatchRow);
                            applyCaseFilters();
                        });
                    }

                    applyCaseFilters();
                }
            });
            </script>
        </section>
    @endif

    <!-- RESIDENTS TAB (ALL ROLES) -->
    <section class="tab-panel {{ ($activeTab ?? 'overview') === 'residents' ? 'active' : '' }}" data-tab-panel="residents">
        <section class="panels" id="residents">
            <article class="card resident-table-card">
                <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px; margin-bottom: 18px;">
                    <div>
                        <h2 style="margin: 0 0 4px 0;">Resident Profile Table</h2>
                        <p class="subtext" style="margin: 0;">Search by Name, Resident ID, Household ID, Purok, Gender, or Civil Status.</p>
                    </div>

                    <form id="residentSearchForm" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        <input
                            type="text"
                            id="residentSearchInput"
                            placeholder="Search name, ID, household, purok, gender, civil status..."
                            style="min-width: 300px; min-height: 40px; padding: 8px 13px; border: 1px solid #cbd5e1; border-radius: 10px; font: inherit; font-size: 0.86rem; background: #ffffff;"
                        >
                        <button
                            type="submit"
                            id="residentSearchBtn"
                            class="form-submit"
                            style="min-height: 40px; padding: 8px 16px; font-size: 0.85rem;"
                        >
                            Search
                        </button>
                        <button
                            type="button"
                            id="residentResetBtn"
                            style="display: none; min-height: 40px; padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 10px; background: #f8fafc; color: #475569; font: inherit; font-size: 0.85rem; font-weight: 600; cursor: pointer;"
                        >
                            Clear
                        </button>
                    </form>
                </div>

                <!-- Live Search Result Count Banner -->
                <div id="residentSearchSummary" style="display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; margin-bottom: 14px; border-radius: 10px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.85rem; color: #334155;">
                    <span id="residentCountText">
                        Showing <strong>{{ $residentProfiles->count() }}</strong> {{ \Illuminate\Support\Str::plural('resident', $residentProfiles->count()) }}
                    </span>
                </div>

                @if (session('status'))
                    <p class="badge good" style="margin-bottom: 16px;">{{ session('status') }}</p>
                @endif
                @if ($errors->has('resident') || $errors->has('household') || $errors->has('details'))
                    <p class="badge alert" style="margin-bottom: 16px;">{{ $errors->first('resident') ?: ($errors->first('household') ?: $errors->first('details')) }}</p>
                @endif

                <div class="table-wrap">
                    <table class="table resident-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Resident ID</th>
                                <th>Household ID</th>
                                <th>Purok</th>
                                <th>Date of Birth</th>
                                <th>Place of Birth</th>
                                <th>Gender</th>
                                <th>Civil Status</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="residentTableBody">
                            @foreach ($residentProfiles as $resident)
                                @php
                                    $fullName = trim($resident->First_Name . ' ' . ($resident->Middle_Name ? $resident->Middle_Name.' ' : '') . $resident->Last_Name);
                                @endphp
                                <tr class="resident-row"
                                    data-name="{{ strtolower($fullName) }}"
                                    data-resident-id="{{ strtolower((string) $resident->Resident_ID) }}"
                                    data-household-id="{{ strtolower((string) ($resident->Household_Id ?? '')) }}"
                                    data-purok="{{ strtolower((string) ($resident->Zone_Purok ?? '')) }}"
                                    data-gender="{{ strtolower((string) ($resident->Gender ?? '')) }}"
                                    data-civil-status="{{ strtolower((string) ($resident->Civil_Status ?? '')) }}">
                                    <td>{{ $fullName }}</td>
                                    <td>{{ $resident->Resident_ID }}</td>
                                    <td>{{ $resident->Household_Id ?? 'Pending' }}</td>
                                    <td>{{ $resident->Zone_Purok ?? 'Not assigned' }}</td>
                                    <td>{{ $resident->Date_of_Birth ?? 'Not provided' }}</td>
                                    <td>{{ $resident->Place_of_Birth ?? 'Not provided' }}</td>
                                    <td>{{ $resident->Gender ?? 'Not provided' }}</td>
                                    <td>{{ $resident->Civil_Status ?? 'Not provided' }}</td>
                                    <td>{{ $resident->Contact_Number ?? 'Not provided' }}</td>
                                    <td><span class="badge {{ $resident->Is_Verified ? 'good' : 'warn' }}">{{ $resident->Is_Verified ? 'Verified' : 'Pending' }}</span></td>
                                    <td class="resident-actions">
                                        <button type="button" class="form-submit resident-edit" data-resident-id="{{ $resident->Resident_ID }}" data-first-name="{{ $resident->First_Name }}" data-middle-name="{{ $resident->Middle_Name }}" data-last-name="{{ $resident->Last_Name }}" data-date-of-birth="{{ $resident->Date_of_Birth }}" data-place-of-birth="{{ $resident->Place_of_Birth }}" data-gender="{{ $resident->Gender }}" data-civil-status="{{ $resident->Civil_Status }}" data-contact-number="{{ $resident->Contact_Number }}" data-household-id="{{ $resident->Household_Id }}" data-house-number="{{ $resident->House_Number }}" data-zone-purok="{{ $resident->Zone_Purok }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.residents.verify') }}">
                                            @csrf
                                            <input type="hidden" name="active_tab" value="residents">
                                            <input type="hidden" name="resident_id" value="{{ $resident->Resident_ID }}">
                                            <input type="hidden" name="is_verified" value="{{ $resident->Is_Verified ? 0 : 1 }}">
                                            <button type="submit" class="form-submit">{{ $resident->Is_Verified ? 'Set pending' : 'Verify' }}</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                            @if ($residentProfiles->isEmpty())
                                <tr>
                                    <td colspan="11">No resident profiles found.</td>
                                </tr>
                            @endif
                            <tr id="residentNoMatchRow" style="display: none;">
                                <td colspan="11" style="text-align: center; padding: 24px; color: #64748b; font-style: italic;">
                                    No resident profiles matched your search filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="card">
                <h2>Add Resident Profile</h2>
                <form class="admin-form" method="POST" action="{{ route('admin.residents.store') }}">
                    @csrf
                    <input type="hidden" name="active_tab" value="residents">
                    <span class="form-section-label">Personal details</span>
                    <div class="form-grid">
                        <label class="form-field">First name<input name="first_name" value="{{ old('first_name') }}" placeholder="e.g. Maria" required></label>
                        <label class="form-field">Middle name<input name="middle_name" value="{{ old('middle_name') }}" placeholder="Optional"></label>
                        <label class="form-field">Last name<input name="last_name" value="{{ old('last_name') }}" placeholder="e.g. Santos" required></label>
                        <label class="form-field">Date of birth<input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"></label>
                        <label class="form-field">Place of birth<input name="place_of_birth" value="{{ old('place_of_birth') }}" placeholder="e.g. Pasig City"></label>
                        <label class="form-field">Gender<input name="gender" value="{{ old('gender') }}" placeholder="e.g. Female"></label>
                        <label class="form-field">Civil status<input name="civil_status" value="{{ old('civil_status') }}" placeholder="e.g. Single"></label>
                        <label class="form-field">Contact number<input name="contact_number" value="{{ old('contact_number') }}" placeholder="e.g. 0917 555 0101"></label>
                    </div>
                    <span class="form-section-label">Household assignment</span>
                    <div class="form-grid">
                        <label class="form-field">House number<input name="house_number" value="{{ old('house_number') }}" placeholder="e.g. 14" required></label>
                        <label class="form-field">Purok<input name="zone_purok" value="{{ old('zone_purok') }}" placeholder="e.g. Purok 2" required></label>
                        <label class="form-field">Household ID <span style="font-weight: 400; color: var(--muted);">(optional)</span><input type="number" name="household_id" value="{{ old('household_id') }}" placeholder="Leave blank if unknown"></label>
                    </div>
                    @if ($errors->any() && ! $errors->has('resident') && ! $errors->has('household'))
                        <div class="badge alert">{{ $errors->first() }}</div>
                    @endif
                    <button type="submit" class="form-submit">Add resident</button>
                </form>
            </article>

            <article class="card">
                <h2>Update Resident Profile</h2>
                <p class="subtext" style="margin-bottom: 16px;">Click Edit in the table to load existing values, then update personal and household details in one form.</p>
                <form id="resident-details-form" class="admin-form" method="POST" action="{{ route('admin.residents.update') }}">
                    @csrf
                    <input type="hidden" name="active_tab" value="residents">
                    <span class="form-section-label">Personal details</span>
                    <div class="form-grid">
                        <label class="form-field">Resident ID<input id="edit-resident-id" type="number" name="resident_id" value="{{ old('resident_id') }}" placeholder="e.g. 24" readonly required></label>
                        <label class="form-field">First name<input id="edit-first-name" name="first_name" value="{{ old('first_name') }}" placeholder="e.g. Maria" required></label>
                        <label class="form-field">Middle name<input id="edit-middle-name" name="middle_name" value="{{ old('middle_name') }}" placeholder="Optional"></label>
                        <label class="form-field">Last name<input id="edit-last-name" name="last_name" value="{{ old('last_name') }}" placeholder="e.g. Santos" required></label>
                        <label class="form-field">Date of birth<input id="edit-date-of-birth" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"></label>
                        <label class="form-field">Place of birth<input id="edit-place-of-birth" name="place_of_birth" value="{{ old('place_of_birth') }}" placeholder="e.g. Pasig City"></label>
                        <label class="form-field">Gender<input id="edit-gender" name="gender" value="{{ old('gender') }}" placeholder="e.g. Female"></label>
                        <label class="form-field">Civil status<input id="edit-civil-status" name="civil_status" value="{{ old('civil_status') }}" placeholder="e.g. Single"></label>
                        <label class="form-field">Contact number<input id="edit-contact-number" name="contact_number" value="{{ old('contact_number') }}" placeholder="e.g. 0917 555 0101"></label>
                    </div>
                    <span class="form-section-label">Household assignment</span>
                    <div class="form-grid">
                        <label class="form-field">House number<input id="edit-house-number" name="house_number" value="{{ old('house_number') }}" placeholder="e.g. 14" required></label>
                        <label class="form-field">Purok<input id="edit-zone-purok" name="zone_purok" value="{{ old('zone_purok') }}" placeholder="e.g. Purok 2" required></label>
                        <label class="form-field">Household ID <span style="font-weight: 400; color: var(--muted);">(optional)</span><input id="edit-household-id" type="number" name="household_id" value="{{ old('household_id') }}" placeholder="Leave blank if unknown"></label>
                    </div>
                    <button type="submit" class="form-submit">Save resident profile</button>
                </form>
            </article>
        </section>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const searchForm = document.getElementById('residentSearchForm');
                const searchInput = document.getElementById('residentSearchInput');
                const resetBtn = document.getElementById('residentResetBtn');
                const countText = document.getElementById('residentCountText');
                const summaryBox = document.getElementById('residentSearchSummary');
                const rows = Array.from(document.querySelectorAll('#residentTableBody .resident-row'));
                const noMatchRow = document.getElementById('residentNoMatchRow');
                const totalResidents = rows.length;

                if (!searchForm || !searchInput) return;

                function filterResidents() {
                    const rawQuery = searchInput.value.trim();
                    const q = rawQuery.toLowerCase();

                    if (q === '') {
                        rows.forEach(row => row.style.display = '');
                        if (noMatchRow) noMatchRow.style.display = 'none';
                        if (resetBtn) resetBtn.style.display = 'none';
                        summaryBox.style.background = '#f8fafc';
                        summaryBox.style.borderColor = '#e2e8f0';
                        countText.innerHTML = `Showing <strong>${totalResidents}</strong> ${totalResidents === 1 ? 'resident' : 'residents'}`;
                        return;
                    }

                    let matchedCount = 0;

                    rows.forEach(row => {
                        const name = row.dataset.name || '';
                        const resId = row.dataset.residentId || '';
                        const hhId = row.dataset.householdId || '';
                        const purok = row.dataset.purok || '';
                        const gender = row.dataset.gender || '';
                        const civilStatus = row.dataset.civilStatus || '';

                        const genderMatch = (q === 'male' || q === 'female')
                            ? gender === q
                            : gender.includes(q);

                        const isPureNumber = /^\d+$/.test(q);
                        const idMatch = isPureNumber
                            ? (resId === q || hhId === q || purok === `purok ${q}`)
                            : (resId.includes(q) || hhId.includes(q));

                        const isMatch =
                            name.includes(q) ||
                            idMatch ||
                            purok.includes(q) ||
                            genderMatch ||
                            civilStatus.includes(q);

                        row.style.display = isMatch ? '' : 'none';
                        if (isMatch) matchedCount++;
                    });

                    if (noMatchRow) {
                        noMatchRow.style.display = matchedCount === 0 ? '' : 'none';
                    }

                    if (resetBtn) {
                        resetBtn.style.display = 'inline-block';
                    }

                    summaryBox.style.background = matchedCount > 0 ? '#eff6ff' : '#fef2f2';
                    summaryBox.style.borderColor = matchedCount > 0 ? '#bfdbfe' : '#fecaca';

                    const safeQuery = rawQuery.replace(/</g, '<').replace(/>/g, '>');
                    const label = matchedCount === 1 ? 'result' : 'results';
                    countText.innerHTML = `Found <strong>${matchedCount}</strong> ${label} (out of ${totalResidents} total residents) for "<strong>${safeQuery}</strong>"`;
                }

                searchForm.addEventListener('submit', function (e) {
                    e.preventDefault();
                    filterResidents();
                });

                if (resetBtn) {
                    resetBtn.addEventListener('click', function () {
                        searchInput.value = '';
                        filterResidents();
                        searchInput.focus();
                    });
                }
            });
        </script>
    </section>

    @if (! ($isBhw ?? false))
        <!-- REQUESTS TAB (SUPER ADMIN & STAFF ONLY) -->
        <section class="tab-panel {{ in_array(($activeTab ?? ''), ['requests', 'documents']) ? 'active' : '' }}" data-tab-panel="requests">
            @if (session('status'))
                <div style="padding: 12px 16px; background: #ecfdf5; border-left: 4px solid #10b981; color: #065f46; border-radius: 8px; margin-bottom: 20px;">
                    {{ session('status') }}
                </div>
            @endif

            <article class="card" style="width: 100%;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div>
                        <h2 style="margin: 0; font-size: 1.35rem;">Document Issuance Requests</h2>
                        <p style="color: #64748b; font-size: 0.85rem; margin-top: 4px;">Monitor, review, and issue barangay clearances, indigency certificates, and permits.</p>
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; color: #475569;">
                                <th style="padding: 12px 10px;">Req ID</th>
                                <th style="padding: 12px 10px;">Resident Name</th>
                                <th style="padding: 12px 10px;">Birthday</th>
                                <th style="padding: 12px 10px;">Address</th>
                                <th style="padding: 12px 10px; text-align: center;">Years Stayed</th>
                                <th style="padding: 12px 10px;">Document Type</th>
                                <th style="padding: 12px 10px;">Purpose</th>
                                <th style="padding: 12px 10px;">Requested On</th>
                                <th style="padding: 12px 10px; text-align: center;">Status</th>
                                <th style="padding: 12px 10px; text-align: center;">Update Status</th>
                                <th style="padding: 12px 10px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $docList = $pendingDocumentRequests ?? [];
                            @endphp

                            @forelse ($docList as $doc)
                                @php
                                    $status = $doc->Status ?? 'Pending';
                                    $statusStyles = [
                                        'Pending'      => 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;',
                                        'For Pick Up'  => 'background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe;',
                                        'Released'     => 'background: #dcfce7; color: #166534; border: 1px solid #bbf7d0;',
                                        'Not Approved' => 'background: #fee2e2; color: #991b1b; border: 1px solid #fecaca;',
                                    ];
                                    $badgeStyle = $statusStyles[$status] ?? 'background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;';
                                    $reqId = $doc->Request_ID ?? $doc->id;
                                    $reqDate = $doc->Date_Requested ?? $doc->Request_Date ?? $doc->created_at ?? null;
                                    $birthday = $doc->birthday ?? $doc->Date_of_Birth ?? null;
                                    $address = $doc->full_address ?? $doc->Address ?? 'Barangay Bagumbayan, Daraga, Albay';
                                    $years = $doc->Years_Stayed ?? $doc->years_stayed ?? '—';
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px 10px; font-weight: 700; color: #1e293b; white-space: nowrap;">
                                        #DOC-{{ str_pad($reqId, 3, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 600; color: #0f172a;">
                                        {{ $doc->resident_name ?? 'N/A' }}
                                        @if(!empty($doc->contact ?? $doc->Contact_Number ?? null))
                                            <div style="font-size: 0.75rem; color: #64748b; font-weight: 400;">{{ $doc->contact ?? $doc->Contact_Number }}</div>
                                        @endif
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; white-space: nowrap;">
                                        {{ !empty($birthday) ? \Carbon\Carbon::parse($birthday)->format('M d, Y') : '—' }}
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; max-width: 180px;">
                                        {{ $address }}
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; text-align: center; white-space: nowrap;">
                                        {{ is_numeric($years) ? $years . ' ' . \Illuminate\Support\Str::plural('yr', $years) : $years }}
                                    </td>
                                    <td style="padding: 12px 10px; font-weight: 600; color: #334155; white-space: nowrap;">
                                        {{ $doc->document_name ?? $doc->Document_Type ?? 'Barangay Document' }}
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; max-width: 180px;">
                                        {{ $doc->Purpose ?? $doc->purpose ?? 'General Use' }}
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; white-space: nowrap;">
                                        {{ !empty($reqDate) ? \Carbon\Carbon::parse($reqDate)->format('M d, Y h:i A') : '—' }}
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center; white-space: nowrap;">
                                        <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; {{ $badgeStyle }}">
                                            {{ $status }}
                                        </span>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center; white-space: nowrap;">
                                        <form action="{{ route('admin.documents.update-status') }}" method="POST" style="display: inline-flex; gap: 4px; align-items: center;">
                                            @csrf
                                            <input type="hidden" name="request_id" value="{{ $reqId }}">

                                            @if ($status !== 'Pending')
                                                <button type="submit" name="status" value="Pending" style="background: #eab308; color: #fff; border: 0; border-radius: 6px; padding: 4px 8px; font-size: 0.72rem; font-weight: 600; cursor: pointer;">
                                                    Pending
                                                </button>
                                            @endif

                                            @if ($status !== 'For Pick Up')
                                                <button type="submit" name="status" value="For Pick Up" style="background: #2563eb; color: #fff; border: 0; border-radius: 6px; padding: 4px 8px; font-size: 0.72rem; font-weight: 600; cursor: pointer;">
                                                    For Pick Up
                                                </button>
                                            @endif

                                            @if ($status !== 'Released')
                                                <button type="submit" name="status" value="Released" style="background: #16a34a; color: #fff; border: 0; border-radius: 6px; padding: 4px 8px; font-size: 0.72rem; font-weight: 600; cursor: pointer;">
                                                    Release
                                                </button>
                                            @endif

                                            @if ($status !== 'Not Approved')
                                                <button type="submit" name="status" value="Not Approved" onclick="return confirm('Mark this request as Not Approved?');" style="background: #ef4444; color: #fff; border: 0; border-radius: 6px; padding: 4px 8px; font-size: 0.72rem; font-weight: 600; cursor: pointer;">
                                                    Decline
                                                </button>
                                            @endif
                                        </form>
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center; white-space: nowrap;">
                                        <a href="{{ route('admin.documents.print', $reqId) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; background: #0284c7; color: #ffffff; text-decoration: none; border-radius: 6px; font-size: 0.75rem; font-weight: 600;">
                                            🖨️ Print
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="11" style="padding: 32px; text-align: center; color: #94a3b8; font-style: italic;">
                                        No document requests submitted yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    @endif

    <!-- EVENTS TAB (ALL ROLES) -->
    <section class="tab-panel {{ in_array(($activeTab ?? 'overview'), ['events', 'events-attendees']) ? 'active' : '' }}" data-tab-panel="events">
        <!-- 1. UPPER PART: Public Activity Attendance / Enlisted Residents Log -->
        <article class="card" style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                <div>
                    <p class="eyebrow" style="margin: 0; color: #64748b; font-size: 0.85rem; font-weight: 600; text-transform: uppercase;">Public Activity Attendance</p>
                    <h2 style="margin: 4px 0 0 0; font-size: 1.35rem;">Enlisted Residents / RSVPs</h2>
                </div>

                <!-- Filter by Event Dropdown -->
                <form method="GET" action="{{ route('admin.dashboard') }}" style="display: flex; gap: 8px; align-items: center;">
                    <input type="hidden" name="tab" value="events">
                    
                    <label for="event_filter" style="font-weight: 600; font-size: 0.85rem; color: #475569;">Filter Event:</label>
                    <select name="event_filter" id="event_filter" onchange="this.form.submit()" style="padding: 8px 12px; border-radius: 8px; border: 1px solid #cbd5e1; font: inherit; font-size: 0.85rem; background: #fff;">
                        <option value="">-- All Events ({{ $eventRegistrations->count() }}) --</option>
                        @foreach ($eventsList as $evt)
                            <option value="{{ $evt->Event_ID }}" {{ (string)$selectedEventFilter === (string)$evt->Event_ID ? 'selected' : '' }}>
                                {{ $evt->Event_Name }} ({{ \Carbon\Carbon::parse($evt->Event_Date)->format('M d, Y') }})
                            </option>
                        @endforeach
                    </select>

                    @if ($selectedEventFilter)
                        <a href="{{ route('admin.dashboard', ['tab' => 'events']) }}" class="button secondary" style="padding: 6px 12px; font-size: 0.85rem; border-radius: 6px; text-decoration: none; color: #ef4444; border: 1px solid #fca5a5;">
                            Clear
                        </a>
                    @endif
                </form>
            </div>

            @if ($eventRegistrations->isEmpty())
                <p style="color: #94a3b8; font-style: italic; margin-top: 12px; padding: 20px; text-align: center;">No residents have enlisted for this activity yet.</p>
            @else
                <div style="overflow-x: auto;">
                    <table class="table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 2px solid #e2e8f0; color: #475569;">
                                <th style="padding: 10px;">Name</th>
                                <th style="padding: 10px;">Birthday</th>
                                <th style="padding: 10px; text-align: center;">Age</th>
                                <th style="padding: 10px;">Event Enlisted</th>
                                <th style="padding: 10px;">Purok</th>
                                <th style="padding: 10px;">Address</th>
                                <th style="padding: 10px;">Contact Number</th>
                                <th style="padding: 10px;">Enlisted At</th>
                                <th style="padding: 10px; text-align: center;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($eventRegistrations as $reg)
                                @php
                                    $bday = !empty($reg->Date_of_Birth) ? \Carbon\Carbon::parse($reg->Date_of_Birth) : null;
                                    $age = $bday ? $bday->age : '—';
                                    $purok = $reg->Zone_Purok ?? 'Purok 1';
                                    $houseNum = $reg->House_Number ? '#'.$reg->House_Number.', ' : '';
                                    $fullAddress = $houseNum . $purok . ', Bagumbayan, Daraga, Albay';
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px 10px; font-weight: 600; color: #0f172a; white-space: nowrap;">
                                        {{ $reg->Last_Name }}, {{ $reg->First_Name }} {{ $reg->Middle_Name ?? '' }}
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; white-space: nowrap;">
                                        {{ $bday ? $bday->format('M d, Y') : '—' }}
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center; color: #334155; font-weight: 600;">
                                        {{ $age }}
                                    </td>
                                    <td style="padding: 12px 10px; color: #1e293b;">
                                        <strong>{{ $reg->Event_Name }}</strong><br>
                                        <span style="font-size: 0.78rem; color: #64748b;">{{ \Carbon\Carbon::parse($reg->Event_Date)->format('M d, Y g:i A') }}</span>
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; white-space: nowrap;">
                                        {{ $purok }}
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; max-width: 200px;">
                                        {{ $fullAddress }}
                                    </td>
                                    <td style="padding: 12px 10px; color: #475569; white-space: nowrap;">
                                        {{ $reg->Contact_Number ?? 'N/A' }}
                                    </td>
                                    <td style="padding: 12px 10px; font-size: 0.82rem; color: #64748b; white-space: nowrap;">
                                        {{ \Carbon\Carbon::parse($reg->Date_Registered)->format('M d, Y h:i A') }}
                                    </td>
                                    <td style="padding: 12px 10px; text-align: center; white-space: nowrap;">
                                        <span style="display: inline-block; padding: 4px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0;">
                                            {{ $reg->Attendance_Status ?? 'Confirmed' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>

        <!-- 2. LOWER PART: Schedule New Activity & Manage Scheduled Activities -->
        <section class="panels" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 24px;">
            <!-- Schedule New Activity Card -->
            <article class="card">
                <h2 style="font-size: 1.25rem; margin-bottom: 8px;">Schedule New Activity</h2>
                <p class="subtext" style="color: #64748b; font-size: 0.85rem; margin-bottom: 16px;">Publish a new barangay assembly, vaccination drive, or outreach program.</p>
                
                @if (session('status'))
                    <p class="badge good" style="margin-bottom: 16px;">{{ session('status') }}</p>
                @endif

                <form class="admin-form" method="POST" action="{{ route('admin.events.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="active_tab" value="events">
                    <div class="form-grid">
                        <label class="form-field">Event title
                            <input name="event_name" value="{{ old('event_name') }}" placeholder="e.g. Barangay Clean-up Drive" required>
                        </label>
                        <label class="form-field">Venue
                            <input name="location" value="{{ old('location') }}" placeholder="e.g. Covered Court" required>
                        </label>
                        <label class="form-field">Start date & time
                            <input type="datetime-local" name="event_date" value="{{ old('event_date') }}" required>
                        </label>
                        <label class="form-field">End date & time <span style="font-weight: 400; color: var(--muted);">(optional)</span>
                            <input type="datetime-local" name="end_date" value="{{ old('end_date') }}">
                        </label>
                        <label class="form-field">Available slots
                            <input type="number" name="available_slots" min="1" value="{{ old('available_slots', 50) }}" placeholder="e.g. 50" required>
                        </label>
                        <label class="form-field">Cover image <span style="font-weight: 400; color: var(--muted);">(optional)</span>
                            <input type="file" name="cover_image" accept="image/*">
                        </label>
                    </div>
                    <label class="form-field" style="margin-top: 16px; display: block;">Summary
                        <textarea name="summary" rows="3" placeholder="Brief event description">{{ old('summary') }}</textarea>
                    </label>
                    @if ($errors->any())
                        <div class="badge alert" style="margin-top: 16px;">{{ $errors->first() }}</div>
                    @endif
                    <button type="submit" class="form-submit" style="margin-top: 16px;">Save & Publish Event</button>
                </form>
            </article>

            <!-- Scheduled Activities Table (Edit / Delete) -->
            <article class="card">
                <h2 style="font-size: 1.25rem; margin-bottom: 8px;">Scheduled Activities</h2>
                <p class="subtext" style="color: #64748b; font-size: 0.85rem; margin-bottom: 16px;">Active programs, live slots filled, and event modifications.</p>
                <div class="table-wrap" style="overflow-x: auto;">
                    <table class="table" style="width: 100%; border-collapse: collapse; font-size: 0.85rem;">
                        <thead>
                            <tr style="border-bottom: 2px solid #e2e8f0; color: #475569; text-align: left;">
                                <th style="padding: 10px;">ID</th>
                                <th style="padding: 10px;">Title</th>
                                <th style="padding: 10px;">Schedule</th>
                                <th style="padding: 10px;">Venue</th>
                                <th style="padding: 10px; text-align: center;">Slots</th>
                                <th style="padding: 10px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($events as $event)
                                @php
                                    $eventId = $event->Event_ID ?? $event->id ?? null;
                                    $eventTitle = $event->Event_Name ?? $event->title ?? 'Untitled Event';
                                    $venue = $event->Location ?? $event->venue ?? 'TBA';
                                    $capacity = (int)($event->Available_Slots ?? $event->available_slots ?? 0);
                                    $registered = (int)($event->registered_count ?? 0);
                                    
                                    $startDate = $event->Event_Date ? \Carbon\Carbon::parse($event->Event_Date)->format('M d, Y') : ($event->date ?? 'N/A');
                                    $startTime = $event->Event_Date ? \Carbon\Carbon::parse($event->Event_Date)->format('g:i A') : (!empty($event->time) ? \Carbon\Carbon::parse($event->time)->format('g:i A') : '');
                                    
                                    $isFull = $capacity > 0 && $registered >= $capacity;
                                @endphp
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 10px; font-weight: 700; color: #1e293b;">
                                        #EV-{{ str_pad($eventId, 3, '0', STR_PAD_LEFT) }}
                                    </td>
                                    <td style="padding: 10px; font-weight: 600; color: #0f172a;">
                                        {{ $eventTitle }}
                                    </td>
                                    <td style="padding: 10px; color: #475569; white-space: nowrap;">
                                        {{ $startDate }}<br><small style="color: #64748b;">{{ $startTime }}</small>
                                    </td>
                                    <td style="padding: 10px; color: #475569;">
                                        {{ $venue }}
                                    </td>
                                    <td style="padding: 10px; text-align: center; white-space: nowrap;">
                                        <span class="badge {{ $isFull ? 'alert' : 'good' }}" style="padding: 3px 8px; border-radius: 6px; font-size: 0.75rem;">
                                            {{ $registered }} / {{ $capacity }}
                                        </span>
                                    </td>
                                    <td style="padding: 10px; text-align: center; white-space: nowrap;">
                                        <div style="display: inline-flex; gap: 6px; align-items: center;">
                                            <a href="{{ route('admin.events.print', $eventId) }}" target="_blank" rel="noopener" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; background: #0284c7; color: #ffffff; text-decoration: none; border-radius: 4px; font-size: 0.75rem; font-weight: 600;">
                                                🖨️ Print
                                            </a>
                                            <a href="{{ route('admin.events.edit', $eventId) }}" class="button secondary" style="padding: 4px 10px; font-size: 0.75rem;">
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('admin.events.destroy', $eventId) }}" onsubmit="return confirm('Delete this event?');" style="margin: 0;">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="active_tab" value="events">
                                                <button type="submit" class="form-submit" style="padding: 4px 10px; background: #b45142; color: #fff; font-size: 0.75rem; border: none; border-radius: 4px; cursor: pointer;">
                                                    Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #94a3b8; padding: 20px;">No events scheduled yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>
    </section>

    @if ($isSuperAdmin ?? false)
        <!-- ACCOUNTS TAB (SUPER ADMIN ONLY) -->
        <section class="tab-panel {{ ($activeTab ?? '') === 'accounts' ? 'active' : '' }}" data-tab-panel="accounts">
            @if (session('status'))
                <div style="padding: 12px 16px; background: #ecfdf5; border-left: 4px solid #10b981; color: #065f46; border-radius: 8px; margin-bottom: 20px;">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->has('super_admin_password') || $errors->has('new_password') || $errors->has('username') || $errors->has('password'))
                <div style="padding: 12px 16px; background: #fef2f2; border-left: 4px solid #ef4444; color: #991b1b; border-radius: 8px; margin-bottom: 20px;">
                    <ul style="margin: 0; padding-left: 18px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <section class="panels">
                <!-- Existing Barangay Official Accounts Table -->
                <article class="card">
                    <div style="margin-bottom: 16px;">
                        <h2 style="margin: 0;">Barangay Official Accounts</h2>
                        <p class="subtext">Manage system access for barangay officials and reset account passwords.</p>
                    </div>

                    <div class="table-wrap" style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>User ID</th>
                                    <th>Full Name</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th style="text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($officialAccounts ?? [] as $account)
                                    <tr>
                                        <td><strong>#{{ $account->User_ID }}</strong></td>
                                        <td>{{ $account->Full_Name ?? 'N/A' }}</td>
                                        <td>{{ $account->Username }}</td>
                                        <td>
                                            <span class="badge good">{{ $account->Role ?? 'Official' }}</span>
                                        </td>
                                        <td style="text-align: center;">
                                            <button type="button"
                                                class="form-submit"
                                                style="padding: 6px 12px; font-size: 0.78rem; background: #d97706;"
                                                onclick="openPasswordModal({{ $account->User_ID }}, '{{ addslashes($account->Full_Name ?? $account->Username) }}')">
                                                Change Password
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="text-align: center; color: #64748b; padding: 20px;">No official accounts found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>

                <!-- Create New Barangay Official Account Form -->
                <article class="card">
                    <h2>Create Official Account</h2>
                    <p class="subtext" style="margin-bottom: 16px;">Register a new barangay official account. Requires your Super Admin password to authorize.</p>

                    <form class="admin-form" method="POST" action="{{ route('admin.accounts.store') }}">
                        @csrf
                        <span class="form-section-label">Account Details</span>
                        <div class="form-grid">
                            <label class="form-field">Full name
                                <input type="text" name="full_name" value="{{ old('full_name') }}" placeholder="e.g. Hon. Juan Dela Cruz" required>
                            </label>
                            <label class="form-field">Username
                                <input type="text" name="username" value="{{ old('username') }}" placeholder="e.g. sec_juan" required>
                            </label>
                            <label class="form-field">Official Role
                                <select name="role" required style="padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font: inherit;">
                                    <option value="Barangay Secretary">Barangay Secretary</option>
                                    <option value="Barangay Treasurer">Barangay Treasurer</option>
                                    <option value="Barangay Kagawad">Barangay Kagawad</option>
                                    <option value="Administrative Clerk">Administrative Clerk</option>
                                    <option value="BHW">Barangay Health Worker (BHW)</option>
                                </select>
                            </label>
                            <label class="form-field">Account Password
                                <input type="password" name="password" minlength="8" placeholder="Minimum 8 characters" required>
                            </label>
                            <label class="form-field">Confirm Account Password
                                <input type="password" name="password_confirmation" minlength="8" placeholder="Re-enter new account password" required>
                            </label>
                        </div>

                        <span class="form-section-label" style="color: #92400e;">Super Admin Verification</span>
                        <div class="form-grid">
                            <label class="form-field" style="color: #92400e;">Your Super Admin Password
                                <input type="password" name="super_admin_password" placeholder="Enter your current password to confirm" required style="border-color: #f59e0b; background: #fffbeb;">
                            </label>
                        </div>

                        <button type="submit" class="form-submit" style="margin-top: 16px;">Create Official Account</button>
                    </form>
                </article>
            </section>
            <!-- INCIDENT SEVERITY GOVERNANCE (PUNONG BARANGAY / SUPER ADMIN ONLY) -->
            <section class="panels" style="margin-top: 24px;">
                <!-- Card 1: Manage Preset Severity Levels (Add New / Edit Rank & Color) -->
                <article class="card">
                    <div style="margin-bottom: 16px;">
                        <h2 style="margin: 0;">Incident Severity Presets</h2>
                        <p class="subtext">Define custom severity tiers (e.g., Minor, Low, Medium, High, Critical) and their priority ranking weight.</p>
                    </div>

                    @if ($errors->has('severity_config'))
                        <p class="badge alert" style="margin-bottom: 12px;">{{ $errors->first('severity_config') }}</p>
                    @endif

                    <!-- Add New Preset Severity Form -->
                    <form class="admin-form" method="POST" action="{{ route('admin.severities.store') }}" style="margin-bottom: 20px; padding-bottom: 18px; border-bottom: 1px solid #e2e8f0;">
                        @csrf
                        <span class="form-section-label">Add New Preset Severity</span>
                        <div class="form-grid">
                            <label class="form-field">Severity Name
                                <input type="text" name="name" placeholder="e.g. Minor or Emergency" required>
                            </label>
                            <label class="form-field">Priority Rank (1 = Lowest, 10 = Highest)
                                <input type="number" name="rank_order" min="1" max="10" value="3" required>
                            </label>
                            <label class="form-field">Badge Color
                                <select name="color_theme" style="padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font: inherit;">
                                    <option value="red">Red (Critical / Emergency)</option>
                                    <option value="orange">Orange (High)</option>
                                    <option value="yellow" selected>Yellow (Medium)</option>
                                    <option value="green">Green (Low / Minor)</option>
                                    <option value="blue">Blue (Informational)</option>
                                    <option value="slate">Gray (Neutral)</option>
                                </select>
                            </label>
                        </div>
                        <button type="submit" class="form-submit" style="margin-top: 12px;">Add Preset Severity</button>
                    </form>

                    <!-- Existing Preset Severities Table (Editable Inline) -->
                    <div class="table-wrap" style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Severity Label</th>
                                    <th>Rank Weight</th>
                                    <th>Badge Color</th>
                                    <th style="text-align: center;">Save</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($severityPresets ?? [] as $preset)
                                    @php
                                        $presetFormId = 'preset-form-' . $preset->Severity_ID;
                                    @endphp
                                    <tr>
                                        <td>
                                            <form id="{{ $presetFormId }}" method="POST" action="{{ route('admin.severities.update') }}" style="margin: 0;">
                                                @csrf
                                                <input type="hidden" name="severity_id" value="{{ $preset->Severity_ID }}">
                                                <input type="text" name="name" value="{{ $preset->Name }}" required style="padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; font-size: 0.82rem; width: 130px;">
                                            </form>
                                        </td>
                                        <td>
                                            <input type="number" form="{{ $presetFormId }}" name="rank_order" min="1" max="10" value="{{ $preset->Rank_Order }}" required style="padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; font-size: 0.82rem; width: 70px;">
                                        </td>
                                        <td>
                                            <select form="{{ $presetFormId }}" name="color_theme" style="padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; font-size: 0.82rem;">
                                                @foreach (['red' => 'Red', 'orange' => 'Orange', 'yellow' => 'Yellow', 'green' => 'Green', 'blue' => 'Blue', 'slate' => 'Gray'] as $val => $label)
                                                    <option value="{{ $val }}" {{ ($preset->Color_Theme ?? 'yellow') === $val ? 'selected' : '' }}>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td style="text-align: center;">
                                            <button type="submit" form="{{ $presetFormId }}" class="form-submit" style="padding: 6px 12px; font-size: 0.78rem;">Update</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </article>

<!-- Card 2: Add, Edit & Delete Pre-Defined Incident Types + Severity Mapping -->
                <article class="card">
                    <div style="margin-bottom: 16px;">
                        <h2 style="margin: 0;">Pre-Defined Incident Types & Severity Mapping</h2>
                        <p class="subtext">Add, rename, delete, or set the default severity level for pre-defined incident categories.</p>
                    </div>

                    <!-- Add New Pre-Defined Incident Type Form -->
                    <form class="admin-form" method="POST" action="{{ route('admin.incident-types.store') }}" style="margin-bottom: 20px; padding-bottom: 18px; border-bottom: 1px solid #e2e8f0;">
                        @csrf
                        <span class="form-section-label">Add New Pre-Defined Incident Type</span>
                        <div class="form-grid">
                            <label class="form-field">Incident Type Name
                                <input type="text" name="category" placeholder="e.g. Illegal Parking or Theft" required>
                            </label>
                            <label class="form-field">Default Severity
                                <select name="default_severity" style="padding: 10px; border-radius: 8px; border: 1px solid #cbd5e1; font: inherit;">
                                    @foreach ($severityPresets ?? [] as $preset)
                                        <option value="{{ $preset->Name }}" {{ $preset->Name === 'Medium' ? 'selected' : '' }}>
                                            {{ $preset->Name }} (Rank {{ $preset->Rank_Order }})
                                        </option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <button type="submit" class="form-submit" style="margin-top: 12px;">Add Incident Type</button>
                    </form>

                    <!-- Existing Pre-Defined Incident Types Table (Edit Name / Severity / Delete) -->
                    <div class="table-wrap" style="overflow-x: auto;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Pre-Defined Incident Type</th>
                                    <th>Assigned Default Severity</th>
                                    <th style="text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($incidentCategories ?? [] as $cat)
                                    @php
                                        $catId = $cat->Category_Id ?? $cat->Category_ID ?? null;
                                        $assignedSev = $cat->Default_Severity ?? 'Medium';
                                        $formId = 'update-cat-form-' . $catId;
                                    @endphp
                                    <tr>
                                        <td>
                                            <form id="{{ $formId }}" method="POST" action="{{ route('admin.incident-types.severity') }}" style="margin: 0;">
                                                @csrf
                                                <input type="hidden" name="category_id" value="{{ $catId }}">
                                                <input type="text" name="category" value="{{ $cat->Category }}" required style="padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; font-size: 0.84rem; font-weight: 600; width: 100%; min-width: 170px;">
                                            </form>
                                        </td>
                                        <td>
                                            <select name="default_severity" form="{{ $formId }}" style="padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; font-size: 0.82rem; font-weight: 600;">
                                                @foreach ($severityPresets ?? [] as $preset)
                                                    <option value="{{ $preset->Name }}" {{ strcasecmp($assignedSev, $preset->Name) === 0 ? 'selected' : '' }}>
                                                        {{ $preset->Name }} (Rank {{ $preset->Rank_Order }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td style="text-align: center; white-space: nowrap;">
                                            <div style="display: inline-flex; gap: 6px; align-items: center;">
                                                <button type="submit" form="{{ $formId }}" class="form-submit" style="padding: 6px 12px; font-size: 0.78rem;">
                                                    Save
                                                </button>
                                                <form method="POST" action="{{ route('admin.incident-types.destroy', $catId) }}" onsubmit="return confirm('Delete incident type "{{ addslashes($cat->Category) }}"?');" style="margin: 0;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" style="padding: 6px 10px; background: #dc2626; color: #ffffff; border: none; border-radius: 6px; font: inherit; font-size: 0.78rem; font-weight: 600; cursor: pointer;">
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" style="text-align: center; color: #64748b; padding: 20px;">No pre-defined incident categories found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>
        </section>

        <!-- Password Change & Super Admin Re-Verification Modal -->
        <div id="passwordResetModal" style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.6); align-items: center; justify-content: center; padding: 16px;">
            <div class="card" style="max-width: 440px; width: 100%; background: #ffffff; padding: 24px; border-radius: 12px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.2);">
                <h2 style="margin: 0 0 6px 0; font-size: 1.2rem;">Change Official Account Password</h2>
                <p class="subtext" style="margin: 0 0 16px 0;">
                    Updating password for: <strong id="modalTargetName" style="color: #0f172a;"></strong>
                </p>

                <form class="admin-form" method="POST" action="{{ route('admin.accounts.changePassword') }}">
                    @csrf
                    <input type="hidden" name="target_user_id" id="modalTargetUserId">

                    <div class="form-grid" style="grid-template-columns: 1fr;">
                        <label class="form-field">New Password
                            <input type="password" name="new_password" minlength="8" placeholder="Minimum 8 characters" required>
                        </label>

                        <label class="form-field">Confirm New Password
                            <input type="password" name="new_password_confirmation" minlength="8" placeholder="Re-enter new password" required>
                        </label>

                        <div style="padding: 12px; background: #fffbeb; border: 1px solid #fcd34d; border-radius: 8px; margin-top: 4px;">
                            <label class="form-field" style="color: #92400e; margin: 0;">
                                Security Verification: Enter Your Current Password
                                <input type="password" name="super_admin_password" placeholder="Your logged-in password" required style="margin-top: 6px; border-color: #f59e0b; background: #ffffff;">
                            </label>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                        <button type="button" onclick="closePasswordModal()" class="button secondary" style="padding: 8px 16px; border-radius: 6px; cursor: pointer;">
                            Cancel
                        </button>
                        <button type="submit" class="form-submit" style="padding: 8px 16px;">
                            Verify & Update Password
                        </button>
                    </div>
                </form>
                
            </div>
        </div>

        <script>
            function openPasswordModal(userId, fullName) {
                document.getElementById('modalTargetUserId').value = userId;
                document.getElementById('modalTargetName').textContent = fullName;
                document.getElementById('passwordResetModal').style.display = 'flex';
            }

            function closePasswordModal() {
                document.getElementById('passwordResetModal').style.display = 'none';
            }
        </script>
    @endif
@endsection
