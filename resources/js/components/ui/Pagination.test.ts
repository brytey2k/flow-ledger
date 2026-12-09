import { describe, expect, it } from 'vitest';
import { elements } from '@/components/ui/Pagination';

describe('elements', () => {
    it('lists every page when there are few', () => {
        expect(elements(3, 13)).toEqual([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13]);
    });

    it('opens a window at the start', () => {
        expect(elements(2, 20)).toEqual([1, 2, 3, 4, 5, 6, 7, 8, '...', 19, 20]);
    });

    it('opens a window at the end', () => {
        expect(elements(19, 20)).toEqual([1, 2, '...', 13, 14, 15, 16, 17, 18, 19, 20]);
    });

    it('slides a window around the current page', () => {
        expect(elements(10, 20)).toEqual([1, 2, '...', 7, 8, 9, 10, 11, 12, 13, '...', 19, 20]);
    });
});
