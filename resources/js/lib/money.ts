/**
 * Format an amount in cents for display, e.g. -425000 → "-4.250,00 €" in a
 * German browser. Amounts are always stored as whole cents; this is the only
 * place they become decimals.
 */
export function formatMoney(cents: number, currency: string): string {
    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency,
    }).format(cents / 100);
}

/**
 * Parse an amount the user typed into whole cents, or null when it is not a
 * valid positive amount. Accepts "42", "42,5", "42.50", "1.234,56" and
 * "1,234.56": the last "," or "." followed by one or two digits is the
 * decimal separator, any other separators are thousands separators.
 */
export function parseMoneyToCents(input: string): number | null {
    const value = input.trim().replace(/\s|€/g, '');

    if (!/^\d[\d.,]*$/.test(value)) {
        return null;
    }

    const decimalMatch = value.match(/[.,](\d{1,2})$/);
    const whole = (
        decimalMatch ? value.slice(0, decimalMatch.index) : value
    ).replace(/[.,]/g, '');
    const fraction = decimalMatch ? decimalMatch[1].padEnd(2, '0') : '00';

    if (!/^\d+$/.test(whole)) {
        return null;
    }

    const cents = Number(whole) * 100 + Number(fraction);

    return Number.isSafeInteger(cents) && cents > 0 ? cents : null;
}

/**
 * Show cents as an editable amount without currency, e.g. 4250 → "42,50".
 */
export function centsToInput(cents: number): string {
    return new Intl.NumberFormat(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
        useGrouping: false,
    }).format(cents / 100);
}
