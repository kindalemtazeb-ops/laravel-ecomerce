import { router } from '@inertiajs/vue3';
import { ajaxRequest, getCsrfToken, redirectToLogin } from './ajax';

const EXCLUDED_PREFIXES = [
    '/auth',
    '/logout',
    '/lang',
];

const BLADE_ONLY_PREFIXES = [
    '/contact',
    '/help',
    '/about',
    '/vendor/register',
    '/vendor/verify',
    '/vendor/setup',
    '/vendor/payment',
    '/vendor/onboarding',
];

let barEl = null;
let barTimer = null;
let activeController = null;
let initialized = false;
let inertiaBootHandler = null;

export function registerInertiaBootHandler(handler) {
    inertiaBootHandler = typeof handler === 'function' ? handler : null;
}

function ensureBar() {
    if (barEl || typeof document === 'undefined') {
        return barEl;
    }

    barEl = document.createElement('div');
    barEl.id = 'habesha-pjax-bar';
    barEl.setAttribute('aria-hidden', 'true');
    barEl.style.cssText = [
        'position:fixed',
        'top:0',
        'left:0',
        'height:3px',
        'width:0%',
        'background:linear-gradient(90deg,#f59e0b,#fbbf24,#14b8a6)',
        'z-index:9999',
        'pointer-events:none',
        'opacity:0',
        'transition:width 220ms ease,opacity 180ms ease',
    ].join(';');
    document.body.appendChild(barEl);

    return barEl;
}

export function startProgressBar() {
    const bar = ensureBar();
    if (!bar) return;
    if (barTimer) clearInterval(barTimer);
    bar.style.opacity = '1';
    bar.style.width = '22%';
    let progress = 22;
    barTimer = setInterval(() => {
        progress = Math.min(88, progress + (90 - progress) * 0.18);
        bar.style.width = `${progress.toFixed(1)}%`;
    }, 140);
}

export function finishProgressBar() {
    const bar = ensureBar();
    if (!bar) return;
    if (barTimer) {
        clearInterval(barTimer);
        barTimer = null;
    }
    bar.style.width = '100%';
    setTimeout(() => {
        if (bar) {
            bar.style.opacity = '0';
            setTimeout(() => {
                if (bar) bar.style.width = '0%';
            }, 180);
        }
    }, 120);
}

function isInertiaDocument() {
    return Boolean(
        typeof document !== 'undefined' &&
        document.getElementById('app') &&
        document.querySelector('script[data-page]')
    );
}

function isBladeOnlyPath(pathname) {
    return BLADE_ONLY_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(`${prefix}/`));
}

function shouldInterceptLink(anchor) {
    if (!anchor || !anchor.href) return false;
    if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-pjax')) return false;
    const target = anchor.getAttribute('target');
    if (target && target !== '_self') return false;

    const rawHref = anchor.getAttribute('href') || '';
    if (
        rawHref === '' ||
        rawHref.startsWith('#') ||
        rawHref.startsWith('mailto:') ||
        rawHref.startsWith('tel:') ||
        rawHref.startsWith('javascript:')
    ) {
        return false;
    }

    let url;
    try {
        url = new URL(anchor.href, window.location.origin);
    } catch {
        return false;
    }

    if (url.origin !== window.location.origin) return false;

    if (EXCLUDED_PREFIXES.some((prefix) => url.pathname === prefix || url.pathname.startsWith(`${prefix}/`))) {
        return false;
    }

    return true;
}

function shouldInterceptForm(form) {
    if (!form || !(form instanceof HTMLFormElement)) return false;
    if (form.hasAttribute('data-no-ajax') || form.hasAttribute('data-no-pjax')) return false;
    if (String(form.enctype || '').toLowerCase() === 'multipart/form-data' || form.querySelector('input[type="file"]')) {
        return false;
    }
    const target = form.getAttribute('target');
    if (target && target !== '_self') return false;

    const action = form.getAttribute('action') || window.location.href;
    let url;
    try {
        url = new URL(action, window.location.origin);
    } catch {
        return false;
    }

    if (url.origin !== window.location.origin) return false;

    if (EXCLUDED_PREFIXES.some((prefix) => url.pathname === prefix || url.pathname.startsWith(`${prefix}/`))) {
        return false;
    }

    return true;
}

function extractInlineScripts(doc) {
    return Array.from(doc.querySelectorAll('body script'))
        .filter((script) => !script.src && (!script.type || script.type === 'text/javascript'))
        .map((script) => script.textContent || '')
        .filter((code) => code.trim() !== '');
}

