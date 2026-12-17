import { Form, Head } from '@inertiajs/react';
import ContentFields from '@/components/content-fields';
import type { ContentData } from '@/components/content-fields';
import DeleteContentButton from '@/components/delete-content-button';
import { usePublication } from '@/hooks/use-publication';
import { index, store, update, destroy } from '@/routes/admin/pages';

export type PageFormData = ContentData;

export default function PageForm({ page }: { page?: PageFormData }) {
    const publication = usePublication(page?.published_at);
    const heading = page ? 'Edit Page' : 'Create Page';

    return (
        <div className="p-6">
            <Head title={heading} />
            <h1 className="mb-6 text-2xl font-semibold">{heading}</h1>
            <Form
                action={page ? update(page.slug) : store()}
                className="grid max-w-5xl items-start gap-6 md:grid-cols-[minmax(0,1fr)_18rem]"
                transform={publication.transform}
            >
                {({ errors, processing }) => (
                    <ContentFields
                        content={page}
                        kind="page"
                        errors={errors}
                        processing={processing}
                        publication={publication}
                        cancelUrl={index.url()}
                        deleteButton={
                            page && (
                                <DeleteContentButton
                                    kind="page"
                                    title={page.title}
                                    url={destroy.url(page.slug)}
                                    disabled={processing}
                                />
                            )
                        }
                    />
                )}
            </Form>
        </div>
    );
}
