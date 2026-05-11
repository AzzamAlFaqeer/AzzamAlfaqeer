import { themes } from '../../theme/themes';
import { useTheme } from '../../theme/useTheme';

export default function ThemeSettingsPage() {
  const { themeName, setThemeName } = useTheme();

  return (
    <main className="app-page settings-page">
      <section className="settings-header app-card">
        <h1>إعدادات المظهر</h1>
        <p className="app-text-muted">اختر شكل النظام المناسب لك. حاليًا يتوفر ثيم Modern SaaS، ويمكن إضافة ثيمات أخرى لاحقًا بسهولة.</p>
      </section>

      <section className="theme-grid">
        {Object.values(themes).map((theme) => {
          const isActive = theme.name === themeName;

          return (
            <button
              key={theme.name}
              type="button"
              className={`theme-card app-card ${isActive ? 'active' : ''}`}
              onClick={() => setThemeName(theme.name)}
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

              <div className="theme-action">{isActive ? 'الثيم الحالي' : 'اختيار الثيم'}</div>
            </button>
          );
        })}
      </section>
    </main>
  );
}