export function runInlineScripts(scripts) {
    if (typeof document === 'undefined' || !Array.isArray(scripts)) {
        return;
    }

    scripts.forEach((code) => {
        try {
            const scriptEl = document.createElement('script');
            scriptEl.textContent = `(function(){${code}\n})();`;
            document.body.appendChild(scriptEl);
            scriptEl.remove();
        } catch {
            // Ignore non-critical inline script errors during PJAX swap
        }
    });
}

function syncActiveNavLinks(currentUrl) {
    const current = new URL(currentUrl, window.location.origin);
    document.querySelectorAll('header nav a[href]').forEach((link) => {
        try {
            const target = new URL(link.href, window.location.origin);
            const samePath = target.pathname === current.pathname && target.search === current.search;
            if (samePath) {
                link.setAttribute('aria-current', 'page');
                link.classList.add('text-amber-300', 'underline', 'underline-offset-4');
            } else {
                link.removeAttribute('aria-current');
                link.classList.remove('text-amber-300', 'underline', 'underline-offset-4');
            }
        } catch {
            // Ignore malformed URLs
        }
    });
    window.dispatchEvent(new CustomEvent('habesha:url-changed', {
        detail: { url: `${current.pathname}${current.search}` },
    }));
}

function renderInlineFormErrors(form, errors) {
    form.querySelectorAll('[data-ajax-error]').forEach((el) => el.remove());

    const entries = Object.entries(errors || {});
    if (!entries.length) return;

    entries.forEach(([field, messages]) => {
        const messageText = Array.isArray(messages) ? messages[0] : String(messages);
        const input = form.querySelector(`[name="${CSS.escape(field)}"]`);
        const errorEl = document.createElement('p');
        errorEl.setAttribute('data-ajax-error', field);
        errorEl.setAttribute('role', 'alert');
        errorEl.className = 'mt-1 text-xs font-semibold text-rose-700 dark:text-rose-400';
        errorEl.textContent = messageText;

        if (input && input.parentElement) {
            input.parentElement.appendChild(errorEl);
        } else {
            form.prepend(errorEl);
        }
    });
}

export function showPjaxToast(message) {
    if (typeof document === 'undefined' || !message) return;

    let toast = document.getElementById('habesha-pjax-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'habesha-pjax-toast';
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');
        toast.style.cssText = [
            'position:fixed',
            'bottom:1.25rem',
            'right:1.25rem',
            'z-index:9999',
            'max-width:22rem',
            'padding:0.75rem 1rem',
            'border-radius:0.75rem',
            'background:#991b1b',
            'color:#ffffff',
            'font-size:0.8125rem',
            'font-weight:700',
            'box-shadow:0 10px 25px rgba(0,0,0,0.2)',
        ].join(';');
        document.body.appendChild(toast);
    }

    toast.textContent = message;
    toast.style.display = 'block';
    setTimeout(() => {
        if (toast) toast.style.display = 'none';
    }, 3500);
}

export function closeAllDrawers() {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }

    window.dispatchEvent(new CustomEvent('habesha:close-drawer'));
    document.body.style.overflow = '';
    document.body.classList.remove('overflow-hidden');

    const bladeDialog = document.getElementById('storefront-menu-dialog');
    if (bladeDialog && typeof bladeDialog.close === 'function' && bladeDialog.open) {
        bladeDialog.close();
    }
}

