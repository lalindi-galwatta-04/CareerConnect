<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entity Approvals - CareerConnect Admin</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
        require_once __DIR__ . '/partials/admin_helpers.php';
        $adminActivePage = 'approvals';
        require __DIR__ . '/partials/admin_sidebar.php';
        require __DIR__ . '/partials/admin_header.php';
    ?>

    <div class="container">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Entity Approvals & Verification</h1>
        </div>

        <?php if (isset($_GET['approved'])): ?>
            <div class="ap ap-u-1">
                <span class="ap ap-u-2">&#10003;</span> Entity account approved successfully! Status marked as Completed.
            </div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div class="ap ap-u-3">
                <span class="ap ap-u-4">&#10007;</span> Entity account registration has been rejected. Notification recorded.
            </div>
        <?php endif; ?>

        <!-- Entity Approvals Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="entityTypeFilter" class="admin-filter-label ap ap-u-7">Filter by Entity:</label>
                    <select id="entityTypeFilter" class="admin-select" onchange="filterEntities(this.value)">
                        <option value="all">All Registered Entities</option>
                        <option value="Company">Companies</option>
                        <option value="Career Coach">Career Coaches</option>
                        <option value="Training Provider">Training Providers</option>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge">
                        Total Verified Entities: <strong id="totalEntitiesCount"><?php echo count($entities ?? []); ?></strong>
                    </span>
                </div>
            </div>

            <!-- Entities Table -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>ENTITY TYPE</th>
                            <th>ENTITY NAME</th>
                            <th>CONTACT EMAIL</th>
                            <th>DETAILS / FIELD</th>
                            <th class="text-center">DOCUMENT</th>
                            <th>REGISTERED DATE</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="entitiesTableBody">
                        <?php if (!empty($entities)): ?>
                            <?php foreach ($entities as $ent):
                                $state = adminGetApprovalState($ent);
                            ?>
                                <tr class="entity-record-row" data-type="<?php echo htmlspecialchars($ent['entity_type']); ?>">
                                    <td><span class="ap ap-u-9"><?php echo htmlspecialchars($ent['entity_type']); ?></span></td>
                                    <td class="admin-td-primary"><?php echo htmlspecialchars($ent['name'] ?? 'Unnamed Entity'); ?></td>
                                    <td class="admin-td-muted"><?php echo htmlspecialchars($ent['email']); ?></td>
                                    <td class="admin-td-date"><?php echo htmlspecialchars($ent['detail'] ?? 'N/A'); ?></td>
                                    <td class="text-center"><?php echo adminRenderDocCell($ent['document'] ?? null, 'Open Verification Document in new tab', true); ?></td>
                                    <td class="admin-td-date"><?php echo htmlspecialchars(date('M d, Y', strtotime($ent['created_at']))); ?></td>
                                    <td class="text-center"><?php echo adminRenderStatusBadge($state, $ent['rejection_reason'] ?? null, true); ?></td>
                                    <td class="admin-td-actions ap ap-u-14"><?php echo adminRenderApprovalActions((int)$ent['user_id'], $ent['name'] ?? 'Entity', $ent['email'] ?? '', $state, 'approvals', $ent['rejection_reason'] ?? null, '&#10003; Approved'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="entitiesEmptyState" class="<?php echo empty($entities) ? '' : 'ap-hidden'; ?>">
                            <td colspan="8" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No registered entities found for the selected category.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="approvalsPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons">
                    <!-- Dynamic Page Buttons Generated via JavaScript -->
                </div>
            </div>
        </div>
    </div>

        <?php
        $rejectModalFrom = 'approvals';
        $rejectModalTitle = 'Reject Registration';
        $rejectModalDesc = 'An in-app notification with your reason will be delivered when this user signs in.';
        $rejectModalPlaceholder = 'Explain why the registration was rejected (e.g., Unverifiable credentials, incomplete business information, invalid certificate)...';
        require __DIR__ . '/partials/reject_modal.php';
    ?>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var approvalsPager = initApTablePagination({
            rowSelector: '#entitiesTableBody tr.entity-record-row',
            emptyStateId: 'entitiesEmptyState',
            countSpanId: 'totalEntitiesCount',
            paginationContainerId: 'approvalsPagination',
            filterFn: function(row, activeFilter) {
                var rowType = (row.getAttribute('data-type') || '').trim().toLowerCase().replace(/[-_ ]/g, '');
                var filterType = (activeFilter || 'all').trim().toLowerCase().replace(/[-_ ]/g, '');
                return filterType === 'all' || filterType === '' || rowType === filterType;
            }
        });
        function filterEntities(type) { approvalsPager.setFilter(type); }
    </script>
</body>
</html>
