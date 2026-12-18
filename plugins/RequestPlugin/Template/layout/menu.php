<?php
/**
 * Inbox badge on dashboard/sidebar.
 * Uses DB directly so it never depends on requestModel DIC registration.
 */
$inboxCount = 0;
try {
    $uid = 0;
    if (isset($this->userSession) || true) {
        try {
            $uid = (int) $this->userSession->getId();
        } catch (Exception $e) {
            $uid = 0;
        } catch (Error $e) {
            $uid = 0;
        }
    }
    if ($uid <= 0) {
        try {
            $uid = (int) $this->user->getId();
        } catch (Exception $e) {
            $uid = 0;
        }
    }

    if ($uid > 0) {
        $inboxCount = (int) $this->db->table('requests')
            ->eq('is_deleted', 0)
            ->eq('current_holder_id', $uid)
            ->neq('status', 'completed')
            ->neq('status', 'cancelled')
            ->neq('status', 'rejected')
            ->count();
    }
} catch (Exception $e) {
    $inboxCount = 0;
} catch (Error $e) {
    $inboxCount = 0;
}
?>
<li <?= $this->app->checkMenuSelection('RequestController') ?>>
    <a href="<?= $this->url->href('RequestController', 'inbox', array('plugin' => 'RequestPlugin')) ?>">
        <i class="fa fa-exchange fa-fw"></i>
        <?= t('Requests') ?>
        <?php if ($inboxCount > 0): ?>
            <span class="req-inbox-badge" title="<?= t('Inbox') ?>"><?= (int) $inboxCount ?></span>
        <?php endif; ?>
    </a>
</li>
