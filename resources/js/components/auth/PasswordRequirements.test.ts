import { describe, expect, it } from 'vitest';
import { passwordChecks } from '@/components/auth/PasswordRequirements';

const met = (password: string, confirmation: string | null = null) =>
    Object.fromEntries(passwordChecks(password, confirmation).map(({ requirement, met }) => [requirement, met]));

describe('passwordChecks', () => {
    it('meets every rule with a strong password', () => {
        expect(met('Abcdefghij1!')).toEqual({ length: true, lower: true, upper: true, number: true, symbol: true });
    });

    it('fails each rule a weak password breaks, as Password::defaults() does', () => {
        expect(met('Abcdefghij1').symbol).toBe(false);
        expect(met('abcdefghij1!').upper).toBe(false);
        expect(met('ABCDEFGHIJ1!').lower).toBe(false);
        expect(met('Abcdefghijk!').number).toBe(false);
        expect(met('Abcdef1!').length).toBe(false);
    });

    it('counts characters, not bytes, for the length', () => {
        expect(met('Éééééééééé1!').length).toBe(true);
    });

    it('checks the confirmation only when there is one', () => {
        expect(met('Abcdefghij1!')).not.toHaveProperty('match');
        expect(met('Abcdefghij1!', 'Abcdefghij1!').match).toBe(true);
        expect(met('Abcdefghij1!', 'Abcdefghij1?').match).toBe(false);
        expect(met('', '').match).toBe(false);
    });
});
