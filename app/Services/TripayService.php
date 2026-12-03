<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TripayService
{
    protected string $apiKey;

    protected string $privateKey;

    protected string $merchantCode;

    protected string $baseUrl;

    public function __construct()
    {
        $config = config('aqwa.tripay');

        $this->apiKey = (string) ($config['api_key'] ?? '');
        $this->privateKey = (string) ($config['private_key'] ?? '');
        $this->merchantCode = (string) ($config['merchant_code'] ?? '');
        $this->baseUrl = $config['mode'] === 'production'
            ? $config['production_url']
            : $config['sandbox_url'];
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && $this->privateKey !== '' && $this->merchantCode !== '';
    }

    /**
     * Daftar channel pembayaran yang aktif.
     */
    public function channels(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->get($this->baseUrl.'/merchant/payment-channel');

        if (! $response->successful()) {
            Log::warning('Tripay channels failed', ['status' => $response->status(), 'body' => $response->body()]);

            return [];
        }

        return $response->json('data', []);
    }

    /**
     * Buat transaksi tertutup (closed payment) di Tripay.
     *
     * @return array{success: bool, data?: array, message?: string}
     */
    public function createTransaction(array $payload): array
    {
        if (! $this->isConfigured()) {
            return ['success' => false, 'message' => 'Tripay belum dikonfigurasi.'];
        }

        $payload['merchant_ref'] = $payload['merchant_ref'] ?? $payload['reference'];
        $payload['signature'] = $this->signature($payload['merchant_ref'], $payload['amount']);

        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->post($this->baseUrl.'/transaction/create', $payload);

        if (! $response->successful() || ! $response->json('success')) {
            Log::warning('Tripay create transaction failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'message' => $response->json('message', 'Gagal membuat transaksi.'),
            ];
        }

        return ['success' => true, 'data' => $response->json('data', [])];
    }

    /**
     * Detail transaksi berdasarkan referensi Tripay.
     */
    public function detail(string $reference): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $response = Http::withToken($this->apiKey)
            ->acceptJson()
            ->get($this->baseUrl.'/transaction/detail', ['reference' => $reference]);

        return $response->successful() ? $response->json('data', []) : [];
    }

    /**
     * Signature = HMAC SHA256(merchant_code + merchant_ref + amount, private_key)
     */
    public function signature(string $merchantRef, int $amount): string
    {
        return hash_hmac('sha256', $this->merchantCode.$merchantRef.$amount, $this->privateKey);
    }

    /**
     * Verifikasi callback dari Tripay memakai header X-Callback-Signature.
     */
    public function verifyCallback(string $rawBody, ?string $signature): bool
    {
        if (! $signature || $this->privateKey === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $this->privateKey), $signature);
    }
}
