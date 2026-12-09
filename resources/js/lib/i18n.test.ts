import { describe, expect, test } from 'vitest';
import { activeLocale, loadLocale, translate, translateChoice, type Messages } from './i18n';

const messages: Messages = {
    'common.greeting': 'Hello, :name!',
    'common.shout': ':NAME and :Name and :name',
    'common.counts': ':count of :countries',
    'levels.count': ':count Level|:count Levels',
    'payments.count': '{0} No payments|{1} 1 payment|[2,*] :count payments',
    'auth.throttle': '{1} Try again in a minute.|[2,*] Try again in :minutes minutes.',
    'ar.items': 'zero|one|two|few|many|other',
};

describe('translate', () => {
    test('replaces placeholders', () => {
        expect(translate(messages, 'common.greeting', { name: 'Ama' })).toBe('Hello, Ama!');
    });

    test('upper-cases and capitalises like Laravel', () => {
        expect(translate(messages, 'common.shout', { name: 'kofi' })).toBe('KOFI and Kofi and kofi');
    });

    test('replaces the longer placeholder first', () => {
        expect(translate(messages, 'common.counts', { count: 2, countries: 5 })).toBe('2 of 5');
    });

    test('returns the key when there is no line', () => {
        expect(translate(messages, 'common.missing')).toBe('common.missing');
    });
});

describe('translateChoice', () => {
    test('picks the singular or plural form', () => {
        expect(translateChoice(messages, 'en', 'levels.count', 1)).toBe('1 Level');
        expect(translateChoice(messages, 'en', 'levels.count', 0)).toBe('0 Levels');
        expect(translateChoice(messages, 'en', 'levels.count', 7)).toBe('7 Levels');
    });

    test('prefers explicit counts and ranges', () => {
        expect(translateChoice(messages, 'en', 'payments.count', 0)).toBe('No payments');
        expect(translateChoice(messages, 'en', 'payments.count', 1)).toBe('1 payment');
        expect(translateChoice(messages, 'en', 'payments.count', 12)).toBe('12 payments');
        expect(translateChoice(messages, 'en', 'auth.throttle', 3, { minutes: 3 })).toBe('Try again in 3 minutes.');
    });

    test('treats zero as singular in French', () => {
        expect(translateChoice(messages, 'fr', 'levels.count', 0)).toBe('0 Level');
    });

    test('uses one form in Chinese', () => {
        expect(translateChoice(messages, 'zh', 'levels.count', 5)).toBe('5 Level');
    });

    test('follows the six Arabic plural forms', () => {
        const forms = [0, 1, 2, 3, 11, 100, 103, 111].map((count) => translateChoice(messages, 'ar', 'ar.items', count));

        expect(forms).toEqual(['zero', 'one', 'two', 'few', 'many', 'other', 'few', 'many']);
    });

    test('sets :count itself', () => {
        expect(translateChoice(messages, 'en', 'levels.count', 4, { count: 99 })).toBe('4 Levels');
    });
});

describe('loadLocale', () => {
    test('switching back to a language loaded before makes it current again', async () => {
        await loadLocale('en');
        await loadLocale('ar');
        expect(activeLocale()).toBe('ar');

        await loadLocale('en');
        expect(activeLocale()).toBe('en');
    });

    test('when two switches overlap, the later one wins', async () => {
        await loadLocale('en');

        const first = loadLocale('fr');
        const second = loadLocale('de');
        await Promise.all([first, second]);

        expect(activeLocale()).toBe('de');
    });
});
