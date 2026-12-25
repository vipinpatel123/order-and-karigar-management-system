window.JU = window.JU || {};

window.JU.notify = (function () {
    function show(message, type) {
        const container = document.getElementById('juToastContainer');
        if (!container || typeof bootstrap === 'undefined') {
            return;
        }

        const bgClass = type === 'success'
            ? 'text-bg-success'
            : (type === 'warning' ? 'text-bg-warning' : 'text-bg-danger');

        const toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center border-0 ' + bgClass;
        toastEl.setAttribute('role', 'alert');
        toastEl.innerHTML =
            '<div class="d-flex">' +
            '<div class="toast-body small fw-semibold"></div>' +
            '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
            '</div>';
        toastEl.querySelector('.toast-body').textContent = message;

        container.appendChild(toastEl);
        const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
        toastEl.addEventListener('hidden.bs.toast', function () {
            toastEl.remove();
        });
        toast.show();
    }

    return {
        success: function (msg) { show(msg, 'success'); },
        error: function (msg) { show(msg, 'danger'); },
        warning: function (msg) { show(msg, 'warning'); },
    };
})();
