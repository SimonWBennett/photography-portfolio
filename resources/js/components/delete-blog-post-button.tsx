import { useForm } from '@inertiajs/react';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import { destroy } from '@/routes/admin/blog-posts';

export default function DeleteBlogPostButton({
    post,
    disabled = false,
    variant = 'outline',
    preserveScroll = false,
}: {
    post: { slug: string; title: string };
    disabled?: boolean;
    variant?: 'outline' | 'link';
    preserveScroll?: boolean;
}) {
    const form = useForm({});

    return (
        <ConfirmDeleteButton
            label="Delete"
            title="Delete blog post?"
            description={`“${post.title}” will be removed from the blog and kept in the database.`}
            softDelete
            variant={variant}
            disabled={disabled || form.processing}
            onConfirm={() =>
                form.delete(destroy.url(post.slug), { preserveScroll })
            }
        />
    );
}
