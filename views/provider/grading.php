<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grading & Results - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
    $providerActivePage = 'grading';
    $providerSidebarVariant = 'legacy';
    $providerHeaderClass = 'top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <div class="container provider-page">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Grading & Assessment Results</h1>
        </div>

        <!-- Grading & Results Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="courseGradingFilter" class="admin-filter-label ap ap-u-7">Filter by Course:</label>
                    <select id="courseGradingFilter" class="admin-select" onchange="filterGrading(this.value)">
                        <option value="all" <?php echo ($selectedCourseId === null) ? 'selected' : ''; ?>>All Completed Offerings</option>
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
                        Pending Evaluations: <strong id="pendingEvaluationsCount"><?php 
                            $pendingCount = 0;
                            if (!empty($gradingRecords)) {
                                foreach ($gradingRecords as $gr) {
                                    if (empty($gr['final_grade']) || strtolower($gr['final_grade']) === 'pending') {
                                        $pendingCount++;
                                    }
                                }
                            }
                            echo $pendingCount;
                        ?></strong>
                    </span>
                </div>
            </div>

            <!-- Grading Table Container -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>STUDENT NAME</th>
                            <th>ENROLLED COURSE</th>
                            <th>COMPLETION STATUS</th>
                            <th>FINAL GRADE</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="gradingTableBody">
                        <?php if (!empty($gradingRecords)): ?>
                            <?php foreach ($gradingRecords as $gr): ?>
                                <tr class="grading-record-row" data-course-id="<?php echo $gr['course_id']; ?>" data-pending="<?php echo (empty($gr['final_grade']) || strtolower($gr['final_grade']) === 'pending') ? '1' : '0'; ?>">
                                    <td class="admin-td-primary">
                                        <?php echo htmlspecialchars($gr['student_name']); ?>
                                    </td>
                                    <td class="admin-td-brand">
                                        <?php echo htmlspecialchars($gr['course_title']); ?>
                                    </td>
                                    <td>
                                        <span class="status status-approved">
                                            <?php echo htmlspecialchars(ucfirst($gr['completion_status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($gr['final_grade']) && strtolower($gr['final_grade']) !== 'pending'): ?>
                                            <span class="admin-td-price ap ap-u-106">
                                                <?php echo htmlspecialchars($gr['final_grade']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="admin-td-muted ap ap-u-107">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="admin-td-actions">
                                        <button type="button" class="btn btn-outline admin-btn-action" onclick="openGradeModal(<?php echo $gr['enrollment_id']; ?>, '<?php echo htmlspecialchars(addslashes($gr['student_name'])); ?>', '<?php echo htmlspecialchars(addslashes($gr['course_title'])); ?>', '<?php echo htmlspecialchars(addslashes($gr['final_grade'] ?? '')); ?>')">
                                            <?php echo (!empty($gr['final_grade']) && strtolower($gr['final_grade']) !== 'pending') ? 'Edit Grade' : 'Assign Grade'; ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="gradingEmptyState" class="<?php echo empty($gradingRecords) ? '' : 'ap-hidden'; ?>">
                            <td colspan="5" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No records available for grading in this course offering.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="gradingPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons">
                    <!-- Dynamic Page Buttons Generated via JavaScript -->
                </div>
            </div>
        </div>

        <!-- Grade Modal -->
        <div class="grade-modal-overlay" id="gradeModal">
            <div class="grade-modal-box">
                <h3 class="ap ap-u-108">Assign Course Grade</h3>
                <p class="ap ap-u-109">
                    Student: <strong id="modalStudentName" class="ap ap-u-110"></strong><br>
                    Course: <span id="modalCourseTitle" class="ap ap-u-111"></span>
                </p>
                <form method="POST" action="index.php?action=provider_dashboard&view=grading">
                    <input type="hidden" name="action_type" value="update_grade">
                    <input type="hidden" name="enrollment_id" id="modalEnrollmentId">
                    
                    <div class="form-group ap ap-u-112">
                        <label class="ap ap-u-113">Final Grade / Evaluation <span class="required ap ap-u-25">*</span></label>
                        <input type="text" name="grade" id="modalGradeInput" placeholder="e.g. A+, A, Distinction, Pass" required class="ap ap-u-114">
                    </div>

                    <div class="ap ap-u-115">
                        <button type="button" class="btn btn-secondary ap ap-u-116" onclick="closeGradeModal()">Cancel</button>
                        <button type="submit" class="btn ap ap-u-117">Save Grade</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Client-side Instant Filter & Modal Script for Grading -->
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var gradingPager = initApTablePagination({
            rowSelector: '#gradingTableBody tr.grading-record-row',
            emptyStateId: 'gradingEmptyState',
            paginationContainerId: 'gradingPagination',
            rowsPerPage: 5,
            defaultFilter: document.getElementById('courseGradingFilter') ? document.getElementById('courseGradingFilter').value : 'all',
            filterFn: function(row, val) {
                var r = String(row.getAttribute('data-course-id') || '').trim();
                var t = String(val || 'all').trim();
                return t === 'all' || t === '' || r === t;
            },
            onFilter: function(filteredRows) {
                var pending = 0;
                filteredRows.forEach(function(r) { if (r.getAttribute('data-pending') === '1') pending++; });
                var span = document.getElementById('pendingEvaluationsCount');
                if (span) span.textContent = pending;
            }
        });
        function filterGrading(courseId) { gradingPager.setFilter(courseId); }
        function openGradeModal(enrollmentId, studentName, courseTitle, currentGrade) {
            document.getElementById('modalEnrollmentId').value = enrollmentId;
            document.getElementById('modalStudentName').textContent = studentName;
            document.getElementById('modalCourseTitle').textContent = courseTitle;
            document.getElementById('modalGradeInput').value = currentGrade || '';
            document.getElementById('gradeModal').classList.add('open');
        }
        function closeGradeModal() { document.getElementById('gradeModal').classList.remove('open'); }
        document.getElementById('gradeModal').addEventListener('click', function(e) { if (e.target === this) closeGradeModal(); });
    </script>
</body>
</html>
