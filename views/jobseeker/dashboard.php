<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Dashboard - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=2.0">
    <style>
        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border: 1px solid #bbf7d0;
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .session-status-badge {
            display: inline-block;
            padding: 0.22rem 0.6rem;
            border-radius: 12px;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .st-scheduled { background: #eff6ff; color: #1d4ed8; }
        .st-completed { background: #dcfce7; color: #15803d; }
        .st-cancelled { background: #fee2e2; color: #b91c1c; }
    </style>
</head>
<body>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$bookingError   = $_SESSION['booking_error'] ?? '';
$bookingSuccess = $_SESSION['booking_success'] ?? '';
unset($_SESSION['booking_error'], $_SESSION['booking_success']);

require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';
?>

<div class="container">
    <!-- Welcome Header Card -->
    <div class="welcome-card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1>Welcome, <?= htmlspecialchars(isset($profile['first_name']) && $profile['first_name'] !== '' ? $profile['first_name'] : 'Job Seeker', ENT_QUOTES, 'UTF-8') ?>!</h1>
            <p>Track your applications, coaching sessions, profile health, and career activities.</p>
        </div>
        <div>
            <a href="index.php?action=browse_coaches" class="btn" style="text-decoration: none;">+ Book Coaching Session</a>
        </div>
    </div>

    <?php if (!empty($bookingSuccess)): ?>
        <div class="alert-success"><?= htmlspecialchars($bookingSuccess, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if (!empty($bookingError)): ?>
        <div class="alert-error"><?= htmlspecialchars($bookingError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php
        $applications = isset($applications) && is_array($applications) ? $applications : array();
        $seekerSessions = array();
        $conn = null;

        if (!empty($_SESSION['user_id'])) {
            $userId = (int)$_SESSION['user_id'];
            try {
                if (class_exists('Database')) {
                    $dbInit = new Database();
                    $conn   = $dbInit->getConnection();
                }

                // Fallback DB query for real applications scoped to the logged-in user only
                if ($conn && empty($applications)) {
                    $appStmt = $conn->prepare("
                        SELECT ja.application_id,
                               COALESCE(j.title, 'Job Position') AS title,
                               COALESCE(e.company_name, 'Company') AS company_name,
                               COALESCE(ja.status, 'Pending') AS status,
                               ja.applied_date
                        FROM job_application ja
                        LEFT JOIN job j ON ja.job_id = j.job_id
                        LEFT JOIN employer e ON j.employer_id = e.user_id
                        WHERE ja.job_seeker_id = ?
                        ORDER BY ja.applied_date DESC, ja.application_id DESC
                    ");
                    $appStmt->execute(array($userId));
                    $applications = $appStmt->fetchAll(PDO::FETCH_ASSOC);
                }

                // Load real booked coaching sessions for the logged-in job seeker
                if ($conn) {
                    $colStmt = $conn->query("SHOW COLUMNS FROM coach_interaction");
                    $ciCols  = array_column($colStmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

                    $selectParts = array(
                        "ci.interaction_id",
                        "ci.coach_id",
                        "ci.session_date",
                        "ci.duration_minutes",
                        "ci.status",
                        "COALESCE(NULLIF(cp.full_name, ''), cp.coach_name, u.email, 'Career Coach') AS coach_name",
                        "COALESCE(cp.specialization, 'Career Guidance') AS specialization"
                    );
                    $selectParts[] = in_array('rating', $ciCols, true) ? "ci.rating" : "NULL AS rating";

                    if (in_array('feedback', $ciCols, true) && in_array('notes', $ciCols, true)) {
                        $selectParts[] = "COALESCE(NULLIF(ci.feedback, ''), CASE WHEN ci.rating IS NOT NULL THEN ci.notes END) AS review_text";
                    } elseif (in_array('feedback', $ciCols, true)) {
                        $selectParts[] = "ci.feedback AS review_text";
                    } elseif (in_array('review', $ciCols, true)) {
                        $selectParts[] = "ci.review AS review_text";
                    } elseif (in_array('notes', $ciCols, true)) {
                        $selectParts[] = "ci.notes AS review_text";
                    } else {
                        $selectParts[] = "'' AS review_text";
                    }

                    $sStmt = $conn->prepare("
                        SELECT " . implode(", ", $selectParts) . "
                        FROM coach_interaction ci
                        LEFT JOIN career_coach cp ON ci.coach_id = cp.user_id
                        LEFT JOIN user u ON ci.coach_id = u.user_id
                        WHERE ci.job_seeker_id = ?
                        ORDER BY ci.session_date DESC, ci.interaction_id DESC
                    ");
                    $sStmt->execute(array($userId));
                    $seekerSessions = $sStmt->fetchAll(PDO::FETCH_ASSOC);
                }
            } catch (Exception $e) {
                error_log("dashboard.php DB error: " . $e->getMessage());
                $seekerSessions = array();
            }
        } else {
            $applications = array();
        }

        // Analytics & Stats Grid (real user data only)
        $totalApps = count($applications);
        $pendingApps = 0;
        $acceptedApps = 0;

        foreach ($applications as $app) {
            $status = strtolower(isset($app['status']) ? $app['status'] : '');
            if ($status === 'pending') $pendingApps++;
            if ($status === 'accepted' || $status === 'approved') $acceptedApps++;
        }

        // Calculate profile completeness
        $completeness = 0;
        if (!empty($profile['first_name'])) $completeness += 20;
        if (!empty($profile['last_name'])) $completeness += 20;
        if (!empty($profile['phone_number'])) $completeness += 20;
        if (!empty($profile['education_level'])) $completeness += 20;
        if (!empty($profile['skills'])) $completeness += 20;
    ?>

    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Applications</h3>
            <div class="number"><?= $totalApps ?></div>
        </div>
        <div class="stat-card stat-success">
            <h3>Profile Completeness</h3>
            <div class="number"><?= $completeness ?>%</div>
        </div>
        <div class="stat-card">
            <h3>Pending Review</h3>
            <div class="number"><?= $pendingApps ?></div>
        </div>
        <div class="stat-card stat-success">
            <h3>Shortlisted</h3>
            <div class="number"><?= $acceptedApps ?></div>
        </div>
    </div>

    <!-- Booked Coaching Sessions, Coach Status Updates & Review Form -->
    <div class="section-card" id="my-coaching-sessions" style="margin-bottom: 1.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
            <h2>My Booked Coaching Sessions</h2>
            <a href="index.php?action=browse_coaches" class="btn" style="font-size: 0.85rem; padding: 0.45rem 1rem; text-decoration: none;">Find &amp; Book More</a>
        </div>

        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Coach</th>
                        <th>Specialization</th>
                        <th>Date &amp; Time</th>
                        <th>Duration</th>
                        <th>Status</th>
                        <th>Rate &amp; Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($seekerSessions)): ?>
                        <?php foreach ($seekerSessions as $sess): ?>
                            <?php
                                $st = strtolower(isset($sess['status']) ? $sess['status'] : 'scheduled');
                                $badgeClass = 'st-scheduled';
                                if ($st === 'completed') $badgeClass = 'st-completed';
                                if ($st === 'cancelled') $badgeClass = 'st-cancelled';

                                $existingRating = isset($sess['rating']) ? (int)$sess['rating'] : 0;
                                $existingReview = isset($sess['review_text']) ? $sess['review_text'] : '';
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars(isset($sess['coach_name']) ? $sess['coach_name'] : 'Career Coach', ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><?= htmlspecialchars(isset($sess['specialization']) ? $sess['specialization'] : 'Career Guidance', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(isset($sess['session_date']) ? $sess['session_date'] : '', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(isset($sess['duration_minutes']) ? $sess['duration_minutes'] : 60, ENT_QUOTES, 'UTF-8') ?> mins</td>
                                <td>
                                    <span class="session-status-badge <?= $badgeClass ?>">
                                        <?= htmlspecialchars(ucfirst($st), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($existingRating > 0): ?>
                                        <div>
                                            <span style="color: #f59e0b; font-size: 1rem;">
                                                <?= str_repeat('★', $existingRating) . str_repeat('☆', max(0, 5 - $existingRating)) ?>
                                            </span>
                                            <span style="font-size: 0.8rem; color: #475569;">(<?= $existingRating ?>/5)</span>
                                            <?php if ($existingReview !== ''): ?>
                                                <div style="font-size: 0.82rem; color: #334155; margin-top: 0.2rem;">
                                                    “<?= htmlspecialchars($existingReview, ENT_QUOTES, 'UTF-8') ?>”
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif ($st === 'completed'): ?>
                                        <form action="index.php?action=submit_feedback" method="POST" style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                                            <input type="hidden" name="interaction_id" value="<?= (int)$sess['interaction_id'] ?>">
                                            <input type="hidden" name="redirect_to" value="jobseeker_dashboard">
                                            <select name="rating" required style="width: 78px; padding: 0.32rem; border: 1px solid #cbd5e1; border-radius: 6px;">
                                                <option value="5">5 ★</option>
                                                <option value="4">4 ★</option>
                                                <option value="3">3 ★</option>
                                                <option value="2">2 ★</option>
                                                <option value="1">1 ★</option>
                                            </select>
                                            <input type="text" name="review" minlength="5" maxlength="1000" placeholder="Write a review for your coach..." required style="padding: 0.32rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 6px; min-width: 190px;">
                                            <button type="submit" class="btn" style="padding: 0.35rem 0.8rem; font-size: 0.8rem;">Submit Review</button>
                                        </form>
                                    <?php elseif ($st === 'cancelled'): ?>
                                        <span style="color: #94a3b8; font-size: 0.82rem;">Session cancelled</span>
                                    <?php else: ?>
                                        <span style="color: #64748b; font-size: 0.82rem;">Review opens after the coach marks it completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 1.5rem;">
                                No coaching sessions booked yet. <a href="index.php?action=browse_coaches">Browse coaches</a> to book a slot.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Job Applications Section -->
    <div class="section-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
            <h2>Recent Job Applications</h2>

            <!-- Real-time Job Title Filter Input -->
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <input
                    type="text"
                    id="appliedJobFilter"
                    placeholder="Filter applied jobs by title..."
                    onkeyup="filterAppliedJobs()"
                    style="
                        width: 300px;
                        height: 46px;
                        padding: 0 1rem;
                        border: 1.5px solid #d6deea;
                        border-radius: 10px;
                        background: #ffffff;
                        color: #334155;
                        font-size: 0.95rem;
                        outline: none;
                        box-sizing: border-box;
                    "
                >

                <button
                    type="button"
                    class="btn"
                    onclick="filterAppliedJobs()"
                    style="
                        height: 46px;
                        padding: 0 1.5rem;
                        margin: 0;
                        white-space: nowrap;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                    "
                >
                    Search
                </button>
            </div>
        </div>

        <?php if (empty($applications)): ?>
            <p style="color: var(--text-muted);">No applications submitted yet. <a href="index.php?action=job_search" style="color: #a855f7;">Browse open positions</a> to apply!</p>
        <?php else: ?>
            <table class="table" id="appliedJobsTable">
                <thead>
                    <tr>
                        <th>Job Title</th>
                        <th>Company</th>
                        <th>Status</th>
                        <th>Applied Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                    <?php
                        $statusClass = 'status-pending';
                        $statusLower = strtolower(isset($app['status']) ? $app['status'] : '');
                        if ($statusLower === 'accepted' || $statusLower === 'approved') {
                            $statusClass = 'status-approved';
                        } elseif ($statusLower === 'rejected') {
                            $statusClass = 'status-rejected';
                        } elseif ($statusLower === 'applied') {
                            $statusClass = 'status-applied';
                        }
                    ?>
                    <tr>
                        <td class="job-title-cell"><strong><?= htmlspecialchars(isset($app['title']) ? $app['title'] : '', ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars(isset($app['company_name']) ? $app['company_name'] : 'N/A', ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="status <?= $statusClass ?>"><?= htmlspecialchars(isset($app['status']) ? $app['status'] : 'Pending', ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td><?= htmlspecialchars(isset($app['applied_date']) ? $app['applied_date'] : 'N/A', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p id="noMatchesText" style="display: none; color: var(--text-muted); margin-top: 1rem;">
                No applied jobs found matching that title.
            </p>

            <?php if (count($applications) > 5): ?>
                <br>
                <a href="index.php?action=my_applications" class="btn" style="font-size: 0.85rem; padding: 0.5rem 1rem;">View All Applications &rarr;</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Filter Script -->
    <script>
    function filterAppliedJobs() {
        const filterValue = document.getElementById('appliedJobFilter').value.toLowerCase();
        const table = document.getElementById('appliedJobsTable');
        if (!table) return;

        const rows = table.getElementsByTagName('tr');
        let matchesCount = 0;

        for (let i = 1; i < rows.length; i++) {
            const titleCell = rows[i].getElementsByClassName('job-title-cell')[0];
            if (titleCell) {
                const titleText = titleCell.textContent || titleCell.innerText;
                if (titleText.toLowerCase().includes(filterValue)) {
                    rows[i].style.display = '';
                    matchesCount++;
                } else {
                    rows[i].style.display = 'none';
                }
            }
        }

        const noMatchesMsg = document.getElementById('noMatchesText');
        if (noMatchesMsg) {
            noMatchesMsg.style.display = matchesCount === 0 ? 'block' : 'none';
        }
    }
    </script>
</div>
</body>
</html>
