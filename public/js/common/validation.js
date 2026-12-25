window.JU = window.JU || {};

window.JU.validation = (function () {
    function setInlineError(el, msg) {
        if (!el) return;
        const container = el.closest('.ju-icon-input, .ju-suffix-input') || el;
        container.classList.remove('ju-input-valid');
        container.classList.add('ju-input-invalid');
        const parent = container.parentElement;
        if (!parent) return;
        let err = parent.querySelector('.ju-field-error');
        if (!err) {
            err = document.createElement('div');
            err.className = 'ju-field-error';
            parent.appendChild(err);
        }
        err.textContent = msg;
    }

    function clearInlineError(el, markValid) {
        if (!el) return;
        const container = el.closest('.ju-icon-input, .ju-suffix-input') || el;
        container.classList.remove('ju-input-invalid');
        if (markValid) container.classList.add('ju-input-valid');
        else container.classList.remove('ju-input-valid');
        const parent = container.parentElement;
        const err = parent ? parent.querySelector('.ju-field-error') : null;
        if (err) err.remove();
    }

    function sanitizePhone(value) {
        return String(value || '').replace(/\D/g, '').slice(0, 10);
    }

    function isValidIndianPhone(value) {
        return /^[6-9]\d{9}$/.test(sanitizePhone(value));
    }

    function isValidPurity(value) {
        const n = parseFloat(value);
        return Number.isFinite(n) && n >= 0 && n <= 100;
    }

    return {
        setInlineError: setInlineError,
        clearInlineError: clearInlineError,
        sanitizePhone: sanitizePhone,
        isValidIndianPhone: isValidIndianPhone,
        isValidPurity: isValidPurity,
    };
})();
