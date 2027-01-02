import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';
import BulkCreatePage from '@/pages/admin/products/bulk-create';

const postMock = vi.hoisted(() => vi.fn());

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({ children, ...props }: { children?: React.ReactNode }) => (
        <a {...props}>{children}</a>
    ),
    router: {
        post: postMock,
        reload: vi.fn(),
    },
    usePage: () => ({
        props: {
            errors: {},
            locale: 'en',
        },
    }),
}));

describe('BulkCreatePage', () => {
    it('resets the form to one empty row after queueing succeeds', async () => {
        postMock.mockImplementation((_url, _data, options) => {
            options?.onSuccess?.();
        });

        render(
            <BulkCreatePage
                statuses={{ draft: 'Draft', active: 'Active' }}
                languages={[{ id: 1, name: 'English', code: 'en' }]}
                defaultStatus="draft"
                batches={[]}
            />,
        );

        fireEvent.click(screen.getByRole('button', { name: 'Add row' }));
        expect(screen.getAllByPlaceholderText('SDK-EN009')).toHaveLength(2);

        fireEvent.change(screen.getAllByPlaceholderText('SDK-EN009')[0], {
            target: { value: 'LCKC-EN008' },
        });
        fireEvent.click(
            screen.getByRole('button', { name: 'Queue bulk create' }),
        );

        await waitFor(() => {
            expect(screen.getAllByPlaceholderText('SDK-EN009')).toHaveLength(1);
        });
        expect(screen.getByPlaceholderText('SDK-EN009')).toHaveValue('');
    });
});
