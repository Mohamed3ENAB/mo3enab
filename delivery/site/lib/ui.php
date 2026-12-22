<?php
declare(strict_types=1);

const ASSET_V = '14';   // بيتغيّر مع كل تحديث عشان الكاش ينضف

/**
 * أيقونة من مجموعة Solar (CC BY 4.0 — 480 Design).
 * الشكل المحفوظ: 'اسم' => [خطي, مصمت, viewBox] — والـ viewBox بيتقرا
 * لكل أيقونة لوحدها عشان أي مقاس غير 24 يرسم مظبوط.
 * $solid = النسخة المصمتة (Bold Duotone) للتاب النشط والأزرار المهمة.
 */
function icon(string $name, int $size = 22, string $class = '', bool $solid = false): string {
    static $d = null;
    if ($d === null) $d = require __DIR__ . '/icons.php';
    if (!isset($d[$name])) return '';
    [$line, $bold, $box] = $d[$name];
    $c = $class ? ' class="' . e($class) . '"' : '';
    return "<svg{$c} width=\"$size\" height=\"$size\" viewBox=\"$box\" aria-hidden=\"true\">"
         . ($solid ? $bold : $line) . '</svg>';
}

function bubble_class(string $key): string {
    return 'b-' . ($key === 'mahalla_run' ? 'mahalla' : $key);
}

function avatar(string $name, ?string $photoId, bool $verified = false, int $size = 52): string {
    $style = $size !== 52 ? " style=\"width:{$size}px;height:{$size}px;font-size:" . (int)($size * .38) . "px\"" : '';
    $badge = $verified ? '<span class="vbadge" title="موثّق">' . icon('check', 12) . '</span>' : '';
    if ($photoId) {
        return '<span class="avatar photo"' . $style . '><img src="' . url('img.php?id=' . e($photoId))
             . '" alt="" loading="lazy" decoding="async">' . $badge . '</span>';
    }
    $bg = avatar_bg($name);
    $st = $style ? rtrim($style, '"') . ';background:' . $bg . '"' : ' style="background:' . $bg . '"';
    return '<span class="avatar"' . $st . '>' . e(initials($name)) . $badge . '</span>';
}

/** الرقم كنص يتنسخ + زرار اتصال. بنعرض الرقم عشان يشتغل في كل الحالات. */
function tel_box(string $phone, string $label = 'اتصال'): string {
    return '<div class="telbox"><span class="num">' . e($phone) . '</span>'
         . '<a class="tb-call" href="' . e(tel_link($phone)) . '" data-sfx="call">' . icon('phone', 18) . ' ' . e($label) . '</a>'
         . '<button type="button" class="tb-copy" data-copy="' . e($phone) . '">نسخ</button></div>';
}

function state_pill(bool $live, ?string $at): string {
    return '<span class="state ' . ($live ? 'on' : 'off') . '">'
         . '<span class="beacon"><i></i><i></i></span>'
         . ($live ? 'متاح' : 'مش متاح')
         . '<span class="since">' . e(since_ar($at)) . '</span></span>';
}

function stars_row(int $n): string {
    $out = '<span class="stars-row" aria-label="' . $n . ' من 5">';
    for ($i = 1; $i <= 5; $i++) $out .= icon('star', 13, $i <= $n ? '' : 'off');
    return $out . '</span>';
}

function flash(?string $ok, ?string $bad): string {
    if ($ok)  return '<p class="msg ok">' . icon('check', 16) . ' ' . e($ok) . '</p>';
    if ($bad) return '<p class="msg bad">' . icon('alert', 16) . ' ' . e($bad) . '</p>';
    return '';
}

function badge(string $text, string $tone = ''): string {
    return '<span class="badge ' . e($tone) . '">' . e($text) . '</span>';
}

function status_badge(string $status): string {
    return match ($status) {
        'active'    => badge('متفعّل', 'good'),
        'approved'  => badge('اتقبلت', 'good'),
        'pending'   => badge('تحت المراجعة', 'warn'),
        'rejected'  => badge('مرفوض', 'bad'),
        'suspended' => badge('موقوف', 'bad'),
        'open'      => badge('مفتوح', 'good'),
        'taken'     => badge('سواق استلمه', 'info'),
        'done'      => badge('خلص', 'muted'),
        'cancelled' => badge('اتلغى', 'muted'),
        default     => badge($status),
    };
}

