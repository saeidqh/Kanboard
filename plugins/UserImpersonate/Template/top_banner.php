<?php
$originalAdminId = null;
if (session_status() === PHP_SESSION_ACTIVE || isset($_SESSION)) {
    $originalAdminId = ($_SESSION['impersonator_original_admin_id'] ?? null);
    if (empty($originalAdminId)) {
        $originalAdminId = ($_SESSION['original_admin_id'] ?? null);
    }
}
?>
<?php if (! empty($originalAdminId)): ?>
<div class="user-impersonate-banner" style="background:#d9534f;color:#fff;padding:10px 15px;text-align:center;">
    <strong><?= t('You are impersonating another user.') ?></strong>
    <a style="color:#fff;text-decoration:underline;margin-left:10px;" href="<?= $this->url->href('ImpersonateController', 'stop', ['plugin' => 'UserImpersonate', 'csrf_token' => $this->token->getToken()]) ?>">
        <?= t('Stop impersonation and return to your account') ?>
    </a>
</div>
<?php endif ?>
