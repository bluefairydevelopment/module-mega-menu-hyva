# BlueFairy_MegaMenuHyva

**Free and open source (MIT).** The Hyvä theme companion for the paid `bluefairy/module-mega-menu` extension. Published on packagist.org; the core module is sold separately. The Hyvä desktop panels also want `bluefairy/module-mega-menu-graph-ql`, which is part of the paid extension.

Hyva theme companion for BlueFairy_MegaMenu. Provides Alpine.js-powered mega menu components with desktop hover-activated panels and a phone menu that slides from list to list, featuring GraphQL lazy-loading, skeleton loading states, and full-page cache invalidation support.

**Install it on Hyvä stores only.** The core module has no Hyvä dependency and renders the mega menu on Luma by
itself; this module is where the Hyvä dependency lives. It binds the core's navigation tree source
(`BlueFairy\MegaMenu\Api\NavigationSourceInterface`) to Hyvä's own `Navigation` view model
(`etc/di.xml` → `Model/HyvaNavigationSource.php`), injects the core `Navigation` view model into Hyvä's
`topmenu_desktop`/`topmenu_mobile` blocks and gives them its templates, which print Hyvä's own menu while the mega
menu is off (`view/frontend/layout/hyva_default.xml`), and keeps the core's Luma renderer off Hyvä pages.

---

## Requirements

- Magento 2.4.8 or 2.4.9 (`magento/framework ~103.0.8`), measured on Magento Open Source 2.4.8-p5 and 2.4.9 (unit, static-analysis and integration suites) and on Adobe Commerce 2.4.8 and 2.4.9 (integration suite). The browser suite ran on Magento Open Source 2.4.9 only. The constraint also admits 2.4.8 before -p5 and any later 2.4 release on framework 103.0.10 or above (2.4.10 onwards, none released yet); neither has been run. It refuses 2.4.7 and earlier and any 103.1 framework.
- PHP 8.3, 8.4 or 8.5 (the unit suites are run on all three; the integration suite on 8.3 and 8.4 - Magento 2.4.8 - and 8.5 - 2.4.9 -, the browser suite on 8.5)
- Hyva Theme (required), with `hyva-themes/magento2-theme-module` 1.4.0 or later: the phone menu uses its dialog for Alpine.js (`x-htmldialog`), which first shipped in 1.4.0
- BlueFairy_MegaMenu 2.2 or later (required — released together with this module; update both)
- BlueFairy_MegaMenuGraphQl (recommended: the desktop panels get their content from it; without it they show plain links to the subcategories, at once and without a request). If it is installed, it has to be 2.2 or later

---

## Installation

### 1. Add the Private Packagist repository for the paid packages

This companion is free and open source, published on public Packagist. It needs no repository
configuration and no credentials of its own.

The core module it extends, `bluefairy/module-mega-menu`, and the GraphQL companion are paid packages
distributed through Private Packagist. They are not on public Packagist, so `composer require` cannot
find them until the repository and your credentials are configured. If the core module is already
installed, this is done: go on with step 2. Otherwise run this first, in your Magento project root:

```bash
composer config repositories.bluefairy composer \
    https://bluefairy.repo.packagist.com/<your-repository-slug>/
composer config --auth http-basic.bluefairy.repo.packagist.com \
    <your-username> <your-password>
```

`composer config --auth` writes `auth.json` in the project root. If you prefer to create it by
hand, it takes this shape:

```json
{
    "http-basic": {
        "bluefairy.repo.packagist.com": {
            "username": "<your-username>",
            "password": "<your-password>"
        }
    }
}
```

The credentials email sent with your purchase gives your repository address, which ends in your
slug, and your username. Your password is your licence token: the email either contains it or links
to the page where you can copy it.

### 2. Require the packages

```bash
# Core module (paid, from Private Packagist)
composer require bluefairy/module-mega-menu

# GraphQL companion (paid, from Private Packagist; recommended, the desktop panels get their content from it)
composer require bluefairy/module-mega-menu-graph-ql

# This Hyva companion (free, from public Packagist)
composer require bluefairy/module-mega-menu-hyva
```

### 3. Enable the modules

```bash
php bin/magento module:enable BlueFairy_MegaMenu BlueFairy_MegaMenuHyva BlueFairy_MegaMenuGraphQl
```

Without the GraphQL companion:

```bash
php bin/magento module:enable BlueFairy_MegaMenu BlueFairy_MegaMenuHyva
```

### 4. Run setup and compile

```bash
php bin/magento setup:upgrade
php -d memory_limit=2G bin/magento setup:di:compile
```

### 5. Rebuild your theme's CSS

Hyvä compiles one stylesheet per theme, from the classes it finds in the registered modules. Until
yours is rebuilt, the menu has only the classes your theme already uses. Run your theme's build
command, for example `npm run build`, in the theme's `web/tailwind` directory:

```bash
php bin/magento hyva:config:generate
cd app/design/frontend/<Vendor>/<theme>/web/tailwind
npm run build
```

