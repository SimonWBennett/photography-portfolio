import { ChevronDown, ChevronRight, GripVertical } from 'lucide-react';
import { Fragment } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import type { useMenuReordering } from '@/hooks/use-menu-reordering';
import type { MenuLocation, NavigationMenuItem } from '@/lib/menu-order';
import { groupMenu } from '@/lib/menu-order';
import { cn } from '@/lib/utils';
import { MenuItemCells, expandedGroupTint } from './menu-item-form';

const menuColumns =
    'grid-cols-[var(--menu-controls,2.5rem)_3rem_minmax(0,0.75fr)_minmax(0,1.75fr)_4.5rem] items-center gap-2 @min-[36rem]:grid-cols-[var(--menu-controls,2.5rem)_3rem_minmax(0,0.75fr)_minmax(0,1.75fr)_5.5rem_9rem]';

export function MenuGroup({
    location,
    name,
    items,
    ordering,
    openParentId,
    setOpenParentId,
    saving,
    setSaving,
    drafts,
    renderDrafts,
    addDraft,
    deleteItem,
}: {
    location: MenuLocation;
    name: string;
    items: Record<string, NavigationMenuItem>;
    ordering: ReturnType<typeof useMenuReordering>;
    openParentId: number | null;
    setOpenParentId: React.Dispatch<React.SetStateAction<number | null>>;
    saving: boolean;
    setSaving: (saving: boolean) => void;
    drafts: Record<string, number[]>;
    renderDrafts: (
        location: MenuLocation,
        name: string,
        parentId: number,
        siblings: NavigationMenuItem[],
        order?: number,
    ) => ReactNode;
    addDraft: (group: string) => void;
    deleteItem: (item: NavigationMenuItem, group: string) => void;
}) {
    const {
        dragPreview,
        pendingOrder,
        startDrag,
        previewDrop,
        moveItem,
        drop,
        cancelDrag,
    } = ordering;
    const menu = `${location}:${name}`;
    const menuItems = Object.values(items);
    const { rows, siblings, topLevelIds, indices } = groupMenu(
        menuItems,
        menu,
        pendingOrder,
    );
    const previewing = menuItems.some(({ id }) => id === dragPreview?.itemId);
    const previewPositions = new Map(
        previewing
            ? groupMenu(menuItems, menu, dragPreview).rows.map(
                  ({ id }, index) => [id, index],
              )
            : [],
    );

    return (
        <table
            role="table"
            aria-label={`${location} ${name} menu`}
            className="@container block w-full"
        >
            <thead role="rowgroup" className="block">
                <tr
                    role="row"
                    className={cn('grid border-b py-2 text-sm', menuColumns)}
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
                    <td role="cell" className="absolute @min-[36rem]:static" />
                </tr>
            </thead>
            <tbody
                role="rowgroup"
                className="flex flex-col"
                onDrop={(event) => {
                    const target =
                        event.target instanceof Element
                            ? event.target.closest('tr')
                            : null;

                    if (
                        !previewing ||
                        dragPreview?.group !==
                            menu + ':' + target?.getAttribute('data-parent-id')
                    ) {
                        return;
                    }

                    event.preventDefault();
                    drop();
                }}
            >
                {rows.flatMap((item, rowIndex) => {
                    const group = `${menu}:${item.parent_id}`;
                    const siblingRows = siblings(item.parent_id);
                    const index = indices.get(item.id) ?? -1;
                    const order = previewPositions.get(item.id);
                    const isChild = item.parent_id !== 0;
                    const childCount = isChild ? 0 : siblings(item.id).length;
                    const parentId = isChild ? item.parent_id : item.id;
                    const endsChildList =
                        topLevelIds.has(parentId) &&
                        rows[rowIndex + 1]?.parent_id !== parentId;
                    const children = endsChildList ? siblings(parentId) : [];
                    const parentOrder = previewPositions.get(parentId);
                    const childControlsOrder =
                        parentOrder === undefined
                            ? undefined
                            : parentOrder + children.length;
                    const expanded = openParentId === item.id;
                    const insideExpandedGroup = item.parent_id === openParentId;
                    const hasVisibleChildren =
                        expanded &&
                        (childCount > 0 ||
                            Boolean(drafts[`${menu}:${item.id}`]?.length));
                    const hidden =
                        isChild &&
                        topLevelIds.has(item.parent_id) &&
                        openParentId !== item.parent_id;

                    return [
                        <tr
                            key={item.id}
                            role="row"
                            className={cn(
                                menuColumns,
                                'py-2',
                                (expanded || insideExpandedGroup) &&
                                    expandedGroupTint,
                                expanded && 'rounded-t-md',
                                !hasVisibleChildren && 'border-b',
                                hidden ? 'hidden' : 'grid',
                                isChild &&
                                    !insideExpandedGroup &&
                                    'ml-4 [--menu-controls:1.5rem]',
                            )}
                            hidden={hidden}
                            data-parent-id={item.parent_id}
                            style={{
                                order,
                                opacity:
                                    dragPreview?.itemId === item.id ||
                                    dragPreview?.itemId === item.parent_id
                                        ? 0.35
                                        : undefined,
                            }}
                            onDragOver={(event) => {
                                previewDrop(event, group, item.id);
                            }}
                        >
                            <td
                                role="cell"
                                className={cn(
                                    'flex items-center',
                                    insideExpandedGroup && 'pl-4',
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
                                    onDragStart={(event) => {
                                        startDrag(
                                            event,
                                            group,
                                            item.id,
                                            siblingRows,
                                        );
                                    }}
                                    onDragEnd={cancelDrag}
                                    onKeyDown={(event) => {
                                        if (
                                            event.key !== 'ArrowUp' &&
                                            event.key !== 'ArrowDown'
                                        ) {
                                            return;
                                        }

                                        event.preventDefault();
                                        const target =
                                            siblingRows[
                                                index +
                                                    (event.key === 'ArrowUp'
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
                                        aria-expanded={expanded}
                                        onClick={() =>
                                            setOpenParentId((current) =>
                                                current === item.id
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
                            <MenuItemCells
                                item={item}
                                childCount={isChild ? null : childCount}
                                saving={saving}
                                onSaving={setSaving}
                                onDelete={() =>
                                    deleteItem(item, `${menu}:${item.id}`)
                                }
                            />
                        </tr>,
                        endsChildList && (
                            <Fragment key={`child-controls-${parentId}`}>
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
                                    hidden={openParentId !== parentId}
                                    style={{
                                        order: childControlsOrder,
                                        opacity:
                                            dragPreview?.itemId === parentId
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
                                                addDraft(`${menu}:${parentId}`)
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
                        previewing ? rows.length : undefined,
                    )}
            </tbody>
        </table>
    );
}
