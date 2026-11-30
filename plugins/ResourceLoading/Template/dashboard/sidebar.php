<li <?= $this->app->checkMenuSelection('ResourceLoadingController') ?>>
    <?= $this->url->link(t('Resource Loading'), 'ResourceLoadingController', 'show', array('plugin' => 'ResourceLoading')) ?>
</li>
