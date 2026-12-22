<?php
declare(strict_types=1);

$all   = all_providers();
$live  = live_providers($all);
$zones = all_zones();
$u     = current_user();

ob_start(); ?>
<main class="wrap" id="main">

  <?php
  // كارت الهيرو: صورة بملء الكارت + حبوب زجاج فوق + ثلاثي أرقام + زرار عريض
  $cta = $u && $u['role'] === 'customer'
      ? '<a class="btn call wide big glow" href="' . url('dashboard/customer') . '" data-sfx="tap">'
        . icon('plus', 18, '', true) . ' اطلب دلوقتي</a>'
      : '<a class="btn call wide big glow" href="' . url('requests') . '" data-sfx="tap">'
        . icon('board', 18, '', true) . ' لوحة الطلبات</a>';
  echo hero_card([
      'bg'     => 'home',
      'pos'    => 'center 30%',
      'pills'  => [
          glass_pill('القيصرية والمجاورة', 'pin'),
          glass_pill(count($live) . ' متاح', 'bolt', true),
      ],
      'kicker' => 'دليل مجاني · من غير عمولة',
      'title'  => 'محتاج سواق؟ شوف مين متاح دلوقتي',
      'sub'    => 'سواقين التوك توك والدليفري والمحلات. الرقم قدامك وتكلّمه على طول.',
      'trio'   => [
          [count($live),  'متاح دلوقتي', true],
          [count($all),   'سواقين',      false],
          [count($zones), 'مناطق',       false],
      ],
      'cta'    => $cta,
  ]);
  ?>

  <!-- اختصارات -->
  <nav class="quick stagger">
    <?php foreach (SERVICES as $k => $label): ?>
      <a class="qt <?= bubble_class($k) ?>" href="#list" data-quick="<?= e($k) ?>" data-sfx="tap">
        <span class="qt-ic"><?= icon($k, 22) ?></span><?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$u): ?>
  <section class="joincta card glass">
    <div>
      <h3><?= icon('userplus', 18) ?> اعمل حساب في دقيقة</h3>
      <p class="muted small">تطلب وتتابع طلبك، وتحفظ سواقينك المفضلين. وانت سواق أو صاحب محل؟ سجّل وابدأ.</p>
    </div>
    <div class="row-btns">
      <a class="btn call sm" href="<?= url('register') ?>">حساب جديد</a>
      <a class="btn ghost sm" href="<?= url('login') ?>">دخول</a>
    </div>
  </section>
  <?php endif; ?>

  <!-- المتاحين -->
  <?php if ($live): ?>
  <section class="sec">
    <h2 class="sec-h"><span class="dotlive"></span> متاح دلوقتي <i><?= count($live) ?></i></h2>
    <div class="rail">
      <?php foreach ($live as $p): ?>
        <a class="livecard" href="<?= url('p/' . e($p['id'])) ?>" data-sfx="tap">
          <?= avatar($p['display_name'], $p['photo_id'], (bool) $p['is_verified'], 54) ?>
          <b><?= e($p['display_name']) ?></b>
          <span class="muted small"><?= e($p['zone_name']) ?></span>
          <span class="lc-go"><?= icon('phone', 14) ?> كلّمه</span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- الدليل -->
  <section class="sec" id="list">
    <h2 class="sec-h"><?= icon('tuktuk', 20) ?> كل السواقين <i><?= count($all) ?></i></h2>

    <div class="filters" data-filters>
      <label class="searchbox">
        <?= icon('search', 18) ?>
        <input type="search" placeholder="دوّر باسم السواق" data-search>
      </label>

      <div class="chiprow" role="group" aria-label="الخدمة">
        <button class="fchip on" data-f="service" data-v=""><?= icon('all', 15) ?> الكل</button>
        <?php foreach (SERVICES as $k => $label): ?>
          <button class="fchip <?= bubble_class($k) ?>" data-f="service" data-v="<?= e($k) ?>"><?= icon($k, 15) ?> <?= e($label) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="chiprow" role="group" aria-label="المنطقة">
        <button class="fchip on" data-f="zone" data-v=""><?= icon('pin', 15) ?> كل المناطق</button>
        <?php foreach ($zones as $z): ?>
          <button class="fchip" data-f="zone" data-v="<?= (int) $z['id'] ?>"><?= e($z['name_ar']) ?></button>
        <?php endforeach; ?>
      </div>

      <label class="switch-row tiny">
        <input type="checkbox" data-f="live"><span class="sw"></span>
        <span><b>المتاحين بس</b></span>
      </label>
    </div>

    <div class="cards stagger" data-list>
      <?php foreach ($all as $p) echo provider_card($p); ?>
    </div>

    <?php if (!$all): ?>
      <?= empty_state('لسه مفيش سواقين', 'الدليل لسه بيتملّى. لو انت سواق، سجّل وابدأ.', 'tuktuk', 'سجّل كسواق', url('register/driver')) ?>
    <?php endif; ?>
    <p class="noresult" data-noresult hidden><?= icon('search', 22) ?> مفيش نتايج بالفلاتر دي.</p>
  </section>

  <?= site_footer() ?>
</main>
<?php
layout('', (string) ob_get_clean(), ['nav' => 'home', 'bar_title' => '', 'bg' => 'home']);
