const SW_VERSION = 'pharmacy-pos-offline-v1.0.0';
const SHELL_CACHE = 'pos-shell-' + SW_VERSION;
const ASSET_CACHE = 'pos-assets-' + SW_VERSION;

const PRECACHE_ASSETS = [
    '/js/offline-db.js',
    '/js/offline-sync.js',
    '/js/offline-pos.js',
    '/img/default.png',
    '/audio/success.mp3',
    '/audio/error.mp3',
    '/audio/warning.mp3'
];

self.addEventListener('install', function (event) {
    event.waitUntil(
        Promise.all([
            caches.open(SHELL_CACHE).then(function (shellCache) {
                return fetch('/pos/create', { credentials: 'same-origin' })
                    .then(function (response) {
                        if (response && response.ok && !response.redirected) {
                            return shellCache.put('/pos/create', response.clone());
                        }
                    })
                    .catch(function () {});
            }),
            caches.open(ASSET_CACHE).then(function (assetCache) {
                return Promise.all(
                    PRECACHE_ASSETS.map(function (url) {
                        return fetch(url, { credentials: 'same-origin' })
                            .then(function (response) {
                                if (response && response.ok) {
                                    return assetCache.put(url, response.clone());
                                }
                            })
                            .catch(function () {});
                    })
                );
            })
        ]).then(function () {
            return self.skipWaiting();
        })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(
                keys.map(function (key) {
                    if (key !== SHELL_CACHE && key !== ASSET_CACHE && key.indexOf('pos-') === 0) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(function () {
            return self.clients.claim();
        })
    );
});

self.addEventListener('message', function (event) {
    if (!event.data) {
        return;
    }

    if (event.data.type === 'CLEAR_POS_SHELL') {
        if (event.waitUntil) {
            event.waitUntil(caches.delete(SHELL_CACHE));
        } else {
            caches.delete(SHELL_CACHE);
        }
        return;
    }

    if (event.data.type !== 'WARM_POS_SHELL') {
        return;
    }

    var urls = Array.isArray(event.data.urls) ? event.data.urls : [];
    var tasks = [];

    if (event.data.shellUrl) {
        tasks.push(
            caches.open(SHELL_CACHE).then(function (shellCache) {
                return fetch(event.data.shellUrl, { credentials: 'same-origin' })
                    .then(function (res) {
                        if (res && res.ok && !res.redirected) {
                            return shellCache.put('/pos/create', res.clone());
                        }
                    })
                    .catch(function () {});
            })
        );
    }

    if (urls.length > 0) {
        tasks.push(
            caches.open(ASSET_CACHE).then(function (assetCache) {
                return Promise.all(
                    urls.map(function (u) {
                        return fetch(u, { credentials: 'same-origin' })
                            .then(function (res) {
                                if (res && res.ok) {
                                    return assetCache.put(u, res.clone());
                                }
                            })
                            .catch(function () {});
                    })
                );
            })
        );
    }

    if (event.waitUntil) {
        event.waitUntil(Promise.all(tasks));
    }
});

function fetchWithTimeout(request, ms) {
    return new Promise(function (resolve, reject) {
        var done = false;
        var timer = setTimeout(function () {
            if (!done) {
                done = true;
                reject(new Error('timeout'));
            }
        }, ms);

        fetch(request).then(function (response) {
            if (!done) {
                done = true;
                clearTimeout(timer);
                resolve(response);
            }
        }).catch(function (err) {
            if (!done) {
                done = true;
                clearTimeout(timer);
                reject(err);
            }
        });
    });
}

function isStaticAsset(url) {
    if (/\.(js|css|woff2?|ttf|eot|svg|png|jpe?g|gif|webp|ico|mp3|ogg)(\?.*)?$/i.test(url.pathname + url.search)) {
        return true;
    }
    if (url.pathname.indexOf('/uploads/') === 0 || url.pathname.indexOf('/img/') === 0 || url.pathname.indexOf('/fonts/') === 0) {
        return true;
    }
    return false;
}

self.addEventListener('fetch', function (event) {
    var req = event.request;
    if (req.method !== 'GET') {
        return;
    }

    var url = new URL(req.url);

    // Never intercept offline sync / ping / bootstrap endpoints
    if (url.pathname.indexOf('/pos/offline/') === 0) {
        return;
    }

    // POS page HTML shell: Network first with fast timeout, fallback to cached /pos/create
    if (req.mode === 'navigate' && url.origin === self.location.origin && url.pathname.indexOf('/pos/create') === 0) {
        event.respondWith(
            fetchWithTimeout(req, 2500)
                .then(function (response) {
                    if (response && response.ok && !response.redirected) {
                        var copy = response.clone();
                        caches.open(SHELL_CACHE).then(function (cache) {
                            cache.put('/pos/create', copy);
                        });
                    }
                    return response;
                })
                .catch(function () {
                    return caches.match('/pos/create', { ignoreSearch: true, ignoreVary: true }).then(function (cached) {
                        if (cached) {
                            return cached;
                        }
                        return caches.match(req, { ignoreSearch: true, ignoreVary: true }).then(function (reqCached) {
                            if (reqCached) {
                                return reqCached;
                            }
                            return new Response(
                                '<!DOCTYPE html><html><body style="font-family:sans-serif;padding:24px;"><h3>Offline POS Shell Not Cached Yet</h3><p>Please connect online once and open <b>/pos/create</b> to cache the POS screen for offline use.</p></body></html>',
                                { status: 503, headers: { 'Content-Type': 'text/html' } }
                            );
                        });
                    });
                })
        );
        return;
    }

    // Same-origin static assets & CDN scripts/styles
    var isCdn = url.origin === 'https://cdnjs.cloudflare.com';
    if ((url.origin === self.location.origin && isStaticAsset(url)) || isCdn) {
        var isAppJs = url.origin === self.location.origin && /\/js\/(offline-.*|pos|restaurant)\.js$/i.test(url.pathname);
        if (isAppJs) {
            event.respondWith(
                caches.open(ASSET_CACHE).then(function (cache) {
                    return fetchWithTimeout(req, 1800)
                        .then(function (networkRes) {
                            if (networkRes && networkRes.ok) {
                                cache.put(req, networkRes.clone());
                            }
                            return networkRes;
                        })
                        .catch(function () {
                            return cache.match(req, { ignoreVary: true }).then(function (cached) {
                                if (cached) return cached;
                                return cache.match(url.pathname, { ignoreVary: true }).then(function (byPath) {
                                    return byPath || Response.error();
                                });
                            });
                        });
                })
            );
            return;
        }
        event.respondWith(
            caches.open(ASSET_CACHE).then(function (cache) {
                return cache.match(req, { ignoreVary: true }).then(function (cached) {
                    if (cached) {
                        // Refresh in background when online
                        fetch(req).then(function (fresh) {
                            if (fresh && fresh.ok) {
                                cache.put(req, fresh.clone());
                            }
                        }).catch(function () {});
                        return cached;
                    }

                    return fetch(req).then(function (networkRes) {
                        if (networkRes && networkRes.ok) {
                            cache.put(req, networkRes.clone());
                        }
                        return networkRes;
                    }).catch(function () {
                        return cache.match(url.pathname, { ignoreVary: true }).then(function (byPath) {
                            return byPath || Response.error();
                        });
                    });
                });
            })
        );
    }
});
