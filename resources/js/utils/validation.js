export function isValidEmail(value) {
    if (typeof value !== 'string') return false;
    const trimmed = value.trim();
    if (!trimmed) return false;

    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed);
}

export function isValidPersonName(value) {
    if (typeof value !== 'string') return false;
    const trimmed = value.trim();
    if (!trimmed || !/\p{L}/u.test(trimmed)) return false;

    return /^[\p{L}\s'\u2019-]+$/u.test(trimmed);
}

export function normalizePhone(value) {
    if (typeof value !== 'string') return '';
    return value.trim().replace(/[\s().-]+/g, '');
}

export function isValidPhoneNumber(value, countryOrDialCode = 'Ethiopia') {
    const normalized = normalizePhone(value);
    if (!normalized || !/^\+?\d+$/.test(normalized)) return false;

    const ctx = String(countryOrDialCode || 'Ethiopia').trim().toLowerCase();

    if (!ctx || ctx === 'ethiopia' || ctx === '+251') {
        return /^0?[79]\d{8}$/.test(normalized) || /^\+?251[79]\d{8}$/.test(normalized);
    }

    if (ctx === 'india' || ctx === '+91') {
        return /^(?:\+?91)?[6-9]\d{9}$/.test(normalized);
    }

    if (ctx === 'united kingdom' || ctx === '+44') {
        return /^(?:\+?44|0)7\d{9}$/.test(normalized) || /^(?:\+?44|0)\d{9,10}$/.test(normalized);
    }

    if (ctx === 'germany' || ctx === '+49') {
        return /^(?:\+?49|0)\d{8,12}$/.test(normalized);
    }

    if (ctx === 'france' || ctx === '+33') {
        return /^(?:\+?33|0)[1-9]\d{8}$/.test(normalized);
    }

    if (ctx === 'italy' || ctx === '+39') {
        return /^(?:\+?39)\d{8,11}$/.test(normalized) || /^3\d{8,9}$/.test(normalized);
    }

    return /^\+?[1-9]\d{7,14}$/.test(normalized);
}
