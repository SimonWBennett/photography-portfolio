import { Head, router } from '@inertiajs/react';
import { useEcho } from '@laravel/echo-react';
import { useEffect } from 'react';

type Image = {
    id: number;
    title: string;
    status: 'staged' | 'processing' | 'complete' | 'failed';
    thumbnail: string | null;
};

function refreshImages() {
    router.reload({ only: ['images'] });
}

export default function Index({ images }: { images: Image[] }) {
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
            <h1 className="mb-6 text-2xl font-semibold">Photos</h1>

            <table className="w-full text-left">
                <thead>
                    <tr className="border-b">
                        <th scope="col" className="p-3">
                            Photo
                        </th>
                        <th scope="col" className="p-3">
                            Title
                        </th>
                        <th scope="col" className="p-3">
                            Conversion status
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {images.map((image) => (
                        <tr key={image.id} className="border-b">
                            <td className="w-40 p-3">
                                {image.thumbnail ? (
                                    <img
                                        src={image.thumbnail}
                                        alt=""
                                        loading="lazy"
                                        className="h-20 w-32 rounded object-contain"
                                    />
                                ) : (
                                    <div className="flex h-20 w-32 items-center justify-center rounded bg-muted text-xs text-muted-foreground">
                                        No preview yet
                                    </div>
                                )}
                            </td>
                            <td className="p-3">{image.title}</td>
                            <td className="p-3 capitalize">{image.status}</td>
                        </tr>
                    ))}
                    {images.length === 0 && (
                        <tr>
                            <td colSpan={3} className="p-3">
                                No photos found.
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}
