import PhotoBookForm from '@/components/photo-book-form';
import type { PhotoBookImage } from '@/components/photo-book-form';
import { store } from '@/routes/admin/photo-books';

export default function Create({ images }: { images: PhotoBookImage[] }) {
    return (
        <PhotoBookForm
            heading="Create Photo Book"
            images={images}
            initialData={{
                title: '',
                description: '',
                published: false,
                image_slugs: [],
                cover_image_slug: null,
            }}
            saveUrl={store.url()}
        />
    );
}
