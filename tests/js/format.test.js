import { describe, expect, it } from 'vitest';
import { describeCriteria } from '../../resources/js/format';

const propertyTypes = [
    { value: 'flat', label: 'Flat' },
    { value: 'semi_detached', label: 'Semi-detached' },
];

describe('describeCriteria', () => {
    it('describes a price range', () => {
        expect(describeCriteria({ min_price: 200000, max_price: 300000 })).toBe('£200,000 – £300,000');
    });

    it('describes a maximum price on its own', () => {
        expect(describeCriteria({ max_price: 300000 })).toBe('Up to £300,000');
    });

    it('describes a minimum price on its own', () => {
        expect(describeCriteria({ min_price: 200000 })).toBe('From £200,000');
    });

    it('joins every criterion in a fixed order, using the property type label', () => {
        expect(
            describeCriteria(
                { region: 'Leeds', property_type: 'semi_detached', min_bedrooms: 3, max_price: 400000 },
                propertyTypes,
            ),
        ).toBe('Up to £400,000 · 3+ beds · Semi-detached · Leeds');
    });

    it('falls back to the raw value for a property type it has no label for', () => {
        expect(describeCriteria({ property_type: 'castle' }, propertyTypes)).toBe('castle');
    });

    it('describes no criteria as any property', () => {
        expect(describeCriteria({})).toBe('Any property');
    });
});
