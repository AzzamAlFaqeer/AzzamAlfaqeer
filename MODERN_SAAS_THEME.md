# Modern SaaS Theme Guidelines

## الهدف

تحديث واجهة مشروع React الحالي إلى تصميم Modern SaaS مناسب لنظام محاسبي/ERP موجه للسوق السعودي.

المطلوب حاليًا هو تطبيق ثيم واحد فقط باسم Modern SaaS، لكن مع بناء Theme System قابل للتوسع مستقبلًا.

يجب إنشاء صفحة إعدادات لاختيار الثيمات، لكن حاليًا ستعرض ثيمًا واحدًا فقط وهو Modern SaaS.

عند إضافة ثيم جديد لاحقًا داخل ملف الثيمات، يجب أن يظهر تلقائيًا في صفحة اختيار الثيمات بدون تعديل الصفحة نفسها.

لا تضف Dark Mode الآن.

---

## وصف الثيم

الثيم المطلوب يجب أن يكون شبيهًا بمنصات SaaS العالمية الحديثة:

* واجهة فاتحة جدًا.
* خلفية ناعمة بتدرجات بسيطة.
* كروت بيضاء بحدود خفيفة.
* ظلال ناعمة وغير مزعجة.
* أزرار واضحة وحديثة.
* مساحات بيضاء واسعة.
* تصميم نظيف وفخم بدون ازدحام.
* مناسب للأنظمة السحابية ولوحات التحكم والاشتراكات وأنظمة ERP الحديثة.
* يدعم اللغة العربية واتجاه RTL بالكامل.

---

## ألوان الثيم

استخدم هذه الألوان كثوابت أساسية:

```ts
background: '#F6F8FB'
surface: '#FFFFFF'
surfaceSoft: '#EEF2FF'
primary: '#635BFF'
primaryHover: '#4F46E5'
accent: '#06B6D4'
textPrimary: '#111827'
textSecondary: '#6B7280'
border: '#E5E7EB'
success: '#10B981'
warning: '#F59E0B'
danger: '#EF4444'
```

---

## ملف الثيمات المقترح

أنشئ ملفًا مركزيًا للثيمات:

```txt
src/theme/themes.ts
```

حتى لو كان لدينا ثيم واحد فقط، يجب تعريفه داخل كائن `themes` حتى يكون النظام قابلًا للتوسع.

مثال:

```ts
export type ThemeName = 'modern-saas';

export type AppTheme = {
  name: ThemeName;
  label: string;
  description: string;
  colors: {
    background: string;
    surface: string;
    surfaceSoft: string;
    primary: string;
    primaryHover: string;
    accent: string;
    textPrimary: string;
    textSecondary: string;
    border: string;
    success: string;
    warning: string;
    danger: string;
  };
  radius: {
    sm: string;
    md: string;
    lg: string;
    xl: string;
    full: string;
  };
  shadow: {
    card: string;
    elevated: string;
    soft: string;
  };
};

export const themes: Record<ThemeName, AppTheme> = {
  'modern-saas': {
    name: 'modern-saas',
    label: 'Modern SaaS',
    description: 'ثيم SaaS حديث بواجهة فاتحة وتدرجات ناعمة مناسب للأنظمة السحابية.',
    colors: {
      background: '#F6F8FB',
      surface: '#FFFFFF',
      surfaceSoft: '#EEF2FF',
      primary: '#635BFF',
      primaryHover: '#4F46E5',
      accent: '#06B6D4',
      textPrimary: '#111827',
      textSecondary: '#6B7280',
      border: '#E5E7EB',
      success: '#10B981',
      warning: '#F59E0B',
      danger: '#EF4444',
    },
    radius: {
      sm: '10px',
      md: '14px',
      lg: '20px',
      xl: '28px',
      full: '999px',
    },
    shadow: {
      card: '0 14px 40px rgba(99, 91, 255, 0.08)',
      elevated: '0 24px 60px rgba(17, 24, 39, 0.12)',
      soft: '0 8px 24px rgba(17, 24, 39, 0.06)',
    },
  },
};

export const DEFAULT_THEME: ThemeName = 'modern-saas';
```

---

## تطبيق الثيم عبر CSS Variables

أنشئ ملف:

```txt
src/theme/applyTheme.ts
```

مثال:

