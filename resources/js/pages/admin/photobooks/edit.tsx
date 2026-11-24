import PhotoBookForm from '@/components/photo-book-form';
import type {
    PhotoBookFormData,
    PhotoBookImage,
} from '@/components/photo-book-form';

export default function Edit({
    photoBook,
    slug,
    images,
    saveUrl,
}: {
    photoBook: PhotoBookFormData;
    slug: string;
    images: PhotoBookImage[];
    saveUrl: string;
}) {
    return (
        <PhotoBookForm
            key={saveUrl}
            heading="Edit Photo Book"
            images={images}
            initialData={photoBook}
            initialSlug={slug}
            saveUrl={saveUrl}
            saveMethod="put"
        />
    );
}
