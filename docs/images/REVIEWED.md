# Reviewed images - MegaMenuHyva

Every picture this package ships, with the sha256 of the file somebody has looked at.

**A picture must never show:** a real host name (ours or a customer's), a `.test` development host, an admin front
name or path, an admin secret URL key, a form key, a session id, an API token, a customer name, email or address, or
an order number.

**Where the pictures come from.** Every picture is taken by a step of the browser walkthrough in the repository of the
core module (`MegaMenu/Test/Playwright`, run with `STOREFRONT=hyva`), on an example store with made-up data. This
package has no walkthrough of its own. `guide-pictures.js` there lists the spec and the step of each picture, and what
it shows; `rig/guide-copy.js <run folder> --hyva <this checkout>` copies the pictures of a green run over these files
and prints the old and the new sha256. It does not write here.

Whoever has opened a picture and compared it with that list puts its sha256 in backticks into its row, and their name
and the date below. `TheReviewRecordNamesEveryPictureTest` wants one row for each picture, and a sha256 that is the
file's.

| sha256 | file |
| :--- | :--- |
| `3fbeb5c23e61e0edce7ce58f321e7e354da0c9feb953f088163f739903261295` | `desktop-label-badge.png` |
| `a6dbe18207ad6a4e27c759b4f4e0d6c93159d55109c729a6ff5ef7a0147c66f1` | `desktop-nav-bar-rest.png` |
| `d9988b8dba93870cb7a1ac30193393d503e098a6504d5df99fe7aeb6225d63ae` | `desktop-panel-category-columns.png` |
| `6d4ad9b9ce9488aa923ffba3f490a509afd7832acbb498929c448f91cf191f90` | `desktop-panel-closes-hover.png` |
| `d779bcfd749e02edf3fc8dc02cd7052fcbbdd33a9384c9af6bb02b678de3807e` | `desktop-panel-featured-cms-block.png` |
| `c06e35f6c3ad194cf316fd6e89cd78f88973ebc43d6d83ed165a566cbe89c417` | `desktop-panel-featured-image.png` |
| `5aeb6617f57e13c894cfff166ad6f5d77f3fb9cd2f45aa801d6c40049fdd8d69` | `desktop-panel-featured-products.png` |
| `de4bab267b0a3d258e4707f4c028582226da938f59122a274abd3c51d75cfa82` | `desktop-panel-open-hover.png` |
| `5625beb59af212f2ef72ca188946ea7a103ef0d20a9665d8f2c7ead4f625d735` | `desktop-skeleton-loading.png` |
| `2a4f0e7cef87f7235d47f58b6de997e9af9d1a78749ff2480e685ef57434b12b` | `desktop-toggle-see-all.png` |
| `98ba7a02bf261342ea7c98289c850e6c90f359732a3f43e47a03ec55a88763c8` | `mobile-accordion-expanded.png` |
| `1708620e8d39f84cfce7154bbedd44476e1c01fb4b598c39157284a7a643e136` | `mobile-accordion-rest.png` |
| `1b316bb5e309fa35a4c2bf8bade70aee2806df3b5bddc7f3116c444faba7a03f` | `mobile-chevron-rotation.png` |
| `1d7907a1b1feb187cfcd403cfb1d03e09f005ee9c5da174d701595dcbde32b83` | `mobile-featured-image.png` |
| `74440178a975dd500728bbb3fef2e5bda7fbfb050d44057d3bbd8d94b477c1f2` | `mobile-subcategory-stack.png` |

Last reviewed: 2026-12-29, every picture opened and compared by Claude (Magento Build session), from the
walkthrough `20261229T212843Z-09bcaee` (core `09bcaee`, Hyvä `bb62cc8`).
