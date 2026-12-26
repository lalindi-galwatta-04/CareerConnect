<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activePage = 'reports';
require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';

$displayName  = $displayName ?? ($_SESSION['user_name'] ?? 'Job Seeker');
$applications = $applications ?? [];
$enrollments  = $enrollments ?? [];
$sessions     = $sessions ?? [];

// Normalize applications
$normApps = [];
$appStatusCounts = [];
foreach ($applications as $a) {
    $ts = !empty($a['applied_at']) ? strtotime($a['applied_at']) : 0;
    $status = strtolower(trim((string)($a['status'] ?? 'pending')));
    $appStatusCounts[$status] = ($appStatusCounts[$status] ?? 0) + 1;
    $jobTitle = trim((string)(
        $a['job_title']
        ?? $a['title']
        ?? $a['job_role']
        ?? $a['role']
        ?? $a['position']
        ?? ''
    ));
    if ($jobTitle === '') {
        $jobTitle = 'Job #' . ($a['job_id'] ?? '');
    }
    $normApps[] = [
        'id'           => (int)($a['application_id'] ?? 0),
        'job_title'    => $jobTitle,
        'company_name' => (string)($a['company_name'] ?? 'Company'),
        'status'       => $status,
        'date'         => $ts ? date('Y-m-d', $ts) : '',
        'date_label'   => $ts ? date('M d, Y', $ts) : '—',
        'month'        => $ts ? date('Y-m', $ts) : '',
    ];
}

// Normalize course enrollments
$normCourses = [];
$courseStatusCounts = [];
foreach ($enrollments as $e) {
    $ts = !empty($e['enrolled_at']) ? strtotime($e['enrolled_at']) : 0;
    $status = strtolower(trim((string)($e['status'] ?? 'enrolled')));
    $courseStatusCounts[$status] = ($courseStatusCounts[$status] ?? 0) + 1;
    $normCourses[] = [
        'id'            => (int)($e['enrollment_id'] ?? 0),
        'course_title'  => (string)($e['course_title'] ?? ('Course #' . ($e['course_id'] ?? ''))),
        'category'      => (string)($e['category'] ?? 'General'),
        'provider_name' => (string)($e['provider_name'] ?? 'Training Provider'),
        'status'        => $status,
        'date'          => $ts ? date('Y-m-d', $ts) : '',
        'date_label'    => $ts ? date('M d, Y', $ts) : '—',
        'month'         => $ts ? date('Y-m', $ts) : '',
    ];
}

// Normalize coaching sessions
$normSessions = [];
$sessionCounts = ['scheduled' => 0, 'completed' => 0, 'cancelled' => 0];
$ratingSum = 0;
$ratingCount = 0;
$completedMinutes = 0;
foreach ($sessions as $s) {
    $ts = !empty($s['session_date']) ? strtotime($s['session_date']) : 0;
    $status = strtolower(trim((string)($s['status'] ?? 'scheduled')));
    if (!isset($sessionCounts[$status])) {
        $sessionCounts[$status] = 0;
    }
    $sessionCounts[$status]++;
    $duration = (int)($s['duration_minutes'] ?? 0);
    if ($status === 'completed') {
        $completedMinutes += $duration;
    }
    $rating = !empty($s['rating']) ? (int)$s['rating'] : null;
    if ($rating >= 1 && $rating <= 5) {
        $ratingSum += $rating;
        $ratingCount++;
    }
    $normSessions[] = [
        'id'             => (int)($s['interaction_id'] ?? 0),
        'coach'          => (string)($s['coach_name'] ?? 'Career Coach'),
        'specialization' => (string)($s['specialization'] ?? 'Career Guidance'),
        'date'           => $ts ? date('Y-m-d', $ts) : '',
        'time'           => $ts ? date('g:i A', $ts) : '',
        'date_label'     => $ts ? date('M d, Y g:i A', $ts) : '—',
        'month'          => $ts ? date('Y-m', $ts) : '',
        'duration'       => $duration,
        'status'         => $status,
        'rating'         => $rating,
        'review'         => (string)($s['review'] ?? ''),
        'notes'          => (string)($s['notes'] ?? ''),
    ];
}