```ts
import { AppTheme } from './themes';

export function applyTheme(theme: AppTheme) {
  const root = document.documentElement;

  root.style.setProperty('--color-background', theme.colors.background);
  root.style.setProperty('--color-surface', theme.colors.surface);
  root.style.setProperty('--color-surface-soft', theme.colors.surfaceSoft);
  root.style.setProperty('--color-primary', theme.colors.primary);
  root.style.setProperty('--color-primary-hover', theme.colors.primaryHover);
  root.style.setProperty('--color-accent', theme.colors.accent);
  root.style.setProperty('--color-text-primary', theme.colors.textPrimary);
  root.style.setProperty('--color-text-secondary', theme.colors.textSecondary);
  root.style.setProperty('--color-border', theme.colors.border);
  root.style.setProperty('--color-success', theme.colors.success);
  root.style.setProperty('--color-warning', theme.colors.warning);
  root.style.setProperty('--color-danger', theme.colors.danger);

  root.style.setProperty('--radius-sm', theme.radius.sm);
  root.style.setProperty('--radius-md', theme.radius.md);
  root.style.setProperty('--radius-lg', theme.radius.lg);
  root.style.setProperty('--radius-xl', theme.radius.xl);
  root.style.setProperty('--radius-full', theme.radius.full);

  root.style.setProperty('--shadow-card', theme.shadow.card);
  root.style.setProperty('--shadow-elevated', theme.shadow.elevated);
  root.style.setProperty('--shadow-soft', theme.shadow.soft);

  root.setAttribute('data-theme', theme.name);
}
```

---

## Theme Provider

أنشئ Theme Provider حتى لو يوجد ثيم واحد حاليًا، لأن الهدف أن يكون النظام قابلًا لإضافة ثيمات مستقبلًا.

```txt
src/theme/ThemeProvider.tsx
src/theme/useTheme.ts
```

مثال:

```tsx
import React, { createContext, useEffect, useMemo, useState } from 'react';
import { applyTheme } from './applyTheme';
import { DEFAULT_THEME, ThemeName, themes } from './themes';

type ThemeContextValue = {
  themeName: ThemeName;
  setThemeName: (themeName: ThemeName) => void;
  currentTheme: (typeof themes)[ThemeName];
};

export const ThemeContext = createContext<ThemeContextValue | null>(null);

const STORAGE_KEY = 'app-theme';

export function ThemeProvider({ children }: { children: React.ReactNode }) {
  const [themeName, setThemeNameState] = useState<ThemeName>(() => {
    const savedTheme = localStorage.getItem(STORAGE_KEY) as ThemeName | null;
    return savedTheme && themes[savedTheme] ? savedTheme : DEFAULT_THEME;
  });

  const currentTheme = themes[themeName];

  useEffect(() => {
    applyTheme(currentTheme);
    localStorage.setItem(STORAGE_KEY, themeName);
  }, [themeName, currentTheme]);

  const setThemeName = (newThemeName: ThemeName) => {
    if (!themes[newThemeName]) return;
    setThemeNameState(newThemeName);
  };

  const value = useMemo(
    () => ({
      themeName,
      setThemeName,
      currentTheme,
    }),
    [themeName, currentTheme]
  );

  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}
```

```tsx
import { useContext } from 'react';
import { ThemeContext } from './ThemeProvider';

export function useTheme() {
  const context = useContext(ThemeContext);

  if (!context) {
    throw new Error('useTheme must be used inside ThemeProvider');
  }

  return context;
}
```

ثم لف التطبيق:

```tsx
<ThemeProvider>
  <App />
</ThemeProvider>
```

---

## صفحة إعدادات اختيار الثيمات

أنشئ صفحة داخل الإعدادات مثل:

```txt
src/pages/settings/ThemeSettingsPage.tsx
```

المطلوب:

* عنوان الصفحة: إعدادات المظهر
* وصف: اختر شكل النظام المناسب لك.
* عرض الثيمات من `Object.values(themes)`.
* حاليًا ستظهر بطاقة واحدة فقط: Modern SaaS.
* لا تكتب اسم الثيم يدويًا داخل الصفحة.
* عند إضافة ثيم جديد داخل `themes.ts` يظهر تلقائيًا.
* عند اختيار الثيم يتم حفظه في localStorage.
* أظهر حالة الثيم الحالي.

مثال:

```tsx
import { themes, ThemeName } from '../../theme/themes';
import { useTheme } from '../../theme/useTheme';

export function ThemeSettingsPage() {
  const { themeName, setThemeName } = useTheme();

  return (
    <main className="app-page settings-page">
      <section className="settings-header">
        <h1>إعدادات المظهر</h1>
        <p className="text-muted">اختر شكل النظام المناسب لك. حاليًا يتوفر ثيم Modern SaaS، ويمكن إضافة ثيمات أخرى لاحقًا بسهولة.</p>
      </section>

      <section className="theme-grid">
        {Object.values(themes).map((theme) => {
          const isActive = theme.name === themeName;

          return (
            <button
              key={theme.name}
              type="button"
              className={`theme-card app-card ${isActive ? 'active' : ''}`}
              onClick={() => setThemeName(theme.name as ThemeName)}
            >
              <div className="theme-preview">
                <span style={{ background: theme.colors.background }} />
                <span style={{ background: theme.colors.surface }} />
                <span style={{ background: theme.colors.primary }} />
                <span style={{ background: theme.colors.accent }} />
              </div>

              <div className="theme-info">
                <h3>{theme.label}</h3>
                <p>{theme.description}</p>
              </div>

              <div className="theme-action">
                {isActive ? 'الثيم الحالي' : 'اختيار الثيم'}
              </div>
            </button>
          );
        })}
      </section>
    </main>
  );
}
```

