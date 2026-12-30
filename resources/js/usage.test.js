import { describe, expect, test } from 'vitest';
import { allowanceFor, allowanceState, fillPlaceholders, hasOtherModelLeft } from './usage';

function allowance(overrides = {}) {
    return {
        model: 'gpt-4o',
        used: 1000,
        limit: 10000,
        granted: 0,
        remaining: 9000,
        percentage: 10,
        is_exhausted: false,
        ...overrides,
    };
}

describe('allowanceFor', () => {
    const usage = { models: [allowance(), allowance({ model: 'gpt-4o-mini' })] };

    test('finds the allowance of the selected model', () => {
        expect(allowanceFor(usage, 'gpt-4o-mini').model).toBe('gpt-4o-mini');
    });

    test('uses the only allowance when the assistant has no choice of model', () => {
        expect(allowanceFor({ models: [allowance()] }, undefined).model).toBe('gpt-4o');
    });

    test('has nothing for a model without an allowance', () => {
        expect(allowanceFor(usage, 'o3')).toBeNull();
    });

    test.each([null, undefined, {}, { models: [] }])('has nothing for a user who is not limited: %j', (unlimited) => {
        expect(allowanceFor(unlimited, 'gpt-4o')).toBeNull();
    });
});

describe('allowanceState', () => {
    test.each([
        ['ok', allowance({ percentage: 79 })],
        ['low', allowance({ percentage: 80 })],
        ['low', allowance({ percentage: 99 })],
        ['exhausted', allowance({ percentage: 100, remaining: 0, is_exhausted: true })],
        ['exhausted', allowance({ limit: 0, percentage: 100, remaining: 0, is_exhausted: true })],
        ['unlimited', allowance({ limit: null, percentage: null, remaining: null })],
        ['unlimited', null],
    ])('%s', (state, given) => {
        expect(allowanceState(given)).toBe(state);
    });
});

describe('hasOtherModelLeft', () => {
    const spent = allowance({ is_exhausted: true });

    test('when another model still has tokens', () => {
        expect(hasOtherModelLeft({ models: [spent, allowance({ model: 'gpt-4o-mini' })] }, 'gpt-4o')).toBe(true);
    });

    test('not when every other model is used up as well', () => {
        expect(hasOtherModelLeft({ models: [spent, allowance({ model: 'gpt-4o-mini', is_exhausted: true })] }, 'gpt-4o')).toBe(false);
    });

    test('not when it is the only model', () => {
        expect(hasOtherModelLeft({ models: [spent] }, 'gpt-4o')).toBe(false);
    });
});

describe('fillPlaceholders', () => {
    test('replaces every placeholder', () => {
        expect(fillPlaceholders(':used / :limit tokens, :used', { used: '1K', limit: '10K' })).toBe('1K / 10K tokens, 1K');
    });

    test('leaves text without placeholders alone', () => {
        expect(fillPlaceholders('12:30', { used: 1 })).toBe('12:30');
    });
});
