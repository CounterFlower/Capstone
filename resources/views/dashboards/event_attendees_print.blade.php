<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Attendance Sheet - {{ $event->Event_Name }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 15mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #0f172a;
            margin: 0;
            padding: 20px;
            background: #f1f5f9;
        }
        .sheet {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 28px 32px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 14px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-print {
            background: #0284c7;
            color: #ffffff;
            border: none;
            padding: 9px 18px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
        }
        .btn-back {
            background: #ffffff;
            color: #334155;
            border: 1px solid #cbd5e1;
            padding: 8px 14px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #1e293b;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header p {
            margin: 2px 0;
            font-size: 0.82rem;
            color: #334155;
        }
        .header h1 {
            margin: 6px 0 2px 0;
            font-size: 1.15rem;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #0f172a;
        }
        .header h2 {
            margin: 8px 0 0 0;
            font-size: 1rem;
            text-transform: uppercase;
            color: #1e3a8a;
            letter-spacing: 0.05em;
        }
        .event-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 20px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 18px;
            font-size: 0.84rem;
        }
        .event-meta div strong {
            color: #1e293b;
            display: inline-block;
            min-width: 115px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
            margin-bottom: 28px;
        }
        th, td {
            border: 1px solid #64748b;
            padding: 8px 7px;
            text-align: left;
            vertical-align: middle;
        }
        th {
            background: #e2e8f0;
            font-weight: 700;
            color: #0f172a;
            text-transform: uppercase;
            font-size: 0.72rem;
            letter-spacing: 0.03em;
        }
        .text-center {
            text-align: center;
        }
        .sig-box {
            min-width: 115px;
            height: 26px;
        }
        .signatories {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 34px;
            font-size: 0.84rem;
        }
        .sig-block {
            text-align: center;
        }
        .sig-line {
            margin-top: 42px;
            border-top: 1px solid #0f172a;
            padding-top: 5px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .sig-role {
            font-size: 0.76rem;
            color: #475569;
        }
        .footer-note {
            margin-top: 24px;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
            font-size: 0.72rem;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                border: none;
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('admin.dashboard', ['tab' => 'events']) }}" class="btn-back">← Back to Events</a>
        <button type="button" onclick="window.print()" class="btn-print">🖨️ Print Attendance Sheet</button>
    </div>

    <div class="sheet">
        <div class="header">
            <p>Republic of the Philippines</p>
            <p>Province of Albay • Municipality of Daraga</p>
            <h1>Barangay Bagumbayan</h1>
            <p>Office of the Sangguniang Barangay</p>
            <h2>Official Event Registration & Attendance Sheet</h2>
        </div>

        @php
            $startDate = ! empty($event->Event_Date)
                ? \Carbon\Carbon::parse($event->Event_Date)->format('F d, Y \a\t g:i A')
                : 'TBA';
            $capacity = (int) ($event->Available_Slots ?? 0);
            $totalEnlisted = $attendees->count();
        @endphp

        <div class="event-meta">
            <div><strong>Event Title:</strong> {{ $event->Event_Name }}</div>
            <div><strong>Event Code:</strong> #EV-{{ str_pad((string) $event->Event_ID, 3, '0', STR_PAD_LEFT) }}</div>
            <div><strong>Date & Time:</strong> {{ $startDate }}</div>
            <div><strong>Venue:</strong> {{ $event->Location ?? 'Barangay Covered Court' }}</div>
            <div><strong>Total Enlisted:</strong> {{ $totalEnlisted }} {{ $capacity > 0 ? "/ {$capacity} slots" : 'residents' }}</div>
            <div><strong>Date Printed:</strong> {{ now()->format('M d, Y h:i A') }}</div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 36px;">#</th>
                    <th>Full Name</th>
                    <th class="text-center" style="width: 48px;">Age</th>
                    <th>Purok / Address</th>
                    <th style="width: 110px;">Contact No.</th>
                    <th class="text-center" style="width: 85px;">Status</th>
                    <th class="text-center" style="width: 125px;">Signature</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($attendees as $index => $person)
                    @php
                        $fullName = trim(implode(' ', array_filter([
                            ($person->Last_Name ? $person->Last_Name . ',' : ''),
                            $person->First_Name ?? '',
                            $person->Middle_Name ?? '',
                        ])));
                        $age = ! empty($person->Date_of_Birth)
                            ? \Carbon\Carbon::parse($person->Date_of_Birth)->age
                            : '—';
                        $house = ! empty($person->House_Number) ? '#' . $person->House_Number . ', ' : '';
                        $purok = $person->Zone_Purok ?? 'Bagumbayan';
                    @endphp
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td style="font-weight: 600;">{{ $fullName ?: 'Unknown Resident' }}</td>
                        <td class="text-center">{{ $age }}</td>
                        <td>{{ $house . $purok }}</td>
                        <td>{{ $person->Contact_Number ?? 'N/A' }}</td>
                        <td class="text-center">{{ $person->Attendance_Status ?? 'Confirmed' }}</td>
                        <td class="sig-box"></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 20px; color: #64748b; font-style: italic;">
                            No residents have registered for this event yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="signatories">
            <div class="sig-block">
                <div style="text-align: left; font-size: 0.78rem; color: #475569;">Prepared by:</div>
                <div class="sig-line">{{ $staffName }}</div>
                <div class="sig-role">{{ $staffRole }}</div>
            </div>
            <div class="sig-block">
                <div style="text-align: left; font-size: 0.78rem; color: #475569;">Noted & Approved by:</div>
                <div class="sig-line">{{ $captainName }}</div>
                <div class="sig-role">Punong Barangay</div>
            </div>
        </div>

        <div class="footer-note">
            <span>Barangay Bagumbayan Management Information System</span>
            <span>Generated on {{ now()->format('Y-m-d H:i') }}</span>
        </div>
    </div>
</body>
</html>
