<?php
$displayName = $coach['full_name'] ?? $coach['coach_name'] ?? 'Coach';
if (trim((string)$displayName) === '') {
	$displayName = $coach['coach_name'] ?? 'Coach';
}

// Safe defaults normally prepared by CoachController::reports()
$sessions = $sessions ?? [];
$totalSessions = $totalSessions ?? 0;
$completedCount = $completedCount ?? 0;
$scheduledCount = $scheduledCount ?? 0;
$cancelledCount = $cancelledCount ?? 0;
$upcomingCount = $upcomingCount ?? 0;
$totalEarnings = $totalEarnings ?? 0;
$completedHours = $completedHours ?? 0;
$avgRating = $avgRating ?? 0;
$ratingCount = $ratingCount ?? 0;
$ratingDistribution = $ratingDistribution ?? [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$monthly = $monthly ?? [];
$maxMonthlySessions = $maxMonthlySessions ?? 0;
$totalSlots = $totalSlots ?? 0;
$bookedSlotCount = $bookedSlotCount ?? 0;
$openFutureSlots = $openFutureSlots ?? 0;
$utilisationRate = $utilisationRate ?? 0;
$completionRate = $completionRate ?? 0;
$uniqueClients = $uniqueClients ?? 0;
$hourlyRate = $hourlyRate ?? 0;
$reportPayload = $reportPayload ?? ['coachName' => $displayName, 'hourlyRate' => 0, 'sessions' => [], 'slots' => []];

function coachStatusWidth($count, $total) {
	return $total > 0 ? round(($count / $total) * 100, 1) : 0;
}
function coachBadgeClass($status) {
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
	<title>Coaching Analytics & Reports - CareerConnect</title>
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
		.fill-booked { background: #7c3aed; }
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
		.client-name { font-weight: 700; color: #0a1d37; }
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
<header class="top-header">
	<div class="user-profile" id="userProfile">
		<button type="button" class="user-profile-button" onclick="toggleProfileDropdown()">
			<div class="user-avatar" style="display:flex;align-items:center;justify-content:center;font-weight:700;">
				<?php echo htmlspecialchars(strtoupper(substr($displayName, 0, 1))); ?>
			</div>
			<span class="user-name"><?php echo htmlspecialchars($displayName); ?></span>
			<span class="user-arrow">▼</span>
		</button>
		<div class="profile-dropdown" id="profileDropdown">
			<div class="dropdown-user">
				<div class="user-avatar" style="display:flex;align-items:center;justify-content:center;font-weight:700;">
					<?php echo htmlspecialchars(strtoupper(substr($displayName, 0, 1))); ?>
				</div>
				<div class="dropdown-user-info">
					<strong><?php echo htmlspecialchars($displayName); ?></strong>
					<span><?php echo htmlspecialchars($coach['email'] ?? ''); ?></span>
				</div>
			</div>
			<a href="index.php?action=coach_profile">Profile</a>
			<a href="index.php?action=coach_availability">Availability</a>
			<a href="index.php?action=logout" class="dropdown-logout">Logout</a>
		</div>
	</div>
</header>

<?php
$activePage = 'reports';
require __DIR__ . '/partials/coach_navbar.php';
?>

<main class="container">
	<div class="analytics-page">
		<div class="analytics-heading">
			<div>
				<h1>Coaching Analytics & Insights</h1>
				<p>Track your sessions, client feedback, earnings and availability, then generate downloadable reports.</p>
			</div>
			<div class="analytics-heading-actions">
				<button type="button" class="btn report-primary-btn" id="openReportBuilder">&#128196; Generate Report</button>
				<a href="index.php?action=coach_dashboard#coaching-sessions" class="btn btn-secondary">View Sessions</a>
			</div>
		</div>

		<!-- Summary metrics -->
		<div class="metrics-grid">
			<div class="metric-card">
				<div class="metric-title">Total Sessions</div>
				<div class="metric-value"><?php echo (int)$totalSessions; ?></div>
				<div class="metric-note"><?php echo (int)$uniqueClients; ?> unique client<?php echo $uniqueClients === 1 ? '' : 's'; ?></div>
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
				<div class="metric-title">Estimated Earnings</div>
				<div class="metric-value" style="font-size:24px;">Rs. <?php echo number_format($totalEarnings, 2); ?></div>
				<div class="metric-note">Completed hours × Rs. <?php echo number_format($hourlyRate, 2); ?>/hr</div>
			</div>
		</div>

		<div class="analytics-grid">
			<!-- Session status -->
			<div class="analytics-card">
				<h2>Session Status</h2>
				<p class="card-description">Current status of all coaching sessions booked with you.</p>
				<?php foreach ([['Scheduled', $scheduledCount, 'fill-scheduled'], ['Completed', $completedCount, 'fill-completed'], ['Cancelled', $cancelledCount, 'fill-cancelled']] as $s): ?>
					<div class="status-row">
						<div class="status-info">
							<span class="status-name"><?php echo $s[0]; ?></span>
							<span class="status-number"><?php echo (int)$s[1]; ?></span>
						</div>
						<div class="progress-track"><div class="progress-fill <?php echo $s[2]; ?>" style="width:<?php echo coachStatusWidth($s[1], $totalSessions); ?>%;"></div></div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Ratings -->
			<div class="analytics-card">
				<h2>Client Ratings</h2>
				<p class="card-description">
					<?php if ($ratingCount > 0): ?>
						Average rating <strong><?php echo number_format($avgRating, 1); ?> / 5</strong> from <?php echo (int)$ratingCount; ?> review<?php echo $ratingCount === 1 ? '' : 's'; ?>.
					<?php else: ?>
						No client reviews have been submitted yet.
					<?php endif; ?>
				</p>
				<?php foreach ($ratingDistribution as $stars => $count): ?>
					<div class="status-row">
						<div class="status-info">
							<span class="status-name"><span class="stars"><?php echo str_repeat('★', $stars) . str_repeat('☆', 5 - $stars); ?></span></span>
							<span class="status-number"><?php echo (int)$count; ?></span>
						</div>
						<div class="progress-track"><div class="progress-fill fill-rating" style="width:<?php echo coachStatusWidth($count, $ratingCount); ?>%;"></div></div>
					</div>
				<?php endforeach; ?>
			</div>

			<!-- Monthly activity -->
			<div class="analytics-card">
				<h2>Monthly Activity</h2>
				<p class="card-description">Sessions and completed earnings for the most recent months with activity.</p>
				<?php if (!empty($monthly)): ?>
					<?php foreach ($monthly as $month => $m): ?>
						<div class="status-row">
							<div class="status-info">
								<span class="status-name"><?php echo date('F Y', strtotime($month . '-01')); ?></span>
								<span class="status-number"><?php echo (int)$m['sessions']; ?> session<?php echo $m['sessions'] === 1 ? '' : 's'; ?> · Rs. <?php echo number_format($m['earnings'], 2); ?></span>
							</div>
							<div class="progress-track"><div class="progress-fill" style="width:<?php echo coachStatusWidth($m['sessions'], $maxMonthlySessions); ?>%;"></div></div>
						</div>
					<?php endforeach; ?>
				<?php else: ?>
					<div class="empty-message">No session activity recorded yet.</div>
				<?php endif; ?>
			</div>

			<!-- Availability utilisation -->
			<div class="analytics-card">
				<h2>Availability Utilisation</h2>
				<p class="card-description">How much of your published availability has been booked by job seekers.</p>
				<div class="status-row">
					<div class="status-info"><span class="status-name">Published slots</span><span class="status-number"><?php echo (int)$totalSlots; ?></span></div>
					<div class="progress-track"><div class="progress-fill" style="width:<?php echo $totalSlots > 0 ? 100 : 0; ?>%;"></div></div>
				</div>
				<div class="status-row">
					<div class="status-info"><span class="status-name">Booked slots</span><span class="status-number"><?php echo (int)$bookedSlotCount; ?> (<?php echo $utilisationRate; ?>%)</span></div>
					<div class="progress-track"><div class="progress-fill fill-booked" style="width:<?php echo $utilisationRate; ?>%;"></div></div>
				</div>
				<div class="status-row">
					<div class="status-info"><span class="status-name">Open upcoming slots</span><span class="status-number"><?php echo (int)$openFutureSlots; ?></span></div>
					<div class="progress-track"><div class="progress-fill fill-completed" style="width:<?php echo coachStatusWidth($openFutureSlots, $totalSlots); ?>%;"></div></div>
				</div>
			</div>
		</div>

		<!-- Session performance table -->
		<div class="performance-card">
			<div class="performance-header">
				<div>
					<h2>Session History</h2>
					<p>All coaching sessions booked with you, including client ratings.</p>
				</div>
			</div>

			<?php if (!empty($sessions)): ?>
				<div class="performance-filters">
					<div class="form-group">
						<label for="sessionSearch">Search client</label>
						<input type="search" id="sessionSearch" placeholder="Name or email" maxlength="100">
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
							<option value="client-asc">Client A–Z</option>
						</select>
					</div>
					<button type="button" class="clear-performance-filters" id="clearSessionFilters">Clear filters</button>
				</div>
				<p class="performance-filter-summary" id="sessionFilterSummary"></p>

				<div class="table-wrapper">
					<table class="performance-table">
						<thead>
							<tr>
								<th style="width:24%;">Client</th>
								<th style="width:16%;">Date</th>
								<th style="width:10%;">Time</th>
								<th style="width:10%;">Duration</th>
								<th style="width:12%;">Status</th>
								<th style="width:12%;">Rating</th>
								<th style="width:16%;">Earnings</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($sessions as $i => $row): ?>
								<?php $rating = (int)($row['rating'] ?? 0); ?>
								<tr class="performance-row"
									data-original-index="<?php echo $i; ?>"
									data-client="<?php echo htmlspecialchars(strtolower($row['client_name'] . ' ' . ($row['email'] ?? ''))); ?>"
									data-client-name="<?php echo htmlspecialchars($row['client_name']); ?>"
									data-status="<?php echo htmlspecialchars($row['status']); ?>"
									data-date="<?php echo htmlspecialchars($row['session_date']); ?>"
									data-rating="<?php echo $rating; ?>">
									<td data-label="Client">
										<div class="client-name"><?php echo htmlspecialchars($row['client_name']); ?></div>
										<div style="color:#64748b;font-size:11px;"><?php echo htmlspecialchars($row['email'] ?? ''); ?></div>
									</td>
									<td data-label="Date"><?php echo date('M d, Y', strtotime($row['session_date'])); ?></td>
									<td data-label="Time"><?php echo date('g:i A', strtotime($row['session_date'])); ?></td>
									<td data-label="Duration"><?php echo (int)$row['duration_minutes']; ?> mins</td>
									<td data-label="Status"><span class="status-badge <?php echo coachBadgeClass($row['status']); ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
									<td data-label="Rating">
										<?php if ($rating > 0): ?>
											<span class="stars"><?php echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating); ?></span>
										<?php else: ?>
											<span style="color:#94a3b8;">—</span>
										<?php endif; ?>
									</td>
									<td data-label="Earnings"><?php echo $row['earnings'] > 0 ? 'Rs. ' . number_format($row['earnings'], 2) : '—'; ?></td>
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
				<div class="empty-message">No coaching sessions have been booked with you yet.</div>
			<?php endif; ?>
		</div>
	</div>
</main>

<!-- Report builder modal (same format as the Company recruitment report) -->
<div class="report-modal-backdrop" id="reportModalBackdrop" aria-hidden="true">
	<section class="report-modal" role="dialog" aria-modal="true" aria-labelledby="reportModalTitle">
		<div class="report-modal-header">
			<div>
				<h2 id="reportModalTitle">Generate Coaching Report</h2>
				<p>Choose a report type, a reporting period and the information to include, then preview and download your report.</p>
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
							<option value="full">Full coaching performance report</option>
							<option value="sessions">Session activity report</option>
							<option value="earnings">Earnings report</option>
							<option value="feedback">Client feedback &amp; ratings report</option>
							<option value="availability">Availability utilisation report</option>
							<option value="custom">Custom (choose sections)</option>
						</select>
					</div>
					<div class="report-field">
						<label for="reportPeriod">Reporting period</label>
						<select id="reportPeriod">
							<option value="all">All available coaching data</option>
							<option value="month">This month (sessions dated this month)</option>
							<option value="week">This week (sessions dated this week)</option>
							<option value="custom">Custom session-date range</option>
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
						<label class="report-check"><input type="checkbox" name="reportSection" value="overview" checked> <span>Coaching overview and summary metrics</span></label>
						<label class="report-check"><input type="checkbox" name="reportSection" value="status" checked> <span>Session status breakdown</span></label>
						<label class="report-check"><input type="checkbox" name="reportSection" value="sessions" checked> <span>Session details (client, date, duration, status)</span></label>
						<label class="report-check"><input type="checkbox" name="reportSection" value="notes"> <span>Session notes in session details</span></label>
						<label class="report-check"><input type="checkbox" name="reportSection" value="earnings" checked> <span>Monthly earnings summary</span></label>
						<label class="report-check"><input type="checkbox" name="reportSection" value="feedback" checked> <span>Client ratings and reviews</span></label>
						<label class="report-check"><input type="checkbox" name="reportSection" value="availability" checked> <span>Availability slots and utilisation</span></label>
					</div>
					<p class="report-note">Date ranges filter sessions by their session date and availability by slot date. Earnings are estimated from completed session hours × your current hourly rate.</p>
				</div>
				<div>
					<div class="report-preview" id="reportPreview" aria-live="polite">
						<h3>Report preview</h3>
						<p class="report-preview-meta">Choose your settings, then select “Create report preview”.</p>
						<p class="report-note">The preview will use your coaching sessions, reviews and availability records.</p>
					</div>
					<div style="display:flex;justify-content:flex-end;margin-top:12px;">
						<button type="button" class="btn" id="createReportPreview">Create report preview</button>
					</div>
				</div>
			</div>
		</div>
		<div class="report-modal-footer">
			<span class="report-note">Reports are generated from your current coaching records.</span>
			<div class="report-footer-actions">
				<button type="button" class="btn btn-secondary" id="cancelReportBuilder">Cancel</button>
				<button type="button" class="btn" id="downloadReport" disabled>Download report</button>
			</div>
		</div>
	</section>
</div>

<script>
// Report data supplied by CoachController::reports()
const COACH_REPORT_DATA = <?php echo json_encode($reportPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;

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
		filteredRows = rows.filter(row => (!query || (row.dataset.client || '').includes(query)) && (!status || row.dataset.status === status));
		const sort = sortSelect.value;
		filteredRows.sort((a, b) => {
			if (sort === 'date-asc') return (a.dataset.date || '').localeCompare(b.dataset.date || '');
			if (sort === 'rating-desc') return Number(b.dataset.rating) - Number(a.dataset.rating) || (b.dataset.date || '').localeCompare(a.dataset.date || '');
			if (sort === 'client-asc') return (a.dataset.clientName || '').localeCompare(b.dataset.clientName || '');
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
		full: 'Coaching Performance Report',
		sessions: 'Coaching Session Activity Report',
		earnings: 'Coaching Earnings Report',
		feedback: 'Client Feedback & Ratings Report',
		availability: 'Availability Utilisation Report',
		custom: 'Coaching Analytics Report'
	};
	const TYPE_SECTIONS = {
		full: ['overview', 'status', 'sessions', 'earnings', 'feedback', 'availability'],
		sessions: ['overview', 'status', 'sessions', 'notes'],
		earnings: ['overview', 'earnings', 'sessions'],
		feedback: ['overview', 'feedback'],
		availability: ['availability']
	};
	const STATUS_LABELS = {scheduled: 'Scheduled', completed: 'Completed', cancelled: 'Cancelled'};
	let currentReport = null;

	function pad(n) { return String(n).padStart(2, '0'); }
	function isoDate(d) { return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; }
	function money(v) { return 'Rs. ' + Number(v || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
	function stars(r) { return r ? '★'.repeat(r) + '☆'.repeat(5 - r) : '-'; }
	function niceDate(iso) {
		if (!iso) return '-';
		const [y, m, d] = iso.split('-').map(Number);
		return new Date(y, m - 1, d).toLocaleDateString('en-US', {month: 'short', day: '2-digit', year: 'numeric'});
	}
	function openModal() {
		backdrop.classList.add('is-open');
		backdrop.setAttribute('aria-hidden', 'false');
		document.body.style.overflow = 'hidden';
		closeButton.focus();
	}
	function closeModal() {
		backdrop.classList.remove('is-open');
		backdrop.setAttribute('aria-hidden', 'true');
		document.body.style.overflow = '';
		openButton.focus();
	}
	function showError(message) { errorBox.textContent = message; errorBox.classList.add('is-visible'); }
	function clearError() { errorBox.textContent = ''; errorBox.classList.remove('is-visible'); }
	function resetReport() { currentReport = null; downloadButton.disabled = true; clearError(); }
	function esc(value) {
		return String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
	}
	function getSelectedSections() { return sectionInputs.filter(el => el.checked).map(el => el.value); }
	function dateInRange(date, start, end) {
		if (!date) return false;
		return (!start || date >= start) && (!end || date <= end);
	}
	function getRange() {
		const period = periodSelect.value;
		const now = new Date();
		if (period === 'all') return {label: 'All available coaching data', start: '', end: ''};
		if (period === 'month') {
			return {label: 'This month (' + now.toLocaleDateString('en-US', {month: 'long', year: 'numeric'}) + ')', start: isoDate(new Date(now.getFullYear(), now.getMonth(), 1)), end: isoDate(new Date(now.getFullYear(), now.getMonth() + 1, 0))};
		}
		if (period === 'week') {
			const day = now.getDay();
			const monday = new Date(now);
			monday.setDate(now.getDate() + (day === 0 ? -6 : 1 - day));
			const sunday = new Date(monday);
			sunday.setDate(monday.getDate() + 6);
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
		const sessions = COACH_REPORT_DATA.sessions.filter(s => all || dateInRange(s.date, range.start, range.end));
		const slots = COACH_REPORT_DATA.slots.filter(s => all || dateInRange(s.date, range.start, range.end));

		const counts = {scheduled: 0, completed: 0, cancelled: 0};
		const clients = new Set();
		const ratingDist = {5: 0, 4: 0, 3: 0, 2: 0, 1: 0};
		const months = {};
		let ratingSum = 0, ratingCount = 0, completedMinutes = 0, earnings = 0;
		const todayIso = isoDate(new Date());
		let upcoming = 0;

		sessions.forEach(s => {
			counts[s.status] = (counts[s.status] || 0) + 1;
			clients.add(s.email || s.client);
			if (s.status === 'scheduled' && s.date >= todayIso) upcoming++;
			if (s.status === 'completed') { completedMinutes += s.duration; earnings += s.earnings; }
			if (s.rating >= 1 && s.rating <= 5) { ratingSum += s.rating; ratingCount++; ratingDist[s.rating]++; }
			const key = s.date.slice(0, 7);
			months[key] = months[key] || {sessions: 0, completed: 0, minutes: 0, earnings: 0};
			months[key].sessions++;
			if (s.status === 'completed') { months[key].completed++; months[key].minutes += s.duration; months[key].earnings += s.earnings; }
		});

		const closed = counts.completed + counts.cancelled;
		const bookedSlots = slots.filter(s => s.booked).length;

		currentReport = {
			title: 'CareerConnect ' + TYPE_TITLES[typeSelect.value],
			coachName: COACH_REPORT_DATA.coachName,
			hourlyRate: COACH_REPORT_DATA.hourlyRate,
			generatedAt: new Date().toLocaleString(),
			range,
			sections,
			sessions,
			slots,
			metrics: {
				total: sessions.length,
				completed: counts.completed,
				upcoming,
				cancelled: counts.cancelled,
				clients: clients.size,
				completionRate: closed > 0 ? Math.round(counts.completed / closed * 100) + '%' : '-',
				avgRating: ratingCount ? (ratingSum / ratingCount).toFixed(1) + ' / 5' : '-',
				ratingCount,
				hours: (completedMinutes / 60).toFixed(1),
				earnings
			},
			statuses: ['scheduled', 'completed', 'cancelled'].map(k => ({status: STATUS_LABELS[k], count: counts[k] || 0, share: sessions.length ? Math.round((counts[k] || 0) / sessions.length * 100) + '%' : '0%'})),
			months: Object.keys(months).sort().map(k => ({month: k, ...months[k]})),
			ratingDist,
			reviews: sessions.filter(s => s.rating),
			availability: {total: slots.length, booked: bookedSlots, open: slots.length - bookedSlots, rate: slots.length ? Math.round(bookedSlots / slots.length * 100) + '%' : '0%'}
		};
		renderPreview(currentReport);
		downloadButton.disabled = false;
	}

	function statsHtml(items) {
		return '<div class="report-preview-stats">' + items.map(item => `<div class="report-preview-stat"><span>${esc(item[0])}</span><strong>${esc(item[1])}</strong></div>`).join('') + '</div>';
	}
	function monthLabel(key) {
		const [y, m] = key.split('-').map(Number);
		return new Date(y, m - 1, 1).toLocaleDateString('en-US', {month: 'long', year: 'numeric'});
	}

	function renderPreview(report) {
		const has = s => report.sections.includes(s);
		let html = `<h3>${esc(report.title)}</h3><p class="report-preview-meta">Coach: ${esc(report.coachName)} · ${esc(report.range.label)} · Generated ${esc(report.generatedAt)} · ${report.sessions.length} session(s) included</p>`;
		if (has('overview')) {
			html += statsHtml([
				['Total Sessions', report.metrics.total], ['Completed Sessions', report.metrics.completed],
				['Upcoming Sessions', report.metrics.upcoming], ['Cancelled Sessions', report.metrics.cancelled],
				['Unique Clients', report.metrics.clients], ['Completion Rate', report.metrics.completionRate],
				['Average Rating', report.metrics.avgRating], ['Estimated Earnings', money(report.metrics.earnings)]
			]);
		}
		if (has('status')) {
			html += '<h4>Session status breakdown</h4><div class="report-preview-table-wrap"><table><thead><tr><th>Status</th><th>Sessions</th><th>Share</th></tr></thead><tbody>';
			html += report.statuses.map(item => `<tr><td>${esc(item.status)}</td><td>${esc(item.count)}</td><td>${esc(item.share)}</td></tr>`).join('');
			html += '</tbody></table></div><br>';
		}
		if (has('sessions')) {
			const withNotes = has('notes');
			html += '<h4>Session details</h4><div class="report-preview-table-wrap"><table><thead><tr><th>Client</th><th>Email</th><th>Date</th><th>Time</th><th>Duration</th><th>Status</th><th>Earnings</th>' + (withNotes ? '<th>Notes</th>' : '') + '</tr></thead><tbody>';
			if (report.sessions.length) {
				html += report.sessions.map(s => `<tr><td>${esc(s.client)}</td><td>${esc(s.email || '-')}</td><td>${esc(niceDate(s.date))}</td><td>${esc(s.time)}</td><td>${esc(s.duration)} mins</td><td>${esc(STATUS_LABELS[s.status] || s.status)}</td><td>${s.earnings ? esc(money(s.earnings)) : '-'}</td>${withNotes ? `<td>${esc(s.notes || '-')}</td>` : ''}</tr>`).join('');
			} else {
				html += `<tr><td colspan="${withNotes ? 8 : 7}">No sessions match this reporting period.</td></tr>`;
			}
			html += '</tbody></table></div><br>';
		}
		if (has('earnings')) {
			html += `<h4>Monthly earnings summary</h4><p class="report-preview-meta">Hourly rate: ${esc(money(report.hourlyRate))} · Completed hours: ${esc(report.metrics.hours)}</p><div class="report-preview-table-wrap"><table><thead><tr><th>Month</th><th>Sessions</th><th>Completed</th><th>Hours</th><th>Earnings</th></tr></thead><tbody>`;
			if (report.months.length) {
				html += report.months.map(m => `<tr><td>${esc(monthLabel(m.month))}</td><td>${esc(m.sessions)}</td><td>${esc(m.completed)}</td><td>${esc((m.minutes / 60).toFixed(1))}</td><td>${esc(money(m.earnings))}</td></tr>`).join('');
				html += `<tr><th>Total</th><th>${esc(report.metrics.total)}</th><th>${esc(report.metrics.completed)}</th><th>${esc(report.metrics.hours)}</th><th>${esc(money(report.metrics.earnings))}</th></tr>`;
			} else {
				html += '<tr><td colspan="5">No sessions match this reporting period.</td></tr>';
			}
			html += '</tbody></table></div><br>';
		}
		if (has('feedback')) {
			html += `<h4>Client ratings and reviews</h4><p class="report-preview-meta">Average rating: ${esc(report.metrics.avgRating)} from ${esc(report.metrics.ratingCount)} review(s)</p>`;
			html += '<div class="report-preview-table-wrap"><table><thead><tr><th>Rating</th><th>Reviews</th></tr></thead><tbody>';
			html += [5, 4, 3, 2, 1].map(r => `<tr><td>${esc(stars(r))} (${r})</td><td>${esc(report.ratingDist[r])}</td></tr>`).join('');
			html += '</tbody></table></div><br><div class="report-preview-table-wrap"><table><thead><tr><th>Date</th><th>Client</th><th>Rating</th><th>Review</th></tr></thead><tbody>';
			if (report.reviews.length) {
				html += report.reviews.map(s => `<tr><td>${esc(niceDate(s.date))}</td><td>${esc(s.client)}</td><td>${esc(stars(s.rating))}</td><td>${esc(s.review || 'No comment provided.')}</td></tr>`).join('');
			} else {
				html += '<tr><td colspan="4">No reviews were submitted in this reporting period.</td></tr>';
			}
			html += '</tbody></table></div><br>';
		}
		if (has('availability')) {
			html += '<h4>Availability slots and utilisation</h4>' + statsHtml([
				['Published Slots', report.availability.total], ['Booked Slots', report.availability.booked],
				['Unbooked Slots', report.availability.open], ['Utilisation Rate', report.availability.rate]
			]);
			html += '<div class="report-preview-table-wrap"><table><thead><tr><th>Date</th><th>Time</th><th>Status</th></tr></thead><tbody>';
			if (report.slots.length) {
				html += report.slots.map(s => `<tr><td>${esc(niceDate(s.date))}</td><td>${esc(s.start)} – ${esc(s.end)}</td><td>${s.booked ? 'Booked' : 'Available'}</td></tr>`).join('');
			} else {
				html += '<tr><td colspan="3">No availability slots match this reporting period.</td></tr>';
			}
			html += '</tbody></table></div>';
		}
		preview.innerHTML = html;
	}

	function csvCell(value) { return '"' + String(value ?? '').replace(/"/g, '""') + '"'; }
	function downloadCsv(report) {
		const has = s => report.sections.includes(s);
		const lines = [[report.title], ['Coach', report.coachName], ['Reporting period', report.range.label], ['Generated', report.generatedAt], []];
		if (has('overview')) {
			lines.push(['Coaching Overview'], ['Total Sessions', report.metrics.total], ['Completed Sessions', report.metrics.completed], ['Upcoming Sessions', report.metrics.upcoming], ['Cancelled Sessions', report.metrics.cancelled], ['Unique Clients', report.metrics.clients], ['Completion Rate', report.metrics.completionRate], ['Average Rating', report.metrics.avgRating], ['Estimated Earnings (LKR)', report.metrics.earnings.toFixed(2)], []);
		}
		if (has('status')) {
			lines.push(['Session Status Breakdown'], ['Status', 'Sessions', 'Share']);
			report.statuses.forEach(item => lines.push([item.status, item.count, item.share]));
			lines.push([]);
		}
		if (has('sessions')) {
			const header = ['Client', 'Email', 'Date', 'Time', 'Duration (mins)', 'Status', 'Earnings (LKR)'];
			if (has('notes')) header.push('Notes');
			lines.push(['Session Details'], header);
			report.sessions.forEach(s => {
				const values = [s.client, s.email, s.date, s.time, s.duration, STATUS_LABELS[s.status] || s.status, s.earnings.toFixed(2)];
				if (has('notes')) values.push(s.notes);
				lines.push(values);
			});
			lines.push([]);
		}
		if (has('earnings')) {
			lines.push(['Monthly Earnings Summary'], ['Hourly rate (LKR)', Number(report.hourlyRate).toFixed(2)], ['Month', 'Sessions', 'Completed', 'Hours', 'Earnings (LKR)']);
			report.months.forEach(m => lines.push([monthLabel(m.month), m.sessions, m.completed, (m.minutes / 60).toFixed(1), m.earnings.toFixed(2)]));
			lines.push(['Total', report.metrics.total, report.metrics.completed, report.metrics.hours, report.metrics.earnings.toFixed(2)], []);
		}
		if (has('feedback')) {
			lines.push(['Client Ratings and Reviews'], ['Average rating', report.metrics.avgRating], ['Rating', 'Reviews']);
			[5, 4, 3, 2, 1].forEach(r => lines.push([r + ' star', report.ratingDist[r]]));
			lines.push([], ['Date', 'Client', 'Rating', 'Review']);
			report.reviews.forEach(s => lines.push([s.date, s.client, s.rating, s.review]));
			lines.push([]);
		}
		if (has('availability')) {
			lines.push(['Availability Utilisation'], ['Published Slots', report.availability.total], ['Booked Slots', report.availability.booked], ['Unbooked Slots', report.availability.open], ['Utilisation Rate', report.availability.rate], [], ['Date', 'Start', 'End', 'Status']);
			report.slots.forEach(s => lines.push([s.date, s.start, s.end, s.booked ? 'Booked' : 'Available']));
		}
		const csv = '﻿' + lines.map(line => line.map(csvCell).join(',')).join('\r\n');
		const blob = new Blob([csv], {type: 'text/csv;charset=utf-8;'});
		const url = URL.createObjectURL(blob);
		const link = document.createElement('a');
		link.href = url;
		link.download = 'careerconnect-coaching-' + typeSelect.value + '-report.csv';
		document.body.appendChild(link); link.click(); link.remove(); URL.revokeObjectURL(url);
	}
	function downloadPdf(report) {
		const reportWindow = window.open('', '_blank');
		if (!reportWindow) { showError('Your browser blocked the report window. Allow pop-ups for this site and try again.'); return; }
		const sectionsHtml = preview.innerHTML;
		reportWindow.document.open();
		reportWindow.document.write(`<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>${esc(report.title)}</title><style>body{font:13px Arial,sans-serif;color:#111827;margin:28px}h1{font-size:23px;margin-bottom:6px}h3{margin-top:20px}h4{margin:16px 0 6px}p{color:#4b5563}table{border-collapse:collapse;width:100%;font-size:11px;margin:10px 0 18px}th,td{border:1px solid #d1d5db;padding:7px;text-align:left;overflow-wrap:anywhere}th{background:#f3f4f6}.report-preview-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:8px}.report-preview-stat{border:1px solid #ddd;border-radius:6px;padding:10px}.report-preview-stat span{display:block;font-size:11px;color:#555}.report-preview-stat strong{display:block;font-size:18px;margin-top:5px}.report-preview-meta{font-size:11px;color:#555}@media print{body{margin:12mm}.report-preview-table-wrap{overflow:visible}}</style></head><body><h1>${esc(report.title)}</h1>${sectionsHtml}<script>window.onload=function(){window.print();};<\/script></body></html>`);
		reportWindow.document.close();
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
	periodSelect.addEventListener('change', () => {
		customDates.style.display = periodSelect.value === 'custom' ? 'block' : 'none';
		resetReport();
	});
	[startInput, endInput].forEach(input => input.addEventListener('change', () => {
		// Keep the custom range valid: end date cannot be before start date
		if (startInput.value) endInput.min = startInput.value; else endInput.removeAttribute('min');
		if (endInput.value) startInput.max = endInput.value; else startInput.removeAttribute('max');
		resetReport();
	}));
	sectionInputs.forEach(input => input.addEventListener('change', () => {
		const preset = TYPE_SECTIONS[typeSelect.value];
		if (preset) typeSelect.value = 'custom';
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

// Profile dropdown
function toggleProfileDropdown() {
	const dropdown = document.getElementById('profileDropdown');
	if (dropdown) dropdown.classList.toggle('show');
}
window.addEventListener('click', function (e) {
	const userProfile = document.getElementById('userProfile');
	const dropdown = document.getElementById('profileDropdown');
	if (userProfile && dropdown && !userProfile.contains(e.target)) dropdown.classList.remove('show');
});
</script>
</body>
</html>
