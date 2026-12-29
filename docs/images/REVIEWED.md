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
| not looked at yet | `desktop-label-badge.png` |
| not looked at yet | `desktop-nav-bar-rest.png` |
| not looked at yet | `desktop-panel-category-columns.png` |
| not looked at yet | `desktop-panel-closes-hover.png` |
| not looked at yet | `desktop-panel-featured-cms-block.png` |
| not looked at yet | `desktop-panel-featured-image.png` |
| not looked at yet | `desktop-panel-featured-products.png` |
| not looked at yet | `desktop-panel-open-hover.png` |
| not looked at yet | `desktop-skeleton-loading.png` |
| not looked at yet | `desktop-toggle-see-all.png` |
| not looked at yet | `mobile-accordion-expanded.png` |
| not looked at yet | `mobile-accordion-rest.png` |
| not looked at yet | `mobile-chevron-rotation.png` |
| not looked at yet | `mobile-featured-image.png` |
| not looked at yet | `mobile-subcategory-stack.png` |

Last reviewed: not yet. The pictures in this folder are older than this record: five of them show our own shop, and
four show an example picture that has been replaced. The next walkthrough replaces them all.