This works for themes built with Tailwind 4 and with Tailwind 3: the package has a file for each
(`view/frontend/tailwind/module.css` and `tailwind.config.js`).

### 6. Deploy static content and flush the cache

Deploy after the stylesheet has been rebuilt, never before: in production mode the store serves the
deployed copy. Back in the Magento project root:

```bash
# Production mode only
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```

### 7. Verify installation

```bash
php bin/magento module:status BlueFairy_MegaMenuHyva
# Expected: Module is enabled
```

---

## Before You Update

For an update from 2.2.0 or earlier to 2.3. Take a database backup, and try the update on a copy of your store first.

**Check these points:**

- **Hyvä's theme module** has to be 1.4.0 or later. Update it first.
- **Featured CMS blocks** show only on the store views they are assigned to: **Content → Blocks**, field *Store View*.
- **A featured CMS block with something that needs Alpine.js**, such as a list that opens on a click, stops working in a panel; on a CMS page it works as before. Look at each such block in an open panel, and take that part out or write it without Alpine.js: a `<details>` element opens on a click without it.
- **Prices of featured products** follow **Stores → Configuration → Sales → Tax → Price Display Settings → Display Product Prices In Catalog**. They also take in special prices and the customer group's tier price for one piece, which were left out. A product priced below its minimum advertised price (MAP) is shown without a price. Compare a few of them with the same products on a category page.
- **GET requests to `/graphql`** have to pass your firewall, proxy or CDN. The menu asked for its panels with POST before. Where GET is refused, the panels show plain links.
- **Panels with featured products, or with a CMS block that has a widget or another code in double braces,** are not kept by Magento's page cache or Varnish, because they can show prices. A block with only text, pictures and links is kept. Keep the number of products a product widget shows small: each of them is rendered every time the panel is asked for. The database also looks through all products that match the widget's condition each time, so a condition that matches few, such as a small category or a list of SKUs, is quicker. If your CDN keeps answers from `/graphql` by a rule of its own, leave these panels out.
- **Your theme's own copies** of `desktop.phtml` or `mobile.phtml`, in `BlueFairy_MegaMenuHyva/templates/html/header/menu/`, do not get the corrections of this version. Compare them with the new files, or remove them. Such a copy shows while **Enable Mega Menu** is No too.
- **A menu template of another name** that your theme gives Hyvä's menu blocks, `topmenu_desktop` or `topmenu_mobile`, has to be named in the theme's `Magento_Theme/layout/hyva_default.xml`. One named in `default.xml` is not used, also while **Enable Mega Menu** is No.
- **A category's mega menu entry saved for All Store Views** starts to show on every store view where the category has no entry of its own. The README of the core module says how to find them, and what else changes in the database.

**Then update all the mega menu packages in one step:**

```bash
composer update "bluefairy/*mega-menu*"
```

The packages refuse each other's older releases. If one of them cannot be updated, for example because of the version of
Hyvä's theme module, Composer keeps the installed versions of all of them.

After that, follow the installation steps from *Run setup and compile* on. The step that rebuilds your theme's CSS is needed
after this update: the menu's styles have changed.

---

## How It Works

### Desktop Behavior

On hover over a category with mega menu enabled:

