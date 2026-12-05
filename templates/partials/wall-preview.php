<?php
/**
 * Wall preview (on /quote). A room photo with the wall marked to scale: 50 drawing units = 1 foot.
 * The scale comes from the photo (ceiling to floor = wall height). Server-rendered so it shows
 * without JavaScript; wall-preview.js adds upload, samples, options and the zoomed phone view.
 */
$cfg   = site('wall_preview');
$ph    = $cfg['photo'];
$S     = 50;                                   // drawing units per foot
$wFt   = (float) $cfg['width_ft'];
$hFt   = (float) $cfg['height_ft'];
$mFt   = (float) $cfg['margin_ft'];
$pwFt  = $wFt - 2 * $mFt;                       // printable width  (14 ft)
$phFt  = $hFt - 2 * $mFt;                       // printable height (10 ft)
$fmt   = fn (float $n) => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
$r     = fn (float $n) => round($n, 2);

$U  = $S / (($ph['wall_floor'] - $ph['wall_top']) / $hFt);   // drawing units per photo pixel
$IW = $r($ph['px_w'] * $U); $IH = $r($ph['px_h'] * $U);      // photo size in drawing units
$WW = $wFt * $S; $WH = $hFt * $S;                             // wall size
$WX = $r($ph['wall_center_x'] * $U - $WW / 2); $WY = $r($ph['wall_top'] * $U);
$M  = $mFt * $S;
$PX = $WX + $M; $PY = $WY + $M; $PW = $pwFt * $S; $PH = $phFt * $S;   // printable area

// What part of the photo is shown: wide screens see the room, phones zoom in on the wall
$vx0 = $r($ph['view_x'][0] * $U); $vx1 = $r($ph['view_x'][1] * $U);
$viewWide   = "$vx0 0 " . $r($vx1 - $vx0) . " $IH";
$viewNarrow = $r($WX - 118) . ' 0 ' . ($WW + 160) . ' ' . $r($WY + $WH + 40);

