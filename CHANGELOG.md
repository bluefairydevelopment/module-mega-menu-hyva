# Changelog — BlueFairy_MegaMenuHyva

## Unreleased

### Fixed

- **A featured product shows the price Magento's product lists show the shopper**, with special prices and the customer group's tier price for one piece. Those were left out, a bundle and a grouped product showed $0.00, and a configurable product's price was converted twice in another currency. This comes with the core module 2.2.
- A featured product has no price where that is below its minimum advertised price (MAP), as in Magento's product lists. This comes with the core module 2.2.
- **With Enable Mega Menu at No, the store shows Hyvä's own menu**, on desktop and phone. It showed a menu of this extension without labels and panels, in which a category with subcategories was a button and not a link.
- **A menu change shows on pages that are already cached.** The menu's cache tags did not reach the full page cache on Hyvä, so a saved menu item appeared only when the cache was flushed or ran out. This holds for Magento's own page cache and for Varnish.
- A desktop panel always stands inside the window, at every width, each time it opens and after the window is resized. It was cut off in windows around 1024 px, and could change its place from one opening to the next.
- A panel longer than the window can be scrolled to its end, under a sticky header too. In Firefox the Tab key goes to its first link, not to the panel itself.
- Escape closes a panel that hovering opened, wherever the keyboard focus is. A panel opened with a click or a key, or with the keyboard focus inside, no longer closes when the pointer leaves it. One panel is open at a time.
- The menu bar shows at once, before the page's scripts have started.
- Panels load in shops in a subdirectory: the menu asks the store's own GraphQL address.
- The link of the featured picture has a name for screen readers, the category's; the phone menu's dialog has one too; and the link or button of the page that is open is marked as current, also among the plain links that show when a panel cannot load.
- A link to a part of a page or to a filtered list, such as `/gear.html#sale` or `/gear.html?color=red`, is marked as the open page only there, and no longer on `/gear.html` itself.
- A panel without an answer after 8 seconds shows the plain links; the grey placeholder stayed. After that, or after a refused request, the menu waits 15 seconds before it asks for that panel again.
- Without the GraphQL companion the panels show the plain links at once. The menu sent a request that nothing could answer, and showed the grey placeholder until it was refused.
- Screen readers announce that a panel is loading. The text was there, but hidden from them.
- A theme whose stylesheet is still built with Tailwind 3 finds the menu's classes. The package had a file for Tailwind 4 only.
- The badge in the phone menu has its icon, and the default blue when no colour is set, as on the desktop.
- Featured type *Image* without a picture no longer leaves an empty link and column.
- **A category without subcategories whose panel has nothing in it becomes a plain link.** It opened an empty panel, for example when the product list in its CMS block had no products for this shopper. The same goes for a CMS block with only a *Map* in a store without a key for Google Maps, or only a frame that the menu takes out, also in a box with a class of your own, and for one with only another thing that the menu takes out of a block, such as a drawing. That is known only when the panel has arrived, so the category is a button until it is opened for the first time on a page. The keyboard focus moves to the link. A category whose CMS block is all hidden in Page Builder is a link from the start; this comes with the core module. A theme with its own copy of `desktop.phtml` has to take this over.
- The plain links, shown when a panel cannot load and for a category without a panel, use the URL and badge of a child override.
- The badge of a subcategory stands beside its name in the panel, not below it.
- **A product widget in a panel's CMS block shows its products.** None of them were there. Each product now shows with the theme's own product card: picture, name, price and what else is plain text, with links to the product's page. Buttons, swatches, fields and the rating are left out, because they need scripts or drawings that a panel does not have. A price that Magento shows only after a click is left out too. This holds for *Catalog Products List*, Page Builder's *Products* and Hyvä's product slider. The products stand in rows, as many in each as the panel has room for, also those of a carousel or slider. This needs the core module 2.2 and the GraphQL companion 2.2. The package now requires `magento/module-catalog` and `magento/module-eav`, which every Magento store has.
- **A product widget in a panel's CMS block shows each shopper their own prices**, for their customer group, currency and tax address. It could show a price made for another shopper. This comes with the GraphQL companion 2.2.
- **A Page Builder *Slider* in a panel's CMS block has its arrows and dots, and buttons with *All buttons are same size* are equally wide**, as on a CMS page. They were missing, and each button was as wide as its own text. The arrows and the look of the slider come from the theme. A theme with its own copy of `desktop.phtml` has to take this over.
- **The colours, borders, spacing, alignment and minimum heights of a block made with Page Builder show in a panel**, as on a CMS page, and what is hidden there is hidden in the panel. They were missing. An *HTML Code* element has its alignment, border and spacing, and its code no longer shows when the element is hidden. If its HTML leaves an element open, the code shows without them, unless the element is hidden in every window. Your panels can look different after the update. Styles of your own, for example in an *HTML Code* element, are still left out. This needs the core module 2.2 and the GraphQL companion 2.2. A theme with its own copy of `desktop.phtml` has to take this over; without that its panels look as before.
- **The background pictures of Page Builder's rows, columns, banners and slides show in a panel**, with the size, place and repeat that they have on a CMS page. They were missing. They load when the shopper opens the panel, not before. The picture of a row with *Enable Parallax* stands still. A theme with its own copy of `desktop.phtml` has to take this over.
- **A button or an overlay of a banner or a slide that is set to *On Hover* in Page Builder shows in a panel** while the pointer is on the banner or slide, or the keyboard focus in it. On a device without a pointer, such as a tablet, both show all the time.
- **A Page Builder video background in a panel's CMS block plays while the panel is open**, with its fallback picture. It did not show. Nothing of it is loaded before the panel has been open for a moment (0.4 seconds), so a pointer that passes over the bar loads nothing, and a phone's menu never does. As on a CMS page on Hyvä, the video of a row plays only with *Enable Parallax* on. The browser asks YouTube or Vimeo for the player, and for a preview picture where the video has no fallback picture, at that moment for a banner or a row, and for a slide when it has been in view for a quarter of a second. A theme with its own copy of `desktop.phtml` has to take this over.
- **A video file in a panel's CMS block stops when the panel closes**, in Page Builder's *Video* element and typed as HTML. It played on in the closed panel, and was asked for before the panel was opened. Now it loads when the panel opens. One that plays by itself goes on at the next opening; any other stays where the shopper left it. The same holds for sound files. A theme with its own copy of `desktop.phtml` has to take this over.
- **A Page Builder *Video* element with an address of YouTube or Vimeo shows its player in a panel**, as wide as the room in the panel, or its *Maximum Width*, and so does such a player that is typed as an `<iframe>`, for example in an *HTML Code* element. They showed nothing. The browser asks YouTube or Vimeo for the player when the panel has been open for a moment (0.4 seconds), not before, and never for a phone's menu. The player goes when the panel closes, and begins anew at the next opening. A panel stays open while the shopper uses a player in it, until one click on its button or outside. Another item replaces it when the pointer rests there, if hovering opened the panel, and else with a click. The limits: the menu does not ask the shopper for consent first, players in slides out of view are asked for too, and the Escape key does not close the panel from inside a player. The README says more, under "CMS block content not rendering". The menu makes the frame itself and takes only the address from the block, and a width and height that are typed as numbers; every other frame is still removed. A category with only such a video in its panel keeps its button. A theme with its own copy of `desktop.phtml` has to take this over.
- **A Page Builder *Map* in a panel's CMS block shows its places.** It was an empty space. Google is asked for the map when the panel has been open for a moment (0.4 seconds), not before, and never by a phone's menu. This needs the store's key for Google Maps. While there is a key, the menu has it in the HTML of every page, also of one without a map, so restrict the key to your store's addresses at Google. A map without a location, or in a store without a key, takes no room. A theme with its own copy of `desktop.phtml` has to take this over.
- **Nothing in a CMS block runs a script in a panel, also not through Alpine.js.** The menu took scripts out of a block, but left the attributes that Alpine.js reads, and Alpine.js ran what was in them. They are taken out now. If you have put something into a block by hand that needs Alpine.js, such as a list that opens on a click, it no longer works in a panel, and a text that only Alpine.js kept hidden shows all the time. A window that lies over the page, such as a size chart that opens on a click, is left out. A block with nothing but such a window, with a text in it, keeps its button, and its panel is empty. What a style, a class or a closed `<dialog>` hides stays hidden, what is in a `<template>` is not there, and what Alpine.js would fill in stays empty or shows its placeholder. On a CMS page it works as before. Page Builder's elements do not need Alpine.js. Hyvä's own slider, that of its default theme 1.4 or later, still turns with its arrows and dots: the menu starts it. A category without subcategories whose block has only what Alpine.js fills in becomes a plain link, unless a further box with a class or an ID of your own is round it, which your theme's styles can fill. A theme with its own copy of `desktop.phtml` has to take this over.
- **A category changed in the menu shows the change at once, whatever the size of the menu.** A category that was enabled again could stay out of cached pages, and one deleted through the API could stay in a menu of more than 200 categories. This comes with the core module 2.2.
- **On Adobe Commerce, the desktop panels hold Category Permissions.** They named categories, featured products and, on 2.4.8, prices that are hidden from the shopper's customer group. This comes with the GraphQL companion 2.2 and the core module 2.2.

