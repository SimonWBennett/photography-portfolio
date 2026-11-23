import { Head, useForm } from '@inertiajs/react';
import { ImageIcon } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type PhotoBookImage = {
    id: number;
    title: string;
    thumbnail: string | null;
    url: string | null;
};

export type PhotoBookFormData = {
    title: string;
    description: string;
    image_ids: number[];
    cover_image_id: number | null;
};

const imagesPerPage = 6;

function previewSlug(title: string) {
    return title
        .normalize('NFKD')
        .replace(/\p{Mark}/gu, '')
        .toLowerCase()
        .replace(/@/g, '-at-')
        .replace(/&/g, '-and-')
        .replace(/_/g, '-')
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/[\s-]+/g, '-')
        .replace(/^-|-$/g, '')
        .slice(0, 255)
        .replace(/-$/, '');
}

export default function PhotoBookForm({
    heading,
    images,
    initialData,
    initialSlug,
    saveUrl,
    saveMethod = 'post',
}: {
    heading: string;
    images: PhotoBookImage[];
    initialData: PhotoBookFormData;
    initialSlug?: string;
    saveUrl: string;
    saveMethod?: 'post' | 'put';
}) {
    const [page, setPage] = useState(1);
    const totalPages = Math.max(1, Math.ceil(images.length / imagesPerPage));
    const currentPage = Math.min(page, totalPages);
    const firstImageIndex = (currentPage - 1) * imagesPerPage;
    const visibleImages = images.slice(
        firstImageIndex,
        firstImageIndex + imagesPerPage,
    );

    const { data, setData, post, put, processing, errors } =
        useForm(initialData);
    const slug =
        data.title === initialData.title &&
        initialSlug !== undefined &&
        !data.title.includes('&')
            ? initialSlug
            : previewSlug(data.title);
    const initialImageIds = new Set(initialData.image_ids);
    const hasChanges =
        data.title !== initialData.title ||
        data.description !== initialData.description ||
        data.cover_image_id !== initialData.cover_image_id ||
        data.image_ids.length !== initialImageIds.size ||
        data.image_ids.some((id) => !initialImageIds.has(id));
    const canSave = !processing && (saveMethod === 'post' || hasChanges);
    const coverImage = images.find((image) => image.id === data.cover_image_id);
    const coverPreview = coverImage?.url ?? coverImage?.thumbnail;
    const titleError =
        errors.title ??
        Object.entries(errors).find(([field]) => field === 'slug')?.[1];
    const imageErrors = Object.entries(errors).filter(
        ([field]) => field === 'image_ids' || field.startsWith('image_ids.'),
    );

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (canSave) {
            const save = saveMethod === 'put' ? put : post;
            save(saveUrl, { preserveScroll: true });
        }
    }

    function toggleImage(imageId: number, included: boolean) {
        setData((current) => ({
            ...current,
            image_ids: included
                ? [...current.image_ids, imageId]
                : current.image_ids.filter((id) => id !== imageId),
            cover_image_id:
                !included && current.cover_image_id === imageId
                    ? null
                    : current.cover_image_id,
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
                                <span className="sr-only">URL preview </span>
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
                            message={errors.cover_image_id}
                        />
                    </figure>
                </div>

                <section aria-labelledby="images-heading" className="space-y-2">
                    <h2 id="images-heading" className="text-lg font-semibold">
                        Images
                    </h2>
                    {imageErrors.map(([field, message]) => (
                        <InputError key={field} message={message} />
                    ))}
                    {images.length > 0 ? (
                        <>
                            <p className="text-sm text-muted-foreground">
                                Include any number of images, then choose one
                                included image as the cover.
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
                                                data.image_ids.includes(
                                                    image.id,
                                                );
                                            const preview =
                                                image.thumbnail ?? image.url;

                                            return (
                                                <tr
                                                    key={image.id}
                                                    className="border-t"
                                                >
                                                    <td className="p-3">
                                                        <input
                                                            type="checkbox"
                                                            name="image_ids[]"
                                                            value={image.id}
                                                            aria-label={`Include ${image.title}`}
                                                            checked={included}
                                                            onChange={(event) =>
                                                                toggleImage(
                                                                    image.id,
                                                                    event.target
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
                                                            name="cover_image_id"
                                                            value={image.id}
                                                            aria-label={`Use ${image.title} as the cover`}
                                                            aria-invalid={
                                                                !!errors.cover_image_id
                                                            }
                                                            aria-describedby={
                                                                errors.cover_image_id
                                                                    ? 'cover-image-error'
                                                                    : undefined
                                                            }
                                                            disabled={!included}
                                                            checked={
                                                                data.cover_image_id ===
                                                                image.id
                                                            }
                                                            onChange={() =>
                                                                setData(
                                                                    'cover_image_id',
                                                                    image.id,
                                                                )
                                                            }
                                                        />
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                            {totalPages > 1 && (
                                <nav
                                    aria-label="Image pagination"
                                    className="flex flex-wrap items-center justify-end gap-3"
                                >
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={currentPage === 1}
                                        onClick={() => setPage(currentPage - 1)}
                                    >
                                        Previous
                                    </Button>
                                    <span
                                        aria-live="polite"
                                        className="text-sm"
                                    >
                                        Page {currentPage} of {totalPages}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={currentPage === totalPages}
                                        onClick={() => setPage(currentPage + 1)}
                                    >
                                        Next
                                    </Button>
                                </nav>
                            )}
                        </>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            No images available.
                        </p>
                    )}
                </section>

                <Button type="submit" disabled={!canSave}>
                    {processing ? 'Saving…' : 'Save'}
                </Button>
            </form>
        </div>
    );
}
