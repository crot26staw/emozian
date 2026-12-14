import { initPageScroll } from './lenis.js';
import { initAnimations } from './animations.js';
import { initPhoneMasks } from './phone-mask.js';
import { initLeadDialog } from './lead-dialog.js';
import { initYouTubePlayback } from './youtube-playback.js';

function initNavigation() {
  const menu = document.querySelector('.header__menus');
  if (!menu) return;
  const mobile = window.matchMedia('(width < 900px)');
  const sync = () => menu.toggleAttribute('popover', mobile.matches);
  sync();
  mobile.addEventListener('change', sync);
  menu.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    if (!link || !menu.matches(':popover-open')) return;
    menu.hidePopover();
    const target = link.origin === location.origin && link.pathname === location.pathname
      ? document.getElementById(link.hash.slice(1)) : null;
    if (!target) return;
    target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
  });
}

function initVisibleVideo(video) {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const slide = video.closest('.carousel__slide');
  const decorative = !!video.closest('a, [aria-hidden="true"]:not(.carousel__slide)');
  let visible = false;

  function sync() {
    const active = visible && !slide?.hasAttribute('aria-hidden') && !document.hidden;
    video.controls = active && reduced.matches && !decorative;
    if (active && !reduced.matches) {
      video.play().catch(error => {
        if (error.name !== 'AbortError' && !decorative) video.controls = true;
      });
    } else {
      video.pause();
    }
  }

  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting && entry.intersectionRect.width > 0 && entry.intersectionRect.height > 0;
    sync();
  }, { threshold: [0, 0.01] }).observe(video);
  if (slide) new MutationObserver(sync).observe(slide, { attributes: true, attributeFilter: ['aria-hidden'] });
  reduced.addEventListener('change', sync);
  document.addEventListener('visibilitychange', sync);
}

function initPage() {
  const pageScroll = initPageScroll();
  initLeadDialog(pageScroll);
  initPhoneMasks();
  initNavigation();
  document.querySelectorAll('video[data-content-video]:not(.hero__card video), .studio-video video, .audience__media video, .service-card__photo video').forEach(initVisibleVideo);
  document.querySelectorAll('[data-youtube-player]').forEach(initYouTubePlayback);

  document.querySelectorAll('form').forEach((form) => {
    // Capture invalid events because the browser blocks submit before it fires.
    form.addEventListener('invalid', () => form.classList.add('was-validated'), true);
    form.addEventListener('reset', () => form.classList.remove('was-validated'));
    if (form.elements.namedItem('action')?.value === 'emy_lead') {
      form.addEventListener('submit', submitLead);
    } else if (form.hasAttribute('data-static-lead')) {
      // The static preview has no receiver for personal data.
      form.addEventListener('submit', (event) => {
        event.preventDefault();
        const status = leadStatus(form);
        const phone = document.querySelector('.contacts__phone').cloneNode(true);
        status.replaceChildren('Для записи позвоните в студию по номеру ', phone);
      });
    }
  });

  if (document.querySelector('.hero')) initAnimations(pageScroll);
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initPage, { once: true });
} else {
  initPage();
}

function leadStatus(form) {
  let status = form.querySelector('.emy-lead-status');
  if (!status) {
    status = document.createElement('p');
    status.className = 'emy-lead-status';
    status.setAttribute('role', 'status');
    form.append(status);
  }
  return status;
}

async function submitLead(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const button = form.querySelector('[type="submit"]');
  if (button.disabled) return;
  const status = leadStatus(form);
  const data = new FormData(form);
  // The dialog can be reopened for another card before this request finishes.
  const isCurrent = () => ['emy_type', 'context', 'audience'].every(
    (key) => data.get(key) === form.elements.namedItem(key).value,
  );
  button.disabled = true;
  form.setAttribute('aria-busy', 'true');
  status.textContent = '';
  try {
    const response = await fetch(form.getAttribute('action'), {
      method: 'POST',
      body: data,
      headers: { Accept: 'application/json' },
    });
    const result = await response.json();
    if (!isCurrent()) return;
    if (response.ok && result.success) {
      form.reset();
    }
    status.textContent = result.data.message;
  } catch {
    if (!isCurrent()) return;
    status.textContent = document.querySelector('#lead-dialog')?.dataset.error || 'Отправить заявку не удалось. Попробуйте ещё раз.';
  } finally {
    form.removeAttribute('aria-busy');
    button.disabled = false;
  }
}
