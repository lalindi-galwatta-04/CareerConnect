<?php

require_once __DIR__ . '/../models/Company.php';

class CompanyController {
	private $companyModel;

	public function __construct() {
		$database = new Database();
		$db = $database->getConnection();
		$this->companyModel = new CompanyModel($db);
	}

	
public function dashboard() {
    $this->checkCompanySession();

    $user_id = $_SESSION['user_id'];

    $company = $this->companyModel->getProfile($user_id);

    $jobs = $this->companyModel->getJobsByCompany($user_id);

    $metrics = $this->companyModel->getCompanyMetrics($user_id);

    // Actual application totals
    $applicationMetrics =
        $this->companyModel->getApplicationMetrics($user_id);

    $totalApplications =
        (int)($applicationMetrics['total_applications'] ?? 0);

    // Job metrics
    $activeJobs = (int)($metrics['active_jobs'] ?? 0);
    $postedJobs = (int)($metrics['posted_jobs'] ?? 0);
    $draftedJobs = (int)($metrics['drafted_jobs'] ?? 0);

    // Application trends - last six months
	$trendRows =
    $this->companyModel->getApplicationTrends($user_id);

    $applicationTrendLabels = [];
    $applicationTrendData = [];

    $monthCursor = new DateTime('first day of -5 months');
    $monthCursor->setTime(0, 0);

    $trendLookup = [];

    foreach ($trendRows as $row) {
        $key = $row['application_year'] . '-' .
               str_pad($row['application_month'], 2, '0', STR_PAD_LEFT);

        $trendLookup[$key] = (int)$row['total'];
    }

    for ($i = 0; $i < 6; $i++) {
        $key = $monthCursor->format('Y-m');

        $applicationTrendLabels[] = $monthCursor->format('M');
        $applicationTrendData[] = $trendLookup[$key] ?? 0;

        $monthCursor->modify('+1 month');
    }

    // Application status chart
    $statusRows =
    $this->companyModel->getApplicationStatusCounts($user_id);

    $statusLookup = [
        'pending' => 0,
        'reviewed' => 0,
        'shortlisted' => 0,
		'interview_scheduled' => 0,
        'rejected' => 0
    ];

    foreach ($statusRows as $row) {
        $status = strtolower($row['status']);

        if (array_key_exists($status, $statusLookup)) {
            $statusLookup[$status] = (int)$row['total'];
        }
    }

    $applicationStatusData = [
        $statusLookup['pending'],
        $statusLookup['reviewed'],
		$statusLookup['interview_scheduled'],
        $statusLookup['shortlisted'],
        $statusLookup['rejected']
    ];

	echo '<pre>';
print_r($statusRows);
print_r($applicationStatusData);
echo '</pre>';
exit;

    // Applications by job - top five vacancies
    $jobApplicationRows =
        $this->companyModel->getApplicationsByJob($user_id);

    $applicationsByJobLabels = [];
    $applicationsByJobData = [];

    foreach ($jobApplicationRows as $row) {
        $applicationsByJobLabels[] = $row['title'];
        $applicationsByJobData[] =
            (int)$row['total_applications'];
    }

    require __DIR__ . '/../views/company/dashboard.php';
}


	public function profile() {
		$this->checkCompanySession();

		$user_id = $_SESSION['user_id'];
		$company = $this->companyModel->getProfile($user_id);

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$name = trim($_POST['company_name'] ?? '');
			$industry = trim($_POST['industry'] ?? '');
			$website = trim($_POST['website'] ?? '');
			$location = trim($_POST['location'] ?? '');
			$description = trim($_POST['description'] ?? '');

			if ($name === '') {
				$error = "Company name is required.";
			} else {
				$this->companyModel->updateProfile(
					$user_id,
					$name,
					$industry,
					$website,
					$location,
					$description
				);

				header("Location: index.php?action=company_profile");
				exit;
			}
		}

