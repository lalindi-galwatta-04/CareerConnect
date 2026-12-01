<?php

class CompanyModel {
	private $conn;

	public function __construct($db) {
		$this->conn = $db;
	}

	public function getProfile($user_id) {
		$query = "SELECT c.*, u.email, u.phone_number
				  FROM Company c
				  JOIN User u ON c.user_id = u.user_id
				  WHERE c.user_id = :user_id";

		$stmt = $this->conn->prepare($query);

		$stmt->execute([
			':user_id' => $user_id
		]);

		return $stmt->fetch();
	}

	public function updateProfile($user_id, $name, $industry, $website, $location, $description) {
		$query = "UPDATE Company
				  SET company_name = :name,
					  industry = :industry,
					  website = :website,
					  location = :location,
					  description = :description
				  WHERE user_id = :user_id";

		$stmt = $this->conn->prepare($query);

		return $stmt->execute([
			':name' => $name,
			':industry' => $industry,
			':website' => $website,
			':location' => $location,
			':description' => $description,
			':user_id' => $user_id
		]);
	}

	public function getJobsByCompany($company_id) {
		$query = "SELECT
					j.*,
					COUNT(ja.application_id) AS total_applications
				  FROM Job_posting j
				  LEFT JOIN Job_application ja
				  ON j.job_id = ja.job_id
				  WHERE j.company_id = :company_id
				  GROUP BY j.job_id
				  ORDER BY j.created_at DESC";
		$stmt = $this->conn->prepare($query);

		$stmt->execute([
			':company_id' => $company_id
		]);

		return $stmt->fetchAll();
	}

	public function getJobById($job_id, $company_id) {
		$query = "SELECT *
				  FROM Job_posting
				  WHERE job_id = :job_id
				  AND company_id = :company_id";

		$stmt = $this->conn->prepare($query);

		$stmt->execute([
			':job_id' => $job_id,
			':company_id' => $company_id
		]);

		return $stmt->fetch();
	}

	public function createJob(
		$company_id,
		$title,
		$job_type,
		$location,
		$salary,
		$description,
		$requirements,
		$opening_date,
		$closing_date,
		$status,
		$flyer
	) {
		$query = "INSERT INTO Job_posting
				  (
					company_id,
					title,
					job_type,
					location,
					salary_range,
					description,
					requirements,
					opening_date,
					closing_date,
					status,
					flyer
				  )
				  VALUES
				  (
					:company_id,
					:title,
					:job_type,
					:location,
					:salary,
					:description,
					:requirements,
					:opening_date,
					:closing_date,
					:status,
					:flyer
				  )";

		$stmt = $this->conn->prepare($query);

		return $stmt->execute([
			':company_id' => $company_id,
			':title' => $title,
			':job_type' => $job_type,
			':location' => $location,
			':salary' => $salary,
			':description' => $description,
			':requirements' => $requirements,
			':opening_date' => $opening_date,
			':closing_date' => $closing_date,
			':status' => $status,
			':flyer' => $flyer
		]);
	}

	public function updateJob(
		$job_id,
		$company_id,
		$title,
		$job_type,
		$location,
		$salary,
		$description,
		$requirements,
		$opening_date,
		$closing_date,
		$flyer
	) {
		$query = "UPDATE Job_posting
				  SET title = :title,
					  job_type = :job_type,
					  location = :location,
					  salary_range = :salary,
					  description = :description,
					  requirements = :requirements,
					  opening_date = :opening_date,
					  closing_date = :closing_date,
					  flyer = :flyer
				  WHERE job_id = :job_id
				  AND company_id = :company_id";

		$stmt = $this->conn->prepare($query);

		return $stmt->execute([
			':title' => $title,
			':job_type' => $job_type,
			':location' => $location,
			':salary' => $salary,
			':description' => $description,
			':requirements' => $requirements,
			':opening_date' => $opening_date,
			':closing_date' => $closing_date,
			':flyer' => $flyer,
			':job_id' => $job_id,
			':company_id' => $company_id
		]);
	}

	public function updateJobStatus($job_id, $company_id, $status) {
		$query = "UPDATE Job_posting
				  SET status = :status
				  WHERE job_id = :job_id
				  AND company_id = :company_id";

		$stmt = $this->conn->prepare($query);

		return $stmt->execute([
			':status' => $status,
			':job_id' => $job_id,
			':company_id' => $company_id
		]);
	}

	public function deleteJob($job_id, $company_id) {
		$query = "DELETE FROM Job_posting
				  WHERE job_id = :job_id
				  AND company_id = :company_id";

		$stmt = $this->conn->prepare($query);

		return $stmt->execute([
			':job_id' => $job_id,
			':company_id' => $company_id
		]);
	}

