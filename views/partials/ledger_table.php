<?php if ($entries === []): ?>
    <p class="empty">No points activity yet.</p>
<?php else: ?>
    <div class="scroll">
        <table>
            <thead><tr><th>Date</th><th>What happened</th><th class="num">Points</th></tr></thead>
            <tbody>
            <?php foreach ($entries as $entry): ?>
                <tr>
                    <td><?= e(nice_datetime($entry['created_at'])) ?></td>
                    <td><?= e($entry['entry_type'] === 'adjustment' ? 'Adjustment: ' . $entry['note'] : $entry['note']) ?></td>
                    <td class="num <?= $entry['delta'] < 0 ? 'minus' : 'plus' ?>"><?= $entry['delta'] > 0 ? '+' : '' ?><?= points((int) $entry['delta']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
