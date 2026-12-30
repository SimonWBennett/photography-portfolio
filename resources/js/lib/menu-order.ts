import type { MainMenuItem } from '@/types/site';

export type MenuLocation = 'header' | 'footer';

export type PageOption = {
    id: number;
    slug: string;
    title: string;
    status: 'Draft' | 'Scheduled' | 'Published';
};

export type NavigationMenuItem = Omit<MainMenuItem, 'href'> & {
    href: string | null;
    page_id: number | null;
    page: PageOption | null;
    parent_id: number;
    position: number;
    is_active: boolean;
};

export type MenuOrder = {
    group: string;
    order: number[];
};

export type DragPreview = MenuOrder & {
    itemId: number;
    originalIndex: number;
};

export function moveSibling(order: number[], source: number, target: number) {
    const from = order.indexOf(source);
    const to = order.indexOf(target);

    if (from < 0 || to < 0 || from === to) {
        return order;
    }

    const next = [...order];
    next.splice(from, 1);
    next.splice(to, 0, source);

    return next;
}

// The server already orders siblings by position and ID.
export function groupMenu(
    items: NavigationMenuItem[],
    menu: string,
    pending?: MenuOrder | null,
) {
    const groups = new Map<number, NavigationMenuItem[]>();
    const byId = new Map(items.map((item) => [item.id, item]));

    for (const item of items) {
        const siblings = groups.get(item.parent_id) ?? [];
        siblings.push(item);
        groups.set(item.parent_id, siblings);
    }

    if (pending) {
        const first = byId.get(pending.order[0]);

        if (first && pending.group === menu + ':' + first.parent_id) {
            const siblings = groups.get(first.parent_id) ?? [];
            const positions = new Map(
                pending.order.map((id, index) => [id, index]),
            );
            siblings.sort(
                (a, b) =>
                    (positions.get(a.id) ?? positions.size) -
                    (positions.get(b.id) ?? positions.size),
            );
        }
    }

    const siblings = (parent: number) => groups.get(parent) ?? [];
    const roots = siblings(0);
    const topLevelIds = new Set(roots.map((item) => item.id));
    const rows = roots.flatMap((item) => [item, ...siblings(item.id)]);
    rows.push(
        ...items.filter(
            (item) => item.parent_id !== 0 && !topLevelIds.has(item.parent_id),
        ),
    );
    const indices = new Map<number, number>();

    for (const group of groups.values()) {
        group.forEach((item, index) => indices.set(item.id, index));
    }

    return { rows, siblings, topLevelIds, indices };
}