### Changed

- **The core module 2.2 or later is required, and the GraphQL companion, if you use it, has to be 2.2 or later.**
  Update all the mega menu packages together: with an older one, cached panels could show old content.
- **Hyvä's theme module 1.4.0 or later is required.** The package allowed 1.3.11, but the phone menu needs a dialog that Hyvä first shipped in 1.4.0.
- **A featured CMS block with something that needs Alpine.js stops working in a panel.** See "Before You Update" in the README.
- **Panels can come from the page cache.** The menu asks for them with GET, so Magento's page cache or Varnish can answer. A panel with featured products, or with a CMS block that has a widget or another code in double braces, is built for each request, because prices depend on the shopper. One with a CMS block of only text, pictures and links is kept. If a firewall or proxy refuses GET requests to `/graphql`, allow them: the menu shows plain links until then.
- **On Adobe Commerce with Category Permissions, Varnish or Fastly keeps the panels for each customer group.** The menu sends Magento's cache id (`X-Magento-Cache-Id`) with every panel after the first one in a browser tab, and keeps this id in the tab's session storage. Shoppers share a kept panel when their customer group, store view, currency and tax rate are the same, and with Adobe Commerce B2B their company too. After the shopper has been in another tab or window, Magento builds the next panel. Magento's built-in page cache keeps no panels while the permissions are on.
- On Adobe Commerce with Category Permissions, a panel that was made for another customer group than the page is not shown: the page shows its plain links until the next page is loaded. This happens after a login or logout in another tab. A keyboard focus that was in such a panel moves to its menu button. Where GraphQL does not use the session (`graphql/session/disable` is 1), signed-in customers always see the plain links. A theme's own copy of an older `desktop.phtml` does not compare the groups.
- The package now requires Magento's customer module, which is part of every Magento store.
- For developers: while Category Permissions are on, the menu root has `data-page-version` and `data-customer-group`.
- For themes that build on the menu's markup: the menu root has `data-graphql-url` and no `x-cloak`, panels have `data-megamenu-panel`, and `data-children`, `panelAlign` and `checkPanelAlign()` are gone. A theme with its own copy of `desktop.phtml` or `mobile.phtml` has to take over these fixes.
- A desktop panel opens when the pointer has stayed on its item for a moment (0.12 seconds). A pointer that only crosses the menu bar opens nothing and sends no request. A click or a key opens at once.
- The menu templates' styles changed: rebuild your theme's CSS after the update.
- The package no longer contains `docs/MARKETING.txt`, the text of our product listing. The extension never used it.
- In the GraphQL answers a subcategory has the `level` 1, as without this companion. It had 0.
- For developers: the constructor of `Model\HyvaNavigationSource` has a new last argument, the core module's `Model\Config`.

