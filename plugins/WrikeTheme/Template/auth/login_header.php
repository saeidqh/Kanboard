<?php
// Safe config loading — avoid configModel on public login page
global $themeWrikeConfig;
$configPath = DATA_DIR . '/files/WrikeTheme/config.php';
if (file_exists($configPath)) {
    require_once($configPath);
}

$logo = '';
if (!empty($themeWrikeConfig['logo'])) {
    $logo = $themeWrikeConfig['logo'];
}
?>
<!-- WrikeTheme split login shell -->
<div class="wrike-login-page" id="wrike-login-root">
  <div class="wrike-login-shell">
    <div class="wrike-login-left">
      <div class="wrike-login-left-inner" id="wrike-login-left-inner">
        <div class="wrike-login-badge">
          <span>Task Manager System</span>
        </div>
        <h1 class="wrike-login-title">Welcome Back</h1>
        <p class="wrike-login-subtitle">Please enter your credentials to log in</p>
