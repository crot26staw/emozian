export function initLeadDialog(lenis) {
  const dialog = document.querySelector('#lead-dialog');
  const panel = dialog.querySelector('.lead-dialog__panel');
  const heading = dialog.querySelector('h2');
  const signup = document.querySelector('#signup form').cloneNode(true);
  const booking = document.querySelector('#contacts form').cloneNode(true);

  booking.querySelector('.cta__head').remove();
  booking.querySelector('[type="submit"]').textContent = 'Забронировать';

  const forms = [
    { hash: '#signup', form: signup, title: 'Записаться на пробное' },
    { hash: '#contacts', form: booking, title: 'Аренда зала' },
  ];
  for (const { form } of forms) {
    form.className = 'lead-dialog__form';
    form.setAttribute('aria-labelledby', heading.id);
    form.hidden = true;
    panel.append(form);
  }

  let opener;
  document.querySelectorAll('a[aria-controls="lead-dialog"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      opener = link;
      for (const { hash, form, title } of forms) {
        form.hidden = hash !== link.hash;
        if (!form.hidden) heading.textContent = title;
      }
      lenis.stop();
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
    lenis.start();
    opener.focus({ preventScroll: true });
  });
}
