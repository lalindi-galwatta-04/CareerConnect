<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Institution Profile - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php
    $providerActivePage = 'profile';
    $providerSidebarVariant = 'main';
    $providerHeaderClass = 'top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <div class="container provider-page">
        <div class="ap ap-u-118">
            <div class="card auth-card">
                <h2>Manage Institution Details</h2>
                <p class="ap ap-u-66">
                    Update your training organization's contact details, branding, and public profile.
                </p>

                <form action="index.php?action=provider_profile" method="POST">
                    <div class="form-group">
                        <label>Provider / Institution Name <span class="required">*</span></label>
                        <input type="text" name="provider_name" value="<?php echo htmlspecialchars($provider['provider_name'] ?? ''); ?>" placeholder="e.g. Tech Academy Institute" required>
                    </div>

                    <div class="ap ap-u-67">
                        <div class="form-group">
                            <label>Contact Email <span class="required">*</span></label>
                            <input type="email" name="contact_email" value="<?php echo htmlspecialchars($provider['contact_email'] ?? $provider['email']); ?>" placeholder="contact@institution.com" required>
                        </div>

                        <div class="form-group">
                            <label>Official Website</label>
                            <input type="text" name="website" value="<?php echo htmlspecialchars($provider['website'] ?? ''); ?>" placeholder="https://institution.com">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Institution Description</label>
                        <textarea name="description" rows="5" placeholder="Describe your institution's mission, accreditation, and focus areas..."><?php echo htmlspecialchars($provider['description'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="btn ap ap-u-119">Save Profile</button>
                </form>
            </div>
        </div>
    </div>

    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
</body>
</html>