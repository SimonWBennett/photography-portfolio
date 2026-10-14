import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import PhotoUpload from '@/components/form-elements/photo-upload';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

import { store } from '@/routes/admin/photos';

export default function Upload() {
    const { data, setData, post, processing, errors } = useForm<{
        image: File | null;
        title: string;
        alt_text: string;
        caption: string;
    }>({ image: null, title: '', alt_text: '', caption: '' });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (processing || !data.image) {
            return;
        }

        post(store().url, { forceFormData: true });
    }

    return (
        <div className="p-6">
            <Head title="Upload photo" />
            <h1 className="mb-6 text-2xl font-semibold">Upload photo</h1>
            <form onSubmit={submit} className="space-y-6">
                <div className="flex min-w-0 flex-col gap-2">
                    <PhotoUpload
                        id="image"
                        aria-label="Photo"
                        maxSizeBytes={25 * 1024 * 1024}
                        disabled={processing}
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
                        disabled={processing || !data.image}
                        className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                    >
                        {processing ? 'Uploading?' : 'Upload photo'}
                    </Button>
                </div>
            </form>
        </div>
    );
}
