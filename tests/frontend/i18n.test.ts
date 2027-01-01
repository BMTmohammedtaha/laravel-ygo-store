import { describe, expect, it } from 'vitest';
import { catalogs } from '@/i18n/catalogs';
import { translate } from '@/lib/i18n';

describe('translation catalogs', () => {
    it('keeps the supported locale catalogs aligned with English', () => {
        const keys = Object.keys(catalogs.en).sort();

        expect(Object.keys(catalogs.fr).sort()).toEqual(keys);
        expect(Object.keys(catalogs.ar).sort()).toEqual(keys);
    });

    it('falls back to English for an unknown locale', () => {
        expect(translate('checkout.order_note', 'en', {})).toBe(
            'Order note (optional)',
        );
        expect(translate('checkout.order_note', 'xx', {})).toBe(
            'Order note (optional)',
        );
    });
});