function applyHtmlDocumentSwap(doc, url, { pushState = true } = {}) {
    const nextMain = doc.querySelector('main');
    if (!nextMain || nextMain.innerHTML.trim() === '') {
        return false;
    }

    closeAllDrawers();

    if (isInertiaDocument() && !doc.querySelector('script[data-page]')) {
        window.dispatchEvent(new CustomEvent('habesha:pjax-blade', {
            detail: {
                url,
                title: doc.title || '',
                html: nextMain.innerHTML,
                className: nextMain.className || 'flex-1 overflow-x-clip',
                scripts: extractInlineScripts(doc),
            },
        }));

        if (doc.title) document.title = doc.title;
        if (doc.documentElement.lang) document.documentElement.lang = doc.documentElement.lang;
        if (doc.documentElement.dir) document.documentElement.dir = doc.documentElement.dir;

        if (pushState) {
            window.history.pushState({ pjaxBlade: true, url }, doc.title || '', url);
        }

        window.scrollTo({ top: 0, behavior: 'auto' });
        return true;
    }

    if (doc.querySelector('script[data-page]') && doc.getElementById('app')) {
        if (typeof inertiaBootHandler === 'function') {
            if (doc.title) document.title = doc.title;
            if (doc.documentElement.lang) document.documentElement.lang = doc.documentElement.lang;
            if (doc.documentElement.dir) document.documentElement.dir = doc.documentElement.dir;

            if (pushState) {
                window.history.pushState({ pjax: false }, doc.title || '', url);
            }

            inertiaBootHandler(doc, url);
            window.dispatchEvent(new CustomEvent('habesha:url-changed', { detail: { url } }));
            window.scrollTo({ top: 0, behavior: 'auto' });
            return true;
        }
        return false;
    }

    const currentMain = document.querySelector('main');
    if (!currentMain) {
        return false;
    }

    currentMain.replaceWith(document.importNode(nextMain, true));

    const nextHeader = doc.querySelector('header');
    const currentHeader = document.querySelector('header');
    if (currentHeader && nextHeader) {
        currentHeader.replaceWith(document.importNode(nextHeader, true));
    }

    if (doc.title) document.title = doc.title;
    if (doc.documentElement.lang) document.documentElement.lang = doc.documentElement.lang;
    if (doc.documentElement.dir) document.documentElement.dir = doc.documentElement.dir;

    if (pushState) {
        window.history.pushState({ pjax: true }, doc.title || '', url);
    }

    syncActiveNavLinks(url);
    runInlineScripts(extractInlineScripts(doc));
    window.scrollTo({ top: 0, behavior: 'auto' });
    window.dispatchEvent(new CustomEvent('habesha:pjax-loaded', { detail: { url } }));
    return true;
}

export async function pjaxNavigate(url, { pushState = true } = {}) {
    if (typeof window === 'undefined') return;

    if (activeController) {
        activeController.abort();
    }
    activeController = new AbortController();
    startProgressBar();

    try {
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'application/json, text/html',
            },
            credentials: 'same-origin',
            signal: activeController.signal,
        });

        if (response.status === 401 || response.status === 419) {
            redirectToLogin();
            return;
        }

        const resolvedUrl = response.url || url;
        let sameOrigin = false;
        try {
            sameOrigin = new URL(resolvedUrl, window.location.origin).origin === window.location.origin;
        } catch {
            sameOrigin = false;
        }

        if (!response.ok || !sameOrigin) {
            showPjaxToast('Unable to load the requested page. Please try again.');
            return;
        }

        const contentType = response.headers.get('content-type') || '';
        if (contentType.includes('application/json')) {
            const payload = await response.json();
            if (typeof payload?.html === 'string' && payload.html.trim() !== '') {
                closeAllDrawers();
                const currentMain = document.querySelector('main');
                if (isInertiaDocument()) {
                    window.dispatchEvent(new CustomEvent('habesha:pjax-blade', {
                        detail: {
                            url: payload.active || resolvedUrl,
                            title: payload.title || document.title,
                            html: payload.html,
                            className: currentMain?.className || 'flex-1 overflow-x-clip',
                            scripts: [],
                        },
                    }));
                } else if (currentMain) {
                    currentMain.innerHTML = payload.html;
                    window.dispatchEvent(new CustomEvent('habesha:pjax-loaded', { detail: { url: resolvedUrl } }));
                }
                if (payload.title) document.title = payload.title;
                if (pushState) {
                    window.history.pushState({ pjaxBlade: isInertiaDocument(), pjax: !isInertiaDocument(), url: resolvedUrl }, payload.title || '', resolvedUrl);
                }
                syncActiveNavLinks(payload.active || resolvedUrl);
                window.scrollTo({ top: 0, behavior: 'auto' });
                return;
            }
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const swapped = applyHtmlDocumentSwap(doc, resolvedUrl, { pushState });

        if (!swapped) {
            if (doc.querySelector('script[data-page]')) {
                window.location.assign(resolvedUrl);
                return;
            }
            showPjaxToast('Unable to render the requested page content.');
        }
    } catch (error) {
        if (error?.name !== 'AbortError') {
            showPjaxToast('Network error while loading page. Please try again.');
        }
    } finally {
        finishProgressBar();
    }
}

