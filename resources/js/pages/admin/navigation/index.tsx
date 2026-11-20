import { Head, useForm } from '@inertiajs/react';
import { ChevronDown, ChevronRight, GripVertical } from 'lucide-react';
import { Fragment, useRef, useState } from 'react';
import type { DragEvent, FC } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { create } from '@/routes/admin/navigation';
import type { MainMenuItem } from '@/types/site';

type MenuLocation = 'header' | 'footer';

type NavigationMenuItem = MainMenuItem & {
    parent_id: number;
    position: number;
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

type DragPreview = {
    group: string;
    itemId: number;
    order: number[];
};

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
        <li
            className={parentId === 0 ? 'border-b py-2' : 'ml-8 border-b py-2'}
            style={{ order, opacity: draggedWithParent ? 0.35 : undefined }}
            hidden={hidden}
            data-parent-id={parentId}
        >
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
            </form>
        </li>
    );
}

const Navigation: FC<NavigationProps> = ({ menuLocations, menus }) => {
    const [dragPreview, setDragPreview] = useState<DragPreview | null>(null);
    const [orders, setOrders] = useState<Record<string, number[]>>({});
    const nextDraftId = useRef(0);
    const [drafts, setDrafts] = useState<Record<string, number[]>>({});
    const [openParentId, setOpenParentId] = useState<number | null>(null);
    const [saving, setSaving] = useState(false);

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
        const row = event.currentTarget.closest('li');

        const list = row?.parentElement;

        if (!row || !list) {
            event.preventDefault();

            return;
        }

        const bounds = row.getBoundingClientRect();
        const image = document.createElement('ul');
        image.className = 'flex flex-col rounded-md bg-background shadow-lg';
        const rowImage = row.cloneNode(true) as HTMLLIElement;
        rowImage.classList.remove('ml-8');
        image.append(rowImage);

        for (const child of list.children) {
            if (
                child instanceof HTMLLIElement &&
                !child.hidden &&
                child.dataset.parentId === String(itemId)
            ) {
                image.append(child.cloneNode(true));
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
        setDragPreview({ group, itemId, order: rows.map(({ id }) => id) });
    }

    function previewDrop(
        event: DragEvent<HTMLLIElement>,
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
        setOrders((current) => ({ ...current, [group]: order }));
    }

    return (
        <div className="p-6">
            <Head title="Navigation" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold">Navigation</h1>
            </div>

            <div className="space-y-6 overflow-x-auto">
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
                                        : orders[group];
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
                                <div key={name}>
                                    <ul
                                        className="flex flex-col"
                                        onDrop={(event) => {
                                            if (!dragPreview || !previewing) {
                                                return;
                                            }

                                            event.preventDefault();
                                            setOrders((current) => ({
                                                ...current,
                                                [dragPreview.group]:
                                                    dragPreview.order,
                                            }));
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
                                            const hidden =
                                                isChild &&
                                                topLevelIds.has(
                                                    item.parent_id,
                                                ) &&
                                                openParentId !== item.parent_id;

                                            return [
                                                <li
                                                    key={item.id}
                                                    className={cn(
                                                        'flex-wrap items-center justify-between gap-2 border-b py-2',
                                                        hidden
                                                            ? 'hidden'
                                                            : 'flex',
                                                        isChild && 'ml-8',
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
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="icon"
                                                        className="cursor-grab active:cursor-grabbing"
                                                        aria-label={`Reorder ${item.text}`}
                                                        aria-keyshortcuts="ArrowUp ArrowDown"
                                                        draggable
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
                                                        onKeyDown={(event) => {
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
                                                    <div className="min-w-0 flex-1">
                                                        <span>{item.text}</span>
                                                        <span className="ml-3 text-sm text-muted-foreground">
                                                            {item.href}
                                                        </span>
                                                    </div>
                                                    <div className="ml-auto flex items-center gap-2">
                                                        {!isChild && (
                                                            <span className="text-sm whitespace-nowrap text-muted-foreground">
                                                                {childCount ===
                                                                1
                                                                    ? '(1 child)'
                                                                    : `(${childCount} children)`}
                                                            </span>
                                                        )}
                                                        <Button
                                                            type="button"
                                                            variant="outline"
                                                            size="sm"
                                                            disabled
                                                        >
                                                            Edit
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="destructive"
                                                            size="sm"
                                                            disabled
                                                        >
                                                            Delete
                                                        </Button>
                                                    </div>
                                                </li>,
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
                                                        <li
                                                            className="ml-8 border-b py-2"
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
                                                        </li>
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
                                    </ul>
                                </div>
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
