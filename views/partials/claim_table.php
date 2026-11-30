<?php if ($claims === []): ?>
    <p class="empty">No boxes yet. Enter the code from your first box to start earning.</p>
<?php else: ?>
    <div class="scroll">
        <table>
            <thead><tr><th>Date</th><th>Product</th><th>Code ending</th><th class="num">Points</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($claims as $claim): ?>
                <tr>
                    <td><?= e(nice_datetime($claim['created_at'])) ?></td>
                    <td><?= e($claim['product_name']) ?></td>
                    <td><code><?= e($claim['code_hint']) ?></code></td>
                    <td class="num"><?= points((int) $claim['points']) ?></td>
                    <td><span><?= badge($claim['status']) ?>
                        <?php if ($claim['status'] === 'rejected' && $claim['review_note']): ?>
                            <small class="block"><?= e($claim['review_note']) ?></small>
                        <?php endif; ?></span>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
