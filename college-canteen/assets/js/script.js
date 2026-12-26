/**
 * assets/js/script.js
 * -------------------------------------------------------------
 * Vanilla JavaScript helpers for CampusBite:
 *  - Mobile navigation toggle
 *  - Admin sidebar drawer toggle
 *  - Flash alert close & auto-dismiss
 *  - Live client-side food search & category filter on menu page
 *  - Confirm dialogs for delete / cancel actions
 *  - Quantity +/- buttons on cart page
 *  - Registration password confirmation check
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile navigation toggle (public / student pages)
  const navToggle = document.getElementById('navToggle');
  const siteNav = document.getElementById('siteNav');
  if (navToggle && siteNav) {
    navToggle.addEventListener('click', function () {
      const isOpen = siteNav.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  // 2. Admin sidebar mobile toggle
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebarClose = document.getElementById('sidebarClose');
  const adminSidebar = document.getElementById('adminSidebar');
  const sidebarBackdrop = document.getElementById('sidebarBackdrop');

  function closeSidebar() {
    if (adminSidebar) adminSidebar.classList.remove('open');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('open');
  }

  if (sidebarToggle && adminSidebar) {
    sidebarToggle.addEventListener('click', function () {
      adminSidebar.classList.add('open');
      if (sidebarBackdrop) sidebarBackdrop.classList.add('open');
    });
  }
  if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
  if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeSidebar);

  // 3. Dismissible flash alerts
  document.querySelectorAll('.alert').forEach(function (alertEl) {
    const closeBtn = alertEl.querySelector('.alert-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        alertEl.remove();
      });
    }
    if (alertEl.dataset.autoDismiss === 'true') {
      setTimeout(function () {
        alertEl.style.opacity = '0';
        alertEl.style.transform = 'translateY(-6px)';
        setTimeout(function () {
          alertEl.remove();
        }, 300);
      }, 4500);
    }
  });

  // 4. Live food menu search + category filter (menu.php)
  const searchInput = document.getElementById('menuSearch');
  const categoryPills = document.querySelectorAll('.filter-pills .pill[data-category]');
  const foodCards = document.querySelectorAll('#foodGrid .food-card');
  const noResultsBox = document.getElementById('menuNoResults');
  let activeCategory = 'all';

  function filterMenu() {
    if (!foodCards.length) return;
    const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
    let visibleCount = 0;

    foodCards.forEach(function (card) {
      const name = (card.dataset.name || '').toLowerCase();
      const desc = (card.dataset.desc || '').toLowerCase();
      const cat = card.dataset.category || '';

      const matchesCategory = activeCategory === 'all' || cat === activeCategory;
      const matchesQuery = query === '' || name.includes(query) || desc.includes(query);

      if (matchesCategory && matchesQuery) {
        card.classList.remove('hidden-item');
        visibleCount++;
      } else {
        card.classList.add('hidden-item');
      }
    });

    if (noResultsBox) {
      noResultsBox.style.display = visibleCount === 0 ? 'block' : 'none';
    }
  }

  if (searchInput) {
    searchInput.addEventListener('input', filterMenu);
  }

  categoryPills.forEach(function (pill) {
    pill.addEventListener('click', function () {
      categoryPills.forEach(function (p) {
        p.classList.remove('active');
      });
      pill.classList.add('active');
      activeCategory = pill.dataset.category || 'all';
      filterMenu();
    });
  });

  // 5. Confirmation dialogs on delete/cancel forms
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      const message = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(message)) {
        event.preventDefault();
      }
    });
  });

  // 6. Quantity +/- buttons in cart.php
  document.querySelectorAll('.qty-control').forEach(function (ctrl) {
    const input = ctrl.querySelector('.qty-input');
    const minus = ctrl.querySelector('[data-action="minus"]');
    const plus = ctrl.querySelector('[data-action="plus"]');
    if (!input) return;

    const min = parseInt(input.min || '1', 10);
    const max = parseInt(input.max || '20', 10);

    if (minus) {
      minus.addEventListener('click', function () {
        const val = parseInt(input.value || '1', 10);
        if (val > min) {
          input.value = String(val - 1);
          if (ctrl.dataset.autosubmit === 'true' && ctrl.closest('form')) {
            ctrl.closest('form').submit();
          }
        }
      });
    }

    if (plus) {
      plus.addEventListener('click', function () {
        const val = parseInt(input.value || '1', 10);
        if (val < max) {
          input.value = String(val + 1);
          if (ctrl.dataset.autosubmit === 'true' && ctrl.closest('form')) {
            ctrl.closest('form').submit();
          }
        }
      });
    }
  });

  // 7. Client-side password match validation on registration form
  const registerForm = document.getElementById('registerForm');
  if (registerForm) {
    registerForm.addEventListener('submit', function (event) {
      const pass = document.getElementById('password');
      const confirm = document.getElementById('confirm_password');
      if (pass && confirm && pass.value !== confirm.value) {
        event.preventDefault();
        alert('Password and Confirm Password do not match. Please try again.');
        confirm.focus();
      }
    });
  }

  // 8. Print Sales Report button
  const printBtn = document.getElementById('printReportBtn');
  if (printBtn) {
    printBtn.addEventListener('click', function () {
      window.print();
    });
  }
});
