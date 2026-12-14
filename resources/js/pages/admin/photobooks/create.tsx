import type { ImagePage } from '@/components/image-pagination';
import type { SlugPreview } from '@/components/photo-book-form';
import PhotoBookForm from '@/components/photo-book-form';
import { store } from '@/routes/admin/photo-books';

export default function Create({
    images,
    search,
    previewSlug,
}: {
    images: ImagePage;
    search: string;
    previewSlug?: SlugPreview;
}) {
    return (
        <PhotoBookForm
            heading="Create Photo Book"
            images={images}
            search={search}
            previewSlug={previewSlug}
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
