<?php
$pageTitle = 'Audit Log';
require __DIR__ . '/layouts/admin.php';
?>
<div class="flex-between mb-6">
    <div style="font-size:22px;font-weight:800">📜 Audit Log</div>
    <a href="/admin/audit-log/export" class="btn btn-ghost btn-sm">📥 Export CSV</a>
</div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Date/Time</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
            <tr>
                <td style="font-size:12px;color:var(--text-dim);white-space:nowrap"><?= date('M j, Y H:i:s',strtotime($log['created_at'])) ?></td>
                <td style="font-size:12px"><?= $log['email'] ? h($log['first_name'].' '.$log['last_name']) : '<span style="color:var(--text-muted)">System</span>' ?></td>
                <td><code style="font-size:12px"><?= h($log['action']) ?></code></td>
                <td style="font-size:12px;color:var(--text-dim)">
                    <?= h($log['entity_type']) ?><?= $log['entity_id'] ? ' #'.$log['entity_id'] : '' ?>
                </td>
                <td style="font-size:12px;color:var(--text-muted)"><?= h($log['ip_address']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if(($pages??1)>1): ?><div class="pagination"><?php for($p=1;$p<=$pages;$p++): ?><a href="?page=<?=$p?>" class="page-btn <?=$p==($_GET['page']??1)?'active':''?>"><?=$p?></a><?php endfor; ?></div><?php endif; ?>
</div>
<?php include __DIR__ . '/layouts/admin-footer.php'; ?>
