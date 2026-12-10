<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Accounts - CareerConnect Admin</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
        require_once __DIR__ . '/partials/admin_helpers.php';
        $adminActivePage = 'users';
        require __DIR__ . '/partials/admin_sidebar.php';
        require __DIR__ . '/partials/admin_header.php';
    ?>

    <div class="container">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">User Accounts Management</h1>
        </div>

        <?php if (isset($_GET['approved'])): ?>
            <div class="ap ap-u-1">
                <span class="ap ap-u-2">&#10003;</span> User account approved successfully! Status marked as Completed.
            </div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div class="ap ap-u-3">
                <span class="ap ap-u-4">&#10007;</span> User account registration has been rejected. Notification recorded.
            </div>
        <?php endif; ?>

        <!-- Users Management Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="roleFilter" class="admin-filter-label ap ap-u-7">Filter by Role:</label>
                    <select id="roleFilter" class="admin-select" onchange="filterUsers(this.value)">
                        <option value="all">All User Accounts</option>
                        <option value="job_seeker">Job Seekers</option>
                        <option value="career_coach">Career Coaches</option>
                        <option value="training_provider">Training Providers</option>
                        <option value="company">Companies</option>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge">
                        Total Users: <strong id="totalUsersCount"><?php echo count($users ?? []); ?></strong>
                    </span>
                </div>
            </div>

            <!-- Users Table -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>USER ID</th>
                            <th>EMAIL ADDRESS</th>
                            <th>ACCOUNT ROLE</th>
                            <th>PHONE NUMBER</th>
                            <th>REGISTERED DATE</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="usersTableBody">
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $u):
                                $state = adminGetApprovalState($u, ($u['user_type'] === 'job_seeker'));
                            ?>
                                <tr class="user-record-row" data-role="<?php echo htmlspecialchars($u['user_type']); ?>">
                                    <td><span class="admin-td-id">#<?php echo $u['user_id']; ?></span></td>
                                    <td class="admin-td-primary"><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><span class="status status-applied"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $u['user_type']))); ?></span></td>
                                    <td class="admin-td-muted"><?php echo htmlspecialchars($u['phone_number'] ?? 'N/A'); ?></td>
                                    <td class="admin-td-date"><?php echo htmlspecialchars(date('M d, Y', strtotime($u['created_at']))); ?></td>
                                    <td class="admin-td-actions ap ap-u-14"><?php echo adminRenderApprovalActions((int)$u['user_id'], $u['email'] ?? 'User', $u['email'] ?? '', $state, 'users', $u['rejection_reason'] ?? null); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="usersEmptyState" class="<?php echo empty($users) ? '' : 'ap-hidden'; ?>">
                            <td colspan="6" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="9" cy="7" r="4"></circle>
                                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No user accounts found for the selected role.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="usersPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons">
                    <!-- Dynamic Page Buttons Generated via JavaScript -->
                </div>
            </div>
        </div>
    </div>

        <?php
        $rejectModalFrom = 'users';
        $rejectModalTitle = 'Reject User Account';
        $rejectModalDesc = 'An in-app notification with your reason will be delivered when this user attempts to sign in.';
        $rejectModalPlaceholder = 'Explain why the account registration was rejected...';
        require __DIR__ . '/partials/reject_modal.php';
    ?>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var usersPager = initApTablePagination({
            rowSelector: '#usersTableBody tr.user-record-row',
            emptyStateId: 'usersEmptyState',
            countSpanId: 'totalUsersCount',
            paginationContainerId: 'usersPagination',
            filterFn: function(row, activeFilter) {
                var rowRole = (row.getAttribute('data-role') || '').trim().toLowerCase().replace(/[-_ ]/g, '');
                var filterRole = (activeFilter || 'all').trim().toLowerCase().replace(/[-_ ]/g, '');
                return filterRole === 'all' || filterRole === '' || rowRole === filterRole;
            }
        });
        function filterUsers(role) { usersPager.setFilter(role); }
    </script>
</body>
</html>
