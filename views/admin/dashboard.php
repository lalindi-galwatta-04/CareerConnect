<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Admin Dashboard - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php $adminActivePage = 'dashboard'; require __DIR__ . '/partials/admin_sidebar.php'; ?>
    <?php require __DIR__ . '/partials/admin_header.php'; ?>

    <div class="container">
        <!-- Dashboard Header -->
        <div class="welcome-card">
            <div>
                <h1>System Control Panel</h1>
                <p>Monitor platform health, active user accounts, entity registrations, and moderate platform content.</p>
            </div>
        </div>

        <!-- Metric Cards Grid -->
        <div class="stats-grid admin-stats-grid">
            <a href="index.php?action=admin_dashboard&view=seekers" class="stat-card ap ap-u-44">
                <h3>Job Seekers</h3>
                <div class="number"><?php echo $metrics['total_seekers'] ?? 0; ?></div>
            </a>
            <a href="index.php?action=admin_dashboard&view=coaches" class="stat-card stat-success ap ap-u-44">
                <h3>Coaches</h3>
                <div class="number"><?php echo $metrics['total_coaches'] ?? 0; ?></div>
            </a>
            <a href="index.php?action=admin_dashboard&view=providers" class="stat-card ap ap-u-44">
                <h3>Providers</h3>
                <div class="number"><?php echo $metrics['total_providers'] ?? 0; ?></div>
            </a>
            <a href="index.php?action=admin_dashboard&view=companies" class="stat-card ap ap-u-44">
                <h3>Companies</h3>
                <div class="number"><?php echo $metrics['total_companies'] ?? 0; ?></div>
            </a>
            <a href="index.php?action=admin_dashboard&view=jobs" class="stat-card ap ap-u-44">
                <h3>Job Posts</h3>
                <div class="number"><?php echo $metrics['total_jobs'] ?? 0; ?></div>
            </a>
            <a href="index.php?action=admin_dashboard&view=courses" class="stat-card stat-success ap ap-u-44">
                <h3>Courses</h3>
                <div class="number"><?php echo $metrics['total_courses'] ?? 0; ?></div>
            </a>
        </div>

        <!-- Quick Links / Status Cards Grid -->
        <div class="admin-cards-grid">
            <!-- Card 1: Job Seekers -->
            <div class="card admin-action-card">
                <div>
                    <h3>Job Seekers</h3>
                    <p>Manage candidate accounts, CV submissions, and application histories.</p>
                </div>
                <div class="admin-action-card-footer">
                    <a href="index.php?action=admin_dashboard&view=seekers" class="btn">Manage Job Seekers</a>
                </div>
            </div>

            <!-- Card 2: Career Coaches -->
            <div class="card admin-action-card">
                <div>
                    <h3>Career Coaches</h3>
                    <p>Review advisor profiles, hourly consulting rates, and booking sessions.</p>
                </div>
                <div class="admin-action-card-footer">
                    <a href="index.php?action=admin_dashboard&view=coaches" class="btn">Manage Career Coaches</a>
                </div>
            </div>

            <!-- Card 3: Registered Companies -->
            <div class="card admin-action-card">
                <div>
                    <h3>Companies & Employers</h3>
                    <p>Corporate hiring partners, industry affiliations, and vacancy volume.</p>
                </div>
                <div class="admin-action-card-footer">
                    <a href="index.php?action=admin_dashboard&view=companies" class="btn">Manage Companies</a>
                </div>
            </div>

            <!-- Card 4: Training Providers -->
            <div class="card admin-action-card">
                <div>
                    <h3>Training Providers</h3>
                    <p>Oversight of registered vocational and education institutes and course catalogs.</p>
                </div>
                <div class="admin-action-card-footer">
                    <a href="index.php?action=admin_dashboard&view=providers" class="btn">Manage Training Providers</a>
                </div>
            </div>

            <!-- Card 5: Job Listings -->
            <div class="card admin-action-card">
                <div>
                    <h3>Job Listings</h3>
                    <p>Oversight and moderation for active corporate job vacancies and posts.</p>
                </div>
                <div class="admin-action-card-footer">
                    <a href="index.php?action=admin_dashboard&view=jobs" class="btn">Manage Job Listings</a>
                </div>
            </div>

            <!-- Card 6: Training Courses -->
            <div class="card admin-action-card">
                <div>
                    <h3>Training Courses</h3>
                    <p>Oversight of published training courses and vocational certificate programs.</p>
                </div>
                <div class="admin-action-card-footer">
                    <a href="index.php?action=admin_dashboard&view=courses" class="btn">Manage Training Courses</a>
                </div>
            </div>
        </div>

    </div>

    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
</body>
</html>