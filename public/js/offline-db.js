(function (window) {
    'use strict';

    var DB_VERSION = 1;
    var dbPromise = null;
    var openedDbName = null;

    function getScopeKey() {
        var b = (window.APP && window.APP.BUSINESS_ID) ? String(window.APP.BUSINESS_ID) : '0';
        var u = (window.APP && window.APP.USER_ID) ? String(window.APP.USER_ID) : '0';
        return 'b' + b + '_u' + u;
    }

    function getDbName() {
        return 'pharmacy_pos_offline_db_' + getScopeKey();
    }

    function openDB() {
        var targetName = getDbName();
        if (dbPromise && openedDbName === targetName) {
            return dbPromise;
        }
        openedDbName = targetName;
        dbPromise = new Promise(function (resolve, reject) {
            if (!window.indexedDB) {
                reject(new Error('IndexedDB is not supported in this browser.'));
                return;
            }
            var request = window.indexedDB.open(targetName, DB_VERSION);
            request.onupgradeneeded = function (event) {
                var db = event.target.result;
                if (!db.objectStoreNames.contains('meta')) {
                    db.createObjectStore('meta', { keyPath: 'key' });
                }
                if (!db.objectStoreNames.contains('products')) {
                    db.createObjectStore('products', { keyPath: 'variation_id' });
                }
                if (!db.objectStoreNames.contains('customers')) {
                    db.createObjectStore('customers', { keyPath: 'local_key' });
                }
                if (!db.objectStoreNames.contains('offline_customers')) {
                    db.createObjectStore('offline_customers', { keyPath: 'offline_contact_uuid' });
                }
                if (!db.objectStoreNames.contains('offline_sales')) {
                    db.createObjectStore('offline_sales', { keyPath: 'offline_sale_uuid' });
                }
                if (!db.objectStoreNames.contains('offline_kots')) {
                    db.createObjectStore('offline_kots', { keyPath: 'offline_sale_uuid' });
                }
            };
            request.onsuccess = function (event) {
                resolve(event.target.result);
            };
            request.onerror = function (event) {
                reject(event.target.error || new Error('Failed to open IndexedDB'));
            };
        });
        return dbPromise;
    }

    function txStore(storeName, mode, fn) {
        return openDB().then(function (db) {
            return new Promise(function (resolve, reject) {
                var tx = db.transaction(storeName, mode);
                var store = tx.objectStore(storeName);
                var req;
                try {
                    req = fn(store, tx);
                } catch (err) {
                    reject(err);
                    return;
                }
                tx.oncomplete = function () {
                    resolve(req && req.result !== undefined ? req.result : undefined);
                };
                tx.onerror = function () {
                    reject(tx.error || new Error('IndexedDB transaction failed'));
                };
                tx.onabort = function () {
                    reject(tx.error || new Error('IndexedDB transaction aborted'));
                };
            });
        });
    }

    function getAll(storeName) {
        return openDB().then(function (db) {
            return new Promise(function (resolve, reject) {
                var tx = db.transaction(storeName, 'readonly');
                var store = tx.objectStore(storeName);
                var req = store.getAll();
                req.onsuccess = function () {
                    resolve(req.result || []);
                };
                req.onerror = function () {
                    reject(req.error);
                };
            });
        });
    }

    function getByKey(storeName, key) {
        return openDB().then(function (db) {
            return new Promise(function (resolve, reject) {
                var tx = db.transaction(storeName, 'readonly');
                var store = tx.objectStore(storeName);
                var req = store.get(key);
                req.onsuccess = function () {
                    resolve(req.result || null);
                };
                req.onerror = function () {
                    reject(req.error);
                };
            });
        });
    }

    function putItem(storeName, item) {
        return txStore(storeName, 'readwrite', function (store) {
            return store.put(item);
        });
    }

    function deleteItem(storeName, key) {
        return txStore(storeName, 'readwrite', function (store) {
            return store.delete(key);
        });
    }

    function clearAndBulkPut(storeName, items) {
        return openDB().then(function (db) {
            return new Promise(function (resolve, reject) {
                var tx = db.transaction(storeName, 'readwrite');
                var store = tx.objectStore(storeName);
                store.clear();
                for (var i = 0; i < items.length; i++) {
                    store.put(items[i]);
                }
                tx.oncomplete = function () {
                    resolve(true);
                };
                tx.onerror = function () {
                    reject(tx.error);
                };
            });
        });
    }

    function getMeta(key) {
        return getByKey('meta', key).then(function (rec) {
            return rec ? rec.value : null;
        });
    }

    function setMeta(key, value) {
        return putItem('meta', { key: key, value: value, updated_at: new Date().toISOString() });
    }

    function generateUUID() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = (Math.random() * 16) | 0;
            var v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    function getOrCreateDeviceId() {
        var key = 'pos_offline_device_id';
        var dev = window.localStorage.getItem(key);
        if (!dev) {
            dev = 'D' + Math.random().toString(36).substring(2, 6).toUpperCase();
            window.localStorage.setItem(key, dev);
        }
        return dev;
    }

    function nextOfflineInvoiceNo() {
        var dev = getOrCreateDeviceId();
        var today = new Date();
        var y = today.getFullYear();
        var m = String(today.getMonth() + 1).padStart(2, '0');
        var d = String(today.getDate()).padStart(2, '0');
        var datePart = '' + y + m + d;
        var seqKey = 'pos_offline_seq_' + getScopeKey() + '_' + datePart;
        var seq = parseInt(window.localStorage.getItem(seqKey) || '0', 10) + 1;
        window.localStorage.setItem(seqKey, String(seq));
        return 'OFF-' + dev + '-' + datePart + '-' + String(seq).padStart(4, '0');
    }

    window.OfflineDB = {
        getScopeKey: getScopeKey,
        openDB: openDB,
        getAll: getAll,
        getByKey: getByKey,
        putItem: putItem,
        deleteItem: deleteItem,
        clearAndBulkPut: clearAndBulkPut,
        getMeta: getMeta,
        setMeta: setMeta,
        generateUUID: generateUUID,
        getOrCreateDeviceId: getOrCreateDeviceId,
        nextOfflineInvoiceNo: nextOfflineInvoiceNo
    };
})(window);
