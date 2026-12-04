@extends('layouts.public')

@section('content')
    <section class="section">
        <div class="section-head">
            <div>
                <p class="eyebrow">Public Service Module</p>
                <h2>Document Requests</h2>
            </div>
            <a class="button secondary" href="{{ route('home') }}">Back to Home</a>
        </div>

        <!-- Track Document Request Status Card -->
        <article class="card" style="margin-bottom: 24px; border: 1px solid var(--line); background: #ffffff;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
                <div style="flex: 1; min-width: 260px;">
                    <p class="eyebrow compact" style="margin-bottom: 4px;">Request Status Tracker</p>
                    <h3 style="margin: 0 0 6px 0; color: var(--primary); font-size: 1.2rem;">Track Your Document Request</h3>
                    <p style="margin: 0; font-size: 0.88rem; color: var(--muted);">
                        Enter your Request ID (e.g., <strong>DOC-001</strong> or <strong>1</strong>) to check if your document is <strong>Pending</strong>, <strong>For Pick Up</strong>, <strong>Released</strong>, or <strong>Declined</strong>.
                    </p>
                </div>

                <form id="trackDocumentForm" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; flex: 1; min-width: 280px; justify-content: flex-end;">
                    <input
                        type="text"
                        id="trackRequestIdInput"
                        placeholder="Enter Request ID (e.g. DOC-001)"
                        required
                        style="flex: 1; min-width: 200px; max-width: 280px; min-height: 44px; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font: inherit;"
                    >
                    <button
                        type="submit"
                        id="trackSubmitBtn"
                        class="button primary"
                        style="min-height: 44px; padding: 10px 20px; cursor: pointer;"
                    >
                        Check Status
                    </button>
                </form>
            </div>

            <!-- Live Lookup Result Container -->
            <div id="trackResultBox" style="display: none; margin-top: 16px; padding: 16px; border-radius: 12px; border: 1px solid #e2e8f0; background: #f8fafc;"></div>
        </article>

        <!-- Document Type Selector Cards -->
        <div class="service-grid" id="document-selector-grid" style="cursor: pointer;">
            <article class="service-card doc-tab-btn" 
                     data-doctype="Barangay Clearance" 
                     style="transition: all 0.2s ease; border: 2px solid transparent; user-select: none;">
                <h3>Barangay Clearance</h3>
                <p>General-purpose certification for local records, employment, and legal transactions.</p>
                <span class="badge-select" style="display: inline-block; margin-top: 10px; font-size: 0.78rem; font-weight: 700; color: #1A365D; background: rgba(43, 108, 176, 0.12); padding: 4px 10px; border-radius: 999px;">Click to Select ↓</span>
            </article>

            <article class="service-card doc-tab-btn" 
                     data-doctype="Certificate of Residency" 
                     style="transition: all 0.2s ease; border: 2px solid transparent; user-select: none;">
                <h3>Certificate of Residency</h3>
                <p>Proof of bona fide residency within Barangay Bagumbayan for utility or bank requirements.</p>
                <span class="badge-select" style="display: inline-block; margin-top: 10px; font-size: 0.78rem; font-weight: 700; color: #1A365D; background: rgba(43, 108, 176, 0.12); padding: 4px 10px; border-radius: 999px;">Click to Select ↓</span>
            </article>

            <article class="service-card doc-tab-btn" 
                     data-doctype="Business Endorsement" 
                     style="transition: all 0.2s ease; border: 2px solid transparent; user-select: none;">
                <h3>Business Endorsement</h3>
                <p>Barangay endorsement and clearances for micro-enterprises, sari-sari stores, and permits.</p>
                <span class="badge-select" style="display: inline-block; margin-top: 10px; font-size: 0.78rem; font-weight: 700; color: #1A365D; background: rgba(43, 108, 176, 0.12); padding: 4px 10px; border-radius: 999px;">Click to Select ↓</span>
            </article>
        </div>

        <!-- Form Section -->
        <section class="section" id="request-slip-section" style="margin-top: 24px;">
            <div class="content-grid request-layout">
                <article class="card form-card">
                    <div class="card-header" style="border-bottom: 1px solid var(--line); padding-bottom: 14px; margin-bottom: 20px;">
                        <div>
                            <p class="eyebrow compact">Official Request Slip</p>
                            <h3 id="dynamic-doc-title" style="margin: 4px 0 0; color: var(--primary); font-size: 1.35rem;">
                                Requesting: Barangay Clearance
                            </h3>
                        </div>
                    </div>

                    @if (session('status') && ! session('document_submitted'))
                        <div class="status-box success">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="status-box error">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('public.documents.submit') }}" class="request-form">
                        @csrf

                        <!-- Hidden Document Type Field Populated by the Selected Tab -->
                        <input type="hidden" name="document_type" id="selected_document_type" value="{{ old('document_type', 'Barangay Clearance') }}" required>

                        <div class="form-grid three-col">
                            <label>
                                <span>First Name</span>
                                <input type="text" name="first_name" value="{{ old('first_name') }}" placeholder="Juan" required>
                            </label>
                            <label>
                                <span>Middle Name</span>
                                <input type="text" name="middle_name" value="{{ old('middle_name') }}" placeholder="Optional">
                            </label>
                            <label>
                                <span>Last Name</span>
                                <input type="text" name="last_name" value="{{ old('last_name') }}" placeholder="Dela Cruz" required>
                            </label>
                        </div>

                        <div class="form-grid four-col">
                            <label>
                                <span>Date of Birth</span>
                                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}">
                            </label>
                            <label>
                                <span>Contact Number</span>
                                <input type="text" name="contact_number" value="{{ old('contact_number') }}" placeholder="0917 123 4567">
                            </label>
                            <label>
                                <span>House Number</span>
                                <input type="text" name="house_number" value="{{ old('house_number') }}" placeholder="14">
                            </label>
                            <label>
                                <span>Purok</span>
                                <input type="text" name="purok" value="{{ old('purok') }}" placeholder="Purok 2">
                            </label>
                        </div>

                        <div class="form-grid two-col">
                            <label>
                                <span>Years Stayed in Barangay</span>
                                <input type="number" name="years_stayed" min="0" max="100" value="{{ old('years_stayed') }}" placeholder="5">
                            </label>
                            <label>
                                <span>Specific Purpose</span>
                                <input type="text" name="purpose" value="{{ old('purpose') }}" placeholder="e.g. Job requirement / scholarship / banking" required>
                            </label>
                        </div>

                        <div class="submit-row" style="margin-top: 18px;">
                            <button type="submit" class="button primary" id="submit-doc-btn">
                                Submit Barangay Clearance Request
                            </button>
                        </div>
                    </form>
                </article>

                <aside class="card side-card">
                    <h3>Processing flow</h3>
                    <div class="process-list">
                        <div class="process-step"><strong>1.</strong> Choose document type above.</div>
                        <div class="process-step"><strong>2.</strong> Complete your resident information.</div>
                        <div class="process-step"><strong>3.</strong> Save your Request ID after submission.</div>
                        <div class="process-step"><strong>4.</strong> Track status above and collect upon pickup notice.</div>
                    </div>

                    <div class="info-box" style="margin-top: 20px;">
                        <p class="eyebrow compact">Requirements</p>
                        <ul>
                            <li>Registered resident of Barangay Bagumbayan</li>
                            <li>Clear and accurate purpose</li>
                            <li>Personal pickup with valid ID and Request ID</li>
                        </ul>
                    </div>
                </aside>
            </div>
        </section>
    </section>

    <!-- Submission Confirmation Modal with Request ID -->
    @if (session('document_submitted') || session('submitted_request_id'))
        <div id="docSuccessModal" style="position: fixed; inset: 0; z-index: 9999; background: rgba(15, 23, 42, 0.65); display: flex; align-items: center; justify-content: center; padding: 16px;">
            <div style="background: #ffffff; max-width: 440px; width: 100%; border-radius: 18px; padding: 28px; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
                <div style="width: 56px; height: 56px; margin: 0 auto 14px auto; border-radius: 50%; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; font-weight: 800;">
                    ✓
                </div>
                <h2 style="margin: 0 0 8px 0; font-size: 1.35rem; color: #1A365D;">Request Submitted!</h2>
                <p style="margin: 0 0 16px 0; font-size: 0.9rem; color: #475569; line-height: 1.5;">
                    Your request for <strong>{{ session('submitted_doc_type', 'Barangay Document') }}</strong> has been received. Please save your Request ID below to track its status:
                </p>

                <div style="background: #f1f5f9; border: 2px dashed #2B6CB0; border-radius: 12px; padding: 14px; margin-bottom: 18px;">
                    <span style="display: block; font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.08em; color: #64748b; font-weight: 700;">Your Request ID</span>
                    <strong id="modalReqIdText" style="display: block; font-size: 1.7rem; color: #1A365D; letter-spacing: 0.04em; margin-top: 4px;">
                        {{ session('submitted_request_id') }}
                    </strong>
                    <button type="button" onclick="copyRequestId()" id="copyReqIdBtn" style="margin-top: 8px; padding: 5px 12px; font-size: 0.78rem; background: #e2e8f0; color: #1e293b; border: none; border-radius: 6px; font-weight: 600; cursor: pointer;">
                        Copy Request ID
                    </button>
                </div>

                <button type="button" onclick="closeDocSuccessModal()" class="button primary" style="width: 100%; padding: 12px; font-weight: 700; font-size: 0.95rem; cursor: pointer;">
                    Done
                </button>
            </div>
        </div>
    @endif

    <script>
        function closeDocSuccessModal() {
            const modal = document.getElementById('docSuccessModal');
            if (modal) {
                const reqId = document.getElementById('modalReqIdText')?.textContent.trim();
                const trackInput = document.getElementById('trackRequestIdInput');
                if (reqId && trackInput) {
                    trackInput.value = reqId;
                }
                modal.style.display = 'none';
            }
        }

        function copyRequestId() {
            const reqId = document.getElementById('modalReqIdText')?.textContent.trim();
            const btn = document.getElementById('copyReqIdBtn');
            if (!reqId) return;

            navigator.clipboard.writeText(reqId).then(() => {
                if (btn) {
                    btn.textContent = 'Copied!';
                    btn.style.background = '#dcfce7';
                    btn.style.color = '#166534';
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            // 1. Document Type Selector Tabs
            const tabs = document.querySelectorAll('.doc-tab-btn');
            const hiddenInput = document.getElementById('selected_document_type');
            const dynamicTitle = document.getElementById('dynamic-doc-title');
            const submitBtn = document.getElementById('submit-doc-btn');
            const formSection = document.getElementById('request-slip-section');

            function setActiveDocument(docType, shouldScroll = false) {
                hiddenInput.value = docType;
                dynamicTitle.textContent = 'Requesting: ' + docType;
                submitBtn.textContent = 'Submit ' + docType + ' Request';

                tabs.forEach(tab => {
                    const isCurrent = tab.getAttribute('data-doctype') === docType;
                    const badge = tab.querySelector('.badge-select');
                    if (isCurrent) {
                        tab.style.borderColor = '#2B6CB0';
                        tab.style.boxShadow = '0 0 0 2px rgba(43, 108, 176, 0.25)';
                        tab.style.backgroundColor = '#F7FAFC';
                        if (badge) {
                            badge.textContent = '✓ Currently Selected';
                            badge.style.background = '#2B6CB0';
                            badge.style.color = '#ffffff';
                        }
                    } else {
                        tab.style.borderColor = 'rgba(45, 55, 72, 0.12)';
                        tab.style.boxShadow = 'none';
                        tab.style.backgroundColor = '#ffffff';
                        if (badge) {
                            badge.textContent = 'Click to Select';
                            badge.style.background = 'rgba(43, 108, 176, 0.12)';
                            badge.style.color = '#1A365D';
                        }
                    }
                });

                if (shouldScroll && formSection) {
                    formSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            tabs.forEach(tab => {
                tab.addEventListener('click', function () {
                    const selectedType = this.getAttribute('data-doctype');
                    setActiveDocument(selectedType, true);
                });
            });

            setActiveDocument(hiddenInput.value || 'Barangay Clearance', false);

            // 2. Live Document Request Status Tracker
            const trackForm = document.getElementById('trackDocumentForm');
            const trackInput = document.getElementById('trackRequestIdInput');
            const resultBox = document.getElementById('trackResultBox');
            const trackBtn = document.getElementById('trackSubmitBtn');

            if (trackForm) {
                trackForm.addEventListener('submit', async function (e) {
                    e.preventDefault();
                    const query = trackInput.value.trim();
                    if (!query) return;

                    trackBtn.disabled = true;
                    trackBtn.textContent = 'Checking...';
                    resultBox.style.display = 'block';
                    resultBox.innerHTML = '<span style="color: #64748b; font-size: 0.9rem;">Searching request records...</span>';

                    try {
                        const response = await fetch(`{{ route('public.documents.track') }}?request_id=${encodeURIComponent(query)}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await response.json();

                        if (!response.ok || !data.found) {
                            resultBox.innerHTML = `
                                <div style="color: #991b1b; font-weight: 600; font-size: 0.9rem;">
                                    ${data.message || 'Document request not found.'}
                                </div>
                            `;
                            return;
                        }

                        const badgeColors = {
                            'Pending':     'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;',
                            'For Pick Up': 'background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe;',
                            'Released':    'background: #dcfce7; color: #166534; border: 1px solid #bbf7d0;',
                            'Declined':    'background: #fee2e2; color: #991b1b; border: 1px solid #fecaca;',
                        };
                        const badgeStyle = badgeColors[data.status] || 'background: #e2e8f0; color: #334155;';

                        resultBox.innerHTML = `
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                                <div>
                                    <strong style="font-size: 1.05rem; color: #0f172a;">${data.formatted_id}</strong>
                                    <span style="color: #64748b; font-size: 0.85rem; margin-left: 6px;">• ${data.document_type}</span>
                                </div>
                                <span style="padding: 4px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 700; ${badgeStyle}">
                                    ${data.status}
                                </span>
                            </div>
                            <p style="margin: 0 0 8px 0; font-size: 0.88rem; color: #334155; line-height: 1.45;">
                                ${data.description}
                            </p>
                            <div style="font-size: 0.78rem; color: #64748b;">
                                Applicant: <strong>${data.resident_name}</strong> • Filed: ${data.date_filed}
                            </div>
                        `;
                    } catch (err) {
                        resultBox.innerHTML = '<div style="color: #991b1b; font-size: 0.9rem;">Unable to check status right now. Please try again.</div>';
                    } finally {
                        trackBtn.disabled = false;
                        trackBtn.textContent = 'Check Status';
                    }
                });
            }
        });
    </script>
@endsection
