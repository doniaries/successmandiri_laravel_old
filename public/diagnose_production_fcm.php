<?php
/**
 * Script Diagnosis FCM untuk Server Produksi
 * Upload file ini ke folder 'public/' di server produksi Anda, lalu buka:
 * https://sawit.successmandiri.com/diagnose_production_fcm.php
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    require __DIR__ . '/../vendor/autoload.php';
    $app = require_once __DIR__ . '/../bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
} catch (\Throwable $e) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "ERROR SEBELUM INSTANSIASI LARAVEL:\n";
    echo $e->getMessage() . "\n";
    echo $e->getTraceAsString() . "\n";
    exit;
}

use App\Models\UserFcmToken;
use App\Models\User;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;

header('Content-Type: text/plain; charset=utf-8');

echo "=== DIAGNOSIS FCM SUCCESS MANDIRI PRODUCTION ===\n\n";

// 1. Cek File service-account.json
$serviceAccountPath = storage_path('app/firebase/service-account.json');
echo "1. Memeriksa file service-account.json:\n";
echo "   - Lokasi file yang dicari: " . $serviceAccountPath . "\n";
if (file_exists($serviceAccountPath)) {
    echo "   - Status: ADA (File ditemukan)\n";
    $permissions = substr(sprintf('%o', fileperms($serviceAccountPath)), -4);
    echo "   - Izin File (Permissions): " . $permissions . "\n";
    $content = file_get_contents($serviceAccountPath);
    $json = json_decode($content, true);
    if ($json) {
        echo "   - Format JSON: VALID\n";
        echo "   - Project ID di JSON: " . ($json['project_id'] ?? 'TIDAK ADA') . "\n";
        echo "   - Client Email: " . ($json['client_email'] ?? 'TIDAK ADA') . "\n";
    } else {
        echo "   - Format JSON: INVALID (Gagal decode json)\n";
    }
} else {
    echo "   - Status: TIDAK ADA (File tidak ditemukan di server produksi!)\n";
    echo "   - SOLUSI: Harap buat folder 'firebase' di dalam 'storage/app/' di cPanel/VPS, lalu upload file 'service-account.json' Anda ke sana.\n";
}
echo "------------------------------------------------\n\n";

// 2. Cek Koneksi ke Google FCM OAuth2 (Native PHP JWT)
echo "2. Memeriksa Koneksi ke Google FCM API (Request Token):\n";
if (file_exists($serviceAccountPath)) {
    try {
        $content = file_get_contents($serviceAccountPath);
        $json = json_decode($content, true);
        if (!$json) {
            throw new \Exception("Format file service-account.json tidak valid");
        }

        $privateKey = $json['private_key'];
        $clientEmail = $json['client_email'];
        $tokenUri = $json['token_uri'] ?? 'https://oauth2.googleapis.com/token';

        // Buat JWT Header
        $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
        
        // Buat JWT Claim Set
        $now = time();
        $claimSet = json_encode([
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $tokenUri,
            'exp' => $now + 3600,
            'iat' => $now
        ]);

        // Base64Url Encode Helper
        $base64UrlEncode = function ($data) {
            return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
        };

        $encodedHeader = $base64UrlEncode($header);
        $encodedClaimSet = $base64UrlEncode($claimSet);

        // Tanda tangani dengan Private Key (RS256)
        $signature = '';
        $success = openssl_sign(
            $encodedHeader . '.' . $encodedClaimSet,
            $signature,
            $privateKey,
            'SHA256'
        );

        if (!$success) {
            throw new \Exception("Gagal melakukan openssl_sign menggunakan private_key Anda.");
        }

        $encodedSignature = $base64UrlEncode($signature);
        $assertion = $encodedHeader . '.' . $encodedClaimSet . '.' . $encodedSignature;

        // Post JWT ke Google Token URI menggunakan Laravel HTTP Client
        $response = Http::asForm()->post($tokenUri, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion
        ]);

        if ($response->successful()) {
            $tokenData = $response->json();
            if (isset($tokenData['access_token'])) {
                echo "   - Status: SUKSES (Berhasil mendapatkan Access Token dari Google via PURE PHP)\n";
                echo "   - Access Token: " . substr($tokenData['access_token'], 0, 15) . "...\n";
                $accessToken = $tokenData['access_token'];
                $projectId = $json['project_id'] ?? 'queueace-ntlon';
            } else {
                echo "   - Status: GAGAL (Response tidak memiliki access_token)\n";
                echo "   - Error detail: " . $response->body() . "\n";
            }
        } else {
            echo "   - Status: GAGAL (Google Token Endpoint mengembalikan status " . $response->status() . ")\n";
            echo "   - Response: " . $response->body() . "\n";
        }
    } catch (\Throwable $e) {
        echo "   - Status: ERROR (Gagal terhubung ke Google)\n";
        echo "   - Pesan Error: " . $e->getMessage() . "\n";
        echo "   - File: " . $e->getFile() . " (Baris: " . $e->getLine() . ")\n";
        echo "   - Trace: " . substr($e->getTraceAsString(), 0, 500) . "...\n";
    }
} else {
    echo "   - Status: Lewati (File service-account.json tidak ada)\n";
}
echo "------------------------------------------------\n\n";

// 3. Cek Database user_fcm_tokens
$deviceTokens = [];
echo "3. Memeriksa Data Token di Database Produksi:\n";
try {
    $totalTokens = UserFcmToken::count();
    echo "   - Total token terdaftar di DB: " . $totalTokens . " token\n";
    
    if ($totalTokens > 0) {
        $tokens = UserFcmToken::with('user')->limit(5)->get();
        echo "   - Daftar 5 Token Terbaru:\n";
        foreach ($tokens as $t) {
            $userName = $t->user ? $t->user->name : 'User Tidak Ditemukan';
            echo "     * User: {$userName} (ID: {$t->user_id}) | Device: {$t->device_id} | Token: " . substr($t->token, 0, 15) . "...\n";
        }
        // Ambil HANYA token milik Super Admin (user_id = 1) agar tidak mengganggu pengguna lain
        $deviceTokens = UserFcmToken::where('user_id', 1)->pluck('token')->toArray();
        echo "   - [SENSITIF] Menyaring uji coba HANYA untuk Super Admin (User ID: 1) agar tidak mengganggu pengguna lain.\n";
        echo "   - Total token aktif milik Super Admin: " . count($deviceTokens) . " token\n";
    } else {
        echo "   - Status: KOSONG (Belum ada HP yang mendaftarkan tokennya di server produksi)\n";
        echo "   - SOLUSI: Pastikan di HP Android Anda sudah Log Out dan Log In kembali menggunakan koneksi Produksi.\n";
    }
} catch (\Throwable $e) {
    echo "   - Status: ERROR DATABASE\n";
    echo "   - Pesan Error: " . $e->getMessage() . "\n";
}
echo "------------------------------------------------\n\n";

// 4. Kirim Uji Coba Push Notification Asli
echo "4. Mengirim Uji Coba Push Notification Nyata (Ke Semua Perangkat):\n";
if (!empty($accessToken) && !empty($deviceTokens) && !empty($projectId)) {
    echo "   - Mengirim notifikasi ke " . count($deviceTokens) . " perangkat...\n";
    $successCount = 0;
    
    foreach ($deviceTokens as $index => $targetToken) {
        try {
            $fcmUrl = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
            $payload = [
                'message' => [
                    'token' => $targetToken,
                    'notification' => [
                        'title' => '🔔 Uji Coba Sukses!',
                        'body'  => 'Sistem push notification produksi MySawit Anda telah berfungsi 100% real-time!',
                    ],
                    'data' => [
                        'title' => '🔔 Uji Coba Sukses!',
                        'body'  => 'Sistem push notification produksi MySawit Anda telah berfungsi 100% real-time!',
                    ],
                    'android' => [
                        'notification' => [
                            'sound'        => 'default',
                            'channel_id'   => 'transaksi_channel_v4',
                            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                            'notification_priority' => 'PRIORITY_HIGH',
                        ],
                        'priority' => 'HIGH',
                    ],
                ],
            ];
            
            $response = Http::withToken($accessToken)->post($fcmUrl, $payload);
            
            if ($response->successful()) {
                $successCount++;
                echo "     * Perangkat #" . ($index + 1) . ": BERHASIL DIKIRIM (OK)\n";
            } else {
                echo "     * Perangkat #" . ($index + 1) . ": GAGAL (" . $response->status() . ") - " . $response->body() . "\n";
                // Jika error 404 (Unregistered), bersihkan dari database
                if ($response->status() === 404) {
                    try {
                        UserFcmToken::where('token', $targetToken)->delete();
                        echo "       [SINKRONISASI] Token tidak valid telah otomatis dihapus dari database.\n";
                    } catch (\Throwable $dbEx) {
                        echo "       [SINKRONISASI] Gagal menghapus token dari DB: " . $dbEx->getMessage() . "\n";
                    }
                }
            }
        } catch (\Throwable $ex) {
            echo "     * Perangkat #" . ($index + 1) . ": ERROR (" . $ex->getMessage() . ")\n";
        }
    }
    
    echo "\n   - Hasil Uji Coba: {$successCount} dari " . count($deviceTokens) . " perangkat BERHASIL menerima push notification!\n";
} else {
    echo "   - Lewati Uji Coba: Kredensial tidak valid atau belum ada HP terdaftar di DB.\n";
}
echo "------------------------------------------------\n\n";

echo "Diagnosis selesai.";