// ── عناصر النماذج ──────────────────────────────────────────────

function field(string $label, string $control, string $hint = '', bool $required = false): string {
    return '<label class="fld"><span class="lbl">' . e($label)
         . ($required ? ' <i class="req">*</i>' : '') . '</span>' . $control
         . ($hint ? '<span class="hint">' . e($hint) . '</span>' : '') . '</label>';
}

/**
 * صورة الحساب: دايرة المعاينة + تكبير + سحب لضبط المنتصف.
 * الناتج بيتبعت في حقل مخفي كصورة مقصوصة جاهزة، ولو المتصفح
 * مشغّلش الجافاسكريبت السيرفر بيقص من النص لوحده — الحالتين شغّالين.
 */
function avatar_field(string $name = 'photo', ?string $currentId = null, string $label = 'صورة الحساب', bool $required = false): string {
    $preview = $currentId
        ? '<img src="' . url('img.php?id=' . e($currentId)) . '" alt="">'
        : '<span class="ph">' . icon('camera', 30) . '</span>';
    // 🔴 مفيش required على input مخفي: كروم بيوقف الإرسال بصمت
    //    برسالة "invalid control is not focusable". الفحص بيتعمل في
    //    الجافاسكريبت (رسالة واضحة) وفي السيرفر (الفحص الحقيقي).
    $req = $required && !$currentId ? ' data-af-required' : '';
    return '<div class="avatar-field" data-avatar-field' . $req . '>'
      . '<span class="lbl">' . e($label) . ($required ? ' <i class="req">*</i>' : '') . '</span>'
      . '<div class="af-row">'
        . '<div class="af-stage">'
          . '<div class="af-ring" data-af-stage>'
            . '<canvas data-af-canvas hidden></canvas>'
            . '<div class="af-preview" data-af-preview>' . $preview . '</div>'
          . '</div>'
          . '<span class="af-ring-note">كده هتبان صورتك</span>'
        . '</div>'
        . '<div class="af-controls">'
          . '<label class="btn ghost sm af-pick">' . icon('upload', 16) . ' اختار صورة'
            . '<input type="file" name="' . e($name) . '" accept="image/png,image/jpeg,image/webp,image/gif" data-af-input hidden>'
          . '</label>'
          . '<div class="af-zoom" hidden data-af-zoomwrap>'
            . '<span class="af-zi">' . icon('zoom', 15) . '</span>'
            . '<input type="range" min="100" max="300" value="100" step="1" data-af-zoom aria-label="تكبير الصورة">'
          . '</div>'
          . '<p class="hint af-hint">اسحب الصورة بصباعك عشان تظبّط المنتصف، وكبّرها بالشريط. '
            . 'الصورة بتتحفظ مربعة فتبان مظبوطة في كل مكان.</p>'
          . '<button type="button" class="linkbtn" data-af-clear hidden>شيل الصورة</button>'
        . '</div>'
      . '</div>'
      . '<input type="hidden" name="photo_crop" data-af-crop>'
    . '</div>';
}

/** رفع صورة بطاقة أو رخصة — صور بس، والـ accept والفحص الاتنين مقفولين على الصور. */
function doc_field(string $name, string $label, string $hint = '', ?string $existingId = null, bool $required = false): string {
    $has = $existingId
        ? '<div class="doc-have">' . icon('check', 15) . ' مرفوعة — '
          . '<a href="' . url('img.php?id=' . e($existingId)) . '" target="_blank" rel="noopener">اعرضها</a></div>'
        : '';
    return '<div class="doc-field" data-doc-field'
      . ($required && !$existingId ? ' data-doc-required' : '') . '>'
      . '<span class="lbl">' . e($label) . ($required ? ' <i class="req">*</i>' : '') . '</span>'
      . '<label class="doc-drop" tabindex="0">'
        . '<span class="doc-thumb" data-doc-thumb>' . icon('image', 26) . '</span>'
        . '<span class="doc-txt"><b>' . ($existingId ? 'غيّر الصورة' : 'ارفع صورة') . '</b>'
        . '<i data-doc-name>JPG · PNG · WEBP — صورة بس</i></span>'
        . '<input type="file" name="' . e($name) . '" accept="image/png,image/jpeg,image/webp,image/gif" hidden data-doc-input>'
      . '</label>'
      . $has
      . ($hint ? '<span class="hint">' . e($hint) . '</span>' : '')
    . '</div>';
}

