/* =========================================================
   NORDVALE DRIVE — UI interactions + shared AJAX utilities
   Fixed: registration validation + password confirmation
   Replace: public/assets/js/app.js
   ========================================================= */
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

function notify(message, type = 'success') {
  const box = document.createElement('div');
  box.className = `alert alert-${type === 'error' ? 'error' : 'success'}`;
  box.textContent = message;
  document.querySelector('.flash-shell')?.prepend(box);
  setTimeout(() => box.remove(), 4200);
}

async function postForm(url, formData) {
  const response = await fetch(url, {
    method: 'POST',
    headers: {
      'X-CSRF-TOKEN': csrfToken,
      'Accept': 'application/json',
      'X-Requested-With': 'XMLHttpRequest'
    },
    body: formData
  });
  const data = await response.json();
  if (!response.ok) throw data;
  return data;
}

function setFieldError(input, message) {
  const error = input?.closest('.form-group')?.querySelector('.js-error');
  if (error) error.textContent = message || '';
}

function validateRequired(form) {
  let ok = true;
  form.querySelectorAll('[data-required]').forEach(input => {
    if (!input.value.trim()) {
      ok = false;
      setFieldError(input, `${input.dataset.label || 'This field'} is required.`);
    } else {
      setFieldError(input, '');
    }
  });
  return ok;
}

function passwordScore(password) {
  let score = 0;
  if (password.length >= 8) score++;
  if (/[A-Za-z]/.test(password)) score++;
  if (/\d/.test(password)) score++;
  if (/[^A-Za-z0-9]/.test(password)) score++;
  return score;
}

function initRegisterForm() {
  const form = document.getElementById('registerForm');
  if (!form) return;

  const password = form.querySelector('input[name="password"]');
  const confirmPassword = form.querySelector('input[name="password_confirmation"]');
  const meter = form.querySelector('.password-meter span');

  const updateMeter = () => {
    if (!password || !meter) return;
    const score = passwordScore(password.value);
    meter.style.width = `${Math.min(score, 4) * 25}%`;
    meter.dataset.level = String(score);
  };

  password?.addEventListener('input', updateMeter);

  form.addEventListener('submit', e => {
    let ok = validateRequired(form);

    if (password && password.value.trim()) {
      if (password.value.length < 8) {
        ok = false;
        setFieldError(password, 'Password must be at least 8 characters.');
      } else if (!/[A-Za-z]/.test(password.value) || !/\d/.test(password.value)) {
        ok = false;
        setFieldError(password, 'Password must include both letters and numbers.');
      }
    }

    if (password && confirmPassword && password.value !== confirmPassword.value) {
      ok = false;
      setFieldError(confirmPassword, 'Password confirmation does not match.');
    }

    const email = form.querySelector('input[name="email"]');
    if (email && email.value.trim() && !/^\S+@\S+\.\S+$/.test(email.value.trim())) {
      ok = false;
      setFieldError(email, 'Please enter a valid email address.');
    }

    if (!ok) {
      e.preventDefault();
      notify('Please fix the highlighted registration fields.', 'error');
    }
  });

  updateMeter();
}

window.deleteMember = async function(url, rowId) {
  if (!confirm('Delete this member and related records?')) return;
  const fd = new FormData();
  fd.append('csrf_token', csrfToken);
  try {
    const data = await postForm(url, fd);
    document.getElementById(rowId)?.remove();
    notify(data.message || 'Member deleted successfully.');
  } catch (e) {
    notify(e.message || 'Delete failed.', 'error');
  }
};

window.updateOrderStatus = async function(url, select) {
  const fd = new FormData();
  fd.append('csrf_token', csrfToken);
  fd.append('status', select.value);
  try {
    const data = await postForm(url, fd);
    select.dataset.previous = data.status;
    notify(data.message || 'Order status updated.');
    setTimeout(() => window.location.reload(), 900);
  } catch(e) {
    select.value = select.dataset.previous; // roll back the dropdown
    notify(e.message || 'Update failed.', 'error');
  }
};

window.cancelOrder = async function(url) {
  if (!confirm('Cancel this order?')) return;
  const fd = new FormData();
  fd.append('csrf_token', csrfToken);
  try {
    await postForm(url, fd);
    window.location.href = document.body.dataset.baseUrl || '/';
  } catch(e) {
    notify(e.message || 'Cancel failed.', 'error');
  }
};

function initTheme() {
  const toggle = document.querySelector('[data-theme-toggle]');
  const apply = (theme) => {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('nordvale-theme', theme);
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', theme === 'light' ? '#f6f4ef' : '#090b0d');
  };
  apply(localStorage.getItem('nordvale-theme') || 'dark');
  toggle?.addEventListener('click', () => {
    apply(document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
  });
}

function initNavbar() {
  const nav = document.querySelector('[data-navbar]');
  const menu = document.querySelector('[data-nav-menu]');
  const btn = document.querySelector('[data-menu-toggle]');
  const update = () => nav?.classList.toggle('is-scrolled', window.scrollY > 12);
  update();
  window.addEventListener('scroll', update, { passive: true });
  btn?.addEventListener('click', () => menu?.classList.toggle('is-open'));
  menu?.querySelectorAll('a').forEach(a => a.addEventListener('click', () => menu.classList.remove('is-open')));
}

function initReveal() {
  const items = document.querySelectorAll('.reveal');
  if (!('IntersectionObserver' in window)) {
    items.forEach(el => el.classList.add('is-visible'));
    return;
  }
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  items.forEach(el => observer.observe(el));
}

function initCounters() {
  const counters = document.querySelectorAll('[data-counter]');
  if (!counters.length) return;
  const animate = (el) => {
    const target = Number(el.dataset.counter || 0);
    const duration = 1200;
    const start = performance.now();
    const suffix = target === 98 ? '%' : target === 24 ? '/7' : '+';
    function tick(now) {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = Math.round(target * eased).toLocaleString() + suffix;
      if (progress < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  };
  const obs = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animate(entry.target);
        obs.unobserve(entry.target);
      }
    });
  }, { threshold: .5 });
  counters.forEach(el => obs.observe(el));
}

document.addEventListener('DOMContentLoaded', () => {
  initTheme();
  initNavbar();
  initReveal();
  initCounters();
  initRegisterForm();
});

// Forms marked data-submit-once disable their submit button after the first submit,
// so a double click cannot send the request twice.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-submit-once') || event.defaultPrevented) return;
  form.querySelectorAll('button[type="submit"], button:not([type])').forEach((button) => { button.disabled = true; });
});
