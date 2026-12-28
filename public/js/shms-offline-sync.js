/**
 * SHMS Mobile PWA + Offline Queue & Auto-Sync Engine
 * Safely queues Roll Call (/operations/roll-call) and Nursing Vitals (/clinical/vitals)
 * into IndexedDB when offline and automatically syncs them to /mobile/offline-sync on reconnect.
 */
(function () {
    const DB_NAME = 'shms_offline_db';
    const STORE_NAME = 'sync_queue';
    const DB_VERSION = 1;

    function openDb() {
        return new Promise((resolve, reject) => {
            if (!('indexedDB' in window)) return reject(new Error('No IndexedDB'));
            const req = indexedDB.open(DB_NAME, DB_VERSION);
            req.onupgradeneeded = () => {
                const db = req.result;
                if (!db.objectStoreNames.contains(STORE_NAME)) {
                    db.createObjectStore(STORE_NAME, { keyPath: 'id', autoIncrement: true });
                }
            };
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function addQueueItem(item) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            tx.objectStore(STORE_NAME).add(item);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    async function getAllQueueItems() {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readonly');
            const req = tx.objectStore(STORE_NAME).getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    }

    async function deleteQueueItem(id) {
        const db = await openDb();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE_NAME, 'readwrite');
            tx.objectStore(STORE_NAME).delete(id);
            tx.oncomplete = () => resolve();
            tx.onerror = () => reject(tx.error);
        });
    }

    function formDataToNestedObject(form) {
        const fd = new FormData(form);
        const obj = {};
        for (const [rawKey, value] of fd.entries()) {
            if (rawKey === '_token' || rawKey === '_method') continue;
            const match = rawKey.match(/^([^\[]+)\[([^\]]*)\]$/);
            if (match) {
                const base = match[1];
                const sub = match[2];
                if (!obj[base] || typeof obj[base] !== 'object') obj[base] = {};
                obj[base][sub] = value;
            } else {
                obj[rawKey] = value;
            }
        }
        return obj;
    }

    function detectQueueType(form) {
        const action = (form.getAttribute('action') || '').toLowerCase();
        if (action.includes('/operations/roll-call')) return 'roll_call';
        if (action.includes('/clinical/vitals')) return 'nursing_vitals';
        return null;
    }

    function showBanner(text, tone) {
        let bar = document.getElementById('shmsOfflineSyncBar');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'shmsOfflineSyncBar';
            bar.className = 'fixed bottom-16 lg:bottom-4 right-4 z-50 max-w-sm rounded-xl px-4 py-2.5 text-xs font-semibold shadow-xl border flex items-center gap-2.5 no-print';
            document.body.appendChild(bar);
        }
        const styles = {
            offline: 'bg-amber-950 text-amber-100 border-amber-700',
            syncing: 'bg-[#0F172A] text-white border-slate-700',
            success: 'bg-emerald-700 text-white border-emerald-600',
            error: 'bg-red-700 text-white border-red-600',
        };
        bar.className = 'fixed bottom-16 lg:bottom-4 right-4 z-50 max-w-sm rounded-xl px-4 py-2.5 text-xs font-semibold shadow-xl border flex items-center gap-2.5 no-print ' + (styles[tone] || styles.syncing);
        bar.innerHTML = '';
        const span = document.createElement('span');
        span.textContent = text;
        bar.appendChild(span);

        if (tone === 'offline') {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = 'Sync';
            btn.className = 'px-2 py-1 rounded bg-white/15 hover:bg-white/25 text-white text-[11px] font-bold cursor-pointer';
            btn.onclick = () => syncQueue();
            bar.appendChild(btn);
        }
        bar.classList.remove('hidden');
    }

    function hideBanner() {
        const bar = document.getElementById('shmsOfflineSyncBar');
        if (bar) bar.classList.add('hidden');
    }

    let isSyncing = false;

    async function refreshBannerState() {
        try {
            const items = await getAllQueueItems();
            if (!navigator.onLine) {
                showBanner(
                    items.length > 0
                        ? `Offline — ${items.length} pending record(s) saved locally`
                        : 'Offline mode — Roll Call & Vitals will auto-queue',
                    'offline'
                );
            } else if (items.length > 0) {
                await syncQueue();
            } else {
                hideBanner();
            }
        } catch (_) {}
    }

    async function syncQueue() {
        if (isSyncing || !navigator.onLine) return;
        const items = await getAllQueueItems();
        if (!items.length) {
            hideBanner();
            return;
        }
        isSyncing = true;
        showBanner(`Syncing ${items.length} offline record(s)...`, 'syncing');

        try {
            const pingRes = await fetch('/mobile/ping', {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            });
            if (!pingRes.ok) throw new Error('Offline or session expired');
            const pingData = await pingRes.json();
            const csrf = pingData.csrf_token || (document.querySelector('meta[name="csrf-token"]')?.content || '');

            let synced = 0;
            for (const item of items) {
                const res = await fetch('/mobile/offline-sync', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        type: item.type,
                        payload: item.payload,
                        queued_at: item.queued_at,
                    }),
                });
                if (res.ok || res.status === 422 || res.status === 403) {
                    await deleteQueueItem(item.id);
                    if (res.ok) synced++;
                }
            }

            if (synced > 0) {
                showBanner(`Synced ${synced} offline record(s) to SHMS`, 'success');
                setTimeout(() => hideBanner(), 4000);
            } else {
                hideBanner();
            }
        } catch (_) {
            showBanner('Waiting for connection to sync pending records...', 'offline');
        } finally {
            isSyncing = false;
        }
    }

    // Intercept Roll Call & Nursing Vitals forms when offline
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || (form.method || '').toUpperCase() !== 'POST') return;
        const type = detectQueueType(form);
        if (!type) return;

        if (!navigator.onLine) {
            e.preventDefault();
            const payload = formDataToNestedObject(form);
            addQueueItem({
                type,
                payload,
                queued_at: new Date().toISOString(),
            }).then(() => {
                showBanner(
                    type === 'roll_call'
                        ? 'Saved Roll Call offline — will auto-sync on reconnect'
                        : 'Saved Nursing Vitals offline — will auto-sync on reconnect',
                    'offline'
                );
            }).catch(() => {});
        }
    }, true);

    window.addEventListener('online', () => syncQueue());
    window.addEventListener('offline', () => refreshBannerState());
    document.addEventListener('DOMContentLoaded', () => {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
        refreshBannerState();
    });

    window.ShmsOfflineSync = { syncQueue, getAllQueueItems };
})();
