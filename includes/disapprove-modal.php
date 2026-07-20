<?php
/*
|--------------------------------------------------------------------------
| Disapprove Member Modal (shared)
|--------------------------------------------------------------------------
| Renders a dependency-free modal used to capture a mandatory reason when a
| member is disapproved. Open it from any page with:
|     <button onclick="openDisapproveModal(<?= (int)$m['id']; ?>)">Disapprove</button>
| The form posts to the current page with action=disapprove.
*/
if (!function_exists('disapproveModalRendered')) {
    function disapproveModalRendered(): bool { return true; }
}
?>
<!-- Disapprove Member Modal -->
<div id="disapproveModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1050; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:8px; max-width:520px; width:92%; box-shadow:0 4px 24px rgba(0,0,0,0.3);">
        <form method="POST" id="disapproveForm">
            <div style="background:#dc3545; color:#fff; padding:12px 16px; border-radius:8px 8px 0 0; display:flex; justify-content:space-between; align-items:center;">
                <h5 style="margin:0; font-size:1.1rem;">Disapprove Member</h5>
                <button type="button" onclick="closeDisapproveModal()" style="background:none; border:none; color:#fff; font-size:1.5rem; line-height:1; cursor:pointer;">&times;</button>
            </div>
            <div style="padding:16px;">
                <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()); ?>">
                <input type="hidden" name="action" value="disapprove">
                <input type="hidden" name="member_id" id="disapproveMemberId">
                <p class="text-muted" style="margin-top:0;">
                    Please provide a clear reason for disapproving this member. The reason will be
                    recorded and visible to authorized staff (Admin, Church Pastor and the relevant
                    Homecell Pastor).
                </p>
                <div class="form-group">
                    <label>Reason for Disapproval <span class="text-danger">*</span></label>
                    <textarea name="reason" id="disapproveReason" class="form-control" rows="4" required
                              placeholder="e.g. Incomplete registration details / Not a member of this homecell / Documentation missing..."></textarea>
                </div>
            </div>
            <div style="padding:12px 16px; border-top:1px solid #eee; display:flex; justify-content:flex-end; gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeDisapproveModal()">Cancel</button>
                <button type="submit" class="btn btn-danger">Disapprove Member</button>
            </div>
        </form>
    </div>
</div>

<script>
function openDisapproveModal(memberId) {
    document.getElementById('disapproveMemberId').value = memberId;
    var reason = document.getElementById('disapproveReason');
    if (reason) { reason.value = ''; }
    document.getElementById('disapproveModal').style.display = 'flex';
}
function closeDisapproveModal() {
    document.getElementById('disapproveModal').style.display = 'none';
}
</script>
