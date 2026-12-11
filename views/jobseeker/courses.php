<?php
$activePage = 'courses';
require __DIR__ . '/partials/jobseeker_navbar.php';
require __DIR__ . '/partials/jobseeker_header.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$selectedCategory = isset($_GET['category']) ? trim($_GET['category']) : '';
$courses = array();
$categories = array();
$dbError = '';

try {
    $dbPath = __DIR__ . '/../config/Database.php';
    if (!file_exists($dbPath)) {
        $dbPath = __DIR__ . '/../../config/Database.php';
    }
    require_once $dbPath;

    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        throw new Exception("Database connection failed.");
    }

    // Fetch distinct categories from the course table for the filter dropdown
    $catStmt = $db->query("SELECT DISTINCT category FROM course WHERE category IS NOT NULL AND TRIM(category) <> '' ORDER BY category ASC");
    if ($catStmt) {
        $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // Build query against the course table
    $sql = "SELECT c.course_id,
                   c.provider_id,
                   c.title,
                   c.category,
                   c.duration,
                   c.fee,
                   c.description,
                   c.created_at
            FROM course c
            WHERE 1=1";
    $params = array();

    if ($search !== '') {
        $sql .= " AND (
                    LOWER(COALESCE(c.title, '')) LIKE :search
                    OR LOWER(COALESCE(c.category, '')) LIKE :search
                    OR LOWER(COALESCE(c.duration, '')) LIKE :search
                    OR LOWER(COALESCE(c.description, '')) LIKE :search
                  )";
        $params[':search'] = '%' . strtolower($search) . '%';
    }

    if ($selectedCategory !== '') {
        $sql .= " AND c.category = :category";
        $params[':category'] = $selectedCategory;
    }

    $sql .= " ORDER BY c.created_at DESC, c.course_id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $dbError = $e->getMessage();
    error_log("courses.php DB Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Courses - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=2.0">
    <style>
        .course-filter-form {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1rem;
            align-items: center;
        }
        .course-search-input,
        .course-category-select {
            width: 100%;
            padding: 0.7rem 1rem;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 0.95rem;
        }
        .course-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 1.5rem;
            margin-top: 1.25rem;
            align-items: stretch;
        }
        .course-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            padding: 1.65rem;
            border-radius: 12px;
            display: grid;
            grid-template-rows: auto auto auto 1fr auto;
            row-gap: 0.85rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .course-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
        }
        .course-title {
            margin: 0;
            font-size: 1.2rem;
            line-height: 1.35;
            color: #0f172a;
            font-weight: 700;
        }
        .course-category-row {
            display: flex;
            align-items: flex-start;
            min-height: 44px;
        }
        .course-category-badge {
            display: inline-block;
            background-color: rgba(2, 86, 208, 0.09);
            color: #0256d0;
            border: 1px solid rgba(2, 86, 208, 0.2);
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.3rem 0.7rem;
            border-radius: 6px;
            line-height: 1.35;
        }
        .course-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 1rem;
            color: #475569;
            font-size: 0.9rem;
            font-weight: 600;
            padding: 0.7rem 0;
            border-top: 1px solid #f1f5f9;
            border-bottom: 1px solid #f1f5f9;
        }
        .course-meta span {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .course-desc {
            color: #334155;
            font-size: 0.92rem;
            line-height: 1.55;
            margin: 0;
            align-self: start;
        }
        .course-card-footer {
            margin-top: 0.25rem;
        }
        .db-error-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

    <!-- Main Content Container -->
    <div class="container">

        <!-- Welcome Banner -->
        <div class="welcome-card">
            <div>
                <h1>Explore Professional Courses</h1>
                <p>Enhance your skills with certified courses from top training providers.</p>
            </div>
        </div>

        <!-- Search and Filter Card -->
        <div class="section-card">
            <h2>Search Courses</h2>
            <form action="index.php" method="GET" class="course-filter-form">
                <input type="hidden" name="action" value="browse_courses">

                <div style="flex: 2; min-width: 220px;">
                    <input
                        type="text"
                        name="search"
                        class="course-search-input"
                        placeholder="Search by course title, category, or description..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                </div>

                <div style="flex: 1; min-width: 180px;">
                    <select name="category" class="course-category-select">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= htmlspecialchars($cat) ?>" <?= ($selectedCategory === $cat) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn">Search</button>
                <a href="index.php?action=browse_courses" class="btn btn-secondary">Reset</a>
            </form>
        </div>

        <!-- Available Courses Grid -->
        <div class="section-card">
            <h2>Available Courses (<?= count($courses) ?>)</h2>

            <?php if ($dbError !== ''): ?>
                <div class="db-error-box">
                    <strong>Database Error:</strong> <?= htmlspecialchars($dbError) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($courses)): ?>
                <div class="course-grid">
                    <?php foreach ($courses as $c): ?>
                        <?php
                            $courseId = isset($c['course_id']) ? (int)$c['course_id'] : 0;
                            $title = !empty($c['title']) ? $c['title'] : 'Untitled Course';
                            $category = !empty($c['category']) ? $c['category'] : 'General';
                            $duration = !empty($c['duration']) ? $c['duration'] : 'Not Specified';
                            $fee = isset($c['fee']) && $c['fee'] !== '' ? (is_numeric($c['fee']) ? 'Rs. ' . number_format((float)$c['fee'], 2) : $c['fee']) : 'Free / Not Specified';
                            $description = !empty($c['description']) ? $c['description'] : 'No description provided.';
                        ?>
                        <div class="course-card">
                            <h3 class="course-title"><?= htmlspecialchars($title) ?></h3>

                            <div class="course-category-row">
                                <span class="course-category-badge"><?= htmlspecialchars($category) ?></span>
                            </div>

                            <div class="course-meta">
                                <span>⏱️ <?= htmlspecialchars($duration) ?></span>
                                <span>💵 <?= htmlspecialchars($fee) ?></span>
                            </div>

                            <p class="course-desc"><?= htmlspecialchars($description) ?></p>

                            <div class="course-card-footer">
                                <a href="index.php?action=enroll_course&id=<?= $courseId ?>" class="btn" style="width: 100%; text-align: center;">
                                    🎓 Enroll Now
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <h3>No courses found matching your criteria.</h3>
                    <p style="margin-top: 0.5rem;">Try adjusting your search keyword or clearing filters.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>