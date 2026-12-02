# TaskForward 1.1 – Role-aware Forward

## تغییرات
- از متدهای جدید HierarchicalRoles v4 استفاده می‌کند.
- می‌تواند به نقش (حتی خالی) فوروارد کند.
- لیست گیرندگان شامل نقش‌های زیرمجموعه در پروژه‌های دیگر (از طریق related_role) هم می‌شود.

## استفاده پیشنهادی در فرم Forward

به جای فقط لیست کاربران، از این استفاده کنید:

```php
$roleTargets = $this->helper->hierarchicalRoleHelper->getAssignableRoleTargets();
// سپس در تمپلیت یک select برای Role+Project و یک select وابسته برای Users
```

وقتی نقش انتخاب شد و vacant بود، `to_user_id` می‌تواند 0 باشد و فقط `owner_role_id` ست شود.
