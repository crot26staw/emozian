export function initLeadDialog(pageScroll) {
  const dialog = document.querySelector('#lead-dialog');
  if (!dialog) return;
  const form = dialog.querySelector('form');
  const heading = dialog.querySelector('h2');
  const context = dialog.querySelector('#lead-dialog-context');
  const submit = form.querySelector('[type="submit"]');
  const status = form.querySelector('[role="status"]');

  let opener;
  document.querySelectorAll('a[aria-controls="lead-dialog"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      const hall = link.hasAttribute('data-hall');
      const type = hall ? 'booking' : 'trial';
      if (opener !== link) form.reset();
      opener = link;
      context.textContent = hall ? link.dataset.hall : link.dataset.program;
      heading.textContent = dialog.dataset[type + 'Title'];
      submit.textContent = dialog.dataset[type + 'Submit'];
      form.elements.namedItem('emy_type').value = type;
      form.elements.namedItem('context').value = context.textContent;
      form.elements.namedItem('audience').value = link.dataset.audience || '';
      status.textContent = '';
      pageScroll.stop();
      dialog.showModal();
      dialog.scrollTop = 0;
    });
  });

  dialog.querySelector('.lead-dialog__close').addEventListener('click', () => dialog.close());
  let pressedBackdrop = false;
  dialog.addEventListener('pointerdown', (event) => { pressedBackdrop = event.target === dialog; });
  dialog.addEventListener('click', (event) => {
    if (pressedBackdrop && event.target === dialog) dialog.close();
  });
  dialog.addEventListener('close', () => {
    if (dialog.open) return;
    pageScroll.start();
    opener?.focus({ preventScroll: true });
  });
}
