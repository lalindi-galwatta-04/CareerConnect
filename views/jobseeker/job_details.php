<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Details - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=2.0">
    <style>
        .container {
            padding-top: 30px;
        }
        .file-help-text {
            display: block;
            margin-top: 0.4rem;
            font-size: 0.82rem;
            color: var(--text-muted);
        }
    </style>
</head>
<body>
<?php
$activePage = 'jobs';
require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';
?>

    <div class="container">
        <?php if (!empty($job)): ?>
            <div class="card">
                <div class="page-header">
                    <div>
                        <h1><?= htmlspecialchars($job['title'] ?? 'Untitled Position') ?></h1>
                        <p><strong>Company:</strong> <?= htmlspecialchars($job['company_name'] ?? 'N/A') ?></p>
                    </div>
                    <a href="index.php?action=job_search" class="btn btn-secondary">Back to Job Search</a>
                </div>

                <div class="job-details">
                    <p class="mb-2"><strong>Location:</strong> <?= htmlspecialchars($job['location'] ?? 'N/A') ?></p>
                    <?php if (!empty($job['job_type'])): ?>
                        <p class="mb-2"><strong>Job Type:</strong> <?= htmlspecialchars($job['job_type']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($job['salary_range'])): ?>
                        <p class="mb-2"><strong>Salary Range:</strong> <?= htmlspecialchars($job['salary_range']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($job['requirements'])): ?>
                        <p class="mb-2"><strong>Requirements:</strong> <?= nl2br(htmlspecialchars($job['requirements'])) ?></p>
                    <?php endif; ?>
                    <p class="mt-2"><strong>Description:</strong></p>
                    <p class="mt-1"><?= nl2br(htmlspecialchars($job['description'] ?? '')) ?></p>
                </div>
            </div>

            <div class="section-card">
                <h2>Apply for this position</h2>
                <form method="POST" action="index.php?action=apply_job" enctype="multipart/form-data">
                    <input type="hidden" name="job_id" value="<?= (int)($job['job_id'] ?? 0) ?>">

                    <div class="form-group">
                        <label for="cv_file">Upload CV / Cover Letter Document (PDF, DOC, DOCX):<span class="required">*</span></label>
                        <input type="file" id="cv_file" name="cv_file" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
                        <span class="file-help-text">Accepted formats: PDF, DOC, DOCX (Max 5 MB).</span>
                    </div>

                    <div class="form-group">
                        <label for="cover_letter">Cover Letter / Notes:<span class="required">*</span></label>
                        <textarea id="cover_letter" name="cover_letter" rows="5" placeholder="Write your cover letter or notes here..." required></textarea>
                    </div>

                    <button type="submit" class="btn">Submit Application</button>
                </form>
            </div>
        <?php else: ?>
            <div class="card empty-state">
                <h3>Job not found</h3>
                <p class="mt-1 mb-2">The requested job posting could not be found.</p>
                <a href="index.php?action=job_search" class="btn">Back to Job Search</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>