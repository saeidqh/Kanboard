<?php
$isRequestActive = false;
try {
    $isRequestActive =
        $this->app->checkMenuSelection('RequestController', 'index', 'RequestPlugin')
        || $this->app->checkMenuSelection('RequestController', 'inbox', 'RequestPlugin')
        || $this->app->checkMenuSelection('RequestController', 'sent', 'RequestPlugin')
        || $this->app->checkMenuSelection('RequestController', 'all', 'RequestPlugin')
        || $this->app->checkMenuSelection('RequestController', 'archive', 'RequestPlugin')
        || $this->app->checkMenuSelection('RequestController', 'show', 'RequestPlugin')
        || $this->app->checkMenuSelection('RequestController', 'create', 'RequestPlugin')
        || $this->app->checkMenuSelection('RequestController', 'edit', 'RequestPlugin');
} catch (Exception $e) {
    $isRequestActive = false;
}

$pendingCount = 0;
try {
    if (isset($this->requestModel) && method_exists($this->requestModel, 'countInbox')) {
        $pendingCount = (int) $this->requestModel->countInbox($this->userSession->getId());
    } elseif (class_exists('\\Kanboard\\Plugin\\RequestPlugin\\Model\\RequestModel')) {
        $rm = new \Kanboard\Plugin\RequestPlugin\Model\RequestModel($this->container);
        $pendingCount = (int) $rm->countInbox($this->userSession->getId());
    }
} catch (Exception $e) {
    $pendingCount = 0;
}
?>
<li class="ppn-request-view<?= $isRequestActive ? ' active' : '' ?>">
    <a href="<?= $this->url->href('RequestController', 'inbox', array('plugin' => 'RequestPlugin')) ?>"
       class="view-request ppn-view-link"
       title="<?= t('Requests') ?>">
        <i class="fa fa-inbox" aria-hidden="true"></i>
        <?= t('Request') ?>
        <?php if ($pendingCount > 0): ?>
            <span class="ppn-badge" data-ppn-badge="1"><?= $pendingCount > 99 ? '99+' : (int) $pendingCount ?></span>
        <?php else: ?>
            <span class="ppn-badge ppn-badge-empty" data-ppn-badge="1" style="display:none">0</span>
        <?php endif ?>
    </a>
</li>