// Monthly combined summary
$monthly = [];
foreach ($normApps as $item) {
    if ($item['month'] !== '') {
        $monthly[$item['month']]['applications'] = ($monthly[$item['month']]['applications'] ?? 0) + 1;
    }
}
foreach ($normCourses as $item) {
    if ($item['month'] !== '') {
        $monthly[$item['month']]['courses'] = ($monthly[$item['month']]['courses'] ?? 0) + 1;
    }
}
foreach ($normSessions as $item) {
    if ($item['month'] !== '') {
        $monthly[$item['month']]['sessions'] = ($monthly[$item['month']]['sessions'] ?? 0) + 1;
    }
}
krsort($monthly);

$reportPayload = [
    'seekerName'   => $displayName,
    'applications' => $normApps,
    'courses'      => $normCourses,
    'sessions'     => $normSessions,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Reports &amp; Interactions - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=5.0">
    <style>
        .analytics-heading { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; margin-bottom:22px; flex-wrap:wrap; }
        .analytics-heading h1 { margin:0 0 4px; font-size:26px; color:#0a1d37; }
        .analytics-heading p { margin:0; color:#64748b; font-size:13px; }
        .metrics-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:16px; margin-bottom:22px; }
        .metric-card { background:#fff; border:1px solid #dfe3e8; border-radius:9px; padding:18px; }
        .metric-title { font-size:11px; font-weight:700; text-transform:uppercase; color:#64748b; margin-bottom:8px; }
        .metric-value { font-size:28px; font-weight:700; color:#0a1d37; margin-bottom:4px; }
        .metric-note { font-size:12px; color:#64748b; }
        .section-card { background:#fff; border:1px solid #dfe3e8; border-radius:9px; padding:20px; margin-bottom:20px; }
        .section-card h2 { margin:0 0 4px; font-size:16px; color:#0a1d37; }
        .card-desc { margin:0 0 14px; font-size:12px; color:#64748b; }
        .table { width:100%; border-collapse:collapse; font-size:13px; }
        .table th, .table td { padding:10px; border-bottom:1px solid #e5e7eb; text-align:left; }
        .table th { background:#f1f5f9; font-size:11px; text-transform:uppercase; color:#64748b; }
        .empty-msg { color:#64748b; font-size:13px; padding:12px 0; }
        .report-modal-backdrop { position:fixed; inset:0; z-index:10000; display:none; align-items:center; justify-content:center; padding:20px; background:rgba(15,23,42,.58); }
        .report-modal-backdrop.is-open { display:flex; }
        .report-modal { width:min(920px,100%); max-height:calc(100vh - 40px); overflow:auto; background:#fff; border-radius:16px; box-shadow:0 24px 80px rgba(0,0,0,.25); }
        .report-modal-header, .report-modal-footer { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:18px 24px; border-bottom:1px solid #e5e7eb; }
        .report-modal-footer { border-bottom:0; border-top:1px solid #e5e7eb; flex-wrap:wrap; }
        .report-modal-body { padding:20px 24px; }
        .report-builder-grid { display:grid; grid-template-columns:minmax(0,.85fr) minmax(0,1.15fr); gap:20px; }
        .report-panel, .report-preview { border:1px solid #e5e7eb; border-radius:12px; padding:16px; }
        .report-preview { background:#f9fafb; }
        .report-field { margin-bottom:12px; }
        .report-field label { display:block; font-size:12px; font-weight:600; margin-bottom:5px; color:#374151; }
        .report-field select, .report-field input { width:100%; padding:8px 10px; border:1px solid #d1d5db; border-radius:8px; box-sizing:border-box; }
        .report-checks { display:grid; gap:8px; font-size:13px; }
        .report-preview table { width:100%; border-collapse:collapse; background:#fff; font-size:12px; margin-bottom:12px; }
        .report-preview th, .report-preview td { border:1px solid #e5e7eb; padding:7px; text-align:left; }
        .report-preview th { background:#f3f4f6; }
        .report-error { display:none; background:#fef2f2; color:#991b1b; border:1px solid #fecaca; padding:10px; border-radius:8px; margin-bottom:12px; font-size:13px; }
        .report-error.is-visible { display:block; }
        @media (max-width:900px) { .metrics-grid, .report-builder-grid { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<main class="container">
    <div class="analytics-heading">
        <div>
            <h1>Career Reports &amp; Interactions</h1>
            <p>Unified view of your job applications, course enrollments, and coaching sessions.</p>
        </div>
        <div>
            <button type="button" class="btn" id="openReportBuilder">Generate Report</button>
        </div>
    </div>

    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-title">Company Applications</div>
            <div class="metric-value"><?php echo count($normApps); ?></div>
            <div class="metric-note"><?php echo (int)($appStatusCounts['pending'] ?? 0); ?> pending</div>
        </div>
        <div class="metric-card">
            <div class="metric-title">Course Enrollments</div>
            <div class="metric-value"><?php echo count($normCourses); ?></div>
            <div class="metric-note"><?php echo count($normCourses) === 0 ? 'No enrollments yet' : 'Active & completed courses'; ?></div>
        </div>
        <div class="metric-card">
            <div class="metric-title">Coaching Sessions</div>
            <div class="metric-value"><?php echo count($normSessions); ?></div>
            <div class="metric-note"><?php echo (int)$sessionCounts['completed']; ?> completed · <?php echo round($completedMinutes / 60, 1); ?> hrs</div>
        </div>
    </div>

    <div class="section-card">
        <h2>Monthly Activity Summary</h2>
        <p class="card-desc">All job applications, course enrollments, and coaching sessions grouped by month.</p>
        <?php if (!empty($monthly)): ?>
            <table class="table">
                <thead>
                    <tr><th>Month</th><th>Applications</th><th>Courses</th><th>Coaching Sessions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($monthly as $ym => $counts): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(date('F Y', strtotime($ym . '-01'))); ?></td>
                            <td><?php echo (int)($counts['applications'] ?? 0); ?></td>
                            <td><?php echo (int)($counts['courses'] ?? 0); ?></td>
                            <td><?php echo (int)($counts['sessions'] ?? 0); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-msg">No monthly interaction records found yet.</p>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <h2>Job Applications</h2>
        <p class="card-desc">Applications submitted to companies.</p>
        <?php if (!empty($normApps)): ?>
            <table class="table">
                <thead><tr><th>Role</th><th>Company</th><th>Status</th><th>Applied Date</th></tr></thead>
                <tbody>
                    <?php foreach ($normApps as $a): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($a['job_title']); ?></td>
                            <td><?php echo htmlspecialchars($a['company_name']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($a['status'])); ?></td>
                            <td><?php echo htmlspecialchars($a['date_label']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-msg">No job applications found for your account.</p>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <h2>Course Enrollments</h2>
        <p class="card-desc">Courses registered under your account.</p>
        <?php if (!empty($normCourses)): ?>
            <table class="table">
                <thead><tr><th>Course</th><th>Provider</th><th>Category</th><th>Status</th><th>Enrolled Date</th></tr></thead>
                <tbody>
                    <?php foreach ($normCourses as $e): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($e['course_title']); ?></td>
                            <td><?php echo htmlspecialchars($e['provider_name']); ?></td>
                            <td><?php echo htmlspecialchars($e['category']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($e['status'])); ?></td>
                            <td><?php echo htmlspecialchars($e['date_label']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-msg">No course enrollments recorded yet.</p>
        <?php endif; ?>
    </div>

    <div class="section-card">
        <h2>Coaching Sessions</h2>
        <p class="card-desc">Interactions booked with career coaches.</p>
        <?php if (!empty($normSessions)): ?>
            <table class="table">
                <thead><tr><th>Coach</th><th>Specialization</th><th>Date &amp; Time</th><th>Status</th><th>Rating</th></tr></thead>
                <tbody>
                    <?php foreach ($normSessions as $s): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($s['coach']); ?></td>
                            <td><?php echo htmlspecialchars($s['specialization']); ?></td>
                            <td><?php echo htmlspecialchars($s['date_label']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($s['status'])); ?></td>
                            <td><?php echo $s['rating'] ? str_repeat('★', $s['rating']) . str_repeat('☆', 5 - $s['rating']) : '—'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty-msg">No coaching sessions found for your account.</p>
        <?php endif; ?>
    </div>
</main>

<div class="report-modal-backdrop" id="reportModalBackdrop" aria-hidden="true">
    <section class="report-modal" role="dialog" aria-modal="true">
        <div class="report-modal-header">
            <div>
                <h2 style="margin:0;">Generate Job Seeker Report</h2>
                <p style="margin:4px 0 0;color:#64748b;font-size:12px;">Export all interactions together or focus on companies, courses, or coaching.</p>
            </div>
            <button type="button" class="btn btn-secondary" id="closeReportBuilder">&times;</button>
        </div>
        <div class="report-modal-body">
            <div class="report-error" id="reportError"></div>
            <div class="report-builder-grid">
                <div class="report-panel">
                    <div class="report-field">
                        <label for="reportType">Report type</label>
                        <select id="reportType">
                            <option value="full">All interactions (monthly + tables)</option>
                            <option value="applications">Company applications report</option>
                            <option value="courses">Course enrollments report</option>
                            <option value="sessions">Coaching sessions report</option>
                            <option value="custom">Custom sections</option>
                        </select>
                    </div>
                    <div class="report-field">
                        <label for="reportPeriod">Period</label>
                        <select id="reportPeriod">
                            <option value="all">All dates</option>
                            <option value="month">This month</option>
                            <option value="custom">Custom range</option>
                        </select>
                    </div>
                    <div id="customDates" style="display:none;">
                        <div class="report-field"><label for="startDate">Start date</label><input type="date" id="startDate"></div>
                        <div class="report-field"><label for="endDate">End date</label><input type="date" id="endDate"></div>
                    </div>
                    <div class="report-field">
                        <label for="reportFormat">Format</label>
                        <select id="reportFormat">
                            <option value="pdf">PDF (Print / Save as PDF)</option>
                            <option value="csv">CSV spreadsheet</option>
                        </select>
                    </div>
                    <div class="report-checks">
                        <label><input type="checkbox" name="sec" value="monthly" checked> Monthly summary</label>
                        <label><input type="checkbox" name="sec" value="applications" checked> Job applications</label>
                        <label><input type="checkbox" name="sec" value="courses" checked> Course enrollments</label>
                        <label><input type="checkbox" name="sec" value="sessions" checked> Coaching sessions</label>
                    </div>
                </div>
                <div>
                    <div class="report-preview" id="reportPreview">
                        <p style="color:#64748b;font-size:13px;">Click <strong>Create Preview</strong> to inspect your report.</p>
                    </div>
                    <div style="display:flex;justify-content:flex-end;margin-top:10px;">
                        <button type="button" class="btn" id="createPreview">Create Preview</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="report-modal-footer">
            <button type="button" class="btn btn-secondary" id="cancelReportBuilder">Cancel</button>
            <button type="button" class="btn" id="downloadReport" disabled>Download PDF</button>
        </div>
    </section>
</div>

<script>
const REPORT_DATA = <?php echo json_encode($reportPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
(function () {
    const backdrop = document.getElementById('reportModalBackdrop');
    const openBtn = document.getElementById('openReportBuilder');
    const closeBtn = document.getElementById('closeReportBuilder');
    const cancelBtn = document.getElementById('cancelReportBuilder');
    const typeSel = document.getElementById('reportType');
    const periodSel = document.getElementById('reportPeriod');
    const customDates = document.getElementById('customDates');
    const startInp = document.getElementById('startDate');
    const endInp = document.getElementById('endDate');
    const formatSel = document.getElementById('reportFormat');
    const previewBtn = document.getElementById('createPreview');
    const downloadBtn = document.getElementById('downloadReport');
    const previewEl = document.getElementById('reportPreview');
    const errorEl = document.getElementById('reportError');
    const checks = Array.from(document.querySelectorAll('input[name="sec"]'));
    let current = null;

    const PRESETS = {
        full: ['monthly', 'applications', 'courses', 'sessions'],
        applications: ['applications'],
        courses: ['courses'],
        sessions: ['sessions']
    };

    function esc(v) {
        return String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }
    function inRange(d, s, e) {
        if (!d) return false;
        return (!s || d >= s) && (!e || d <= e);
    }
    function showError(msg) { errorEl.textContent = msg; errorEl.classList.add('is-visible'); }
    function clearError() { errorEl.textContent = ''; errorEl.classList.remove('is-visible'); }

    function applyPreset() {
        const p = PRESETS[typeSel.value];
        if (p) checks.forEach(c => { c.checked = p.includes(c.value); });
        current = null; downloadBtn.disabled = true;
    }

    function build() {
        clearError();
        const secs = checks.filter(c => c.checked).map(c => c.value);
        if (!secs.length) { showError('Select at least one section.'); return; }

        const now = new Date();
        const ymNow = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
        let start = '', end = '', label = 'All dates';
        if (periodSel.value === 'month') {
            label = 'This month (' + ymNow + ')';
            start = ymNow + '-01';
            end = ymNow + '-31';
        } else if (periodSel.value === 'custom') {
            start = startInp.value; end = endInp.value;
            if (!start || !end || start > end) { showError('Provide a valid start and end date.'); return; }
            label = start + ' to ' + end;
        }

        const filterRows = rows => periodSel.value === 'all' ? rows : rows.filter(r => inRange(r.date, start, end));
        const apps = filterRows(REPORT_DATA.applications);
        const courses = filterRows(REPORT_DATA.courses);
        const sessions = filterRows(REPORT_DATA.sessions);

        const months = {};
        apps.forEach(r => { if (r.month) { months[r.month] = months[r.month] || {a:0,c:0,s:0}; months[r.month].a++; } });
        courses.forEach(r => { if (r.month) { months[r.month] = months[r.month] || {a:0,c:0,s:0}; months[r.month].c++; } });
        sessions.forEach(r => { if (r.month) { months[r.month] = months[r.month] || {a:0,c:0,s:0}; months[r.month].s++; } });

        current = { title: typeSel.options[typeSel.selectedIndex].text, label, secs, apps, courses, sessions, months };

        let html = `<h3>${esc(current.title)}</h3><p style="font-size:12px;color:#64748b;">${esc(REPORT_DATA.seekerName)} · ${esc(label)}</p>`;
        if (secs.includes('monthly')) {
            const keys = Object.keys(months).sort().reverse();
            html += '<h4>Monthly Summary</h4><table><thead><tr><th>Month</th><th>Applications</th><th>Courses</th><th>Sessions</th></tr></thead><tbody>';
            html += keys.length ? keys.map(k => `<tr><td>${esc(k)}</td><td>${months[k].a}</td><td>${months[k].c}</td><td>${months[k].s}</td></tr>`).join('') : '<tr><td colspan="4">No activity</td></tr>';
            html += '</tbody></table>';
        }
        if (secs.includes('applications')) {
            html += '<h4>Job Applications</h4><table><thead><tr><th>Role</th><th>Company</th><th>Status</th><th>Date</th></tr></thead><tbody>';
            html += apps.length ? apps.map(r => `<tr><td>${esc(r.job_title)}</td><td>${esc(r.company_name)}</td><td>${esc(r.status)}</td><td>${esc(r.date_label)}</td></tr>`).join('') : '<tr><td colspan="4">No applications</td></tr>';
            html += '</tbody></table>';
        }
        if (secs.includes('courses')) {
            html += '<h4>Course Enrollments</h4><table><thead><tr><th>Course</th><th>Provider</th><th>Status</th><th>Date</th></tr></thead><tbody>';
            html += courses.length ? courses.map(r => `<tr><td>${esc(r.course_title)}</td><td>${esc(r.provider_name)}</td><td>${esc(r.status)}</td><td>${esc(r.date_label)}</td></tr>`).join('') : '<tr><td colspan="4">No enrollments</td></tr>';
            html += '</tbody></table>';
        }
        if (secs.includes('sessions')) {
            html += '<h4>Coaching Sessions</h4><table><thead><tr><th>Coach</th><th>Specialization</th><th>Status</th><th>Date</th></tr></thead><tbody>';
            html += sessions.length ? sessions.map(r => `<tr><td>${esc(r.coach)}</td><td>${esc(r.specialization)}</td><td>${esc(r.status)}</td><td>${esc(r.date_label)}</td></tr>`).join('') : '<tr><td colspan="4">No sessions</td></tr>';
            html += '</tbody></table>';
        }
        previewEl.innerHTML = html;
        downloadBtn.disabled = false;
    }

    function csvCell(v) { return '"' + String(v ?? '').replace(/"/g, '""') + '"'; }
    function exportCsv(r) {
        const lines = [[r.title], ['Job Seeker', REPORT_DATA.seekerName], ['Period', r.label], []];
        if (r.secs.includes('applications')) {
            lines.push(['Applications'], ['Role', 'Company', 'Status', 'Date']);
            r.apps.forEach(x => lines.push([x.job_title, x.company_name, x.status, x.date]));
            lines.push([]);
        }
        if (r.secs.includes('courses')) {
            lines.push(['Courses'], ['Course', 'Provider', 'Status', 'Date']);
            r.courses.forEach(x => lines.push([x.course_title, x.provider_name, x.status, x.date]));
            lines.push([]);
        }
        if (r.secs.includes('sessions')) {
            lines.push(['Coaching Sessions'], ['Coach', 'Specialization', 'Status', 'Date']);
            r.sessions.forEach(x => lines.push([x.coach, x.specialization, x.status, x.date_label]));
        }
        const blob = new Blob(['\ufeff' + lines.map(l => l.map(csvCell).join(',')).join('\r\n')], {type:'text/csv;charset=utf-8;'});
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'jobseeker-' + typeSel.value + '-report.csv';
        document.body.appendChild(a); a.click(); a.remove();
    }

    function exportPdf() {
        const w = window.open('', '_blank');
        if (!w) { showError('Allow pop-ups to print/save PDF.'); return; }
        w.document.write(`<!DOCTYPE html><html><head><title>Report</title><style>body{font:13px Arial,sans-serif;margin:24px}table{width:100%;border-collapse:collapse;margin-bottom:16px}th,td{border:1px solid #cbd5e1;padding:7px;text-align:left}th{background:#f1f5f9}</style></head><body>${previewEl.innerHTML}<script>window.onload=()=>window.print();<\/script></body></html>`);
        w.document.close();
    }

    openBtn.addEventListener('click', () => { backdrop.classList.add('is-open'); backdrop.setAttribute('aria-hidden', 'false'); });
    closeBtn.addEventListener('click', () => { backdrop.classList.remove('is-open'); backdrop.setAttribute('aria-hidden', 'true'); });
    cancelBtn.addEventListener('click', () => { backdrop.classList.remove('is-open'); backdrop.setAttribute('aria-hidden', 'true'); });
    typeSel.addEventListener('change', applyPreset);
    periodSel.addEventListener('change', () => { customDates.style.display = periodSel.value === 'custom' ? 'block' : 'none'; current = null; downloadBtn.disabled = true; });
    checks.forEach(c => c.addEventListener('change', () => { typeSel.value = 'custom'; current = null; downloadBtn.disabled = true; }));
    formatSel.addEventListener('change', () => { downloadBtn.textContent = formatSel.value === 'csv' ? 'Download CSV' : 'Download PDF'; });
    previewBtn.addEventListener('click', build);
    downloadBtn.addEventListener('click', () => { if (!current) return; formatSel.value === 'csv' ? exportCsv(current) : exportPdf(); });
    applyPreset();
})();
</script>
</body>
</html>
