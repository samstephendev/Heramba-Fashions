/**
 * Heramba Fashion — Login card behaviour (popup + /login.php)
 * ============================================================
 *  - Opens the login popup automatically on the first page a signed-out
 *    visitor sees in each browser visit (sessionStorage), and whenever a
 *    plain "Log In" link is clicked.
 *  - Customers: mobile number → 4-digit PIN (returning), name + new PIN
 *    (new number) or password once + new PIN (older account without a PIN),
 *    via /api/phone-login.php. No email is asked for.
 *  - Staff (login page only): email + password form posted to login.php.
 */
(function () {
    'use strict';

    var SEEN_KEY = 'hf_login_prompted';

    function $(root, sel) { return root.querySelector(sel); }
    function $all(root, sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }

    // ── One login card ───────────────────────────────────────────────────
    function LoginCard(card) {
        this.card = card;
        this.api = card.getAttribute('data-api');
        this.csrf = card.getAttribute('data-csrf');
        this.done = card.getAttribute('data-done') || '';
        this.msg = $(card, '[data-hf-msg]');
        this.title = $(card, '[data-hf-title]');
        this.panels = {};
        var self = this;

        $all(card, '[data-panel]').forEach(function (p) { self.panels[p.getAttribute('data-panel')] = p; });

        $all(card, '[data-go]').forEach(function (el) {
            el.addEventListener('click', function (ev) {
                var target = el.getAttribute('data-go');
                if (!self.panels[target]) return; // let the link navigate
                ev.preventDefault();
                self.clearMsg();
                self.show(target, true);
            });
        });

        if (this.panels.phone) this.panels.phone.addEventListener('submit', function (ev) { ev.preventDefault(); self.checkNumber(); });
        if (this.panels.pin) {
            this.panels.pin.addEventListener('submit', function (ev) { ev.preventDefault(); self.loginPin(); });
            var pin = this.panels.pin.elements.pin;
            pin.addEventListener('input', function () {
                pin.value = pin.value.replace(/\D/g, '').slice(0, 4);
                if (pin.value.length === 4) self.loginPin();
            });
        }
        if (this.panels.claim) {
            this.panels.claim.addEventListener('submit', function (ev) { ev.preventDefault(); self.claim(); });
            ['pin', 'pin_confirm'].forEach(function (n) {
                var f = self.panels.claim.elements[n];
                f.addEventListener('input', function () { f.value = f.value.replace(/\D/g, '').slice(0, 4); });
            });
        }
        if (this.panels.profile) {
            this.panels.profile.addEventListener('submit', function (ev) { ev.preventDefault(); self.register(); });
            ['pin', 'pin_confirm'].forEach(function (n) {
                var f = self.panels.profile.elements[n];
                f.addEventListener('input', function () { f.value = f.value.replace(/\D/g, '').slice(0, 4); });
            });
        }

        var mobile = this.panels.phone && this.panels.phone.elements.mobile;
        if (mobile) {
            mobile.addEventListener('input', function () {
                var digits = mobile.value.replace(/\D/g, '');
                if (digits.length > 10 && digits.indexOf('91') === 0) digits = digits.slice(2);
                mobile.value = digits.slice(0, 10);
                mobile.removeAttribute('aria-invalid');
            });
        }
    }

    LoginCard.prototype.show = function (name, focus) {
        var self = this;
        Object.keys(this.panels).forEach(function (k) { self.panels[k].hidden = (k !== name); });
        var titles = { profile: 'Sign up', claim: 'Set your PIN', staff: 'Staff Login' };
        if (this.title) this.title.textContent = titles[name] || 'Login';
        var staffLink = $(this.card, '[data-hf-staff-link]');
        if (staffLink) staffLink.hidden = (name !== 'phone');
        if (focus) {
            var first = $(this.panels[name], 'input:not([type=hidden])');
            if (first) setTimeout(function () { first.focus(); }, 30);
        }
    };

    LoginCard.prototype.current = function () {
        var self = this;
        return Object.keys(this.panels).filter(function (k) { return !self.panels[k].hidden; })[0];
    };

    LoginCard.prototype.clearMsg = function () { this.msg.innerHTML = ''; };

    LoginCard.prototype.say = function (text, ok, link) {
        this.msg.innerHTML = '';
        var p = document.createElement('p');
        p.className = ok ? 'hf-login-msg__ok' : 'hf-login-msg__err';
        p.textContent = text;
        if (link) {
            var a = document.createElement('a');
            a.href = link.href;
            a.textContent = link.text;
            if (link.external) { a.target = '_blank'; a.rel = 'noopener'; }
            p.appendChild(document.createTextNode(' '));
            p.appendChild(a);
        }
        this.msg.appendChild(p);
    };

    LoginCard.prototype.busy = function (form, on) {
        var btn = $(form, '.hf-login-btn');
        if (!btn) return;
        if (on) { btn.dataset.label = btn.textContent; btn.textContent = 'Please wait…'; btn.disabled = true; }
        else { btn.textContent = btn.dataset.label || btn.textContent; btn.disabled = false; }
    };

    LoginCard.prototype.post = function (data) {
        var body = new FormData();
        body.append('_csrf', this.csrf);
        Object.keys(data).forEach(function (k) { body.append(k, data[k]); });
        return fetch(this.api, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        }).then(function (r) {
            return r.json().catch(function () { return { ok: false, error: 'Something went wrong. Please try again.' }; });
        }, function () {
            return { ok: false, error: 'No connection. Please check your internet and try again.' };
        });
    };

    LoginCard.prototype.handleError = function (res) {
        if (res.restart && this.panels.phone) this.show('phone', true);
        var link = null;
        if (res.staff_url) link = { href: res.staff_url, text: 'Staff login' };
        else if (res.whatsapp) {
            var forgot = $(this.card, '[data-hf-forgot]');
            if (forgot) link = { href: forgot.href, text: 'Chat on WhatsApp', external: true };
        }
        this.say(res.error || 'Something went wrong. Please try again.', false, link);
    };

    LoginCard.prototype.finish = function () {
        this.say('You are logged in. Welcome to Heramba!', true);
        try { sessionStorage.setItem(SEEN_KEY, '1'); } catch (e) { /* ignore */ }
        var done = this.done;
        setTimeout(function () {
            if (done) window.location.href = done; else window.location.reload();
        }, 500);
    };

    LoginCard.prototype.checkNumber = function () {
        var self = this;
        var form = this.panels.phone;
        var mobile = form.elements.mobile;
        var digits = mobile.value.replace(/\D/g, '');
        if (!/^[6-9]\d{9}$/.test(digits)) {
            mobile.setAttribute('aria-invalid', 'true');
            this.say('Please enter a valid 10-digit mobile number.');
            mobile.focus();
            return;
        }
        this.busy(form, true);
        this.post({ step: 'check', mobile: digits }).then(function (res) {
            self.busy(form, false);
            if (!res.ok) { self.handleError(res); return; }
            $all(self.card, '[data-hf-masked]').forEach(function (el) { el.textContent = res.masked || ('+91 ' + digits); });
            self.clearMsg();
            if (res.status === 'pin') {
                self.panels.pin.elements.pin.value = '';
                self.show('pin', true);
            } else if (res.status === 'claim') {
                self.show('claim', true);
            } else {
                self.show('profile', true);
            }
        });
    };

    LoginCard.prototype.loginPin = function () {
        var self = this;
        var form = this.panels.pin;
        var pin = form.elements.pin.value.replace(/\D/g, '');
        if (pin.length !== 4) { this.say('Please enter your 4-digit PIN.'); return; }
        if (form.dataset.sending === '1') return;
        form.dataset.sending = '1';
        this.busy(form, true);
        this.post({ step: 'login', pin: pin }).then(function (res) {
            form.dataset.sending = '';
            self.busy(form, false);
            if (!res.ok) {
                form.elements.pin.value = '';
                self.handleError(res);
                if (!res.restart) form.elements.pin.focus();
                return;
            }
            self.finish();
        });
    };

    LoginCard.prototype.checkNewPin = function (el) {
        if (!/^\d{4}$/.test(el.pin.value)) { this.say('Please choose a 4-digit PIN.'); el.pin.focus(); return false; }
        if (el.pin.value !== el.pin_confirm.value) { this.say('The two PINs do not match.'); el.pin_confirm.focus(); return false; }
        return true;
    };

    LoginCard.prototype.register = function () {
        var self = this;
        var form = this.panels.profile;
        var el = form.elements;
        var name = el.full_name.value.trim();
        if (name.length < 2) { this.say('Please enter your name.'); el.full_name.focus(); return; }
        if (!this.checkNewPin(el)) return;
        this.busy(form, true);
        this.post({ step: 'register', full_name: name, pin: el.pin.value, pin_confirm: el.pin_confirm.value })
            .then(function (res) {
                self.busy(form, false);
                if (!res.ok) { self.handleError(res); return; }
                self.finish();
            });
    };

    LoginCard.prototype.claim = function () {
        var self = this;
        var form = this.panels.claim;
        var el = form.elements;
        if (!el.password.value) { this.say('Please enter your current password.'); el.password.focus(); return; }
        if (!this.checkNewPin(el)) return;
        this.busy(form, true);
        this.post({ step: 'claim', password: el.password.value, pin: el.pin.value, pin_confirm: el.pin_confirm.value })
            .then(function (res) {
                self.busy(form, false);
                if (!res.ok) { el.password.value = ''; self.handleError(res); return; }
                self.finish();
            });
    };

    // ── Popup wrapper ────────────────────────────────────────────────────
    function setupModal(overlay) {
        var card = $(overlay, '[data-hf-login]');
        var login = new LoginCard(card);
        var lastFocus = null;
        var loginPath = '', registerPath = '';
        try {
            loginPath = new URL(overlay.getAttribute('data-login-url'), window.location.href).pathname;
            registerPath = new URL(overlay.getAttribute('data-register-url'), window.location.href).pathname;
        } catch (e) { /* old browser */ }

        function open(panel) {
            if (!overlay.hidden) return;
            lastFocus = document.activeElement;
            overlay.hidden = false;
            document.documentElement.classList.add('hf-login-lock');
            // next frame so the fade/slide transition runs
            requestAnimationFrame(function () { overlay.classList.add('is-open'); });
            login.show(panel || login.current() || card.getAttribute('data-start'), true);
            try { sessionStorage.setItem(SEEN_KEY, '1'); } catch (e) { /* ignore */ }
        }

        function close() {
            overlay.classList.remove('is-open');
            document.documentElement.classList.remove('hf-login-lock');
            setTimeout(function () { overlay.hidden = true; }, 220);
            if (lastFocus && lastFocus.focus) lastFocus.focus();
        }

        $all(overlay, '[data-hf-close]').forEach(function (b) { b.addEventListener('click', close); });
        overlay.addEventListener('mousedown', function (ev) { if (ev.target === overlay) close(); });
        document.addEventListener('keydown', function (ev) {
            if (overlay.hidden) return;
            if (ev.key === 'Escape') { close(); return; }
            if (ev.key === 'Tab') {
                // keep keyboard focus inside the popup
                var f = $all(card, 'a[href], button:not([disabled]), input:not([type=hidden]):not([disabled])')
                    .filter(function (el) { return el.offsetParent !== null; });
                if (!f.length) return;
                var first = f[0], last = f[f.length - 1];
                if (ev.shiftKey && document.activeElement === first) { ev.preventDefault(); last.focus(); }
                else if (!ev.shiftKey && document.activeElement === last) { ev.preventDefault(); first.focus(); }
            }
        });

        // Plain "Log In" / "Register" links open the popup instead of leaving the page
        document.addEventListener('click', function (ev) {
            if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
            var a = ev.target.closest ? ev.target.closest('a[href]') : null;
            if (!a || card.contains(a) || !loginPath) return;
            var u;
            try { u = new URL(a.href, window.location.href); } catch (e) { return; }
            if (u.origin !== window.location.origin || (u.pathname !== loginPath && u.pathname !== registerPath) || u.search) return;
            ev.preventDefault();
            // close the mobile menu if it is open
            var closeBtn = document.getElementById('mobile-nav-close');
            var drawer = document.getElementById('mobile-nav-drawer');
            if (closeBtn && drawer && drawer.classList.contains('is-open')) closeBtn.click();
            open();
        });

        // Ask for login once, when the visitor first arrives on the site
        var seen = false;
        try { seen = sessionStorage.getItem(SEEN_KEY) === '1'; } catch (e) { /* private mode */ }
        if (overlay.getAttribute('data-auto-open') === '1' && !seen) {
            // wait for the logo loading animation to finish first
            var autoOpen = function () { setTimeout(function () { open(); }, 600); };
            if (document.getElementById('hf-loader') && !window.HF_LOADER_DONE) {
                document.addEventListener('hf:loaded', autoOpen, { once: true });
            } else {
                autoOpen();
            }
        }

        window.HerambaLogin = { open: open, close: close };
    }

    function init() {
        $all(document, '[data-hf-login]').forEach(function (card) {
            var overlay = card.closest('.hf-login-overlay');
            if (overlay) setupModal(overlay);
            else new LoginCard(card); // inline card on /login.php
        });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
