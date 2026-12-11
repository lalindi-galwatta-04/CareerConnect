<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activePage = 'coaches';
require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';

// Pull flash messages if set by controller
$bookingError   = $_SESSION['booking_error'] ?? '';
$bookingSuccess = $_SESSION['booking_success'] ?? '';
unset($_SESSION['booking_error'], $_SESSION['booking_success']);

// Data is prepared by CoachController::listCoachesForSeeker().
$coaches      = $coaches ?? [];
$slotsByCoach = $slotsByCoach ?? [];
$myBookings   = $myBookings ?? [];

// Resolve DB connection once for fallbacks if needed
$db = null;
try {
    $dbPath = __DIR__ . '/../config/Database.php';
    if (!file_exists($dbPath)) {
        $dbPath = __DIR__ . '/../../config/Database.php';
    }
    if (file_exists($dbPath)) {
        require_once $dbPath;
        $database = new Database();
        $db = $database->getConnection();
    }
} catch (Exception $e) {
    error_log("browse_coaches.php database connection error: " . $e->getMessage());
}

// Fallback: load unbooked slots directly from coach_availability if not already passed
if (empty($slotsByCoach) && $db) {
    try {
        $slotSql = "SELECT slot_id, user_id, slot_date, start_time, end_time, is_booked, created_at
                    FROM coach_availability
                    WHERE is_booked = 0
                    ORDER BY slot_date ASC, start_time ASC, slot_id ASC";
        $slotStmt = $db->query($slotSql);
        if ($slotStmt) {
            foreach ($slotStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $uid = (int)$row['user_id'];
                $slotsByCoach[$uid][] = $row;
            }
        }
    } catch (Exception $e) {
        error_log("browse_coaches.php coach_availability fallback error: " . $e->getMessage());
    }
}

// Fallback: load booked coaching sessions directly from coach_interaction if not already passed
if (empty($myBookings) && $db && !empty($_SESSION['user_id'])) {
    try {
        $seekerId = (int)$_SESSION['user_id'];
        $hasFeedbackCol = false;
        $colStmt = $db->query("SHOW COLUMNS FROM coach_interaction LIKE 'feedback'");
        if ($colStmt && $colStmt->fetch(PDO::FETCH_ASSOC)) {
            $hasFeedbackCol = true;
        }

        $reviewExpr = $hasFeedbackCol
            ? "COALESCE(NULLIF(ci.feedback, ''), CASE WHEN ci.rating IS NOT NULL THEN ci.notes END)"
            : "CASE WHEN ci.rating IS NOT NULL THEN ci.notes END";

        $bookingSql = "SELECT ci.interaction_id,
                              ci.job_seeker_id,
                              ci.coach_id,
                              ci.session_date,
                              ci.duration_minutes,
                              ci.notes,
                              ci.rating,
                              {$reviewExpr} AS review_text,
                              ci.status,
                              COALESCE(NULLIF(cc.full_name, ''), cc.coach_name, u.email, 'Career Coach') AS coach_name,
                              COALESCE(NULLIF(cc.specialization, ''), 'Career Guidance') AS specialization
                       FROM coach_interaction ci
                       LEFT JOIN career_coach cc ON cc.user_id = ci.coach_id
                       LEFT JOIN user u ON u.user_id = ci.coach_id
                       WHERE ci.job_seeker_id = :seeker_id
                       ORDER BY ci.session_date DESC, ci.interaction_id DESC";
        $bookingStmt = $db->prepare($bookingSql);
        $bookingStmt->execute([':seeker_id' => $seekerId]);
        $myBookings = $bookingStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("browse_coaches.php coach_interaction fallback error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Find a Career Coach - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=2.0">
    <style>
        .coach-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-top: 1.25rem;
            align-items: stretch;
        }
        .coach-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            padding: 1.65rem;
            border-radius: 12px;
            display: grid;
            grid-template-rows: auto auto auto auto 1fr auto;
            row-gap: 0.75rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .coach-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        }
        .coach-name {
            margin: 0;
            font-size: 1.18rem;
            line-height: 1.35;
            color: #0f172a;
            font-weight: 700;
        }
        .coach-spec-row {
            display: flex;
            align-items: flex-start;
            min-height: 34px;
        }
        .coach-spec-badge {
            display: inline-block;
            background-color: rgba(2, 86, 208, 0.09);
            color: #0256d0;
            border: 1px solid rgba(2, 86, 208, 0.2);
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.28rem 0.65rem;
            border-radius: 6px;
            line-height: 1.35;
        }
        .coach-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            padding: 0.65rem 0;
            border-top: 1px solid #f1f5f9;
            border-bottom: 1px solid #f1f5f9;
            font-size: 0.88rem;
        }
        .price-tag {
            font-size: 0.92rem;
            font-weight: 700;
            color: #198754;
            background-color: rgba(25, 135, 84, 0.1);
            border: 1px solid rgba(25, 135, 84, 0.22);
            padding: 0.22rem 0.6rem;
            border-radius: 6px;
        }
        .coach-rating {
            color: #475569;
            font-size: 0.84rem;
            font-weight: 600;
        }
        .coach-details-block {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }
        .coach-mode {
            color: #475569;
            font-size: 0.85rem;
            font-weight: 600;
            margin: 0;
        }
        .slot-status-available {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            color: #0284c7;
            font-size: 0.84rem;
            font-weight: 600;
            margin: 0;
        }
        .slot-status-empty {
            color: #64748b;
            font-size: 0.82rem;
            font-style: italic;
            margin: 0;
        }
        .coach-bio {
            color: #334155;
            font-size: 0.88rem;
            line-height: 1.5;
            margin: 0;
            align-self: start;
        }
        .coach-card-footer {
            margin-top: 0.35rem;
        }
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
    </style>
