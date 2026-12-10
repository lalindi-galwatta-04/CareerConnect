/* CareerConnect - Course Management Interactive Scripts */
function getCmCourseId() {
    var el = document.getElementById('uploadCourseId');
    return el ? el.value : String(window.CM_COURSE_ID || 1);
}

// Section collapse toggler
function toggleSection(secId) {
    var sec = document.getElementById(secId);
    if (sec) {
        sec.classList.toggle('open');
        var chevron = sec.querySelector('.cm-chevron');
        if (chevron) {
            chevron.textContent = sec.classList.contains('open') ? '▲' : '▼';
        }
    }
}

// Mark as done toggle
function toggleDone(btn) {
    btn.classList.toggle('done');
    btn.textContent = btn.classList.contains('done') ? '✓ Done' : 'Mark as done';
}

// Visibility toast
function updateVisibilityToast() {
    var sel = document.getElementById('courseVisibilitySelect');
    alert('Course visibility set to: ' + sel.options[sel.selectedIndex].text);
}

// Open Upload Modal
function openUploadModal(lectureId, lectureTitle) {
    document.getElementById('uploadLectureId').value = lectureId;
    document.getElementById('uploadModalTitle').textContent = 'Upload Resource to ' + lectureTitle;
    document.getElementById('lectureFileInput').value = '';
    document.getElementById('uploadItemTitle').value = '';
    document.getElementById('filePreviewBox').style.display = 'none';
    document.getElementById('uploadProgressBarBox').style.display = 'none';
    document.getElementById('btnSubmitUpload').disabled = false;
    document.getElementById('uploadFileModal').classList.add('open');
}

function closeUploadModal() {
    document.getElementById('uploadFileModal').classList.remove('open');
}

// Handle File Selection Preview
function handleFileSelected(event) {
    var file = event.target.files[0];
    if (file) {
        var previewBox = document.getElementById('filePreviewBox');
        document.getElementById('previewFileName').textContent = file.name;
        var sizeMb = (file.size / (1024 * 1024)).toFixed(2);
        document.getElementById('previewFileSize').textContent = sizeMb + ' MB';
        previewBox.style.display = 'flex';

        var titleInput = document.getElementById('uploadItemTitle');
        if (!titleInput.value) {
            titleInput.value = file.name.replace(/\.[^/.]+$/, '');
        }
    }
}

// Submit File Upload via AJAX
function submitLectureUpload(event) {
    event.preventDefault();
    var form = document.getElementById('lectureUploadForm');
    var fileInput = document.getElementById('lectureFileInput');
    var lectureId = document.getElementById('uploadLectureId').value;

    if (!fileInput.files.length) {
        alert('Please select a file to upload.');
        return;
    }

    var btn = document.getElementById('btnSubmitUpload');
    btn.disabled = true;

    var progressBox = document.getElementById('uploadProgressBarBox');
    var progressBar = document.getElementById('uploadProgressBar');
    var statusText = document.getElementById('uploadStatusText');
    progressBox.style.display = 'block';
    progressBar.style.width = '30%';
    statusText.textContent = 'Uploading to server...';

    var courseId = getCmCourseId();
    var formData = new FormData(form);

    fetch('index.php?action=manage_course&id=' + encodeURIComponent(courseId), {
        method: 'POST',
        body: formData
    })
    .then(async function (res) {
        var text = await res.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error('Unexpected server response.');
        }
    })
    .then(function (data) {
        progressBar.style.width = '100%';
        if (data.success && data.item) {
            statusText.textContent = 'Upload successful!';
            setTimeout(function () {
                appendUploadedItemToDOM(lectureId, data.item);
                closeUploadModal();
            }, 400);
        } else {
            alert('Upload failed: ' + (data.error || 'Unknown error'));
            btn.disabled = false;
        }
    })
    .catch(function (err) {
        console.error(err);
        statusText.textContent = 'Upload failed.';
        alert('File upload failed: ' + (err.message || 'Please try again.'));
        btn.disabled = false;
    });
}

