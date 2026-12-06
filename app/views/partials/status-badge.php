<?php
/**
 * Status pill with an icon and text, so it never relies on colour alone.
 * @var string $status
 */
$badges = [
    'pending' => ['clock', 'Pending payment'],
    'confirmed' => ['check-circle', 'Confirmed'],
    'completed' => ['flag', 'Completed'],
    'cancelled' => ['x-circle', 'Cancelled'],
    'available' => ['check', 'Available'],
    'unavailable' => ['x', 'Unavailable'],
    'active' => ['check', 'Active'],
    'inactive' => ['lock', 'Deactivated'],
];
[$iconName, $label] = $badges[$status] ?? ['info', ucfirst((string) $status)];
?>
<span class="badge badge--<?= e($status) ?>" data-status-badge><?= icon($iconName) ?><?= e($label) ?></span>
