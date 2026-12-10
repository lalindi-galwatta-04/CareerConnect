<?php
// Combine database coaches with demo mock records
$mockupCoaches = [
    [
        'user_id' => 10,
        'coach_name' => 'Dr. Samantha Wickramasinghe',
        'email' => 'samantha.w@careercoaching.lk',
        'phone_number' => '0112765432',
        'specialization' => 'Executive & Leadership Development',
        'hourly_rate' => 5000.00,
        'total_sessions' => 14,
        'status' => 'VERIFIED',
        'registered_date' => '2026-09-18'
    ],
    [
        'user_id' => 12,
        'coach_name' => 'Nimal Jayawardena',
        'email' => 'nimal.j@techcareers.lk',
        'phone_number' => '0778899001',
        'specialization' => 'IT & Software Engineering Careers',
        'hourly_rate' => 3500.00,
        'total_sessions' => 8,
        'status' => 'VERIFIED',
        'registered_date' => '2026-09-19'
    ],
    [
        'user_id' => 13,
        'coach_name' => 'Dilshan Ranasinghe',
        'email' => 'dilshan.coach@gmail.com',
        'phone_number' => '0714455667',
        'specialization' => 'Resume Building & Interview Strategy',
        'hourly_rate' => 2500.00,
        'total_sessions' => 0,
        'status' => 'PENDING',
        'registered_date' => '2026-09-22'
    ],
    [
        'user_id' => 14,
        'coach_name' => 'Anoma Senanayake',
        'email' => 'anoma.s@coachinghub.lk',
        'phone_number' => '0781122445',
        'specialization' => 'Career Transitions & HR Guidance',
        'hourly_rate' => 4000.00,
        'total_sessions' => 6,
        'status' => 'VERIFIED',
        'registered_date' => '2026-09-23'
    ],
    [
        'user_id' => 15,
        'coach_name' => 'Kavindu Mendis',
        'email' => 'kavindu.m@growthcareers.lk',
        'phone_number' => '0769988776',
        'specialization' => 'Undergraduate & Entry-Level Mentorship',
        'hourly_rate' => 2000.00,
        'total_sessions' => 2,
        'status' => 'PENDING',
        'registered_date' => '2026-09-24'
    ]
];

if (empty($coaches)) {
    $coaches = $mockupCoaches;
} else {
    $existingNames = array_map(function($c) { return strtolower($c['coach_name'] ?? ''); }, $coaches);
    foreach ($mockupCoaches as $mc) {
        if (!in_array(strtolower($mc['coach_name']), $existingNames)) {
            $coaches[] = $mc;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Coaches Management - CareerConnect Admin</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
        require_once __DIR__ . '/partials/admin_helpers.php';
        $adminActivePage = 'coaches';
        require __DIR__ . '/partials/admin_sidebar.php';
        require __DIR__ . '/partials/admin_header.php';
    ?>

    <div class="container">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Career Coaches Management</h1>
        </div>

        <?php if (isset($_GET['approved'])): ?>
            <div class="ap ap-u-1">
                <span class="ap ap-u-2">&#10003;</span> Career Coach account approved successfully! Status marked as Completed.
            </div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div class="ap ap-u-3">
                <span class="ap ap-u-4">&#10007;</span> Career Coach account registration has been rejected. Notification recorded.
            </div>
        <?php endif; ?>

        <!-- Career Coaches Management Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="coachFilter" class="admin-filter-label ap ap-u-7">Filter by Status / Rate:</label>
                    <select id="coachFilter" class="admin-select" onchange="filterCoaches(this.value)">
                        <option value="all">All Career Coaches</option>
                        <option value="VERIFIED">Verified Coaches</option>
                        <option value="PENDING">Pending Approval</option>
                        <option value="REJECTED">Rejected Coaches</option>
                        <option value="premium">Premium (> LKR 3,000)</option>
                        <option value="standard">Standard (<= LKR 3,000)</option>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge ap ap-u-34">
                        Total Coaches: <strong id="totalCoachesCount" class="ap ap-u-35"><?php echo count($coaches ?? []); ?></strong>
                    </span>
                </div>
            </div>

            <!-- Coaches Table -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>COACH NAME</th>
                            <th>EMAIL</th>
                            <th>PHONE</th>
                            <th>SPECIALIZATION</th>
                            <th>HOURLY RATE</th>
                            <th class="text-center">DOCUMENT</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="coachesTableBody">
                        <?php if (!empty($coaches)): ?>
                            <?php foreach ($coaches as $c):
                                $state = adminGetApprovalState($c);
                                $rate = (float)($c['hourly_rate'] ?? 2500.00);
                            ?>
                                <tr class="coach-record-row" data-rate="<?php echo $rate; ?>" data-status="<?php echo $state['statusText']; ?>">
                                    <td class="admin-td-primary ap ap-u-36"><?php echo htmlspecialchars($c['coach_name'] ?? 'Career Coach'); ?></td>
                                    <td class="admin-td-muted ap ap-u-37"><?php echo htmlspecialchars($c['email'] ?? 'N/A'); ?></td>
                                    <td class="admin-td-muted ap ap-u-37"><?php echo htmlspecialchars($c['phone_number'] ?? 'N/A'); ?></td>
                                    <td class="admin-td-brand ap ap-u-38"><?php echo htmlspecialchars($c['specialization'] ?? 'General Mentorship'); ?></td>
                                    <td class="admin-td-primary ap ap-u-39">LKR <?php echo number_format($rate, 2); ?> / hr</td>
                                    <td class="text-center"><?php echo adminRenderDocCell($c['document'] ?? null); ?></td>
                                    <td class="text-center"><?php echo adminRenderStatusBadge($state, $c['rejection_reason'] ?? null); ?></td>
                                    <td class="admin-td-actions"><?php echo adminRenderApprovalActions((int)$c['user_id'], $c['coach_name'] ?? 'Entity', $c['email'] ?? '', $state, 'coaches', $c['rejection_reason'] ?? null); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="coachesEmptyState" class="<?php echo empty($coaches) ? '' : 'ap-hidden'; ?>">
                            <td colspan="8" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="9" cy="7" r="4"></circle>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No career coaches found for the selected filter.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="coachesPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons"></div>
            </div>
        </div>
    </div>

        <?php
        $rejectModalFrom = 'coaches';
        $rejectModalTitle = 'Reject Registration';
        $rejectModalDesc = 'An in-app notification with your reason will be delivered when this account logs in.';
        $rejectModalPlaceholder = 'Explain why the registration was rejected...';
        require __DIR__ . '/partials/reject_modal.php';
    ?>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var coachesPager = initApTablePagination({
            rowSelector: '#coachesTableBody tr.coach-record-row',
            emptyStateId: 'coachesEmptyState',
            countSpanId: 'totalCoachesCount',
            paginationContainerId: 'coachesPagination',
            filterFn: function(row, activeFilter) {
                var rate = parseFloat(row.getAttribute('data-rate') || '0');
                var status = (row.getAttribute('data-status') || '').toUpperCase();
                if (activeFilter === 'VERIFIED' || activeFilter === 'PENDING' || activeFilter === 'REJECTED') return status === activeFilter;
                if (activeFilter === 'premium') return rate > 3000;
                if (activeFilter === 'standard') return rate <= 3000;
                return true;
            }
        });
        function filterCoaches(filterValue) { coachesPager.setFilter(filterValue); }
    </script>
</body>
</html>
