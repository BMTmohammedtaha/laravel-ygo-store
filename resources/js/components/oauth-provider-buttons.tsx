import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

const labels: Record<string, string> = {
    google: 'Google',
    facebook: 'Facebook',
    tiktok: 'TikTok',
};

export default function OAuthProviderButtons({
    providers = [],
}: {
    providers?: string[];
}) {
    if (providers.length === 0) return null;
    return (
        <div className="grid gap-2 border-t pt-5">
            {providers.map((provider) => (
                <Button
                    key={provider}
                    asChild
                    variant="outline"
                    className="w-full"
                >
                    <Link href={`/login/oauth/${provider}`}>
                        Continue with {labels[provider] ?? provider}
                    </Link>
                </Button>
            ))}
        </div>
    );
}
