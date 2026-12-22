/* في السكة — service worker
   الهدف: الصفحات تفتح بسرعة، ولو النت قطع تبان صفحة محترمة
   بدل شاشة الديناصور. مفيش كاش لأي صفحة فيها بيانات حساب. */

const CACHE = 'sekka-v10';
const SHELL = [
  'offline.html', 'assets/app.css', 'assets/theme.css', 'assets/app.js',
  'assets/icons/favicon.svg',
  'assets/fonts/readex-pro-arabic-400.woff2', 'assets/fonts/readex-pro-latin-400.woff2',
  'assets/fonts/readex-pro-arabic-600.woff2', 'assets/fonts/readex-pro-arabic-700.woff2',
  'assets/fonts/hacen-samra.woff2', 'assets/fonts/yr-speed.woff2',
];

self.addEventListener('install', (ev) => {
  ev.waitUntil(
    caches.open(CACHE).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (ev) => {
  ev.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (ev) => {
  const req = ev.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // 🔴 صور المستندات والصفحات الشخصية مش بتتخزن أبدًا
  if (url.pathname.endsWith('/img.php') || url.pathname.includes('/dashboard') || url.pathname.includes('/admin')) {
    return;
  }

  // الملفات الثابتة: من الكاش الأول
  if (/\.(css|js|svg|png|webp|woff2?)$/.test(url.pathname)) {
    ev.respondWith(
      caches.match(req).then((hit) => hit || fetch(req).then((res) => {
        const copy = res.clone();
        caches.open(CACHE).then((c) => c.put(req, copy));
        return res;
      }).catch(() => hit))
    );
    return;
  }

  // الصفحات: من الشبكة، ولو وقعت نبان صفحة «مفيش نت»
  if (req.mode === 'navigate') {
    ev.respondWith(
      fetch(req).catch(() => caches.match('offline.html'))
    );
  }
});

/* ── إشعارات الموبايل ─────────────────────────────────────────
   السيرفر بيبعت رسالة مشفّرة، والمتصفح بيفكّها ويسلّمها هنا.
   الصوت هو صوت إشعارات الموبايل نفسه (المتصفح مش بيسمح بصوت مخصوص). */
self.addEventListener('push', (ev) => {
  let d = {};
  try { d = ev.data ? ev.data.json() : {}; } catch (e) { d = { title: 'في السكة', body: ev.data ? ev.data.text() : '' }; }
  const title = d.title || 'في السكة';
  const opts = {
    body: d.body || '',
    icon: 'assets/icons/icon-192.png',
    badge: 'assets/icons/badge-96.png',
    dir: 'rtl',
    lang: 'ar',
    tag: d.tag || 'sekka',
    renotify: true,            // يرن تاني حتى لو فيه إشعار قديم بنفس النوع
    silent: false,
    vibrate: [180, 80, 180, 80, 260],
    timestamp: Date.now(),
    data: { url: d.url || './', id: d.id || '' },
  };
  ev.waitUntil(Promise.all([
    self.registration.showNotification(title, opts).catch(() => {}),
    // لو التطبيق مفتوح: نقوله يرن ويحدّث الجرس (مستقل عن إشعار الموبايل)
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) =>
      list.forEach((c) => c.postMessage({ type: 'sekka-push', id: d.id || '', title, body: d.body || '', url: d.url || '' }))
    ),
  ]));
});

self.addEventListener('notificationclick', (ev) => {
  ev.notification.close();
  const target = new URL((ev.notification.data && ev.notification.data.url) || './', self.registration.scope).href;
  ev.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
      for (const c of list) {
        if (new URL(c.url).origin === location.origin && 'focus' in c) {
          return c.focus().then((w) => (w && 'navigate' in w ? w.navigate(target) : null)).catch(() => self.clients.openWindow(target));
        }
      }
      return self.clients.openWindow(target);
    })
  );
});

// المتصفح غيّر الاشتراك لوحده (بيحصل نادرًا) — نسجّل الجديد
self.addEventListener('pushsubscriptionchange', (ev) => {
  ev.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) =>
      list.forEach((c) => c.postMessage({ type: 'sekka-resub' }))
    )
  );
});
