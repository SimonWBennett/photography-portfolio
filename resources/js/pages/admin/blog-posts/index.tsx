import ContentList from '@/components/content-list';
import type { ContentItem } from '@/components/content-list';
import { useCan } from '@/hooks/use-can';
import { create, edit, show, destroy } from '@/routes/admin/blog-posts';

export default function Index({
    blogPosts,
}: {
    blogPosts: { data: ContentItem[] };
}) {
    const manage = useCan('blog-posts.manage');

    return (
        <ContentList
            items={blogPosts.data}
            kind="Blog Post"
            manage={manage}
            createUrl={create.url()}
            itemUrl={(slug) => (manage ? edit.url(slug) : show.url(slug))}
            deleteUrl={(slug) => destroy.url(slug)}
        />
    );
}
