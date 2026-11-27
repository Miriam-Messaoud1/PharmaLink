(function () {
    'use strict';
    window.addEventListener('load', function () {
        var s = document.getElementById('spinner') || document.getElementById('preloader');
        if (s) { s.classList.add('hide'); }
    });
    var toggle = document.querySelector('.nav-toggle');
    var subnav = document.getElementById('subnav');
    if (toggle && subnav) {
        toggle.addEventListener('click', function () {
            toggle.setAttribute('aria-expanded', subnav.classList.toggle('open') ? 'true' : 'false');
        });
    }
    var menu = document.getElementById('menu-toggle');
    if (menu) { menu.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); }); }
    var ov = document.querySelector('.overlay');
    if (ov) { ov.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); }); }

    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (ev) { if (!window.confirm(el.getAttribute('data-confirm'))) { ev.preventDefault(); } });
    });

    // Client-side checks on forms with data-validate (the server re-checks everything)
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            var errs = [];
            var email = form.querySelector('[name=email]');
            if (email && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email.value.trim())) { errs.push('Enter a valid email.'); }
            var name = form.querySelector('[name=full_name]');
            if (name && name.value.trim().length < 3) { errs.push('Full name needs at least 3 characters.'); }
            var pwd = form.querySelector('[name=password]');
            if (pwd && pwd.value !== '' && !(pwd.value.length >= 8 && /[A-Za-z]/.test(pwd.value) && /[0-9]/.test(pwd.value))) {
                errs.push('Password: 8+ characters with letters and digits.');
            }
            var c = form.querySelector('[name=confirm]');
            if (c && pwd && c.value !== pwd.value) { errs.push('Passwords do not match.'); }
            var box = form.querySelector('.js-errors');
            if (box) { box.innerHTML = errs.map(function (m) { return '<div>' + m + '</div>'; }).join(''); box.style.display = errs.length ? 'block' : 'none'; }
            if (errs.length) { ev.preventDefault(); }
        });
    });
})();