		require __DIR__ . '/../views/company/profile.php';
	}

	public function manageJobs() {
		$this->checkCompanySession();

		$user_id = $_SESSION['user_id'];

		$company = $this->companyModel->getProfile($user_id);
		$jobs = $this->companyModel->getJobsByCompany($user_id);

		$statusFilter = strtolower(trim($_GET['status'] ?? ''));

		if ($statusFilter !== '') {
			$jobs = array_filter(
				$jobs,
				function($job) use ($statusFilter) {
					return strtolower($job['status'] ?? '') === $statusFilter;
				}
			);
		}

		require __DIR__ . '/../views/company/manage_jobs.php';
	}

	public function manageJob() {
		$this->checkCompanySession();

		$user_id = $_SESSION['user_id'];

		$company = $this->companyModel->getProfile($user_id);

		$job_id = $_GET['id'] ?? null;
		$job = null;

		if ($job_id) {
			$job = $this->companyModel->getJobById(
				$job_id,
				$user_id
			);

			if (!$job) {
				header("Location: index.php?action=manage_jobs");
				exit;
			}
		}

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$title = trim($_POST['title'] ?? '');
			$job_type = trim($_POST['job_type'] ?? '');
			$location = trim($_POST['location'] ?? '');
			$salary = trim($_POST['salary_range'] ?? '');
			$description = trim($_POST['description'] ?? '');
			$requirements = trim($_POST['requirements'] ?? '');
			$opening_date = trim($_POST['opening_date'] ?? '');
			$closing_date = trim($_POST['closing_date'] ?? '');

			// Keep existing flyer when editing
			$flyer = $job['flyer'] ?? null;

			// Handle optional job flyer
			if (
				isset($_FILES['flyer']) &&
				$_FILES['flyer']['error'] !== UPLOAD_ERR_NO_FILE
			) {
				if ($_FILES['flyer']['error'] === UPLOAD_ERR_OK) {
					$allowedExtensions = [
						'pdf',
						'jpg',
						'jpeg',
						'png'
					];

					$originalName = $_FILES['flyer']['name'];
					$tempName = $_FILES['flyer']['tmp_name'];
					$extension = strtolower(
						pathinfo(
							$originalName,
							PATHINFO_EXTENSION
						)
					);

					if (!in_array($extension, $allowedExtensions, true)) {
						$error = "Flyer must be a PDF, JPG, JPEG or PNG file.";
					} else {
						$uploadDirectory =
							__DIR__ . '/../public/uploads/job_flyers/';

						if (!is_dir($uploadDirectory)) {
							mkdir(
								$uploadDirectory,
								0777,
								true
							);
						}

						$fileName =
							'job_flyer_' .
							uniqid() .
							'.' .
							$extension;

						$destination =
							$uploadDirectory .
							$fileName;

						if (
							move_uploaded_file(
								$tempName,
								$destination
							)
						) {
							$flyer =
								'public/uploads/job_flyers/' .
								$fileName;
						} else {
							$error =
								"Unable to upload the job flyer.";
						}
					}
				} else {
					$error =
						"An error occurred while uploading the job flyer.";
				}
			}

			if (isset($error)) {
				// Keep the error and show the form again
			} elseif (
				$title === '' ||
				$job_type === '' ||
				$location === '' ||
				$description === '' ||
				$requirements === '' ||
				$opening_date === '' ||
				$closing_date === ''
			) {
				$error = "Please complete all required fields.";
			} elseif ($closing_date < $opening_date) {
				$error =
					"Closing date cannot be before the opening date.";
			} else {
				if ($job_id) {
					$this->companyModel->updateJob(
						$job_id,
						$user_id,
						$title,
						$job_type,
						$location,
						$salary,
						$description,
						$requirements,
						$opening_date,
						$closing_date,
						$flyer
					);
				} else {
					$this->companyModel->createJob(
						$user_id,
						$title,
						$job_type,
						$location,
						$salary,
						$description,
						$requirements,
						$opening_date,
						$closing_date,
						'draft',
						$flyer
					);
				}

				header("Location: index.php?action=manage_jobs");
				exit;
			}
		}

		require __DIR__ . '/../views/company/job_form.php';
	}

	public function postJob() {
		$this->checkCompanySession();

		$user_id = $_SESSION['user_id'];
		$job_id = $_GET['id'] ?? null;

		if (!$job_id) {
			header("Location: index.php?action=manage_jobs");
			exit;
		}

		$job = $this->companyModel->getJobById(
			$job_id,
			$user_id
		);

		if (!$job) {
			header("Location: index.php?action=manage_jobs");
			exit;
		}

		if (strtolower($job['status'] ?? '') === 'draft') {
			$this->companyModel->updateJobStatus(
				$job_id,
				$user_id,
				'posted'
			);
		}

		header("Location: index.php?action=manage_jobs");
		exit;
	}

	public function deleteJob() {
		$this->checkCompanySession();

		$user_id = $_SESSION['user_id'];
		$job_id = $_GET['id'] ?? null;

		if (!$job_id) {
			header("Location: index.php?action=manage_jobs");
			exit;
		}

		$job = $this->companyModel->getJobById(
			$job_id,
			$user_id
		);

		if (!$job) {
			header("Location: index.php?action=manage_jobs");
			exit;
		}

		$this->companyModel->deleteJob(
			$job_id,
			$user_id
		);

		header("Location: index.php?action=manage_jobs");
		exit;
	}

	
	public function applicants() {
		$this->checkCompanySession();

		$user_id = $_SESSION['user_id'];

		$company = $this->companyModel->getProfile($user_id);

		// Retrieve actual applicants belonging to this company
		$applicants = $this->companyModel->getApplicationsByCompany($user_id);

		// Retrieve application summary metrics
		$applicationMetrics = $this->companyModel->getApplicationMetrics($user_id);

		require __DIR__ . '/../views/company/applicants.php';
	}


	
