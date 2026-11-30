<?php
$labels = [
    'approved' => 'Accepted', 'pending' => 'Held for review', 'bad_format' => 'Badly formed code',
    'not_found' => 'Code does not exist', 'already_used' => 'Used by someone else', 'own_repeat' => 'Entered own code again',
    'void' => 'Voided code', 'not_active' => 'Batch not activated', 'expired' => 'Expired code',
    'rate_limited' => 'Blocked: too many tries', 'daily_limit' => 'Daily limit reached',
];
echo e($labels[$outcome] ?? $outcome);
