(function (window, $) {
    'use strict';

    var PING_INTERVAL_MS = 12000;
    var SYNC_LOCK_KEY = 'pos_offline_sync_lock_ts_' + (window.OfflineDB && window.OfflineDB.getScopeKey ? window.OfflineDB.getScopeKey() : 'default');
    var MAX_OFFLINE_DAYS = 7;

    var state = {
        status: navigator.onLine ? 'checking' : 'offline', // 'online' | 'offline' | 'syncing' | 'auth_required'
        pendingCount: 0,
        failedCount: 0,
        consecutivePingFailures: 0,
        lastPingAt: null,
        snapshotAt: null,
        firstOfflineAt: null,
        isSyncing: false,
        lastWarningShownAt: 0,
        swStatus: 'Checking...'
    };

    function registerServiceWorker() {
        if (!('serviceWorker' in navigator)) {
            state.swStatus = 'Unsupported Browser';
            return;
        }
        if (!window.isSecureContext) {
            state.swStatus = 'HTTPS Required (Currently HTTP)';
            return;
        }
        navigator.serviceWorker.register('/sw-pos.js', { scope: '/' }).then(function (reg) {
            state.swStatus = reg.active ? 'Ready (Offline Reload Active)' : 'Installing...';
            handleIdentitySwitch(reg);
            if (window.location.pathname.indexOf('/pos/create') === 0) {
                warmPosAssets(reg);
            }
            return navigator.serviceWorker.ready;
        }).then(function (readyReg) {
            if (readyReg) {
                state.swStatus = 'Ready (Offline Reload Active)';
                handleIdentitySwitch(readyReg);
                if (window.location.pathname.indexOf('/pos/create') === 0) {
                    warmPosAssets(readyReg);
                }
            }
        }).catch(function (err) {
            state.swStatus = 'Blocked (' + (err && err.message ? err.message : 'SSL/Security error') + ')';
            console.warn('POS Service Worker registration skipped:', err);
        });
    }

    function handleIdentitySwitch(reg) {
        if (!window.OfflineDB || !window.OfflineDB.getScopeKey) return;
        var currentScope = window.OfflineDB.getScopeKey();
        if (currentScope === 'b0_u0') return;
        var lastScope = window.localStorage.getItem('pos_last_identity_scope');
        if (lastScope && lastScope !== currentScope) {
            var target = (reg && (reg.active || reg.waiting || reg.installing)) || navigator.serviceWorker.controller;
            if (target) {
                target.postMessage({ type: 'CLEAR_POS_SHELL' });
            }
        }
        window.localStorage.setItem('pos_last_identity_scope', currentScope);
    }

    function warmPosAssets(reg) {
        var urls = [];
        $('script[src]').each(function () {
            var src = $(this).attr('src');
            if (src) urls.push(src);
        });
        $('link[rel="stylesheet"][href]').each(function () {
            var href = $(this).attr('href');
            if (href) urls.push(href);
        });
        var target = (reg && (reg.active || reg.waiting || reg.installing)) || navigator.serviceWorker.controller;
        if (target) {
            target.postMessage({
                type: 'WARM_POS_SHELL',
                shellUrl: '/pos/create',
                urls: urls
            });
        }
    }

    function getBaseUrl() {
        return (typeof base_path !== 'undefined' && base_path) ? base_path.replace(/\/$/, '') : '';
    }

    function getCsrfToken() {
        return $('meta[name="csrf-token"]').attr('content') || '';
    }

    function updateCsrfToken(newToken) {
        if (!newToken) return;
        $('meta[name="csrf-token"]').attr('content', newToken);
        $('input[name="_token"]').val(newToken);
        if (typeof $ !== 'undefined' && $.ajaxSetup) {
            $.ajaxSetup({
                headers: { 'X-CSRF-TOKEN': newToken }
            });
        }
    }

    function formatDateTime(isoStr) {
        if (!isoStr) return '-';
        try {
            var d = new Date(isoStr);
            if (isNaN(d.getTime())) return isoStr;
            return d.toLocaleString();
        } catch (e) {
            return isoStr;
        }
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function refreshCounts() {
        if (!window.OfflineDB) return Promise.resolve({ pending: 0, failed: 0 });
        return Promise.all([
            window.OfflineDB.getAll('offline_sales'),
            window.OfflineDB.getAll('offline_customers'),
            window.OfflineDB.getMeta('snapshot_at'),
            window.OfflineDB.getMeta('first_offline_at')
        ]).then(function (res) {
            var sales = res[0] || [];
            var custs = res[1] || [];
            state.snapshotAt = res[2];
            state.firstOfflineAt = res[3];

            var pending = 0;
            var failed = 0;
            var oldestPendingTs = null;

            sales.forEach(function (s) {
                if (s.status === 'pending' || s.status === 'syncing') {
                    pending++;
                    var ts = s.offline_created_at ? new Date(s.offline_created_at).getTime() : null;
                    if (ts && (!oldestPendingTs || ts < oldestPendingTs)) {
                        oldestPendingTs = ts;
                    }
                } else if (s.status === 'failed') {
                    failed++;
                    var fts = s.offline_created_at ? new Date(s.offline_created_at).getTime() : null;
                    if (fts && (!oldestPendingTs || fts < oldestPendingTs)) {
                        oldestPendingTs = fts;
                    }
                }
            });

            custs.forEach(function (c) {
                if (c.status === 'pending') pending++;
                else if (c.status === 'failed') failed++;
            });

            state.pendingCount = pending;
            state.failedCount = failed;

            if (oldestPendingTs && (!state.firstOfflineAt || oldestPendingTs < new Date(state.firstOfflineAt).getTime())) {
                state.firstOfflineAt = new Date(oldestPendingTs).toISOString();
            }

            renderCloudIndicators();
            checkSevenDayWarning();
            return { pending: pending, failed: failed };
        });
    }

    function getOfflineDays() {
        var ref = state.firstOfflineAt || state.snapshotAt;
        if (!ref) return 0;
        var diffMs = Date.now() - new Date(ref).getTime();
        return Math.max(0, diffMs / (1000 * 60 * 60 * 24));
    }

    function checkSevenDayWarning(forceToast) {
        var days = getOfflineDays();
        var shouldWarn = (state.status === 'offline' || state.pendingCount > 0 || state.failedCount > 0) && days >= MAX_OFFLINE_DAYS;

        var $banner = $('#pos_offline_7day_warning');
        if (shouldWarn) {
            var daysRounded = Math.floor(days);
            var msg = 'Warning: Offline mode/unsynced data is ' + daysRounded + ' day(s) old (7+ days). Do not clear browser data — please connect to the internet soon to sync your sales!';
            if ($banner.length) {
                $banner.find('.offline-7day-msg').text(msg);
                $banner.removeClass('hide').show();
            }
            if (forceToast || (Date.now() - state.lastWarningShownAt > 300000)) {
                state.lastWarningShownAt = Date.now();
                if (typeof toastr !== 'undefined') {
                    toastr.warning(msg, '7+ Days Offline Warning', { timeOut: 9000 });
                }
            }
        } else if ($banner.length) {
            $banner.addClass('hide').hide();
        }
    }

    function renderCloudIndicators() {
        var $btns = $('.offline-cloud-indicator');
        if (!$btns.length) return;

        var totalPending = state.pendingCount + state.failedCount;
        var iconClass = 'fas fa-cloud';
        var stateClass = 'is-online';
        var tooltip = 'Online • All sales synced';

        if (state.isSyncing || state.status === 'syncing') {
            stateClass = 'is-syncing';
            iconClass = 'fas fa-cloud-upload-alt';
            tooltip = 'Online • Syncing ' + totalPending + ' item(s)...';
        } else if (state.status === 'auth_required') {
            stateClass = 'is-warning';
            tooltip = 'Session expired • Sign in to sync ' + totalPending + ' pending sale(s)';
        } else if (state.status === 'offline') {
            stateClass = 'is-offline';
            tooltip = totalPending > 0
                ? 'Offline • ' + totalPending + ' sale(s) waiting to sync'
                : 'Offline • Ready for offline POS';
        } else if (state.failedCount > 0) {
            stateClass = 'is-error';
            tooltip = 'Online • ' + state.failedCount + ' sale(s) failed sync (click to view)';
        } else if (state.pendingCount > 0) {
            stateClass = 'is-syncing';
            tooltip = 'Online • ' + state.pendingCount + ' sale(s) pending sync';
        }

        $btns.each(function () {
            var $btn = $(this);
            $btn.removeClass('is-online is-offline is-syncing is-warning is-error').addClass(stateClass);
            $btn.find('i.cloud-status-icon').attr('class', iconClass + ' cloud-status-icon');

            var $badge = $btn.find('.offline-pending-badge');
            if (totalPending > 0) {
                $badge.text(totalPending).removeClass('hide').show();
            } else {
                $badge.text('0').addClass('hide').hide();
            }

            $btn.attr('title', tooltip).attr('data-original-title', tooltip);
        });
    }

    function pingServer(isRetry) {
        if (state.isSyncing) {
            return Promise.resolve({ ok: true });
        }

        if (!navigator.onLine) {
            state.consecutivePingFailures = 2;
            var wasOnlineNav = (state.status === 'online');
            state.status = 'offline';
            renderCloudIndicators();
            if (wasOnlineNav) {
                $(document).trigger('offline:connection-lost');
            }
            return Promise.resolve({ ok: false });
        }

        var controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        var timer = null;
        if (controller) {
            timer = setTimeout(function () {
                controller.abort();
            }, 6000);
        }

        var fetchOpts = {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        if (controller) {
            fetchOpts.signal = controller.signal;
        }

        return fetch(getBaseUrl() + '/pos/offline/ping', fetchOpts)
            .then(function (res) {
                if (timer) clearTimeout(timer);
                if (res.status === 401 || res.status === 419) {
                    state.consecutivePingFailures = 0;
                    state.status = 'auth_required';
                    renderCloudIndicators();
                    return { ok: false, authRequired: true };
                }
                if (res.redirected && res.url && res.url.indexOf('/login') !== -1) {
                    state.consecutivePingFailures = 0;
                    state.status = 'auth_required';
                    renderCloudIndicators();
                    return { ok: false, authRequired: true };
                }
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                return res.json().then(function (data) {
                    if (data && data.ok) {
                        var wasOffline = (state.status === 'offline' || state.status === 'auth_required');
                        state.consecutivePingFailures = 0;
                        state.status = 'online';
                        state.lastPingAt = new Date().toISOString();
                        updateCsrfToken(data.csrf_token);
                        renderCloudIndicators();

                        if (wasOffline) {
                            $(document).trigger('offline:connection-restored');
                        }
                        if (!state.isSyncing && state.pendingCount > 0) {
                            syncNow(false);
                        }
                        return { ok: true, data: data };
                    }
                    throw new Error('Invalid ping response');
                });
            })
            .catch(function () {
                if (timer) clearTimeout(timer);
                state.consecutivePingFailures = (state.consecutivePingFailures || 0) + 1;

                // Avoid false flicker on a single slow local/busy response when browser still reports online
                if (navigator.onLine && !isRetry && state.status === 'online' && state.consecutivePingFailures < 2) {
                    setTimeout(function () {
                        pingServer(true);
                    }, 1200);
                    return { ok: false, retrying: true };
                }

                var wasOnline = (state.status === 'online');
                state.status = 'offline';
                if (window.OfflineDB && !state.firstOfflineAt) {
                    var nowIso = new Date().toISOString();
                    state.firstOfflineAt = nowIso;
                    window.OfflineDB.setMeta('first_offline_at', nowIso);
                }
                renderCloudIndicators();
                checkSevenDayWarning(false);
                if (wasOnline) {
                    $(document).trigger('offline:connection-lost');
                }
                return { ok: false };
            });
    }

    function acquireSyncLock() {
        var now = Date.now();
        var lockTs = parseInt(window.localStorage.getItem(SYNC_LOCK_KEY) || '0', 10);
        if (lockTs && (now - lockTs) < 30000) {
            return false;
        }
        window.localStorage.setItem(SYNC_LOCK_KEY, String(now));
        return true;
    }

    function releaseSyncLock() {
        window.localStorage.removeItem(SYNC_LOCK_KEY);
    }

    function postJson(url, bodyObj) {
        return fetch(getBaseUrl() + url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(bodyObj)
        }).then(function (res) {
            if (res.status === 401 || res.status === 419) {
                var err = new Error('AUTH_REQUIRED');
                err.code = res.status;
                throw err;
            }
            return res.json().then(function (data) {
                if (!res.ok || !data.success) {
                    var msg = (data && data.msg) ? data.msg : ('HTTP ' + res.status);
                    throw new Error(msg);
                }
                return data;
            });
        });
    }

    function syncNow(manualTrigger) {
        if (!window.OfflineDB) return Promise.resolve();
        if (state.isSyncing) return Promise.resolve();
        if (state.status === 'offline' && !manualTrigger) return Promise.resolve();

        if (!acquireSyncLock()) {
            return Promise.resolve();
        }

        state.isSyncing = true;
        state.status = 'syncing';
        renderCloudIndicators();

        var syncedSalesCount = 0;
        var failedSalesCount = 0;
        var negativeStockList = [];
        var authBlocked = false;

        return refreshCounts().then(function () {
            return Promise.all([
                window.OfflineDB.getAll('offline_customers'),
                window.OfflineDB.getAll('offline_sales')
            ]);
        }).then(function (res) {
            var customers = (res[0] || []).filter(function (c) {
                return c.status === 'pending' || (manualTrigger && c.status === 'failed');
            });
            var sales = (res[1] || []).filter(function (s) {
                return s.status === 'pending' || (manualTrigger && s.status === 'failed');
            }).sort(function (a, b) {
                return new Date(a.offline_created_at || 0) - new Date(b.offline_created_at || 0);
            });

            if (customers.length === 0 && sales.length === 0) {
                return null;
            }

            // 1. Sync pending customers sequentially
            var chain = Promise.resolve();
            customers.forEach(function (cust) {
                chain = chain.then(function () {
                    if (authBlocked) return;
                    return postJson('/pos/offline/sync-customer', cust.payload)
                        .then(function (resp) {
                            cust.status = 'synced';
                            cust.server_id = resp.data ? resp.data.id : null;
                            cust.synced_at = new Date().toISOString();
                            cust.error = null;
                            return window.OfflineDB.putItem('offline_customers', cust);
                        })
                        .catch(function (err) {
                            if (err && err.message === 'AUTH_REQUIRED') {
                                authBlocked = true;
                                return;
                            }
                            cust.status = 'failed';
                            cust.error = err ? err.message : 'Customer sync failed';
                            return window.OfflineDB.putItem('offline_customers', cust);
                        });
                });
            });

            // 2. Sync pending sales sequentially (FIFO)
            sales.forEach(function (sale) {
                chain = chain.then(function () {
                    if (authBlocked) return;

                    var reqPayload = {
                        offline_sale_uuid: sale.offline_sale_uuid,
                        offline_invoice_no: sale.offline_invoice_no,
                        offline_created_at: sale.offline_created_at,
                        device_id: sale.device_id,
                        offline_contact_uuid: sale.offline_contact_uuid || null,
                        payload: sale.payload
                    };

                    var attachCustPromise = Promise.resolve();
                    if (sale.offline_contact_uuid) {
                        attachCustPromise = window.OfflineDB.getByKey('offline_customers', sale.offline_contact_uuid)
                            .then(function (cRec) {
                                if (cRec) {
                                    if (cRec.server_id) {
                                        reqPayload.payload.contact_id = cRec.server_id;
                                    } else if (cRec.payload) {
                                        reqPayload.offline_customer = cRec.payload;
                                    }
                                }
                            });
                    }

                    return attachCustPromise.then(function () {
                        return postJson('/pos/offline/sync-sale', reqPayload);
                    }).then(function (resp) {
                        syncedSalesCount++;
                        sale.status = 'synced';
                        sale.server_transaction_id = resp.transaction_id || null;
                        sale.server_invoice_no = resp.invoice_no || null;
                        sale.has_negative_stock = !!resp.has_negative_stock;
                        sale.negative_stock_items = resp.negative_stock_items || [];
                        sale.synced_at = new Date().toISOString();
                        sale.error = null;

                        if (sale.has_negative_stock && sale.negative_stock_items.length) {
                            negativeStockList = negativeStockList.concat(sale.negative_stock_items);
                        }

                        var p1 = window.OfflineDB.putItem('offline_sales', sale);
                        var p2 = Promise.resolve();
                        if (sale.is_suspend) {
                            p2 = window.OfflineDB.getByKey('offline_kots', sale.offline_sale_uuid).then(function (kot) {
                                if (kot) {
                                    kot.status = 'synced';
                                    kot.server_transaction_id = resp.transaction_id || null;
                                    kot.server_invoice_no = resp.invoice_no || null;
                                    return window.OfflineDB.putItem('offline_kots', kot);
                                }
                            });
                        }
                        return Promise.all([p1, p2]);
                    }).catch(function (err) {
                        if (err && err.message === 'AUTH_REQUIRED') {
                            authBlocked = true;
                            return;
                        }
                        failedSalesCount++;
                        sale.status = 'failed';
                        sale.retry_count = (sale.retry_count || 0) + 1;
                        sale.error = err ? err.message : 'Sync failed';
                        return window.OfflineDB.putItem('offline_sales', sale);
                    });
                });
            });

            return chain;
        }).then(function () {
            state.isSyncing = false;
            releaseSyncLock();

            if (authBlocked) {
                state.status = 'auth_required';
            } else {
                state.status = 'online';
            }

            return refreshCounts().then(function () {
                if (state.pendingCount === 0 && state.failedCount === 0) {
                    state.firstOfflineAt = null;
                    window.OfflineDB.setMeta('first_offline_at', null);
                }
                checkSevenDayWarning(false);

                if (syncedSalesCount > 0 && typeof toastr !== 'undefined') {
                    toastr.success('Synced ' + syncedSalesCount + ' offline sale(s) to server!');
                }
                if (negativeStockList.length > 0 && typeof toastr !== 'undefined') {
                    toastr.warning(
                        negativeStockList.length + ' item(s) went into negative stock after offline sync. Click the Cloud icon to review & adjust stock.',
                        'Negative Stock Alert',
                        { timeOut: 10000 }
                    );
                }
                if (failedSalesCount > 0 && typeof toastr !== 'undefined') {
                    toastr.error(failedSalesCount + ' offline sale(s) failed to sync. Click the Cloud icon to inspect.');
                }

                if ($('#offlineSyncModal').hasClass('in')) {
                    renderSyncModalContent();
                }

                $(document).trigger('offline:sync-completed', [{
                    synced: syncedSalesCount,
                    failed: failedSalesCount,
                    negativeStock: negativeStockList
                }]);
            });
        }).catch(function () {
            state.isSyncing = false;
            releaseSyncLock();
            renderCloudIndicators();
        });
    }

    function renderSyncModalContent() {
        var $modal = $('#offlineSyncModal');
        if (!$modal.length || !window.OfflineDB) return;

        var statusBadge = '<span class="label label-success">Online & Synced</span>';
        if (state.status === 'offline') {
            statusBadge = '<span class="label label-default">Offline</span>';
        } else if (state.status === 'syncing' || state.isSyncing) {
            statusBadge = '<span class="label label-info">Syncing...</span>';
        } else if (state.status === 'auth_required') {
            statusBadge = '<span class="label label-warning">Session Expired (Sign In Required)</span>';
        } else if (state.failedCount > 0) {
            statusBadge = '<span class="label label-danger">Sync Attention Needed</span>';
        }

        $modal.find('#offline-modal-status-badge').html(statusBadge);
        $modal.find('#offline-modal-snapshot-time').text(formatDateTime(state.snapshotAt));
        $modal.find('#offline-modal-days').text(Math.floor(getOfflineDays()) + ' day(s)');
        $modal.find('#offline-modal-sw-status').text(state.swStatus || '-');

        if (state.status === 'auth_required') {
            $modal.find('#offline-auth-alert').removeClass('hide').show();
        } else {
            $modal.find('#offline-auth-alert').addClass('hide').hide();
        }

        window.OfflineDB.getAll('offline_sales').then(function (sales) {
            sales.sort(function (a, b) {
                return new Date(b.offline_created_at || 0) - new Date(a.offline_created_at || 0);
            });

            var pendingRows = '';
            var syncedRows = '';

            sales.forEach(function (s) {
                var negBadge = s.has_negative_stock
                    ? ' <span class="label label-warning" title="Stock went negative during sync">Negative Stock</span>'
                    : '';

                if (s.status !== 'synced') {
                    var badge = s.status === 'failed'
                        ? '<span class="label label-danger">Failed</span>'
                        : '<span class="label label-warning">Pending</span>';
                    var errText = s.error ? '<br><small class="text-danger">' + escapeHtml(s.error) + '</small>' : '';
                    pendingRows += '<tr>' +
                        '<td><strong>' + escapeHtml(s.offline_invoice_no) + '</strong>' + (s.is_suspend ? ' <span class="label label-info">Suspended</span>' : '') + '</td>' +
                        '<td>' + escapeHtml(s.customer_name || 'Walk-In') + '</td>' +
                        '<td>' + escapeHtml(s.final_total) + '</td>' +
                        '<td>' + escapeHtml(formatDateTime(s.offline_created_at)) + '</td>' +
                        '<td>' + badge + errText + '</td>' +
                        '<td>' +
                            '<button type="button" class="btn btn-xs btn-default offline-reprint-btn" data-uuid="' + escapeHtml(s.offline_sale_uuid) + '" title="Reprint Receipt"><i class="fa fa-print"></i></button>' +
                        '</td>' +
                        '</tr>';
                } else {
                    syncedRows += '<tr>' +
                        '<td>' + escapeHtml(s.offline_invoice_no) + '</td>' +
                        '<td><strong>' + escapeHtml(s.server_invoice_no || '-') + '</strong>' + negBadge + '</td>' +
                        '<td>' + escapeHtml(s.customer_name || 'Walk-In') + '</td>' +
                        '<td>' + escapeHtml(s.final_total) + '</td>' +
                        '<td>' + escapeHtml(formatDateTime(s.synced_at)) + '</td>' +
                        '</tr>';
                }
            });

            $modal.find('#offline-pending-tbody').html(
                pendingRows || '<tr><td colspan="6" class="text-center text-muted">No pending offline sales.</td></tr>'
            );
            $modal.find('#offline-synced-tbody').html(
                syncedRows || '<tr><td colspan="5" class="text-center text-muted">No offline synced sales in local history yet.</td></tr>'
            );
        });

        // Load server sync logs & negative stock report when online
        if (state.status === 'online') {
            fetch(getBaseUrl() + '/pos/offline/logs', {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res || !res.success) return;
                var rows = '';
                (res.logs || []).forEach(function (log) {
                    var negHtml = '-';
                    if (log.has_negative_stock && Array.isArray(log.negative_stock_details)) {
                        negHtml = log.negative_stock_details.map(function (item) {
                            return '<span class="label label-danger">' + escapeHtml(item.product_name) + ' (' + item.current_qty + ')</span>';
                        }).join(' ');
                    }
                    rows += '<tr>' +
                        '<td>' + escapeHtml(log.offline_invoice_no || '-') + '</td>' +
                        '<td><strong>' + escapeHtml(log.server_invoice_no || '-') + '</strong></td>' +
                        '<td>' + escapeHtml(log.device_id || '-') + '</td>' +
                        '<td><span class="label label-' + (log.status === 'synced' ? 'success' : 'danger') + '">' + escapeHtml(log.status) + '</span></td>' +
                        '<td>' + negHtml + '</td>' +
                        '<td>' + escapeHtml(formatDateTime(log.synced_at || log.created_at)) + '</td>' +
                        '</tr>';
                });
                $modal.find('#offline-server-logs-tbody').html(
                    rows || '<tr><td colspan="6" class="text-center text-muted">No server offline sync logs yet.</td></tr>'
                );
            }).catch(function () {});
        }
    }

    function bindUiEvents() {
        $(document).on('click', '.offline-cloud-indicator', function (e) {
            e.preventDefault();
            refreshCounts().then(function () {
                renderSyncModalContent();
                $('#offlineSyncModal').modal('show');
            });
        });

        $(document).on('click', '#offline-sync-now-btn', function () {
            pingServer().then(function (res) {
                if (res && res.ok) {
                    syncNow(true);
                } else if (res && res.authRequired) {
                    renderSyncModalContent();
                    if (typeof toastr !== 'undefined') {
                        toastr.warning('Session expired. Please sign in first, then click Sync Now.');
                    }
                } else if (typeof toastr !== 'undefined') {
                    toastr.warning('Still offline. Sales are safely stored and will auto-sync when internet returns.');
                }
            });
        });

        $(document).on('click', '#offline-refresh-cache-btn', function () {
            if (window.OfflinePOS && typeof window.OfflinePOS.refreshBootstrap === 'function') {
                window.OfflinePOS.refreshBootstrap(true);
            } else {
                fetch(getBaseUrl() + '/pos/offline/bootstrap', { credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data && data.success && window.OfflineDB) {
                            return window.OfflineDB.setMeta('bootstrap', data).then(function () {
                                return window.OfflineDB.setMeta('snapshot_at', data.snapshot_at);
                            }).then(function () {
                                if (typeof toastr !== 'undefined') toastr.success('Offline POS cache updated.');
                                refreshCounts();
                                renderSyncModalContent();
                            });
                        }
                    }).catch(function () {
                        if (typeof toastr !== 'undefined') toastr.error('Cannot refresh cache while offline.');
                    });
            }
        });

        $(document).on('click', '.offline-reprint-btn', function () {
            var uuid = $(this).data('uuid');
            if (!uuid || !window.OfflineDB) return;
            window.OfflineDB.getByKey('offline_sales', uuid).then(function (sale) {
                if (!sale || !sale.receipt_snapshot) {
                    if (typeof toastr !== 'undefined') toastr.warning('No receipt snapshot found for this sale.');
                    return;
                }
                if (window.OfflinePOS && typeof window.OfflinePOS.printOfflineReceipt === 'function') {
                    window.OfflinePOS.printOfflineReceipt(sale.receipt_snapshot);
                } else if (sale.receipt_snapshot.html_content) {
                    $('#receipt_section').html(sale.receipt_snapshot.html_content);
                    if (typeof $('#receipt_section').printThis === 'function') {
                        $('#receipt_section').printThis();
                    } else if (typeof __print_receipt === 'function') {
                        __print_receipt('receipt_section');
                    } else {
                        window.print();
                    }
                }
            });
        });

        $(document).on('click', 'a[href*="/logout"]', function () {
            if (navigator.serviceWorker && navigator.serviceWorker.controller) {
                navigator.serviceWorker.controller.postMessage({ type: 'CLEAR_POS_SHELL' });
            }
        });

        window.addEventListener('online', function () {
            pingServer();
        });
        window.addEventListener('offline', function () {
            state.status = 'offline';
            if (window.OfflineDB && !state.firstOfflineAt) {
                var nowIso = new Date().toISOString();
                state.firstOfflineAt = nowIso;
                window.OfflineDB.setMeta('first_offline_at', nowIso);
            }
            renderCloudIndicators();
            checkSevenDayWarning(false);
            $(document).trigger('offline:connection-lost');
        });
    }

    $(document).ready(function () {
        registerServiceWorker();
        bindUiEvents();
        refreshCounts().then(function () {
            pingServer();
        });
        setInterval(pingServer, PING_INTERVAL_MS);
    });

    window.OfflineSync = {
        getState: function () { return state; },
        isOnline: function () { return state.status === 'online' || state.status === 'syncing'; },
        isOffline: function () { return state.status === 'offline'; },
        pingServer: pingServer,
        syncNow: syncNow,
        refreshCounts: refreshCounts,
        checkSevenDayWarning: checkSevenDayWarning,
        renderCloudIndicators: renderCloudIndicators
    };
})(window, jQuery);
