<?php
// Retrieve the current action to determine active page state
$currentAction = $_GET['action'] ?? 'coach_dashboard';

// --- DUMMY DATA FALLBACKS ---
if (empty($coach)) {
    $coach = [
        'coach_name' => 'Lalindi Mihirika',
        'specialization' => 'General Guidance & Career Strategy',
        'hourly_rate' => '1000.00',
        'email' => 'lalindi.mihirika@careerconnect.com'
    ];
}

// Fallback to dummy stats if metrics are uninitialized, empty, or all zeroes
if (empty($metrics) || empty($metrics['total_sessions'])) {
    $metrics = [
        'total_sessions' => 12,
        'pending_sessions' => 3,
        'completed_sessions' => 8,
        'avg_rating' => 4.8,
        'rated_sessions_count' => 6
    ];
}

if (empty($sessions)) {
    $sessions = [
        [
            'interaction_id' => 101,
            'first_name' => 'Kavindu',
            'last_name' => 'Perera',
            'session_date' => '2026-10-05 10:00 AM',
            'duration_minutes' => 60,
            'status' => 'scheduled',
            'notes' => 'Discussing resume review and software engineering interview prep.'
        ],
        [
            'interaction_id' => 102,
            'first_name' => 'Dilini',
            'last_name' => 'Fernando',
            'session_date' => '2026-10-02 02:30 PM',
            'duration_minutes' => 45,
            'status' => 'scheduled',
            'notes' => 'Career transition guidance towards product management.'
        ],
        [
            'interaction_id' => 103,
            'first_name' => 'Nipuna',
            'last_name' => 'Silva',
            'session_date' => '2026-09-24 11:00 AM',
            'duration_minutes' => 60,
            'status' => 'completed',
            'notes' => 'Mock behavioral interview completed. Sent action items.'
        ],
        [
            'interaction_id' => 104,
            'first_name' => 'Amaya',
            'last_name' => 'Jayawardena',
            'session_date' => '2026-09-20 04:00 PM',
            'duration_minutes' => 30,
            'status' => 'cancelled',
            'notes' => 'Rescheduled due to client personal emergency.'
        ]
    ];
}

// Pagination setup view-side if controller passes full list
$limit = 3; // Sessions per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$totalSessionsCount = count($sessions);
$totalPages = max(1, ceil($totalSessionsCount / $limit));
$offset = ($page - 1) * $limit;
$paginatedSessions = array_slice($sessions, $offset, $limit);

// Normalize feedback list so real reviews from controller ($feedback or $feedbacks) take precedence
if (empty($feedback) && !empty($feedbacks)) {
    $feedback = $feedbacks;
}

