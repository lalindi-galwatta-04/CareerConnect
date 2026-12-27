<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activePage = 'coaches';
require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';

$bookingError   = $bookingError ?? ($_SESSION['booking_error'] ?? '');
$bookingSuccess = $bookingSuccess ?? ($_SESSION['booking_success'] ?? '');
unset($_SESSION['booking_error'], $_SESSION['booking_success']);

$coachId        = isset($coach['user_id']) ? (int)$coach['user_id'] : (isset($_GET['coach_id']) ? (int)$_GET['coach_id'] : 0);
$availableSlots = $availableSlots ?? [];
$dbError        = '';

// Fallback DB connection if opened without CoachController::bookCoach()
if ((empty($coach) || empty($availableSlots)) && $coachId > 0) {
    try {
        $dbPath = __DIR__ . '/../../config/Database.php';
        if (!file_exists($dbPath)) {
            $dbPath = __DIR__ . '/../config/Database.php';
        }
        if (file_exists($dbPath)) {
            require_once $dbPath;
            $database = new Database();
            $db = $database->getConnection();

            if ($db && empty($coach)) {
                $cStmt = $db->prepare(
                    "SELECT u.user_id,
                            u.email,
                            COALESCE(NULLIF(cc.full_name, ''), cc.coach_name, u.email, 'Career Coach') AS full_name,
                            COALESCE(NULLIF(cc.specialization, ''), 'Career Guidance') AS specialization,
                            cc.hourly_rate,
                            COALESCE(NULLIF(cc.coaching_mode, ''), 'Online / Remote') AS coaching_mode,
                            COALESCE(NULLIF(cc.bio, ''), 'Dedicated mentor ready to support your career goals.') AS bio
                     FROM user u
                     JOIN career_coach cc ON cc.user_id = u.user_id
                     WHERE u.user_id = ?
                       AND u.user_type = 'career_coach'
                       AND u.approval_status = 'approved'
                     LIMIT 1"
                );
                $cStmt->execute([$coachId]);
                $coach = $cStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            }

            if ($db && empty($availableSlots)) {
                $sStmt = $db->prepare(
                    "SELECT slot_id, user_id, slot_date, start_time, end_time, is_booked, created_at
                     FROM coach_availability
                     WHERE user_id = ?
                       AND is_booked = 0
                       AND TIMESTAMP(slot_date, start_time) > NOW()
                     ORDER BY slot_date ASC, start_time ASC, slot_id ASC"
                );
                $sStmt->execute([$coachId]);
                $availableSlots = $sStmt->fetchAll(PDO::FETCH_ASSOC);
            }
        }
    } catch (Exception $e) {
        $dbError = $e->getMessage();
        error_log("book_coach.php DB error: " . $e->getMessage());
    }
}

// Filter both controller-provided and fallback-loaded slots to upcoming unbooked slots only
$nowTs = time();
$availableSlots = array_values(array_filter((array)$availableSlots, function ($slot) use ($nowTs) {
    if (isset($slot['is_booked']) && (int)$slot['is_booked'] !== 0) {
        return false;
    }
    $date  = trim((string)($slot['slot_date'] ?? ''));
    $start = trim((string)($slot['start_time'] ?? '00:00:00'));
    if ($date === '') {
        return false;
    }
    $slotTs = strtotime($date . ' ' . $start);
    return $slotTs !== false && $slotTs > $nowTs;
}));

$fullName      = !empty($coach['full_name']) ? $coach['full_name'] : 'Career Coach';
$expertise     = !empty($coach['specialization']) ? $coach['specialization'] : 'Career Guidance';
$rateValue     = $coach['hourly_rate'] ?? '';
$cleanedRate   = trim(str_replace(['Rs.', ' ', '/hr'], '', (string)$rateValue));
$formattedRate = ($rateValue !== '' && is_numeric($cleanedRate))
    ? 'Rs. ' . number_format((float)$cleanedRate, 2) . ' / hr'
    : ($rateValue !== '' ? (string)$rateValue : 'Rate on request');
