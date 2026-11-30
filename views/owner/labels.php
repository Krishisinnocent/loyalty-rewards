<div class="print-bar">
    <p><strong><?= e($batch['batch_no']) ?></strong>, <?= count($labels) ?> labels. Put one inside each sealed box, covered by a scratch strip.</p>
    <button class="btn" type="button" data-print>Print</button>
</div>
<ul class="labels">
    <?php foreach ($labels as $label): ?>
        <li>
            <div class="qr" data-qr="<?= e($label['link']) ?>"></div>
            <div>
                <strong><?= e($batch['product_name']) ?></strong>
                <code><?= e($label['code']) ?></code>
                <small>Scan, or enter this code at <?= e(rtrim(\App\Support\Config::get('APP_URL'), '/')) ?>/claim<br>Valid until <?= e(nice_date($batch['expires_on'])) ?></small>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
