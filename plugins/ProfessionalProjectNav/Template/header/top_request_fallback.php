<?php
$pendingCount = 0;
try {
    if (class_exists('\\Kanboard\\Plugin\\RequestPlugin\\Model\\RequestModel')) {
        $rm = new \Kanboard\Plugin\RequestPlugin\Model\RequestModel($this->container);
        $pendingCount = (int) $rm->countInbox($this->userSession->getId());
    }
} catch (Exception $e) {
    $pendingCount = 0;
}
$countUrl = $this->url->href('RequestController', 'inboxCount', array('plugin' => 'RequestPlugin'));
$inboxUrl = $this->url->href('RequestController', 'inbox', array('plugin' => 'RequestPlugin'));
?>
<span id="ppn-top-request-source" class="ppn-top-request-source" style="display:none"
      data-ppn-count-url="<?= $this->text->e($countUrl) ?>"
      data-ppn-inbox-url="<?= $this->text->e($inboxUrl) ?>">
    <a href="<?= $this->text->e($inboxUrl) ?>"
       class="ppn-top-request-btn"
       title="<?= t('My Requests') ?>">
        <i class="fa fa-inbox" aria-hidden="true"></i>
        <span><?= t('Requests') ?></span>
        <?php if ($pendingCount > 0): ?>
            <span class="ppn-badge" data-ppn-badge="1"><?= $pendingCount > 99 ? '99+' : (int) $pendingCount ?></span>
        <?php else: ?>
            <span class="ppn-badge ppn-badge-empty" data-ppn-badge="1" style="display:none">0</span>
        <?php endif ?>
    </a>
</span>
