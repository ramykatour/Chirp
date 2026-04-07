/* Chirp — theme & preferences */
'use strict';

(function () {
  // ── Theme persistence ──────────────────────────────────────────────────
  const THEME_KEY = 'chirp_theme';
  const saved     = localStorage.getItem(THEME_KEY);
  const preferred = window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
  const theme     = saved || preferred;

  document.documentElement.dataset.theme = theme;

  // Add light.css if needed
  if (theme === 'light' && !document.querySelector('link[href*="light.css"]')) {
    const link  = document.createElement('link');
    link.rel    = 'stylesheet';
    link.href   = '/public/css/light.css';
    document.head.appendChild(link);
  }

  // Wire any theme toggle buttons
  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle-theme]').forEach(btn => {
      btn.addEventListener('click', () => {
        const current = document.documentElement.dataset.theme;
        const next    = current === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        localStorage.setItem(THEME_KEY, next);

        if (next === 'light') {
          if (!document.querySelector('link[href*="light.css"]')) {
            const link  = document.createElement('link');
            link.rel    = 'stylesheet';
            link.href   = '/public/css/light.css';
            document.head.appendChild(link);
          }
        } else {
          document.querySelector('link[href*="light.css"]')?.remove();
        }

        // Update button label if present
        btn.textContent = next === 'dark' ? '☀ Light' : '☾ Dark';
      });

      // Set initial label
      btn.textContent = theme === 'dark' ? '☀ Light' : '☾ Dark';
    });

    // ── Font size preference ─────────────────────────────────────────
    const fontSize = localStorage.getItem('chirp_fontsize');
    if (fontSize) {
      document.documentElement.style.fontSize = fontSize + 'px';
    }

    // ── Keyboard shortcuts ───────────────────────────────────────────
    document.addEventListener('keydown', (e) => {
      // n = new post (not in input)
      if (e.key === 'n' && !isInputFocused()) {
        e.preventDefault();
        document.getElementById('open-compose')?.click();
      }
      // / = focus search
      if (e.key === '/' && !isInputFocused()) {
        e.preventDefault();
        document.getElementById('search-input')?.focus();
      }
      // Escape = close modals
      if (e.key === 'Escape') {
        document.getElementById('compose-modal').style.display = 'none';
        document.getElementById('report-modal').style.display  = 'none';
        document.getElementById('user-menu').style.display     = 'none';
      }
    });
  });

  function isInputFocused() {
    const tag = document.activeElement?.tagName;
    return ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag);
  }

  // ── Infinite scroll with IntersectionObserver (smoother than scroll event) ──
  document.addEventListener('DOMContentLoaded', () => {
    const sentinel = document.getElementById('feed-sentinel');
    if (!sentinel) return;

    const observer = new IntersectionObserver((entries) => {
      if (entries[0].isIntersecting && typeof loadFeedPage === 'function') {
        loadFeedPage();
      }
    }, { rootMargin: '400px' });

    observer.observe(sentinel);
  });
})();
