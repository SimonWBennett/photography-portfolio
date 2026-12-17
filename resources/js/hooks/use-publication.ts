import type { FormDataConvertible } from '@inertiajs/core';
import { useState } from 'react';

function localDateTime(timestamp: string) {
    const date = new Date(timestamp);
    const local = new Date(date.getTime() - date.getTimezoneOffset() * 60_000);

    return local.toISOString().slice(0, date.getSeconds() ? 19 : 16);
}

export function usePublication(publishedAt?: string | null) {
    const [draft, setDraft] = useState(publishedAt === null);
    const publishTime = publishedAt ? localDateTime(publishedAt) : '';

    function publicationTimestamp(value: string) {
        if (draft) {
            return null;
        }

        if (publishedAt && value === publishTime) {
            return publishedAt;
        }

        return new Date(value).toISOString();
    }

    function transform(data: Record<string, FormDataConvertible>) {
        return {
            ...data,
            published_at: publicationTimestamp(String(data.published_at)),
        };
    }

    return { draft, setDraft, publishTime, transform };
}
