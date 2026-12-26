<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activePage = 'reports';
require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';

// Safe defaults (can be passed by JobSeekerController::reports() or loaded below)
$displayName = $displayName ?? ($_SESSION['user_name'] ?? 'Job Seeker');
$sessions    = $sessions ?? [];
$applications = $applications ?? [];

// Self-contained fallback: load the job seeker's coaching sessions from coach_interaction
if (empty($sessions) && !empty($_SESSION['user_id'])) {
    try {
        $dbPath = __DIR__ . '/../config/Database.php';
        if (!file_exists($dbPath)) {
            $dbPath = __DIR__ . '/../../config/Database.php';
        }
        if (file_exists($dbPath)) {
            require_once $dbPath;
            $database = new Database();
            $db = $database->getConnection();
            $seekerId = (int)$_SESSION['user_id'];

            if ($db) {
                $hasFeedbackCol = false;
                $colStmt = $db->query("SHOW COLUMNS FROM coach_interaction LIKE 'feedback'");
                if ($colStmt && $colStmt->fetch(PDO::FETCH_ASSOC)) {
                    $hasFeedbackCol = true;
                }

                $reviewExpr = $hasFeedbackCol
                    ? "COALESCE(NULLIF(ci.feedback, ''), CASE WHEN ci.rating IS NOT NULL THEN ci.notes END)"
                    : "CASE WHEN ci.rating IS NOT NULL THEN ci.notes END";

                $stmt = $db->prepare(
                    "SELECT ci.interaction_id,
                            ci.coach_id,
                            ci.session_date,
                            COALESCE(ci.duration_minutes, 60) AS duration_minutes,
                            ci.notes,
                            ci.rating,
                            {$reviewExpr} AS review,
                            ci.status,
                            COALESCE(NULLIF(cc.full_name, ''), cc.coach_name, u.email, 'Career Coach') AS coach_name,
                            COALESCE(NULLIF(cc.specialization, ''), 'Career Guidance') AS specialization
                     FROM coach_interaction ci
                     LEFT JOIN career_coach cc ON cc.user_id = ci.coach_id
                     LEFT JOIN user u ON u.user_id = ci.coach_id
                     WHERE ci.job_seeker_id = :seeker_id
                     ORDER BY ci.session_date DESC, ci.interaction_id DESC"
                );
                $stmt->execute([':seeker_id' => $seekerId]);
                $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (Exception $e) {
        error_log("jobseeker/reports.php fallback error: " . $e->getMessage());
    }
}

// Compute summary metrics from sessions
$now = time();
$statusCounts = ['scheduled' => 0, 'completed' => 0, 'cancelled' => 0];
$upcomingCount = 0;
$completedMinutes = 0;
$ratingSum = 0;
$ratingCount = 0;
$ratingDistribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$coachSet = [];
$monthly = [];

foreach ($sessions as &$row) {
    $status = strtolower(trim($row['status'] ?? 'scheduled'));
    if (!isset($statusCounts[$status])) {
        $status = 'scheduled';
    }
    $row['status'] = $status;
    $statusCounts[$status]++;

    $coachSet[(int)($row['coach_id'] ?? 0)] = true;

    $sessionTs = !empty($row['session_date']) ? strtotime($row['session_date']) : 0;
    if ($status === 'scheduled' && $sessionTs >= $now) {
        $upcomingCount++;
    }
    if ($status === 'completed') {
        $completedMinutes += (int)($row['duration_minutes'] ?? 0);
    }

    $rating = (int)($row['rating'] ?? 0);
    if ($rating >= 1 && $rating <= 5) {
        $ratingSum += $rating;
        $ratingCount++;
        $ratingDistribution[$rating]++;
    }

    if ($sessionTs > 0) {
        $monthKey = date('Y-m', $sessionTs);
        if (!isset($monthly[$monthKey])) {
            $monthly[$monthKey] = ['sessions' => 0, 'completed' => 0, 'minutes' => 0];
        }
        $monthly[$monthKey]['sessions']++;
        if ($status === 'completed') {
            $monthly[$monthKey]['completed']++;
            $monthly[$monthKey]['minutes'] += (int)($row['duration_minutes'] ?? 0);
        }
    }
}
unset($row);

krsort($monthly);
$monthly = array_slice($monthly, 0, 6, true);
$maxMonthlySessions = 0;
foreach ($monthly as $m) {
    $maxMonthlySessions = max($maxMonthlySessions, $m['sessions']);
}

$totalSessions   = count($sessions);
$completedCount  = $statusCounts['completed'];
$scheduledCount  = $statusCounts['scheduled'];
$cancelledCount  = $statusCounts['cancelled'];
$uniqueCoaches   = count($coachSet);
$completedHours  = round($completedMinutes / 60, 1);
$avgRating       = $ratingCount > 0 ? round($ratingSum / $ratingCount, 1) : 0;
$completionRate  = ($completedCount + $cancelledCount) > 0
    ? round(($completedCount / ($completedCount + $cancelledCount)) * 100)
    : 0;

$reportPayload = $reportPayload ?? [
    'seekerName' => $displayName,
    'sessions'   => array_map(function ($r) {
        $ts = !empty($r['session_date']) ? strtotime($r['session_date']) : 0;
        return [
            'id'             => (int)($r['interaction_id'] ?? 0),
            'date'           => $ts ? date('Y-m-d', $ts) : '',
            'time'           => $ts ? date('g:i A', $ts) : '',
            'coach'          => (string)($r['coach_name'] ?? 'Career Coach'),
            'specialization' => (string)($r['specialization'] ?? 'Career Guidance'),
            'duration'       => (int)($r['duration_minutes'] ?? 0),
            'status'         => (string)($r['status'] ?? 'scheduled'),
            'rating'         => !empty($r['rating']) ? (int)$r['rating'] : null,
            'review'         => (string)($r['review'] ?? ''),
            'notes'          => (string)($r['notes'] ?? ''),
        ];
    }, $sessions),
];

function jsStatusWidth($count, $total) {
    return $total > 0 ? round(($count / $total) * 100, 1) : 0;
}
function jsBadgeClass($status) {
    if ($status === 'completed') return 'badge-completed';
    if ($status === 'cancelled') return 'badge-cancelled';
    return 'badge-scheduled';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Career Reports & Analytics - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=5.0">
    <style>
        .nav-links a.active { background-color: #eff6ff !important; color: #2563eb !important; font-weight: 700 !important; }
        .analytics-page { width: 100%; box-sizing: border-box; }
        .analytics-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; margin-bottom: 25px; }
        .analytics-heading h1 { margin: 0 0 6px 0; font-size: 26px; color: #0a1d37; }
        .analytics-heading p { margin: 0; color: #64748b; font-size: 13px; }
        .analytics-heading-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .report-primary-btn { display:inline-flex; align-items:center; gap:8px; }
        .report-modal-backdrop { position:fixed; inset:0; z-index:10000; display:none; align-items:center; justify-content:center; padding:20px; background:rgba(15,23,42,.58); }
        .report-modal-backdrop.is-open { display:flex; }
        .report-modal { width:min(900px,100%); max-height:calc(100vh - 40px); overflow:auto; background:#fff; border-radius:16px; box-shadow:0 24px 80px rgba(0,0,0,.25); }
        .report-modal-header { display:flex; align-items:flex-start; justify-content:space-between; gap:16px; padding:22px 24px; border-bottom:1px solid #e5e7eb; }
        .report-modal-header h2 { margin:0 0 5px; font-size:20px; color:#0f172a; }
        .report-modal-header p { margin:0; color:#64748b; font-size:13px; line-height:1.5; }
        .report-close-btn { border:0; background:#f3f4f6; color:#374151; border-radius:8px; width:36px; height:36px; font-size:22px; cursor:pointer; flex:0 0 36px; }
        .report-modal-body { padding:22px 24px; }
        .report-builder-grid { display:grid; grid-template-columns:minmax(0, .85fr) minmax(0, 1.15fr); gap:22px; }
        .report-builder-panel { border:1px solid #e5e7eb; border-radius:12px; padding:17px; min-width:0; }
        .report-builder-panel h3 { margin:0 0 15px; font-size:15px; color:#111827; }
        .report-field { margin-bottom:15px; }
        .report-field label, .report-section-label { display:block; font-size:13px; font-weight:600; color:#374151; margin-bottom:7px; }
        .report-field select, .report-field input { width:100%; min-height:40px; box-sizing:border-box; border:1px solid #d1d5db; border-radius:8px; padding:9px 10px; background:#fff; color:#111827; font:inherit; font-size:13px; }
        .report-checks { display:grid; gap:11px; }
        .report-check { display:flex; align-items:flex-start; gap:9px; font-size:13px; color:#374151; line-height:1.45; }
        .report-check input { margin-top:2px; accent-color:#4f46e5; }
        .report-note { color:#64748b; font-size:12px; line-height:1.5; margin:10px 0 0; }
        .report-preview { border:1px solid #e5e7eb; border-radius:12px; padding:17px; background:#f9fafb; min-height:210px; }
        .report-preview h3 { margin:0 0 5px; font-size:16px; color:#111827; }
        .report-preview h4 { margin:14px 0 8px; font-size:14px; color:#111827; }
        .report-preview-meta { margin:0 0 15px; font-size:12px; color:#64748b; }
        .report-preview-stats { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:9px; margin-bottom:14px; }
        .report-preview-stat { background:#fff; border:1px solid #e5e7eb; border-radius:9px; padding:11px; }
        .report-preview-stat span { display:block; color:#64748b; font-size:11px; margin-bottom:5px; }
        .report-preview-stat strong { font-size:20px; color:#111827; }
        .report-preview-table-wrap { overflow:auto; max-width:100%; }
        .report-preview table { border-collapse:collapse; width:100%; background:#fff; font-size:12px; }
        .report-preview th, .report-preview td { border:1px solid #e5e7eb; padding:8px; text-align:left; }
        .report-preview th { background:#f3f4f6; }
        .report-modal-footer { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; padding:16px 24px 22px; border-top:1px solid #e5e7eb; }
        .report-footer-actions { display:flex; gap:9px; flex-wrap:wrap; }
        .report-error { display:none; color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:10px 12px; margin-bottom:12px; font-size:13px; }
        .report-error.is-visible { display:block; }
        .metrics-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 15px; margin-bottom: 25px; }
        .metric-card { background: #ffffff; border: 1px solid #dfe3e8; border-radius: 9px; padding: 18px; min-height: 115px; box-sizing: border-box; }
        .metric-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; margin-bottom: 10px; }
        .metric-value { font-size: 28px; font-weight: 700; color: #0a1d37; margin-bottom: 6px; }
        .metric-note { font-size: 12px; color: #64748b; }
        .analytics-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; margin-bottom: 25px; }
        .analytics-card { background: #ffffff; border: 1px solid #dfe3e8; border-radius: 9px; padding: 20px; box-sizing: border-box; min-width: 0; }
        .analytics-card h2 { font-size: 16px; margin: 0 0 5px 0; color: #0a1d37; }
        .card-description { font-size: 12px; color: #64748b; margin: 0 0 22px 0; }
        .status-row { margin-bottom: 18px; }
        .status-row:last-child { margin-bottom: 0; }
        .status-info { display: flex; justify-content: space-between; align-items: center; margin-bottom: 7px; font-size: 13px; }
        .status-name, .status-number { font-weight: 600; color: #0a1d37; }
        .status-number { font-weight: 700; }
        .progress-track { width: 100%; height: 11px; background: #e5e9ee; border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; background: #0066ff; border-radius: 10px; }
        .fill-scheduled { background: #2563eb; }
        .fill-completed { background: #16a34a; }
        .fill-cancelled { background: #dc2626; }
        .fill-rating { background: #f59e0b; }
        .performance-card { background: #ffffff; border: 1px solid #dfe3e8; border-radius: 9px; padding: 20px; margin-bottom: 25px; box-sizing: border-box; width: 100%; }
        .performance-header { display: flex; justify-content: space-between; align-items: center; gap: 15px; margin-bottom: 20px; }
        .performance-header h2 { margin: 0 0 5px 0; font-size: 16px; color: #0a1d37; }
        .performance-header p { margin: 0; font-size: 12px; color: #64748b; }
        .performance-filters { display: grid; grid-template-columns: minmax(220px, 2fr) minmax(160px, 1fr) minmax(170px, 1fr) auto; gap: 12px; align-items: end; margin-bottom: 18px; }
        .performance-filters .form-group { margin: 0; min-width: 0; }
        .performance-filters label { display: block; margin-bottom: 6px; font-size: 12px; font-weight: 600; color: #475569; }
        .performance-filters input, .performance-filters select { width: 100%; min-width: 0; box-sizing: border-box; padding: 10px 11px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; font: inherit; font-size: 13px; }
        .performance-filter-summary { font-size: 12px; color: #64748b; margin: -4px 0 12px; }
        .clear-performance-filters { padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; cursor: pointer; font-size: 12px; white-space: nowrap; }
        .performance-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 12px; table-layout: fixed; }
        .performance-table th, .performance-table td { overflow-wrap: anywhere; }
        .performance-table th { background: #f1f5f9; padding: 11px 10px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px; color: #64748b; border-bottom: 1px solid #d5dce5; white-space: nowrap; }
        .performance-table td { padding: 13px 10px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
        .performance-table tbody tr:last-child td { border-bottom: none; }
        .coach-name { font-weight: 700; color: #0a1d37; }
        .status-badge { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 10px; font-weight: 700; white-space: nowrap; text-transform: capitalize; }
        .badge-scheduled { background: #dbeafe; color: #1d4ed8; }
        .badge-completed { background: #dcfce7; color: #15803d; }
        .badge-cancelled { background: #fee2e2; color: #b91c1c; }
        .stars { color: #f59e0b; white-space: nowrap; }
        .empty-message { padding: 30px 10px; text-align: center; color: #64748b; font-size: 13px; }
        .pagination-container { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 18px; padding-top: 15px; border-top: 1px solid #e5e7eb; }
        .pagination-info { font-size: 12px; color: #64748b; }
        .pagination-buttons { display: flex; align-items: center; gap: 12px; font-size: 12px; color: #475569; }
        .pagination-buttons button { padding: 8px 13px; border: 1px solid #cbd5e1; border-radius: 6px; background: #ffffff; color: #0a1d37; cursor: pointer; font: inherit; }
        .pagination-buttons button:hover:not(:disabled) { background: #f1f5f9; }
        .pagination-buttons button:disabled { opacity: 0.45; cursor: not-allowed; }
        @media (max-width: 1000px) {
            .performance-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .metrics-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .analytics-grid { grid-template-columns: 1fr; }
            .report-builder-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .performance-table, .performance-table tbody, .performance-table tr, .performance-table td { display: block; width: 100%; box-sizing: border-box; }
            .performance-table thead { display: none; }
            .performance-table tbody tr { border: 1px solid #e2e8f0; border-radius: 8px; padding: 8px 12px; margin-bottom: 12px; background: #fff; }
            .performance-table td { display: grid; grid-template-columns: minmax(105px, 38%) minmax(0, 1fr); gap: 10px; padding: 9px 0; border-bottom: 1px solid #eef2f7; text-align: left !important; }
            .performance-table td:last-child { border-bottom: none; }
            .performance-table td::before { content: attr(data-label); color: #64748b; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
            .performance-filters { grid-template-columns: 1fr; }
            .analytics-heading { flex-direction: column; }
            .performance-header { flex-direction: column; align-items: flex-start; }
        }
        @media (max-width: 500px) {
            .metrics-grid { grid-template-columns: 1fr; }
            .pagination-container { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<main class="container">
    <div class="analytics-page">
        <div class="analytics-heading">
            <div>
                <h1>My Career Reports &amp; Insights</h1>
                <p>Track your coaching progress, session history, and ratings, then generate downloadable reports.</p>
            </div>
            <div class="analytics-heading-actions">
                <button type="button" class="btn report-primary-btn" id="openReportBuilder">&#128196; Generate Report</button>
                <a href="index.php?action=browse_coaches" class="btn btn-secondary">Browse Coaches</a>
            </div>
        </div>

        <!-- Summary metrics -->
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-title">Total Sessions</div>
                <div class="metric-value"><?php echo (int)$totalSessions; ?></div>
                <div class="metric-note"><?php echo (int)$uniqueCoaches; ?> coach<?php echo $uniqueCoaches === 1 ? '' : 'es'; ?> consulted</div>
            </div>
            <div class="metric-card">
                <div class="metric-title">Completed Sessions</div>
                <div class="metric-value"><?php echo (int)$completedCount; ?></div>
                <div class="metric-note"><?php echo $completedHours; ?> coaching hours · <?php echo $completionRate; ?>% completion rate</div>
            </div>
            <div class="metric-card">
                <div class="metric-title">Upcoming Sessions</div>
                <div class="metric-value"><?php echo (int)$upcomingCount; ?></div>
                <div class="metric-note">Scheduled and not yet held</div>
            </div>
            <div class="metric-card">
                <div class="metric-title">Average Rating Given</div>
                <div class="metric-value"><?php echo $ratingCount > 0 ? number_format($avgRating, 1) . ' / 5' : '—'; ?></div>
                <div class="metric-note"><?php echo (int)$ratingCount; ?> review<?php echo $ratingCount === 1 ? '' : 's'; ?> submitted</div>
            </div>
        </div>

        <div class="analytics-grid">
            <!-- Session status -->
            <div class="analytics-card">
                <h2>Session Status</h2>
                <p class="card-description">Breakdown of all coaching sessions you have booked.</p>
                <?php foreach ([['Scheduled', $scheduledCount, 'fill-scheduled'], ['Completed', $completedCount, 'fill-completed'], ['Cancelled', $cancelledCount, 'fill-cancelled']] as $s): ?>
                    <div class="status-row">
                        <div class="status-info">
                            <span class="status-name"><?php echo $s[0]; ?></span>
                            <span class="status-number"><?php echo (int)$s[1]; ?></span>
                        </div>
                        <div class="progress-track"><div class="progress-fill <?php echo $s[2]; ?>" style="width:<?php echo jsStatusWidth($s[1], $totalSessions); ?>%;"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Ratings given -->
            <div class="analytics-card">
                <h2>Ratings Submitted</h2>
                <p class="card-description">
                    <?php if ($ratingCount > 0): ?>
                        You have rated <strong><?php echo (int)$ratingCount; ?></strong> session<?php echo $ratingCount === 1 ? '' : 's'; ?> with an average of <strong><?php echo number_format($avgRating, 1); ?> / 5</strong>.
                    <?php else: ?>
                        You have not submitted any coaching reviews yet.
                    <?php endif; ?>
                </p>
                <?php foreach ($ratingDistribution as $stars => $count): ?>
                    <div class="status-row">
                        <div class="status-info">
                            <span class="status-name"><span class="stars"><?php echo str_repeat('★', $stars) . str_repeat('☆', 5 - $stars); ?></span></span>
                            <span class="status-number"><?php echo (int)$count; ?></span>
                        </div>
                        <div class="progress-track"><div class="progress-fill fill-rating" style="width:<?php echo jsStatusWidth($count, $ratingCount); ?>%;"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Monthly activity -->
            <div class="analytics-card" style="grid-column: 1 / -1;">
                <h2>Monthly Coaching Activity</h2>
                <p class="card-description">Your booked and completed coaching sessions for recent months.</p>
                <?php if (!empty($monthly)): ?>
                    <?php foreach ($monthly as $month => $m): ?>
                        <div class="status-row">
                            <div class="status-info">
                                <span class="status-name"><?php echo date('F Y', strtotime($month . '-01')); ?></span>
                                <span class="status-number"><?php echo (int)$m['sessions']; ?> session<?php echo $m['sessions'] === 1 ? '' : 's'; ?> · <?php echo round($m['minutes'] / 60, 1); ?> hrs completed</span>
                            </div>
                            <div class="progress-track"><div class="progress-fill" style="width:<?php echo jsStatusWidth($m['sessions'], $maxMonthlySessions); ?>%;"></div></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-message">No coaching activity recorded yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Session history table -->
        <div class="performance-card">
            <div class="performance-header">
                <div>
                    <h2>My Session History</h2>
                    <p>All coaching sessions you have booked, including status and ratings.</p>
                </div>
            </div>

            <?php if (!empty($sessions)): ?>
                <div class="performance-filters">
                    <div class="form-group">
                        <label for="sessionSearch">Search coach</label>
                        <input type="search" id="sessionSearch" placeholder="Coach name or specialization" maxlength="100">
                    </div>
                    <div class="form-group">
                        <label for="sessionStatusFilter">Status</label>
                        <select id="sessionStatusFilter">
                            <option value="">All statuses</option>
                            <option value="scheduled">Scheduled</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="sessionSort">Sort by</label>
                        <select id="sessionSort">
                            <option value="date-desc">Newest first</option>
                            <option value="date-asc">Oldest first</option>
                            <option value="rating-desc">Highest rating</option>
                            <option value="coach-asc">Coach A–Z</option>
                        </select>
                    </div>
                    <button type="button" class="clear-performance-filters" id="clearSessionFilters">Clear filters</button>
                </div>
                <p class="performance-filter-summary" id="sessionFilterSummary"></p>

                <div class="table-wrapper">
                    <table class="performance-table">
                        <thead>
                            <tr>
                                <th style="width:24%;">Coach</th>
                                <th style="width:20%;">Specialization</th>
                                <th style="width:14%;">Date</th>
                                <th style="width:10%;">Time</th>
                                <th style="width:10%;">Duration</th>
                                <th style="width:10%;">Status</th>
                                <th style="width:12%;">Rating</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $i => $row): ?>
                                <?php $rating = (int)($row['rating'] ?? 0); ?>
                                <tr class="performance-row"
                                    data-original-index="<?php echo $i; ?>"
                                    data-coach="<?php echo htmlspecialchars(strtolower(($row['coach_name'] ?? '') . ' ' . ($row['specialization'] ?? ''))); ?>"
                                    data-coach-name="<?php echo htmlspecialchars($row['coach_name'] ?? ''); ?>"
                                    data-status="<?php echo htmlspecialchars($row['status']); ?>"
                                    data-date="<?php echo htmlspecialchars($row['session_date']); ?>"
                                    data-rating="<?php echo $rating; ?>">
                                    <td data-label="Coach"><div class="coach-name"><?php echo htmlspecialchars($row['coach_name'] ?? 'Career Coach'); ?></div></td>
                                    <td data-label="Specialization"><?php echo htmlspecialchars($row['specialization'] ?? 'Career Guidance'); ?></td>
                                    <td data-label="Date"><?php echo date('M d, Y', strtotime($row['session_date'])); ?></td>
                                    <td data-label="Time"><?php echo date('g:i A', strtotime($row['session_date'])); ?></td>
                                    <td data-label="Duration"><?php echo (int)($row['duration_minutes'] ?? 0); ?> mins</td>
                                    <td data-label="Status"><span class="status-badge <?php echo jsBadgeClass($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                    <td data-label="Rating">
                                        <?php if ($rating > 0): ?>
                                            <span class="stars"><?php echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating); ?></span>
                                        <?php else: ?>
                                            <span style="color:#94a3b8;">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div class="empty-message" id="noSessionMatches" style="display:none;">No sessions match the selected filters.</div>
                </div>

                <div class="pagination-container" id="sessionPagination">
                    <div class="pagination-info" id="paginationInfo"></div>
                    <div class="pagination-buttons">
                        <button type="button" id="previousPage">&laquo; Previous</button>
                        <span id="currentPageInfo"></span>
                        <button type="button" id="nextPage">Next &raquo;</button>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-message">You have not booked any coaching sessions yet.</div>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Report builder modal -->
<div class="report-modal-backdrop" id="reportModalBackdrop" aria-hidden="true">
    <section class="report-modal" role="dialog" aria-modal="true" aria-labelledby="reportModalTitle">
        <div class="report-modal-header">
            <div>
                <h2 id="reportModalTitle">Generate Job Seeker Report</h2>
                <p>Choose a report type, a reporting period and the sections to include, then preview and download your report.</p>
            </div>
            <button type="button" class="report-close-btn" id="closeReportBuilder" aria-label="Close report builder">&times;</button>
        </div>
        <div class="report-modal-body">
            <div class="report-error" id="reportError" role="alert"></div>
            <div class="report-builder-grid">
                <div class="report-builder-panel">
                    <h3>Report settings</h3>
                    <div class="report-field">
                        <label for="reportType">Report type</label>
                        <select id="reportType">
                            <option value="full">Full career progress report</option>
                            <option value="sessions">Coaching sessions report</option>
                            <option value="feedback">My ratings &amp; feedback report</option>
                            <option value="custom">Custom (choose sections)</option>
                        </select>
                    </div>
                    <div class="report-field">
                        <label for="reportPeriod">Reporting period</label>
                        <select id="reportPeriod">
                            <option value="all">All available data</option>
                            <option value="month">This month</option>
                            <option value="week">This week</option>
                            <option value="custom">Custom date range</option>
                        </select>
                    </div>
                    <div id="customReportDates" style="display:none;">
                        <div class="report-field"><label for="reportStartDate">Start date</label><input type="date" id="reportStartDate"></div>
                        <div class="report-field"><label for="reportEndDate">End date</label><input type="date" id="reportEndDate"></div>
                    </div>
                    <div class="report-field">
                        <label for="reportFormat">Download format</label>
                        <select id="reportFormat"><option value="pdf">PDF (print/save as PDF)</option><option value="csv">CSV spreadsheet</option></select>
                    </div>
                    <span class="report-section-label">Include sections</span>
                    <div class="report-checks">
                        <label class="report-check"><input type="checkbox" name="reportSection" value="overview" checked> <span>Progress overview and summary metrics</span></label>
                        <label class="report-check"><input type="checkbox" name="reportSection" value="status" checked> <span>Session status breakdown</span></label>
                        <label class="report-check"><input type="checkbox" name="reportSection" value="sessions" checked> <span>Session details (coach, date, duration, status)</span></label>
                        <label class="report-check"><input type="checkbox" name="reportSection" value="notes"> <span>Session notes in session details</span></label>
                        <label class="report-check"><input type="checkbox" name="reportSection" value="feedback" checked> <span>Ratings and reviews given</span></label>
                    </div>
                    <p class="report-note">Date ranges filter coaching sessions by their session date.</p>
                </div>
                <div>
                    <div class="report-preview" id="reportPreview" aria-live="polite">
                        <h3>Report preview</h3>
                        <p class="report-preview-meta">Choose your settings, then select “Create report preview”.</p>
                        <p class="report-note">The preview will use your booked coaching sessions and ratings.</p>
                    </div>
                    <div style="display:flex;justify-content:flex-end;margin-top:12px;">
                        <button type="button" class="btn" id="createReportPreview">Create report preview</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="report-modal-footer">
            <span class="report-note">Reports are generated from your current CareerConnect records.</span>
            <div class="report-footer-actions">
                <button type="button" class="btn btn-secondary" id="cancelReportBuilder">Cancel</button>
                <button type="button" class="btn" id="downloadReport" disabled>Download report</button>
            </div>
        </div>
    </section>
</div>

<script>
const SEEKER_REPORT_DATA = <?php echo json_encode($reportPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;

// Session history filters, sorting and pagination
(function () {
    const search = document.getElementById('sessionSearch');
    const statusFilter = document.getElementById('sessionStatusFilter');
    const sortSelect = document.getElementById('sessionSort');
    const clearButton = document.getElementById('clearSessionFilters');
    const summary = document.getElementById('sessionFilterSummary');
    const noMatches = document.getElementById('noSessionMatches');
    const tbody = document.querySelector('.performance-table tbody');
    const pagination = document.getElementById('sessionPagination');
    const paginationInfo = document.getElementById('paginationInfo');
    const currentPageInfo = document.getElementById('currentPageInfo');
    const previousButton = document.getElementById('previousPage');
    const nextButton = document.getElementById('nextPage');
    if (!search || !statusFilter || !sortSelect || !tbody) return;

    const rows = Array.from(tbody.querySelectorAll('.performance-row'));
    const rowsPerPage = 8;
    let currentPage = 1;
    let filteredRows = [...rows];

    function renderPagination() {
        const totalRows = filteredRows.length;
        const totalPages = Math.max(1, Math.ceil(totalRows / rowsPerPage));
        currentPage = Math.min(Math.max(1, currentPage), totalPages);
        const startIndex = (currentPage - 1) * rowsPerPage;
        const endIndex = Math.min(startIndex + rowsPerPage, totalRows);
        rows.forEach(row => { row.style.display = 'none'; });
        filteredRows.slice(startIndex, endIndex).forEach(row => { row.style.display = ''; tbody.appendChild(row); });
        paginationInfo.textContent = totalRows > 0 ? `Showing ${startIndex + 1}–${endIndex} of ${totalRows} sessions` : 'No sessions to display';
        currentPageInfo.textContent = `Page ${totalRows > 0 ? currentPage : 0} of ${totalRows > 0 ? totalPages : 0}`;
        previousButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= totalPages;
        pagination.style.display = totalPages > 1 ? 'flex' : 'none';
        noMatches.style.display = totalRows === 0 ? 'block' : 'none';
    }

    function applyFilters() {
        const query = search.value.toLowerCase().trim();
        const status = statusFilter.value;
        filteredRows = rows.filter(row => (!query || (row.dataset.coach || '').includes(query)) && (!status || row.dataset.status === status));
        const sort = sortSelect.value;
        filteredRows.sort((a, b) => {
            if (sort === 'date-asc') return (a.dataset.date || '').localeCompare(b.dataset.date || '');
            if (sort === 'rating-desc') return Number(b.dataset.rating) - Number(a.dataset.rating) || (b.dataset.date || '').localeCompare(a.dataset.date || '');
            if (sort === 'coach-asc') return (a.dataset.coachName || '').localeCompare(b.dataset.coachName || '');
            return Number(a.dataset.originalIndex) - Number(b.dataset.originalIndex);
        });
        currentPage = 1;
        summary.textContent = `Showing ${filteredRows.length} of ${rows.length} session(s)`;
        renderPagination();
    }

    search.addEventListener('input', applyFilters);
    statusFilter.addEventListener('change', applyFilters);
    sortSelect.addEventListener('change', applyFilters);
    previousButton.addEventListener('click', () => { currentPage--; renderPagination(); });
    nextButton.addEventListener('click', () => { currentPage++; renderPagination(); });
    clearButton.addEventListener('click', () => { search.value = ''; statusFilter.value = ''; sortSelect.value = 'date-desc'; applyFilters(); });
    applyFilters();
})();

// Report builder modal, preview, CSV export and print-to-PDF
(function () {
    const backdrop = document.getElementById('reportModalBackdrop');
    const openButton = document.getElementById('openReportBuilder');
    const closeButton = document.getElementById('closeReportBuilder');
    const cancelButton = document.getElementById('cancelReportBuilder');
    const typeSelect = document.getElementById('reportType');
    const periodSelect = document.getElementById('reportPeriod');
    const customDates = document.getElementById('customReportDates');
    const startInput = document.getElementById('reportStartDate');
    const endInput = document.getElementById('reportEndDate');
    const formatSelect = document.getElementById('reportFormat');
    const previewButton = document.getElementById('createReportPreview');
    const downloadButton = document.getElementById('downloadReport');
    const preview = document.getElementById('reportPreview');
    const errorBox = document.getElementById('reportError');
    const sectionInputs = Array.from(document.querySelectorAll('input[name="reportSection"]'));
    if (!backdrop || !openButton) return;

    const TYPE_TITLES = {
        full: 'Career Progress Report',
        sessions: 'Coaching Sessions Report',
        feedback: 'Ratings & Feedback Report',
        custom: 'Custom Career Report'
    };
    const TYPE_SECTIONS = {
        full: ['overview', 'status', 'sessions', 'feedback'],
        sessions: ['overview', 'status', 'sessions', 'notes'],
        feedback: ['overview', 'feedback']
    };
    const STATUS_LABELS = {scheduled: 'Scheduled', completed: 'Completed', cancelled: 'Cancelled'};
    let currentReport = null;

    function pad(n) { return String(n).padStart(2, '0'); }
    function isoDate(d) { return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; }
    function stars(r) { return r ? '★'.repeat(r) + '☆'.repeat(5 - r) : '-'; }
    function niceDate(iso) {
        if (!iso) return '-';
        const [y, m, d] = iso.split('-').map(Number);
        return new Date(y, m - 1, d).toLocaleDateString('en-US', {month: 'short', day: '2-digit', year: 'numeric'});
    }
    function openModal() { backdrop.classList.add('is-open'); backdrop.setAttribute('aria-hidden', 'false'); document.body.style.overflow = 'hidden'; closeButton.focus(); }
    function closeModal() { backdrop.classList.remove('is-open'); backdrop.setAttribute('aria-hidden', 'true'); document.body.style.overflow = ''; openButton.focus(); }
    function showError(msg) { errorBox.textContent = msg; errorBox.classList.add('is-visible'); }
    function clearError() { errorBox.textContent = ''; errorBox.classList.remove('is-visible'); }
    function resetReport() { currentReport = null; downloadButton.disabled = true; clearError(); }
    function esc(v) { return String(v ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch])); }
    function getSelectedSections() { return sectionInputs.filter(el => el.checked).map(el => el.value); }
    function dateInRange(date, start, end) { return !!date && (!start || date >= start) && (!end || date <= end); }
    function getRange() {
        const period = periodSelect.value;
        const now = new Date();
        if (period === 'all') return {label: 'All available data', start: '', end: ''};
        if (period === 'month') {
            return {label: 'This month (' + now.toLocaleDateString('en-US', {month: 'long', year: 'numeric'}) + ')', start: isoDate(new Date(now.getFullYear(), now.getMonth(), 1)), end: isoDate(new Date(now.getFullYear(), now.getMonth() + 1, 0))};
        }
        if (period === 'week') {
            const day = now.getDay();
            const monday = new Date(now); monday.setDate(now.getDate() + (day === 0 ? -6 : 1 - day));
            const sunday = new Date(monday); sunday.setDate(monday.getDate() + 6);
            return {label: 'This week (' + niceDate(isoDate(monday)) + ' – ' + niceDate(isoDate(sunday)) + ')', start: isoDate(monday), end: isoDate(sunday)};
        }
        return {label: 'Custom range (' + niceDate(startInput.value) + ' – ' + niceDate(endInput.value) + ')', start: startInput.value, end: endInput.value};
    }

    function buildReport() {
        clearError();
        const range = getRange();
        if (periodSelect.value === 'custom') {
            if (!range.start || !range.end) { showError('Please select both a start date and an end date.'); return; }
            if (range.start > range.end) { showError('The start date must be on or before the end date.'); return; }
        }
        const sections = getSelectedSections();
        if (!sections.filter(s => s !== 'notes').length) { showError('Select at least one report section.'); return; }

        const all = periodSelect.value === 'all';
        const sessions = SEEKER_REPORT_DATA.sessions.filter(s => all || dateInRange(s.date, range.start, range.end));
        const counts = {scheduled: 0, completed: 0, cancelled: 0};
        const coaches = new Set();
        const ratingDist = {5: 0, 4: 0, 3: 0, 2: 0, 1: 0};
        let ratingSum = 0, ratingCount = 0, completedMinutes = 0, upcoming = 0;
        const todayIso = isoDate(new Date());

        sessions.forEach(s => {
            counts[s.status] = (counts[s.status] || 0) + 1;
            coaches.add(s.coach);
            if (s.status === 'scheduled' && s.date >= todayIso) upcoming++;
            if (s.status === 'completed') completedMinutes += s.duration;
            if (s.rating >= 1 && s.rating <= 5) { ratingSum += s.rating; ratingCount++; ratingDist[s.rating]++; }
        });

        const closed = counts.completed + counts.cancelled;
        currentReport = {
            title: 'CareerConnect ' + TYPE_TITLES[typeSelect.value],
            seekerName: SEEKER_REPORT_DATA.seekerName,
            generatedAt: new Date().toLocaleString(),
            range, sections, sessions,
            metrics: {
                total: sessions.length, completed: counts.completed, upcoming, cancelled: counts.cancelled,
                coaches: coaches.size,
                completionRate: closed > 0 ? Math.round(counts.completed / closed * 100) + '%' : '-',
                avgRating: ratingCount ? (ratingSum / ratingCount).toFixed(1) + ' / 5' : '-',
                ratingCount, hours: (completedMinutes / 60).toFixed(1)
            },
            statuses: ['scheduled', 'completed', 'cancelled'].map(k => ({status: STATUS_LABELS[k], count: counts[k] || 0, share: sessions.length ? Math.round((counts[k] || 0) / sessions.length * 100) + '%' : '0%'})),
            ratingDist,
            reviews: sessions.filter(s => s.rating)
        };
        renderPreview(currentReport);
        downloadButton.disabled = false;
    }

    function statsHtml(items) {
        return '<div class="report-preview-stats">' + items.map(item => `<div class="report-preview-stat"><span>${esc(item[0])}</span><strong>${esc(item[1])}</strong></div>`).join('') + '</div>';
    }

    function renderPreview(report) {
        const has = s => report.sections.includes(s);
        let html = `<h3>${esc(report.title)}</h3><p class="report-preview-meta">Job Seeker: ${esc(report.seekerName)} · ${esc(report.range.label)} · Generated ${esc(report.generatedAt)} · ${report.sessions.length} session(s) included</p>`;
        if (has('overview')) {
            html += statsHtml([
                ['Total Sessions', report.metrics.total], ['Completed Sessions', report.metrics.completed],
                ['Upcoming Sessions', report.metrics.upcoming], ['Cancelled Sessions', report.metrics.cancelled],
                ['Coaches Consulted', report.metrics.coaches], ['Completion Rate', report.metrics.completionRate],
                ['Completed Hours', report.metrics.hours], ['Average Rating Given', report.metrics.avgRating]
            ]);
        }
        if (has('status')) {
            html += '<h4>Session status breakdown</h4><div class="report-preview-table-wrap"><table><thead><tr><th>Status</th><th>Sessions</th><th>Share</th></tr></thead><tbody>';
            html += report.statuses.map(item => `<tr><td>${esc(item.status)}</td><td>${esc(item.count)}</td><td>${esc(item.share)}</td></tr>`).join('');
            html += '</tbody></table></div><br>';
        }
        if (has('sessions')) {
            const withNotes = has('notes');
            html += '<h4>Session details</h4><div class="report-preview-table-wrap"><table><thead><tr><th>Coach</th><th>Specialization</th><th>Date</th><th>Time</th><th>Duration</th><th>Status</th>' + (withNotes ? '<th>Notes</th>' : '') + '</tr></thead><tbody>';
            if (report.sessions.length) {
                html += report.sessions.map(s => `<tr><td>${esc(s.coach)}</td><td>${esc(s.specialization)}</td><td>${esc(niceDate(s.date))}</td><td>${esc(s.time)}</td><td>${esc(s.duration)} mins</td><td>${esc(STATUS_LABELS[s.status] || s.status)}</td>${withNotes ? `<td>${esc(s.notes || '-')}</td>` : ''}</tr>`).join('');
            } else {
                html += `<tr><td colspan="${withNotes ? 7 : 6}">No sessions match this reporting period.</td></tr>`;
            }
            html += '</tbody></table></div><br>';
        }
        if (has('feedback')) {
            html += `<h4>Ratings and reviews given</h4><p class="report-preview-meta">Average rating: ${esc(report.metrics.avgRating)} from ${esc(report.metrics.ratingCount)} review(s)</p>`;
            html += '<div class="report-preview-table-wrap"><table><thead><tr><th>Rating</th><th>Reviews</th></tr></thead><tbody>';
            html += [5, 4, 3, 2, 1].map(r => `<tr><td>${esc(stars(r))} (${r})</td><td>${esc(report.ratingDist[r])}</td></tr>`).join('');
            html += '</tbody></table></div><br><div class="report-preview-table-wrap"><table><thead><tr><th>Date</th><th>Coach</th><th>Rating</th><th>Review</th></tr></thead><tbody>';
            if (report.reviews.length) {
                html += report.reviews.map(s => `<tr><td>${esc(niceDate(s.date))}</td><td>${esc(s.coach)}</td><td>${esc(stars(s.rating))}</td><td>${esc(s.review || 'No comment provided.')}</td></tr>`).join('');
            } else {
                html += '<tr><td colspan="4">No reviews were submitted in this reporting period.</td></tr>';
            }
            html += '</tbody></table></div>';
        }
        preview.innerHTML = html;
    }

    function csvCell(v) { return '"' + String(v ?? '').replace(/"/g, '""') + '"'; }
    function downloadCsv(report) {
        const has = s => report.sections.includes(s);
        const lines = [[report.title], ['Job Seeker', report.seekerName], ['Reporting period', report.range.label], ['Generated', report.generatedAt], []];
        if (has('overview')) {
            lines.push(['Overview'], ['Total Sessions', report.metrics.total], ['Completed Sessions', report.metrics.completed], ['Upcoming Sessions', report.metrics.upcoming], ['Cancelled Sessions', report.metrics.cancelled], ['Coaches Consulted', report.metrics.coaches], ['Completion Rate', report.metrics.completionRate], ['Completed Hours', report.metrics.hours], ['Average Rating Given', report.metrics.avgRating], []);
        }
        if (has('status')) {
            lines.push(['Session Status Breakdown'], ['Status', 'Sessions', 'Share']);
            report.statuses.forEach(item => lines.push([item.status, item.count, item.share]));
            lines.push([]);
        }
        if (has('sessions')) {
            const header = ['Coach', 'Specialization', 'Date', 'Time', 'Duration (mins)', 'Status'];
            if (has('notes')) header.push('Notes');
            lines.push(['Session Details'], header);
            report.sessions.forEach(s => {
                const values = [s.coach, s.specialization, s.date, s.time, s.duration, STATUS_LABELS[s.status] || s.status];
                if (has('notes')) values.push(s.notes);
                lines.push(values);
            });
            lines.push([]);
        }
        if (has('feedback')) {
            lines.push(['Ratings and Reviews Given'], ['Average rating', report.metrics.avgRating], ['Date', 'Coach', 'Rating', 'Review']);
            report.reviews.forEach(s => lines.push([s.date, s.coach, s.rating, s.review]));
        }
        const csv = '\ufeff' + lines.map(line => line.map(csvCell).join(',')).join('\r\n');
        const blob = new Blob([csv], {type: 'text/csv;charset=utf-8;'});
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url; link.download = 'careerconnect-jobseeker-' + typeSelect.value + '-report.csv';
        document.body.appendChild(link); link.click(); link.remove(); URL.revokeObjectURL(url);
    }
    function downloadPdf(report) {
        const w = window.open('', '_blank');
        if (!w) { showError('Your browser blocked the report window. Allow pop-ups for this site and try again.'); return; }
        w.document.open();
        w.document.write(`<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>${esc(report.title)}</title><style>body{font:13px Arial,sans-serif;color:#111827;margin:28px}h1{font-size:23px;margin-bottom:6px}h3{margin-top:20px}h4{margin:16px 0 6px}p{color:#4b5563}table{border-collapse:collapse;width:100%;font-size:11px;margin:10px 0 18px}th,td{border:1px solid #d1d5db;padding:7px;text-align:left;overflow-wrap:anywhere}th{background:#f3f4f6}.report-preview-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}.report-preview-stat{border:1px solid #ddd;border-radius:6px;padding:10px}.report-preview-stat span{display:block;font-size:11px;color:#555}.report-preview-stat strong{display:block;font-size:18px;margin-top:5px}.report-preview-meta{font-size:11px;color:#555}@media print{body{margin:12mm}.report-preview-table-wrap{overflow:visible}}</style></head><body><h1>${esc(report.title)}</h1>${preview.innerHTML}<script>window.onload=function(){window.print();};<\/script></body></html>`);
        w.document.close();
    }
    function applyTypeSections() {
        const preset = TYPE_SECTIONS[typeSelect.value];
        if (preset) sectionInputs.forEach(el => { el.checked = preset.includes(el.value); });
    }

    openButton.addEventListener('click', openModal);
    closeButton.addEventListener('click', closeModal);
    cancelButton.addEventListener('click', closeModal);
    backdrop.addEventListener('click', event => { if (event.target === backdrop) closeModal(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && backdrop.classList.contains('is-open')) closeModal(); });
    typeSelect.addEventListener('change', () => { applyTypeSections(); resetReport(); });
    periodSelect.addEventListener('change', () => { customDates.style.display = periodSelect.value === 'custom' ? 'block' : 'none'; resetReport(); });
    [startInput, endInput].forEach(input => input.addEventListener('change', () => {
        if (startInput.value) endInput.min = startInput.value; else endInput.removeAttribute('min');
        if (endInput.value) startInput.max = endInput.value; else startInput.removeAttribute('max');
        resetReport();
    }));
    sectionInputs.forEach(input => input.addEventListener('change', () => {
        if (TYPE_SECTIONS[typeSelect.value]) typeSelect.value = 'custom';
        resetReport();
    }));
    formatSelect.addEventListener('change', () => { downloadButton.textContent = formatSelect.value === 'csv' ? 'Download CSV' : 'Download PDF'; });
    previewButton.addEventListener('click', buildReport);
    downloadButton.addEventListener('click', () => {
        if (!currentReport) { showError('Create a report preview before downloading.'); return; }
        if (formatSelect.value === 'csv') downloadCsv(currentReport); else downloadPdf(currentReport);
    });
    downloadButton.textContent = 'Download PDF';
    applyTypeSections();
})();
</script>
</body>
</html>
