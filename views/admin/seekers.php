<?php
// Combine database seekers with demo mock records
$mockupSeekers = [
    [
        'user_id' => 1,
        'first_name' => 'Kasun',
        'last_name' => 'Perera',
        'email' => 'kasun.perera@email.com',
        'phone_number' => '0771234567',
        'skills' => 'React, Node.js, SQL, TypeScript',
        'total_applications' => 4,
        'status' => 'ACTIVE',
        'registered_date' => '2026-09-20'
    ],
    [
        'user_id' => 2,
        'first_name' => 'Sarah',
        'last_name' => 'Fernando',
        'email' => 'sarah.f@email.com',
        'phone_number' => '0719876543',
        'skills' => 'UI/UX Design, Figma, Adobe XD, CSS',
        'total_applications' => 2,
        'status' => 'ACTIVE',
        'registered_date' => '2026-09-21'
    ],
    [
        'user_id' => 3,
        'first_name' => 'Amal',
        'last_name' => 'Silva',
        'email' => 'amal.silva@email.com',
        'phone_number' => '0754433221',
        'skills' => 'Python, Data Analytics, PowerBI, Excel',
        'total_applications' => 0,
        'status' => 'REGISTERED',
        'registered_date' => '2026-09-22'
    ],
    [
        'user_id' => 5,
        'first_name' => 'Nadeesha',
        'last_name' => 'Jayasinghe',
        'email' => 'nadeesha.j@email.com',
        'phone_number' => '0785566778',
        'skills' => 'Digital Marketing, SEO, Content Strategy',
        'total_applications' => 3,
        'status' => 'ACTIVE',
        'registered_date' => '2026-09-23'
    ],
    [
        'user_id' => 6,
        'first_name' => 'Dinesh',
        'last_name' => 'Kumara',
        'email' => 'dinesh.k@email.com',
        'phone_number' => '0723344556',
        'skills' => 'Java, Spring Boot, Microservices, AWS',
        'total_applications' => 5,
        'status' => 'ACTIVE',
        'registered_date' => '2026-09-24'
    ],
    [
        'user_id' => 7,
        'first_name' => 'Chamodi',
        'last_name' => 'Wijesinghe',
        'email' => 'chamodi.w@email.com',
        'phone_number' => '0761122334',
        'skills' => 'Quality Assurance, Selenium, Test Automation',
        'total_applications' => 1,
        'status' => 'ACTIVE',
        'registered_date' => '2026-09-25'
    ]
];

