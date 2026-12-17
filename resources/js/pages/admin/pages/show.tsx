import { Head, Link } from '@inertiajs/react';
import { index } from '@/routes/admin/pages';

type Page = {
    title: string;
    body: string;
    published_at: string | null;
};

export default function Show({ page }: { page: Page }) {
    return (
        <article className="max-w-3xl space-y-5 p-6">
            <Head title={page.title} />
            <Link className="text-sm underline" href={index()}>
                All pages
            </Link>
            <h1 className="text-2xl font-semibold">{page.title}</h1>
            <p className="text-sm text-muted-foreground">
                {page.published_at ?? 'Draft'}
            </p>
            <h2 className="font-semibold">Markdown</h2>
            <pre className="rounded-md border p-4 wrap-anywhere whitespace-pre-wrap">
                {page.body}
            </pre>
        </article>
    );
}
