import { initLenis } from './lenis.js';
import { initAnimations } from './animations.js';
import { initPhoneMasks } from './phone-mask.js';
import { initLeadDialog } from './lead-dialog.js';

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

function initStudioVideo() {
  const video = document.querySelector('.studio-video video');
  if (!video) return;
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  let visible = false;

  function sync() {
    video.controls = reduced.matches;
    if (visible && !document.hidden && !reduced.matches) {
      video.play().catch(() => { video.controls = true; });
    } else {
      video.pause();
    }
  }

  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    sync();
  }).observe(video);
  reduced.addEventListener('change', sync);
  document.addEventListener('visibilitychange', sync);
}

document.addEventListener('DOMContentLoaded', () => {
  const lenis = initLenis();
  initLeadDialog(lenis);
  initPhoneMasks();
  initNavigation();
  initStudioVideo();

  document.querySelectorAll('form').forEach((form) => {
    // Capture invalid events because the browser blocks submit before it fires.
    form.addEventListener('invalid', () => form.classList.add('was-validated'), true);
    form.addEventListener('reset', () => form.classList.remove('was-validated'));
    if (form.elements.namedItem('action')?.value === 'emy_lead') {
      form.addEventListener('submit', submitLead);
    }
  });

  if (document.querySelector('.hero')) initAnimations(lenis);
});

async function submitLead(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const button = form.querySelector('[type="submit"]');
  if (button.disabled) return;
  let status = form.querySelector('.emy-lead-status');
  if (!status) {
    status = document.createElement('p');
    status.className = 'emy-lead-status';
    status.setAttribute('role', 'status');
    form.append(status);
  }
  button.disabled = true;
  form.setAttribute('aria-busy', 'true');
  status.textContent = '';
  try {
    const response = await fetch(form.getAttribute('action'), {
      method: 'POST',
      body: new FormData(form),
      headers: { Accept: 'application/json' },
    });
    const result = await response.json();
    if (response.ok && result.success) {
      form.reset();
    }
    status.textContent = result.data.message;
  } catch {
    status.textContent = document.querySelector('#lead-dialog')?.dataset.error || 'Отправить заявку не удалось. Попробуйте ещё раз.';
  } finally {
    form.removeAttribute('aria-busy');
    button.disabled = false;
  }
}
