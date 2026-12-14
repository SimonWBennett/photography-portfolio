---
paths:
  - 'app/Actions/PhotoBooks/**'
---

# Photo Books

## Validated action payloads
Pass grouped form fields to actions as associative arrays with PHPDoc array shapes.

## Admin Inertia model props
Shape admin model props with dedicated JSON resources for each view or selector. Annotate each resource with its model using `@mixin` and declare its output array shape.

## Generated slug collisions
Catch unique constraint violations when writing a title-derived slug and return a validation error keyed to `slug`.

## Image media loading
Eager-load media for displayed images and cover images at the query site. Load missing media on an already-bound image before serialization.
