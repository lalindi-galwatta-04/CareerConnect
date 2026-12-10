<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financials & Revenue - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <!-- Left Navigation Sidebar -->
    <?php
    $providerActivePage = 'financials';
    $providerSidebarVariant = 'main';
    $providerHeaderClass = 'provider-top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <!-- Main Financials & Revenue Content Area -->
    <main class="financials-container">
        <!-- Title Row with Year Filter -->
        <div class="financials-header-row">
            <div class="financials-title-group">
                <h1>Financials & Revenue</h1>
                <span class="financials-subtitle">Revenue & Transactions Overview</span>
            </div>

            <button type="button" class="year-filter-btn" onclick="toggleYearSelector()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <span>This Year (<?php echo (int)($financials['selected_year'] ?? date('Y')); ?>)</span>
                <span class="ap ap-u-100">▼</span>
            </button>
        </div>

        <!-- Filter Controls Bar -->
        <div class="financials-filter-bar">
            <div class="search-input-wrapper">
                <input type="text" id="txSearchInput" placeholder="Search student, course..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                <span class="search-icon-inside">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </span>
            </div>

            <div class="filter-selects-group">
                <div class="select-pill-wrapper">
                    <select class="select-pill" id="courseFilterSelect" onchange="applyFilters()">
                        <option value="all" <?php echo ($selectedCourse === 'all') ? 'selected' : ''; ?>>Filter by Course (All Courses)</option>
                        <?php if (!empty($courses)): ?>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?php echo $c['course_id']; ?>" <?php echo ((string)$selectedCourse === (string)$c['course_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($c['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    <span class="select-chevron">▼</span>
                </div>

                <!-- Date Period Calendar Range Dropdown Popover -->
                <div class="date-period-wrapper" id="datePeriodWrapper">
                    <button type="button" class="date-period-toggle-btn <?php echo (!empty($startDate) && !empty($endDate)) || ($selectedPeriod !== 'all') ? 'active' : ''; ?>" id="datePeriodBtn" onclick="toggleDatePeriodDropdown(event)">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                        <span>
                            <?php 
                                if (!empty($startDate) && !empty($endDate)) {
                                    echo htmlspecialchars(date('M d, Y', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate)));
                                } elseif ($selectedPeriod === 'this_month') {
                                    echo 'This Month';
                                } elseif ($selectedPeriod === 'last_30_days') {
                                    echo 'Last 30 Days';
                                } elseif ($selectedPeriod === 'this_year') {
                                    echo 'This Year';
                                } else {
                                    echo 'Date Period';
                                }
                            ?>
                        </span>
                        <span class="ap ap-u-100">▼</span>
                    </button>

                    <!-- Dropdown Panel -->
                    <div class="date-period-dropdown" id="datePeriodDropdown">
                        <div class="dp-header">
                            <span>Filter by Date Period</span>
                            <span class="ap ap-u-101">Presets & Range</span>
                        </div>

                        <!-- Presets -->
                        <div class="dp-presets-grid">
                            <button type="button" class="dp-preset-chip <?php echo ($selectedPeriod === 'this_month' && empty($startDate)) ? 'active' : ''; ?>" onclick="selectPresetPeriod('this_month')">This Month</button>
                            <button type="button" class="dp-preset-chip <?php echo ($selectedPeriod === 'last_30_days' && empty($startDate)) ? 'active' : ''; ?>" onclick="selectPresetPeriod('last_30_days')">Last 30 Days</button>
                            <button type="button" class="dp-preset-chip <?php echo ($selectedPeriod === 'this_year' && empty($startDate)) ? 'active' : ''; ?>" onclick="selectPresetPeriod('this_year')">This Year</button>
                            <button type="button" class="dp-preset-chip <?php echo ($selectedPeriod === 'all' && empty($startDate)) ? 'active' : ''; ?>" onclick="selectPresetPeriod('all')">All Time</button>
                        </div>

                        <div class="dp-divider"><span>OR CUSTOM DATE RANGE</span></div>

                        <!-- Custom Date Range Calendar Inputs -->
                        <div class="date-range-fields">
                            <div class="date-range-field">
                                <label for="customStartDate">Start Date (Calendar):</label>
                                <input type="date" id="customStartDate" class="date-range-input" value="<?php echo htmlspecialchars($startDate ?? ''); ?>" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="date-range-field">
                                <label for="customEndDate">End Date (Calendar):</label>
                                <input type="date" id="customEndDate" class="date-range-input" value="<?php echo htmlspecialchars($endDate ?? ''); ?>" max="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>

                        <div class="dp-actions-row">
                            <button type="button" class="btn-calc-date" onclick="calculateCustomDateRange()">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                <span>Calculate</span>
                            </button>
                            <button type="button" class="btn-reset-date" onclick="resetDateRange()">Reset</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($startDate) && !empty($endDate)): ?>
            <!-- Active Filter Banner -->
            <div class="active-period-banner">
                <div class="ap ap-u-102">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    <span>Calculated for Period: <strong><?php echo date('d M Y', strtotime($startDate)); ?></strong> to <strong><?php echo date('d M Y', strtotime($endDate)); ?></strong></span>
                </div>
                <button type="button" class="clear-period-btn" onclick="resetDateRange()">✕ Clear Filter</button>
            </div>
        <?php endif; ?>

        <!-- 4 Stat Cards in Single Horizontal Row (Real DB Data) -->
        <div class="financials-stats-grid">
            <!-- Card 1: TOTAL REVENUE -->
            <div class="stat-card">
                <div>
                    <div class="stat-card-label">TOTAL REVENUE</div>
                    <div class="stat-card-amount">LKR <?php echo number_format($financials['total_revenue'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card-footer">
                    <span class="stat-subtext"><?php echo (!empty($startDate) && !empty($endDate)) ? 'Calculated period earnings' : 'Overall platform earnings'; ?></span>
                    <svg class="stat-mini-wave" viewBox="0 0 46 16" fill="none">
                        <path d="M1 13Q 12 16 23 9T 45 4" stroke="#0284c7" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>

            <!-- Card 2: MONTHLY EARNINGS -->
            <div class="stat-card">
                <div>
                    <div class="stat-card-label">MONTHLY EARNINGS</div>
                    <div class="stat-card-amount">LKR <?php echo number_format($financials['monthly_revenue'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card-footer">
                    <span class="badge-growth"><?php echo htmlspecialchars($financials['growth_rate'] ?? '+12.4% from last month'); ?></span>
                </div>
            </div>

            <!-- Card 3: PENDING VERIFICATIONS -->
            <div class="stat-card">
                <div>
                    <div class="stat-card-label">PENDING VERIFICATIONS</div>
                    <div class="stat-card-amount">LKR <?php echo number_format($financials['pending_amount'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card-footer">
                    <span class="badge-pending-chip">From <?php echo (int)($pendingCount ?? 0); ?> pending requests</span>
                </div>
            </div>

            <!-- Card 4: AVG. COURSE FEE -->
            <div class="stat-card">
                <div>
                    <div class="stat-card-label">AVG. COURSE FEE</div>
                    <div class="stat-card-amount">LKR <?php echo number_format($financials['avg_fee'] ?? 0, 2); ?></div>
                </div>
                <div class="stat-card-footer">
                    <span class="stat-subtext">Average per active offering</span>
                </div>
            </div>
        </div>

        <?php
            // Prepare Chart Y-axis labels and points dynamically from real DB monthly history
            $monthlyData = $financials['monthly_history'] ?? [];
            $maxRevenue = 0.0;
            if (!empty($monthlyData) && is_array($monthlyData)) {
                foreach ($monthlyData as $mv) {
                    $val = is_array($mv) ? (float)($mv['revenue'] ?? $mv['total'] ?? $mv['m_total'] ?? 0) : (float)$mv;
                    if ($val > $maxRevenue) {
                        $maxRevenue = $val;
                    }
                }
            }
            if ($maxRevenue <= 0) {
                $maxRevenue = (float)($financials['total_revenue'] ?? 0);
            }
            if ($maxRevenue <= 0) {
                $chartMax = 100000.0;
            } else {
                $chartMax = ceil($maxRevenue * 1.25);
            }
            $chartMid = $chartMax / 2;

            // X-axis 6 milestone months matching mockup: Jan, Mar, May, Jul, Sep, Nov
            $chartMonths = ['Jan', 'Mar', 'May', 'Jul', 'Sep', 'Nov'];
            $points = [];
            $svgWidth = 840;
            $svgHeight = 170;
            $xSpacing = $svgWidth / 5; // 6 points: index 0 to 5

            for ($i = 0; $i < 6; $i++) {
                $m = $chartMonths[$i];
                $val = (float)($monthlyData[$m] ?? 0);
                $x = round($i * $xSpacing, 1);
                // Invert Y: 0 is at bottom (y=160), max is at top (y=20)
                $y = round(160 - (($val / $chartMax) * 140), 1);
                $points[] = ['x' => $x, 'y' => $y, 'month' => $m, 'val' => $val];
            }

            // Generate smooth SVG cubic bezier path
            $pathD = "M " . $points[0]['x'] . "," . $points[0]['y'];
            for ($i = 0; $i < count($points) - 1; $i++) {
                $p0 = $points[$i];
                $p1 = $points[$i + 1];
                $cp1x = round($p0['x'] + ($p1['x'] - $p0['x']) / 2, 1);
                $cp1y = $p0['y'];
                $cp2x = $cp1x;
                $cp2y = $p1['y'];
                $pathD .= " C $cp1x,$cp1y $cp2x,$cp2y " . $p1['x'] . "," . $p1['y'];
            }
            $fillD = $pathD . " L " . $points[count($points)-1]['x'] . ",170 L " . $points[0]['x'] . ",170 Z";
        ?>

        <!-- Earnings History Card -->
        <div class="chart-main-card">
            <div class="chart-header-row">
                <h2>Earnings History</h2>
                <div class="chart-total-highlight">LKR <?php echo number_format($financials['total_revenue'] ?? 0, 2); ?></div>
            </div>

            <div class="chart-svg-container">
                <svg viewBox="0 0 940 210" preserveAspectRatio="none" class="ap ap-u-54">
                    <defs>
                        <linearGradient id="earningsGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#0284c7" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="#0284c7" stop-opacity="0.0"/>
                        </linearGradient>
                    </defs>

                    <!-- Y-Axis Labels -->
                    <text x="0" y="24" fill="#64748b" font-size="11" font-weight="600">LKR <?php echo number_format($chartMax, 2); ?></text>
                    <text x="0" y="94" fill="#64748b" font-size="11" font-weight="600">LKR <?php echo number_format($chartMid, 2); ?></text>
                    <text x="60" y="164" fill="#64748b" font-size="11" font-weight="600">LKR 0</text>

                    <!-- Horizontal Grid lines -->
                    <g transform="translate(100, 0)">
                        <line x1="0" y1="20" x2="840" y2="20" stroke="#f1f5f9" stroke-width="1.5" />
                        <line x1="0" y1="90" x2="840" y2="90" stroke="#f1f5f9" stroke-width="1.5" />
                        <line x1="0" y1="160" x2="840" y2="160" stroke="#e2e8f0" stroke-width="1.5" />

                        <!-- Area Fill -->
                        <path d="<?php echo $fillD; ?>" fill="url(#earningsGrad)" />

                        <!-- Curved Line -->
                        <path d="<?php echo $pathD; ?>" fill="none" stroke="#0284c7" stroke-width="2.8" stroke-linecap="round" />

                        <!-- Circles on Points -->
                        <?php foreach ($points as $pt): ?>
                            <circle cx="<?php echo $pt['x']; ?>" cy="<?php echo $pt['y']; ?>" r="4.5" fill="#ffffff" stroke="#0284c7" stroke-width="2.5" />
                        <?php endforeach; ?>

                        <!-- X-Axis Month Labels -->
                        <?php foreach ($points as $pt): ?>
                            <text x="<?php echo $pt['x']; ?>" y="195" fill="#64748b" font-size="12" font-weight="600" text-anchor="middle"><?php echo $pt['month']; ?></text>
                        <?php endforeach; ?>
                    </g>
                </svg>
            </div>
        </div>

        <!-- Recent Verified Transactions Card -->
        <div class="transactions-card">
            <h2>Recent Verified Transactions</h2>

            <div class="ap ap-u-57">
                <table class="tx-table">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Applied Course</th>
                            <th>Amount</th>
                            <th>Slip Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody id="txTableBody">
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="5" class="ap ap-u-103">
                                    No verified transactions recorded in the database.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $tx): ?>
                                <tr class="tx-row" data-name="<?php echo htmlspecialchars(strtolower($tx['student_name'])); ?>" data-course="<?php echo htmlspecialchars(strtolower($tx['course_title'])); ?>">
                                    <td>
                                        <div class="student-cell">
                                            <div class="student-circle-avatar">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                                    <circle cx="12" cy="7" r="4"></circle>
                                                </svg>
                                            </div>
                                            <span><?php echo htmlspecialchars($tx['student_name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="ap ap-u-104"><?php echo htmlspecialchars($tx['course_title']); ?></td>
                                    <td class="ap ap-u-36">LKR <?php echo number_format($tx['course_fee'] ?? 0, 2); ?></td>
                                    <td>
                                        <span class="badge-slip">✓ Verified Slip #<?php echo (int)($tx['enrollment_id'] + 3800); ?></span>
                                    </td>
                                    <td class="ap ap-u-105"><?php echo date('d M, h:i A', strtotime($tx['enrolled_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer Pagination -->
            <div class="tx-footer">
                <div>Showing <?php echo count($transactions ?? []); ?> of <?php echo count($transactions ?? []); ?> verified transactions</div>
                <div class="pagination-btns">
                    <button type="button" class="page-btn">Prev</button>
                    <button type="button" class="page-btn active">1</button>
                    <button type="button" class="page-btn">Next</button>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Real-time client-side table search
        const txSearchInput = document.getElementById('txSearchInput');
        const txRows = Array.from(document.querySelectorAll('#txTableBody tr.tx-row'));

        if (txSearchInput) {
            txSearchInput.addEventListener('input', function() {
                const query = this.value.trim().toLowerCase();
                txRows.forEach(row => {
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

        // Apply Course Filter
        function applyFilters() {
            const course = document.getElementById('courseFilterSelect').value;
            let url = 'index.php?action=financials';
            const params = [];
            if (course !== 'all') params.push('course_id=' + encodeURIComponent(course));

            <?php if (!empty($startDate) && !empty($endDate)): ?>
                params.push('start_date=' + encodeURIComponent('<?php echo htmlspecialchars($startDate); ?>'));
                params.push('end_date=' + encodeURIComponent('<?php echo htmlspecialchars($endDate); ?>'));
            <?php elseif (!empty($selectedPeriod) && $selectedPeriod !== 'all'): ?>
                params.push('date_period=' + encodeURIComponent('<?php echo htmlspecialchars($selectedPeriod); ?>'));
            <?php endif; ?>

            if (params.length > 0) {
                url += '&' + params.join('&');
            }
            window.location.href = url;
        }

        // Toggle Date Period Popover
        function toggleDatePeriodDropdown(e) {
            e.stopPropagation();
            const dp = document.getElementById('datePeriodDropdown');
            if (dp) {
                dp.classList.toggle('show');
            }
        }

        // Apply Preset Period
        function selectPresetPeriod(period) {
            const course = document.getElementById('courseFilterSelect').value;
            let url = 'index.php?action=financials';
            const params = [];
            if (course !== 'all') params.push('course_id=' + encodeURIComponent(course));
            if (period !== 'all') params.push('date_period=' + encodeURIComponent(period));
            if (params.length > 0) {
                url += '&' + params.join('&');
            }
            window.location.href = url;
        }

        // Calculate by Custom Date Range (Start Date & End Date)
        function calculateCustomDateRange() {
            const start = document.getElementById('customStartDate').value;
            const end = document.getElementById('customEndDate').value;

            if (!start || !end) {
                alert('Please select both Start Date and End Date from the calendar.');
                return;
            }

            if (new Date(start) > new Date(end)) {
                alert('Start Date cannot be later than End Date.');
                return;
            }

            const course = document.getElementById('courseFilterSelect').value;
            let url = 'index.php?action=financials';
            const params = [];
            if (course !== 'all') params.push('course_id=' + encodeURIComponent(course));
            params.push('start_date=' + encodeURIComponent(start));
            params.push('end_date=' + encodeURIComponent(end));

            if (params.length > 0) {
                url += '&' + params.join('&');
            }
            window.location.href = url;
        }

        // Reset Date Range
        function resetDateRange() {
            const course = document.getElementById('courseFilterSelect').value;
            let url = 'index.php?action=financials';
            if (course !== 'all') {
                url += '&course_id=' + encodeURIComponent(course);
            }
            window.location.href = url;
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('datePeriodWrapper');
            const dp = document.getElementById('datePeriodDropdown');
            if (wrapper && dp && !wrapper.contains(e.target)) {
                dp.classList.remove('show');
            }
        });

        function toggleYearSelector() {
            const currentYear = new Date().getFullYear();
            const chosen = prompt("Enter year to inspect earnings history (e.g. " + currentYear + "):", currentYear);
            if (chosen && !isNaN(chosen)) {
                window.location.href = 'index.php?action=financials&year=' + encodeURIComponent(chosen);
            }
        }
    </script>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
</body>
</html>
