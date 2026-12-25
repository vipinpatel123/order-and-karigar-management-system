window.JU = window.JU || {};

window.JU.ajax = (function () {
    const inFlight = new Set();
    const abortControllers = new Map();

    function toggleLoader(show) {
        const loader = document.getElementById('juGlobalLoader');
        if (!loader) return;
        loader.classList.toggle('d-none', !show);
        loader.classList.toggle('d-flex', show);
    }

    function debounce(fn, delayMs) {
        let timer = null;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delayMs || 250);
        };
    }

    async function request(url, options) {
        const opts = options || {};
        const method = (opts.method || 'GET').toUpperCase();
        const lockKey = opts.lockKey || (method !== 'GET' ? method + ':' + url : null);

        if (lockKey && inFlight.has(lockKey)) {
            return { ok: false, status: 409, data: { success: false, message: 'Request already in progress.' } };
        }
        if (lockKey) inFlight.add(lockKey);

        let signal = opts.signal || null;
        if (opts.cancelKey) {
            if (abortControllers.has(opts.cancelKey)) {
                abortControllers.get(opts.cancelKey).abort();
            }
            const ctrl = new AbortController();
            abortControllers.set(opts.cancelKey, ctrl);
            signal = ctrl.signal;
        }

        if (opts.showLoader !== false) toggleLoader(true);

        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        }, opts.headers || {});

        if (method !== 'GET' && csrf) {
            headers['X-CSRF-TOKEN'] = csrf;
        }

        let body = opts.body || null;
        if (body && !(body instanceof FormData) && typeof body === 'object') {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        try {
            const response = await fetch(url, {
                method: method,
                headers: headers,
                body: method === 'GET' ? null : body,
                signal: signal,
            });

            let data = {};
            const contentType = response.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                data = await response.json();
            }

            if (response.status === 401 || response.status === 403) {
                window.JU.notify?.error(data.message || 'Unauthorized action.');
            } else if (response.status >= 500) {
                window.JU.notify?.error(data.message || 'Server error occurred.');
            }

            return { ok: response.ok, status: response.status, data: data };
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return { ok: false, aborted: true, status: 0, data: {} };
            }
            window.JU.notify?.error('Network error. Please check your connection.');
            return { ok: false, status: 0, data: { success: false, message: 'Network error.' } };
        } finally {
            if (lockKey) inFlight.delete(lockKey);
            if (opts.showLoader !== false) toggleLoader(false);
        }
    }

    return {
        request: request,
        debounce: debounce,
        get: function (url, opts) { return request(url, Object.assign({}, opts, { method: 'GET', showLoader: false })); },
        post: function (url, body, opts) { return request(url, Object.assign({}, opts, { method: 'POST', body: body })); },
        put: function (url, body, opts) { return request(url, Object.assign({}, opts, { method: 'PUT', body: body })); },
        del: function (url, opts) { return request(url, Object.assign({}, opts, { method: 'DELETE' })); },
    };
})();
