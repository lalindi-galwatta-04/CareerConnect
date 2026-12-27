<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Coach.php';
require_once __DIR__ . '/../models/Booking.php';

class CoachController {
    private $db;
    private $coachModel;
    private $bookingModel;

    // Validation limits shared by the coach module
    const MIN_SLOT_MINUTES   = 15;
    const MAX_SLOT_MINUTES   = 480;   // 8 hours
    const MAX_DAYS_AHEAD     = 365;   // Availability can be published up to one year ahead
    const MAX_NOTES_LENGTH   = 1000;
    const MAX_BOOKING_NOTES  = 500;
    const MIN_REVIEW_LENGTH  = 5;
    const MAX_REVIEW_LENGTH  = 1000;
    const MAX_HOURLY_RATE    = 1000000;
    const COACHING_MODES     = ['Online / Remote', 'In-Person', 'Hybrid (Both)'];
    const SESSION_STATUSES   = ['scheduled', 'completed', 'cancelled'];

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

    // ==========================================
    // HELPERS
    // ==========================================

    /**
     * Restrict coach-only actions
     */
    private function checkCoachAccess() {
        if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'career_coach') {
            header("Location: index.php?action=jobseeker_dashboard");
            exit;
        }
    }

    /**
     * Restrict job-seeker-only actions (booking & reviewing coaches)
     */
    private function checkJobSeekerAccess() {
        if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'job_seeker') {
            header("Location: index.php?action=login");
            exit;
        }
    }

    private function flash($key, $message) {
        $_SESSION[$key] = $message;
    }

    private function pullFlash($key) {
        $value = $_SESSION[$key] ?? '';
        unset($_SESSION[$key]);
        return $value;
    }

    private function strLength($value) {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    /**
     * Validate a Y-m-d date string
     */
    private function isValidDate($date) {
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt && $dt->format('Y-m-d') === $date;
    }

    /**
     * Validate an H:i or H:i:s time string and normalise it to H:i:s
     */
    private function normaliseTime($time) {
        if (!is_string($time) || !preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/', $time, $m)) {
            return null;
        }
        return sprintf('%s:%s:%s', $m[1], $m[2], $m[4] ?? '00');
    }

    /**
     * Return the column list of coach_interaction. Makes sure a dedicated
     * `feedback` column exists so job seeker reviews never overwrite the
     * session notes written by the coach / job seeker.
     */
    private function getInteractionColumns() {
        static $cols = null;
        if ($cols !== null) {
            return $cols;
        }
        $cols = [];
        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM coach_interaction");
            $cols = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

            if (!in_array('feedback', $cols, true)) {
                $this->db->exec("ALTER TABLE coach_interaction ADD COLUMN feedback TEXT NULL DEFAULT NULL AFTER rating");
                $cols[] = 'feedback';
            }
        } catch (Exception $e) {
            // Keep whatever columns were readable
        }
        return $cols;
    }

    /**
     * SQL expression that returns the review text written by the job seeker
     */
    private function reviewTextExpr($alias = 'ci') {
        $cols = $this->getInteractionColumns();
        if (in_array('feedback', $cols, true)) {
            // Older records stored the review inside notes - keep showing them
            return "COALESCE(NULLIF({$alias}.feedback, ''), CASE WHEN {$alias}.rating IS NOT NULL THEN {$alias}.notes END)";
        }
        return in_array('notes', $cols, true) ? "{$alias}.notes" : "''";
    }

    /**
     * Fetch client reviews/feedback for a coach's dashboard
     */
    private function getCoachReviews($coach_user_id) {
        $cols = $this->getInteractionColumns();
        if (!in_array('rating', $cols, true)) {
            return [];
        }

        $textExpr = $this->reviewTextExpr('ci');

        $sql = "SELECT
                    ci.interaction_id,
                    ci.session_date,
                    ci.rating,
                    {$textExpr} AS feedback,
                    u.email AS client_email,
                    js.first_name,
                    js.last_name
                FROM coach_interaction ci
                LEFT JOIN job_seeker js ON ci.job_seeker_id = js.user_id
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
     * Sessions booked by job seekers with the client's contact details
     */
    private function getBookedSessionsForCoach($coach_user_id) {
        $sql = "SELECT
                    ci.interaction_id,
                    DATE(ci.session_date) AS slot_date,
                    TIME(ci.session_date) AS start_time,
                    ADDTIME(TIME(ci.session_date), SEC_TO_TIME(COALESCE(ci.duration_minutes, 60) * 60)) AS end_time,
                    ci.session_date,
                    ci.duration_minutes,
                    ci.notes,
                    ci.status,
                    js.first_name,
                    js.last_name,
                    u.email AS client_email,
                    u.phone_number AS client_phone
                FROM coach_interaction ci
                LEFT JOIN job_seeker js ON ci.job_seeker_id = js.user_id
                LEFT JOIN user u ON ci.job_seeker_id = u.user_id
                WHERE ci.coach_id = ?
                ORDER BY (ci.session_date >= NOW()) DESC,
                         CASE WHEN ci.session_date >= NOW() THEN ci.session_date END ASC,
                         ci.session_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$coach_user_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find an existing slot of this coach that overlaps the given time range
     */
    private function findOverlappingSlot($user_id, $date, $start, $end, $excludeSlotId = null) {
        $sql = "SELECT slot_id, start_time, end_time
                FROM coach_availability
                WHERE user_id = ? AND slot_date = ?
                  AND start_time < ? AND end_time > ?";
        $params = [$user_id, $date, $end, $start];
        if ($excludeSlotId) {
            $sql .= " AND slot_id != ?";
            $params[] = $excludeSlotId;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Validate a slot's date and time range. Returns an error message or ''.
     */
    private function validateSlotTiming($slot_date, &$start, &$end) {
        if (!$this->isValidDate($slot_date)) {
            return "Please choose a valid date.";
        }

        $today = date('Y-m-d');
        if ($slot_date < $today) {
            return "You cannot add or change availability on a past date (" . date('M d, Y', strtotime($slot_date)) . ").";
        }

        $maxDate = date('Y-m-d', strtotime('+' . self::MAX_DAYS_AHEAD . ' days'));
        if ($slot_date > $maxDate) {
            return "Availability can only be published up to " . self::MAX_DAYS_AHEAD . " days in advance.";
        }

        $start = $this->normaliseTime($start);
        $end   = $this->normaliseTime($end);
        if ($start === null || $end === null) {
            return "Please enter a valid start and end time.";
        }

        if ($start >= $end) {
            return "End time must be after start time.";
        }

        $minutes = (strtotime("$slot_date $end") - strtotime("$slot_date $start")) / 60;
        if ($minutes < self::MIN_SLOT_MINUTES) {
            return "A time slot must be at least " . self::MIN_SLOT_MINUTES . " minutes long.";
        }
        if ($minutes > self::MAX_SLOT_MINUTES) {
            return "A time slot cannot be longer than " . (self::MAX_SLOT_MINUTES / 60) . " hours.";
        }

        if (strtotime("$slot_date $start") <= time()) {
            return "The start time has already passed. Please choose a later time today or a future date.";
        }

        return '';
    }

    // ==========================================
    // COACH DASHBOARD
    // ==========================================

    public function dashboard() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];

        $coach = $this->coachModel->getProfile($user_id);
        $status_filter = $_GET['status'] ?? 'all';
        if ($status_filter !== 'all' && !in_array($status_filter, self::SESSION_STATUSES, true)) {
            $status_filter = 'all';
        }
        $statusFilter = $status_filter;

        $sessions  = $this->bookingModel->getSessionsByCoach($user_id, $status_filter);
        $metrics   = $this->bookingModel->getCoachMetrics($user_id);
        $feedbacks = $this->getCoachReviews($user_id);
        $feedback  = $feedbacks;

        $flashSuccess = $this->pullFlash('coach_success');
        $flashError   = $this->pullFlash('coach_error');

        require __DIR__ . '/../views/coach/dashboard.php';
    }

    /**
     * Update session status or notes from the dashboard.
     * Only the coach who owns the session can change it.
     */
    public function updateSession() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];

        $filterStatus = $_POST['filter_status'] ?? 'all';
        if ($filterStatus !== 'all' && !in_array($filterStatus, self::SESSION_STATUSES, true)) {
            $filterStatus = 'all';
        }
        $redirect = "Location: index.php?action=coach_dashboard&status=" . urlencode($filterStatus) . "#coaching-sessions";

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=coach_dashboard");
            exit;
        }

        $interaction_id = (int)($_POST['interaction_id'] ?? 0);
        $newStatus      = strtolower(trim($_POST['status'] ?? ''));
        $notes          = trim($_POST['notes'] ?? '');

        if ($interaction_id <= 0 || !in_array($newStatus, self::SESSION_STATUSES, true)) {
            $this->flash('coach_error', "Invalid session update request.");
            header($redirect);
            exit;
        }

        if ($this->strLength($notes) > self::MAX_NOTES_LENGTH) {
            $this->flash('coach_error', "Session notes cannot exceed " . self::MAX_NOTES_LENGTH . " characters.");
            header($redirect);
            exit;
        }

        $session = $this->bookingModel->getSessionForCoach($interaction_id, $user_id);
        if (!$session) {
            $this->flash('coach_error', "Session not found or you are not allowed to manage it.");
            header($redirect);
            exit;
        }

        $currentStatus = strtolower($session['status'] ?? 'scheduled');
        $sessionStart  = strtotime($session['session_date']);

        if ($newStatus !== $currentStatus) {
            if ($currentStatus === 'cancelled') {
                $this->flash('coach_error', "A cancelled session cannot be re-opened. Ask the job seeker to book a new slot.");
                header($redirect);
                exit;
            }
            if ($currentStatus === 'completed') {
                $this->flash('coach_error', "A completed session cannot change its status. You can still update its notes.");
                header($redirect);
                exit;
            }
            if ($newStatus === 'completed' && $sessionStart > time()) {
                $this->flash('coach_error', "This session has not started yet (" . date('M d, Y g:i A', $sessionStart) . "). It can only be marked completed after it takes place.");
                header($redirect);
                exit;
            }
        }

        try {
            $this->db->beginTransaction();

            $this->bookingModel->updateSessionStatus($interaction_id, $newStatus, $notes, $user_id);

            // Cancelling an upcoming session releases the slot so other job seekers can book it
            if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled' && $sessionStart > time()) {
                $release = $this->db->prepare(
                    "UPDATE coach_availability
                     SET is_booked = 0
                     WHERE user_id = ? AND slot_date = ? AND start_time = ?"
                );
                $release->execute([$user_id, date('Y-m-d', $sessionStart), date('H:i:s', $sessionStart)]);
            }

            $this->db->commit();
            $this->flash('coach_success', $newStatus === 'cancelled' && $currentStatus !== 'cancelled'
                ? "Session cancelled. The time slot has been released for new bookings."
                : "Session updated successfully.");
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->flash('coach_error', "Could not update the session. Please try again.");
        }

        header($redirect);
        exit;
    }

    public function conductSession() {
        $this->checkCoachAccess();
        $this->updateSession();
    }

    // ==========================================
    // COACH PROFILE
    // ==========================================

    public function manageProfile() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];
        $errors = [];
        $successMessage = isset($_GET['success']) ? "Profile updated successfully." : '';

        $coach = $this->coachModel->getProfile($user_id);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $full_name        = trim($_POST['full_name'] ?? $_POST['coach_name'] ?? '');
            $display_title    = trim($_POST['display_title'] ?? '');
            $workplace        = trim($_POST['workplace'] ?? '');
            $experienceRaw    = trim((string)($_POST['experience_years'] ?? ''));
            $specialization   = trim($_POST['specialization'] ?? '');
            $rateRaw          = trim((string)($_POST['hourly_rate'] ?? ''));
            $coaching_mode    = trim($_POST['coaching_mode'] ?? '');
            $linkedin_url     = trim($_POST['linkedin_url'] ?? '');
            $bio              = trim($_POST['bio'] ?? '');

            // --- Basic details ---
            if ($full_name === '') {
                $errors[] = "Full name is required.";
            } elseif ($this->strLength($full_name) < 2 || $this->strLength($full_name) > 100) {
                $errors[] = "Full name must be between 2 and 100 characters.";
            } elseif (!preg_match("/^[\p{L} .'\-]+$/u", $full_name)) {
                $errors[] = "Full name can only contain letters, spaces, dots, apostrophes and hyphens.";
            }

            if ($display_title === '' || $this->strLength($display_title) > 255) {
                $errors[] = "Display title is required and must be 255 characters or fewer.";
            }
            if ($workplace === '' || $this->strLength($workplace) > 255) {
                $errors[] = "Workplace is required and must be 255 characters or fewer.";
            }

            if ($experienceRaw === '' || !ctype_digit($experienceRaw) || (int)$experienceRaw > 60) {
                $errors[] = "Overall experience must be a whole number between 0 and 60 years.";
            }
            $experience_years = (int)$experienceRaw;

            if ($specialization === '' || $this->strLength($specialization) > 150) {
                $errors[] = "Specialization is required and must be 150 characters or fewer.";
            }

            if ($rateRaw === '' || !is_numeric($rateRaw) || (float)$rateRaw < 0 || (float)$rateRaw > self::MAX_HOURLY_RATE) {
                $errors[] = "Hourly rate must be a number between 0 and " . number_format(self::MAX_HOURLY_RATE) . " LKR.";
            }
            $hourly_rate = round((float)$rateRaw, 2);

            if (!in_array($coaching_mode, self::COACHING_MODES, true)) {
                $errors[] = "Please choose a valid coaching mode.";
            }

            if ($linkedin_url !== '') {
                if (!filter_var($linkedin_url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $linkedin_url) || strlen($linkedin_url) > 255) {
                    $errors[] = "LinkedIn / portfolio link must be a valid http(s) URL.";
                }
            }

            if ($this->strLength($bio) < 20 || $this->strLength($bio) > 2000) {
                $errors[] = "Professional bio must be between 20 and 2000 characters.";
            }

            // --- Academic qualifications ---
            $qualifications = [];
            foreach ((array)($_POST['qualifications_title'] ?? []) as $index => $title) {
                $t    = trim((string)$title);
                $inst = trim((string)($_POST['qualifications_institute'][$index] ?? ''));
                if ($t === '' && $inst === '') {
                    continue;
                }
                if ($t === '' || $inst === '') {
                    $errors[] = "Each qualification needs both a title and an institute.";
                    continue;
                }
                if ($this->strLength($t) > 150 || $this->strLength($inst) > 150) {
                    $errors[] = "Qualification titles and institutes must be 150 characters or fewer.";
                    continue;
                }
                $qualifications[] = ['title' => $t, 'institute' => $inst];
            }

            // --- Professional certifications ---
            $certifications = [];
            foreach ((array)($_POST['certifications_title'] ?? []) as $index => $title) {
                $t    = trim((string)$title);
                $body = trim((string)($_POST['certifications_body'][$index] ?? ''));
                if ($t === '' && $body === '') {
                    continue;
                }
                if ($t === '' || $body === '') {
                    $errors[] = "Each certification needs both a name and an issuing organization.";
                    continue;
                }
                if ($this->strLength($t) > 150 || $this->strLength($body) > 150) {
                    $errors[] = "Certification names and issuing organizations must be 150 characters or fewer.";
                    continue;
                }
                $certifications[] = ['title' => $t, 'issuing_body' => $body];
            }

            // --- Skills & experience ---
            $skills = [];
            $seenSkills = [];
            foreach ((array)($_POST['skills_name'] ?? []) as $index => $name) {
                $n      = trim((string)$name);
                $expRaw = trim((string)($_POST['skills_exp'][$index] ?? ''));
                if ($n === '') {
                    continue;
                }
                if ($this->strLength($n) > 100) {
                    $errors[] = "Skill names must be 100 characters or fewer.";
                    continue;
                }
                if (!ctype_digit($expRaw) || (int)$expRaw < 1 || (int)$expRaw > 50) {
                    $errors[] = "Years of experience for \"{$n}\" must be a whole number between 1 and 50.";
                    continue;
                }
                if ((int)$expRaw > $experience_years) {
                    $errors[] = "Years of experience for \"{$n}\" cannot be more than your overall experience ({$experience_years} years).";
                    continue;
                }
                $key = strtolower($n);
                if (isset($seenSkills[$key])) {
                    $errors[] = "The skill \"{$n}\" is listed more than once.";
                    continue;
                }
                $seenSkills[$key] = true;
                $skills[] = ['name' => $n, 'experience' => (int)$expRaw];
            }

            $errors = array_values(array_unique($errors));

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

            if (empty($errors)) {
                $this->coachModel->updateProfile(
                    $user_id,
                    $full_name,
                    $specialization,
                    $hourly_rate,
                    $bio,
                    $data
                );

                header("Location: index.php?action=coach_profile&success=1");
                exit;
            }

            // Re-display the form with the submitted values
            $coach = array_merge($coach ?: [], $data, [
                'coach_name'       => $full_name,
                'experience_years' => $experienceRaw,
                'hourly_rate'      => $rateRaw,
                'qualifications'   => $qualifications,
                'certifications'   => $certifications,
                'skills'           => $skills
            ]);
            $successMessage = '';
        }

        require __DIR__ . '/../views/coach/profile.php';
    }

    // ==========================================
    // AVAILABILITY
    // ==========================================

    public function manageAvailability() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];
        $today = date('Y-m-d');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action_type = $_POST['action_type'] ?? '';
            $slot_date   = trim($_POST['slot_date'] ?? '');
            $returnDate  = $this->isValidDate($_POST['return_date'] ?? '') ? $_POST['return_date'] : ($this->isValidDate($slot_date) ? $slot_date : $today);
            $message = '';
            $error = '';

            // 1. ADD TIME SLOT
            if ($action_type === 'add') {
                $start = $_POST['start_time'] ?? '';
                $end   = $_POST['end_time'] ?? '';

                $error = $this->validateSlotTiming($slot_date, $start, $end);

                if ($error === '') {
                    $overlap = $this->findOverlappingSlot($user_id, $slot_date, $start, $end);
                    if ($overlap) {
                        $error = "This time overlaps an existing slot (" . date('g:i A', strtotime($overlap['start_time'])) . " - " . date('g:i A', strtotime($overlap['end_time'])) . ") on " . date('M d, Y', strtotime($slot_date)) . ".";
                    } else {
                        $stmt = $this->db->prepare("INSERT INTO coach_availability (user_id, slot_date, start_time, end_time, is_booked) VALUES (?, ?, ?, ?, 0)");
                        $stmt->execute([$user_id, $slot_date, $start, $end]);
                        $message = "Time slot published for " . date('M d, Y', strtotime($slot_date)) . " (" . date('g:i A', strtotime($start)) . " - " . date('g:i A', strtotime($end)) . ").";
                        $returnDate = $slot_date;
                    }
                }
            }

            // 2. EDIT TIME SLOT
            elseif ($action_type === 'edit') {
                $slot_id = (int)($_POST['slot_id'] ?? 0);
                $start   = $_POST['start_time'] ?? '';
                $end     = $_POST['end_time'] ?? '';

                $check = $this->db->prepare("SELECT slot_date, is_booked FROM coach_availability WHERE slot_id = ? AND user_id = ?");
                $check->execute([$slot_id, $user_id]);
                $slot = $check->fetch(PDO::FETCH_ASSOC);

                if (!$slot) {
                    $error = "Time slot not found.";
                } elseif ((int)$slot['is_booked'] === 1) {
                    $error = "Cannot edit this slot because a job seeker has already booked it.";
                } else {
                    $slot_date = $slot['slot_date'];
                    $error = $this->validateSlotTiming($slot_date, $start, $end);
                    if ($error === '' && $this->findOverlappingSlot($user_id, $slot_date, $start, $end, $slot_id)) {
                        $error = "The new time overlaps another slot on this day.";
                    }
                    if ($error === '') {
                        $stmt = $this->db->prepare("UPDATE coach_availability SET start_time = ?, end_time = ? WHERE slot_id = ? AND user_id = ? AND is_booked = 0");
                        $stmt->execute([$start, $end, $slot_id, $user_id]);
                        $message = "Time slot updated successfully!";
                    }
                }
            }

            // 3. DELETE TIME SLOT
            elseif ($action_type === 'delete') {
                $slot_id = (int)($_POST['slot_id'] ?? 0);

                $check = $this->db->prepare("SELECT is_booked FROM coach_availability WHERE slot_id = ? AND user_id = ?");
                $check->execute([$slot_id, $user_id]);
                $slot = $check->fetch(PDO::FETCH_ASSOC);

                if (!$slot) {
                    $error = "Time slot not found.";
                } elseif ((int)$slot['is_booked'] === 1) {
                    $error = "Cannot delete this slot because a job seeker has already booked it.";
                } else {
                    $stmt = $this->db->prepare("DELETE FROM coach_availability WHERE slot_id = ? AND user_id = ? AND is_booked = 0");
                    $stmt->execute([$slot_id, $user_id]);
                    $message = "Time slot removed successfully!";
                }
            } else {
                $error = "Unknown availability action.";
            }

            if ($error !== '') {
                $this->flash('availability_error', $error);
            } elseif ($message !== '') {
                $this->flash('availability_success', $message);
            }

            // Post/Redirect/Get prevents duplicate slots on page refresh
            header("Location: index.php?action=coach_availability&date=" . urlencode($returnDate));
            exit;
        }

        $message = $this->pullFlash('availability_success');
        $error   = $this->pullFlash('availability_error');

        // Selected date (viewing past weeks is allowed; adding to them is not)
        $selected_date = $_GET['date'] ?? $today;
        if (!$this->isValidDate($selected_date)) {
            $selected_date = $today;
        }
        $isPastSelected = $selected_date < $today;
        $addSlotDate    = $isPastSelected ? $today : $selected_date;
        $maxSlotDate    = date('Y-m-d', strtotime('+' . self::MAX_DAYS_AHEAD . ' days'));

        // Week (Mon - Sun) around the selected date
        $ts        = strtotime($selected_date);
        $weekStart = strtotime('-' . (date('N', $ts) - 1) . ' days', $ts);
        $weekEnd   = strtotime('+6 days', $weekStart);

        $stmt = $this->db->prepare(
            "SELECT * FROM coach_availability
             WHERE user_id = ? AND slot_date BETWEEN ? AND ?
             ORDER BY slot_date ASC, start_time ASC"
        );
        $stmt->execute([$user_id, date('Y-m-d', $weekStart), date('Y-m-d', $weekEnd)]);
        $weekSlots = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $weekSlots[$row['slot_date']][] = $row;
        }

        $bookedSlots = $this->getBookedSessionsForCoach($user_id);
        $coach = $this->coachModel->getProfile($user_id);

        $minSlotMinutes = self::MIN_SLOT_MINUTES;
        $maxSlotMinutes = self::MAX_SLOT_MINUTES;

        require __DIR__ . '/../views/coach/availability.php';
    }

    // ==========================================
    // REPORTS & ANALYTICS
    // ==========================================

    public function reports() {
        $this->checkCoachAccess();
        $user_id = $_SESSION['user_id'];
        $coach = $this->coachModel->getProfile($user_id);
        $hourlyRate = (float)($coach['hourly_rate'] ?? 0);

        $reviewExpr = $this->reviewTextExpr('ci');
        $hasRating  = in_array('rating', $this->getInteractionColumns(), true);

        // All sessions of this coach (filtered by the report builder in the browser)
        $stmt = $this->db->prepare(
            "SELECT ci.interaction_id,
                    ci.session_date,
                    COALESCE(ci.duration_minutes, 60) AS duration_minutes,
                    ci.status,
                    ci.notes,
                    " . ($hasRating ? "ci.rating" : "NULL") . " AS rating,
                    {$reviewExpr} AS review,
                    ci.job_seeker_id,
                    js.first_name,
                    js.last_name,
                    u.email
             FROM coach_interaction ci
             LEFT JOIN job_seeker js ON ci.job_seeker_id = js.user_id
             LEFT JOIN user u ON ci.job_seeker_id = u.user_id
             WHERE ci.coach_id = ?
             ORDER BY ci.session_date DESC, ci.interaction_id DESC"
        );
        $stmt->execute([$user_id]);
        $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $slotStmt = $this->db->prepare(
            "SELECT slot_id, slot_date, start_time, end_time, is_booked
             FROM coach_availability
             WHERE user_id = ?
             ORDER BY slot_date DESC, start_time DESC"
        );
        $slotStmt->execute([$user_id]);
        $slots = $slotStmt->fetchAll(PDO::FETCH_ASSOC);

        // --- Page summary metrics ---
        $now = time();
        $statusCounts = ['scheduled' => 0, 'completed' => 0, 'cancelled' => 0];
        $upcomingCount = 0;
        $completedMinutes = 0;
        $ratingSum = 0;
        $ratingCount = 0;
        $ratingDistribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $clientIds = [];
        $monthly = [];

        foreach ($sessions as &$row) {
            $status = strtolower($row['status'] ?? 'scheduled');
            if (!isset($statusCounts[$status])) {
                $status = 'scheduled';
            }
            $row['status'] = $status;
            $statusCounts[$status]++;

            $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
            $row['client_name'] = $name !== '' ? $name : ($row['email'] ?? 'Job Seeker');
            $row['earnings'] = $status === 'completed' ? round(((int)$row['duration_minutes'] / 60) * $hourlyRate, 2) : 0;

            $clientIds[(int)$row['job_seeker_id']] = true;

            if ($status === 'scheduled' && strtotime($row['session_date']) >= $now) {
                $upcomingCount++;
            }
            if ($status === 'completed') {
                $completedMinutes += (int)$row['duration_minutes'];
            }
            $rating = (int)($row['rating'] ?? 0);
            if ($rating >= 1 && $rating <= 5) {
                $ratingSum += $rating;
                $ratingCount++;
                $ratingDistribution[$rating]++;
            }

            $monthKey = date('Y-m', strtotime($row['session_date']));
            if (!isset($monthly[$monthKey])) {
                $monthly[$monthKey] = ['sessions' => 0, 'completed' => 0, 'earnings' => 0];
            }
            $monthly[$monthKey]['sessions']++;
            if ($status === 'completed') {
                $monthly[$monthKey]['completed']++;
                $monthly[$monthKey]['earnings'] += $row['earnings'];
            }

            unset($row['first_name'], $row['last_name'], $row['job_seeker_id']);
        }
        unset($row);

        krsort($monthly);
        $monthly = array_slice($monthly, 0, 6, true);
        $maxMonthlySessions = 0;
        foreach ($monthly as $m) {
            $maxMonthlySessions = max($maxMonthlySessions, $m['sessions']);
        }

        $totalSessions   = count($sessions);
        $completedCount  = $statusCounts['completed'];
        $cancelledCount  = $statusCounts['cancelled'];
        $scheduledCount  = $statusCounts['scheduled'];
        $avgRating       = $ratingCount > 0 ? round($ratingSum / $ratingCount, 1) : 0;
        $completedHours  = round($completedMinutes / 60, 1);
        $totalEarnings   = round(($completedMinutes / 60) * $hourlyRate, 2);
        $uniqueClients   = count($clientIds);
        $completionRate  = ($completedCount + $cancelledCount) > 0 ? round($completedCount / ($completedCount + $cancelledCount) * 100) : 0;

        $totalSlots  = count($slots);
        $bookedSlotCount = 0;
        $openFutureSlots = 0;
        foreach ($slots as $s) {
            if ((int)$s['is_booked'] === 1) {
                $bookedSlotCount++;
            } elseif (strtotime($s['slot_date'] . ' ' . $s['start_time']) > $now) {
                $openFutureSlots++;
            }
        }
        $utilisationRate = $totalSlots > 0 ? round($bookedSlotCount / $totalSlots * 100) : 0;

        // Data handed to the report builder
        $reportPayload = [
            'coachName'  => $coach['full_name'] ?? $coach['coach_name'] ?? 'Career Coach',
            'hourlyRate' => $hourlyRate,
            'sessions'   => array_map(function ($r) {
                return [
                    'id'       => (int)$r['interaction_id'],
                    'date'     => substr($r['session_date'], 0, 10),
                    'time'     => date('g:i A', strtotime($r['session_date'])),
                    'client'   => $r['client_name'],
                    'email'    => $r['email'] ?? '',
                    'duration' => (int)$r['duration_minutes'],
                    'status'   => $r['status'],
                    'rating'   => $r['rating'] !== null ? (int)$r['rating'] : null,
                    'review'   => (string)($r['review'] ?? ''),
                    'notes'    => (string)($r['notes'] ?? ''),
                    'earnings' => (float)$r['earnings']
                ];
            }, $sessions),
            'slots' => array_map(function ($s) {
                return [
                    'date'   => $s['slot_date'],
                    'start'  => date('g:i A', strtotime($s['start_time'])),
                    'end'    => date('g:i A', strtotime($s['end_time'])),
                    'booked' => (int)$s['is_booked'] === 1
                ];
            }, $slots)
        ];

        require __DIR__ . '/../views/coach/reports.php';
    }

    // ==========================================
    // JOB SEEKER ACCESSIBLE METHODS
    // ==========================================

    /**
     * Sessions booked by the logged-in job seeker (with coach details and review)
     */
    private function getSeekerBookings($seeker_id) {
        $reviewExpr = $this->reviewTextExpr('ci');
        $stmt = $this->db->prepare(
            "SELECT ci.interaction_id,
                    ci.coach_id,
                    ci.session_date,
                    ci.duration_minutes,
                    ci.status,
                    ci.rating,
                    {$reviewExpr} AS review_text,
                    COALESCE(NULLIF(cc.full_name, ''), cc.coach_name, u.email, 'Career Coach') AS coach_name,
                    COALESCE(cc.specialization, 'Career Guidance') AS specialization
             FROM coach_interaction ci
             LEFT JOIN career_coach cc ON ci.coach_id = cc.user_id
             LEFT JOIN user u ON ci.coach_id = u.user_id
             WHERE ci.job_seeker_id = ?
             ORDER BY ci.session_date DESC, ci.interaction_id DESC"
        );
        $stmt->execute([$seeker_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // List approved coaches & their open slots for Job Seekers (index.php?action=browse_coaches)
    public function listCoachesForSeeker() {
        $this->checkJobSeekerAccess();
        $user_id = $_SESSION['user_id'];

        $coaches = $this->coachModel->getAllCoaches();

        $stmt = $this->db->prepare(
            "SELECT js.*, u.email, u.phone_number
             FROM job_seeker js
             JOIN user u ON js.user_id = u.user_id
             WHERE js.user_id = :user_id"
        );
        $stmt->execute([':user_id' => $user_id]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);

        // Only future, unbooked slots of approved coaches can be booked
        $slotStmt = $this->db->prepare(
            "SELECT ca.slot_id, ca.user_id AS coach_id, ca.slot_date, ca.start_time, ca.end_time, ca.is_booked
             FROM coach_availability ca
             JOIN user u ON u.user_id = ca.user_id
             WHERE ca.is_booked = 0
               AND u.user_type = 'career_coach'
               AND u.approval_status = 'approved'
               AND TIMESTAMP(ca.slot_date, ca.start_time) > NOW()
             ORDER BY ca.slot_date ASC, ca.start_time ASC"
        );
        $slotStmt->execute();

        $slotsByCoach = [];
        foreach ($slotStmt->fetchAll(PDO::FETCH_ASSOC) as $slot) {
            $slotsByCoach[(int)$slot['coach_id']][] = $slot;
        }

        $myBookings = $this->getSeekerBookings($user_id);

        require __DIR__ . '/../views/jobseeker/browse_coaches.php';
    }

    public function bookCoach() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php?action=login');
        exit;
    }

    $coachId = isset($_GET['coach_id']) ? (int)$_GET['coach_id'] : 0;
    $coach = null;
    $availableSlots = [];
    $bookingError = $_SESSION['booking_error'] ?? '';
    $bookingSuccess = $_SESSION['booking_success'] ?? '';
    unset($_SESSION['booking_error'], $_SESSION['booking_success']);

    if ($coachId > 0 && isset($this->db) && $this->db) {
        try {
            $cStmt = $this->db->prepare(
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

            $sStmt = $this->db->prepare(
                "SELECT slot_id, user_id, slot_date, start_time, end_time, is_booked, created_at
                 FROM coach_availability
                 WHERE user_id = ?
                   AND is_booked = 0
                 ORDER BY slot_date ASC, start_time ASC, slot_id ASC"
            );
            $sStmt->execute([$coachId]);
            $availableSlots = $sStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("CoachController::bookCoach() error: " . $e->getMessage());
            $bookingError = 'Unable to load coach booking details.';
        }
    }

    require __DIR__ . '/../views/jobseeker/book_coach.php';
    }

    // Book a published time slot with a coach (index.php?action=book_session)
    public function bookSession() {
        $this->checkJobSeekerAccess();
        $user_id = $_SESSION['user_id'];
        $coach_id = isset($_POST['coach_id']) ? (int)$_POST['coach_id'] : (isset($_GET['coach_id']) ? (int)$_GET['coach_id'] : 0);
        $backUrl = "Location: index.php?action=browse_coaches" . ($coach_id ? "&coach_id=" . $coach_id . "#coach-" . $coach_id : "");

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header($backUrl);
            exit;
        }

        $slot_id = isset($_POST['slot_id']) ? (int)$_POST['slot_id'] : 0;
        $notes   = trim($_POST['notes'] ?? '');

        $jsStmt = $this->db->prepare("SELECT user_id FROM job_seeker WHERE user_id = ? LIMIT 1");
        $jsStmt->execute([$user_id]);
        $job_seeker_id = $jsStmt->fetchColumn();

        if (!$coach_id || !$slot_id || !$job_seeker_id) {
            $this->flash('booking_error', "Please select a valid time slot before booking.");
            header($backUrl);
            exit;
        }

        if ($this->strLength($notes) > self::MAX_BOOKING_NOTES) {
            $this->flash('booking_error', "Your topic / notes cannot exceed " . self::MAX_BOOKING_NOTES . " characters.");
            header($backUrl);
            exit;
        }

        // Coach must be an approved career coach
        $coachStmt = $this->db->prepare(
            "SELECT u.user_id FROM user u
             JOIN career_coach cc ON cc.user_id = u.user_id
             WHERE u.user_id = ? AND u.user_type = 'career_coach' AND u.approval_status = 'approved'"
        );
        $coachStmt->execute([$coach_id]);
        if (!$coachStmt->fetchColumn()) {
            $this->flash('booking_error', "This coach is not currently accepting bookings.");
            header("Location: index.php?action=browse_coaches");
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
                $this->flash('booking_error', "Sorry, that time slot is no longer available.");
                header($backUrl);
                exit;
            }

            $startTs = strtotime($slot['slot_date'] . ' ' . $slot['start_time']);
            $endTs   = strtotime($slot['slot_date'] . ' ' . $slot['end_time']);

            if ($startTs <= time()) {
                $this->db->rollBack();
                $this->flash('booking_error', "That time slot has already started or passed. Please choose an upcoming slot.");
                header($backUrl);
                exit;
            }

            $durationMinutes = max(self::MIN_SLOT_MINUTES, (int)(($endTs - $startTs) / 60));
            $sessionDateTime = date('Y-m-d H:i:s', $startTs);
            $sessionEndTime  = date('Y-m-d H:i:s', $endTs);

            // Prevent the job seeker from double-booking overlapping sessions
            $clashStmt = $this->db->prepare(
                "SELECT interaction_id FROM coach_interaction
                 WHERE job_seeker_id = ? AND status = 'scheduled'
                   AND session_date < ?
                   AND DATE_ADD(session_date, INTERVAL COALESCE(duration_minutes, 60) MINUTE) > ?
                 LIMIT 1"
            );
            $clashStmt->execute([$job_seeker_id, $sessionEndTime, $sessionDateTime]);
            if ($clashStmt->fetchColumn()) {
                $this->db->rollBack();
                $this->flash('booking_error', "You already have another coaching session booked at this time.");
                header($backUrl);
                exit;
            }

            $updateSlot = $this->db->prepare(
                "UPDATE coach_availability SET is_booked = 1 WHERE slot_id = ? AND user_id = ? AND is_booked = 0"
            );
            $updateSlot->execute([$slot_id, $coach_id]);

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
            $this->flash('booking_success', "Coaching session booked successfully for " . date('M d, Y g:i A', $startTs) . ". You can rate it once the coach marks it completed.");
            header("Location: index.php?action=jobseeker_dashboard&booked=1#my-coaching-sessions");
            exit;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->flash('booking_error', "Could not complete your booking. Please try again.");
            header($backUrl);
            exit;
        }
    }

    // Submit review & rating for a completed coaching session (index.php?action=submit_feedback)
    public function submitFeedback() {
        $this->checkJobSeekerAccess();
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
        $reviewText = trim($_POST['review'] ?? $_POST['feedback'] ?? '');

        if ($interaction_id <= 0 || $rating < 1 || $rating > 5) {
            $this->flash('booking_error', "Please select a rating between 1 and 5 stars.");
            header("Location: " . $targetUrl);
            exit;
        }
        $reviewLength = $this->strLength($reviewText);
        if ($reviewLength < self::MIN_REVIEW_LENGTH || $reviewLength > self::MAX_REVIEW_LENGTH) {
            $this->flash('booking_error', "Your review must be between " . self::MIN_REVIEW_LENGTH . " and " . self::MAX_REVIEW_LENGTH . " characters.");
            header("Location: " . $targetUrl);
            exit;
        }

        // The session must belong to this job seeker
        $verifyStmt = $this->db->prepare(
            "SELECT interaction_id, status, rating
             FROM coach_interaction
             WHERE interaction_id = ? AND job_seeker_id = ?
             LIMIT 1"
        );
        $verifyStmt->execute([$interaction_id, $user_id]);
        $sessionRow = $verifyStmt->fetch(PDO::FETCH_ASSOC);

        if (!$sessionRow) {
            $this->flash('booking_error', "Session record not found or you are not authorized to review it.");
            header("Location: " . $targetUrl);
            exit;
        }
        if (strtolower($sessionRow['status']) !== 'completed') {
            $this->flash('booking_error', "You can review a session only after your coach marks it as completed.");
            header("Location: " . $targetUrl);
            exit;
        }
        if (!empty($sessionRow['rating'])) {
            $this->flash('booking_error', "You have already reviewed this session.");
            header("Location: " . $targetUrl);
            exit;
        }

        $cols = $this->getInteractionColumns();
        if (!in_array('rating', $cols, true) || !in_array('feedback', $cols, true)) {
            $this->flash('booking_error', "Unable to store review due to database table configuration.");
            header("Location: " . $targetUrl);
            exit;
        }

        $updateStmt = $this->db->prepare(
            "UPDATE coach_interaction
             SET rating = ?, feedback = ?
             WHERE interaction_id = ? AND job_seeker_id = ? AND status = 'completed' AND rating IS NULL"
        );
        $updateStmt->execute([$rating, $reviewText, $interaction_id, $user_id]);

        $this->flash('booking_success', "Thank you! Your review has been submitted and is now visible to your coach.");
        header("Location: " . $targetUrl);
        exit;
    }
}