// Dynamically append newly uploaded item into the lecture container in DOM
function appendUploadedItemToDOM(lectureId, item) {
    var container = document.getElementById('items-' + lectureId);
    if (!container) {
        var sec = document.getElementById(lectureId);
        if (sec) {
            container = sec.querySelector('.cm-items-container') || sec.querySelector('.cm-section-body');
        }
    }
    if (!container) return;

    var secCard = document.getElementById(lectureId);
    if (secCard && !secCard.classList.contains('open')) {
        secCard.classList.add('open');
        var chevron = secCard.querySelector('.cm-chevron');
        if (chevron) chevron.textContent = '▲';
    }

    var iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>';
    if (item.type === 'video') {
        iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>';
    } else if (item.type === 'assignment') {
        iconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>';
    }

    var itemRow = document.createElement('div');
    itemRow.className = 'cm-item-row';
    itemRow.id = item.id;
    itemRow.setAttribute('data-item-id', item.id);
    itemRow.innerHTML =
        '<div class="cm-item-left">' +
            '<div class="cm-item-icon-box slate">' + iconSvg + '</div>' +
            '<div>' +
                '<span class="cm-item-name">' + escapeHtml(item.title) + '</span>' +
                (item.file_size ? '<span class="cm-item-size-badge">' + escapeHtml(item.file_size) + '</span>' : '') +
            '</div>' +
        '</div>' +
        '<div class="cm-item-right">' +
            (item.file_path ? '<a href="' + escapeHtml(item.file_path) + '" target="_blank" download class="cm-tool-btn" title="Download / Preview File">👁</a>' : '<button type="button" class="cm-tool-btn">👁</button>') +
            '<button type="button" class="cm-tool-btn" onclick="editItemPrompt(this, \'' + escapeHtml(item.title) + '\')">' +
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>' +
            '</button>' +
            '<button type="button" class="cm-tool-btn" onclick="toggleItemVisibility(this)">' +
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>' +
            '</button>' +
            '<button type="button" class="cm-tool-btn delete" onclick="deleteCurriculumItem(\'' + item.id + '\', this)" title="Delete Resource" aria-label="Delete">' +
                '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>' +
            '</button>' +
        '</div>';
    container.appendChild(itemRow);
}

// Delete curriculum item
function deleteCurriculumItem(itemId, btn) {
    if (!confirm('Are you sure you want to delete this resource?')) return;
    var row = btn.closest('.cm-item-row');
    var courseId = getCmCourseId();
    var titleEl = row ? row.querySelector('.cm-item-name') : null;
    var itemTitle = titleEl ? titleEl.textContent.trim() : '';
    var actualItemId = itemId || (row ? (row.getAttribute('data-item-id') || row.id) : '');

    var formData = new FormData();
    formData.append('action_type', 'delete_lecture_item');
    formData.append('item_id', actualItemId);
    formData.append('item_title', itemTitle);
    formData.append('course_id', courseId);
    formData.append('is_ajax', '1');

    fetch('index.php?action=manage_course&id=' + courseId, {
        method: 'POST',
        body: formData
    }).then(function (res) { return res.json().catch(function () { return { success: true }; }); })
    .then(function () {
        if (row) {
            row.classList.add('cm-removing-x');
            setTimeout(function () { row.remove(); }, 250);
        }
    }).catch(function () {
        if (row) row.remove();
    });
}

// Announcement Functions
function openPostAnnouncementModal() {
    document.getElementById('announcementTitleInput').value = '';
    document.getElementById('announcementContentInput').value = '';
    document.getElementById('postAnnouncementModal').classList.add('open');
    document.getElementById('announcementTitleInput').focus();
}

function closePostAnnouncementModal() {
    document.getElementById('postAnnouncementModal').classList.remove('open');
}

