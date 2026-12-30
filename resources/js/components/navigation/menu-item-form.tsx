import { router, useForm, usePage } from '@inertiajs/react';
import { useId, useState } from 'react';
import { toast } from 'sonner';
import ConfirmDeleteButton from '@/components/confirm-delete-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useCan } from '@/hooks/use-can';
import type {
    MenuLocation,
    NavigationMenuItem,
    PageOption,
} from '@/lib/menu-order';
import { cn } from '@/lib/utils';
import { create, update, updateStatus } from '@/routes/admin/navigation';
import { show } from '@/routes/pages';

type CreateMenuItemData = {
    text: string;
    href: string;
    page_id: string;
    menu_name: string;
    location: MenuLocation;
    position: number;
    parent_id: number;
};

export const expandedGroupTint = 'bg-muted/60';

export function MenuItemCells({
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
        href: item.href ?? '',
        page_id: String(item.page_id ?? ''),
    });

    return (
        <>
            <td role="cell" className="flex justify-center">
                <Checkbox
                    aria-label={`Active status for ${item.text}`}
                    checked={item.is_active}
                    disabled={saving}
                    onCheckedChange={(checked) => {
                        router.visit(updateStatus(item.id), {
                            data: {
                                is_active: checked === true,
                            },
                            preserveScroll: true,
                            preserveState: true,
                            onStart: () => onSaving(true),
                            onFinish: () => onSaving(false),
                            onError: () => {
                                toast.error(
                                    'Could not update menu item status.',
                                );
                            },
                        });
                    }}
                />
            </td>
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
                        <MenuField
                            formId={formId}
                            field={field}
                            value={data[field]}
                            error={
                                field === 'href'
                                    ? (errors.page_id ?? errors.href)
                                    : errors.text
                            }
                            pageId={data.page_id}
                            initialPage={item.page}
                            onPageChange={(page_id) =>
                                setData({ ...data, page_id, href: '' })
                            }
                            onChange={(value) => setData(field, value)}
                        />
                    ) : field === 'href' ? (
                        <TargetLabel item={item} />
                    ) : (
                        item.text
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
                                setData({
                                    text: item.text,
                                    href: item.href ?? '',
                                    page_id: String(item.page_id ?? ''),
                                });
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

export function DraftMenuItemRow({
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
        page_id: '',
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
                    {(['text', 'href'] as const).map((field) => (
                        <div key={field} className="min-w-32 flex-1">
                            <MenuField
                                field={field}
                                value={data[field]}
                                error={
                                    field === 'href'
                                        ? (errors.page_id ?? errors.href)
                                        : errors.text
                                }
                                pageId={data.page_id}
                                onPageChange={(page_id) =>
                                    setData({ ...data, page_id, href: '' })
                                }
                                onChange={(value) => setData(field, value)}
                            />
                        </div>
                    ))}{' '}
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

function MenuField({
    field,
    pageId,
    initialPage = null,
    onPageChange,
    value,
    error,
    onChange,
    formId,
}: {
    field: 'text' | 'href';
    pageId: string;
    initialPage?: PageOption | null;
    onPageChange: (id: string) => void;
    value: string;
    error?: string;
    onChange: (value: string) => void;
    formId?: string;
}) {
    const { pageOptions } = usePage<{ pageOptions: PageOption[] }>().props;
    const canReadPages = useCan('pages.read');
    const [selectedPage, setSelectedPage] = useState(initialPage);
    const label = field === 'text' ? 'Text' : 'Href';

    return (
        <>
            {field === 'href' && (canReadPages || pageId) && (
                <select
                    className="mb-1 h-9 w-full rounded-md border border-input bg-background px-2 text-sm"
                    aria-label="Link target"
                    form={formId}
                    value={pageId}
                    onChange={(event) => {
                        const id = event.target.value;
                        setSelectedPage(
                            pageOptions.find(
                                (page) => String(page.id) === id,
                            ) ?? null,
                        );
                        onPageChange(id);
                    }}
                >
                    <option value="">Manual path</option>
                    {pageId &&
                        !pageOptions.some(
                            (page) => String(page.id) === pageId,
                        ) && (
                            <option value={pageId}>
                                {selectedPage &&
                                String(selectedPage.id) === pageId
                                    ? selectedPage.title +
                                      ' (' +
                                      selectedPage.status +
                                      ')'
                                    : 'Unavailable page'}
                            </option>
                        )}
                    {pageOptions.map((page) => (
                        <option key={page.id} value={page.id}>
                            {page.title} ({page.status})
                        </option>
                    ))}
                </select>
            )}
            {(field === 'text' || !pageId) && (
                <Input
                    form={formId}
                    type="text"
                    aria-label={label}
                    placeholder={label}
                    aria-invalid={Boolean(error)}
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    autoFocus={Boolean(formId) && field === 'text'}
                    required
                />
            )}
            {error && (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
        </>
    );
}

export function TargetLabel({ item }: { item: NavigationMenuItem }) {
    if (item.page_id === null) {
        return item.href;
    }

    const page = item.page;

    return page ? (
        <>
            {show.url(page.slug)} ({page.status})
        </>
    ) : (
        'Unavailable page'
    );
}