// ── الهيكل ─────────────────────────────────────────────────────

function bottom_nav(string $current): string {
    $items = [
        ['', 'السواقين', 'home'],
        ['places', 'المحلات', 'store'],
        ['requests', 'الطلبات', 'board'],
        ['prices', 'الأسعار', 'money'],
    ];
    $u = current_user();
    $items[] = $u
        ? [dash_path($u['role']), 'حسابي', 'dash']
        : ['login', 'دخول', 'user'];

    $out = '<nav class="nav" aria-label="التنقل"><ul>';
    foreach ($items as [$path, $label, $ic]) {
        $key = $path === '' ? 'home' : $path;
        $cur = $key === $current ? ' aria-current="page"' : '';
        // التاب النشط بأيقونة مصمتة + توهج
        $out .= '<li><a href="' . url($path) . '"' . $cur . ' data-sfx="tap">'
              . '<span class="nav-ic">' . icon($ic, 22, 'ic', $key === $current) . '</span>' . e($label) . '</a></li>';
    }
    return $out . '</ul><span class="nav-glow" aria-hidden="true"></span></nav>';
}

function topbar(string $title = '', bool $back = false): string {
    $u = current_user();
    $out = '<header class="topbar"><div class="tb-in">';

    if ($back) {
        $out .= '<button type="button" class="tb-btn" data-back aria-label="رجوع">' . icon('back', 20) . '</button>';
    }
    $out .= '<a class="brand" href="' . url('') . '">'
          . '<span class="brand-mark">' . icon('logo', 19) . '</span>'
          . '<span class="brand-tx">' . ($title !== '' ? e($title) : 'في السكة') . '</span>'
          . '<span class="beta-tag" title="الموقع لسه في مرحلة تجريبية">تجريبي</span></a>';

    $out .= '<div class="tb-actions">';
    $out .= '<button type="button" class="tb-btn" data-sound-toggle aria-label="الصوت">'
          . '<span data-sound-on hidden>' . icon('sound', 19) . '</span>'
          . '<span data-sound-off>' . icon('mute', 19) . '</span></button>';
    if ($u) {
        $n = unread_count($u['id']);
        $out .= '<a class="tb-btn bell" href="' . dash_url($u['role']) . '#notifs" aria-label="الإشعارات">'
              . icon('bell', 19) . ($n ? '<i class="dot">' . ($n > 9 ? '9+' : $n) . '</i>' : '') . '</a>';
        $out .= '<a class="tb-me" href="' . dash_url($u['role']) . '">'
              . avatar($u['name'], $u['avatar_id'], false, 30) . '</a>';
    } else {
        $out .= '<a class="btn tiny" href="' . url('login') . '" data-sfx="tap">دخول</a>';
    }
    $out .= '</div></div></header>';
    return $out;
}

function site_footer(): string {
    $phone = (string) cfg('support_phone');
    return '<footer class="foot">'
      . '<p class="beta-note"><b>نسخة تجريبية.</b> الموقع لسه في مرحلة التجربة، فممكن تلاقي حاجات بتتغيّر أو بتتعدّل. '
      . 'لو لقيت مشكلة أو عندك اقتراح، بلّغنا.</p>'
      . '<p><a href="' . url('terms') . '"><b>إزاي بيشتغل والشروط</b></a> · <a href="' . url('join') . '">اشتغل معانا</a> · <a href="' . url('register') . '">حساب جديد</a>'
      . ' · <a href="' . url('login') . '">دخول</a></p>'
      . '<p><strong>في السكة</strong> خدمة مجتمعية مجانية بتعرض بيانات سواقين ومحلات في المنطقة عشان '
      . 'تسهّل التواصل. إحنا مش طرف في أي اتفاق بينك وبين السواق أو المحل، ومش بناخد عمولة، '
      . 'ومش بنحدد أسعار ملزمة، ومش مسؤولين عن جودة الخدمة أو أي خلاف.</p>'
      . '<p>«موثّق» معناها إننا شفنا بطاقة ورخصة السواق. مش ضمان.</p>'
      . ($phone ? '<p>لأي شكوى أو طلب حذف بياناتك: <a href="' . e(wa_link($phone)) . '" target="_blank" rel="noopener">'
          . 'راسلنا واتساب <bdi class="num-stars" dir="ltr">' . e(stars_phone($phone)) . '</bdi></a></p>' : '')
      . '</footer>';
}