### Documentation

- The README has a new section, *Before You Update*: what to check first, and how to update the packages together.
- The README has a new section on Adobe Commerce's Category Permissions, with what is cached while they are on and what the browser keeps, when a page shows plain links instead of its panels, and which response headers a proxy or CDN has to let through.
- The README says that the GraphQL companion is recommended, not required, and gives the command that enables the other two modules without it.
- The path to the settings is written as the admin shows it: Stores → Configuration → BlueFairy Extensions → Mega Menu.
- The installation steps name this package as free on public Packagist, and show how to add the private Composer repository for the paid core module, with your repository slug and your login.
- The installation steps now rebuild the theme stylesheet before static content is deployed.
- **Do not use `module:disable` on the core module to pause the mega menu.** The next `setup:upgrade` that runs while the core module is disabled deletes its tables, with the whole mega menu setup in them. The README now warns of this and names the setting that pauses the menu.
- The README says what changes on the storefront when this companion is disabled.
- The README says on which editions and versions of Magento each kind of test ran, and on which versions of PHP.
- The README says how a theme keeps a menu template of its own.
- Every picture of the features guide is new, taken on an example store.
- The features guide says what each picture shows.
- The features guide says that a panel opens after 0.12 seconds, and that a category without a mega menu still opens a list of its subcategories.
- The README says what a theme that pins its header has to do for the panels.
- The features guide and the README describe the phone menu as it is: the subcategories of an item slide over the menu, one list at a time, and no chevron turns. They described an accordion with a "Multiple Open" setting, which does not exist.
- The features guide says when `has_panel` is true: a column count alone does not give an item a panel.
- The README no longer says that an update leaves the templates and the markup as they were.
- The features guide says that a panel's columns stand one under the other, that the category form offers 1 to 6 of them, and that a featured image or products get the rest of the panel's width.
- The features guide shows the `megaMenuPanel` query the menu sends. The two queries it showed before used a field that does not exist.
- The README and the features guide are corrected on six points:
  - Going back to a page closes the menu; it does not empty the panel cache.
  - The module registers five Alpine objects, not two.
  - **Enable Debug Logging** logs cache purges after a save or a delete, and saves of a category's Mega Menu section, not GraphQL queries. In production mode Magento needs a setting of its own for `debug.log`.
  - Widgets, variables and other directives in a featured CMS block are rendered.
  - Root-relative URLs are accepted in a panel, as well as `http://` and `https://`.
  - `has_panel` is a field of the `megaMenu` query, not something to look for in the database.
