// Inventory Lite SaaS — Lightweight UI Interactions
document.addEventListener('DOMContentLoaded', () => {
  if (window.lucide) {
    lucide.createIcons();
  }

  // Modal open/close
  document.querySelectorAll('[data-modal-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-modal-open');
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('open');
    });
  });

  document.querySelectorAll('[data-modal-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const modal = btn.closest('.modal-backdrop');
      if (modal) modal.classList.remove('open');
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.classList.remove('open');
    });
  });

  // Mobile sidebar drawer
  const drawer = document.getElementById('mobile-drawer');
  document.querySelectorAll('[data-drawer-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (drawer) drawer.classList.toggle('hidden');
    });
  });

  // Confirm destructive actions
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      const msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  // Auto-dismiss flash toasts after 5 seconds
  setTimeout(() => {
    document.querySelectorAll('.flash-toast').forEach((el) => {
      el.style.opacity = '0';
      el.style.transition = 'opacity 300ms';
      setTimeout(() => el.remove(), 350);
    });
  }, 5000);
});

window.openModal = function (id) {
  const m = document.getElementById(id);
  if (m) m.classList.add('open');
};

window.closeModal = function (id) {
  const m = document.getElementById(id);
  if (m) m.classList.remove('open');
};

// Reusable Debounce helper (prevents firing a request on every keystroke)
window.debounce = function (fn, delay = 220) {
  let t;
  return (...args) => {
    clearTimeout(t);
    t = setTimeout(() => fn(...args), delay);
  };
};

// Optimistic UI toast feedback
window.toast = function (message, type = 'info') {
  const cls = type === 'error' ? 'bg-red-50 border-red-200 text-red-800'
    : type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800'
    : 'bg-zinc-900 border-zinc-900 text-white';
  const el = document.createElement('div');
  el.className = `flash-toast fixed bottom-4 right-4 z-[80] px-4 py-2.5 rounded-md border text-xs font-medium shadow-lg transition-opacity duration-300 ${cls}`;
  el.textContent = message;
  document.body.appendChild(el);
  setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 350); }, 3200);
};

// Auto-debounce inputs marked with data-debounce-search
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('input[data-debounce-search]').forEach((inp) => {
    const form = inp.closest('form');
    if (form) {
      inp.addEventListener('input', window.debounce(() => form.submit(), 350));
    }
  });
});
