---
paths:
  - 'app/Actions/NavigationAdmin/**'
---

# Navigation Admin

## Validated action payloads
Pass grouped form fields to actions as associative arrays with PHPDoc array shapes.

## Menu hierarchy transactions
Wrap menu creation, deletion and reordering in a transaction with three attempts. Lock the relevant existing parent, item or sibling group before changing the hierarchy.