/** A rounded label centred on (x, y). The inner group is what CSS enlarges on phones. */
$tag = function (float $x, float $y, string $text, string $kind) {
    $w = round(mb_strlen($text) * (lang() === 'si' ? 13.5 : 15.2) + 26);
    return '<g transform="translate(' . round($x, 2) . ' ' . round($y, 2) . ')"><g class="wp-tag wp-tag-' . $kind . '">'
         . '<rect x="' . (-$w / 2) . '" y="-19" width="' . $w . '" height="38" rx="9"/>'
         . '<text class="wp-dim-label" x="0" y="1">' . e($text) . '</text></g></g>';
};
$samples = $cfg['samples'];
$first = $samples[0];
$thumb = fn (string $f) => preg_replace('/\.(\w+)$/', '-thumb.webp', $f);
?>
<section class="section section-tight wall-preview-section" id="wall-preview" aria-labelledby="wp-title">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow eyebrow-dark"><?= e(t('Preview')) ?></p>
      <h2 id="wp-title"><?= e(t('See your design on a wall')) ?></h2>
      <p><?= e(t('The marked wall in this example room is {w} ft wide and {h} ft high, drawn to scale. We keep a {m} ft border clear on every side, so the printable area is {pw} ft × {ph} ft. Try a sample design or upload your own.', ['w' => $fmt($wFt), 'h' => $fmt($hFt), 'm' => $fmt($mFt), 'pw' => $fmt($pwFt), 'ph' => $fmt($phFt)])) ?></p>
    </div>

    <div class="wp-layout" data-wall-preview
         data-wall-w="<?= e($fmt($wFt)) ?>" data-wall-h="<?= e($fmt($hFt)) ?>" data-margin="<?= e($fmt($mFt)) ?>"
         data-rate="<?= (int) site('pricing.rate_per_sqft') ?>">
      <figure class="wp-stage" data-wp-drop>
        <svg class="wp-svg" viewBox="<?= $viewWide ?>" data-view-wide="<?= $viewWide ?>" data-view-narrow="<?= $viewNarrow ?>" role="img" aria-labelledby="wp-svg-title wp-svg-desc" data-wp-svg>
          <title id="wp-svg-title"><?= e(t('Wall preview')) ?></title>
          <desc id="wp-svg-desc" data-wp-desc><?= e(t('{name} sample design shown inside the {pw} by {ph} ft printable area of a {w} by {h} ft wall.', ['name' => t($first['name']), 'pw' => $fmt($pwFt), 'ph' => $fmt($phFt), 'w' => $fmt($wFt), 'h' => $fmt($hFt)])) ?></desc>
          <defs>
            <pattern id="wp-hatch" width="16" height="16" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
              <rect width="16" height="16" fill="#F58634" fill-opacity=".14"/>
              <line x1="0" y1="0" x2="0" y2="16" stroke="#F58634" stroke-opacity=".55" stroke-width="3.5"/>
            </pattern>
            <clipPath id="wp-print-clip"><rect x="<?= $PX ?>" y="<?= $PY ?>" width="<?= $PW ?>" height="<?= $PH ?>"/></clipPath>
            <marker id="wp-arrow" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
              <path d="M0,0 L10,5 L0,10 Z" class="wp-dim-arrow"/>
            </marker>
            <marker id="wp-arrow-print" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
              <path d="M0,0 L10,5 L0,10 Z" class="wp-dim-arrow-print"/>
            </marker>
          </defs>

          <!-- The room photo -->
          <image href="<?= asset('img/wall/' . $ph['file']) ?>" x="0" y="0" width="<?= $IW ?>" height="<?= $IH ?>" preserveAspectRatio="none"/>

          <!-- The design: stays inside the printable area (aspect ratio kept, clipped to the area).
               Blended with the photo so the wall's light and shade show through, like paint. -->
          <g clip-path="url(#wp-print-clip)">
            <image class="wp-design" data-wp-image x="<?= $PX ?>" y="<?= $PY ?>" width="<?= $PW ?>" height="<?= $PH ?>"
                   preserveAspectRatio="xMidYMid meet" href="<?= asset('img/samples/' . $first['file']) ?>"/>
          </g>

          <!-- Measurement guides (can be hidden) -->
          <g class="wp-guides" data-wp-guides>
            <path fill="url(#wp-hatch)" fill-rule="evenodd"
                  d="M<?= $WX ?>,<?= $WY ?> h<?= $WW ?> v<?= $WH ?> h-<?= $WW ?> Z M<?= $PX ?>,<?= $PY ?> v<?= $PH ?> h<?= $PW ?> v-<?= $PH ?> Z"/>
            <rect x="<?= $WX ?>" y="<?= $WY ?>" width="<?= $WW ?>" height="<?= $WH ?>" class="wp-wall-edge"/>
            <rect x="<?= $PX ?>" y="<?= $PY ?>" width="<?= $PW ?>" height="<?= $PH ?>" class="wp-print-edge"/>

            <!-- Wall: width along the ceiling, height on the left -->
            <line x1="<?= $WX ?>" y1="<?= $WY - 46 ?>" x2="<?= $WX ?>" y2="<?= $WY ?>" class="wp-dim"/>
            <line x1="<?= $WX + $WW ?>" y1="<?= $WY - 46 ?>" x2="<?= $WX + $WW ?>" y2="<?= $WY ?>" class="wp-dim"/>
            <line x1="<?= $WX + 4 ?>" y1="<?= $WY - 26 ?>" x2="<?= $WX + $WW - 4 ?>" y2="<?= $WY - 26 ?>" class="wp-dim" marker-start="url(#wp-arrow)" marker-end="url(#wp-arrow)"/>
            <?= $tag($WX + $WW / 2, $WY - 26, t('Wall {n} ft', ['n' => $fmt($wFt)]), 'wall') ?>
            <line x1="<?= $WX - 30 ?>" y1="<?= $WY + 4 ?>" x2="<?= $WX - 30 ?>" y2="<?= $WY + $WH - 4 ?>" class="wp-dim" marker-start="url(#wp-arrow)" marker-end="url(#wp-arrow)"/>
            <?= $tag($WX - 30, $WY + $WH / 2, t('{n} ft', ['n' => $fmt($hFt)]), 'wall') ?>

            <!-- Printable area: width in the bottom border, height in the right border -->
            <line x1="<?= $PX + 4 ?>" y1="<?= $PY + $PH + $M / 2 ?>" x2="<?= $PX + $PW - 4 ?>" y2="<?= $PY + $PH + $M / 2 ?>" class="wp-dim wp-dim-print" marker-start="url(#wp-arrow-print)" marker-end="url(#wp-arrow-print)"/>
            <?= $tag($PX + $PW / 2, $PY + $PH + $M / 2, t('Print area {n} ft', ['n' => $fmt($pwFt)]), 'print') ?>
            <line x1="<?= $PX + $PW + $M / 2 ?>" y1="<?= $PY + 4 ?>" x2="<?= $PX + $PW + $M / 2 ?>" y2="<?= $PY + $PH - 4 ?>" class="wp-dim wp-dim-print" marker-start="url(#wp-arrow-print)" marker-end="url(#wp-arrow-print)"/>
            <?= $tag($PX + $PW + $M / 2, $PY + $PH / 2, t('{n} ft', ['n' => $fmt($phFt)]), 'print') ?>

            <!-- Border width, in the top-left corner -->
            <?= $tag($WX + $M / 2 + 22, $WY + $M / 2, t('{n} ft', ['n' => $fmt($mFt)]), 'border') ?>
          </g>
        </svg>
        <div class="wp-drop-hint" aria-hidden="true"><?= e(t('Drop your image here')) ?></div>
        <figcaption class="wp-legend">
          <span class="wp-legend-note"><?= e(t('Example room, drawn to scale')) ?></span>
          <span><i class="wp-key wp-key-print"></i><?= e(t('Printable area ({pw} × {ph} ft)', ['pw' => $fmt($pwFt), 'ph' => $fmt($phFt)])) ?></span>
          <span><i class="wp-key wp-key-border"></i><?= e(t('Not printed ({m} ft border)', ['m' => $fmt($mFt)])) ?></span>
        </figcaption>
      </figure>

      <div class="wp-panel">
        <noscript><p class="notice"><?= e(t('Turn on JavaScript to try other designs or upload your own.')) ?></p></noscript>
        <div class="wp-controls" data-wp-controls hidden>
          <fieldset class="wp-group">
            <legend><?= e(t('Sample designs')) ?></legend>
            <div class="wp-samples" data-wp-samples>
              <?php foreach ($samples as $i => $s): ?>
              <button type="button" class="wp-thumb" data-wp-sample="<?= asset('img/samples/' . $s['file']) ?>" data-name="<?= e(t($s['name'])) ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>">
                <img src="<?= asset('img/samples/' . $thumb($s['file'])) ?>" alt="" width="80" height="56" loading="lazy" decoding="async">
                <span><?= e(t($s['name'])) ?></span>
              </button>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <div class="wp-col">
          <div class="wp-group">
            <p class="wp-group-title"><?= e(t('Your own design')) ?></p>
            <label class="btn btn-outline wp-upload-btn">
              <?= icon('plus') ?><?= e(t('Upload image')) ?>
              <input type="file" accept=".png,.jpg,.jpeg,image/png,image/jpeg" class="visually-hidden" data-wp-file>
            </label>
            <button type="button" class="link-btn wp-remove" data-wp-remove hidden><?= e(t('Remove my design')) ?></button>
            <p class="field-help"><?= e(t('PNG or JPG, up to 15 MB. You can also drag it onto the wall. Your image stays on your device; it is not uploaded to us.')) ?></p>
          </div>

          <fieldset class="wp-group">
            <legend><?= e(t('How the design fits')) ?></legend>
            <div class="choices">
              <label class="choice"><input type="radio" name="wp-fit" value="meet" checked data-wp-fit><span><?= e(t('Whole design')) ?></span></label>
              <label class="choice"><input type="radio" name="wp-fit" value="slice" data-wp-fit><span><?= e(t('Fill print area')) ?></span></label>
            </div>
            <p class="field-help" data-wp-fit-help><?= e(t('The whole design is shown, scaled to fit inside the printable area.')) ?></p>
          </fieldset>

          <label class="check"><input type="checkbox" checked data-wp-guides-toggle> <?= e(t('Show measurements')) ?></label>
          </div>

          <div class="wp-result" aria-live="polite">
            <p class="wp-result-name" data-wp-name><?= e(t($first['name'])) ?></p>
            <p data-wp-size></p>
            <p class="wp-warning" data-wp-warning hidden></p>
            <div class="btn-row">
              <button type="button" class="btn btn-primary btn-sm" data-wp-use><?= icon('calc') ?><?= e(t('Use this size in my quote')) ?></button>
            </div>
          </div>
          <p class="wp-error" role="alert" data-wp-error hidden></p>
        </div>
      </div>
    </div>
  </div>
</section>
<script src="<?= asset('js/wall-preview.js') ?>" defer></script>
