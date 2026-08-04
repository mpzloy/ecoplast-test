(function () {
  'use strict';

  /**
   * Виконує GET-запит до REST API із нонсом.
   * @param {string} url
   * @param {Object} params
   * @returns {Promise<any>}
   */

  function apiFetch(url, params) {
    const qs = new URLSearchParams(params).toString();
    const full = qs ? url + '?' + qs : url;
    return fetch(full, {
      method: 'GET',
      headers: {
        'X-WP-Nonce': npAdmin.nonce,
        'Accept': 'application/json',
      },
    }).then(function (res) {
      if (!res.ok) {
        return res.json().then(function (body) {
          throw new Error(body.error || res.statusText);
        });
      }
      return res.json();
    });
  }

  /**
   * Встановлює клас і текст елементу результату.
   * @param {HTMLElement} el
   * @param {string}      text
   * @param {'success'|'error'} type
   */
  function setResult(el, text, type) {
    el.textContent = text;
    el.className = type;
  }

  document.addEventListener('DOMContentLoaded', function () {

    const testBtn = document.getElementById('np-test-api');
    const testResult = document.getElementById('np-test-result');

    if (testBtn && testResult) {
      testBtn.addEventListener('click', function () {
        const apiKey = (document.getElementById('np_api_key') || {}).value;
        if (!apiKey || !apiKey.trim()) {
          setResult(testResult, npAdmin.i18n.testFail + 'введіть API-ключ.', 'error');
          return;
        }

        testBtn.disabled = true;
        testBtn.textContent = npAdmin.i18n.testing;
        testResult.textContent = '';
        testResult.className = '';

        apiFetch(npAdmin.restUrl + '/cities', {query: 'Київ', api_key: apiKey.trim()})
          .then(function (data) {
            if (data && data.length) {
              setResult(testResult, npAdmin.i18n.testSuccess, 'success');
            } else {
              setResult(testResult, npAdmin.i18n.testFail + 'порожня відповідь.', 'error');
            }
          })
          .catch(function (err) {
            setResult(testResult, npAdmin.i18n.testFail + err.message, 'error');
          })
          .finally(function () {
            testBtn.disabled = false;
            testBtn.textContent = 'Перевірити з\'єднання';
          });
      });
    }

    const genBtn = document.getElementById('np-gen-secret');
    if (genBtn) {
      genBtn.addEventListener('click', function () {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*';
        const length = 32;
        let secret = '';
        const array = new Uint8Array(length);
        window.crypto.getRandomValues(array);
        array.forEach(function (n) {
          secret += chars[n % chars.length];
        });
        const field = document.getElementById('np_webhook_secret');
        if (field) field.value = secret;
      });
    }

    document.querySelectorAll('.np-copy-url').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const url = btn.getAttribute('data-clipboard');
        const original = btn.textContent;
        navigator.clipboard.writeText(url).then(function () {
          btn.textContent = 'Скопійовано!';
          setTimeout(function () {
            btn.textContent = original;
          }, 2000);
        });
      });
    });

    const cityField = document.getElementById('np_city');
    if (cityField && document.getElementById('np_city_field')) {
      let cityTimer;
      cityField.addEventListener('input', function () {
        clearTimeout(cityTimer);
        const query = cityField.value;
        if (query.length < 2) return;

        cityTimer = setTimeout(function () {
          apiFetch(npAdmin.restUrl + '/cities', {query: query})
            .then(function (cities) {
              const list = document.getElementById('np-cities-list');
              if (!list) return;
              list.innerHTML = '';
              cities.forEach(function (city) {
                const opt = document.createElement('option');
                opt.value = city.Description;
                opt.dataset.ref = city.Ref;
                list.appendChild(opt);
              });
            })
            .catch(function () {
            });
        }, 400);
      });
    }
  });
})();
