<?php
declare(strict_types=1);
namespace KYC\Services;

class PayPalService
{
    private string $clientId;
    private string $clientSecret;
    private string $baseUrl;

    public function __construct()
    {
        $this->clientId     = SettingsService::get('paypal_client_id', '');
        $this->clientSecret = SettingsService::get('paypal_client_secret', '');
        $mode = SettingsService::get('paypal_mode', 'sandbox');
        $this->baseUrl = $mode === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function getAccessToken(): ?string
    {
        $ch = curl_init("{$this->baseUrl}/v1/oauth2/token");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_USERPWD        => "{$this->clientId}:{$this->clientSecret}",
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_TIMEOUT        => 10,
        ]);
        $response = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($response, true);
        return $data['access_token'] ?? null;
    }

    public function createOrder(float $amount, string $currency = 'USD', string $description = 'KYC Service'): array
    {
        $token = $this->getAccessToken();
        if (!$token) return ['error' => 'PayPal auth failed'];

        $ch = curl_init("{$this->baseUrl}/v2/checkout/orders");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'description' => $description,
                    'amount'      => [
                        'currency_code' => $currency,
                        'value'         => number_format($amount, 2, '.', ''),
                    ],
                ]],
                'application_context' => [
                    'return_url' => SettingsService::get('site_url') . '/payment/paypal-success',
                    'cancel_url' => SettingsService::get('site_url') . '/payment/paypal-cancel',
                ],
            ]),
            CURLOPT_TIMEOUT => 15,
        ]);
        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 201) {
            $data   = json_decode($response, true);
            $approveUrl = collect($data['links'] ?? [])['href'] ?? null;
            foreach ($data['links'] as $link) {
                if ($link['rel'] === 'approve') { $approveUrl = $link['href']; break; }
            }
            return ['order_id' => $data['id'], 'approve_url' => $approveUrl];
        }
        return ['error' => "PayPal order failed: {$code}"];
    }

    public function captureOrder(string $orderId): array
    {
        $token = $this->getAccessToken();
        if (!$token) return ['error' => 'PayPal auth failed'];

        $ch = curl_init("{$this->baseUrl}/v2/checkout/orders/{$orderId}/capture");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => '{}',
            CURLOPT_TIMEOUT    => 15,
        ]);
        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 201) {
            $data = json_decode($response, true);
            return ['status' => $data['status'], 'completed' => $data['status'] === 'COMPLETED'];
        }
        return ['error' => "Capture failed: {$code}"];
    }
}
