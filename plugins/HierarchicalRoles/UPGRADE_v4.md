# HierarchicalRoles 4.0.0 – بسته کامل

## خلاصه قابلیت‌ها

1. **چند نقش برای یک کاربر** در یک پروژه (محدودیت UNIQUE حذف شد)
2. **نقش متناظر هلدینگ** (`related_role_id` + `is_canonical`)
3. **Context پیش‌فرض = All** → کاربر همه تسک‌های اساین‌شده به خودش/نقش‌هایش را در همه پروژه‌ها می‌بیند
4. **دراپ‌داون نقش فعال** در بالای Board برای انتخاب Role+Project
5. **اساین به پست + فرد** (فیلد `owner_role_id`)
6. **نقش خالی** قابل اساین است؛ اگر زیرمجموعه داشته باشد در لیست می‌آید
7. **فقط افراد هلدینگ** نقش‌های متناظر پروژه‌های MIS/KISH را در فیلد اساین می‌بینند

## نصب

1. بک‌آپ دیتابیس + پوشه plugins
2. اجرای SQL: `Schema/upgrade_v4_multi_role_related.sql`  
   یا اجازه دهید migration خودکار Kanboard (version_4) اجرا شود
3. جایگزینی پوشه HierarchicalRoles
4. Disable → Enable پلاگین

## تنظیم نقش‌های متناظر

1. در پروژه هلدینگ، نقش‌ها را با تیک **Canonical / Holding role** علامت بزنید
2. در پروژه‌های MIS و KISH، برای هر نقش فیلد **Related Holding Role ID** را با ID نقش متناظر در هلدینگ پر کنید  
   (یا از جدول `plugin_role_mappings` استفاده کنید)

## UI جدید

- نوار **نقش فعال** بالای Board / Dashboard
- در فرم Forward: انتخاب پست+پروژه → سپس افراد آن پست
- نقش خالی با راهنما نمایش داده می‌شود

## API کمکی (Helper)

```php
$h = $this->helper->hierarchicalRoleHelper;

$h->getUserRoleContexts();           // همه نقش‌های کاربر
$h->getAssignableRoleTargets();      // نقش‌هایی که می‌تواند به آن‌ها اساین کند
$h->getUsersInRole($roleId);         // افراد یک نقش
$h->getActiveContext();              // all | role
$h->applyBoardVisibilityAllContexts($query);
```
