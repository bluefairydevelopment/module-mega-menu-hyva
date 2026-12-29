/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 *
 * The phone menu's Alpine component, run from the inline script in mobile.phtml.
 * Run: node --test MegaMenuHyva/Test/Node/*.test.mjs
 */
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const TEMPLATE = new URL('../../view/frontend/templates/html/header/menu/mobile.phtml', import.meta.url);
const SHOP = 'https://shop.example';

/** The addresses of these links that are marked while the page at this address is open. */
function marked(links, page) {
    const match = readFileSync(TEMPLATE, 'utf8').match(/\n<script>\n([\s\S]*?)\n<\/script>/);
    assert.ok(match, 'the inline script was not found');
    const registered = {};
    let onInit = null;
    vm.runInNewContext(match[1], {
        window: { location: { href: SHOP + page, origin: SHOP, pathname: page.split(/[?#]/)[0] } },
        document: {
            addEventListener: (name, run) => {
                onInit = run;
            }
        },
        Alpine: {
            data: (name, component) => {
                registered[name] = component;
            }
        }
    });
    assert.equal(typeof onInit, 'function', 'nothing listens for alpine:init');
    onInit();

    const found = [];
    const menu = registered.megaMenuMobile();
    menu.$root = {
        querySelectorAll: () =>
            links.map((link) => ({
                href: SHOP + link,
                setAttribute: (name, value) => found.push([link, name, value])
            }))
    };
    menu.init();
    assert.ok(found.every(([, name, value]) => name === 'aria-current' && value === 'page'));

    return found.map(([link]) => link);
}

test('a link with a query or an anchor of its own is the open page only when the whole address is', () => {
    const links = ['/gear.html', '/gear.html?color=red', '/gear.html#sale', '/men.html'];
    assert.deepEqual(marked(links, '/gear.html'), ['/gear.html']);
    assert.deepEqual(marked(links, '/gear.html?p=2'), ['/gear.html']);
    assert.deepEqual(marked(links, '/gear.html?color=red'), ['/gear.html', '/gear.html?color=red']);
    assert.deepEqual(marked(links, '/gear.html#sale'), ['/gear.html', '/gear.html#sale']);
});

test('a trailing slash does not matter', () => {
    assert.deepEqual(marked(['/gear/', '/gear/?color=red'], '/gear?color=red'), ['/gear/', '/gear/?color=red']);
    assert.deepEqual(marked(['/gear', '/men'], '/gear/'), ['/gear']);
});
