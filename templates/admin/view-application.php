<?php
$pageTitle = 'Review Application #' . $app['id'];
require __DIR__ . '/layouts/admin.php';
$riskColors = ['low'=>'green','medium'=>'amber','high'=>'red','very_high'=>'red'];
$statusBadge = match($app['status']) {
    'approved'=>'approved','rejected'=>'rejected','pending'=>'pending',
    'under_review'=>'review','resubmit'=>'resubmit',default=>'draft'
};
?>

<!-- Breadcrumb -->
<div class="flex-gap mb-6" style="flex-wrap:wrap">
    <a href="/admin/applications" class="btn btn-ghost btn-sm">← Applications</a>
    <div style="font-size:22px;font-weight:800">Application #<?= $app['id'] ?></div>
    <span class="badge badge-<?= $statusBadge ?>"><?= ucfirst(str_replace('_',' ',$app['status'])) ?></span>
    <?php if ($app['aml_flag']): ?>
        <span class="badge badge-aml">⚠️ AML FLAGGED</span>
    <?php endif; ?>
    <?php if ($app['risk_level'] !== 'low'): ?>
        <span class="badge badge-<?= $riskColors[$app['risk_level']] ?? 'draft' ?>">
            RISK: <?= strtoupper(str_replace('_',' ',$app['risk_level'])) ?> (<?= $app['risk_score'] ?>)
        </span>
    <?php endif; ?>
</div>

<?php if ($flash_success ?? null): ?><div class="alert alert-success">✅ <?= h($flash_success) ?></div><?php endif; ?>
<?php if ($flash_error ?? null): ?><div class="alert alert-error">❌ <?= h($flash_error) ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start">

<!-- LEFT COLUMN -->
<div style="display:grid;gap:16px">

<!-- Applicant -->
<div class="card">
    <div class="card-hd"><div class="card-title">👤 Applicant Information</div></div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;font-size:13px">
        <?php $fields = [
            'Full Name'=>$app['full_name'],'Email'=>$app['email'],'Phone'=>$app['phone'],
            'Nationality'=>$app['nationality'],'Country'=>$app['country'],
            'Date of Birth'=>$app['date_of_birth'] ? date('M j, Y',strtotime($app['date_of_birth'])) : '—',
            'Address'=>implode(', ',array_filter([$app['address_line1'],$app['city'],$app['state']])),
            'Postal Code'=>$app['postal_code'],
            'Regulation'=>$app['regulation'] ?? $app['applicable_regulation'] ?? '—',
        ];
        foreach ($fields as $k => $v): ?>
        <div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.05em"><?= h($k) ?></div>
            <div style="font-weight:600;color:var(--text);margin-top:3px"><?= h($v ?: '—') ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Identity Document -->
<div class="card">
    <div class="card-hd"><div class="card-title">🪪 Identity Document</div></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:13px">
        <?php $docFields = [
            'Type'      => ucfirst(str_replace('_',' ',$app['doc_type'] ?? '—')),
            'Number'    => $app['doc_number'],
            'Expiry'    => $app['doc_expiry'] ? date('M j, Y',strtotime($app['doc_expiry'])) : '—',
            'Issued By' => $app['doc_issue_country'],
        ];
        foreach ($docFields as $k => $v): ?>
        <div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase"><?= h($k) ?></div>
            <div style="font-weight:600;color:var(--text);margin-top:3px"><?= h($v ?: '—') ?></div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($app['doc_expiry'] && strtotime($app['doc_expiry']) < time()): ?>
        <div class="alert alert-warning" style="margin-top:12px">⚠️ Document is EXPIRED</div>
    <?php endif; ?>
</div>

