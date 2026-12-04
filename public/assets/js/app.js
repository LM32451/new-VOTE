/* =========================================================
   new-VOTE 前台互動（原生 JavaScript，關閉 JS 時頁面仍可運作）
   ========================================================= */
(function () {
  'use strict';

  /* ---------- 訊息列：關閉按鈕、成功 / 提示 5 秒後自動淡出 ---------- */
  function hideFlash(el) {
    el.classList.add('is-hiding');
    setTimeout(function () { el.remove(); }, 400);
  }
  document.querySelectorAll('[data-flash]').forEach(function (flash) {
    var close = flash.querySelector('[data-flash-close]');
    if (close) close.addEventListener('click', function () { hideFlash(flash); });
    if (!flash.classList.contains('flash--error')) {
      setTimeout(function () { if (flash.isConnected) hideFlash(flash); }, 5000);
    }
  });

  /* ---------- 刪除 / 下架等動作的確認對話框 ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-confirm]');
    if (btn && !window.confirm(btn.getAttribute('data-confirm'))) {
      e.preventDefault();
    }
  });

  /* ---------- 下拉選單變更時自動送出篩選 ---------- */
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  /* ---------- 投票表單：多選數量限制、至少選一項 ---------- */
  document.querySelectorAll('[data-vote-form]').forEach(function (form) {
    var fieldset = form.querySelector('.options');
    if (!fieldset || fieldset.disabled) return;

    var max = parseInt(form.getAttribute('data-max'), 10) || 1;
    var boxes = form.querySelectorAll('input[type="checkbox"][name="options[]"]');
    var countEl = form.querySelector('[data-count]');
    var legend = form.querySelector('.options__legend');

    function update() {
      var checked = form.querySelectorAll('input[name="options[]"]:checked').length;
      if (countEl) countEl.textContent = checked;
      if (!boxes.length) return;
      var full = checked >= max;
      legend.classList.toggle('is-full', full);
      boxes.forEach(function (box) {
        var lock = full && !box.checked;
        box.disabled = lock;
        box.closest('.option').classList.toggle('is-disabled', lock);
      });
    }

    form.addEventListener('change', update);
    form.addEventListener('submit', function (e) {
      if (!form.querySelector('input[name="options[]"]:checked')) {
        e.preventDefault();
        alert('請至少選擇一個選項。');
      }
    });
    update();
  });

  /* ---------- 表單即時驗證：必填、Email、長度、密碼一致 ---------- */
  function setError(input, msg) {
    var field = input.closest('.field');
    var id = input.id + '-error';
    var err = field.querySelector('.field__error');
    if (msg) {
      if (!err) {
        err = document.createElement('p');
        err.className = 'field__error';
        err.id = id;
        field.appendChild(err);
      }
      err.textContent = msg;
      input.setAttribute('aria-invalid', 'true');
      input.setAttribute('aria-describedby', err.id);
    } else {
      if (err) err.remove();
      input.removeAttribute('aria-invalid');
      input.removeAttribute('aria-describedby');
    }
  }

  function validate(input) {
    var v = input.value.trim();
    var form = input.form;
    if (input.required && v === '') return '此欄位為必填。';
    if (v === '') return '';
    if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return '請輸入正確的 Email 格式。';
    if (input.pattern && !new RegExp('^(?:' + input.pattern + ')$').test(v)) return '格式不正確。';
    if (input.minLength > 0 && input.value.length < input.minLength) return '至少需要 ' + input.minLength + ' 個字元。';
    var match = input.getAttribute('data-match');
    if (match && input.value !== form.querySelector('#' + match).value) return '兩次輸入的密碼不一致。';
    return '';
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var inputs = form.querySelectorAll('.input:not([type="hidden"]):not([readonly])');
    inputs.forEach(function (input) {
      input.addEventListener('blur', function () { setError(input, validate(input)); });
      input.addEventListener('input', function () {
        if (input.getAttribute('aria-invalid') === 'true') setError(input, validate(input));
      });
    });
    form.addEventListener('submit', function (e) {
      var first = null;
      inputs.forEach(function (input) {
        var msg = validate(input);
        setError(input, msg);
        if (msg && !first) first = input;
      });
      if (first) {
        e.preventDefault();
        first.focus();
      }
    });
  });

  /* ---------- 結果長條圖載入動畫 ---------- */
  document.querySelectorAll('.results').forEach(function (list) {
    list.classList.add('is-animating');
    requestAnimationFrame(function () {
      requestAnimationFrame(function () { list.classList.remove('is-animating'); });
    });
  });
})();
