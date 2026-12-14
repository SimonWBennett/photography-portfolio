import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import PhotoUpload from '@/components/form-elements/photo-upload';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

import { store } from '@/routes/admin/photos';

export default function Upload() {
    const { data, setData, post, processing, progress, errors } = useForm<{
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
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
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
                    <div className="min-w-0 space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                className="bg-white text-zinc-900"
                                disabled={processing}
                                value={data.title}
                                onChange={(event) =>
                                    setData('title', event.target.value)
                                }
                                required
                                maxLength={255}
                            />
                            <InputError
                                message={
                                    errors.title ??
                                    Object.entries(errors).find(
                                        ([field]) => field === 'slug',
                                    )?.[1]
                                }
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="caption">Caption</Label>
                            <textarea
                                id="caption"
                                rows={3}
                                className="w-full rounded-md border border-input bg-white p-3 text-zinc-900"
                                disabled={processing}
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
                                disabled={processing}
                                value={data.alt_text}
                                onChange={(event) =>
                                    setData('alt_text', event.target.value)
                                }
                                rows={3}
                                className="w-full rounded-md border border-input bg-white p-3 text-zinc-900"
                            />
                            <InputError message={errors.alt_text} />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="submit"
                                disabled={processing || !data.image}
                                className="w-full cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                            >
                                {processing ? 'Uploading…' : 'Upload photo'}
                            </Button>
                        </div>
                    </div>
                </div>
            </form>
            <Dialog open={processing}>
                <DialogContent
                    className="[&>button]:hidden"
                    onEscapeKeyDown={(event) => event.preventDefault()}
                    onInteractOutside={(event) => event.preventDefault()}
                >
                    <DialogHeader>
                        <DialogTitle className="wrap-anywhere">
                            Uploading {data.title}
                        </DialogTitle>
                        <DialogDescription>
                            Please be patient while the photo uploads. Please do
                            not navigate away from this page until the upload is
                            complete.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="flex items-center gap-3">
                        <div
                            role="progressbar"
                            aria-label="Photo upload progress"
                            aria-valuemin={0}
                            aria-valuemax={100}
                            aria-valuenow={progress?.percentage ?? 0}
                            className="h-2 flex-1 overflow-hidden rounded-full bg-primary/20"
                        >
                            <div
                                className="h-full rounded-full bg-primary transition-[width] motion-reduce:transition-none"
                                style={{
                                    width: `${progress?.percentage ?? 0}%`,
                                }}
                            />
                        </div>
                        <span className="w-10 text-right text-sm tabular-nums">
                            {progress?.percentage ?? 0}%
                        </span>
                    </div>
                    {progress?.percentage === 100 && (
                        <p
                            role="status"
                            className="text-sm text-muted-foreground"
                        >
                            Upload received. Finishing saving your photo…
                        </p>
                    )}
                </DialogContent>
            </Dialog>
        </div>
    );
}
