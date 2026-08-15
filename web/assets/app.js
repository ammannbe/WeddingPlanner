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
