import { Head, router, useForm } from '@inertiajs/react';
import { ChevronDown, ChevronRight, GripVertical } from 'lucide-react';
import { Fragment, useId, useRef, useState } from 'react';
import type { DragEvent, FC } from 'react';
import { toast } from 'sonner';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    create,
    destroy,
    reorder,
    update,
    updateStatus,
} from '@/routes/admin/navigation';
import type { MainMenuItem } from '@/types/site';

type MenuLocation = 'header' | 'footer';

type NavigationMenuItem = MainMenuItem & {
    parent_id: number;
    position: number;
    is_active: boolean;
};

type CreateMenuItemData = Pick<MainMenuItem, 'text' | 'href'> & {
    menu_name: string;
    location: MenuLocation;
    position: number;
    parent_id: number;
};

type NavigationProps = {
    menuLocations: MenuLocation[];
    menus: Partial<
        Record<MenuLocation, Record<string, Record<string, NavigationMenuItem>>>
    >;
};

type MenuOrder = {
    group: string;
    order: number[];
};

type DragPreview = MenuOrder & {
    itemId: number;
    originalIndex: number;
};

const menuColumns =
    'grid-cols-[var(--menu-controls,2.5rem)_3rem_minmax(0,0.75fr)_minmax(0,1.75fr)_4.5rem] items-center gap-2 @min-[36rem]:grid-cols-[var(--menu-controls,2.5rem)_3rem_minmax(0,0.75fr)_minmax(0,1.75fr)_5.5rem_9rem]';
const expandedGroupTint = 'bg-muted/60';

function MenuItemCells({
    item,
    childCount,
    saving,
    onSaving,
    onDelete,
}: {
    item: NavigationMenuItem;
    childCount: number | null;
    saving: boolean;
    onSaving: (saving: boolean) => void;
    onDelete: () => void;
}) {
    const [editing, setEditing] = useState(false);
    const formId = useId();
    const { data, setData, errors, clearErrors, submit, processing } = useForm({
        text: item.text,
        href: item.href,
    });

    return (
        <>
            {(['text', 'href'] as const).map((field) => (
                <td
                    key={field}
                    role="cell"
                    className={cn(
                        'min-w-0 wrap-anywhere',
                        field === 'href' &&
                            !editing &&
                            'text-sm text-muted-foreground',
                    )}
                >
                    {editing ? (
                        <>
                            <Input
                                form={formId}
                                type="text"
                                aria-label={field === 'text' ? 'Text' : 'Href'}
                                aria-invalid={Boolean(errors[field])}
                                value={data[field]}
                                onChange={(event) =>
                                    setData(field, event.target.value)
                                }
                                autoFocus={field === 'text'}
                                required
                            />
                            {errors[field] && (
                                <p
                                    role="alert"
                                    className="text-sm text-destructive"
                                >
                                    {errors[field]}
                                </p>
                            )}
                        </>
                    ) : (
                        item[field]
                    )}
                </td>
            ))}
            <td
                role="cell"
                className="text-center text-sm text-muted-foreground"
            >
                {childCount === 1
                    ? '(1 child)'
                    : childCount !== null && `(${childCount} children)`}
            </td>
            <td
                role="cell"
                className="col-span-full flex flex-wrap items-center justify-end gap-2 @min-[36rem]:col-span-1"
            >
                {editing ? (
                    <form
                        id={formId}
                        className="flex shrink-0 gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();

                            if (saving) {
                                return;
                            }

                            submit(update(item.id), {
                                preserveScroll: true,
                                onStart: () => onSaving(true),
                                onFinish: () => onSaving(false),
                                onSuccess: () => setEditing(false),
                            });
                        }}
                    >
                        <Button type="submit" size="sm" disabled={saving}>
                            Save
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={processing}
                            onClick={() => setEditing(false)}
                        >
                            Cancel
                        </Button>
                    </form>
                ) : (
                    <>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={saving}
                            onClick={() => {
                                setData({ text: item.text, href: item.href });
                                clearErrors();
                                setEditing(true);
                            }}
                        >
                            Edit
                        </Button>
                        <ConfirmDeleteButton
                            label="Delete"
                            title={`Delete ${item.text}?`}
                            description={
                                childCount === null
                                    ? 'This will permanently delete the menu item.'
                                    : 'This will permanently delete the menu item and any attached children.'
                            }
                            size="sm"
                            disabled={saving}
                            onConfirm={onDelete}
                        />
                    </>
                )}
            </td>
        </>
    );
}