/**
 * كارت «فعّل الإشعارات». الجافاسكريبت هو اللي بيقرر يبيّن أنهي حالة:
 * off (زرار التفعيل) · on (شغّالة) · ios (لازم يتضاف للشاشة الأول) · denied · nosupport.
 */
function push_card(string $role): string {
    $why = [
        'admin'    => 'يوصلك تنبيه بصوت أول ما حد يطلب ينضم أو يبعت بلاغ — حتى لو التطبيق مقفول.',
        'driver'   => 'يوصلك تنبيه بصوت أول ما حد ينشر طلب يناسبك، أو يرد عليك — حتى لو التطبيق مقفول.',
        'merchant' => 'يوصلك تنبيه بصوت أول ما الإدارة توافق على محلك، أو حد يقيّمه.',
        'customer' => 'يوصلك تنبيه بصوت أول ما سواق يستلم طلبك أو يرد عليك — حتى لو التطبيق مقفول.',
        'pending'  => 'يوصلك تنبيه بصوت أول ما الإدارة تراجع طلبك.',
    ][$role] ?? 'يوصلك تنبيه بصوت بكل جديد.';
    return '<section class="card push-card" data-push-card hidden>'
      . '<span class="pc-ic">' . icon('bell', 22) . '</span>'
      . '<div class="pc-tx">'
      .   '<b data-push-show="off ios denied nosupport">فعّل الإشعارات على موبايلك</b>'
      .   '<b data-push-show="on" hidden>الإشعارات شغّالة على الجهاز ده ✅</b>'
      .   '<p data-push-show="off on">' . e($why) . '</p>'
      .   '<p data-push-show="ios" hidden>على الآيفون: ضيف «في السكة» للشاشة الرئيسية الأول '
      .     '(زرار المشاركة ← «إضافة إلى الشاشة الرئيسية»)، وافتحه من الأيقونة، وبعدين فعّل الإشعارات من هنا.</p>'
      .   '<p data-push-show="denied" hidden>الإشعارات مقفولة للموقع ده. افتحها من إعدادات المتصفح ← إعدادات المواقع ← الإشعارات، وبعدين ارجع هنا.</p>'
      .   '<p data-push-show="nosupport" hidden>المتصفح ده مش بيدعم الإشعارات. افتح الموقع من كروم أو من سفاري على آيفون.</p>'
      .   '<div class="pc-act">'
      .     '<button type="button" class="btn call" data-push-on data-push-show="off">' . icon('bell', 17) . ' فعّل الإشعارات</button>'
      .     '<button type="button" class="btn ghost sm" data-push-test data-push-show="on" hidden>' . icon('bell', 15) . ' جرّب إشعار</button>'
      .     '<button type="button" class="linkbtn" data-push-stop data-push-show="on" hidden>إيقاف على الجهاز ده</button>'
      .   '</div>'
      . '</div></section>';
}

/** توقيع وحقوق النشر — بيظهر في آخر كل صفحة. */
function site_signature(): string {
    return '<div class="signature">'
      . '<p class="sig-by">تصميم وتطوير <b><bdi dir="ltr">MF.Enab</bdi></b> · <span class="sig-beta">نسخة تجريبية</span></p>'
      . '<p class="sig-copy" dir="ltr">© ' . date('Y') . ' MF.Enab. All rights reserved.</p>'
      . '</div>';
}

/**
 * صورة خلفية الشاشة. كل شاشة ليها صورة ثابتة، والشاشات المتقاربة
 * بتشارك نفس الصورة عشان الحجم يفضل صغير.
 */
const BG_FILES = ['home', 'drivers', 'shops', 'requests', 'prices', 'join', 'account', 'admin'];

function bg_for(array $opts): string {
    $name = $opts['bg'] ?? 'home';
    if (!in_array($name, BG_FILES, true)) $name = 'home';
    return $name . '.jpg';
}

