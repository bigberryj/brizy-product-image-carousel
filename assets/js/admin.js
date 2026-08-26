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
    var src = (sizes.thumbnail && sizes.thumbnail.url) || attachment.url;
    var id = parseInt(attachment.id, 10);
    return '<span class="bpic-admin-thumb" data-id="' + attachment.id + '">' +
      '<span class="bpic-admin-thumb-preview"><img src="' + src + '" alt="" /></span>' +
      '<button type="button" class="bpic-remove-image" aria-label="' + BPIC_ADMIN.removeLabel + '">&times;</button>' +
      '<span class="bpic-frame-controls">' +
      '<label>' + (BPIC_ADMIN.focalXLabel || 'X') + ' <input type="number" min="0" max="100" step="1" class="bpic-frame-input" data-frame="x" name="bpic_carousel_frames[' + id + '][x]" value="50" /></label>' +
      '<label>' + (BPIC_ADMIN.focalYLabel || 'Y') + ' <input type="number" min="0" max="100" step="1" class="bpic-frame-input" data-frame="y" name="bpic_carousel_frames[' + id + '][y]" value="50" /></label>' +
      '<label>' + (BPIC_ADMIN.zoomLabel || 'Zoom') + ' <input type="number" min="100" max="300" step="5" class="bpic-frame-input" data-frame="zoom" name="bpic_carousel_frames[' + id + '][zoom]" value="100" /></label>' +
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
      });

      frame.open();
    });

    $('#bpic-clear-images').on('click', function (event) {
      event.preventDefault();
      $('#bpic-admin-gallery').empty();
      syncIds();
    });

    $('#bpic-admin-gallery').on('click', '.bpic-remove-image', function (event) {
      event.preventDefault();
      $(this).closest('.bpic-admin-thumb').remove();
      syncIds();
    });

    $('#bpic-admin-gallery').on('input change', '.bpic-frame-input', function () {
      refreshPreview($(this).closest('.bpic-admin-thumb'));
    });

    $('#bpic-admin-gallery .bpic-admin-thumb').each(function () {
      refreshPreview($(this));
    });
  });
})(jQuery);