function DraftMenuItemRow({
    location,
    menuName,
    parentId,
    position,
    order,
    hidden,
    draggedWithParent,
    saving,
    onSaving,
    onRemove,
}: {
    location: MenuLocation;
    menuName: string;
    parentId: number;
    position: number;
    order?: number;
    hidden?: boolean;
    draggedWithParent: boolean;
    saving: boolean;
    onSaving: (saving: boolean) => void;
    onRemove: () => void;
}) {
    const { data, setData, errors, submit, processing, transform } = useForm({
        text: '',
        href: '',
    });

    return (
        <tr
            role="row"
            className={cn(
                'border-b py-2',
                parentId !== 0 && [expandedGroupTint, 'pl-4'],
            )}
            style={{ order, opacity: draggedWithParent ? 0.35 : undefined }}
            hidden={hidden}
            data-parent-id={parentId}
        >
            <td role="cell" colSpan={6} className="block">
                <form
                    className="flex flex-wrap items-start gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (saving) {
                            return;
                        }

                        transform((fields): CreateMenuItemData => ({
                            ...fields,
                            menu_name: menuName,
                            location,
                            position,
                            parent_id: parentId,
                        }));
                        submit(create(), {
                            preserveScroll: true,
                            onStart: () => onSaving(true),
                            onFinish: () => onSaving(false),
                            onSuccess: onRemove,
                        });
                    }}
                >
                    <div className="min-w-32 flex-1">
                        <Input
                            type="text"
                            aria-label="Text"
                            aria-invalid={Boolean(errors.text)}
                            placeholder="Text"
                            value={data.text}
                            onChange={(event) =>
                                setData('text', event.target.value)
                            }
                            required
                        />
                        {errors.text && <p role="alert">{errors.text}</p>}
                    </div>
                    <div className="min-w-32 flex-1">
                        <Input
                            type="text"
                            aria-label="Href"
                            aria-invalid={Boolean(errors.href)}
                            placeholder="Href"
                            value={data.href}
                            onChange={(event) =>
                                setData('href', event.target.value)
                            }
                            required
                        />
                        {errors.href && <p role="alert">{errors.href}</p>}
                    </div>
                    <div className="ml-auto flex shrink-0 gap-2">
                        <Button type="submit" size="sm" disabled={saving}>
                            Save
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            disabled={processing}
                            onClick={onRemove}
                        >
                            Cancel
                        </Button>
                    </div>
                </form>
            </td>
        </tr>
    );
}

