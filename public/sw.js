/* Service Worker — Tropical Fish Acuario
 * Estrategia: cache-first para estáticos (css/js/img),
 * network-first para las páginas (los datos siempre frescos).
 */

const CACHE = 'tf-v3';
const ESTATICOS = [
    'css/estilos.css',
    'js/app.js',
    'img/logo.png',
    'img/icon-192.png',
    'img/icon-512.png',
    'manifest.json',
];

self.addEventListener('install', (e) => {
    e.waitUntil(
        caches.open(CACHE)
            .then((c) => c.addAll(ESTATICOS.map((r) => new Request(r, { cache: 'reload' }))))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return; // nunca interceptar POST (ventas, formularios)

    const url = new URL(req.url);
    const esEstatico = /\.(css|js|png|jpe?g|gif|svg|ico|woff2?|json)$/i.test(url.pathname);

    if (esEstatico) {
        // Cache-first: rápido y funciona sin internet para la interfaz
        e.respondWith(
            caches.match(req).then((hit) =>
                hit ||
                fetch(req).then((resp) => {
                    if (resp.ok) {
                        const copia = resp.clone();
                        caches.open(CACHE).then((c) => c.put(req, copia));
                    }
                    return resp;
                })
            )
        );
    } else {
        // Network-first: páginas siempre frescas; si no hay red, cache como respaldo
        e.respondWith(
            fetch(req)
                .then((resp) => resp)
                .catch(() => caches.match(req))
        );
    }
});
