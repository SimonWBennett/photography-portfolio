import { router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

export type ImageOption = {
    slug: string;
    title: string;
    thumbnail: string | null;
    url: string | null;
};

export type PaginationMeta = {
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type ImagePage<T = ImageOption> = {
    data: T[];
    meta: PaginationMeta;
};

export function CollectionPagination({
    meta,
    label,
    items,
}: {
    meta: PaginationMeta;
    label: string;
    items: string;
}) {
    return (
        <ImagePagination
            meta={meta}
            label={label}
            items={items}
            setPage={(page) => {
                const url = new URL(window.location.href);
                url.searchParams.set('page', String(page));
                router.get(url.pathname + url.search);
            }}
        />
    );
}

export default function ImagePagination({
    meta,
    setPage,
    disabled = false,
    label,
    items = 'photos',
}: {
    meta: PaginationMeta;
    items?: string;
    setPage: (page: number) => void;
    disabled?: boolean;
    label: string;
}) {
    const { current_page: currentPage, last_page: totalPages } = meta;

    if (totalPages < 2) {
        return null;
    }

    return (
        <nav
            aria-label={label}
            className="mt-6 flex flex-wrap items-center justify-between gap-4"
        >
            <p className="text-sm text-muted-foreground">
                Showing {meta.from} to {meta.to} of {meta.total} {items}
            </p>
            <div className="flex flex-wrap items-center gap-3">
                <Button
                    type="button"
                    variant="outline"
                    disabled={currentPage === 1 || disabled}
                    onClick={() => setPage(1)}
                >
                    First
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={currentPage === 1 || disabled}
                    onClick={() => setPage(currentPage - 1)}
                >
                    Previous
                </Button>
                <span aria-live="polite" className="text-sm">
                    Page {currentPage} of {totalPages}
                </span>
                <Button
                    type="button"
                    variant="outline"
                    disabled={currentPage === totalPages || disabled}
                    onClick={() => setPage(currentPage + 1)}
                >
                    Next
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    disabled={currentPage === totalPages || disabled}
                    onClick={() => setPage(totalPages)}
                >
                    Last
                </Button>
            </div>
        </nav>
    );
}