public function candidateReview() {
    $this->checkCompanySession();

    $user_id = $_SESSION['user_id'];

    $company = $this->companyModel->getProfile($user_id);

    // Get the selected application ID
    $application_id = filter_input(INPUT_GET, 'application_id', FILTER_VALIDATE_INT);

    if (!$application_id) {
        header("Location: index.php?action=applicants");
        exit;
    }

    // Retrieve candidate details belonging to this company
		$candidate = $this->companyModel->getApplicationDetails(
			$application_id,
			$user_id
		);

		// Redirect if the application does not exist or belongs to another company
		if (!$candidate) {
			header("Location: index.php?action=applicants");
			exit;
		}

		// Get the actual database status
		$currentStatus = $candidate['status'];

		$statusMessage = $_SESSION['candidate_status_message'] ?? '';
		unset($_SESSION['candidate_status_message']);

		require __DIR__ . '/../views/company/candidate_review.php';
	}


	
public function updateCandidateStatus() {
    $this->checkCompanySession();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header("Location: index.php?action=applicants");
        exit;
    }

    $user_id = $_SESSION['user_id'];

    $application_id = filter_input(
        INPUT_POST,
        'application_id',
        FILTER_VALIDATE_INT
    );

    $status = trim($_POST['status'] ?? '');

    $validStatuses = [
        'pending',
        'reviewed',
        'shortlisted',
		'interview_scheduled',
        'rejected'
    ];

    if (
        !$application_id ||
        !in_array($status, $validStatuses, true)
    ) {
        $_SESSION['candidate_status_message'] =
            'Invalid application or status selected.';

        header("Location: index.php?action=applicants");
        exit;
    }

    // Verify that the application belongs to this company
    $candidate = $this->companyModel->getApplicationDetails(
        $application_id,
        $user_id
    );

    if (!$candidate) {
        header("Location: index.php?action=applicants");
        exit;
    }

    // Update the actual database record
    $updated = $this->companyModel->updateApplicationStatus(
        $application_id,
        $user_id,
        $status
    );

    if ($updated) {
        $_SESSION['candidate_status_message'] =
            'Application status updated successfully.';
    } else {
        $_SESSION['candidate_status_message'] =
            'Unable to update application status.';
    }

    header(
        "Location: index.php?action=candidate_review&application_id=" .
        urlencode($application_id)
    );

    exit;
}


