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
| `89c770a98be787cf8a3c8b628567abb2ad246ad939d98374540e855e8ca3eebc` | `desktop-label-badge.png` |
| `0ff4f9ef9a4a504ea43822908c97d98d5e4c79221c2b61b6959e98b966636708` | `desktop-nav-bar-rest.png` |
| `35b5ec030b3fea6e2b095ca59c5cebc1c239dcfe201cdde6a7215745394de90c` | `desktop-panel-category-columns.png` |
| `51d5423c0968741a581dda6f4bf9ef3b7a777c8f9d654afdbaf748ad77e65a61` | `desktop-panel-closes-hover.png` |
| `c08ff02ea8b8806f80bc7950df7aefd30ba07db7628deea5a9c55cba238eb748` | `desktop-panel-featured-cms-block.png` |
| `e16897db82863ad4cdc8b8e95edd12d726b46184994767efc9d9bd8a9ec02131` | `desktop-panel-featured-image.png` |
| `fe3fe5c965257e9d65835d106fea134ff322f7971ba1df969db3aa1955f4787b` | `desktop-panel-featured-products.png` |
| `75421a07329b0fcf6a2132e94d9c51e2275261fe7e3bbcee7b507e5a9b0809be` | `desktop-panel-open-hover.png` |
| `25c1e84f9525c82c68741427dda97b9bd7087b5f18de538d70613e6f34629c01` | `desktop-skeleton-loading.png` |
| `588e16c070e46a13a35735a49774a2a9c3a396f3d77b21cc4cfaa4e3240106e9` | `desktop-toggle-see-all.png` |
| `98ba7a02bf261342ea7c98289c850e6c90f359732a3f43e47a03ec55a88763c8` | `mobile-accordion-expanded.png` |
| `082fcbb0b5c121b3c289e4fda942114b9e5cbd00743c0d6ad1423310e1e35ff1` | `mobile-accordion-rest.png` |
| `34b26b898583862744a238325e5fd3fa7f46eae5e61214f2f305a8ad713d2db3` | `mobile-chevron-rotation.png` |
| `1d7907a1b1feb187cfcd403cfb1d03e09f005ee9c5da174d701595dcbde32b83` | `mobile-featured-image.png` |
| `74440178a975dd500728bbb3fef2e5bda7fbfb050d44057d3bbd8d94b477c1f2` | `mobile-subcategory-stack.png` |

Last reviewed: 2026-12-29, every picture opened and compared by Claude (Magento Build session), from the
walkthrough `20261229T125202Z-47c5126`.
