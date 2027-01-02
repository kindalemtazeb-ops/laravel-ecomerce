import { ajaxRequest, redirectToLogin } from './ajax';

const EXCLUDED_PREFIXES = [
    '/auth',
    '/login',
    '/logout',
    '/register',
    '/admin',
    '/vendor/dashboard',
    '/vendor/products',
    '/vendor/orders',
    '/vendor/payment',
    '/vendor/subscription',
    '/vendor/appeal',
    '/vendor/profile-photo',
    '/vendor/verify',
    '/lang',
];

let barEl = null;
let barTimer = null;
let activeController = null;
let initialized = false;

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
                Accept: 'text/html,application/xhtml+xml',
            },
            credentials: 'same-origin',
            signal: activeController.signal,
        });

        if (response.status === 401 || response.status === 419) {
            redirectToLogin();
            return;
        }

        if (!response.ok) {
            window.location.assign(url);
            return;
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nextMain = doc.querySelector('main');

        if (!nextMain) {
            window.location.assign(url);
            return;
        }

        // If inside Inertia shell, emit a PJAX swap event so AppLayout renders the Blade <main> without a full reload
        if (isInertiaDocument() && !doc.querySelector('script[data-page]')) {
            if (doc.title) {
                document.title = doc.title;
            }
            if (doc.documentElement.lang) {
                document.documentElement.lang = doc.documentElement.lang;
            }
            if (doc.documentElement.dir) {
                document.documentElement.dir = doc.documentElement.dir;
            }

            if (pushState) {
                window.history.pushState({ pjaxBlade: true, url }, doc.title || '', url);
            }

            window.dispatchEvent(new CustomEvent('habesha:pjax-blade', {
                detail: {
                    url,
                    title: doc.title || '',
                    html: nextMain.innerHTML,
                    className: nextMain.className || 'flex-1 overflow-x-clip',
                    scripts: extractInlineScripts(doc),
                },
            }));

            window.scrollTo({ top: 0, behavior: 'auto' });
            return;
        }

        // If target is an Inertia page when coming from a Blade page, load it cleanly
        if (doc.querySelector('script[data-page]')) {
            window.location.assign(url);
            return;
        }

        const currentMain = document.querySelector('main');
        if (!currentMain) {
            window.location.assign(url);
            return;
        }

        currentMain.replaceWith(document.importNode(nextMain, true));

        const nextHeader = doc.querySelector('header');
        const currentHeader = document.querySelector('header');
        if (currentHeader && nextHeader) {
            currentHeader.replaceWith(document.importNode(nextHeader, true));
        }

        if (doc.title) {
            document.title = doc.title;
        }
        if (doc.documentElement.lang) {
            document.documentElement.lang = doc.documentElement.lang;
        }
        if (doc.documentElement.dir) {
            document.documentElement.dir = doc.documentElement.dir;
        }

        if (pushState) {
            window.history.pushState({ pjax: true }, doc.title || '', url);
        }

        syncActiveNavLinks(url);
        runInlineScripts(extractInlineScripts(doc));
        window.scrollTo({ top: 0, behavior: 'auto' });
        window.dispatchEvent(new CustomEvent('habesha:pjax-loaded', { detail: { url } }));
    } catch (error) {
        if (error?.name !== 'AbortError') {
            window.location.assign(url);
        }
    } finally {
        finishProgressBar();
    }
}

export function initPjax() {
    if (initialized || typeof window === 'undefined' || typeof document === 'undefined') {
        return;
    }
    initialized = true;

    // Blade-to-Blade AJAX language switching
    document.addEventListener('click', async (event) => {
        const langLink = event.target.closest('a[data-ajax-lang]');
        if (!langLink || event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();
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
    });

    // Blade-to-Blade PJAX link interception (Inertia handles its own <Link> elements)
    document.addEventListener('click', (event) => {
        if (isInertiaDocument()) {
            return;
        }
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const anchor = event.target.closest('a');
        if (!shouldInterceptLink(anchor)) {
            return;
        }

        event.preventDefault();
        pjaxNavigate(anchor.href, { pushState: true });
    });

    window.addEventListener('popstate', (event) => {
        if (!isInertiaDocument() && event.state?.pjax) {
            pjaxNavigate(window.location.href, { pushState: false });
        }
    });
}
