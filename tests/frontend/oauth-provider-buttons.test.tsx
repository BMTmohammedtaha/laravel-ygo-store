import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import OAuthProviderButtons from '@/components/oauth-provider-buttons';

describe('OAuthProviderButtons', () => {
    it('renders each provider as a full button link', () => {
        render(<OAuthProviderButtons providers={['google', 'tiktok']} />);

        const google = screen.getByRole('link', {
            name: 'Continue with Google',
        });
        const tiktok = screen.getByRole('link', {
            name: 'Continue with TikTok',
        });

        expect(google).toHaveAttribute('href', '/login/oauth/google');
        expect(tiktok).toHaveAttribute('href', '/login/oauth/tiktok');
        expect(google.querySelector('button')).toBeNull();
    });

    it('renders nothing when no providers are enabled', () => {
        const { container } = render(<OAuthProviderButtons providers={[]} />);

        expect(container).toBeEmptyDOMElement();
    });
});
