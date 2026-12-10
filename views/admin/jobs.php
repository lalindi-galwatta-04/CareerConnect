<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Listings - CareerConnect Admin</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
        $adminActivePage = 'jobs';
        require __DIR__ . '/partials/admin_sidebar.php';
        require __DIR__ . '/partials/admin_header.php';
    ?>

    <div class="container">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Job Listings Oversight</h1>
        </div>

        <!-- Job Listings Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="jobTypeFilter" class="admin-filter-label ap ap-u-7">Filter by Type:</label>
                    <select id="jobTypeFilter" class="admin-select" onchange="filterJobs(this.value)">
                        <option value="all">All Employment Types</option>
                        <option value="Full-time">Full-time</option>
                        <option value="Part-time">Part-time</option>
                        <option value="Contract">Contract</option>
                        <option value="Internship">Internship</option>
                        <option value="Remote">Remote</option>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge">
                        Total Active Jobs: <strong id="totalJobsCount"><?php echo count($jobs ?? []); ?></strong>
                    </span>
                </div>
            </div>

            <!-- Jobs Table -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>JOB TITLE</th>
                            <th>HIRING COMPANY</th>
                            <th>JOB TYPE</th>
                            <th>LOCATION</th>
                            <th>POSTED DATE</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="jobsTableBody">
                        <?php if (!empty($jobs)): ?>
                            <?php foreach ($jobs as $j): ?>
                                <tr class="job-record-row" data-type="<?php echo htmlspecialchars($j['job_type']); ?>">
                                    <td class="admin-td-primary">
                                        <?php echo htmlspecialchars($j['title']); ?>
                                    </td>
                                    <td class="admin-td-brand">
                                        <?php echo htmlspecialchars($j['company_name']); ?>
                                    </td>
                                    <td>
                                        <span class="status status-pending">
                                            <?php echo htmlspecialchars($j['job_type']); ?>
                                        </span>
                                    </td>
                                    <td class="admin-td-muted">
                                        <?php echo htmlspecialchars($j['location'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="admin-td-date">
                                        <?php echo htmlspecialchars(date('M d, Y', strtotime($j['created_at']))); ?>
                                    </td>
                                    <td class="admin-td-actions">
                                        <a href="index.php?action=admin_delete_job&id=<?php echo $j['job_id']; ?>&from=jobs" class="btn btn-danger admin-btn-action" onclick="return confirm('Permanently remove this job vacancy from the platform?')">Delete Job</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="jobsEmptyState" class="<?php echo empty($jobs) ? '' : 'ap-hidden'; ?>">
                            <td colspan="6" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No active job postings found for the selected type.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="jobsPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons">
                    <!-- Dynamic Page Buttons Generated via JavaScript -->
                </div>
            </div>
        </div>
    </div>

        <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var jobsPager = initApTablePagination({
            rowSelector: '#jobsTableBody tr.job-record-row',
            emptyStateId: 'jobsEmptyState',
            countSpanId: 'totalJobsCount',
            paginationContainerId: 'jobsPagination',
            filterFn: function(row, activeFilter) {
                var rowType = (row.getAttribute('data-type') || '').trim().toLowerCase().replace(/[-_ ]/g, '');
                var filterType = (activeFilter || 'all').trim().toLowerCase().replace(/[-_ ]/g, '');
                return filterType === 'all' || filterType === '' || rowType === filterType;
            }
        });
        function filterJobs(type) { jobsPager.setFilter(type); }
    </script>
</body>
</html>
