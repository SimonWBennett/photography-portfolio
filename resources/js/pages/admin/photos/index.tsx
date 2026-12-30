import { Head, Link, router } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import ImagePagination from '@/components/image-pagination';
import type { ImagePage, ImageOption } from '@/components/image-pagination';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { useCan } from '@/hooks/use-can';
import {
    deleteMethod,
    deleteSelected,
    edit,
    upload,
} from '@/routes/admin/photos';

type Image = ImageOption & {
    status: 'staged' | 'processing' | 'complete' | 'failed';
    alt_text: string | null;
    caption: string | null;
};

function refreshImages() {
    router.reload({ only: ['images'] });
}

export default function Index({
    images,
    imageChannel,
}: {
    imageChannel: string;
    images: ImagePage<Image>;
}) {
    const manage = useCan('images.manage');
    const visibleImages = images.data;
    const currentPage = images.meta.current_page;
    function setPage(page: number) {
        router.get(
            window.location.pathname,
            { page },
            { only: ['images'], preserveScroll: true, preserveState: true },
        );
    }
    const [previewPhotoSlug, setPreviewPhotoSlug] = useState<string | null>(
        null,
    );
    const previewPhoto = visibleImages.find(
        (image) => image.slug === previewPhotoSlug,
    );
    const [selectedPhotoSlugs, setSelectedPhotoSlugs] = useState<string[]>([]);
    const selectedVisibleCount = visibleImages.filter((image) =>
        selectedPhotoSlugs.includes(image.slug),
    ).length;
    const [isDeletingSelected, setIsDeletingSelected] = useState(false);
    const hasSelectedPhotos = selectedPhotoSlugs.length > 0;
    function removeSelectedPhotos() {
        if (!hasSelectedPhotos || isDeletingSelected) {
            return;
        }

        router.delete(deleteSelected().url, {
            data: { slugs: selectedPhotoSlugs, page: currentPage },
            preserveScroll: true,
            onStart: () => setIsDeletingSelected(true),
            onSuccess: () => setSelectedPhotoSlugs([]),
            onError: (errors) =>
                toast.error(
                    errors.slugs ??
                        'Could not delete the selected photographs.',
                ),
            onFinish: () => setIsDeletingSelected(false),
        });
    }

    const { channel } = useEcho<{ imageSlug: string }>(
        imageChannel,
        'ImageStatusUpdated',
        ({ imageSlug }) => {
            if (visibleImages.some((image) => image.slug === imageSlug)) {
                refreshImages();
            }
        },
        [visibleImages, imageChannel],
    );

    useEffect(() => {
        const imagesChannel = channel();

        // Catch changes made before subscribing or while disconnected.
        imagesChannel?.listen('.pusher:subscription_succeeded', refreshImages);

        return () => {
            imagesChannel?.stopListening(
                '.pusher:subscription_succeeded',
                refreshImages,
            );
        };
    }, [channel]);

    if (visibleImages.length === 0) {
        return (
            <div className="flex min-h-[calc(100svh-4rem)] flex-col p-6">
                <Head title="Photos" />
                <h1 className="text-2xl font-semibold">Photos</h1>
                <div className="flex flex-1 flex-col items-center justify-center gap-4 py-12 text-center">
                    <h2 className="text-2xl font-semibold">No photos yet</h2>
                    {manage && (
                        <>
                            <p className="max-w-md text-muted-foreground">
                                Upload your first photo to start building your
                                portfolio. Your photos will appear here, ready
                                to preview and manage.
                            </p>
                            <Button
                                asChild
                                size="lg"
                                className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                            >
                                <Link href={upload()}>
                                    Add your first photo
                                </Link>
                            </Button>
                        </>
                    )}
                </div>
            </div>
        );
    }

    return (
        <div className="p-6">
            <Head title="Photos" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold">Photos</h1>
                {manage && (
                    <>
                        <div className="ml-auto flex gap-2">
                            <Button
                                asChild
                                className="w-[150px] cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                            >
                                <Link href={upload()}>Add Photo</Link>
                            </Button>
                            <ConfirmDeleteButton
                                className="w-[150px] shrink-0 px-2"
                                label={
                                    isDeletingSelected
                                        ? 'Deleting…'
                                        : hasSelectedPhotos
                                          ? `Delete ${selectedPhotoSlugs.length} Photos`
                                          : 'Delete Selected'
                                }
                                title="Delete selected photos?"
                                description={`You are about to delete ${selectedPhotoSlugs.length} selected ${selectedPhotoSlugs.length === 1 ? 'photo' : 'photos'}.`}
                                disabled={
                                    !hasSelectedPhotos || isDeletingSelected
                                }
                                onConfirm={removeSelectedPhotos}
                            />
                        </div>
                    </>
                )}
            </div>

            <div className="overflow-x-auto">
                <table className="w-full min-w-[720px] table-fixed text-left">
                    <colgroup>
                        {manage && (
                            <>
                                <col className="w-12" />
                            </>
                        )}
                        <col className="w-40" />
                        <col />
                        <col className="w-44" />
                        {manage && (
                            <>
                                <col className="w-48" />
                            </>
                        )}
                    </colgroup>
                    <thead>
                        <tr className="border-b">
                            {manage && (
                                <>
                                    <th scope="col" className="w-12 p-3">
                                        <Checkbox
                                            aria-label="Select all photos on this page"
                                            disabled={isDeletingSelected}
                                            checked={
                                                selectedVisibleCount ===
                                                visibleImages.length
                                                    ? true
                                                    : selectedVisibleCount > 0
                                                      ? 'indeterminate'
                                                      : false
                                            }
                                            onCheckedChange={(checked) => {
                                                setSelectedPhotoSlugs(
                                                    (selected) =>
                                                        checked === true
                                                            ? [
                                                                  ...new Set([
                                                                      ...selected,
                                                                      ...visibleImages.map(
                                                                          (
                                                                              image,
                                                                          ) =>
                                                                              image.slug,
                                                                      ),
                                                                  ]),
                                                              ]
                                                            : selected.filter(
                                                                  (slug) =>
                                                                      !visibleImages.some(
                                                                          (
                                                                              image,
                                                                          ) =>
                                                                              image.slug ===
                                                                              slug,
                                                                      ),
                                                              ),
                                                );
                                            }}
                                            className="cursor-pointer border-zinc-600"
                                        />
                                    </th>
                                </>
                            )}
                            <th scope="col" className="p-3">
                                Photo
                            </th>
                            <th scope="col" className="p-3">
                                Title
                            </th>
                            <th scope="col" className="p-3">
                                Conversion status
                            </th>
                            {manage && (
                                <>
                                    <th scope="col" className="p-3">
                                        Actions
                                    </th>
                                </>
                            )}
                        </tr>
                    </thead>
                    <tbody>
                        {visibleImages.map((image) => (
                            <tr key={image.slug} className="border-b">
                                {manage && (
                                    <>
                                        <td className="p-3">
                                            <Checkbox
                                                aria-label={`Select photo: ${image.title}`}
                                                disabled={isDeletingSelected}
                                                checked={selectedPhotoSlugs.includes(
                                                    image.slug,
                                                )}
                                                onCheckedChange={(checked) => {
                                                    setSelectedPhotoSlugs(
                                                        (selected) =>
                                                            checked === true
                                                                ? [
                                                                      ...selected,
                                                                      image.slug,
                                                                  ]
                                                                : selected.filter(
                                                                      (slug) =>
                                                                          slug !==
                                                                          image.slug,
                                                                  ),
                                                    );
                                                }}
                                                className="cursor-pointer border-zinc-600"
                                            />
                                        </td>
                                    </>
                                )}
                                <td className="w-40 p-3">
                                    {image.thumbnail ? (
                                        <button
                                            type="button"
                                            aria-label={`View full photo: ${image.title}`}
                                            disabled={!image.url}
                                            onClick={() =>
                                                setPreviewPhotoSlug(image.slug)
                                            }
                                            className="cursor-pointer rounded transition-opacity hover:opacity-80 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-default"
                                        >
                                            <img
                                                src={image.thumbnail}
                                                alt=""
                                                loading="lazy"
                                                className="h-20 w-32 rounded object-contain"
                                            />
                                        </button>
                                    ) : (
                                        <div className="flex h-20 w-32 items-center justify-center rounded bg-muted text-xs text-muted-foreground">
                                            No preview yet
                                        </div>
                                    )}
                                </td>
                                <td className="p-3 wrap-anywhere">
                                    {image.title}
                                </td>
                                <td className="p-3 capitalize">
                                    {image.status}
                                </td>
                                {manage && (
                                    <>
                                        <td className="p-3">
                                            <div className="grid w-fit grid-cols-[1.5fr_1fr] gap-2">
                                                <Button
                                                    asChild
                                                    size="sm"
                                                    className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                                                >
                                                    <Link
                                                        href={edit(image.slug)}
                                                    >
                                                        Edit
                                                    </Link>
                                                </Button>
                                                <ConfirmDeleteButton
                                                    label="Delete"
                                                    variant="outline"
                                                    title="Delete photo?"
                                                    description={`You are about to delete “${image.title}”.`}
                                                    size="sm"
                                                    disabled={
                                                        isDeletingSelected
                                                    }
                                                    onConfirm={() =>
                                                        router.delete(
                                                            deleteMethod(
                                                                image.slug,
                                                            ).url,
                                                            {
                                                                data: {
                                                                    page: currentPage,
                                                                },
                                                                preserveScroll: true,
                                                                onSuccess: () =>
                                                                    setSelectedPhotoSlugs(
                                                                        (
                                                                            slugs,
                                                                        ) =>
                                                                            slugs.filter(
                                                                                (
                                                                                    slug,
                                                                                ) =>
                                                                                    slug !==
                                                                                    image.slug,
                                                                            ),
                                                                    ),
                                                            },
                                                        )
                                                    }
                                                />
                                            </div>
                                        </td>
                                    </>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <ImagePagination
                label="Photo pagination"
                meta={images.meta}
                setPage={setPage}
                disabled={isDeletingSelected}
            />
            <Dialog
                open={Boolean(previewPhoto?.url)}
                onOpenChange={(open) => {
                    if (!open) {
                        setPreviewPhotoSlug(null);
                    }
                }}
            >
                <DialogContent
                    className="max-h-[95vh] max-w-[95vw] overflow-y-auto border-zinc-700 bg-zinc-900 p-4 pt-10 text-white sm:max-w-[95vw]"
                    aria-describedby={undefined}
                >
                    <div className="mx-auto w-fit max-w-full space-y-4">
                        <DialogTitle className="w-0 min-w-full text-left break-words text-white">
                            {previewPhoto?.title}
                        </DialogTitle>
                        {previewPhoto?.url && (
                            <img
                                src={previewPhoto.url}
                                alt={
                                    previewPhoto.alt_text || previewPhoto.title
                                }
                                className="mx-auto max-h-[80vh] max-w-full rounded border-4 border-white object-contain"
                            />
                        )}
                        {previewPhoto?.caption?.trim() && (
                            <p className="w-0 min-w-full text-left break-words whitespace-pre-line text-white">
                                {previewPhoto.caption}
                            </p>
                        )}
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}
