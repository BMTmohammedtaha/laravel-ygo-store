import { Head, Link, router } from '@inertiajs/react';
import { Heart, Loader2, Trash2 } from 'lucide-react';
import { useState } from 'react';
import AddToCartButton from '@/components/store/add-to-cart-button';
import EmptyState from '@/components/store/empty-state';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { WishlistItem } from '@/types/cart';

type Props = {
    title?: string;
    description?: string;
    items: WishlistItem[];
    wishlist_count?: number;
    wishlistCount?: number;
};

export default function AccountWishlist({
    items,
    wishlist_count,
    wishlistCount,
}: Props) {
    const [removingId, setRemovingId] = useState<number | null>(null);
    const count = wishlist_count ?? wishlistCount ?? items.length;

    const remove = (item: WishlistItem) => {
        if (removingId !== null || !item.ulid) {
            return;
        }

        setRemovingId(item.id);
        router.delete(`/account/wishlist/${item.ulid}`, {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => setRemovingId(null),
        });
    };

    return (
        <>
            <Head title="Wishlist" />
            <p className="mb-4 text-sm text-muted-foreground">
                {count} saved {count === 1 ? 'product' : 'products'}
            </p>

            {items.length === 0 ? (
                <EmptyState
                    icon={Heart}
                    title="Your wishlist is empty"
                    description="Save products you are interested in and find them here later."
                    action={
                        <Button asChild>
                            <Link href="/products">Browse products</Link>
                        </Button>
                    }
                />
            ) : (
                <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {items.map((item) => (
                        <li
                            key={item.id}
                            className={`flex flex-col overflow-hidden rounded-xl border border-border ${item.unavailable ? 'bg-muted/20' : 'bg-background'}`}
                        >
                            <div className="aspect-[4/3] bg-muted">
                                {item.image_path ? (
                                    <img
                                        src={`/storage/${item.image_path}`}
                                        alt={item.name}
                                        className="size-full object-cover"
                                    />
                                ) : (
                                    <div className="flex size-full items-center justify-center text-xs text-muted-foreground">
                                        No image
                                    </div>
                                )}
                            </div>
                            <div className="flex flex-1 flex-col gap-3 p-4">
                                <div>
                                    {item.url ? (
                                        <Link
                                            href={item.url}
                                            className="line-clamp-2 font-medium hover:underline"
                                        >
                                            {item.name}
                                        </Link>
                                    ) : (
                                        <span className="line-clamp-2 font-medium">
                                            {item.name}
                                        </span>
                                    )}
                                    {item.badges.length > 0 && (
                                        <div className="mt-2 flex flex-wrap gap-1">
                                            {item.badges.map((badge) => (
                                                <Badge
                                                    key={badge}
                                                    variant="outline"
                                                >
                                                    {badge.replaceAll('_', ' ')}
                                                </Badge>
                                            ))}
                                        </div>
                                    )}
                                </div>

                                <div className="flex items-center justify-between gap-2">
                                    <span className="font-semibold">
                                        {item.price_formatted ?? '—'}
                                    </span>
                                    <Badge
                                        variant="outline"
                                        className={
                                            item.availability === 'available'
                                                ? 'border-success/30 bg-success/10 text-success'
                                                : item.availability ===
                                                    'out_of_stock'
                                                  ? 'border-warning/30 bg-warning/10 text-warning'
                                                  : 'border-border bg-muted text-muted-foreground'
                                        }
                                    >
                                        {item.availability === 'available'
                                            ? 'In stock'
                                            : item.availability ===
                                                'out_of_stock'
                                              ? 'Out of stock'
                                              : 'No longer available'}
                                    </Badge>
                                </div>

                                <div className="mt-auto flex flex-col gap-2 sm:flex-row">
                                    {item.can_add_to_cart && (
                                        <AddToCartButton
                                            compact
                                            className="flex-1"
                                            product={{
                                                id: item.product_id,
                                                name: item.name,
                                                stock_quantity:
                                                    item.stock_quantity,
                                                is_purchasable:
                                                    item.can_add_to_cart,
                                            }}
                                        />
                                    )}
                                    <Button
                                        type="button"
                                        variant="outline"
                                        className="sm:w-auto"
                                        aria-label={`Remove ${item.name} from wishlist`}
                                        disabled={removingId !== null}
                                        onClick={() => remove(item)}
                                    >
                                        {removingId === item.id ? (
                                            <Loader2 className="size-4 animate-spin" />
                                        ) : (
                                            <Trash2 className="size-4" />
                                        )}
                                        Remove
                                    </Button>
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