async function handleGlobalFormSubmit(form) {
    const action = form.getAttribute('action') || window.location.href;
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    const submitButtons = Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]'));

    submitButtons.forEach((btn) => {
        btn.disabled = true;
    });
    startProgressBar();

    try {
        let fetchUrl = action;
        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'text/html, application/json',
        };
        const fetchOptions = {
            method,
            headers,
            credentials: 'same-origin',
        };

        if (method === 'GET' || method === 'HEAD') {
            const params = new URLSearchParams(new FormData(form));
            const target = new URL(action, window.location.origin);
            params.forEach((val, key) => target.searchParams.set(key, String(val)));
            fetchUrl = target.toString();
        } else {
            headers['X-CSRF-TOKEN'] = getCsrfToken();
            fetchOptions.body = new FormData(form);
        }

        const response = await fetch(fetchUrl, fetchOptions);

        if (response.status === 401 || response.status === 419) {
            redirectToLogin();
            return;
        }

        const contentType = response.headers.get('content-type') || '';

        if (response.status === 422 && contentType.includes('application/json')) {
            const payload = await response.json();
            renderInlineFormErrors(form, payload?.errors || { form: [payload?.message || 'Validation failed.'] });
            return;
        }

        if (contentType.includes('application/json')) {
            const payload = await response.json();
            if (payload?.redirect) {
                await pjaxNavigate(payload.redirect, { pushState: true });
                return;
            }
            if (response.ok) {
                await pjaxNavigate(window.location.href, { pushState: false });
                return;
            }
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const targetUrl = response.url || fetchUrl;
        const swapped = applyHtmlDocumentSwap(doc, targetUrl, { pushState: method === 'GET' || response.redirected });

        if (!swapped) {
            window.location.assign(targetUrl);
        }
    } catch {
        form.setAttribute('data-no-ajax', '1');
        form.submit();
    } finally {
        submitButtons.forEach((btn) => {
            btn.disabled = false;
        });
        finishProgressBar();
    }
}

export function initPjax() {
    if (initialized || typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }
    initialized = true;

    // AJAX language switching for Blade pages
    document.addEventListener('click', async (event) => {
        const langLink = event.target.closest('a[data-ajax-lang]');
        if (!langLink || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        const locale = langLink.getAttribute('data-ajax-lang') || 'en';
        startProgressBar();

        try {
            const result = await ajaxRequest(langLink.href, { method: 'POST' });
            if (result.redirected) return;
            if (result.ok) {
                document.documentElement.lang = result.data?.locale || locale;
                document.documentElement.dir = result.data?.dir || (locale === 'ar' ? 'rtl' : 'ltr');
                if (!isInertiaDocument()) {
                    await pjaxNavigate(window.location.href, { pushState: false });
                    return;
                }
            }
            window.location.reload();
        } catch {
            window.location.href = langLink.href;
        } finally {
            finishProgressBar();
        }
    }, true);

    // Global capture-phase click interception for internal links
    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const anchor = event.target.closest('a');
        if (!shouldInterceptLink(anchor)) {
            return;
        }

        const url = new URL(anchor.href, window.location.origin);

        if (isInertiaDocument()) {
            // Inside Inertia shell: intercept Blade-only links cleanly without full reload.
            if (isBladeOnlyPath(url.pathname)) {
                event.preventDefault();
                event.stopPropagation();
                closeAllDrawers();
                pjaxNavigate(anchor.href, { pushState: true });
                return;
            }

            // If clicking a plain <a> inside a PJAX-swapped Blade <main> targeting an Inertia route (e.g., Return to HabeshaCart -> /),
            // route via Inertia without a full reload.
            if (anchor.closest('[data-blade-main]') || anchor.hasAttribute('data-ajax-nav')) {
                event.preventDefault();
                event.stopPropagation();
                closeAllDrawers();
                router.visit(`${url.pathname}${url.search}${url.hash}`);
            }
            return;
        }

        event.preventDefault();
        closeAllDrawers();
        pjaxNavigate(anchor.href, { pushState: true });
    }, true);

    // Global AJAX form submission for standard (non-Inertia) forms
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) {
            return;
        }

        const form = event.target;
        if (!shouldInterceptForm(form)) {
            return;
        }

        event.preventDefault();
        handleGlobalFormSubmit(form);
    });

    window.addEventListener('popstate', (event) => {
        closeAllDrawers();
        if (!isInertiaDocument() && event.state?.pjax) {
            pjaxNavigate(window.location.href, { pushState: false });
        }
    });
}
