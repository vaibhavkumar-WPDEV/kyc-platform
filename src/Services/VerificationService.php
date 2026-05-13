<?php
declare(strict_types=1);
namespace KYC\Services;

use Stripe\Stripe;

class VerificationService
{
    /**
     * Create Stripe Identity verification session
     */
    public function createStripeIdentitySession(int $userId, string $returnUrl): array
    {
        $secretKey = SettingsService::get('stripe_identity_secret_key') ?: SettingsService::get('stripe_secret_key');
        if (!$secretKey) {
            return ['error' => 'Stripe Identity not configured'];
        }

        try {
            Stripe::setApiKey($secretKey);
            $session = \Stripe\Identity\VerificationSession::create([
                'type'       => 'document',
                'metadata'   => ['user_id' => $userId],
                'options'    => [
                    'document' => [
                        'allowed_types' => ['passport', 'id_card', 'driving_license'],
                        'require_id_number' => false,
                        'require_live_capture' => SettingsService::get('kyc_liveness_check', false),
                        'require_matching_selfie' => true,
                    ],
                ],
                'return_url' => $returnUrl,
            ]);
            return ['session_id' => $session->id, 'url' => $session->url, 'client_secret' => $session->client_secret];
        } catch (\Exception $e) {
            error_log('Stripe Identity error: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Retrieve Stripe Identity verification result
     */
    public function getStripeIdentityResult(string $sessionId): array
    {
        $secretKey = SettingsService::get('stripe_identity_secret_key') ?: SettingsService::get('stripe_secret_key');
        if (!$secretKey) return ['error' => 'Not configured'];

        try {
            Stripe::setApiKey($secretKey);
            $session = \Stripe\Identity\VerificationSession::retrieve($sessionId, [
                'expand' => ['verified_outputs'],
            ]);

            return [
                'status'   => $session->status,
                'verified' => $session->status === 'verified',
                'outputs'  => $session->verified_outputs ? [
                    'first_name' => $session->verified_outputs->first_name,
                    'last_name'  => $session->verified_outputs->last_name,
                    'dob'        => $session->verified_outputs->dob,
                    'id_number'  => $session->verified_outputs->id_number,
                    'address'    => $session->verified_outputs->address,
                ] : null,
                'raw'      => $session->toArray(),
            ];
        } catch (\Exception $e) {
            error_log('Stripe Identity retrieve error: ' . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Create Onfido applicant
     */
    public function createOnfidoApplicant(array $userData): array
    {
        $token = SettingsService::get('onfido_api_token');
        $region = SettingsService::get('onfido_region', 'EU');

        if (!$token) return ['error' => 'Onfido not configured'];

        $baseUrl = match($region) {
            'US' => 'https://api.us.onfido.com/v3.6',
            'CA' => 'https://api.ca.onfido.com/v3.6',
            default => 'https://api.eu.onfido.com/v3.6',
        };

        try {
            $ch = curl_init("{$baseUrl}/applicants");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Token token=' . $token,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'first_name' => $userData['first_name'],
                    'last_name'  => $userData['last_name'],
                    'email'      => $userData['email'] ?? null,
                    'dob'        => $userData['date_of_birth'] ?? null,
                    'address'    => [
                        'building_number' => '',
                        'street'          => $userData['address_line1'] ?? '',
                        'town'            => $userData['city'] ?? '',
                        'postcode'        => $userData['postal_code'] ?? '',
                        'country'         => $userData['country_code'] ?? '',
                    ],
                ]),
                CURLOPT_TIMEOUT => 15,
            ]);
            $response = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 201) {
                $data = json_decode($response, true);
                return ['applicant_id' => $data['id'], 'data' => $data];
            }
            return ['error' => "Onfido API error: {$code}", 'response' => $response];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Create Onfido check (trigger verification)
     */
    public function createOnfidoCheck(string $applicantId): array
    {
        $token = SettingsService::get('onfido_api_token');
        $region = SettingsService::get('onfido_region', 'EU');
        if (!$token) return ['error' => 'Onfido not configured'];

        $baseUrl = match($region) {
            'US' => 'https://api.us.onfido.com/v3.6',
            'CA' => 'https://api.ca.onfido.com/v3.6',
            default => 'https://api.eu.onfido.com/v3.6',
        };

        try {
            $ch = curl_init("{$baseUrl}/checks");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Token token=' . $token,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode([
                    'applicant_id' => $applicantId,
                    'report_names' => ['document', 'facial_similarity_photo'],
                ]),
                CURLOPT_TIMEOUT => 15,
            ]);
            $response = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 201) {
                $data = json_decode($response, true);
                return ['check_id' => $data['id'], 'status' => $data['status']];
            }
            return ['error' => "Onfido check error: {$code}"];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get Onfido check result
     */
    public function getOnfidoResult(string $checkId): array
    {
        $token = SettingsService::get('onfido_api_token');
        $region = SettingsService::get('onfido_region', 'EU');
        if (!$token) return ['error' => 'Not configured'];

        $baseUrl = match($region) {
            'US' => 'https://api.us.onfido.com/v3.6',
            'CA' => 'https://api.ca.onfido.com/v3.6',
            default => 'https://api.eu.onfido.com/v3.6',
        };

        try {
            $ch = curl_init("{$baseUrl}/checks/{$checkId}");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => ['Authorization: Token token=' . $token],
                CURLOPT_TIMEOUT        => 10,
            ]);
            $response = curl_exec($ch);
            curl_close($ch);
            $data = json_decode($response, true);
            return [
                'status'  => $data['status'] ?? 'unknown',
                'result'  => $data['result'] ?? null,
                'cleared' => ($data['result'] ?? '') === 'clear',
                'raw'     => $data,
            ];
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
