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
    return '<span class="bpic-admin-thumb" data-id="' + attachment.id + '">' +
      '<img src="' + src + '" alt="" />' +
      '<button type="button" class="bpic-remove-image" aria-label="' + BPIC_ADMIN.removeLabel + '">&times;</button>' +
      '</span>';
  }

  function hasThumb(id) {
    return $('#bpic-admin-gallery .bpic-admin-thumb[data-id="' + id + '"]').length > 0;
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
  });
})(jQuery);
