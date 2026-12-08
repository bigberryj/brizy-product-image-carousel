(function () {
  'use strict';

  var data = window.BPIC_DATA || { settings: {}, products: {} };
  var settings = data.settings || {};
  var products = data.products || {};
  var byUrl = {};

  Object.keys(products).forEach(function (id) {
    var entry = products[id];
    if (entry && entry.url) {
      byUrl[normalizeUrl(entry.url)] = entry;
    }
  });

  function log() {
    if (settings.debug && window.console) {
      console.log.apply(console, ['[BPIC]'].concat(Array.prototype.slice.call(arguments)));
    }
  }

  function normalizeUrl(url) {
    try {
      var parsed = new URL(url, window.location.href);
      return parsed.origin + parsed.pathname.replace(/\/$/, '');
    } catch (e) {
      return String(url || '').replace(/\/$/, '');
    }
  }

  function uniqElements(elements) {
    var seen = [];
    var result = [];
    elements.forEach(function (element) {
      if (element && seen.indexOf(element) === -1) {
        seen.push(element);
        result.push(element);
      }
    });
    return result;
  }

  function safeQueryAll(selector) {
    try {
      return Array.prototype.slice.call(document.querySelectorAll(selector));
    } catch (e) {
      log('Invalid selector', selector, e);
      return [];
    }
  }

  function isProductHref(href) {
    if (!href) {
      return false;
    }
    var normalized = normalizeUrl(href);
    return !!byUrl[normalized] || /\/product\//i.test(normalized);
  }

  // Navigation can contain many product-linked images without being a grid.
  // Exclude it before repeated-card detection, including the mobile drawer.
  var nonCardSelector = 'header, nav, [role="navigation"], #offcanvas, .ct-header, .ct-panel, .menu-item, .pmt-menu-thumb';

  function isNavigationSurface(element) {
    return !!(element && element.closest && element.closest(nonCardSelector));
  }

  function productLinksIn(element) {
    if (!element || !element.querySelectorAll) {
      return [];
    }
    return Array.prototype.slice.call(element.querySelectorAll(settings.linkSelector || 'a[href]')).filter(function (link) {
      return !isNavigationSurface(link) && isProductHref(link.getAttribute('href') || '') && !!link.querySelector(settings.imageSelector || 'img');
    });
  }

  function distinctProductHrefCount(links) {
    var urls = [];
    links.forEach(function (link) {
      var normalized = normalizeUrl(link.getAttribute('href') || '');
      if (normalized && urls.indexOf(normalized) === -1) {
        urls.push(normalized);
      }
    });
    return urls.length;
  }

  function hasRepeatedProductCardContext(element) {
    var node = element;
    var depth = 0;
    while (node && node !== document.body && depth < 7) {
      if (distinctProductHrefCount(productLinksIn(node)) >= 2) {
        return true;
      }
      node = node.parentElement;
      depth += 1;
    }
    return false;
  }

  function findRepeatedProductCard(link) {
    var node = link.parentElement;
    var candidate = null;
    var depth = 0;

    while (node && node !== document.body && depth < 7) {
      var links = productLinksIn(node);
      if (distinctProductHrefCount(links) >= 2) {
        return candidate;
      }
      if (links.length === 1 && node.querySelector(settings.imageSelector || 'img')) {
        candidate = node;
      }
      node = node.parentElement;
      depth += 1;
    }

    return null;
  }

  function isProductGridContext(element) {
    if (!element || !element.closest || isNavigationSurface(element)) {
      return false;
    }
    return !!element.closest('ul.products, .products, .woocommerce ul.products, .brz-woo-products, .brz-woo-products__grid, [class*="brz-woo-products"], [class*="brz-woo"]') || hasRepeatedProductCardContext(element);
  }

  function isLikelyProductCard(card) {
    if (!card || !card.matches || isNavigationSurface(card) || card.querySelector(nonCardSelector)) {
      return false;
    }
    if (card.matches('a, img, picture, source')) {
      return false;
    }
    if (card.matches('li.product, .product, .brz-woo-product, .brz-woo-products__product, .brz-woo-products__item')) {
      return true;
    }
    if (!isProductGridContext(card)) {
      return false;
    }
    return card.matches('li, article, div, [class*="product"]');
  }

  function findCards() {
    var selectors = [
      settings.cardSelector || '',
      '.brz-woo-product, .brz-woo-products .product, .brz-woo-products__product, .brz-woo-products__item',
      '[class*="brz-woo"] li, [class*="brz-woo"] [class*="product"]',
      'ul.products li.product, .products .product, li.product'
    ].filter(Boolean);

    var cards = [];
    selectors.forEach(function (selector) {
      cards = cards.concat(safeQueryAll(selector).filter(isLikelyProductCard));
    });

    safeQueryAll(settings.linkSelector || 'a[href]').forEach(function (link) {
      var href = link.getAttribute('href') || '';
      if (!isProductHref(href)) {
        return;
      }
      if (!isProductGridContext(link)) {
        return;
      }
      var card = link.closest('li.product, .product, .brz-woo-product, .brz-woo-products__product, .brz-woo-products__item, [class*="brz-woo"] [class*="product"], ul.products li, .products li, .products article, .products div');
      if (!card) {
        card = findRepeatedProductCard(link);
      }
      if (card) {
        cards.push(card);
      }
    });

    return uniqElements(cards).filter(isLikelyProductCard);
  }

  function findProductForCard(card) {
    var links = card.querySelectorAll(settings.linkSelector || 'a[href]');
    for (var i = 0; i < links.length; i += 1) {
      var href = links[i].getAttribute('href');
      var product = byUrl[normalizeUrl(href)];
      if (product) {
        return product;
      }
    }
    return null;
  }

  function firstProductUrlForCard(card) {
    var links = card.querySelectorAll(settings.linkSelector || 'a[href]');
    for (var i = 0; i < links.length; i += 1) {
      var href = links[i].getAttribute('href');
      if (href) {
        return href;
      }
    }
    return '';
  }

  function setImage(img, src, alt) {
    if (!src) {
      return;
    }
    img.removeAttribute('srcset');
    img.removeAttribute('sizes');
    img.removeAttribute('loading');
    if (img.parentNode && String(img.parentNode.nodeName).toLowerCase() === 'picture') {
      Array.prototype.slice.call(img.parentNode.querySelectorAll('source')).forEach(function (source) {
        source.removeAttribute('srcset');
        source.removeAttribute('sizes');
      });
    }
    if (typeof alt === 'string' && alt.length > 0) {
      img.setAttribute('alt', alt);
    }
    img.src = src;
  }

  function clampNumber(value, min, max, fallback) {
    value = parseInt(value, 10);
    if (isNaN(value) || value < min || value > max) {
      return fallback;
    }
    return value;
  }

  function applyFrame(img, image) {
    var x = clampNumber(image.x, 0, 100, 50);
    var y = clampNumber(image.y, 0, 100, 50);
    var zoom = clampNumber(image.zoom, 100, 300, 100);
    img.style.objectFit = 'cover';
    img.style.objectPosition = x + '% ' + y + '%';
    img.style.transform = 'scale(' + (zoom / 100) + ')';
    img.style.transformOrigin = x + '% ' + y + '%';
  }

  function findImageFrame(img) {
    if (img.parentNode && String(img.parentNode.nodeName).toLowerCase() === 'picture') {
      return img.parentNode.parentElement || img.parentNode;
    }
    return img.parentElement || null;
  }

  function makeCrossfadeImage(img) {
    var overlay = document.createElement('img');
    overlay.className = 'bpic-crossfade-image';
    overlay.setAttribute('aria-hidden', 'true');
    overlay.alt = '';
    overlay.decoding = 'async';
    overlay.loading = 'eager';
    if (img.className) {
      overlay.className += ' ' + img.className;
    }
    return overlay;
  }

  function getCarouselSrc(image) {
    return image.full || image.src || '';
  }

  function snapshotOriginalImage(img) {
    var sources = [];
    var computed = window.getComputedStyle ? window.getComputedStyle(img) : null;
    if (img.parentNode && String(img.parentNode.nodeName).toLowerCase() === 'picture') {
      Array.prototype.slice.call(img.parentNode.querySelectorAll('source')).forEach(function (source) {
        sources.push({
          element: source,
          srcset: source.getAttribute('srcset'),
          sizes: source.getAttribute('sizes')
        });
      });
    }

    return {
      src: img.getAttribute('src'),
      currentSrc: img.currentSrc || img.src,
      srcset: img.getAttribute('srcset'),
      sizes: img.getAttribute('sizes'),
      loading: img.getAttribute('loading'),
      alt: img.getAttribute('alt') || '',
      inlineObjectFit: img.style.objectFit,
      inlineObjectPosition: img.style.objectPosition,
      inlineTransform: img.style.transform,
      inlineTransformOrigin: img.style.transformOrigin,
      computedObjectFit: computed ? computed.objectFit : '',
      computedObjectPosition: computed ? computed.objectPosition : '',
      computedTransform: computed ? computed.transform : '',
      computedTransformOrigin: computed ? computed.transformOrigin : '',
      sources: sources
    };
  }

  function restoreAttr(element, name, value) {
    if (value === null || typeof value === 'undefined') {
      element.removeAttribute(name);
      return;
    }
    element.setAttribute(name, value);
  }

  function restoreImage(img, original) {
    if (!original) {
      return;
    }

    original.sources.forEach(function (source) {
      restoreAttr(source.element, 'srcset', source.srcset);
      restoreAttr(source.element, 'sizes', source.sizes);
    });

    restoreAttr(img, 'srcset', original.srcset);
    restoreAttr(img, 'sizes', original.sizes);
    restoreAttr(img, 'loading', original.loading);
    restoreAttr(img, 'alt', original.alt);
    img.style.objectFit = original.inlineObjectFit;
    img.style.objectPosition = original.inlineObjectPosition;
    img.style.transform = original.inlineTransform;
    img.style.transformOrigin = original.inlineTransformOrigin;

    if (original.src) {
      img.setAttribute('src', original.src);
      img.src = original.currentSrc || original.src;
    }
  }

  function decorate(card, product) {
    if (isNavigationSurface(card) || card.querySelector(nonCardSelector) || card.dataset.bpicReady === '1') {
      return;
    }

    var img = card.querySelector(settings.imageSelector || 'img');
    if (!img || !product.images || product.images.length === 0) {
      return;
    }

    card.dataset.bpicReady = '1';
    card.classList.add('bpic-card', 'bpic-animation-' + (settings.animation || 'fade'));
    var frame = findImageFrame(img);
    if (frame) {
      frame.classList.add('bpic-image-frame');
    }
    var crossfadeImage = settings.animation === 'fade' ? makeCrossfadeImage(img) : null;
    if (frame && crossfadeImage) {
      frame.appendChild(crossfadeImage);
    }

    var originalImage = snapshotOriginalImage(img);
    var defaultAlt = originalImage.alt;
    var index = -1;
    var timer = null;
    var active = false;
    var transitionSeq = 0;

    var prev = document.createElement('button');
    prev.type = 'button';
    prev.className = 'bpic-arrow bpic-arrow-prev';
    prev.setAttribute('aria-label', 'Previous product image');
    prev.innerHTML = '&#8249;';

    var next = document.createElement('button');
    next.type = 'button';
    next.className = 'bpic-arrow bpic-arrow-next';
    next.setAttribute('aria-label', 'Next product image');
    next.innerHTML = '&#8250;';

    card.appendChild(prev);
    card.appendChild(next);

    if (settings.preload) {
      product.images.forEach(function (image) {
        var preload = new Image();
        preload.src = getCarouselSrc(image);
      });
    }

    function show(newIndex) {
      if (!product.images.length) {
        return;
      }
      if (settings.loop === false) {
        newIndex = Math.max(0, Math.min(product.images.length - 1, newIndex));
      } else {
        newIndex = (newIndex + product.images.length) % product.images.length;
      }
      index = newIndex;
      var image = product.images[index];

      if (settings.animation === 'fade' && crossfadeImage) {
        transitionSeq += 1;
        var showSeq = transitionSeq;
        applyFrame(crossfadeImage, image);
        setImage(crossfadeImage, getCarouselSrc(image), image.alt || defaultAlt);
        crossfadeImage.classList.remove('bpic-crossfade-visible');
        crossfadeImage.offsetHeight;
        crossfadeImage.classList.add('bpic-crossfade-visible');
        window.setTimeout(function () {
          if (showSeq !== transitionSeq) {
            return;
          }
          applyFrame(img, image);
          setImage(img, getCarouselSrc(image), image.alt || defaultAlt);
          crossfadeImage.classList.remove('bpic-crossfade-visible');
        }, Math.max(0, Math.min(2000, parseInt(settings.transitionMs, 10) || 0)));
        return;
      }

      img.classList.add('bpic-switching');
      window.setTimeout(function () {
        applyFrame(img, image);
        setImage(img, getCarouselSrc(image), image.alt || defaultAlt);
        window.setTimeout(function () {
          img.classList.remove('bpic-switching');
        }, 20);
      }, settings.animation === 'none' ? 0 : Math.max(0, Math.min(2000, parseInt(settings.transitionMs, 10) || 0)) / 2);
    }

    function schedule() {
      clearInterval(timer);
      timer = window.setInterval(function () {
        if (!active) {
          return;
        }
        show(index + 1);
      }, Math.max(600, parseInt(settings.intervalMs, 10) || 1800));
    }

    function start() {
      if (active) {
        return;
      }
      active = true;
      card.classList.add('bpic-active');
      show(index < 0 ? 0 : index + 1);
      schedule();
    }

    function stop() {
      active = false;
      clearInterval(timer);
      timer = null;
      card.classList.remove('bpic-active');
      index = -1;
      if (settings.animation === 'fade' && crossfadeImage) {
        transitionSeq += 1;
        var stopSeq = transitionSeq;
        crossfadeImage.style.objectFit = originalImage.inlineObjectFit || originalImage.computedObjectFit || '';
        crossfadeImage.style.objectPosition = originalImage.inlineObjectPosition || originalImage.computedObjectPosition || '';
        crossfadeImage.style.transform = originalImage.inlineTransform || ('none' === originalImage.computedTransform ? '' : originalImage.computedTransform);
        crossfadeImage.style.transformOrigin = originalImage.inlineTransformOrigin || originalImage.computedTransformOrigin || '';
        setImage(crossfadeImage, originalImage.currentSrc || originalImage.src, defaultAlt);
        crossfadeImage.classList.remove('bpic-crossfade-visible');
        crossfadeImage.offsetHeight;
        crossfadeImage.classList.add('bpic-crossfade-visible');
        window.setTimeout(function () {
          if (stopSeq !== transitionSeq) {
            return;
          }
          restoreImage(img, originalImage);
          crossfadeImage.classList.remove('bpic-crossfade-visible');
        }, Math.max(0, Math.min(2000, parseInt(settings.transitionMs, 10) || 0)));
        return;
      }

      img.classList.add('bpic-switching');
      window.setTimeout(function () {
        restoreImage(img, originalImage);
        window.setTimeout(function () {
          img.classList.remove('bpic-switching');
        }, 20);
      }, settings.animation === 'none' ? 0 : Math.max(0, Math.min(2000, parseInt(settings.transitionMs, 10) || 0)) / 2);
    }

    card.addEventListener('mouseenter', start);
    card.addEventListener('mouseleave', stop);
    img.addEventListener('focus', start);
    card.addEventListener('focusout', function (event) {
      if (!card.contains(event.relatedTarget)) {
        stop();
      }
    });

    prev.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      active = true;
      card.classList.add('bpic-active');
      show(index - 1);
      schedule();
    });

    next.addEventListener('click', function (event) {
      event.preventDefault();
      event.stopPropagation();
      active = true;
      card.classList.add('bpic-active');
      show(index + 1);
      schedule();
    });

    if (card.matches && card.matches(':hover')) {
      start();
    }
  }

  function init() {
    var cards = findCards();

    var unresolved = [];

    cards.forEach(function (card) {
      var product = findProductForCard(card);
      if (product) {
        decorate(card, product);
        return;
      }

      var href = firstProductUrlForCard(card);
      if (href) {
        unresolved.push(href);
      }
    });

    if (unresolved.length && data.ajax && data.ajax.url && window.fetch) {
      var body = new URLSearchParams();
      body.append('action', data.ajax.action || 'bpic_resolve_products');
      body.append('nonce', data.ajax.nonce || '');
      Array.from(new Set(unresolved)).slice(0, 60).forEach(function (href) {
        body.append('urls[]', href);
      });

      window.fetch(data.ajax.url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: body.toString()
      })
        .then(function (response) { return response.ok ? response.json() : null; })
        .then(function (payload) {
          var resolved = payload && payload.success && payload.data ? payload.data.products || {} : {};
          Object.keys(resolved).forEach(function (id) {
            products[id] = resolved[id];
            if (resolved[id].url) {
              byUrl[normalizeUrl(resolved[id].url)] = resolved[id];
            }
          });

          findCards().forEach(function (card) {
            var product = findProductForCard(card);
            if (product) {
              decorate(card, product);
            }
          });

          log('AJAX resolved products:', Object.keys(resolved).length);
        })
        .catch(function (error) {
          log('AJAX fallback failed', error);
        });
    }

    log('Scanned cards:', cards.length, 'Decorated:', document.querySelectorAll('.bpic-card').length, 'Unresolved URLs:', unresolved.length);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
