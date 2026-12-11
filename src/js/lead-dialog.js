export function initLeadDialog(pageScroll) {
  const dialog = document.querySelector('#lead-dialog');
  const signupForm = document.querySelector('#signup form');
  const consultationForm = document.querySelector('#contacts form');
  const openers = document.querySelectorAll('a[aria-controls="lead-dialog"]');
  if (!dialog || !signupForm || !consultationForm || !openers.length) return;
  const panel = dialog.querySelector('.lead-dialog__panel');
  const heading = dialog.querySelector('h2');
  const signup = signupForm.cloneNode(true);
  const booking = consultationForm.cloneNode(true);

  booking.querySelector('.cta__head').remove();
  booking.querySelector('[type="submit"]').textContent = dialog.dataset.bookingSubmit || 'Забронировать';
  const bookingType = booking.elements.namedItem('emy_type');
  if (bookingType) bookingType.value = 'booking';

  const forms = [
    { hash: '#signup', form: signup, title: dialog.dataset.trialTitle || 'Записаться на пробное' },
    { hash: '#contacts', form: booking, title: dialog.dataset.bookingTitle || 'Аренда зала' },
  ];
  for (const { form } of forms) {
    form.className = 'lead-dialog__form';
    form.setAttribute('aria-labelledby', heading.id);
    form.hidden = true;
    panel.append(form);
  }

  let opener;
  openers.forEach((link) => {
    link.addEventListener('click', (event) => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      if (!forms.some(({ hash }) => hash === link.hash)) return;
      event.preventDefault();
      opener = link;
      for (const { hash, form, title } of forms) {
        form.hidden = hash !== link.hash;
        if (form.hidden) continue;
        heading.textContent = title;
        const context = form.elements.namedItem('context');
        if (context) context.value = link.dataset.program || link.dataset.hall || '';
        const audience = form.elements.namedItem('audience');
        if (audience) audience.value = link.dataset.audience || '';
        const direction = form.elements.namedItem('direction');
        if (direction) {
          const choices = Array.from(direction.options);
          const match = choices.find(option => option.value === link.dataset.direction)
            ?? choices.find(option => option.value === 'Пока не знаю, помогите выбрать');
          direction.selectedIndex = match?.index ?? 0;
        }
        const age = form.elements.namedItem('age');
        if (age) {
          const suggested = { teens: ['11–17 лет', '13–17 лет'], adults: ['Взрослый', '18+'] }[link.dataset.audience];
          const match = Array.from(age.options).find((option) => suggested?.includes(option.value));
          age.selectedIndex = match ? match.index : 0;
        }
        const status = form.querySelector('.emy-lead-status');
        if (status) status.textContent = '';
      }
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
    opener.focus({ preventScroll: true });
  });
}
