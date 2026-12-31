import { cn } from '@/lib/utils';

export type RarityValue =
    | { name: string; abbreviation?: string | null }
    | string
    | null;

const styles: Record<string, { code: string; tone: string }> = {
    common: {
        code: 'C',
        tone: 'from-slate-500 to-slate-700 text-white ring-slate-300',
    },
    'short print': {
        code: 'SP',
        tone: 'from-cyan-500 to-blue-700 text-white ring-cyan-300',
    },
    'super short print': {
        code: 'SSP',
        tone: 'from-sky-400 to-indigo-700 text-white ring-sky-300',
    },
    rare: {
        code: 'R',
        tone: 'from-slate-200 to-slate-400 text-slate-900 ring-slate-400',
    },
    'super rare': {
        code: 'SR',
        tone: 'from-sky-400 to-blue-700 text-white ring-blue-300',
    },
    'ultra rare': {
        code: 'UR',
        tone: 'from-amber-300 to-yellow-600 text-amber-950 ring-yellow-300',
    },
    'secret rare': {
        code: 'SCR',
        tone: 'from-fuchsia-400 via-violet-500 to-cyan-400 text-white ring-fuchsia-300',
    },
    'ultimate rare': {
        code: 'ULT',
        tone: 'from-amber-400 via-orange-600 to-rose-700 text-white ring-amber-300',
    },
    'ghost rare': {
        code: 'GR',
        tone: 'from-slate-100 via-cyan-100 to-slate-300 text-slate-800 ring-cyan-200',
    },
    'gold rare': {
        code: 'G',
        tone: 'from-yellow-300 to-amber-600 text-amber-950 ring-yellow-300',
    },
    'platinum rare': {
        code: 'PL',
        tone: 'from-slate-200 via-white to-slate-500 text-slate-900 ring-slate-300',
    },
    "collector's rare": {
        code: 'CR',
        tone: 'from-rose-400 via-amber-300 to-rose-600 text-rose-950 ring-rose-300',
    },
    'prismatic secret rare': {
        code: 'PSR',
        tone: 'from-pink-400 via-cyan-300 to-violet-600 text-white ring-cyan-300',
    },
    'starlight rare': {
        code: 'SLR',
        tone: 'from-indigo-300 via-sky-100 to-violet-400 text-indigo-950 ring-indigo-200',
    },
    'quarter century secret rare': {
        code: 'QCR',
        tone: 'from-amber-300 via-yellow-100 to-amber-500 text-amber-950 ring-amber-200',
    },
};

export function RarityBadge({
    rarity,
    className,
}: {
    rarity: RarityValue;
    className?: string;
}) {
    if (!rarity) return null;
    const name = typeof rarity === 'string' ? rarity : rarity.name;
    const rarityStyle = styles[name.trim().toLowerCase()];
    const fallback =
        typeof rarity === 'string' ? undefined : rarity.abbreviation;
    const code =
        rarityStyle?.code ??
        (fallback
            ? fallback.slice(0, 3).toUpperCase()
            : name.slice(0, 3).toUpperCase());

    return (
        <span
            aria-label={name}
            title={name}
            className={cn(
                'inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br px-1 text-[10px] font-black tracking-tight shadow-sm ring-1 ring-inset',
                rarityStyle?.tone ??
                    'from-gold to-amber-700 text-white ring-gold/40',
                className,
            )}
        >
            {code}
        </span>
    );
}

export default RarityBadge;
