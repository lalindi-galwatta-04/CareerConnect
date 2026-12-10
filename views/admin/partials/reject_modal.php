<?php
$rejectModalFrom = $rejectModalFrom ?? 'approvals';
$rejectModalTitle = $rejectModalTitle ?? 'Reject Registration';
$rejectModalDesc = $rejectModalDesc ?? 'An in-app notification with your reason will be delivered when this account logs in.';
$rejectModalPlaceholder = $rejectModalPlaceholder ?? 'Explain why the registration was rejected...';
?>
    <!-- Rejection Reason Modal -->
    <div id="rejectModal" class="ap ap-u-21">
        <div class="ap ap-u-22">
            <div class="ap ap-u-23">
                <h3 class="ap ap-u-24">
                    <span class="ap ap-u-25">&#9888;</span> <?php echo htmlspecialchars($rejectModalTitle); ?>
                </h3>
                <button type="button" onclick="closeRejectModal()" class="ap ap-u-26">&times;</button>
            </div>
            <form action="index.php?action=admin_update_approval" method="POST">
                <input type="hidden" name="user_id" id="rejectUserId" value="">
                <input type="hidden" name="approval_status" value="rejected">
                <input type="hidden" name="from" value="<?php echo htmlspecialchars($rejectModalFrom); ?>">

                <p class="ap ap-u-27">
                    Are you sure you want to reject <strong id="rejectEntityName">this entity</strong>? <?php echo htmlspecialchars($rejectModalDesc); ?>
                </p>

                <div class="ap ap-u-28">
                    <label class="ap ap-u-29">
                        Reason for Rejection <span class="ap ap-u-25">*</span>
                    </label>
                    <textarea name="rejection_reason" id="rejectReasonInput" required rows="4" placeholder="<?php echo htmlspecialchars($rejectModalPlaceholder); ?>" class="ap ap-u-30"></textarea>
                </div>

                <div class="ap ap-u-31">
                    <button type="button" onclick="closeRejectModal()" class="ap ap-u-32">Cancel</button>
                    <button type="submit" class="ap ap-u-33">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>
