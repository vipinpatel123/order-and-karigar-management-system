window.JU = window.JU || {};

window.JU.modal = (function () {
    function hide(modalId) {
        const el = document.getElementById(modalId);
        if (!el || typeof bootstrap === 'undefined') return;
        const inst = bootstrap.Modal.getInstance(el);
        if (inst) inst.hide();
    }

    function show(modalId) {
        const el = document.getElementById(modalId);
        if (!el || typeof bootstrap === 'undefined') return;
        bootstrap.Modal.getOrCreateInstance(el).show();
    }

    return { show: show, hide: hide };
})();
