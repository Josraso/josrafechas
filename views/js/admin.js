/* Fechas señaladas: configuración */
(function ($) {
  'use strict';
  if (!$) { return; }
  $(function () {
    // Fechas día/mes con el calendario nativo
    if ($.fn.datepicker) {
      $('.jfs-date').each(function () {
        $(this).datepicker({ dateFormat: 'dd/mm', firstDay: 1, changeMonth: true, changeYear: false });
      });
    }

    // Selector de productos con chips
    $('.jfs-products').each(function () {
      var box = $(this);
      var url = box.data('search-url');
      var ids = box.find('.jfs-products-ids');
      var chips = box.find('.jfs-chips');
      var input = box.find('.jfs-search');
      var results = box.find('.jfs-results');
      var timer = null;

      function current() {
        var v = $.trim(ids.val());
        return v === '' ? [] : v.split(',');
      }
      function sync() {
        var list = [];
        chips.find('.jfs-chip').each(function () { list.push(String($(this).data('id'))); });
        ids.val(list.join(','));
      }
      function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }

      chips.on('click', '.jfs-chip-x', function (e) {
        e.preventDefault();
        $(this).closest('.jfs-chip').remove();
        sync();
      });

      input.on('keyup', function () {
        var q = $.trim(input.val());
        clearTimeout(timer);
        if (q.length < 2) { results.hide().empty(); return; }
        timer = setTimeout(function () {
          $.getJSON(url, { q: q }).done(function (data) {
            results.empty();
            if (!data || !data.length) { results.append('<li class="jfs-none">—</li>').show(); return; }
            $.each(data, function (i, p) {
              results.append('<li data-id="' + parseInt(p.id, 10) + '" data-name="' + esc(p.name) + '">#' + parseInt(p.id, 10) + ' ' + esc(p.name) + (p.ref ? ' <small>(' + esc(p.ref) + ')</small>' : '') + '</li>');
            });
            results.show();
          });
        }, 250);
      });

      // mousedown (no click): en PS 9 el desplegable se cierra antes de registrar el clic
      results.on('mousedown', 'li[data-id]', function (e) {
        e.preventDefault();
        var id = String($(this).data('id'));
        if ($.inArray(id, current()) === -1) {
          chips.append('<span class="jfs-chip" data-id="' + id + '">#' + id + ' ' + esc($(this).data('name')) + ' <a href="#" class="jfs-chip-x">&times;</a></span>');
          sync();
        }
        input.val('');
        results.hide().empty();
      });
      input.on('blur', function () { setTimeout(function () { results.hide(); }, 200); });
      input.on('keydown', function (e) { if (e.keyCode === 13) { e.preventDefault(); } });
    });
  });
})(window.jQuery);
