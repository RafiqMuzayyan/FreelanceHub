/* FreelanceHub UI-Only Interactions
 * Strict Design-Only Scope:
 * - No CRUD, no backend, no API, no browser storage, no form submit, no filtering/sorting logic.
 * - Handles visual-only interactions: mobile drawers, dropdowns, modals, tabs,
 *   accordions, password visibility toggles, carousels, tooltips, dismissible alerts,
 *   and presentational preview toasts.
 */

(function () {
  'use strict';

  function closeAllDropdowns(exceptMenu) {
    document.querySelectorAll('[data-dropdown-menu]').forEach(function (menu) {
      if (menu !== exceptMenu) {
        menu.classList.add('is-hidden');
      }
    });
    document.querySelectorAll('[data-dropdown-toggle]').forEach(function (btn) {
      var targetId = btn.getAttribute('data-dropdown-toggle');
      var target = document.getElementById(targetId);
      if (target && target !== exceptMenu) {
        btn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  function closeModal(modal) {
    if (!modal) return;
    modal.classList.add('is-hidden');
    modal.setAttribute('aria-hidden', 'true');
  }

  function openModal(modal) {
    if (!modal) return;
    modal.classList.remove('is-hidden');
    modal.setAttribute('aria-hidden', 'false');
  }

  function closeDrawers() {
    document.querySelectorAll('[data-drawer]').forEach(function (drawer) {
      drawer.classList.remove('is-open');
    });
    document.querySelectorAll('[data-drawer-backdrop]').forEach(function (backdrop) {
      backdrop.classList.remove('is-open');
    });
  }

  document.addEventListener('click', function (event) {
    var target = event.target;

    // 1. Drawer toggles (Dashboard sidebar & Public mobile menu)
    var drawerToggle = target.closest('[data-drawer-toggle]');
    if (drawerToggle) {
      var drawerId = drawerToggle.getAttribute('data-drawer-toggle');
      var drawer = document.getElementById(drawerId);
      var backdrop = document.querySelector('[data-drawer-backdrop]');
      if (drawer) {
        var willOpen = !drawer.classList.contains('is-open');
        closeDrawers();
        if (willOpen) {
          drawer.classList.add('is-open');
          if (backdrop) backdrop.classList.add('is-open');
        }
      }
      return;
    }

    if (target.closest('[data-drawer-close]') || target.closest('[data-drawer-backdrop]')) {
      closeDrawers();
      return;
    }

    // 2. Dropdown toggles (Notification panel, Role switcher, User menu)
    var ddToggle = target.closest('[data-dropdown-toggle]');
    if (ddToggle) {
      var menuId = ddToggle.getAttribute('data-dropdown-toggle');
      var menu = document.getElementById(menuId);
      if (menu) {
        var isHidden = menu.classList.contains('is-hidden');
        closeAllDropdowns(menu);
        menu.classList.toggle('is-hidden', !isHidden);
        ddToggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
      }
      return;
    }

    if (!target.closest('[data-dropdown-menu]')) {
      closeAllDropdowns(null);
    }

    // 3. Modal open / close
    var modalOpenBtn = target.closest('[data-modal-open]');
    if (modalOpenBtn) {
      var modalId = modalOpenBtn.getAttribute('data-modal-open');
      openModal(document.getElementById(modalId));
      return;
    }

    var modalCloseBtn = target.closest('[data-modal-close]');
    if (modalCloseBtn) {
      closeModal(modalCloseBtn.closest('.modal-backdrop'));
      return;
    }

    if (target.classList && target.classList.contains('modal-backdrop')) {
      closeModal(target);
      return;
    }

    // 4. Visual Tabs & Segmented Controls (show/hide static state panels)
    var tabTrigger = target.closest('[data-tab-target]');
    if (tabTrigger) {
      var groupName = tabTrigger.getAttribute('data-tab-group');
      var panelId = tabTrigger.getAttribute('data-tab-target');
      if (groupName) {
        document.querySelectorAll('[data-tab-group="' + groupName + '"]').forEach(function (btn) {
          btn.classList.remove('is-active');
          btn.setAttribute('aria-selected', 'false');
        });
        document.querySelectorAll('[data-tab-panel-group="' + groupName + '"]').forEach(function (panel) {
          panel.classList.add('is-hidden');
        });
      }
      tabTrigger.classList.add('is-active');
      tabTrigger.setAttribute('aria-selected', 'true');
      var targetPanel = document.getElementById(panelId);
      if (targetPanel) {
        targetPanel.classList.remove('is-hidden');
      }
      return;
    }

    // 5. Accordion (FAQ & collapsible detail sections)
    var accTrigger = target.closest('[data-accordion-trigger]');
    if (accTrigger) {
      var accPanelId = accTrigger.getAttribute('aria-controls');
      var accPanel = document.getElementById(accPanelId);
      if (accPanel) {
        var expanded = accTrigger.getAttribute('aria-expanded') === 'true';
        accTrigger.setAttribute('aria-expanded', expanded ? 'false' : 'true');
        accPanel.classList.toggle('is-hidden', expanded);
      }
      return;
    }

    // 6. Password Show/Hide Toggle
    var pwToggle = target.closest('[data-password-toggle]');
    if (pwToggle) {
      var inputId = pwToggle.getAttribute('data-password-toggle');
      var input = document.getElementById(inputId);
      if (input) {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        pwToggle.setAttribute('aria-pressed', show ? 'true' : 'false');
        pwToggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
      }
      return;
    }

    // 7. Visual Carousel Controls
    var carouselBtn = target.closest('[data-carousel-dir]');
    if (carouselBtn) {
      var carousel = carouselBtn.closest('[data-carousel]');
      if (carousel) {
        var slides = Array.prototype.slice.call(carousel.querySelectorAll('[data-carousel-slide]'));
        var counter = carousel.querySelector('[data-carousel-counter]');
        var activeIdx = slides.findIndex(function (s) {
          return s.classList.contains('is-active');
        });
        if (activeIdx < 0) activeIdx = 0;
        var dir = carouselBtn.getAttribute('data-carousel-dir') === 'prev' ? -1 : 1;
        var nextIdx = (activeIdx + dir + slides.length) % slides.length;
        slides.forEach(function (s, idx) {
          s.classList.toggle('is-active', idx === nextIdx);
        });
        if (counter) {
          counter.textContent = (nextIdx + 1) + ' / ' + slides.length;
        }
      }
      return;
    }

    // 8. Dismissible Visual Alerts
    var dismissBtn = target.closest('[data-dismiss-alert]');
    if (dismissBtn) {
      var alertBox = dismissBtn.closest('[data-alert]');
      if (alertBox) alertBox.classList.add('is-hidden');
      return;
    }

    // 9. Panel Visibility Toggle
    var panelToggle = target.closest('[data-toggle-panel]');
    if (panelToggle) {
      var targetPanelEl = document.getElementById(panelToggle.getAttribute('data-toggle-panel'));
      if (targetPanelEl) {
        targetPanelEl.classList.toggle('is-hidden');
      }
      return;
    }

    // 10. Presentational Toast Demo (Never claims business success)
    var toastBtn = target.closest('[data-preview-toast]');
    if (toastBtn) {
      var toastBox = document.getElementById('ui-preview-toast');
      var toastMsg = document.getElementById('ui-preview-toast-msg');
      if (toastBox && toastMsg) {
        toastMsg.textContent = toastBtn.getAttribute('data-preview-toast') || 'Preview UI statis: aksi ini hanya tampilan desain.';
        toastBox.classList.remove('is-hidden');
      }
      return;
    }

    var toastClose = target.closest('[data-close-toast]');
    if (toastClose) {
      var toastEl = document.getElementById('ui-preview-toast');
      if (toastEl) toastEl.classList.add('is-hidden');
    }
  });

  // Tooltip hover/focus support
  document.querySelectorAll('[data-tooltip-trigger]').forEach(function (trigger) {
    var tip = trigger.parentElement && trigger.parentElement.querySelector('[data-tooltip-bubble]');
    if (!tip) return;
    trigger.addEventListener('mouseenter', function () { tip.classList.remove('is-hidden'); });
    trigger.addEventListener('mouseleave', function () { tip.classList.add('is-hidden'); });
    trigger.addEventListener('focus', function () { tip.classList.remove('is-hidden'); });
    trigger.addEventListener('blur', function () { tip.classList.add('is-hidden'); });
  });

  // Escape closes modals, dropdowns, and drawers
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop:not(.is-hidden)').forEach(closeModal);
      closeAllDropdowns(null);
      closeDrawers();
    }
  });

  // Prevent real form submission on mockup forms
  document.querySelectorAll('form[data-mockup-form]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
    });
  });
})();