function toggleAnnouncementsFeed() {
    var feed = document.getElementById('announcementsFeed');
    if (!feed) return;
    var isVisible = feed.style.display !== 'none';
    feed.style.display = isVisible ? 'none' : 'block';
    var arrow = document.getElementById('annToggleArrow');
    if (arrow) arrow.textContent = isVisible ? '▼' : '▲';
}

function submitPostAnnouncement(event) {
    event.preventDefault();
    var form = document.getElementById('postAnnouncementForm');
    var courseId = getCmCourseId();
    var formData = new FormData(form);
    formData.set('course_id', courseId);

    var btn = document.getElementById('btnSubmitAnnouncement');
    btn.disabled = true;

    fetch('index.php?action=manage_course&id=' + courseId, {
        method: 'POST',
        body: formData
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
        btn.disabled = false;
        if (data.success && data.announcement) {
            appendAnnouncementToDOM(data.announcement);
            closePostAnnouncementModal();
        } else {
            alert('Could not post announcement. Please try again.');
        }
    })
    .catch(function (err) {
        console.error(err);
        btn.disabled = false;
        form.submit();
    });
}

function appendAnnouncementToDOM(ann) {
    var container = document.getElementById('announcementsListContainer');
    var emptyMsg = document.getElementById('emptyAnnouncementsMsg');
    if (emptyMsg) emptyMsg.style.display = 'none';

    var feed = document.getElementById('announcementsFeed');
    if (feed) feed.style.display = 'block';
    var arrow = document.getElementById('annToggleArrow');
    if (arrow) arrow.textContent = '▲';

    var card = document.createElement('div');
    card.className = 'cm-ann-card';
    card.id = ann.id;
    var tagClass = (ann.tag || '').toLowerCase().replace(/[^a-z]/g, '');

    card.innerHTML =
        '<div class="cm-ann-top">' +
            '<div class="cm-ann-meta">' +
                '<span class="cm-ann-pill ' + tagClass + '">' + escapeHtml(ann.tag || 'Update') + '</span>' +
                '<span class="cm-ann-title">' + escapeHtml(ann.title) + '</span>' +
            '</div>' +
            '<div class="cm-ann-actions">' +
                '<span class="cm-ann-date">' + escapeHtml(ann.date || 'Just now') + '</span>' +
                '<button type="button" class="cm-tool-btn delete" onclick="deleteAnnouncement(\'' + escapeHtml(ann.id) + '\', this)" title="Delete Announcement" aria-label="Delete">' +
                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>' +
                '</button>' +
            '</div>' +
        '</div>' +
        (ann.content ? '<div class="cm-ann-body">' + escapeHtml(ann.content).replace(/\n/g, '<br>') + '</div>' : '');

    if (container.firstChild) {
        container.insertBefore(card, container.firstChild);
    } else {
        container.appendChild(card);
    }
    updateAnnouncementCount();
}

function deleteAnnouncement(annId, btn) {
    if (!confirm('Are you sure you want to delete this announcement?')) return;
    var courseId = getCmCourseId();
    var formData = new FormData();
    formData.append('action_type', 'delete_announcement');
    formData.append('announcement_id', annId);
    formData.append('course_id', courseId);
    formData.append('is_ajax', '1');

    fetch('index.php?action=manage_course&id=' + courseId, {
        method: 'POST',
        body: formData
    })
    .then(function (res) { return res.json().catch(function () { return { success: true }; }); })
    .then(function () {
        var card = btn.closest('.cm-ann-card');
        if (card) {
            card.classList.add('cm-removing-x');
            setTimeout(function () {
                card.remove();
                updateAnnouncementCount();
            }, 250);
        }
    })
    .catch(function () {
        var card = btn.closest('.cm-ann-card');
        if (card) card.remove();
        updateAnnouncementCount();
    });
}

function updateAnnouncementCount() {
    var badge = document.getElementById('announcementBadgeCount');
    var cards = document.querySelectorAll('.cm-ann-card');
    var newCount = cards.length;
    if (badge) badge.textContent = newCount + ' active';
    if (newCount === 0) {
        var emptyMsg = document.getElementById('emptyAnnouncementsMsg');
        if (emptyMsg) emptyMsg.style.display = 'block';
    }
}

