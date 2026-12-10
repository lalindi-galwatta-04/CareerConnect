<?php
// Combine database companies with demo mock records
$mockupCompanies = [
    [
        'user_id' => 8,
        'company_name' => 'Virtusa (Pvt) Ltd',
        'email' => 'careers@virtusa.com',
        'phone_number' => '0112465000',
        'industry' => 'Information Technology',
        'location' => 'Orion City, Colombo 09',
        'website' => 'https://virtusa.com',
        'total_jobs' => 4,
        'status' => 'VERIFIED',
        'registered_date' => '2026-09-15'
    ],
    [
        'user_id' => 9,
        'company_name' => 'IFS R&D International',
        'email' => 'hr@ifs.com',
        'phone_number' => '0112345000',
        'industry' => 'Enterprise Software',
        'location' => 'Colombo 04',
        'website' => 'https://ifs.com',
        'total_jobs' => 3,
        'status' => 'VERIFIED',
        'registered_date' => '2026-09-16'
    ],
    [
        'user_id' => 16,
        'company_name' => 'Dialog Axiata PLC',
        'email' => 'careers@dialog.lk',
        'phone_number' => '0777333000',
        'industry' => 'Telecommunications',
        'location' => 'Colombo 02',
        'website' => 'https://dialog.lk',
        'total_jobs' => 5,
        'status' => 'VERIFIED',
        'registered_date' => '2026-09-17'
    ],
    [
        'user_id' => 17,
        'company_name' => 'Sysco LABS Sri Lanka',
        'email' => 'recruitment@syscolabs.lk',
        'phone_number' => '0112024000',
        'industry' => 'Food Services Tech',
        'location' => 'Colombo 03',
        'website' => 'https://syscolabs.lk',
        'total_jobs' => 0,
        'status' => 'PENDING',
        'registered_date' => '2026-09-23'
    ],
    [
        'user_id' => 18,
        'company_name' => 'Apex Logistics Solutions',
        'email' => 'hr@apexlogistics.lk',
        'phone_number' => '0112987654',
        'industry' => 'Supply Chain & Freight',
        'location' => 'Biyagama EPZ',
        'website' => 'https://apexlogistics.lk',
        'total_jobs' => 1,
        'status' => 'VERIFIED',
        'registered_date' => '2026-09-24'
    ]
];

if (empty($companies)) {
    $companies = $mockupCompanies;
} else {
    $existingNames = array_map(function($c) { return strtolower($c['company_name'] ?? ''); }, $companies);
    foreach ($mockupCompanies as $mc) {
        if (!in_array(strtolower($mc['company_name']), $existingNames)) {
            $companies[] = $mc;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Companies Management - CareerConnect Admin</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
        require_once __DIR__ . '/partials/admin_helpers.php';
        $adminActivePage = 'companies';
        require __DIR__ . '/partials/admin_sidebar.php';
        require __DIR__ . '/partials/admin_header.php';
    ?>

    <div class="container">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Companies & Employers Management</h1>
        </div>

        <?php if (isset($_GET['approved'])): ?>
            <div class="ap ap-u-1">
                <span class="ap ap-u-2">&#10003;</span> Company account approved successfully! Status marked as Completed.
            </div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div class="ap ap-u-3">
                <span class="ap ap-u-4">&#10007;</span> Company account registration has been rejected. Notification recorded.
            </div>
        <?php endif; ?>

        <!-- Companies Management Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="companyFilter" class="admin-filter-label ap ap-u-7">Filter by Status / Vacancies:</label>
                    <select id="companyFilter" class="admin-select" onchange="filterCompanies(this.value)">
                        <option value="all">All Registered Companies</option>
                        <option value="VERIFIED">Verified Companies</option>
                        <option value="PENDING">Pending Verification</option>
                        <option value="REJECTED">Rejected Companies</option>
                        <option value="has_jobs">With Active Vacancies</option>
                        <option value="no_jobs">0 Vacancies</option>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge ap ap-u-34">
                        Total Companies: <strong id="totalCompaniesCount" class="ap ap-u-35"><?php echo count($companies ?? []); ?></strong>
                    </span>
                </div>
            </div>

            <!-- Companies Table -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>COMPANY NAME</th>
                            <th>EMAIL</th>
                            <th>PHONE</th>
                            <th>INDUSTRY & LOCATION</th>
                            <th>ACTIVE VACANCIES</th>
                            <th class="text-center">DOCUMENT</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="companiesTableBody">
                        <?php if (!empty($companies)): ?>
                            <?php foreach ($companies as $co):
                                $state = adminGetApprovalState($co);
                                $jobCount = (int)($co['total_jobs'] ?? 0);
                                $indLoc = trim(($co['industry'] ?? 'General Corporate') . (!empty($co['location']) ? ' • ' . $co['location'] : ''));
                            ?>
                                <tr class="company-record-row" data-jobs-count="<?php echo $jobCount; ?>" data-status="<?php echo $state['statusText']; ?>">
                                    <td class="admin-td-primary ap ap-u-36"><?php echo htmlspecialchars($co['company_name'] ?? 'Company'); ?></td>
                                    <td class="admin-td-muted ap ap-u-37"><?php echo htmlspecialchars($co['email'] ?? 'N/A'); ?></td>
                                    <td class="admin-td-muted ap ap-u-37"><?php echo htmlspecialchars($co['phone_number'] ?? 'N/A'); ?></td>
                                    <td class="admin-td-muted ap ap-u-42"><?php echo htmlspecialchars($indLoc); ?></td>
                                    <td class="admin-td-primary ap ap-u-36"><?php echo $jobCount; ?> Job Posts</td>
                                    <td class="text-center"><?php echo adminRenderDocCell($co['document'] ?? null); ?></td>
                                    <td class="text-center"><?php echo adminRenderStatusBadge($state, $co['rejection_reason'] ?? null); ?></td>
                                    <td class="admin-td-actions"><?php echo adminRenderApprovalActions((int)$co['user_id'], $co['company_name'] ?? 'Entity', $co['email'] ?? '', $state, 'companies', $co['rejection_reason'] ?? null); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="companiesEmptyState" class="<?php echo empty($companies) ? '' : 'ap-hidden'; ?>">
                            <td colspan="8" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No companies found for the selected filter.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="companiesPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons"></div>
            </div>
        </div>
    </div>

        <?php
        $rejectModalFrom = 'companies';
        $rejectModalTitle = 'Reject Registration';
        $rejectModalDesc = 'An in-app notification with your reason will be delivered when this account logs in.';
        $rejectModalPlaceholder = 'Explain why the registration was rejected...';
        require __DIR__ . '/partials/reject_modal.php';
    ?>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var companiesPager = initApTablePagination({
            rowSelector: '#companiesTableBody tr.company-record-row',
            emptyStateId: 'companiesEmptyState',
            countSpanId: 'totalCompaniesCount',
            paginationContainerId: 'companiesPagination',
            filterFn: function(row, activeFilter) {
                var count = parseInt(row.getAttribute('data-jobs-count') || '0', 10);
                var status = (row.getAttribute('data-status') || '').toUpperCase();
                if (activeFilter === 'VERIFIED' || activeFilter === 'PENDING' || activeFilter === 'REJECTED') return status === activeFilter;
                if (activeFilter === 'has_jobs') return count > 0;
                if (activeFilter === 'no_jobs') return count === 0;
                return true;
            }
        });
        function filterCompanies(filterValue) { companiesPager.setFilter(filterValue); }
    </script>
</body>
</html>
