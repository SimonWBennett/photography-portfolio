---
paths:
  - 'app/Http/Controllers/**'
---

# Controllers

## Explicit controller routes
Declare individual HTTP verb routes targeting methods on multi-action controllers.

## Implicit route model binding
Use implicit route model binding for model parameters. Match the route parameter to the type-hinted controller argument and specify the binding key for slug-based routes, such as `{photoBook:slug}`.
