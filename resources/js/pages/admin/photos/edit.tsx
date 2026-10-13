import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import InputError from '@/components/input-error';
import PhotoInformation from '@/components/panels/photo-information';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

import { deleteMethod, update } from '@/routes/admin/photos';

type ExistingImage = {
    id: number;
    title: string;
    alt_text: string | null;
    caption: string | null;
    url: string | null;
    exif: Record<string, unknown> | null;
};

export default function Edit({ image }: { image: ExistingImage }) {
    return <EditForm key={image.id} image={image} />;
}

function EditForm({ image }: { image: ExistingImage }) {
    const { delete: deletePhoto, processing: deleting } = useForm({});
    const { data, setData, put, processing, errors } = useForm({
        title: image.title,
        alt_text: image.alt_text ?? '',
        caption: image.caption ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (processing || deleting) {
            return;
        }

        put(update(image.id).url);
    }

    return (
        <div className="p-6">
            <Head title="Edit photo" />
            <h1 className="mb-6 text-2xl font-semibold">Edit photo</h1>
            <form onSubmit={submit} className="space-y-6">
                <div className="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <div className="min-w-0 space-y-6 lg:contents lg:space-y-0">
                        <div className="flex min-w-0 flex-col gap-2 lg:col-start-1 lg:row-start-1">
                            <div className="flex min-h-48 w-full flex-1 items-center justify-center rounded-lg border-2 border-dashed border-muted-foreground/25 p-6">
                                {image.url ? (
                                    <img
                                        src={image.url}
                                        alt={image.alt_text ?? image.title}
                                        className="max-h-[50vh] max-w-full rounded-md object-contain"
                                    />
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        No photo preview is available.
                                    </p>
                                )}
                            </div>
                        </div>
                        <div className="space-y-6 lg:col-span-2 lg:col-start-1 lg:row-start-2">
                            <div className="grid gap-2">
                                <Label htmlFor="title">Title</Label>
                                <Input
                                    id="title"
                                    value={data.title}
                                    onChange={(event) =>
                                        setData('title', event.target.value)
                                    }
                                    required
                                    maxLength={255}
                                />
                                <InputError message={errors.title} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="caption">Caption</Label>
                                <Input
                                    id="caption"
                                    value={data.caption}
                                    onChange={(event) =>
                                        setData('caption', event.target.value)
                                    }
                                />
                                <InputError message={errors.caption} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="alt_text">Description</Label>
                                <textarea
                                    id="alt_text"
                                    value={data.alt_text}
                                    onChange={(event) =>
                                        setData('alt_text', event.target.value)
                                    }
                                    rows={3}
                                    className="w-full rounded-md border border-input p-3"
                                />
                                <InputError message={errors.alt_text} />
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="submit"
                                    disabled={processing || deleting}
                                    className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                                >
                                    {processing ? 'Saving?' : 'Save changes'}
                                </Button>
                                <ConfirmDeleteButton
                                    label={
                                        deleting ? 'Deleting?' : 'Delete photo'
                                    }
                                    title="Delete photo?"
                                    description={`You are about to delete ?${image.title}?.`}
                                    disabled={processing || deleting}
                                    onConfirm={() =>
                                        deletePhoto(deleteMethod(image.id).url)
                                    }
                                />
                            </div>
                        </div>
                    </div>
                    <div className="min-w-0 space-y-6 lg:contents lg:space-y-0">
                        <PhotoInformation
                            exif={image.exif}
                            className="lg:col-start-2 lg:row-start-1 lg:h-full"
                        />
                    </div>
                </div>
            </form>
        </div>
    );
}
