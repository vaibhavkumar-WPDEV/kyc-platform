<?php
$pageTitle = 'Country Compliance Rules';
require __DIR__ . '/../layouts/admin.php';
$riskColors = ['low'=>'green','medium'=>'amber','high'=>'red','very_high'=>'red','blocked'=>'red'];
?>

<div class="flex-between mb-6">
    <div style="font-size:22px;font-weight:800">🌍 Country Compliance Rules</div>
    <div style="font-size:13px;color:var(--text-dim)"><?= count($countries) ?> countries configured</div>
</div>

<?php if ($flash_success ?? null): ?>
    <div class="alert alert-success">✅ <?= h($flash_success) ?></div>
<?php endif; ?>

<div class="alert alert-info mb-6">
    Rules here control what KYC level, data retention, and AML checks are applied per country.
    <strong>FATF Blacklist</strong> and <strong>Sanctioned</strong> countries will be blocked from submitting applications.
</div>

<!-- Filter -->
<div class="flex-gap mb-4" style="flex-wrap:wrap">
    <?php foreach (['all','low','medium','high','very_high'] as $r): ?>
        <a href="?risk=<?= $r ?>" class="btn btn-ghost btn-sm <?= ($_GET['risk']??'all')===$r ? 'btn-primary' : '' ?>">
            <?= ucfirst(str_replace('_',' ',$r)) ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Country</th>
                    <th>Code</th>
                    <th>Regulation</th>
                    <th>Risk</th>
                    <th>KYC</th>
                    <th>EDD</th>
                    <th>Sanctioned</th>
                    <th>FATF</th>
                    <th>Retention</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $filterRisk = $_GET['risk'] ?? 'all';
            foreach ($countries as $c):
                if ($filterRisk !== 'all' && $c['risk_level'] !== $filterRisk) continue;
            ?>
                <tr>
                    <td style="font-weight:600;color:var(--text)"><?= h($c['country_name']) ?></td>
                    <td><code><?= h($c['country_code']) ?></code></td>
                    <td style="font-size:12px;color:var(--text-dim)"><?= h($c['regulation'] ?? '—') ?></td>
                    <td>
                        <span class="badge badge-<?= h($riskColors[$c['risk_level']] ?? 'draft') ?>">
                            <?= strtoupper(str_replace('_',' ',$c['risk_level'])) ?>
                        </span>
                    </td>
                    <td><?= $c['kyc_required'] ? '✅' : '❌' ?></td>
                    <td><?= $c['enhanced_due_diligence'] ? '<span style="color:var(--amber)">⚠️</span>' : '—' ?></td>
                    <td><?= $c['is_sanctioned'] ? '<span style="color:var(--red)">🚫</span>' : '—' ?></td>
                    <td><?= $c['fatf_blacklist'] ? '<span style="color:var(--red)">🔴</span>' : '—' ?></td>
                    <td style="font-size:12px;color:var(--text-dim)"><?= h($c['data_retention_years']) ?>yr</td>
                    <td>
                        <button onclick="editCountry(<?= htmlspecialchars(json_encode($c),ENT_QUOTES) ?>)"
                                class="btn btn-ghost btn-sm">Edit</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Country Edit Modal -->
<div id="countryModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:200;padding:40px 20px;overflow-y:auto">
    <div style="max-width:500px;margin:0 auto">
        <div class="card">
            <div class="card-hd">
                <div class="card-title" id="countryModalTitle">Edit Country</div>
                <button onclick="document.getElementById('countryModal').style.display='none'" class="btn btn-ghost btn-sm">✕</button>
            </div>
            <form method="POST" action="/admin/settings/compliance/save">
                <?= csrf_field() ?>
                <input type="hidden" name="country_code" id="c_code">

                <div class="form-group">
                    <label>Risk Level</label>
                    <select name="risk_level" id="c_risk">
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="very_high">Very High</option>
                        <option value="blocked">Blocked</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Data Retention (Years)</label>
                    <input type="number" name="data_retention_years" id="c_retention" min="1" max="25" value="5">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
                    <?php foreach ([
                        ['kyc_required','KYC Required'],
                        ['enhanced_due_diligence','Enhanced Due Diligence'],
                        ['is_sanctioned','Sanctioned Country'],
                        ['is_high_risk','High Risk Flag'],
                        ['fatf_blacklist','FATF Blacklist'],
                    ] as [$field,$label]): ?>
                    <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-weight:500;font-size:13px;cursor:pointer">
                        <label class="toggle"><input type="checkbox" name="<?= $field ?>" id="c_<?= $field ?>"><span class="toggle-slider"></span></label>
                        <?= $label ?>
                    </label>
                    <?php endforeach; ?>
                </div>

                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" id="c_notes" rows="2"></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Save Country Rules</button>
            </form>
        </div>
    </div>
</div>

<script>
function editCountry(c) {
    document.getElementById('countryModalTitle').textContent = 'Edit: ' + c.country_name + ' (' + c.country_code + ')';
    document.getElementById('c_code').value = c.country_code;
    document.getElementById('c_risk').value = c.risk_level;
    document.getElementById('c_retention').value = c.data_retention_years;
    document.getElementById('c_notes').value = c.notes || '';
    ['kyc_required','enhanced_due_diligence','is_sanctioned','is_high_risk','fatf_blacklist'].forEach(f => {
        const el = document.getElementById('c_' + f);
        if (el) el.checked = c[f] == 1;
    });
    document.getElementById('countryModal').style.display = 'block';
}
</script>

<?php include __DIR__ . '/../layouts/admin-footer.php'; ?>
