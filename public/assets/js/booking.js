/* =========================================================================
   Booking: availability calendar, live price, payment method fields.
   The server re-checks everything (dates, overlaps, price); this file only
   gives instant feedback so people don't pick dates that are already taken.
   ========================================================================= */
'use strict';

(() => {
  const { localDate, escapeHtml } = Nordvale;
  const MAX_DAYS = 60;
  const DOW = ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'];

  const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const parse = (s) => (/^\d{4}-\d{2}-\d{2}$/.test(s) ? new Date(`${s}T00:00:00`) : null);
  const daysBetween = (a, b) => Math.round((parse(b) - parse(a)) / 86400000);
  const money = (n) => `৳${n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const longDate = (s) => parse(s).toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

  /* ----- Booked ranges ----------------------------------------------------- */
  // A range blocks start..(end - 1): the return day is free for the next pick-up.
  const makeAvailability = (ranges) => ({
    isBooked: (day) => ranges.some((r) => r.start <= day && day < r.end),
    overlaps: (start, end) => ranges.some((r) => r.start < end && r.end > start),
  });

  /* ----- Booking form / panel ---------------------------------------------- */
  function initBookingForm(form, availability) {
    const start = form.querySelector('[data-pair-start]');
    const end = form.querySelector('[data-pair-end]');
    const price = Number(form.dataset.price);
    const out = {
      days: form.querySelector('[data-quote-days]'),
      total: form.querySelector('[data-quote-total]'),
      message: form.querySelector('[data-quote-message]'),
    };
    const submit = form.querySelector('[data-booking-submit]');
    const listeners = [];

    const update = () => {
      let problem = '';
      let days = 0;
      if (start.value && end.value) {
        days = daysBetween(start.value, end.value);
        if (start.value < localDate()) problem = 'The pick-up date is in the past.';
        else if (days < 1) problem = 'The return date must be after the pick-up date.';
        else if (days > MAX_DAYS) problem = `A single booking can be at most ${MAX_DAYS} days.`;
        else if (availability.overlaps(start.value, end.value)) problem = 'Some of those days are already booked. Please choose other dates.';
      }
      const valid = !problem && days > 0;
      out.days.textContent = valid ? `${days} day${days === 1 ? '' : 's'}` : '—';
      out.total.textContent = valid ? money(days * price) : '—';
      out.message.innerHTML = problem ? `${Nordvale.icon('alert', 'icon--sm')}${escapeHtml(problem)}` : '';
      [start, end].forEach((input) => input.toggleAttribute('aria-invalid', Boolean(problem)));
      if (submit) submit.disabled = Boolean(problem);
      listeners.forEach((fn) => fn(start.value, end.value));
    };
    start.addEventListener('change', update);
    end.addEventListener('change', update);
    update();

    return {
      get start() { return start.value; },
      get end() { return end.value; },
      setDates(s, e) {
        start.value = s || '';
        end.value = e || '';
        start.dispatchEvent(new Event('change'));
        end.dispatchEvent(new Event('change'));
      },
      onChange(fn) { listeners.push(fn); },
    };
  }

  /* ----- Calendar ---------------------------------------------------------- */
  function initCalendar(root, availability, booking) {
    const monthsEl = root.querySelector('[data-calendar-months]');
    const interactive = root.hasAttribute('data-interactive') && booking;
    const today = localDate();
    let offset = 0; // months from the current month

    root.querySelector('[data-calendar-nav]').hidden = false;
    root.querySelector('[data-calendar-legend]').hidden = false;
    // Keep the text list for screen readers; the grid is a visual aid.
    root.querySelector('[data-calendar-fallback]').classList.add('visually-hidden');

    const render = () => {
      const now = new Date();
      const selStart = booking?.start || '';
      const selEnd = booking?.end || '';
      monthsEl.innerHTML = [0, 1].map((i) => {
        const first = new Date(now.getFullYear(), now.getMonth() + offset + i, 1);
        const name = first.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' });
        const lead = (first.getDay() + 6) % 7; // Monday first
        const daysInMonth = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
        let cells = DOW.map((d) => `<span class="calendar__dow" aria-hidden="true">${d}</span>`).join('');
        cells += '<span></span>'.repeat(lead);
        for (let day = 1; day <= daysInMonth; day++) {
          const date = iso(new Date(first.getFullYear(), first.getMonth(), day));
          const past = date < today;
          const booked = availability.isBooked(date);
          const classes = ['calendar__day'];
          if (past) classes.push('is-past');
          if (booked) classes.push('is-booked');
          if (date === today) classes.push('is-today');
          if (selStart && date === selStart) classes.push('is-start');
          if (selEnd && date === selEnd) classes.push('is-end');
          if (selStart && selEnd && date > selStart && date < selEnd) classes.push('is-in-range');
          const state = booked ? ', booked' : past ? ', past' : ', free';
          if (interactive) {
            cells += `<button type="button" class="${classes.join(' ')}" data-date="${date}" aria-label="${longDate(date)}${state}" ${past || booked ? 'disabled' : ''}>${day}</button>`;
          } else {
            cells += `<span class="${classes.join(' ')}" aria-hidden="true">${day}</span>`;
          }
        }
        return `<div><p class="calendar__month-name">${name}</p><div class="calendar__grid">${cells}</div></div>`;
      }).join('');
      root.querySelector('[data-calendar-prev]').disabled = offset <= 0;
    };

    root.querySelector('[data-calendar-prev]').addEventListener('click', () => { offset = Math.max(0, offset - 1); render(); });
    root.querySelector('[data-calendar-next]').addEventListener('click', () => { offset = Math.min(12, offset + 1); render(); });

    if (interactive) {
      // First click picks the pick-up day, second click the return day.
      monthsEl.addEventListener('click', (event) => {
        const day = event.target.closest('[data-date]');
        if (!day || day.disabled) return;
        const date = day.dataset.date;
        if (!booking.start || booking.end || date <= booking.start) {
          booking.setDates(date, '');
        } else {
          booking.setDates(booking.start, date);
        }
        monthsEl.querySelector(`[data-date="${date}"]`)?.focus();
      });
      booking.onChange(render);
    }
    render();
  }

  /* ----- Payment form ------------------------------------------------------ */
  function initPaymentForm(form) {
    const select = form.querySelector('[data-payment-method]');
    const field = form.querySelector('[data-transaction-field]');
    const input = field?.querySelector('input');
    const label = field?.querySelector('[data-transaction-label]');
    const hint = form.querySelector('[data-method-hint]');
    const methods = JSON.parse(form.dataset.methods || '{}');
    if (!select || !field) return;

    const update = () => {
      const info = methods[select.value];
      const cash = select.value === 'cash_on_delivery';
      field.hidden = cash || !select.value;
      input.required = !cash && Boolean(select.value);
      if (info && label) label.textContent = info.label;
      if (hint) hint.textContent = info ? info.hint : 'Choose how you would like to pay.';
    };
    select.addEventListener('change', update);
    update();
  }

  document.addEventListener('DOMContentLoaded', () => {
    const calendarEl = document.querySelector('[data-calendar]');
    const ranges = calendarEl ? JSON.parse(calendarEl.dataset.booked || '[]') : [];
    const availability = makeAvailability(ranges);

    const formEl = document.querySelector('[data-booking]');
    const booking = formEl ? initBookingForm(formEl, availability) : null;
    if (calendarEl) initCalendar(calendarEl, availability, booking);

    document.querySelectorAll('[data-payment-form]').forEach(initPaymentForm);
  });
})();
