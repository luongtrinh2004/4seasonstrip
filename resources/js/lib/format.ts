/**
 * Định dạng dùng chung cho toàn hệ thống 4SEASONS TRIPS.
 *
 * - Tiền tệ: VND, ví dụ "2.500.000 ₫"
 * - Ngày: DD/MM/YYYY
 * - Giờ: HH:mm
 * - Múi giờ: Asia/Ho_Chi_Minh
 */

export const APP_LOCALE = 'vi-VN';
export const APP_TIMEZONE = 'Asia/Ho_Chi_Minh';
export const APP_CURRENCY = 'VND';

const currencyFormatter = new Intl.NumberFormat(APP_LOCALE, {
    style: 'currency',
    currency: APP_CURRENCY,
    maximumFractionDigits: 0,
});

const numberFormatter = new Intl.NumberFormat(APP_LOCALE, {
    maximumFractionDigits: 0,
});

const compactFormatter = new Intl.NumberFormat(APP_LOCALE, {
    notation: 'compact',
    maximumFractionDigits: 1,
});

type DateInput = string | Date | null | undefined;

/** Chuỗi chỉ có ngày (YYYY-MM-DD) không mang múi giờ: đọc theo UTC để không bị lệch ngày. */
function isDateOnly(value: string): boolean {
    return /^\d{4}-\d{2}-\d{2}$/.test(value);
}

function toDate(value: DateInput): Date | null {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    if (value instanceof Date) {
        return Number.isNaN(value.getTime()) ? null : value;
    }

    const date = isDateOnly(value)
        ? new Date(`${value}T00:00:00Z`)
        : new Date(value);

    return Number.isNaN(date.getTime()) ? null : date;
}

function timeZoneFor(value: DateInput): string {
    return typeof value === 'string' && isDateOnly(value)
        ? 'UTC'
        : APP_TIMEZONE;
}

/** 2500000 → "2.500.000 ₫" */
export function formatCurrency(
    value: number | string | null | undefined,
): string {
    return currencyFormatter.format(Number(value ?? 0) || 0);
}

/** 2500000 → "2.500.000" */
export function formatNumber(
    value: number | string | null | undefined,
): string {
    return numberFormatter.format(Number(value ?? 0) || 0);
}

/** 2500000 → "2,5 Tr" (dùng cho trục biểu đồ) */
export function formatCompactNumber(
    value: number | string | null | undefined,
): string {
    return compactFormatter.format(Number(value ?? 0) || 0);
}

/** → "08/12/2026" */
export function formatDate(value: DateInput, fallback = '—'): string {
    const date = toDate(value);

    if (!date) {
        return fallback;
    }

    return new Intl.DateTimeFormat(APP_LOCALE, {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        timeZone: timeZoneFor(value),
    }).format(date);
}

/** → "08/12" */
export function formatShortDate(value: DateInput, fallback = '—'): string {
    const date = toDate(value);

    if (!date) {
        return fallback;
    }

    return new Intl.DateTimeFormat(APP_LOCALE, {
        day: '2-digit',
        month: '2-digit',
        timeZone: timeZoneFor(value),
    }).format(date);
}

/** → "12/2026" */
export function formatMonthYear(value: DateInput, fallback = '—'): string {
    const date = toDate(value);

    if (!date) {
        return fallback;
    }

    return new Intl.DateTimeFormat(APP_LOCALE, {
        month: '2-digit',
        year: 'numeric',
        timeZone: timeZoneFor(value),
    }).format(date);
}

/** → "14:30" */
export function formatTime(value: DateInput, fallback = '—'): string {
    const date = toDate(value);

    if (!date) {
        return fallback;
    }

    return new Intl.DateTimeFormat(APP_LOCALE, {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: APP_TIMEZONE,
    }).format(date);
}

/** → "14:30 08/12/2026" */
export function formatDateTime(value: DateInput, fallback = '—'): string {
    const date = toDate(value);

    if (!date) {
        return fallback;
    }

    return `${formatTime(date)} ${formatDate(date)}`;
}

/**
 * Định dạng số điện thoại Việt Nam để hiển thị.
 * "0912345678" / "84912345678" / "+84912345678" → "0912 345 678"
 */
export function formatPhone(value: string | null | undefined): string {
    if (!value) {
        return '';
    }

    let digits = value.replace(/\D/g, '');

    if (digits.startsWith('84') && digits.length === 11) {
        digits = `0${digits.slice(2)}`;
    }

    if (digits.length === 10 && digits.startsWith('0')) {
        return `${digits.slice(0, 4)} ${digits.slice(4, 7)} ${digits.slice(7)}`;
    }

    return value;
}

/** Link Zalo/WhatsApp cần dạng quốc tế: "0912345678" → "84912345678" */
export function toInternationalPhone(value: string | null | undefined): string {
    const digits = (value ?? '').replace(/\D/g, '');

    return digits.startsWith('0') ? `84${digits.slice(1)}` : digits;
}
