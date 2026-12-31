import { ArrowDown, ArrowUp, Search, X } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { StatusBadge } from '@/components/status-badge';

export type PickedProduct = {
    id: number;
    ulid: string;
    name: string;
    sku: string;
    status: string;
};

type Props = {
    selected: PickedProduct[];
    onChange: (products: PickedProduct[]) => void;
    max?: number;
    allowReorder?: boolean;
    label?: string;
    helperText?: string;
};

export function ProductPicker({
    selected,
    onChange,
    max = 24,
    allowReorder = false,
    label = 'Products',
    helperText,
}: Props) {
    const inputId = useId();
    const listId = useId();
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<PickedProduct[]>([]);
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [activeIndex, setActiveIndex] = useState(-1);
    const containerRef = useRef<HTMLDivElement>(null);

    const selectedIds = new Set(selected.map((p) => p.id));

    useEffect(() => {
        if (!open) {
            return;
        }

        const controller = new AbortController();
        const timer = window.setTimeout(async () => {
            setLoading(true);
            setError(null);
            try {
                const params = new URLSearchParams();
                if (query.trim() !== '') {
                    params.set('q', query.trim());
                }
                const response = await fetch(
                    `/admin/products/lookup?${params.toString()}`,
                    {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    },
                );
                if (!response.ok) {
                    throw new Error('Could not load products.');
                }
                const payload = (await response.json()) as {
                    data: PickedProduct[];
                };
                setResults(payload.data ?? []);
                setActiveIndex(payload.data.length > 0 ? 0 : -1);
            } catch (err) {
                if (err instanceof DOMException && err.name === 'AbortError') {
                    return;
                }
                setError('Unable to search products right now.');
            } finally {
                setLoading(false);
            }
        }, 200);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query, open]);

    useEffect(() => {
        const handleClickOutside = (event: MouseEvent) => {
            if (
                containerRef.current &&
                !containerRef.current.contains(event.target as Node)
            ) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () =>
            document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    const addProduct = (product: PickedProduct) => {
        if (selectedIds.has(product.id) || selected.length >= max) {
            return;
        }
        onChange([...selected, product]);
        setQuery('');
    };

    const removeProduct = (id: number) => {
        onChange(selected.filter((p) => p.id !== id));
    };

    const moveProduct = (index: number, direction: -1 | 1) => {
        const nextIndex = index + direction;
        if (nextIndex < 0 || nextIndex >= selected.length) {
            return;
        }
        const copy = [...selected];
        const [item] = copy.splice(index, 1);
        copy.splice(nextIndex, 0, item);
        onChange(copy);
    };

    const availableResults = results.filter((p) => !selectedIds.has(p.id));

    return (
        <div ref={containerRef} className="space-y-2">
            <label htmlFor={inputId} className="text-sm font-medium">
                {label}
            </label>

            <div className="relative">
                <div className="relative">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        id={inputId}
                        role="combobox"
                        aria-expanded={open}
                        aria-controls={listId}
                        aria-autocomplete="list"
                        aria-activedescendant={
                            open &&
                            activeIndex >= 0 &&
                            availableResults[activeIndex]
                                ? `${listId}-opt-${availableResults[activeIndex].id}`
                                : undefined
                        }
                        value={query}
                        onFocus={() => setOpen(true)}
                        onChange={(e) => {
                            setQuery(e.target.value);
                            setOpen(true);
                        }}
                        onKeyDown={(e) => {
                            if (e.key === 'ArrowDown') {
                                e.preventDefault();
                                setOpen(true);
                                setActiveIndex((prev) =>
                                    Math.min(
                                        prev + 1,
                                        availableResults.length - 1,
                                    ),
                                );
                            } else if (e.key === 'ArrowUp') {
                                e.preventDefault();
                                setActiveIndex((prev) => Math.max(prev - 1, 0));
                            } else if (
                                e.key === 'Enter' &&
                                open &&
                                activeIndex >= 0 &&
                                availableResults[activeIndex]
                            ) {
                                e.preventDefault();
                                addProduct(availableResults[activeIndex]);
                            } else if (e.key === 'Escape') {
                                setOpen(false);
                            }
                        }}
                        placeholder="Search products by name or SKU…"
                        className="pl-9"
                        disabled={selected.length >= max}
                    />
                </div>

                {open && (
                    <ul
                        id={listId}
                        role="listbox"
                        className="absolute z-20 mt-1 max-h-64 w-full overflow-auto rounded-md border bg-popover p-1 shadow-md"
                    >
                        {loading && (
                            <li className="px-3 py-2 text-sm text-muted-foreground">
                                Searching…
                            </li>
                        )}
                        {!loading && error && (
                            <li className="px-3 py-2 text-sm text-destructive">
                                {error}
                            </li>
                        )}
                        {!loading &&
                            !error &&
                            availableResults.length === 0 && (
                                <li className="px-3 py-2 text-sm text-muted-foreground">
                                    No matching products found.
                                </li>
                            )}
                        {!loading &&
                            !error &&
                            availableResults.map((product, index) => (
                                <li
                                    key={product.id}
                                    id={`${listId}-opt-${product.id}`}
                                    role="option"
                                    aria-selected={index === activeIndex}
                                    className={`flex cursor-pointer items-center justify-between gap-2 rounded px-3 py-2 text-sm ${
                                        index === activeIndex
                                            ? 'bg-accent text-accent-foreground'
                                            : 'hover:bg-accent/60'
                                    }`}
                                    onMouseDown={(e) => {
                                        e.preventDefault();
                                        addProduct(product);
                                    }}
                                >
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            {product.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {product.sku}
                                        </p>
                                    </div>
                                    <StatusBadge status={product.status} />
                                </li>
                            ))}
                    </ul>
                )}
            </div>

            {helperText && (
                <p className="text-xs text-muted-foreground">{helperText}</p>
            )}

            {selected.length > 0 && (
                <ul className="divide-y rounded-md border">
                    {selected.map((product, index) => (
                        <li
                            key={product.id}
                            className="flex items-center justify-between gap-3 px-3 py-2 text-sm"
                        >
                            <div className="min-w-0">
                                <p className="truncate font-medium">
                                    {product.name}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {product.sku}
                                </p>
                            </div>
                            <div className="flex shrink-0 items-center gap-1">
                                <StatusBadge status={product.status} />
                                {allowReorder && (
                                    <>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-7"
                                            disabled={index === 0}
                                            aria-label={`Move ${product.name} up`}
                                            onClick={() =>
                                                moveProduct(index, -1)
                                            }
                                        >
                                            <ArrowUp className="size-3.5" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="size-7"
                                            disabled={
                                                index === selected.length - 1
                                            }
                                            aria-label={`Move ${product.name} down`}
                                            onClick={() =>
                                                moveProduct(index, 1)
                                            }
                                        >
                                            <ArrowDown className="size-3.5" />
                                        </Button>
                                    </>
                                )}
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="size-7"
                                    aria-label={`Remove ${product.name}`}
                                    onClick={() => removeProduct(product.id)}
                                >
                                    <X className="size-3.5" />
                                </Button>
                            </div>
                        </li>
                    ))}
                </ul>
            )}

            <p className="text-xs text-muted-foreground">
                {selected.length} / {max} selected
            </p>
        </div>
    );
}
