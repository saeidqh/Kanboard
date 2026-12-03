<?php

namespace Kanboard\Plugin\RequestPlugin;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;

class Plugin extends Base
{
    public function initialize()
    {
        $this->helper->register('requestHelper', '\Kanboard\Plugin\RequestPlugin\Helper\RequestHelper');

        $this->route->addRoute('/requests', 'RequestController', 'index', 'RequestPlugin');
        $this->route->addRoute('/requests/inbox', 'RequestController', 'inbox', 'RequestPlugin');
        $this->route->addRoute('/requests/sent', 'RequestController', 'sent', 'RequestPlugin');
        $this->route->addRoute('/requests/all', 'RequestController', 'all', 'RequestPlugin');
        $this->route->addRoute('/requests/create', 'RequestController', 'create', 'RequestPlugin');
        $this->route->addRoute('/requests/create-from-task/:task_id', 'RequestController', 'createFromTask', 'RequestPlugin');
        $this->route->addRoute('/requests/save', 'RequestController', 'save', 'RequestPlugin');
        $this->route->addRoute('/requests/show/:request_id', 'RequestController', 'show', 'RequestPlugin');
        $this->route->addRoute('/requests/accept/:request_id', 'RequestController', 'accept', 'RequestPlugin');
        $this->route->addRoute('/requests/reject/:request_id', 'RequestController', 'reject', 'RequestPlugin');
        $this->route->addRoute('/requests/forward/:request_id', 'RequestController', 'forward', 'RequestPlugin');
        $this->route->addRoute('/requests/comment/:request_id', 'RequestController', 'comment', 'RequestPlugin');
        $this->route->addRoute('/requests/convert/:request_id', 'RequestController', 'convert', 'RequestPlugin');
        $this->route->addRoute('/requests/users/:project_id', 'RequestController', 'users', 'RequestPlugin');
        $this->route->addRoute('/requests/complete/:request_id', 'RequestController', 'complete', 'RequestPlugin');

        $this->template->hook->attach('template:project-list:menu:after', 'RequestPlugin:layout/menu');
        $this->template->hook->attach('template:dashboard:sidebar', 'RequestPlugin:layout/menu');
        $this->template->hook->attach('template:layout:main-menu', 'RequestPlugin:layout/menu');
        $this->template->hook->attach('template:header:dropdown', 'RequestPlugin:layout/header_dropdown');

        // Button next to Forward on task
        $this->template->hook->attach('template:task:sidebar:actions', 'RequestPlugin:task/sidebar_request');

        // Request links on task detail (like external links)
        $this->template->hook->attach('template:task:details:bottom', 'RequestPlugin:task/request_links');
        $this->template->hook->attach('template:task:show:bottom', 'RequestPlugin:task/request_links');

        $this->hook->on('template:layout:css', array('template' => 'plugins/RequestPlugin/Assets/css/request.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/RequestPlugin/Assets/js/request.js'));
    }

    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__ . '/Locale');
    }

    public function getClasses()
    {
        return array(
            'Plugin\RequestPlugin\Model' => array(
                'RequestModel',
                'RequestCommentModel',
                'RequestHistoryModel',
            ),
        );
    }

    public function getApplicationAccess()
    {
        return array(
            'RequestController' => 'app-user',
        );
    }

    public function getPluginName()
    {
        return 'Request';
    }

    public function getPluginDescription()
    {
        return 'Requests with reverse org hierarchy: children request to parents; link requests from tasks';
    }

    public function getPluginAuthor()
    {
        return 'Custom';
    }

    public function getPluginVersion()
    {
        return '1.1.0';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.0';
    }

    public function getPluginHomepage()
    {
        return '';
    }
}
