(function ($) {
  'use strict';

  function syncIds() {
    var ids = [];
    $('#bpic-admin-gallery .bpic-admin-thumb').each(function () {
      var id = parseInt($(this).attr('data-id'), 10);
      if (id > 0 && ids.indexOf(id) === -1) {
        ids.push(id);
      }
    });
    $('#bpic-carousel-image-ids').val(ids.join(','));
  }

  function thumbHtml(attachment) {
    var sizes = attachment.sizes || {};
    var src = (sizes.medium && sizes.medium.url) || (sizes.thumbnail && sizes.thumbnail.url) || attachment.url;
    var id = parseInt(attachment.id, 10);
    return '<span class="bpic-admin-thumb" data-id="' + attachment.id + '">' +
      '<span class="bpic-admin-thumb-toolbar"><button type="button" class="button-link bpic-sort-handle" aria-label="' + (BPIC_ADMIN.sortLabel || '') + '" title="' + (BPIC_ADMIN.sortLabel || '') + '">↕</button><button type="button" class="button-link bpic-move-image" data-direction="up" aria-label="' + (BPIC_ADMIN.moveUpLabel || '') + '" title="' + (BPIC_ADMIN.moveUpLabel || '') + '">↑</button><button type="button" class="button-link bpic-move-image" data-direction="down" aria-label="' + (BPIC_ADMIN.moveDownLabel || '') + '" title="' + (BPIC_ADMIN.moveDownLabel || '') + '">↓</button></span>' +
      '<span class="bpic-admin-thumb-preview" role="button" tabindex="0" aria-label="' + (BPIC_ADMIN.dragLabel || '') + '"><img src="' + src + '" alt="" /><span class="bpic-focal-dot" aria-hidden="true"></span></span>' +
      '<button type="button" class="bpic-remove-image" aria-label="' + BPIC_ADMIN.removeLabel + '">&times;</button>' +
      '<span class="bpic-frame-controls">' +
      '<label>' + (BPIC_ADMIN.focalXLabel || 'X') + ' <input type="number" min="0" max="100" step="1" class="bpic-frame-input bpic-frame-input-number" data-frame="x" name="bpic_carousel_frames[' + id + '][x]" value="50" /></label>' +
      '<label>' + (BPIC_ADMIN.focalYLabel || 'Y') + ' <input type="number" min="0" max="100" step="1" class="bpic-frame-input bpic-frame-input-number" data-frame="y" name="bpic_carousel_frames[' + id + '][y]" value="50" /></label>' +
      '<label class="bpic-zoom-row">' + (BPIC_ADMIN.zoomLabel || 'Zoom') + ' <input type="range" min="100" max="300" step="5" class="bpic-frame-input bpic-frame-input-range" data-frame="zoom" value="100" /><input type="number" min="100" max="300" step="5" class="bpic-frame-input bpic-frame-input-number" data-frame="zoom" name="bpic_carousel_frames[' + id + '][zoom]" value="100" /></label>' +
      '</span>' +
      '</span>';
  }

  function hasThumb(id) {
    return $('#bpic-admin-gallery .bpic-admin-thumb[data-id="' + id + '"]').length > 0;
  }

  function clamp(value, min, max, fallback) {
    value = parseInt(value, 10);
    if (isNaN(value) || value < min || value > max) {
      return fallback;
    }
    return value;
  }

  function refreshPreview($thumb) {
    var x = clamp($thumb.find('[data-frame="x"]').val(), 0, 100, 50);
    var y = clamp($thumb.find('[data-frame="y"]').val(), 0, 100, 50);
    var zoom = clamp($thumb.find('[data-frame="zoom"]').val(), 100, 300, 100);
    $thumb.attr('data-focal-x', x).attr('data-focal-y', y).attr('data-zoom', zoom);
    $thumb.find('img').css({
      objectFit: 'cover',
      objectPosition: x + '% ' + y + '%',
      transform: 'scale(' + (zoom / 100) + ')',
      transformOrigin: x + '% ' + y + '%'
    });
    $thumb.find('.bpic-focal-dot').css({
      left: x + '%',
      top: y + '%'
    });
    $thumb.find('[data-frame="x"]').val(x);
    $thumb.find('[data-frame="y"]').val(y);
    $thumb.find('[data-frame="zoom"]').val(zoom);
  }

  function setFocalPointFromEvent($preview, event) {
    var nativeEvent = event.originalEvent || event;
    var point = nativeEvent.touches && nativeEvent.touches.length ? nativeEvent.touches[0] : nativeEvent;
    var rect = $preview[0].getBoundingClientRect();
    var x = clamp(Math.round(((point.clientX - rect.left) / rect.width) * 100), 0, 100, 50);
    var y = clamp(Math.round(((point.clientY - rect.top) / rect.height) * 100), 0, 100, 50);
    var $thumb = $preview.closest('.bpic-admin-thumb');
    $thumb.find('[data-frame="x"]').val(x);
    $thumb.find('[data-frame="y"]').val(y);
    refreshPreview($thumb);
  }

  function bindDragPreview() {
    var dragging = false;
    var $activePreview = null;

    $('#bpic-admin-gallery').on('mousedown touchstart', '.bpic-admin-thumb-preview', function (event) {
      event.preventDefault();
      dragging = true;
      $activePreview = $(this);
      setFocalPointFromEvent($(this), event);
    });

    $(document).on('mousemove.bpic touchmove.bpic', function (event) {
      if (!dragging) {
        return;
      }
      event.preventDefault();
      if ($activePreview && $activePreview.length) {
        setFocalPointFromEvent($activePreview, event);
      }
    });

    $(document).on('mouseup.bpic touchend.bpic touchcancel.bpic', function () {
      dragging = false;
      $activePreview = null;
    });

    $('#bpic-admin-gallery').on('keydown', '.bpic-admin-thumb-preview', function (event) {
      var keyMap = {
        ArrowLeft: ['x', -1],
        ArrowRight: ['x', 1],
        ArrowUp: ['y', -1],
        ArrowDown: ['y', 1]
      };
      if (!keyMap[event.key]) {
        return;
      }
      event.preventDefault();
      var $thumb = $(this).closest('.bpic-admin-thumb');
      var frame = keyMap[event.key][0];
      var delta = keyMap[event.key][1] * (event.shiftKey ? 10 : 2);
      var $input = $thumb.find('[data-frame="' + frame + '"]').first();
      $input.val(clamp(parseInt($input.val(), 10) + delta, 0, 100, 50));
      refreshPreview($thumb);
    });
  }

  function refreshOrderControls() {
    var $thumbs = $('#bpic-admin-gallery .bpic-admin-thumb');
    $thumbs.find('.bpic-move-image').prop('disabled', false).removeClass('disabled');
    $thumbs.first().find('.bpic-move-image[data-direction="up"]').prop('disabled', true).addClass('disabled');
    $thumbs.last().find('.bpic-move-image[data-direction="down"]').prop('disabled', true).addClass('disabled');
  }

  function initSortable() {
    var $gallery = $('#bpic-admin-gallery');
    if (!$gallery.sortable) {
      return;
    }
    $gallery.sortable({
      items: '.bpic-admin-thumb',
      handle: '.bpic-sort-handle',
      placeholder: 'bpic-admin-thumb bpic-admin-thumb-placeholder',
      forcePlaceholderSize: true,
      tolerance: 'pointer',
      update: function () {
        syncIds();
        refreshOrderControls();
      }
    });
  }

  $(function () {
    var frame;

    $('#bpic-select-images').on('click', function (event) {
      event.preventDefault();

      if (frame) {
        frame.open();
        return;
      }

      frame = wp.media({
        title: BPIC_ADMIN.title,
        button: { text: BPIC_ADMIN.button },
        library: { type: 'image' },
        multiple: 'add'
      });

      frame.on('select', function () {
        var html = '';
        frame.state().get('selection').each(function (attachment) {
          var item = attachment.toJSON();
          if (item.id && !hasThumb(item.id)) {
            html += thumbHtml(item);
          }
        });
        $('#bpic-admin-gallery').append(html);
        $('#bpic-admin-gallery .bpic-admin-thumb').each(function () {
          refreshPreview($(this));
        });
        syncIds();
        refreshOrderControls();
      });

      frame.open();
    });

    $('#bpic-clear-images').on('click', function (event) {
      event.preventDefault();
      $('#bpic-admin-gallery').empty();
      syncIds();
      refreshOrderControls();
    });

    $('#bpic-admin-gallery').on('click', '.bpic-remove-image', function (event) {
      event.preventDefault();
      $(this).closest('.bpic-admin-thumb').remove();
      syncIds();
      refreshOrderControls();
    });

    $('#bpic-admin-gallery').on('click', '.bpic-move-image', function (event) {
      event.preventDefault();
      var $button = $(this);
      if ($button.prop('disabled')) {
        return;
      }
      var $thumb = $button.closest('.bpic-admin-thumb');
      if ($button.attr('data-direction') === 'up') {
        $thumb.prev('.bpic-admin-thumb').before($thumb);
      } else {
        $thumb.next('.bpic-admin-thumb').after($thumb);
      }
      syncIds();
      refreshOrderControls();
      $thumb.find('.bpic-sort-handle').trigger('focus');
    });

    $('#bpic-admin-gallery').on('input change', '.bpic-frame-input', function () {
      refreshPreview($(this).closest('.bpic-admin-thumb'));
    });

    $('#bpic-admin-gallery .bpic-admin-thumb').each(function () {
      refreshPreview($(this));
    });
    initSortable();
    refreshOrderControls();
    bindDragPreview();
  });
})(jQuery);
