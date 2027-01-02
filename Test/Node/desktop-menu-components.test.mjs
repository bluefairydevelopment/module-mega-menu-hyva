/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 *
 * The desktop menu's Alpine components, run from the inline script in desktop.phtml.
 * Under Hyvä's strict CSP the template may only name properties and methods, so the logic the
 * attributes used to hold lives in these methods. Run: node --test MegaMenuHyva/Test/Node/*.test.mjs
 */
import { afterEach, test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const TEMPLATE = new URL('../../view/frontend/templates/html/header/menu/desktop.phtml', import.meta.url);
const html = readFileSync(TEMPLATE, 'utf8');

// What the script asks the browser for; a test sets what it needs.
const browser = {
    fetch: () => Promise.reject(new Error('no answer set')),
    clientWidth: 1280,
    // How far the page's clock is ahead, in milliseconds.
    later: 0,
    // What the browser keeps for the tab; undefined where it keeps nothing.
    storage: undefined,
    storageAsked: 0,
    // The body that the browser makes of a CMS block's HTML.
    parsed: null,
    // What the browser gives for that body by its name, when something in the block has the same name.
    calledBody: null,
    // What the script has looked for in the page last.
    askedFor: '',
    // Whether the shopper is in this window.
    hasFocus: true,
    // What holds the keyboard focus.
    focused: null,
    // What watches the size of an element: [element, what it calls]. One that no longer looks is gone.
    observed: [],
    // What Hyvä's class was given for each slider: [element, options].
    sliders: [],
    // Whether that class can end a slider, and the sliders that it has ended.
    canEnd: true,
    ended: [],
    // The page's window, and the scripts that are in the page.
    window: null,
    scripts: [],
    // The places whose changes are watched: [node, options, what runs then].
    changes: [],
    // The maps in the panels of the page, for the menu to take away.
    maps: [],
    // Whether the shopper has a pointer that can rest on an element, as a mouse can.
    canHover: true,
    // The position that the page's styles give to an element.
    positions: new Map(),
    // Whether the theme has that class, and how many elements its arrows' template has side by side.
    hasSliders: true,
    arrows: 1,
    location: { href: 'https://shop.example/en/gear.html?p=2', origin: 'https://shop.example' }
};

afterEach(() => {
    browser.later = 0;
    browser.focused = null;
    browser.observed = [];
    browser.sliders = [];
    browser.canEnd = true;
    browser.ended = [];
    browser.calledBody = null;
    browser.hasSliders = true;
    browser.arrows = 1;
    browser.scripts = [];
    browser.changes = [];
    browser.maps = [];
    browser.canHover = true;
    browser.positions = new Map();
    delete browser.window.google;
    delete browser.window.gm_authFailure;
    delete browser.window.jarallax;
    delete browser.window.VideoWorker;
    timers.clear();
});

// Of an element in which a field hides what the element itself has: that element without the field.
const unhidden = new WeakMap();

/** What an element itself does under this name, whatever its fields are called. */
function itsOwn(method) {
    return function (...given) {
        return (unhidden.get(this) ?? this)[method](...given);
    };
}

// The page's clock and screen: a timer or a frame comes when the test says so.
const timers = new Map();
const frames = [];
let lastTimer = 0;

function wait(ms) {
    for (const [id, timer] of [...timers]) {
        if (timer.ms <= ms) {
            timers.delete(id);
            timer.run();
        }
    }
}

function nextFrame() {
    frames.splice(0).forEach((run) => run());
}

// What has the focus when no element has it.
const body = part('body');

function loadComponents() {
    const match = html.match(/\n<script>\n([\s\S]*?)\n<\/script>\n<\?php \$hyvaCsp->registerInlineScript\(\) \?>/);
    assert.ok(match, 'the inline script was not found');
    const registered = {};
    let onInit = null;
    const sandbox = {
        window: {
            matchMedia: () => ({
                get matches() {
                    return browser.canHover;
                }
            }),
            innerHeight: 700,
            location: browser.location,
            get sessionStorage() {
                browser.storageAsked += 1;
                return browser.storage;
            }
        },
        document: {
            documentElement: {
                get clientWidth() {
                    return browser.clientWidth;
                }
            },
            get activeElement() {
                return browser.focused;
            },
            hasFocus: () => browser.hasFocus,
            body,
            createElement: (name) => (name === 'script' ? new Script() : part(name)),
            get scripts() {
                return browser.scripts;
            },
            head: { append: (script) => browser.scripts.push(script) },
            querySelector: (selector) => {
                browser.askedFor = selector;
                return selector.endsWith('[data-megamenu-slider-parts]') ? sliderParts() : null;
            },
            querySelectorAll: (selector) => {
                assert.equal(selector, '.megamenu-cms-block [data-content-type=map]');
                return browser.maps;
            },
            addEventListener: (name, fn) => {
                if (name === 'alpine:init') {
                    onInit = fn;
                }
            }
        },
        Alpine: {
            data: (name, fn) => {
                registered[name] = fn;
            }
        },
        fetch: (...args) => browser.fetch(...args),
        Date: { now: () => Date.now() + browser.later },
        AbortController,
        DOMParser: class {
            parseFromString(text) {
                browser.given = text;
                // The body by its name can be a field or a picture that has the same name.
                return { body: browser.calledBody ?? browser.parsed };
            }
        },
        Document: { prototype: { querySelector: (selector) => (selector === 'body' ? browser.parsed : null) } },
        Element: { prototype: new Proxy({}, { get: (_, method) => itsOwn(method) }) },
        getComputedStyle: (el) => ({ position: browser.positions.get(el) ?? 'static' }),
        URL,
        CustomEvent: class {
            constructor(type, options) {
                Object.assign(this, { type, ...options });
            }
        },
        ResizeObserver: class {
            constructor(run) {
                this.run = run;
            }
            observe(watched) {
                browser.observed.push([watched, this.run]);
            }
            disconnect() {
                browser.observed = browser.observed.filter(([, run]) => run !== this.run);
            }
        },
        MutationObserver: class {
            constructor(run) {
                this.run = run;
            }
            observe(watched, options) {
                browser.changes.push([watched, options, this.run]);
            }
            disconnect() {
                browser.changes = browser.changes.filter(([, , run]) => run !== this.run);
            }
        },
        get SnapSlider() {
            return browser.hasSliders ? Slider : undefined;
        },
        HTMLElement: { prototype: { focus: part('any').focus } },
        Event: class {
            constructor(type) {
                this.type = type;
            }
        },
        setTimeout: (run, ms) => {
            lastTimer += 1;
            timers.set(lastTimer, { run, ms });
            return lastTimer;
        },
        clearTimeout: (id) => timers.delete(id),
        requestAnimationFrame: (run) => frames.push(run),
        console
    };
    browser.window = sandbox.window;
    vm.runInNewContext(match[1], sandbox);
    assert.equal(typeof onInit, 'function', 'nothing listens for alpine:init');
    onInit();
    return registered;
}

// A script that is put into the page. It loads, or fails to, when the test says so.
class Script extends EventTarget {
    dataset = {};
    remove() {
        browser.scripts = browser.scripts.filter((script) => script !== this);
    }
    arrives(name, content) {
        browser.window[name] = content;
        this.dispatchEvent(new Event('load'));
        return settled();
    }
    fails() {
        this.dispatchEvent(new Event('error'));
        return settled();
    }
}

// An element that the script makes or fills.
function part(name, attributes = {}, children = []) {
    return {
        name,
        dataset: {},
        id: '',
        children,
        listeners: {},
        written: attributes,
        setAttribute: (key, value) => {
            attributes[key] = value;
        },
        removeAttribute: (key) => delete attributes[key],
        hasAttribute: (key) => key in attributes,
        getAttribute: (key) => attributes[key] ?? null,
        append(...added) {
            this.children = [...this.children, ...added];
        },
        addEventListener(type, run) {
            this.listeners[type] = run;
        },
        focus() {
            browser.focused = this;
        },
        contains(other) {
            return other === this || this.children.some((child) => child.contains(other));
        },
        closest: () => null,
        querySelector: () => null,
        querySelectorAll: () => []
    };
}

/** The dot for this slide. */
function dotFor(number) {
    const dot = part('dot', { 'data-target-id': `slide-${number}` });
    dot.getAttribute = (name) => dot.written[name];
    dot.isConnected = true;
    return dot;
}

// Hyvä's class for sliders, as far as the menu knows it: with dots it has a pager, else none.
class Slider {
    constructor(...given) {
        browser.sliders.push(given);
        this.pager = null;
        if (given[1]?.autoPager) {
            const dots = [1, 2].map((number) => dotFor(number));
            this.pager = { dots, querySelectorAll: () => this.pager.dots };
            given[0].append(...dots);
        }
        given[0].made = this;
        if (browser.canEnd) {
            this.destroy = () => browser.ended.push(given[0]);
        }
    }
}

// What the server prints for a slider: a link to pass it over, then Hyvä's arrows with the place for dots.
function sliderParts() {
    const dots = part('dots', { 'data-init-pager': '' });
    const arrows = [part('arrows', {}, [dots]), part('more')].slice(0, browser.arrows);
    return { content: { cloneNode: () => ({ children: [part('skip'), ...arrows] }) } };
}

// Alpine merges a nested component's scope with its parents'; a prototype chain does the same
// for reads, and writes land on the object that owns the property, as here.
function item(root, panelItemId) {
    const dispatched = [];
    const it = Object.assign(Object.create(root), components.megaMenuDesktopItem());
    it.$root = {
        dataset: { panelItemId: String(panelItemId) },
        parentElement: { querySelector: () => null },
        querySelector: () => null,
        contains: () => false,
        // No other item objects to what this one tells.
        dispatchEvent: () => true
    };
    it.$dispatch = (name, detail) => {
        dispatched.push([name, { ...detail }]);
        root.onOpenPanel({ detail });
    };
    it.init();
    return { it, dispatched };
}

const components = loadComponents();

/** The pointer reaches an item and stays there. */
function hover(it) {
    it.hoverOpen();
    wait(150);
}

const asked = (dispatched) => dispatched.filter(([name]) => name === 'megamenu-open-panel');

function root() {
    const r = components.megaMenuDesktop();
    r.graphqlPath = '/graphql';
    r.fetched = [];
    r.fetchPanel = function (id) {
        this.fetched.push(id);
    };
    return r;
}

test('registers the three components with Alpine.data', () => {
    assert.deepEqual(Object.keys(components).sort(), [
        'megaMenuDesktop',
        'megaMenuDesktopItem',
        'megaMenuDesktopPanel'
    ]);
});

test('the item reads its panel id from data-panel-item-id', () => {
    assert.equal(item(root(), 42).it.panelItemId, 42);
    assert.equal(item(root(), 0).it.panelItemId, 0);
});

test('hover opens the panel and asks the root for its content', () => {
    const r = root();
    const { it, dispatched } = item(r, 7);
    hover(it);
    assert.equal(it.open, true);
    assert.equal(it.hoverOpened, true);
    assert.deepEqual(asked(dispatched), [['megamenu-open-panel', { itemId: 7 }]]);
    assert.deepEqual(r.fetched, [7]);
});

test('a pointer that only passes over an item opens nothing and asks for nothing', () => {
    const r = root();
    const { it, dispatched } = item(r, 7);
    it.hoverOpen();
    wait(99);
    assert.equal(it.open, false, 'opened by a pointer on its way to somewhere else');
    it.canHoverClose();
    wait(1000);
    assert.equal(it.open, false);
    assert.deepEqual(dispatched, []);
    assert.deepEqual(r.fetched, []);
});

test('a click or a key opens at once, also while the pointer has just arrived', () => {
    const r = root();
    const { it } = item(r, 7);
    it.hoverOpen();
    it.toggle();
    assert.equal(it.open, true);
    assert.deepEqual(r.fetched, [7]);
    wait(1000);
    assert.equal(it.hoverOpened, false, 'the pointer took over a panel that was clicked open');
    it.canHoverClose();
    assert.equal(it.open, true);
});

test('an item the pointer has just reached stays closed when another one opens', () => {
    const { it } = item(root(), 7);
    it.hoverOpen();
    it.eventListeners['@megamenu-item-opened.window'].call(it, { target: 'button' });
    wait(1000);
    assert.equal(it.open, false);
});

test('an item without a panel asks for nothing', () => {
    const r = root();
    const { it, dispatched } = item(r, 0);
    hover(it);
    it.toggle();
    assert.equal(it.open, true);
    assert.deepEqual(asked(dispatched), []);
    assert.equal(it.panelLoaded(), false);
    assert.equal(it.panelFailed(), false);
});

test('toggle opens and asks for the panel; a click after hover keeps it open', () => {
    const r = root();
    const { it, dispatched } = item(r, 3);
    it.toggle();
    assert.equal(it.open, true);
    assert.deepEqual(asked(dispatched), [['megamenu-open-panel', { itemId: 3 }]]);
    it.toggle();
    assert.equal(it.open, false);

    const hovered = item(root(), 3).it;
    hover(hovered);
    hovered.toggle();
    assert.equal(hovered.open, true);
});

test('skeleton shows while open and neither loaded nor failed', () => {
    const r = root();
    const { it } = item(r, 5);
    assert.equal(it.showSkeleton(), false);
    it.open = true;
    assert.equal(it.showSkeleton(), true);
    r.panelCache[5] = { columns: [] };
    r.panelCacheTimes[5] = Date.now();
    assert.equal(it.panelLoaded(), true);
    assert.equal(it.showSkeleton(), false);
    delete r.panelCache[5];
    r.panelErrors[5] = true;
    assert.equal(it.panelFailed(), true);
    assert.equal(it.showSkeleton(), false);
});

test('alignPanel places only an open panel, once it is shown', () => {
    const { it } = item(root(), 5);
    const seen = [];
    const later = [];
    it.placePanel = (el) => seen.push(el);
    it.$nextTick = (fn) => later.push(fn);
    it.$el = 'panel-div';
    let watched = 0;
    it.panelFailed = () => {
        watched += 1;
    };
    it.alignPanel();
    assert.equal(watched, 1, 'the plain links change the height too: Alpine has to run this again for them');
    assert.equal(later.length, 0);
    it.open = true;
    it.alignPanel();
    assert.deepEqual(seen, [], 'measured before Alpine shows it');
    later.forEach((fn) => fn());
    assert.deepEqual(seen, ['panel-div']);
});

/** The left and right edge of a panel in the window, as placePanel() puts it. */
function placed(itemLeft, width, align = 'start', panel = { style: {} }) {
    const { it } = item(root(), 5);
    it.$root.getBoundingClientRect = () => ({ left: itemLeft, width: 60, bottom: 100 });
    Object.assign(panel, {
        offsetWidth: width,
        dataset: { megamenuPanel: align },
        setAttribute: (name, value) => {
            panel[name] = value;
        },
        removeAttribute: (name) => {
            delete panel[name];
        }
    });
    it.placePanel(panel);
    const left = itemLeft + parseFloat(panel.style.left);

    return [left, left + width];
}

test('a panel starts at its item and stays inside the window', () => {
    browser.clientWidth = 1024;
    assert.deepEqual(placed(100, 640), [100, 740]);
    assert.deepEqual(placed(500, 640), [368, 1008]);
    assert.deepEqual(placed(900, 640), [368, 1008]);
    assert.deepEqual(placed(2, 640), [16, 656]);
    assert.deepEqual(placed(400, 160, 'center'), [350, 510]);
    assert.deepEqual(placed(20, 160, 'center'), [16, 176]);
    browser.clientWidth = 1280;
});

test('a panel opened again stands where it stood, and a long one ends above the bottom of the window', () => {
    const panel = { style: {} };
    const first = placed(900, 640, 'start', panel);
    assert.deepEqual(placed(900, 640, 'start', panel), first);
    // 700 high, the bar ends at 100, 16 of margin.
    assert.equal(panel.style.maxHeight, '584px');
});

test('only a panel longer than its limit keeps the wheel to itself', () => {
    const panel = { style: {}, scrollHeight: 900, clientHeight: 584 };
    placed(100, 640, 'start', panel);
    assert.equal(panel.style.overscrollBehavior, 'contain');
    panel.scrollHeight = 584;
    placed(100, 640, 'start', panel);
    assert.equal(panel.style.overscrollBehavior, '');
    const classes = html.match(/class="[^"]*overflow-y-auto[^"]*"/g);
    assert.equal(classes.length, 2, 'control: the panel and the plain drop-down');
    assert.doesNotMatch(classes.join(' '), /overscroll/, 'a class holds the wheel over a short panel too');
});

test('a panel that scrolls is no stop of the Tab key, and is not closed while it has the focus itself', () => {
    const panel = { style: {}, scrollHeight: 900, clientHeight: 584 };
    placed(100, 640, 'start', panel);
    assert.equal(panel.tabindex, '-1');
    panel.scrollHeight = 584;
    placed(100, 640, 'start', panel);
    assert.equal('tabindex' in panel, false, 'a short panel keeps it');

    const { it } = item(root(), 5);
    hover(it);
    it.$root.querySelector = (selector) =>
        selector.split(', ').includes('[data-megamenu-panel]:focus-visible') ? panel : null;
    it.canHoverClose();
    assert.equal(it.open, true);
});

test('resizing and a block that has got its sizes place the open panel again, and only that', () => {
    const { it } = item(root(), 5);
    const seen = [];
    it.placePanel = (el) => seen.push(el);
    it.$root.querySelector = () => 'panel-div';
    const events = ['@resize.window', '@megamenu-content-changed'];
    events.forEach((name) => it.eventListeners[name].call(it));
    assert.deepEqual(seen, []);
    it.open = true;
    events.forEach((name) => it.eventListeners[name].call(it));
    assert.deepEqual(seen, ['panel-div', 'panel-div']);
});

test('scrolling places the open panel once for each picture the screen draws', () => {
    const { it } = item(root(), 5);
    const seen = [];
    it.placePanel = (el) => seen.push(el);
    it.$root.querySelector = () => 'panel-div';
    const scroll = () => it.eventListeners['@scroll.window.passive'].call(it);
    scroll();
    assert.equal(frames.length, 0, 'a closed panel needs no frame');
    it.open = true;
    scroll();
    scroll();
    scroll();
    assert.deepEqual(seen, [], 'measured more often than the screen draws');
    nextFrame();
    assert.deepEqual(seen, ['panel-div']);
    scroll();
    nextFrame();
    assert.deepEqual(seen, ['panel-div', 'panel-div']);
});

test('@M2MAP-1349 pictures and frames that arrive place the open panel once for each picture the screen draws', () => {
    const { it } = item(root(), 5);
    const seen = [];
    it.placePanel = (el) => seen.push(el);
    it.$root.querySelector = () => 'panel-div';
    const arrives = () => it.eventListeners['@load.capture'].call(it);
    const scroll = () => it.eventListeners['@scroll.window.passive'].call(it);
    arrives();
    assert.equal(frames.length, 0, 'a closed panel needs no frame');
    it.open = true;
    arrives();
    arrives();
    scroll();
    assert.deepEqual(seen, [], 'measured for each one that arrives');
    assert.equal(frames.length, 1, 'scrolling measures once more');
    nextFrame();
    assert.deepEqual(seen, ['panel-div']);
    // One that arrives while the panel is measured is not forgotten.
    it.placePanel = (el) => {
        seen.push(el);
        if (seen.length === 2) {
            arrives();
        }
    };
    arrives();
    nextFrame();
    nextFrame();
    assert.deepEqual(seen, ['panel-div', 'panel-div', 'panel-div'], 'the last one is not followed by a measurement');
});

test('@M2MAP-1349 a measurement that comes after the panel has closed or gone does nothing', () => {
    const { it } = item(root(), 5);
    const seen = [];
    it.placePanel = (el) => seen.push(el);
    it.$root.querySelector = () => 'panel-div';
    const arrives = () => it.eventListeners['@load.capture'].call(it);
    it.open = true;
    arrives();
    it.close();
    nextFrame();
    assert.deepEqual(seen, [], 'a closed panel is measured');

    it.open = true;
    arrives();
    it.$root.querySelector = () => null;
    nextFrame();
    assert.deepEqual(seen, [], 'a panel that has gone is measured');

    it.$root.querySelector = () => 'panel-div';
    arrives();
    nextFrame();
    assert.deepEqual(seen, ['panel-div'], 'the next opening is not measured any more');
});

test('the pointer closes only a panel it opened, and none that holds the keyboard focus', () => {
    const hovered = item(root(), 5).it;
    hover(hovered);
    hovered.canHoverClose();
    assert.equal(hovered.open, false);

    const clicked = item(root(), 5).it;
    clicked.toggle();
    clicked.canHoverClose();
    assert.equal(clicked.open, true);

    const tabbed = item(root(), 5).it;
    hover(tabbed);
    tabbed.$root.querySelector = (selector) => (selector.includes(':focus-visible') ? {} : null);
    tabbed.canHoverClose();
    assert.equal(tabbed.open, true);
});

test('hovering changes nothing while another panel holds the keyboard focus', () => {
    const { it, dispatched } = item(root(), 5);
    it.$root.parentElement.querySelector = () => ({});
    hover(it);
    assert.equal(it.open, false);
    assert.deepEqual(dispatched, []);
});

test('an item closes when another one opens, and not on its own event', () => {
    const { it } = item(root(), 5);
    const event = { target: 'button' };
    it.open = true;
    it.$root.contains = () => true;
    it.eventListeners['@megamenu-item-opened.window'].call(it, event);
    assert.equal(it.open, true);
    it.$root.contains = () => false;
    it.eventListeners['@megamenu-item-opened.window'].call(it, event);
    assert.equal(it.open, false);
});

test('Escape closes a hovered panel with the focus elsewhere, and leaves the focus alone', () => {
    const { it } = item(root(), 5);
    let stopped = 0;
    let focused = 0;
    const event = {
        stopPropagation: () => {
            stopped += 1;
        }
    };
    it.$el = {
        contains: () => false,
        querySelector: () => ({
            focus: () => {
                focused += 1;
            }
        })
    };
    it.escape(event);
    assert.equal(stopped, 0, 'an Escape with nothing open must reach the page');
    hover(it);
    it.escape(event);
    assert.equal(it.open, false);
    assert.equal(stopped, 1);
    assert.equal(focused, 0);
    hover(it);
    it.$el.contains = () => true;
    it.escape(event);
    assert.equal(focused, 1);
});

/** The root component of a page with this GraphQL address, with no link in its menu. */
function started(graphqlUrl, links = []) {
    const r = components.megaMenuDesktop();
    r.$root = { dataset: { storeCode: 'en', graphqlUrl, loadingText: 'Loading' }, querySelectorAll: () => links };
    r.init();
    return r;
}

test('the panel request goes to the address of the page: host of the window, path of the store', () => {
    assert.equal(started('https://shop.example/graphql/').graphqlPath, '/graphql');
    assert.equal(started('http://shop.example/en/graphql/').graphqlPath, '/en/graphql');
    assert.equal(started('https://shop.example/shop/index.php/graphql/').graphqlPath, '/shop/index.php/graphql');
});

test('a panel is asked for with GET, the Store header and no copy in the browser', async () => {
    const r = started('https://shop.example/shop/graphql/');
    const requests = [];
    browser.fetch = async (url, options) => {
        requests.push([url, options]);
        return { json: async () => ({ data: { megaMenuPanel: { columns: [], featured: null } } }) };
    };
    await r.fetchPanel(7);
    await r.fetchPanel(7);

    const [url, options] = requests[0];
    const address = new URL(url, 'https://shop.example');
    assert.equal(options.method ?? 'GET', 'GET');
    assert.equal(options.body, undefined);
    // The page has no version, as on every store without Category Permissions: nothing about the shopper is sent.
    assert.deepEqual(Object.entries(options.headers), [['Store', 'en']]);
    assert.deepEqual([...address.searchParams.keys()].sort(), ['query', 'variables']);
    assert.equal(options.cache, 'no-store');
    assert.equal(address.pathname, '/shop/graphql');
    assert.equal(address.searchParams.get('variables'), '{"categoryId":7}');
    assert.match(address.searchParams.get('query'), /^query MegaMenuPanel\(\$categoryId: Int!\) \{ megaMenuPanel/);
    assert.doesNotMatch(address.searchParams.get('query'), /\s\s|\n/);
    assert.ok(url.length < 1000, `the address is ${url.length} long`);
    assert.equal(requests[1][0], url, 'a cache keeps one answer per address');
    assert.equal(r.isPanelLoaded(7), true);
});

test('a refused request shows the plain links', async () => {
    const r = started('/graphql/');
    browser.fetch = async () => ({ json: async () => ({ errors: [{ message: 'no GET here' }] }) });
    await r.fetchPanel(7);
    assert.equal(r.hasPanelError(7), true);
    assert.equal(r.isPanelLoaded(7), false);
});

/** Once everything that waits for an answer has gone on. */
const settled = () => new Promise((resolve) => setImmediate(resolve));

/** An answer that never comes: the request ends only when it is given up. */
const never = (url, { signal }) =>
    new Promise((resolve, reject) => {
        signal.addEventListener('abort', () => reject(Object.assign(new Error('given up'), { name: 'AbortError' })));
    });

/** An answer with this panel. */
const answered = (megaMenuPanel) => async () => ({ json: async () => ({ data: { megaMenuPanel } }) });

test('a panel without an answer shows the plain links after 8 seconds, and asks again 15 later', async () => {
    const r = started('/graphql/');
    const { it } = item(r, 7);
    let asks = 0;
    const answer = (how) => {
        browser.fetch = (...args) => {
            asks += 1;
            return how(...args);
        };
    };

    answer(never);
    it.toggle();
    wait(7999);
    await settled();
    assert.equal(it.showSkeleton(), true, 'gave up too early');
    wait(8000);
    await settled();
    assert.equal(it.showSkeleton(), false, 'the skeleton stays for good');
    assert.equal(it.panelFailed(), true, 'the plain links do not show');
    it.toggle();

    /** Opens the panel twice: just before the 15 seconds are over, and just after. */
    const openLater = (sofar, after) => {
        browser.later += 14000;
        it.toggle();
        assert.equal(asks, sofar, `asked again at once after ${after}`);
        assert.equal(it.panelFailed(), true);
        assert.equal(it.showSkeleton(), false);
        it.toggle();
        browser.later += 1000;
        it.toggle();
        assert.equal(asks, sofar + 1, `not asked again after ${after}`);
    };

    answer(async () => ({ json: async () => ({ errors: [{ message: 'too many requests' }] }) }));
    openLater(1, 'a timeout');
    assert.equal(it.showSkeleton(), true);
    await settled();
    assert.equal(it.panelFailed(), true);
    it.toggle();

    answer(answered({ columns: [], featured: null }));
    openLater(2, 'a refusal');
    await settled();
    assert.equal(it.panelLoaded(), true);
    assert.equal(it.panelFailed(), false, 'the plain links show beside the panel');
    it.toggle();
    it.toggle();
    assert.equal(asks, 3, 'a loaded panel is asked for again');
});

/** The storage of a browser tab. */
function tabStorage() {
    const kept = new Map();
    return {
        kept,
        getItem: (key) => kept.get(key) ?? null,
        setItem: (key, value) => kept.set(key, String(value)),
        removeItem: (key) => kept.delete(key)
    };
}

const PANEL = { data: { megaMenuPanel: { columns: [], featured: null } } };

/** The menu of a page of this version and group. */
function menuOf(page) {
    const r = components.megaMenuDesktop();
    r.$root = {
        dataset: { storeCode: 'en', graphqlUrl: '/graphql/', loadingText: 'Loading', ...page },
        querySelectorAll: () => []
    };
    r.init();
    return r;
}

/** What the browser hands the script of an answer with these headers. */
function answerWith(headers, { status = 200, body = PANEL } = {}) {
    return {
        ok: status === 200,
        status,
        headers: { get: (name) => new Map(Object.entries(headers)).get(name) ?? null },
        json: async () => body
    };
}

/** What the shopper sees in an item that is open. */
function shownIn(it) {
    const seen = [];
    if (it.panelLoaded()) {
        seen.push('panel');
    }
    if (it.panelFailed()) {
        seen.push('links');
    }
    return seen.join(' and ') || 'nothing';
}

/**
 * Open the panel of a category in this menu; the store answers with these headers.
 *
 * What the menu sent, whether it ended the request, and whether the shopper sees the panel or the plain links.
 */
async function openIn(menu, categoryId, headers, answer) {
    const { it } = item(menu, categoryId);
    let request;
    browser.fetch = async (url, options) => {
        request = options;
        return answerWith(headers, answer);
    };
    it.toggle();
    await settled();
    if (request) {
        assert.equal(request.headers.Store, 'en');
    }
    return {
        isAsked: request !== undefined,
        isEnded: request?.signal.aborted,
        id: request?.headers['X-Magento-Cache-Id'],
        headers: Object.entries(request?.headers ?? {}),
        shows: shownIn(it)
    };
}

/** The same on a page that the shopper has just loaded. */
async function openOn(page, headers, answer) {
    const opened = await openIn(menuOf(page), 7, headers, answer);
    assert.ok(opened.isAsked, 'the menu asked for nothing');
    return opened;
}

/** An event of the window or the document, given to the method that the root of the menu names for it. */
function happens(menu, listener, event = {}) {
    const root = html.match(/<div\s+x-data="megaMenuDesktop"[\s\S]*?\sclass="/)[0];
    const method = root.split(`@${listener}="`)[1]?.split('"')[0];
    assert.ok(method, `the menu does not listen to ${listener}`);
    menu[method]({ type: listener.split('.')[0], ...event });
}

const TRADE = { pageVersion: 'version of trade', customerGroup: 'hash of trade' };
const GUEST = { pageVersion: 'version of guests', customerGroup: 'hash of guests' };
const forTrade = (id) => ({ 'X-BlueFairy-Menu-Group': 'hash of trade', 'X-Magento-Cache-Id': id });
const forGuests = (id) => ({ 'X-BlueFairy-Menu-Group': 'hash of guests', 'X-Magento-Cache-Id': id });

test('the first panel is asked for without a cache id, the next ones with the id of its answer', async () => {
    browser.storage = tabStorage();
    const first = await openOn(TRADE, forTrade('id-1'));
    assert.deepEqual(first.headers, [['Store', 'en']]);
    assert.equal(first.shows, 'panel');
    // On the next page too: the tab keeps the id.
    const second = await openOn(TRADE, forTrade('id-1'));
    assert.deepEqual(second.headers, [
        ['Store', 'en'],
        ['X-Magento-Cache-Id', 'id-1']
    ]);
    assert.equal(second.shows, 'panel');
});

test('after a login or a logout the page has another version, and the kept id is not sent', async () => {
    browser.storage = tabStorage();
    await openOn(TRADE, forTrade('id-of-trade'));
    assert.equal((await openOn(GUEST, forGuests('id-of-guests'))).id, undefined);
    assert.equal((await openOn(GUEST, forGuests('id-of-guests'))).id, 'id-of-guests', 'control: its own id is sent');
});

test('an answer with another id than the one sent replaces the kept one', async () => {
    browser.storage = tabStorage();
    await openOn(TRADE, forTrade('id-1'));
    assert.equal((await openOn(TRADE, forTrade('id-2'))).id, 'id-1');
    assert.equal((await openOn(TRADE, forTrade('id-2'))).id, 'id-2');
});

test('an answer for another customer group shows the plain links, and no id is kept', async () => {
    browser.storage = tabStorage();
    // A guest's page is open, and the shopper has signed in in another tab.
    assert.equal((await openOn(GUEST, forTrade('id-of-trade'))).shows, 'links');
    assert.equal((await openOn(GUEST, forGuests('id-of-guests'))).id, undefined, 'the id of the other group was kept');

    await openOn(GUEST, forTrade('id-of-trade'));
    assert.equal((await openOn(GUEST, forGuests('id-of-guests'))).id, undefined, 'the id that led there is still kept');
});

test('an answer that names no group shows its panel, and no id is kept', async () => {
    browser.storage = tabStorage();
    const older = { 'X-Magento-Cache-Id': 'id-1' };
    assert.equal((await openOn(TRADE, older)).shows, 'panel');
    const next = await openOn(TRADE, older);
    assert.equal(next.id, undefined);
    assert.equal(next.shows, 'panel');

    await openOn(TRADE, forTrade('id-1'));
    assert.equal((await openOn(TRADE, older)).id, 'id-1', 'control: an id is kept');
    assert.equal((await openOn(TRADE, older)).id, undefined, 'the id stays after an answer that names no group');
});

test('a failed answer leaves the kept id alone', async () => {
    browser.storage = tabStorage();
    await openOn(TRADE, forTrade('id-1'));
    const errors = { errors: [{ message: 'too many requests' }], data: { megaMenuPanel: null } };
    const failures = {
        'a bad gateway': [{}, { status: 502, body: { message: 'try again' } }],
        'a refusal with a panel in it': [forTrade('id-2'), { status: 503 }],
        'an error without a group': [{ 'X-Magento-Cache-Id': 'id-2' }, { body: errors }],
        'an error with the group of the page': [forTrade('id-2'), { body: errors }]
    };
    for (const [name, [headers, answer]] of Object.entries(failures)) {
        await openOn(TRADE, headers, answer);
        assert.equal((await openOn(TRADE, forTrade('id-1'))).id, 'id-1', name);
    }
});

test('after the shopper was elsewhere, the kept id waits for an answer that names the group of the page', async () => {
    const departures = {
        'blur.window': {},
        'visibilitychange.document': {},
        'pageshow.window': { persisted: true }
    };
    for (const [listener, event] of Object.entries(departures)) {
        browser.storage = tabStorage();
        const menu = menuOf(TRADE);
        await openIn(menu, 1, forTrade('id-1'));
        assert.equal((await openIn(menu, 2, forTrade('id-1'))).id, 'id-1', 'control: the id is sent');

        happens(menu, listener, event);
        const first = await openIn(menu, 3, forTrade('id-1'));
        assert.equal(first.isAsked, true);
        assert.equal(first.id, undefined, `${listener}: a cache can answer for the session of before`);
        assert.equal(first.shows, 'panel');
        assert.equal((await openIn(menu, 4, forTrade('id-1'))).id, 'id-1', `${listener}: the id is lost for good`);
    }
});

test('a page that has only just loaded sends the id that the tab has kept', async () => {
    browser.storage = tabStorage();
    await openOn(TRADE, forTrade('id-1'));
    const menu = menuOf(TRADE);
    happens(menu, 'pageshow.window', { persisted: false });
    assert.equal((await openIn(menu, 1, forTrade('id-1'))).id, 'id-1');
});

test('a failed answer does not make the kept id usable', async () => {
    browser.storage = tabStorage();
    const menu = menuOf(TRADE);
    await openIn(menu, 1, forTrade('id-1'));
    happens(menu, 'blur.window');
    assert.equal((await openIn(menu, 2, forTrade('id-1'), { status: 503 })).id, undefined);
    assert.equal((await openIn(menu, 3, forTrade('id-1'))).id, undefined, 'a failure made the id usable');
    assert.equal((await openIn(menu, 4, forTrade('id-1'))).id, 'id-1', 'control: a panel does');
});

test('an answer that was asked for before the shopper left does not make the kept id usable', async () => {
    browser.storage = tabStorage();
    const menu = menuOf(TRADE);
    await openIn(menu, 1, forTrade('id-1'));
    happens(menu, 'blur.window');

    const waiting = [];
    browser.fetch = (url, { headers }) =>
        new Promise((resolve) => {
            waiting.push([headers['X-Magento-Cache-Id'], resolve]);
        });
    item(menu, 2).it.toggle();
    item(menu, 3).it.toggle();
    const sent = waiting.map(([id]) => id);
    assert.deepEqual(sent, [undefined, undefined]);
    happens(menu, 'blur.window');
    waiting.forEach(([, answer]) => answer(answerWith(forTrade('id-1'))));
    await settled();
    assert.equal(menu.isPanelLoaded(2) && menu.isPanelLoaded(3), true, 'control: both answers came');

    assert.equal((await openIn(menu, 4, forTrade('id-1'))).id, undefined);
    assert.equal((await openIn(menu, 5, forTrade('id-1'))).id, 'id-1', 'control: an answer of now does');
});

test('while another window has the focus no id is sent, and no answer makes it usable', async () => {
    browser.storage = tabStorage();
    await openOn(TRADE, forTrade('id-1'));
    browser.hasFocus = false;
    try {
        // Opened behind the page the shopper is on: no event tells the menu that they are elsewhere.
        const behind = menuOf(TRADE);
        const beside = menuOf(TRADE);
        for (const categoryId of [1, 2]) {
            assert.equal((await openIn(beside, categoryId, forTrade('id-1'))).id, undefined, `panel ${categoryId}`);
        }
        browser.hasFocus = true;
        for (const menu of [behind, beside]) {
            assert.equal((await openIn(menu, 3, forTrade('id-1'))).id, undefined);
            assert.equal((await openIn(menu, 4, forTrade('id-1'))).id, 'id-1', 'control: now the session is known');
        }
    } finally {
        browser.hasFocus = true;
    }
});

test('after a logout in another tab the open page shows its plain links and asks for no further panel', async () => {
    browser.storage = tabStorage();
    const menu = menuOf(TRADE);
    const seen = await openIn(menu, 1, forTrade('id-1'));
    assert.deepEqual([seen.shows, seen.isEnded], ['panel', false], 'control: a panel that is used');

    happens(menu, 'blur.window');
    const foreign = await openIn(menu, 2, forGuests('id-of-guests'));
    assert.equal(foreign.id, undefined, 'a cache can answer with a panel of the old group');
    assert.equal(foreign.shows, 'links');
    assert.equal(foreign.isEnded, true, 'the browser goes on loading an answer that nobody will see');

    browser.later = 16000;
    for (const categoryId of [1, 2, 3]) {
        const { isAsked, shows } = await openIn(menu, categoryId, forGuests('id-of-guests'));
        assert.deepEqual([isAsked, shows], [false, 'links'], `panel ${categoryId}`);
    }
    browser.later = 0;
    assert.equal((await openOn(GUEST, forGuests('id-of-guests'))).shows, 'panel', 'control: the next page asks');
});

test('a panel that is taken away hands the keyboard focus in it to the button of its item', async () => {
    browser.storage = tabStorage();
    const menu = menuOf(TRADE);
    let focused = 0;
    const button = {
        focus: () => {
            focused += 1;
        }
    };
    const entry = { querySelector: (selector) => (selector === 'button.level-0' ? button : null) };
    const content = { closest: (selector) => (selector === 'li.level-0' ? entry : null) };
    browser.focused = { closest: (selector) => (selector === '.megamenu-panel-loaded' ? content : null) };

    await openIn(menu, 1, forTrade('id-1'));
    assert.equal(focused, 0, 'control: an answer for the group of the page moves nothing');
    await openIn(menu, 2, forGuests('id-of-guests'));
    assert.equal(focused, 1, 'the focus is lost with the panel, and Escape does not reach its button');
});

test('a panel that comes after an answer for another group is not shown', async () => {
    browser.storage = tabStorage();
    const menu = menuOf(TRADE);
    const answers = [];
    browser.fetch = (url, { signal }) =>
        new Promise((resolve) => {
            answers.push({ resolve, signal });
        });
    const items = [1, 2].map((categoryId) => item(menu, categoryId).it);
    items.forEach((it) => it.toggle());
    answers[1].resolve(answerWith(forGuests('id-of-guests')));
    await settled();
    answers[0].resolve(answerWith(forTrade('id-1')));
    await settled();
    assert.deepEqual(items.map(shownIn), ['links', 'links']);
    assert.equal(answers[0].signal.aborted, true);
});

test('a page without a version sends what it always sent, and leaves the storage of the browser alone', async () => {
    browser.storage = tabStorage();
    browser.storageAsked = 0;
    for (const answer of [{ 'X-Magento-Cache-Id': 'id-1' }, forTrade('id-1')]) {
        const { headers, shows } = await openOn({}, answer);
        assert.deepEqual(headers, [['Store', 'en']]);
        assert.equal(shows, 'panel');
    }
    assert.equal(browser.storageAsked, 0);
    const listeners = html.match(/<\?php if \(\$pageVersion !== null\): \?>([\s\S]*?)<\?php endif; \?>/)[1];
    assert.equal(listeners.match(/@[\w.]+="onLeave"/g).length, 3);
    assert.equal(html.match(/="onLeave"/g).length, 3, 'a page without a version listens too');
    await openOn(TRADE, forTrade('id-1'));
    assert.ok(browser.storageAsked > 0, 'control: the storage is not counted');
});

test('a browser that keeps nothing shows the panels all the same', async () => {
    const refuse = () => {
        throw new Error('not allowed');
    };
    const full = { ...tabStorage(), setItem: refuse };
    const blocked = { getItem: refuse, setItem: refuse, removeItem: refuse };
    const damaged = tabStorage();
    damaged.getItem = () => 'not what we wrote';
    const foreign = tabStorage();
    foreign.getItem = () => JSON.stringify({ version: TRADE.pageVersion, id: 'no\nheader' });
    for (const [name, storage] of Object.entries({ missing: undefined, full, blocked, damaged, foreign })) {
        browser.storage = storage;
        for (const round of [1, 2]) {
            const { id, shows } = await openOn(TRADE, forTrade('id-1'));
            assert.equal(id, undefined, `${name}, ${round}`);
            assert.equal(shows, 'panel', `${name}, ${round}`);
        }
    }
    browser.storage = undefined;
});

test('without a GraphQL address the plain links show at once and nothing is asked for', () => {
    let asks = 0;
    browser.fetch = async () => {
        asks += 1;
        throw new TypeError('nobody there');
    };
    const open = (graphqlUrl) => {
        const { it } = item(started(graphqlUrl), 7);
        it.toggle();
        return [asks, it.panelFailed(), it.showSkeleton()];
    };
    assert.deepEqual(open(undefined), [0, true, false]);
    assert.deepEqual(open('/graphql/'), [1, false, true], 'control: with an address the menu asks');
});

test('the plain links of an open panel stay when the pointer comes back to it', () => {
    const r = root();
    const { it } = item(r, 7);
    it.toggle();
    r.panelErrors[7] = true;
    hover(it);
    assert.deepEqual(r.fetched, [7], 'asked again under the pointer');
    it.toggle();
    hover(it);
    assert.deepEqual(r.fetched, [7, 7], 'control: the next opening asks');
});

test('the loading text is there while a panel is on its way, and gone with its answer or without one', async () => {
    const r = started('/graphql/');
    assert.equal(r.loadingMessage(), '');
    for (const answer of [
        answered({ columns: [], featured: null }),
        async () => {
            throw new TypeError('offline');
        }
    ]) {
        browser.fetch = answer;
        const request = r.fetchPanel(7);
        assert.equal(r.loadingMessage(), 'Loading');
        await request;
        assert.equal(r.loadingMessage(), '');
    }
});

test('Featured type Image without a picture leaves no column', async () => {
    const r = started('/graphql/');
    const answer = (url) => async () => ({
        json: async () => ({
            data: {
                megaMenuPanel: {
                    columns: [{ items: [] }],
                    featured: { type: 'image', image_url: url, image_link: '/gear.html' }
                }
            }
        })
    });
    browser.fetch = answer(null);
    await r.fetchPanel(7);
    assert.equal(r.panelCache[7].featured, null);
    assert.equal(r.megaMenuPanelGridStyle(r.panelCache[7]), 'grid-template-columns: minmax(10rem, 16rem)');
    browser.fetch = answer('/media/a.png');
    await r.fetchPanel(8);
    assert.equal(r.panelCache[8].featured.image_url, '/media/a.png');
});

/** Whether a link is marked while the page at this address is open. */
function isMarked(url, address) {
    const { href } = browser.location;
    browser.location.href = `https://shop.example${address}`;
    try {
        return started('/graphql/').isCurrentUrl(url);
    } finally {
        browser.location.href = href;
    }
}

test('a link with a query or an anchor of its own is the open page only when the whole address is', () => {
    for (const link of ['/en/gear.html?color=red', '/en/gear.html#top', '/en/gear.html?color=red#top']) {
        assert.equal(isMarked(link, link), true, link);
        assert.equal(isMarked(`https://shop.example${link}`, link), true, link);
        for (const page of [
            '/en/gear.html',
            '/en/gear.html?p=2',
            '/en/gear.html?color=blue',
            '/en/men.html?color=red'
        ]) {
            assert.equal(isMarked(link, page), false, `${link} on ${page}`);
        }
        assert.equal(isMarked('/en/gear.html', link), true, `the plain link on ${link}`);
    }
    assert.equal(isMarked('/en/gear.html/?color=red', '/en/gear.html?color=red'), true, 'a trailing slash');
});

test('links to the open page are marked, whatever the page has for a query or a trailing slash', () => {
    const r = started('/graphql/');
    for (const url of ['https://shop.example/en/gear.html', '/en/gear.html/', '/en/gear.html?p=2']) {
        assert.equal(r.isCurrentUrl(url), true, url);
    }
    for (const url of [
        '#',
        '',
        '/en/gear',
        '/gear.html',
        'https://other.example/en/gear.html',
        '/en/gear.html?a=1#top'
    ]) {
        assert.equal(r.isCurrentUrl(url), false, url);
    }

    const button = {};
    const link = (href, seeAll) => ({
        getAttribute: () => href,
        setAttribute(name, value) {
            this[name] = value;
        },
        classList: { contains: () => seeAll },
        closest: () => ({
            querySelector: () => ({
                setAttribute: (name, value) => {
                    button[name] = value;
                }
            })
        })
    });
    const links = [link('/en/men.html', true), link('/en/gear.html', false)];
    started('/graphql/', links);
    assert.equal(links[0]['aria-current'], undefined);
    assert.equal(links[1]['aria-current'], 'page');
    assert.deepEqual(button, {});
    started('/graphql/', [link('/en/gear.html', true)]);
    assert.deepEqual(button, { 'aria-current': 'page' });
});

test('a plain link that stands in for the panel is marked like the other links', () => {
    const { it } = item(started('/graphql/'), 7);
    const current = (href) => {
        it.$el = { getAttribute: (name) => (name === 'href' ? href : null) };
        return it.linkCurrent();
    };
    assert.equal(current('https://shop.example/en/gear.html'), 'page');
    assert.equal(current('/en/men.html'), null);
    assert.equal(current('/en/gear.html?color=red'), null);
    const fallback = html.split('<template x-if="panelFailed">')[1].split('</template>')[0];
    const links = fallback.match(/<a\s[\s\S]*?class="[^"]*"/g);
    assert.equal(links.length, 1, 'control: the one link of the loop');
    assert.match(links[0], /\s:aria-current="linkCurrent"\s/);
    assert.match(links[0], /aria-\[current=page\]:font-medium/, 'nobody sees the mark');
});

function panelFor(data) {
    const r = root();
    r.panelCache[9] = data;
    r.panelCacheTimes[9] = Date.now();
    const { it } = item(r, 9);
    const p = Object.assign(Object.create(it), components.megaMenuDesktopPanel());
    p.init();
    return p;
}

test("the panel component takes its item's cached panel", () => {
    const data = { columns: [{ items: [] }], featured: null };
    assert.equal(panelFor(data).panel, data);
});

// An element with what the menu asks of one that it cleans. Its children are given with the selectors that find them.
function element(attributes, found = {}) {
    const values = new Map(Object.entries(attributes));
    return {
        isRemoved: false,
        get attributes() {
            return [...values].map(([name, value]) => ({ name, value }));
        },
        getAttributeNames: () => [...values.keys()],
        getAttribute: (name) => values.get(name) ?? null,
        setAttribute: (name, value) => values.set(name, value),
        removeAttribute: (name) => values.delete(name),
        remove() {
            this.isRemoved = true;
        },
        matches: () => false,
        querySelectorAll: (selector) => found[selector] ?? [],
        querySelector: (selector) => found[selector]?.[0] ?? null,
        written: () => Object.fromEntries(values)
    };
}

/**
 * A form with a field for each of these names, or for all that an element has. For such a name a browser gives the
 * field, and not what the form itself has.
 */
function formWith(names, attributes, found = {}) {
    const real = { ...element(attributes, found), matches: (selector) => selector === 'form' };
    const fields = (names ?? [...Object.keys(real), 'dataset', 'classList']).filter((name) => name !== 'written');
    const form = { ...real, ...Object.fromEntries(fields.map((name) => [name, { name }])) };
    unhidden.set(form, real);
    return form;
}

test('a product slider stands in rows, with ids of its panel', () => {
    const next = element({ 'data-next': '' });
    const skip = element({ href: '#lamps-slider-end', class: 'sr-only' });
    const track = element({ 'data-track': '', tabindex: '0', 'aria-live': 'polite' });
    const card = element({ id: 'lamps-7', role: 'tabpanel' });
    const link = element({ href: 'https://shop.example/lamp.html#more', title: ':a @b' });
    const end = element({ id: 'lamps-slider-end' });
    // What names something outside the slider: that keeps its id, so its name stays too.
    const guide = element({ href: '#size-guide' });
    const named = element({ 'aria-labelledby': 'lamps  title', '@click': 'go', ':class': 'c' });
    const slider = element(
        { id: 'lamps', 'data-slider-type': 'generic', 'x-data': '', 'x-snap-slider.group-pager': '' },
        {
            '[data-prev], [data-next], [data-pager], [data-init-pager]': [next],
            '*': [skip, track, card, link, guide, named, end],
            '[data-track], [data-track] > [role="tabpanel"]': [track, card]
        }
    );

    root().showSliderInRows(slider, 42);

    assert.equal(next.isRemoved, true);
    assert.deepEqual(slider.written(), {
        id: 'lamps-panel-42',
        'data-slider-type': 'generic',
        'data-product-rows': ''
    });
    assert.deepEqual(skip.written(), { href: '#lamps-slider-end-panel-42', class: 'sr-only' });
    assert.deepEqual(track.written(), { 'data-track': '' });
    assert.deepEqual(card.written(), { id: 'lamps-7-panel-42' });
    assert.deepEqual(link.written(), { href: 'https://shop.example/lamp.html#more', title: ':a @b' });
    assert.deepEqual(named.written(), { 'aria-labelledby': 'lamps-panel-42 title' });
    assert.deepEqual(guide.written(), { href: '#size-guide' });
    assert.deepEqual(end.written(), { id: 'lamps-slider-end-panel-42' });
});

test('only a slider with products stands in rows; one with banners keeps its arrows and its track', () => {
    const next = element({ 'data-next': '' });
    const track = element({ 'data-track': '', tabindex: '0' });
    const inside = {
        '[data-prev], [data-next], [data-pager], [data-init-pager]': [next],
        '*': [next, track],
        '[data-track], [data-track] > [role="tabpanel"]': [track]
    };
    const attributes = { id: 'lamps', 'data-slider-type': 'generic', 'x-snap-slider.auto-pager': '' };
    const cleaned = (slider) => {
        const body = element({}, { '*': [slider, next, track], '[data-slider-type]': [slider] });
        body.innerHTML = 'cleaned';
        browser.parsed = body;
        assert.equal(root().sanitizeCmsHtml('<section></section>', 9), 'cleaned');
        return slider.written();
    };

    assert.deepEqual(cleaned(element(attributes, inside)), {
        id: 'lamps',
        'data-slider-type': 'generic',
        'data-auto-pager': '',
        'data-megamenu-turns': ''
    });
    assert.equal(next.isRemoved, false);
    assert.deepEqual(track.written(), { 'data-track': '', tabindex: '0' });

    const products = element(attributes, { ...inside, '.product-item': [element({ class: 'product-item' })] });
    assert.deepEqual(cleaned(products), {
        id: 'lamps-panel-9',
        'data-slider-type': 'generic',
        'data-auto-pager': '',
        'data-product-rows': ''
    });
    assert.equal(next.isRemoved, true);
    assert.deepEqual(track.written(), { 'data-track': '' });
});

test('@M2MAP-1350 no attribute that Alpine reads is left in a CMS block', () => {
    const read = {
        'x-init': 'go()',
        'x-data': '{ open: false }',
        'x-on:click': 'go()',
        '@click.prevent': 'go()',
        'x-bind:title': 'name',
        ':title': 'name',
        'x-html': 'text',
        'x-effect': 'go()',
        'x-cloak': ''
    };
    const others = {
        title: ':a @b x-c',
        class: 'x-init',
        'data-x-init': 'go()',
        'aria-label': '@click',
        xml: 'x-data'
    };
    const box = element({ ...read, ...others });
    // A slider without a product, which the menu does not put into rows.
    const slider = element({ ...read, ...others, 'data-slider-type': 'generic' });
    browser.parsed = element({}, { '*': [box, slider], '[data-slider-type]': [slider] });
    root().sanitizeCmsHtml('<p></p>', 9);
    assert.deepEqual(box.written(), others);
    assert.deepEqual(slider.written(), { ...others, 'data-slider-type': 'generic' });
});

test('@M2MAP-1350 no attribute that Magewire reads is left in a CMS block', () => {
    const others = { wire: 'go', 'data-wire:click': 'go', title: 'wire:click' };
    const box = element({ 'wire:click': 'go', 'wire:model.live': 'name', 'wire:init': 'go', ...others });
    browser.parsed = element({}, { '*': [box] });
    root().sanitizeCmsHtml('<p></p>', 9);
    assert.deepEqual(box.written(), others);
});

test("@M2MAP-1350 a slider of Hyvä keeps its options under the names that Hyvä's class reads", () => {
    const options = {
        'x-snap-slider': [],
        'x-snap-slider.auto-pager.group-pager': ['data-auto-pager', 'data-group-pager'],
        'x-snap-slider.loop.force-pager.other': ['data-loop', 'data-force-pager']
    };
    for (const [name, expected] of Object.entries(options)) {
        const slider = element({ 'x-data': '', [name]: '', 'x-defer': 'intersect' });
        browser.parsed = element({}, { '*': [slider] });
        root().sanitizeCmsHtml('<section></section>', 9);
        assert.deepEqual(Object.keys(slider.written()).sort(), [...expected, 'data-megamenu-turns'].sort(), name);
    }
    const others = [element({ 'data-megamenu-turns': '' }), element({ 'x-snap-sliders': '' })];
    browser.parsed = element({}, { '*': others });
    root().sanitizeCmsHtml('<section></section>', 9);
    assert.deepEqual(
        others.map((other) => other.written()),
        [{}, {}],
        'a mark that an editor typed is taken for our own'
    );
});

test('@M2MAP-1350 what Alpine would hide at first is in the block, without its attributes', () => {
    const hidden = element({ 'x-cloak': '', 'x-show': 'open', class: 'later' });
    browser.parsed = element({}, { '[x-cloak][x-show]': [hidden], '*': [hidden] });
    root().sanitizeCmsHtml('<p></p>', 9);
    assert.equal(hidden.isRemoved, false);
    assert.deepEqual(hidden.written(), { class: 'later', 'data-megamenu-toggled': '' });
});

test('@M2MAP-1350 what Alpine would show and hide has a mark of the menu, and nothing else has it', () => {
    const marked = (attributes) => {
        const box = element(attributes);
        browser.parsed = element({}, { '*': [box] });
        root().sanitizeCmsHtml('<p></p>', 9);
        assert.equal(box.isRemoved, false, JSON.stringify(attributes));
        return 'data-megamenu-toggled' in box.written();
    };
    for (const name of ['x-show', 'x-show.important', 'x-show.transition.opacity']) {
        assert.equal(marked({ [name]: 'open', class: 'fixed' }), true, name);
    }
    for (const name of ['x-shown', 'x-cloak', 'data-x-show', 'data-megamenu-toggled']) {
        assert.equal(marked({ [name]: '', class: 'fixed' }), false, name);
    }
    const form = formWith(null, { 'x-show': 'open' });
    browser.parsed = element({}, { '*': [form] });
    root().sanitizeCmsHtml('<form></form>', 9);
    assert.deepEqual(unhidden.get(form).written(), { 'data-megamenu-toggled': '' }, 'a form with fields');
});

test('@M2MAP-1350 a window over the page goes before the rest of its block is set up', () => {
    const cms = withCmsBlock();
    const shown = { absolute: element({}), static: element({}), '': element({}) };
    const windows = [element({}), formWith(null, {})];
    browser.positions = new Map([
        ...windows.map((each) => [each, 'fixed']),
        ...Object.entries(shown).map(([position, each]) => [each, position])
    ]);
    const isGone = (each) => (unhidden.get(each) ?? each).isRemoved;
    const asked = [];
    cms.equalizeButtons = () => assert.deepEqual(windows.map(isGone), [true, true], 'the buttons came first');
    const found = {
        '[data-megamenu-toggled], [data-megamenu-toggled] *': [...Object.values(shown), ...windows],
        '[data-content-type=buttons][data-same-width=true]': ['buttons']
    };
    cms.setUpPageBuilder({
        querySelectorAll: (selector) => {
            asked.push(selector);
            return found[selector] ?? [];
        },
        dispatchEvent: () => {}
    });
    assert.equal(asked[0], '[data-megamenu-toggled], [data-megamenu-toggled] *');
    assert.deepEqual(windows.map(isGone), [true, true]);
    assert.deepEqual(Object.values(shown).map(isGone), [false, false, false]);
});

test('@M2MAP-1350 a field of a form hides nothing of the form from the cleaning', () => {
    const typed = {
        'x-init': 'go()',
        onclick: 'go()',
        action: 'javascript:go()',
        'data-megamenu-turns': '',
        'data-megamenu-player': 'https://example.org',
        class: 'mine'
    };
    for (const names of [[], ['attributes'], null]) {
        const form = formWith(names, typed);
        browser.parsed = element({}, { '*': [form], '[data-megamenu-player]': [form] });
        root().sanitizeCmsHtml('<form></form>', 9);
        assert.deepEqual(form.written(), { class: 'mine' }, `with the fields ${names}`);
    }
});

test('@M2MAP-1350 a slider of products that is a form, or has one in it, stands in rows all the same', () => {
    const inside = formWith(null, { id: 'buy', '@submit': 'go()' });
    const found = { '.product-item': [inside], '*': [inside] };
    const slider = formWith(null, { id: 'lamps', 'data-slider-type': 'generic', 'x-snap-slider': '' }, found);
    browser.parsed = element({}, { '*': [slider, inside], '[data-slider-type]': [slider] });
    root().sanitizeCmsHtml('<form></form>', 9);
    assert.deepEqual(slider.written(), { id: 'lamps-panel-9', 'data-slider-type': 'generic', 'data-product-rows': '' });
    assert.deepEqual(inside.written(), { id: 'buy-panel-9' });
});

test('@M2MAP-1350 the whole block is cleaned and shown when a picture in it is called "body"', () => {
    browser.calledBody = element({});
    browser.parsed = Object.assign(element({}), { innerHTML: 'the block' });
    assert.equal(root().sanitizeCmsHtml('<img name="body">', 9), 'the block');
});

test("of the styles of a CMS block only those that the server has named as Page Builder's stay", () => {
    const style = (attributes, textContent) => ({
        ...element(attributes),
        textContent,
        hasAttribute: (name) => name in attributes,
        isRemoved: false,
        remove() {
            this.isRemoved = true;
        }
    });
    const rule = '#html-body [data-pb-style=A1]{color:red}';
    const named = { 'data-megamenu-styles': '' };
    const styles = [style(named, rule), style({}, rule), style(named, rule + '<b>')];
    browser.parsed = element({}, { style: styles, '*': styles });
    root().sanitizeCmsHtml('<style></style>', 9);
    assert.equal(browser.given, '<body><style></style>', 'what comes before the first element goes to the head');
    assert.deepEqual(
        styles.map(({ isRemoved }) => isRemoved),
        [false, true, true]
    );
});

test('the classes for rows are for a slider with products only', () => {
    const classes = html.match(/\S*\[data-track\]\]:\S+/g) ?? [];
    assert.equal(classes.length, 6, 'control: the classes were not found');
    for (const name of classes) {
        assert.ok(name.startsWith('[&_[data-product-rows]_[data-track]]:'), name);
    }
});

test('a CMS block is cleaned for its own panel', () => {
    const cms = panelFor({ columns: [], featured: { type: 'cms_block', cms_block_content: '<p>Hi</p>' } });
    const asked = [];
    cms.sanitizeCmsHtml = (...given) => {
        asked.push(given);
        return 'clean';
    };
    assert.equal(cms.cmsBlockHtml(), 'clean');
    assert.deepEqual(asked, [['<p>Hi</p>', 9]]);
});

/** The panel component of a category with a CMS block. */
const withCmsBlock = () => panelFor({ columns: [], featured: { type: 'cms_block', cms_block_content: '' } });

test('a CMS block is set up once, when it is seen for the first time', () => {
    const cms = withCmsBlock();
    const done = [];
    cms.setUpPageBuilder = (block) => done.push(block);
    const block = { offsetWidth: 0 };
    cms.$el = block;
    cms.setUpCmsBlock();
    const [[watched, sized]] = browser.observed;
    assert.equal(watched, block);

    sized();
    assert.deepEqual(done, [], 'set up in a closed panel');
    assert.equal(browser.observed.length, 1);
    block.offsetWidth = 600;
    sized();
    assert.deepEqual(done, [block]);
    assert.deepEqual(browser.observed, [], 'it is still watched');
});

test('the sliders, buttons and videos of a block are set up, then the panel is placed again', () => {
    const cms = withCmsBlock();
    const done = [];
    cms.equalizeButtons = (buttons) => done.push(buttons);
    cms.setUpSlider = (slider, id) => done.push([slider, id]);
    cms.startSlider = (slider, id) => done.push([slider, id]);
    cms.setUpFilms = () => done.push('films');
    cms.setUpPlayers = () => done.push('players');
    cms.setUpMaps = () => done.push('maps');
    cms.setUpVideos = () => done.push('videos');
    cms.setUpHover = (place) => done.push(place);
    cms.showPicture = (place) => done.push(place);
    const found = {
        '[data-background-images]': ['a picture'],
        '[data-content-type=banner], [data-content-type=slide]': ['a banner', 'a slide'],
        '[data-content-type=buttons][data-same-width=true]': ['buttons'],
        '[data-content-type=slider]': ['first', 'second'],
        '[data-megamenu-turns]': ['brands']
    };
    cms.setUpPageBuilder({
        querySelectorAll: (selector) => found[selector] ?? [],
        dispatchEvent: ({ type, bubbles }) => done.push([type, bubbles])
    });
    assert.deepEqual(done, [
        'buttons',
        ['first', 'megamenu-slider-9-1'],
        ['second', 'megamenu-slider-9-2'],
        ['brands', 'megamenu-snap-9-1'],
        'a banner',
        'a slide',
        'a picture',
        'films',
        'players',
        'maps',
        'videos',
        ['megamenu-content-changed', true]
    ]);
});

test('@M2MAP-1350 a part of a block that cannot be set up costs none of the others', (t) => {
    const told = t.mock.method(console, 'error', () => {});
    const cms = withCmsBlock();
    const done = [];
    const unless = (broken) => (given) => {
        if (given === broken) {
            throw new Error('a class with a space in it');
        }
        done.push(given);
    };
    cms.equalizeButtons = unless('broken buttons');
    cms.setUpSlider = unless('broken slider');
    cms.startSlider = unless('broken brands');
    cms.setUpHover = unless('broken banner');
    cms.showPicture = unless('broken picture');
    cms.setUpFilms = () => unless('films')('films');
    cms.setUpPlayers = () => done.push('players');
    cms.setUpMaps = () => done.push('maps');
    cms.setUpVideos = () => done.push('videos');
    const found = {
        '[data-background-images]': ['broken picture', 'picture'],
        '[data-content-type=banner], [data-content-type=slide]': ['broken banner', 'banner'],
        '[data-content-type=buttons][data-same-width=true]': ['broken buttons', 'buttons'],
        '[data-content-type=slider]': ['broken slider', 'slider'],
        '[data-megamenu-turns]': ['broken brands', 'brands']
    };
    cms.setUpPageBuilder({
        querySelectorAll: (selector) => found[selector] ?? [],
        dispatchEvent: ({ type }) => done.push(type)
    });
    assert.deepEqual(done, [
        'buttons',
        'slider',
        'brands',
        'banner',
        'picture',
        'players',
        'maps',
        'videos',
        'megamenu-content-changed'
    ]);
    assert.equal(told.mock.callCount(), 6, 'nobody is told what went wrong');
});

test('@M2MAP-1350 the parts of a slider are those of the menu, not an element of a block with their name', () => {
    sliderWith({ showArrows: 'true', showDots: 'true' });
    assert.equal(browser.askedFor, 'template[data-megamenu-slider-parts]');
});
/** The background picture that an element gets for this content of Page Builder's attribute. */
function pictureFor(content) {
    const place = { dataset: { backgroundImages: content }, style: {} };
    withCmsBlock().showPicture(place);
    return place.style.backgroundImage;
}

/** The same for these pictures, as Page Builder stores them: with a backslash before each quote and backslash. */
const pictureOf = (images) => pictureFor(JSON.stringify(images).replace(/[\\"']/g, '\\$&'));

test('an element has the background picture for the desktop that Page Builder stored', () => {
    const [desktop, phone] = ['https://shop.example/media/tent one.png', 'https://shop.example/media/small.png'];
    assert.equal(pictureOf({ desktop_image: desktop, mobile_image: phone }), `url("${desktop}")`);
    assert.equal(pictureOf({ desktop_image: '/media/tent.png' }), 'url("/media/tent.png")');
    assert.equal(pictureOf({ desktop_image: 'https://cdn.example/a.png' }), 'url("https://cdn.example/a.png")');
    assert.equal(pictureOf({ mobile_image: phone }), undefined, 'the picture of the phone shows on the desktop');
    assert.equal(pictureOf({}), undefined);
});

test('the address of a background picture cannot end the value, and one that is refused shows nothing', () => {
    assert.equal(pictureOf({ desktop_image: '/a.png?b");c:d;"\'(' }), 'url("/a.png?b%22);c:d;%22\'(")');
    const refused = ['javascript:alert(1)', '//cdn.example/a.png', 'a.png', '/a\\b.png', '/a\nb.png', '', 7, null];
    for (const address of refused) {
        assert.equal(pictureOf({ desktop_image: address }), undefined, String(address));
    }
});

test('an attribute for background pictures that cannot be read leaves the element as it is', () => {
    for (const content of ['', '{', 'null', '7', '[]', '{\\"desktop_image\\":\\"/a.png']) {
        assert.equal(pictureFor(content), undefined, content);
    }
});

/** A banner or a slide with these settings, a link, a button and an overlay, after the menu has set it up. */
function tipWith(dataset) {
    const button = Object.assign(part('button'), { style: {} });
    const overlay = Object.assign(part('overlay'), { style: {}, dataset: { overlayColor: '#fde68a' } });
    const tip = Object.assign(part('banner'), { dataset, hasFocusRing: false });
    tip.querySelector = (selector) => {
        if (selector === ':focus-visible') {
            return tip.hasFocusRing ? button : null;
        }
        return selector === '.pagebuilder-overlay' ? overlay : button;
    };
    withCmsBlock().setUpHover(tip);
    return { tip, button, overlay, look: () => [button.style.opacity, overlay.style.backgroundColor] };
}

test('a button and an overlay "On Hover" show while the pointer or the keyboard focus is there', () => {
    const { tip, button, look } = tipWith({ showButton: 'hover', showOverlay: 'hover' });
    const [hidden, shown] = [
        ['0', 'transparent'],
        ['1', '#fde68a']
    ];
    assert.deepEqual(look(), hidden);
    assert.equal(button.style.visibility, 'visible', 'the keyboard cannot reach the button');
    tip.listeners.mouseenter();
    assert.deepEqual(look(), shown);
    tip.listeners.mouseleave();
    assert.deepEqual(look(), hidden);

    tip.hasFocusRing = true;
    tip.listeners.focusin();
    assert.deepEqual(look(), shown);
    tip.listeners.mouseenter();
    tip.listeners.mouseleave();
    assert.deepEqual(look(), shown, 'the pointer hides what the keyboard shows');
    tip.listeners.focusout();
    assert.deepEqual(look(), hidden);
    tip.hasFocusRing = false;
    tip.listeners.focusin();
    assert.deepEqual(look(), hidden, 'a click with the mouse keeps the button there');
});

test('without a pointer that can rest, the button and the overlay "On Hover" show at once', () => {
    browser.canHover = false;
    const { tip, look } = tipWith({ showButton: 'hover', showOverlay: 'hover' });
    assert.deepEqual(look(), ['1', '#fde68a']);
    assert.deepEqual(tip.listeners, {});
});

test('a button or an overlay with another setting stays as Page Builder stored it', () => {
    assert.deepEqual(tipWith({ showButton: 'always', showOverlay: 'never' }).look(), [undefined, undefined]);
    assert.deepEqual(tipWith({ showButton: 'hover', showOverlay: 'always' }).look(), ['0', undefined]);
    assert.deepEqual(tipWith({ showButton: 'never', showOverlay: 'hover' }).look(), [undefined, 'transparent']);
});

test('buttons of the same size get the width of the widest', () => {
    const links = [80, 190, 120].map((offsetWidth) => ({ offsetWidth, style: {} }));
    withCmsBlock().equalizeButtons({ querySelectorAll: () => links });
    assert.deepEqual(
        links.map(({ style }) => style.minWidth),
        ['190px', '190px', '190px']
    );
});

/** A slider with two slides, as Page Builder stores it, after the menu has set it up. */
function sliderWith(dataset, id = '') {
    const slides = [part('slide'), part('slide')];
    const slider = Object.assign(part('slider', {}, slides), { id, dataset });
    // As in a browser, a slide leaves the slider for the track.
    slider.append = function (...added) {
        const moved = added.flatMap(({ children }) => children);
        this.children = [...this.children.filter((child) => !moved.includes(child)), ...added];
    };
    slider.querySelector = (selector) => {
        assert.equal(selector, '[data-init-pager]');
        return slider.children.flatMap(({ children }) => children).find(({ name }) => name === 'dots') ?? null;
    };
    const cms = withCmsBlock();
    cms.setUpSlider(slider, 'megamenu-slider-9-1');
    const [skip, track, end, arrows] = slider.children;
    return { cms, slider, slides, skip, track, end, arrows };
}

test('a slider gets its track, a link to pass it over, and the arrows and dots of the theme', () => {
    const { slider, slides, skip, track, end, arrows } = sliderWith({ showArrows: 'true', showDots: 'true' });
    assert.deepEqual(
        slider.children.map(({ name }) => name),
        ['skip', 'div', 'span', 'arrows', 'dot', 'dot']
    );
    assert.deepEqual(track.children, slides);
    assert.equal(track.className, 'snap-track');
    assert.equal(track.dataset.track, '');
    assert.equal(slider.id, 'megamenu-slider-9-1');
    assert.equal(end.id, 'megamenu-slider-9-1-end');
    assert.deepEqual(arrows.children[0].written, { 'data-pager': '' });
    assert.equal(browser.sliders.length, 1);
    assert.equal(browser.sliders[0][0], slider);
    assert.deepEqual({ ...browser.sliders[0][1] }, { autoPager: true, groupPager: true });

    let isStopped = false;
    assert.equal(skip.written.href, '#megamenu-slider-9-1-end');
    skip.listeners.click({
        preventDefault: () => {
            isStopped = true;
        }
    });
    assert.equal(isStopped, true, 'the link changes the address of the page');
    assert.equal(browser.focused, end);
});

test('a slider without arrows or dots gets none, and one with an id keeps it', () => {
    const { slider, end } = sliderWith({ showArrows: 'false', showDots: 'true' }, 'autumn');
    assert.equal(
        slider.children.some(({ name }) => name === 'arrows'),
        false
    );
    assert.equal(slider.id, 'autumn');
    assert.equal(end.id, 'autumn-end');
    assert.equal(browser.sliders[0][1].autoPager, true);

    const plain = sliderWith({ showArrows: 'true', showDots: 'false' });
    assert.deepEqual(plain.arrows.children[0].written, { 'data-init-pager': '' });
    assert.equal(browser.sliders[1][1].autoPager, false);
});

/** A slider of Hyvä itself, with its own track and arrows, after the menu has started it. */
function startedSlider(id, track) {
    const arrow = part('arrow');
    const typed = { 'data-group-pager': '', 'data-loop': '' };
    const slider = Object.assign(part('section', typed, [arrow, ...(track ? [track] : [])]), { id });
    slider.querySelector = (selector) => {
        assert.equal(selector, '[data-track]');
        return track;
    };
    const cms = withCmsBlock();
    cms.startSlider(slider, 'megamenu-snap-9-1');
    return { cms, slider, arrow };
}

test("@M2MAP-1350 the menu starts a slider of Hyvä with Hyvä's class, and adds nothing to it", () => {
    const track = part('track');
    const { slider, arrow } = startedSlider('brands', track);
    assert.equal(browser.sliders.length, 1);
    const [given, options, ...more] = browser.sliders[0];
    assert.equal(given, slider);
    assert.deepEqual({ ...options }, { autoPager: false, groupPager: true, loop: true, forcePager: false });
    assert.deepEqual(more, []);
    assert.equal(slider.id, 'brands');
    assert.deepEqual(slider.children, [arrow, track]);
    browser.focused = arrow;
    slider.listeners.focusin({ target: arrow });
    arrow.disabled = true;
    slider.listeners.slideChange();
    assert.equal(browser.focused, track, 'an arrow that goes out loses the keyboard focus');

    assert.equal(startedSlider('', part('track')).slider.id, 'megamenu-snap-9-1');
});

test("@M2MAP-1350 a slider of Hyvä stays as it is without Hyvä's class, or without a track", () => {
    startedSlider('brands', null);
    assert.deepEqual(browser.sliders, []);
    browser.hasSliders = false;
    const { slider } = startedSlider('', part('track'));
    assert.equal(slider.id, '');
    assert.deepEqual(slider.listeners, {});
});

test("@M2MAP-1350 Hyvä's class ends a slider when the content of its panel goes", () => {
    for (const begin of [
        () => sliderWith({ showArrows: 'true', showDots: 'true' }),
        () => startedSlider('brands', part('track'))
    ]) {
        browser.ended = [];
        const { cms, slider } = begin();
        assert.deepEqual(browser.ended, [], 'control: the slider still works');
        cms.destroy();
        cms.destroy();
        assert.equal(browser.ended.length, 1);
        assert.equal(browser.ended[0], slider);
    }
    browser.canEnd = false;
    startedSlider('brands', part('track')).cms.destroy();
});

test('@M2MAP-1350 a part of a block that cannot be ended costs none of the others', (t) => {
    const told = t.mock.method(console, 'error', () => {});
    const cms = withCmsBlock();
    const done = [];
    cms.endings.push(
        () => {
            throw new Error('a class of a theme');
        },
        () => done.push('films')
    );
    cms.destroy();
    assert.deepEqual(done, ['films']);
    assert.equal(told.mock.callCount(), 1, 'nobody is told what went wrong');
});

test('all arrows of a theme come into the slider, also side by side', () => {
    browser.arrows = 2;
    const { slider } = sliderWith({ showArrows: 'true', showDots: 'false' });
    assert.deepEqual(
        slider.children.map(({ name }) => name),
        ['skip', 'div', 'span', 'arrows', 'more']
    );
});

test('an arrow that goes out at the last slide hands the keyboard focus to the slides', () => {
    const { slider, track, arrows } = sliderWith({ showArrows: 'true', showDots: 'false' });
    browser.focused = arrows;
    slider.listeners.focusin?.({ target: arrows });
    slider.listeners.slideChange();
    assert.equal(browser.focused, arrows, 'an arrow that works has lost the focus');
    arrows.disabled = true;
    slider.listeners.slideChange();
    assert.equal(browser.focused, track);

    const elsewhere = Object.assign(part('button'), { disabled: true });
    slider.listeners.focusin?.({ target: track });
    slider.listeners.focusout?.({ target: track });
    browser.focused = elsewhere;
    slider.listeners.slideChange();
    assert.equal(browser.focused, elsewhere, 'the slider takes a focus that it did not have');
});

test('a slide that leaves with the keyboard focus on its link hands it to the slides', () => {
    const { slider, slides, track } = sliderWith({ showArrows: 'true', showDots: 'false' });
    let isInert = false;
    const link = part('a');
    link.closest = (selector) => (selector === '[inert]' && isInert ? slides[0] : null);
    slides[0].append(link);
    const focusLink = () => {
        isInert = false;
        browser.focused = link;
        slider.listeners.focusin?.({ target: link });
    };

    focusLink();
    slider.listeners.slideChange();
    assert.equal(browser.focused, link, 'a link in view has lost the focus');
    isInert = true;
    slider.listeners.slideChange();
    assert.equal(browser.focused, track, 'the link still has the focus');

    // A browser can have taken the focus off the link before the slider tells of its new slide.
    focusLink();
    isInert = true;
    browser.focused = body;
    slider.listeners.focusout?.({ target: link });
    slider.listeners.slideChange();
    assert.equal(browser.focused, track, 'nothing has the focus');

    // The shopper has left the slider: it takes nothing.
    focusLink();
    browser.focused = body;
    slider.listeners.focusout?.({ target: link });
    isInert = true;
    slider.listeners.slideChange();
    assert.equal(browser.focused, body, 'the slider takes a focus that it did not have');
});

test("Hyvä's class gets the focus for a dot only from inside the slider, and has a pager without dots", () => {
    const { slider } = sliderWith({ showArrows: 'true', showDots: 'true' });
    const [first, second] = slider.children.filter(({ name }) => name === 'dot');
    const elsewhere = part('button');
    browser.focused = elsewhere;
    first.focus();
    assert.equal(browser.focused, elsewhere);
    browser.focused = second;
    first.focus();
    assert.equal(browser.focused, first);

    const plain = sliderWith({ showArrows: 'true', showDots: 'false' });
    assert.ok(plain.slider.made.pager, 'its script fails when a dot of another slider has the focus');
});

test('a dot that the slider makes anew has the focus of the old one, and its guard', () => {
    const { slider } = sliderWith({ showArrows: 'true', showDots: 'true' });
    const { pager } = slider.made;
    const [[watched, options, changed]] = browser.changes;
    assert.equal(watched, pager);
    assert.deepEqual({ ...options }, { childList: true });
    const remake = () => {
        pager.dots.forEach((dot) => {
            dot.isConnected = false;
        });
        pager.dots = [1, 2].map((number) => dotFor(number));
        slider.append(...pager.dots);
        changed();
    };
    const focusDot = () => {
        [, browser.focused] = pager.dots;
        slider.listeners.focusin({ target: browser.focused });
    };

    focusDot();
    browser.focused = body;
    remake();
    assert.equal(browser.focused, pager.dots[1]);

    // A browser can say that the focus leaves the dot while the dot goes.
    focusDot();
    slider.listeners.focusout({ target: browser.focused });
    browser.focused = body;
    remake();
    assert.equal(browser.focused, pager.dots[1]);

    // The shopper had left the dot before.
    focusDot();
    slider.listeners.focusout({ target: browser.focused });
    browser.focused = body;
    wait(0);
    remake();
    assert.equal(browser.focused, body, 'the slider takes a focus that it did not have');

    const elsewhere = part('button');
    browser.focused = elsewhere;
    remake();
    pager.dots[0].focus();
    assert.equal(browser.focused, elsewhere, 'the new dot takes a focus from outside');
});

test('a slider that was closed in the middle of a turn is at rest when its panel opens', () => {
    const told = [];
    const cms = withCmsBlock();
    cms.$el = {
        querySelectorAll: (selector) => {
            assert.equal(selector, '[data-content-type=slider] > [data-track], [data-megamenu-turns] [data-track]');
            return [{ dispatchEvent: ({ type }) => told.push(type) }];
        }
    };
    cms.open = false;
    cms.letSlidersRest();
    assert.deepEqual(told, []);
    cms.open = true;
    cms.letSlidersRest();
    // This browser has no "scrollend", so the class waits for the end of "scroll".
    assert.deepEqual(told, ['scroll']);
});

test("in a theme without Hyvä's class the slides stay as they are, and the buttons are equal all the same", () => {
    browser.hasSliders = false;
    const slides = [part('slide'), part('slide')];
    const slider = Object.assign(part('slider', {}, slides), { dataset: { showArrows: 'true', showDots: 'true' } });
    const links = [80, 190].map((offsetWidth) => ({ offsetWidth, style: {} }));
    const sent = [];
    const found = {
        '[data-content-type=slider]': [slider],
        '[data-content-type=buttons][data-same-width=true]': [{ querySelectorAll: () => links }]
    };
    withCmsBlock().setUpPageBuilder({
        querySelectorAll: (selector) => found[selector] ?? [],
        dispatchEvent: ({ type }) => sent.push(type)
    });
    assert.deepEqual(slider.children, slides);
    assert.equal(slider.id, '');
    assert.deepEqual(
        links.map(({ style }) => style.minWidth),
        ['190px', '190px']
    );
    assert.deepEqual(sent, ['megamenu-content-changed']);
});

const [PICTURES, VIDEOS] = ['https://shop.example/jarallax.min.js', 'https://shop.example/jarallax-video.min.js'];

// An element with a video background: of a row, a banner or a slide.
function place(kind, dataset = {}) {
    return {
        dataset: { videoFallbackSrc: '/tent.png', videoLazyLoad: 'true', parallaxSpeed: '0.3', ...dataset },
        classList: { add: () => {} },
        isInert: false,
        slide: kind === 'slide' ? part('slide') : null,
        matches: () => false,
        closest(selector) {
            if (selector === '[inert]') {
                return this.isInert ? this : null;
            }
            if (selector === '[data-content-type=slide]') {
                return this.slide;
            }
            assert.equal(selector, '[data-content-type=banner], [data-content-type=slide]');
            return kind === 'row' ? null : this;
        }
    };
}

// The theme's function for backgrounds: it gives an element a video that the test can ask and tell. A video that is not
// played only while it is in the window goes on when it is told to.
function jarallax(element, options) {
    if (options === 'destroy') {
        element.isDestroyed = true;
        return;
    }
    const heard = { play: [], pause: [] };
    assert.equal(options.disableVideo(), true, 'a video is loaded before the menu can stop it');
    element.given = options;
    element.told = [];
    element.says = (what) => heard[what].forEach((run) => run());
    element.jarallax = {
        options: { videoLoop: true, videoPlayOnlyVisible: element.dataset.videoPlayOnlyVisible !== 'false' },
        image: { $container: {} },
        onScroll: () => element.told.push('look'),
        video: {
            getVideo: (insert) => insert(element.film),
            on: (what, run) => heard[what].push(run),
            play: () => element.told.push('play'),
            pause: () => element.told.push('pause')
        }
    };
}

/** The videos of a block in a panel that has just opened, and the panel's own component. */
function videosOf(...places) {
    const cms = withCmsBlock();
    cms.videoScripts = [PICTURES, VIDEOS];
    const block = {
        offsetWidth: 600,
        querySelectorAll: (selector) => {
            assert.equal(selector, '[data-background-type=video]');
            return places;
        }
    };
    cms.setUpVideos(block);
    const resized = () => browser.observed.forEach(([, run]) => run());
    resized();
    const change = (offsetWidth) => {
        block.offsetWidth = offsetWidth;
        resized();
    };
    return { cms, open: () => change(600), close: () => change(0) };
}

/** The same once the panel has been open for a while and the scripts are there. */
async function playing(...places) {
    browser.window.jarallax = jarallax;
    browser.window.VideoWorker = {};
    const panel = videosOf(...places);
    wait(400);
    await settled();
    return panel;
}

test('the scripts for videos load one after the other, once a panel has been open for a while', async () => {
    const banner = place('banner');
    const { open, close } = videosOf(banner);
    wait(399);
    await settled();
    assert.deepEqual(browser.scripts, [], 'a pointer that passes loads a script');
    close();
    wait(1000);
    await settled();
    assert.deepEqual(browser.scripts, [], 'a script is loaded for a panel that has closed');

    open();
    wait(400);
    await settled();
    assert.deepEqual(
        browser.scripts.map(({ src }) => src),
        [PICTURES]
    );
    await browser.scripts[0].arrives('jarallax', jarallax);
    assert.deepEqual(
        browser.scripts.map(({ src }) => src),
        [PICTURES, VIDEOS]
    );
    assert.equal(banner.given, undefined, 'a video starts without its script');
    await browser.scripts[1].arrives('VideoWorker', {});
    assert.equal(banner.given.imgSrc, '/tent.png');
    assert.equal(banner.given.speed, 0.3);
    assert.equal(banner.given.videoLazyLoading, 'true');
});

test('a script that is on its way is not loaded twice, and one that failed is asked for again', async () => {
    const [first, second] = [place('banner'), place('banner')];
    const panel = videosOf(first);
    videosOf(second);
    wait(400);
    await settled();
    assert.equal(browser.scripts.length, 1);
    await browser.scripts[0].fails();
    assert.deepEqual(browser.scripts, []);

    panel.close();
    panel.open();
    wait(400);
    await settled();
    assert.equal(browser.scripts.length, 1, 'the script is not asked for again');
});

test('a script of the theme that is on its way is waited for, but not for ever', async () => {
    const [ofTheTheme, failed] = [new Script(), new Script()];
    ofTheTheme.src = PICTURES;
    failed.src = VIDEOS;
    browser.scripts = [ofTheTheme, failed];
    const banner = place('banner');
    videosOf(banner);
    wait(400);
    await settled();
    await ofTheTheme.arrives('jarallax', jarallax);
    assert.deepEqual(browser.scripts, [ofTheTheme, failed], 'a script that is on its way is loaded twice');
    // The other one failed before the panel was opened, and says nothing more.
    wait(3000);
    await settled();
    assert.deepEqual(
        browser.scripts.map(({ src }) => src),
        [PICTURES, VIDEOS, VIDEOS]
    );
    await browser.scripts[2].arrives('VideoWorker', {});
    assert.ok(banner.given);
});

test('a script that arrives without its function is asked for again', async () => {
    const { open, close } = videosOf(place('banner'));
    wait(400);
    await settled();
    const [empty] = browser.scripts;
    await empty.arrives('jarallax', undefined);
    assert.deepEqual(browser.scripts, []);
    close();
    open();
    wait(400);
    await settled();
    assert.equal(browser.scripts.length, 1);
});

test('a panel that closes while the scripts load starts its videos at the next opening', async () => {
    const banner = place('banner');
    const { open, close } = videosOf(banner);
    wait(400);
    await settled();
    close();
    await browser.scripts[0].arrives('jarallax', jarallax);
    await browser.scripts[1].arrives('VideoWorker', {});
    assert.equal(banner.given, undefined, 'a video starts in a closed panel');
    open();
    wait(400);
    await settled();
    assert.ok(banner.given);
});

test('videos play in banners, in slides and in rows with their parallax on, as on a page', async () => {
    const places = [
        place('banner', { enableParallax: '0' }),
        place('slide'),
        place('row', { enableParallax: '1' }),
        place('row', { enableParallax: '0' })
    ];
    await playing(...places);
    assert.deepEqual(
        places.map(({ given }) => given !== undefined),
        [true, true, true, false]
    );

    videosOf(place('row', { enableParallax: '0' }));
    wait(400);
    assert.equal(browser.observed.length, 1, 'a block without a video is watched');
});

test('@M2MAP-1350 a form that is named as a video background costs none of the others its video', async () => {
    const form = {
        ...place('banner'),
        matches: (selector) => selector === 'form',
        closest: undefined
    };
    const banner = place('banner');
    await playing(form, banner);
    assert.equal(form.given, undefined);
    assert.ok(banner.given, 'the other has no video');
});

test('a video plays only in an open panel, and goes on at the next opening', async () => {
    const [near, always] = [place('banner'), place('banner', { videoPlayOnlyVisible: 'false' })];
    const { open, close } = await playing(near, always);
    assert.deepEqual(near.told, ['look']);
    assert.deepEqual(always.told, ['look', 'play']);
    near.told.length = 0;
    near.jarallax.video.play();
    assert.deepEqual(near.told, ['play']);
    assert.equal(near.given.disableVideo(), false);

    close();
    assert.deepEqual(near.told, ['play', 'pause']);
    assert.equal(near.given.disableVideo(), true, 'a closed panel loads a video');
    near.jarallax.video.play();
    assert.deepEqual(near.told, ['play', 'pause'], 'a video plays in a closed panel');
    near.says('play');
    assert.deepEqual(near.told, ['play', 'pause', 'pause'], 'a player that begins by itself plays on');

    near.told.length = 0;
    always.told.length = 0;
    open();
    assert.deepEqual(near.told, ['look']);
    assert.deepEqual(always.told, ['look', 'play']);
});

test('a player that stops only after the panel is open again goes on', async () => {
    const banner = place('banner');
    const { open, close } = await playing(banner);
    close();
    open();
    banner.told.length = 0;
    banner.says('pause');
    assert.deepEqual(banner.told, ['look']);
    banner.says('pause');
    assert.deepEqual(banner.told, ['look'], 'a video that stops by itself begins again');
});

test('the video of a slide begins when its slide is first seen, and stops when it leaves', async () => {
    const slide = place('slide');
    slide.isInert = true;
    const { cms, open, close } = await playing(slide);
    const [[watched, options, changed]] = browser.changes;
    assert.equal(watched, slide.slide);
    assert.deepEqual([...options.attributeFilter], ['inert']);
    changed();
    close();
    open();
    assert.equal(slide.given, undefined, 'a player is asked for a slide that nobody has turned to');

    // A jump to another slide scrolls past this one.
    slide.isInert = false;
    changed();
    wait(249);
    assert.equal(slide.given, undefined, 'a slide that only passes asks for its video');
    slide.isInert = true;
    changed();
    wait(1000);
    assert.equal(slide.given, undefined, 'a slide that has passed asks for its video');

    slide.isInert = false;
    changed();
    close();
    wait(1000);
    assert.equal(slide.given, undefined, 'a video starts in a closed panel');
    open();
    changed();
    wait(250);
    assert.equal(slide.given.disableVideo(), false);
    assert.deepEqual(slide.told, ['look']);
    const { given } = slide;
    slide.isInert = true;
    changed();
    assert.deepEqual(slide.told, ['look', 'pause']);
    slide.isInert = false;
    changed();
    assert.deepEqual(slide.told, ['look', 'pause', 'look']);
    assert.equal(slide.given, given, 'the video is made twice');
    cms.destroy();
    assert.deepEqual(browser.changes, []);
});

test('the video of a slide does not begin when its content has gone meanwhile', async () => {
    const slide = place('slide');
    slide.isInert = true;
    const { cms } = await playing(slide);
    slide.isInert = false;
    browser.changes[0][2]();
    cms.destroy();
    wait(1000);
    assert.equal(slide.given, undefined);
});

test('a video is nothing for the keyboard, and one that is broken off says nothing in the console', async () => {
    const [file, player] = [place('banner'), place('banner')];
    await playing(file, player);
    const inserted = [];
    file.film = Object.assign(part('video'), {
        play() {
            assert.equal(this, file.film);
            return Promise.reject(new Error('interrupted'));
        }
    });
    player.film = part('iframe');
    for (const { film, jarallax: background } of [file, player]) {
        background.video.getVideo((given) => inserted.push(given));
        assert.deepEqual(film.written, { tabindex: '-1', 'aria-hidden': 'true' });
    }
    assert.deepEqual(inserted, [file.film, player.film]);
    await file.film.play();
    assert.equal(player.film.play, undefined);
});

test('the videos go when Alpine takes the content of the panel away', async () => {
    const banner = place('banner');
    const { cms } = await playing(banner);
    cms.destroy();
    assert.equal(banner.isDestroyed, true);
    assert.deepEqual(banner.told, ['look', 'pause']);
    assert.deepEqual(browser.observed, []);

    const waiting = place('banner');
    videosOf(waiting).cms.destroy();
    wait(1000);
    await settled();
    assert.equal(waiting.given, undefined);
    withCmsBlock().destroy();
});

/** A video file as the browser has it, with these attributes. It plays when it is told to, unless it is refused. */
function film(attributes) {
    const values = new Map(Object.entries(attributes));
    return {
        ...part('video'),
        told: [],
        paused: true,
        ended: false,
        readyState: 4,
        muted: true,
        played: { length: 0 },
        get autoplay() {
            return values.has('autoplay');
        },
        get attributes() {
            return [...values].map(([name, value]) => ({ name, value }));
        },
        getAttribute: (name) => values.get(name) ?? null,
        hasAttribute: (name) => values.has(name),
        setAttribute: (name, value) => values.set(name, value),
        removeAttribute: (name) => values.delete(name),
        written: () => Object.fromEntries(values),
        load() {
            this.told.push('load');
        },
        play() {
            this.told.push('play');
            this.paused = false;
            return this.isRefused ? Promise.reject(new Error('refused')) : Promise.resolve();
        },
        pause() {
            this.told.push('pause');
            this.paused = true;
        }
    };
}

const FILM_PARTS = 'video, audio, video source, audio source, track';

test('a video file is held back in the HTML of a block, with its picture and its own start', () => {
    const video = film({
        src: '/a.webm',
        poster: '/a.png',
        autoplay: '',
        controls: '',
        'data-megamenu-src': '/b.webm'
    });
    const source = film({ src: '/c.webm', type: 'video/webm' });
    const typed = film({ 'data-megamenu-src': '/d.webm' });
    browser.parsed = element({}, { [FILM_PARTS]: [video, source, typed] });
    root().sanitizeCmsHtml('<video></video>', 9);
    assert.deepEqual(video.written(), {
        controls: '',
        'data-megamenu-src': '/a.webm',
        'data-megamenu-poster': '/a.png',
        'data-megamenu-autoplay': ''
    });
    assert.deepEqual(source.written(), { type: 'video/webm', 'data-megamenu-src': '/c.webm' });
    assert.deepEqual(typed.written(), {}, 'a name of ours that an editor typed is taken for our own');
});

/** The video files of a block in a panel that has just opened, and the panel's own component. */
function filmsOf(films, parts = films) {
    const cms = withCmsBlock();
    const sent = [];
    const block = {
        offsetWidth: 600,
        querySelectorAll: (selector) => ({ 'video, audio': films, [FILM_PARTS]: parts })[selector],
        dispatchEvent: ({ type, bubbles }) => sent.push([type, bubbles])
    };
    cms.setUpFilms(block);
    const change = (offsetWidth) => {
        block.offsetWidth = offsetWidth;
        browser.observed.forEach(([, run]) => run());
    };
    change(600);
    return { cms, block, sent, open: () => change(600), close: () => change(0) };
}

test('a video file loads in the open panel, and stops when the panel closes', () => {
    const started = film({ 'data-megamenu-src': '/a.webm', 'data-megamenu-poster': '/a.png' });
    const own = film({ 'data-megamenu-autoplay': '' });
    const source = film({ 'data-megamenu-src': '/b.webm' });
    const { cms, sent, open, close } = filmsOf([started, own], [started, own, source]);
    assert.deepEqual(started.written(), { src: '/a.webm', poster: '/a.png' });
    assert.deepEqual(own.written(), { autoplay: '' });
    assert.deepEqual(source.written(), { src: '/b.webm' });
    assert.deepEqual([started.told, own.told], [[], ['load']], 'the address of a <source> alone loads nothing');
    started.listeners.loadedmetadata();
    assert.deepEqual(sent, [['megamenu-content-changed', true]], 'the panel is not placed again');

    started.paused = false;
    own.paused = false;
    close();
    assert.deepEqual([started.told, own.told], [['pause'], ['load', 'pause']]);
    open();
    assert.deepEqual(started.told, ['pause'], 'a video that the shopper started goes on by itself');
    assert.deepEqual(own.told, ['load', 'pause', 'play'], 'a video that plays by itself does not go on');

    cms.destroy();
    assert.equal(started.told.at(-1), 'pause');
    assert.equal(own.told.at(-1), 'pause', 'a video plays on when its content has gone');
    assert.deepEqual(browser.observed, []);
});

test('of the videos that play by themselves only one that still would goes on', async () => {
    const autoplay = { 'data-megamenu-autoplay': '' };
    const cases = {
        'stopped by the shopper': [{ played: { length: 1 } }, false],
        'at its end': [{ ended: true, paused: false }, false],
        'refused, with sound': [{ muted: false }, false],
        'not loaded yet': [{ readyState: 0 }, true],
        'not in view yet': [{}, true],
        'refused again': [{ paused: false, isRefused: true }, true]
    };
    for (const [name, [state, goesOn]] of Object.entries(cases)) {
        const video = Object.assign(film(autoplay), state);
        const { cms, open, close } = filmsOf([video]);
        close();
        open();
        assert.equal(video.told.includes('play'), goesOn, name);
        cms.destroy();
    }
    await settled();
});

test('a video file does not play in a closed panel', () => {
    const video = film({ 'data-megamenu-src': '/a.webm' });
    const { block, open, close } = filmsOf([video]);
    video.paused = false;
    video.listeners.play();
    assert.deepEqual(video.told, [], 'control: a video plays in the open panel');
    close();
    video.told.length = 0;
    video.listeners.play();
    assert.deepEqual(video.told, ['pause']);

    // Closed again before the browser has said that the panel has a size.
    const early = film({ 'data-megamenu-autoplay': '' });
    early.paused = false;
    open();
    block.offsetWidth = 0;
    const other = filmsOf([]);
    other.cms.setUpFilms({ ...block, querySelectorAll: () => [early] });
    browser.observed.at(-1)[1]();
    assert.equal(early.told.at(-1), 'pause');
});

test('@M2MAP-1349 a block without video files, players and maps is not watched for them', () => {
    const cms = withCmsBlock();
    const block = { offsetWidth: 600, querySelectorAll: () => [] };
    cms.mapLibrary = LIBRARY;
    cms.setUpFilms(block);
    cms.setUpPlayers(block);
    cms.setUpMaps(block);
    assert.deepEqual(browser.observed, []);
    wait(1000);
    assert.deepEqual(browser.scripts, []);
});

const YOUTUBE = 'https://www.youtube.com/embed/aqz-KE-bpKQ?rel=0';
const VIMEO = 'https://player.vimeo.com/video/1084537?title=0&byline=0&portrait=0';
const PLAYER_MARK = 'data-megamenu-player';
const [WIDTH_MARK, HEIGHT_MARK] = [`${PLAYER_MARK}-width`, `${PLAYER_MARK}-height`];

test('@M2MAP-1349 only an https address of a player of YouTube or Vimeo is one', () => {
    const players = {
        [YOUTUBE]: YOUTUBE,
        [VIMEO]: VIMEO,
        'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ': 'https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ',
        ' https://WWW.YouTube.com:443/embed/abc\n': 'https://www.youtube.com/embed/abc'
    };
    for (const [given, address] of Object.entries(players)) {
        assert.equal(root().playerAddress(given), address, given);
    }
    const others = [
        null,
        '',
        // Hosts that look alike.
        'https://www.youtube.com.example.org/embed/abc',
        'https://www-youtube.com/embed/abc',
        'https://evil-www.youtube.com/embed/abc',
        'https://www.youtube.com./embed/abc',
        'https://www.y\u043eutube.com/embed/abc',
        'https://player.vimeo.com.example.org/video/1',
        'https://example.org/https://www.youtube.com/embed/abc',
        'https://example.org/embed/abc?https://www.youtube.com/embed/abc',
        'https://example.org/embed/abc#https://www.youtube.com/embed/abc',
        // A name, a password or a port.
        'https://www.youtube.com@example.org/embed/abc',
        'https://www.youtube.com:x@example.org/embed/abc',
        'https://shop@www.youtube.com/embed/abc',
        'https://:x@www.youtube.com/embed/abc',
        'https://www.youtube.com:8443/embed/abc',
        'https://www.youtube.com\\@example.org/embed/abc',
        // Another scheme, or none.
        'http://www.youtube.com/embed/abc',
        '//www.youtube.com/embed/abc',
        '/embed/abc',
        'javascript:alert(1)//www.youtube.com/embed/abc',
        'data:text/html,https://www.youtube.com/embed/abc',
        'blob:https://www.youtube.com/embed/abc',
        'about:blank',
        // An address that is encoded, or leads out of the players.
        'https%3A%2F%2Fwww.youtube.com%2Fembed%2Fabc',
        'https://www.youtube.com%2Fembed%2Fabc',
        'https://www.youtube.com/embed/%2e%2e/redirect?q=https://example.org',
        'https://www.youtube.com/embed/abc%2F..%2Fredirect',
        // Other pages of the same hosts, and hosts that have no player.
        'https://www.youtube.com/redirect?q=https://example.org',
        'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
        'https://player.vimeo.com/api/player.js',
        'https://player.vimeo.com/video/abc',
        'https://player.vimeo.com/video/1/config',
        'https://www.youtube-nocookie.com/redirect?q=x',
        'https://www.youtube.com/x/embed/abc',
        'https://youtube.com/embed/abc',
        'https://vimeo.com/1084537',
        'https://constructor/embed/abc'
    ];
    for (const given of others) {
        assert.equal(root().playerAddress(given), '', String(given));
    }
});

/** A frame in a CMS block, with more in it than a player needs. */
function frameFor(src, size = {}) {
    const attributes = { src, srcdoc: '<b>', onload: 'a()', name: 'shop', style: 'position: fixed', ...size };
    const frame = element(attributes);
    frame.getAttribute = (name) => attributes[name] ?? null;
    frame.replaceWith = (holder) => {
        frame.holder = holder;
    };
    return frame;
}

/** What the cleaning leaves of these frames, in a block in which an editor has typed our own names, too. */
function heldOf(...given) {
    const ours = [PLAYER_MARK, WIDTH_MARK, HEIGHT_MARK];
    const typed = element({ ...Object.fromEntries(ours.map((name) => [name, '1'])), class: 'mine' });
    const names = ours.map((name) => [`[${name}]`, [typed]]);
    browser.parsed = element({}, { iframe: given, ...Object.fromEntries(names) });
    const find = browser.parsed.querySelectorAll;
    let isKnown = null;
    browser.parsed.querySelectorAll = (selector) => {
        if (selector.startsWith('script, iframe,')) {
            isKnown = given[0].holder !== undefined;
        }
        return find(selector);
    };
    root().sanitizeCmsHtml('<iframe></iframe>', 9);
    assert.deepEqual(typed.written(), { class: 'mine' }, 'a name of ours that an editor typed is taken for our own');
    assert.equal(isKnown, true, 'the frames are removed before the players are known');
    return given.map(({ holder }) => holder && [holder.name, holder.written]);
}

test('@M2MAP-1349 of a frame only the address of a player goes into the panel', () => {
    assert.deepEqual(heldOf(frameFor(YOUTUBE), frameFor('https://www.youtube.com.example.org/embed/abc')), [
        ['span', { [PLAYER_MARK]: YOUTUBE }],
        undefined
    ]);
});

test('@M2MAP-1349 a player that is typed keeps its size, if that is a number', () => {
    assert.deepEqual(heldOf(frameFor(VIMEO, { width: '560', height: '315' }), frameFor(VIMEO, { width: '1200' })), [
        ['span', { [PLAYER_MARK]: VIMEO, [WIDTH_MARK]: '560', [HEIGHT_MARK]: '315' }],
        ['span', { [PLAYER_MARK]: VIMEO, [WIDTH_MARK]: '1200' }]
    ]);
    for (const size of ['', '100%', '560px', '-5', '1e3', '12345', ' 560', '560\n', '5" onload="a()']) {
        const [held] = heldOf(frameFor(VIMEO, { width: size, height: size }));
        assert.deepEqual(held, ['span', { [PLAYER_MARK]: VIMEO }], JSON.stringify(size));
    }
});

/** All that is in this element, however deep, and has one of these names. */
function within({ children }, names) {
    return children.flatMap((child) => [...(names.includes(child.name) ? [child] : []), ...within(child, names)]);
}

/** An element that holds the place of a player. A frame in it is as wide as the panel, if it can be seen at all. */
function holderFor(attributes, block) {
    return {
        ...part('span', attributes),
        style: {},
        isHidden: false,
        isRemoved: false,
        querySelectorAll(selector) {
            assert.match(selector, /^[a-z]+(, [a-z]+)*$/, 'this stand-in finds elements by their names only');
            return within(this, selector.split(', '));
        },
        remove() {
            this.isRemoved = true;
        },
        replaceChildren(...frames) {
            this.children = frames;
            const sizeOf = (frame) => (this.isHidden || !this.children.includes(frame) ? 0 : block.offsetWidth);
            frames.forEach((frame) => Object.defineProperty(frame, 'offsetWidth', { get: () => sizeOf(frame) }));
        }
    };
}

/** The players of a block in a panel that has just opened. Each is given by its address or by what its holder has. */
function playersOf(...given) {
    const cms = Object.assign(withCmsBlock(), { playerLabel: 'Video player of %1' });
    const block = { offsetWidth: 600 };
    const holders = given.map((one) => holderFor(typeof one === 'string' ? { [PLAYER_MARK]: one } : one, block));
    block.querySelectorAll = () => holders;
    cms.setUpPlayers(block);
    const change = (offsetWidth) => {
        block.offsetWidth = offsetWidth;
        browser.observed.forEach(([, run]) => run());
    };
    change(600);
    const addressesNow = () => holders.map(({ children }) => children[0]?.written.src);
    return { cms, block, holders, addressesNow, open: () => change(600), close: () => change(0) };
}

const PLAYERS_OWN = { frameborder: '0', allowfullscreen: '', referrerpolicy: 'strict-origin-when-cross-origin' };

test('@M2MAP-1349 a player is asked for when the panel has been open for a while, and goes when it closes', () => {
    const { cms, holders, addressesNow, open, close } = playersOf(YOUTUBE, VIMEO);
    const none = [undefined, undefined];
    for (const { style, children } of holders) {
        assert.equal(style.display, 'contents', "the theme's rules for the place of a frame do not find it");
        assert.deepEqual([children.length, children[0].name], [1, 'iframe'], 'nothing keeps the room of a player');
        assert.equal(children[0].written.inert, '', 'the Tab key stops at an empty frame');
    }
    wait(399);
    close();
    wait(1000);
    assert.deepEqual(addressesNow(), none, 'a pointer that passes asks for a player');

    open();
    wait(400);
    assert.deepEqual(
        holders.map(({ children }) => children[0].written),
        [
            { ...PLAYERS_OWN, title: 'Video player of YouTube', src: YOUTUBE },
            { ...PLAYERS_OWN, title: 'Video player of Vimeo', src: VIMEO }
        ]
    );
    const before = holders.map(({ children }) => children[0]);

    close();
    assert.deepEqual(addressesNow(), none, 'a player plays on in a closed panel');
    open();
    assert.deepEqual(addressesNow(), none);
    wait(400);
    assert.deepEqual(addressesNow(), [YOUTUBE, VIMEO]);
    holders.forEach(({ children }, index) => assert.notEqual(children[0], before[index], 'the frame is the old one'));

    cms.destroy();
    assert.deepEqual(
        holders.map(({ children }) => children),
        [[], []],
        'a player plays on when its content has gone'
    );
    assert.deepEqual(browser.observed, []);
});

test('@M2MAP-1349 no player comes into a panel that has closed, or whose content has gone', () => {
    const closed = playersOf(YOUTUBE);
    // The browser has not said yet that the panel has no size any more.
    closed.block.offsetWidth = 0;
    wait(400);
    assert.deepEqual(closed.addressesNow(), [undefined]);
    closed.cms.destroy();

    const gone = playersOf(YOUTUBE);
    gone.cms.destroy();
    wait(1000);
    assert.deepEqual(gone.holders[0].children, []);
});

test('@M2MAP-1349 a player in a place that is hidden is not asked for', () => {
    const { holders, addressesNow } = playersOf(YOUTUBE, VIMEO);
    holders[0].isHidden = true;
    wait(400);
    assert.deepEqual(addressesNow(), [undefined, VIMEO]);
});

test('@M2MAP-1349 a panel that closes before its players are asked for keeps the empty frames it has', () => {
    const { holders, addressesNow, open, close } = playersOf(YOUTUBE);
    const [frame] = holders[0].children;
    wait(399);
    close();
    assert.equal(holders[0].children[0], frame, 'an empty frame is made anew for nothing');

    frame.setAttribute('src', YOUTUBE);
    open();
    close();
    assert.notEqual(holders[0].children[0], frame, 'a player that an extension put into our frame plays on');
    assert.deepEqual(addressesNow(), [undefined]);
});

test('@M2MAP-1349 what an extension shows in the place of a player stays there, and nothing is loaded for it', () => {
    for (const moment of [0, 400]) {
        const { cms, holders, addressesNow, open, close } = playersOf(YOUTUBE, VIMEO);
        wait(moment);
        const question = part('div', {}, [part('button')]);
        holders[0].children = [question];
        wait(400);
        assert.deepEqual(addressesNow(), [undefined, VIMEO], `control: the player beside it, ${moment} ms`);
        close();
        assert.equal(holders[0].children[0], question, `the question has gone, ${moment} ms`);
        assert.deepEqual(addressesNow(), [undefined, undefined]);
        open();
        wait(400);
        assert.equal(holders[0].children[0], question, `a player is loaded without consent, ${moment} ms`);
        assert.deepEqual(addressesNow(), [undefined, VIMEO]);
        cms.destroy();
        assert.deepEqual(holders[0].children, [], 'the content has gone, and the question has not');
    }
});

test('@M2MAP-1349 a frame that an extension has stopped stays, and nothing is loaded for it', () => {
    const stopped = [
        ['iframe', { 'data-src': YOUTUBE }],
        ['iframe', { 'data-src': YOUTUBE, src: 'about:blank' }],
        ['iframe', { 'data-src': YOUTUBE, src: '' }],
        ['object', { data: 'about:blank' }]
    ];
    for (const [name, attributes] of stopped) {
        const { cms, holders, open, close } = playersOf(YOUTUBE);
        wait(400);
        const frame = part(name, { ...attributes });
        holders[0].children = [frame];
        close();
        open();
        wait(400);
        assert.equal(holders[0].children[0], frame, `${name} ${JSON.stringify(attributes)}`);
        cms.destroy();
    }

    // The extension has taken the address from the menu's own frame.
    const { holders, addressesNow, open, close } = playersOf(YOUTUBE);
    wait(400);
    const [frame] = holders[0].children;
    frame.removeAttribute('src');
    frame.setAttribute('data-src', YOUTUBE);
    close();
    open();
    wait(400);
    assert.equal(holders[0].children[0], frame, 'the player is loaded without consent');
    assert.deepEqual(addressesNow(), [undefined]);
});

test('@M2MAP-1349 what an extension has put in the place of a player goes with the panel, if it can play', () => {
    const playing = [
        ['iframe', { src: `${YOUTUBE}&consent=1` }],
        ['embed', { src: YOUTUBE }],
        ['object', { data: YOUTUBE }],
        ['video', {}],
        ['audio', {}]
    ];
    for (const [name, attributes] of playing) {
        for (const isInBox of [false, true]) {
            const { cms, holders, addressesNow, open, close } = playersOf(YOUTUBE);
            wait(400);
            assert.deepEqual(addressesNow(), [YOUTUBE], 'control: the player is there');
            const player = part(name, { ...attributes });
            holders[0].children = [isInBox ? part('div', {}, [part('p'), part('div', {}, [player])]) : player];
            close();
            const [frame, ...others] = holders[0].children;
            assert.deepEqual(
                [frame.name, frame.written.inert, frame.written.src, others.length],
                ['iframe', '', undefined, 0],
                `${name} plays on${isInBox ? ' in its box' : ''}`
            );
            open();
            wait(400);
            assert.deepEqual(addressesNow(), [YOUTUBE]);
            cms.destroy();
        }
    }
});

test('@M2MAP-1349 an address that is no player any more gets no frame, and the others do', () => {
    const { holders, addressesNow } = playersOf(
        'https://example.org/embed/abc',
        'https://www.youtube.com/redirect?q=https://example.org',
        { [PLAYER_MARK]: VIMEO, [WIDTH_MARK]: '100%', [HEIGHT_MARK]: '90' }
    );
    wait(400);
    assert.deepEqual(addressesNow(), [undefined, undefined, VIMEO]);
    assert.deepEqual(
        holders.map(({ isRemoved }) => isRemoved),
        [true, true, false]
    );
    assert.deepEqual(holders[2].children[0].written, {
        ...PLAYERS_OWN,
        title: 'Video player of Vimeo',
        src: VIMEO,
        height: '90'
    });

    browser.observed = [];
    playersOf('https://example.org/embed/abc');
    assert.deepEqual(browser.observed, [], 'a block without a player is watched');
});

/** The focus is in a frame, as after a click in a player. */
function focusInFrame() {
    browser.focused = Object.assign(part('iframe'), { tagName: 'IFRAME' });
    return browser.focused;
}

test('@M2MAP-1349 the pointer closes no panel while a player in it has the focus', () => {
    const { it } = item(root(), 7);
    hover(it);
    const frame = focusInFrame();
    it.canHoverClose();
    assert.equal(it.open, false, 'control: a frame elsewhere on the page');

    hover(it);
    it.$root.contains = (other) => other === frame;
    it.canHoverClose();
    assert.equal(it.open, true, 'the player is taken from the shopper');
    browser.focused = part('a');
    it.canHoverClose();
    assert.equal(it.open, false);
});

test('@M2MAP-1349 the content of an open panel stays while a player is loaded in it, whatever has the focus', () => {
    const r = root();
    const { it } = item(r, 7);
    hover(it);
    r.panelCache[7] = { columns: [] };
    r.panelCacheTimes[7] = Date.now();
    browser.later = 6 * 60 * 1000;
    it.$root.querySelector = (selector) => (selector === `[${PLAYER_MARK}] iframe[src]` ? {} : null);
    hover(it);
    assert.deepEqual(r.fetched, [7], 'the panel is asked for again under a video that plays');
    it.$root.querySelector = () => null;
    hover(it);
    assert.deepEqual(r.fetched, [7, 7], 'control: old content is asked for again');
});

/** The shopper clicks in the player of this item's panel: the window loses the focus to its frame. */
function play(it) {
    const frame = focusInFrame();
    it.$root.contains = (other) => other === frame;
    it.eventListeners['@blur.window']?.call(it);
    wait(0);
}

test('@M2MAP-1349 the first click on the button closes a hovered panel in which the shopper has used a player', () => {
    const { it } = item(root(), 7);
    hover(it);
    play(it);
    // The click takes the focus out of the player before the button hears of it.
    browser.focused = null;
    it.toggle();
    assert.equal(it.open, false, 'the shopper has to click twice');

    hover(it);
    it.toggle();
    assert.equal(it.open, true, 'control: without a player used in this opening the click keeps it open');
    it.toggle();
    assert.equal(it.open, false);

    hover(it);
    it.eventListeners['@blur.window']?.call(it);
    wait(0);
    it.toggle();
    assert.equal(it.open, true, 'control: another window had the shopper, and no player');
});

test('@M2MAP-1349 a passing pointer replaces no clicked panel while its player has the focus', () => {
    const r = root();
    const watched = item(r, 7).it;
    const passed = item(r, 8).it;
    const told = [];
    passed.$root.dispatchEvent = ({ type, bubbles, cancelable }) => {
        let isRefused = false;
        told.push([type, bubbles, cancelable]);
        watched.eventListeners[`@${type}.window`].call(watched, {
            preventDefault: () => {
                isRefused = true;
            }
        });
        return !isRefused;
    };
    watched.toggle();
    play(watched);
    hover(passed);
    assert.equal(passed.open, false, 'the player is taken from the shopper');
    assert.deepEqual(told, [['megamenu-item-pointed', true, true]]);
    passed.toggle();
    assert.equal(passed.open, true, 'a click on the other item does nothing');
    passed.close();

    browser.focused = null;
    hover(passed);
    assert.equal(passed.open, true, 'control: the focus has left the player');
    passed.close();
    watched.close();

    hover(watched);
    play(watched);
    hover(passed);
    assert.equal(passed.open, true, 'control: a panel that hovering opened');
});

test('@M2MAP-1349 the menu has the name of a player from the page', () => {
    const r = components.megaMenuDesktop();
    r.$root = { dataset: { playerLabel: 'Video player of %1' }, querySelectorAll: () => [] };
    r.init();
    assert.equal(r.playerLabel, 'Video player of %1');
    r.$root.dataset = {};
    r.init();
    assert.equal(r.playerLabel, '%1');
});

const LIBRARY = 'https://maps.googleapis.com/maps/api/js?v=3.56&key=abc';

/** Of Google's library what the menu uses. Everything it is asked for is written down. */
function googleMaps() {
    const made = { maps: [], markers: [], areas: [], texts: [] };
    const classes = {
        maps: {
            Map: class {
                constructor(place, options) {
                    Object.assign(this, { place, options });
                    made.maps.push(this);
                }
                fitBounds(area) {
                    this.area = area.places;
                }
            },
            InfoWindow: class {
                setContent(content) {
                    this.content = content;
                }
                open(map, marker) {
                    made.texts.push([this.content, map, marker]);
                }
            }
        },
        marker: {
            Marker: class {
                constructor(options) {
                    this.options = options;
                    made.markers.push(this);
                }
                addListener(name, run) {
                    assert.equal(name, 'click');
                    this.click = run;
                }
            }
        },
        core: {
            LatLngBounds: class {
                places = [];
                extend(place) {
                    this.places.push(place);
                }
            }
        }
    };
    return { made, google: { maps: { importLibrary: (name) => Promise.resolve(classes[name]) } } };
}

const SHOP = {
    location_name: 'Our shop',
    position: { latitude: '48.2', longitude: 16.37 },
    comment: '<b>Ring twice</b>',
    phone: '555 0100',
    address: '12 River Road',
    city: 'Austin',
    state: 'Texas',
    zipcode: '78701',
    country: 'United States'
};
const STORE = { location_name: '', position: { latitude: 47, longitude: 15 } };

/** An element for a map with these places. */
const mapPlace = (locations, showControls = 'true') => ({
    dataset: { locations: typeof locations === 'string' ? locations : JSON.stringify(locations), showControls },
    style: {}
});

/** The maps of a block in a panel that has just opened, and the panel's own component. */
function mapsOf(places, settings = {}) {
    const cms = Object.assign(withCmsBlock(), { mapLibrary: LIBRARY, mapStyle: '', phoneLabel: 'Phone:' }, settings);
    const block = { offsetWidth: 600, querySelectorAll: () => places };
    cms.setUpMaps(block);
    const change = (offsetWidth) => {
        block.offsetWidth = offsetWidth;
        browser.observed.forEach(([, run]) => run());
    };
    change(600);
    return { cms, open: () => change(600), close: () => change(0) };
}

/** Let the menu look again whether Google's library is there. */
async function look() {
    await settled();
    wait(100);
    await settled();
}

test('Google is asked for its library once, when a panel with a map has been open for a while', async () => {
    const { made, google } = googleMaps();
    const place = mapPlace([SHOP]);
    const { open, close } = mapsOf([place]);
    wait(399);
    await settled();
    close();
    wait(1000);
    await settled();
    assert.deepEqual(browser.scripts, [], 'a pointer that passes asks Google');

    open();
    wait(400);
    await settled();
    mapsOf([mapPlace([STORE])]);
    wait(400);
    await settled();
    assert.deepEqual(
        browser.scripts.map(({ src }) => src),
        [LIBRARY + '&loading=async']
    );
    assert.equal(made.maps.length, 0);
    await browser.scripts[0].arrives('google', google);
    await look();
    assert.equal(made.maps.length, 2, 'not both panels have their map');
    close();
    open();
    wait(1000);
    await look();
    assert.equal(made.maps.length, 2, 'a map is made twice');
});

test('a map shows its places as the merchant has set them', async () => {
    const { made, google } = googleMaps();
    browser.window.google = google;
    const style = [{ featureType: 'water' }];
    const [one, two] = [mapPlace([SHOP]), mapPlace([SHOP, STORE], 'false')];
    mapsOf([one, two], { mapStyle: JSON.stringify(style) });
    wait(400);
    await settled();
    assert.deepEqual(browser.scripts, [], 'a library that is there is asked for again');

    const [shop, store] = [
        { lat: 48.2, lng: 16.37 },
        { lat: 47, lng: 15 }
    ];
    const seen = ({ place, options, area }) => JSON.parse(JSON.stringify([two === place, options, area ?? null]));
    const common = { zoom: 8, center: shop, scrollwheel: false, styles: style };
    assert.deepEqual(made.maps.map(seen), [
        [false, { ...common, disableDefaultUI: false, mapTypeControl: true }, null],
        [true, { ...common, disableDefaultUI: true, mapTypeControl: false }, [shop, store]]
    ]);
    assert.deepEqual(
        made.markers.map(({ options }) => options.title),
        ['Our shop', 'Our shop', '']
    );

    made.markers[0].click();
    const [[text, map, marker]] = made.texts;
    assert.equal(map, made.maps[0]);
    assert.equal(marker, made.markers[0]);
    const [name, comment, phone, address, ...others] = text.children;
    assert.deepEqual(others, []);
    assert.deepEqual(
        [name, comment, phone].map((line) => [line.textContent, line.className]),
        [
            ['Our shop', 'text-lg font-semibold'],
            ['<b>Ring twice</b>', 'mt-2'],
            ['Phone: 555 0100', 'mt-2']
        ]
    );
    assert.equal(address.className, 'mt-2');
    assert.deepEqual(
        address.children.map(({ textContent }) => textContent),
        ['12 River Road', 'Austin', 'Texas', '78701', 'United States']
    );
    made.markers[2].click();
    assert.deepEqual(made.texts[1][0].children, [], 'a place without a text has one');
});

test('a map that cannot show takes no room, and Google is not asked', async () => {
    const nowhere = [{ position: { latitude: '', longitude: '' } }, { location_name: 'A' }, null];
    const places = ['[]', '{', '7', '', nowhere].map((locations) => mapPlace(locations));
    mapsOf(places);
    const withoutKey = mapPlace([SHOP]);
    mapsOf([withoutKey], { mapLibrary: '' });
    wait(1000);
    await settled();
    for (const { style, dataset } of [...places, withoutKey]) {
        assert.equal(style.display, 'none', dataset.locations);
    }
    assert.deepEqual(browser.scripts, []);
    assert.deepEqual(browser.observed, []);
});

test('the library that the page itself has asked for is not loaded a second time', async () => {
    const { made, google } = googleMaps();
    const own = Object.assign(new EventTarget(), { src: LIBRARY + '&loading=async&callback=initGoogleMapsLibrary' });
    browser.scripts = [own];
    mapsOf([mapPlace([SHOP])]);
    wait(400);
    await look();
    assert.deepEqual(browser.scripts, [own]);
    // Another library of Google can have made this name.
    browser.window.google = {};
    await look();
    assert.equal(made.maps.length, 0);
    browser.window.google = google;
    await look();
    assert.equal(made.maps.length, 1);
});

test('a library that does not come is asked for again at the next opening', async () => {
    const { made, google } = googleMaps();
    const { open, close } = mapsOf([mapPlace([SHOP])]);
    wait(400);
    await settled();
    await browser.scripts[0].fails();
    assert.deepEqual(browser.scripts, []);
    for (let time = 0; time < 110; time++) {
        await look();
    }
    assert.equal(timers.size, 0, 'the menu waits for ever');
    close();
    open();
    wait(400);
    await settled();
    assert.equal(browser.scripts.length, 1);

    // It comes when the panel is closed: a map that is made there has no size.
    close();
    await browser.scripts[0].arrives('google', google);
    await look();
    assert.equal(made.maps.length, 0);
    open();
    wait(400);
    await settled();
    assert.equal(made.maps.length, 1);
});

test('a map without a part of the library stays empty, without an error', async () => {
    browser.window.google = { maps: { importLibrary: () => Promise.reject(new Error('no part')) } };
    mapsOf([mapPlace([SHOP])]);
    wait(400);
    await settled();
});

/** The menu of a store with a key for Google Maps. */
function menuWithKey(page = components) {
    const r = page.megaMenuDesktop();
    r.$root = { dataset: { mapLibrary: LIBRARY }, querySelectorAll: () => [] };
    r.init();
    return r;
}

test('no map has room once Google has refused the key, whoever asked for the library', () => {
    const told = [];
    browser.window.gm_authFailure = () => told.push('before');
    const r = menuWithKey();
    browser.window.gm_authFailure();
    assert.deepEqual(told, ['before'], 'who listened before the menu is not told');
    assert.equal(r.mapLibrary, '');

    // The page sets its own function when its library has come, and may call the one that was there.
    const other = menuWithKey();
    const earlier = browser.window.gm_authFailure;
    browser.window.gm_authFailure = () => {
        told.push('page');
        earlier();
    };
    const place = mapPlace([SHOP]);
    browser.maps = [place];
    assert.equal(other.mapLibrary, LIBRARY, 'control: the key is not refused yet');
    browser.window.gm_authFailure();
    assert.deepEqual(
        told.filter((who) => who === 'page'),
        ['page']
    );
    assert.equal(other.mapLibrary, '');
    assert.equal(place.style.display, 'none');
});

test('the menu hears of a refused key where a script of the page has declared the function', () => {
    const usual = browser.window;
    // A page of its own: what is declared cannot be taken away again.
    const page = loadComponents();
    try {
        const told = [];
        // As the browser has it after "function gm_authFailure() {}" in a script of the page.
        Object.defineProperty(browser.window, 'gm_authFailure', {
            configurable: false,
            enumerable: true,
            writable: true,
            value: () => told.push('page')
        });
        assert.throws(
            () => Object.defineProperty(browser.window, 'gm_authFailure', { get: () => null }),
            { name: 'TypeError' },
            'control: the property can be defined again'
        );
        const place = mapPlace([SHOP]);
        browser.maps = [place];
        const r = menuWithKey(page);
        assert.equal(r.mapLibrary, LIBRARY, 'control: the key is not refused yet');
        browser.window.gm_authFailure();
        assert.deepEqual(told, ['page'], 'the function of the page is not called');
        assert.equal(r.mapLibrary, '');
        assert.equal(place.style.display, 'none');
    } finally {
        browser.window = usual;
    }
});

test('a panel that waits for the library makes no map after the key was refused', async () => {
    const { made, google } = googleMaps();
    const { cms } = mapsOf([mapPlace([SHOP])]);
    wait(400);
    await settled();
    cms.mapLibrary = '';
    browser.window.google = google;
    await look();
    assert.equal(made.maps.length, 0);
});

test('in a store without a key the menu does not listen for Google', () => {
    const r = components.megaMenuDesktop();
    r.$root = { dataset: {}, querySelectorAll: () => [] };
    r.init();
    assert.equal('gm_authFailure' in browser.window, false);
    menuWithKey();
    assert.equal('gm_authFailure' in browser.window, true, 'control');
});

test('the menu says where the library for maps is', () => {
    const r = components.megaMenuDesktop();
    r.$root = {
        dataset: { mapLibrary: LIBRARY, mapStyle: '[]', phoneLabel: 'Phone:' },
        querySelectorAll: () => []
    };
    r.init();
    assert.deepEqual([r.mapLibrary, r.mapStyle, r.phoneLabel], [LIBRARY, '[]', 'Phone:']);
    r.$root.dataset = {};
    r.init();
    assert.deepEqual([r.mapLibrary, r.mapStyle, r.phoneLabel], ['', '', '']);
});

test("the menu says where the theme's scripts for videos are, and loads none by itself", () => {
    const r = components.megaMenuDesktop();
    r.$root = {
        dataset: { backgroundScript: PICTURES, videoScript: VIDEOS },
        querySelectorAll: () => []
    };
    r.init();
    assert.deepEqual([...r.videoScripts], [PICTURES, VIDEOS]);
    assert.deepEqual(browser.scripts, []);
    for (const name of ['jarallax.min.js', 'jarallax-video.min.js']) {
        assert.ok(html.includes(`getViewFileUrl('Magento_PageBuilder::js/${name}')`), name);
    }
    assert.match(html, /data-background-script="/);
    assert.match(html, /data-video-script="/);
});

test('the element that gets the CMS block sets it up, and the panel lets its sliders rest', () => {
    const [tag] = html.match(/<div(?:(?!<div)[\s\S])*?x-html="cmsBlockHtml"[\s\S]*?>\s*<\/div>/) ?? [];
    assert.ok(tag, 'control: the element was not found');
    assert.match(tag, /\sx-effect="setUpCmsBlock"/);
    assert.match(html, /x-data="megaMenuDesktopPanel"\s+x-effect="letSlidersRest"/);
});

test('the server prints the parts of a slider once, with the arrows of the theme', () => {
    const [, parts, ...others] = html.split('<template data-megamenu-slider-parts>');
    assert.ok(parts, 'the parts are not in the menu');
    assert.equal(others.length, 0);
    const inside = parts.split('</template>')[0];
    assert.match(inside, /^\s*<a\b/);
    assert.ok(inside.includes("getBlockHtml('pagebuilder.carousel.nav')"));
});

test('featured kinds and the grid', () => {
    const cms = panelFor({
        columns: [],
        featured: { type: 'cms_block', cms_block_content: '<p onclick="x()">Hi</p>' }
    });
    assert.equal(cms.isCmsBlock(), true);
    assert.equal(cms.hasSideFeatured(), false);
    assert.equal(cms.showGrid(), false);
    assert.equal(cms.gridStyle(), '');

    const image = panelFor({
        columns: [{ items: [] }],
        featured: { type: 'image', image_link: '', image_url: '/a.png' }
    });
    assert.equal(image.isFeaturedImage(), true);
    assert.equal(image.isFeaturedProducts(), false);
    assert.equal(image.hasSideFeatured(), true);
    assert.equal(image.showGrid(), true);
    assert.equal(image.featuredImageLink(), '#');
    assert.equal(image.gridStyle(), 'grid-template-columns: minmax(10rem, 16rem) minmax(0, 1fr)');

    const none = panelFor({ columns: [], featured: { type: 'none' } });
    assert.equal(none.showGrid(), false);
    assert.equal(none.cmsBlockHtml(), '');

    const products = panelFor({ columns: [], featured: { type: 'products', products: [] } });
    assert.equal(products.isFeaturedProducts(), true);
    assert.equal(products.showGrid(), true);

    const noFeatured = panelFor({ columns: [{ items: [] }, { items: [] }] });
    assert.equal(noFeatured.featuredType(), 'none');
    assert.equal(noFeatured.showGrid(), true);
    // M2MAP-1064: every configured column shares one content-width track now, regardless
    // of how many columns there are (they used to multiply into their own grid tracks).
    assert.equal(noFeatured.gridStyle(), 'grid-template-columns: minmax(10rem, 16rem)');
});

test('loop methods read the x-for item and keep the URL and colour rules', () => {
    const p = panelFor({ columns: [], featured: null });
    const scope = (vars) => Object.assign(Object.create(p), vars);
    const child = scope({ child: { url: '//evil.example', label: { text: 'New', color: 'red' }, children: [{}] } });
    assert.equal(p.childUrl.call(child), '#');
    assert.equal(p.hasChildLabel.call(child), true);
    assert.equal(p.childLabelStyle.call(child), 'background-color: #2563eb');
    assert.equal(p.hasGrandchildren.call(child), true);
    assert.equal(p.childCurrent.call(child), null);
    assert.equal(p.childCurrent.call(scope({ child: { url: '/en/gear.html' } })), 'page');
    assert.equal(p.grandCurrent.call(scope({ grand: { url: '/en/gear.html' } })), 'page');
    assert.equal(p.grandCurrent.call(scope({ grand: { url: '/en/men.html' } })), null);

    const plain = scope({ child: { url: '/shoes.html', label: null, children: [] } });
    assert.equal(p.childUrl.call(plain), '/shoes.html');
    assert.equal(p.hasChildLabel.call(plain), false);
    assert.equal(p.hasGrandchildren.call(plain), false);
    assert.equal(
        p.childLabelStyle.call(scope({ child: { label: { text: 'x', color: '#abc' } } })),
        'background-color: #abc'
    );

    assert.equal(p.grandUrl.call(scope({ grand: { url: 'javascript:alert(1)' } })), '#');
    assert.equal(p.grandUrl.call(scope({ grand: { url: 'https://shop.example/a' } })), 'https://shop.example/a');
});

// An item without subcategories, as the server prints it: a button, its link in a template, and a panel.
function leaf(panel, url = '/en/sale.html') {
    const r = root();
    const { it, dispatched } = item(r, 7);
    const link = part('a', { href: url });
    link.getAttribute = (name) => link.written[name];
    const button = part('button');
    const wrapper = part('panel', {}, [part('see all')]);
    const shown = [button, wrapper];
    button.replaceWith = (parts) => shown.splice(shown.indexOf(button), 1, ...parts.children);
    wrapper.remove = () => shown.splice(shown.indexOf(wrapper), 1);
    const content = {
        cloneNode: (isDeep) => {
            assert.equal(isDeep, true, 'the link would be empty');
            return { children: [link], querySelector: () => link };
        }
    };
    it.$el = button;
    it.$root.contains = (other) => shown.some((element) => element.contains(other));
    it.$root.querySelector = (selector) =>
        ({ '[data-megamenu-plain-link]': { content }, '[data-megamenu-panel]': wrapper })[selector] || null;
    const arrives = () => {
        if (panel) {
            r.panelCache[7] = panel;
            r.panelCacheTimes[7] = Date.now();
        } else {
            r.panelErrors[7] = Date.now();
        }
        it.becomeLink();
    };
    return { r, it, dispatched, link, button, wrapper, shown, arrives };
}

test('@M2MAP-1252 an item whose panel arrives empty becomes a link, with the keyboard focus', () => {
    for (const columns of [[], [{ items: [] }]]) {
        const { r, it, dispatched, link, button, shown, arrives } = leaf({ columns, featured: null });
        button.focus();
        it.toggle();
        it.becomeLink();
        assert.equal(shown[0], button, 'control: the panel is still on its way');
        assert.equal(it.open, true, 'control: the panel is open');

        arrives();

        assert.deepEqual(shown, [link], 'the button or its panel is still there');
        assert.equal(browser.focused, link, 'the keyboard focus is lost');
        assert.equal(it.open, false);
        assert.equal(link.written['aria-current'], undefined);

        const before = dispatched.length;
        hover(it);
        assert.deepEqual(asked(dispatched.slice(before)), [], 'the menu asks for the panel again');
        assert.equal(r.fetched.length, 1);
        assert.deepEqual(shown, [link], 'something opens under the link');
    }
});

test('@M2MAP-1252 the focus moves from the empty panel too, and stays where it is outside the item', () => {
    const inside = leaf({ columns: [], featured: null });
    inside.it.toggle();
    inside.wrapper.children[0].focus();
    inside.arrives();
    assert.equal(browser.focused, inside.link);

    const outside = leaf({ columns: [], featured: null });
    const search = part('search');
    search.focus();
    hover(outside.it);
    outside.arrives();
    assert.deepEqual(outside.shown, [outside.link], 'control: it is a link');
    assert.equal(browser.focused, search, 'the shopper is taken out of the search');
});

test('@M2MAP-1252 the link of the page that is open is marked as such', () => {
    const { link, arrives } = leaf({ columns: [], featured: null }, '/en/gear.html');
    arrives();
    assert.equal(link.written['aria-current'], 'page');
});

test('@M2MAP-1252 an item keeps its button when its panel has something, or did not arrive', () => {
    const child = { id: 8, name: 'Lamps' };
    const panels = {
        'a block': { columns: [], featured: { type: 'cms_block', cms_block_content: '<p>Lamps</p>' } },
        'a subcategory': { columns: [{ items: [child] }], featured: null },
        'no answer': null
    };
    for (const [name, panel] of Object.entries(panels)) {
        const { it, button, wrapper, shown, arrives } = leaf(panel);
        it.toggle();
        arrives();
        assert.deepEqual(shown, [button, wrapper], name);
        assert.equal(it.open, true, name);
    }
});

// An element of a CMS block, as the browser has it after the menu has cleaned the block. The tag stands for what a
// selector would say of it.
function piece(tag, settings = {}, parentElement = null) {
    const { dataset = {}, style = '', id = '', classes = '', isPageBuilders = false } = settings;
    const written = {};
    return {
        ...element({}),
        tag,
        dataset,
        id,
        parentElement,
        classList: classes.split(' ').filter(Boolean),
        getAttribute: () => style,
        setAttribute: (name, value) => {
            written[name] = value;
        },
        hasAttribute: (name) => name in written,
        // A part of the selector that finds it by its attributes.
        foundBy: settings.foundBy,
        matches: (selector) => {
            if (selector.includes('[data-element]')) {
                return isPageBuilders;
            }
            return new RegExp(`[(, ]${tag}[,)]`).test(selector.split(':not(')[0]);
        }
    };
}

// What the browser makes of a CMS block: its text, its elements, and what stands in them that a panel may not show.
function blockOf(content, { text = '', others = [], css = '', unseen = [] } = {}) {
    const sheet = { ...element({}), textContent: css, hasAttribute: () => true };
    const row = piece('div', { isPageBuilders: true, dataset: { contentType: 'row', backgroundImages: '{}' } });
    const body = element({});
    body.querySelectorAll = (selector) => {
        const found = { style: css ? [sheet] : [], '*': [row, piece('p'), ...others] };
        const isMeant = (el) =>
            el.matches(`:is(${selector})`) ||
            (selector.includes('[data-content-type=map]') && el.dataset.contentType === 'map') ||
            (el.foundBy !== undefined && selector.includes(el.foundBy));
        return found[selector] ?? unseen.filter(isMeant);
    };
    body.textContent = text;
    browser.parsed = body;
    browser.given = undefined;
    return { columns: [], featured: { type: 'cms_block', cms_block_content: content } };
}

/** What the shopper has of an item whose panel arrives with this block: a link, or the button and its panel. */
function afterBlock(content, rest, mapLibrary = '') {
    const { r, link, button, wrapper, shown, arrives } = leaf(blockOf(content, rest));
    r.mapLibrary = mapLibrary;
    arrives();
    if (shown.length === 1) {
        assert.deepEqual(shown, [link]);
        return 'a link';
    }
    assert.deepEqual(shown, [button, wrapper]);
    return 'a panel';
}

const FRAME = '<div data-content-type="video"><iframe src="https://example.org/embed/a"></iframe></div>';

test('@M2MAP-1252 a block with nothing but what the menu takes out makes the item a link', () => {
    for (const content of [FRAME, '<svg><path d="M0 0"/></svg>', '<SCRIPT>a()</SCRIPT>']) {
        assert.equal(afterBlock(content, { text: ' \n' }), 'a link', content);
    }
});

test('@M2MAP-1252 a block that has something beside it keeps the button', () => {
    const cases = {
        'a text': { text: 'Our lamps' },
        'a picture': { others: [piece('img')] },
        'a field': { others: [piece('input')] },
        'an element of the browser with a script': { others: [piece('store-finder')] },
        'a background picture': {
            others: [piece('div', { dataset: { backgroundImages: '{\\"desktop_image\\":\\"/a.jpg\\"}' } })]
        },
        'a background video': { others: [piece('div', { dataset: { videoSrc: '/a.mp4' } })] },
        'a picture in a style': { others: [piece('div', { style: 'background: url(/a.jpg)' })] },
        "a picture in Page Builder's rule": { css: '#html-body [data-pb-style=A1]{background-image:url(/a.jpg)}' }
    };
    for (const [name, rest] of Object.entries(cases)) {
        assert.equal(afterBlock(FRAME, rest), 'a panel', name);
    }
});

test('@M2MAP-1349 a block with only a player of YouTube or Vimeo keeps the button', () => {
    const content = `<div data-content-type="video"><iframe src="${YOUTUBE}"></iframe></div>`;
    const place = (parent = null) => piece('span', {}, parent);
    assert.equal(afterBlock(content, { others: [place()] }), 'a link', 'control: an element without a player');
    const player = place();
    player.setAttribute(PLAYER_MARK, YOUTUBE);
    assert.equal(afterBlock(content, { others: [player] }), 'a panel');
});

test('@M2MAP-1252 a box of the merchant is empty when all that it held was taken out', () => {
    const box = piece('section', { classes: 'video-container', id: 'film' });
    const inner = piece('div', { classes: 'ratio' }, box);
    const rest = { others: [box, inner], unseen: [piece('iframe', {}, inner)] };
    assert.equal(afterBlock(FRAME, rest), 'a link');

    const other = piece('div', { classes: 'promo-tile' });
    assert.equal(afterBlock(FRAME, { ...rest, others: [box, inner, other] }), 'a panel', 'one that was empty before');
});

test('@M2MAP-1252 a box with a class stays when it held a script or a drawing, as on the server', () => {
    for (const tag of ['script', 'svg', 'math']) {
        const holding = (settings) => {
            const box = piece('div', { isPageBuilders: true, ...settings });
            return { others: [box], unseen: [piece(tag, {}, box)] };
        };
        const content = `<div><${tag}></${tag}></div>`;
        assert.equal(afterBlock(content, holding({ classes: 'pagebuilder-column spring' })), 'a panel', tag);
        assert.equal(afterBlock(content, holding({})), 'a link', `control: ${tag} in a box without a class`);
    }
});

test('@M2MAP-1350 a block is read for what Alpine fills when there is an attribute of Alpine in its HTML', () => {
    const contents = [
        '<div class="stores" x-data="stores"></div>',
        '<p x-text="name"></p>',
        '<p\nx-init="go()"></p>',
        '<button @click="go()"></button>',
        '<button :title="a"></button>',
        '<DIV X-DATA></DIV>'
    ];
    for (const content of contents) {
        afterBlock(content, {});
        assert.notEqual(browser.given, undefined, content);
    }
    for (const content of ['<p>a:b, me@example.com</p>', '<p class="max-w-4"></p>']) {
        afterBlock(content, {});
        assert.equal(browser.given, undefined, `control: ${content}`);
    }
});

test('@M2MAP-1350 what Alpine fills and what holds its templates is empty, and no box round that', () => {
    const content = '<div x-data="stores"></div>';
    const filled = (box) => piece('p', { classes: 'name', foundBy: '[x-text]' }, box);
    const listed = (box) => {
        const list = piece('ul', { classes: 'list' }, box);
        return [list, piece('template', { foundBy: 'template[x-for]' }, list)];
    };
    const plain = piece('div');
    const [list, template] = listed(plain);
    const name = filled(plain);
    const rest = { others: [plain, name, list], unseen: [name, template] };
    assert.equal(afterBlock(content, rest), 'a link');
    assert.equal(afterBlock(content, { ...rest, text: 'Our stores' }), 'a panel', 'a text beside them');

    const box = piece('section', { classes: 'sale-banner' });
    const [inBox, itsTemplate] = listed(box);
    const text = filled(box);
    assert.equal(afterBlock(content, { others: [box, text], unseen: [text] }), 'a panel', 'round a text');
    assert.equal(afterBlock(content, { others: [box, inBox], unseen: [itsTemplate] }), 'a panel', 'round a list');
});

test('@M2MAP-1350 a form with a frame in it is something, whatever its fields are called', () => {
    const form = formWith(null, {});
    assert.equal(afterBlock(FRAME, { others: [form], unseen: [piece('iframe', {}, form)] }), 'a panel');
});

test('@M2MAP-1252 a box with a class is empty when it held a map that cannot show', () => {
    const content = '<div class="find-us"><div data-content-type="map" data-locations="..."></div></div>';
    const dataset = { contentType: 'map', locations: JSON.stringify([STORE]) };
    const inBox = () => {
        const box = piece('div', { classes: 'find-us' });
        const map = piece('div', { isPageBuilders: true, dataset }, box);
        return { others: [box, map], unseen: [map] };
    };
    assert.equal(afterBlock(content, inBox()), 'a link');
    assert.equal(afterBlock(content, inBox(), LIBRARY), 'a panel', 'control: a store with a key');
});

test('@M2MAP-1252 a name by which a style can fill an empty box counts as it does on the server', () => {
    const products = { dataset: { contentType: 'products' }, isPageBuilders: true, classes: 'spring' };
    const cases = [
        ['a panel', 'a class', piece('div', { classes: 'hero' })],
        ['a panel', 'a class on a link', piece('a', { classes: 'promo-tile' })],
        ['a panel', 'an id', piece('div', { id: 'feed' })],
        ['a panel', 'a class on a row', piece('div', { isPageBuilders: true, classes: 'pagebuilder-column spring' })],
        ['a link', "Page Builder's own class", piece('div', { isPageBuilders: true, classes: 'pagebuilder-column' })],
        ['a link', "Page Builder's own id", piece('div', { isPageBuilders: true, id: 'A1' })],
        ['a link', 'a list without products', piece('div', products)],
        ['a link', "Magento's box round a block", piece('div', { classes: 'widget block block-static-block' })],
        ['a link', 'a line', piece('hr', { classes: 'line' })],
        ['a link', 'elements without a name', piece('h2')]
    ];
    for (const [expected, name, one] of cases) {
        assert.equal(afterBlock(FRAME, { others: [one] }), expected, name);
    }
});

test('@M2MAP-1252 a map without a place, or in a store without a key, is nothing to open a panel for', () => {
    const content = '<div data-content-type="map" data-locations="..."></div>';
    const map = (locations) => ({
        others: [piece('div', { isPageBuilders: true, classes: 'spring', dataset: { contentType: 'map', locations } })]
    });
    const place = JSON.stringify([STORE]);
    assert.equal(afterBlock(content, map(place), LIBRARY), 'a panel', 'control: a map that shows');
    assert.equal(afterBlock(content, map(place)), 'a link', 'no key');
    assert.equal(afterBlock(content, map('[]'), LIBRARY), 'a link', 'no place');
    assert.equal(afterBlock(content, map('{'), LIBRARY), 'a link', 'nothing that can be read');
});

test('@M2MAP-1252 a block of which nothing is taken out is as the server says, and not read again', () => {
    assert.equal(afterBlock('<div class="spring-banner"></div>', { others: [piece('div')] }), 'a panel');
    assert.equal(browser.given, undefined, 'the block was read');
});

test('every name an Alpine attribute uses exists on its component or in scope', () => {
    const r = root();
    const { it } = item(r, 1);
    const p = Object.assign(Object.create(it), components.megaMenuDesktopPanel());
    const loopVars = ['panel', 'column', 'child', 'grand', 'product'];
    const markup = html.replace(/<!--[\s\S]*?-->/g, '').split('\n<script>')[0];
    const names = [];
    markup.replace(
        /\s(?:x-(?!data|for|transition|ref|cloak)[\w:.-]+|@[\w.:-]+|:[\w.-]+)="([A-Za-z_$][\w$.]*)"/g,
        (m, n) => {
            names.push(n);
            return m;
        }
    );
    assert.ok(names.length >= 25, `only ${names.length} names found`);
    const missing = names.filter((n) => {
        const head = n.split('.')[0];
        return !(head in p) && !loopVars.includes(head);
    });
    assert.deepEqual(missing, []);
});
