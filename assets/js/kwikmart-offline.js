const KwikOffline = (() => {
    const DB_NAME = 'kwikmart_offline';
    const DB_VERSION = 1;
    let db = null;

    function openDb() {
        if (db) return Promise.resolve(db);
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(DB_NAME, DB_VERSION);
            request.onupgradeneeded = (e) => {
                const database = e.target.result;
                if (!database.objectStoreNames.contains('products')) {
                    const store = database.createObjectStore('products', { keyPath: 'id' });
                    store.createIndex('barcode', 'barcode', { unique: false });
                    store.createIndex('product_name', 'product_name', { unique: false });
                }
                if (!database.objectStoreNames.contains('pending_sales')) {
                    database.createObjectStore('pending_sales', { keyPath: 'id', autoIncrement: true });
                }
            };
            request.onsuccess = (e) => { db = e.target.result; resolve(db); };
            request.onerror = () => reject(request.error);
        });
    }

    async function cacheProducts(products) {
        const database = await openDb();
        const tx = database.transaction('products', 'readwrite');
        const store = tx.objectStore('products');
        store.clear();
        products.forEach(p => store.put(p));
        return new Promise((resolve, reject) => {
            tx.oncomplete = () => resolve(products.length);
            tx.onerror = () => reject(tx.error);
        });
    }

    async function getAllProducts() {
        const database = await openDb();
        return new Promise((resolve, reject) => {
            const tx = database.transaction('products', 'readonly');
            const req = tx.objectStore('products').getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    }

    async function getProductByBarcode(barcode) {
        const q = String(barcode).trim().toLowerCase();
        const products = await getAllProducts();
        return products.find(p =>
            p.barcode.toLowerCase() === q ||
            p.product_name.toLowerCase().includes(q)
        ) || null;
    }

    async function searchProducts(query) {
        const q = String(query).trim().toLowerCase();
        if (!q) return [];
        const products = await getAllProducts();
        return products
            .filter(p => p.barcode.toLowerCase().includes(q) || p.product_name.toLowerCase().includes(q))
            .slice(0, 8);
    }

    async function queueSale(saleData) {
        const database = await openDb();
        const record = { ...saleData, queued_at: new Date().toISOString() };
        return new Promise((resolve, reject) => {
            const tx = database.transaction('pending_sales', 'readwrite');
            const req = tx.objectStore('pending_sales').add(record);
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        });
    }

    async function getPendingSales() {
        const database = await openDb();
        return new Promise((resolve, reject) => {
            const tx = database.transaction('pending_sales', 'readonly');
            const req = tx.objectStore('pending_sales').getAll();
            req.onsuccess = () => resolve(req.result || []);
            req.onerror = () => reject(req.error);
        });
    }

    async function removePendingSale(id) {
        const database = await openDb();
        return new Promise((resolve, reject) => {
            const tx = database.transaction('pending_sales', 'readwrite');
            const req = tx.objectStore('pending_sales').delete(id);
            req.onsuccess = () => resolve();
            req.onerror = () => reject(req.error);
        });
    }

    async function refreshProductCache() {
        if (!navigator.onLine) return false;
        try {
            const res = await fetch('actions/fetch_products_cache.php');
            const data = await res.json();
            if (data.products) {
                await cacheProducts(data.products);
                return data.products.length;
            }
        } catch (e) {
            console.warn('Product cache refresh failed:', e);
        }
        return false;
    }

    async function syncPendingSales() {
        if (!navigator.onLine) return { synced: 0, failed: 0 };
        const pending = await getPendingSales();
        let synced = 0, failed = 0;

        for (const sale of pending) {
            try {
                const res = await fetch('actions/process_checkout.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        cart: sale.cart,
                        total: sale.total,
                        payment_method: sale.payment_method
                    })
                });
                const result = await res.json();
                if (result.success) {
                    await removePendingSale(sale.id);
                    synced++;
                } else {
                    failed++;
                }
            } catch (e) {
                failed++;
            }
        }

        if (synced > 0) await refreshProductCache();
        return { synced, failed, remaining: (await getPendingSales()).length };
    }

    function updateStatusBar() {
        const bar = document.getElementById('offline-status-bar');
        if (!bar) return;

        getPendingSales().then(pending => {
            if (!navigator.onLine) {
                bar.className = 'fixed top-0 left-0 right-0 z-[100] bg-kwikAmber text-white text-center py-2 px-4 text-xs font-bold shadow-lg flex items-center justify-center gap-2';
                bar.innerHTML = `<i class="fa-solid fa-wifi-slash"></i> Offline Mode — Sales will sync when connection returns${pending.length ? ` (${pending.length} queued)` : ''}`;
                bar.classList.remove('hidden');
                document.body.classList.add('has-offline-bar');
            } else if (pending.length > 0) {
                bar.className = 'fixed top-0 left-0 right-0 z-[100] bg-kwikBlue text-white text-center py-2 px-4 text-xs font-bold shadow-lg flex items-center justify-center gap-2 cursor-pointer';
                bar.innerHTML = `<i class="fa-solid fa-cloud-arrow-up"></i> ${pending.length} sale(s) waiting to sync — tap to sync now`;
                bar.classList.remove('hidden');
                document.body.classList.add('has-offline-bar');
            } else {
                bar.classList.add('hidden');
                document.body.classList.remove('has-offline-bar');
            }
        });
    }

    async function init() {
        await openDb();
        if (navigator.onLine) await refreshProductCache();
        await syncPendingSales();
        updateStatusBar();

        window.addEventListener('online', async () => {
            updateStatusBar();
            const result = await syncPendingSales();
            if (result.synced > 0) {
                alert(`✅ Synced ${result.synced} offline sale(s) successfully.`);
            }
            updateStatusBar();
        });
        window.addEventListener('offline', updateStatusBar);

        const bar = document.getElementById('offline-status-bar');
        if (bar) {
            bar.addEventListener('click', async () => {
                if (navigator.onLine) {
                    const result = await syncPendingSales();
                    if (result.synced > 0) alert(`✅ Synced ${result.synced} sale(s).`);
                    else if (result.remaining === 0) alert('All sales are up to date.');
                    updateStatusBar();
                }
            });
        }

        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('sw.js').catch(() => {});
        }

        setInterval(updateStatusBar, 15000);
    }

    return {
        init,
        isOnline: () => navigator.onLine,
        getProductByBarcode,
        searchProducts,
        queueSale,
        syncPendingSales,
        refreshProductCache,
        updateStatusBar,
        getPendingCount: async () => (await getPendingSales()).length
    };
})();

document.addEventListener('DOMContentLoaded', () => KwikOffline.init());
