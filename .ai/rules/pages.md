---
paths:
  - 'resources/js/pages/**'
---

# Pages

## Inertia layout selection
Use the `admin/` page-name prefix for screens that need AdminLayout. Let the central Inertia resolver apply SiteLayout to all other pages.

## Inertia React forms
Prefer Inertia's `<Form>` component for straightforward forms. Use `useForm` when complex state management, programmatic submission or form data manipulation is required. Choose by functional requirements regardless of application area.
