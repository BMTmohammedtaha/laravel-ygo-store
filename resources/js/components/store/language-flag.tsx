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

export default function LanguageFlag({
    language,
}: {
    language: string | null | undefined;
}) {
    if (!language) return null;

    const key = language.trim().toLowerCase();
    const code = key.split(/[-_]/)[0];
    const entry =
        flags[code] ??
        Object.values(flags).find((value) => value.name.toLowerCase() === key);

    if (!entry) return <span>{language}</span>;

    return (
        <span role="img" aria-label={entry.name} title={entry.name}>
            {entry.flag}
        </span>
    );
}