<!-- Compliance & Risk -->
<div class="card">
    <div class="card-hd"><div class="card-title">🛡️ Compliance & Risk Assessment</div></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;font-size:13px;margin-bottom:16px">
        <div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase">Risk Level</div>
            <div style="margin-top:4px"><span class="badge badge-<?= $riskColors[$app['risk_level']] ?? 'draft' ?>">
                <?= strtoupper(str_replace('_',' ',$app['risk_level'])) ?> (<?= $app['risk_score'] ?>)
            </span></div>
        </div>
        <div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase">PEP</div>
            <div style="margin-top:4px"><?= $app['is_pep'] ? '<span class="badge badge-rejected">⚠️ YES</span>' : '<span class="badge badge-approved">No</span>' ?></div>
        </div>
        <div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase">Sanctions</div>
            <div style="margin-top:4px"><?= $app['is_sanctioned'] ? '<span class="badge badge-rejected">FLAGGED</span>' : '<span class="badge badge-approved">Clear</span>' ?></div>
        </div>
        <div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase">AML Flag</div>
            <div style="margin-top:4px"><?= $app['aml_flag'] ? '<span class="badge badge-aml">⚠️ FLAGGED</span>' : '<span class="badge badge-approved">Clear</span>' ?></div>
        </div>
        <?php if ($countryRules ?? null): ?>
        <div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase">Country Risk</div>
            <div style="margin-top:4px"><span class="badge badge-<?= $riskColors[$countryRules['risk_level']] ?? 'draft' ?>"><?= strtoupper($countryRules['risk_level']) ?></span></div>
        </div>
        <div>
            <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase">Data Retention</div>
            <div style="font-weight:600;color:var(--text);margin-top:4px"><?= $countryRules['data_retention_years'] ?? 5 ?> years</div>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($countryRules && $countryRules['enhanced_due_diligence']): ?>
        <div class="alert alert-warning">⚠️ Enhanced Due Diligence required for this country (<?= h($countryRules['regulation']) ?>)</div>
    <?php endif; ?>

    <?php
    $pepResult = $app['pep_check_result'] ? json_decode($app['pep_check_result'],true) : null;
    if ($pepResult && $pepResult['status'] !== 'skipped'): ?>
        <div style="margin-top:12px;padding:12px;background:var(--bg3);border-radius:6px;font-size:12px">
            <div style="font-weight:700;margin-bottom:4px">ComplyAdvantage Result</div>
            Status: <?= h($pepResult['status']) ?> · Hits: <?= $pepResult['hits'] ?? 0 ?>
        </div>
    <?php endif; ?>

    <?php if ($app['stripe_verification_status']): ?>
        <div style="margin-top:12px;padding:12px;background:var(--bg3);border-radius:6px;font-size:12px">
            <div style="font-weight:700;margin-bottom:4px">🔵 Stripe Identity</div>
            Status: <code><?= h($app['stripe_verification_status']) ?></code>
        </div>
    <?php endif; ?>

    <?php if ($app['onfido_check_id']): ?>
        <div style="margin-top:12px;padding:12px;background:var(--bg3);border-radius:6px;font-size:12px">
            <div style="font-weight:700;margin-bottom:4px">🔵 Onfido Check</div>
            Check ID: <code><?= h($app['onfido_check_id']) ?></code>
        </div>
    <?php endif; ?>
</div>

<!-- Documents -->
<div class="card">
    <div class="card-hd"><div class="card-title">📎 Uploaded Documents</div></div>
    <?php if ($documents): ?>
    <div style="display:grid;gap:10px">
        <?php foreach ($documents as $doc): ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 12px;background:var(--bg3);border-radius:6px;border:1px solid var(--border)">
            <div>
                <div style="font-weight:600;font-size:13px;color:var(--text)"><?= h(ucwords(str_replace('_',' ',$doc['doc_type']))) ?></div>
                <div style="font-size:12px;color:var(--text-dim);margin-top:2px">
                    <?= h($doc['original_filename']) ?> · <?= number_format($doc['file_size']/1024,0) ?>KB · <?= h($doc['mime_type']) ?>
                    <?php if ($doc['virus_scan_status'] === 'clean'): ?>
                        <span class="badge badge-approved" style="margin-left:4px">✓ Clean</span>
                    <?php elseif ($doc['virus_scan_status'] === 'infected'): ?>
                        <span class="badge badge-rejected" style="margin-left:4px">⚠ INFECTED</span>
                    <?php endif; ?>
                </div>
            </div>
            <a href="/uploads/<?= urlencode(basename(dirname($doc['file_path']))) ?>/<?= urlencode($doc['stored_filename']) ?>"
               target="_blank" class="btn btn-ghost btn-sm">View 🔗</a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <p style="color:var(--text-dim);font-size:13px">No documents uploaded.</p>
    <?php endif; ?>
</div>

<!-- Audit Trail -->
<?php if ($auditLogs): ?>
<div class="card">
    <div class="card-hd">
        <div class="card-title">📜 Audit Trail</div>
        <a href="/admin/audit-log/export" class="btn btn-ghost btn-sm">Export CSV</a>
    </div>
    <div style="display:grid;gap:8px">
        <?php foreach ($auditLogs as $log): ?>
        <div style="display:flex;gap:12px;font-size:12px;padding:8px 0;border-bottom:1px solid var(--border)">
            <div style="color:var(--text-muted);white-space:nowrap;width:140px;flex-shrink:0">
                <?= date('M j, Y H:i', strtotime($log['created_at'])) ?>
            </div>
            <div>
                <span style="font-weight:600;color:var(--text)"><?= h(str_replace('_',' ',$log['action'])) ?></span>
                <?php if ($log['first_name']): ?>
                    by <span style="color:var(--blue)"><?= h($log['first_name'].' '.$log['last_name']) ?></span>
                <?php endif; ?>
                <span style="color:var(--text-muted)">· <?= h($log['ip_address']) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