// Add Lecture Topic
function openAddLectureModal() {
    document.getElementById('newLectureTitle').value = '';
    document.getElementById('addLectureModal').classList.add('open');
    document.getElementById('newLectureTitle').focus();
}

function closeAddLectureModal() {
    document.getElementById('addLectureModal').classList.remove('open');
}

function confirmAddLecture() {
    var title = document.getElementById('newLectureTitle').value.trim();
    var status = document.getElementById('newLectureStatus').value;
    var courseId = getCmCourseId();

    if (!title) {
        alert('Please enter a title for the lecture.');
        return;
    }

    var formData = new FormData();
    formData.append('action_type', 'add_lecture_topic');
    formData.append('course_id', courseId);
    formData.append('lecture_title', title);
    formData.append('lecture_status', status);
    formData.append('is_ajax', '1');

    fetch('index.php?action=manage_course&id=' + courseId, {
        method: 'POST',
        body: formData
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
        if (data.success && data.lecture) {
            renderNewLectureInDOM(data.lecture);
            closeAddLectureModal();
        } else {
            location.reload();
        }
    })
    .catch(function () {
        location.reload();
    });
}

function renderNewLectureInDOM(lec) {
    var container = document.getElementById('lecturesListContainer');
    var card = document.createElement('div');
    card.className = 'cm-section-card open';
    card.id = lec.id;
    var statusClass = lec.status.toLowerCase();

    card.innerHTML =
        '<div class="cm-section-header" onclick="toggleSection(\'' + lec.id + '\')">' +
            '<div class="cm-section-title-wrap">' +
                '<span class="cm-chevron">▲</span>' +
                '<span class="cm-section-name">' + escapeHtml(lec.title) + '</span>' +
                '<span class="cm-section-status-badge ' + statusClass + '">' + escapeHtml(lec.status) + '</span>' +
            '</div>' +
            '<div class="cm-section-tools" onclick="event.stopPropagation()">' +
                '<button type="button" class="cm-tool-btn" onclick="editLectureTitle(\'' + lec.id + '\', \'' + escapeHtml(lec.title) + '\')">' +
                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>' +
                '</button>' +
                '<button type="button" class="cm-tool-btn" onclick="toggleLectureLock(this)">' +
                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>' +
                '</button>' +
                '<button type="button" class="cm-tool-btn delete" title="Delete Lecture Topic" onclick="deleteLectureSection(\'' + lec.id + '\')">' +
                    '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>' +
                '</button>' +
            '</div>' +
        '</div>' +
        '<div class="cm-section-body">' +
            '<div class="cm-items-container" id="items-' + lec.id + '"></div>' +
            '<div class="cm-upload-resource-row">' +
                '<button type="button" class="cm-btn-upload-resource" data-lec-id="' + escapeHtml(lec.id) + '" data-lec-title="' + escapeHtml(lec.title) + '" onclick="openUploadModal(this.getAttribute(\'data-lec-id\'), this.getAttribute(\'data-lec-title\'))">' +
                    '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>' +
                    '<span>+ Upload File / Resource to ' + escapeHtml(lec.title) + '</span>' +
                '</button>' +
            '</div>' +
        '</div>';
    container.appendChild(card);
}

// Delete lecture card
function deleteLectureSection(id) {
    if (!confirm('Are you sure you want to delete this entire lecture and its materials?')) return;
    var courseId = getCmCourseId();
    var formData = new FormData();
    formData.append('action_type', 'delete_lecture_section');
    formData.append('course_id', courseId);
    formData.append('section_id', id);
    formData.append('is_ajax', '1');

    fetch('index.php?action=manage_course&id=' + courseId, {
        method: 'POST',
        body: formData
    })
    .then(function (res) { return res.json().catch(function () { return { status: 'success' }; }); })
    .then(function () {
        var el = document.getElementById(id);
        if (el) {
            el.classList.add('cm-removing-y');
            setTimeout(function () { el.remove(); }, 250);
        }
    })
    .catch(function () {
        var el = document.getElementById(id);
        if (el) el.remove();
    });
}

