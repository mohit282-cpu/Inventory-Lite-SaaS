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
