'use strict';

const REQUEST_TIMEOUT_MS = 7000;
const ENDPOINTS = [
    {
        name: 'storefront',
        url: 'https://senisstores.com/',
        mediaTypes: ['text/html'],
    },
    {
        name: 'sitemap',
        url: 'https://senisstores.com/sitemap.xml',
        mediaTypes: ['application/xml', 'text/xml'],
    },
];

async function checkEndpoint({ name, url, mediaTypes }) {
    const started = performance.now();
    const signal = AbortSignal.timeout(REQUEST_TIMEOUT_MS);
    let status = null;
    let issue = null;

    try {
        const response = await fetch(url, {
            headers: { Accept: mediaTypes.join(', ') },
            redirect: 'manual',
            signal,
        });
        status = response.status;
        const mediaType = response.headers.get('content-type')
            ?.split(';', 1)[0].trim().toLowerCase();

        if (status !== 200) {
            issue = 'unexpected-status';
        } else if (!mediaTypes.includes(mediaType)) {
            issue = 'unexpected-content-type';
        }

        // The check only needs response headers. Release the body stream.
        await response.body?.cancel().catch(() => {});
    } catch {
        issue = signal.aborted ? 'timeout' : 'network-error';
    }

    return { name, url, status, issue, durationMs: Math.round(performance.now() - started) };
}

exports.main = async function main() {
    const checkedAt = new Date().toISOString();
    const checks = await Promise.all(ENDPOINTS.map(checkEndpoint));

    return {
        checkedAt,
        healthy: checks.every(({ issue }) => issue === null),
        checks,
    };
};
