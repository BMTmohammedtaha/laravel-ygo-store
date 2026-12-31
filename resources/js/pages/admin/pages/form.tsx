import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ExternalLink } from 'lucide-react';
import { useState } from 'react';
import ConfirmDialog from '@/components/confirm-dialog';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type PageData = {
    id: number;
    slug: string;
    title: string;
    excerpt: string | null;
    body: string;
    meta_title: string | null;
    meta_description: string | null;
    is_published: boolean;
    is_reserved: boolean;
    published_at: string | null;
    public_url: string;
};

type Props = {
    mode: 'create' | 'edit';
    page: PageData | null;
};

export default function AdminPageForm({ mode, page }: Props) {
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const form = useForm({
        title: page?.title ?? '',
        slug: page?.slug ?? '',
        excerpt: page?.excerpt ?? '',
        body: page?.body ?? '',
        meta_title: page?.meta_title ?? '',
        meta_description: page?.meta_description ?? '',
        is_published: page?.is_published ?? false,
        published_at: page?.published_at ?? '',
    });

    const errors = form.errors as Record<string, string | undefined>;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        if (mode === 'create') {
            form.post('/admin/pages');
        } else if (page) {
            form.put(`/admin/pages/${page.id}`);
        }
    };

    const handleDelete = () => {
        if (!page) return;
        setDeleting(true);
        router.delete(`/admin/pages/${page.id}`, {
            onFinish: () => {
                setDeleting(false);
                setConfirmOpen(false);
            },
        });
    };

    return (
        <>
            <Head
                title={mode === 'create' ? 'New page' : `Edit ${page?.title}`}
            />
            <main className="mx-auto w-full max-w-4xl space-y-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <Link
                            href="/admin/pages"
                            className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >
                            <ArrowLeft className="size-4" />
                            Back to pages
                        </Link>
                        <h1 className="mt-2 text-2xl font-semibold">
                            {mode === 'create' ? 'Create page' : page?.title}
                        </h1>
                    </div>
                    <div className="flex gap-2">
                        {page?.is_published && (
                            <Button variant="outline" asChild>
                                <a
                                    href={page.public_url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <ExternalLink className="mr-1.5 size-4" />
                                    View live
                                </a>
                            </Button>
                        )}
                        {page && !page.is_reserved && (
                            <Button
                                variant="destructive"
                                onClick={() => setConfirmOpen(true)}
                            >
                                Delete
                            </Button>
                        )}
                    </div>
                </div>

                <InputError message={errors.page} />

                <form
                    onSubmit={submit}
                    className="space-y-5 rounded-lg border p-6"
                >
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
                            <InputError message={errors.title} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="slug">
                                Slug (auto from title if blank)
                            </Label>
                            <Input
                                id="slug"
                                value={form.data.slug}
                                onChange={(e) =>
                                    form.setData('slug', e.target.value)
                                }
                                placeholder="shipping-policy"
                                className="font-mono"
                            />
                            {page?.is_reserved && (
                                <p className="text-xs text-muted-foreground">
                                    Reserved static route. Unpublish instead of
                                    deleting.
                                </p>
                            )}
                            <InputError message={errors.slug} />
                        </div>
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="excerpt">Excerpt (optional)</Label>
                        <Input
                            id="excerpt"
                            value={form.data.excerpt}
                            onChange={(e) =>
                                form.setData('excerpt', e.target.value)
                            }
                        />
                        <InputError message={errors.excerpt} />
                    </div>

                    <div className="space-y-1.5">
                        <Label htmlFor="body">Body (Markdown)</Label>
                        <textarea
                            id="body"
                            rows={14}
                            className="w-full rounded-md border bg-background px-3 py-2 font-mono text-sm"
                            value={form.data.body}
                            onChange={(e) =>
                                form.setData('body', e.target.value)
                            }
                        />
                        <p className="text-xs text-muted-foreground">
                            Rendered safely as Markdown on the storefront (raw
                            HTML is stripped).
                        </p>
                        <InputError message={errors.body} />
                    </div>

                    <div className="grid gap-4 border-t pt-4 sm:grid-cols-2">
                        <div className="space-y-1.5">
                            <Label htmlFor="meta_title">SEO title</Label>
                            <Input
                                id="meta_title"
                                value={form.data.meta_title}
                                onChange={(e) =>
                                    form.setData('meta_title', e.target.value)
                                }
                            />
                            <InputError message={errors.meta_title} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="published_at">
                                Published at (auto-set when publishing)
                            </Label>
                            <Input
                                id="published_at"
                                type="datetime-local"
                                value={form.data.published_at}
                                onChange={(e) =>
                                    form.setData('published_at', e.target.value)
                                }
                            />
                            <InputError message={errors.published_at} />
                        </div>
                        <div className="space-y-1.5 sm:col-span-2">
                            <Label htmlFor="meta_description">
                                SEO description
                            </Label>
                            <Input
                                id="meta_description"
                                value={form.data.meta_description}
                                onChange={(e) =>
                                    form.setData(
                                        'meta_description',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError message={errors.meta_description} />
                        </div>
                    </div>

                    <div className="flex items-center gap-2 border-t pt-4">
                        <Checkbox
                            id="is_published"
                            checked={form.data.is_published}
                            onCheckedChange={(checked) =>
                                form.setData('is_published', checked === true)
                            }
                        />
                        <Label htmlFor="is_published">Published</Label>
                    </div>

                    <div className="flex gap-3">
                        <Button type="submit" disabled={form.processing}>
                            {mode === 'create' ? 'Create page' : 'Save changes'}
                        </Button>
                        <Button type="button" variant="outline" asChild>
                            <Link href="/admin/pages">Cancel</Link>
                        </Button>
                    </div>
                </form>
            </main>

            <ConfirmDialog
                open={confirmOpen}
                onOpenChange={setConfirmOpen}
                title="Delete page?"
                description={`Permanently delete "${page?.title}"?`}
                confirmLabel="Delete"
                destructive
                processing={deleting}
                onConfirm={handleDelete}
            />
        </>
    );
}