if (empty($feedback)) {
    $feedback = [
        [
            'first_name' => 'Nipuna',
            'last_name' => 'Silva',
            'rating' => 5,
            'notes' => 'Lalindi provided invaluable feedback on my interview technique. Highly recommend her coaching session!',
            'session_date' => '2026-09-24'
        ],
        [
            'first_name' => 'Sahan',
            'last_name' => 'Gunawardena',
            'rating' => 4,
            'notes' => 'Great structured advice on career mapping and resume improvements.',
            'session_date' => '2026-09-18'
        ],
        [
            'first_name' => 'Tharushi',
            'last_name' => 'De Silva',
            'rating' => 5,
            'notes' => 'Extremely helpful session. Helped me narrow down my career goals efficiently.',
            'session_date' => '2026-09-10'
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coach Dashboard - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=5.0">
    <style>
        /* Navbar Links Styling */
        .nav-links a {
            display: inline-block;
            padding: 0.6rem 1.2rem;
            color: #475569;
            text-decoration: none;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .nav-links a:hover {
            background-color: #f1f5f9;
            color: #1e40af;
        }

        /* Active Navigation Link (Highlighted State) */
        .nav-links a.active {
            background-color: #eff6ff !important;
            color: #2563eb !important;
            font-weight: 700 !important;
        }

        /* Pagination Styling */
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid #e2e8f0;
            font-size: 0.85rem;
            color: #64748b;
        }
        .pagination-buttons {
            display: flex;
            gap: 0.4rem;
        }
        .pagination-btn {
            padding: 0.35rem 0.75rem;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .pagination-btn:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }
        .pagination-btn.active {
            background: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
        }
        .pagination-btn.disabled {
            opacity: 0.5;
            pointer-events: none;
        }

        /* Dynamic item container styled for light theme background */
        .dynamic-item {
            display: grid;
            grid-template-columns: 2fr 1.5fr auto auto;
            gap: 0.75rem;
            align-items: center;
            margin-bottom: 0.75rem;
            background: #ffffff;
            padding: 0.625rem 0.75rem;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }

        /* Fixed "+ Add..." action buttons matching primary dark navy theme */
        .btn-add-item {
            background: #0f172a;
            color: #ffffff;
            border: 1px dashed #334155;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            margin-top: 0.5rem;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }
        .btn-add-item:hover {
            background: #1e293b;
            color: #ffffff;
            border-color: #0f172a;
        }

        /* Soft Indigo/Purple Edit Button */
        .btn-edit-item {
            background: #eef2ff;
            color: #4f46e5;
            border: 1px solid #c7d2fe;
            border-radius: 6px;
            padding: 0.45rem 0.85rem;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .btn-edit-item:hover {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4f46e5;
        }

        /* Soft Red Delete/Remove Button */
        .btn-remove-item {
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            border-radius: 6px;
            padding: 0.45rem 0.85rem;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .btn-remove-item:hover {
            background: #dc2626;
            color: #ffffff;
            border-color: #dc2626;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        /* Readonly inputs styled for clean dark text readability */
        .input-readonly {
            background: transparent !important;
            border-color: transparent !important;
            color: #0f172a !important;
            font-weight: 500;
            pointer-events: none;
        }

        /* Input text color for light theme */
        .dynamic-item .input-field {
            color: #0f172a;
        }

        /* Custom styling for Coaching Mode dropdown select */
        .select-field {
            width: 100%;
            padding: 0.75rem;
            background-color: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.95rem;
            outline: none;
        }

        .select-field option {
            background-color: #ffffff;
            color: #0f172a;
        }
    </style>
</head>
<body>
<header class="top-header">
    <div class="user-profile" id="userProfile">
        <button type="button" class="user-profile-button" onclick="toggleProfileDropdown()">
            <div class="user-avatar" style="display:flex;align-items:center;justify-content:center;font-weight:700;">
                <?php 
                    $displayName = $coachName ?? $coach['full_name'] ?? $coach['coach_name'] ?? 'Coach';
                    echo htmlspecialchars(strtoupper(substr($displayName, 0, 1))); 
                ?>
            </div>

            <span class="user-name">
                <?php echo htmlspecialchars($displayName); ?>
            </span>

            <span class="user-arrow">▼</span>
        </button>

        <div class="profile-dropdown" id="profileDropdown">
            <div class="dropdown-user">
                <div class="user-avatar" style="display:flex;align-items:center;justify-content:center;font-weight:700;">
                    <?php echo htmlspecialchars(strtoupper(substr($displayName, 0, 1))); ?>
                </div>

                <div class="dropdown-user-info">
                    <strong><?php echo htmlspecialchars($displayName); ?></strong>
                    <span><?php echo htmlspecialchars($coach['email'] ?? $_SESSION['user']['email'] ?? ''); ?></span>
                </div>
            </div>

            <a href="index.php?action=coach_profile">Profile</a>
            <a href="index.php?action=logout" class="dropdown-logout">Logout</a>
        </div>
    </div>
</header>

    <?php
        $activePage = 'dashboard';
        require __DIR__ . '/partials/coach_navbar.php';
    ?>
   
    <div class="container">
        <!-- Overview & Summary Metrics Header -->
        <div class="welcome-card">
            <div>
                <h1>Welcome, <?php echo htmlspecialchars($coach['coach_name'] ?? 'Coach'); ?></h1>
                <p>
                    <strong>Specialization:</strong> <?php echo htmlspecialchars($coach['specialization'] ?? 'N/A'); ?> 
                    <span style="margin: 0 0.5rem; opacity: 0.5;">|</span> 
                    <strong>Rate:</strong> <span style="color: #f5f5f5;">LKR <?php echo htmlspecialchars($coach['hourly_rate'] ?? '0.00'); ?>/hr</span>
                </p>
            </div>
        </div>

        <!-- Metric Cards Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Bookings</h3>
                <div class="number"><?php echo $metrics['total_sessions']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Pending Sessions</h3>
                <div class="number"><?php echo $metrics['pending_sessions']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Completed Sessions</h3>
                <div class="number"><?php echo $metrics['completed_sessions']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Average Rating</h3>
                <div class="number">
                    <?php echo number_format($metrics['avg_rating'], 1) . ' / 5.0'; ?>
                </div>
                <small style="font-size: 0.8rem; color: var(--text-muted); display: block; margin-top: 0.25rem;">
                    (<?php echo $metrics['rated_sessions_count']; ?> reviews)
                </small>
            </div>
        </div>

        <!-- Session List with Filters & Paging -->
        <div class="card" id="coaching-sessions">
            <div class="section-card" style="padding:0; border:none; margin-bottom: 1.5rem; background:transparent;">
                <h2>Coaching Sessions</h2>
            </div>
            
            <!-- Filter Pills Navigation -->
            <div style="display: flex; gap: 0.5rem; margin-bottom: 1.5rem; flex-wrap: wrap;">
                <a href="index.php?action=coach_dashboard&status=all&page=1#coaching-sessions" 
                   class="btn <?php echo ($statusFilter ?? 'all') === 'all' ? '' : 'btn-outline'; ?>" 
                   style="padding: 0.4rem 1rem; font-size: 0.85rem; border-radius: 20px;">All</a>
                <a href="index.php?action=coach_dashboard&status=scheduled&page=1#coaching-sessions" 
                   class="btn <?php echo ($statusFilter ?? '') === 'scheduled' ? '' : 'btn-outline'; ?>" 
                   style="padding: 0.4rem 1rem; font-size: 0.85rem; border-radius: 20px;">Scheduled</a>
                <a href="index.php?action=coach_dashboard&status=completed&page=1#coaching-sessions" 
                   class="btn <?php echo ($statusFilter ?? '') === 'completed' ? '' : 'btn-outline'; ?>" 
                   style="padding: 0.4rem 1rem; font-size: 0.85rem; border-radius: 20px;">Completed</a>
                <a href="index.php?action=coach_dashboard&status=cancelled&page=1#coaching-sessions" 
                   class="btn <?php echo ($statusFilter ?? '') === 'cancelled' ? '' : 'btn-outline'; ?>" 
                   style="padding: 0.4rem 1rem; font-size: 0.85rem; border-radius: 20px;">Cancelled</a>
            </div>

            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Client Name</th>
                            <th>Date & Time</th>
                            <th>Duration</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($paginatedSessions)): ?>
                            <?php foreach ($paginatedSessions as $index => $session): ?>
                                <?php
                                    $clientName = trim(($session['first_name'] ?? '') . ' ' . ($session['last_name'] ?? ''));
                                    if ($clientName === '') {
                                        $clientName = $session['client_email'] ?? $session['email'] ?? 'Job Seeker';
                                    }
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($clientName); ?></strong></td>
                                    <td style="color: var(--text-muted);"><?php echo htmlspecialchars($session['session_date']); ?></td>
                                    <td><?php echo htmlspecialchars($session['duration_minutes']); ?> mins</td>
                                    <td style="text-align: right;">
                                        <button type="button" class="btn btn-outline" onclick="toggleSessionDetails(<?php echo $index; ?>)" style="padding: 0.35rem 0.8rem; font-size: 0.8rem; font-weight: 600;">
                                            Manage ▼
                                        </button>
                                    </td>
                                </tr>
                                
                                <!-- Collapsible Detail Row for Status & Management -->
                                <tr id="session-details-<?php echo $index; ?>" style="display: none; background: #f8fafc; border-bottom: 2px solid #e2e8f0;">
                                    <td colspan="4" style="padding: 1.2rem;">
                                        <div style="display: flex; gap: 2rem; align-items: flex-start; flex-wrap: wrap;">
                                            
                                            <!-- Current Status Badge Display -->
                                            <div>
                                                <span style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 0.3rem;">Current Status</span>
                                                <?php 
                                                    $st = strtolower($session['status']);
                                                    $badgeClass = 'status-pending';
                                                    if ($st === 'completed') $badgeClass = 'status-approved';
                                                    if ($st === 'cancelled') $badgeClass = 'status-rejected';
                                                ?>
                                                <span class="status <?php echo $badgeClass; ?>" style="padding: 0.3rem 0.8rem; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">
                                                    <?php echo strtoupper($session['status']); ?>
                                                </span>
                                            </div>

                                            <!-- Management Form -->
                                            <form action="index.php?action=conduct_session" method="POST" style="flex-grow: 1; display: flex; flex-direction: column; gap: 0.75rem;">
                                                <input type="hidden" name="interaction_id" value="<?php echo $session['interaction_id']; ?>">
                                                <input type="hidden" name="filter_status" value="<?php echo htmlspecialchars($statusFilter ?? 'all'); ?>">

                                                <div style="display: grid; grid-template-columns: 1fr 200px; gap: 1rem;">
                                                    <div>
                                                        <label style="font-size: 0.75rem; font-weight: 700; color: #64748b; display: block; margin-bottom: 0.2rem;">Session Notes</label>
                                                        <textarea name="notes" rows="2" placeholder="Add session notes..." style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.85rem; box-sizing: border-box; resize: vertical;"><?php echo htmlspecialchars($session['notes'] ?? ''); ?></textarea>
                                                    </div>
                                                    <div>
                                                        <label style="font-size: 0.75rem; font-weight: 700; color: #64748b; display: block; margin-bottom: 0.2rem;">Change Status</label>
                                                        <select name="status" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; font-size: 0.85rem; margin-bottom: 0.5rem;">
                                                            <option value="scheduled" <?php if($session['status']=='scheduled') echo 'selected'; ?>>Scheduled</option>
                                                            <option value="completed" <?php if($session['status']=='completed') echo 'selected'; ?>>Completed</option>
                                                            <option value="cancelled" <?php if($session['status']=='cancelled') echo 'selected'; ?>>Cancelled</option>
                                                        </select>
                                                        <button type="submit" class="btn" style="width: 100%; padding: 0.45rem; font-size: 0.85rem; font-weight: 600;">Save Changes</button>
                                                    </div>
                                                </div>
                                            </form>

                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: var(--text-muted); padding: 2rem;">No sessions found for this status.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Control Bar -->
            <?php if ($totalSessionsCount > 0): ?>
                <div class="pagination-container">
                    <div>
                        Showing <strong><?php echo min($totalSessionsCount, $offset + 1); ?></strong> to <strong><?php echo min($totalSessionsCount, $offset + count($paginatedSessions)); ?></strong> of <strong><?php echo $totalSessionsCount; ?></strong> sessions
                    </div>
                    <div class="pagination-buttons">
                        <!-- Previous Page -->
                        <a href="index.php?action=coach_dashboard&status=<?php echo htmlspecialchars($statusFilter ?? 'all'); ?>&page=<?php echo max(1, $page - 1); ?>#coaching-sessions" 
                           class="pagination-btn <?php echo ($page <= 1) ? 'disabled' : ''; ?>">&laquo; Prev</a>

                        <!-- Page Number Links -->
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="index.php?action=coach_dashboard&status=<?php echo htmlspecialchars($statusFilter ?? 'all'); ?>&page=<?php echo $i; ?>#coaching-sessions" 
                               class="pagination-btn <?php echo ($i === $page) ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>

                        <!-- Next Page -->
                        <a href="index.php?action=coach_dashboard&status=<?php echo htmlspecialchars($statusFilter ?? 'all'); ?>&page=<?php echo min($totalPages, $page + 1); ?>#coaching-sessions" 
                           class="pagination-btn <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">Next &raquo;</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Client Reviews & Feedback -->
        <div class="card" id="reviews-feedback" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1.5rem; margin-top: 1.5rem;">
            <h3 style="margin-bottom: 1rem; font-size: 1.1rem; color: #1e293b;">Client Reviews & Feedback</h3>

            <?php if (!empty($feedback)): ?>
                <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                    <?php foreach ($feedback as $rev): ?>
                        <?php
                            $stars = isset($rev['rating']) ? max(0, min(5, (int)$rev['rating'])) : 0;
                            $comment = $rev['feedback'] ?? $rev['review'] ?? $rev['notes'] ?? '';
                            $clientLabel = $rev['client_email'] ?? $rev['full_name'] ?? trim(($rev['first_name'] ?? '') . ' ' . ($rev['last_name'] ?? ''));
                            if ($clientLabel === '') {
                                $clientLabel = 'Job Seeker';
                            }
                            $revDate = !empty($rev['session_date']) ? date('M d, Y', strtotime($rev['session_date'])) : '';
                        ?>
                        <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 1rem; background: #f8fafc;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.35rem; flex-wrap: wrap; gap: 0.5rem;">
                                <div>
                                    <strong style="color: #0f172a; font-size: 0.92rem;"><?php echo htmlspecialchars($clientLabel); ?></strong>
                                    <?php if ($revDate !== ''): ?>
                                        <span style="color: #64748b; font-size: 0.8rem; margin-left: 0.4rem;">• <?php echo htmlspecialchars($revDate); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div style="color: #f59e0b; font-size: 0.95rem; font-weight: 700;">
                                    <?php echo str_repeat('★', $stars) . str_repeat('☆', 5 - $stars); ?>
                                    <span style="color: #475569; font-size: 0.8rem; margin-left: 0.25rem;">(<?php echo $stars; ?>/5)</span>
                                </div>
                            </div>
                            <p style="margin: 0; color: #334155; font-size: 0.88rem; line-height: 1.45;">
                                <?php echo htmlspecialchars($comment !== '' ? $comment : 'No comment provided.'); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p style="color: #64748b; font-size: 0.9rem; margin: 0;">No client reviews or feedback submitted yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Toggle Profile Dropdown Menu
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Close Profile Dropdown when clicking outside
        window.addEventListener('click', function(e) {
            const userProfile = document.getElementById('userProfile');
            const dropdown = document.getElementById('profileDropdown');
            if (userProfile && dropdown && !userProfile.contains(e.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Toggle Expand/Collapse for Session Management Row
        function toggleSessionDetails(index) {
            const detailRow = document.getElementById('session-details-' + index);
            if (detailRow) {
                if (detailRow.style.display === 'none' || detailRow.style.display === '') {
                    detailRow.style.display = 'table-row';
                } else {
                    detailRow.style.display = 'none';
                }
            }
        }

        // Toggle Edit/Save Mode per Row
        function toggleEditRow(button) {
            const row = button.closest('.dynamic-item');
            const inputs = row.querySelectorAll('input');

            if (button.innerText === 'Edit') {
                inputs.forEach(input => {
                    input.removeAttribute('readonly');
                    input.classList.remove('input-readonly');
                });
                inputs[0].focus();
                button.innerText = 'Save';
            } else {
                let allValid = true;
                inputs.forEach(input => {
                    if (!input.checkValidity()) {
                        input.reportValidity();
                        allValid = false;
                    }
                });

                if (allValid) {
                    inputs.forEach(input => {
                        input.setAttribute('readonly', true);
                        input.classList.add('input-readonly');
                    });
                    button.innerText = 'Edit';
                }
            }
        }

        // Generic Remove Row Handler
        function removeRow(containerId, button) {
            const container = document.getElementById(containerId);
            if (container.children.length > 1) {
                button.closest('.dynamic-item').remove();
            } else {
                alert('You must keep at least one entry in this section.');
            }
        }

        // Add Qualification
        function addQualificationRow() {
            const container = document.getElementById('qualificationsContainer');
            const div = document.createElement('div');
            div.className = 'dynamic-item';
            div.innerHTML = `
                <input type="text" class="input-field" name="qualifications_title[]" placeholder="Degree/Diploma Title (e.g. B.Sc. in Business Administration)" required>
                <input type="text" class="input-field" name="qualifications_institute[]" placeholder="University / Institute" required>
                <button type="button" class="btn-edit-item" onclick="toggleEditRow(this)">Save</button>
                <button type="button" class="btn-remove-item" onclick="removeRow('qualificationsContainer', this)">Delete</button>
            `;
            container.appendChild(div);
            div.querySelector('input').focus();
        }

        // Add Certification
        function addCertificationRow() {
            const container = document.getElementById('certificationsContainer');
            const div = document.createElement('div');
            div.className = 'dynamic-item';
            div.innerHTML = `
                <input type="text" class="input-field" name="certifications_title[]" placeholder="Certification Name (e.g. Associate Certified Coach)" required>
                <input type="text" class="input-field" name="certifications_body[]" placeholder="Issuing Organization (e.g. ICF)" required>
                <button type="button" class="btn-edit-item" onclick="toggleEditRow(this)">Save</button>
                <button type="button" class="btn-remove-item" onclick="removeRow('certificationsContainer', this)">Delete</button>
            `;
            container.appendChild(div);
            div.querySelector('input').focus();
        }

        // Add Skill
        function addSkillRow() {
            const container = document.getElementById('skillsContainer');
            const div = document.createElement('div');
            div.className = 'dynamic-item';
            div.innerHTML = `
                <input type="text" class="input-field" name="skills_name[]" placeholder="Skill Name (e.g. Interview Preparation)" required>
                <input type="number" class="input-field" name="skills_exp[]" placeholder="Years Exp" value="1" min="1" max="50" required>
                <button type="button" class="btn-edit-item" onclick="toggleEditRow(this)">Save</button>
                <button type="button" class="btn-remove-item" onclick="removeRow('skillsContainer', this)">Delete</button>
            `;
            container.appendChild(div);
            div.querySelector('input').focus();
        }
    </script>
</body>
</html>