/** حبّة زجاج صغيرة — بتتحط فوق كارت الهيرو. */
function glass_pill(string $text, string $ic = '', bool $brand = false): string {
    return '<span class="glass-pill' . ($brand ? ' brand' : '') . '">'
         . ($ic ? icon($ic, 14, '', $brand) : '') . e($text) . '</span>';
}

/**
 * كارت الهيرو: صورة بملء الكارت + حبوب فوق + سطر بلون البراند +
 * عنوان كبير + وصف + ثلاثي أرقام + زرار عريض.
 * $trio: [['قيمة','لِيبل', مضيّة؟], ...]
 */
function hero_card(array $o): string {
    $bg = url('assets/bg/' . bg_for(['bg' => $o['bg'] ?? 'home']));
    $pos = $o['pos'] ?? 'center 28%';
    $out = '<section class="hero-card" style="background-image:url(\'' . e($bg) . '\');background-position:' . e($pos) . '">';

    if (!empty($o['pills'])) {
        $out .= '<div class="hc-top">' . implode('', $o['pills']) . '</div>';
    }
    $out .= '<div class="hc-body">';
    if (!empty($o['kicker'])) $out .= '<p class="hc-kicker">' . e($o['kicker']) . '</p>';
    $out .= '<h1 class="hc-title">' . e($o['title']) . '</h1>';
    if (!empty($o['sub'])) $out .= '<p class="hc-sub">' . e($o['sub']) . '</p>';

    if (!empty($o['trio'])) {
        $out .= '<div class="stat-trio">';
        foreach ($o['trio'] as [$v, $l, $lit]) {
            $out .= '<div class="' . ($lit ? 'lit' : '') . '"><b data-count="' . e((string) $v) . '">'
                  . e((string) $v) . '</b><span>' . e($l) . '</span></div>';
        }
        $out .= '</div>';
    }
    if (!empty($o['cta'])) $out .= $o['cta'];
    return $out . '</div></section>';
}

/** رقم عملاق بخط YR Speed. */
function big_num(string|int|float|null $value, string $label = '', string $unit = '', bool $xl = false): string {
    if (is_float($value)) $value = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    $value = (string) ($value ?? '—');
    // 🔴 YR Speed خط رياضي مايل: «1,850» بيتقري عادي، لكن رقم واحد لوحده («0» أو «1»)
    //    بيبقى شكل مجرّد من غير سياق. فالرقم اللي طوله خانة واحدة بيتكتب بـ Readex.
    $solo = mb_strlen((string) $value) === 1 ? ' solo' : '';
    return '<div class="big-wrap"><b class="big-num lit' . $solo . ($xl ? ' xl' : '') . '" data-count="' . e((string) $value) . '">'
         . e((string) $value) . ($unit ? '<span class="u">' . e($unit) . '</span>' : '') . '</b>'
         . ($label ? '<span class="lede">' . e($label) . '</span>' : '') . '</div>';
}

/**
 * شريط المراحل المتوهّج. $steps أسماء المراحل، $at رقم المرحلة الحالية (من 1).
 */
function seg_steps(array $steps, int $at): string {
    $out = '<div class="seg-wrap"><div class="seg-steps">';
    foreach ($steps as $i => $_) $out .= '<i class="' . ($i < $at ? 'on' : '') . '"></i>';
    $out .= '</div><div class="seg-labels">';
    foreach ($steps as $i => $s) {
        $out .= ($i === $at - 1 ? '<b>' . e($s) . '</b>' : '<span>' . e($s) . '</span>');
    }
    return $out . '</div></div>';
}

/** حلقة تقدم بالرقم في نص الدايرة. $pct من 0 لـ 100. الكلاس pring مش ring (شوف theme.css). */
function ring(int $pct, string $value, string $label = '', bool $small = false): string {
    $pct = max(0, min(100, $pct));
    return '<div class="pring' . ($small ? ' sm' : '') . '" style="--v:' . $pct . '">'
         . '<b>' . e($value) . '</b>' . ($label ? '<span>' . e($label) . '</span>' : '') . '</div>';
}

/**
 * الصفحة كلها.
 * $opts: nav (مفتاح التبويب), bar (شريط علوي), back, wide, bar_title, bg (صورة الخلفية)
 */