	public function getCompanyMetrics($company_id) {
		$query = "SELECT
					COUNT(DISTINCT ja.application_id) AS total_applications,

					COUNT(DISTINCT CASE
						WHEN j.status = 'posted'
						AND j.opening_date <= CURDATE()
						AND j.closing_date >= CURDATE()
						THEN j.job_id
					END) AS active_jobs,

					COUNT(DISTINCT CASE
						WHEN j.status = 'posted'
						THEN j.job_id
					END) AS posted_jobs,

					COUNT(DISTINCT CASE
						WHEN j.status = 'draft'
						THEN j.job_id
					END) AS drafted_jobs

				  FROM Job_posting j
				  LEFT JOIN Job_application ja
				  ON j.job_id = ja.job_id
				  WHERE j.company_id = :company_id";

		$stmt = $this->conn->prepare($query);

		$stmt->execute([
			':company_id' => $company_id
		]);

		return $stmt->fetch();
	}

public function getApplicationTrends($company_id) {

    $query = "SELECT
                YEAR(applied_at) AS application_year,
                MONTH(applied_at) AS application_month,
                COUNT(*) AS total
              FROM Job_application ja
              INNER JOIN Job_posting jp
                ON ja.job_id = jp.job_id
              WHERE jp.company_id = :company_id
                AND ja.applied_at >= DATE_FORMAT(
                    DATE_SUB(CURDATE(), INTERVAL 5 MONTH),
                    '%Y-%m-01'
                )
                AND ja.applied_at < DATE_ADD(
                    LAST_DAY(CURDATE()),
                    INTERVAL 1 DAY
                )
              GROUP BY YEAR(applied_at), MONTH(applied_at)
              ORDER BY application_year, application_month";

    $stmt = $this->conn->prepare($query);

    $stmt->execute([
        ':company_id' => $company_id
    ]);

    return $stmt->fetchAll();
}


public function getApplicationStatusCounts($company_id) {

    $query = "SELECT
                ja.status,
                COUNT(*) AS total
              FROM Job_application ja
              INNER JOIN Job_posting jp
                ON ja.job_id = jp.job_id
              WHERE jp.company_id = :company_id
              GROUP BY ja.status";

    $stmt = $this->conn->prepare($query);

    $stmt->execute([
        ':company_id' => $company_id
    ]);

    return $stmt->fetchAll();
}


public function getApplicationsByJob($company_id) {

    $query = "SELECT
                jp.job_id,
                jp.title,
                COUNT(ja.application_id) AS total_applications
              FROM Job_posting jp
              LEFT JOIN Job_application ja
                ON jp.job_id = ja.job_id
              WHERE jp.company_id = :company_id
              GROUP BY jp.job_id, jp.title
              ORDER BY total_applications DESC, jp.title ASC
              LIMIT 5";

    $stmt = $this->conn->prepare($query);

    $stmt->execute([
        ':company_id' => $company_id
    ]);

    return $stmt->fetchAll();
}

		public function getApplicationDetails($application_id, $company_id) {
		$query = "SELECT
					ja.application_id,
					ja.status,
					ja.applied_at,

					jp.title AS job_title,

					js.user_id AS job_seeker_id,
					js.first_name,
					js.last_name,
					CONCAT_WS(' ', js.first_name, js.last_name) AS candidate_name,
					js.skills,
					js.education_level,
					js.years_of_experience,

					u.email,
					u.phone_number

				  FROM Job_application ja

				  INNER JOIN Job_posting jp
					ON ja.job_id = jp.job_id

				  INNER JOIN Job_seeker js
					ON ja.job_seeker_id = js.user_id

				  INNER JOIN User u
					ON js.user_id = u.user_id

				  WHERE ja.application_id = :application_id
				  AND jp.company_id = :company_id";

		$stmt = $this->conn->prepare($query);

		$stmt->execute([
			':application_id' => $application_id,
			':company_id' => $company_id
		]);

		return $stmt->fetch();
	}


public function getApplicationsByCompany($company_id) {

    $query = "SELECT
                ja.application_id,
                ja.status,
                ja.applied_at,
                jp.title AS job_title,
                CONCAT_WS(' ', js.first_name, js.last_name) AS name,
                u.email

              FROM Job_application ja

              INNER JOIN Job_posting jp
                ON ja.job_id = jp.job_id

              INNER JOIN Job_seeker js
                ON ja.job_seeker_id = js.user_id

              INNER JOIN User u
                ON js.user_id = u.user_id

              WHERE jp.company_id = :company_id

              ORDER BY ja.applied_at DESC";

    $stmt = $this->conn->prepare($query);

    $stmt->execute([
        ':company_id' => $company_id
    ]);

    return $stmt->fetchAll();
}


public function getApplicationMetrics($company_id) {

    $query = "SELECT
                COUNT(ja.application_id) AS total_applications,

                COALESCE(SUM(
                    CASE WHEN ja.status = 'pending'
                    THEN 1 ELSE 0 END
                ), 0) AS pending,

                COALESCE(SUM(
                    CASE WHEN ja.status = 'shortlisted'
                    THEN 1 ELSE 0 END
                ), 0) AS shortlisted,

                COALESCE(SUM(
    CASE WHEN ja.status = 'reviewed'
    THEN 1 ELSE 0 END
), 0) AS reviewed,

				COALESCE(SUM(
    CASE WHEN ja.status = 'interview_scheduled'
    THEN 1 ELSE 0 END
), 0) AS interview_scheduled,

				COALESCE(SUM(
                    CASE WHEN ja.status = 'rejected'
                    THEN 1 ELSE 0 END
                ), 0) AS rejected

              FROM Job_application ja

              INNER JOIN Job_posting jp
                ON ja.job_id = jp.job_id

              WHERE jp.company_id = :company_id";

    $stmt = $this->conn->prepare($query);

    $stmt->execute([
        ':company_id' => $company_id
    ]);

    return $stmt->fetch();
}


	public function updateApplicationStatus($application_id, $company_id, $status) {

		$allowedStatuses = [
			'pending',
			'reviewed',
			'shortlisted',
			'interview_scheduled',
			'rejected'
		];

		if (!in_array($status, $allowedStatuses, true)) {
			return false;
		}

		$query = "UPDATE Job_application ja

				  INNER JOIN Job_posting jp
					ON ja.job_id = jp.job_id

				  SET ja.status = :status

				  WHERE ja.application_id = :application_id
				  AND jp.company_id = :company_id";

		$stmt = $this->conn->prepare($query);

		return $stmt->execute([
			':status' => $status,
			':application_id' => $application_id,
			':company_id' => $company_id
		]);
	}
}