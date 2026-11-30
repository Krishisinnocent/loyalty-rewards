<div class="page-head"><h1>Customers</h1></div>
<form method="get" action="<?= e(url('/owner/customers')) ?>" class="inline-form">
    <label for="q">Search</label>
    <input id="q" type="search" name="q" value="<?= e($search) ?>" placeholder="Name, email or mobile">
    <button class="btn">Search</button>
</form>
<section class="panel">
    <?php if ($customers === []): ?>
        <p class="empty"><?= $search === '' ? 'No customers yet.' : 'No customer matches that search.' ?></p>
    <?php else: ?>
        <div class="scroll">
            <table>
                <thead><tr><th>Name</th><th>Contact</th><th class="num">Boxes</th><th class="num">Balance</th><th>Joined</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($customers as $row): ?>
                    <tr>
                        <td><a href="<?= e(url('/owner/customer', ['id' => $row['id']])) ?>"><?= e($row['name']) ?></a></td>
                        <td><span><?= e($row['email']) ?><small class="block"><?= e($row['phone']) ?></small></span></td>
                        <td class="num"><?= (int) $row['boxes'] ?></td>
                        <td class="num"><?= points((int) $row['balance']) ?></td>
                        <td><?= e(nice_date($row['created_at'])) ?></td>
                        <td><?= badge($row['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= partial('pager', ['pager' => $pager, 'base' => '/owner/customers', 'query' => $search === '' ? [] : ['q' => $search]]) ?>
    <?php endif; ?>
</section>
