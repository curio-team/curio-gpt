import { describe, expect, test } from 'vitest';
import { matchesSearch, modelPicker } from './model-picker';

describe('matchesSearch', () => {
    test.each([
        ['', true],
        ['6 sol', true],
        ['SOL 6.2', true],
        ['luna', false],
        ['6 luna', false],
    ])('"%s"', (search, expected) => {
        expect(matchesSearch('gpt-6.2-sol', search)).toBe(expected);
    });
});

describe('modelPicker', () => {
    test('starts with the first saved model', () => {
        const picker = modelPicker(['gpt-6.2-sol', 'gpt-6-luna']);

        expect(picker.start).toBe('gpt-6.2-sol');
        expect(picker.ordered).toEqual(['gpt-6.2-sol', 'gpt-6-luna']);
    });

    test('saves the starting model first', () => {
        const picker = modelPicker(['gpt-6.2-sol', 'gpt-6-luna']);
        picker.preferredStart = 'gpt-6-luna';

        expect(picker.ordered).toEqual(['gpt-6-luna', 'gpt-6.2-sol']);
    });

    test('starts with another model when the starting model is removed', () => {
        const picker = modelPicker(['gpt-6.2-sol', 'gpt-6-luna']);
        picker.remove('gpt-6.2-sol');

        expect(picker.start).toBe('gpt-6-luna');
        expect(picker.ordered).toEqual(['gpt-6-luna']);
    });

    test('has no starting model without a choice', () => {
        const picker = modelPicker([]);

        expect(picker.start).toBeNull();
        expect(picker.ordered).toEqual([]);
    });

    test('keeps models chosen while they are filtered out', () => {
        const picker = modelPicker(['gpt-6-luna']);
        picker.search = 'sol';

        expect(picker.hasMatch(['gpt-6-luna'])).toBe(false);
        expect(picker.countSelected(['gpt-6-luna', 'gpt-6.2-sol'])).toBe(1);
    });
});
