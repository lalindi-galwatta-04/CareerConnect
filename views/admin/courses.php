<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Courses - CareerConnect Admin</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
        $adminActivePage = 'courses';
        require __DIR__ . '/partials/admin_sidebar.php';
        require __DIR__ . '/partials/admin_header.php';
    ?>

    <div class="container">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Training Courses Oversight</h1>
        </div>

        <?php if (isset($_GET['approved'])): ?>
            <div class="ap ap-u-1">
                <span class="ap ap-u-2">&#10003;</span> Course offering approved successfully! Status marked as Completed.
            </div>
        <?php endif; ?>

        <!-- Courses Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="courseCategoryFilter" class="admin-filter-label ap ap-u-7">Filter by Category:</label>
                    <select id="courseCategoryFilter" class="admin-select" onchange="filterCourses(this.value)">
                        <option value="all">All Course Categories</option>
                        <?php 
                        $categories = [];
                        if (!empty($courses)) {
                            foreach ($courses as $c) {
                                if (!empty($c['category']) && !in_array($c['category'], $categories)) {
                                    $categories[] = $c['category'];
                                }
                            }
                        }
                        foreach ($categories as $cat):
                        ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge">
                        Total Published Courses: <strong id="totalCoursesCount"><?php echo count($courses ?? []); ?></strong>
                    </span>
                </div>
            </div>

            <!-- Courses Table -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>COURSE TITLE</th>
                            <th>TRAINING PROVIDER</th>
                            <th>CATEGORY</th>
                            <th>DURATION</th>
                            <th>COURSE FEE</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="coursesTableBody">
                        <?php if (!empty($courses)): ?>
                            <?php foreach ($courses as $c): 
                                $isExplicitlyApproved = !empty($_SESSION['approved_courses'][$c['course_id']]);
                                $isDbApproved = (isset($c['approval_status']) && strtolower($c['approval_status']) === 'approved') || (isset($c['status']) && strtoupper($c['status']) === 'APPROVED');
                                $isDbPending = (isset($c['approval_status']) && strtolower($c['approval_status']) === 'pending') || (isset($c['status']) && strtoupper($c['status']) === 'PENDING');

                                if ($isDbPending && !$isExplicitlyApproved) {
                                    $isCourseApproved = false;
                                } elseif ($isExplicitlyApproved || $isDbApproved) {
                                    $isCourseApproved = true;
                                } else {
                                    $isCourseApproved = false;
                                }
                            ?>
                                <tr class="course-record-row" data-category="<?php echo htmlspecialchars($c['category']); ?>">
                                    <td class="admin-td-primary">
                                        <?php echo htmlspecialchars($c['title']); ?>
                                    </td>
                                    <td class="admin-td-brand">
                                        <?php echo htmlspecialchars($c['provider_name']); ?>
                                    </td>
                                    <td>
                                        <span class="status status-approved">
                                            <?php echo htmlspecialchars($c['category']); ?>
                                        </span>
                                    </td>
                                    <td class="admin-td-muted">
                                        <?php echo htmlspecialchars($c['duration'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="admin-td-price">
                                        LKR <?php echo number_format($c['fee'], 2); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($isCourseApproved): ?>
                                            <span class="status status-approved ap ap-u-40">
                                                APPROVED
                                            </span>
                                        <?php else: ?>
                                            <span class="status status-pending ap ap-u-40">
                                                PENDING
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="admin-td-actions">
                                        <?php if ($isCourseApproved): ?>
                                            <span class="status-badge-completed ap ap-u-15">&#10003; Completed</span>
                                        <?php else: ?>
                                            <a href="index.php?action=admin_update_approval&id=<?php echo $c['course_id']; ?>&status=approved&from=courses" class="btn admin-btn-action ap ap-u-43">Approve</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="coursesEmptyState" class="<?php echo empty($courses) ? '' : 'ap-hidden'; ?>">
                            <td colspan="7" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                                            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No published courses found for the selected category.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="coursesPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons">
                    <!-- Dynamic Page Buttons Generated via JavaScript -->
                </div>
            </div>
        </div>
    </div>

        <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var coursesPager = initApTablePagination({
            rowSelector: '#coursesTableBody tr.course-record-row',
            emptyStateId: 'coursesEmptyState',
            countSpanId: 'totalCoursesCount',
            paginationContainerId: 'coursesPagination',
            filterFn: function(row, activeFilter) {
                var rowCategory = (row.getAttribute('data-category') || '').trim().toLowerCase();
                var filterCategory = (activeFilter || 'all').trim().toLowerCase();
                return filterCategory === 'all' || filterCategory === '' || rowCategory === filterCategory;
            }
        });
        function filterCourses(category) { coursesPager.setFilter(category); }
    </script>
</body>
</html>
