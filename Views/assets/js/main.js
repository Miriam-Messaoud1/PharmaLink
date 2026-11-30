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
            var phone = form.querySelector('[name=phone]');
            if (phone && phone.value.trim() !== '' && !/^\+?[0-9 ]{8,15}$/.test(phone.value.trim())) { errs.push('Phone must contain 8 to 15 digits.'); }
            var org = form.querySelector('[name=org_name]');
            if (org && (org.value.trim().length < 2 || org.value.trim().length > 120)) { errs.push('Organization name needs 2 to 120 characters.'); }
            var lic = form.querySelector('[name=licence_number]');
            if (lic && !/^[A-Za-z0-9][A-Za-z0-9\-\/ ]{2,79}$/.test(lic.value.trim())) { errs.push('Licence number: 3 to 80 characters (letters, digits, - and /).'); }
            var city = form.querySelector('[name=city]');
            if (city && city.value.trim().length > 100) { errs.push('City is too long (100 max).'); }
            // ---- Stock B : quantity, delta, batch and dates ----
            var qty = form.querySelector('[name=quantity]');
            if (qty) {
                var min = parseInt(qty.getAttribute('min') || '0', 10), max = parseInt(qty.getAttribute('max') || '1000000', 10);
                if (!/^\d+$/.test(qty.value.trim()) || parseInt(qty.value, 10) < min || parseInt(qty.value, 10) > max) { errs.push('Quantity must be a whole number between ' + min + ' and ' + max + '.'); }
            }
            var qn = form.querySelector('[name=quantity_needed]');
            if (qn && qn.value.trim() !== '' && (!/^\d+$/.test(qn.value.trim()) || parseInt(qn.value, 10) < 1 || parseInt(qn.value, 10) > 1000000)) { errs.push('Quantity needed must be a whole number between 1 and 1000000 (or empty).'); }
            var nt = form.querySelector('[name=note]');
            if (nt && nt.value.trim().length > 500) { errs.push('The note is too long (500 characters max).'); }
            var delta = form.querySelector('[name=delta]');
            if (delta && (!/^-?\d{1,6}$/.test(delta.value.trim()) || parseInt(delta.value, 10) === 0)) { errs.push('Enter a whole number, for example 10 or -5.'); }
            var batchSel = form.querySelector('select[name=batch_id]');
            if (batchSel && batchSel.value === '') { errs.push('Choose a batch.'); }
            var orgSel = form.querySelector('select[name=organization_id]');
            if (orgSel && orgSel.value === '') { errs.push('Choose an organization.'); }
            var prodSel = form.querySelector('select[name=product_id]');
            if (prodSel && prodSel.value === '') { errs.push('Choose a product.'); }
            var bn = form.querySelector('[name=batch_number]');
            if (bn && !/^[A-Za-z0-9][A-Za-z0-9\-\/]{1,59}$/.test(bn.value.trim())) { errs.push('Batch number: 2 to 60 characters (letters, digits, - and /).'); }
            var man = form.querySelector('[name=manufacture_date]'), exp = form.querySelector('[name=expiry_date]');
            if (man && exp) {
                var today = new Date().toISOString().slice(0, 10);
                if (!man.value) { errs.push('Manufacture date is required.'); }
                else if (man.value > today) { errs.push('Manufacture date cannot be in the future.'); }
                if (!exp.value) { errs.push('Expiry date is required.'); }
                else if (man.value && exp.value <= man.value) { errs.push('Expiry date must be after the manufacture date.'); }
            }
            var c = form.querySelector('[name=confirm]');
            if (c && pwd && c.value !== pwd.value) { errs.push('Passwords do not match.'); }
            var box = form.querySelector('.js-errors');
            if (box) { box.innerHTML = errs.map(function (m) { return '<div>' + m + '</div>'; }).join(''); box.style.display = errs.length ? 'block' : 'none'; }
            if (errs.length) { ev.preventDefault(); }
        });
    });

    // Stock form (admin) : only the warehouses of the chosen organization are selectable
    document.querySelectorAll('form[data-stock]').forEach(function (form) {
        var org = form.querySelector('select[name=organization_id]');
        var wh = form.querySelector('select[name=warehouse_id]');
        if (!org || !wh) { return; }
        function filter() {
            Array.prototype.forEach.call(wh.options, function (o) {
                var match = o.getAttribute('data-org') === '' || o.getAttribute('data-org') === org.value;
                o.hidden = !match; o.disabled = !match;
            });
            if (wh.selectedOptions.length && wh.selectedOptions[0].disabled) { wh.value = ''; }
        }
        org.addEventListener('change', filter);
        filter();
    });
})();
