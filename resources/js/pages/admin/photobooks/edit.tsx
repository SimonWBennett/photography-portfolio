import type { ImagePage, ImageOption } from '@/components/image-pagination';
import PhotoBookForm from '@/components/photo-book-form';
import type { PhotoBookFormData } from '@/components/photo-book-form';

export default function Edit({
    photoBook: { cover, ...photoBook },
    search,
    slug,
    images,
    saveUrl,
}: {
    photoBook: PhotoBookFormData & { cover: ImageOption | null };
    slug: string;
    images: ImagePage;
    search: string;
    saveUrl: string;
}) {
    return (
        <PhotoBookForm
            key={saveUrl}
            heading="Edit Photo Book"
            images={images}
            search={search}
            initialCover={cover}
            initialData={photoBook}
            initialSlug={slug}
            saveUrl={saveUrl}
            saveMethod="put"
        />
    );
}
