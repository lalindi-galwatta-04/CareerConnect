<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses - CareerConnect</title>
    <link rel="stylesheet" href="public/css/admin&amp;provider_css.css?v=<?php echo time(); ?>">
</head>
<body>
    <!-- Left Navigation Sidebar -->
    <?php
    $providerActivePage = 'courses';
    $providerSidebarVariant = 'main';
    $providerHeaderClass = 'provider-top-header';
    include __DIR__ . '/partials/provider_sidebar.php';
    include __DIR__ . '/partials/provider_header.php';
    ?>

    <!-- Main Content Area -->
    <main class="courses-page-container">
        <div class="courses-main-card">
            <!-- Header Row -->
            <div class="courses-header-row">
                <h1 class="courses-title">My Courses</h1>
                <a href="index.php?action=manage_course&mode=new" class="btn-add-course">+ Add New Course</a>
            </div>

            <!-- Filter Controls Bar -->
            <div class="courses-filter-bar">
                <!-- Search Box -->
                <div class="courses-search-wrapper">
                    <input type="text" id="courseSearchInput" class="courses-search-input" placeholder="Search" autocomplete="off">
                </div>

                <!-- Sort By Dropdown -->
                <div class="courses-dropdown-wrapper">
                    <select id="courseSortSelect" class="courses-select">
                        <option value="last_accessed">Sort by last accessed</option>
                        <option value="title_asc">Title (A - Z)</option>
                        <option value="title_desc">Title (Z - A)</option>
                        <option value="enrollments_desc">Most Enrolled</option>
                        <option value="fee_desc">Highest Fee</option>
                    </select>
                    <span class="dropdown-chevron">▼</span>
                </div>

                <!-- View Switcher Dropdown (Card / List) -->
                <div class="courses-dropdown-wrapper">
                    <select id="courseViewSelect" class="courses-select">
                        <option value="card">Card</option>
                        <option value="list">List</option>
                    </select>
                    <span class="dropdown-chevron">▼</span>
                </div>
            </div>

            <!-- Card Grid View (Active by Default) -->
            <div class="courses-grid" id="coursesGrid">
                <?php if (empty($courses)): ?>
                    <div class="courses-empty-state" id="emptyCoursesGrid">
                        <div class="courses-empty-title">No Courses Added Yet</div>
                        <p class="courses-empty-desc">You haven't published any training courses yet. Start by adding your first course.</p>
                        <a href="index.php?action=manage_course&mode=new" class="btn-add-course">+ Add New Course</a>
                    </div>
                <?php else: ?>
                    <?php 
                    $cardIndex = 0;
                    foreach ($courses as $c): 
                        $bannerClass = 'course-banner-' . ($cardIndex % 10);
                        $cardIndex++;
                        $normalizedTitle = strtolower(trim($c['title']));
                    ?>
                        <div class="course-card" 
                             data-title="<?php echo htmlspecialchars($normalizedTitle); ?>" 
                             data-category="<?php echo htmlspecialchars(strtolower($c['category'] ?? '')); ?>"
                             data-created="<?php echo strtotime($c['created_at'] ?? 'now'); ?>" 
                             data-enrollments="<?php echo (int)($c['total_enrollments'] ?? 0); ?>" 
                             data-fee="<?php echo (float)($c['fee'] ?? 0); ?>">
                            
                            <!-- Top Colored Banner Block -->
                            <div class="course-card-banner <?php echo $bannerClass; ?>"></div>

                            <!-- Bottom White Content Block -->
                            <div class="course-card-body">
                                <div class="course-card-content ap ap-u-81" onclick="window.location.href='index.php?action=manage_course&id=<?php echo $c['course_id']; ?>'">
                                    <h2 class="course-card-title"><?php echo htmlspecialchars($c['title']); ?></h2>
                                    <div class="course-card-meta">
                                        <span class="course-card-meta-badge"><?php echo htmlspecialchars($c['category'] ?? 'Course'); ?></span>
                                        <span>•</span>
                                        <span><?php echo (int)($c['total_enrollments'] ?? 0); ?> Enrolled</span>
                                    </div>
                                </div>

                                <!-- Kebab Action Menu Trigger -->
                                <div class="course-kebab-container">
                                    <button type="button" class="course-kebab-btn" aria-label="Course actions" onclick="toggleCourseMenu(event, '<?php echo $c['course_id']; ?>')">
                                        <span class="course-kebab-dot"></span>
                                        <span class="course-kebab-dot"></span>
                                        <span class="course-kebab-dot"></span>
                                    </button>

                                    <!-- Floating Popup Action Menu -->
                                    <div class="course-action-menu" id="courseMenu-<?php echo $c['course_id']; ?>">
                                        <a href="index.php?action=manage_course&id=<?php echo $c['course_id']; ?>" class="course-action-item">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                            Course Profile & Management
                                        </a>

                                        <a href="index.php?action=manage_course&id=<?php echo $c['course_id']; ?>&mode=edit" class="course-action-item">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="12" r="3"></circle>
                                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                            </svg>
                                            Edit Details
                                        </a>

                                        <a href="index.php?action=provider_dashboard&view=roster&course_id=<?php echo $c['course_id']; ?>" class="course-action-item">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                                <circle cx="9" cy="7" r="4"></circle>
                                            </svg>
                                            Student Roster
                                        </a>

                                        <a href="index.php?action=provider_dashboard&view=grading&course_id=<?php echo $c['course_id']; ?>" class="course-action-item">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                            </svg>
                                            Grading & Results
                                        </a>

                                        <div class="course-menu-divider"></div>

                                        <?php if (($c['total_enrollments'] ?? 0) > 0): ?>
                                            <button type="button" class="course-action-item text-danger" onclick="alert('Cannot delete this course because <?php echo $c['total_enrollments']; ?> student(s) are currently enrolled.');">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                </svg>
                                                Delete Course
                                            </button>
                                        <?php else: ?>
                                            <a href="index.php?action=delete_course&id=<?php echo $c['course_id']; ?>" class="course-action-item text-danger" onclick="return confirm('Are you sure you want to delete this course?')">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                </svg>
                                                Delete Course
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- List View (Alternative View Table) -->
            <div class="courses-list-view" id="coursesListView">
                <table class="table ap ap-u-82">
                    <thead>
                        <tr class="ap ap-u-83">
                            <th class="ap ap-u-84">Course Title</th>
                            <th class="ap ap-u-84">Category</th>
                            <th class="ap ap-u-84">Duration</th>
                            <th class="ap ap-u-84">Fee</th>
                            <th class="ap ap-u-84">Enrollments</th>
                            <th class="ap ap-u-85">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="coursesListTbody">
                        <?php if (empty($courses)): ?>
                            <tr>
                                <td colspan="6" class="ap ap-u-86">No courses available.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($courses as $c): ?>
                                <tr class="course-list-row ap ap-u-87" 
                                    data-title="<?php echo htmlspecialchars(strtolower($c['title'])); ?>"
                                    data-category="<?php echo htmlspecialchars(strtolower($c['category'] ?? '')); ?>"
                                    data-created="<?php echo strtotime($c['created_at'] ?? 'now'); ?>"
                                    data-enrollments="<?php echo (int)($c['total_enrollments'] ?? 0); ?>"
                                    data-fee="<?php echo (float)($c['fee'] ?? 0); ?>">
                                    <td class="ap ap-u-88">
                                        <a href="index.php?action=manage_course&id=<?php echo $c['course_id']; ?>" title="Open Course Profile" class="ap ap-u-89"><?php echo htmlspecialchars($c['title']); ?></a>
                                    </td>
                                    <td class="ap ap-u-90"><span class="status status-pending"><?php echo htmlspecialchars($c['category'] ?? 'N/A'); ?></span></td>
                                    <td class="ap ap-u-91"><?php echo htmlspecialchars($c['duration'] ?? 'N/A'); ?></td>
                                    <td class="ap ap-u-92">LKR <?php echo number_format($c['fee'], 2); ?></td>
                                    <td class="ap ap-u-90"><span class="status status-approved"><?php echo (int)$c['total_enrollments']; ?> Enrolled</span></td>
                                    <td class="ap ap-u-93">
                                        <a href="index.php?action=manage_course&id=<?php echo $c['course_id']; ?>" class="btn btn-outline ap ap-u-94" title="View Course Profile & Curriculum">Profile</a>
                                        <a href="index.php?action=manage_course&id=<?php echo $c['course_id']; ?>&mode=edit" class="btn btn-outline ap ap-u-94" title="Edit Course Info">Edit</a>
                                        <a href="index.php?action=provider_dashboard&view=roster&course_id=<?php echo $c['course_id']; ?>" class="btn btn-outline ap ap-u-94">Roster</a>
                                        <?php if (($c['total_enrollments'] ?? 0) > 0): ?>
                                            <button type="button" class="btn btn-danger ap ap-u-95" onclick="alert('Cannot delete course with active enrollments.');">Delete</button>
                                        <?php else: ?>
                                            <a href="index.php?action=delete_course&id=<?php echo $c['course_id']; ?>" class="btn btn-danger ap ap-u-96" onclick="return confirm('Are you sure you want to delete this course?')">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($courses)): ?>
                <div class="courses-no-match" id="noCoursesMatchMsg">
                    No courses match your current search query.
                </div>

                <!-- Pagination Controls -->
                <div class="courses-pagination-footer" id="coursesPaginationFooter">
                    <div class="pagination-btn-group" id="coursesPaginationButtons"></div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Interactive Scripts for Filtering, Sorting, View Toggle, Pagination, and Dropdowns -->
    <script>
        // Kebab Menu Toggle
        function toggleCourseMenu(event, courseId) {
            event.stopPropagation();
            const targetMenu = document.getElementById('courseMenu-' + courseId);
            const allMenus = document.querySelectorAll('.course-action-menu');
            
            allMenus.forEach(menu => {
                if (menu !== targetMenu) {
                    menu.classList.remove('active');
                }
            });

            if (targetMenu) {
                targetMenu.classList.toggle('active');
            }
        }

        // Close dropdown menus when clicking outside
        document.addEventListener('click', function(e) {
            const activeMenus = document.querySelectorAll('.course-action-menu.active');
            activeMenus.forEach(menu => {
                if (!menu.contains(e.target)) {
                    menu.classList.remove('active');
                }
            });
        });

        // Filtering, Sorting, View Switching & Pagination State
        const searchInput = document.getElementById('courseSearchInput');
        const sortSelect = document.getElementById('courseSortSelect');
        const viewSelect = document.getElementById('courseViewSelect');
        const gridContainer = document.getElementById('coursesGrid');
        const listView = document.getElementById('coursesListView');
        const listTbody = document.getElementById('coursesListTbody');
        const paginationFooter = document.getElementById('coursesPaginationFooter');
        const paginationButtons = document.getElementById('coursesPaginationButtons');
        const noMatchMsg = document.getElementById('noCoursesMatchMsg');

        let currentCoursePage = 1;
        const coursesPerPage = 6;

        function matchesCourseQuery(el, query) {
            if (!query) return true;
            const title = el.getAttribute('data-title') || '';
            const category = el.getAttribute('data-category') || '';
            return title.includes(query) || category.includes(query);
        }

        function renderCoursesPagination() {
            const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            const allCards = gridContainer ? Array.from(gridContainer.querySelectorAll('.course-card')) : [];
            const allRows = listTbody ? Array.from(listTbody.querySelectorAll('.course-list-row')) : [];

            const matchingCards = allCards.filter(card => matchesCourseQuery(card, query));
            const matchingRows = allRows.filter(row => matchesCourseQuery(row, query));

            const totalItems = matchingCards.length > 0 ? matchingCards.length : matchingRows.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / coursesPerPage));

            if (currentCoursePage > totalPages) currentCoursePage = totalPages;
            if (currentCoursePage < 1) currentCoursePage = 1;

            const startIndex = (currentCoursePage - 1) * coursesPerPage;
            const endIndex = startIndex + coursesPerPage;

            // Hide all first
            allCards.forEach(card => { card.style.display = 'none'; });
            allRows.forEach(row => { row.style.display = 'none'; });

            // Show current page items
            matchingCards.forEach((card, idx) => {
                card.style.display = (idx >= startIndex && idx < endIndex) ? '' : 'none';
            });
            matchingRows.forEach((row, idx) => {
                row.style.display = (idx >= startIndex && idx < endIndex) ? '' : 'none';
            });

            if (noMatchMsg) {
                noMatchMsg.style.display = (allCards.length > 0 && totalItems === 0) ? 'block' : 'none';
            }

            if (!paginationButtons || !paginationFooter) return;

            if (allCards.length === 0) {
                paginationFooter.style.display = 'none';
                return;
            }
            paginationFooter.style.display = 'flex';

            let buttonsHtml = '';
            const prevDisabled = currentCoursePage <= 1;
            const nextDisabled = currentCoursePage >= totalPages;

            buttonsHtml += `<button type="button" class="p-btn p-prev ${prevDisabled ? 'disabled' : 'is-enabled'}" ${prevDisabled ? 'disabled' : ''} data-action="prev">Prev</button>`;

            for (let i = 1; i <= totalPages; i++) {
                const activeClass = i === currentCoursePage ? 'active' : '';
                buttonsHtml += `<button type="button" class="p-btn p-num ${activeClass}" data-page="${i}">${i}</button>`;
            }

            buttonsHtml += `<button type="button" class="p-btn p-next ${nextDisabled ? 'disabled' : 'is-enabled'}" ${nextDisabled ? 'disabled' : ''} data-action="next">Next</button>`;

            paginationButtons.innerHTML = buttonsHtml;

            paginationButtons.querySelectorAll('.p-num').forEach(btn => {
                btn.addEventListener('click', function() {
                    const targetPage = parseInt(this.getAttribute('data-page'), 10);
                    if (targetPage && targetPage !== currentCoursePage) {
                        currentCoursePage = targetPage;
                        renderCoursesPagination();
                    }
                });
            });

            const prevBtn = paginationButtons.querySelector('[data-action="prev"]');
            if (prevBtn) {
                prevBtn.addEventListener('click', function() {
                    if (currentCoursePage > 1) {
                        currentCoursePage--;
                        renderCoursesPagination();
                    }
                });
            }

            const nextBtn = paginationButtons.querySelector('[data-action="next"]');
            if (nextBtn) {
                nextBtn.addEventListener('click', function() {
                    if (currentCoursePage < totalPages) {
                        currentCoursePage++;
                        renderCoursesPagination();
                    }
                });
            }
        }

        // Real-time Live Search
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                currentCoursePage = 1;
                renderCoursesPagination();
            });
        }

        // Sorting Logic
        if (sortSelect && gridContainer) {
            sortSelect.addEventListener('change', function() {
                const sortBy = this.value;
                const cards = Array.from(gridContainer.querySelectorAll('.course-card'));
                const rows = listTbody ? Array.from(listTbody.querySelectorAll('.course-list-row')) : [];

                const sortFn = (a, b) => {
                    if (sortBy === 'title_asc') {
                        return (a.getAttribute('data-title') || '').localeCompare(b.getAttribute('data-title') || '');
                    } else if (sortBy === 'title_desc') {
                        return (b.getAttribute('data-title') || '').localeCompare(a.getAttribute('data-title') || '');
                    } else if (sortBy === 'enrollments_desc') {
                        return parseInt(b.getAttribute('data-enrollments') || 0, 10) - parseInt(a.getAttribute('data-enrollments') || 0, 10);
                    } else if (sortBy === 'fee_desc') {
                        return parseFloat(b.getAttribute('data-fee') || 0) - parseFloat(a.getAttribute('data-fee') || 0);
                    } else {
                        // last_accessed / newest first
                        return parseInt(b.getAttribute('data-created') || 0, 10) - parseInt(a.getAttribute('data-created') || 0, 10);
                    }
                };

                cards.sort(sortFn).forEach(card => gridContainer.appendChild(card));
                if (listTbody) {
                    rows.sort(sortFn).forEach(row => listTbody.appendChild(row));
                }

                currentCoursePage = 1;
                renderCoursesPagination();
            });
        }

        // View Switcher (Card vs List)
        if (viewSelect && gridContainer && listView) {
            viewSelect.addEventListener('change', function() {
                if (this.value === 'list') {
                    gridContainer.style.display = 'none';
                    listView.classList.add('active');
                } else {
                    gridContainer.style.display = 'grid';
                    listView.classList.remove('active');
                }
                renderCoursesPagination();
            });
        }

        // Initialize Pagination on load
        renderCoursesPagination();
    </script>
    <script src="public/js/admin_provider_common.js?v=<?php echo time(); ?>"></script>
</body>
</html>
