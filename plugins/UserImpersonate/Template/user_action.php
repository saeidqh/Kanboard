<?php if ($this->user->isAdmin() && isset($user['id']) && $user['id'] != $this->user->getId()): ?>
    <li>
        <?= $this->url->icon(
            'user-secret',
            t('Login as this user (Impersonate)'),
            'ImpersonateController',
            'start',
            ['plugin' => 'UserImpersonate', 'user_id' => $user['id'], 'csrf_token' => $this->app->getToken()->getCSRFToken()],
            false,
            'impersonate-btn'
        ) ?>
    </li>
<?php endif ?>
