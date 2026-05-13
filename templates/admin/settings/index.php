<?php
$pageTitle = 'Settings — ' . ucfirst($activeTab);
require __DIR__ . '/../layouts/admin.php';
?>

<div class="flex-between mb-6">
    <div style="font-size:22px;font-weight:800">⚙️ Platform Settings</div>
    <div class="flex-gap">
        <a href="/admin/settings/plans" class="btn btn-ghost">💰 Plans</a>
        <a href="/admin/settings/compliance" class="btn btn-ghost">🌍 Compliance</a>
    </div>
</div>

<?php if ($flash_success ?? null): ?>
    <div class="alert alert-success">✅ <?= h($flash_success) ?></div>
<?php endif; ?>

<!-- Tab nav -->
<div class="tabs">
    <?php foreach ($categories as $key => $cat): ?>
        <a href="/admin/settings?tab=<?= $key ?>"
           class="tab <?= $activeTab === $key ? 'active' : '' ?>">
            <?= $cat['icon'] ?> <?= $cat['label'] ?>
        </a>
    <?php endforeach; ?>
</div>

<div class="card">
    <form method="POST" action="/admin/settings/save">
        <?= csrf_field() ?>
        <input type="hidden" name="tab" value="<?= h($activeTab) ?>">

        <div class="grid-2">
        <?php foreach ($settings as $s): ?>
            <div class="form-group" style="<?= in_array($s['type'],['textarea','text']) && strlen($s['description']??'') > 60 ? 'grid-column:1/-1' : '' ?>">
                <label><?= h($s['label'] ?? $s['key']) ?></label>
                <?php if ($s['description']): ?>
                    <div style="font-size:12px;color:var(--text-muted);margin-bottom:6px"><?= h($s['description']) ?></div>
                <?php endif; ?>

                <?php
                $val = \KYC\Services\SettingsService::get($s['key'], $s['value']);
                $key = $s['key'];
                ?>

                <?php if ($s['type'] === 'boolean'): ?>
                    <div class="toggle-wrap">
                        <label class="toggle">
                            <input type="checkbox" name="<?= h($key) ?>" <?= $val ? 'checked' : '' ?>>
                            <span class="toggle-slider"></span>
                        </label>
                        <span style="font-size:13px;color:var(--text-dim)"><?= $val ? 'Enabled' : 'Disabled' ?></span>
                    </div>

                <?php elseif ($s['type'] === 'textarea'): ?>
                    <textarea name="<?= h($key) ?>" rows="3"><?= h($val) ?></textarea>

                <?php elseif ($s['type'] === 'select'): ?>
                    <?php
                    $opts = $s['options'] ? json_decode($s['options'],true) : [];
                    // Hardcoded options for known selects
                    if ($key === 'paypal_mode') $opts = ['sandbox'=>'Sandbox (Testing)', 'live'=>'Live'];
                    if ($key === 'onfido_region') $opts = ['EU'=>'Europe (EU)', 'US'=>'United States', 'CA'=>'Canada'];
                    if ($key === 'mail_driver') $opts = ['smtp'=>'SMTP', 'sendmail'=>'Sendmail'];
                    ?>
                    <select name="<?= h($key) ?>">
                        <?php foreach ($opts as $optVal => $optLabel): ?>
                            <option value="<?= h(is_string($optVal) ? $optVal : $optLabel) ?>"
                                <?= $val == (is_string($optVal) ? $optVal : $optLabel) ? 'selected' : '' ?>>
                                <?= h($optLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php elseif ($s['type'] === 'number'): ?>
                    <input type="number" name="<?= h($key) ?>" value="<?= h($val) ?>">

                <?php else: ?>
                    <input type="<?= str_contains(strtolower($key),'password') || str_contains(strtolower($key),'secret') ? 'password' : 'text' ?>"
                           name="<?= h($key) ?>"
                           value="<?= h($val) ?>"
                           placeholder="<?= str_contains(strtolower($key),'key') || str_contains(strtolower($key),'secret') ? '••••••••••••••••' : '' ?>">
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>

        <div style="border-top:1px solid var(--border);padding-top:16px;margin-top:8px">
            <button type="submit" class="btn btn-primary">💾 Save <?= ucfirst($activeTab) ?> Settings</button>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../layouts/admin-footer.php'; ?>
