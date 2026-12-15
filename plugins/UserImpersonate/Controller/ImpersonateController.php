<?php
namespace Kanboard\Plugin\UserImpersonate\Controller;
use Kanboard\Controller\BaseController;
class ImpersonateController extends BaseController
{
    public function start()
    {
        if (! $this->userSession->isAdmin()) {
            $this->flash->error(t('Access denied. Only administrators can impersonate users.'));
            return $this->response->redirect($this->helper->url->to('DashboardController', 'show'));
        }
        $this->checkCSRFParam();
        $userId = $this->request->getIntegerParam('user_id');
        if (empty($userId)) {
            $this->flash->error(t('Invalid user.'));
            return $this->response->redirect($this->helper->url->to('UserListController', 'index'));
        }
        $targetUser = $this->userModel->getById($userId);
        if (empty($targetUser)) {
            $this->flash->error(t('User not found.'));
            return $this->response->redirect($this->helper->url->to('UserListController', 'index'));
        }
        $adminId = $this->userSession->getId();
        if ((int) $adminId === (int) $userId) {
            $this->flash->error(t('You are already logged in as this user.'));
            return $this->response->redirect($this->helper->url->to('DashboardController', 'show'));
        }
        // Save original admin in both keys for compatibility / restore logic
        $_SESSION['impersonator_original_admin_id'] = $adminId;
        $_SESSION['original_admin_id'] = $adminId;
        $this->userSession->initialize($targetUser);
        $this->flash->success(t('You are now impersonating %s.', $targetUser['username']));
        return $this->response->redirect($this->helper->url->to('DashboardController', 'show'));
    }
    public function stop()
    {
        $this->checkCSRFParam();
        $adminId = ($_SESSION['impersonator_original_admin_id'] ?? null);
        if (empty($adminId)) {
            $adminId = ($_SESSION['original_admin_id'] ?? null);
        }
        if (empty($adminId)) {
            $this->flash->error(t('No impersonation session found.'));
            return $this->response->redirect($this->helper->url->to('AuthController', 'login'));
        }
        $adminUser = $this->userModel->getById((int) $adminId);
        if (empty($adminUser)) {
            $this->flash->error(t('Original administrator account not found.'));
            return $this->response->redirect($this->helper->url->to('AuthController', 'login'));
        }
        $this->userSession->initialize($adminUser);
        unset($_SESSION['impersonator_original_admin_id']);
        unset($_SESSION['original_admin_id']);
        $this->flash->success(t('Impersonation stopped. You are back as %s.', $adminUser['username']));
        return $this->response->redirect($this->helper->url->to('DashboardController', 'show'));
    }
}
