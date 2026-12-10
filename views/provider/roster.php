<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Enrollment Roster - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
    $providerActivePage = 'roster';
    $providerSidebarVariant = 'legacy';
    $providerHeaderClass = 'top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <div class="container provider-page">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Course Enrollment Roster</h1>
        </div>

        <!-- Student Enrollment Roster Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="courseRosterFilter" class="admin-filter-label ap ap-u-7">Filter by Course:</label>
                    <select id="courseRosterFilter" class="admin-select" onchange="filterRoster(this.value)">
                        <option value="all" <?php echo ($selectedCourseId === null) ? 'selected' : ''; ?>>All Published Courses</option>
                        <?php if (!empty($courses)): ?>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?php echo $c['course_id']; ?>" <?php echo ($selectedCourseId == $c['course_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge">
                        Total Enrolled: <strong id="totalEnrolledCount"><?php echo count($roster ?? []); ?></strong> Students
                    </span>
                </div>
            </div>

            <!-- Roster Table Container -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>STUDENT NAME</th>
                            <th>EMAIL</th>
                            <th>ENROLLED COURSE</th>
                            <th>ENROLLMENT DATE</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody id="rosterTableBody">
                        <?php if (!empty($roster)): ?>
                            <?php foreach ($roster as $st): ?>
                                <tr class="roster-student-row" data-course-id="<?php echo $st['course_id']; ?>">
                                    <td class="admin-td-primary">
                                        <?php echo htmlspecialchars($st['student_name']); ?>
                                    </td>
                                    <td class="admin-td-muted">
                                        <?php echo htmlspecialchars($st['student_email']); ?>
                                    </td>
                                    <td class="admin-td-brand">
                                        <?php echo htmlspecialchars($st['course_title']); ?>
                                    </td>
                                    <td class="admin-td-date">
                                        <?php echo htmlspecialchars(date('M d, Y', strtotime($st['formatted_enroll_date']))); ?>
                                    </td>
                                    <td>
                                        <span class="status status-approved">
                                            <?php echo htmlspecialchars(ucfirst($st['enroll_status'])); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="rosterEmptyState" class="<?php echo empty($roster) ? '' : 'ap-hidden'; ?>">
                            <td colspan="5" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                                            <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                                            <line x1="9" y1="12" x2="15" y2="12"></line>
                                            <line x1="9" y1="16" x2="15" y2="16"></line>
                                            <line x1="9" y1="8" x2="10" y2="8"></line>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No enrolled students found for the selected course offering.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="rosterPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons">
                    <!-- Dynamic Page Buttons Generated via JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <!-- Client-side Instant Filter & Dynamic Pagination Script for Roster -->
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var rosterPager = initApTablePagination({
            rowSelector: '#rosterTableBody tr.roster-student-row',
            emptyStateId: 'rosterEmptyState',
            countSpanId: 'totalEnrolledCount',
            paginationContainerId: 'rosterPagination',
            rowsPerPage: 5,
            defaultFilter: document.getElementById('courseRosterFilter') ? document.getElementById('courseRosterFilter').value : 'all',
            filterFn: function(row, val) {
                var r = String(row.getAttribute('data-course-id') || '').trim();
                var t = String(val || 'all').trim();
                return t === 'all' || t === '' || r === t;
            }
        });
        function filterRoster(courseId) { rosterPager.setFilter(courseId); }
    </script>
</body>
</html>
