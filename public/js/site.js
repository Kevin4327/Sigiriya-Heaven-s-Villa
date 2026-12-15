// Shared navigation toggle, i18n language switcher, and helper utilities
import { getLang, mountLanguageSwitcher, t, translateDynamicRecord } from './i18n.js';

export { getLang, t, translateDynamicRecord };

document.addEventListener('DOMContentLoaded', () => {
  mountLanguageSwitcher();

  const toggle = document.querySelector('[data-nav-toggle]');
  const menu = document.querySelector('[data-nav-menu]');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const open = menu.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }
});

export function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

export async function fetchBootstrap() {
  const res = await fetch('/api/public/bootstrap');
  if (!res.ok) throw new Error('Unable to load property information.');
  return res.json();
}
