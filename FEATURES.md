# BlueFairy_MegaMenuHyva — Features Guide

Visual walkthrough of all Hyva frontend features and mega menu behavior.

---

## Table of Contents

1. [Desktop Navigation — Mega Menu Overview](#1-desktop-navigation--mega-menu-overview)
   - 1.1 [Menu at Rest](#11-menu-at-rest)
   - 1.2 [Panel Opens on Hover](#12-panel-opens-on-hover)
   - 1.3 [Panel Closes on Mouse Away](#13-panel-closes-on-mouse-away)
   - 1.4 [CMS Page and Custom Link Items](#14-cms-page-and-custom-link-items)
2. [Desktop Mega Menu Panel Layout](#2-desktop-mega-menu-panel-layout)
   - 2.1 [Category Tree Columns](#21-category-tree-columns)
   - 2.2 [Featured Image](#22-featured-image)
   - 2.3 [Featured CMS Block](#23-featured-cms-block)
   - 2.4 [Featured Products](#24-featured-products)
   - 2.5 [Label Badge](#25-label-badge)
3. [Desktop Loading & Performance](#3-desktop-loading--performance)
   - 3.1 [Skeleton Loading State](#31-skeleton-loading-state)
   - 3.2 [GraphQL Lazy-Loading](#32-graphql-lazy-loading)
   - 3.3 [Per-Item Cache](#33-per-item-cache)
4. [Phone Menu](#4-phone-menu)
   - 4.1 [Menu at Rest](#41-menu-at-rest)
   - 4.2 [Opening an Item](#42-opening-an-item)
   - 4.3 [Chevrons](#43-chevrons)
   - 4.4 [Featured Image on the Phone](#44-featured-image-on-the-phone)
   - 4.5 [Subcategory Stack](#45-subcategory-stack)
5. [Keyboard Navigation & Accessibility](#5-keyboard-navigation--accessibility)
   - 5.1 [Escape Key Closes Panel](#51-escape-key-closes-panel)
   - 5.2 [Focus Management](#52-focus-management)
6. [Alpine.js Component Architecture](#6-alpinejs-component-architecture)
   - 6.1 [Components](#61-components)
   - 6.2 [Methods & Event Handling](#62-methods--event-handling)
   - 6.3 [GraphQL Integration](#63-graphql-integration)
   - 6.4 [Strict CSP](#64-strict-csp)

---

## 1. Desktop Navigation — Mega Menu Overview

The mega menu is the primary navigation interface on desktop screens. Top-level categories with mega menu enabled display an interactive panel on hover.

### 1.1 Menu at Rest

The desktop navigation bar displays top-level categories in a horizontal layout. A category without a mega menu opens a plain list of its subcategories; one without subcategories is a link.

![Desktop navigation bar at rest](docs/images/desktop-nav-bar-rest.png)

**Navigation structure:**
- A top-level category with a panel or child categories is one toggle button: its name and a chevron that points down
  while closed and turns up while open. The category page is the panel's first link, **See all <category>**
- Categories without a panel or children, CMS Page items and Custom Link items are plain links
- A category without subcategories becomes a plain link when its panel arrives with nothing in it, for example a product
  list without products, only a frame that a panel does not show, only what Alpine.js fills in (unless a further box
  with a class or an ID of your own is round it, which your theme's styles can fill), or only a map in a store without a
  key for Google Maps. Until it is opened for the first time on a page it is a button. The keyboard focus moves to the link. If its block has a text too that is hidden in Page Builder, the button stays, and its panel is empty

![Desktop item opened from the keyboard: one toggle, caret turned up, "See all Gear" first](docs/images/desktop-toggle-see-all.png)
- All other interactive elements (logo, search, account menu) remain unchanged

---

### 1.2 Panel Opens on Hover

When the pointer stays on a top-level category that has mega menu enabled for 0.12 seconds, a mega menu panel opens below the category. A pointer that only crosses the bar opens nothing; a click or a key opens the panel at once.

![Desktop panel open on hover](docs/images/desktop-panel-open-hover.png)

**Panel behaviour:**
- The panel opens when the pointer has stayed on the category for 0.12 seconds
- It starts with a **See all <category>** link to the category page, then the category tree
- The panel remains open while the mouse is over the panel itself
- The panel displays category tree, featured image, featured CMS block, or featured products (depending on configuration)
- The panel is at least 40rem and at most 80rem wide, and never wider than the window; it opens at the item's left
  edge and moves as far to the left as it takes to stay inside the window, also after the window is resized
- A panel longer than the window scrolls to its end, under a sticky header too
- The panel is positioned below the navigation bar and floats above page content

---

### 1.3 Panel Closes on Mouse Away

When the user moves the mouse away from both the category link and the open panel, the panel closes.

![Desktop panel closes when moving mouse away](docs/images/desktop-panel-closes-hover.png)

**Closing behaviour:**
- The panel closes when the mouse exits the bounding box of the category link and the open panel
- Closing is immediate (no delay)
- The panel does not close while the user is interacting with content inside the panel (e.g., hovering over a subcategory link)
- The mouse closes only a panel it opened. A panel opened with a click or a key, or with the keyboard focus inside, stays
  open until Escape, a click outside or the opening of another item
- While the shopper uses a player of YouTube or Vimeo in a panel, the mouse that leaves does not close it. One click on the
  item's button closes it, and so does a click outside. Another item replaces a panel that hovering opened when the mouse
  rests on that item, and one opened with a click or a key only with a click. Escape reaches the menu only once the focus
  is back on the page

---

### 1.4 CMS Page and Custom Link Items

CMS Page and Custom Link menu items (Menu Items form, core module) are plain top-level links after the categories -
on the desktop bar and in the mobile menu - with their label badge, and open no panel. See `MegaMenu/FEATURES.md`
section 2.5.

---

## 2. Desktop Mega Menu Panel Layout

The mega menu panel supports multiple layout options configured per category in the admin. The panel is fetched over GraphQL on first hover (lazy-loading) and kept in memory for five minutes of the page visit.

### 2.1 Category Tree Columns

The primary panel content is the category's direct children, as links in columns. The panel content is built by
the core module (`BlueFairy\MegaMenu\Model\Panel\PanelDataBuilder`) and fetched over the `megaMenuPanel` GraphQL
query; the settings are the core module's (see `MegaMenu/FEATURES.md`, section 2).

![The links of a panel: See all Gear, then the subcategories, one with its own label](docs/images/desktop-panel-category-columns.png)

**Columns:**
- The column count is the category's menu row's: 1 to 6, from the category form (default 4) or the
  Menu Items form; a row with none uses the store's *Default Column Count* (default 4).
- Each column takes the next (children ÷ column count, rounded up) children in category order, so a panel can
  show fewer columns than the count; an empty column is left out.
- A child with a child override shows its label badge beside its name, and links to the override's URL when that
  URL passes the shared rule (otherwise to its category, as on the phone menu).
- The columns stand one under the other in one track, 10 to 16rem wide; a featured image or products get the rest of
  the panel's width. The panel is at least 40rem wide and stays inside the window.

---

### 2.2 Featured Image

An *Image* panel shows a picture beside the links, as wide as the rest of the panel.

![Desktop panel with the featured image beside the links](docs/images/desktop-panel-featured-image.png)

**Image behaviour:**
- The picture is shown from the menu row's *Featured Image URL* (Menu Items form) when one is set and is an
  `http(s)://` or root-relative URL - the server (`Model\SafeUrl`) and the browser (`safeUrl()`) both refuse
  `//host`, a backslash and control characters - otherwise from the uploaded *Featured Image* in
  `pub/media/bluefairy/megamenu/` (the core's `Model\FeaturedImage`).
- It links to the row's *Custom URL*, else to the category; the category's name is the picture's text for screen readers.
- An *Image* panel without a picture shows the links only.

---

### 2.3 Featured CMS Block

A *CMS Block* panel renders an active CMS block above the links, across the panel's width.

![Desktop panel with featured CMS block](docs/images/desktop-panel-featured-cms-block.png)

**CMS block behaviour:**
- The block is chosen from a searchable list of CMS blocks; an inactive or missing block shows nothing.
- The server renders it through Magento's CMS filter (widgets, variables and other directives resolve). Of the styles stored in it,
  and in a CMS block placed inside this one, it keeps Page Builder's own rules and drops every other. PageBuilder's HTML
  Code elements work too.
- The products of a widget, such as *Catalog Products List*, Page Builder's *Products* or Hyvä's product slider, show with the
  theme's own product card, `Magento_Catalog/templates/product/list/item.phtml`, and link to their pages. Before the
  panel is sent, the server takes out of each card what needs a script or a drawing: buttons such as **Add to Cart**,
  wish list and compare, the **Configure** link, swatches, fields and the rating. Picture, name, price, stock
  status and other text stay. On the store's pages the cards are as before.
- What a card hides until its script runs (`x-cloak`) is left out, and so is a picture whose address a script sets. What a
  script could hide later (`x-show` alone) stays.
- Where Magento's minimum advertised price is shown on a click only, the card has no price, as a featured product has
  none.
- The products stand in rows, as many in each as the panel has room for. That holds for Page Builder's carousel and for
  Hyvä's product slider too: all their products show at once, without arrows, dots or autoplay.
- Page Builder's *Slider* turns with the arrows and dots that are switched on in it, with Hyvä's own slider script. It does
  not turn by itself, on a page or in a panel: Hyvä 1.4 and later have no autoplay and no endless loop for it. The arrows
  and the look of the slider come from the theme; a theme with older copies of them can show it in another way (see
  *CMS block content not rendering* in the README).
- When the arrow that has the keyboard focus goes out at the first or last slide, or a slide leaves with the focus on its
  link, the focus moves to the slides, so that Escape still brings it back to the menu.
- Buttons with *All buttons are same size* are equally wide. They and the slider are set up when the shopper first opens
  the panel.
- Page Builder's colours, borders, spacing, alignment and minimum heights show as on a CMS page, and an element that is
  hidden there is hidden in the panel.
- Page Builder's background pictures of rows, columns, banners and slides show as on a CMS page. They load when the
  shopper opens the panel, not before. The panel has the picture for the desktop at every width at which the menu bar
  shows. The picture of a row with *Enable Parallax* stands still.
- A button or an overlay of a banner or slide that is set to *On Hover* shows while the pointer is on the banner or slide,
  or the keyboard focus in it. On a device without a pointer, such as a tablet, both show all the time.
- The video background of a banner, a slide or a row plays while the panel is open, and shows its fallback picture until
  the video plays, but for the first 0.4 seconds. This needs the theme's own scripts for backgrounds. For a
  row *Enable Parallax* has to be on, as on a CMS page on Hyvä. Nothing of it is loaded before the panel has been open for
  0.4 seconds, so a pointer that passes over the bar loads nothing; the phone menu, which shows no CMS block, never does.
  The picture and the video of a slide are asked for when the slide has been in view for a quarter of a second, and the
  video stops when the slide leaves.
- For such a background the browser asks YouTube or Vimeo for nothing before that moment, and then for the player's
  script and the player, and for a preview picture if the video has no fallback picture of its own. A slide that nobody
  turns to, or that only passes, asks for nothing. The README names the addresses.
- A video file, in Page Builder's *Video* element or typed as HTML, loads when the panel opens, not before, and stops
  when the panel closes. One that plays by itself goes on at the next opening.
- A *Video* element with an address of YouTube or Vimeo shows its player, as wide as the room in the panel, or its
  *Maximum Width*, and so does a player that is typed as an `<iframe>`, for example in an *HTML Code* element. The
  browser asks for it when the panel has been open for 0.4 seconds, not before; the phone menu never does. One that Page
  Builder hides is not asked for. One in a slide that is out of view is, and it plays on when the shopper turns the
  slide, as on a CMS page. A player goes when the panel closes, and begins anew at the next opening. If a consent
  extension puts its question in the place of a player, the question stays, and the menu does not load that player while
  it is there. A player has a name for screen readers, such as "Video player of YouTube", and the Tab key reaches it.
- A Page Builder *Map* shows its places, with the controls and the style that the merchant has set, and a click on a place
  shows its details. Google is asked for it when the panel has been open for 0.4 seconds, not before. Without a location,
  or without the store's key for Google Maps, it takes no room.
- In the browser, before Alpine inserts it, `sanitizeCmsHtml()` parses it into an inert document and removes:
  - the elements `script`, `iframe`, `frame`, `frameset`, `object`, `embed`, `template`, `svg`, `math`,
    `link`, `meta`, `base`, `noscript`, `noembed` and `noframes`. Of an `iframe` it keeps the address if that is an
    `https` address of the player at `www.youtube.com`, `www.youtube-nocookie.com` or `player.vimeo.com`, and a `width` and
    `height` that are numbers, and nothing else: the menu makes a frame of its own for it in the open panel;
  - every `style` element but Page Builder's, which the server has marked with `data-megamenu-styles`;
  - every attribute whose name starts with `on`, `x-`, `@`, `:` or `wire:`, and `srcdoc`. So nothing in a block that
    needs Alpine.js works in a panel. Hyvä's slider for other content than products, that of its default theme 1.4 or
    later, does, because the menu starts it. What a style, a class or a closed `<dialog>` hides stays hidden, what is in
    a `<template>` is not there, and what Alpine.js would fill in stays empty or shows its placeholder;
  - the attributes `href`, `src`, `action`, `formaction`, `xlink:href`, `poster` and `background` where the value
    starts with `javascript:`, `data:` or `vbscript:`;
  - the address, the preview picture and the `autoplay` of a video or sound file, which come back when the panel opens;
  - in a product slider or carousel, the arrows, the dots and what starts its script. Its ids get the number of the panel.
- When the panel opens for the first time, the menu also removes each element with `x-show`, and each one inside it, to
  which your styles give `position: fixed`. A window that lies over the page, such as a size chart that opens on a
  click, is left out: without Alpine.js it would always cover the shop. A block with nothing but such a window, with a text
  in it, keeps its button, and its panel is empty.
- Everything else stays, for example `style` attributes, forms and links to other sites. This is a second line of
  defence: let only people you trust edit CMS blocks.

---

### 2.4 Featured Products

A *Products* panel lists the row's featured products beside the links, two in a row - a static list, not a carousel.

![Desktop panel with featured products. The shop shows the price under each name; the prices are left out of this picture](docs/images/desktop-panel-featured-products.png)

**Product behaviour:**
- The products are the row's featured product IDs, in that order (*Featured Product IDs* on the category form,
  comma-separated; or the Menu Items form's multi-select).
- Only enabled products visible in the store are shown; each with its image, name and price, linking to the product.
  No add-to-cart.
- The price is the one Magento's product lists show the shopper, in the current currency: the lowest of the regular
  price, the special price, the catalog price rules and the customer group's tier price for one piece. A tier price for
  a larger quantity is not shown. A configurable product and a bundle show their lowest price, a grouped product that
  of its cheapest product. Where Magento's minimum advertised price (MAP) is on and a product's price is below its
  advertised one, the product is shown without a price.
- They come in the same `megaMenuPanel` response as the rest of the panel. If none can be shown, the panel shows
  the links only.

---

### 2.5 Label Badge

A label badge can be applied to a top-level category to display a small label beside the category link in the navigation bar.

![Desktop label badge on menu item](docs/images/desktop-label-badge.png)

**Badge behaviour:**
- The badge displays as a small inline element next to the category link text, with the same icon and colours on desktop and mobile.
- Its text, hex background colour, font size and corner radius come from the category's menu row (the size and
  radius fall back to the store's defaults).
- It does not affect hover or click behaviour of the category link.

| Property | Values | Default | Effect |
|----------|--------|---------|--------|
| Label (*Label Text* on the Menu Items form) | Free text | (empty) | The text displayed in the badge. Leave blank to hide the badge. |
| Label Color | Text: `#rgb` or `#rrggbb` | (empty) | The background colour. Anything else - RGB, a colour name - falls back to the default blue (`#2563eb`). |
| Label Icon | None, Star, Flame, New, Sale, Hot | None | Optional icon inside the badge (Menu Items form), drawn from Hyvä's Lucide set: star, flame, sparkles (New), badge-percent (Sale), flame-kindling (Hot) - the same glyphs the Luma menu shows. A name Lucide cannot draw shows the badge without an icon (logged as a warning). |

---

## 3. Desktop Loading & Performance

The mega menu is optimized for performance using lazy-loading, skeleton states, and an in-page panel cache.

### 3.1 Skeleton Loading State

When the user hovers over a category and the panel is loading from GraphQL, a skeleton loading state is displayed.

![Desktop skeleton loading state](docs/images/desktop-skeleton-loading.png)

**Skeleton behaviour:**
- Pulsing placeholder bars appear while the GraphQL query is in-flight
- The skeleton is the same for every panel: two rows of three bars, whatever the panel will show
- The loaded content takes its place when the GraphQL response arrives
- Screen readers do not read the bars; they announce "Loading menu content" (a `role="status"` text of the menu)
- The skeleton is only visible during a fetch; cached panels load instantly
- If the query fails (a GraphQL error or a network error) or has no answer after 8 seconds, the skeleton is replaced with a fallback (plain child links); the panel is fetched again when it opens 15 seconds later or more
- Without BlueFairy_MegaMenuGraphQl there is no skeleton: the plain links show at once, and no request is sent

---

### 3.2 GraphQL Lazy-Loading

Panel content is fetched on-demand via GraphQL on the first hover over a category.

**Fetch behaviour:**
- The `megaMenuPanel` GraphQL query is sent to the store's own GraphQL address with GET, so that Magento's page cache or
  Varnish can keep the answer for the next shopper; the browser keeps no copy of its own. A panel with featured
  products, or with a CMS block that has a widget or another code in double braces, is built for each request, because
  prices depend on the shopper. A block with only text, pictures and links is kept
- With Adobe Commerce's Category Permissions on, the menu and its panels name only the categories that the shopper's
  customer group may see, and leave out hidden featured products and prices. Varnish or a CDN such as Fastly keeps the
  panels for each customer group: the menu sends Magento's cache id, which it learned from the first panel of the
  browser tab. Shoppers share a kept panel when their customer group, store view, currency and tax rate are the same, and
  with Adobe Commerce B2B their company too. Magento's built-in page cache keeps none of them
  - After the shopper has been in another tab or window, Magento builds the next panel, because they may have signed in
    or out there; with Hyvä's Prerender (not the default) it also builds the first panel of each prerendered page
  - When a panel was made for another customer group than the page, because the shopper has signed in or out in another
    tab, the page shows its own plain links instead of its panels until the next page is loaded. Where GraphQL does not
    use the session (`graphql/session/disable` is 1), signed-in customers always see the plain links
- The query includes the category ID and requests the panel structure, featured content, and child categories
- A loaded panel is reused for 5 minutes on the same page, then fetched again
- An **AbortController with an 8-second timeout** cancels the request if it takes longer than 8 seconds
- If the request fails (a GraphQL error or a network error) or is cancelled, the panel shows plain child category links
  instead, each with the URL and badge of its child override. They stay while the panel is open; the first
  opening after 15 seconds fetches again

**GraphQL Query:**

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

---

### 3.3 Per-Item Cache

Once loaded, a category's mega menu panel is cached in the Alpine.js component state for 5 minutes, on that page.

**Caching behaviour:**
- The panel data is stored in the Alpine component's `panelCache` object keyed by `category_id`
- Subsequent hovers over the same category retrieve data from the cache (instant load)
- The cache lives in the page: refreshing or loading another page starts with an empty cache
- An entry older than 5 minutes is dropped and fetched again the next time the panel opens
- Restoring the page from the back-forward cache (`pageshow`) closes any open panel; it does not clear the cache
- While an entry is fresh, repeat hovers send no GraphQL request

---

## 4. Phone Menu

Below 1024 px a menu button in the header opens the phone menu, a drawer that slides in from the side. It lists the
top-level items. Tapping an item with subcategories slides its list over the menu; a button at the top goes back.

### 4.1 Menu at Rest

The drawer opens with all top-level items, one under the other.

![The phone menu, opened, with its top-level items](docs/images/mobile-accordion-rest.png)

**Structure:**
- An item with subcategories is a button: its name, its label badge and a chevron that points right
- An item without subcategories, a CMS Page item and a Custom Link item are plain links
- The list scrolls when it is longer than the screen
- The button at the top right, or Escape, closes it

---

### 4.2 Opening an Item

Tapping an item with subcategories opens its list, which covers the top-level items.

![The phone menu showing the subcategories of one item](docs/images/mobile-accordion-expanded.png)

**Behaviour:**
- The list slides in from the right and fades in; with reduced motion set on the device it appears at once
- The first row, with the item's name and a chevron that points left, goes back to the top-level items
- The second row, **See all <category>**, links to the category page
- The featured image (section 4.4) and the subcategories follow
- One list is open at a time: go back before opening another

---

### 4.3 Chevrons

A chevron shows which rows lead to another list.

![An item of the phone menu with its label and its chevron](docs/images/mobile-chevron-rotation.png)

**Chevron behaviour:**
- It points right on an item with subcategories, and left on the row that goes back
- It does not turn: the open list covers the row that was tapped
- An item without subcategories has none

---

### 4.4 Featured Image on the Phone

An item's featured image can show in its list as a banner, above the subcategories.

![The phone menu showing the featured image above the subcategories](docs/images/mobile-featured-image.png)

**Image behaviour:**
- It shows when *Featured Content Type* is Image, an image is set, and *Show on Mobile* allows it
- It is as wide as the list, with a margin at both sides
- It is shown from the same address as on desktop (the URL, else the upload) and links to the same place
  (*Custom URL*, else the category)
- CMS blocks and featured products are for the desktop panel and do not show on the phone

---

### 4.5 Subcategory Stack

The subcategories are one under the other, below **See all <category>** and the image.

![The subcategories of an item, one under the other](docs/images/mobile-subcategory-stack.png)

**Stack layout:**
- Each subcategory is a link to its category page, or to the URL of its child override
- A subcategory with a child override shows that override's label badge beside its name
- The list has one level: subcategories of a subcategory are on its category page
- The list scrolls when it is longer than the screen

---

## 5. Keyboard Navigation & Accessibility

The mega menu supports keyboard navigation and screen reader accessibility.

### 5.1 Escape Key Closes Panel

Pressing the **Escape** key closes the open panel (`desktop.phtml`: `@keydown.escape.window.capture="escape"` on the item;
`mobile.phtml`: `@keydown.escape.stop.prevent="close"` on the sub-menu).

**Escape behaviour:**
- On desktop: closes the open panel wherever the focus is, also one that hovering opened; when focus was inside the item (its links or its panel), focus returns
  to the item's toggle button (its name and chevron) - the control that opens the panel - or, for an item without one, to its link
  (focus does not stay on a link of the hidden panel)
- An Escape that closes a desktop panel goes no further than the menu, so a theme listening for Escape on the whole
  page (a header search, for example) cannot move focus off the button. An Escape with no panel open still reaches
  the page
- From inside a player of YouTube or Vimeo it does not close the panel: a frame of another site keeps its keys to itself.
  Tab or Shift+Tab leads back to the page, and so does a click
- On mobile: closes the open sub-menu and returns focus to the button that opened it
- One panel is open at a time on desktop and one sub-menu on mobile; Escape closes that one
- Escape does nothing when no panel is open

---

### 5.2 Focus Management

The panel's links are ordinary links in the page's tab order; there is no focus trap.

**Focus behaviour:**
- An item with a panel or child links is **one toggle button**: its name, its label badge and a chevron (down when closed,
  turned up when open). Enter, Space or a click opens and closes it; opening it fetches the panel's content when hovering
  has not already (so a keyboard-only user gets the full panel, not a loading skeleton). It is one Tab stop, and carries
  `aria-expanded` and `aria-controls` (the id of the panel, which is in the page, hidden, while closed); a screen reader
  announces it as "<category>, button, collapsed/expanded"
- Once the panel is open, **Tab** moves through its links: first **See all <category>** (the category page), then the child
  categories and featured content links, and into a player of YouTube or Vimeo
- **Tab** from the panel's last link moves on to the next item of the menu bar; the panel stays open until
  Escape, a click outside the item or the opening of another item
- The link to the page that is open carries `aria-current="page"`, and so does the button of an item whose own category
  page is open. A link with a query or an anchor of its own carries it only when the whole address is open
- The menu bar is a `<nav>` labelled "Main menu"; the panel is a plain region of the page - no `role`,
  no `aria-modal`
- The phone menu is a dialog labelled "Main menu"
- On mobile, opening a sub-menu moves focus to its back button and closing it returns focus to the item's button

---

## 6. Alpine.js Component Architecture

The mega menu is implemented as an **Alpine.js component** for high performance and simplicity. This section is a developer reference.

### 6.1 Components

The desktop menu is three Alpine.js components, registered with `Alpine.data()` in
`templates/html/header/menu/desktop.phtml`. Every Alpine attribute names a property or a method and never holds an
expression, so the menu also runs on the Alpine CSP build that Hyvä uses in strict CSP mode (see 6.4).

| Component | On | Holds |
|-----------|----|-------|
| `megaMenuDesktop` | The menu root | The panel data shared by all items: `panelCache`, `panelCacheTimes`, `panelErrors`, `panelFetching` (each keyed by category id), and the GraphQL fetch. |
| `megaMenuDesktopItem` | Each top-level `<li>` | That item's state: `open`, `hoverOpened`, `hasWatched` (a player was used since hovering opened the panel) and `panelItemId`, read from the item's `data-panel-item-id` attribute (0 when the item has no panel). |
| `megaMenuDesktopPanel` | The loaded panel | The panel's content; its methods (`featuredType()`, `isFeaturedImage()`, `childUrl()` and so on) stand in for expressions. |

### 6.2 Methods & Event Handling

| Method | Component | Purpose |
|--------|-----------|---------|
| `openPanel(itemId)` | `megaMenuDesktop` | Fetches the item's panel unless it is already loaded or is being fetched. After a failure or a timeout it waits 15 seconds before it asks again. |
| `onOpenPanel(event)` | `megaMenuDesktop` | Handles the `megamenu-open-panel` event an item sends when its button opens it, and calls `openPanel()`. |
| `hoverOpen()` / `canHoverClose()` | `megaMenuDesktopItem` | On a device that can hover, open the panel when the pointer has stayed on the item for 0.12 seconds, and close a panel that hovering opened on mouse leave. |
| `toggle()` | `megaMenuDesktopItem` | The item button: Enter, Space or a click opens or closes the panel (a click on a panel that hovering opened keeps it open, unless the shopper has used a player in it). |
| `alignPanel()` / `placePanel(panel)` | `megaMenuDesktopItem` | Keep the open panel inside the window: when it opens, when its content arrives, and when the window is resized or scrolled. |
| `close()` / `escape(event)` | `megaMenuDesktopItem` | Close the panel on a click outside, or on Escape, which returns focus to the item's button when focus was inside the item. |

**The item's listeners, as written in the template:**

```html
<li x-data="megaMenuDesktopItem" x-bind="eventListeners" data-panel-item-id="12"
    @mouseenter="hoverOpen" @mouseleave="canHoverClose"
    @click.outside="close" @keydown.escape.window.capture="escape">
```

`eventListeners` closes the panel when the browser restores the page from its back-forward cache (`pageshow`) and when
another item opens (`megamenu-item-opened`), objects when the pointer rests on another item while a player is used
(`megamenu-item-pointed`), and places the open panel again when the window is resized or scrolled or a
picture in it has loaded.

### 6.3 GraphQL Integration

The component integrates with Magento's GraphQL endpoint to fetch panel data on-demand.

**Request handling:**
- An **AbortController** with an **8-second timeout** is created for each request
- If the request completes within 8 seconds, the response is cached and displayed
- If it fails (a GraphQL error or a network error), the item shows plain child category links (no featured content); a network error, or an answer that is not JSON, is logged to the browser console as `[MegaMenu] panel fetch failed`; a GraphQL error is not, and shows only in the answer of the request (browser developer tools, Network tab)
- If it times out, it is abandoned and the item shows the same plain links; nothing is logged
- After a failure or a timeout, the first opening after 15 seconds fetches again; until then the plain links show

**Response caching:**
- Successful GraphQL responses are stored in `panelCache[categoryId]` for instant retrieval on subsequent hovers
- An entry is kept for 5 minutes, then fetched again the next time the panel opens
- The cache lives in the page: loading another page starts with an empty cache

### 6.4 Strict CSP

The menus support Hyvä's strict CSP mode (`Hyva/default-csp`, where the store's Content Security Policy allows
neither `unsafe-inline` nor `unsafe-eval` scripts). Both menu templates register their inline scripts with Hyvä's CSP
helper (`HyvaCsp::registerInlineScript()`), and no Alpine attribute holds an expression. While the mega menu is on,
this module turns off the block cache of the menus' parent block, `topmenu_generic`
(`view/frontend/layout/hyva_default.xml`), because a cached copy would carry the nonce of an earlier request.

---

## Configuration & Admin Settings

**Enable Mega Menu** under **Stores → Configuration → BlueFairy Extensions → Mega Menu** switches the mega menu on for a
store view. With No, which is the default, shoppers see Hyvä's own menu, on desktop and phone.

The mega menu is configured per category in the **Catalog → Categories** admin section. Each category has a **Mega Menu** section where you can:

1. Enable/disable mega menu for the category
2. Configure featured content type (image, CMS block, products, or none)
3. Set the number of columns for the category tree layout
4. Add a label badge (text and color; the optional icon is on the Menu Items form)
5. Choose the featured image, the CMS block or the products (by ID)

Every category has its own settings, for All Store Views or for one store view.

---

## Troubleshooting & Performance Notes

### Panel Not Opening
- Open the category under **Catalog → Categories** and check that **Enable Mega Menu** is on in its **Mega Menu** section,
  for the store view you look at. A store view with settings of its own does not use those for All Store Views
- Ask the store for `{ megaMenu { items { name has_panel } } }` at `/graphql`: `has_panel` is worked out from those
  settings for each answer, and is not a column of a table. It is true when the category's entry is enabled and
  the category has subcategories, or its featured picture, CMS block or products can be shown on the store view
- A category that turns from a button into a link when you point at it has an empty panel: its CMS block shows nothing to
  this shopper, for example only something that Alpine.js fills in. Give the block a text, or its product list products that the shopper may see
- Verify GraphQL endpoint is accessible at `/graphql`
- Look at the `/graphql` request in the Network tab: a GraphQL error is an `errors` entry in its answer. The browser console
  shows only a network error or an answer that is not JSON; a timeout writes nothing

### Skeleton, Then Plain Links
- When the skeleton shows for 8 seconds first, the GraphQL request took too long and was abandoned. Open the panel again after 15 seconds to fetch again.
- Check server logs for slow GraphQL queries
- Verify database indexes on category tables

### Cache Not Persisting
- The panel cache lives in the page. Refreshing or loading another page clears it, and an entry older than 5 minutes is fetched again.

### Phone Menu Item Does Not Open
- An item opens only when it has subcategories that are active and included in the menu; without them it is a plain link
- The phone menu shows below 1024 px; in a wider window the desktop menu takes its place

---

## GraphQL Query Reference

The panel's data is the answer of the `megaMenuPanel` query of BlueFairy_MegaMenuGraphQl, which takes the id of a
category. Section 3.2 shows the query the menu sends; the `FEATURES.md` of BlueFairy_MegaMenuGraphQl describes every
field.

---

## Browser Support

The mega menu is written for the current versions of Chrome, Edge, Firefox and Safari, on desktop and on phones. Our automated browser tests of the Hyvä menu run in Chromium, the engine of Chrome and Edge, at desktop and phone size. They do not run in Firefox or Safari.

Alpine.js 3.x compatibility is required. Older browsers without ES6 support are not supported.

Alpine.js component uses modern JavaScript features (async/await, AbortController, destructuring). Polyfills may be required for legacy browser support.

---

## Screenshot Index

All screenshots referenced in this document, with the browser route and viewport needed to capture each one.

| Screenshot | Description | Route to Capture |
|------------|-------------|-----------------|
| `docs/images/desktop-nav-bar-rest.png` | Desktop navigation bar at rest | A Hyvä storefront's home page (`https://<your-store>/`) — desktop viewport (≥1024 px), no hover |
| `docs/images/desktop-toggle-see-all.png` | One toggle per item; "See all" first in the panel | A Hyvä storefront's home page - desktop viewport, Tab to a category with a panel and press Enter |
| `docs/images/desktop-panel-open-hover.png` | Desktop panel opens on hover | A Hyvä storefront's home page (`https://<your-store>/`) — desktop viewport, hover over a top-level category with **Enable Mega Menu** on |
| `docs/images/desktop-panel-closes-hover.png` | Desktop panel closes on mouse away | Same page — move the mouse away from the open panel: it is gone |
| `docs/images/desktop-panel-category-columns.png` | The links of a desktop panel, one with its own label | A Hyvä storefront's home page (`https://<your-store>/`) — hover a category that has child categories |
| `docs/images/desktop-panel-featured-image.png` | Desktop panel with featured image | A Hyvä storefront's home page (`https://<your-store>/`) — hover a category with **Featured Content Type = Image** and a configured image |
| `docs/images/desktop-panel-featured-cms-block.png` | Desktop panel with featured CMS block | A Hyvä storefront's home page (`https://<your-store>/`) — hover a category with **Featured Content Type = CMS Block** and a configured block |
| `docs/images/desktop-panel-featured-products.png` | Desktop panel with featured products (the shop shows their prices, which are left out of this picture) | A Hyvä storefront's home page (`https://<your-store>/`) — hover a category with **Featured Content Type = Products** and featured products selected |
| `docs/images/desktop-label-badge.png` | Desktop label badge on menu item | A Hyvä storefront's home page (`https://<your-store>/`) — desktop viewport, capture the nav bar with a category that has a **Label** |
| `docs/images/desktop-skeleton-loading.png` | Desktop skeleton loading state | A Hyvä storefront's home page (`https://<your-store>/`) — throttle network to Slow 3G in DevTools, hover a mega menu category to catch the skeleton before content loads |
| `docs/images/mobile-accordion-rest.png` | The phone menu with its top-level items | A Hyvä storefront's home page (`https://<your-store>/`) — mobile viewport (below 1024 px), open the mobile menu, capture before tapping any item |
| `docs/images/mobile-accordion-expanded.png` | The phone menu showing the subcategories of one item | Same mobile route — tap a category with children |
| `docs/images/mobile-chevron-rotation.png` | An item of the phone menu with its label and its chevron | Same mobile route — a category with children, before it is tapped |
| `docs/images/mobile-featured-image.png` | The phone menu showing the featured image above the subcategories | Same mobile route — tap a category configured with **Featured Content Type = Image** to see the image above its subcategories |
| `docs/images/mobile-subcategory-stack.png` | The subcategories of an item, one under the other | Same mobile route — tap any category that has child categories to show the vertical subcategory list |
