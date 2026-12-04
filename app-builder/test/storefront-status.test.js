'use strict';

const assert = require('node:assert/strict');
const { test } = require('node:test');
const { main } = require('../actions/storefront-status');

const STOREFRONT = 'https://senisstores.com/';
const SITEMAP = 'https://senisstores.com/sitemap.xml';

test('checks only the two fixed URLs and releases their response bodies', async (t) => {
    const cancelled = new Set();
    const fetch = t.mock.method(globalThis, 'fetch', async (url) => {
        const body = new ReadableStream({ cancel: () => cancelled.add(url) });
        const contentType = url === STOREFRONT ? 'Text/HTML; charset=utf-8' : 'application/xml';
        return new Response(body, { headers: { 'Content-Type': contentType } });
    });

    const result = await main({ url: 'https://example.invalid/' });

    assert.equal(result.healthy, true);
    assert.deepEqual(result.checks.map(({ name, status, issue }) => [name, status, issue]), [
        ['storefront', 200, null],
        ['sitemap', 200, null],
    ]);
    assert.deepEqual(fetch.mock.calls.map(({ arguments: [url] }) => url), [STOREFRONT, SITEMAP]);
    for (const { arguments: [, options] } of fetch.mock.calls) {
        assert.equal(options.redirect, 'manual');
        assert.ok(options.signal instanceof AbortSignal);
    }
    assert.deepEqual(cancelled, new Set([STOREFRONT, SITEMAP]));
});

test('reports a redirect and an HTML sitemap response as unhealthy', async (t) => {
    t.mock.method(globalThis, 'fetch', async (url) => {
        if (url === STOREFRONT) {
            return Response.redirect('https://example.invalid/', 302);
        }
        return new Response('<html>Unavailable</html>', { headers: { 'Content-Type': 'text/html' } });
    });

    const result = await main();

    assert.equal(result.healthy, false);
    assert.deepEqual(result.checks.map(({ status, issue }) => [status, issue]), [
        [302, 'unexpected-status'],
        [200, 'unexpected-content-type'],
    ]);
});

test('reports a timed-out request without a response status', async (t) => {
    t.mock.method(AbortSignal, 'timeout', () => AbortSignal.abort(new DOMException('Timed out', 'TimeoutError')));
    t.mock.method(globalThis, 'fetch', async (_url, { signal }) => signal.throwIfAborted());

    const result = await main();

    assert.equal(result.healthy, false);
    assert.deepEqual(result.checks.map(({ status, issue }) => [status, issue]), [
        [null, 'timeout'],
        [null, 'timeout'],
    ]);
});

test('reports network failures without exposing diagnostics', async (t) => {
    t.mock.method(globalThis, 'fetch', async () => {
        throw new TypeError('Internal transport details');
    });

    const result = await main();

    assert.equal(result.healthy, false);
    assert.deepEqual(result.checks.map(({ status, issue }) => [status, issue]), [
        [null, 'network-error'],
        [null, 'network-error'],
    ]);
    assert.doesNotMatch(JSON.stringify(result), /Internal transport details/);
});