- The README said that `on*` attributes in a featured CMS block run. They are removed. The README and the features guide now list everything the menu removes from a block, and say that the rest stays.
- The troubleshooting steps say where to look when a panel does not load: a GraphQL error is in the answer of the `/graphql` request. The browser console shows only network errors and answers that are not JSON.
- "Browser Support" in the features guide says which browser our automated tests of the Hyvä menu use. It named browsers they do not run in.
- A comment in the desktop template said that event handlers in a featured CMS block run. The menu removes them.
- The documents use the field names of the admin, such as **Enable Mega Menu** and **Featured Content Type**.
- The README says what orders the menu: categories follow the category tree, and *Sort Order* applies to CMS Page and Custom Link items. It described a setting that does not exist.
- The features guide describes the loading placeholder as it is, and says that a CMS block stands above the links.
- The picture of the featured products leaves their prices out, and its caption says so. The shop shows them.
- The command that uninstalls the core module names the GraphQL companion, because Magento refuses it while that one is installed.

## 2.2.0 — 2026-11-27

**This package is now free and open source under the MIT licence, and lives in its own public
repository**, `github.com/bluefairydevelopment/module-mega-menu-hyva`, published on packagist.org.
It was a package inside the paid `module-mega-menu` monorepo and declared `proprietary`.

No template, component or behaviour changes. What changes is how you get it and what you may do
with it:

- `composer require bluefairy/module-mega-menu-hyva` now works with no repository configuration and
  no credentials, because the package is on public Packagist.
- The core module it extends, `bluefairy/module-mega-menu` (`^2.0`), is still a paid extension, as
  is `bluefairy/module-mega-menu-graph-ql`, which the Hyvä desktop panels load their content
  through. Install those from wherever you bought them. Adobe's Marketplace repository carries no
  `hyva-themes/*` packages, which is why a Hyvä companion cannot be listed there and is distributed
  this way instead.
- `LICENSE.txt` is the MIT licence. It was the paid end-user licence agreement, which defined the
  Software as `BlueFairy_MegaMenu`, `BlueFairy_MegaMenuGraphQl` **and this package** together; that
  is no longer the arrangement, and no licence key or purchase covers this package.
- The README no longer links to `../MegaMenu/README.md`, which does not exist outside the monorepo.
- `Test/Playwright/` is not published. It drives our own test rig through its `rig-lib.sh` and is
  infrastructure rather than part of the package; no already-published BlueFairy Hyvä companion
  ships it. The PHPUnit unit and integration suites and the Node component tests are all here, as
  they are in the other companions.

A minor version rather than a patch: no code changes, but the licence and the distribution channel
both do. The package name is unchanged, so an existing installation resolves 2.2.0 from
packagist.org on its next `composer update` with no configuration change.

## 2.1.3 — 2026-11-25

No change in this package; released with the set so all three packages carry one version.
This package had no `*` requirement to correct. Update all three packages together.

### Changed

- The bundled `LICENSE.txt` states Version 2.1.3, the version this release licenses.

## 2.1.2 — 2026-11-10

### Fixed

