// Inline password change form handling for admins.php
(function () {
  'use strict';

  function init() {
    // Toggle inline password form
    document.querySelectorAll('.admin-change-pwd-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var adminId = this.getAttribute('data-admin-id');
        var form = document.getElementById('pwd-form-' + adminId);
        var isHidden = form.hasAttribute('hidden');

        // Close all other open forms
        document.querySelectorAll('.admin-pwd-form:not([hidden])').forEach(function (openForm) {
          if (openForm !== form) {
            openForm.setAttribute('hidden', '');
          }
        });

        if (isHidden) {
          form.removeAttribute('hidden');
          // Focus the password input
          var input = form.querySelector('input[name="new_password"]');
          if (input) {
            setTimeout(function () { input.focus(); }, 0);
          }
        } else {
          form.setAttribute('hidden', '');
        }
      });
    });

    // Confirm delete admin (no inline handler — CSP nonce blocks 'unsafe-inline')
    document.querySelectorAll('.admin-delete-form').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        var msg = form.getAttribute('data-confirm');
        if (msg !== null && !confirm(msg)) {
          e.preventDefault();
        }
      });
    });

    // Cancel buttons in inline forms
    document.querySelectorAll('.pwd-cancel-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var adminId = this.getAttribute('data-admin-id');
        var form = document.getElementById('pwd-form-' + adminId);
        if (form) {
          form.setAttribute('hidden', '');
        }
      });
    });

    // Close inline form when clicking outside
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.admin-change-pwd-btn') && !e.target.closest('.admin-pwd-form')) {
        document.querySelectorAll('.admin-pwd-form:not([hidden])').forEach(function (form) {
          form.setAttribute('hidden', '');
        });
      }
    });

    // Close inline form on Escape key
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('.admin-pwd-form:not([hidden])').forEach(function (form) {
          form.setAttribute('hidden', '');
        });
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();