<?php /** @var array $members  @var Paginator $pager  @var array $filters  @var string $sort */ ?>
<header class="page-header">
    <div><h1>Members</h1><p>Deactivated members cannot log in. Their bookings and payments are kept.</p></div>
    <a class="btn btn--secondary" href="<?= e(url('/admin/members/create-admin')) ?>"><?= icon('plus') ?><span>Add admin</span></a>
</header>

<form class="toolbar" method="GET" action="<?= e(url('/admin/members')) ?>" role="search" aria-label="Filter members">
    <?php partial('field', ['name' => 'q', 'label' => 'Search', 'type' => 'search', 'value' => $filters['q'], 'hideOptional' => true, 'class' => 'field--grow', 'attrs' => ['placeholder' => 'Name, email or phone']]); ?>
    <?php partial('field', ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'value' => $filters['status'], 'hideOptional' => true, 'placeholder' => 'Everyone', 'options' => ['active' => 'Active', 'inactive' => 'Deactivated']]); ?>
    <?php partial('field', ['name' => 'sort', 'label' => 'Sort by', 'type' => 'select', 'value' => $sort, 'hideOptional' => true, 'options' => ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'name' => 'Name A–Z']]); ?>
    <div class="cluster"><button class="btn btn--secondary" type="submit"><?= icon('filter') ?><span>Apply</span></button><?php if (array_filter($filters)): ?><a class="btn btn--ghost" href="<?= e(url('/admin/members')) ?>">Reset</a><?php endif; ?></div>
</form>

<?php if (!$members): ?>
    <?php partial('empty-state', ['icon' => 'users', 'title' => 'No members found', 'text' => array_filter($filters) ? 'Try a different search or reset the filters.' : 'Members appear here after they create an account.', 'action' => array_filter($filters) ? ['label' => 'Reset filters', 'href' => url('/admin/members')] : null]); ?>
<?php else: ?>
    <p class="result-count"><?= e(plural($pager->total, 'member')) ?></p>
    <div class="table-wrap mt-3">
        <table class="table table--stack">
            <thead><tr><th scope="col">Member</th><th scope="col">Phone</th><th scope="col">Joined</th><th scope="col">Orders</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
                <?php foreach ($members as $member): $active = (bool) $member['is_active']; ?>
                    <tr>
                        <td data-label="Member"><span class="cell-main"><?= e($member['name']) ?></span><span class="cell-sub"><?= e($member['email']) ?></span></td>
                        <td data-label="Phone" class="nowrap"><?= e($member['phone']) ?></td>
                        <td data-label="Joined" class="nowrap"><?= e(format_date($member['created_at'])) ?></td>
                        <td data-label="Orders" class="num"><?php if ($member['order_count'] > 0): ?><a href="<?= e(url('/admin/orders?member=' . $member['id'])) ?>"><?= (int) $member['order_count'] ?></a><?php else: ?>0<?php endif; ?></td>
                        <td data-label="Status"><?php partial('status-badge', ['status' => $active ? 'active' : 'inactive']); ?></td>
                        <td data-label="" class="cell-actions">
                            <form method="POST" action="<?= e(url('/admin/members/' . $member['id'] . ($active ? '/deactivate' : '/activate'))) ?>"
                                  data-confirm="<?= $active ? e($member['name']) . ' will be logged out and unable to log in. Their bookings and payments stay on record, and you can reactivate them later.' : e($member['name']) . ' will be able to log in again.' ?>"
                                  data-confirm-title="<?= $active ? 'Deactivate this member?' : 'Reactivate this member?' ?>"
                                  data-confirm-label="<?= $active ? 'Deactivate' : 'Reactivate' ?>" <?= $active ? '' : 'data-confirm-tone="neutral"' ?>>
                                <?= Csrf::field() ?>
                                <button class="btn <?= $active ? 'btn--ghost' : 'btn--secondary' ?> btn--sm" type="submit"><?= $active ? 'Deactivate' : 'Reactivate' ?><span class="visually-hidden"> <?= e($member['name']) ?></span></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php partial('pagination', ['pager' => $pager, 'label' => 'Member pages']); ?>
<?php endif; ?>
