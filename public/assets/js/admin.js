(function () {
  'use strict';

  window.toggleProfile = function () {
    var el = document.getElementById('profileDropdown');
    if (el) el.classList.toggle('show');
  };

  document.addEventListener('click', function (e) {
    var userBox = document.querySelector('.user-box');
    var dropdown = document.getElementById('profileDropdown');
    if (userBox && dropdown && !userBox.contains(e.target)) {
      dropdown.classList.remove('show');
    }
  });

  window.toggleNotifications = function () {
    window.location.href = (window.BASE_URL || '') + '/admin/notifications';
  };

  window.toggleMessages = function () {
    window.location.href = (window.BASE_URL || '') + '/admin/messages';
  };

  setTimeout(function () {
    document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
      try {
        var bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
      } catch (e) {}
    });
  }, 5000);
})();
