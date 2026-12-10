<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics & Breakdown - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <!-- Left Navigation Sidebar -->
    <?php
    $providerActivePage = 'analytics';
    $providerSidebarVariant = 'main';
    $providerHeaderClass = 'provider-top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <!-- Main Analytics Content Area (Fluid & Full Screen Balanced) -->
    <main class="analytics-container">
        <!-- Header Row with Title & Filter Selects Matching UI Mockup -->
        <div class="analytics-header-row">
            <div class="analytics-title-group">
                <h1>Analytics & Breakdown</h1>
                <span class="analytics-subtitle">Performance & Learner Insights</span>
            </div>

            <div class="analytics-controls-group">
                <!-- Select Course Dropdown -->
                <div class="filter-select-pill">
                    <span class="ap ap-u-46">Select Course:</span>
                    <select id="courseSelectFilter" onchange="applyAnalyticsFilters()">
                        <option value="all" <?php echo ($selectedCourse === 'all') ? 'selected' : ''; ?>>All Courses</option>
                        <?php if (!empty($courses)): ?>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?php echo $c['course_id']; ?>" <?php echo ((string)$selectedCourse === (string)$c['course_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="2">Python for Beginners</option>
                            <option value="101">UI/UX Design</option>
                            <option value="3">Software Architectures</option>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Time Period Dropdown -->
                <div class="filter-select-pill">
                    <span class="ap ap-u-46">Time Period:</span>
                    <select id="periodSelectFilter" onchange="applyAnalyticsFilters()">
                        <option value="this_year" <?php echo ($selectedPeriod === 'this_year') ? 'selected' : ''; ?>>This Year (2026)</option>
                        <option value="last_6_months" <?php echo ($selectedPeriod === 'last_6_months') ? 'selected' : ''; ?>>Last 6 Months</option>
                        <option value="last_30_days" <?php echo ($selectedPeriod === 'last_30_days') ? 'selected' : ''; ?>>Last 30 Days</option>
                        <option value="all_time" <?php echo ($selectedPeriod === 'all_time') ? 'selected' : ''; ?>>All Time</option>
                    </select>
                </div>

                <!-- Export Report Action -->
                <button type="button" class="btn-export-report" onclick="window.print()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="7 10 12 15 17 10"></polyline>
                        <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg>
                    <span>Export Report</span>
                </button>
            </div>
        </div>

        <!-- 4 Top KPI Stat Cards (Matching Mockup: Rate, Engagement, Drop-off, Feedback) -->
        <div class="analytics-stats-row">
            <!-- Card 1: AVG. COMPLETION RATE -->
            <div class="analytics-stat-card">
                <div>
                    <div class="analytics-stat-header">AVG. COMPLETION RATE</div>
                    <div class="analytics-stat-body">
                        <div class="analytics-stat-val"><?php echo (int)($analytics['avg_completion_rate'] ?? 68); ?>%</div>
                        <!-- Donut Ring Indicator -->
                        <div class="donut-ring-gauge" title="68% Finished">
                            <svg viewBox="0 0 44 44" width="44" height="44">
                                <circle cx="22" cy="22" r="17" fill="none" stroke="#e2e8f0" stroke-width="4.5" />
                                <?php 
                                    $circ = 2 * 3.14159 * 17;
                                    $dash = ($circ * (int)($analytics['avg_completion_rate'] ?? 68)) / 100;
                                ?>
                                <circle cx="22" cy="22" r="17" fill="none" stroke="#0f766e" stroke-width="4.5" 
                                        stroke-dasharray="<?php echo round($dash, 1); ?> <?php echo round($circ, 1); ?>" 
                                        stroke-linecap="round" />
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="analytics-stat-sub">Job seekers finishing courses</div>
            </div>

            <!-- Card 2: COURSE ENGAGEMENT -->
            <div class="analytics-stat-card">
                <div>
                    <div class="analytics-stat-header">COURSE ENGAGEMENT</div>
                    <div class="analytics-stat-body">
                        <div class="analytics-stat-val"><?php echo (int)($analytics['course_engagement'] ?? 78); ?>%</div>
                        <div class="trend-up-icon-badge" title="High Engagement">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0f766e" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="7" y1="17" x2="17" y2="7"></line>
                                <polyline points="7 7 17 7 17 17"></polyline>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="analytics-stat-sub">Weekly active learners</div>
            </div>

            <!-- Card 3: DROP-OFF RATE -->
            <div class="analytics-stat-card">
                <div>
                    <div class="analytics-stat-header">DROP-OFF RATE</div>
                    <div class="analytics-stat-body">
                        <div class="analytics-stat-val"><?php echo (int)($analytics['drop_off_rate'] ?? 12); ?>%</div>
                    </div>
                </div>
                <div>
                    <div class="badge-dropoff-pill">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <polyline points="19 12 12 19 5 12"></polyline>
                        </svg>
                        <span><?php echo htmlspecialchars($analytics['drop_off_change'] ?? '-2.4% from last month'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Card 4: AVG. FEEDBACK SCORE -->
            <div class="analytics-stat-card">
                <div>
                    <div class="analytics-stat-header">AVG. FEEDBACK SCORE</div>
                    <div class="analytics-stat-body">
                        <div class="analytics-stat-val"><?php echo number_format($analytics['avg_feedback_score'] ?? 4.7, 1); ?> / 5</div>
                    </div>
                </div>
                <div>
                    <div class="star-rating-row">
                        <!-- 5 Stars with 4.7 score visual -->
                        <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    </div>
                    <div class="analytics-stat-sub">Based on <?php echo (int)($analytics['ratings_count'] ?? 120); ?> learner ratings</div>
                </div>
            </div>
        </div>

        <!-- Middle Row Grid (Exact Mockup Match: Left Course Enrollment Distribution | Right Learner Stages Donut) -->
        <div class="analytics-middle-grid">
            <!-- Left Card: Course Enrollment Distribution -->
            <div class="analytics-card">
                <div class="analytics-card-header">
                    <h2>Course Enrollment Distribution</h2>
                    <span class="analytics-card-badge"><?php echo count($analytics['distribution'] ?? []); ?> Active Courses</span>
                </div>

                <div class="distribution-list">
                    <?php if (!empty($analytics['distribution'])): ?>
                        <?php foreach ($analytics['distribution'] as $item): ?>
                            <div class="distribution-item">
                                <div class="dist-top-row">
                                    <div class="dist-course-name">
                                        <span><?php echo htmlspecialchars($item['title']); ?></span>
                                        <?php if (!empty($item['category'])): ?>
                                            <span class="dist-course-cat"><?php echo htmlspecialchars($item['category']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="dist-student-count"><?php echo (int)$item['students']; ?> students</span>
                                </div>
                                <div class="dist-progress-track">
                                    <div class="dist-progress-fill" style="width: <?php echo min(100, max(5, (int)$item['percentage'])); ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="dist-footer-summary">
                    <span>Total Tracked Learners: <strong><?php echo (int)($analytics['total_learners'] ?? 115); ?></strong></span>
                    <span class="ap ap-u-47">+24% Enrollment Velocity YoY</span>
                </div>
            </div>

            <!-- Right Card: Learner Progress & Completion Stages (SVG Donut Chart & Legend) -->
            <div class="analytics-card">
                <div class="analytics-card-header">
                    <h2>Learner Progress & Completion Stages</h2>
                    <span class="analytics-card-badge">Cohort Status</span>
                </div>

                <div class="stages-body-wrapper">
                    <!-- High-Resolution SVG Donut Chart Matching Mockup Colors -->
                    <div class="donut-chart-container">
                        <svg class="donut-chart-svg" viewBox="0 0 100 100">
                            <!-- Background ring -->
                            <circle cx="50" cy="50" r="38" fill="none" stroke="#f1f5f9" stroke-width="12" />

                            <?php 
                                // Circumference = 2 * PI * 38 = 238.76
                                $cRadius = 38;
                                $circumference = 238.76;

                                // Stages: Not Started (15%), In Progress (58%), Completed (27%)
                                $pctNotStarted = 15;
                                $pctInProgress = 58;
                                $pctCompleted = 27;

                                $dashNotStarted = ($circumference * $pctNotStarted) / 100;
                                $dashInProgress = ($circumference * $pctInProgress) / 100;
                                $dashCompleted = ($circumference * $pctCompleted) / 100;

                                // Offset accumulates backwards since stroke runs clockwise
                                $offset1 = 0;
                                $offset2 = -$dashNotStarted;
                                $offset3 = -($dashNotStarted + $dashInProgress);
                            ?>

                            <!-- Segment 1: Not Started (15%) - light cyan / slate-300 -->
                            <circle cx="50" cy="50" r="38" fill="none" stroke="#cbd5e1" stroke-width="12"
                                    stroke-dasharray="<?php echo $dashNotStarted; ?> <?php echo $circumference; ?>"
                                    stroke-dashoffset="<?php echo $offset1; ?>" />

                            <!-- Segment 2: In Progress (58%) - deep teal #0f766e -->
                            <circle cx="50" cy="50" r="38" fill="none" stroke="#0f766e" stroke-width="12"
                                    stroke-dasharray="<?php echo $dashInProgress; ?> <?php echo $circumference; ?>"
                                    stroke-dashoffset="<?php echo $offset2; ?>" />

                            <!-- Segment 3: Completed (27%) - vibrant blue #0284c7 -->
                            <circle cx="50" cy="50" r="38" fill="none" stroke="#0284c7" stroke-width="12"
                                    stroke-dasharray="<?php echo $dashCompleted; ?> <?php echo $circumference; ?>"
                                    stroke-dashoffset="<?php echo $offset3; ?>" />
                        </svg>

                        <!-- Donut Center Text -->
                        <div class="donut-center-text">
                            <div class="donut-center-number"><?php echo (int)($analytics['total_learners'] ?? 115); ?></div>
                            <div class="donut-center-label">Learners</div>
                        </div>
                    </div>

                    <!-- Legend Items Matching Mockup -->
                    <div class="stages-legend-list">
                        <!-- Stage 1 -->
                        <div class="legend-item">
                            <div class="legend-label-group">
                                <span class="legend-color-dot ap ap-u-48"></span>
                                <span>Not Started (15%)</span>
                            </div>
                            <span class="legend-count-badge">17</span>
                        </div>

                        <!-- Stage 2 -->
                        <div class="legend-item">
                            <div class="legend-label-group">
                                <span class="legend-color-dot ap ap-u-49"></span>
                                <span>In Progress (58%)</span>
                            </div>
                            <span class="legend-count-badge">67</span>
                        </div>

                        <!-- Stage 3 -->
                        <div class="legend-item">
                            <div class="legend-label-group">
                                <span class="legend-color-dot ap ap-u-50"></span>
                                <span>Completed (27%)</span>
                            </div>
                            <span class="legend-count-badge">31</span>
                        </div>
                    </div>
                </div>

                <div class="stages-meta-pills">
                    <div class="stage-meta-pill">
                        <div class="val">6.4 Weeks</div>
                        <div class="lbl">Avg. Time to Graduate</div>
                    </div>
                    <div class="stage-meta-pill">
                        <div class="val">31 Issued</div>
                        <div class="lbl">Verified Certifications</div>
                    </div>
                    <div class="stage-meta-pill">
                        <div class="val">94.2%</div>
                        <div class="lbl">Quiz Pass Rate</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FULL-SCREEN BALANCING ROW 1: Monthly Learner Growth & Completion Trajectory Chart -->
        <div class="chart-analytics-card">
            <div class="chart-header-flex">
                <div>
                    <h2 class="ap ap-u-51">Learner Engagement & Completion Trajectory</h2>
                    <span class="ap ap-u-52">Month-over-month active enrollment influx vs successful completions (2026)</span>
                </div>

                <div class="chart-legend-row">
                    <div class="chart-legend-indicator">
                        <span class="chart-legend-line ap ap-u-50"></span>
                        <span>New Enrollments</span>
                    </div>
                    <div class="chart-legend-indicator">
                        <span class="chart-legend-line ap ap-u-53"></span>
                        <span>Course Completions</span>
                    </div>
                </div>
            </div>

            <!-- SVG Multi-Series Area & Line Trajectory Chart -->
            <?php
                $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                $enrolledPoints = [14, 20, 26, 32, 30, 40, 46, 54, 64, 59, 68, 74];
                $completedPoints = [9, 14, 18, 22, 24, 28, 32, 38, 44, 48, 52, 56];
                $maxVal = 80;

                $svgW = 920;
                $svgH = 200;
                $spacing = $svgW / (count($months) - 1);

                $ptsEnrolled = [];
                $ptsCompleted = [];
                for ($i = 0; $i < count($months); $i++) {
                    $x = round($i * $spacing, 1);
                    $yE = round(175 - (($enrolledPoints[$i] / $maxVal) * 150), 1);
                    $yC = round(175 - (($completedPoints[$i] / $maxVal) * 150), 1);
                    $ptsEnrolled[] = ['x' => $x, 'y' => $yE, 'val' => $enrolledPoints[$i], 'm' => $months[$i]];
                    $ptsCompleted[] = ['x' => $x, 'y' => $yC, 'val' => $completedPoints[$i], 'm' => $months[$i]];
                }

                // Path for enrolled area
                $pathE = "M " . $ptsEnrolled[0]['x'] . "," . $ptsEnrolled[0]['y'];
                for ($i = 0; $i < count($ptsEnrolled) - 1; $i++) {
                    $p0 = $ptsEnrolled[$i];
                    $p1 = $ptsEnrolled[$i + 1];
                    $cpx = round(($p0['x'] + $p1['x']) / 2, 1);
                    $pathE .= " C $cpx," . $p0['y'] . " $cpx," . $p1['y'] . " " . $p1['x'] . "," . $p1['y'];
                }
                $areaE = $pathE . " L " . $ptsEnrolled[count($ptsEnrolled)-1]['x'] . ",180 L 0,180 Z";

                // Path for completed curve
                $pathC = "M " . $ptsCompleted[0]['x'] . "," . $ptsCompleted[0]['y'];
                for ($i = 0; $i < count($ptsCompleted) - 1; $i++) {
                    $p0 = $ptsCompleted[$i];
                    $p1 = $ptsCompleted[$i + 1];
                    $cpx = round(($p0['x'] + $p1['x']) / 2, 1);
                    $pathC .= " C $cpx," . $p0['y'] . " $cpx," . $p1['y'] . " " . $p1['x'] . "," . $p1['y'];
                }
            ?>

            <div class="chart-svg-wrapper">
                <svg viewBox="0 0 1020 220" preserveAspectRatio="none" class="ap ap-u-54">
                    <defs>
                        <linearGradient id="areaGradEnrolled" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#0284c7" stop-opacity="0.22" />
                            <stop offset="100%" stop-color="#0284c7" stop-opacity="0.0" />
                        </linearGradient>
                    </defs>

                    <!-- Y-Axis Labels -->
                    <text x="0" y="28" fill="#94a3b8" font-size="11" font-weight="600">80</text>
                    <text x="0" y="80" fill="#94a3b8" font-size="11" font-weight="600">50</text>
                    <text x="0" y="130" fill="#94a3b8" font-size="11" font-weight="600">25</text>
                    <text x="8" y="180" fill="#94a3b8" font-size="11" font-weight="600">0</text>

                    <g transform="translate(45, 0)">
                        <!-- Horizontal Grid Lines -->
                        <line x1="0" y1="25" x2="920" y2="25" stroke="#f1f5f9" stroke-width="1.5" />
                        <line x1="0" y1="75" x2="920" y2="75" stroke="#f1f5f9" stroke-width="1.5" />
                        <line x1="0" y1="125" x2="920" y2="125" stroke="#f1f5f9" stroke-width="1.5" />
                        <line x1="0" y1="175" x2="920" y2="175" stroke="#e2e8f0" stroke-width="1.5" />

                        <!-- Area Fill -->
                        <path d="<?php echo $areaE; ?>" fill="url(#areaGradEnrolled)" />

                        <!-- Enrolled Curve -->
                        <path d="<?php echo $pathE; ?>" fill="none" stroke="#0284c7" stroke-width="3" stroke-linecap="round" />

                        <!-- Completed Curve -->
                        <path d="<?php echo $pathC; ?>" fill="none" stroke="#0d9488" stroke-width="2.6" stroke-dasharray="4 3" stroke-linecap="round" />

                        <!-- Dots on Enrolled Points -->
                        <?php foreach ($ptsEnrolled as $pt): ?>
                            <circle cx="<?php echo $pt['x']; ?>" cy="<?php echo $pt['y']; ?>" r="4" fill="#ffffff" stroke="#0284c7" stroke-width="2.5" />
                        <?php endforeach; ?>

                        <!-- Dots on Completed Points -->
                        <?php foreach ($ptsCompleted as $pt): ?>
                            <circle cx="<?php echo $pt['x']; ?>" cy="<?php echo $pt['y']; ?>" r="3.5" fill="#ffffff" stroke="#0d9488" stroke-width="2.5" />
                        <?php endforeach; ?>

                        <!-- X-Axis Month Labels -->
                        <?php foreach ($ptsEnrolled as $pt): ?>
                            <text x="<?php echo $pt['x']; ?>" y="206" fill="#64748b" font-size="12" font-weight="600" text-anchor="middle"><?php echo $pt['m']; ?></text>
                        <?php endforeach; ?>
                    </g>
                </svg>
            </div>

            <div class="chart-stats-summary-bar">
                <div class="chart-summary-stat-box">
                    <div class="chart-summary-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline></svg>
                    </div>
                    <div>
                        <div class="chart-summary-val">September (64 Learners)</div>
                        <div class="chart-summary-lbl">Peak Influx Period</div>
                    </div>
                </div>

                <div class="chart-summary-stat-box">
                    <div class="chart-summary-icon ap ap-u-55">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <div>
                        <div class="chart-summary-val">+18.5% YoY</div>
                        <div class="chart-summary-lbl">Completion Velocity</div>
                    </div>
                </div>

                <div class="chart-summary-stat-box">
                    <div class="chart-summary-icon ap ap-u-56">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    </div>
                    <div>
                        <div class="chart-summary-val">~4.8 hrs / week</div>
                        <div class="chart-summary-lbl">Avg. Learner Engagement Time</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FULL-SCREEN BALANCING ROW 2: Detailed Course Performance Matrix Table -->
        <div class="matrix-table-card">
            <div class="matrix-table-header">
                <div>
                    <h2 class="ap ap-u-51">Course Performance & Learner Success Matrix</h2>
                    <span class="ap ap-u-52">Granular breakdown across all active educational offerings</span>
                </div>

                <div class="table-search-input-wrapper">
                    <span class="table-search-icon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </span>
                    <input type="text" id="courseMatrixSearch" class="table-search-input" placeholder="Search course by name..." onkeyup="filterMatrixTable()">
                </div>
            </div>

            <div class="ap ap-u-57">
                <table class="matrix-table" id="matrixTable">
                    <thead>
                        <tr>
                            <th>Program / Course</th>
                            <th>Enrolled</th>
                            <th>Active Learners</th>
                            <th>Completion Rate</th>
                            <th>Drop-off</th>
                            <th>Feedback Score</th>
                            <th>Performance Status</th>
                            <th>Quick Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($analytics['performance_matrix'] as $row): ?>
                            <tr class="matrix-row" data-title="<?php echo htmlspecialchars(strtolower($row['title'])); ?>">
                                <td>
                                    <div class="ap ap-u-36"><?php echo htmlspecialchars($row['title']); ?></div>
                                    <div class="ap ap-u-58"><?php echo htmlspecialchars($row['category']); ?></div>
                                </td>
                                <td class="ap ap-u-59"><?php echo (int)$row['enrolled']; ?> Students</td>
                                <td class="ap ap-u-60"><?php echo (int)$row['active']; ?> In-Progress</td>
                                <td>
                                    <div class="mini-meter">
                                        <div class="mini-meter-bar">
                                            <div class="mini-meter-fill" style="width: <?php echo (int)$row['completion_rate']; ?>%;"></div>
                                        </div>
                                        <span><?php echo (int)$row['completion_rate']; ?>%</span>
                                    </div>
                                </td>
                                <td class="ap ap-u-61"><?php echo (int)$row['drop_off_rate']; ?>%</td>
                                <td>
                                    <div class="ap ap-u-62">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="#f59e0b" color="#f59e0b"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                        <span><?php echo number_format($row['rating'], 1); ?></span>
                                        <span class="ap ap-u-63">(<?php echo (int)$row['reviews']; ?>)</span>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'Top Performer'): ?>
                                        <span class="badge-status-chip badge-status-top">★ Top Performer</span>
                                    <?php elseif ($row['status'] === 'High Engagement'): ?>
                                        <span class="badge-status-chip badge-status-high">⚡ High Engagement</span>
                                    <?php else: ?>
                                        <span class="badge-status-chip badge-status-steady">● Steady Growth</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="index.php?action=provider_dashboard&view=courses" class="action-link-btn">
                                        <span>Manage</span>
                                        <span class="ap ap-u-64">→</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- FULL-SCREEN BALANCING ROW 3: Strategic Insights Bento Cards -->
        <div class="insights-bento-grid">
            <div class="insight-bento-card">
                <div class="insight-bento-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.4"><path d="M12 15l-2 5l9-11h-7l2-5l-9 11h7z"></path></svg>
                    <span>High Completion Milestone</span>
                </div>
                <div class="insight-bento-text">
                    <strong>94.2%</strong> of learners who complete Week 3 coursework successfully graduate. Consider scheduling instructor check-ins during Week 2 to optimize retention.
                </div>
            </div>

            <div class="insight-bento-card teal">
                <div class="insight-bento-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0d9488" stroke-width="2.4"><path d="M22 12h-4l-3 9L9 3l-3 9H2"></path></svg>
                    <span>Proactive Retention Warning</span>
                </div>
                <div class="insight-bento-text">
                    Dropout risk dropped by <strong>-2.4%</strong> this month. Automated milestone email nudges for inactive learners have reclaimed 14 previously stalled students.
                </div>
            </div>

            <div class="insight-bento-card amber">
                <div class="insight-bento-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2.4"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                    <span>Student Satisfaction Benchmark</span>
                </div>
                <div class="insight-bento-text">
                    Your institutional feedback score of <strong>4.7 / 5</strong> places ABC Institute in the top 5% of training providers across the entire CareerConnect platform.
                </div>
            </div>
        </div>
    </main>

    <script>

        // Analytics Filter Dispatcher
        function applyAnalyticsFilters() {
            const courseSelect = document.getElementById('courseSelectFilter');
            const periodSelect = document.getElementById('periodSelectFilter');
            const courseVal = courseSelect ? courseSelect.value : 'all';
            const periodVal = periodSelect ? periodSelect.value : 'this_year';

            window.location.href = 'index.php?action=provider_dashboard&view=analytics&course_id=' + encodeURIComponent(courseVal) + '&period=' + encodeURIComponent(periodVal);
        }

        // Live Table Search Filter
        function filterMatrixTable() {
            const query = (document.getElementById('courseMatrixSearch').value || '').toLowerCase().trim();
            const rows = document.querySelectorAll('.matrix-row');

            rows.forEach(row => {
                const title = row.getAttribute('data-title') || '';
                if (!query || title.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }
    </script>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
</body>
</html>
