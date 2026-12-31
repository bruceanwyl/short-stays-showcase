"use client";
import { createContext, useContext, useLayoutEffect, useState } from "react";
import { Moon, Sun } from "lucide-react";
import { Button } from "@/components/ui/button";
type Theme = "light" | "dark";
const ThemeContext = createContext<{ theme: Theme; toggle: () => void }>({
  theme: "light",
  toggle: () => {},
});
const themeKey = "short-stays-admin-theme";
function apply(theme: Theme) {
  document.documentElement.classList.toggle("dark", theme === "dark");
  document.documentElement.dataset.adminTheme = theme;
}
export function AdminThemeProvider({
  children,
}: {
  children: React.ReactNode;
}) {
  const [theme, setTheme] = useState<Theme>("light");
  useLayoutEffect(() => {
    let stored: Theme = "light";
    try {
      if (localStorage.getItem(themeKey) === "dark") {
        stored = "dark";
      }
    } catch {}
    apply(stored);
    setTheme(stored);
    return () => {
      document.documentElement.classList.remove("dark");
      delete document.documentElement.dataset.adminTheme;
    };
  }, []);
  function toggle() {
    const next = theme === "dark" ? "light" : "dark";
    setTheme(next);
    apply(next);
    try {
      localStorage.setItem(themeKey, next);
    } catch {}
  }
  return (
    <ThemeContext.Provider value={{ theme, toggle }}>
      {children}
    </ThemeContext.Provider>
  );
}
export function ThemeToggle() {
  const { theme, toggle } = useContext(ThemeContext);
  const dark = theme === "dark";
  return (
    <Button
      variant="ghost"
      size="icon"
      type="button"
      aria-label={dark ? "Switch to light mode" : "Switch to dark mode"}
      aria-pressed={dark}
      title={dark ? "Switch to light mode" : "Switch to dark mode"}
      onClick={toggle}
      className="rounded-full"
    >
      <span className="sr-only">{dark ? "Dark mode on" : "Light mode on"}</span>
      {dark ? <Sun aria-hidden /> : <Moon aria-hidden />}
    </Button>
  );
}