// Modals
function openSettingsModal() {
    document.getElementById('settingsModal').classList.add('open');
}

function closeSettingsModal() {
    document.getElementById('settingsModal').classList.remove('open');
}

// Inline edit prompts with persistent backend saving
function renameSection(id, currentName) {
    var newName = prompt('Enter new name for section:', currentName);
    if (!newName || !newName.trim() || newName.trim() === currentName) return;
    var cleanName = newName.trim();
    var el = document.querySelector('#' + id + ' .cm-section-name');
    if (el) el.textContent = cleanName;

    var courseId = getCmCourseId();
    var formData = new FormData();
    formData.append('action_type', 'rename_section');
    formData.append('course_id', courseId);
    formData.append('section_id', id);
    formData.append('new_title', cleanName);
    formData.append('is_ajax', '1');

    fetch('index.php?action=manage_course&id=' + courseId, {
        method: 'POST',
        body: formData
    }).catch(function (err) { console.error('Error saving section title:', err); });
}

function editItemPrompt(btn, currentName) {
    var newName = prompt('Edit resource name:', currentName);
    if (!newName || !newName.trim() || newName.trim() === currentName) return;
    var cleanName = newName.trim();
    var row = btn.closest('.cm-item-row');
    var nameEl = row ? row.querySelector('.cm-item-name') : null;
    if (nameEl) nameEl.textContent = cleanName;

    var courseId = getCmCourseId();
    var itemId = row ? (row.getAttribute('data-item-id') || row.id) : '';

    var formData = new FormData();
    formData.append('action_type', 'rename_lecture_item');
    formData.append('course_id', courseId);
    formData.append('item_id', itemId);
    formData.append('old_title', currentName);
    formData.append('new_title', cleanName);
    formData.append('is_ajax', '1');

    fetch('index.php?action=manage_course&id=' + courseId, {
        method: 'POST',
        body: formData
    }).catch(function (err) { console.error('Error saving item title:', err); });
}

function editLectureTitle(id, currentTitle) {
    var newTitle = prompt('Edit lecture title:', currentTitle);
    if (!newTitle || !newTitle.trim() || newTitle.trim() === currentTitle) return;
    var cleanTitle = newTitle.trim();
    var el = document.querySelector('#' + id + ' .cm-section-name');
    if (el) el.textContent = cleanTitle;

    var courseId = getCmCourseId();
    var formData = new FormData();
    formData.append('action_type', 'rename_lecture');
    formData.append('course_id', courseId);
    formData.append('lecture_id', id);
    formData.append('new_title', cleanTitle);
    formData.append('is_ajax', '1');

    fetch('index.php?action=manage_course&id=' + courseId, {
        method: 'POST',
        body: formData
    }).catch(function (err) { console.error('Error saving lecture title:', err); });
}

function toggleVisibility(btn) {
    alert('Visibility status toggled for this section.');
}

function toggleItemVisibility(btn) {
    alert('Resource visibility toggled.');
}

function toggleLectureLock(btn) {
    var card = btn.closest('.cm-section-card');
    var badge = card.querySelector('.cm-section-status-badge');
    if (badge) {
        if (badge.classList.contains('locked')) {
            badge.classList.remove('locked');
            badge.classList.add('active');
            badge.textContent = 'ACTIVE';
        } else if (badge.classList.contains('active')) {
            badge.classList.remove('active');
            badge.classList.add('upcoming');
            badge.textContent = 'UPCOMING';
        } else {
            badge.classList.remove('upcoming');
            badge.classList.add('locked');
            badge.textContent = 'LOCKED';
        }
    }
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

