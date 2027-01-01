import { Link, usePage } from '@inertiajs/react';
import { ShoppingCart } from 'lucide-react';
import { FormEvent, ReactNode, useEffect, useRef, useState } from 'react';
import LanguageSwitcher from '@/components/language-switcher';
import { useCart } from '@/hooks/use-cart';
import { useT } from '@/lib/i18n';

type Suggestion = { type: string; name: string; subtitle: string; url: string };

export default function StorefrontLayout({
    children,
}: {
    children: ReactNode;
}) {
    const { auth, store } = usePage().props as {
        auth: {
            user: { name: string } | null;
            permissions?: Record<string, boolean>;
        };
        store: { name?: string };
    };
    const { count: cartCount } = useCart();
    const t = useT();
    const [query, setQuery] = useState('');
    const [suggestions, setSuggestions] = useState<Suggestion[]>([]);
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);
    const [menuOpen, setMenuOpen] = useState(false);
    const input = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (query.trim().length < 2) {
            setSuggestions([]);
            return;
        }
        const controller = new AbortController();
        const timer = window.setTimeout(() => {
            fetch(`/search/suggestions?q=${encodeURIComponent(query)}`, {
                signal: controller.signal,
                headers: { Accept: 'application/json' },
            })
                .then((response) => response.json())
                .then((result) => setSuggestions(result.suggestions ?? []))
                .catch(() => undefined);
        }, 250);
        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [query]);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        window.location.assign(`/search?q=${encodeURIComponent(query)}`);
    };

    return (
        <div className="min-h-screen bg-background text-foreground">
            <header className="sticky top-0 z-30 border-b bg-background/95 backdrop-blur">
                <div className="mx-auto flex max-w-7xl flex-wrap items-center gap-4 px-4 py-3 sm:px-6">
                    <Link href="/" className="text-lg font-bold tracking-tight">
                        {store?.name || t('store.default_name')}
                    </Link>
                    <form
                        onSubmit={submit}
                        className="relative order-3 w-full sm:order-none sm:ms-auto sm:max-w-md"
                    >
                        <label htmlFor="store-search" className="sr-only">
                            {t('nav.search')}
                        </label>
                        <input
                            id="store-search"
                            ref={input}
                            value={query}
                            onChange={(event) => {
                                setQuery(event.target.value);
                                setOpen(true);
                                setActive(-1);
                            }}
                            onFocus={() => setOpen(true)}
                            onBlur={() =>
                                window.setTimeout(() => setOpen(false), 150)
                            }
                            onKeyDown={(event) => {
                                if (event.key === 'ArrowDown') {
                                    event.preventDefault();
                                    setActive((value) =>
                                        Math.min(
                                            value + 1,
                                            suggestions.length - 1,
                                        ),
                                    );
                                }
                                if (event.key === 'ArrowUp') {
                                    event.preventDefault();
                                    setActive((value) =>
                                        Math.max(value - 1, 0),
                                    );
                                }
                                if (event.key === 'Escape') setOpen(false);
                                if (
                                    event.key === 'Enter' &&
                                    active >= 0 &&
                                    suggestions[active]
                                ) {
                                    event.preventDefault();
                                    window.location.assign(
                                        suggestions[active].url,
                                    );
                                }
                            }}
                            role="combobox"
                            aria-expanded={open && suggestions.length > 0}
                            aria-controls="store-search-suggestions"
                            aria-autocomplete="list"
                            placeholder={t('nav.search_placeholder')}
                            className="w-full rounded-full border bg-muted/40 px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-ring"
                        />
                        {open && suggestions.length > 0 && (
                            <ul
                                id="store-search-suggestions"
                                role="listbox"
                                className="absolute top-full right-0 left-0 mt-2 overflow-hidden rounded-xl border bg-popover p-1 shadow-xl"
                            >
                                {suggestions.map((item, index) => (
                                    <li
                                        key={`${item.type}-${item.url}`}
                                        role="option"
                                        aria-selected={active === index}
                                    >
                                        <Link
                                            href={item.url}
                                            className={`block rounded-lg px-3 py-2 ${active === index ? 'bg-accent' : 'hover:bg-muted'}`}
                                        >
                                            <span className="block text-sm font-medium">
                                                {item.name}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {item.type.toLowerCase() ===
                                                'card'
                                                    ? t('public.cards')
                                                    : item.type.toLowerCase() ===
                                                        'product'
                                                      ? t('public.products')
                                                      : item.type}{' '}
                                                · {item.subtitle}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </form>
                    <div className="ms-auto flex items-center gap-3 text-sm sm:ms-0">
                        <LanguageSwitcher compact />
                        <Link
                            href="/cart"
                            aria-label={t('cart.header_label', {
                                count: cartCount,
                            })}
                            className="relative inline-flex size-9 items-center justify-center rounded-md hover:bg-accent"
                        >
                            <ShoppingCart
                                className="size-5"
                                aria-hidden="true"
                            />
                            {cartCount > 0 && (
                                <span
                                    aria-live="polite"
                                    className="absolute -top-1 -right-1 flex min-w-5 items-center justify-center rounded-full bg-primary px-1 text-[10px] leading-5 font-semibold text-primary-foreground"
                                >
                                    {cartCount > 99 ? '99+' : cartCount}
                                </span>
                            )}
                        </Link>
                        {auth.user ? (
                            <>
                                <Link
                                    href="/settings/profile"
                                    className="hover:underline"
                                >
                                    {auth.user.name}
                                </Link>
                                {auth.permissions?.['admin.access'] && (
                                    <Link
                                        href="/admin"
                                        className="hidden hover:underline sm:inline-flex"
                                    >
                                        {t('nav.admin')}
                                    </Link>
                                )}
                            </>
                        ) : (
                            <>
                                <Link href="/login" className="hover:underline">
                                    {t('nav.sign_in')}
                                </Link>
                                <Link
                                    href="/register"
                                    className="hidden rounded-full bg-primary px-4 py-2 text-primary-foreground sm:inline-flex"
                                >
                                    {t('common.create')}
                                </Link>
                            </>
                        )}
                    </div>
                    <button
                        className="ms-auto rounded-md border px-3 py-2 text-sm sm:hidden"
                        aria-expanded={menuOpen}
                        aria-controls="store-nav"
                        onClick={() => setMenuOpen((value) => !value)}
                    >
                        {t('nav.open_navigation')}
                    </button>
                </div>
                <nav
                    id="store-nav"
                    className={`${menuOpen ? 'block' : 'hidden'} border-t sm:block`}
                    aria-label={t('nav.main_navigation')}
                >
                    <div className="mx-auto flex max-w-7xl flex-wrap gap-x-6 gap-y-2 px-4 py-3 text-sm sm:px-6">
                        {[
                            [t('nav.shop'), '/products'],
                            [t('nav.singles'), '/singles'],
                            [t('nav.decks'), '/decks'],
                            [t('nav.product_sets'), '/sets'],
                            [t('nav.sealed'), '/sealed'],
                            [t('nav.lots'), '/lots'],
                            [t('nav.playmats'), '/playmats'],
                            [t('nav.sleeves'), '/sleeves'],
                            [t('nav.accessories'), '/accessories'],
                            [t('nav.cards'), '/cards'],
                            [t('nav.card_sets'), '/card-sets'],
                            [t('nav.advanced_search'), '/advanced-search'],
                            [t('nav.contact'), '/contact'],
                        ].map(([label, href]) => (
                            <Link
                                key={href}
                                href={href}
                                className="text-muted-foreground hover:text-foreground"
                            >
                                {label}
                            </Link>
                        ))}
                    </div>
                </nav>
            </header>
            {children}
            <footer className="mt-20 border-t bg-muted/30">
                <div className="mx-auto grid max-w-7xl gap-8 px-4 py-10 text-sm sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
                    <div>
                        <Link href="/" className="font-semibold">
                            {store?.name || t('store.default_name')}
                        </Link>
                        <p className="mt-2 max-w-xs text-muted-foreground">
                            {t('footer.store_description')}
                        </p>
                    </div>
                    <div>
                        <p className="font-medium">{t('nav.shop')}</p>
                        <div className="mt-3 grid gap-2 text-muted-foreground">
                            <Link href="/singles">{t('nav.singles')}</Link>
                            <Link href="/sealed">
                                {t('footer.sealed_products')}
                            </Link>
                            <Link href="/card-sets">{t('nav.card_sets')}</Link>
                        </div>
                    </div>
                    <div>
                        <p className="font-medium">{t('nav.information')}</p>
                        <div className="mt-3 grid gap-2 text-muted-foreground">
                            <Link href="/about">{t('footer.about')}</Link>
                            <Link href="/faq">{t('footer.faq')}</Link>
                            <Link href="/contact">{t('footer.contact')}</Link>
                        </div>
                    </div>
                    <div>
                        <p className="font-medium">{t('nav.policies')}</p>
                        <div className="mt-3 grid gap-2 text-muted-foreground">
                            <Link href="/shipping-policy">
                                {t('footer.shipping')}
                            </Link>
                            <Link href="/return-policy">
                                {t('footer.returns')}
                            </Link>
                            <Link href="/privacy-policy">
                                {t('footer.privacy')}
                            </Link>
                            <Link href="/terms">{t('footer.terms')}</Link>
                        </div>
                    </div>
                </div>
                <div className="border-t py-4 text-center text-xs text-muted-foreground">
                    <div className="mb-2">
                        <LanguageSwitcher />
                    </div>
                    © {new Date().getFullYear()}{' '}
                    {store?.name || t('store.default_name')}
                </div>
            </footer>
        </div>
    );
}
