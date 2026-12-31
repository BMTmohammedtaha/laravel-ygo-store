import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import { PriceDisplay } from '../../resources/js/components/store/price-display';

describe('PriceDisplay', () => {
    it('renders the current price and a higher original price accessibly', () => {
        render(
            <PriceDisplay
                priceCents={1250}
                originalPriceCents={2000}
                currency="DZD"
                locale="en-US"
            />,
        );

        expect(screen.getByText(/DZD\s*12\.5/)).toBeInTheDocument();
        expect(screen.getByText('Original price')).toBeInTheDocument();
        expect(screen.getByText(/DZD\s*20/)).toBeInTheDocument();
    });

    it('does not show an original price when it is absent or not higher', () => {
        const { rerender } = render(
            <PriceDisplay priceCents={0} currency="DZD" locale="en-US" />,
        );

        expect(screen.queryByText('Original price')).not.toBeInTheDocument();
        rerender(
            <PriceDisplay
                priceCents={1000}
                originalPriceCents={1000}
                currency="DZD"
                locale="en-US"
            />,
        );
        expect(screen.queryByText('Original price')).not.toBeInTheDocument();
    });
});
