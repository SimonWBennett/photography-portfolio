---
paths:
  - '**/*.php'
---

# Php

## Iteration over collections and arrays
Prefer collection methods for transforming or filtering existing Laravel collections and native array functions for straightforward transformations of native arrays. Use `foreach` when imperative steps, conditional branching, side effects or early termination make the code clearer.
Avoid unnecessary conversions from arrays to collections and do not change iteration mechanisms solely for stylistic consistency.
