<h1>History</h1>
<section class="panel">
    <h2>Points</h2>
    <?= partial('ledger_table', ['entries' => $entries]) ?>
    <?= partial('pager', ['pager' => $pager, 'base' => '/history']) ?>
</section>
<section class="panel">
    <h2>Boxes you claimed</h2>
    <?= partial('claim_table', ['claims' => $claims]) ?>
</section>
