<?php
$activePage = 'jobs';
require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';

$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$jobs = array();
$dbError = '';

try {
    $dbConfigPath = __DIR__ . '/../config/Database.php';
    if (!file_exists($dbConfigPath)) {
        $dbConfigPath = __DIR__ . '/../../config/Database.php';
    }
    require_once $dbConfigPath;

    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception("Database connection failed.");
    }

    $sql = "SELECT jp.job_id,
                   jp.company_id,
                   jp.title,
                   jp.job_type,
                   jp.location,
                   jp.salary_range,
                   jp.description,
                   jp.requirements,
                   jp.opening_date,
                   jp.closing_date,
                   jp.created_at,
                   jp.status,
                   COALESCE(c.company_name, 'Company Confidential') AS company_name
            FROM job_posting jp
            LEFT JOIN company c ON jp.company_id = c.user_id
            WHERE jp.status = 'posted'";
    $params = array();

    if ($keyword !== '') {
        $cleanKeyword = str_replace(array('-', ' '), '', strtolower($keyword));
        $sql .= " AND (
                    LOWER(COALESCE(jp.title, '')) LIKE :keyword
                    OR LOWER(COALESCE(jp.description, '')) LIKE :keyword
                    OR LOWER(COALESCE(jp.requirements, '')) LIKE :keyword
                    OR LOWER(COALESCE(jp.location, '')) LIKE :keyword
                    OR LOWER(COALESCE(jp.salary_range, '')) LIKE :keyword
                    OR LOWER(COALESCE(c.company_name, '')) LIKE :keyword
                    OR LOWER(COALESCE(jp.job_type, '')) LIKE :keyword
                    OR REPLACE(REPLACE(LOWER(COALESCE(jp.job_type, '')), '-', ''), ' ', '') LIKE :cleanKeyword
                  )";
        $params[':keyword'] = '%' . strtolower($keyword) . '%';
        $params[':cleanKeyword'] = '%' . $cleanKeyword . '%';
    }

    $sql .= " ORDER BY jp.created_at DESC, jp.job_id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $dbError = $e->getMessage();
    error_log("job_posting.php DB Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Postings - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=2.0">
    <style>
        .search-bar {
            display: flex;
            gap: 10px;
            margin-top: 1rem;
        }
        .search-bar input {
            flex: 1;
            padding: 0.75rem 1rem;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 1rem;
        }
        .job-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        .job-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .job-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .job-title {
            font-size: 1.25rem;
            color: #0f172a;
            margin-bottom: 0.25rem;
        }
        .company-name {
            color: #64748b;
            font-weight: 500;
            margin-bottom: 0.75rem;
        }
        .job-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 0.85rem;
        }
        .badge {
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
        }
        .badge-type {
            background-color: rgba(2, 86, 208, 0.1);
            color: #0256d0;
            border: 1px solid rgba(2, 86, 208, 0.2);
        }
        .badge-duration {
            background-color: rgba(100, 116, 139, 0.1);
            color: #475569;
            border: 1px solid rgba(100, 116, 139, 0.2);
        }
        .badge-status {
            background-color: rgba(22, 163, 74, 0.1);
            color: #15803d;
            border: 1px solid rgba(22, 163, 74, 0.2);
        }
        .job-details-list {
            font-size: 0.88rem;
            color: #334155;
            margin-bottom: 0.9rem;
            line-height: 1.5;
        }
        .job-details-list p {
            margin: 0.25rem 0;
        }
        .job-desc {
            color: #334155;
            font-size: 0.92rem;
            margin-bottom: 0.75rem;
        }
        .job-meta-footer {
            font-size: 0.78rem;
            color: #64748b;
            margin-top: 0.75rem;
            padding-top: 0.6rem;
            border-top: 1px solid #f1f5f9;
        }
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #64748b;
        }
        .db-error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 0.85rem 1rem;
            border-radius: 6px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Job Postings</h1>
            <p style="color: #64748b;">Browse active job postings directly from our database.</p>

            <form action="index.php" method="GET" class="search-bar">
                <input type="hidden" name="action" value="job_search">
                <input type="text" name="q" placeholder="Search by job title, location, keywords, or job type (Full-Time, Part-Time)..." value="<?= htmlspecialchars($keyword) ?>">
                <button type="submit" class="btn">Search</button>
            </form>
        </div>

        <div class="section-card">
            <h2>Available Job Postings (<?= count($jobs) ?>)</h2>

            <?php if ($dbError !== ''): ?>
                <div class="db-error-box">
                    <strong>Database Error:</strong> <?= htmlspecialchars($dbError) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($jobs)): ?>
                <div class="job-grid">
                    <?php foreach ($jobs as $job): ?>
                        <?php
                            $jobId = isset($job['job_id']) ? (int)$job['job_id'] : 0;
                            $companyId = isset($job['company_id']) ? (int)$job['company_id'] : 0;
                            $title = !empty($job['title']) ? $job['title'] : 'Untitled Position';
                            $companyName = !empty($job['company_name']) ? $job['company_name'] : 'Company Confidential';
                            $jobType = !empty($job['job_type']) ? $job['job_type'] : 'Not Specified';
                            $location = !empty($job['location']) ? $job['location'] : 'Not Specified';
                            $salaryRange = !empty($job['salary_range']) ? $job['salary_range'] : 'Not Disclosed';
                            $description = !empty($job['description']) ? $job['description'] : 'No description provided.';
                            $requirements = !empty($job['requirements']) ? $job['requirements'] : 'Not Specified';
                            $openingDate = !empty($job['opening_date']) ? date('M d, Y', strtotime($job['opening_date'])) : 'N/A';
                            $closingDate = !empty($job['closing_date']) ? date('M d, Y', strtotime($job['closing_date'])) : 'Open Until Filled';
                            $createdAt = !empty($job['created_at']) ? date('M d, Y', strtotime($job['created_at'])) : 'N/A';
                            $status = !empty($job['status']) ? ucfirst($job['status']) : 'Posted';

                            if (!empty($job['closing_date'])) {
                                $closingTs = strtotime($job['closing_date']);
                                $daysLeft = (int)ceil(($closingTs - time()) / 86400);
                                $durationText = $openingDate . ' – ' . $closingDate . ($daysLeft > 0 ? " ({$daysLeft}d left)" : " (Closed)");
                            } else {
                                $durationText = 'Opens: ' . $openingDate . ' | Open Until Filled';
                            }
                        ?>
                        <div class="job-card">
                            <div>
                                <h3 class="job-title"><?= htmlspecialchars($title) ?></h3>
                                <div class="company-name"><?= htmlspecialchars($companyName) ?> (Job #<?= $jobId ?> | Company #<?= $companyId ?>)</div>

                                <div class="job-badges">
                                    <span class="badge badge-type">💼 <?= htmlspecialchars($jobType) ?></span>
                                    <span class="badge badge-duration">⏳ <?= htmlspecialchars($durationText) ?></span>
                                    <span class="badge badge-status">📌 <?= htmlspecialchars($status) ?></span>
                                </div>

                                <div class="job-details-list">
                                    <p><strong>Location:</strong> <?= htmlspecialchars($location) ?></p>
                                    <p><strong>Salary Range:</strong> <?= htmlspecialchars($salaryRange) ?></p>
                                    <p><strong>Application Period:</strong> <?= htmlspecialchars($openingDate) ?> – <?= htmlspecialchars($closingDate) ?></p>
                                    <p><strong>Requirements:</strong> <?= htmlspecialchars($requirements) ?></p>
                                </div>

                                <p class="job-desc"><strong>Description:</strong> <?= htmlspecialchars($description) ?></p>

                                <div class="job-meta-footer">
                                    Created on: <?= htmlspecialchars($createdAt) ?>
                                </div>
                            </div>

                            <div style="margin-top: 1rem;">
                                <a href="index.php?action=job_details&id=<?= $jobId ?>" class="btn" style="width: 100%; text-align: center;">View Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No job postings found</h3>
                    <p style="margin-top: 0.5rem;">Try clearing your search query or check back later for new openings.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>