ملاحظة مهمة:
يسمح باستخدام inline style فقط داخل `theme-preview` لعرض ألوان الثيم، أما باقي الصفحات والمكونات يجب أن تعتمد على CSS Variables.

---

## CSS عام

حدّث ملف CSS العام، مثل:

```txt
src/index.css
```

أو الملف المستخدم حاليًا للـ global styles.

```css
:root {
  direction: rtl;
  font-family: 'IBM Plex Sans Arabic', 'Tajawal', 'Cairo', sans-serif;
}

* {
  box-sizing: border-box;
}

body {
  margin: 0;
  background:
    radial-gradient(circle at top left, rgba(99, 91, 255, 0.12), transparent 34%),
    radial-gradient(circle at bottom right, rgba(6, 182, 212, 0.10), transparent 30%),
    var(--color-background);
  color: var(--color-text-primary);
}

.app-page {
  min-height: 100vh;
  background: transparent;
  color: var(--color-text-primary);
}

.app-card {
  background: rgba(255, 255, 255, 0.86);
  color: var(--color-text-primary);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-card);
  backdrop-filter: blur(14px);
}

.text-muted {
  color: var(--color-text-secondary);
}
```

---

## تصميم الصفحة الرئيسية Home

حدّث صفحة Home الحالية لتصبح Landing Page حديثة بنمط SaaS.

### Navbar

يحتوي على:

* شعار النظام في اليمين.
* روابط بسيطة:

  * الرئيسية
  * المميزات
  * الأسعار
  * تواصل معنا
* زر واضح:

  * تسجيل الدخول
  * أو ابدأ الآن

### Hero Section

عنوان عربي قوي:

```txt
نظام محاسبي سحابي لإدارة أعمالك بذكاء
```

وصف:

```txt
أدر الفواتير، العملاء، المخزون، التقارير، والمدفوعات من منصة واحدة مصممة للشركات السعودية.
```

أزرار:

* ابدأ الآن
* مشاهدة المميزات

### Dashboard Preview

أنشئ معاينة Dashboard جذابة تحتوي على:

* كروت إحصائيات:

  * إجمالي المبيعات
  * الفواتير المدفوعة
  * العملاء
  * صافي الربح
* رسم بياني وهمي بسيط.
* جدول فواتير مصغر.
* Badges للحالات:

  * مدفوعة
  * معلقة
  * متأخرة

### Features Section

كروت مميزات:

* الفوترة الإلكترونية
* إدارة العملاء
* إدارة المخزون
* التقارير المالية
* الربط البنكي
* صلاحيات المستخدمين

### Stats Section

أرقام تسويقية بسيطة:

* +5000 فاتورة
* +300 عميل
* 99% رضا العملاء
* دعم فني سريع

### CTA Section

قسم ختامي بنص:

```txt
ابدأ إدارة حساباتك بطريقة أسهل اليوم
```

### Footer

Footer بسيط يحتوي على روابط مختصرة وحقوق النظام.

---

## المكونات القابلة لإعادة الاستخدام

أنشئ أو حدّث المكونات التالية حسب الموجود في المشروع:

```txt
components/ui/AppButton.tsx
components/ui/AppCard.tsx
components/ui/AppBadge.tsx
components/ui/AppInput.tsx
components/layout/Navbar.tsx
components/layout/Sidebar.tsx
components/layout/Footer.tsx
```

---

## قواعد مهمة

* حاليًا يوجد ثيم واحد فقط: Modern SaaS.
* يجب إنشاء صفحة اختيار ثيمات رغم أن الموجود حاليًا ثيم واحد.
* لا تضف Dark Mode الآن.
* لا تكتب الألوان مباشرة داخل الصفحات أو المكونات.
* استخدم CSS Variables.
* اجعل صفحة اختيار الثيمات تقرأ من `Object.values(themes)`.
* اجعل إضافة ثيم جديد مستقبلًا تتم بإضافته داخل `themes.ts` فقط قدر الإمكان.
* اجعل التصميم RTL بالكامل.
* حافظ على وظائف المشروع الحالية.
* لا تكسر الـ routing أو الـ state management الحالي.
* تأكد أن التصميم Responsive.
* تأكد من وضوح التباين.
* اجعل الكود منظمًا وسهل التوسع.

---

## النتيجة النهائية

المخرجات المطلوبة:

* Theme System كامل وقابل للتوسع.
* ثيم واحد جاهز باسم Modern SaaS.
* صفحة إعدادات لاختيار الثيمات تعرض Modern SaaS حاليًا.
* حفظ اختيار المستخدم في localStorage.
* واجهة Home حديثة بنمط SaaS.
* مكونات UI قابلة لإعادة الاستخدام.
* CSS Variables مركزية.
* تصميم عربي RTL.
* كود نظيف ومنظم داخل مشروع React الحالي.
