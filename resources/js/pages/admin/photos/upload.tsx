import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import ConfirmDeleteButton from '@/components/confirm-delete-button';
import PhotoUpload from '@/components/form-elements/photo-upload';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { deleteMethod, store, update } from '@/routes/admin/photos';

type ExistingImage = {
    id: number;
    title: string;
    alt_text: string | null;
    caption: string | null;
    url: string | null;
};

export default function Upload({ image }: { image?: ExistingImage }) {
    return <PhotoForm key={image?.id ?? 'new'} image={image} />;
}

function PhotoForm({ image }: { image?: ExistingImage }) {
    const { delete: deletePhoto, processing: deleting } = useForm({});
    const { data, setData, post, transform, processing, errors } = useForm<{
        image: File | null;
        title: string;
        alt_text: string;
        caption: string;
    }>({
        image: null,
        title: image?.title ?? '',
        alt_text: image?.alt_text ?? '',
        caption: image?.caption ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (processing || deleting) {
            return;
        }

        if (image) {
            transform((values) => ({ ...values, _method: 'put' }));
            post(update(image.id).url, { forceFormData: true });

            return;
        }

        post(store().url, {
            forceFormData: true,
        });
    }

    return (
        <div className="p-6">
            <Head title={image ? 'Edit photo' : 'Upload photo'} />
            <h1 className="mb-6 text-2xl font-semibold">
                {image ? 'Edit photo' : 'Upload photo'}
            </h1>

            <form onSubmit={submit} className="space-y-6">
                <div className="grid gap-2">
                    <Label htmlFor="image">Photo</Label>
                    <PhotoUpload
                        id="image"
                        maxSizeBytes={10 * 1024 * 1024}
                        initialPreviewUrl={image?.url}
                        allowRemove={!image}
                        disabled={processing || deleting}
                        onFileSelected={(file) => setData('image', file)}
                    />
                    <InputError message={errors.image} />
                </div>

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
                    <Label htmlFor="alt_text">Alternative text</Label>
                    <Input
                        id="alt_text"
                        value={data.alt_text}
                        onChange={(event) =>
                            setData('alt_text', event.target.value)
                        }
                    />
                    <InputError message={errors.alt_text} />
                </div>

                <div className="grid gap-2">
                    <Label htmlFor="caption">Caption</Label>
                    <textarea
                        id="caption"
                        value={data.caption}
                        onChange={(event) =>
                            setData('caption', event.target.value)
                        }
                        rows={3}
                        className="w-full rounded-md border border-input p-3"
                    />
                    <InputError message={errors.caption} />
                </div>

                <div className="flex gap-2">
                    <Button
                        type="submit"
                        disabled={
                            processing || deleting || (!image && !data.image)
                        }
                        className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                    >
                        {image
                            ? processing
                                ? 'Saving…'
                                : 'Save changes'
                            : processing
                              ? 'Uploading…'
                              : 'Upload photo'}
                    </Button>
                    {image && (
                        <ConfirmDeleteButton
                            label={deleting ? 'Deleting…' : 'Delete photo'}
                            title="Delete photo?"
                            description={`You are about to delete “${image.title}”.`}
                            disabled={processing || deleting}
                            onConfirm={() =>
                                deletePhoto(deleteMethod(image.id).url)
                            }
                        />
                    )}
                </div>
            </form>
        </div>
    );
}
