(() => {
  'use strict';

  if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    document.documentElement.classList.add('motion-ready');
  }

  const countdown = document.querySelector('[data-countdown]');
  if (countdown) {
    const target = new Date(countdown.dataset.countdown).getTime();
    const fields = {
      days: countdown.querySelector('[data-days]'),
      hours: countdown.querySelector('[data-hours]'),
      minutes: countdown.querySelector('[data-minutes]'),
      seconds: countdown.querySelector('[data-seconds]'),
    };
    const update = () => {
      const distance = target - Date.now();
      if (distance <= 0) {
        countdown.remove();
        return false;
      }
      const seconds = Math.floor(distance / 1000);
      fields.days.textContent = String(Math.floor(seconds / 86400));
      fields.hours.textContent = String(Math.floor((seconds % 86400) / 3600)).padStart(2, '0');
      fields.minutes.textContent = String(Math.floor((seconds % 3600) / 60)).padStart(2, '0');
      fields.seconds.textContent = String(seconds % 60).padStart(2, '0');
      return true;
    };
    update();
    const timer = window.setInterval(() => {
      if (!update()) window.clearInterval(timer);
    }, 1000);
  }

  const navToggle = document.querySelector('.nav-toggle');
  const nav = document.querySelector('.site-nav');
  if (navToggle && nav) {
    navToggle.addEventListener('click', () => {
      const open = navToggle.getAttribute('aria-expanded') === 'true';
      navToggle.setAttribute('aria-expanded', String(!open));
      nav.classList.toggle('is-open', !open);
    });
  }

  document.querySelectorAll('input[type="radio"][name$="[attendance]"]').forEach((radio) => {
    const card = radio.closest('.person-card');
    const details = card?.querySelector('[data-attendance-details]');
    const update = () => {
      const selected = card?.querySelector('input[type="radio"][name$="[attendance]"]:checked');
      if (!details) return;
      const attending = selected?.value === 'yes';
      details.hidden = !attending;
      details.querySelectorAll('textarea, input[type="radio"]').forEach((field) => {
        field.disabled = !attending;
      });
    };
    radio.addEventListener('change', update);
    update();
  });

  document.querySelectorAll('[data-count-for]').forEach((counter) => {
    const field = document.getElementById(counter.dataset.countFor);
    if (!field) return;
    const update = () => { counter.textContent = `${field.value.length} / ${field.maxLength}`; };
    field.addEventListener('input', update);
    update();
  });

  document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(button.dataset.copy || '');
        const label = button.querySelector('span');
        if (label) {
          const original = label.textContent;
          label.textContent = 'Kopiert';
          window.setTimeout(() => { label.textContent = original; }, 1800);
        }
      } catch (_) {
        // Die IBAN bleibt auch ohne Clipboard-API markier- und kopierbar.
      }
    });
  });

  /** Die gespeicherte Reihenfolge ergibt sich allein aus der DOM-Reihenfolge der Zeilen. */
  function enableRowSorting(list) {
    let dragged = null;

    const move = (row, offset) => {
      const rows = [...list.querySelectorAll('[data-repeatable-row]')];
      const target = rows.indexOf(row) + offset;
      if (target < 0 || target >= rows.length) return;
      if (offset < 0) rows[target].before(row); else rows[target].after(row);
      row.querySelector('[data-repeatable-move]')?.focus();
    };

    list.addEventListener('click', (event) => {
      const button = event.target.closest('[data-repeatable-move]');
      const row = button?.closest('[data-repeatable-row]');
      if (row) move(row, button.dataset.repeatableMove === 'up' ? -1 : 1);
    });

    list.addEventListener('dragstart', (event) => {
      const handle = event.target.closest('[data-repeatable-handle]');
      dragged = handle?.closest('[data-repeatable-row]') || null;
      if (!dragged) {
        event.preventDefault();
        return;
      }
      dragged.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', '');
    });

    list.addEventListener('dragover', (event) => {
      if (!dragged) return;
      event.preventDefault();
      const over = event.target.closest('[data-repeatable-row]');
      if (!over || over === dragged) return;
      const box = over.getBoundingClientRect();
      const after = event.clientY > box.top + box.height / 2;
      if (after) over.after(dragged); else over.before(dragged);
    });

    list.addEventListener('drop', (event) => event.preventDefault());
    list.addEventListener('dragend', () => {
      dragged?.classList.remove('is-dragging');
      dragged = null;
    });
  }

  document.querySelectorAll('[data-repeatable]').forEach((container) => {
    const list = container.querySelector('[data-repeatable-list]');
    if (!list) return;

    // Sortieren funktioniert auch ohne Vorlage, etwa wenn Zeilen nur serverseitig entstehen.
    if (container.hasAttribute('data-repeatable-sortable')) enableRowSorting(list);

    const template = container.querySelector('[data-repeatable-template]');
    if (!template) return;

    const emptyHint = container.querySelector('[data-repeatable-empty]');
    const minRows = Number(container.dataset.repeatableMin || 0);
    let nextIndex = list.querySelectorAll('[data-repeatable-row]').length;

    const syncEmpty = () => {
      if (emptyHint) emptyHint.hidden = list.querySelectorAll('[data-repeatable-row]').length > 0;
    };

    container.querySelector('[data-repeatable-add]')?.addEventListener('click', () => {
      const holder = document.createElement('div');
      holder.innerHTML = template.innerHTML.replaceAll('__index__', String(nextIndex));
      nextIndex += 1;
      const row = holder.firstElementChild;
      if (!row) return;
      list.append(row);
      syncEmpty();
      row.querySelector('input')?.focus();
    });

    list.addEventListener('click', (event) => {
      const button = event.target.closest('[data-repeatable-remove]');
      if (!button) return;
      const row = button.closest('[data-repeatable-row]');
      if (!row) return;
      if (list.querySelectorAll('[data-repeatable-row]').length <= minRows) {
        row.querySelectorAll('input').forEach((input) => { input.value = ''; });
        return;
      }
      // required würde das Absenden blockieren, sobald die Zeile aus dem DOM entfernt ist.
      row.querySelectorAll('[required]').forEach((input) => input.removeAttribute('required'));
      row.remove();
      syncEmpty();
    });

    syncEmpty();
  });

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  const stage = document.querySelector('[data-wall-stage]');
  if (stage) {
    const slides = [...stage.querySelectorAll('[data-wall-slide]')];
    const position = stage.querySelector('[data-wall-position]');
    let current = 0;
    const show = (index) => {
      if (!slides.length) return;
      current = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => slide.classList.toggle('is-active', i === current));
      if (position) position.textContent = `${current + 1} / ${slides.length}`;
    };
    stage.querySelector('[data-wall-prev]')?.addEventListener('click', () => show(current - 1));
    stage.querySelector('[data-wall-next]')?.addEventListener('click', () => show(current + 1));
    stage.querySelector('[data-fullscreen]')?.addEventListener('click', () => stage.requestFullscreen?.());
    document.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowLeft') show(current - 1);
      if (event.key === 'ArrowRight' || event.key === ' ') show(current + 1);
    });
    show(0);
  }

})();
