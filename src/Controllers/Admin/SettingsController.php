<?php
declare(strict_types=1);
namespace KYC\Controllers\Admin;

use KYC\Middleware\Auth;
use KYC\Services\SettingsService;
use KYC\Models\Database;

class SettingsController
{
    private Database $db;

    public function __construct()
    {
        Auth::requireAdmin();
        $this->db = Database::getInstance();
    }

    public function index(): void
    {
        $activeTab = $_GET['tab'] ?? 'general';
        $settings  = SettingsService::getByCategory($activeTab);
        $categories = $this->getCategories();
        $flash_success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);
        include __DIR__ . '/../../../templates/admin/settings/index.php';
    }

    public function save(): void
    {
        Auth::requireAdmin();
        $tab  = $_POST['tab'] ?? 'general';
        $data = [];

        $settings = SettingsService::getByCategory($tab);
        foreach ($settings as $s) {
            $key = $s['key'];
            if ($s['type'] === 'boolean') {
                $data[$key] = isset($_POST[$key]) ? '1' : '0';
            } elseif (isset($_POST[$key])) {
                $data[$key] = trim($_POST[$key]);
            }
        }

        SettingsService::setMany($data);

        // Log
        $this->db->insert('audit_logs', [
            'user_id'     => Auth::id(),
            'action'      => 'settings_updated',
            'entity_type' => 'settings',
            'new_value'   => json_encode(['tab' => $tab]),
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);

        $_SESSION['flash_success'] = 'Settings saved successfully.';
        header("Location: /admin/settings?tab={$tab}");
        exit;
    }

    public function plans(): void
    {
        $plans = $this->db->fetchAll("SELECT * FROM payment_plans ORDER BY sort_order");
        $flash_success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);
        include __DIR__ . '/../../../templates/admin/settings/plans.php';
    }

    public function savePlan(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['id'] ?? 0);

        $features = array_filter(array_map('trim', explode("\n", $_POST['features'] ?? '')));

        $data = [
            'name'               => trim($_POST['name'] ?? ''),
            'slug'               => trim($_POST['slug'] ?? ''),
            'description'        => trim($_POST['description'] ?? ''),
            'amount'             => (float)($_POST['amount'] ?? 0),
            'currency'           => strtoupper(trim($_POST['currency'] ?? 'USD')),
            'billing_cycle'      => $_POST['billing_cycle'] ?? 'one_time',
            'is_free'            => isset($_POST['is_free']) ? 1 : 0,
            'verification_level' => $_POST['verification_level'] ?? 'standard',
            'kyc_checks_limit'   => (int)($_POST['kyc_checks_limit'] ?? -1),
            'stripe_price_id'    => trim($_POST['stripe_price_id'] ?? ''),
            'features'           => json_encode(array_values($features)),
            'is_active'          => isset($_POST['is_active']) ? 1 : 0,
            'sort_order'         => (int)($_POST['sort_order'] ?? 0),
        ];

        if ($id) {
            $this->db->update('payment_plans', $data, 'id = ?', [$id]);
            $_SESSION['flash_success'] = 'Plan updated successfully.';
        } else {
            $this->db->insert('payment_plans', $data);
            $_SESSION['flash_success'] = 'Plan created successfully.';
        }

        header('Location: /admin/settings/plans');
        exit;
    }

    public function deletePlan(): void
    {
        Auth::requireAdmin();
        $id = (int)($_POST['plan_id'] ?? 0);
        $this->db->query("UPDATE payment_plans SET is_active = 0 WHERE id = ?", [$id]);
        $_SESSION['flash_success'] = 'Plan deactivated.';
        header('Location: /admin/settings/plans');
        exit;
    }

    public function compliance(): void
    {
        $countries = $this->db->fetchAll("SELECT * FROM country_compliance ORDER BY risk_level DESC, country_name");
        $flash_success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);
        include __DIR__ . '/../../../templates/admin/settings/compliance.php';
    }

    public function saveCountry(): void
    {
        Auth::requireAdmin();
        $code = strtoupper(trim($_POST['country_code'] ?? ''));
        $data = [
            'risk_level'             => $_POST['risk_level'] ?? 'medium',
            'kyc_required'           => isset($_POST['kyc_required']) ? 1 : 0,
            'enhanced_due_diligence' => isset($_POST['enhanced_due_diligence']) ? 1 : 0,
            'is_sanctioned'          => isset($_POST['is_sanctioned']) ? 1 : 0,
            'is_high_risk'           => isset($_POST['is_high_risk']) ? 1 : 0,
            'fatf_blacklist'         => isset($_POST['fatf_blacklist']) ? 1 : 0,
            'data_retention_years'   => (int)($_POST['data_retention_years'] ?? 5),
            'notes'                  => trim($_POST['notes'] ?? ''),
        ];
        $this->db->update('country_compliance', $data, 'country_code = ?', [$code]);
        $_SESSION['flash_success'] = "Country {$code} rules updated.";
        header('Location: /admin/settings/compliance');
        exit;
    }

    private function getCategories(): array
    {
        return [
            'general'       => ['label' => 'General',       'icon' => '⚙️'],
            'kyc'           => ['label' => 'KYC Rules',     'icon' => '🆔'],
            'payment'       => ['label' => 'Payment',       'icon' => '💳'],
            'api'           => ['label' => 'API Integrations', 'icon' => '🔌'],
            'email'         => ['label' => 'Email / SMTP',  'icon' => '📧'],
            'security'      => ['label' => 'Security',      'icon' => '🔒'],
            'notifications' => ['label' => 'Notifications', 'icon' => '🔔'],
        ];
    }
}
