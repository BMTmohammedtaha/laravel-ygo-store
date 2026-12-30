import { Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

const fallbackTitles: Record<number, string> = {
    403: 'Access Denied',
    404: 'Page Not Found',
    419: 'Page Expired',
    429: 'Too Many Requests',
    500: 'Server Error',
    503: 'Service Unavailable',
};

const fallbackMessages: Record<number, string> = {
    403: "You don't have permission to access this page.",
    404: "The page you're looking for doesn't exist.",
    419: 'Your session has expired. Please refresh the page.',
    429: 'Too many requests. Please slow down.',
    500: 'Something went wrong on our side. Please try again later.',
    503: 'The service is temporarily unavailable. Please try again later.',
};

export default function Error({
    status,
    title,
    message,
}: {
    status: number;
    title?: string;
    message?: string;
}) {
    const pageTitle = title || fallbackTitles[status] || 'Error';
    const body =
        message || fallbackMessages[status] || 'An unexpected error occurred.';

    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-background p-6">
            <Head title={pageTitle} />

            <div className="w-full max-w-md text-center">
                <p className="text-6xl font-semibold tracking-tight text-primary">
                    {status}
                </p>
                <h1 className="mt-4 text-2xl font-semibold tracking-tight">
                    {pageTitle}
                </h1>
                <p className="mt-2 text-sm text-muted-foreground">{body}</p>

                <div className="mt-8 flex flex-col justify-center gap-2 sm:flex-row">
                    <Button asChild>
                        <Link href={home()}>Back to home</Link>
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => window.history.back()}
                    >
                        Go back
                    </Button>
                </div>
            </div>
        </div>
    );
}
