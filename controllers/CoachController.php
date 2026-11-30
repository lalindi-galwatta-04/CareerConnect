<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Coach.php';
require_once __DIR__ . '/../models/Booking.php';

class CoachController {
    private $db;
    private $coachModel;
    private $bookingModel;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Authentication check
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?action=login");
            exit;
        }

        $database = new Database();
        $this->db = $database->getConnection();
        $this->coachModel = new Coach($this->db);
        $this->bookingModel = new Booking($this->db);
    }

    /**
     * Helper to restrict coach-only dashboard actions
     */
    private function checkCoachAccess() {
        if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'career_coach') {
            header("Location: index.php?action=jobseeker_dashboard");
            exit;
        }
    }

    /**
     * Check which columns exist on coach_interaction for storing review text
     */
    private function getInteractionColumns() {
        static $cols = null;
        if ($cols !== null) {
            return $cols;
        }
        $cols = [];
        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM coach_interaction");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $cols[] = $row['Field'];
            }
        } catch (Exception $e) {
            $cols = [];
        }
        return $cols;
    }

    /**
     * Fetch client reviews/feedback for a coach's dashboard
     */
    private function getCoachReviews($coach_user_id) {
        $cols = $this->getInteractionColumns();
        $hasFeedbackCol = in_array('feedback', $cols, true);
        $hasReviewCol   = in_array('review', $cols, true);
        $hasNotesCol    = in_array('notes', $cols, true);
        $hasRatingCol   = in_array('rating', $cols, true);

        if (!$hasRatingCol) {
            return [];
        }

        $textExpr = "''";
        if ($hasFeedbackCol && $hasNotesCol) {
            $textExpr = "COALESCE(NULLIF(ci.feedback, ''), ci.notes)";
        } elseif ($hasReviewCol && $hasNotesCol) {
            $textExpr = "COALESCE(NULLIF(ci.review, ''), ci.notes)";
        } elseif ($hasFeedbackCol) {
            $textExpr = "ci.feedback";
        } elseif ($hasReviewCol) {
            $textExpr = "ci.review";
        } elseif ($hasNotesCol) {
            $textExpr = "ci.notes";
        }

        $sql = "SELECT
                    ci.interaction_id,
                    ci.session_date,
                    ci.rating,
                    {$textExpr} AS feedback,
                    {$textExpr} AS notes,
                    u.email AS client_email,
                    SUBSTRING_INDEX(u.email, '@', 1) AS first_name,
                    '' AS last_name
                FROM coach_interaction ci
                LEFT JOIN user u ON ci.job_seeker_id = u.user_id
                WHERE ci.coach_id = ?
                  AND ci.rating IS NOT NULL
                  AND ci.rating > 0
                ORDER BY ci.session_date DESC, ci.interaction_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$coach_user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Helper to fetch booked slots and associated session details for a coach
     */
    private function getBookedSlotsForCoach($coach_user_id) {
        $sql = "SELECT 
                    ca.slot_id,
                    ca.slot_date,
                    ca.start_time,
                    ca.end_time,
                    ca.is_booked,
                    ci.interaction_id,
                    ci.session_date,
                    ci.duration_minutes,
                    ci.notes,
                    ci.status,
                    u.email AS client_email,
                    u.phone_number AS client_phone
                FROM coach_availability ca
                LEFT JOIN coach_interaction ci 
                    ON ci.coach_id = ca.user_id 
                   AND ci.session_date = CONCAT(ca.slot_date, ' ', ca.start_time)
                LEFT JOIN job_seeker js 
                    ON ci.job_seeker_id = js.user_id
                LEFT JOIN user u 
                    ON js.user_id = u.user_id
                WHERE ca.user_id = ? AND ca.is_booked = 1
                ORDER BY ca.slot_date DESC, ca.start_time DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$coach_user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Render Main Dashboard
    public function dashboard() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];
        
        $coach = $this->coachModel->getProfile($user_id);
        $status_filter = $_GET['status'] ?? 'all';
        $statusFilter  = $status_filter;
        
        // Fetch sessions by coach and status filter
        $sessions = $this->bookingModel->getSessionsByCoach($user_id, $status_filter);
        $metrics = $this->bookingModel->getCoachMetrics($user_id);
        $feedbacks = $this->getCoachReviews($user_id);
        $feedback  = $feedbacks;

        require __DIR__ . '/../views/coach/dashboard.php';
    }

    // Update Session Status or Notes from Dashboard
    public function updateSession() {
        $this->checkCoachAccess();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $interaction_id = $_POST['interaction_id'] ?? null;
            $status = $_POST['status'] ?? null;
            $notes = $_POST['notes'] ?? '';
            $filterStatus = $_POST['filter_status'] ?? 'all';

            if ($interaction_id && $status) {
                $this->bookingModel->updateSessionStatus($interaction_id, $status, $notes);
            }

            header("Location: index.php?action=coach_dashboard&status=" . urlencode($filterStatus) . "#coaching-sessions");
            exit;
        }
        header("Location: index.php?action=coach_dashboard");
        exit;
    }

    // Route conductSession to updateSession to resolve the undefined method error
    public function conductSession() {
        $this->checkCoachAccess();
        $this->updateSession();
    }

    // Manage Profile Details
    public function manageProfile() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $full_name        = $_POST['full_name'] ?? $_POST['coach_name'] ?? '';
            $display_title    = $_POST['display_title'] ?? '';
            $workplace        = $_POST['workplace'] ?? '';
            $experience_years = $_POST['experience_years'] ?? 0;
            $specialization   = $_POST['specialization'] ?? '';
            $hourly_rate      = $_POST['hourly_rate'] ?? 0.00;
            $coaching_mode    = $_POST['coaching_mode'] ?? '';
            $linkedin_url     = $_POST['linkedin_url'] ?? '';
            $bio              = $_POST['bio'] ?? '';

            // Process Academic Qualifications into JSON structure
            $qualifications = [];
            if (!empty($_POST['qualifications_title'])) {
                foreach ($_POST['qualifications_title'] as $index => $title) {
                    $t = trim($title);
                    $inst = trim($_POST['qualifications_institute'][$index] ?? '');
                    if ($t !== '') {
                        $qualifications[] = [
                            'title'     => $t,
                            'institute' => $inst
                        ];
                    }
                }
            }

            // Process Professional Certifications into JSON structure
            $certifications = [];
            if (!empty($_POST['certifications_title'])) {
                foreach ($_POST['certifications_title'] as $index => $title) {
                    $t = trim($title);
                    $body = trim($_POST['certifications_body'][$index] ?? '');
                    if ($t !== '') {
                        $certifications[] = [
                            'title'        => $t,
                            'issuing_body' => $body
                        ];
                    }
                }
            }

            // Process Skills & Experience into JSON structure
            $skills = [];
            if (!empty($_POST['skills_name'])) {
                foreach ($_POST['skills_name'] as $index => $name) {
                    $n = trim($name);
                    $exp = intval($_POST['skills_exp'][$index] ?? 1);
                    if ($n !== '') {
                        $skills[] = [
                            'name'       => $n,
                            'experience' => $exp
                        ];
                    }
                }
            }

            $data = [
                'full_name'        => $full_name,
                'display_title'    => $display_title,
                'workplace'        => $workplace,
                'experience_years' => $experience_years,
                'specialization'   => $specialization,
                'hourly_rate'      => $hourly_rate,
                'coaching_mode'    => $coaching_mode,
                'linkedin_url'     => $linkedin_url,
                'bio'              => $bio,
                'qualifications'   => json_encode($qualifications),
                'certifications'   => json_encode($certifications),
                'skills'           => json_encode($skills)
            ];

            if (method_exists($this->coachModel, 'updateFullProfile')) {
                $this->coachModel->updateFullProfile($user_id, $data);
            } else {
                $this->coachModel->updateProfile(
                    $user_id, 
                    $full_name, 
                    $specialization, 
                    $hourly_rate, 
                    $bio, 
                    $data
                );
            }

            header("Location: index.php?action=coach_profile&success=1");
            exit;
        }

        $coach = $this->coachModel->getProfile($user_id);
        require __DIR__ . '/../views/coach/profile.php';
    }

    // Manage Availability & Schedule
    public function manageAvailability() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];
        $message = '';
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action_type = $_POST['action_type'] ?? '';
            $slot_date   = $_POST['slot_date'] ?? date('Y-m-d');

            // 1. ADD TIME SLOT
            if ($action_type === 'add') {
                $start = $_POST['start_time'] ?? '';
                $end   = $_POST['end_time'] ?? '';

                if ($slot_date && $start && $end) {
                    if ($start >= $end) {
                        $error = "End time must be after start time.";
                    } else {
                        $checkDuplicate = $this->db->prepare(
                            "SELECT slot_id FROM coach_availability 
                             WHERE user_id = ? AND slot_date = ? AND start_time = ? AND end_time = ?"
                        );
                        $checkDuplicate->execute([$user_id, $slot_date, $start, $end]);

                        if ($checkDuplicate->fetch()) {
                            $error = "This time slot (" . date('g:i A', strtotime($start)) . " - " . date('g:i A', strtotime($end)) . ") already exists for this day.";
                        } else {
                            $stmt = $this->db->prepare("INSERT INTO coach_availability (user_id, slot_date, start_time, end_time, is_booked) VALUES (?, ?, ?, ?, 0)");
                            $stmt->execute([$user_id, $slot_date, $start, $end]);
                            $message = "Time slot published successfully!";
                        }
                    }
                }
            }

            // 2. EDIT TIME SLOT
            elseif ($action_type === 'edit') {
                $slot_id = $_POST['slot_id'] ?? null;
                $start   = $_POST['start_time'] ?? '';
                $end     = $_POST['end_time'] ?? '';

                if ($slot_id && $start && $end) {
                    $check = $this->db->prepare("SELECT is_booked FROM coach_availability WHERE slot_id = ? AND user_id = ?");
                    $check->execute([$slot_id, $user_id]);
                    $slot = $check->fetch(PDO::FETCH_ASSOC);

                    if ($slot && $slot['is_booked'] == 1) {
                        $error = "Cannot edit this slot because a job seeker has already booked it.";
                    } elseif ($start >= $end) {
                        $error = "End time must be after start time.";
                    } else {
                        $checkDuplicate = $this->db->prepare(
                            "SELECT slot_id FROM coach_availability 
                             WHERE user_id = ? AND slot_date = ? AND start_time = ? AND end_time = ? AND slot_id != ?"
                        );
                        $checkDuplicate->execute([$user_id, $slot_date, $start, $end, $slot_id]);

                        if ($checkDuplicate->fetch()) {
                            $error = "Another time slot with this exact timing already exists for this day.";
                        } else {
                            $stmt = $this->db->prepare("UPDATE coach_availability SET start_time = ?, end_time = ? WHERE slot_id = ? AND user_id = ?");
                            $stmt->execute([$start, $end, $slot_id, $user_id]);
                            $message = "Time slot updated successfully!";
                        }
                    }
                }
            }

            // 3. DELETE TIME SLOT
            elseif ($action_type === 'delete') {
                $slot_id = $_POST['slot_id'] ?? null;

                if ($slot_id) {
                    $check = $this->db->prepare("SELECT is_booked FROM coach_availability WHERE slot_id = ? AND user_id = ?");
                    $check->execute([$slot_id, $user_id]);
                    $slot = $check->fetch(PDO::FETCH_ASSOC);

                    if ($slot && $slot['is_booked'] == 1) {
                        $error = "Cannot delete this slot because a job seeker has already booked it.";
                    } else {
                        $stmt = $this->db->prepare("DELETE FROM coach_availability WHERE slot_id = ? AND user_id = ?");
                        $stmt->execute([$slot_id, $user_id]);
                        $message = "Time slot removed successfully!";
                    }
                }
            }
        }

        // Set selected date
        $selected_date = $_GET['date'] ?? $_POST['slot_date'] ?? date('Y-m-d');

        // Fetch slots for the selected date
        $stmt = $this->db->prepare("SELECT * FROM coach_availability WHERE user_id = ? AND slot_date = ? ORDER BY start_time ASC");
        $stmt->execute([$user_id, $selected_date]);
        $slots = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch all booked slots with client info so the coach sees who booked what
        $bookedSlots = $this->getBookedSlotsForCoach($user_id);

        $coach = $this->coachModel->getProfile($user_id);

        require __DIR__ . '/../views/coach/availability.php';
    }

    // Render Analytics & Report Generation Page
    public function reports() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];
        $coach = $this->coachModel->getProfile($user_id);

        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');
        $statusParam = $_GET['report_status'] ?? 'all';
        $exportFormat = $_GET['export'] ?? '';

        $statusCondition = "";
        $params = [$user_id, $startDate, $endDate];
        if ($statusParam !== 'all') {
            $statusCondition = "AND ci.status = ?";
            $params[] = $statusParam;
        }

        $query = "SELECT ci.*, u.email, 'Job Seeker' as full_name 
                  FROM coach_interaction ci 
                  LEFT JOIN user u ON ci.job_seeker_id = u.user_id 
                  WHERE ci.coach_id = ? AND ci.session_date BETWEEN ? AND ? $statusCondition 
                  ORDER BY ci.session_date DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalSessions = count($reportData);
        $completedCount = 0;
        $totalEarnings = 0;
        $hourlyRate = floatval($coach['hourly_rate'] ?? 1000.00);

        foreach ($reportData as $row) {
            if (strtolower($row['status']) === 'completed') {
                $completedCount++;
                $durationHours = ($row['duration_minutes'] ?? 60) / 60;
                $totalEarnings += ($durationHours * $hourlyRate);
            }
        }

        // Next-Month Predictive Forecast
        $growthFactor = 1.30;
        $projectedNextMonthSessions = max(1, round($totalSessions * $growthFactor));
        $projectedNextMonthEarnings = $projectedNextMonthSessions * $hourlyRate;

        if ($exportFormat === 'csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=Coach_Analytics_Report_With_Forecast_' . date('Y-m-d') . '.csv');
            $output = fopen('php://output', 'w');
            
            fputcsv($output, ['--- COACH ANALYTICS & PREDICTIVE FORECAST REPORT ---']);
            fputcsv($output, ['Report Period', $startDate . ' to ' . $endDate]);
            fputcsv($output, ['Total Recorded Sessions', $totalSessions]);
            fputcsv($output, ['Projected Next-Month Sessions (Forecast)', $projectedNextMonthSessions . ' sessions (Est. 30% growth trend)']);
            fputcsv($output, ['Projected Next-Month Earnings (LKR)', number_format($projectedNextMonthEarnings, 2)]);
            fputcsv($output, []);
            
            fputcsv($output, ['Interaction ID', 'Client Email', 'Date & Time', 'Duration (Mins)', 'Status', 'Notes']);
            
            foreach ($reportData as $row) {
                fputcsv($output, [
                    $row['interaction_id'] ?? '',
                    $row['email'] ?? 'N/A',
                    $row['session_date'],
                    $row['duration_minutes'] ?? 60,
                    ucfirst($row['status']),
                    $row['notes'] ?? ''
                ]);
            }
            fclose($output);
            exit;
        }

        require __DIR__ . '/../views/coach/reports.php';
    }

    // ==========================================
    // JOB SEEKER ACCESSIBLE METHODS
    // ==========================================

    // List all coaches & their published slots for Job Seekers (index.php?action=browse_coaches)
    public function listCoachesForSeeker() {
        $user_id = $_SESSION['user_id'];
        $selectedCoachId = isset($_GET['coach_id']) ? (int)$_GET['coach_id'] : null;

        $coaches = method_exists($this->coachModel, 'getAllCoaches')
            ? $this->coachModel->getAllCoaches()
            : [];

        $stmt = $this->db->prepare(
            "SELECT js.*, u.email, u.phone_number
             FROM job_seeker js
             JOIN user u ON js.user_id = u.user_id
             WHERE js.user_id = :user_id"
        );
        $stmt->execute([':user_id' => $user_id]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        // Fetch all published, unbooked slots from today onward
        $slotStmt = $this->db->prepare(
            "SELECT slot_id, user_id AS coach_id, slot_date, start_time, end_time
             FROM coach_availability
             WHERE is_booked = 0 AND slot_date >= CURDATE()
             ORDER BY slot_date ASC, start_time ASC"
        );
        $slotStmt->execute();
        $allSlots = $slotStmt->fetchAll(PDO::FETCH_ASSOC);

        $slotsByCoach = [];
        foreach ($allSlots as $slot) {
            $slotsByCoach[(int)$slot['coach_id']][] = $slot;
        }

        require __DIR__ . '/../views/jobseeker/browse_coaches.php';
    }

    // Book a published time slot with a coach (index.php?action=book_session)
    public function bookSession() {
        $user_id = $_SESSION['user_id'];
        $coach_id = isset($_GET['coach_id']) ? (int)$_GET['coach_id'] : (isset($_POST['coach_id']) ? (int)$_POST['coach_id'] : null);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $redirect = $coach_id
                ? "index.php?action=browse_coaches&coach_id=" . $coach_id . "#coach-" . $coach_id
                : "index.php?action=browse_coaches";
            header("Location: " . $redirect);
            exit;
        }

        $slot_id = isset($_POST['slot_id']) ? (int)$_POST['slot_id'] : null;
        $notes   = trim($_POST['notes'] ?? '');

        $jsStmt = $this->db->prepare("SELECT user_id FROM job_seeker WHERE user_id = ? LIMIT 1");
        $jsStmt->execute([$user_id]);
        $jobSeeker = $jsStmt->fetch(PDO::FETCH_ASSOC);
        $job_seeker_id = $jobSeeker['user_id'] ?? null;

        if (!$coach_id || !$slot_id || !$job_seeker_id) {
            $_SESSION['booking_error'] = "Please select a valid time slot before booking.";
            header("Location: index.php?action=browse_coaches" . ($coach_id ? "&coach_id=" . $coach_id : ""));
            exit;
        }

        try {
            $this->db->beginTransaction();

            $slotStmt = $this->db->prepare(
                "SELECT * FROM coach_availability
                 WHERE slot_id = ? AND user_id = ? AND is_booked = 0
                 FOR UPDATE"
            );
            $slotStmt->execute([$slot_id, $coach_id]);
            $slot = $slotStmt->fetch(PDO::FETCH_ASSOC);

            if (!$slot) {
                $this->db->rollBack();
                $_SESSION['booking_error'] = "Sorry, that time slot is no longer available.";
                header("Location: index.php?action=browse_coaches&coach_id=" . $coach_id);
                exit;
            }

            $updateSlot = $this->db->prepare(
                "UPDATE coach_availability SET is_booked = 1 WHERE slot_id = ? AND user_id = ?"
            );
            $updateSlot->execute([$slot_id, $coach_id]);

            $startTs = strtotime($slot['slot_date'] . ' ' . $slot['start_time']);
            $endTs   = strtotime($slot['slot_date'] . ' ' . $slot['end_time']);
            $durationMinutes = max(15, (int)(($endTs - $startTs) / 60));
            $sessionDateTime = date('Y-m-d H:i:s', $startTs);

            $insertSession = $this->db->prepare(
                "INSERT INTO coach_interaction
                    (job_seeker_id, coach_id, session_date, duration_minutes, notes, status)
                 VALUES (?, ?, ?, ?, ?, 'scheduled')"
            );
            $insertSession->execute([
                $job_seeker_id,
                $coach_id,
                $sessionDateTime,
                $durationMinutes,
                $notes !== '' ? $notes : null
            ]);

            $this->db->commit();
            $_SESSION['booking_success'] = "Coaching session booked successfully! You can view and review it below.";
            header("Location: index.php?action=jobseeker_dashboard&booked=1#my-coaching-sessions");
            exit;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $_SESSION['booking_error'] = "Could not complete your booking. Please try again.";
            header("Location: index.php?action=browse_coaches&coach_id=" . $coach_id);
            exit;
        }
    }

    // Submit review & rating for a coaching session (index.php?action=submit_feedback)
    public function submitFeedback() {
        $user_id = $_SESSION['user_id'];
        $redirectTo = $_POST['redirect_to'] ?? 'jobseeker_dashboard';
        $targetUrl = ($redirectTo === 'browse_coaches')
            ? "index.php?action=browse_coaches#my-sessions"
            : "index.php?action=jobseeker_dashboard#my-coaching-sessions";

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: " . $targetUrl);
            exit;
        }

        $interaction_id = isset($_POST['interaction_id']) ? (int)$_POST['interaction_id'] : 0;
        $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
        $reviewText = trim($_POST['review'] ?? $_POST['feedback'] ?? $_POST['notes'] ?? '');

        if ($interaction_id <= 0 || $rating < 1 || $rating > 5 || $reviewText === '') {
            $_SESSION['booking_error'] = "Please select a rating (1–5 stars) and write your review.";
            header("Location: " . $targetUrl);
            exit;
        }

        // Verify the session belongs to this job seeker
        $verifyStmt = $this->db->prepare(
            "SELECT interaction_id, job_seeker_id
             FROM coach_interaction
             WHERE interaction_id = ? AND job_seeker_id = ?
             LIMIT 1"
        );
        $verifyStmt->execute([$interaction_id, $user_id]);
        $sessionRow = $verifyStmt->fetch(PDO::FETCH_ASSOC);

        if (!$sessionRow) {
            $_SESSION['booking_error'] = "Session record not found or you are not authorized to review it.";
            header("Location: " . $targetUrl);
            exit;
        }

        $cols = $this->getInteractionColumns();
        $setParts = [];
        $params = [];

        if (in_array('rating', $cols, true)) {
            $setParts[] = "rating = ?";
            $params[] = $rating;
        }
        if (in_array('feedback', $cols, true)) {
            $setParts[] = "feedback = ?";
            $params[] = $reviewText;
        } elseif (in_array('review', $cols, true)) {
            $setParts[] = "review = ?";
            $params[] = $reviewText;
        } elseif (in_array('notes', $cols, true)) {
            $setParts[] = "notes = ?";
            $params[] = $reviewText;
        }

        if (empty($setParts)) {
            $_SESSION['booking_error'] = "Unable to store review due to database table configuration.";
            header("Location: " . $targetUrl);
            exit;
        }

        $params[] = $interaction_id;
        $params[] = $user_id;

        $updateSql = "UPDATE coach_interaction
                      SET " . implode(', ', $setParts) . "
                      WHERE interaction_id = ? AND job_seeker_id = ?";
        $updateStmt = $this->db->prepare($updateSql);
        $updateStmt->execute($params);

        $_SESSION['booking_success'] = "Thank you! Your review has been submitted and is now visible to your coach.";
        header("Location: " . $targetUrl);
        exit;
    }
}