const Navigation: FC<NavigationProps> = ({ menuLocations, menus }) => {
    const [dragPreview, setDragPreview] = useState<DragPreview | null>(null);
    const [pendingOrder, setPendingOrder] = useState<MenuOrder | null>(null);
    const nextDraftId = useRef(0);
    const [drafts, setDrafts] = useState<Record<string, number[]>>({});
    const [openParentId, setOpenParentId] = useState<number | null>(null);
    const [saving, setSaving] = useState(false);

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

    function deleteItem(item: NavigationMenuItem, childGroup: string) {
        router.visit(destroy(item.id), {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setSaving(true),
            onFinish: () => setSaving(false),
            onSuccess: () => {
                setOpenParentId((current) =>
                    current === item.id ? null : current,
                );
                setDrafts((current) => ({ ...current, [childGroup]: [] }));
            },
            onError: () => {
                toast.error('Could not delete the menu item.');
            },
        });
    }

    function addDraft(group: string) {
        const id = nextDraftId.current++;

        setDrafts((current) => ({
            ...current,
            [group]: [...(current[group] ?? []), id],
        }));
    }

    function renderDrafts(
        location: MenuLocation,
        menuName: string,
        parentId: number,
        siblings: NavigationMenuItem[],
        order?: number,
    ) {
        const group = `${location}:${menuName}:${parentId}`;
        const position =
            siblings.reduce((max, item) => Math.max(max, item.position), 0) + 1;

        return drafts[group]?.map((id) => (
            <DraftMenuItemRow
                key={`draft-${id}`}
                location={location}
                menuName={menuName}
                parentId={parentId}
                position={position}
                order={order}
                hidden={parentId !== 0 && openParentId !== parentId}
                draggedWithParent={dragPreview?.itemId === parentId}
                saving={saving}
                onSaving={setSaving}
                onRemove={() => {
                    setDrafts((current) => ({
                        ...current,
                        [group]: current[group].filter(
                            (draftId) => draftId !== id,
                        ),
                    }));
                }}
            />
        ));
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

        const nextOrder = [...order];
        nextOrder.splice(from, 1);
        nextOrder.splice(to, 0, itemId);
        setDragPreview({ ...dragPreview, order: nextOrder });
    }

    function moveItem(
        group: string,
        items: MainMenuItem[],
        source: number,
        target: number,
    ) {
        const order = items.map(({ id }) => id);
        const from = order.indexOf(source);
        const to = order.indexOf(target);

        if (from < 0 || to < 0 || from === to) {
            return;
        }

        order.splice(from, 1);
        order.splice(to, 0, source);
        saveOrder(group, order);
    }

    return (
        <div className="p-4">
            <Head title="Navigation" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold">Navigation</h1>
            </div>

            <div className="space-y-6">
                {menuLocations.map((location) => (
                    <section key={location} className="space-y-3">
                        <h2 className="text-xl font-semibold capitalize">
                            {location}
                        </h2>
                        {Object.entries<Record<string, NavigationMenuItem>>({
                            ...menus[location],
                            ...(drafts[`${location}:main:0`]?.length &&
                            !menus[location]?.main
                                ? { main: {} }
                                : {}),
                        }).map(([name, items]) => {
                            const menu = `${location}:${name}`;
                            const menuItems = Object.values(items);

                            function siblings(parentId: number, live = false) {
                                const group = `${menu}:${parentId}`;
                                const order =
                                    live && dragPreview?.group === group
                                        ? dragPreview.order
                                        : pendingOrder?.group === group
                                          ? pendingOrder.order
                                          : undefined;
                                const positions = new Map(
                                    order?.map((id, index) => [id, index]),
                                );

                                return menuItems
                                    .filter(
                                        (item) => item.parent_id === parentId,
                                    )
                                    .sort(
                                        (a, b) =>
                                            (positions.get(a.id) ??
                                                positions.size) -
                                            (positions.get(b.id) ??
                                                positions.size),
                                    );
                            }

                            function orderedRows(live = false) {
                                const tree = siblings(0, live).flatMap(
                                    (item) => [
                                        item,
                                        ...siblings(item.id, live),
                                    ],
                                );
                                const included = new Set(
                                    tree.map(({ id }) => id),
                                );

                                return [
                                    ...tree,
                                    ...menuItems.filter(
                                        ({ id }) => !included.has(id),
                                    ),
                                ];
                            }

                            const rows = orderedRows();
                            const topLevelIds = new Set(
                                siblings(0).map(({ id }) => id),
                            );
                            const previewing = menuItems.some(
                                ({ id }) => id === dragPreview?.itemId,
                            );
                            const previewPositions = new Map(
                                previewing
                                    ? orderedRows(true).map(({ id }, index) => [
                                          id,
                                          index,
                                      ])
                                    : [],
                            );

                            return (
                                <table
                                    key={name}
                                    role="table"
                                    aria-label={`${location} ${name} menu`}
                                    className="@container block w-full"
                                >
                                    <thead role="rowgroup" className="block">
                                        <tr
                                            role="row"
                                            className={cn(
                                                'grid border-b py-2 text-sm',
                                                menuColumns,
                                            )}
                                        >
                                            <td role="cell" />
                                            <th
                                                role="columnheader"
                                                scope="col"
                                                className="text-center font-medium"
                                            >
                                                Active
                                            </th>
                                            <th
                                                role="columnheader"
                                                scope="col"
                                                className="text-left font-medium"
                                            >
                                                Name
                                            </th>
                                            <th
                                                role="columnheader"
                                                scope="col"
                                                className="text-left font-medium"
                                            >
                                                Path
                                            </th>
                                            <td role="cell" />
                                            <td
                                                role="cell"
                                                className="absolute @min-[36rem]:static"
                                            />
                                        </tr>
                                    </thead>
                                    <tbody
                                        role="rowgroup"
                                        className="flex flex-col"
                                        onDrop={(event) => {
                                            if (!dragPreview || !previewing) {
                                                return;
                                            }

                                            event.preventDefault();
                                            const {
                                                group,
                                                itemId,
                                                order,
                                                originalIndex,
                                            } = dragPreview;

                                            if (
                                                order.indexOf(itemId) !==
                                                originalIndex
                                            ) {
                                                saveOrder(group, order);
                                            }

                                            setDragPreview(null);
                                        }}
                                    >
                                        {rows.flatMap((item, rowIndex) => {
                                            const group = `${menu}:${item.parent_id}`;
                                            const siblingRows = siblings(
                                                item.parent_id,
                                            );
                                            const index = siblingRows.findIndex(
                                                ({ id }) => id === item.id,
                                            );
                                            const order = previewPositions.get(
                                                item.id,
                                            );
                                            const isChild =
                                                item.parent_id !== 0;
                                            const childCount = isChild
                                                ? 0
                                                : siblings(item.id).length;
                                            const parentId = isChild
                                                ? item.parent_id
                                                : item.id;
                                            const endsChildList =
                                                topLevelIds.has(parentId) &&
                                                rows[rowIndex + 1]
                                                    ?.parent_id !== parentId;
                                            const children = endsChildList
                                                ? siblings(parentId)
                                                : [];
                                            const parentOrder =
                                                previewPositions.get(parentId);
                                            const childControlsOrder =
                                                parentOrder === undefined
                                                    ? undefined
                                                    : parentOrder +
                                                      children.length;
                                            const expanded =
                                                openParentId === item.id;
                                            const insideExpandedGroup =
                                                item.parent_id === openParentId;
                                            const hasVisibleChildren =
                                                expanded &&
                                                (childCount > 0 ||
                                                    Boolean(
                                                        drafts[
                                                            `${menu}:${item.id}`
                                                        ]?.length,
                                                    ));
                                            const hidden =
                                                isChild &&
                                                topLevelIds.has(
                                                    item.parent_id,
                                                ) &&
                                                openParentId !== item.parent_id;

                                            return [
                                                <tr
                                                    key={item.id}
                                                    role="row"
                                                    className={cn(
                                                        menuColumns,
                                                        'py-2',
                                                        (expanded ||
                                                            insideExpandedGroup) &&
                                                            expandedGroupTint,
                                                        expanded &&
                                                            'rounded-t-md',
                                                        !hasVisibleChildren &&
                                                            'border-b',
                                                        hidden
                                                            ? 'hidden'
                                                            : 'grid',
                                                        isChild &&
                                                            !insideExpandedGroup &&
                                                            'ml-4 [--menu-controls:1.5rem]',
                                                    )}
                                                    hidden={hidden}
                                                    data-parent-id={
                                                        item.parent_id
                                                    }
                                                    style={{
                                                        order,
                                                        opacity:
                                                            dragPreview?.itemId ===
                                                                item.id ||
                                                            dragPreview?.itemId ===
                                                                item.parent_id
                                                                ? 0.35
                                                                : undefined,
                                                    }}
                                                    onDragOver={(event) => {
                                                        previewDrop(
                                                            event,
                                                            group,
                                                            item.id,
                                                        );
                                                    }}
                                                >
                                                    <td
                                                        role="cell"
                                                        className={cn(
                                                            'flex items-center',
                                                            insideExpandedGroup &&
                                                                'pl-4',
                                                        )}
                                                    >
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            className="size-5 h-6 cursor-grab active:cursor-grabbing"
                                                            aria-label={`Reorder ${item.text}`}
                                                            aria-keyshortcuts="ArrowUp ArrowDown"
                                                            draggable={!saving}
                                                            onDragStart={(
                                                                event,
                                                            ) => {
                                                                startDrag(
                                                                    event,
                                                                    group,
                                                                    item.id,
                                                                    siblingRows,
                                                                );
                                                            }}
                                                            onDragEnd={() => {
                                                                setDragPreview(
                                                                    null,
                                                                );
                                                            }}
                                                            onKeyDown={(
                                                                event,
                                                            ) => {
                                                                if (
                                                                    event.key !==
                                                                        'ArrowUp' &&
                                                                    event.key !==
                                                                        'ArrowDown'
                                                                ) {
                                                                    return;
                                                                }

                                                                event.preventDefault();
                                                                const target =
                                                                    siblingRows[
                                                                        index +
                                                                            (event.key ===
                                                                            'ArrowUp'
                                                                                ? -1
                                                                                : 1)
                                                                    ];

                                                                if (target) {
                                                                    moveItem(
                                                                        group,
                                                                        siblingRows,
                                                                        item.id,
                                                                        target.id,
                                                                    );
                                                                }
                                                            }}
                                                        >
                                                            <GripVertical aria-hidden="true" />
                                                        </Button>
                                                        {!isChild && (
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon"
                                                                className="size-5 h-6"
                                                                aria-label={`Children of ${item.text}`}
                                                                aria-expanded={
                                                                    expanded
                                                                }
                                                                onClick={() =>
                                                                    setOpenParentId(
                                                                        (
                                                                            current,
                                                                        ) =>
                                                                            current ===
                                                                            item.id
                                                                                ? null
                                                                                : item.id,
                                                                    )
                                                                }
                                                            >
                                                                {expanded ? (
                                                                    <ChevronDown aria-hidden="true" />
                                                                ) : (
                                                                    <ChevronRight aria-hidden="true" />
                                                                )}
                                                            </Button>
                                                        )}
                                                    </td>
                                                    <td
                                                        role="cell"
                                                        className="flex justify-center"
                                                    >
                                                        <Checkbox
                                                            aria-label={`Active status for ${item.text}`}
                                                            checked={
                                                                item.is_active
                                                            }
                                                            disabled={saving}
                                                            onCheckedChange={(
                                                                checked,
                                                            ) => {
                                                                router.visit(
                                                                    updateStatus(
                                                                        item.id,
                                                                    ),
                                                                    {
                                                                        data: {
                                                                            is_active:
                                                                                checked ===
                                                                                true,
                                                                        },
                                                                        preserveScroll: true,
                                                                        preserveState: true,
                                                                        onStart:
                                                                            () =>
                                                                                setSaving(
                                                                                    true,
                                                                                ),
                                                                        onFinish:
                                                                            () =>
                                                                                setSaving(
                                                                                    false,
                                                                                ),
                                                                        onError:
                                                                            () => {
                                                                                toast.error(
                                                                                    'Could not update menu item status.',
                                                                                );
                                                                            },
                                                                    },
                                                                );
                                                            }}
                                                        />
                                                    </td>
                                                    <MenuItemCells
                                                        item={item}
                                                        childCount={
                                                            isChild
                                                                ? null
                                                                : childCount
                                                        }
                                                        saving={saving}
                                                        onSaving={setSaving}
                                                        onDelete={() =>
                                                            deleteItem(
                                                                item,
                                                                `${menu}:${item.id}`,
                                                            )
                                                        }
                                                    />
                                                </tr>,
                                                endsChildList && (
                                                    <Fragment
                                                        key={`child-controls-${parentId}`}
                                                    >
                                                        {renderDrafts(
                                                            location,
                                                            name,
                                                            parentId,
                                                            children,
                                                            childControlsOrder,
                                                        )}
                                                        <tr
                                                            role="row"
                                                            className={cn(
                                                                expandedGroupTint,
                                                                'rounded-b-md border-b py-2 pl-4',
                                                            )}
                                                            hidden={
                                                                openParentId !==
                                                                parentId
                                                            }
                                                            style={{
                                                                order: childControlsOrder,
                                                                opacity:
                                                                    dragPreview?.itemId ===
                                                                    parentId
                                                                        ? 0.35
                                                                        : undefined,
                                                            }}
                                                        >
                                                            <td
                                                                role="cell"
                                                                colSpan={6}
                                                                className="block"
                                                            >
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        addDraft(
                                                                            `${menu}:${parentId}`,
                                                                        )
                                                                    }
                                                                >
                                                                    Add Child
                                                                </Button>
                                                            </td>
                                                        </tr>
                                                    </Fragment>
                                                ),
                                            ];
                                        })}
                                        {name === 'main' &&
                                            renderDrafts(
                                                location,
                                                name,
                                                0,
                                                siblings(0),
                                                previewing
                                                    ? rows.length
                                                    : undefined,
                                            )}
                                    </tbody>
                                </table>
                            );
                        })}

                        <Button
                            type="button"
                            size="sm"
                            onClick={() => addDraft(`${location}:main:0`)}
                        >
                            Add New Menu Item
                        </Button>
                    </section>
                ))}
            </div>
        </div>
    );
};

export default Navigation;
