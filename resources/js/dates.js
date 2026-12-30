const DAY_MS = 24 * 60 * 60 * 1000;

const locale = document.documentElement.lang;
const relativeDay = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });
const weekday = new Intl.DateTimeFormat(locale, { weekday: 'long' });
const time = new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit' });
const fullDate = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'long', year: 'numeric' });

function startOfDay(date) {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

/**
 * Describe a coming moment within a sentence: "morgen, 00:00", "maandag, 00:00" or "1 februari 2027".
 */
export function formatUpcoming(value, now = new Date()) {
    const date = new Date(value);
    const daysAhead = Math.round((startOfDay(date) - startOfDay(now)) / DAY_MS);

    if (daysAhead >= 7) {
        return fullDate.format(date);
    }

    const day = daysAhead <= 1 ? relativeDay.format(Math.max(daysAhead, 0), 'day') : weekday.format(date);

    return `${day}, ${time.format(date)}`;
}

/**
 * Describe a moment the way people refer to it: "Vandaag, 09:20", "Maandag, 10:40" or "3 november 2026".
 */
export function formatMoment(value, now = new Date()) {
    const date = new Date(value);
    // Rounded, because days around a daylight saving change are not exactly 24 hours long.
    const daysAgo = Math.round((startOfDay(now) - startOfDay(date)) / DAY_MS);

    if (daysAgo >= 7) {
        return fullDate.format(date);
    }

    const day = daysAgo <= 1 ? relativeDay.format(-Math.max(daysAgo, 0), 'day') : weekday.format(date);

    return `${day.charAt(0).toLocaleUpperCase(locale)}${day.slice(1)}, ${time.format(date)}`;
}
