import type { PendingVisit } from '@inertiajs/core';
import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import InputError from '@/components/input-error';
import PhotoInformation from '@/components/panels/photo-information';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

import { deleteMethod, index, update } from '@/routes/admin/photos';

type ExistingImage = {
    slug: string;
    title: string;
    alt_text: string | null;
    caption: string | null;
    url: string | null;
    original_url: string | null;
    exif: Record<string, unknown> | null;
};

type HistoryNavigationEvent = Event & {
    navigationType: string;
    destination: { key: string; sameDocument: boolean };
};

type BrowserNavigation = EventTarget & {
    currentEntry: { key: string } | null;
    traverseTo: (key: string) => { finished: Promise<unknown> };
};

export default function Edit({ image }: { image: ExistingImage }) {
    return <EditForm key={image.slug} image={image} />;
}

function EditForm({ image }: { image: ExistingImage }) {
    const [pendingVisit, setPendingVisit] = useState<PendingVisit | null>(null);
    const [pendingHistoryKey, setPendingHistoryKey] = useState<string | null>(
        null,
    );
    const approvedHistoryKey = useRef<string | null>(null);
    const allowNavigation = useRef(false);
    const stayButton = useRef<HTMLButtonElement>(null);
    const { delete: deletePhoto, processing: deleting } = useForm({});
    const { data, setData, put, processing, errors, isDirty, setDefaults } =
        useForm({
            title: image.title,
            alt_text: image.alt_text ?? '',
            caption: image.caption ?? '',
        });

    useEffect(() => {
        if (!isDirty) {
            return;
        }

        const removeBeforeListener = router.on('before', (event) => {
            const { method, url } = event.detail.visit;
            const isSave =
                method === 'put' && url.pathname === update(image.slug).url;
            const isConfirmedDelete =
                method === 'delete' &&
                url.pathname === deleteMethod(image.slug).url;

            if (!isSave && !isConfirmedDelete && !allowNavigation.current) {
                event.preventDefault();
                setPendingHistoryKey(null);
                setPendingVisit(event.detail.visit);
            }
        });

        function warnBeforeUnload(event: BeforeUnloadEvent) {
            if (approvedHistoryKey.current === 'back') {
                return;
            }

            event.preventDefault();
            event.returnValue = '';
        }

        window.addEventListener('beforeunload', warnBeforeUnload);

        const navigation = (
            window as Window & { navigation?: BrowserNavigation }
        ).navigation;

        function warnBeforeHistoryNavigation(event: Event) {
            const historyEvent = event as HistoryNavigationEvent;

            if (historyEvent.navigationType !== 'traverse') {
                return;
            }

            if (approvedHistoryKey.current === historyEvent.destination.key) {
                approvedHistoryKey.current = null;

                return;
            }

            if (event.cancelable && historyEvent.destination.sameDocument) {
                event.preventDefault();
                setPendingVisit(null);
                setPendingHistoryKey(historyEvent.destination.key);
            }
        }

        navigation?.addEventListener('navigate', warnBeforeHistoryNavigation);

        // Older browsers and insecure origins cannot use the Navigation API.
        // Restore the current entry before asking, so Inertia keeps the form mounted.
        let restoringHistory = false;

        function warnBeforePopState(event: PopStateEvent) {
            if (approvedHistoryKey.current === 'back') {
                approvedHistoryKey.current = null;

                return;
            }

            event.stopImmediatePropagation();

            if (restoringHistory) {
                restoringHistory = false;
                setPendingVisit(null);
                setPendingHistoryKey('back');

                return;
            }

            restoringHistory = true;
            window.history.forward();
        }

        if (!navigation?.currentEntry) {
            window.addEventListener('popstate', warnBeforePopState, true);
        }

        return () => {
            removeBeforeListener();
            window.removeEventListener('beforeunload', warnBeforeUnload);
            window.removeEventListener('popstate', warnBeforePopState, true);
            navigation?.removeEventListener(
                'navigate',
                warnBeforeHistoryNavigation,
            );
        };
    }, [image.slug, isDirty]);

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        if (processing || deleting) {
            return;
        }

        put(update(image.slug).url, {
            onSuccess: () => setDefaults(data),
        });
    }

    return (
        <div className="p-6">
            <Head title="Edit photo" />
            <h1 className="mb-6 text-2xl font-semibold">Edit photo</h1>
            {image.original_url && (
                <a className="underline" href={image.original_url} download>
                    Download original JPEG
                </a>
            )}
            <form onSubmit={submit} className="space-y-6">
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
                    <div className="min-w-0 space-y-6 lg:contents lg:space-y-0">
                        <div className="flex min-w-0 flex-col gap-2 lg:relative lg:col-start-1 lg:row-start-1 lg:h-[calc(100%+3rem)]">
                            <div className="flex min-h-48 w-full flex-1 items-center justify-center rounded-lg bg-charcoal p-6 lg:absolute lg:inset-0 lg:min-h-0">
                                {image.url ? (
                                    <img
                                        src={image.url}
                                        alt={image.alt_text ?? image.title}
                                        className="max-h-[50vh] max-w-full object-contain lg:max-h-full"
                                    />
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        No photo preview is available.
                                    </p>
                                )}
                            </div>
                        </div>
                        <PhotoInformation
                            exif={image.exif}
                            className="py-3 lg:col-span-2 lg:col-start-1 lg:row-start-2 lg:mt-8"
                        />
                    </div>
                    <div className="min-w-0 space-y-6 lg:col-start-2 lg:row-start-1">
                        <div className="grid gap-2">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                className="bg-white text-zinc-900"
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
                                className="w-full rounded-md border border-input bg-white p-3 text-zinc-900"
                            />
                            <InputError message={errors.alt_text} />
                        </div>
                        <div className="grid grid-cols-[minmax(0,3fr)_minmax(0,1fr)] gap-2">
                            <Button
                                type="submit"
                                disabled={processing || deleting}
                                className="col-span-2 w-full cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                            >
                                {processing ? 'Saving?' : 'Save changes'}
                            </Button>
                            <Button
                                asChild
                                variant="outline"
                                className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                            >
                                <Link href={index()}>Cancel</Link>
                            </Button>
                            <ConfirmDeleteButton
                                variant="outline"
                                label={deleting ? 'Deleting?' : 'Delete'}
                                title="Delete photo?"
                                description={`You are about to delete ?${image.title}?.`}
                                disabled={processing || deleting}
                                onConfirm={() =>
                                    deletePhoto(deleteMethod(image.slug).url)
                                }
                            />
                        </div>
                    </div>
                </div>
            </form>
            <Dialog
                open={pendingVisit !== null || pendingHistoryKey !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setPendingVisit(null);
                        setPendingHistoryKey(null);
                    }
                }}
            >
                <DialogContent
                    onOpenAutoFocus={(event) => {
                        event.preventDefault();
                        stayButton.current?.focus();
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>Discard unsaved changes?</DialogTitle>
                        <DialogDescription>
                            You have unsaved changes. Leaving this page will
                            discard them. This action cannot be undone.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button
                                ref={stayButton}
                                type="button"
                                variant="outline"
                                className="cursor-pointer"
                            >
                                Keep editing
                            </Button>
                        </DialogClose>
                        <Button
                            type="button"
                            variant="destructive"
                            className="cursor-pointer transition-[color,box-shadow] hover:shadow-md"
                            onClick={() => {
                                if (pendingHistoryKey) {
                                    if (pendingHistoryKey === 'back') {
                                        approvedHistoryKey.current = 'back';
                                        setPendingHistoryKey(null);
                                        window.history.back();

                                        return;
                                    }

                                    const navigation = (
                                        window as Window & {
                                            navigation?: BrowserNavigation;
                                        }
                                    ).navigation;
                                    approvedHistoryKey.current =
                                        pendingHistoryKey;
                                    setPendingHistoryKey(null);
                                    navigation
                                        ?.traverseTo(pendingHistoryKey)
                                        .finished.catch(() => {
                                            approvedHistoryKey.current = null;
                                        });

                                    return;
                                }

                                if (!pendingVisit) {
                                    return;
                                }

                                setPendingVisit(null);
                                allowNavigation.current = true;

                                try {
                                    router.visit(
                                        pendingVisit.url,
                                        pendingVisit,
                                    );
                                } finally {
                                    allowNavigation.current = false;
                                }
                            }}
                        >
                            Discard changes
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}