$coachingMode  = !empty($coach['coaching_mode']) ? $coach['coaching_mode'] : 'Online / Remote';
$bio           = !empty($coach['bio']) ? $coach['bio'] : 'Dedicated mentor ready to support your career goals.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Coaching Session - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=2.0">
    <style>
        .book-layout {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-top: 1.25rem;
            align-items: start;
        }
        .detail-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.65rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .coach-badge {
            display: inline-block;
            background-color: rgba(2, 86, 208, 0.09);
            color: #0256d0;
            border: 1px solid rgba(2, 86, 208, 0.2);
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.3rem 0.7rem;
            border-radius: 6px;
            margin: 0.5rem 0 0.85rem 0;
        }
        .coach-rate-pill {
            display: inline-block;
            background-color: rgba(25, 135, 84, 0.1);
            color: #198754;
            border: 1px solid rgba(25, 135, 84, 0.22);
            font-size: 0.92rem;
            font-weight: 700;
            padding: 0.3rem 0.75rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }
        .coach-info-list {
            list-style: none;
            padding: 0;
            margin: 0 0 1.1rem 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            color: #475569;
            font-size: 0.9rem;
        }
        .coach-bio-text {
            color: #334155;
            font-size: 0.92rem;
            line-height: 1.55;
            margin: 0;
            padding-top: 0.85rem;
            border-top: 1px solid #f1f5f9;
        }
        .slot-option-list {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            margin: 1rem 0 1.25rem 0;
        }
        .slot-radio-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.8rem 1rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #f8fafc;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .slot-radio-card:hover {
            border-color: #0284c7;
            background: #f0f9ff;
        }
        .slot-radio-left {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.9rem;
            color: #0f172a;
        }
        .slot-time-tag {
            font-size: 0.82rem;
            font-weight: 600;
            color: #0369a1;
            background: rgba(2, 132, 199, 0.1);
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
            white-space: nowrap;
        }
        .notes-group {
            margin-bottom: 1.25rem;
        }
        .notes-group label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 0.45rem;
        }
        .notes-textarea {
            width: 100%;
            padding: 0.7rem 0.85rem;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.9rem;
            font-family: inherit;
            box-sizing: border-box;
            color: #0f172a;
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
            <h1>Book Coaching Session</h1>
            <p>Select an available time slot from the coach's schedule to reserve your session.</p>
        </div>
        <div>
            <a href="index.php?action=browse_coaches" class="btn btn-secondary" style="text-decoration: none;">Back to Coaches</a>
        </div>
    </div>

    <?php if (!empty($bookingSuccess)): ?>
        <div class="alert-success"><?= htmlspecialchars($bookingSuccess) ?></div>
    <?php endif; ?>

    <?php if (!empty($bookingError)): ?>
        <div class="alert-error"><?= htmlspecialchars($bookingError) ?></div>
    <?php endif; ?>

    <?php if ($dbError !== ''): ?>
        <div class="alert-error"><strong>Database Error:</strong> <?= htmlspecialchars($dbError) ?></div>
    <?php endif; ?>

    <?php if ($coachId <= 0 || empty($coach)): ?>
        <div class="section-card">
            <h3>Coach not found</h3>
            <p style="margin-top: 0.5rem; color: #64748b;">Please return to the coaches directory and select an approved coach.</p>
            <a href="index.php?action=browse_coaches" class="btn" style="display: inline-block; margin-top: 1rem; text-decoration: none;">Browse Coaches</a>
        </div>
    <?php else: ?>
        <div class="book-layout">
            <!-- Left Column: Coach Details -->
            <div class="detail-card">
                <h2 style="margin: 0; font-size: 1.35rem; color: #0f172a;"><?= htmlspecialchars($fullName) ?></h2>
                <div>
                    <span class="coach-badge"><?= htmlspecialchars($expertise) ?></span>
                </div>
                <div>
                    <span class="coach-rate-pill"><?= htmlspecialchars($formattedRate) ?></span>
                </div>

                <ul class="coach-info-list">
                    <li><strong>Session Mode:</strong> <?= htmlspecialchars($coachingMode) ?></li>
                    <li><strong>Open Slots:</strong> <?= count($availableSlots) ?> available</li>
                </ul>

                <p class="coach-bio-text"><?= nl2br(htmlspecialchars($bio)) ?></p>
            </div>

            <!-- Right Column: Available Slots & Booking Form -->
            <div class="detail-card">
                <h2 style="margin: 0 0 0.35rem 0; font-size: 1.2rem; color: #0f172a;">Available Time Slots</h2>
                <p style="margin: 0; color: #64748b; font-size: 0.88rem;">upcoming unbooked slots.</p>

                <?php if (!empty($availableSlots)): ?>
                    <form action="index.php?action=book_session" method="POST">
                        <input type="hidden" name="coach_id" value="<?= $coachId ?>">

                        <div class="slot-option-list">
                            <?php foreach ($availableSlots as $index => $slot): ?>
                                <?php
                                    $slotId        = (int)$slot['slot_id'];
                                    $formattedDate = !empty($slot['slot_date']) ? date('D, M d, Y', strtotime($slot['slot_date'])) : 'Date TBD';
                                    $startTime     = !empty($slot['start_time']) ? date('g:i A', strtotime($slot['start_time'])) : '';
                                    $endTime       = !empty($slot['end_time']) ? date('g:i A', strtotime($slot['end_time'])) : '';
                                ?>
                                <label class="slot-radio-card">
                                    <div class="slot-radio-left">
                                        <input type="radio"
                                               name="slot_id"
                                               value="<?= $slotId ?>"
                                               <?= $index === 0 ? 'required' : '' ?>>
                                        <span><strong><?= htmlspecialchars($formattedDate) ?></strong></span>
                                    </div>
                                    <span class="slot-time-tag">
                                        <?= htmlspecialchars($startTime) ?><?= $endTime !== '' ? ' - ' . htmlspecialchars($endTime) : '' ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="notes-group">
                            <label for="session_notes">Session Topic or Notes (Optional)</label>
                            <textarea id="session_notes"
                                      name="notes"
                                      rows="3"
                                      maxlength="500"
                                      class="notes-textarea"
                                      placeholder="Share what you'd like to focus on during the session (e.g., resume review, interview prep, career switch)..."></textarea>
                        </div>

                        <button type="submit" class="btn" style="width: 100%; padding: 0.7rem 1rem; font-size: 0.95rem;">
                            Confirm Booking
                        </button>
                    </form>
                <?php else: ?>
                    <div style="margin-top: 1.25rem; padding: 1.25rem; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; color: #64748b;">
                        <p style="margin: 0 0 0.75rem 0;">There are currently no upcoming unbooked slots available for this coach.</p>
                        <a href="index.php?action=browse_coaches" class="btn btn-secondary" style="text-decoration: none;">Choose Another Coach</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
```[cite: 10]