- **Under Hyvä's strict CSP the browser refused both menu scripts, so neither menu opened.** There were two reasons.
  First, a comment in the desktop script mentioned the script tag itself. Hyvä's CSP helper puts its nonce on the last
  script tag it finds, so the nonce landed in that comment and the real tag had none. The comment no longer names the
  tag. Second, Hyvä caches the menu's parent block (`topmenu_generic`) for an hour, and a cached copy carries the nonce
  of the request that filled the cache, which no later page accepts. This package now turns that block's cache off;
  the full page cache still caches the page.
- The menus work under Hyvä's strict CSP (the Alpine CSP build). The desktop menu's item and panel attributes held
  JavaScript expressions, such as `canHoverOpen(); openPanel(12)` and `panel.featured.type === 'image'`, which that
  build cannot run, and the console showed CSP errors. Every Alpine attribute now names a property
  or a method; each item carries its category id in `data-panel-item-id`, and the loaded panel is its own component,
  `megaMenuDesktopPanel`. The mobile menu's scroll lock had the same problem. Stores without strict CSP run the same
  templates and components: neither template has a separate path for either mode. The block cache of
  `topmenu_generic` is off on every Hyvä store, with strict CSP or without.

### Changed

- Requires `hyva-themes/magento2-theme-module` 1.3.11 or later (was any version). Both menu templates use
  `Hyva\Theme\ViewModel\HyvaCsp`, which first shipped in 1.3.11; on an older theme module the menus could not render.

### Tests

- A template check fails if an inline script is not registered with Hyvä's CSP helper or an Alpine attribute holds an
  expression. The desktop components are tested with Node's own test runner:
  `node --test MegaMenuHyva/Test/Node/*.test.mjs`.
- Static analysis no longer loads Magento's unit-test framework. No change to the module.

### Documentation

- README, FEATURES.md and the marketing text describe the strict CSP support. FEATURES.md section 6 now describes
  the three desktop components (`megaMenuDesktop`, `megaMenuDesktopItem`, `megaMenuDesktopPanel`) and the
  five-minute panel cache as the code has them; it described an older single component.
- The docs no longer say a timed-out panel request shows the plain child links. A failed query does; a request
  abandoned after 8 seconds leaves the skeleton and is fetched again the next time the panel opens.

## 2.1.1 — 2026-10-29

### Fixed
- **Desktop: Escape now returns focus to the menu button on themes that listen for Escape on the whole page.** A
  header search that refocuses its own button on any Escape moved focus there after the panel closed. An Escape that
  closes a panel now stops at the menu; with no panel open it still reaches the page.

## 2.1.0 — 2026-10-29

### Changed
- **Desktop: each category that opens a panel is now one button.** Its name and its chevron used to be two controls - a
  link to the category page and a separate chevron button - which gave two targets side by side and two Tab stops. Now
  the whole item opens the panel; the chevron points down when closed and turns up when open. Enter, Space or a click
  opens it, Escape closes it and returns focus to it.
- **Desktop: every panel starts with "See all <category>"**, the link to the category page, as the mobile menu does.
  Categories without a panel or children, CMS Page items and Custom Link items are still plain links.
- The open panel's element is in the page (hidden) while closed, so the button's `aria-controls` always names it; the
  button no longer claims `aria-haspopup`, and its screen-reader text is the category name.

### Documentation
- FEATURES.md shows the new desktop toggle and its "See all" link (`docs/images/desktop-toggle-see-all.png`).
- The desktop panel screenshots are re-shot with the "See all" link, and the marketing copy describes the single
  category button (it still named the old "Show submenu for … category" button and `aria-haspopup`).

If your theme overrides `BlueFairy_MegaMenuHyva::html/header/menu/desktop.phtml`, compare it with this release.

## 2.0.2 — 2026-10-14

Documentation and licence wording corrected; no code change.

## 2.0.1 — 2026-10-13

Documentation only. The 2.0.0 release notes are corrected; no code change. 2.0.1 is identical to 2.0.0 in behaviour.

## 2.0.0 — 2026-10-13

Released with the core 2.0.0 (a major release: its `@api` `MegaMenuItemInterface` gained `getTitle()` /
`setTitle()`); requires the core `^2.0`. Update all three packages together.

The Hyvä dependency of the mega menu now lives here, not in the core module. No change to what a Hyvä store
renders apart from the items below.

### Added
- **CMS Page and Custom Link items show on Hyvä** - desktop bar and mobile menu - as plain top-level links after the
  categories, with their label. A new menu row or a child override shows at once.
- **The phone banner shows an uploaded featured image** and links to the row's Custom URL, else the category;
  the desktop panel's picture comes over GraphQL.
