<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserFcmToken;
use Illuminate\Http\Request;

class FcmController extends Controller
{
    /**
     * Register atau update FCM token untuk device user saat ini
     */
    public function register(Request $request)
    {
        $request->validate([
            'token'     => 'required|string|max:512',
            'device_id' => 'nullable|string|max:255',
            'platform'  => 'nullable|string|in:android,ios',
        ]);

        $user = $request->user();
        $token = $request->token;
        $deviceId = $request->device_id ?? $token;

        // Hapus token yang sama dari user/device manapun agar tidak melanggar unique constraint
        UserFcmToken::where('token', $token)->delete();

        // Upsert: jika device_id sama untuk user ini, update; jika tidak ada, insert
        UserFcmToken::updateOrCreate(
            [
                'device_id' => $deviceId,
                'user_id'   => $user->id,
            ],
            [
                'token'        => $token,
                'platform'     => $request->platform ?? 'android',
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'FCM token berhasil didaftarkan',
        ]);
    }

    /**
     * Hapus FCM token saat user logout
     */
    public function unregister(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        UserFcmToken::where('user_id', $request->user()->id)
            ->where('token', $request->token)
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'FCM token dihapus',
        ]);
    }
}