function layout(string $title, string $body, array $opts = []): void {
    $t    = $title ? $title . ' · في السكة' : 'في السكة — سواقين ومحلات القيصرية';
    $desc = $opts['desc'] ?? 'دليل مجاني لسواقين ومحلات القيصرية والمناطق المجاورة. شوف مين متاح دلوقتي، اطلب، وتابع طلبك من حسابك.';
    $nav  = $opts['nav'] ?? null;
    $bar  = $opts['bar'] ?? true;
    $back = !empty($opts['back']);
    $f    = take_flash();
    ?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<!-- Icons: Solar Icon Set by 480 Design — CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/) -->
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($t) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="theme-color" content="#F5F6F8">
<meta name="format-detection" content="telephone=no">
<meta name="color-scheme" content="light">
<meta property="og:type" content="website">
<meta property="og:site_name" content="في السكة">
<meta property="og:locale" content="ar_EG">
<meta property="og:title" content="<?= e($t) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e(abs_url(ltrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'))) ?>">
<meta property="og:image" content="<?= e(abs_url('assets/share.jpg')) ?>?v=<?= ASSET_V ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= url('assets/icons/favicon.svg') ?>" type="image/svg+xml">
<link rel="icon" href="<?= url('assets/icons/icon-32.png') ?>" sizes="32x32" type="image/png">
<link rel="apple-touch-icon" href="<?= url('assets/icons/icon-180.png') ?>">
<link rel="manifest" href="<?= url('manifest.webmanifest') ?>" data-sw="<?= e(url('sw.js?v=' . ASSET_V)) ?>">
<meta name="app-base" content="<?= e(url('')) ?>">
<?php if (current_user()): ?><meta name="csrf" content="<?= e(csrf_token()) ?>"><?php endif; ?>
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="في السكة">
<meta name="mobile-web-app-capable" content="yes">
<link rel="preload" href="<?= url('assets/fonts/readex-pro-arabic-400.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('assets/fonts/hacen-samra.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= url('assets/fonts/yr-speed.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= url('assets/app.css') ?>?v=<?= ASSET_V ?>">
<link rel="stylesheet" href="<?= url('assets/theme.css') ?>?v=<?= ASSET_V ?>">
</head>
<body class="<?= $nav !== null ? 'app' : '' ?><?= !empty($opts['wide']) ? ' wide' : '' ?>">
<div class="app-bg" aria-hidden="true"><i data-bg class="on" style="background-image:url('<?= e(url('assets/bg/' . bg_for($opts))) ?>')"></i></div>
<a class="skip" href="#main">تخطّي للمحتوى</a>
<?= $bar ? topbar($opts['bar_title'] ?? '', $back) : '' ?>
<?= $body ?>
<?= site_signature() ?>
<?= $nav !== null ? bottom_nav($nav) : '' ?>
<div class="toasts" id="toasts" aria-live="polite"></div>
<?php if ($f): ?>
<script>window.__flash = <?= json_encode($f, JSON_UNESCAPED_UNICODE) ?>;</script>
<?php endif; ?>
<script src="<?= url('assets/app.js') ?>?v=<?= ASSET_V ?>" defer></script>
</body>
</html>
    <?php
}

/** عنوان صفحة داخلي. */
function page_head(string $title, string $sub = '', string $ic = '', string $kicker = ''): string {
    return '<div class="phead">'
      . ($ic ? '<span class="phead-ic">' . icon($ic, 22) . '</span>' : '')
      . '<div>' . ($kicker ? '<p class="kicker">' . e($kicker) . '</p>' : '')
      . '<h1>' . e($title) . '</h1>'
      . ($sub ? '<p class="lede">' . e($sub) . '</p>' : '') . '</div></div>';
}

/** كارت رقم في الداش بورد. */
function stat_card(string $label, string|int|float|null $value, string $ic, string $tone = ''): string {
    // التقييم بييجي كسر (4.7) — من غير ده الداش بورد كانت بتقف في النص
    if (is_float($value)) $value = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    $value = (string) ($value ?? '—');
    return '<div class="stat ' . e($tone) . '"><span class="st-ic">' . icon($ic, 20) . '</span>'
         . '<b class="st-v" data-count="' . e((string) $value) . '">' . e((string) $value) . '</b>'
         . '<span class="st-l">' . e($label) . '</span></div>';
}
