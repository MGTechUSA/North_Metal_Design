/* North Metal Design — admin helpers (gallery picker, settings tabs, photo importer). */
(function ($) {
  'use strict';

  // Settings tabs.
  $(document).on('click', '[data-nmd-tab]', function (e) {
    e.preventDefault();
    var t = $(this).data('nmd-tab');
    $('[data-nmd-tab]').removeClass('nav-tab-active');
    $(this).addClass('nav-tab-active');
    $('.nmd-tab').attr('hidden', true);
    $('#nmd-tab-' + t).removeAttr('hidden');
    history.replaceState(null, '', '#' + t);
  });
  if (location.hash && $('[data-nmd-tab="' + location.hash.slice(1) + '"]').length) {
    $('[data-nmd-tab="' + location.hash.slice(1) + '"]').trigger('click');
  }

  // Single media pickers.
  $(document).on('click', '.nmd-pick-media', function () {
    var target = $('#' + $(this).data('target'));
    var frame = wp.media({ title: 'Elegir archivo', multiple: false, library: { type: $(this).data('type') || 'image' } });
    frame.on('select', function () { target.val(frame.state().get('selection').first().id); });
    frame.open();
  });

  // Gallery meta box.
  var $list = $('#nmd-gallery-list'), $input = $('#nmd-gallery-input');
  function sync() {
    $input.val($list.children('li').map(function () { return $(this).data('id'); }).get().join(','));
  }
  if ($list.length) {
    $list.sortable({ update: sync });
    $list.on('click', '.nmd-remove', function () { $(this).closest('li').remove(); sync(); });
    $('#nmd-gallery-add').on('click', function () {
      var frame = wp.media({ title: 'Añadir fotos o videos', multiple: 'add', library: { type: ['image', 'video'] } });
      frame.on('select', function () {
        frame.state().get('selection').each(function (a) {
          a = a.toJSON();
          var inner = a.type === 'video'
            ? '<span class="nmd-vid">▶ ' + $('<i>').text(a.title).html() + '</span>'
            : '<img src="' + ((a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url) + '" alt="">';
          $list.append('<li data-id="' + a.id + '">' + inner + '<button type="button" class="nmd-remove" aria-label="Quitar">×</button></li>');
        });
        sync();
      });
      frame.open();
    });
  }

  // Photo importer.
  $('#nmd-import-start').on('click', function () {
    var $btn = $(this).prop('disabled', true), $p = $('.nmd-progress').removeAttr('hidden');
    var total = null, failed = 0;
    function step() {
      $.post(NMDAdmin.ajax, { action: 'nmd_import', _ajax_nonce: NMDAdmin.nonce }).done(function (r) {
        if (!r.success) { $p.find('.status').text('Error: ' + r.data); $btn.prop('disabled', false); return; }
        var d = r.data;
        if (total === null) total = d.remaining + d.done.length + d.failed.length;
        failed += d.failed.length;
        var pct = total ? Math.round(100 * (total - d.remaining) / total) : 100;
        $p.find('.bar span').css('width', pct + '%');
        $p.find('.status').text((total - d.remaining) + ' / ' + total + ' procesadas' + (failed ? ' · ' + failed + ' reintentos' : ''));
        if (d.remaining > 0 && (d.done.length || d.failed.length)) { step(); }
        else { $p.find('.status').append(' — terminado.'); $btn.text('Listo').prop('disabled', true); }
      }).fail(function () { $p.find('.status').text('Se perdió la conexión. Puedes volver a pulsar el botón para continuar.'); $btn.prop('disabled', false); });
    }
    step();
  });
})(jQuery);
