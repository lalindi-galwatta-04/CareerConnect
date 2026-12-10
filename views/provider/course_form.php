<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $course ? 'Edit Course' : 'Add New Course'; ?> - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
    $providerActivePage = !$course ? 'add_course' : 'courses';
    $providerSidebarVariant = 'main';
    $providerShowAddCourseSub = true;
    $providerHeaderClass = 'top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <div class="container provider-page">
        <div class="ap ap-u-65">
            <div class="card auth-card">
                <h2><?php echo $course ? 'Edit Course Details' : 'Add New Training Course'; ?></h2>
                <p class="ap ap-u-66">
                    <?php echo $course ? 'Update the details and syllabus for this offering.' : 'Provide the course details below to publish a new training offering.'; ?>
                </p>

                <form action="index.php?action=manage_course<?php echo $course ? '&id=' . (int)$course['course_id'] : '&mode=new'; ?>" method="POST">
                    <input type="hidden" name="action_type" value="<?php echo $course ? 'update_course_details' : 'create_course'; ?>">
                    <?php if ($course): ?>
                        <input type="hidden" name="course_id" value="<?php echo (int)$course['course_id']; ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label>Course Title <span class="required">*</span></label>
                        <input type="text" name="title" value="<?php echo htmlspecialchars($course['title'] ?? ''); ?>" placeholder="e.g. Full-Stack Web Development Bootcamp" required>
                    </div>

                    <?php
                        $catVal = '';
                        $specVal = '';
                        if (!empty($course['category'])) {
                            if (strpos($course['category'], ' - ') !== false) {
                                $parts = explode(' - ', $course['category'], 2);
                                $catVal = trim($parts[0]);
                                $specVal = trim($parts[1]);
                            } elseif (strpos($course['category'], ' / ') !== false) {
                                $parts = explode(' / ', $course['category'], 2);
                                $catVal = trim($parts[0]);
                                $specVal = trim($parts[1]);
                            } else {
                                $catVal = trim($course['category']);
                            }
                        }
                    ?>
                    <input type="hidden" name="category" id="combinedCategory" value="<?php echo htmlspecialchars($course['category'] ?? ''); ?>">

                    <div class="ap ap-u-67">
                        <div class="form-group">
                            <label>Category <span class="required">*</span></label>
                            <input type="text" id="categoryInput" value="<?php echo htmlspecialchars($catVal); ?>" placeholder="e.g. Information Technology" required>
                        </div>

                        <div class="form-group">
                            <label>Specialization <span class="required">*</span></label>
                            <input type="text" id="specializationInput" value="<?php echo htmlspecialchars($specVal); ?>" placeholder="e.g. Web Development" required>
                        </div>
                    </div>

                    <div class="ap ap-u-67">
                        <div class="form-group">
                            <label>Duration <span class="required">*</span></label>
                            <input type="text" name="duration" id="durationInput" value="<?php echo htmlspecialchars($course['duration'] ?? ''); ?>" placeholder="e.g. 6 Weeks, 3 Months" required>
                        </div>

                        <div class="form-group">
                            <label>Course Fee (LKR) <span class="required">*</span></label>
                            <input type="number" step="0.01" min="0" name="fee" value="<?php echo htmlspecialchars($course['fee'] ?? '0.00'); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Description & Syllabus Outline <span class="required">*</span></label>
                        <textarea name="description" rows="5" placeholder="Detail course objectives, prerequisites, and module breakdowns..." required><?php echo htmlspecialchars($course['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="ap ap-u-68">
                        <a href="index.php?action=provider_dashboard&view=courses" class="btn btn-secondary ap ap-u-69">Cancel</a>
                        <button type="submit" class="btn ap ap-u-70"><?php echo $course ? 'Save Changes' : 'Publish Course'; ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            const categoryInput = document.getElementById('categoryInput');
            const specializationInput = document.getElementById('specializationInput');
            const durationInput = document.getElementById('durationInput');
            const combinedCategory = document.getElementById('combinedCategory');

            if (!categoryInput.value.trim()) {
                e.preventDefault();
                alert('Please provide the course category.');
                categoryInput.focus();
                return;
            }

            if (!specializationInput.value.trim()) {
                e.preventDefault();
                alert('Please provide the course specialization.');
                specializationInput.focus();
                return;
            }

            if (!durationInput.value.trim()) {
                e.preventDefault();
                alert('Please provide the course duration before submitting.');
                durationInput.focus();
                return;
            }

            // Combine Category and Specialization
            const cat = categoryInput.value.trim();
            const spec = specializationInput.value.trim();
            combinedCategory.value = spec ? (cat + ' - ' + spec) : cat;
        });
    </script>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
</body>
</html>