---
paths:
  - 'app/Actions/**'
---

# Actions

## Feature actions
Group application actions by feature and suffix their names with `Action`. Use `handle()` for single operations outside Images and Fortify.

## Eloquent query ownership
Build Eloquent queries directly in feature actions. Keep query construction within the action without introducing a repository or query-object layer.

## Action dependencies
Constructor-inject collaborating actions using private promoted properties.
