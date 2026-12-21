/**
 * بناء site/lib/icons.php من مكتبة Solar.
 *   cd delivery/tools && npm i && node build-icons-solar.cjs
 *
 * الشكل الناتج:  'اسم' => [خطي, مصمت, viewBox]
 *   الخطي   = solar:<name>-line-duotone
 *   المصمت  = solar:<name>-bold-duotone
 * أي اسم مش لاقي بديل كويس في Solar بيتسحب من الرسم القديم (tools/icons-legacy.php).
 * حقوق Solar: CC BY 4.0 — 480 Design.
 */
const fs = require('fs');
const path = require('path');
const solar = require('@iconify-json/solar/icons.json');

// ── الاسم الداخلي -> اسم Solar ──────────────────────────────
const MAP = {
  // الخدمات
  delivery: 'delivery', bicycle: 'bicycling', goods: 'box', mahalla_run: 'routing-2',
  scooter: 'scooter', route: 'routing-2',
  // أنواع المحلات
  restaurant: 'chef-hat', supermarket: 'cart-large-2', grocery: 'shop', store: 'shop-2',
  produce: 'apple', bakery: 'cookie', herbalist: 'leaf', sweets: 'donut',
  pharmacy: 'pill', stationery: 'notebook', hardware: 'wrench', phones: 'smartphone',
  other: 'widget',
  // تنقل وواجهة
  home: 'home-2', all: 'widget-4', board: 'clipboard-list', dash: 'widget-5',
  back: 'arrow-right', chevron: 'alt-arrow-left', menu: 'hamburger-menu', close: 'close-circle',
  search: 'magnifer', filter: 'filter', refresh: 'refresh', zoom: 'magnifer-zoom-in',
  // حالة ورسايل
  check: 'check-circle', alert: 'danger-triangle', info: 'info-circle', shield: 'shield-check',
  verified: 'verified-check', clock: 'clock-circle', calendar: 'calendar', sleep: 'moon-sleep',
  bolt: 'bolt', sparkle: 'stars', star: 'star', heart: 'heart', stats: 'chart-2',
  medal: 'medal-ribbon-star',
  // حسابات
  user: 'user', userplus: 'user-plus', users: 'users-group-rounded', lock: 'lock-password',
  login: 'login-3', logout: 'logout-3', settings: 'settings', bell: 'bell',
  idcard: 'card-2', license: 'card', doc: 'document-text',
  // تواصل وفلوس
  phone: 'phone', chat: 'chat-round-dots', wa: 'chat-round-call', send: 'plain',
  pin: 'map-point', money: 'wallet-money', ticket: 'ticket-sale', bag: 'bag-4',
  // صور وتحرير
  camera: 'camera', image: 'gallery', upload: 'upload', crop: 'crop',
  edit: 'pen-new-square', trash: 'trash-bin-trash', plus: 'add-circle',
  eye: 'eye', eyeoff: 'eye-closed',
  // ثيم وصوت
  sound: 'volume-loud', mute: 'volume-cross', moon: 'moon', sun: 'sun',
};

// مفيش بديل كويس في Solar — بتفضل من الرسم القديم
const KEEP = ['tuktuk', 'logo', 'butcher'];

const q = s => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";

function pull(name) {
  const ic = solar.icons[name];
  if (!ic) return null;
  const w = ic.width ?? solar.width ?? 24, h = ic.height ?? solar.height ?? 24;
  return { body: ic.body, box: `${ic.left ?? 0} ${ic.top ?? 0} ${w} ${h}` };
}

// الرسم القديم: 'اسم' => [المسار, مصمتة؟, سمك الخط]
const legacy = require('./icons-legacy.php.json');
function fromLegacy(key) {
  const row = legacy[key];
  if (!row) return null;
  const [d, filled, sw] = row;
  const body = filled
    ? `<g fill="currentColor">${d}</g>`
    : `<g fill="none" stroke="currentColor" stroke-width="${sw}" stroke-linecap="round" stroke-linejoin="round">${d}</g>`;
  return { body, box: '0 0 24 24' };
}

const lines = ['<?php', '/**',
  ' * أيقونات Solar (CC BY 4.0 — 480 Design) — متولّدة بـ delivery/tools/build-icons-solar.cjs.',
  ' * متعدّلش الملف ده بالإيد؛ عدّل الماب في السكريبت وشغّله تاني.',
  " * الشكل: 'اسم' => [خطي, مصمت, viewBox]", ' */', 'return ['];

let nSolar = 0, nKeep = 0;
const missing = [];
for (const [key, name] of Object.entries(MAP)) {
  const line = pull(name + '-line-duotone'), bold = pull(name + '-bold-duotone');
  if (!line || !bold) { missing.push(`${key} -> ${name}`); continue; }
  lines.push(`'${key}' => [${q(line.body)}, ${q(bold.body)}, ${q(line.box)}],`);
  nSolar++;
}
for (const key of [...KEEP, ...missing.map(m => m.split(' -> ')[0])]) {
  const g = fromLegacy(key);
  if (!g) { console.error(`!! مفيش رسم قديم لـ ${key}`); continue; }
  lines.push(`'${key}' => [${q(g.body)}, ${q(g.body)}, ${q(g.box)}],`);
  nKeep++;
}
lines.push('];', '');

const out = path.join(__dirname, '..', 'site', 'lib', 'icons.php');
fs.writeFileSync(out, lines.join('\n'), 'utf8');
console.log(`كتبت ${out}`);
console.log(`من Solar: ${nSolar} · من الرسم القديم: ${nKeep}`);
if (missing.length) console.log('مش موجود في Solar: ' + missing.join(', '));
