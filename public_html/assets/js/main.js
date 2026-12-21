/**
 * Heramba Fashion — Main Vanilla JavaScript
 * ===========================================
 * Handles search modal, size guide, wishlist toggles, cart updates,
 * mobile drawer, product gallery, and delivery checkers.
 */

'use strict';

(function () {
    const baseUrl = (window.SITE_URL || '').replace(/\/$/, '');

    /* ── Helper: Global Toast Notification ─────────────────────────────── */
    window.showToast = function (message, icon) {
        icon = icon || '✨';
        const toast = document.getElementById('global-toast');
        if (!toast) return;

        toast.querySelector('.toast-icon').textContent = icon;
        toast.querySelector('.toast-msg').textContent = message;
        toast.classList.add('is-visible');

        clearTimeout(toast._timeout);
        toast._timeout = setTimeout(() => {
            toast.classList.remove('is-visible');
        }, 3200);
    };

    /* ── 1. Mobile Nav Drawer & Accordions ─────────────────────────────── */
    const mobileToggle  = document.getElementById('mobile-menu-toggle');
    const mobileDrawer  = document.getElementById('mobile-nav-drawer');
    const mobileOverlay = document.getElementById('mobile-nav-overlay');
    const mobileClose   = document.getElementById('mobile-nav-close');

    function openMobileDrawer() {
        if (!mobileDrawer) return;
        mobileDrawer.classList.add('is-open');
        if (mobileOverlay) mobileOverlay.classList.add('is-open');
        mobileDrawer.setAttribute('aria-hidden', 'false');
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileDrawer() {
        if (!mobileDrawer) return;
        mobileDrawer.classList.remove('is-open');
        if (mobileOverlay) mobileOverlay.classList.remove('is-open');
        mobileDrawer.setAttribute('aria-hidden', 'true');
        if (mobileToggle) mobileToggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    if (mobileToggle) {
        mobileToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            if (mobileDrawer && mobileDrawer.classList.contains('is-open')) {
                closeMobileDrawer();
            } else {
                openMobileDrawer();
            }
        });
    }

    if (mobileClose) {
        mobileClose.addEventListener('click', closeMobileDrawer);
    }

    if (mobileOverlay) {
        mobileOverlay.addEventListener('click', closeMobileDrawer);
    }

    // Expandable accordion submenus in mobile drawer
    document.querySelectorAll('.mobile-nav-section__toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const section = btn.closest('.mobile-nav-section');
            if (!section) return;
            const isOpen = section.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', String(isOpen));
        });
    });

    /* ── 2. Search Modal ────────────────────────────────────────────────── */
    const searchModal   = document.getElementById('search-modal');
    const openSearchBtn = document.getElementById('open-search-modal');
    const closeSearchBtn= document.getElementById('close-search-modal');
    const searchInput   = document.getElementById('search-live-input');
    const searchResults = document.getElementById('search-results-container');

    if (openSearchBtn && searchModal) {
        openSearchBtn.addEventListener('click', () => {
            searchModal.classList.add('is-open');
            if (searchInput) {
                setTimeout(() => searchInput.focus(), 50);
            }
        });
    }

    if (closeSearchBtn && searchModal) {
        closeSearchBtn.addEventListener('click', () => {
            searchModal.classList.remove('is-open');
        });
    }

    if (searchModal) {
        searchModal.addEventListener('click', (e) => {
            if (e.target === searchModal) {
                searchModal.classList.remove('is-open');
            }
        });
    }

    // Debounced Live Search
    if (searchInput && searchResults) {
        let debounceTimer = null;
        // Escape text before putting it into innerHTML (product names, the typed query).
        const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[ch]));

        searchInput.addEventListener('input', () => {
            clearTimeout(debounceTimer);
            const query = searchInput.value.trim();
            if (query.length < 2) return;

            debounceTimer = setTimeout(() => {
                if (window.HFLoader) {
                    // logo loader while the matching products load
                    searchResults.innerHTML = '';
                    window.HFLoader.show(searchResults);
                }
                fetch(`${baseUrl}/api/search.php?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (window.HFLoader) window.HFLoader.hide(searchResults);
                        if (!data.items || data.items.length === 0) {
                            searchResults.innerHTML = `<p style="padding:1rem 0; color:var(--color-dark-muted); font-size:0.9rem;">No products found for "${escapeHtml(query)}". Try searching for frocks, kurti or dungarees.</p>`;
                            return;
                        }

                        let html = '<div style="display:flex; flex-direction:column; gap:0.75rem; padding-top:0.75rem;">';
                        data.items.slice(0, 5).forEach(item => {
                            const imgSrc = item.primary_image ? (item.primary_image.startsWith('http') || item.primary_image.startsWith('/') ? item.primary_image : `${baseUrl}/${item.primary_image.replace(/^\//, '')}`) : `${baseUrl}/assets/images/placeholder.svg`;
                            html += `
                                <a href="${baseUrl}/product.php?slug=${encodeURIComponent(item.slug)}" style="display:flex; align-items:center; gap:0.75rem; padding:0.5rem; border-radius:8px; background:var(--color-blush-card); text-decoration:none;">
                                    <img src="${escapeHtml(imgSrc)}" style="width:44px; height:44px; object-fit:cover; border-radius:6px;" alt="${escapeHtml(item.name)}">
                                    <div style="flex:1;">
                                        <div style="font-weight:600; font-size:0.9rem; color:var(--color-maroon);">${escapeHtml(item.name)}</div>
                                        <div style="font-size:0.8rem; color:var(--color-dark-muted);">₹${Number(item.base_price).toLocaleString('en-IN')} &bull; ${escapeHtml(item.category_name || '')}</div>
                                    </div>
                                    <span style="font-size:0.8rem; font-weight:600; color:var(--color-gold-dark);">View &rarr;</span>
                                </a>
                            `;
                        });
                        html += `</div>
                        <div style="text-align:center; padding-top:1rem;">
                            <a href="${baseUrl}/search.php?q=${encodeURIComponent(query)}" style="font-size:0.85rem; font-weight:600; color:var(--color-maroon); text-decoration:underline;">View all results &rarr;</a>
                        </div>`;
                        searchResults.innerHTML = html;
                    })
                    .catch(() => { if (window.HFLoader) window.HFLoader.hide(searchResults); });
            }, 250);
        });
    }

    /* ── 3. Size Guide Modal ────────────────────────────────────────────── */
    const sizeGuideModal = document.getElementById('size-guide-modal');
    const closeSizeGuide = document.getElementById('close-size-guide-modal');

    document.querySelectorAll('.size-guide-modal-link').forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            if (sizeGuideModal) sizeGuideModal.classList.add('is-open');
        });
    });

    if (closeSizeGuide && sizeGuideModal) {
        closeSizeGuide.addEventListener('click', () => {
            sizeGuideModal.classList.remove('is-open');
        });
    }

    if (sizeGuideModal) {
        sizeGuideModal.addEventListener('click', (e) => {
            if (e.target === sizeGuideModal) {
                sizeGuideModal.classList.remove('is-open');
            }
        });
    }

    // Global Escape Key to close modals
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (mobileDrawer && mobileDrawer.classList.contains('is-open')) closeMobileDrawer();
            if (searchModal) searchModal.classList.remove('is-open');
            if (sizeGuideModal) sizeGuideModal.classList.remove('is-open');
            const filterDrawer = document.getElementById('filter-sidebar');
            if (filterDrawer) filterDrawer.classList.remove('is-open');
        }
    });

    /* ── 4. Wishlist Toggle ─────────────────────────────────────────────── */
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-wishlist-id]');
        if (!btn) return;

        e.preventDefault();
        const pId = btn.getAttribute('data-wishlist-id');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        const formData = new FormData();
        formData.append('product_id', pId);
        formData.append('_csrf', csrf);

        fetch(`${baseUrl}/api/wishlist.php`, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (data.ok) {
                const isActive = data.action === 'added';
                btn.classList.toggle('is-active', isActive);
                const svg = btn.querySelector('svg');
                if (svg) svg.setAttribute('fill', isActive ? 'currentColor' : 'none');

                const badge = document.getElementById('wishlist-badge');
                if (badge && typeof data.count !== 'undefined') {
                    badge.textContent = data.count;
                    badge.style.display = data.count > 0 ? '' : 'none';
                }

                showToast(isActive ? 'Added to your wishlist!' : 'Removed from wishlist', '❤️');
            }
        })
        .catch(() => {
            showToast('Please log in to manage your wishlist', 'ℹ️');
        });
    });

    /* ── 5. Newsletter Subscription ─────────────────────────────────────── */
    const newsletterForm = document.getElementById('newsletter-subscribe-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const formData = new FormData(newsletterForm);

            fetch(`${baseUrl}/api/subscribe.php`, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.ok) {
                    showToast(data.message || 'Thank you for subscribing!', '💌');
                    newsletterForm.reset();
                } else {
                    showToast(data.error || 'Subscription failed', '⚠️');
                }
            })
            .catch(() => {
                showToast('Unable to subscribe right now', '⚠️');
            });
        });
    }

    /* ── 6. Pincode Delivery Availability Checker ────────────────────────── */
    const pincodeBtn   = document.getElementById('check-pincode-btn');
    const pincodeInput = document.getElementById('pincode-input');
    const pincodeRes   = document.getElementById('pincode-result');

    if (pincodeBtn && pincodeInput && pincodeRes) {
        pincodeBtn.addEventListener('click', () => {
            const pin = pincodeInput.value.trim();
            if (/^\d{6}$/.test(pin)) {
                pincodeRes.innerHTML = `
                    <span style="color:var(--color-success); font-weight:600;">✓ Delivery Available!</span><br>
                    Estimated delivery in <strong>3-5 Working Days</strong> via Express Courier.<br>
                    <span style="font-size:11.5px; color:var(--color-dark-muted);">All orders are ready to ship within 0-3 days.</span>
                `;
            } else if (/^uae|dubai/i.test(pin) || pin.length === 5) {
                pincodeRes.innerHTML = `
                    <span style="color:var(--color-maroon); font-weight:600;">🌍 UAE / Dubai International Dispatch</span><br>
                    Dispatches directly to UAE within 5-7 business days.<br>
                    <a href="https://wa.me/919876543210?text=Inquiry%20for%20UAE%20Shipping" style="color:#1EAA52; font-weight:600; text-decoration:underline;">Confirm on WhatsApp &rarr;</a>
                `;
            } else {
                pincodeRes.innerHTML = `<span style="color:var(--color-danger);">Please enter a valid 6-digit Indian PIN code.</span>`;
            }
        });
    }

    /* ── 7. Product Detail Page Image Swap & Options ─────────────────────── */
    const mainImg = document.getElementById('product-main-image');
    document.querySelectorAll('.product-thumb').forEach(thumb => {
        thumb.addEventListener('click', () => {
            document.querySelectorAll('.product-thumb').forEach(t => t.classList.remove('is-active'));
            thumb.classList.add('is-active');

            const newSrc = thumb.getAttribute('data-img-src');
            if (mainImg && newSrc) {
                mainImg.style.opacity = '0.4';
                setTimeout(() => {
                    mainImg.src = newSrc;
                    mainImg.style.opacity = '1';
                }, 120);
            }
        });
    });

    // Tab Switching (Desktop)
    document.querySelectorAll('.product-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-tab-target');
            document.querySelectorAll('.product-tab-btn').forEach(b => b.classList.remove('is-active'));
            document.querySelectorAll('.product-tab-pane').forEach(p => p.classList.remove('is-active'));

            btn.classList.add('is-active');
            const targetPane = document.getElementById(targetId);
            if (targetPane) targetPane.classList.add('is-active');
        });
    });

    // Mobile Product Tab Accordion Toggle
    document.querySelectorAll('.product-accordion-header').forEach(hdr => {
        hdr.addEventListener('click', () => {
            const targetId = hdr.getAttribute('data-accordion-target');
            const targetPane = document.getElementById(targetId);
            const isOpen = hdr.classList.toggle('is-active');
            if (targetPane) {
                targetPane.classList.toggle('is-active', isOpen);
            }
        });
    });

    // Quantity Stepper
    const qtyInput = document.getElementById('product-quantity-input');
    const qtyMinus = document.getElementById('qty-minus');
    const qtyPlus  = document.getElementById('qty-plus');

    if (qtyInput && qtyMinus && qtyPlus) {
        qtyMinus.addEventListener('click', () => {
            let val = parseInt(qtyInput.value, 10) || 1;
            if (val > 1) qtyInput.value = val - 1;
        });

        qtyPlus.addEventListener('click', () => {
            let val = parseInt(qtyInput.value, 10) || 1;
            const max = parseInt(qtyInput.getAttribute('max') || '10', 10);
            if (val < max) qtyInput.value = val + 1;
        });
    }

    // Size Chip Selection
    const stockLabel = document.getElementById('stock-availability-label');
    const stockLabelDefault = stockLabel ? stockLabel.textContent.trim() : '';

    function selectSizeChip(chip) {
        document.querySelectorAll('.size-chip-btn').forEach(c => c.classList.remove('is-selected'));
        const variantIdInput = document.getElementById('selected-variant-id');
        if (!chip) {
            if (variantIdInput) variantIdInput.value = '';
            if (stockLabel) {
                stockLabel.textContent = 'Out of stock in this colour';
                stockLabel.style.color = 'var(--color-danger)';
            }
            return;
        }
        chip.classList.add('is-selected');
        if (variantIdInput) variantIdInput.value = chip.getAttribute('data-variant-id');
        if (stockLabel) {
            const left = parseInt(chip.getAttribute('data-stock-qty') || '0', 10);
            stockLabel.textContent = (left > 0 && left <= 3) ? `Only ${left} left in this size` : stockLabelDefault;
            stockLabel.style.color = (left > 0 && left <= 3) ? 'var(--color-maroon)' : '';
        }
    }

    document.querySelectorAll('.size-chip-btn').forEach(chip => {
        chip.addEventListener('click', () => {
            if (chip.disabled) return;
            selectSizeChip(chip);
        });
    });

    // Colour Swatch Selection: show that colour's sizes and switch to its photo
    document.querySelectorAll('.color-swatch-btn').forEach(swatch => {
        swatch.addEventListener('click', () => {
            document.querySelectorAll('.color-swatch-btn').forEach(s => {
                s.classList.remove('is-selected');
                s.setAttribute('aria-pressed', 'false');
            });
            swatch.classList.add('is-selected');
            swatch.setAttribute('aria-pressed', 'true');
            const colorName = swatch.getAttribute('data-color-name');
            const colorLabel = document.getElementById('selected-color-label');
            if (colorLabel) colorLabel.textContent = colorName;

            // Keep the same size if this colour has it in stock
            const current = document.querySelector('.size-chip-btn.is-selected');
            const currentSize = current ? current.textContent.trim() : '';
            let keep = null;
            let firstInStock = null;
            document.querySelectorAll('.size-chip-btn').forEach(chip => {
                const chipColor = chip.getAttribute('data-color') || '';
                const show = chipColor === '' || chipColor === colorName;
                chip.hidden = !show;
                if (show && !chip.disabled) {
                    if (!firstInStock) firstInStock = chip;
                    if (chip.textContent.trim() === currentSize) keep = chip;
                }
            });
            selectSizeChip(keep || firstInStock);

            const thumb = Array.from(document.querySelectorAll('.product-thumb'))
                .find(t => t.getAttribute('data-color') === colorName);
            if (thumb) thumb.click();
        });
    });

    /* ── 8. Mobile Footer Accordions ─────────────────────────────────────── */
    document.querySelectorAll('.site-footer__heading').forEach(heading => {
        heading.addEventListener('click', () => {
            if (window.innerWidth >= 768) return; // Only accordion on phones
            const links = heading.nextElementSibling;
            if (links && links.classList.contains('site-footer__links')) {
                const isOpen = links.classList.toggle('is-open');
                heading.classList.toggle('is-open', isOpen);
            }
        });
    });

    /* ── 9. Sticky Bottom Bar CTA Scroll Observer (Product Page) ─────────── */
    const mainCtas = document.querySelector('.product-ctas');
    const stickyBottomBar = document.querySelector('.mobile-sticky-bar');
    if (mainCtas && stickyBottomBar && 'IntersectionObserver' in window) {
        const ctaObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                // If main CTA is visible, hide sticky bar; if scrolled past, show it
                stickyBottomBar.classList.toggle('is-hidden', entry.isIntersecting);
            });
        }, { threshold: 0.1 });
        ctaObserver.observe(mainCtas);
    }

})();
