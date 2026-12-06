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

$selectedCoachId = isset($_GET['coach_id']) ? (int)$_GET['coach_id'] : 0;

// Data is prepared by CoachController::listCoachesForSeeker().
// Only real, approved coaches and real bookings are shown so every
// "Book" and "Review" action maps to an existing record.
$coaches      = $coaches ?? [];
$slotsByCoach = $slotsByCoach ?? [];
$myBookings   = $myBookings ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Find a Career Coach - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css">
    <style>
        .coach-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .coach-card {
            background: #fff;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.08);
            border-top: 4px solid #0d6efd;
        }
        .coach-card h4 { margin-bottom: 0.5rem; font-size: 1.2rem; }
        .price-tag {
            font-size: 1.1rem;
            font-weight: bold;
            color: #198754;
            margin: 0.5rem 0;
        }
        .booking-panel {
            margin-top: 0.85rem;
            padding-top: 0.85rem;
            border-top: 1px dashed #cbd5e1;
            background: #f8fafc;
            padding: 0.85rem;
            border-radius: 8px;
        }
        .slot-radio-item {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.4rem 0.6rem;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            margin-bottom: 0.4rem;
            font-size: 0.78rem;
            cursor: pointer;
        }
        .slot-radio-item:hover {
            border-color: #0284c7;
            background: #f0f9ff;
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
        <h2>Available Coaches</h2>

        <?php if (empty($coaches)): ?>
            <p style="color: #64748b; margin-top: 1rem;">No approved career coaches are available right now. Please check back later.</p>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-top: 1.25rem;">
            <?php foreach ($coaches as $coach): ?>
                <?php
                    $full_name     = !empty($coach['full_name']) ? $coach['full_name'] : (!empty($coach['coach_name']) ? $coach['coach_name'] : 'Career Coach');
                    $avgCoachRating = isset($coach['avg_rating']) && $coach['avg_rating'] !== null ? (float)$coach['avg_rating'] : 0;
                    $coachReviewCount = (int)($coach['review_count'] ?? 0);
                    $expertise     = isset($coach['specialization']) ? $coach['specialization'] : (isset($coach['expertise']) ? $coach['expertise'] : (isset($coach['title']) ? $coach['title'] : 'Career Guidance'));
                    $rateValue     = isset($coach['hourly_rate']) ? $coach['hourly_rate'] : (isset($coach['rate']) ? $coach['rate'] : '1500');
                    $rate          = is_numeric(str_replace(array('Rs.', ' ', '/hr'), '', $rateValue)) ? 'Rs. ' . trim(str_replace(array('Rs.', ' ', '/hr'), '', $rateValue)) . ' / hr' : $rateValue;
                    $bio           = isset($coach['bio']) ? $coach['bio'] : (isset($coach['description']) ? $coach['description'] : 'Dedicated professional ready to help you navigate your career path.');
                    $coaching_mode = isset($coach['coaching_mode']) ? $coach['coaching_mode'] : (isset($coach['experience']) ? $coach['experience'] : 'Online & Offline Sessions');
                    $coachId       = isset($coach['user_id']) ? (int)$coach['user_id'] : (isset($coach['coach_id']) ? (int)$coach['coach_id'] : 0);

                    // Only future, unbooked slots (prepared by the controller)
                    $availableSlots = $slotsByCoach[$coachId] ?? array();

                    $fallbackTime = 'No open slots published yet';
                    $isOpenPanel  = ($selectedCoachId === $coachId);
                ?>
                <div id="coach-<?= $coachId ?>" style="background-color: #ffffff; border: 1px solid var(--card-border, #e2e8f0); padding: 1.5rem; border-radius: 12px; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 2px 4px rgba(0,0,0,0.04);">
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                            <h3 style="margin: 0; font-size: 1.15rem; color: #0f172a; font-weight: 700;"><?= htmlspecialchars($full_name) ?></h3>
                            <span style="background-color: rgba(25, 135, 84, 0.1); color: #198754; border: 1px solid rgba(25, 135, 84, 0.2); font-size: 0.78rem; font-weight: bold; padding: 0.25rem 0.55rem; border-radius: 6px; white-space: nowrap;"><?= htmlspecialchars($rate) ?></span>
                        </div>

                        <p style="color: #0256d0; font-weight: 600; font-size: 0.88rem; margin: 0.2rem 0;"><?= htmlspecialchars($expertise) ?></p>
                        <p style="color: #64748b; font-size: 0.8rem; margin-bottom: 0.4rem;">💼 Mode: <?= htmlspecialchars($coaching_mode) ?></p>
                        <p style="color: #64748b; font-size: 0.8rem; margin-bottom: 0.4rem;">
                            <?php if ($coachReviewCount > 0): ?>
                                <span style="color: #f59e0b;">★</span> <?= number_format($avgCoachRating, 1) ?> / 5 (<?= $coachReviewCount ?> review<?= $coachReviewCount === 1 ? '' : 's' ?>)
                            <?php else: ?>
                                No reviews yet
                            <?php endif; ?>
                        </p>

                        <div style="margin-bottom: 0.75rem;">
                            <p style="color: #0284c7; font-size: 0.82rem; font-weight: 600; margin-bottom: 0.25rem;">⏰ Available Slots:</p>
                            <?php if (!empty($availableSlots)): ?>
                                <div style="display: flex; flex-wrap: wrap; gap: 4px; max-height: 85px; overflow-y: auto;">
                                    <?php foreach ($availableSlots as $slot): ?>
                                        <?php if (!isset($slot['is_booked']) || (int)$slot['is_booked'] === 0): ?>
                                            <?php
                                                $formattedDate = !empty($slot['slot_date']) ? date('M d, Y', strtotime($slot['slot_date'])) : '';
                                                $startTime     = !empty($slot['start_time']) ? date('g:i A', strtotime($slot['start_time'])) : '';
                                                $endTime       = !empty($slot['end_time']) ? date('g:i A', strtotime($slot['end_time'])) : '';
                                            ?>
                                            <span style="background: rgba(2, 132, 199, 0.1); color: #0284c7; font-size: 0.72rem; padding: 3px 6px; border-radius: 4px; border: 1px solid rgba(2, 132, 199, 0.2);">
                                                📅 <?= htmlspecialchars($formattedDate) ?> (<?= htmlspecialchars($startTime) ?> - <?= htmlspecialchars($endTime) ?>)
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p style="color: #64748b; font-size: 0.8rem; font-style: italic; margin: 0;">
                                    <?= htmlspecialchars($fallbackTime) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <p style="color: #334155; font-size: 0.85rem; line-height: 1.4; margin-bottom: 1rem;"><?= htmlspecialchars($bio) ?></p>
                    </div>

                    <div>
                        <button type="button"
                                class="btn"
                                onclick="toggleBookingPanel(<?= $coachId ?>)"
                                style="display: block; text-align: center; padding: 0.6rem 1rem; width: 100%; box-sizing: border-box;">
                            📅 Book Session
                        </button>

                        <div id="booking-panel-<?= $coachId ?>" class="booking-panel" style="display: <?= $isOpenPanel ? 'block' : 'none' ?>;">
                            <?php if (!empty($availableSlots) && !empty($availableSlots[0]['slot_id'])): ?>
                                <form action="index.php?action=book_session" method="POST">
                                    <input type="hidden" name="coach_id" value="<?= $coachId ?>">

                                    <p style="font-size: 0.78rem; font-weight: 700; color: #0f172a; margin: 0 0 0.4rem 0;">Choose a Slot:</p>
                                    <?php foreach ($availableSlots as $sIdx => $slot): ?>
                                        <?php if (!isset($slot['is_booked']) || (int)$slot['is_booked'] === 0): ?>
                                            <?php
                                                $slotId        = (int)$slot['slot_id'];
                                                $formattedDate = !empty($slot['slot_date']) ? date('M d, Y', strtotime($slot['slot_date'])) : '';
                                                $startTime     = !empty($slot['start_time']) ? date('g:i A', strtotime($slot['start_time'])) : '';
                                                $endTime       = !empty($slot['end_time']) ? date('g:i A', strtotime($slot['end_time'])) : '';
                                            ?>
                                            <label class="slot-radio-item">
                                                <input type="radio" name="slot_id" value="<?= $slotId ?>" <?= $sIdx === 0 ? 'required' : '' ?>>
                                                <span><strong><?= htmlspecialchars($formattedDate) ?></strong> • <?= htmlspecialchars($startTime) ?> - <?= htmlspecialchars($endTime) ?></span>
                                            </label>
                                        <?php endif; ?>
                                    <?php endforeach; ?>

                                    <div style="margin-top: 0.5rem; margin-bottom: 0.6rem;">
                                        <input type="text"
                                               name="notes"
                                               maxlength="500"
                                               placeholder="Optional topic or notes (max 500 characters)..."
                                               style="width: 100%; padding: 0.45rem 0.6rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem; box-sizing: border-box;">
                                    </div>

                                    <button type="submit" class="btn" style="width: 100%; padding: 0.5rem; font-size: 0.82rem; font-weight: 600;">
                                        Confirm Booking
                                    </button>
                                </form>
                            <?php else: ?>
                                <p style="font-size: 0.78rem; color: #64748b; margin: 0;">No bookable slots available for this coach right now.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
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

<script>
    function toggleBookingPanel(coachId) {
        const panel = document.getElementById('booking-panel-' + coachId);
        if (!panel) return;
        panel.style.display = (panel.style.display === 'none' || panel.style.display === '') ? 'block' : 'none';
    }
</script>
</body>
</html>