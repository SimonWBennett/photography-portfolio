import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { FC } from 'react';
import { toast } from 'sonner';
import { MenuGroup } from '@/components/navigation/menu-group';
import {
    DraftMenuItemRow,
    TargetLabel,
} from '@/components/navigation/menu-item-form';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/hooks/use-can';
import { useMenuReordering } from '@/hooks/use-menu-reordering';
import type { MenuLocation, NavigationMenuItem } from '@/lib/menu-order';
import { destroy } from '@/routes/admin/navigation';

type NavigationProps = {
    menuLocations: MenuLocation[];
    menus: Partial<
        Record<MenuLocation, Record<string, Record<string, NavigationMenuItem>>>
    >;
};

const Navigation: FC<NavigationProps> = ({ menuLocations, menus }) => {
    const manage = useCan('navigation.manage');
    const canReadPages = useCan('pages.read');
    const [pageSearch, setPageSearch] = useState('');
    const nextDraftId = useRef(0);
    const [drafts, setDrafts] = useState<Record<string, number[]>>({});
    const [openParentId, setOpenParentId] = useState<number | null>(null);
    const [saving, setSaving] = useState(false);
    const ordering = useMenuReordering(saving, setSaving);

    useEffect(() => {
        if (!manage || !canReadPages) {
            return;
        }

        let cancel: (() => void) | undefined;
        const timer = window.setTimeout(() => {
            router.reload({
                only: ['pageOptions'],
                data: { page_search: pageSearch },
                preserveUrl: true,
                onCancelToken: (token) => {
                    cancel = () => token.cancel();
                },
            });
        }, 300);

        return () => {
            window.clearTimeout(timer);
            cancel?.();
        };
    }, [manage, canReadPages, pageSearch]);

    if (!manage) {
        return (
            <section className="space-y-6 p-6">
                <Head title="Navigation" />
                <h1 className="text-2xl font-semibold">Navigation</h1>
                {menuLocations.map((location) => (
                    <section key={location}>
                        <h2 className="text-xl capitalize">{location}</h2>
                        {Object.entries(menus[location] ?? {}).map(
                            ([name, items]) => {
                                const ordered = Object.values(items).sort(
                                    (a, b) => a.position - b.position,
                                );
                                function row(item: NavigationMenuItem) {
                                    return (
                                        <li
                                            key={item.id}
                                            className="border-b py-2"
                                        >
                                            {item.text}{' '}
                                            {!item.is_active && '(inactive)'}
                                            <span className="block text-sm text-muted-foreground">
                                                <TargetLabel item={item} />
                                            </span>
                                        </li>
                                    );
                                }

                                return (
                                    <div key={name}>
                                        <h3 className="mt-4 font-semibold">
                                            {name}
                                        </h3>
                                        <ul>
                                            {ordered
                                                .filter(
                                                    (item) => !item.parent_id,
                                                )
                                                .map((item) => (
                                                    <li key={item.id}>
                                                        <ul>{row(item)}</ul>
                                                        <ul className="ml-6">
                                                            {ordered
                                                                .filter(
                                                                    (child) =>
                                                                        child.parent_id ===
                                                                        item.id,
                                                                )
                                                                .map(row)}
                                                        </ul>
                                                    </li>
                                                ))}
                                        </ul>
                                    </div>
                                );
                            },
                        )}
                        {!menus[location] && <p>No menu items.</p>}
                    </section>
                ))}
            </section>
        );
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
                draggedWithParent={ordering.dragPreview?.itemId === parentId}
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

    return (
        <div className="p-4">
            <Head title="Navigation" />
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h1 className="text-2xl font-semibold">Navigation</h1>
                {canReadPages && (
                    <Input
                        className="max-w-xs"
                        type="search"
                        aria-label="Search page link targets"
                        placeholder="Search page link targets"
                        maxLength={255}
                        value={pageSearch}
                        onChange={(event) => setPageSearch(event.target.value)}
                    />
                )}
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
                        }).map(([name, items]) => (
                            <MenuGroup
                                key={name}
                                {...{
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
                                }}
                            />
                        ))}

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
