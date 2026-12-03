'use strict';

const test = require('node:test');
const assert = require('node:assert/strict');

const { load } = require('./helpers/harness.js');

/**
 * #3020: the search overlay and search page announce a result count through
 * the #proud-search-status live region (WCAG 4.1.3).
 */

function setup(options) {
  const opts = options || {};
  const settings = opts.settings || {};
  const ctx = load({
    settings,
    bodyClasses: opts.bodyClasses || ['search-active'],
    withAngular: opts.withAngular !== false,
    i18n: opts.i18n,
  });
  ctx.setFor('#wrapper-search').liCount = opts.liCount === undefined ? 3 : opts.liCount;
  ctx.setFor('#proud-search-input').value = opts.input === undefined ? 'trash' : opts.input;
  ctx.Proud.behaviors.proud_search.attach(ctx.sandbox.document, settings);
  ctx.status = ctx.setFor('#proud-search-status');
  // Fire pending, uncleared timers with the given delay.
  ctx.fire = (delay) => {
    ctx.timers
      .filter((t) => t.delay === delay && !t.fired && !t.cleared)
      .forEach((t) => {
        t.fired = true;
        t.fn();
      });
  };
  return ctx;
}

test('announces the count 750ms after a completed search, not before', () => {
  const ctx = setup();
  ctx.rootScope.broadcast('search-change-complete', 'trash');

  assert.equal(ctx.status.textCalls.length, 0);
  assert.equal(ctx.timers.filter((t) => t.delay === 750).length, 1);

  ctx.fire(750);
  assert.deepEqual(ctx.status.textCalls, ['3 suggestions for “trash”']);
});

test('uses none / one / other forms', () => {
  const cases = [
    [0, 'No suggestions for “trash”'],
    [1, '1 suggestion for “trash”'],
    [5, '5 suggestions for “trash”'],
  ];
  cases.forEach(([count, expected]) => {
    const ctx = setup({ liCount: count });
    ctx.rootScope.broadcast('search-change-complete', 'trash');
    ctx.fire(750);
    assert.equal(ctx.status.text(), expected);
  });
});

test('uses translated strings from proudSearchI18n', () => {
  const ctx = setup({
    liCount: 2,
    i18n: { none: 'N %s', one: 'O %1$s %2$s', other: 'M %1$s %2$s' },
  });
  ctx.rootScope.broadcast('search-change-complete', 'trash');
  ctx.fire(750);
  assert.equal(ctx.status.text(), 'M 2 trash');
});

test('three quick completions announce once, for the last term', () => {
  const ctx = setup({ input: 'abc' });
  ctx.rootScope.broadcast('search-change-complete', 'a');
  ctx.rootScope.broadcast('search-change-complete', 'ab');
  ctx.rootScope.broadcast('search-change-complete', 'abc');
  ctx.fire(750);

  assert.deepEqual(ctx.status.textCalls, ['3 suggestions for “abc”']);
});

test('a late response for an old term is skipped', () => {
  const ctx = setup({ input: 'newer' });
  ctx.rootScope.broadcast('search-change-complete', 'older');
  ctx.fire(750);

  assert.equal(ctx.status.textCalls.length, 0);
});

test('search-change empties the region and cancels a pending announcement', () => {
  const ctx = setup();
  ctx.rootScope.broadcast('search-change-complete', 'trash');
  ctx.rootScope.broadcast('search-change');
  ctx.fire(750);

  assert.deepEqual(ctx.status.textCalls, ['']);
});

test('no announcement when the overlay is closed', () => {
  const ctx = setup({ bodyClasses: [] });
  ctx.rootScope.broadcast('search-change-complete', 'trash');
  ctx.fire(750);

  assert.equal(ctx.status.textCalls.length, 0);
});

test('a term containing $& is inserted literally', () => {
  const ctx = setup({ input: 'a$&b', liCount: 2 });
  ctx.rootScope.broadcast('search-change-complete', 'a$&b');
  ctx.fire(750);

  assert.equal(ctx.status.text(), '2 suggestions for “a$&b”');
});

test('does nothing without an Angular injector', () => {
  const ctx = setup({ withAngular: false });
  ctx.rootScope.broadcast('search-change-complete', 'trash');
  ctx.fire(750);

  assert.equal(ctx.status.textCalls.length, 0);
});

test('search page writes page_status after 1000ms', () => {
  const ctx = setup({
    bodyClasses: ['search-site'],
    settings: { proud_search: { global: { page_status: '4 results for “x”' } } },
  });

  assert.equal(ctx.status.textCalls.length, 0);
  ctx.fire(1000);
  assert.deepEqual(ctx.status.textCalls, ['4 results for “x”']);
});

test('page_status is ignored off the search page', () => {
  const ctx = setup({
    bodyClasses: [],
    settings: { proud_search: { global: { page_status: 'x' } } },
  });
  ctx.fire(1000);
  assert.equal(ctx.status.textCalls.length, 0);
});

test('nothing is announced on the search page when page_status is unset', () => {
  const ctx = setup({
    bodyClasses: ['search-site'],
    settings: { proud_search: { global: { search_term: 'x' } } },
  });
  ctx.fire(1000);
  assert.equal(ctx.status.textCalls.length, 0);
});

test('announcements never move focus', () => {
  const ctx = setup({ settings: { proud_search: { global: { page_status: 'x' } } }, bodyClasses: ['search-active', 'search-site'] });
  ctx.rootScope.broadcast('search-change-complete', 'trash');
  ctx.fire(750);
  ctx.fire(1000);

  assert.equal(ctx.setFor('#proud-search-input').focusCount, 0);
  assert.equal(ctx.setFor('#proud-search-status').focusCount, 0);
});
