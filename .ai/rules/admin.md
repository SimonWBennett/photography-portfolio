---
paths:
  - 'app/Http/Controllers/Admin/**'
---

# Admin

## Controller delegation
Inject feature actions into controller methods for queries and mutations. Keep request handling and response composition in the controller.

## Admin Inertia model props
Shape admin model props with dedicated JSON resources for each view or selector. Annotate each resource with its model using `@mixin` and declare its output array shape.

## Title-derived slugs
Use `TitleSlug::from()` wherever an image or photo-book slug is derived from a title, including previews and validation.
