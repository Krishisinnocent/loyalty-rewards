<?php
/** Single-series column chart drawn as SVG on the server. */
$width = 720;
$height = 230;
$left = 36;
$bottom = 28;
$top = 18;
$plot = $height - $top - $bottom;
$peak = max($series ?: [0]);
$max = max(4, (int) (ceil($peak / 4) * 4));
$slot = ($width - $left) / max(1, count($series));
$bar = min(24, $slot * 0.6);
?>
<div class="chart" data-chart>
    <div class="scroll">
        <svg viewBox="0 0 <?= $width ?> <?= $height ?>" role="img" aria-label="Boxes claimed per day. The same figures are in the table below.">
            <?php foreach ([0, $max / 2, $max] as $tick):
                $y = $top + $plot - $plot * $tick / $max; ?>
                <line class="grid" x1="<?= $left ?>" x2="<?= $width ?>" y1="<?= $y ?>" y2="<?= $y ?>"/>
                <text class="axis" x="<?= $left - 8 ?>" y="<?= $y + 4 ?>" text-anchor="end"><?= (int) $tick ?></text>
            <?php endforeach; ?>
            <?php $i = 0;
            foreach ($series as $day => $count):
                $x = $left + $slot * $i + ($slot - $bar) / 2;
                $h = round($plot * $count / $max, 2);
                $base = $top + $plot;
                $r = min(4, $h);
                $label = date('j M', strtotime($day)) . ': ' . $count . ($count === 1 ? ' box' : ' boxes'); ?>
                <g class="column" tabindex="0" data-tip="<?= e($label) ?>" aria-label="<?= e($label) ?>">
                    <rect class="hit" x="<?= round($left + $slot * $i, 2) ?>" y="<?= $top ?>" width="<?= round($slot, 2) ?>" height="<?= $plot ?>"/>
                    <?php if ($count > 0): ?>
                        <path class="bar" d="M<?= round($x, 2) ?> <?= $base ?>v-<?= $h - $r ?>q0-<?= $r ?> <?= $r ?>-<?= $r ?>h<?= round($bar - 2 * $r, 2) ?>q<?= $r ?> 0 <?= $r ?> <?= $r ?>v<?= $h - $r ?>z"/>
                    <?php endif; ?>
                    <?php if ($count === $peak && $count > 0): ?>
                        <text class="value" x="<?= round($x + $bar / 2, 2) ?>" y="<?= $base - $h - 6 ?>" text-anchor="middle"><?= $count ?></text>
                    <?php endif; ?>
                </g>
                <?php if ((count($series) - 1 - $i) % 2 === 0): ?>
                    <text class="axis" x="<?= round($x + $bar / 2, 2) ?>" y="<?= $height - 8 ?>" text-anchor="middle"><?= e(date('j M', strtotime($day))) ?></text>
                <?php endif; ?>
                <?php $i++;
            endforeach; ?>
        </svg>
    </div>
    <div class="tip" hidden></div>
    <details>
        <summary>Show as a table</summary>
        <table>
            <thead><tr><th>Day</th><th class="num">Boxes claimed</th></tr></thead>
            <tbody>
            <?php foreach ($series as $day => $count): ?>
                <tr><td><?= e(nice_date($day)) ?></td><td class="num"><?= $count ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </details>
</div>
