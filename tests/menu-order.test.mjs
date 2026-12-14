import assert from 'node:assert/strict';
import test from 'node:test';
import { groupMenu, moveSibling } from '../resources/js/lib/menu-order.ts';

const items = [
    [1, 0],
    [3, 1],
    [2, 0],
    [4, 1],
    [5, 9],
].map(([id, parent_id]) => ({ id, parent_id }));
const ids = (pending) =>
    groupMenu(items, 'header:main', pending).rows.map((row) => row.id);

test('optimistic ordering keeps child rows, orphans and independent groups intact', () => {
    assert.deepEqual(
        ids({ group: 'header:main:0', order: [2, 1] }),
        [2, 1, 3, 4, 5],
    );
    assert.deepEqual(
        ids({ group: 'header:main:1', order: [4, 3] }),
        [1, 4, 3, 2, 5],
    );
    assert.deepEqual(
        ids({ group: 'footer:main:0', order: [2, 1] }),
        [1, 3, 4, 2, 5],
    );
    assert.deepEqual(ids(), [1, 3, 4, 2, 5]);
});

test('moving siblings is immutable and ignores destinations outside the group', () => {
    const order = [1, 2, 3];
    assert.deepEqual(moveSibling(order, 1, 3), [2, 3, 1]);
    assert.deepEqual(moveSibling(order, 3, 1), [3, 1, 2]);
    assert.equal(moveSibling(order, 2, 4), order);
    assert.deepEqual(order, [1, 2, 3]);
});
