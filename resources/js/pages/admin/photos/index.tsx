import { Head, Link, router } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import { useEffect, useState } from 'react';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import {
    deleteMethod,
    deleteSelected,
    edit,
    upload,
} from '@/routes/admin/photos';

type Image = {
    id: number;
    title: string;
    status: 'staged' | 'processing' | 'complete' | 'failed';
    thumbnail: string | null;
    url: string | null;
    alt_text: string | null;
    caption: string | null;
};

function refreshImages() {
    router.reload({ only: ['images'] });
}

export default function Index({ images }: { images: Image[] }) {
    const [previewPhotoId, setPreviewPhotoId] = useState<number | null>(null);
    const previewPhoto = images.find((image) => image.id === previewPhotoId);
    const [selectedPhotoIds, setSelectedPhotoIds] = useState<number[]>([]);
    const [isDeletingSelected, setIsDeletingSelected] = useState(false);
    const selectedImages = images.filter((image) =>
        selectedPhotoIds.includes(image.id),
    );
    const hasSelectedPhotos = selectedImages.length > 0;

    function removeSelectedPhotos() {
        if (!hasSelectedPhotos || isDeletingSelected) {
            return;
        }

        router.delete(deleteSelected().url, {
            data: { ids: selectedImages.map((image) => image.id) },
            preserveScroll: true,
            onStart: () => setIsDeletingSelected(true),
            onSuccess: () => setSelectedPhotoIds([]),
            onFinish: () => setIsDeletingSelected(false),
        });
    }

    const { channel } = useEcho(
        'admin.images',
        'ImageStatusUpdated',
        refreshImages,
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

    return (
        <div className="p-6">
            <Head title="Photos" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold">Photos</h1>
                <div className="ml-auto flex gap-2">
                    <Button
                        asChild
                        className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                    >
                        <Link href={upload()}>Add Photo</Link>
                    </Button>
                    <ConfirmDeleteButton
                        label={
                            isDeletingSelected ? 'Deleting…' : 'Delete Selected'
                        }
                        title="Delete selected photos?"
                        description={`You are about to delete ${selectedImages.length} selected ${selectedImages.length === 1 ? 'photo' : 'photos'}.`}
                        disabled={!hasSelectedPhotos || isDeletingSelected}
                        onConfirm={removeSelectedPhotos}
                    />
                </div>
            </div>

            <table className="w-full text-left">
                <thead>
                    <tr className="border-b">
                        <th scope="col" className="w-12 p-3">
                            <span className="sr-only">Select photos</span>
                        </th>
                        <th scope="col" className="p-3">
                            Photo
                        </th>
                        <th scope="col" className="p-3">
                            Title
                        </th>
                        <th scope="col" className="p-3">
                            Conversion status
                        </th>
                        <th scope="col" className="p-3">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {images.map((image) => (
                        <tr key={image.id} className="border-b">
                            <td className="p-3">
                                <Checkbox
                                    aria-label={`Select photo: ${image.title}`}
                                    disabled={isDeletingSelected}
                                    checked={selectedPhotoIds.includes(
                                        image.id,
                                    )}
                                    onCheckedChange={(checked) => {
                                        setSelectedPhotoIds((selected) =>
                                            checked === true
                                                ? [...selected, image.id]
                                                : selected.filter(
                                                      (id) => id !== image.id,
                                                  ),
                                        );
                                    }}
                                    className="cursor-pointer"
                                />
                            </td>
                            <td className="w-40 p-3">
                                {image.thumbnail ? (
                                    <button
                                        type="button"
                                        aria-label={`View full photo: ${image.title}`}
                                        disabled={!image.url}
                                        onClick={() =>
                                            setPreviewPhotoId(image.id)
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
                            <td className="p-3">{image.title}</td>
                            <td className="p-3 capitalize">{image.status}</td>
                            <td className="p-3">
                                <div className="flex gap-2">
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                                    >
                                        <Link href={edit(image.id)}>Edit</Link>
                                    </Button>
                                    <ConfirmDeleteButton
                                        label="Delete"
                                        title="Delete photo?"
                                        description={`You are about to delete “${image.title}”.`}
                                        size="sm"
                                        disabled={isDeletingSelected}
                                        onConfirm={() =>
                                            router.delete(
                                                deleteMethod(image.id).url,
                                            )
                                        }
                                    />
                                </div>
                            </td>
                        </tr>
                    ))}
                    {images.length === 0 && (
                        <tr>
                            <td colSpan={5} className="p-3">
                                No photos found.
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
            <Dialog
                open={Boolean(previewPhoto?.url)}
                onOpenChange={(open) => {
                    if (!open) {
                        setPreviewPhotoId(null);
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
