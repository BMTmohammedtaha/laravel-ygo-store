import { router, usePage } from '@inertiajs/react';
import { useT } from '@/lib/i18n';
import type { LocaleOption } from '@/types/common';

export default function LanguageSwitcher({
    compact = false,
}: {
    compact?: boolean;
}) {
    const page = usePage().props as {
        locale?: string;
        locales?: LocaleOption[];
    };
    const t = useT();
    const locales = page.locales ?? [];

    return (
        <label className="inline-flex items-center gap-2 text-sm text-muted-foreground">
            {!compact && <span>{t('language.label')}</span>}
            <select
                aria-label={t('language.label')}
                value={page.locale ?? 'en'}
                onChange={(event) =>
                    router.post(
                        '/locale',
                        { locale: event.target.value },
                        {
                            preserveScroll: true,
                            onSuccess: () => window.location.reload(),
                        },
                    )
                }
                className="rounded-md border border-input bg-background px-2 py-1.5 text-foreground"
            >
                {locales.map((locale) => (
                    <option key={locale.code} value={locale.code}>
                        {locale.native_label}
                    </option>
                ))}
            </select>
        </label>
    );
}
