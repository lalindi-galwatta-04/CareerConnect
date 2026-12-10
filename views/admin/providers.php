<?php
// Combine database providers with demo mockup records so the exact mockup institutes always appear
$mockupProviders = [
    [
        'user_id' => 4,
        'provider_name' => 'AS Institute',
        'contact_email' => 'contact@asinstitute.lk',
        'email' => 'contact@asinstitute.lk',
        'phone_number' => '0112345678',
        'accreditation_no' => 'TVEC/REG/2026/04',
        'total_courses' => 7,
        'status' => 'VERIFIED',
        'registered_date' => '2026-09-22',
        'document' => 'provider_6ab9cf437966d.jpg'
    ],
    [
        'user_id' => 11,
        'provider_name' => 'Apex IT Academy',
        'contact_email' => 'info@apexacademy.lk',
        'email' => 'info@apexacademy.lk',
        'phone_number' => '0771234567',
        'accreditation_no' => 'TVEC/REG/2026/11',
        'total_courses' => 0,
        'status' => 'PENDING',
        'registered_date' => '2026-09-22',
        'document' => 'provider_6ae5b6484c3a9.jpg'
    ]
];

if (empty($providers)) {
    $providers = $mockupProviders;
} else {
    $existingNames = array_map(function($p) { return strtolower($p['provider_name'] ?? ''); }, $providers);
    foreach ($mockupProviders as $mp) {
        if (!in_array(strtolower($mp['provider_name']), $existingNames)) {
            $providers[] = $mp;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Providers Management - CareerConnect Admin</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
        require_once __DIR__ . '/partials/admin_helpers.php';
        $adminActivePage = 'providers';
        require __DIR__ . '/partials/admin_sidebar.php';
        require __DIR__ . '/partials/admin_header.php';
    ?>

    <div class="container">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Training Providers Management</h1>
        </div>

        <?php if (isset($_GET['approved'])): ?>
            <div class="ap ap-u-1">
                <span class="ap ap-u-2">&#10003;</span> Training Provider account approved successfully! Status marked as Completed.
            </div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div class="ap ap-u-3">
                <span class="ap ap-u-4">&#10007;</span> Training Provider account registration has been rejected. Notification recorded.
            </div>
        <?php endif; ?>

        <!-- Providers Management Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="providerFilter" class="admin-filter-label ap ap-u-7">Filter by Status / Courses:</label>
                    <select id="providerFilter" class="admin-select" onchange="filterProviders(this.value)">
                        <option value="all">All Training Providers</option>
                        <option value="VERIFIED">Verified Providers</option>
                        <option value="PENDING">Pending Providers</option>
                        <option value="REJECTED">Rejected Providers</option>
                        <option value="has_courses">With Published Courses</option>
                        <option value="no_courses">0 Courses</option>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge ap ap-u-34">
                        Total Providers: <strong id="totalProvidersCount" class="ap ap-u-35"><?php echo count($providers ?? []); ?></strong>
                    </span>
                </div>
            </div>

            <!-- Providers Table -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>INSTITUTION NAME</th>
                            <th>EMAIL</th>
                            <th>PHONE</th>
                            <th>ACCREDITATION / REG NO</th>
                            <th>TOTAL COURSES</th>
                            <th class="text-center">DOCUMENT</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="providersTableBody">
                        <?php if (!empty($providers)): ?>
                            <?php foreach ($providers as $p):
                                $state = adminGetApprovalState($p);
                                $regNo = !empty($p['accreditation_no']) ? $p['accreditation_no'] : ('TVEC/REG/2026/' . str_pad($p['user_id'], 2, '0', STR_PAD_LEFT));
                            ?>
                                <tr class="provider-record-row" data-courses-count="<?php echo (int)($p['total_courses'] ?? 0); ?>" data-status="<?php echo $state['statusText']; ?>">
                                    <td class="admin-td-primary ap ap-u-36"><?php echo htmlspecialchars($p['provider_name'] ?? 'Unnamed Provider'); ?></td>
                                    <td class="admin-td-muted ap ap-u-37"><?php echo htmlspecialchars($p['contact_email'] ?? $p['email'] ?? 'N/A'); ?></td>
                                    <td class="admin-td-muted ap ap-u-37"><?php echo htmlspecialchars($p['phone_number'] ?? 'N/A'); ?></td>
                                    <td class="admin-td-muted ap ap-u-42"><?php echo htmlspecialchars($regNo); ?></td>
                                    <td class="admin-td-primary ap ap-u-36"><?php echo (int)($p['total_courses'] ?? 0); ?> Courses</td>
                                    <td class="text-center"><?php echo adminRenderDocCell($p['document'] ?? null); ?></td>
                                    <td class="text-center"><?php echo adminRenderStatusBadge($state, $p['rejection_reason'] ?? null); ?></td>
                                    <td class="admin-td-actions"><?php echo adminRenderApprovalActions((int)$p['user_id'], $p['provider_name'] ?? 'Entity', $p['email'] ?? '', $state, 'providers', $p['rejection_reason'] ?? null); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="providersEmptyState" class="<?php echo empty($providers) ? '' : 'ap-hidden'; ?>">
                            <td colspan="8" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No training providers found for the selected filter.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="providersPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons">
                    <!-- Dynamic Page Buttons Generated via JavaScript -->
                </div>
            </div>
        </div>
    </div>

        <?php
        $rejectModalFrom = 'providers';
        $rejectModalTitle = 'Reject Registration';
        $rejectModalDesc = 'An in-app notification with your reason will be delivered when this account logs in.';
        $rejectModalPlaceholder = 'Explain why the registration was rejected...';
        require __DIR__ . '/partials/reject_modal.php';
    ?>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var providersPager = initApTablePagination({
            rowSelector: '#providersTableBody tr.provider-record-row',
            emptyStateId: 'providersEmptyState',
            countSpanId: 'totalProvidersCount',
            paginationContainerId: 'providersPagination',
            filterFn: function(row, activeFilter) {
                var count = parseInt(row.getAttribute('data-courses-count') || '0', 10);
                var status = (row.getAttribute('data-status') || '').toUpperCase();
                if (activeFilter === 'VERIFIED' || activeFilter === 'PENDING' || activeFilter === 'REJECTED') return status === activeFilter;
                if (activeFilter === 'has_courses') return count > 0;
                if (activeFilter === 'no_courses') return count === 0;
                return true;
            }
        });
        function filterProviders(filterValue) { providersPager.setFilter(filterValue); }
    </script>
</body>
</html>
