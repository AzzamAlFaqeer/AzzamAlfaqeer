import { createContext, useEffect, useMemo, useState } from 'react';
import { applyTheme } from './applyTheme';
import { DEFAULT_THEME, themes } from './themes';

// eslint-disable-next-line react-refresh/only-export-components
export const ThemeContext = createContext(null);

const STORAGE_KEY = 'app-theme';

export function ThemeProvider({ children }) {
  const [themeName, setThemeNameState] = useState(() => {
    const savedTheme = localStorage.getItem(STORAGE_KEY);
    return savedTheme && themes[savedTheme] ? savedTheme : DEFAULT_THEME;
  });

  const currentTheme = themes[themeName];

  useEffect(() => {
    applyTheme(currentTheme);
    localStorage.setItem(STORAGE_KEY, themeName);
  }, [themeName, currentTheme]);

  const setThemeName = (newThemeName) => {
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
