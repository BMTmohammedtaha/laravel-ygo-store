import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useT } from '@/lib/i18n';

export type GalleryArtwork = {
    key: string;
    path: string;
    thumb_path?: string | null;
    alt?: string | null;
    is_primary?: boolean;
};

type Props = {
    artworks: GalleryArtwork[];
    fallbackPath?: string | null;
    fallbackThumbPath?: string | null;
    alt: string;
    aspect?: 'square' | 'card';
    unavailableText: string;
    className?: string;
};

export default function ArtworkGallery({
    artworks,
    fallbackPath,
    fallbackThumbPath,
    alt,
    aspect = 'square',
    unavailableText,
    className = '',
}: Props) {
    const t = useT();
    const items: GalleryArtwork[] =
        artworks.length > 0
            ? artworks
            : fallbackPath
              ? [
                    {
                        key: 'fallback',
                        path: fallbackPath,
                        thumb_path: fallbackThumbPath ?? null,
                        alt,
                    },
                ]
              : [];
    const [activeIndex, setActiveIndex] = useState(0);
    const safeActiveIndex = Math.min(
        activeIndex,
        Math.max(items.length - 1, 0),
    );
    const active = items[safeActiveIndex];
    const aspectClass = aspect === 'card' ? 'aspect-[3/4]' : 'aspect-square';

    useEffect(() => {
        setActiveIndex(0);
    }, [artworks]);

    if (!active) {
        return (
            <div
                className={`flex items-center justify-center rounded-3xl border bg-muted text-sm text-muted-foreground ${aspectClass} ${className}`}
            >
                {unavailableText}
            </div>
        );
    }

    const previous = () =>
        setActiveIndex(
            (current) => (current - 1 + items.length) % items.length,
        );
    const next = () =>
        setActiveIndex((current) => (current + 1) % items.length);

    return (
        <div className={className}>
            <div
                className={`relative overflow-hidden rounded-3xl border bg-muted ${aspectClass}`}
            >
                <img
                    src={`/storage/${active.path}`}
                    alt={active.alt || alt}
                    className={`h-full w-full ${aspect === 'card' ? 'object-cover' : 'object-contain'}`}
                />
                {items.length > 1 && (
                    <>
                        <button
                            type="button"
                            onClick={previous}
                            aria-label={t('gallery.previous_artwork')}
                            className="absolute start-3 top-1/2 -translate-y-1/2 rounded-full border bg-background/90 p-2 shadow-sm transition hover:bg-background"
                        >
                            <ChevronLeft
                                className="size-4 rtl:rotate-180"
                                aria-hidden="true"
                            />
                        </button>
                        <button
                            type="button"
                            onClick={next}
                            aria-label={t('gallery.next_artwork')}
                            className="absolute end-3 top-1/2 -translate-y-1/2 rounded-full border bg-background/90 p-2 shadow-sm transition hover:bg-background"
                        >
                            <ChevronRight
                                className="size-4 rtl:rotate-180"
                                aria-hidden="true"
                            />
                        </button>
                    </>
                )}
            </div>
            {items.length > 1 && (
                <div
                    className="mt-3 grid grid-cols-5 gap-2"
                    role="group"
                    aria-label={t('gallery.artworks')}
                >
                    {items.map((item, index) => (
                        <button
                            type="button"
                            key={item.key}
                            onClick={() => setActiveIndex(index)}
                            aria-label={t('gallery.show_artwork', {
                                index: index + 1,
                            })}
                            aria-pressed={index === safeActiveIndex}
                            className={`overflow-hidden rounded-lg border bg-muted transition ${
                                index === safeActiveIndex
                                    ? 'border-primary ring-2 ring-primary'
                                    : 'hover:border-primary/60'
                            }`}
                        >
                            <img
                                src={`/storage/${item.thumb_path || item.path}`}
                                alt=""
                                className="aspect-square w-full object-cover"
                            />
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
