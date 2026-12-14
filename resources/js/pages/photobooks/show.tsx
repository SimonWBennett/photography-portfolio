import { Head } from '@inertiajs/react';
import { useState } from 'react';

type Photo = {
    slug: string;
    url: string;
    alt: string;
    caption: string | null;
};

function Photograph({
    photo,
    isCover = false,
}: {
    photo: Photo;
    isCover?: boolean;
}) {
    const [isLandscape, setIsLandscape] = useState(false);
    const columnSpan = isCover
        ? 'col-span-full'
        : isLandscape
          ? 'sm:col-span-2'
          : undefined;

    return (
        <figure className={columnSpan}>
            <img
                src={photo.url}
                alt={photo.alt}
                loading={isCover ? 'eager' : 'lazy'}
                onLoad={
                    isCover
                        ? undefined
                        : ({ currentTarget: image }) =>
                              setIsLandscape(
                                  image.naturalWidth > image.naturalHeight,
                              )
                }
                className={
                    isCover
                        ? 'block h-auto w-full'
                        : 'block h-56 w-full object-cover sm:h-60'
                }
            />
            {photo.caption && (
                <figcaption className="mt-2 text-sm text-muted-foreground">
                    {photo.caption}
                </figcaption>
            )}
        </figure>
    );
}

export default function Show({
    title,
    description,
    cover,
    images,
}: {
    title: string;
    description: string;
    cover: Photo | null;
    images: Photo[];
}) {
    return (
        <article className="px-6 py-10 sm:py-16">
            <Head title={title}>
                <meta name="description" content={description} />
            </Head>

            <header className="mb-8 max-w-2xl">
                <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                    {title}
                </h1>
                <p className="mt-4 whitespace-pre-line text-muted-foreground">
                    {description}
                </p>
            </header>

            {(cover || images.length > 0) && (
                <div className="grid grid-cols-1 gap-8 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                    {cover && <Photograph photo={cover} isCover />}
                    {images.map((image) => (
                        <Photograph key={image.slug} photo={image} />
                    ))}
                </div>
            )}
        </article>
    );
}
