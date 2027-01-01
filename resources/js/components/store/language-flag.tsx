import { useT } from '@/lib/i18n';
import type { TranslationKey } from '@/i18n/catalogs';

const flags: Record<string, { flag: string; name: string }> = {
    en: { flag: '🇬🇧', name: 'English' },
    fr: { flag: '🇫🇷', name: 'French' },
    de: { flag: '🇩🇪', name: 'German' },
    it: { flag: '🇮🇹', name: 'Italian' },
    pt: { flag: '🇵🇹', name: 'Portuguese' },
    es: { flag: '🇪🇸', name: 'Spanish' },
    ja: { flag: '🇯🇵', name: 'Japanese' },
    ko: { flag: '🇰🇷', name: 'Korean' },
};

const languageNameKeys: Record<string, TranslationKey> = {
    en: 'language.english',
    english: 'language.english',
    fr: 'language.french',
    french: 'language.french',
    de: 'language.german',
    german: 'language.german',
    it: 'language.italian',
    italian: 'language.italian',
    pt: 'language.portuguese',
    portuguese: 'language.portuguese',
    es: 'language.spanish',
    spanish: 'language.spanish',
    ja: 'language.japanese',
    japanese: 'language.japanese',
    ko: 'language.korean',
    korean: 'language.korean',
};

export default function LanguageFlag({
    language,
}: {
    language: string | null | undefined;
}) {
    const t = useT();
    if (!language) return null;

    const key = language.trim().toLowerCase();
    const code = key.split(/[-_]/)[0];
    const entry =
        flags[code] ??
        Object.values(flags).find((value) => value.name.toLowerCase() === key);

    if (!entry) return <span>{language}</span>;

    const translatedName = t(
        languageNameKeys[code] ?? languageNameKeys[entry.name.toLowerCase()],
    );

    return (
        <span role="img" aria-label={translatedName} title={translatedName}>
            {entry.flag}
        </span>
    );
}
