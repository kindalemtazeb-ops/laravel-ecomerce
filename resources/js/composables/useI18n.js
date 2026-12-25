import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import en from '../../lang/en.json';
import am from '../../lang/am.json';
import om from '../../lang/om.json';
import ti from '../../lang/ti.json';
import ar from '../../lang/ar.json';

const dictionaries = { en, am, om, ti, ar };

export function translate(key, params = {}, localeOverride = null) {
    if (typeof key !== 'string' || key.length === 0) {
        return key ?? '';
    }

    let locale = localeOverride;
    if (!locale) {
        try {
            locale = usePage().props?.locale ?? 'en';
        } catch {
            locale = (typeof document !== 'undefined' && document.documentElement.lang) || 'en';
        }
    }

    const dict = dictionaries[locale] || dictionaries.en;
    let text = Object.prototype.hasOwnProperty.call(dict, key)
        ? dict[key]
        : (Object.prototype.hasOwnProperty.call(dictionaries.en, key) ? dictionaries.en[key] : key);

    if (params && typeof params === 'object') {
        for (const [paramKey, paramValue] of Object.entries(params)) {
            text = text.replaceAll(`:${paramKey}`, String(paramValue));
        }
    }

    return text;
}

export function useI18n() {
    const page = usePage();
    const locale = computed(() => page.props?.locale ?? 'en');
    const t = (key, params = {}) => translate(key, params, locale.value);

    return { t, locale };
}