1. **Panel Fetch**: Fires the `megaMenuPanel` GraphQL query to load dynamic panel content.
2. **Loading State**: Shows a skeleton animation while GraphQL resolves (8-second timeout with AbortController), then the panel, or plain links to the subcategories.
3. **Panel Render**: Displays the panel with its columns of child links and the featured image, CMS block or product list.
4. **Panel Alignment**: Opens at the item's left edge and moves as far to the left as it takes to stay inside the window, also after the window is resized. A panel longer than the window scrolls.
5. **Hover Intent**: Respects `(hover: hover) and (pointer: fine)` media query — hover is only activated on true hover devices (not touch), and only when the pointer stays on the item for 0.12 seconds, so that one crossing the bar opens nothing. A click or a key opens at once. The pointer closes only a panel it opened: one opened with a click or a key, or with the keyboard focus inside, stays until Escape, a click outside or another item. One in which the shopper uses a player of YouTube or Vimeo stays too, until one click on its button or outside. Another item replaces it when the pointer rests there, if hovering opened the panel, and else with a click. Escape closes it once the focus is back on the page, because a frame of another site keeps its keys to itself.
6. **Panel Cache**: Caches loaded panels in memory for 5 minutes (per-item TTL) to avoid redundant queries.
7. **One toggle per item, with its chevron**: An item with a panel or child links is a single button - its name and a chevron
   (pointing down when closed, turned up when open) - that opens the panel with Enter, Space or a click, and fetches its content
   if hovering has not. The panel's first link is **See all <Category>**, to the category page, as on mobile.
   Items without a panel (CMS pages, custom links, childless categories) stay plain links. A category without subcategories
   whose panel arrives with nothing in it, such as a product list without products, only a frame that the menu removes, only what Alpine.js fills in (unless a further box with a class or an ID of your own is round it, which your theme's styles can fill), or only a map in a store without a key for Google Maps,
   becomes a plain link then; the keyboard focus moves to it. A panel that did not arrive changes nothing: the button stays.

### Mobile Behavior

On mobile (screens smaller than `lg` breakpoint):

1. **Submenus**: Tapping a category with children slides its submenu over the menu. One submenu is open at a time.
2. **Chevrons**: A chevron points right on a category with children, and left on the button that goes back. It does not turn.
3. **Featured Banner**: If the category has a featured image and *Show on Mobile* allows it, it displays in the submenu, under **See all <Category>**.
4. **Keyboard Support**: Pressing Escape closes the submenu; focus management maintains accessibility.
5. **Inert Management**: Non-active menu items become inert while a submenu is open.
6. **Back Navigation**: A back button with chevron returns to the main menu.

### CMS Page and Custom Link Items

A menu row of type CMS Page or Custom Link (Content → Mega Menu → Menu Items) is a plain top-level link after the
categories, on the desktop bar and in the mobile menu, with its label badge: a CMS page by its *Link Text* or the
page's title, linking to the page; a custom link by its *Link Text*, linking to its *Custom URL*. No panel, no
sub-menu. The core module builds these nodes (`BlueFairy\MegaMenu\Model\Navigation\LinkItems`) into the same
tree these templates already print, so the templates needed no change for them.

### Alpine.js Components

The module registers five Alpine data objects:

- **`megaMenuDesktop`**: Parent component of the desktop menu managing the panel cache, GraphQL fetches and error handling.
- **`megaMenuDesktopItem`**: Child component (per menu item) handling individual hover state, open/close toggle, panel alignment, and closing its panel on page return.
- **`megaMenuDesktopPanel`**: The content of a loaded panel: its links, their labels and URLs, and the featured image, CMS block or products.
- **`megaMenuMobile`**: Mobile menu component managing drawer state and submenu coordination.
- **`megaMenuMobileSubMenu`**: Mobile submenu component that opens and closes one submenu and makes the other items inert meanwhile.

### Page Navigation Cleanup

When the browser's back button restores a page from the back-forward cache (`@pageshow.window` with `event.persisted`), an open desktop panel and the phone menu are closed. Loaded panels stay in the panel cache.

### Strict CSP

The menus support Hyvä's strict CSP mode (`Hyva/default-csp`, no `unsafe-inline` or `unsafe-eval` scripts). Both
menu templates register their inline scripts with Hyvä's CSP helper (`HyvaCsp::registerInlineScript()`), and every
Alpine.js attribute names a property or a method, as the Alpine CSP build requires. While the mega menu is on, this
module turns off the block cache of the menus' parent block, `topmenu_generic`
(`view/frontend/layout/hyva_default.xml`), because a cached copy would carry the nonce of an earlier request.

### Cache Invalidation

The core `Navigation` ViewModel gives the menu's cache tags. The templates take it from Hyvä's `ViewModelRegistry`, which adds the tags to the page's `X-Magento-Tags` header, so a menu change in the admin renews the cached pages that show the menu. With Varnish the menu is a fragment of its own (ESI), and the fragment carries the tags instead of the page; this needs Magento's *Blocks HTML output* cache type to be on, as it is by default. Since this release the identities include the `bluefairy_megamenu` sentinel, which creating or deleting a menu row or child override, enabling a row, moving it to another store view and any CMS Page / Custom Link row save purge, so a new menu row (a CMS Page or Custom Link item, a newly enriched category) shows at once (before, it waited for the header blocks' hour); a category that changes in the menu purges it too (a new name, URL key, position or parent, or one that is new, deleted, enabled, disabled, or put in or out of the menu), however many categories the menu has; an edit of a shown row or of a child override purges the row's own tag, which the header carries; a linked CMS page's save purges the header too (`cms_p_<id>`). Label colours, font sizes, border radii and admin-entered URLs are printed through the core module's rules (`LabelStyle`, `SafeUrl`): the same values are accepted on Hyvä and Luma. A very large menu, with some hundred entries, can have more cache tags than Varnish accepts by default, and pages can fail then: the README of the core module has the numbers and what helps.

---

## Configuration

Configuration is managed in the core **BlueFairy_MegaMenu** module. Navigate to:

**Stores → Configuration → BlueFairy Extensions → Mega Menu**

### General

| Field | Type | Default | Description |
|-------|------|---------|-------------|
| Enable Mega Menu | Yes/No | No | Master switch, per store view. With No, the storefront shows Hyvä's own menu. Flush the cache after a change. |
| Enable Debug Logging | Yes/No | No | Writes to `var/log/debug.log` which cache tags the GraphQL companion purged after a menu item or a CMS block was saved or deleted, and what became of the Mega Menu section when a category was saved. The storefront menu and the panel queries write nothing there. In production mode Magento writes no `debug.log` until you run `bin/magento setup:config:set --enable-debug-logging=true`. |

For per-category configuration and child overrides, see the core extension's own README, shipped in `bluefairy/module-mega-menu`.

### Translations

The package comes in English. In a store in another language most of its texts are translated with your Hyvä theme, because Hyvä's own menu and sliders have the same ones. Put these into your theme's file `i18n/<locale>.csv`, for example `i18n/de_DE.csv`:

- `Video player of %1` - the name of a player for screen readers; `%1` is YouTube or Vimeo
- `Loading menu content` - for screen readers, while a panel is on its way
- `Phone:` - before the telephone number in the details of a place on a map
- `%1 featured banner` - the name of the banner in the phone menu for screen readers; `%1` is the category
- `Mobile Main Menu` - the name of the phone menu for screen readers; Hyvä's menu has it too, but not its own list of texts

A line has the text and its translation, and keeps the `%1`: `"Video player of %1","Videoplayer von %1"`. Flush the cache after a change.

---

## Template Locations

The Hyva companion provides two templates:

| Template | Location | Purpose |
|----------|----------|---------|
| `desktop.phtml` | `view/frontend/templates/html/header/menu/` | Desktop mega menu with hover-activated panels |
| `mobile.phtml` | `view/frontend/templates/html/header/menu/` | Phone menu with sliding submenus and the featured banner |

Both templates use the core `Navigation` ViewModel (scoped only to the menu block, injected by this module's `hyva_default.xml`) to enrich navigation data with mega menu configuration.

A theme that needs another menu in one of the two blocks can name its template in its own `Magento_Theme/layout/hyva_default.xml`, for example `<referenceBlock name="topmenu_mobile" template="Magento_Theme::html/header/menu/mobile.phtml"/>`. The theme's choice wins, as in earlier versions. It has to be that file: a template named in the theme's `default.xml`, or in the layout file of one page, is not used, also while the mega menu is off.

---

## GraphQL Query

The desktop component uses the `megaMenuPanel` GraphQL query (provided by `BlueFairy_MegaMenuGraphQl`):

```graphql
query MegaMenuPanel($categoryId: Int!) {
  megaMenuPanel(category_id: $categoryId) {
    columns {
      items {
        id
        name
        url
        label { text color }
        children { id name url }
      }
    }
    featured {
      type
      image_url
      image_link
      cms_block_content
      products { id name url image price }
    }
  }
}
```

**Query Behavior:**

- **Timeout**: 8 seconds with AbortController. A request still running then is abandoned. An abandoned request and a failed one (a GraphQL error or a network error) show the fallback (plain child links). For 15 seconds the menu does not ask for that panel again; the first opening after that does.
- **Method**: GET, with the query and its variables in the address, so that Magento's page cache or Varnish keeps the answer for the next shopper. An answer with featured products, or with a CMS block that has a widget or another code in double braces (`{{...}}`), is kept for nobody: it can show prices, and those depend on the shopper. One with a CMS block of only text, pictures and links is kept. An extension that puts prices into a block with a sign of its own, not written as `{{...}}`, cannot be recognised: do not feature such a block in the menu. The README of the GraphQL companion names the codes that are allowed in a kept block. While Adobe Commerce's Category Permissions are on, the menu differs between customer groups, and only Varnish or a CDN such as Fastly keeps panels, for each group its own: see **Category Permissions** below. The browser keeps no copy of its own. If something in front of the store refuses GET requests to `/graphql`, the panels show the plain links.
- **Session**: The answer is for the shopper who is signed in to the store. If your store does not use the session for GraphQL (`graphql/session/disable` is 1), every panel is made for a guest, with a guest's prices. While Category Permissions are on, a signed-in customer then sees the plain links of the page instead of the panels.
- **Address**: The store's own GraphQL address (`$block->getUrl('graphql')`, in `data-graphql-url` on the menu, which is there only when **BlueFairy_MegaMenuGraphQl** is enabled), so a store code in the URL and a shop in a subdirectory work.
- **Store Header**: The `Store` header is automatically set from the Hyva Store ViewModel if available, ensuring correct store-scoped data.
- **URL Sanitization**: The URLs of links, images and products in the answer have to start with `http://`, `https://` or a single `/` (a root-relative path). `//host`, a backslash, a control character and any other scheme, such as `javascript:`, are replaced with `#`.
- **CMS Block HTML Sanitization**: Before Alpine inserts a CMS block, `sanitizeCmsHtml()` removes the elements `script`, `iframe`, `frame`, `frameset`, `object`, `embed`, `template`, `svg`, `math`, `link`, `meta`, `base`, `noscript`, `noembed` and `noframes`; every `style` element but Page Builder's, which the server has marked with `data-megamenu-styles`; every attribute whose name starts with `on`, `x-`, `@`, `:` or `wire:`, and `srcdoc`; and the attributes `href`, `src`, `action`, `formaction`, `xlink:href`, `poster` and `background` where the value starts with `javascript:`, `data:` or `vbscript:`. Of an `iframe`, in Page Builder's *Video* element or typed as HTML, only the address is kept, if it is an `https` address of the player at `www.youtube.com`, `www.youtube-nocookie.com` or `player.vimeo.com` without a user name or a port, and a `width` and `height` that are numbers of up to four digits; the menu makes a frame of its own for it when the panel is open. The address, the preview picture and the `autoplay` of a video or sound file wait under names that begin with `data-megamenu-` until the panel opens. In a product slider or carousel it also removes the arrows, the dots and what starts its script, and adds the panel to its ids. Hyvä's slider for other content, that of its default theme 1.4 or later, keeps its arrows, its dots and its options, and the menu starts it. When the panel opens for the first time, the menu also removes each element with `x-show`, and each one inside it, to which your styles give `position: fixed`: without Alpine.js it would always lie over the shop. Everything else stays, for example `style` attributes, forms and links to other sites. This is a second line of defence: let only people you trust edit CMS blocks.

---

## Category Permissions (Adobe Commerce)

While **Stores → Configuration → Catalog → Catalog → Category Permissions → Enable** is Yes, the desktop and the phone menu name only the categories that the shopper's customer group may see, and so do the panels.

- To show a subcategory to a group, allow its parent category for that group too.
- The panels need the GraphQL companion 2.2 or later. Featured products and prices that are hidden from the group are left out of them, also those of a product widget in a featured CMS block.
- The pages of the store are cached as before.
- **Varnish or Fastly keeps the panels for each customer group.** The first panel a shopper opens in a browser tab is built by Magento. With its answer Magento gives a cache id (`X-Magento-Cache-Id`), and the menu sends this id with the next panels. The cache then answers with what another shopper with the same id has opened before. Shoppers have the same id when their customer group, store view, currency and tax rate are the same, and with Adobe Commerce B2B their company too. Panels with featured products, or with a CMS block that has a widget or another code in double braces, are built for each request, as without the permissions.
- After the shopper has been in another tab or window, Magento builds the next panel, because they may have signed in or out there. The same happens after Back to a page the browser kept, and after a click into an embedded frame such as a video or chat.
- With Hyvä's Speculation Rules set to Prerender, Magento also builds the first panel of each prerendered page; Hyvä's default, Prefetch, does not do this.
- A page that the browser fetched before a login or logout is still that earlier page.
- Magento's built-in page cache keeps no panels while the permissions are on. For a busy store, use Varnish or a CDN.
- **A page shows no panel that was made for another customer group.** The page and each panel say for which group they were made, as a hash that only your store can make. If they differ, the page shows its plain links instead of all its panels, until the shopper loads the next page. This happens when:
  - the shopper has signed in or out in another tab;
  - you have moved the customer to another group. Magento gives them the pages of the new group from their next login or sent form on, for example when they put a product in the cart. Until then, panels that the cache keeps for the old group can still show, as the page does;
  - Magento's cookie `X-Magento-Vary` has expired before the session, so the customer gets a guest's pages;
  - the store remembers a shopper who is not signed in (Persistent Shopping Cart), and the page is for their group but the panel for a guest;
  - your store does not use the session for GraphQL (`graphql/session/disable` is 1). Signed-in customers then always see the plain links.
- A theme with its own copy of an older `desktop.phtml` does not compare the groups. Take over the new file.
- If a proxy or CDN in front of the store removes response headers, let `X-Magento-Cache-Id` and `X-BlueFairy-Menu-Group` through. Without the second one the menu cannot compare the groups.
- Category Permissions take categories out of the menu, but they do not make their names a secret. Do not put confidential names in a menu.
- The menu keeps the cache id and a marker of the page in the browser's session storage, under `bluefairy-megamenu-panels`. The browser deletes it when the tab is closed. It holds no name, address or customer number, and a page that is loaded after a login, a logout or a change of the currency or the store view does not use it. If the browser allows no storage, every panel is built by Magento.
- After you switch the permissions on or off, or change the encryption key of the store, flush the page cache.

On Magento Open Source this changes nothing.

---

## Panel Cache

The desktop component maintains an in-memory panel cache (scoped to the Alpine component):

```javascript
panelCache: {
  [categoryId]: { /* panel data */ }
},
panelCacheTimes: {
  [categoryId]: Date.now()
}
```

**TTL**: 5 minutes per item. Stale entries are evicted on next access rather than via a timer.

**Page Navigation Reset**: When `@pageshow.window` fires with `event.persisted = true` (user navigates back), the menu is closed. The panel cache is kept, and its entries expire after 5 minutes as usual.

---

## Styling & Tailwind CSS

The templates use Hyva's Tailwind CSS classes. Key class groups:

- **Grid Layout**: `grid`, `gap-6`, `grid-template-columns` (inline style computed by `megaMenuPanelGridStyle()`)
- **Responsive**: `hidden lg:flex` (desktop), `lg:hidden` (mobile)
- **States**: `x-show`, `x-transition`, `x-cloak`, `:aria-expanded`
- **Accessibility**: `aria-label`, `aria-controls`, `aria-current`, `sr-only` (screen-reader-only text)

The skeleton loading state uses Tailwind's `animate-pulse` and grayscale placeholders.

---

## Troubleshooting

**Panel not appearing on hover (desktop)**

- Confirm **Stores → Configuration → BlueFairy Extensions → Mega Menu → Enable Mega Menu** is set to Yes.
- Verify **BlueFairy_MegaMenuGraphQl** is enabled and compiled: `php bin/magento module:status BlueFairy_MegaMenuGraphQl`.
- Look at the browser console (F12 → Console) for `[MegaMenu] panel fetch failed`. It appears only when the request fails on the network or the answer is not JSON. A GraphQL error or a timeout writes nothing there.
- Look for a GraphQL error in the answer of the `/graphql` request, in the Network tab: an `errors` entry, or `megaMenuPanel: null`, makes the menu show plain links. *Enable Debug Logging* does not log these requests.
- Confirm that **Catalog → Categories → [category] → Mega Menu → Enable Mega Menu** is on, for the store view you look at.
- Hard-refresh the browser (Ctrl+Shift+R / Cmd+Shift+R) and check the Network tab to see if the `/graphql` request is being sent and what status it returns.

**A submenu of the phone menu does not open**

- Confirm you are on a mobile screen (< `lg` breakpoint, typically < 1024px width).
- Check the browser console for JavaScript errors — the Alpine.js component may have failed to initialize.
- Verify Hyva theme Alpine.js is loaded (check Network tab for `alpine.js` file).
- Try clearing the browser cache and reloading.

**Skeleton shows for 8 seconds, then plain links**

- The GraphQL query took longer than 8 seconds and was abandoned. It is tried again when the panel opens 15 seconds later or more. Check server-side PHP/MySQL performance.
- Confirm the GraphQL endpoint is responding: use Postman or the browser Network tab to test `/graphql` directly.
- Check `var/log/system.log` and `var/log/exception.log` for database or GraphQL resolver errors.
- If using a firewall or CDN, ensure the `/graphql` endpoint is not being blocked or rate-limited, and that it accepts GET requests.

**Featured image not displaying**

- Confirm the image was uploaded and the category (Catalog → Categories → [category] → Mega Menu → Featured Image) or menu item SAVED: an upload waits in `pub/media/bluefairy/megamenu/tmp/` and moves to `pub/media/bluefairy/megamenu/` only with the save.
- Verify the directory exists and is readable: `ls -la pub/media/bluefairy/megamenu/`.
- Ensure the Hyva companion module (**BlueFairy_MegaMenuHyva**) is enabled and compiled.
- Hard-refresh the browser to bypass cached HTML.
- On mobile, the featured image shows in the submenu only if *Featured Content Type* is Image and *Show on Mobile* allows it.

**An open panel lies under the page content**

- A theme that pins the outer header (`position: sticky` or `fixed`) has to give it a layer above the page content (`z-index`), as Hyvä's own header has.

**A panel left open after going back**

- Each desktop menu item listens for `pageshow`; when the browser restores the page from its back-forward cache (`event.persisted = true`), it closes the item's panel. The panel cache is not cleared by this: it lives in the page, and an entry is fetched again after 5 minutes.

**Fallback links showing instead of mega menu panel**

- The fallback (plain child links) is displayed if the GraphQL query fails (a GraphQL error or a network error) or has no answer after 8 seconds. The menu asks again when the panel opens 15 seconds later or more.
- Without **BlueFairy_MegaMenuGraphQl** the panels always show these links, and the menu sends no request.
- Open the answer of the `/graphql` request in the Network tab. An `errors` entry is a GraphQL error; `megaMenuPanel: null` means there is no panel for this category. Neither writes to the browser console.
- With Adobe Commerce's Category Permissions on, compare the header `X-BlueFairy-Menu-Group` of that answer with `data-customer-group` on the menu's outer element. If they differ, the panel was made for another customer group, and the page shows plain links until the next page is loaded: see **Category Permissions** above.
- `[MegaMenu] panel fetch failed` in the browser console means a network error, or an answer that is not JSON, such as an error page of the server or a firewall.

**CMS block content not rendering**

- Confirm the CMS block ID is valid and the block is enabled: **Content → Blocks → [block] → Enable Block = Yes**.
- Parts of the block are removed in the browser, scripts, `<style>` elements that are not Page Builder's, frames and SVG drawings among them. The full list is under *GraphQL Query*, "CMS Block HTML Sanitization". A block or widget that needs its own script, or Alpine.js, does not work in a panel. A list that opens on a click, for example, does not open: the menu takes out the attributes that Alpine.js reads, and a text that only they hide shows all the time. A window that lies over the page, such as a size chart that opens on a click, is left out. A block with nothing but such a window, with a text in it, keeps its button, and its panel is empty. What a style, a class or a closed `<dialog>` hides stays hidden, what is in a `<template>` is not there, and what Alpine.js would fill in stays empty or shows its placeholder. A `<details>` element opens without Alpine.js, also in a panel. Hyvä's own slider, that of its default theme 1.4 or later (`Hyva_Theme::elements/slider.phtml`), is an exception: it turns with its arrows and dots, and its products, if it has any, stand in rows. There are six more, from Page Builder: a video background plays, a *Video* element shows its player of YouTube or Vimeo and a *Map* shows its places (see below for these three), a button or an overlay of a banner or slide shows *On Hover*, a *Slider* turns with its arrows and dots, and buttons with *All buttons are same size* are equally wide. A slider does not turn by itself, because Hyvä 1.4 and later have no autoplay for it. Its arrows, its dots and their look come from your theme, not from this package. If they are missing or look different, compare your theme's `Magento_PageBuilder/templates/carousel-nav.phtml` and its styles for `.snap-track`, `.snap-pager` and `.snap-marker` with those of Hyvä's current default theme.
- Page Builder's colours, borders, spacing, alignment and minimum heights show as on a CMS page. If they do not, look for `<style data-megamenu-styles>` in the answer of the `/graphql` request. If it is there, your theme may have its own older copy of `desktop.phtml`. If it is not, compare the versions of the core module and the GraphQL companion: both have to be 2.2 or later. Styles of your own in the block are left out: put them into your theme.
- Page Builder's background pictures load when the shopper opens the panel. It is always the *Background Image*, not the *Background Mobile Image*, because the phone menu shows no CMS block. The picture of a row with *Enable Parallax* stands still. The address of a picture has to start with `http://`, `https://` or a single `/`, as those that Page Builder stores do. As on Luma, a picture on another host shows, unless the store's Content Security Policy (`img-src`) refuses it.
- A button or an overlay that is set to *On Hover* shows while the pointer is on its banner or slide, or the keyboard focus in it. On a device without a pointer, such as a tablet, both show all the time. On a CMS page Hyvä shows them for a banner under the pointer only.
- A video background begins to load 0.4 seconds after the panel has opened, and plays only while the panel is open. In these first 0.4 seconds its place is empty. Then its fallback picture shows until the video plays. For a slide this begins when the slide has been in view for a quarter of a second, so its picture comes a moment after the slide. In a theme without the two scripts named below, neither the picture nor the video shows. The video of a row plays only with *Enable Parallax* on, as on a CMS page on Hyvä; those of banners and slides always. The browser asks YouTube or Vimeo for nothing before that moment. Then a YouTube video loads the player's script from `www.youtube.com` and the player from `www.youtube-nocookie.com`, and a Vimeo video both from `player.vimeo.com`. A video without a fallback picture also asks for a preview: YouTube's at `img.youtube.com`, Vimeo's at `vimeo.com/api`, which names a picture on Vimeo's servers. To avoid that, set a *Fallback Image* in Page Builder. The players can load more from their own companies. The scripts for this are your theme's `Magento_PageBuilder/web/js/jarallax.min.js` and `jarallax-video.min.js`.
- A video file, in Page Builder's *Video* element or typed as HTML, loads when the panel opens and stops when it closes. One that plays by itself goes on at the next opening; any other waits where the shopper left it.
- A Page Builder *Video* element with an address of YouTube or Vimeo shows its player when the panel has been open for 0.4 seconds, as wide as the room in the panel, or its *Maximum Width*. So does a player that is typed as an `<iframe>`, for example in an *HTML Code* element, with its `width` and `height` if they are numbers. Its other attributes, such as `style`, `class` or a width of `100%`, are left out. The easiest way is the *Video* element, or an embed code with a fixed width and height. For any other size, style the frame in your theme through an element around it, with a rule for every `iframe` in that element and not for its children alone. The browser asks for nothing of it before that moment, then for the player at `www.youtube.com`, `www.youtube-nocookie.com` or `player.vimeo.com`, which can load more from its own company. The frame tells YouTube or Vimeo the address of your store, without the path of the page, also when your store has a stricter `Referrer-Policy` of its own. The menu itself does not ask the shopper for consent first. If an extension puts its question in the place of the player, the question stays when the panel closes, and the menu does not load that player while it is there. A panel that is opened again after more than 5 minutes gets its content anew, and then the extension has to put its question there again, as on a new page. A player that Page Builder hides is not asked for. One in a box that is closed when the panel opens, such as a `<details>` element, is not asked for when the shopper opens the box, but at the next opening of the panel, if the box is still open. One in a slide that is out of view is asked for too, and plays on when the shopper turns the slide, as on a CMS page. The player goes when the panel closes, and begins anew at the next opening. If it does not show, look at its address in the answer of the `/graphql` request: it has to be one that Page Builder writes, such as `https://www.youtube.com/embed/...` or `https://player.vimeo.com/video/...`. The store's Content Security Policy has to allow it as well (`frame-src`): Magento's own modules `Magento_PageBuilder` and `Magento_ProductVideo` name these hosts, and this package adds none. With `Magento_ProductVideo` disabled the host of Vimeo is missing there, and with `Magento_PageBuilder` disabled `www.youtube-nocookie.com`. Another module can open this rule to every site, as the one for Braintree that comes with Magento does; the menu removes every other frame all the same.
- A Page Builder *Map* shows its places when the panel has been open for 0.4 seconds. The browser asks Google for nothing for it before that moment, then for the library at `maps.googleapis.com`, and the map loads more from Google. If a map does not show, check **Stores → Configuration → General → Content Management → Advanced Content Tools → Google Maps API Key**: without a key, with one that Google refuses, or without a location, the map takes no room in a panel. While there is a key, the menu has it in the HTML of every page, so restrict the key to your store's addresses at Google. The *Google Maps Style* of the store is used too. It can show in a panel and not on a page: Hyvä gives the maps of a page a map ID, and Google offers such a style only without one. If the shopper's browser blocks Google's library, as some extensions do, the place of the map stays empty at its full height. With an enforced Content Security Policy Google's pictures can be blocked, as on a CMS page: compare with a map there, and check the store's policy.
- The products of a widget such as *Catalog Products List* show with your theme's own product card, `Magento_Catalog/templates/product/list/item.phtml`, with links to their pages. Buttons such as **Add to Cart**, swatches, fields and the rating are left out: shoppers choose and buy on the product's page. The products of Page Builder's carousel and of Hyvä's product slider stand in rows, all of them, because products are not turned in a panel. This works with the templates of Hyvä 1.4 or later: if your theme has its own older copy of `Magento_PageBuilder/templates/catalog/product/widget/content/carousel.phtml` or `Magento_Catalog/templates/product/slider/product-slider.phtml`, compare it with Hyvä's.
- If a widget shows its title but no products, look in `var/log/system.log` for a warning that begins with `BlueFairy MegaMenuHyva: could not`. Check also that the same block shows products on a CMS page: a widget shows none when no product matches its condition. The panel lists the same products as the page, in the same order. When a variant that is not visible by itself matches the condition, the panel shows the product it belongs to, and keeps the *Sort By* and the number of products of the widget; a page can differ there. In a list of SKUs without *Sort By*, the product of a variant comes before the products of the list.
- Directives in the block, such as `{{widget ...}}` or `{{media url=...}}`, are rendered on the server through Magento's CMS filter before the panel is sent. If that fails, for example because of an error in a widget, the panel shows no block.

**Menu not respecting category sort order**

- Categories stand in the order they have under **Catalog → Categories**. A *Sort Order* on the Menu Items form does not move them.
- *Sort Order* orders the CMS Page and Custom Link items among themselves. They come after the categories.
- If the old order still shows, flush the caches: `php bin/magento cache:flush`.

---

## Disabling or Uninstalling

### Disable this companion

```bash
# Leave out BlueFairy_MegaMenuGraphQl if something else, such as a headless storefront, uses its queries
php bin/magento module:disable BlueFairy_MegaMenuHyva BlueFairy_MegaMenuGraphQl
php -d memory_limit=2G bin/magento setup:di:compile
php bin/magento cache:flush
```

This companion stores nothing in the database, and neither does the GraphQL companion. Without this companion the storefront shows Hyvä's own menu. If you disable only `BlueFairy_MegaMenuGraphQl`, the desktop panels show plain links to the subcategories instead of their content.

> **Do not add `BlueFairy_MegaMenu` to this command.** The next `setup:upgrade` that runs while the core module is
> disabled deletes its tables, `bluefairy_megamenu_item` and `bluefairy_megamenu_child_override`, with the whole mega
> menu setup in them. Enabling it again afterwards brings back empty tables. If you have to disable the core module,
> take a database backup first.

To pause the mega menu, set **Enable Mega Menu** to No under **Stores → Configuration → BlueFairy Extensions → Mega Menu → General** and flush the cache. The storefront then shows Hyvä's own menu, or your theme's copy of Hyvä's `desktop.phtml` and `mobile.phtml`, on desktop and phone. A store view with a value of its own keeps it: set it there too.

### Uninstall (removes this companion, not the core module's data)

```bash
php bin/magento module:uninstall BlueFairy_MegaMenuHyva
php -d memory_limit=2G bin/magento setup:di:compile
php bin/magento cache:flush
```

This companion has no database tables, so uninstalling it removes only its code. The mega menu data is in the core module's tables.

To delete that data too, uninstall the core module. **This deletes the whole mega menu setup for good, so take a database backup first.** Magento refuses while the GraphQL companion is installed, so name it in the same command:

```bash
# Leave out BlueFairy_MegaMenuGraphQl if you did not install it
php bin/magento module:uninstall --remove-data BlueFairy_MegaMenu BlueFairy_MegaMenuGraphQl
php -d memory_limit=2G bin/magento setup:di:compile
php bin/magento cache:flush
```

---

## Related Documentation

- **Core Module**: See `BlueFairy_MegaMenu/README.md` for core configuration, database schema, admin UI, and Service Contracts.
- **GraphQL Module**: See `BlueFairy_MegaMenuGraphQl/README.md` for GraphQL query documentation and cache invalidation strategy.
- **Hyva Theme**: https://docs.hyva.io/ — for Tailwind CSS, Alpine.js, and Hyva component patterns.
- **Magento Coding Standards**: https://developer.adobe.com/commerce/php/coding-standards/ — for PSR-12 and Magento 2 best practices.
