<?php
declare(strict_types=1);
namespace KYC\Controllers\Admin;

use KYC\Middleware\Auth;
use KYC\Models\Database;
use KYC\Services\SettingsService;
use KYC\Services\EmailService;
use KYC\Services\ComplianceService;

class DashboardController
{
    private Database $db;

    public function __construct()
    {
        Auth::requireReviewer();
        $this->db = Database::getInstance();
    }

    public function index(): void
    {
        $kycStats     = $this->getKycStats();
        $paymentStats = $this->getPaymentStats();
        $userStats    = $this->getUserStats();
        $recentApps   = $this->getRecentApps(8);
        $revenueChart = $this->getRevenueByMonth();
        $appsByStatus = $this->getAppsByStatus();
        $riskBreakdown= $this->getRiskBreakdown();
        $topCountries = $this->getTopCountries();
        include __DIR__ . '/../../../templates/admin/dashboard.php';
    }

    public function applications(): void
    {
        $status  = $_GET['status'] ?? '';
        $risk    = $_GET['risk'] ?? '';
        $country = $_GET['country'] ?? '';
        $search  = trim($_GET['search'] ?? '');
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 25;
        $offset  = ($page-1)*$perPage;

        $where  = ['1=1'];
        $params = [];

        if ($status)  { $where[] = 'ka.status = ?'; $params[] = $status; }
        if ($risk)    { $where[] = 'ka.risk_level = ?'; $params[] = $risk; }
        if ($country) { $where[] = 'ka.country_code = ?'; $params[] = $country; }
        if ($search)  { $where[] = '(u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR ka.full_name LIKE ?)';
            $s = "%{$search}%"; $params = array_merge($params, [$s,$s,$s,$s]); }

        $whereStr = implode(' AND ', $where);
        $apps = $this->db->fetchAll(
            "SELECT ka.id, ka.uuid, ka.status, ka.risk_level, ka.risk_score, ka.aml_flag,
                    ka.country_code, ka.verification_level, ka.submitted_at, ka.created_at,
                    u.email, u.first_name, u.last_name,
                    COALESCE(ka.full_name, CONCAT(u.first_name,' ',u.last_name)) as display_name
             FROM kyc_applications ka
             JOIN users u ON u.id = ka.user_id
             WHERE {$whereStr}
             ORDER BY ka.aml_flag DESC, ka.submitted_at DESC, ka.created_at DESC
             LIMIT ? OFFSET ?",
            [...$params, $perPage, $offset]
        );

        $total = $this->db->fetch(
            "SELECT COUNT(*) as cnt FROM kyc_applications ka JOIN users u ON u.id = ka.user_id WHERE {$whereStr}",
            $params
        )['cnt'] ?? 0;
        $pages = (int)ceil($total / $perPage);

        $kycStats = $this->getKycStats();
        include __DIR__ . '/../../../templates/admin/applications.php';
    }

    public function viewApplication(int $id): void
    {
        $app = $this->db->fetch(
            "SELECT ka.*, u.email, u.first_name, u.last_name, u.phone,
                    cc.country_name, cc.regulation, cc.risk_level as country_risk,
                    cc.enhanced_due_diligence, cc.is_sanctioned as country_sanctioned
             FROM kyc_applications ka
             JOIN users u ON u.id = ka.user_id
             LEFT JOIN country_compliance cc ON cc.country_code = ka.country_code
             WHERE ka.id = ?",
            [$id]
        );
        if (!$app) { header('Location: /admin/applications'); exit; }

        $documents = $this->db->fetchAll("SELECT * FROM kyc_documents WHERE application_id = ?", [$id]);
        $payments  = $this->db->fetchAll(
            "SELECT p.*, pp.name as plan_name FROM payments p
             LEFT JOIN payment_plans pp ON pp.id = p.plan_id
             WHERE p.user_id = ? ORDER BY p.created_at DESC",
            [$app['user_id']]
        );
        $auditLogs = $this->db->fetchAll(
            "SELECT al.*, u.first_name, u.last_name FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE al.entity_type = 'application' AND al.entity_id = ?
             ORDER BY al.created_at DESC LIMIT 20",
            [$id]
        );

        $compliance = new ComplianceService();
        $countryRules = $compliance->getCountryRules($app['country_code'] ?? '');

        $flash_success = $_SESSION['flash_success'] ?? null;
        $flash_error   = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_success'], $_SESSION['flash_error']);

        include __DIR__ . '/../../../templates/admin/view-application.php';
    }

