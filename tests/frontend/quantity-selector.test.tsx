import { fireEvent, render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vitest';
import { QuantitySelector } from '../../resources/js/components/store/quantity-selector';

describe('QuantitySelector', () => {
    it('clamps button changes to the configured minimum and maximum', async () => {
        const user = userEvent.setup();
        const onChange = vi.fn();
        render(
            <QuantitySelector value={2} min={1} max={3} onChange={onChange} />,
        );

        await user.click(
            screen.getByRole('button', { name: 'Increase quantity' }),
        );
        expect(onChange).toHaveBeenLastCalledWith(3);
        await user.click(
            screen.getByRole('button', { name: 'Decrease quantity' }),
        );
        expect(onChange).toHaveBeenLastCalledWith(1);
    });

    it('commits and clamps typed values on blur', () => {
        const onChange = vi.fn();
        render(
            <QuantitySelector value={2} min={1} max={5} onChange={onChange} />,
        );

        const input = screen.getByRole('spinbutton', { name: 'Quantity' });
        fireEvent.change(input, { target: { value: '99' } });
        fireEvent.blur(input);

        expect(onChange).toHaveBeenLastCalledWith(5);
        expect(input).toHaveValue(5);
    });
});
