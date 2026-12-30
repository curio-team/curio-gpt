// ─── Usage allowances ────────────────────────────────────────────────────────
// A student can spend a limited number of tokens per model. The server sends a summary:
// { period, resets_at, models: [{ model, used, limit, granted, remaining, percentage, is_exhausted }] }
// Users who are not limited (teachers) get no models, and a model without a limit has limit null.

/** From this percentage on, the meter draws attention to itself. */
export const LOW_FROM_PERCENTAGE = 80;

/**
 * The allowance of the given model. Assistants without a choice of model have a single allowance.
 */
export function allowanceFor(usage, model) {
    const allowances = usage?.models ?? [];

    return allowances.find((allowance) => allowance.model === model) ?? (model ? null : allowances[0]) ?? null;
}

/**
 * @returns {'unlimited' | 'ok' | 'low' | 'exhausted'}
 */
export function allowanceState(allowance) {
    if (!allowance || allowance.limit === null) {
        return 'unlimited';
    }

    if (allowance.is_exhausted) {
        return 'exhausted';
    }

    return allowance.percentage >= LOW_FROM_PERCENTAGE ? 'low' : 'ok';
}

/**
 * Whether the student can carry on with another model of this assistant.
 */
export function hasOtherModelLeft(usage, model) {
    return (usage?.models ?? []).some((allowance) => allowance.model !== model && !allowance.is_exhausted);
}

/**
 * Replace the :placeholders of a translated text.
 */
export function fillPlaceholders(text, values) {
    return Object.entries(values).reduce((filled, [key, value]) => filled.replaceAll(`:${key}`, String(value)), text);
}
