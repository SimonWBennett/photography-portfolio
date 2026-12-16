import { Head, router, useForm } from '@inertiajs/react';
import { ImageIcon } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import ImagePagination from '@/components/image-pagination';
import type { ImagePage, ImageOption } from '@/components/image-pagination';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/hooks/use-can';

export type SlugPreview = { title: string; slug: string };

export type PhotoBookFormData = {
    title: string;
    description: string;
    published: boolean;
    image_slugs: string[];
    cover_image_slug: string | null;
};

export default function PhotoBookForm({
    heading,
    search,
    initialCover = null,
    previewSlug,
    images,
    initialData,
    initialSlug,
    saveUrl,
    saveMethod = 'post',
}: {
    heading: string;
    images: ImagePage | null;
    search: string;
    initialCover?: ImageOption | null;
    previewSlug?: SlugPreview;
    initialData: PhotoBookFormData;
    initialSlug?: string;
    saveUrl: string;
    saveMethod?: 'post' | 'put';
}) {
    const canSelectImages = useCan('images.read');
    const visibleImages = images?.data ?? [];
    const [searchTerm, setSearchTerm] = useState(search);
    const [coverImage, setCoverImage] = useState(initialCover);

    function loadPage(page: number, term = search) {
        router.get(
            window.location.pathname,
            { page, search: term },
            {
                only: ['images', 'search'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    const { data, setData, post, put, processing, errors } =
        useForm(initialData);

    useEffect(() => {
        if (initialSlug !== undefined || !data.title) {
            return;
        }

        let cancel: (() => void) | undefined;
        const timer = window.setTimeout(() => {
            router.reload({
                only: ['previewSlug'],
                data: { title: data.title },
                preserveUrl: true,
                onCancelToken: (token) => {
                    cancel = () => token.cancel();
                },
            });
        }, 300);

        return () => {
            window.clearTimeout(timer);
            cancel?.();
        };
    }, [initialSlug, data.title]);
    const slug =
        initialSlug ??
        (data.title.trim() === previewSlug?.title ? previewSlug.slug : '');
    const initialImageSlugs = new Set(initialData.image_slugs);
    const hasChanges =
        data.title !== initialData.title ||
        data.description !== initialData.description ||
        data.published !== initialData.published ||
        data.cover_image_slug !== initialData.cover_image_slug ||
        data.image_slugs.length !== initialImageSlugs.size ||
        data.image_slugs.some((slug) => !initialImageSlugs.has(slug));
    const canSave = !processing && (saveMethod === 'post' || hasChanges);

    const coverPreview = coverImage?.url ?? coverImage?.thumbnail;
    const titleError =
        errors.title ??
        Object.entries(errors).find(([field]) => field === 'slug')?.[1];
    const imageErrors = Object.entries(errors).filter(
        ([field]) =>
            field === 'image_slugs' || field.startsWith('image_slugs.'),
    );

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (canSave) {
            const save = saveMethod === 'put' ? put : post;
            save(saveUrl, { preserveScroll: true });
        }
    }

    function toggleImage(imageSlug: string, included: boolean) {
        if (!included && imageSlug === data.cover_image_slug) {
            setCoverImage(null);
        }

        setData((current) => ({
            ...current,
            image_slugs: included
                ? [...current.image_slugs, imageSlug]
                : current.image_slugs.filter((slug) => slug !== imageSlug),
            cover_image_slug:
                !included && current.cover_image_slug === imageSlug
                    ? null
                    : current.cover_image_slug,
        }));
    }

    return (
        <div className="p-6">
            <Head title={heading} />
            <h1 className="mb-6 text-2xl font-semibold">{heading}</h1>

            <form className="space-y-6" onSubmit={submit}>
                <div className="grid max-w-4xl items-start gap-6 md:grid-cols-[minmax(0,1fr)_minmax(0,16rem)]">
                    <div className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                name="title"
                                required
                                maxLength={255}
                                aria-invalid={!!titleError}
                                aria-describedby={
                                    titleError
                                        ? 'title-url title-error'
                                        : 'title-url'
                                }
                                value={data.title}
                                onChange={(event) =>
                                    setData('title', event.target.value)
                                }
                            />
                            <p
                                id="title-url"
                                className="text-xs wrap-break-word text-muted-foreground"
                            >
                                {initialSlug === undefined
                                    ? 'Provisional URL '
                                    : 'URL '}
                                /photo-book/{slug || '{slug}'}
                            </p>
                            <InputError id="title-error" message={titleError} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="description">Description</Label>
                            <textarea
                                id="description"
                                name="description"
                                required
                                rows={4}
                                aria-invalid={!!errors.description}
                                aria-describedby={
                                    errors.description
                                        ? 'description-error'
                                        : undefined
                                }
                                className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none dark:bg-input/30"
                                value={data.description}
                                onChange={(event) =>
                                    setData('description', event.target.value)
                                }
                            />
                            <InputError
                                id="description-error"
                                message={errors.description}
                            />
                        </div>
                        <div className="space-y-2">
                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="published"
                                    name="published"
                                    checked={data.published}
                                    onCheckedChange={(checked) =>
                                        setData('published', checked === true)
                                    }
                                />
                                <Label htmlFor="published">
                                    Publish photo book
                                </Label>
                            </div>
                            <InputError message={errors.published} />
                        </div>
                    </div>

                    <figure className="space-y-2">
                        <figcaption className="text-sm font-medium">
                            Cover image
                        </figcaption>
                        <div className="flex aspect-[4/3] items-center justify-center overflow-hidden rounded-md border bg-muted/50">
                            {coverPreview ? (
                                <img
                                    src={coverPreview}
                                    alt={coverImage?.title}
                                    className="size-full object-contain"
                                />
                            ) : (
                                <div className="flex flex-col items-center gap-2 p-3 text-center text-sm text-muted-foreground">
                                    <ImageIcon
                                        aria-hidden="true"
                                        className="size-6"
                                    />
                                    <span>
                                        {coverImage
                                            ? 'Cover preview unavailable'
                                            : 'No cover image selected'}
                                    </span>
                                </div>
                            )}
                        </div>
                        <InputError
                            id="cover-image-error"
                            message={errors.cover_image_slug}
                        />
                    </figure>
                </div>

                {canSelectImages && images && (
                    <section
                        aria-labelledby="images-heading"
                        className="space-y-2"
                    >
                        <h2
                            id="images-heading"
                            className="text-lg font-semibold"
                        >
                            Images
                        </h2>
                        {imageErrors.map(([field, message]) => (
                            <InputError key={field} message={message} />
                        ))}
                        <div className="flex gap-2">
                            <Input
                                type="search"
                                aria-label="Search images"
                                placeholder="Search by title"
                                value={searchTerm}
                                onChange={(event) =>
                                    setSearchTerm(event.target.value)
                                }
                                onKeyDown={(event) => {
                                    if (event.key === 'Enter') {
                                        event.preventDefault();
                                        loadPage(1, searchTerm);
                                    }
                                }}
                            />
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => loadPage(1, searchTerm)}
                            >
                                Search
                            </Button>
                        </div>
                        {visibleImages.length > 0 ? (
                            <>
                                <p className="text-sm text-muted-foreground">
                                    Include any number of images, then choose
                                    one included image as the cover.
                                </p>
                                <div className="overflow-x-auto rounded-md border">
                                    <table
                                        aria-labelledby="images-heading"
                                        className="w-full text-sm"
                                    >
                                        <thead className="bg-muted/50">
                                            <tr>
                                                <th
                                                    scope="col"
                                                    className="p-3 text-left"
                                                >
                                                    Include
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="p-3 text-left"
                                                >
                                                    Image
                                                </th>
                                                <th
                                                    scope="col"
                                                    className="p-3 text-left"
                                                >
                                                    Cover
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {visibleImages.map((image) => {
                                                const included =
                                                    data.image_slugs.includes(
                                                        image.slug,
                                                    );
                                                const preview =
                                                    image.thumbnail ??
                                                    image.url;

                                                return (
                                                    <tr
                                                        key={image.slug}
                                                        className="border-t"
                                                    >
                                                        <td className="p-3">
                                                            <input
                                                                type="checkbox"
                                                                name="image_slugs[]"
                                                                value={
                                                                    image.slug
                                                                }
                                                                aria-label={`Include ${image.title}`}
                                                                checked={
                                                                    included
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    toggleImage(
                                                                        image.slug,
                                                                        event
                                                                            .target
                                                                            .checked,
                                                                    )
                                                                }
                                                            />
                                                        </td>
                                                        <th
                                                            scope="row"
                                                            className="p-3 text-left font-medium"
                                                        >
                                                            <div className="flex items-center gap-3">
                                                                {preview && (
                                                                    <img
                                                                        src={
                                                                            preview
                                                                        }
                                                                        alt=""
                                                                        loading="lazy"
                                                                        className="size-12 rounded object-cover"
                                                                    />
                                                                )}
                                                                {image.title}
                                                            </div>
                                                        </th>
                                                        <td className="p-3">
                                                            <input
                                                                type="radio"
                                                                name="cover_image_slug"
                                                                value={
                                                                    image.slug
                                                                }
                                                                aria-label={`Use ${image.title} as the cover`}
                                                                aria-invalid={
                                                                    !!errors.cover_image_slug
                                                                }
                                                                aria-describedby={
                                                                    errors.cover_image_slug
                                                                        ? 'cover-image-error'
                                                                        : undefined
                                                                }
                                                                disabled={
                                                                    !included
                                                                }
                                                                checked={
                                                                    data.cover_image_slug ===
                                                                    image.slug
                                                                }
                                                                onChange={() => {
                                                                    setCoverImage(
                                                                        image,
                                                                    );
                                                                    setData(
                                                                        'cover_image_slug',
                                                                        image.slug,
                                                                    );
                                                                }}
                                                            />
                                                        </td>
                                                    </tr>
                                                );
                                            })}
                                        </tbody>
                                    </table>
                                </div>
                                <ImagePagination
                                    meta={images.meta}
                                    setPage={loadPage}
                                    label="Image pagination"
                                />
                            </>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                No images available.
                            </p>
                        )}
                    </section>
                )}

                <Button type="submit" disabled={!canSave}>
                    {processing ? 'Saving…' : 'Save'}
                </Button>
            </form>
        </div>
    );
}
