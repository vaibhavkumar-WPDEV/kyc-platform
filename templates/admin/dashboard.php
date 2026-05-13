<?php
$pageTitle = 'Dashboard';
require __DIR__ . '/layouts/admin.php';
?>

<div class="stats-row">
    <div class="stat blue">
        <div class="stat-label">Total Applications</div>
        <div class="stat-value" style="color:var(--blue)"><?= number_format($kycStats['total'] ?? 0) ?></div>
        <div class="stat-sub"><?= $kycStats['draft'] ?? 0 ?> in draft</div>
    </div>
    <div class="stat amber">
        <div class="stat-label">Awaiting Review</div>
        <div class="stat-value" style="color:var(--amber)"><?= number_format(($kycStats['pending'] ?? 0) + ($kycStats['under_review'] ?? 0)) ?></div>
        <div class="stat-sub"><?= $kycStats['under_review'] ?? 0 ?> under review</div>
    </div>
    <div class="stat green">
        <div class="stat-label">Approved</div>
        <div class="stat-value" style="color:var(--green)"><?= number_format($kycStats['approved'] ?? 0) ?></div>
        <div class="stat-sub"><?= $kycStats['total'] > 0 ? round(($kycStats['approved']/$kycStats['total'])*100) : 0 ?>% approval rate</div>
    </div>
    <div class="stat red">
        <div class="stat-label">AML Flagged</div>
        <div class="stat-value" style="color:var(--red)"><?= number_format($kycStats['aml_flagged'] ?? 0) ?></div>
        <div class="stat-sub"><?= $kycStats['high_risk'] ?? 0 ?> high risk</div>
    </div>
    <div class="stat green">
        <div class="stat-label">Revenue (Total)</div>
        <div class="stat-value" style="color:var(--green)">$<?= number_format($paymentStats['total_revenue'] ?? 0) ?></div>
        <div class="stat-sub">$<?= number_format($paymentStats['revenue_30d'] ?? 0) ?> last 30d</div>
    </div>
    <div class="stat cyan">
        <div class="stat-label">Users</div>
        <div class="stat-value" style="color:var(--cyan)"><?= number_format($userStats['total'] ?? 0) ?></div>
        <div class="stat-sub">+<?= $userStats['new_30d'] ?? 0 ?> last 30 days</div>
    </div>
</div>

<div class="grid-2 mb-6">
    <!-- Revenue Chart -->
    <div class="card">
        <div class="card-hd">
            <div class="card-title">Revenue (12 Months)</div>
        </div>
        <canvas id="revenueChart" height="180"></canvas>
    </div>

    <!-- Applications by Status -->
    <div class="card">
        <div class="card-hd">
            <div class="card-title">Applications by Status</div>
        </div>
        <canvas id="statusChart" height="180"></canvas>
    </div>
</div>

<div class="grid-2 mb-6">
    <!-- Pending Queue -->
    <div class="card">
        <div class="card-hd">
            <div class="card-title">⏳ Review Queue</div>
            <a href="/admin/applications?status=pending" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <?php if ($recentApps): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Applicant</th><th>Risk</th><th>Submitted</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentApps as $a): ?>
                    <tr>
                        <td>
                            <?php if ($a['aml_flag']): ?><span class="badge badge-aml" style="margin-right:4px">AML</span><?php endif; ?>
                            <strong style="color:var(--text)"><?= h($a['name']) ?></strong><br>
                            <span style="font-size:12px;color:var(--text-dim)"><?= h($a['email']) ?></span>
                        </td>
                        <td><span class="badge badge-<?= h($a['risk_level']) ?>"><?= strtoupper($a['risk_level']) ?></span></td>
                        <td style="font-size:12px;color:var(--text-dim)"><?= $a['submitted_at'] ? date('M j', strtotime($a['submitted_at'])) : '—' ?></td>
                        <td><a href="/admin/applications/<?= $a['id'] ?>" class="btn btn-ghost btn-sm">Review</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div style="text-align:center;padding:40px;color:var(--text-muted)">
                <div style="font-size:32px;margin-bottom:8px">✅</div>
                All caught up! No pending applications.
            </div>
        <?php endif; ?>
    </div>

    <!-- Top Countries -->
    <div class="card">
        <div class="card-hd">
            <div class="card-title">🌍 Top Countries</div>
        </div>
        <?php foreach ($topCountries as $c): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
            <div style="font-size:13px;color:var(--text)"><?= h($c['country_name'] ?: $c['country_code']) ?></div>
            <div style="display:flex;align-items:center;gap:8px">
                <div style="width:100px;background:var(--bg3);border-radius:99px;height:6px;overflow:hidden">
                    <?php $pct = $kycStats['total'] > 0 ? ($c['count']/$kycStats['total'])*100 : 0; ?>
                    <div style="width:<?= min(100,$pct) ?>%;height:100%;background:var(--blue);border-radius:99px"></div>
                </div>
                <span style="font-size:12px;color:var(--text-dim);width:24px;text-align:right"><?= $c['count'] ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
const chartDefaults = {
    plugins: { legend: { labels: { color: '#8892a4', font: { family: 'Inter' } } } },
    scales: {
        x: { grid: { color: '#2a3349' }, ticks: { color: '#8892a4' } },
        y: { grid: { color: '#2a3349' }, ticks: { color: '#8892a4' } }
    }
};

// Revenue Chart
const revenueData = <?= json_encode($revenueChart) ?>;
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: revenueData.map(r => r.month),
        datasets: [{
            label: 'Revenue ($)',
            data: revenueData.map(r => parseFloat(r.revenue)),
            backgroundColor: 'rgba(59,130,246,.4)',
            borderColor: '#3b82f6',
            borderWidth: 1,
            borderRadius: 4,
        }]
    },
    options: { ...chartDefaults, responsive: true, maintainAspectRatio: false }
});

// Status Donut
const statusData = <?= json_encode($appsByStatus) ?>;
const statusColors = { pending:'#f59e0b', approved:'#22c55e', rejected:'#ef4444', under_review:'#3b82f6', draft:'#5a6478', resubmit:'#a855f7' };
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: statusData.map(s => s.status),
        datasets: [{
            data: statusData.map(s => s.count),
            backgroundColor: statusData.map(s => statusColors[s.status] || '#5a6478'),
            borderWidth: 0,
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'right', labels: { color: '#8892a4', padding: 12 } } }
    }
});
</script>

<?php include __DIR__ . '/layouts/admin-footer.php'; ?>
