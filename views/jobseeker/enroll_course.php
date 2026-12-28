<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activePage = 'courses';
require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';

$enrollError      = $enrollError ?? ($_SESSION['enrollment_error'] ?? '');
$enrollSuccess    = $enrollSuccess ?? ($_SESSION['enrollment_success'] ?? '');
unset($_SESSION['enrollment_error'], $_SESSION['enrollment_success']);

$courseId         = isset($course['course_id']) ? (int)$course['course_id'] : (int)($courseId ?? ($_GET['id'] ?? 0));
$course           = $course ?? null;
$alreadyEnrolled  = $alreadyEnrolled ?? false;
$enrollmentStatus = $enrollmentStatus ?? 'enrolled';
$dbError          = '';

// Fallback if rendered directly without JobSeekerController::enrollCourse()
if (empty($course) && $courseId > 0) {
    try {
        $dbPath = __DIR__ . '/../config/Database.php';
        if (!file_exists($dbPath)) {
            $dbPath = __DIR__ . '/../../config/Database.php';
        }
        if (file_exists($dbPath)) {
            require_once $dbPath;
            $database = new Database();
            $db = $database->getConnection();

            if ($db) {
                $stmt = $db->prepare(
                    "SELECT c.course_id,
                            c.provider_id,
                            c.title,
                            c.category,
                            c.duration,
                            c.fee,
                            c.description,
                            c.created_at,
                            tp.provider_name
                     FROM course c
                     LEFT JOIN training_provider tp ON tp.user_id = c.provider_id
                     WHERE c.course_id = ?
                     LIMIT 1"
                );
                $stmt->execute([$courseId]);
                $course = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

                if ($course && !empty($_SESSION['user_id'])) {
                    $chk = $db->prepare(
                        "SELECT status FROM course_enrollment WHERE course_id = ? AND job_seeker_id = ? LIMIT 1"
                    );
                    $chk->execute([$courseId, (int)$_SESSION['user_id']]);
                    $row = $chk->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $alreadyEnrolled = true;
                        $enrollmentStatus = (string)($row['status'] ?? 'enrolled');
                    }
                }
            }
        }
    } catch (Exception $e) {
        $dbError = $e->getMessage();
        error_log("enroll_course.php fallback error: " . $e->getMessage());
    }
}

$title        = !empty($course['title']) ? $course['title'] : 'Course';
$category     = !empty($course['category']) ? $course['category'] : 'General';
$duration     = !empty($course['duration']) ? $course['duration'] : 'Not Specified';
$providerName = !empty($course['provider_name']) ? $course['provider_name'] : 'Training Provider';
$description  = !empty($course['description']) ? $course['description'] : 'No description provided.';
$feeRaw       = $course['fee'] ?? '';
$formattedFee = ($feeRaw !== '' && $feeRaw !== null)
    ? (is_numeric($feeRaw) ? 'Rs. ' . number_format((float)$feeRaw, 2) : (string)$feeRaw)
    : 'Free / Not Specified';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll in Course - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=2.0">
    <style>
        .enroll-layout {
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
        .course-badge {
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
        .course-fee-pill {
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
        .course-info-list {
            list-style: none;
            padding: 0;
            margin: 0 0 1.1rem 0;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            color: #475569;
            font-size: 0.9rem;
        }
        .course-desc-text {
            color: #334155;
            font-size: 0.92rem;
            line-height: 1.55;
            margin: 0;
            padding-top: 0.85rem;
            border-top: 1px solid #f1f5f9;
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
        .enrolled-box {
            padding: 1.15rem;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            color: #166534;
            margin-top: 1rem;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="welcome-card">
        <div>
            <h1>Course Enrollment</h1>
            <p>Review the course details and confirm your registration.</p>
        </div>
        <div>
            <a href="index.php?action=browse_courses" class="btn btn-secondary" style="text-decoration: none;">Back to Courses</a>
        </div>
    </div>

    <?php if ($enrollSuccess !== ''): ?>
        <div class="alert-success"><?= htmlspecialchars($enrollSuccess) ?></div>
    <?php endif; ?>

    <?php if ($enrollError !== ''): ?>
        <div class="alert-error"><?= htmlspecialchars($enrollError) ?></div>
    <?php endif; ?>

    <?php if ($dbError !== ''): ?>
        <div class="alert-error"><strong>Database Error:</strong> <?= htmlspecialchars($dbError) ?></div>
    <?php endif; ?>

    <?php if ($courseId <= 0 || empty($course)): ?>
        <div class="section-card">
            <h3>Course not found</h3>
            <p style="margin-top: 0.5rem; color: #64748b;">Please return to the course catalog and choose an available course.</p>
            <a href="index.php?action=browse_courses" class="btn" style="display: inline-block; margin-top: 1rem; text-decoration: none;">Browse Courses</a>
        </div>
    <?php else: ?>
        <div class="enroll-layout">
            <div class="detail-card">
                <h2 style="margin: 0; font-size: 1.35rem; color: #0f172a;"><?= htmlspecialchars($title) ?></h2>
                <div><span class="course-badge"><?= htmlspecialchars($category) ?></span></div>
                <div><span class="course-fee-pill"><?= htmlspecialchars($formattedFee) ?></span></div>

                <ul class="course-info-list">
                    <li><strong>Training Provider:</strong> <?= htmlspecialchars($providerName) ?></li>
                    <li><strong>Duration:</strong> <?= htmlspecialchars($duration) ?></li>
                </ul>

                <p class="course-desc-text"><?= nl2br(htmlspecialchars($description)) ?></p>
            </div>

            <div class="detail-card">
                <h2 style="margin: 0 0 0.35rem 0; font-size: 1.2rem; color: #0f172a;">Confirm Registration</h2>
                <p style="margin: 0; color: #64748b; font-size: 0.88rem;">Your enrollment will be recorded in <code>course_enrollment</code>.</p>

                <?php if ($alreadyEnrolled): ?>
                    <div class="enrolled-box">
                        <strong>Already Enrolled</strong>
                        <p style="margin: 0.4rem 0 0.85rem 0;">Current status: <strong><?= htmlspecialchars(ucfirst($enrollmentStatus)) ?></strong>.</p>
                        <a href="index.php?action=jobseeker_reports" class="btn" style="text-decoration: none;">View in Reports</a>
                    </div>
                <?php else: ?>
                    <form action="index.php?action=enroll_course&id=<?= $courseId ?>" method="POST" style="margin-top: 1.25rem;">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <button type="submit" class="btn" style="width: 100%; padding: 0.75rem 1rem; font-size: 0.95rem;">
                            Confirm Enrollment
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

</body>
</html>
