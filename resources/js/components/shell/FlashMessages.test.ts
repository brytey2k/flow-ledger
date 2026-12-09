import { describe, expect, it } from 'vitest';
import { errorMessages } from './FlashMessages';

describe('errorMessages', () => {
    it('lists plain field errors once each', () => {
        expect(errorMessages({ name: 'Name is required.', code: 'Name is required.', email: 'Bad email.' })).toEqual([
            'Name is required.',
            'Bad email.',
        ]);
    });

    it('flattens errors nested under an error bag', () => {
        expect(errorMessages({ thresholds: { amount: 'Amount is required.' }, name: 'Name is required.' })).toEqual([
            'Amount is required.',
            'Name is required.',
        ]);
    });

    it('returns nothing without errors', () => {
        expect(errorMessages(undefined)).toEqual([]);
    });
});
