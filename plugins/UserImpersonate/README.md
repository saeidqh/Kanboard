# UserImpersonate (Kanboard Plugin)

Allow administrators to temporarily impersonate (login as) another user for support/debugging, and return to their own account with one click.

## Compatibility
Kanboard >= 1.2.0

## Installation
1. Copy the `UserImpersonate` folder into `plugins/` of your Kanboard installation.
2. Or unzip `UserImpersonate.zip` into `plugins/` so the path is `plugins/UserImpersonate/Plugin.php`.
3. Enable the plugin? Kanboard auto-loads plugins in that folder; no config needed.

## Usage
- As an **administrator**, open a user's profile / user list dropdown and click **Impersonate this user**.
- A red banner appears at the top on every page while impersonating.
- Click **Stop impersonation and return to your account** in the banner to restore your original admin session.
- CSRF token is required for both start and stop actions.

## Security notes
- Only administrators (`userSession->isAdmin()`) can start impersonation.
- Cannot impersonate yourself.
- Original admin id stored in session (`impersonator_original_admin_id` / `original_admin_id`) and cleared on stop.
- Treat with caution: actions are logged as the impersonated user in Kanboard. Use only for support.

## Files
- `Plugin.php` - hooks: `template:user:sidebar:actions`, `template:user:dropdown`, `template:layout:top`
- `Controller/ImpersonateController.php` - `start()` / `stop()`
- `Template/user_action.php`, `Template/top_banner.php`
- `Locale/en_US/`, `Locale/fa_IR/`

Version 1.0.0
