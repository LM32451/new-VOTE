/* =========================================================
   new-VOTE 後台互動
   ========================================================= */
(function () {
  'use strict';

  document.body.classList.remove('no-js');

  /* ---------- 手機版側欄收合 ---------- */
  var sidebar = document.querySelector('[data-sidebar]');
  var toggle = document.querySelector('[data-sidebar-toggle]');
  if (sidebar && toggle) {
    toggle.addEventListener('click', function () {
      var open = sidebar.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  /* ---------- 投票編輯：單選 / 多選切換「最多可選幾項」 ---------- */
  var maxField = document.querySelector('[data-max-field]');
  document.querySelectorAll('[data-multiple-toggle]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      if (maxField) maxField.hidden = radio.value !== '1';
    });
  });

  /* ---------- 投票編輯：選項新增、刪除、排序 ---------- */
  var list = document.querySelector('[data-option-list]');
  var template = document.querySelector('[data-option-template]');
  var addBtn = document.querySelector('[data-add-option]');
  var MIN = 2, MAX = 20;

  if (!list || !template) return;

  function rows() { return list.querySelectorAll('[data-option-row]'); }

  function refresh() {
    var all = rows();
    all.forEach(function (row, i) {
      var input = row.querySelector('input[type="text"]');
      input.setAttribute('aria-label', '選項 ' + (i + 1));
      row.querySelector('[data-move="up"]').disabled = i === 0;
      row.querySelector('[data-move="down"]').disabled = i === all.length - 1;
      var remove = row.querySelector('[data-remove]');
      if (remove) remove.disabled = all.length <= MIN;
    });
    if (addBtn) addBtn.disabled = all.length >= MAX;
  }

  if (addBtn) {
    addBtn.addEventListener('click', function () {
      if (rows().length >= MAX) return;
      var row = template.content.firstElementChild.cloneNode(true);
      list.appendChild(row);
      refresh();
      row.querySelector('input[type="text"]').focus();
    });
  }

  list.addEventListener('click', function (e) {
    var btn = e.target.closest('button');
    if (!btn || btn.disabled) return;
    var row = btn.closest('[data-option-row]');

    if (btn.hasAttribute('data-remove')) {
      if (rows().length <= MIN) return;
      var next = row.nextElementSibling || row.previousElementSibling;
      row.remove();
      if (next) next.querySelector('input[type="text"]').focus();
    } else if (btn.getAttribute('data-move') === 'up' && row.previousElementSibling) {
      list.insertBefore(row, row.previousElementSibling);
      btn.focus();
    } else if (btn.getAttribute('data-move') === 'down' && row.nextElementSibling) {
      list.insertBefore(row.nextElementSibling, row);
      btn.focus();
    }
    refresh();
  });

  refresh();
})();
