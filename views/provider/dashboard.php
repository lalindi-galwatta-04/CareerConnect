<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Overview - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <!-- Left Navigation Sidebar -->
    <?php
    $providerActivePage = 'dashboard';
    $providerSidebarVariant = 'main';
    $providerHeaderClass = 'provider-top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <!-- Main Content Area -->
    <main class="dashboard-container">
        <!-- Dashboard Overview Title -->
        <div class="dashboard-header-title">
            <h1>Dashboard Overview</h1>
        </div>

        <!-- 4 Stat Cards in Single Horizontal Row (Real DB Data) -->
        <div class="dashboard-stats-row">
            <!-- Card 1: TOTAL COURSES -->
            <div class="dashboard-stat-card" onclick="window.location.href='index.php?action=provider_dashboard&view=courses'">
                <div class="stat-card-title">TOTAL COURSES</div>
                <div class="stat-card-val"><?php echo (int)($metrics['total_courses'] ?? 0); ?></div>
                <div class="stat-card-sub">Active Programs</div>
            </div>

            <!-- Card 2: TOTAL ENROLLED -->
            <div class="dashboard-stat-card" onclick="window.location.href='index.php?action=enrollment_requests'">
                <div class="stat-card-title">TOTAL ENROLLED</div>
                <div class="stat-card-val"><?php echo (int)($metrics['total_students'] ?? 0); ?></div>
                <div class="stat-card-sub">Job Seekers</div>
            </div>

            <!-- Card 3: ACTIVE LEARNERS -->
            <div class="dashboard-stat-card" onclick="window.location.href='index.php?action=enrollment_requests'">
                <div class="stat-card-title">ACTIVE LEARNERS</div>
                <div class="stat-card-val"><?php echo (int)($metrics['active_learners'] ?? 0); ?></div>
                <div class="stat-card-sub">In-Progress</div>
            </div>

            <!-- Card 4: COMPLETED -->
            <div class="dashboard-stat-card" onclick="window.location.href='index.php?action=provider_dashboard&view=grading'">
                <div class="stat-card-title">COMPLETED</div>
                <div class="stat-card-val"><?php echo (int)($metrics['completed_students'] ?? 0); ?></div>
                <div class="stat-card-sub">Certified</div>
            </div>
        </div>

        <!-- Main Dashboard 2-Column Grid -->
        <div class="dashboard-main-grid">
            <!-- Left Column: Financials & Recent Activities -->
            <div class="dashboard-left-col">
                <!-- Financials & Revenue Overview Card -->
                <div class="dashboard-card financials-card" id="financials">
                    <div class="card-header-flex">
                        <h2>Financials & Revenue Overview</h2>
                        <span class="growth-badge">↗ +12.4% vs last month</span>
                    </div>
                    <div class="financials-body">
                        <div class="financial-stat-group">
                            <div class="financial-item">
                                <span class="financial-label">Total Revenue:</span>
                                <span class="financial-amount">LKR <?php echo number_format($financials['total_revenue'] ?? 0, 2); ?></span>
                            </div>
                            <div class="financial-item">
                                <span class="financial-label">Monthly Earnings:</span>
                                <span class="financial-amount">LKR <?php echo number_format($financials['monthly_revenue'] ?? 0, 2); ?></span>
                            </div>
                        </div>

                        <!-- Sparkline Chart SVG -->
                        <div class="financial-sparkline">
                            <svg viewBox="0 0 180 50" preserveAspectRatio="none" class="ap ap-u-54">
                                <defs>
                                    <linearGradient id="revenueGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                                        <stop offset="0%" stop-color="#0284c7" stop-opacity="0.32"/>
                                        <stop offset="100%" stop-color="#0284c7" stop-opacity="0.0"/>
                                    </linearGradient>
                                </defs>
                                <path d="M 0,42 Q 35,46 65,36 T 120,24 T 155,14 L 180,4 L 180,50 L 0,50 Z" fill="url(#revenueGrad)"/>
                                <path d="M 0,42 Q 35,46 65,36 T 120,24 T 155,14 L 180,4" fill="none" stroke="#0284c7" stroke-width="2.6" stroke-linecap="round"/>
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities Card (Timeline Feed) -->
                <div class="dashboard-card activities-card" id="analytics">
                    <div class="card-header-flex">
                        <h2>Recent Activities</h2>
                        <span class="live-feed-badge"><span class="live-feed-dot"></span> Live feed</span>
                    </div>
                    <div class="timeline-list">
                        <?php if (empty($recentActivities)): ?>
                            <div class="ap ap-u-97">
                                No recent transactions or activities recorded in the database.
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentActivities as $act): ?>
                                <div class="timeline-item">
                                    <span class="timeline-dot"></span>
                                    <span class="timeline-text"><?php echo htmlspecialchars($act['text']); ?></span>
                                    <span class="timeline-time"><?php echo htmlspecialchars($act['time']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Enrollment Requests & Quick Actions -->
            <div class="dashboard-right-col">
                <div class="dashboard-card enrollment-card">
                    <h2 class="enrollment-title">Enrollment Requests</h2>
                    <div class="pending-count-highlight"><?php echo (int)($pendingCount ?? 0); ?> Pending Requests</div>

                    <div class="pending-students-list">
                        <?php if (empty($pendingRequests)): ?>
                            <div class="ap ap-u-98">
                                No pending requests in database.
                            </div>
                        <?php else: ?>
                            <?php foreach ($pendingRequests as $req): ?>
                                <div class="pending-student-item">
                                    <div class="student-outline-icon">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="12" cy="7" r="4"></circle>
                                        </svg>
                                    </div>
                                    <span class="student-name"><?php echo htmlspecialchars($req['student_name']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <a href="index.php?action=enrollment_requests" class="btn-view-pending">View Pending</a>
                </div>

                <!-- Quick Actions Card -->
                <div class="dashboard-card quick-actions-card">
                    <h3 class="quick-actions-title">Quick Actions</h3>
                    <div class="quick-actions-list">
                        <a href="index.php?action=manage_course&mode=new" class="quick-action-link">
                            <span class="ap ap-u-99">+</span>
                            <span>Add New Course</span>
                        </a>
                        <a href="index.php?action=provider_dashboard&view=courses" class="quick-action-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                            <span>Manage My Courses</span>
                        </a>
                        <a href="index.php?action=provider_profile" class="quick-action-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                            <span>Provider Settings</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
</body>
</html>