</div><!-- /left -->

<!-- RIGHT COLUMN: Actions -->
<div style="display:grid;gap:16px;position:sticky;top:70px">

    <?php if (in_array($app['status'],['pending','under_review'])): ?>
    <!-- Approve -->
    <div class="card">
        <div style="font-size:13px;font-weight:700;margin-bottom:12px;color:var(--text)">Review Actions</div>

        <form method="POST" action="/admin/review" style="margin-bottom:10px">
            <?= csrf_field() ?>
            <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
            <input type="hidden" name="action" value="approve">
            <div class="form-group">
                <label>Notes (optional)</label>
                <textarea name="notes" rows="2" placeholder="Internal notes..."></textarea>
            </div>
            <button type="submit" class="btn btn-success" style="width:100%;justify-content:center"
                    onclick="return confirm('Approve this application?')">✅ Approve Application</button>
        </form>

        <form method="POST" action="/admin/review" style="margin-bottom:10px">
            <?= csrf_field() ?>
            <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
            <input type="hidden" name="action" value="under_review">
            <button type="submit" class="btn btn-ghost" style="width:100%;justify-content:center">🔍 Mark Under Review</button>
        </form>

        <form method="POST" action="/admin/review" style="margin-bottom:10px">
            <?= csrf_field() ?>
            <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
            <input type="hidden" name="action" value="request_resubmit">
            <div class="form-group">
                <label>Resubmit Instructions *</label>
                <textarea name="notes" rows="2" required placeholder="What the applicant must fix..."></textarea>
            </div>
            <button type="submit" class="btn btn-amber" style="width:100%;justify-content:center">📤 Request Resubmit</button>
        </form>

        <form method="POST" action="/admin/review">
            <?= csrf_field() ?>
            <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
            <input type="hidden" name="action" value="reject">
            <div class="form-group">
                <label>Rejection Reason *</label>
                <textarea name="rejection_reason" rows="2" required placeholder="Reason visible to applicant..."></textarea>
            </div>
            <button type="submit" class="btn btn-danger" style="width:100%;justify-content:center"
                    onclick="return confirm('Reject this application?')">❌ Reject Application</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Summary -->
    <div class="card">
        <div style="font-size:13px;font-weight:700;margin-bottom:12px;color:var(--text)">Summary</div>
        <div style="display:grid;gap:8px;font-size:12px">
            <?php
            $summaryFields = [
                'UUID'        => substr($app['uuid'],0,18).'...',
                'Plan'        => ucfirst($app['verification_level']),
                'Submitted'   => $app['submitted_at'] ? date('M j, Y', strtotime($app['submitted_at'])) : 'Not yet',
                'Reviewed'    => $app['reviewed_at'] ? date('M j, Y', strtotime($app['reviewed_at'])) : '—',
                'Expires'     => $app['expires_at'] ? date('M j, Y', strtotime($app['expires_at'])) : '—',
                'IP Address'  => $app['ip_address'] ?? '—',
            ];
            foreach ($summaryFields as $k => $v): ?>
            <div style="display:flex;justify-content:space-between">
                <span style="color:var(--text-muted)"><?= h($k) ?></span>
                <span style="color:var(--text);font-weight:500"><?= h($v) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Payment Info -->
    <?php if ($payments ?? []): ?>
    <div class="card">
        <div style="font-size:13px;font-weight:700;margin-bottom:12px;color:var(--text)">Payments</div>
        <?php foreach (array_slice($payments,0,3) as $p): ?>
        <div style="display:flex;justify-content:space-between;font-size:12px;padding:6px 0;border-bottom:1px solid var(--border)">
            <div>
                <div style="font-weight:600"><?= h($p['plan_name'] ?? ucfirst($p['gateway'])) ?></div>
                <div style="color:var(--text-dim)"><?= date('M j, Y',strtotime($p['created_at'])) ?></div>
            </div>
            <div style="text-align:right">
                <div style="font-family:'JetBrains Mono',monospace;font-weight:700">$<?= number_format($p['amount'],2) ?></div>
                <span class="badge badge-<?= $p['status'] ?>"><?= ucfirst($p['status']) ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div><!-- /right -->
</div>

<?php include __DIR__ . '/layouts/admin-footer.php'; ?>
