<?php
$pageTitle = 'Plans & Pricing';
require __DIR__ . '/../layouts/admin.php';
?>

<div class="flex-between mb-6">
    <div style="font-size:22px;font-weight:800">💰 Plans & Pricing</div>
    <button onclick="openPlanModal()" class="btn btn-primary">+ New Plan</button>
</div>

<?php if ($flash_success ?? null): ?>
    <div class="alert alert-success">✅ <?= h($flash_success) ?></div>
<?php endif; ?>

<div class="alert alert-info mb-6">
    🔌 Plans are linked to Stripe via Price IDs. Set <code>stripe_price_id</code> to enable subscription billing.
    Free plans bypass payment and go directly to KYC.
</div>

<!-- Plans Grid -->
<div class="grid-3 mb-6">
<?php foreach ($plans as $plan):
    $features = is_string($plan['features']) ? json_decode($plan['features'],true) : ($plan['features'] ?? []);
?>
<div class="card" style="<?= !$plan['is_active'] ? 'opacity:.5' : '' ?>;position:relative">
    <?php if ($plan['is_free']): ?>
        <div class="badge badge-free" style="position:absolute;top:12px;right:12px">FREE</div>
    <?php endif; ?>
    <?php if ($plan['aml_flag'] ?? false): ?>
        <div class="badge badge-aml" style="position:absolute;top:12px;right:12px">AML</div>
    <?php endif; ?>

    <div style="font-size:16px;font-weight:700;margin-bottom:4px"><?= h($plan['name']) ?></div>
    <div style="font-size:12px;color:var(--text-dim);margin-bottom:12px"><?= h($plan['description']) ?></div>

    <div style="margin-bottom:14px">
        <span style="font-size:26px;font-weight:800;font-family:'JetBrains Mono',monospace;color:var(--text)">
            <?= $plan['is_free'] ? 'FREE' : '$' . number_format($plan['amount'],0) ?>
        </span>
        <?php if (!$plan['is_free']): ?>
            <span style="color:var(--text-muted);font-size:13px"> <?= $plan['currency'] ?> / <?= str_replace('_',' ',$plan['billing_cycle']) ?></span>
        <?php endif; ?>
    </div>

    <div style="font-size:11px;color:var(--text-muted);font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:6px">Features</div>
    <ul style="list-style:none;display:grid;gap:4px;margin-bottom:16px">
        <?php foreach (($features ?? []) as $f): ?>
            <li style="font-size:12px;color:var(--text-dim);display:flex;gap:6px">
                <span style="color:var(--green)">✓</span><?= h($f) ?>
            </li>
        <?php endforeach; ?>
    </ul>

    <div style="display:flex;gap:6px;border-top:1px solid var(--border);padding-top:12px;flex-wrap:wrap">
        <span class="badge badge-<?= $plan['verification_level'] === 'basic' ? 'draft' : 'review' ?>"><?= ucfirst($plan['verification_level']) ?></span>
        <?php if ($plan['stripe_price_id']): ?>
            <span class="badge badge-approved">Stripe ✓</span>
        <?php endif; ?>
        <span class="badge <?= $plan['is_active'] ? 'badge-approved' : 'badge-rejected' ?>"><?= $plan['is_active'] ? 'Active' : 'Inactive' ?></span>
    </div>

    <div style="display:flex;gap:6px;margin-top:10px">
        <button onclick="editPlan(<?= htmlspecialchars(json_encode($plan),ENT_QUOTES) ?>)" class="btn btn-ghost btn-sm" style="flex:1">✏️ Edit</button>
        <form method="POST" action="/admin/settings/plans/delete" style="flex:0">
            <?= csrf_field() ?>
            <input type="hidden" name="plan_id" value="<?= $plan['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Deactivate this plan?')">🗑</button>
        </form>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Plan Modal -->