</head>
<body>

<div class="container">
    <div class="welcome-card">
        <div>
            <h1>Find & Book a Career Coach</h1>
            <p>Connect with experienced mentors to accelerate your career growth.</p>
        </div>
    </div>

    <?php if (!empty($bookingSuccess)): ?>
        <div class="alert-success"><?= htmlspecialchars($bookingSuccess) ?></div>
    <?php endif; ?>

    <?php if (!empty($bookingError)): ?>
        <div class="alert-error"><?= htmlspecialchars($bookingError) ?></div>
    <?php endif; ?>

    <!-- Section Card 1: Available Coaches -->
    <div class="section-card">
        <h2>Available Coaches (<?= count($coaches) ?>)</h2>

        <?php if (empty($coaches)): ?>
            <p style="color: #64748b; margin-top: 1rem;">No approved career coaches are available right now. Please check back later.</p>
        <?php else: ?>
            <div class="coach-grid">
                <?php foreach ($coaches as $coach): ?>
                    <?php
                        $full_name        = !empty($coach['full_name']) ? $coach['full_name'] : (!empty($coach['coach_name']) ? $coach['coach_name'] : 'Career Coach');
                        $avgCoachRating   = isset($coach['avg_rating']) && $coach['avg_rating'] !== null ? (float)$coach['avg_rating'] : 0;
                        $coachReviewCount = (int)($coach['review_count'] ?? 0);
                        $expertise        = isset($coach['specialization']) ? $coach['specialization'] : (isset($coach['expertise']) ? $coach['expertise'] : (isset($coach['title']) ? $coach['title'] : 'Career Guidance'));
                        $rateValue        = isset($coach['hourly_rate']) ? $coach['hourly_rate'] : (isset($coach['rate']) ? $coach['rate'] : '1500');
                        $cleanedRate      = trim(str_replace(array('Rs.', ' ', '/hr'), '', (string)$rateValue));
                        $rate             = is_numeric($cleanedRate) ? 'Rs. ' . number_format((float)$cleanedRate, 2) . ' / hr' : $rateValue;
                        $bio              = isset($coach['bio']) ? $coach['bio'] : (isset($coach['description']) ? $coach['description'] : 'Dedicated professional ready to help you navigate your career path.');
                        $coaching_mode    = isset($coach['coaching_mode']) ? $coach['coaching_mode'] : (isset($coach['experience']) ? $coach['experience'] : 'Online & Offline Sessions');
                        $coachId          = isset($coach['user_id']) ? (int)$coach['user_id'] : (isset($coach['coach_id']) ? (int)$coach['coach_id'] : 0);

                        $availableSlots   = $slotsByCoach[$coachId] ?? array();
                        $openSlots        = array_filter($availableSlots, function ($slot) {
                            return !isset($slot['is_booked']) || (int)$slot['is_booked'] === 0;
                        });
                        $openSlotCount    = count($openSlots);
                    ?>
                    <div id="coach-<?= $coachId ?>" class="coach-card">
                        <h3 class="coach-name"><?= htmlspecialchars($full_name) ?></h3>

                        <div class="coach-spec-row">
                            <span class="coach-spec-badge"><?= htmlspecialchars($expertise) ?></span>
                        </div>

                        <div class="coach-meta">
                            <span class="price-tag"><?= htmlspecialchars($rate) ?></span>
                            <span class="coach-rating">
                                <?php if ($coachReviewCount > 0): ?>
                                    <span style="color: #f59e0b;">★</span> <?= number_format($avgCoachRating, 1) ?> / 5 (<?= $coachReviewCount ?> review<?= $coachReviewCount === 1 ? '' : 's' ?>)
                                <?php else: ?>
                                    No reviews yet
                                <?php endif; ?>
                            </span>
                        </div>

                        <div class="coach-details-block">
                            <p class="coach-mode">💼 Mode: <?= htmlspecialchars($coaching_mode) ?></p>

                            <?php if ($openSlotCount > 0): ?>
                                <p class="slot-status-available">
                                    ⏰ <?= $openSlotCount ?> open slot<?= $openSlotCount === 1 ? '' : 's' ?> available
                                </p>
                            <?php else: ?>
                                <p class="slot-status-empty">⏰ No open slots published yet</p>
                            <?php endif; ?>
                        </div>

                        <p class="coach-bio"><?= htmlspecialchars($bio) ?></p>

                        <div class="coach-card-footer">
                            <a href="index.php?action=book_coach&coach_id=<?= $coachId ?>"
                               class="btn"
                               style="display: block; text-align: center; text-decoration: none; padding: 0.65rem 1rem; width: 100%; box-sizing: border-box;">
                                📅 Book Session
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Job Seeker's Booked Sessions & Rating / Review Form -->
    <div class="section-card" id="my-sessions">
        <h3>My Booked Coaching Sessions & Reviews</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Coach</th>
                    <th>Specialization</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th>Rate & Review</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($myBookings)): ?>
                    <?php foreach ($myBookings as $b): ?>
                        <?php
                            $bRating = isset($b['rating']) ? (int)$b['rating'] : 0;
                            $bReview = (string)($b['review_text'] ?? '');
                            $bStatus = strtolower($b['status'] ?? 'scheduled');
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($b['coach_name']); ?></td>
                            <td><?php echo htmlspecialchars($b['specialization']); ?></td>
                            <td><?php echo htmlspecialchars(date('M d, Y g:i A', strtotime($b['session_date']))); ?></td>
                            <td><strong><?php echo htmlspecialchars(ucfirst($bStatus)); ?></strong></td>
                            <td>
                                <?php if ($bRating > 0): ?>
                                    <div>
                                        <span style="color: #ffc107; font-size: 1rem;">
                                            <?php echo str_repeat('★', $bRating) . str_repeat('☆', max(0, 5 - $bRating)); ?>
                                        </span>
                                        <span style="font-size: 0.8rem; color: #475569;">(<?php echo $bRating; ?>/5)</span>
                                        <?php if ($bReview !== ''): ?>
                                            <div style="font-size: 0.82rem; color: #334155; margin-top: 0.2rem;">
                                                “<?php echo htmlspecialchars($bReview); ?>”
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($bStatus === 'completed'): ?>
                                    <form action="index.php?action=submit_feedback" method="POST" style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
                                        <input type="hidden" name="interaction_id" value="<?php echo (int)$b['interaction_id']; ?>">
                                        <input type="hidden" name="redirect_to" value="browse_coaches">
                                        <select name="rating" required style="width: 78px; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 4px;">
                                            <option value="5">5 ★</option>
                                            <option value="4">4 ★</option>
                                            <option value="3">3 ★</option>
                                            <option value="2">2 ★</option>
                                            <option value="1">1 ★</option>
                                        </select>
                                        <input type="text" name="review" minlength="5" maxlength="1000" placeholder="Write your review for the coach..." required style="padding: 0.3rem 0.55rem; border: 1px solid #cbd5e1; border-radius: 4px; min-width: 190px;">
                                        <button type="submit" class="btn" style="padding: 0.32rem 0.75rem; font-size: 12px;">Submit Review</button>
                                    </form>
                                <?php elseif ($bStatus === 'cancelled'): ?>
                                    <span style="color: #94a3b8;">Session cancelled</span>
                                <?php else: ?>
                                    <span style="color: #64748b; font-size: 0.82rem;">You can review after the coach marks this session completed.</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center; color: #777;">You have no active or past session bookings.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>