public function analytics() {
    $this->checkCompanySession();

    $user_id = $_SESSION['user_id'];

    // Company information
    $company = $this->companyModel->getProfile($user_id);

    // Retrieve actual vacancies and application counts
    $jobs = $this->companyModel->getJobsByCompany($user_id);

    // Retrieve actual application metrics
    $applicationMetrics =
        $this->companyModel->getApplicationMetrics($user_id);

	$totalApplicants = (int)(
    $applicationMetrics['total_applications'] ?? 0
);

$pendingApplications = (int)(
    $applicationMetrics['pending'] ?? 0
);

$shortlistedApplications = (int)(
    $applicationMetrics['shortlisted'] ?? 0
);

$rejectedApplications = (int)(
    $applicationMetrics['rejected'] ?? 0
);

$interviewScheduledApplications = (int)(
    $applicationMetrics['interview_scheduled'] ?? 0
);

$reviewedApplications = (int)(
    $applicationMetrics['reviewed'] ?? 0
);

    // Vacancy status metrics
    $today = date('Y-m-d');

    $activeCount = 0;
    $upcomingCount = 0;
    $draftCount = 0;
    $closedCount = 0;

    $maxApplicants = 0;

    foreach ($jobs as &$job) {

        $status = strtolower($job['status'] ?? 'draft');

        $openingDate = $job['opening_date'] ?? '';
        $closingDate = $job['closing_date'] ?? '';

        if ($status === 'draft') {
            $displayStatus = 'Draft';
            $draftCount++;

        } elseif ($openingDate !== '' && $openingDate > $today) {
            $displayStatus = 'Upcoming';
            $upcomingCount++;

        } elseif ($closingDate !== '' && $closingDate < $today) {
            $displayStatus = 'Closed';
            $closedCount++;

        } else {
            $displayStatus = 'Active';
            $activeCount++;
        }

        $job['display_status'] = $displayStatus;

        // Use the real count returned by getJobsByCompany()
        $job['applicant_count'] = (int)(
            $job['total_applications'] ?? 0
        );

        if ($job['applicant_count'] > $maxApplicants) {
            $maxApplicants = $job['applicant_count'];
        }
    }

    unset($job);

    require __DIR__ . '/../views/company/analytics.php';
}


	private function getDummyApplicants() {
		return [
			[
				'key' => 'kasun',
				'name' => 'Kasun Fernando',
				'email' => 'kasun.f@example.com',
				'job' => 'Associate SE (React / Node)',
				'applied_date' => 'Aug 10, 2026'
			],
			[
				'key' => 'nuwan',
				'name' => 'Nuwan Jayasinghe',
				'email' => 'nuwan.j@example.com',
				'job' => 'Associate SE (React / Node)',
				'applied_date' => 'Aug 07, 2026'
			],
			[
				'key' => 'kavindi',
				'name' => 'Kavindi Perera',
				'email' => 'kavindi.p@example.com',
				'job' => 'Senior HR Executive',
				'applied_date' => 'Aug 09, 2026'
			],
			[
				'key' => 'sahan',
				'name' => 'Sahan Wickramasinghe',
				'email' => 'sahan.w@example.com',
				'job' => 'Senior HR Executive',
				'applied_date' => 'Aug 02, 2026'
			],
			[
				'key' => 'dilini',
				'name' => 'Dilini Silva',
				'email' => 'dilini.s@example.com',
				'job' => 'UI/UX Product Designer',
				'applied_date' => 'Aug 06, 2026'
			]
		];
	}

	private function initializeDummyApplicantStatuses() {
		if (!isset($_SESSION['dummy_applicant_statuses'])) {
			$_SESSION['dummy_applicant_statuses'] = [
				'kasun' => 'Pending Review',
				'nuwan' => 'Shortlisted',
				'kavindi' => 'Pending Review',
				'sahan' => 'Rejected',
				'dilini' => 'Interview Scheduled'
			];
		}
	}

	private function checkCompanySession() {
		if (!isset($_SESSION['user_id'])) {
			header("Location: index.php?action=login");
			exit;
		}
	}
}