<div id="planModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:200;overflow-y:auto;padding:40px 20px">
    <div style="max-width:600px;margin:0 auto">
        <div class="card">
            <div class="card-hd">
                <div class="card-title" id="modalTitle">New Plan</div>
                <button onclick="closePlanModal()" class="btn btn-ghost btn-sm">✕ Close</button>
            </div>
            <form method="POST" action="/admin/settings/plans/save">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="plan_id" value="">

                <div class="grid-2">
                    <div class="form-group">
                        <label>Plan Name *</label>
                        <input type="text" name="name" id="p_name" required placeholder="e.g. Business KYC">
                    </div>
                    <div class="form-group">
                        <label>Slug *</label>
                        <input type="text" name="slug" id="p_slug" required placeholder="e.g. business">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <input type="text" name="description" id="p_desc">
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Price</label>
                        <input type="number" name="amount" id="p_amount" step="0.01" min="0" value="0">
                    </div>
                    <div class="form-group">
                        <label>Currency</label>
                        <select name="currency" id="p_currency">
                            <option value="USD">USD</option>
                            <option value="GBP">GBP</option>
                            <option value="EUR">EUR</option>
                            <option value="CAD">CAD</option>
                            <option value="AUD">AUD</option>
                        </select>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Billing Cycle</label>
                        <select name="billing_cycle" id="p_cycle">
                            <option value="one_time">One-time</option>
                            <option value="monthly">Monthly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Verification Level</label>
                        <select name="verification_level" id="p_level">
                            <option value="basic">Basic (Manual)</option>
                            <option value="standard">Standard (Stripe Identity)</option>
                            <option value="enhanced">Enhanced (+ PEP/Sanctions)</option>
                            <option value="enterprise">Enterprise (+ Onfido)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Stripe Price ID (for subscriptions)</label>
                    <input type="text" name="stripe_price_id" id="p_stripe" placeholder="price_... (leave blank for one-time)">
                </div>

                <div class="form-group">
                    <label>Features (one per line)</label>
                    <textarea name="features" id="p_features" rows="5" placeholder="Identity document verification&#10;Selfie liveness check&#10;Email notifications"></textarea>
                </div>

                <div style="display:flex;gap:16px;margin-bottom:12px;flex-wrap:wrap">
                    <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-weight:500">
                        <label class="toggle"><input type="checkbox" name="is_free" id="p_free"><span class="toggle-slider"></span></label>
                        Free Plan
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;text-transform:none;font-weight:500">
                        <label class="toggle"><input type="checkbox" name="is_active" id="p_active" checked><span class="toggle-slider"></span></label>
                        Active
                    </label>
                </div>

                <div class="form-group">
                    <label>Sort Order</label>
                    <input type="number" name="sort_order" id="p_order" value="0">
                </div>

                <button type="submit" class="btn btn-primary btn-lg" style="width:100%;justify-content:center">💾 Save Plan</button>
            </form>
        </div>
    </div>
</div>

<script>
function openPlanModal() {
    document.getElementById('modalTitle').textContent = 'New Plan';
    document.getElementById('plan_id').value = '';
    ['name','slug','desc','amount','stripe','features','order'].forEach(f => {
        const el = document.getElementById('p_'+f);
        if (el) el.value = f === 'amount' ? '0' : (f === 'order' ? '0' : '');
    });
    document.getElementById('planModal').style.display = 'block';
}
function editPlan(plan) {
    document.getElementById('modalTitle').textContent = 'Edit Plan: ' + plan.name;
    document.getElementById('plan_id').value = plan.id;
    document.getElementById('p_name').value = plan.name || '';
    document.getElementById('p_slug').value = plan.slug || '';
    document.getElementById('p_desc').value = plan.description || '';
    document.getElementById('p_amount').value = plan.amount || 0;
    document.getElementById('p_currency').value = plan.currency || 'USD';
    document.getElementById('p_cycle').value = plan.billing_cycle || 'one_time';
    document.getElementById('p_level').value = plan.verification_level || 'standard';
    document.getElementById('p_stripe').value = plan.stripe_price_id || '';
    document.getElementById('p_order').value = plan.sort_order || 0;
    document.getElementById('p_free').checked = plan.is_free == 1;
    document.getElementById('p_active').checked = plan.is_active == 1;
    const features = typeof plan.features === 'string' ? JSON.parse(plan.features || '[]') : (plan.features || []);
    document.getElementById('p_features').value = features.join('\n');
    document.getElementById('planModal').style.display = 'block';
}
function closePlanModal() {
    document.getElementById('planModal').style.display = 'none';
}
</script>

<?php include __DIR__ . '/../layouts/admin-footer.php'; ?>
