<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Management: <?php echo htmlspecialchars($course['title'] ?? 'EN2201 Entrepreneurship'); ?> - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>

    <!-- Top Full-Width Header Matching Mockup -->
    <header class="cm-top-header">
        <a href="index.php?action=provider_dashboard" class="cm-brand">
            <img src="public/images/logo.png" alt="CareerConnect" class="cm-brand-logo" onerror="this.style.display='none'">
            <div class="cm-brand-text">Career<span>Connect</span></div>
        </a>

        <div class="cm-header-right">
            <span class="cm-role-tag">Training Provider</span>

            <div class="profile-dropdown-wrapper">
                <button type="button" class="cm-profile-btn" id="profileButton">
                    <img src="public/images/user.png" alt="User" class="cm-avatar" onerror="this.src='data:image/svg+xml;utf8,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'32\' height=\'32\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'%2364748b\' stroke-width=\'2\'><path d=\'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\'></path><circle cx=\'12\' cy=\'7\' r=\'4\'></circle></svg>'">
                    <span class="cm-name"><?php echo htmlspecialchars($provider['provider_name'] ?? 'ABC Institute'); ?></span>
                    <span class="cm-arrow">▼</span>
                </button>

                <div class="cm-dropdown-menu" id="profileDropdown">
                    <div class="cm-dropdown-user">
                        <strong><?php echo htmlspecialchars($provider['provider_name'] ?? 'ABC Institute'); ?></strong>
                        <span><?php echo htmlspecialchars($provider['contact_email'] ?? $provider['email'] ?? 'trainer@careerconnect.com'); ?></span>
                    </div>
                    <a href="index.php?action=provider_dashboard" class="cm-dropdown-item">Dashboard</a>
                    <a href="index.php?action=provider_dashboard&view=courses" class="cm-dropdown-item">My Courses</a>
                    <a href="index.php?action=provider_profile" class="cm-dropdown-item">Settings</a>
                    <a href="index.php?action=logout" class="cm-dropdown-item logout">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Course Management Container -->
    <main class="cm-container">
        <!-- Title & Tabs Row -->
        <div class="cm-title-row">
            <h1 class="cm-page-title">Course Management: <?php echo htmlspecialchars($course['title'] ?? 'EN2201 Entrepreneurship'); ?></h1>
            <div class="cm-tabs-bar">
                <a href="#" class="cm-tab-link active">Course</a>
            </div>
        </div>

        <!-- Card 1: Full Course Visibility Control -->
        <div class="cm-card-visibility">
            <div class="cm-vis-left">
                <span class="cm-vis-label">Full Course Visibility:</span>
                <div class="cm-vis-select-wrapper">
                    <select class="cm-vis-select" id="courseVisibilitySelect" onchange="updateVisibilityToast()">
                        <option value="visible" <?php echo (($curriculum['visibility'] ?? 'visible') === 'visible') ? 'selected' : ''; ?>>FULL COURSE: Visible (Enabled)</option>
                        <option value="hidden" <?php echo (($curriculum['visibility'] ?? '') === 'hidden') ? 'selected' : ''; ?>>FULL COURSE: Hidden (Draft)</option>
                        <option value="archived" <?php echo (($curriculum['visibility'] ?? '') === 'archived') ? 'selected' : ''; ?>>FULL COURSE: Archived</option>
                    </select>
                    <span class="cm-vis-chevron">▼</span>
                </div>
                <span class="cm-vis-eye-icon" title="Visibility state active">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                </span>
            </div>

            <div class="cm-vis-actions">
                <button type="button" class="cm-vis-link-btn" onclick="openSettingsModal()">[Edit Course Settings]</button>
            </div>
        </div>

        <!-- Card 2: Course Overview & Progress -->
        <div class="cm-card-progress">
            <div class="cm-prog-header-row">
                <span class="cm-prog-title">Course Overview & Progress</span>
                <span class="cm-status-pill">Status: <strong><?php echo htmlspecialchars($curriculum['status'] ?? 'In-Progress'); ?></strong></span>
            </div>

            <div class="cm-progress-track">
                <div class="cm-progress-fill" style="width: <?php echo (int)($curriculum['progress_percent'] ?? 65); ?>%;">
                    PROGRESS BAR: <?php echo (int)($curriculum['progress_percent'] ?? 65); ?>% Completed
                </div>
            </div>
        </div>

        <!-- Section 1: General (Announcements, Feedback Form, etc.) -->
        <?php 
            $general = $curriculum['general'] ?? ['id' => 'sec-general', 'title' => 'General', 'is_open' => true, 'items' => []]; 
            $announcementsList = $curriculum['announcements'] ?? [];
        ?>
        <div class="cm-section-card <?php echo !empty($general['is_open']) ? 'open' : ''; ?>" id="sec-general">
            <div class="cm-section-header" onclick="toggleSection('sec-general')">
                <div class="cm-section-title-wrap">
                    <span class="cm-chevron"><?php echo !empty($general['is_open']) ? '▲' : '▼'; ?></span>
                    <span class="cm-section-name"><?php echo htmlspecialchars($general['title'] ?? 'General'); ?></span>
                </div>
                <div class="cm-section-tools" onclick="event.stopPropagation()">
                    <button type="button" class="cm-tool-btn" title="Edit General Section Name" onclick="renameSection('sec-general', '<?php echo htmlspecialchars(addslashes($general['title'] ?? 'General')); ?>')">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    </button>
                    <button type="button" class="cm-tool-btn" title="Toggle Section Visibility" onclick="toggleVisibility(this)">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                    </button>
                </div>
            </div>

            <div class="cm-section-body">
                <!-- Announcements Interactive Block -->
                <div class="cm-item-row" id="item-announcements-row" data-item-id="item-announcements">
                    <div class="cm-item-left">
                        <div class="cm-item-icon-box red">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        </div>
                        <div>
                            <span class="cm-item-name">Course Announcements</span>
                            <span class="cm-ann-count-badge" id="announcementBadgeCount"><?php echo count($announcementsList); ?> active</span>
                        </div>
                    </div>
                    <div class="cm-item-right">
                        <button type="button" class="cm-btn-post-announcement" onclick="openPostAnnouncementModal()">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>Post Announcement</span>
                        </button>
                        <button type="button" class="cm-tool-btn" onclick="toggleAnnouncementsFeed()" id="toggleAnnFeedBtn">
                            <span id="annToggleText">View Notices</span> <span id="annToggleArrow">▼</span>
                        </button>
                        <button type="button" class="cm-tool-btn" title="Edit Name" onclick="editItemPrompt(this, 'Course Announcements')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                        </button>
                        <button type="button" class="cm-tool-btn" title="Toggle Visibility" onclick="toggleItemVisibility(this)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        </button>
                    </div>
                </div>

                <!-- Live Announcements Feed -->
                <div class="cm-announcements-feed" id="announcementsFeed">
                    <div class="cm-ann-feed-header">
                        <div class="cm-ann-feed-title">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 17H2a3 3 0 0 0 3-3V9a7 7 0 0 1 14 0v5a3 3 0 0 0 3 3zm-8.27 4a2 2 0 0 1-3.46 0"></path></svg>
                            <span>Live Notices for Enrolled Students</span>
                        </div>
                        <button type="button" class="cm-tool-btn" onclick="openPostAnnouncementModal()">+ New Announcement</button>
                    </div>

                    <div class="cm-ann-list" id="announcementsListContainer">
                        <?php if (!empty($announcementsList)): ?>
                            <?php foreach ($announcementsList as $ann): ?>
                                <div class="cm-ann-card" id="<?php echo htmlspecialchars($ann['id'] ?? uniqid()); ?>">
                                    <div class="cm-ann-top">
                                        <div class="cm-ann-meta">
                                            <span class="cm-ann-pill <?php echo strtolower(preg_replace('/[^a-zA-Z]/', '', $ann['tag'] ?? 'important')); ?>"><?php echo htmlspecialchars($ann['tag'] ?? 'Update'); ?></span>
                                            <span class="cm-ann-title"><?php echo htmlspecialchars($ann['title'] ?? ''); ?></span>
                                        </div>
                                        <div class="cm-ann-actions">
                                            <span class="cm-ann-date"><?php echo htmlspecialchars($ann['date'] ?? date('M d, Y')); ?></span>
                                            <button type="button" class="cm-tool-btn delete" onclick="deleteAnnouncement('<?php echo htmlspecialchars($ann['id'] ?? ''); ?>', this)" title="Delete Announcement" aria-label="Delete">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                    <line x1="10" y1="11" x2="10" y2="17"></line>
                                                    <line x1="14" y1="11" x2="14" y2="17"></line>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>
                                    <?php if (!empty($ann['content'])): ?>
                                        <div class="cm-ann-body"><?php echo nl2br(htmlspecialchars($ann['content'])); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="cm-ann-empty" id="emptyAnnouncementsMsg">
                                <span>No announcements posted yet. Click <strong>"+ Post Announcement"</strong> to share an update with learners.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Other General Items (Feedback form, uploads, etc.) -->
                <div class="cm-items-container" id="items-sec-general">
                    <?php if (!empty($general['items'])): ?>
                        <?php foreach ($general['items'] as $item): ?>
                            <?php if (($item['type'] ?? '') === 'announcement') continue; ?>
                            <div class="cm-item-row" id="<?php echo htmlspecialchars($item['id'] ?? uniqid()); ?>" data-item-id="<?php echo htmlspecialchars($item['id'] ?? ''); ?>">
                                <div class="cm-item-left">
                                    <div class="cm-item-icon-box <?php echo htmlspecialchars($item['icon'] ?? 'blue'); ?>">
                                        <?php if (($item['type'] ?? '') === 'form'): ?>
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
                                        <?php else: ?>
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <span class="cm-item-name"><?php echo htmlspecialchars($item['title'] ?? ''); ?></span>
                                        <?php if (!empty($item['file_size'])): ?>
                                            <span class="cm-item-size-badge"><?php echo htmlspecialchars($item['file_size']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="cm-item-right">
                                    <?php if (!empty($item['has_mark_done'])): ?>
                                        <button type="button" class="cm-btn-mark-done <?php echo !empty($item['is_done']) ? 'done' : ''; ?>" onclick="toggleDone(this)"><?php echo !empty($item['is_done']) ? '✓ Done' : 'Mark as done'; ?></button>
                                    <?php endif; ?>

                                    <?php if (!empty($item['file_path'])): ?>
                                        <a href="<?php echo htmlspecialchars($item['file_path']); ?>" target="_blank" download class="cm-tool-btn" title="Download / View File">👁</a>
                                    <?php endif; ?>

                                    <button type="button" class="cm-tool-btn" title="Edit Name" onclick="editItemPrompt(this, '<?php echo htmlspecialchars(addslashes($item['title'] ?? '')); ?>')">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    </button>
                                    <button type="button" class="cm-tool-btn" title="Toggle Visibility" onclick="toggleItemVisibility(this)">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                    </button>
                                    <button type="button" class="cm-tool-btn delete" onclick="deleteCurriculumItem('<?php echo htmlspecialchars($item['id'] ?? ''); ?>', this)" title="Delete Resource" aria-label="Delete">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            <line x1="10" y1="11" x2="10" y2="17"></line>
                                            <line x1="14" y1="11" x2="14" y2="17"></line>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Upload Resource to General -->
                <div class="cm-upload-resource-row">
                    <button type="button" class="cm-btn-upload-resource" onclick="openUploadModal('sec-general', 'General')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                        <span>+ Upload File / Resource</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Section 2+: Lectures Loop (Lecture 01, Lecture 02, Lecture 03...) -->
        <div id="lecturesListContainer" class="ap ap-u-71">
            <?php if (!empty($curriculum['lectures'])): ?>
                <?php foreach ($curriculum['lectures'] as $lecIndex => $lec): ?>
                    <?php 
                        $lecId = htmlspecialchars($lec['id'] ?? 'sec-lec-' . $lecIndex);
                        $lecStatus = strtoupper($lec['status'] ?? 'UPCOMING');
                        $statusClass = strtolower($lecStatus);
                        $isOpen = !empty($lec['is_open']);
                    ?>
                    <div class="cm-section-card <?php echo $isOpen ? 'open' : ''; ?>" id="<?php echo $lecId; ?>">
                        <div class="cm-section-header" onclick="toggleSection('<?php echo $lecId; ?>')">
                            <div class="cm-section-title-wrap">
                                <span class="cm-chevron"><?php echo $isOpen ? '▲' : '▼'; ?></span>
                                <span class="cm-section-name"><?php echo htmlspecialchars($lec['title'] ?? 'Lecture'); ?></span>
                                <span class="cm-section-status-badge <?php echo $statusClass; ?>"><?php echo $lecStatus; ?></span>
                            </div>
                            <div class="cm-section-tools" onclick="event.stopPropagation()">
                                <button type="button" class="cm-tool-btn" title="Edit Lecture Title" onclick="editLectureTitle('<?php echo $lecId; ?>', '<?php echo htmlspecialchars(addslashes($lec['title'] ?? '')); ?>')">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </button>
                                <button type="button" class="cm-tool-btn" title="Toggle Lock/Active" onclick="toggleLectureLock(this)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                </button>
                                <button type="button" class="cm-tool-btn delete" title="Delete Lecture Topic" onclick="deleteLectureSection('<?php echo $lecId; ?>')">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="3 6 5 6 21 6"></polyline>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                        <line x1="10" y1="11" x2="10" y2="17"></line>
                                        <line x1="14" y1="11" x2="14" y2="17"></line>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="cm-section-body">
                            <!-- Items List inside this lecture -->
                            <div class="cm-items-container" id="items-<?php echo $lecId; ?>">
                                <?php if (!empty($lec['items'])): ?>
                                    <?php foreach ($lec['items'] as $item): ?>
                                        <div class="cm-item-row" id="<?php echo htmlspecialchars($item['id'] ?? uniqid()); ?>" data-item-id="<?php echo htmlspecialchars($item['id'] ?? ''); ?>">
                                            <div class="cm-item-left">
                                                <div class="cm-item-icon-box slate">
                                                    <?php if (($item['type'] ?? '') === 'video'): ?>
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
                                                    <?php elseif (($item['type'] ?? '') === 'assignment'): ?>
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>
                                                    <?php else: ?>
                                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <span class="cm-item-name"><?php echo htmlspecialchars($item['title'] ?? ''); ?></span>
                                                    <?php if (!empty($item['file_size'])): ?>
                                                        <span class="cm-item-size-badge"><?php echo htmlspecialchars($item['file_size']); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div class="cm-item-right">
                                                <?php if (!empty($item['file_path'])): ?>
                                                    <a href="<?php echo htmlspecialchars($item['file_path']); ?>" target="_blank" download class="cm-tool-btn" title="Download / Preview File">👁</a>
                                                <?php else: ?>
                                                    <button type="button" class="cm-tool-btn" title="Preview Content">👁</button>
                                                <?php endif; ?>

                                                <button type="button" class="cm-tool-btn" onclick="editItemPrompt(this, '<?php echo htmlspecialchars(addslashes($item['title'] ?? '')); ?>')">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                </button>
                                                <button type="button" class="cm-tool-btn" onclick="toggleItemVisibility(this)">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                                                </button>
                                                <button type="button" class="cm-tool-btn delete" onclick="deleteCurriculumItem('<?php echo htmlspecialchars($item['id'] ?? ''); ?>', this)" title="Delete Resource" aria-label="Delete">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            <line x1="10" y1="11" x2="10" y2="17"></line>
                                            <line x1="14" y1="11" x2="14" y2="17"></line>
                                        </svg>
                                    </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>

                            <!-- Upload Resource Button inside this Lecture -->
                            <div class="cm-upload-resource-row">
                                <button type="button" class="cm-btn-upload-resource" onclick="openUploadModal('<?php echo $lecId; ?>', '<?php echo htmlspecialchars(addslashes($lec['title'] ?? 'Lecture')); ?>')">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                    <span>+ Upload File / Resource to <?php echo htmlspecialchars($lec['title'] ?? 'Lecture'); ?></span>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Bottom Actions Row Matching Mockup -->
        <div class="cm-actions-footer">
            <button type="button" class="btn-add-lecture-topic" onclick="openAddLectureModal()">
                <span>+ Add New Lecture / Topic</span>
            </button>

            <a href="index.php?action=provider_dashboard&view=courses" class="btn-back-dashboard">
                <span>&lt;== Back to All Courses Dashboard</span>
            </a>
        </div>
    </main>

    <!-- Modal 1: Upload File / Resource to Lecture -->
    <div class="cm-modal-overlay" id="uploadFileModal">
        <div class="cm-modal-card">
            <div class="cm-modal-header">
                <h3 id="uploadModalTitle">Upload Resource to Lecture</h3>
                <button type="button" class="cm-modal-close" onclick="closeUploadModal()">&times;</button>
            </div>
            <form id="lectureUploadForm" action="index.php?action=manage_course<?php echo !empty($course['course_id']) ? '&id=' . (int)$course['course_id'] : ''; ?>" method="POST" onsubmit="submitLectureUpload(event)" enctype="multipart/form-data">
                <input type="hidden" name="action_type" value="upload_lecture_file">
                <input type="hidden" name="is_ajax" value="1">
                <input type="hidden" name="course_id" id="uploadCourseId" value="<?php echo (int)($course['course_id'] ?? 1); ?>">
                <input type="hidden" name="lecture_id" id="uploadLectureId" value="">

                <div class="cm-modal-body">
                    <!-- Drag & Drop Area -->
                    <div class="cm-form-group">
                        <label>Select or Drop File <span class="ap ap-u-25">*</span></label>
                        <div class="cm-file-dropzone" id="fileDropzone">
                            <input type="file" name="lecture_file" id="lectureFileInput" class="cm-dropzone-input" onchange="handleFileSelected(event)" required>
                            <div class="cm-dropzone-icon">
                                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                            </div>
                            <div class="cm-dropzone-text">Click to browse or drag and drop files here</div>
                            <div class="cm-dropzone-sub">Supported formats: PDF, DOCX, PPTX, MP4, Videos, ZIP, Slides (Max 50MB)</div>
                        </div>

                        <div class="cm-selected-file-preview" id="filePreviewBox">
                            <span id="previewFileName">filename.pdf</span>
                            <span id="previewFileSize" class="ap ap-u-72">2.4 MB</span>
                        </div>
                    </div>

                    <!-- Content Type -->
                    <div class="cm-form-group">
                        <label>Content / Resource Type</label>
                        <select name="item_type" id="uploadItemType" class="cm-form-select">
                            <option value="[Sub-Content]">[Sub-Content] (Video / Multimedia Tutorial)</option>
                            <option value="[Assignment]">[Assignment] (Task / Project Document)</option>
                            <option value="[Reading Material]">[Reading Material] (Lecture Slides / PDF Notes)</option>
                            <option value="[Lecture Notes]">[Lecture Notes] (Handouts & Summaries)</option>
                        </select>
                    </div>

                    <!-- Custom Title / Label -->
                    <div class="cm-form-group">
                        <label>Resource Title (Optional)</label>
                        <input type="text" name="item_title" id="uploadItemTitle" class="cm-form-input" placeholder="e.g. Business Model Canvas Video">
                        <span class="ap ap-u-58">If left blank, file name will be used automatically.</span>
                    </div>

                    <!-- Upload Progress Bar (during upload) -->
                    <div id="uploadProgressBarBox" class="ap ap-u-73">
                        <div id="uploadStatusText" class="ap ap-u-74">Uploading file...</div>
                        <div class="ap ap-u-75">
                            <div id="uploadProgressBar" class="ap ap-u-76"></div>
                        </div>
                    </div>
                </div>

                <div class="cm-modal-footer">
                    <button type="button" class="cm-btn-secondary" onclick="closeUploadModal()">Cancel</button>
                    <button type="submit" class="cm-btn-primary" id="btnSubmitUpload">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                        <span>Upload File</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Edit Course Settings -->
    <div class="cm-modal-overlay" id="settingsModal">
        <div class="cm-modal-card">
            <div class="cm-modal-header">
                <h3>Edit Course Settings</h3>
                <button type="button" class="cm-modal-close" onclick="closeSettingsModal()">&times;</button>
            </div>
            <form action="index.php?action=manage_course<?php echo !empty($course['course_id']) ? '&id='.$course['course_id'] : ''; ?>" method="POST">
                <div class="cm-modal-body">
                    <?php if (!empty($course['course_id'])): ?>
                        <input type="hidden" name="course_id" value="<?php echo $course['course_id']; ?>">
                    <?php endif; ?>

                    <div class="cm-form-group">
                        <label>Course Title <span class="ap ap-u-25">*</span></label>
                        <input type="text" name="title" class="cm-form-input" value="<?php echo htmlspecialchars($course['title'] ?? ''); ?>" required>
                    </div>

                    <div class="cm-form-group">
                        <label>Category <span class="ap ap-u-25">*</span></label>
                        <input type="text" name="category" class="cm-form-input" value="<?php echo htmlspecialchars($course['category'] ?? ''); ?>" required>
                    </div>

                    <div class="ap ap-u-77">
                        <div class="cm-form-group">
                            <label>Duration</label>
                            <input type="text" name="duration" class="cm-form-input" value="<?php echo htmlspecialchars($course['duration'] ?? ''); ?>">
                        </div>
                        <div class="cm-form-group">
                            <label>Course Fee (LKR)</label>
                            <input type="number" step="0.01" name="fee" class="cm-form-input" value="<?php echo htmlspecialchars($course['fee'] ?? '0.00'); ?>">
                        </div>
                    </div>

                    <div class="cm-form-group">
                        <label>Course Description</label>
                        <textarea name="description" class="cm-form-textarea" rows="4"><?php echo htmlspecialchars($course['description'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="cm-modal-footer">
                    <button type="button" class="cm-btn-secondary" onclick="closeSettingsModal()">Cancel</button>
                    <button type="submit" class="cm-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 3: Add New Lecture / Topic -->
    <div class="cm-modal-overlay" id="addLectureModal">
        <div class="cm-modal-card">
            <div class="cm-modal-header">
                <h3>Add New Lecture / Topic</h3>
                <button type="button" class="cm-modal-close" onclick="closeAddLectureModal()">&times;</button>
            </div>
            <div class="cm-modal-body">
                <div class="cm-form-group">
                    <label>Lecture / Module Title <span class="ap ap-u-25">*</span></label>
                    <input type="text" id="newLectureTitle" class="cm-form-input" placeholder="e.g. Lecture 04 - Financial Projections & Pitching" required>
                </div>

                <div class="cm-form-group">
                    <label>Initial Status</label>
                    <select id="newLectureStatus" class="cm-form-select">
                        <option value="UPCOMING">Upcoming</option>
                        <option value="ACTIVE">Active</option>
                        <option value="LOCKED">Locked</option>
                    </select>
                </div>
            </div>
            <div class="cm-modal-footer">
                <button type="button" class="cm-btn-secondary" onclick="closeAddLectureModal()">Cancel</button>
                <button type="button" class="cm-btn-primary" onclick="confirmAddLecture()">Add Topic</button>
            </div>
        </div>
    </div>

    <!-- Modal 4: Post Course Announcement -->
    <div class="cm-modal-overlay" id="postAnnouncementModal">
        <div class="cm-modal-card">
            <div class="cm-modal-header">
                <h3>📢 Post Course Announcement</h3>
                <button type="button" class="cm-modal-close" onclick="closePostAnnouncementModal()">&times;</button>
            </div>
            <form id="postAnnouncementForm" action="index.php?action=manage_course<?php echo !empty($course['course_id']) ? '&id=' . (int)$course['course_id'] : ''; ?>" method="POST" onsubmit="submitPostAnnouncement(event)">
                <input type="hidden" name="action_type" value="add_announcement">
                <input type="hidden" name="is_ajax" value="1">
                <input type="hidden" name="course_id" value="<?php echo (int)($course['course_id'] ?? 1); ?>">

                <div class="cm-modal-body">
                    <div class="cm-form-group">
                        <label>Announcement Title <span class="ap ap-u-25">*</span></label>
                        <input type="text" name="announcement_title" id="announcementTitleInput" class="cm-form-input" placeholder="e.g. Assignment 1 Submission Deadline Extended" required>
                    </div>

                    <div class="cm-form-group">
                        <label>Category / Priority Tag</label>
                        <select name="announcement_tag" id="announcementTagInput" class="cm-form-select">
                            <option value="Important">Important</option>
                            <option value="General Update">General Update</option>
                            <option value="Urgent">Urgent</option>
                            <option value="Assignment / Task">Assignment / Task</option>
                            <option value="Exam & Schedule">Exam & Schedule</option>
                        </select>
                    </div>

                    <div class="cm-form-group">
                        <label>Announcement Details / Message <span class="ap ap-u-25">*</span></label>
                        <textarea name="announcement_content" id="announcementContentInput" class="cm-form-textarea" rows="4" placeholder="Write your announcement details for students enrolled in this course..." required></textarea>
                    </div>

                    <div class="ap ap-u-78">
                        <input type="checkbox" id="notifyLearners" checked class="ap ap-u-79">
                        <label for="notifyLearners" class="ap ap-u-80">Send email & portal notification to all enrolled learners</label>
                    </div>
                </div>

                <div class="cm-modal-footer">
                    <button type="button" class="cm-btn-secondary" onclick="closePostAnnouncementModal()">Cancel</button>
                    <button type="submit" class="cm-btn-primary" id="btnSubmitAnnouncement">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        <span>Publish Announcement</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>window.CM_COURSE_ID = <?php echo (int)($course['course_id'] ?? 1); ?>;</script>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
    <script src="public/js/course_management.js?v=<?php echo time(); ?>"></script>
</body>
</html>
