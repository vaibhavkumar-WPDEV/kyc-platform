<?php
$pageTitle = 'Payments';
require __DIR__ . '/layouts/admin.php';
?>
<div class="flex-between mb-6"><div style="font-size:22px;font-weight:800">💳 Payments</div></div>
<!-- Stats -->
<div class="stats-row mb-4">
    <div class="stat green"><div class="stat-label">Total Revenue</div><div class="stat-value" style="color:var(--green)">$<?= number_format($paymentStats['total_revenue']??0) ?></div></div>
    <div class="stat blue"><div class="stat-label">Completed</div><div class="stat-value" style="color:var(--blue)"><?= $paymentStats['completed']??0 ?></div></div>
    <div class="stat amber"><div class="stat-label">Pending</div><div class="stat-value" style="color:var(--amber)"><?= $paymentStats['pending']??0 ?></div></div>
    <div class="stat cyan"><div class="stat-label">Last 30 Days</div><div class="stat-value" style="color:var(--cyan)">$<?= number_format($paymentStats['revenue_30d']??0) ?></div></div>
</div>
<!-- Filters -->
<div class="card mb-4">
    <form method="GET" class="flex-gap">
        <select name="status" style="width:140px">
            <option value="">All Status</option>
            <?php foreach(['pending','completed','failed','refunded'] as $s): ?>
                <option value="<?=$s?>" <?=($_GET['status']??'')===$s?'selected':''?>><?=ucfirst($s)?></option>
            <?php endforeach; ?>
        </select>
        <select name="gateway" style="width:130px">
            <option value="">All Gateways</option>
            <?php foreach(['stripe','paypal','free','manual'] as $g): ?>
                <option value="<?=$g?>" <?=($_GET['gateway']??'')===$g?'selected':''?>><?=ucfirst($g)?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-ghost btn-sm">🔍 Filter</button>
    </form>
</div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>User</th><th>Plan</th><th>Amount</th><th>Gateway</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
            <tr>
                <td><code style="font-size:11px">#<?=$p['id']?></code></td>
                <td><div style="font-weight:600;color:var(--text)"><?=h($p['first_name'].' '.$p['last_name'])?></div><div style="font-size:11px;color:var(--text-dim)"><?=h($p['email'])?></div></td>
                <td style="font-size:12px"><?=h($p['plan_name']??'—')?></td>
                <td style="font-family:'JetBrains Mono',monospace;font-weight:700">$<?=number_format($p['amount'],2)?></td>
                <td style="text-transform:capitalize;font-size:12px"><?=h($p['gateway'])?></td>
                <td><span class="badge badge-<?=$p['status']?>"><?=ucfirst($p['status'])?></span></td>
                <td style="font-size:12px;color:var(--text-dim)"><?=date('M j, Y',strtotime($p['created_at']))?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if(($pages??1)>1): ?><div class="pagination"><?php for($p=1;$p<=$pages;$p++): ?><a href="?<?=http_build_query(array_merge($_GET,['page'=>$p]))?>" class="page-btn <?=$p==($_GET['page']??1)?'active':''?>"><?=$p?></a><?php endfor; ?></div><?php endif; ?>
</div>
<?php include __DIR__ . '/layouts/admin-footer.php'; ?>
