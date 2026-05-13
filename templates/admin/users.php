<?php
$pageTitle = 'Users';
require __DIR__ . '/layouts/admin.php';
?>
<div class="flex-between mb-6">
    <div style="font-size:22px;font-weight:800">👥 Users</div>
</div>
<div class="card mb-4">
    <form method="GET" class="flex-gap" style="flex-wrap:wrap">
        <input type="text" name="search" value="<?= h($_GET['search']??'') ?>" placeholder="Search email or name..." style="max-width:250px">
        <select name="role" style="width:130px">
            <option value="">All Roles</option>
            <?php foreach (['applicant','reviewer','admin'] as $r): ?>
                <option value="<?= $r ?>" <?= ($_GET['role']??'')===$r?'selected':'' ?>><?= ucfirst($r) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-ghost btn-sm">🔍 Filter</button>
    </form>
</div>
<div class="card">
    <div style="font-size:12px;color:var(--text-muted);margin-bottom:10px"><?= number_format($total) ?> users</div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Plan</th><th>KYC</th><th>Email</th><th>Status</th><th>Joined</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td style="font-weight:600;color:var(--text)"><?= h($u['first_name'].' '.$u['last_name']) ?></td>
                <td style="font-size:12px;color:var(--text-dim)"><?= h($u['email']) ?></td>
                <td><span class="badge <?= $u['role']==='admin'?'badge-review':($u['role']==='reviewer'?'badge-pending':'badge-draft') ?>"><?= ucfirst($u['role']) ?></span></td>
                <td style="font-size:12px"><?= h($u['plan_name'] ?? 'None') ?></td>
                <td><?php if($u['kyc_status']): ?><span class="badge badge-<?= $u['kyc_status']==='approved'?'approved':($u['kyc_status']==='pending'?'pending':'draft') ?>"><?= ucfirst($u['kyc_status']) ?></span><?php else: ?>—<?php endif; ?></td>
                <td><?= $u['email_verified_at'] ? '<span class="badge badge-approved">✓</span>' : '<span class="badge badge-pending">✗</span>' ?></td>
                <td><?= $u['is_active'] ? '<span class="badge badge-approved">Active</span>' : '<span class="badge badge-rejected">Suspended</span>' ?></td>
                <td style="font-size:12px;color:var(--text-dim)"><?= date('M j, Y',strtotime($u['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (($pages??1) > 1): ?>
    <div class="pagination">
        <?php for($p=1;$p<=$pages;$p++): ?>
            <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>" class="page-btn <?= $p==($_GET['page']??1)?'active':'' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/layouts/admin-footer.php'; ?>
