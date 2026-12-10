/* CareerConnect - Shared Admin & Training Provider UI Scripts */
(function () {
    function initProfileDropdown() {
        var profileBtn = document.getElementById('profileButton');
        var profileDropdown = document.getElementById('profileDropdown');
        var userProfile = document.getElementById('userProfile');

        if (!profileBtn || !profileDropdown) return;
        if (profileBtn.dataset.apDropdownBound === '1') return;
        profileBtn.dataset.apDropdownBound = '1';

        profileBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (userProfile) userProfile.classList.toggle('open');
            profileDropdown.classList.toggle('show');
        });

        document.addEventListener('click', function (e) {
            var container = userProfile || profileDropdown;
            if (!container.contains(e.target) && e.target !== profileBtn) {
                if (userProfile) userProfile.classList.remove('open');
                profileDropdown.classList.remove('show');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initProfileDropdown);
    } else {
        initProfileDropdown();
    }

    window.openRejectModal = function (userId, entityName, email) {
        var uidEl = document.getElementById('rejectUserId');
        var nameEl = document.getElementById('rejectEntityName');
        var reasonEl = document.getElementById('rejectReasonInput');
        var modal = document.getElementById('rejectModal');
        if (uidEl) uidEl.value = userId;
        if (nameEl) nameEl.innerText = entityName + (email && email !== entityName ? ' (' + email + ')' : '');
        if (reasonEl) reasonEl.value = '';
        if (modal) modal.style.display = 'flex';
    };

    window.closeRejectModal = function () {
        var modal = document.getElementById('rejectModal');
        if (modal) modal.style.display = 'none';
    };

    window.addEventListener('click', function (e) {
        var modal = document.getElementById('rejectModal');
        if (modal && e.target === modal) {
            modal.style.display = 'none';
        }
    });

    window.initApTablePagination = function (cfg) {
        var currentPage = 1;
        var rowsPerPage = cfg.rowsPerPage || 5;
        var activeFilter = cfg.defaultFilter || 'all';

        function renderPagination() {
            var allRows = Array.from(document.querySelectorAll(cfg.rowSelector));
            var emptyState = cfg.emptyStateId ? document.getElementById(cfg.emptyStateId) : null;
            var countSpan = cfg.countSpanId ? document.getElementById(cfg.countSpanId) : null;
            var paginationContainer = document.getElementById(cfg.paginationContainerId);
            var paginationGroup = document.getElementById(cfg.paginationGroupId || 'paginationButtons');

            var filteredRows = allRows.filter(function (row) {
                return cfg.filterFn ? cfg.filterFn(row, activeFilter) : true;
            });

            var totalRows = filteredRows.length;
            var totalPages = Math.max(1, Math.ceil(totalRows / rowsPerPage));

            if (countSpan) countSpan.textContent = totalRows;
            if (typeof cfg.onFilter === 'function') cfg.onFilter(filteredRows);
            if (emptyState) emptyState.classList.toggle('ap-hidden', totalRows > 0);

            allRows.forEach(function (row) { row.style.display = 'none'; });

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            var startIndex = (currentPage - 1) * rowsPerPage;
            var endIndex = startIndex + rowsPerPage;
            filteredRows.forEach(function (row, idx) {
                row.style.display = (idx >= startIndex && idx < endIndex) ? '' : 'none';
            });

            if (!paginationContainer || !paginationGroup) return;

            if (totalRows <= rowsPerPage) {
                paginationContainer.style.display = 'none';
                return;
            }
            paginationContainer.style.display = 'flex';

            var html = '<button type="button" class="p-btn p-prev ' + (currentPage === 1 ? 'disabled' : 'is-enabled') + '" id="btnPrev">Prev</button>';
            for (var i = 1; i <= totalPages; i++) {
                html += '<button type="button" class="p-btn p-num ' + (i === currentPage ? 'active' : '') + '" data-page="' + i + '">' + i + '</button>';
            }
            html += '<button type="button" class="p-btn p-next ' + (currentPage === totalPages ? 'disabled' : 'is-enabled') + '" id="btnNext">Next</button>';
            paginationGroup.innerHTML = html;

            Array.from(paginationGroup.querySelectorAll('.p-num')).forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var targetPage = parseInt(this.getAttribute('data-page'), 10);
                    if (targetPage !== currentPage) {
                        currentPage = targetPage;
                        renderPagination();
                    }
                });
            });

            var btnPrev = document.getElementById('btnPrev');
            if (btnPrev && currentPage > 1) {
                btnPrev.addEventListener('click', function () { currentPage--; renderPagination(); });
            }
            var btnNext = document.getElementById('btnNext');
            if (btnNext && currentPage < totalPages) {
                btnNext.addEventListener('click', function () { currentPage++; renderPagination(); });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', renderPagination);
        } else {
            renderPagination();
        }

        return {
            setFilter: function (val) {
                activeFilter = val;
                currentPage = 1;
                renderPagination();
            },
            render: renderPagination
        };
    };
})();
