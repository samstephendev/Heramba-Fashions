/**
 * Heramba Fashion — Logo loader for content that loads after the page
 * ====================================================================
 * The full-screen intro is run by the inline script in includes/header.php.
 * This file puts a small version of the same logo animation on:
 *   - every product image until it has loaded (cards, product gallery),
 *     including cards added later and gallery images whose src changes;
 *   - any box passed to HFLoader.show(), e.g. the collection grid while
 *     filters fetch new products.
 */
(function () {
    'use strict';

    var LOGO = (window.SITE_URL || '').replace(/\/$/, '') + '/assets/images/brand/logo-128.webp?v=2';
    var IMG_SELECTOR = '.product-card__img, #product-main-image, .product-thumb > img, [data-hf-loader-img]';

    function makeLoader(small) {
        var el = document.createElement('span');
        el.className = 'hf-mini-loader' + (small ? ' hf-mini-loader--small' : '');
        el.setAttribute('aria-hidden', 'true');
        el.innerHTML =
            '<span class="hf-mini-loader__ring"></span>' +
            '<img class="hf-mini-loader__logo" src="' + LOGO + '" alt="" width="64" height="64">';
        return el;
    }

    // ── Boxes (e.g. a product grid that is refreshing) ──────────────────
    function show(box) {
        if (!box) return;
        box.classList.add('hf-box-loading');
        if (!box.querySelector(':scope > .hf-mini-loader')) {
            var l = makeLoader(false);
            l.classList.add('hf-mini-loader--box');
            box.appendChild(l);
        }
    }

    function hide(box) {
        if (!box) return;
        box.classList.remove('hf-box-loading');
        var l = box.querySelector(':scope > .hf-mini-loader');
        if (l) l.remove();
    }

    // ── Images ──────────────────────────────────────────────────────────
    function holderOf(img) {
        return img.closest('.product-card__image-box, .product-gallery__main, .product-thumb') || img.parentElement;
    }

    function done(img) {
        var holder = holderOf(img);
        if (!holder) return;
        holder.classList.remove('hf-img-loading');
        var l = holder.querySelector(':scope > .hf-mini-loader');
        if (l) l.remove();
    }

    function track(img) {
        if (img.complete && img.naturalWidth > 0) { done(img); return; }
        var holder = holderOf(img);
        if (!holder) return;
        if (getComputedStyle(holder).position === 'static') holder.style.position = 'relative';
        holder.classList.add('hf-img-loading');
        if (!holder.querySelector(':scope > .hf-mini-loader')) {
            holder.appendChild(makeLoader(holder.classList.contains('product-thumb')));
        }
        if (!img.hfLoaderBound) {
            img.hfLoaderBound = true;
            img.addEventListener('load', function () { done(img); });
            img.addEventListener('error', function () { done(img); });
        }
        if (img.complete) done(img); // finished between the check and the listener
    }

    function scan(root) {
        if (!root || !root.querySelectorAll) return;
        if (root.matches && root.matches(IMG_SELECTOR)) track(root);
        root.querySelectorAll(IMG_SELECTOR).forEach(track);
    }

    function init() {
        scan(document);
        // product cards injected later (filters, search) and gallery src swaps
        new MutationObserver(function (list) {
            list.forEach(function (m) {
                if (m.type === 'attributes') {
                    if (m.target.matches && m.target.matches(IMG_SELECTOR)) track(m.target);
                } else {
                    m.addedNodes.forEach(function (n) { if (n.nodeType === 1) scan(n); });
                }
            });
        }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['src'] });
    }

    window.HFLoader = { show: show, hide: hide, track: track };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