if (empty($seekers)) {
    $seekers = $mockupSeekers;
} else {
    $existingEmails = array_map(function($s) { return strtolower($s['email'] ?? ''); }, $seekers);
    foreach ($mockupSeekers as $ms) {
        if (!in_array(strtolower($ms['email']), $existingEmails)) {
            $seekers[] = $ms;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Seekers Management - CareerConnect Admin</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
        $adminActivePage = 'seekers';
        require __DIR__ . '/partials/admin_sidebar.php';
        require __DIR__ . '/partials/admin_header.php';
    ?>

    <div class="container">
        <!-- Top Title -->
        <div class="admin-page-header">
            <h1 class="admin-page-title">Job Seekers Management</h1>
        </div>

        <?php if (isset($_GET['approved'])): ?>
            <div class="ap ap-u-1">
                <span class="ap ap-u-2">&#10003;</span> Job Seeker account approved successfully! Status marked as Completed.
            </div>
        <?php endif; ?>

        <!-- Job Seekers Management Card -->
        <div class="card admin-card">
            
            <!-- Filter Controls Bar -->
            <div class="admin-filter-bar ap ap-u-5">
                <div class="admin-filter-group ap ap-u-6">
                    <label for="seekerFilter" class="admin-filter-label ap ap-u-7">Filter by Applications / Status:</label>
                    <select id="seekerFilter" class="admin-select" onchange="filterSeekers(this.value)">
                        <option value="all">All Job Seekers</option>
                        <option value="has_applications">Active Applicants (>0)</option>
                        <option value="no_applications">No Applications (0)</option>
                        <option value="ACTIVE">Active Profiles</option>
                        <option value="REGISTERED">Registered Users</option>
                    </select>
                </div>

                <div class="admin-filter-right ap ap-u-8">
                    <span class="admin-count-badge ap ap-u-34">
                        Total Job Seekers: <strong id="totalSeekersCount" class="ap ap-u-35"><?php echo count($seekers ?? []); ?></strong>
                    </span>
                </div>
            </div>

            <!-- Job Seekers Table -->
            <div class="admin-table-wrapper">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th>JOB SEEKER NAME</th>
                            <th>EMAIL</th>
                            <th>PHONE</th>
                            <th>KEY SKILLS / SPECIALTY</th>
                            <th>APPLICATIONS</th>
                            <th class="text-center">STATUS</th>
                            <th class="text-right">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="seekersTableBody">
                        <?php if (!empty($seekers)): ?>
                            <?php foreach ($seekers as $s): 
                                $fullName = trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''));
                                if (empty($fullName)) $fullName = $s['name'] ?? 'Candidate #' . $s['user_id'];
                                $appCount = (int)($s['total_applications'] ?? 0);
                                $isExplicitlyApproved = !empty($_SESSION['approved_ids'][$s['user_id']]) || (!empty($s['email']) && !empty($_SESSION['approved_emails'][strtolower($s['email'])]));
                                $isDbApproved = (isset($s['approval_status']) && strtolower($s['approval_status']) === 'approved');
                                $isDbPending = (isset($s['approval_status']) && strtolower($s['approval_status']) === 'pending');

                                if ($isDbPending && !$isExplicitlyApproved) {
                                    $isApproved = false;
                                } elseif ($isExplicitlyApproved || $isDbApproved) {
                                    $isApproved = true;
                                } else {
                                    $isApproved = (isset($s['status']) && strtoupper($s['status']) === 'ACTIVE') && empty($s['approval_status']);
                                }

                                $status = $isApproved ? 'ACTIVE' : 'REGISTERED';
                                $skills = !empty($s['skills']) ? $s['skills'] : (!empty($s['education_level']) ? $s['education_level'] : (!empty($s['bio']) ? $s['bio'] : 'General Profile'));
                            ?>
                                <tr class="seeker-record-row" data-app-count="<?php echo $appCount; ?>" data-status="<?php echo $status; ?>">
                                    <td class="admin-td-primary ap ap-u-36">
                                        <?php echo htmlspecialchars($fullName); ?>
                                    </td>
                                    <td class="admin-td-muted ap ap-u-37">
                                        <?php echo htmlspecialchars($s['email'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="admin-td-muted ap ap-u-37">
                                        <?php echo htmlspecialchars($s['phone_number'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="admin-td-muted ap ap-u-45" title="<?php echo htmlspecialchars($skills); ?>">
                                        <?php echo htmlspecialchars($skills); ?>
                                    </td>
                                    <td class="admin-td-primary ap ap-u-36">
                                        <?php echo $appCount; ?> Applications
                                    </td>
                                    <td class="text-center">
                                        <?php if ($status === 'ACTIVE'): ?>
                                            <span class="status status-approved ap ap-u-40">
                                                ACTIVE
                                            </span>
                                        <?php else: ?>
                                            <span class="status status-pending ap ap-u-40">
                                                REGISTERED
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="admin-td-actions">
                                        <?php if ($isApproved): ?>
                                            <span class="status-badge-completed ap ap-u-15">&#10003; Completed</span>
                                        <?php else: ?>
                                            <a href="index.php?action=admin_update_approval&id=<?php echo $s['user_id']; ?>&status=approved&from=seekers<?php echo !empty($s['email']) ? '&email=' . urlencode($s['email']) : ''; ?>" class="btn admin-btn-action ap ap-u-43">Approve</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <!-- Empty State Row -->
                        <tr id="seekersEmptyState" class="<?php echo empty($seekers) ? '' : 'ap-hidden'; ?>">
                            <td colspan="7" class="admin-empty-state-td">
                                <div class="admin-empty-state-wrapper">
                                    <div class="admin-empty-icon-circle">
                                        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="12" cy="7" r="4"></circle>
                                        </svg>
                                    </div>
                                    <span class="admin-empty-state-text">
                                        No job seekers found for the selected filter.
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Dynamic Pagination Controls -->
            <div id="seekersPagination" class="custom-pagination-container">
                <div class="pagination-btn-group" id="paginationButtons"></div>
            </div>
        </div>
    </div>

        <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script>
        var seekersPager = initApTablePagination({
            rowSelector: '#seekersTableBody tr.seeker-record-row',
            emptyStateId: 'seekersEmptyState',
            countSpanId: 'totalSeekersCount',
            paginationContainerId: 'seekersPagination',
            filterFn: function(row, activeFilter) {
                var count = parseInt(row.getAttribute('data-app-count') || '0', 10);
                var status = (row.getAttribute('data-status') || '').toUpperCase();
                if (activeFilter === 'has_applications') return count > 0;
                if (activeFilter === 'no_applications') return count === 0;
                if (activeFilter === 'ACTIVE' || activeFilter === 'REGISTERED') return status === activeFilter;
                return true;
            }
        });
        function filterSeekers(filterValue) { seekersPager.setFilter(filterValue); }
    </script>
</body>
</html>
