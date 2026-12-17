import ContentList from '@/components/content-list';
import type { ContentItem } from '@/components/content-list';
import { useCan } from '@/hooks/use-can';
import { create, edit, show, destroy } from '@/routes/admin/pages';

export default function Index({ pages }: { pages: { data: ContentItem[] } }) {
    const manage = useCan('pages.manage');

    return (
        <ContentList
            items={pages.data}
            kind="Page"
            manage={manage}
            createUrl={create.url()}
            itemUrl={(slug) => (manage ? edit.url(slug) : show.url(slug))}
            deleteUrl={(slug) => destroy.url(slug)}
        />
    );
}
