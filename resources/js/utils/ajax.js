export function getCsrfToken() {
    if (typeof document === 'undefined') {
        return '';
    }

    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

export function emitCartCount(count) {
    if (typeof window === 'undefined' || typeof count !== 'number' || Number.isNaN(count)) {
        return;
    }

    window.dispatchEvent(new CustomEvent('habesha:cart-updated', {
        detail: { count: Math.max(0, count) },
    }));
}

export function redirectToLogin() {
    if (typeof window === 'undefined') {
        return;
    }

    const current = `${window.location.pathname}${window.location.search}`;
    window.location.assign(`/login?redirect=${encodeURIComponent(current)}`);
}

export async function ajaxRequest(url, options = {}) {
    const {
        method = 'GET',
        body = null,
        headers = {},
        signal = undefined,
    } = options;

    const requestHeaders = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...headers,
    };

    const upperMethod = method.toUpperCase();
    if (upperMethod !== 'GET' && upperMethod !== 'HEAD') {
        requestHeaders['X-CSRF-TOKEN'] = getCsrfToken();
    }

    let requestBody = body;
    if (body !== null && !(body instanceof FormData) && typeof body === 'object') {
        requestHeaders['Content-Type'] = 'application/json';
        requestBody = JSON.stringify(body);
    }

    const response = await fetch(url, {
        method: upperMethod,
        headers: requestHeaders,
        body: upperMethod === 'GET' || upperMethod === 'HEAD' ? undefined : requestBody,
        credentials: 'same-origin',
        signal,
    });

    if (response.status === 401 || response.status === 419) {
        redirectToLogin();
        return {
            ok: false,
            redirected: true,
            status: response.status,
            data: null,
            message: '',
            errors: {},
        };
    }

    let data = null;
    try {
        data = await response.json();
    } catch {
        data = null;
    }

    if (!response.ok) {
        return {
            ok: false,
            redirected: false,
            status: response.status,
            data,
            message: data?.message || '',
            errors: data?.errors || {},
        };
    }

    return {
        ok: true,
        redirected: false,
        status: response.status,
        data,
        message: data?.message || '',
        errors: {},
    };
}
