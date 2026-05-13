<?php
declare(strict_types=1);
namespace KYC\Security;

use KYC\Models\Database;
use KYC\Services\SettingsService;

class RateLimiter
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Check if action is allowed; returns true if allowed, false if blocked
     */
    public function attempt(string $identifier, string $action, int $maxAttempts = 5, int $decayMinutes = 30): bool
    {
        $this->cleanOldRecords();

        $record = $this->db->fetch(
            "SELECT * FROM rate_limits WHERE identifier = ? AND action = ?",
            [$identifier, $action]
        );

        if ($record) {
            // Check if currently blocked
            if ($record['blocked_until'] && strtotime($record['blocked_until']) > time()) {
                return false;
            }

            // Reset if decay period passed
            if (strtotime($record['first_attempt']) < time() - ($decayMinutes * 60)) {
                $this->db->query(
                    "UPDATE rate_limits SET attempts = 1, first_attempt = NOW(), blocked_until = NULL WHERE identifier = ? AND action = ?",
                    [$identifier, $action]
                );
                return true;
            }

            $newAttempts = $record['attempts'] + 1;
            $blockedUntil = null;

            if ($newAttempts >= $maxAttempts) {
                $blockedUntil = date('Y-m-d H:i:s', time() + ($decayMinutes * 60));
            }

            $this->db->query(
                "UPDATE rate_limits SET attempts = ?, blocked_until = ? WHERE identifier = ? AND action = ?",
                [$newAttempts, $blockedUntil, $identifier, $action]
            );

            return $newAttempts < $maxAttempts;
        }

        // First attempt
        $this->db->query(
            "INSERT INTO rate_limits (identifier, action, attempts) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE attempts = attempts + 1",
            [$identifier, $action]
        );

        return true;
    }

    public function isBlocked(string $identifier, string $action): bool
    {
        $record = $this->db->fetch(
            "SELECT blocked_until FROM rate_limits WHERE identifier = ? AND action = ?",
            [$identifier, $action]
        );
        return $record && $record['blocked_until'] && strtotime($record['blocked_until']) > time();
    }

    public function getRemainingLockoutSeconds(string $identifier, string $action): int
    {
        $record = $this->db->fetch(
            "SELECT blocked_until FROM rate_limits WHERE identifier = ? AND action = ?",
            [$identifier, $action]
        );
        if (!$record || !$record['blocked_until']) return 0;
        return max(0, strtotime($record['blocked_until']) - time());
    }

    public function clear(string $identifier, string $action): void
    {
        $this->db->query(
            "DELETE FROM rate_limits WHERE identifier = ? AND action = ?",
            [$identifier, $action]
        );
    }

    private function cleanOldRecords(): void
    {
        // Occasionally clean old records
        if (rand(1, 100) === 1) {
            $this->db->query("DELETE FROM rate_limits WHERE last_attempt < DATE_SUB(NOW(), INTERVAL 24 HOUR) AND blocked_until IS NULL");
        }
    }
}
