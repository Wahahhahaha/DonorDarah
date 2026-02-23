const THEME_KEY = 'theme';

function setTheme(theme, persist = false) {
  document.documentElement.setAttribute('data-bs-theme', theme);

  if (document.body) {
    document.body.classList.remove('light', 'dark', 'theme-light', 'theme-dark');
    const bodyClass = theme === 'dark' ? 'theme-dark' : 'theme-light';
    document.body.classList.add(bodyClass);
  }

  if (persist) {
    localStorage.setItem(THEME_KEY, theme);
  }
}

function initTheme() {
  const storedTheme = localStorage.getItem(THEME_KEY);

  if (storedTheme === 'dark' || storedTheme === 'light') {
    setTheme(storedTheme);
    return;
  }

  if (!window.matchMedia) {
    setTheme('light');
    return;
  }

  const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');

  mediaQuery.addEventListener('change', (e) => {
    setTheme(e.matches ? 'dark' : 'light', true);
  });

  setTheme(mediaQuery.matches ? 'dark' : 'light', true);
}

document.addEventListener('DOMContentLoaded', () => {
  const toggler = document.getElementById('toggle-dark');
  const theme = localStorage.getItem(THEME_KEY);

  if (toggler) {
    toggler.checked = theme === 'dark';

    toggler.addEventListener('input', (e) => {
      setTheme(e.target.checked ? 'dark' : 'light', true);
    });
  }
});

initTheme();
