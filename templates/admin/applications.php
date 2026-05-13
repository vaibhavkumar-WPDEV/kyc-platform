<?php
$pageTitle = 'KYC Applications';
require __DIR__ . '/layouts/admin.php';
?>

<div class="flex-between mb-6">
    <div style="font-size:22px;font-weight:800">📋 Applications</div>
    <div class="flex-gap">
        <a href="/admin/applications/export" class="btn btn-ghost btn-sm">📥 Export CSV</a>
    </div>
</div>

<!-- Stats Row -->
<div class="stats-row" style="margin-bottom:20px">
    <?php foreach ([
        ['All','total','blue',''],
        ['Pending',$kycStats['pending'],'amber','pending'],
        ['Under Review',$kycStats['under_review'],'blue','under_review'],
        ['Approved',$kycStats['approved'],'green','approved'],
        ['Rejected',$kycStats['rejected'],'red','rejected'],
        ['AML Flagged',$kycStats['aml_flagged'],'red','aml'],
    ] as [$label,$val,$color,$statusFilter]): ?>
    <a href="/admin/applications<?= $statusFilter ? '?status='.$statusFilter : '' ?>"
       style="text-decoration:none"
       class="stat <?= $color ?>">
        <div class="stat-label"><?= $label ?></div>
        <div class="stat-value" style="color:var(--<?= $color ?>)"><?= number_format($val ?? 0) ?></div>
    </a>
    <?php endforeach; ?>
</div>

<!-- Filters -->
<div class="card mb-4">
    <form method="GET" class="flex-gap" style="flex-wrap:wrap">
        <input type="text" name="search" value="<?= h($_GET['search']??'') ?>" placeholder="Search name, email..." style="max-width:220px">
        <select name="status" style="width:140px">
            <option value="">All Status</option>
            <?php foreach (['pending','under_review','approved','rejected','draft','resubmit'] as $s): ?>
                <option value="<?= $s ?>" <?= ($_GET['status']??'')===$s?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$s)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="risk" style="width:130px">
            <option value="">All Risk</option>
            <?php foreach (['low','medium','high','very_high'] as $r): ?>
                <option value="<?= $r ?>" <?= ($_GET['risk']??'')===$r?'selected':'' ?>><?= ucfirst(str_replace('_',' ',$r)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-ghost btn-sm">🔍 Filter</button>
        <a href="/admin/applications" class="btn btn-ghost btn-sm">✕ Clear</a>
    </form>
</div>

<div class="card">
    <div style="font-size:12px;color:var(--text-muted);margin-bottom:10px"><?= number_format($total) ?> results</div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Applicant</th><th>Country</th><th>Level</th><th>Risk</th><th>Status</th><th>AML</th><th>Submitted</th><th>Action</th></tr>
            </thead>
            <tbody>
            <?php if ($apps): ?>
            <?php foreach ($apps as $a):
                $badge = match($a['status']) {
                    'approved'=>'approved','rejected'=>'rejected','pending'=>'pending',
                    'under_review'=>'review','resubmit'=>'resubmit',default=>'draft'
                };
            ?>
            <tr>
                <td style="font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)">#<?= $a['id'] ?></td>
                <td>
                    <div style="font-weight:600;color:var(--text)"><?= h($a['display_name']) ?></div>
                    <div style="font-size:11px;color:var(--text-dim)"><?= h($a['email']) ?></div>
                </td>
                <td><code style="font-size:11px"><?= h($a['country_code'] ?: '—') ?></code></td>
                <td style="font-size:12px;color:var(--text-dim)"><?= ucfirst($a['verification_level']) ?></td>
                <td><span class="badge badge-<?= $a['risk_level'] ?>"><?= strtoupper(substr($a['risk_level'],0,3)) ?> <?= $a['risk_score'] ?></span></td>
                <td><span class="badge badge-<?= $badge ?>"><?= ucfirst(str_replace('_',' ',$a['status'])) ?></span></td>
                <td><?= $a['aml_flag'] ? '<span class="badge badge-aml">⚠️</span>' : '—' ?></td>
                <td style="font-size:12px;color:var(--text-dim)"><?= $a['submitted_at'] ? date('M j, Y',strtotime($a['submitted_at'])) : '—' ?></td>
                <td><a href="/admin/applications/<?= $a['id'] ?>" class="btn btn-ghost btn-sm">Review →</a></td>
            </tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text-muted)">No applications found</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (($pages??1) > 1): ?>
    <div class="pagination">
        <?php for ($p=1;$p<=$pages;$p++): ?>
            <a href="?<?= http_build_query(array_merge($_GET,['page'=>$p])) ?>"
               class="page-btn <?= $p==($_GET['page']??1)?'active':'' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/layouts/admin-footer.php'; ?>
