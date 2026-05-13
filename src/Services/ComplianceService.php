<?php
declare(strict_types=1);
namespace KYC\Services;

use KYC\Models\Database;

class ComplianceService
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get country compliance info
     */
    public function getCountryRules(string $countryCode): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM country_compliance WHERE country_code = ?",
            [strtoupper($countryCode)]
        );
    }

    /**
     * Check if country is blocked/sanctioned
     */
    public function isCountryBlocked(string $countryCode): bool
    {
        $rules = $this->getCountryRules($countryCode);
        if (!$rules) return false;
        return $rules['is_sanctioned'] || $rules['risk_level'] === 'blocked' || $rules['fatf_blacklist'];
    }

    /**
     * Check if enhanced due diligence is required
     */
    public function requiresEDD(string $countryCode): bool
    {
        $rules = $this->getCountryRules($countryCode);
        return $rules && ($rules['enhanced_due_diligence'] || in_array($rules['risk_level'], ['high','very_high']));
    }

    /**
     * Get applicable regulation for country
     */
    public function getRegulation(string $countryCode): string
    {
        $rules = $this->getCountryRules($countryCode);
        return $rules['regulation'] ?? 'FATF';
    }

    /**
     * Calculate risk score for application
     */
    public function calculateRiskScore(array $application): array
    {
        $score = 0;
        $flags = [];

        // Country risk
        $countryRules = $this->getCountryRules($application['country_code'] ?? '');
        if ($countryRules) {
            $countryScore = match($countryRules['risk_level']) {
                'very_high' => 40,
                'high'      => 25,
                'medium'    => 10,
                default     => 0,
            };
            $score += $countryScore;
            if ($countryScore >= 25) $flags[] = "High-risk country: {$countryRules['country_name']}";
            if ($countryRules['is_sanctioned']) {
                $score += 60;
                $flags[] = 'Sanctioned country';
            }
            if ($countryRules['fatf_blacklist']) {
                $score += 50;
                $flags[] = 'FATF blacklisted country';
            }
        }

        // PEP
        if ($application['is_pep'] ?? false) {
            $score += 30;
            $flags[] = 'Politically Exposed Person (PEP)';
        }

        // Document expiry
        if (!empty($application['doc_expiry']) && strtotime($application['doc_expiry']) < time()) {
            $score += 20;
            $flags[] = 'Expired identity document';
        }

        // Age checks
        if (!empty($application['date_of_birth'])) {
            $age = (int)date('Y') - (int)date('Y', strtotime($application['date_of_birth']));
            if ($age < 18) {
                $score += 50;
                $flags[] = 'Applicant under 18';
            }
        }

        $level = match(true) {
            $score >= 70 => 'very_high',
            $score >= 40 => 'high',
            $score >= 20 => 'medium',
            default      => 'low',
        };

        return [
            'score'     => $score,
            'level'     => $level,
            'flags'     => $flags,
            'aml_flag'  => $score >= 40,
        ];
    }

    /**
     * Run PEP/sanctions check via ComplyAdvantage API
     */
    public function runPepSanctionsCheck(array $application): array
    {
        $apiKey = SettingsService::get('complyadvantage_api_key');
        $enabled = SettingsService::get('complyadvantage_enabled');

        if (!$enabled || !$apiKey) {
            return ['status' => 'skipped', 'message' => 'ComplyAdvantage not configured'];
        }

        try {
            $ch = curl_init('https://api.complyadvantage.com/searches');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Token ' . $apiKey,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'search_term'  => $application['full_name'],
                    'fuzziness'    => 0.6,
                    'filters'      => ['types' => ['sanction','pep','warning','adverse-media']],
                    'share_url'    => true,
                ]),
                CURLOPT_TIMEOUT => 10,
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200) {
                $data = json_decode($response, true);
                $hits = $data['content']['data']['total_hits'] ?? 0;
                return [
                    'status'      => 'completed',
                    'hits'        => $hits,
                    'is_pep'      => $hits > 0,
                    'is_sanctioned' => $hits > 0,
                    'raw'         => $data,
                ];
            }
        } catch (\Exception $e) {
            error_log('ComplyAdvantage error: ' . $e->getMessage());
        }

        return ['status' => 'error', 'message' => 'Check failed'];
    }

    /**
     * Run address verification
     */
    public function verifyAddress(array $application): array
    {
        // Placeholder for address verification API (Melissa, Loqate, etc.)
        return ['status' => 'skipped', 'message' => 'Address verification not configured'];
    }

    /**
     * Get all countries with compliance info
     */
    public function getAllCountries(): array
    {
        return $this->db->fetchAll("SELECT * FROM country_compliance ORDER BY country_name");
    }

    /**
     * Get data retention years for country
     */
    public function getRetentionYears(string $countryCode): int
    {
        $rules = $this->getCountryRules($countryCode);
        return $rules['data_retention_years'] ?? 5;
    }
}
