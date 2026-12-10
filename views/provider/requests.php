<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrollment Requests - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <!-- Left Navigation Sidebar -->
    <?php
    $providerActivePage = 'requests';
    $providerSidebarVariant = 'main';
    $providerHeaderClass = 'provider-top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <!-- Main Content Area -->
    <main class="requests-container">
        <div class="requests-card">
            <!-- Header -->
            <div class="requests-header">
                <h1 class="requests-title">Enrollment Requests</h1>
                <span class="requests-subtitle"><?php echo (int)($pendingCount ?? 0); ?> Pending Registrations</span>
            </div>

            <!-- Filter Controls Bar -->
            <div class="requests-filter-bar">
                <div class="requests-search-box">
                    <svg class="requests-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="requestsSearchInput" class="requests-search-input" placeholder="Search" autocomplete="off">
                </div>

                <div class="requests-filter-group">
                    <div class="select-wrapper">
                        <select id="courseFilterSelect" class="requests-select" onchange="filterRequests()">
                            <option value="all">Filter by Course (All)</option>
                            <?php if (!empty($courses)): ?>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?php echo $c['course_id']; ?>" <?php echo (isset($_GET['course_id']) && $_GET['course_id'] == $c['course_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['title']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                        <span class="select-chevron">▼</span>
                    </div>

                    <div class="select-wrapper">
                        <select id="statusFilterSelect" class="requests-select" onchange="filterRequests()">
                            <option value="all">Status (All)</option>
                            <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] == 'active') ? 'selected' : ''; ?>>Status (Active / Approved)</option>
                            <option value="completed" <?php echo (isset($_GET['status']) && $_GET['status'] == 'completed') ? 'selected' : ''; ?>>Status (Completed)</option>
                            <option value="cancelled" <?php echo (isset($_GET['status']) && $_GET['status'] == 'cancelled') ? 'selected' : ''; ?>>Status (Cancelled / Rejected)</option>
                        </select>
                        <span class="select-chevron">▼</span>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <div class="ap ap-u-57">
                <table class="requests-table">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Applied Course</th>
                            <th>Payment Method</th>
                            <th>Submitted Date</th>
                            <th>Document</th>
                            <th class="ap ap-u-120">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="requestsTableBody">
                        <?php if (empty($requests)): ?>
                            <tr>
                                <td colspan="6" class="ap ap-u-103">
                                    No enrollment requests found in the database.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($requests as $req): ?>
                                <tr class="request-row" data-course-id="<?php echo $req['course_id']; ?>" data-name="<?php echo htmlspecialchars(strtolower($req['student_name'])); ?>" data-course="<?php echo htmlspecialchars(strtolower($req['course_title'])); ?>">
                                    <td>
                                        <div class="student-cell">
                                            <div class="student-circle-avatar">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                                    <circle cx="12" cy="7" r="4"></circle>
                                                </svg>
                                            </div>
                                            <span><?php echo htmlspecialchars($req['student_name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="ap ap-u-104"><?php echo htmlspecialchars($req['course_title']); ?></td>
                                    <td>
                                        <div>Bank Transfer</div>
                                    </td>
                                    <td class="ap ap-u-105"><?php echo date('d M, h:i A', strtotime($req['enrolled_at'])); ?></td>
                                    <td>
                                        <span class="ap ap-u-105">✓ N/A</span>
                                    </td>
                                    <td class="ap ap-u-121">
                                        <form method="POST" action="index.php?action=enrollment_requests" class="ap ap-u-122">
                                            <input type="hidden" name="action_type" value="update_status">
                                            <input type="hidden" name="enrollment_id" value="<?php echo $req['enrollment_id']; ?>">
                                            <input type="hidden" name="status" value="active">
                                            <button type="submit" class="btn-approve" onclick="return confirm('Approve this student enrollment?');">Approve</button>
                                        </form>

                                        <form method="POST" action="index.php?action=enrollment_requests" class="ap ap-u-122">
                                            <input type="hidden" name="action_type" value="update_status">
                                            <input type="hidden" name="enrollment_id" value="<?php echo $req['enrollment_id']; ?>">
                                            <input type="hidden" name="status" value="cancelled">
                                            <button type="submit" class="btn-reject" onclick="return confirm('Reject this student enrollment?');">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination -->
            <div class="table-footer">
                <div>Showing <?php echo count($requests ?? []); ?> of <?php echo count($requests ?? []); ?> requests</div>
                <div class="pagination-group">
                    <button type="button" class="page-btn">Prev</button>
                    <button type="button" class="page-btn active">1</button>
                    <button type="button" class="page-btn">Next</button>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Real-time search filter
        const searchInput = document.getElementById('requestsSearchInput');
        const rows = Array.from(document.querySelectorAll('#requestsTableBody tr.request-row'));

        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.trim().toLowerCase();
                rows.forEach(row => {
                    const name = row.getAttribute('data-name') || '';
                    const course = row.getAttribute('data-course') || '';
                    if (name.includes(query) || course.includes(query)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }

        function filterRequests() {
            const courseId = document.getElementById('courseFilterSelect').value;
            const status = document.getElementById('statusFilterSelect').value;
            let url = 'index.php?action=enrollment_requests';
            const params = [];
            if (courseId !== 'all') params.push('course_id=' + encodeURIComponent(courseId));
            if (status !== 'all') params.push('status=' + encodeURIComponent(status));
            if (params.length > 0) {
                url += '&' + params.join('&');
            }
            window.location.href = url;
        }
    </script>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
</body>
</html>
