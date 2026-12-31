import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useEffect, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type BannerData = {
    id: number;
    title: string | null;
    subtitle: string | null;
    image_path: string;
    link_url: string | null;
    link_label: string | null;
    placement: string;
    sort_order: number;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
};

type Props = {
    mode: 'create' | 'edit';
    banner: BannerData | null;
    placements: Record<string, string>;
};

export default function AdminBannerForm({ mode, banner, placements }: Props) {
    const [previewUrl, setPreviewUrl] = useState<string | null>(
        banner ? `/storage/${banner.image_path}` : null,
    );

    const form = useForm({
        _method: mode === 'edit' ? 'put' : 'post',
        title: banner?.title ?? '',
        subtitle: banner?.subtitle ?? '',
        image: null as File | null,
        link_url: banner?.link_url ?? '',
        link_label: banner?.link_label ?? '',
        placement: banner?.placement ?? 'home_hero',
        sort_order: banner?.sort_order ?? 0,
        is_active: banner?.is_active ?? true,
        starts_at: banner?.starts_at ?? '',
        ends_at: banner?.ends_at ?? '',
    });

    useEffect(() => {
        if (!form.data.image) return;
        const url = URL.createObjectURL(form.data.image);
        setPreviewUrl(url);
        return () => URL.revokeObjectURL(url);
    }, [form.data.image]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const url =
            mode === 'create'
                ? '/admin/banners'
                : `/admin/banners/${banner?.id}`;
        form.post(url, { forceFormData: true });
    };

    return (
        <>
            <Head title={mode === 'create' ? 'New banner' : 'Edit banner'} />
            <main className="mx-auto w-full max-w-3xl space-y-6">
                <div>
                    <Link
                        href="/admin/banners"
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Back to banners
                    </Link>
                    <h1 className="mt-2 text-2xl font-semibold">
                        {mode === 'create' ? 'Create banner' : 'Edit banner'}
                    </h1>
                </div>

                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-lg border p-6"
                >
                    <div className="space-y-2">
                        <Label htmlFor="banner-image">
                            Banner image{' '}
                            {mode === 'create'
                                ? '(required)'
                                : '(optional to replace)'}
                        </Label>
                        {previewUrl && (
                            <div className="aspect-[16/7] w-full overflow-hidden rounded-md border bg-muted">
                                <img
                                    src={previewUrl}
                                    alt="Preview"
                                    className="h-full w-full object-cover"
                                />
                            </div>
                        )}
                        <Input
                            id="banner-image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            onChange={(e) =>
                                form.setData(
                                    'image',
                                    e.target.files?.[0] ?? null,
                                )
                            }
                        />
                        <p className="text-xs text-muted-foreground">
                            JPG, PNG, or WebP up to 5 MB.
                        </p>
                        <InputError message={form.errors.image} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                            />
                            <InputError message={form.errors.title} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="subtitle">Subtitle</Label>
                            <Input
                                id="subtitle"
                                value={form.data.subtitle}
                                onChange={(e) =>
                                    form.setData('subtitle', e.target.value)
                                }
                            />
                            <InputError message={form.errors.subtitle} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="link_url">
                                Link URL (http(s):// or /path)
                            </Label>
                            <Input
                                id="link_url"
                                value={form.data.link_url}
                                onChange={(e) =>
                                    form.setData('link_url', e.target.value)
                                }
                                placeholder="/products"
                            />
                            <InputError message={form.errors.link_url} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="link_label">Link label</Label>
                            <Input
                                id="link_label"
                                value={form.data.link_label}
                                onChange={(e) =>
                                    form.setData('link_label', e.target.value)
                                }
                                placeholder="Shop now"
                            />
                            <InputError message={form.errors.link_label} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="placement">Placement</Label>
                            <select
                                id="placement"
                                className="h-9 w-full rounded-md border bg-background px-3 text-sm"
                                value={form.data.placement}
                                onChange={(e) =>
                                    form.setData('placement', e.target.value)
                                }
                            >
                                {Object.entries(placements).map(
                                    ([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ),
                                )}
                            </select>
                            <InputError message={form.errors.placement} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="sort_order">Sort order</Label>
                            <Input
                                id="sort_order"
                                type="number"
                                min="0"
                                value={form.data.sort_order}
                                onChange={(e) =>
                                    form.setData(
                                        'sort_order',
                                        Number(e.target.value),
                                    )
                                }
                            />
                            <InputError message={form.errors.sort_order} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="starts_at">
                                Starts at (optional)
                            </Label>
                            <Input
                                id="starts_at"
                                type="datetime-local"
                                value={form.data.starts_at}
                                onChange={(e) =>
                                    form.setData('starts_at', e.target.value)
                                }
                            />
                            <InputError message={form.errors.starts_at} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="ends_at">Ends at (optional)</Label>
                            <Input
                                id="ends_at"
                                type="datetime-local"
                                value={form.data.ends_at}
                                onChange={(e) =>
                                    form.setData('ends_at', e.target.value)
                                }
                            />
                            <InputError message={form.errors.ends_at} />
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="is_active"
                            checked={form.data.is_active}
                            onCheckedChange={(checked) =>
                                form.setData('is_active', checked === true)
                            }
                        />
                        <Label htmlFor="is_active">Active</Label>
                    </div>

                    <div className="flex gap-3">
                        <Button type="submit" disabled={form.processing}>
                            {mode === 'create'
                                ? 'Create banner'
                                : 'Save changes'}
                        </Button>
                        <Button type="button" variant="outline" asChild>
                            <Link href="/admin/banners">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </main>
        </>
    );
}
