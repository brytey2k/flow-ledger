import { describe, expect, test } from 'vitest';
import { animatesPageChange } from './page-transitions';

const current = 'http://ui.church.test/members?page=2';

describe('animatesPageChange', () => {
    test('animates a link to another page', () => {
        expect(animatesPageChange('http://ui.church.test/families', { method: 'get', viewTransition: false }, current)).toBe(true);
    });

    test('animates a relative link to another page', () => {
        expect(animatesPageChange('/members/12', {}, current)).toBe(true);
    });

    test('keeps another page, filter or anchor of the same list instant', () => {
        expect(animatesPageChange('http://ui.church.test/members?page=3', { method: 'get' }, current)).toBe(false);
        expect(animatesPageChange('/members?search=ama', {}, current)).toBe(false);
        expect(animatesPageChange('/members#top', {}, current)).toBe(false);
    });

    test('keeps form submits instant', () => {
        expect(animatesPageChange('/families', { method: 'post' }, current)).toBe(false);
        expect(animatesPageChange('/members/12', { method: 'put' }, current)).toBe(false);
        expect(animatesPageChange('/members/12', { method: 'delete' }, current)).toBe(false);
    });

    test('keeps partial reloads and prefetches instant', () => {
        expect(animatesPageChange('/families', { only: ['families'] }, current)).toBe(false);
        expect(animatesPageChange('/families', { except: ['stats'] }, current)).toBe(false);
        expect(animatesPageChange('/families', { prefetch: true }, current)).toBe(false);
    });

    test('leaves a visit that passes its own transition callback alone', () => {
        expect(animatesPageChange('/families', { viewTransition: () => undefined }, current)).toBe(false);
    });

    test('does not animate a visit to another host', () => {
        expect(animatesPageChange('http://church.test/landlord/sys-admin/tenants', {}, current)).toBe(false);
    });
});
