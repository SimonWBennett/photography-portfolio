---
paths:
  - app/Http/Controllers/PhotoBookController.php
---

# Controllers Photobookcontroller Php

## Image media loading
Eager-load media for displayed images and cover images at the query site. Load missing media on an already-bound image before serialization.

## Photo-book cover membership
Only expose a cover when the cover image belongs to the book's selected images. Otherwise return a null cover.
