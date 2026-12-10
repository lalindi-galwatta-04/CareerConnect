<?php
if (!function_exists('adminResolveDocHref')) {
    function adminResolveDocHref(?string $doc): string {
        if (empty($doc)) return '';
        return (strpos($doc, 'public/') === 0 || strpos($doc, '/') === 0)
            ? htmlspecialchars($doc)
            : 'public/uploads/verification/' . htmlspecialchars($doc);
    }
}

if (!function_exists('adminRenderDocCell')) {
    function adminRenderDocCell(?string $doc, string $title = 'Open Verification Document', bool $extraLines = false): string {
        if (empty($doc)) {
            return '<span class="ap ap-u-11">No Doc</span>';
        }
        $href = adminResolveDocHref($doc);
        $extra = $extraLines
            ? '<line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline>'
            : '';
        return '<a href="' . $href . '" target="_blank" class="ap ap-u-10" title="' . htmlspecialchars($title) . '">'
             . '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
             . '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>'
             . '<polyline points="14 2 14 8 20 8"></polyline>' . $extra
             . '</svg> View Doc</a>';
    }
}

if (!function_exists('adminGetApprovalState')) {
    function adminGetApprovalState(array $row, bool $forceApproved = false): array {
        $rawStatus = strtolower($row['approval_status'] ?? $row['status'] ?? 'pending');
        $emailKey = !empty($row['email']) ? strtolower($row['email']) : '';
        $isExplicitlyApproved = !empty($_SESSION['approved_ids'][$row['user_id']])
            || ($emailKey !== '' && !empty($_SESSION['approved_emails'][$emailKey]));

        if ($rawStatus === 'rejected') {
            return ['approved' => false, 'rejected' => true, 'statusText' => 'REJECTED'];
        }
        if ($rawStatus === 'pending' && !$isExplicitlyApproved && !$forceApproved) {
            return ['approved' => false, 'rejected' => false, 'statusText' => 'PENDING'];
        }
        if ($forceApproved || $isExplicitlyApproved || $rawStatus === 'approved' || $rawStatus === 'verified') {
            return ['approved' => true, 'rejected' => false, 'statusText' => 'VERIFIED'];
        }
        return ['approved' => false, 'rejected' => false, 'statusText' => 'PENDING'];
    }
}

if (!function_exists('adminRenderStatusBadge')) {
    function adminRenderStatusBadge(array $state, ?string $reason = null, bool $pillStyle = false): string {
        if ($pillStyle) {
            if ($state['approved']) {
                return '<span class="status status-approved">&#10003; Approved</span>';
            }
            if ($state['rejected']) {
                return '<span class="status status-rejected ap ap-u-12" title="' . htmlspecialchars($reason ?? 'No reason provided') . '">&#10007; Rejected</span>';
            }
            return '<span class="status status-pending ap ap-u-13">Pending</span>';
        }
        if ($state['approved']) {
            return '<span class="status status-approved ap ap-u-40">VERIFIED</span>';
        }
        if ($state['rejected']) {
            return '<span class="status status-rejected ap ap-u-41" title="' . htmlspecialchars($reason ?? 'No reason provided') . '">REJECTED</span>';
        }
        return '<span class="status status-pending ap ap-u-40">PENDING</span>';
    }
}

if (!function_exists('adminRenderApprovalActions')) {
    function adminRenderApprovalActions(int $userId, string $entityName, string $email, array $state, string $from, ?string $reason = null, string $approvedLabel = '&#10003; Completed'): string {
        $emailParam = $email !== '' ? '&email=' . urlencode($email) : '';
        if ($state['approved']) {
            return '<span class="status-badge-completed ap ap-u-15">' . $approvedLabel . '</span>';
        }
        if ($state['rejected']) {
            $title = htmlspecialchars($reason ?? 'No reason provided');
            return '<div class="ap ap-u-16">'
                 . '<span class="ap ap-u-17" title="' . $title . '">&#10007; Rejected</span>'
                 . '<a href="index.php?action=admin_update_approval&id=' . $userId . '&status=approved&from=' . urlencode($from) . $emailParam . '" class="btn admin-btn-action ap ap-u-18" title="Re-approve this account">Re-Approve</a>'
                 . '</div>';
        }
        $jsName = htmlspecialchars(addslashes($entityName), ENT_QUOTES);
        $jsEmail = htmlspecialchars(addslashes($email), ENT_QUOTES);
        return '<a href="index.php?action=admin_update_approval&id=' . $userId . '&status=approved&from=' . urlencode($from) . $emailParam . '" class="btn admin-btn-action ap ap-u-19">Approve</a> '
             . '<button type="button" onclick="openRejectModal(' . $userId . ', \'' . $jsName . '\', \'' . $jsEmail . '\')" class="btn ap ap-u-20">Reject</button>';
    }
}
