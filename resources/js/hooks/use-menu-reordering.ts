import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { DragEvent } from 'react';
import { toast } from 'sonner';
import { moveSibling } from '@/lib/menu-order';
import type { MenuOrder, DragPreview } from '@/lib/menu-order';
import { reorder } from '@/routes/admin/navigation';
import type { MainMenuItem } from '@/types/site';

export function useMenuReordering(
    saving: boolean,
    setSaving: (value: boolean) => void,
) {
    const [dragPreview, setDragPreview] = useState<DragPreview | null>(null);
    const [pendingOrder, setPendingOrder] = useState<MenuOrder | null>(null);

    function saveOrder(group: string, order: number[]) {
        if (saving) {
            return;
        }

        router.visit(reorder(), {
            data: {
                items: order.map((id, index) => ({ id, position: index + 1 })),
            },
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                setSaving(true);
                setPendingOrder({ group, order });
            },
            onFinish: () => {
                setSaving(false);
                setPendingOrder(null);
            },
            onError: (errors) => {
                toast.error(
                    typeof errors.items === 'string'
                        ? errors.items
                        : 'Could not save the menu order.',
                );
            },
        });
    }

    function startDrag(
        event: DragEvent<HTMLButtonElement>,
        group: string,
        itemId: number,
        rows: MainMenuItem[],
    ) {
        const row = event.currentTarget.closest('tr');
        const body = row?.parentElement;

        if (saving || !row || !body) {
            event.preventDefault();

            return;
        }

        const bounds = row.getBoundingClientRect();
        const image = document.createElement('table');
        image.className = '@container block rounded-md bg-background shadow-lg';
        const imageBody = image.createTBody();
        imageBody.className = 'flex flex-col';
        const rowImage = row.cloneNode(true) as HTMLTableRowElement;
        rowImage.classList.remove('ml-4');
        imageBody.append(rowImage);

        for (const child of body.children) {
            if (
                child instanceof HTMLTableRowElement &&
                !child.hidden &&
                child.dataset.parentId === String(itemId)
            ) {
                imageBody.append(child.cloneNode(true));
            }
        }

        Object.assign(image.style, {
            position: 'fixed',
            top: '0',
            left: '0',
            width: `${bounds.width}px`,
            opacity: '0.65',
            pointerEvents: 'none',
            zIndex: '9999',
        });
        image.setAttribute('aria-hidden', 'true');
        document.body.append(image);

        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(itemId));
        event.dataTransfer.setDragImage(
            image,
            event.clientX - bounds.left,
            event.clientY - bounds.top,
        );
        requestAnimationFrame(() => image.remove());
        const order = rows.map(({ id }) => id);

        setDragPreview({
            group,
            itemId,
            order,
            originalIndex: order.indexOf(itemId),
        });
    }

    function previewDrop(
        event: DragEvent<HTMLTableRowElement>,
        group: string,
        target: number,
    ) {
        if (dragPreview?.group !== group) {
            return;
        }

        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';

        const { order, itemId } = dragPreview;
        const from = order.indexOf(itemId);
        const to = order.indexOf(target);
        const { top, height } = event.currentTarget.getBoundingClientRect();
        const belowMiddle = event.clientY >= top + height / 2;

        if (from === to || belowMiddle !== from < to) {
            return;
        }

        setDragPreview({
            ...dragPreview,
            order: moveSibling(order, itemId, target),
        });
    }

    function moveItem(
        group: string,
        items: MainMenuItem[],
        source: number,
        target: number,
    ) {
        const order = items.map(({ id }) => id);
        const moved = moveSibling(order, source, target);

        if (moved !== order) {
            saveOrder(group, moved);
        }
    }

    function drop() {
        if (
            dragPreview &&
            dragPreview.order.indexOf(dragPreview.itemId) !==
                dragPreview.originalIndex
        ) {
            saveOrder(dragPreview.group, dragPreview.order);
        }

        setDragPreview(null);
    }

    return {
        dragPreview,
        pendingOrder,
        startDrag,
        previewDrop,
        moveItem,
        drop,
        cancelDrag: () => setDragPreview(null),
    };
}
