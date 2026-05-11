# Theme System Guide

## الهدف
هذا المشروع يستخدم نظام ثيم مركزي قابل للتوسع. حاليًا يوجد ثيم واحد:
- `modern-saas`

عند إضافة ثيم جديد في ملف الثيمات، يظهر تلقائيًا في صفحة:
- `settings/themes`

## مصدر الثيمات
- تعريف الثيمات: `src/theme/themes.js`
- تطبيق متغيرات CSS على الجذر: `src/theme/applyTheme.js`
- مزود الثيم العام: `src/theme/ThemeProvider.jsx`
- هوك الاستخدام: `src/theme/useTheme.js`

## قواعد إلزامية
1. لا تستخدم ألوان ثابتة داخل الصفحات أو المكونات.
2. استخدم متغيرات CSS من النظام المركزي (`--color-*`, `--radius-*`, `--shadow-*`).
3. لا تضف `Dark Mode` حاليًا.
4. حافظ على RTL والنصوص العربية.
5. لا تغيّر الـ routing أو الوظائف إلا عند الضرورة.

## مكونات UI القياسية
- زر: `AppButton` من `src/components/ui/AppButton.jsx`
- بطاقة: `AppCard` من `src/components/ui/AppCard.jsx`
- حالة/وسم: `AppBadge` من `src/components/ui/AppBadge.jsx`

استخدم هذه المكونات بدل أنماط Bootstrap القديمة مثل:
- `btn`, `btn-primary`, `badge bg-*`, `text-danger`, `table-*`

## Utilities معتمدة
- `required-mark` لتمييز النجمة الإلزامية `*`
- `app-text-danger`, `app-text-success`, `app-text-warning`, `app-text-info` عند الحاجة لحالة نصية

## إضافة ثيم جديد (خطوات سريعة)
1. أضف كائن ثيم جديد داخل `src/theme/themes.js` بنفس البنية.
2. عرّف الألوان والـ radius والـ shadow كاملة.
3. لا تعدّل صفحة `ThemeSettingsPage` يدويًا (تقرأ الثيمات تلقائيًا).
4. شغّل:
   - `npm run build`
5. راجع بصريًا الصفحة الرئيسية + الصفحات الأساسية للتأكد من الاتساق.

## Checklist قبل الدمج
- لا يوجد استخدام مباشر لـ `#hex` داخل JSX.
- لا يوجد `badge bg-*` أو `btn-outline-*` داخل الصفحات.
- كل الأزرار/البطاقات/الحالات عبر `AppButton/AppCard/AppBadge`.
- `npm run build` ناجح.
