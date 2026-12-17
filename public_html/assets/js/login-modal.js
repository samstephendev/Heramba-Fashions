/**
 * Heramba Fashion — Login card behaviour (popup + /login.php)
 * ============================================================
 *  - Opens the login popup automatically on the first page a signed-out
 *    visitor sees in each browser visit (sessionStorage), and whenever a
 *    plain "Log In" link is clicked.
 *  - Mobile number → 4-digit PIN (returning customers) or name + email +
 *    new PIN (new numbers), via /api/phone-login.php.
 *  - "Email login" switches to the email + password form, which posts to
 *    login.php exactly as before.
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
                if (target === 'forgot' && self.panels.email) {
                    ev.preventDefault();
                    self.show('email', true);
                    self.say('Forgot your PIN? Log in with your email (use "Forgot password?" if needed), then set a new PIN in My Account.', true);
                    return;
                }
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
        if (this.title) this.title.textContent = name === 'profile' ? 'Sign up' : 'Login';
        var foot = $(this.card, '.hf-login-foot');
        if (foot) foot.hidden = (name === 'profile');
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

    LoginCard.prototype.say = function (text, ok) {
        this.msg.innerHTML = '';
        var p = document.createElement('p');
        p.className = ok ? 'hf-login-msg__ok' : 'hf-login-msg__err';
        p.textContent = text;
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
        if (res.use_email && this.panels.email) {
            this.show('email', true);
        } else if (res.restart && this.panels.phone) {
            this.show('phone', true);
        }
        this.say(res.error || 'Something went wrong. Please try again.');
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
                if (!res.use_email && !res.restart) form.elements.pin.focus();
                return;
            }
            self.finish();
        });
    };

    LoginCard.prototype.register = function () {
        var self = this;
        var form = this.panels.profile;
        var el = form.elements;
        var name = el.full_name.value.trim();
        var email = el.email.value.trim();
        if (name.length < 2) { this.say('Please enter your name.'); el.full_name.focus(); return; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { this.say('Please enter a valid email address.'); el.email.focus(); return; }
        if (!/^\d{4}$/.test(el.pin.value)) { this.say('Please choose a 4-digit PIN.'); el.pin.focus(); return; }
        if (el.pin.value !== el.pin_confirm.value) { this.say('The two PINs do not match.'); el.pin_confirm.focus(); return; }
        this.busy(form, true);
        this.post({ step: 'register', full_name: name, email: email, pin: el.pin.value, pin_confirm: el.pin_confirm.value })
            .then(function (res) {
                self.busy(form, false);
                if (!res.ok) { self.handleError(res); return; }
                self.finish();
            });
    };

    // ── Popup wrapper ────────────────────────────────────────────────────
    function setupModal(overlay) {
        var card = $(overlay, '[data-hf-login]');
        var login = new LoginCard(card);
        var lastFocus = null;
        var loginPath = '';
        try { loginPath = new URL(overlay.getAttribute('data-login-url'), window.location.href).pathname; } catch (e) { /* old browser */ }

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

        // Plain "Log In" links open the popup instead of leaving the page
        document.addEventListener('click', function (ev) {
            if (ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
            var a = ev.target.closest ? ev.target.closest('a[href]') : null;
            if (!a || card.contains(a) || !loginPath) return;
            var u;
            try { u = new URL(a.href, window.location.href); } catch (e) { return; }
            if (u.origin !== window.location.origin || u.pathname !== loginPath || u.search) return;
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
            setTimeout(function () { open(); }, 600);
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
