<?php
// دریافت نقش و وضعیت کاربر جاری
$isAppAdmin = $this->user->isAdmin();
$userId = $this->user->getId();
$projectId = $this->app->request->getIntegerParam('project_id');

// اگر کاربر ادمین است، اصلاً هیچ استایل محدودیتی اعمال نشود
if ($isAppAdmin) {
    return;
}

$isExpert = false;

if ($projectId > 0) {
    $projectRole = $this->app->projectUserRoleModel->getUserRole($projectId, $userId);
    // اگر نقش درون پروژه Expert بود
    if ($projectRole === 'Expert') {
        $isExpert = true;
    }
} else {
    // برای صفحاتی مثل داشبورد (که project_id ندارند):
    // اگر کاربر در پروژه‌هایش نقش اکسپرت دارد و ادمین نیست:
    $isExpert = true; 
}
?>

<?php if ($isExpert): ?>
<style>
<?php include __DIR__ . '/clean_expert.css'; ?>
</style>
<?php endif; ?>
