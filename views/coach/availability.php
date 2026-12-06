<?php
$today          = date('Y-m-d');
$selected_date  = $selected_date ?? $today;
$addSlotDate    = $addSlotDate ?? ($selected_date < $today ? $today : $selected_date);
$isPastSelected = $isPastSelected ?? ($selected_date < $today);
$maxSlotDate    = $maxSlotDate ?? date('Y-m-d', strtotime('+365 days'));
$minSlotMinutes = $minSlotMinutes ?? 15;
$maxSlotMinutes = $maxSlotMinutes ?? 480;
$weekSlots      = $weekSlots ?? [];
$bookedSlots    = $bookedSlots ?? [];
$ts             = strtotime($selected_date);
$weekStart      = $weekStart ?? strtotime('-' . (date('N', $ts) - 1) . ' days', $ts);
$nowTs          = time();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Availability - CareerConnect</title>
    <link rel="stylesheet" href="public/css/style.css?v=5.0">
    <style>
        /* Sidebar layout offset fix */
        .main-content-wrapper {
            margin-left: 260px; /* Offset for fixed vertical sidebar */
            padding: 1.5rem 2rem;
            min-height: calc(100vh - 70px);
            box-sizing: border-box;
        }

        @media (max-width: 1024px) {
            .main-content-wrapper {
                margin-left: 0;
                padding: 1rem;
            }
        }

        /* Navbar Active State Styles */
        .nav-links a {
            display: inline-block;
            padding: 0.6rem 1.2rem;
            color: #475569;
            text-decoration: none;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .nav-links a:hover {
            background-color: #f1f5f9;
            color: #1e40af;
        }
        .nav-links a.active {
            background-color: #eff6ff !important;
            color: #2563eb !important;
            font-weight: 700 !important;
        }

        /* MS Teams Style Calendar Container Layout */
        .teams-calendar-wrapper {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 1.5rem;
            width: 100%;
        }

        @media (max-width: 1100px) {
            .teams-calendar-wrapper {
                grid-template-columns: 1fr;
            }
        }

        /* Teams Calendar Grid Header */
        .teams-header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1rem;
            background: #ffffff;
            padding: 0.85rem 1.2rem;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
        }

        /* Week Grid View */
        .teams-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 0.5rem;
            background: #ffffff;
            padding: 1rem;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            width: 100%;
            box-sizing: border-box;
            overflow-x: auto;
        }

        .teams-day-column {
            border-right: 1px solid #f1f5f9;
            padding: 0.5rem;
            min-height: 480px;
            min-width: 90px;
            display: flex;
            flex-direction: column;
        }
        .teams-day-column:last-child { border-right: none; }
        .teams-day-column.past { background: #f8fafc; opacity: 0.7; }

        .teams-day-header {
            text-align: center;
            font-weight: 600;
            font-size: 0.85rem;
            color: #64748b;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 0.75rem;
        }
        .teams-day-header.today {
            color: #2563eb;
            border-bottom-color: #2563eb;
        }

        /* Slot Cards inside Calendar */
        .teams-slot-card {
            background: #eff6ff;
            border-left: 4px solid #2563eb;
            padding: 0.5rem;
            border-radius: 6px;
            font-size: 0.75rem;
            margin-bottom: 0.5rem;
            position: relative;
        }
        .teams-slot-card.booked {
            background: #fef2f2;
            border-left-color: #dc2626;
            color: #991b1b;
        }
        .teams-slot-card.expired {
            background: #f1f5f9;
            border-left-color: #94a3b8;
            color: #64748b;
        }

        .teams-slot-time {
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.15rem;
        }

        /* Mini Month Picker Sidebar */
        .mini-calendar {
            background: #ffffff;
            padding: 1.2rem;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            height: fit-content;
        }

        .field-hint {
            display: block;
            font-size: 0.72rem;
            color: #64748b;
            margin-top: 0.25rem;
        }
        .client-error {
            display: none;
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid #ef4444;
            color: #991b1b;
            padding: 0.55rem 0.7rem;
            border-radius: 6px;
            font-size: 0.8rem;
            margin-bottom: 0.75rem;
        }
        .client-error.is-visible { display: block; }

        /* Booked Slots Section */
        .booked-slots-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
    <header class="top-header">
        <div class="user-profile" id="userProfile">
            <button type="button" class="user-profile-button" onclick="toggleProfileDropdown()">
                <div class="user-avatar" style="display:flex;align-items:center;justify-content:center;font-weight:700;">
                    <?php
                        $displayName = $coach['full_name'] ?? $coach['coach_name'] ?? 'Coach';
                        echo htmlspecialchars(strtoupper(substr($displayName, 0, 1)));
                    ?>
                </div>
                <span class="user-name">
                    <?php echo htmlspecialchars($displayName); ?>
                </span>
                <span class="user-arrow">▼</span>
            </button>

            <div class="profile-dropdown" id="profileDropdown">
                <div class="dropdown-user">
                    <div class="user-avatar" style="display:flex;align-items:center;justify-content:center;font-weight:700;">
                        <?php echo htmlspecialchars(strtoupper(substr($displayName, 0, 1))); ?>
                    </div>
                    <div class="dropdown-user-info">
                        <strong><?php echo htmlspecialchars($displayName); ?></strong>
                        <span><?php echo htmlspecialchars($coach['email'] ?? ''); ?></span>
                    </div>
                </div>
                <a href="index.php?action=coach_profile">Profile</a>
                <a href="index.php?action=coach_availability" class="active">Availability</a>
                <a href="index.php?action=coach_dashboard#coaching-sessions">Coaching Sessions</a>
                <a href="index.php?action=coach_dashboard#reviews-feedback">Reviews & Feedback</a>
                <a href="index.php?action=logout" class="dropdown-logout">Logout</a>
            </div>
        </div>
    </header>

    <?php
        $activePage = 'availability';
        require __DIR__ . '/partials/coach_navbar.php';
    ?>

    <!-- Wrapper with left offset to prevent navbar/sidebar overlapping -->
    <div class="main-content-wrapper">

        <?php if (!empty($message)): ?>
            <div style="background: rgba(52, 211, 153, 0.15); border: 1px solid #34d399; color: #065f46; padding: 0.8rem; border-radius: 8px; margin-bottom: 1rem; text-align:center; font-weight: 600;">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #991b1b; padding: 0.8rem; border-radius: 8px; margin-bottom: 1rem; text-align:center; font-weight: 600;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- TEAMS CALENDAR LAYOUT WRAPPER -->
        <div class="teams-calendar-wrapper">

            <!-- SIDEBAR: Date Switcher & Slot Creator -->
            <div class="mini-calendar">
                <h3 style="font-size: 1.1rem; margin-bottom: 0.25rem;">Calendar Controls</h3>
                <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 1.2rem;">
                    Pick a day to view its week or add new time slots.
                </p>

                <form id="dateForm" method="GET" action="index.php">
                    <input type="hidden" name="action" value="coach_availability">
                    <div class="form-group">
                        <label for="datePicker" style="font-size: 0.85rem; font-weight: 600;">Jump to Date (view)</label>
                        <input type="date" id="datePicker" name="date"
                               value="<?php echo htmlspecialchars($selected_date); ?>"
                               style="width: 100%; padding: 0.6rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;"
                               onchange="if (this.value) document.getElementById('dateForm').submit();">
                    </div>
                </form>

                <hr style="border-color: #e2e8f0; margin: 1.25rem 0;">

                <h4 style="font-size: 0.95rem; margin-bottom: 0.8rem;">Add a Time Slot</h4>
                <?php if ($isPastSelected): ?>
                    <p style="font-size: 0.78rem; color: #92400e; background: #fffbeb; border: 1px solid #fcd34d; padding: 0.5rem 0.6rem; border-radius: 6px; margin-bottom: 0.75rem;">
                        You are viewing a past week. New slots can only be added from today (<?php echo date('M d, Y'); ?>) onwards.
                    </p>
                <?php endif; ?>

                <div class="client-error" id="slotFormError" role="alert"></div>

                <form id="addSlotForm" action="index.php?action=coach_availability" method="POST" novalidate>
                    <input type="hidden" name="action_type" value="add">
                    <input type="hidden" name="return_date" value="<?php echo htmlspecialchars($selected_date); ?>">

                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label for="slotDate" style="font-size: 0.82rem; font-weight: 600;">Date</label>
                        <input type="date" id="slotDate" name="slot_date"
                               value="<?php echo htmlspecialchars($addSlotDate); ?>"
                               min="<?php echo $today; ?>" max="<?php echo $maxSlotDate; ?>"
                               style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" required>
                        <span class="field-hint">Past dates are blocked. Up to <?php echo date('M d, Y', strtotime($maxSlotDate)); ?>.</span>
                    </div>
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label for="slotStart" style="font-size: 0.82rem; font-weight: 600;">Start Time</label>
                        <input type="time" id="slotStart" name="start_time" value="09:00" step="300" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 0.75rem;">
                        <label for="slotEnd" style="font-size: 0.82rem; font-weight: 600;">End Time</label>
                        <input type="time" id="slotEnd" name="end_time" value="10:00" step="300" style="width: 100%; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" required>
                        <span class="field-hint">Slots must be <?php echo $minSlotMinutes; ?> minutes to <?php echo $maxSlotMinutes / 60; ?> hours long and must not overlap.</span>
                    </div>

                    <button type="submit" class="btn" style="width: 100%; margin-top: 0.5rem; padding: 0.6rem; font-weight: 600;">+ Add Time Slot</button>
                </form>
            </div>

            <!-- MAIN SECTION: MS Teams Style Weekly Grid View -->
            <div>
                <!-- Header Toolbar -->
                <div class="teams-header-bar">
                    <div style="font-weight: 700; font-size: 1.05rem; color: #1e293b;">
                        Week of <?php echo date('M d, Y', $weekStart); ?> – <?php echo date('M d, Y', strtotime("+6 days", $weekStart)); ?>
                    </div>
                    <div style="display: flex; gap: 0.5rem;">
                        <a href="index.php?action=coach_availability&date=<?php echo date('Y-m-d', strtotime('-7 days', $ts)); ?>" class="btn btn-outline" style="padding: 0.35rem 0.8rem; font-size: 0.82rem;">&larr; Prev Week</a>
                        <a href="index.php?action=coach_availability&date=<?php echo $today; ?>" class="btn btn-outline" style="padding: 0.35rem 0.8rem; font-size: 0.82rem;">Today</a>
                        <a href="index.php?action=coach_availability&date=<?php echo date('Y-m-d', strtotime('+7 days', $ts)); ?>" class="btn btn-outline" style="padding: 0.35rem 0.8rem; font-size: 0.82rem;">Next Week &rarr;</a>
                    </div>
                </div>

                <!-- 7-Day Columns Grid -->
                <div class="teams-grid">
                    <?php for ($i = 0; $i < 7; $i++): ?>
                        <?php
                            $currentDayTimestamp = strtotime("+$i days", $weekStart);
                            $dateStr    = date('Y-m-d', $currentDayTimestamp);
                            $isToday    = ($dateStr === $today);
                            $isPastDay  = ($dateStr < $today);
                            $isSelected = ($dateStr === $selected_date);
                            $daySlots   = $weekSlots[$dateStr] ?? [];
                        ?>
                        <div class="teams-day-column <?php echo $isPastDay ? 'past' : ''; ?>" style="<?php echo $isSelected ? 'background: #f8fafc; border: 1px dashed #2563eb; border-radius: 8px;' : ''; ?>">
                            <div class="teams-day-header <?php echo $isToday ? 'today' : ''; ?>">
                                <a href="index.php?action=coach_availability&date=<?php echo $dateStr; ?>" style="text-decoration: none; color: inherit;">
                                    <div><?php echo date('D', $currentDayTimestamp); ?></div>
                                    <div style="font-size: 1.1rem; font-weight: 700;"><?php echo date('d', $currentDayTimestamp); ?></div>
                                    <?php if ($isPastDay): ?><div style="font-size: 0.65rem; font-weight: 600;">Past</div><?php endif; ?>
                                </a>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 0.4rem; flex-grow: 1;">
                                <?php if (!empty($daySlots)): ?>
                                    <?php foreach ($daySlots as $slot): ?>
                                        <?php
                                            $isBooked  = (bool)$slot['is_booked'];
                                            $isExpired = !$isBooked && strtotime($slot['slot_date'] . ' ' . $slot['start_time']) <= $nowTs;
                                            $startTime = date('g:i A', strtotime($slot['start_time']));
                                            $endTime   = date('g:i A', strtotime($slot['end_time']));
                                        ?>
                                        <div class="teams-slot-card <?php echo $isBooked ? 'booked' : ($isExpired ? 'expired' : ''); ?>">
                                            <div class="teams-slot-time"><?php echo $startTime; ?></div>
                                            <div style="font-size: 0.7rem; opacity: 0.8;">to <?php echo $endTime; ?></div>
                                            <div style="margin-top: 0.2rem; font-weight: 600;">
                                                <?php echo $isBooked ? '🔴 Booked' : ($isExpired ? '⚪ Expired' : '🟢 Available'); ?>
                                            </div>

                                            <?php if (!$isBooked): ?>
                                                <form action="index.php?action=coach_availability" method="POST" style="margin-top: 0.3rem;">
                                                    <input type="hidden" name="action_type" value="delete">
                                                    <input type="hidden" name="slot_id" value="<?php echo (int)$slot['slot_id']; ?>">
                                                    <input type="hidden" name="return_date" value="<?php echo htmlspecialchars($selected_date); ?>">
                                                    <button type="submit" onclick="return confirm('Remove this slot?');" style="background:none; border:none; color:#dc2626; cursor:pointer; font-size:0.65rem; padding:0; text-decoration:underline;">Delete</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div style="text-align: center; color: #cbd5e1; font-size: 0.75rem; margin-top: 2rem;">No slots</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>

                <!-- Booked Sessions & Client Details -->
                <div class="booked-slots-card" id="booked-slots">
                    <h3 style="margin-bottom: 0.35rem; font-size: 1.1rem; color: #1e293b;">Booked Time Slots (Job Seeker Bookings)</h3>
                    <p style="color: #64748b; font-size: 0.82rem; margin: 0 0 1rem;">Upcoming bookings are listed first. Manage status and notes from <a href="index.php?action=coach_dashboard#coaching-sessions">Coaching Sessions</a>.</p>

                    <?php if (!empty($bookedSlots)): ?>
                        <div style="overflow-x: auto;">
                            <table class="table" style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; font-size: 0.85rem; color: #64748b;">
                                        <th style="padding: 0.75rem;">Date</th>
                                        <th style="padding: 0.75rem;">Time Slot</th>
                                        <th style="padding: 0.75rem;">Job Seeker</th>
                                        <th style="padding: 0.75rem;">Phone</th>
                                        <th style="padding: 0.75rem;">Status</th>
                                        <th style="padding: 0.75rem;">Session Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookedSlots as $booked): ?>
                                        <?php
                                            $clientName = trim(($booked['first_name'] ?? '') . ' ' . ($booked['last_name'] ?? ''));
                                            $bSt = strtolower($booked['status'] ?? 'scheduled');
                                            $bBadge = 'status-pending';
                                            if ($bSt === 'completed') $bBadge = 'status-approved';
                                            if ($bSt === 'cancelled') $bBadge = 'status-rejected';
                                        ?>
                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                            <td style="padding: 0.75rem; font-weight: 600; color: #1e293b;">
                                                <?php echo htmlspecialchars(date('M d, Y', strtotime($booked['slot_date']))); ?>
                                            </td>
                                            <td style="padding: 0.75rem; font-size: 0.85rem; color: #334155;">
                                                <?php echo htmlspecialchars(date('g:i A', strtotime($booked['start_time'])) . ' - ' . date('g:i A', strtotime($booked['end_time']))); ?>
                                            </td>
                                            <td style="padding: 0.75rem; font-size: 0.85rem;">
                                                <?php if ($clientName !== ''): ?><strong><?php echo htmlspecialchars($clientName); ?></strong><br><?php endif; ?>
                                                <span style="color:#64748b;"><?php echo htmlspecialchars($booked['client_email'] ?? 'Job Seeker'); ?></span>
                                            </td>
                                            <td style="padding: 0.75rem; font-size: 0.85rem; color: #475569;">
                                                <?php echo htmlspecialchars($booked['client_phone'] ?: '-'); ?>
                                            </td>
                                            <td style="padding: 0.75rem; font-size: 0.85rem;">
                                                <span class="status <?php echo $bBadge; ?>" style="font-size: 0.75rem; padding: 0.2rem 0.55rem; border-radius: 12px; font-weight: 600;">
                                                    <?php echo htmlspecialchars(ucfirst($bSt)); ?>
                                                </span>
                                            </td>
                                            <td style="padding: 0.75rem; font-size: 0.85rem; color: #64748b; max-width: 240px;">
                                                <?php echo htmlspecialchars(($booked['notes'] ?? '') !== '' ? $booked['notes'] : 'None'); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p style="color: #64748b; font-size: 0.9rem; margin: 0;">No time slots have been booked by job seekers yet.</p>
                    <?php endif; ?>
                </div>

            </div>

        </div>
    </div>

    <script>
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            if (dropdown) dropdown.classList.toggle('show');
        }
        window.addEventListener('click', function(e) {
            const userProfile = document.getElementById('userProfile');
            const dropdown = document.getElementById('profileDropdown');
            if (userProfile && dropdown && !userProfile.contains(e.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Client-side validation for new slots (the server re-checks everything)
        (function () {
            const form = document.getElementById('addSlotForm');
            const dateInput = document.getElementById('slotDate');
            const startInput = document.getElementById('slotStart');
            const endInput = document.getElementById('slotEnd');
            const errorBox = document.getElementById('slotFormError');
            const MIN_MINUTES = <?php echo (int)$minSlotMinutes; ?>;
            const MAX_MINUTES = <?php echo (int)$maxSlotMinutes; ?>;
            if (!form) return;

            function pad(n) { return String(n).padStart(2, '0'); }
            function todayIso() { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; }
            function nowTime() { const d = new Date(); return `${pad(d.getHours())}:${pad(d.getMinutes())}`; }
            function toMinutes(t) { const [h, m] = t.split(':').map(Number); return h * 60 + m; }

            // Browser date clocks may differ from the server - keep the min in sync with the local day
            if (dateInput.min < todayIso()) dateInput.min = todayIso();

            function syncTimeLimits() {
                if (dateInput.value === todayIso()) startInput.min = nowTime(); else startInput.removeAttribute('min');
                if (startInput.value) endInput.min = startInput.value; else endInput.removeAttribute('min');
            }

            function validate() {
                const date = dateInput.value, start = startInput.value, end = endInput.value;
                if (!date) return 'Please choose a date for the slot.';
                if (date < todayIso()) return 'You cannot add availability on a past date.';
                if (dateInput.max && date > dateInput.max) return 'Availability can only be published up to one year in advance.';
                if (!start || !end) return 'Please enter both a start time and an end time.';
                if (date === todayIso() && start <= nowTime()) return 'The start time has already passed today. Choose a later time.';
                const minutes = toMinutes(end) - toMinutes(start);
                if (minutes <= 0) return 'End time must be after start time.';
                if (minutes < MIN_MINUTES) return `A time slot must be at least ${MIN_MINUTES} minutes long.`;
                if (minutes > MAX_MINUTES) return `A time slot cannot be longer than ${MAX_MINUTES / 60} hours.`;
                return '';
            }

            [dateInput, startInput, endInput].forEach(el => el.addEventListener('change', () => {
                syncTimeLimits();
                errorBox.classList.remove('is-visible');
            }));

            form.addEventListener('submit', function (e) {
                const message = validate();
                if (message) {
                    e.preventDefault();
                    errorBox.textContent = message;
                    errorBox.classList.add('is-visible');
                }
            });

            syncTimeLimits();
        })();
    </script>
</body>
</html>