- **Keyboard: the chevron alone opens the loaded panel.** Tab to the chevron and press Enter or Space, or click it
  with no hover first, and the panel's content loads; before, only hovering loaded it and the keyboard got an endless
  loading skeleton.
- **Escape closes the open desktop panel and returns focus to the item's chevron** (or its link).

### Changed
- Label colours, font sizes, border radii and URLs follow the same rule as the Luma menu. Only `#rgb` and `#rrggbb`
  colours and px, rem, em or % sizes are accepted, and an unsafe URL (`//host`, a backslash, a control character) is
  ignored in the mobile menu and in the panel's script.
- Featured CMS block HTML is sanitised in an inert document, so the browser no longer fetches the block's images or
  runs handlers before they are stripped; `noscript`, `noembed` and `noframes` are removed too.
- `magento/framework` is `~103.0.8`: Magento 2.4.8 or 2.4.9. Requires PHP 8.3, 8.4 or 8.5.
- Licence: the independent-contractor clause is reworded; it now reads "Nothing in this Agreement creates a joint
  venture, agency, franchise or employment relationship". The meaning is unchanged (each party remains an
  independent contractor).

### Fixed
- **The label icons New, Sale and Hot broke the Hyvä storefront menu.** They now map to the same icons the Luma menu
  draws (New: sparkles, Sale: badge-percent, Hot: flame-kindling); an unknown icon name shows no icon instead of
  taking the menu down.
- Hovering an item and then clicking its chevron closed the panel; the click now keeps it open and the next click
  closes it.
- The README describes the chevron under Desktop Behavior, where it applies; the mobile menu is an accordion.

## 1.1.1 — 2026-09-17

Release-gate tooling + one template hardening.

### Added
- Package-level `phpstan.neon.dist` and `phpcs.xml.dist` Gate 1 configs.
- Covered by the repository's pre-push release gate.

### Changed
- Ported the canonical Tailwind `@source` gate test — globstar-aware coverage over
  this package's four-level-deep templates, plus comment-stripper and
  glob-exclusion controls — replacing the earlier single-substring check.
- `desktop.phtml` derives its unique element id with SHA-256 instead of `md5()`
  (a cosmetic id; the Magento2 standard forbids `md5`).
- `phpunit.xml` renamed to `phpunit.xml.dist`.

## 1.1.0 — 2026-09-17

Pre-sale hardening + Hyvä build registration.

### Added
- **Registration with Hyvä's Tailwind build** (`view/frontend/tailwind/module.css`,
  a `hyva_config_generate_before` observer, `events.xml`, and the PSR-4 autoload
  the package was missing), so this module's utility classes survive the theme
  build instead of being silently purged.
- A unit-test runner and a guard test that the Tailwind sources reach the build.

### Fixed
- The per-category Label Font Size / Border Radius / Show-on-Mobile controls now
  render (CSS-validated) in the desktop and mobile menus.
- Hardened the client-side CMS-block sanitizer (control-char scheme bypass and
  `template`/`svg` mXSS vectors) and validated admin-sourced label colours before
  they reach a style attribute.

### Security
- Ships the proprietary Blue Fairy EULA (was OSL-3.0).

## 1.0.2 — 2026-08-12

No functional changes. Version bump for docs image release in core module.

## 1.0.1 — 2026-08-12

### Fixed
- Added copyright headers to all PHP files missing them
- Layout XML: replaced `default.xml` with `hyva_default.xml` (correct Hyva layout handle)
- Alpine.js component: closed-over panel state reset on Escape key; focus trap removed (accessibility regression)
- Playwright test suite: updated selectors to match revised layout handle

### Changed
- Composer package name corrected from `blue-fairy/module-mega-menu-hyva` to `bluefairy/module-mega-menu-hyva` across all docs

## 1.0.0 — 2026-08-11

### Added
- Desktop mega menu panel with hover open/close and configurable column grid layout
- Featured image, featured CMS block, and featured products carousel slots in desktop panel
- Label badge rendering per navigation item
- Skeleton loading state while panel content loads
- GraphQL lazy-loading of panel content on hover (avoids server-side rendering cost)
- Per-item Full Page Cache integration
- Mobile accordion navigation with expand/collapse per item and chevron rotation animation
- Mobile featured image and subcategory stack rendering
- Keyboard navigation support: Escape key closes open panel, focus management on open/close
- Alpine.js component architecture with reactive state, methods, and GraphQL integration
- Playwright end-to-end test suite covering desktop panel, mobile accordion, and keyboard navigation
