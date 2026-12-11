<?php

namespace Kanboard\Plugin\ResourceLoading;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;

class Plugin extends Base
{
    public function initialize()
    {
        $this->route->addRoute('resource-loading', 'ResourceLoadingController', 'show', 'ResourceLoading');
        $this->route->addRoute('resource-loading/data', 'ResourceLoadingController', 'data', 'ResourceLoading');
        $this->route->addRoute('resource-loading/export', 'ResourceLoadingController', 'export', 'ResourceLoading');

        $this->template->hook->attach('template:dashboard:sidebar', 'ResourceLoading:dashboard/sidebar');
        $this->template->hook->attach('template:project-header:view-switcher', 'ResourceLoading:project_header/views');
    }

    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__ . '/Locale');
    }

    public function getPluginName()
    {
        return 'ResourceLoading';
    }

    public function getPluginDescription()
    {
        return t('Resource Loading Chart (Workload / Resource Histogram) with hierarchical org-structure scope');
    }

    public function getPluginAuthor()
    {
        return 'Grok Assistant';
    }

    public function getPluginVersion()
    {
        return '1.1.0';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.20';
    }

    public function getPluginHomepage()
    {
        return 'https://github.com/kanboard/kanboard';
    }
}
