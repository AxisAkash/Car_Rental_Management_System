<section class="admin-shell">
    <div class="nv-container dashboard-layout">
        <?php require app_path('views/admin/partials/sidebar.php'); ?>
        <div class="admin-main">
            <div class="dashboard-head reveal"><div><p class="eyebrow">User management</p><h1>Members.</h1><p>Deactivated members cannot log in. Their bookings and payments stay on record.</p></div></div>
            <div class="table-shell reveal"><table class="data-table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Access</th></tr></thead><tbody>
            <?php foreach($members as $member): ?><tr id="member-row-<?= e($member['id']) ?>"><td><?= e($member['name']) ?></td><td><?= e($member['email']) ?></td><td><?= e($member['phone']) ?></td><td><?= e($member['address']) ?></td><td><form method="POST" action="<?= url('/admin/members/' . $member['id'] . ($member['is_active'] ? '/deactivate' : '/activate')) ?>"><?= Csrf::field() ?><button class="nv-btn <?= $member['is_active'] ? 'nv-btn-danger' : 'nv-btn-secondary' ?> nv-btn-small" type="submit"><?= $member['is_active'] ? 'Deactivate' : 'Reactivate' ?></button></form></td></tr><?php endforeach; ?>
            <?php if(!$members): ?><tr><td colspan="5">No members found.</td></tr><?php endif; ?>
            </tbody></table></div>
        </div>
    </div>
</section>
