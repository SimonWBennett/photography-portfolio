import { useForm } from '@inertiajs/react';
import ConfirmDeleteButton from '@/components/confirm-delete-button';

export default function DeleteContentButton({
    title,
    url,
    kind,
    disabled = false,
    variant = 'outline',
    preserveScroll = false,
}: {
    title: string;
    url: string;
    kind: 'blog post' | 'page';
    disabled?: boolean;
    variant?: 'outline' | 'link';
    preserveScroll?: boolean;
}) {
    const form = useForm({});

    return (
        <ConfirmDeleteButton
            label="Delete"
            title={'Delete ' + kind + '?'}
            description={`“${title}” will be removed from the ${kind === 'page' ? 'site' : 'blog'} and kept in the database.`}
            softDelete
            variant={variant}
            disabled={disabled || form.processing}
            onConfirm={() => form.delete(url, { preserveScroll })}
        />
    );
}
