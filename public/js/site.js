// Shared navigation toggle, i18n language switcher, USD/LKR currency switcher, live CMS images & pricing
import { getLang, mountLanguageSwitcher, t, translateDynamicRecord } from './i18n.js';

export { getLang, t, translateDynamicRecord };

const CURRENCY_KEY = 'shv_currency';

export function getCurrency() {
  const saved = localStorage.getItem(CURRENCY_KEY);
  return saved === 'LKR' ? 'LKR' : 'USD';
}

export function setCurrency(curr) {
  const next = curr === 'LKR' ? 'LKR' : 'USD';
  localStorage.setItem(CURRENCY_KEY, next);
  window.dispatchEvent(new CustomEvent('shv:currency-change', { detail: { currency: next } }));
}

export function mountCurrencySwitcher() {
  const actions = document.querySelector('.nav-actions');
  if (!actions || actions.querySelector('.currency-switcher')) return;

  const wrap = document.createElement('div');
  wrap.className = 'currency-switcher';
  wrap.setAttribute('role', 'group');
  wrap.setAttribute('aria-label', 'Currency switcher');

  const render = () => {
    const active = getCurrency();
    wrap.innerHTML = ['USD', 'LKR']
      .map(
        (c) =>
          `<button type="button" class="currency-btn ${active === c ? 'is-active' : ''}" data-curr="${c}">${c === 'USD' ? '$ USD' : 'Rs LKR'}</button>`
      )
      .join('');
    wrap.querySelectorAll('.currency-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        setCurrency(btn.dataset.curr);
        render();
      });
    });
  };

  render();
  actions.prepend(wrap);
}

export function formatVillaPriceHtml(villa, fxRate = 300) {
  if (!villa) return '';
  const roomOnlyUsd = Number(villa.nightly_rate || 0);
  if (roomOnlyUsd <= 0 && !Number(villa.nightly_rate_lkr || 0)) {
    return '<span class="price-alt">Rate confirmed on enquiry</span>';
  }
  const breakfastUsd = 3;
  const withBreakfastUsd = roomOnlyUsd + breakfastUsd;
  const curr = getCurrency();
  const origUsd = villa.original_rate != null ? Number(villa.original_rate) : null;
  const withBreakfastLkr = Math.round(withBreakfastUsd * fxRate);
  const roomOnlyLkr = villa.nightly_rate_lkr != null ? Number(villa.nightly_rate_lkr) : Math.round(roomOnlyUsd * fxRate);
  const origLkr = villa.original_rate_lkr != null
    ? Number(villa.original_rate_lkr)
    : (origUsd ? Math.round(origUsd * fxRate) : null);

  const hasDiscount = origUsd && origUsd > withBreakfastUsd;
  const pct = villa.discount_percent || (hasDiscount ? Math.round((1 - withBreakfastUsd / origUsd) * 100) : null);
  const badgeText = villa.discount_label || (pct ? `${pct}% OFF` : '');

  const fmtUsd = (val) => `$${val % 1 === 0 ? val.toFixed(0) : val.toFixed(2)}`;
  const primary = curr === 'LKR' ? `LKR ${withBreakfastLkr.toLocaleString('en-US')}` : fmtUsd(withBreakfastUsd);
  const secondary = curr === 'LKR' ? `≈ ${fmtUsd(withBreakfastUsd)} USD` : `≈ LKR ${withBreakfastLkr.toLocaleString('en-US')}`;
  const roomOnlyLabel = curr === 'LKR' ? `LKR ${roomOnlyLkr.toLocaleString('en-US')}` : fmtUsd(roomOnlyUsd);
  const cutoff = hasDiscount
    ? (curr === 'LKR' ? `LKR ${Number(origLkr).toLocaleString('en-US')}` : fmtUsd(origUsd))
    : null;

  return `
    <div class="price-line">
      ${cutoff ? `<span class="price-cutoff">${cutoff}</span>` : ''}
      <strong class="price-current">${primary}</strong>
      <span class="price-unit">/ night · Breakfast included</span>
      ${badgeText ? `<span class="price-discount-badge">${escapeHtml(badgeText)}</span>` : ''}
      <span class="price-alt">${secondary} · Room only: ${roomOnlyLabel}</span>
    </div>
  `;
}

function applyCmsImages(pageImages) {
  if (!pageImages || typeof pageImages !== 'object') return;
  document.querySelectorAll('[data-cms-slot]').forEach((el) => {
    const key = el.getAttribute('data-cms-slot');
    const item = pageImages[key];
    if (!item || !item.url) return;
    if (el.tagName === 'IMG') {
      el.src = item.url;
      if (item.alt) el.alt = item.alt;
    } else if (el.tagName === 'VIDEO') {
      el.poster = item.url;
    }
  });
}

function applyVillaPricing(bootstrap) {
  const villas = bootstrap?.villas || [];
  const fx = Number(bootstrap?.property?.usd_to_lkr_rate || 300);
  if (!villas.length) return;

  const renderAll = () => {
    document.querySelectorAll('[data-price-slug]').forEach((el) => {
      const slug = el.getAttribute('data-price-slug');
      const villa = villas.find((v) => v.slug === slug);
      if (villa) {
        el.innerHTML = formatVillaPriceHtml(villa, fx);
      }
    });
  };

  renderAll();
  window.addEventListener('shv:currency-change', renderAll);
}

document.addEventListener('DOMContentLoaded', async () => {
  mountLanguageSwitcher();
  mountCurrencySwitcher();

  const toggle = document.querySelector('[data-nav-toggle]');
  const menu = document.querySelector('[data-nav-menu]');
  if (toggle && menu) {
    toggle.addEventListener('click', () => {
      const open = menu.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
    });
  }

  try {
    const data = await fetchBootstrap();
    applyCmsImages(data.page_images);
    applyVillaPricing(data);
  } catch {}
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
  try {
    const res = await fetch('/api/public/bootstrap');
    if (res.ok) return await res.json();
  } catch {}
  const fallback = await fetch('/data/bootstrap.json');
  if (!fallback.ok) throw new Error('Unable to load property information.');
  return fallback.json();
}
