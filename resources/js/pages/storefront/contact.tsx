import { Head, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import StorefrontLayout from '@/layouts/storefront-layout';
import { useT } from '@/lib/i18n';
export default function Contact({
    defaults,
    meta,
}: {
    defaults: { name: string; email: string };
    meta: { title: string; description: string };
}) {
    const t = useT();
    const form = useForm({
        name: defaults.name,
        email: defaults.email,
        subject: '',
        message: '',
        website: '',
    });
    const [sent, setSent] = useState(false);
    const submit = (event: FormEvent) => {
        event.preventDefault();
        setSent(false);
        form.post('/contact', {
            onSuccess: () => {
                form.reset('subject', 'message', 'website');
                setSent(true);
            },
        });
    };
    return (
        <StorefrontLayout>
            <Head title={t('public.contact_title')}>
                <meta name="description" content={meta.description} />
            </Head>
            <main className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
                <p className="text-sm text-primary">
                    {t('public.contact_kicker')}
                </p>
                <h1 className="mt-2 text-4xl font-semibold">
                    {t('public.contact_title')}
                </h1>
                <p className="mt-3 text-muted-foreground">
                    {t('public.contact_intro')}
                </p>
                <form
                    onSubmit={submit}
                    className="mt-8 space-y-5 rounded-2xl border bg-card p-5 sm:p-8"
                >
                    {sent && (
                        <p
                            role="status"
                            className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900"
                        >
                            {t('public.contact_sent')}
                        </p>
                    )}
                    {(['name', 'email', 'subject'] as const).map((field) => (
                        <label
                            key={field}
                            className="block text-sm font-medium"
                        >
                            {t(
                                `public.contact_${field}` as
                                    | 'public.contact_name'
                                    | 'public.contact_email'
                                    | 'public.contact_subject',
                            )}
                            <input
                                type={field === 'email' ? 'email' : 'text'}
                                required
                                maxLength={255}
                                value={form.data[field]}
                                onChange={(event) =>
                                    form.setData(field, event.target.value)
                                }
                                className="mt-1 block w-full rounded-lg border bg-background px-3 py-2.5"
                            />
                            {form.errors[field] && (
                                <span className="mt-1 block text-xs text-destructive">
                                    {form.errors[field]}
                                </span>
                            )}
                        </label>
                    ))}
                    <label className="block text-sm font-medium">
                        {t('public.contact_message')}
                        <textarea
                            required
                            maxLength={10000}
                            rows={7}
                            value={form.data.message}
                            onChange={(event) =>
                                form.setData('message', event.target.value)
                            }
                            className="mt-1 block w-full rounded-lg border bg-background px-3 py-2.5"
                        />
                        {form.errors.message && (
                            <span className="mt-1 block text-xs text-destructive">
                                {form.errors.message}
                            </span>
                        )}
                    </label>
                    <div
                        className="absolute -left-[10000px] h-px w-px overflow-hidden"
                        aria-hidden="true"
                    >
                        <label>
                            {t('public.leave_blank')}
                            <input
                                tabIndex={-1}
                                autoComplete="off"
                                value={form.data.website}
                                onChange={(event) =>
                                    form.setData('website', event.target.value)
                                }
                            />
                        </label>
                    </div>
                    <button
                        disabled={form.processing}
                        className="rounded-full bg-primary px-6 py-3 text-sm font-semibold text-primary-foreground disabled:opacity-60"
                    >
                        {form.processing
                            ? t('public.sending')
                            : t('public.send_message')}
                    </button>
                    {Object.keys(form.errors).length > 0 && (
                        <p role="alert" className="text-sm text-destructive">
                            {t('public.check_fields')}
                        </p>
                    )}
                </form>
            </main>
        </StorefrontLayout>
    );
}
