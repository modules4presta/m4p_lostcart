/**
 * m4p_lostcart
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

document.addEventListener('DOMContentLoaded', function () {
  var discountActive = document.querySelector('select[name="discount_active"]');
  if (discountActive) {
    var fields = document.querySelectorAll('.m4p-lostcart-discount-field');
    var toggle = function () {
      fields.forEach(function (field) {
        field.style.display = discountActive.value === 'NO' ? 'none' : '';
      });
    };
    toggle();
    discountActive.addEventListener('change', toggle);
  }

  var panel = document.getElementById('m4p-lostcart-panel');
  if (!panel) {
    return;
  }
  var result = document.getElementById('m4p-lostcart-result');
  var show = function (type, text) {
    var box = document.createElement('div');
    box.className = 'alert alert-' + type;
    box.textContent = text;
    result.replaceChildren(box);
  };
  var request = function (url, options, successText) {
    return fetch(url, options)
      .then(function (response) { return response.text(); })
      .then(function (text) {
        if (text.indexOf('ok') === 0) {
          show('success', successText || text);
        } else {
          show('danger', text);
        }
      })
      .catch(function () { show('danger', panel.dataset.msgFailed); });
  };

  document.getElementById('m4p-lostcart-run-btn').addEventListener('click', function () {
    request(panel.dataset.cronUrl, { cache: 'no-store' }, '');
  });

  document.getElementById('m4p-lostcart-test-btn').addEventListener('click', function () {
    var emails = document.getElementById('m4p-lostcart-emails').value;
    if (emails.indexOf('@') === -1) {
      show('danger', panel.dataset.msgNoEmail);
      return;
    }
    var body = new URLSearchParams({ test_emails: emails, token: panel.dataset.token });
    request(panel.dataset.testUrl, { method: 'POST', body: body, cache: 'no-store' }, panel.dataset.msgTestSent);
  });
});