    public function review(): void
    {
        Auth::requireReviewer();
        $id     = (int)($_POST['app_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $notes  = trim($_POST['notes'] ?? '');
        $reason = trim($_POST['rejection_reason'] ?? '');

        $app = $this->db->fetch("SELECT * FROM kyc_applications WHERE id = ?", [$id]);
        if (!$app) { header('Location: /admin/applications'); exit; }

        $statusMap = [
            'approve'          => 'approved',
            'reject'           => 'rejected',
            'request_resubmit' => 'resubmit',
            'under_review'     => 'under_review',
        ];

        if (!isset($statusMap[$action])) {
            header("Location: /admin/applications/{$id}"); exit;
        }

        $newStatus = $statusMap[$action];
        $updateData = [
            'status'           => $newStatus,
            'reviewed_by'      => Auth::id(),
            'reviewed_at'      => date('Y-m-d H:i:s'),
            'review_notes'     => $notes ?: null,
        ];
        if ($newStatus === 'approved') {
            $expiryDays = (int)\KYC\Services\SettingsService::get('kyc_expiry_days', 365);
            $updateData['approved_at'] = date('Y-m-d H:i:s');
            $updateData['expires_at']  = date('Y-m-d H:i:s', strtotime("+{$expiryDays} days"));
        }
        if ($newStatus === 'rejected') {
            $updateData['rejection_reason'] = $reason;
        }

        $this->db->update('kyc_applications', $updateData, 'id = ?', [$id]);

        // Audit
        $this->db->insert('audit_logs', [
            'user_id'     => Auth::id(),
            'action'      => "application_{$action}",
            'entity_type' => 'application',
            'entity_id'   => $id,
            'new_value'   => json_encode(['status' => $newStatus, 'notes' => $notes]),
            'ip_address'  => $_SERVER['REMOTE_ADDR'] ?? '',
        ]);

        // Email
        try {
            $userApp = $this->db->fetch(
                "SELECT ka.*, u.email, u.first_name, u.last_name
                 FROM kyc_applications ka JOIN users u ON u.id = ka.user_id WHERE ka.id = ?",
                [$id]
            );
            $mailer = new EmailService();
            match($action) {
                'approve'          => $mailer->sendApprovalNotification($userApp),
                'reject'           => $mailer->sendRejectionNotification($userApp, $reason),
                'request_resubmit' => $mailer->sendResubmitRequest($userApp, $notes),
                default => null,
            };
        } catch (\Exception $e) {
            error_log('Email error: ' . $e->getMessage());
        }

        $_SESSION['flash_success'] = 'Application updated successfully.';
        header("Location: /admin/applications/{$id}");
        exit;
    }

    public function users(): void
    {
        $search = trim($_GET['search'] ?? '');
        $role   = $_GET['role'] ?? '';
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 25;
        $offset  = ($page-1)*$perPage;

        $where  = ['1=1'];
        $params = [];
        if ($search) { $where[] = '(email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)'; $s="%$search%"; $params=[$s,$s,$s]; }
        if ($role)   { $where[] = 'role = ?'; $params[] = $role; }
        $whereStr = implode(' AND ', $where);

        $users = $this->db->fetchAll(
            "SELECT u.*, pp.name as plan_name,
                    (SELECT status FROM kyc_applications WHERE user_id = u.id ORDER BY created_at DESC LIMIT 1) as kyc_status
             FROM users u
             LEFT JOIN payment_plans pp ON pp.id = u.plan_id
             WHERE {$whereStr}
             ORDER BY u.created_at DESC LIMIT ? OFFSET ?",
            [...$params, $perPage, $offset]
        );

        $total = $this->db->fetch("SELECT COUNT(*) as cnt FROM users WHERE {$whereStr}", $params)['cnt'] ?? 0;
        $pages = (int)ceil($total / $perPage);
        include __DIR__ . '/../../../templates/admin/users.php';
    }

    public function payments(): void
    {
        $status  = $_GET['status'] ?? '';
        $gateway = $_GET['gateway'] ?? '';
        $page    = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 25;
        $offset  = ($page-1)*$perPage;

        $where  = ['1=1'];
        $params = [];
        if ($status)  { $where[] = 'p.status = ?'; $params[] = $status; }
        if ($gateway) { $where[] = 'p.gateway = ?'; $params[] = $gateway; }
        $whereStr = implode(' AND ', $where);

        $paymentStats = $this->getPaymentStats();
        $payments = $this->db->fetchAll(
            "SELECT p.*, u.email, u.first_name, u.last_name, pp.name as plan_name
             FROM payments p
             JOIN users u ON u.id = p.user_id
             LEFT JOIN payment_plans pp ON pp.id = p.plan_id
             WHERE {$whereStr}
             ORDER BY p.created_at DESC LIMIT ? OFFSET ?",
            [...$params, $perPage, $offset]
        );
        $total = $this->db->fetch("SELECT COUNT(*) as cnt FROM payments p WHERE {$whereStr}", $params)['cnt'] ?? 0;
        $pages = (int)ceil($total / $perPage);
        include __DIR__ . '/../../../templates/admin/payments.php';
    }

    public function auditLog(): void
    {
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $perPage = 50;
        $offset  = ($page-1)*$perPage;
        $logs = $this->db->fetchAll(
            "SELECT al.*, u.first_name, u.last_name, u.email
             FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
             ORDER BY al.created_at DESC LIMIT ? OFFSET ?",
            [$perPage, $offset]
        );
        $total = $this->db->fetch("SELECT COUNT(*) as cnt FROM audit_logs")['cnt'] ?? 0;
        $pages = (int)ceil($total / $perPage);
        include __DIR__ . '/../../../templates/admin/audit-log.php';
    }

    public function exportAuditLog(): void
    {
        Auth::requireAdmin();
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="audit-log-' . date('Y-m-d') . '.csv"');
        $logs = $this->db->fetchAll(
            "SELECT al.created_at, COALESCE(u.email,'system') as user, al.action, al.entity_type,
                    al.entity_id, al.ip_address
             FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
             ORDER BY al.created_at DESC"
        );
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Date','User','Action','Entity Type','Entity ID','IP Address']);
        foreach ($logs as $log) { fputcsv($out, $log); }
        fclose($out);
        exit;
    }

    private function getKycStats(): array
    {
        return $this->db->fetch(
            "SELECT COUNT(*) as total,
                    SUM(status='pending') as pending,
                    SUM(status='under_review') as under_review,
                    SUM(status='approved') as approved,
                    SUM(status='rejected') as rejected,
                    SUM(status='draft') as draft,
                    SUM(aml_flag=1) as aml_flagged,
                    SUM(risk_level='high' OR risk_level='very_high') as high_risk
             FROM kyc_applications"
        ) ?? [];
    }

    private function getPaymentStats(): array
    {
        return $this->db->fetch(
            "SELECT COUNT(*) as total,
                    SUM(status='completed') as completed,
                    SUM(CASE WHEN status='completed' THEN amount ELSE 0 END) as total_revenue,
                    SUM(CASE WHEN status='completed' AND paid_at >= DATE_SUB(NOW(),INTERVAL 30 DAY) THEN amount ELSE 0 END) as revenue_30d,
                    SUM(status='pending') as pending
             FROM payments"
        ) ?? [];
    }

    private function getUserStats(): array
    {
        return $this->db->fetch(
            "SELECT COUNT(*) as total,
                    SUM(is_active=1) as active,
                    SUM(email_verified_at IS NOT NULL) as verified,
                    SUM(created_at >= DATE_SUB(NOW(),INTERVAL 30 DAY)) as new_30d
             FROM users WHERE role='applicant'"
        ) ?? [];
    }

    private function getRecentApps(int $limit): array
    {
        return $this->db->fetchAll(
            "SELECT ka.id, ka.status, ka.risk_level, ka.aml_flag, ka.submitted_at,
                    COALESCE(ka.full_name,CONCAT(u.first_name,' ',u.last_name)) as name,
                    u.email
             FROM kyc_applications ka JOIN users u ON u.id = ka.user_id
             WHERE ka.status IN ('pending','under_review')
             ORDER BY ka.aml_flag DESC, ka.submitted_at ASC LIMIT ?",
            [$limit]
        );
    }

    private function getRevenueByMonth(): array
    {
        return $this->db->fetchAll(
            "SELECT DATE_FORMAT(paid_at,'%Y-%m') as month,
                    SUM(amount) as revenue, COUNT(*) as count
             FROM payments WHERE status='completed' AND paid_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
             GROUP BY month ORDER BY month"
        );
    }

    private function getAppsByStatus(): array
    {
        return $this->db->fetchAll(
            "SELECT status, COUNT(*) as count FROM kyc_applications GROUP BY status"
        );
    }

    private function getRiskBreakdown(): array
    {
        return $this->db->fetchAll(
            "SELECT risk_level, COUNT(*) as count FROM kyc_applications GROUP BY risk_level"
        );
    }

    private function getTopCountries(): array
    {
        return $this->db->fetchAll(
            "SELECT country_code, country as country_name, COUNT(*) as count
             FROM kyc_applications WHERE country_code IS NOT NULL
             GROUP BY country_code, country
             ORDER BY count DESC LIMIT 10"
        );
    }
}
