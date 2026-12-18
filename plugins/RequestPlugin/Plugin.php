<?php

namespace Kanboard\Plugin\RequestPlugin;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Translator;

class Plugin extends Base
{
    public function initialize()
    {
        // Ensure RequestModel is in DIC for templates (badge count)
        $this->container['requestModel'] = $this->container->factory(function ($c) {
            return new \Kanboard\Plugin\RequestPlugin\Model\RequestModel($c);
        });

        $this->helper->register('requestHelper', '\Kanboard\Plugin\RequestPlugin\Helper\RequestHelper');

        $this->route->addRoute('/requests', 'RequestController', 'index', 'RequestPlugin');
        $this->route->addRoute('/requests/inbox', 'RequestController', 'inbox', 'RequestPlugin');
        $this->route->addRoute('/requests/archive', 'RequestController', 'archive', 'RequestPlugin');
        $this->route->addRoute('/requests/sent', 'RequestController', 'sent', 'RequestPlugin');
        $this->route->addRoute('/requests/all', 'RequestController', 'all', 'RequestPlugin');
        $this->route->addRoute('/requests/create', 'RequestController', 'create', 'RequestPlugin');
        $this->route->addRoute('/requests/create-from-task/:task_id', 'RequestController', 'createFromTask', 'RequestPlugin');
        $this->route->addRoute('/requests/form', 'RequestController', 'form', 'RequestPlugin');
        $this->route->addRoute('/requests/save', 'RequestController', 'save', 'RequestPlugin');
        $this->route->addRoute('/requests/show/:request_id', 'RequestController', 'show', 'RequestPlugin');
        $this->route->addRoute('/requests/accept/:request_id', 'RequestController', 'accept', 'RequestPlugin');
        $this->route->addRoute('/requests/reject/:request_id', 'RequestController', 'reject', 'RequestPlugin');
        $this->route->addRoute('/requests/forward/:request_id', 'RequestController', 'forward', 'RequestPlugin');
        $this->route->addRoute('/requests/comment/:request_id', 'RequestController', 'comment', 'RequestPlugin');
        $this->route->addRoute('/requests/convert/:request_id', 'RequestController', 'convert', 'RequestPlugin');
        $this->route->addRoute('/requests/users/:project_id', 'RequestController', 'users', 'RequestPlugin');
        $this->route->addRoute('/requests/complete/:request_id', 'RequestController', 'complete', 'RequestPlugin');
        $this->route->addRoute('/requests/attachment/:attachment_id', 'RequestController', 'downloadAttachment', 'RequestPlugin');
        $this->route->addRoute('/requests/attachments/upload/:request_id', 'RequestController', 'uploadAttachments', 'RequestPlugin');
        $this->route->addRoute('/requests/attachments/delete-confirm/:attachment_id', 'RequestController', 'confirmAttachmentDelete', 'RequestPlugin');
        $this->route->addRoute('/requests/attachments/delete/:attachment_id', 'RequestController', 'deleteAttachment', 'RequestPlugin');
        $this->route->addRoute('/requests/inbox-count', 'RequestController', 'inboxCount', 'RequestPlugin');
        $this->route->addRoute('/requests/edit/:request_id', 'RequestController', 'edit', 'RequestPlugin');
        $this->route->addRoute('/requests/update/:request_id', 'RequestController', 'update', 'RequestPlugin');
        $this->route->addRoute('/requests/delete-confirm/:request_id', 'RequestController', 'confirmDelete', 'RequestPlugin');
        $this->route->addRoute('/requests/delete/:request_id', 'RequestController', 'delete', 'RequestPlugin');

        $this->template->hook->attach('template:project-list:menu:after', 'RequestPlugin:layout/menu');
        $this->template->hook->attach('template:dashboard:sidebar', 'RequestPlugin:layout/menu');
        $this->template->hook->attach('template:layout:main-menu', 'RequestPlugin:layout/menu');
        $this->template->hook->attach('template:header:dropdown', 'RequestPlugin:layout/header_dropdown');

        // Sidebar action + header button fallback (primary button is in ManualProgress priority_chip)
        $this->template->hook->attach('template:task:sidebar:actions', 'RequestPlugin:task/sidebar_request');
        $this->template->hook->attach('template:task:details:first-column', 'RequestPlugin:task/header_request_button');

        // Request links (like internal/external links block)
        $this->template->hook->attach('template:task:show:bottom', 'RequestPlugin:task/request_links');
        $this->template->hook->attach('template:task:details:bottom', 'RequestPlugin:task/request_links');

        $this->hook->on('template:layout:css', array('template' => 'plugins/RequestPlugin/Assets/css/request.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/RequestPlugin/Assets/js/request.js'));

        // Prevent SQL errors: never pass upload/meta keys into tasks table
        $stripTaskJunk = function (array &$values) {
            foreach (array(
                'files', 'screenshot', 'another_task', 'duplicate_multiple_projects',
                'csrf', 'csrf_token', 'project_ids', 'hr_role_key', 'owner_role_key',
                'return_to', 'request_type', 'impact', 'initial_comment', 'external_reference',
                'extra_start', 'extra_end', 'extra_budget', 'extra_justification',
                'extra_doc_type', 'extra_doc_action', 'extra_system', 'extra_urgency',
                'extra_solution', 'extra_details', 'attachment',
            ) as $k) {
                unset($values[$k]);
            }
            // files sometimes arrives as nested array from multipart
            if (isset($values['file'])) {
                unset($values['file']);
            }
        };
        $this->hook->on('model:task:creation:prepare', $stripTaskJunk);
        $this->hook->on('model:task:modification:prepare', $stripTaskJunk);
        $this->hook->on('controller:task-creation:form:after-validation', $stripTaskJunk);
        $this->hook->on('controller:task:form:after-validation', $stripTaskJunk);


        // After task creation: if converting from request, link linked_task_id
        
        // Prefill task creation form when converting a request
        $this->hook->on('controller:task-creation:form:default', function (array $default_values) {
            if (empty($_SESSION['request_convert_values']) || !is_array($_SESSION['request_convert_values'])) {
                return $default_values;
            }
            $requestId = (int) ($_SESSION['request_convert_id'] ?? 0);
            if ($requestId <= 0 || !$this->requestModel->getById($requestId)) {
                unset($_SESSION['request_convert_id'], $_SESSION['request_convert_values']);
                return $default_values;
            }
            $pre = $_SESSION['request_convert_values'];
            // Only apply once per form open; keep request_convert_id until aftersave
            foreach ($pre as $k => $v) {
                if ($v !== null && $v !== '') {
                    $default_values[$k] = $v;
                }
            }
            return $default_values;
        });

        $this->hook->on('model:task:creation:aftersave', function ($taskId) {
            $requestId = isset($_SESSION['request_convert_id']) ? (int) $_SESSION['request_convert_id'] : 0;
            if ($requestId > 0 && $taskId) {
                $this->db->table('requests')->eq('id', $requestId)->eq('is_deleted', 0)->update(array(
                    'linked_task_id' => (int) $taskId,
                    'converted_by' => (int) $this->userSession->getId(),
                    'converted_at' => date('Y-m-d H:i:s'),
                    'status' => 'converted',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                unset($_SESSION['request_convert_id']);
                unset($_SESSION['request_convert_values']);
            }
        });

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
                'RequestTypeModel',
                'RequestAttachmentModel',
            ),
        );
    }

    public function getApplicationAccess()
    {
        return array('RequestController' => 'app-user');
    }

    public function getPluginName() { return 'Request'; }
    public function getPluginDescription() { return 'Typed requests with org hierarchy, impact scoring, attachments, task links'; }
    public function getPluginAuthor() { return 'Custom'; }
    public function getPluginVersion() { return '1.6.0'; }
    public function getCompatibleVersion() { return '>=1.2.0'; }
    public function getPluginHomepage() { return ''; }
}
