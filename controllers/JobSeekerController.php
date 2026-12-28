<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/JobSeeker.php';

class JobSeekerController {
    private $db;
    private $model;

    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            header('Location: index.php?action=login');
            exit;
        }

        $database = new Database();
        $this->db = $database->getConnection();
        $this->model = new JobSeeker();
    }

    private function getProfile() {
        return $this->model->getProfileByUserId($_SESSION['user_id']);
    }

    private function getJobseekerId($profile) {
        if (!$profile) {
            return null;
        }

        if (isset($profile['user_id'])) {
            return $profile['user_id'];
        }

        if (isset($profile['jobseeker_id'])) {
            return $profile['jobseeker_id'];
        }

        return null;
    }

    private function renderView($viewName, $data = array()) {
        extract($data);

        $filePath = __DIR__ . '/../views/jobseeker/' . $viewName;

        if (file_exists($filePath)) {
            require $filePath;
        } else {
            echo "Error: View file <strong>" . htmlspecialchars($viewName) . "</strong> not found.";
        }
    }

    public function dashboard() {
        $profile = $this->getProfile();
        $jobseekerId = $this->getJobseekerId($profile);
        $applications = $jobseekerId
            ? $this->model->getApplications($jobseekerId)
            : array();

        $this->renderView('dashboard.php', compact('profile', 'applications'));
    }

    public function viewProfile() {
        $profile = $this->getProfile();
        $userId = $_SESSION['user_id'];
        $work_experiences = $this->model->getWorkExperiences($userId);

        $this->renderView(
            'view_Jobseeker_profile.php',
            compact('profile', 'work_experiences')
        );
    }

    public function editProfile() {
        $profile = $this->getProfile();
        $userId = $_SESSION['user_id'];
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $firstName = trim($_POST['first_name'] ?? '');
            $lastName = trim($_POST['last_name'] ?? '');
            $phone = trim($_POST['phone_number'] ?? $_POST['phone'] ?? '');
            $education = trim($_POST['education_level'] ?? '');
            $skills = trim($_POST['skills'] ?? '');
            $experiences = isset($_POST['experiences']) && is_array($_POST['experiences'])
                ? $_POST['experiences']
                : array();

            foreach ($experiences as $index => &$experience) {
                $experience['company_name'] = trim($experience['company_name'] ?? '');
                $experience['job_title'] = trim($experience['job_title'] ?? '');
                $experience['start_date'] = trim($experience['start_date'] ?? '');
                $experience['end_date'] = trim($experience['end_date'] ?? '');
                $experience['is_current'] = !empty($experience['is_current']) ? 1 : 0;

                if ($experience['is_current'] === 1) {
                    $experience['end_date'] = '';
                }

                if (
                    $experience['start_date'] !== '' &&
                    $experience['end_date'] !== '' &&
                    $experience['end_date'] < $experience['start_date']
                ) {
                    $error = 'The end date of a work experience cannot be earlier than its start date.';
                    break;
                }
            }

            unset($experience);

            if ($error === '') {
                $updated = $this->model->updateProfileWithExperiences(
                    $userId,
                    $firstName,
                    $lastName,
                    $phone,
                    $education,
                    $skills,
                    $experiences
                );

                if ($updated) {
                    header('Location: index.php?action=view_jobseeker_profile');
                    exit;
                }

                $error = 'Unable to update the profile. Please try again.';
            }

            $profile = $this->getProfile();
            $work_experiences = $experiences;

            $this->renderView(
                'edit_Jobseeker_profile.php',
                compact('profile', 'work_experiences', 'error')
            );

            return;
        }

        $work_experiences = $this->model->getWorkExperiences($userId);

        $this->renderView(
            'edit_Jobseeker_profile.php',
            compact('profile', 'work_experiences', 'error')
        );
    }

    public function searchJobs() {
        $keyword = trim(
            $_GET['q']
            ?? $_GET['search']
            ?? $_GET['keyword']
            ?? ''
        );

        $jobs = $this->model->searchJobs($keyword);

        $this->renderView(
            'job_search.php',
            compact('jobs', 'keyword')
        );
    }

    public function jobDetails() {
        $jobId = $_GET['id'] ?? 0;
        $job = $this->model->getJobById($jobId);

        $this->renderView(
            'job_details.php',
            compact('job')
        );
    }

    public function apply() {
        $profile = $this->getProfile();
        $jobseekerId = $this->getJobseekerId($profile);

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $jobseekerId) {
            $jobId = $_POST['job_id'] ?? 0;
            $cover = $_POST['cover_letter'] ?? '';

            $this->model->applyForJob(
                $jobId,
                $jobseekerId,
                $cover
            );

            header('Location: index.php?action=my_applications');
            exit;
        }
    }

    public function myApplications() {
        $profile = $this->getProfile();
        $jobseekerId = $this->getJobseekerId($profile);

        if (
            $_SERVER['REQUEST_METHOD'] === 'POST' &&
            isset($_POST['delete_id']) &&
            $jobseekerId
        ) {
            $this->model->deleteApplication(
                $_POST['delete_id'],
                $jobseekerId
            );
        }

        $applications = $jobseekerId
            ? $this->model->getApplications($jobseekerId)
            : array();

        $this->renderView(
            'my_application.php',
            compact('applications', 'profile')
        );
    }

    public function assessment() {
        $profile = $this->getProfile();

        $this->renderView(
            'career_assessment.php',
            compact('profile')
        );
    }

    public function assessmentResults() {
        $profile = $this->getProfile();
        $jobseekerId = $this->getJobseekerId($profile);

        $result = $jobseekerId
            ? $this->model->getLatestAssessment($jobseekerId)
            : null;

        $this->renderView(
            'assessment_results.php',
            compact('result', 'profile')
        );
    }

    public function analytics() {
        $profile = $this->getProfile();
        $jobseekerId = $this->getJobseekerId($profile);

        $applications = $jobseekerId
            ? $this->model->getApplications($jobseekerId)
            : array();

        $this->renderView(
            'Jobseeker_analytics.php',
            compact('applications', 'profile')
        );
    }

    public function browseCourses() {
        $search = trim($_GET['search'] ?? '');
        $category = trim($_GET['category'] ?? '');
        $courses = array();

        if ($this->db) {
            try {
                $sql = "SELECT c.*, tp.provider_name
                        FROM course c
                        JOIN training_provider tp ON c.provider_id = tp.user_id
                        WHERE 1=1";

                $params = array();

                if ($search !== '') {
                    $sql .= " AND (c.title LIKE :search OR c.description LIKE :search)";
                    $params[':search'] = '%' . $search . '%';
                }

                if ($category !== '') {
                    $sql .= " AND c.category = :category";
                    $params[':category'] = $category;
                }

                $sql .= " ORDER BY c.created_at DESC";

                $stmt = $this->db->prepare($sql);
                $stmt->execute($params);

                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Course Fetch Error: " . $e->getMessage());
                $courses = array();
            }
        }

        $profile = $this->getProfile();

        $this->renderView(
            'courses.php',
            compact('courses', 'profile', 'search', 'category')
        );
    }

    public function enrollCourse() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id']) || ($_SESSION['user_type'] ?? '') !== 'job_seeker') {
            header('Location: index.php?action=login');
            exit;
        }

        $courseId = (int)($_GET['id'] ?? $_POST['course_id'] ?? $_GET['course_id'] ?? 0);
        $userId   = (int)$_SESSION['user_id'];
        $profile  = $this->getProfile();

        // Resolve job_seeker_id consistently with course_enrollment rows
        $jobSeekerId = (int)($profile['job_seeker_id'] ?? $profile['user_id'] ?? $userId);
        if ($this->db) {
            try {
                $jsStmt = $this->db->prepare("SELECT user_id FROM job_seeker WHERE user_id = ? LIMIT 1");
                $jsStmt->execute([$userId]);
                $foundId = $jsStmt->fetchColumn();
                if ($foundId !== false) {
                    $jobSeekerId = (int)$foundId;
                }
            } catch (Exception $e) {
                error_log("JobSeekerController::enrollCourse() job_seeker lookup: " . $e->getMessage());
            }
        }

        $course = null;
        $alreadyEnrolled = false;
        $enrollmentStatus = '';
        $enrollError = $_SESSION['enrollment_error'] ?? '';
        $enrollSuccess = $_SESSION['enrollment_success'] ?? '';
        unset($_SESSION['enrollment_error'], $_SESSION['enrollment_success']);

        if ($this->db && $courseId > 0) {
            try {
                $sql = "SELECT c.course_id,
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
                        WHERE c.course_id = :course_id
                        LIMIT 1";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([':course_id' => $courseId]);
                $course = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

                if ($course) {
                    $chk = $this->db->prepare(
                        "SELECT enrollment_id, status
                         FROM course_enrollment
                         WHERE course_id = :course_id AND job_seeker_id = :seeker_id
                         LIMIT 1"
                    );
                    $chk->execute([
                        ':course_id' => $courseId,
                        ':seeker_id' => $jobSeekerId,
                    ]);
                    $existing = $chk->fetch(PDO::FETCH_ASSOC);
                    if ($existing) {
                        $alreadyEnrolled = true;
                        $enrollmentStatus = (string)($existing['status'] ?? 'enrolled');
                    }
                }
            } catch (Exception $e) {
                error_log("JobSeekerController::enrollCourse() load error: " . $e->getMessage());
                $enrollError = 'Unable to load course details right now.';
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$course || $courseId <= 0) {
                $_SESSION['enrollment_error'] = 'Invalid course selected.';
                header('Location: index.php?action=browse_courses');
                exit;
            }

            if ($alreadyEnrolled) {
                $_SESSION['enrollment_error'] = 'You are already enrolled in this course.';
                header('Location: index.php?action=enroll_course&id=' . $courseId);
                exit;
            }

            try {
                $ins = $this->db->prepare(
                    "INSERT INTO course_enrollment (course_id, job_seeker_id, enrolled_at, status)
                     VALUES (:course_id, :seeker_id, NOW(), 'enrolled')"
                );
                $ins->execute([
                    ':course_id' => $courseId,
                    ':seeker_id' => $jobSeekerId,
                ]);

                $_SESSION['enrollment_success'] = 'You have successfully enrolled in ' . ($course['title'] ?? 'this course') . '.';
                header('Location: index.php?action=enroll_course&id=' . $courseId);
                exit;
            } catch (Exception $e) {
                error_log("JobSeekerController::enrollCourse() insert error: " . $e->getMessage());
                $_SESSION['enrollment_error'] = 'Could not complete your enrollment. Please try again.';
                header('Location: index.php?action=enroll_course&id=' . $courseId);
                exit;
            }
        }

        $this->renderView('enroll_course.php', compact(
            'course',
            'courseId',
            'alreadyEnrolled',
            'enrollmentStatus',
            'enrollError',
            'enrollSuccess',
            'profile'
        ));
    }


    public function reports() {
        $profile = $this->getProfile();
        $jobseekerId = $this->getJobseekerId($profile);
        $userId = (int)($_SESSION['user_id'] ?? 0);

        $seekerIds = array_values(array_unique(array_filter([
            (int)($jobseekerId ?? 0),
            (int)($profile['jobseeker_id'] ?? 0),
            $userId,
        ])));

        $applications = array();
        if ($jobseekerId) {
            try {
                $applications = $this->model->getApplications($jobseekerId) ?: array();
            } catch (Exception $e) {
                error_log("JobSeekerController::reports() applications error: " . $e->getMessage());
            }
        }

        if (empty($applications) && $this->db && !empty($seekerIds)) {
            try {
                $placeholders = implode(',', array_fill(0, count($seekerIds), '?'));
                $sql = "SELECT ja.application_id,
                               ja.job_id,
                               ja.job_seeker_id,
                               ja.status,
                               ja.applied_at,
                               COALESCE(j.title, j.job_title, j.role, CONCAT('Job #', ja.job_id)) AS job_title,
                               COALESCE(c.company_name, j.company_name, 'Company') AS company_name
                        FROM job_application ja
                        LEFT JOIN job j ON j.job_id = ja.job_id
                        LEFT JOIN company c ON c.user_id = j.company_id
                        WHERE ja.job_seeker_id IN ({$placeholders})
                        ORDER BY ja.applied_at DESC, ja.application_id DESC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($seekerIds);
                $applications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                error_log("JobSeekerController::reports() job_application fallback error: " . $e->getMessage());
            }
        }

        $enrollments = array();
        if ($this->db && !empty($seekerIds)) {
            try {
                $placeholders = implode(',', array_fill(0, count($seekerIds), '?'));
                $sql = "SELECT ce.enrollment_id,
                               ce.course_id,
                               ce.job_seeker_id,
                               ce.enrolled_at,
                               ce.status,
                               c.title AS course_title,
                               c.category,
                               tp.provider_name
                        FROM course_enrollment ce
                        LEFT JOIN course c ON c.course_id = ce.course_id
                        LEFT JOIN training_provider tp ON tp.user_id = c.provider_id
                        WHERE ce.job_seeker_id IN ({$placeholders})
                        ORDER BY ce.enrolled_at DESC, ce.enrollment_id DESC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($seekerIds);
                $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                error_log("JobSeekerController::reports() course_enrollment error: " . $e->getMessage());
            }
        }

        $sessions = array();
        if ($this->db && !empty($seekerIds)) {
            try {
                $hasFeedbackCol = false;
                $colStmt = $this->db->query("SHOW COLUMNS FROM coach_interaction LIKE 'feedback'");
                if ($colStmt && $colStmt->fetch(PDO::FETCH_ASSOC)) {
                    $hasFeedbackCol = true;
                }
                $reviewExpr = $hasFeedbackCol
                    ? "COALESCE(NULLIF(ci.feedback, ''), CASE WHEN ci.rating IS NOT NULL THEN ci.notes END)"
                    : "CASE WHEN ci.rating IS NOT NULL THEN ci.notes END";

                $placeholders = implode(',', array_fill(0, count($seekerIds), '?'));
                $sql = "SELECT ci.interaction_id,
                               ci.coach_id,
                               ci.session_date,
                               COALESCE(ci.duration_minutes, 60) AS duration_minutes,
                               ci.notes,
                               ci.rating,
                               {$reviewExpr} AS review,
                               ci.status,
                               COALESCE(NULLIF(cc.full_name, ''), cc.coach_name, u.email, 'Career Coach') AS coach_name,
                               COALESCE(NULLIF(cc.specialization, ''), 'Career Guidance') AS specialization
                        FROM coach_interaction ci
                        LEFT JOIN career_coach cc ON cc.user_id = ci.coach_id
                        LEFT JOIN user u ON u.user_id = ci.coach_id
                        WHERE ci.job_seeker_id IN ({$placeholders})
                        ORDER BY ci.session_date DESC, ci.interaction_id DESC";
                $stmt = $this->db->prepare($sql);
                $stmt->execute($seekerIds);
                $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                error_log("JobSeekerController::reports() coach_interaction error: " . $e->getMessage());
            }
        }

        $displayName = trim(($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? ''));
        if ($displayName === '') {
            $displayName = $_SESSION['user_name'] ?? 'Job Seeker';
        }

        $this->renderView('reports.php', compact(
            'profile',
            'displayName',
            'applications',
            'enrollments',
            'sessions'
        ));
    }


}