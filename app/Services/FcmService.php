<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserFcmToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    private string $projectId;
    private string $serviceAccountPath;
    private string $fcmUrl;

    public function __construct()
    {
        $this->projectId = (string) config('services.firebase.project_id', 'queueace-ntlon');
        $this->serviceAccountPath = storage_path('app/firebase/service-account.json');
        $this->fcmUrl = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";
    }

    /**
     * Kirim notifikasi ke satu token FCM
     */
    public function sendToToken(string $token, string $title, string $body, array $data = []): bool
    {
        try {
            $accessToken = $this->getAccessToken();
            if (!$accessToken) return false;

            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body'  => $body,
                    ],
                    'data' => array_merge([
                        'title' => $title,
                        'body'  => $body,
                    ], array_map('strval', $data)),
                    'android' => [
                        'notification' => [
                            'sound'               => 'default',
                            'channel_id'          => 'transaksi_channel_v4',
                            'click_action'        => 'FLUTTER_NOTIFICATION_CLICK',
                            'notification_priority' => 'PRIORITY_HIGH',
                            // Getar 1 kali singkat: langsung getar 300ms, tanpa pola berulang.
                            'vibrate_timings'     => ['0s', '0.3s'],
                            'default_vibrate_timings' => false,
                        ],
                        'priority' => 'HIGH',
                    ],
                ],
            ];

            $response = Http::withToken($accessToken)
                ->post($this->fcmUrl, $payload);

            if ($response->failed()) {
                Log::warning('FCM send failed', [
                    'token'    => substr($token, 0, 20) . '...',
                    'response' => $response->body(),
                ]);
                // Jika dipanggil dari CLI/Console, dump response agar user langsung melihat detail error
                if (app()->runningInConsole()) {
                    echo "\nDetail Error FCM: " . $response->body() . "\n";
                }
                // Token tidak valid, hapus dari DB
                if ($response->status() === 404) {
                    UserFcmToken::query()->where('token', $token)->delete();
                }
                return false;
            }

            return true;
        } catch (\Exception $e) {
            Log::error('FCM sendToToken error: ' . $e->getMessage());
            if (app()->runningInConsole()) {
                echo "\nException FCM: " . $e->getMessage() . "\n";
            }
            return false;
        }
    }

    /**
     * Kirim notifikasi ke semua token milik user yang berhak
     * Aturan:
     * - super_admin & admin: notif dari semua perusahaan
     * - pimpinan: notif dari perusahaan sendiri
     * - kasir: TIDAK dapat notif
     */
    public function sendToEligibleUsers(
        int $perusahaanId,
        string $title,
        string $body,
        array $data = [],
        ?int $excludeUserId = null // Exclude kasir yang input data
    ): void {
        Log::info('FCM: sendToEligibleUsers Triggered', ['perusahaan_id' => $perusahaanId, 'title' => $title]);

        try {
            // Exclude user yang sedang input data hanya jika request berasal dari API (Flutter)
            // Jika berasal dari Web/Filament, jangan exclude agar notifikasi masuk ke HP Android mereka
            $shouldExclude = $excludeUserId && \Illuminate\Support\Facades\Request::is('api/*');

            // Ambil user yang berhak: gunakan perusahaan_id langsung (BUKAN pivot orWhereHas)
            // agar kasir dari perusahaan lain yang ada di pivot tidak ikut menerima notifikasi
            $users = User::withoutGlobalScopes()
                ->active()
                ->where(function ($query) use ($perusahaanId) {
                    // Filter ketat: hanya user dengan perusahaan_id yang sama
                    // Tidak pakai orWhereHas('perusahaans') karena pivot bisa lintas perusahaan
                    $query->where('perusahaan_id', $perusahaanId)
                        ->orWhereIn('email', ['superadmin@gmail.com', 'yondra@gmail.com']);
                })
                // FCM push hanya untuk admin/super_admin/pimpinan
                // Kasir tidak mendapat FCM agar tidak menerima notif dari perusahaan lain
                ->where(function ($q) {
                    $q->whereHas('roles', function ($r) {
                        $r->whereIn('name', ['super_admin', 'admin', 'pimpinan']);
                    })->orWhereIn('email', ['superadmin@gmail.com', 'yondra@gmail.com']);
                })
                ->when($shouldExclude, fn($q) => $q->where('id', '!=', $excludeUserId))
                ->pluck('id')
                ->toArray();

            if (empty($users)) return;

            // Ambil semua FCM token user yang berhak
            $tokens = UserFcmToken::query()->whereIn('user_id', $users, 'and', false)
                ->pluck('token')
                ->toArray();

            if (empty($tokens)) {
                Log::info('FCM: No tokens found for eligible users', ['perusahaan_id' => $perusahaanId]);
                return;
            }

            // Kirim ke setiap token
            foreach ($tokens as $token) {
                $this->sendToToken($token, $title, $body, $data);
            }

            Log::info('FCM notifications sent', [
                'perusahaan_id' => $perusahaanId,
                'user_count'    => count($users),
                'token_count'   => count($tokens),
                'title'         => $title,
            ]);
        } catch (\Exception $e) {
            Log::error('FCM sendToEligibleUsers error: ' . $e->getMessage());
        }
    }

    /**
     * Ambil OAuth2 access token dari Service Account (dengan cache 55 menit)
     * Token valid 1 jam dari Google, di-cache 55 menit agar tidak fetch ulang setiap notif
     */
    private function getAccessToken(): ?string
    {
        // Cache key unik per project untuk multi-tenant support
        $cacheKey = 'fcm_access_token_' . $this->projectId;

        return Cache::remember($cacheKey, 3300, function () {
            return $this->fetchNewAccessToken();
        });
    }

    /**
     * Fetch OAuth2 access token baru dari Google (dipanggil hanya jika cache expired)
     */
    private function fetchNewAccessToken(): ?string
    {
        try {
            if (!file_exists($this->serviceAccountPath)) {
                Log::error('FCM: Service account file not found at ' . $this->serviceAccountPath);
                return null;
            }

            $content = file_get_contents($this->serviceAccountPath);
            $json = json_decode($content, true);
            if (!$json || empty($json['private_key']) || empty($json['client_email'])) {
                Log::error('FCM: Format file service-account.json tidak valid atau data kurang.');
                return null;
            }

            $privateKey  = $json['private_key'];
            $clientEmail = $json['client_email'];
            $tokenUri    = $json['token_uri'] ?? 'https://oauth2.googleapis.com/token';

            // Buat JWT Header & Claim Set
            $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
            $now    = time();
            $claimSet = json_encode([
                'iss'   => $clientEmail,
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => $tokenUri,
                'exp'   => $now + 3600,
                'iat'   => $now,
            ]);

            // Base64Url Encode Helper
            $base64UrlEncode = fn($data) => str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));

            $encodedHeader   = $base64UrlEncode($header);
            $encodedClaimSet = $base64UrlEncode($claimSet);

            // Tanda tangani dengan Private Key (RS256)
            $signature = '';
            if (!openssl_sign($encodedHeader . '.' . $encodedClaimSet, $signature, $privateKey, 'SHA256')) {
                Log::error('FCM: Gagal melakukan openssl_sign untuk JWT.');
                return null;
            }

            $assertion = $encodedHeader . '.' . $encodedClaimSet . '.' . $base64UrlEncode($signature);

            // Request token ke Google Token Endpoint
            $response = Http::asForm()->post($tokenUri, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $assertion,
            ]);

            if ($response->failed()) {
                Log::error('FCM: Gagal meminta token dari Google.', ['response' => $response->body()]);
                return null;
            }

            $tokenData = $response->json();
            $accessToken = $tokenData['access_token'] ?? null;

            if ($accessToken) {
                Log::info('FCM: Access token baru berhasil di-fetch dari Google dan di-cache 55 menit.');
            }

            return $accessToken;
        } catch (\Exception $e) {
            Log::error('FCM fetchNewAccessToken error: ' . $e->getMessage());
            return null;
        }
    }
}
