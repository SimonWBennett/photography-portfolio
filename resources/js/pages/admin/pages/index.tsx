import ContentList from '@/components/content-list';
import type { ContentItem } from '@/components/content-list';
import { CollectionPagination } from '@/components/image-pagination';
import type { PaginationMeta } from '@/components/image-pagination';
import { useCan } from '@/hooks/use-can';
import { create, edit, show, destroy } from '@/routes/admin/pages';

export default function Index({
    pages,
}: {
    pages: { data: ContentItem[]; meta: PaginationMeta };
}) {
    const manage = useCan('pages.manage');

    return (
        <>
            <ContentList
                items={pages.data}
                kind="Page"
                manage={manage}
                createUrl={create.url()}
                itemUrl={(slug) => (manage ? edit.url(slug) : show.url(slug))}
                deleteUrl={(slug) => destroy.url(slug)}
            />
            <div className="px-6 pb-6">
                <CollectionPagination
                    meta={pages.meta}
                    label="Content pagination"
                    items="pages"
                />
            </div>
        </>
    );
}
