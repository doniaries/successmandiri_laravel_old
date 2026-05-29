<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\UserResource;

class AuthController extends Controller
{
    public function loginInfo()
    {
        return response()->json([
            'message' => 'Silakan gunakan metode POST untuk login.',
            'status' => 'error'
        ], 405);
    }

    public function user(Request $request)
    {
        $user = $request->user();
        if (!$user->isAdminOrSuperAdmin()) {
            $perusahaanAsKasir = \App\Models\Perusahaan::query()->where('kasir_id', $user->id)->first();
            if ($perusahaanAsKasir) {
                if ($user->perusahaan_id !== $perusahaanAsKasir->id) {
                    $user->update(['perusahaan_id' => $perusahaanAsKasir->id]);
                }
            }
        }
        return new UserResource($user);
    }

    public function login(Request $request)
    {
        \Illuminate\Support\Facades\Log::info('Login attempt', $request->all());
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'required',
        ]);

        $user = User::query()->where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang diberikan salah.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Akun Anda tidak aktif. Silakan hubungi admin.'
            ], 403);
        }

        // Auto select/sync perusahaan untuk user
        if ($user->isAdminOrSuperAdmin()) {
            if (is_null($user->perusahaan_id)) {
                $firstPerusahaan = \App\Models\Perusahaan::query()->first();
                if ($firstPerusahaan) {
                    $user->update(['perusahaan_id' => $firstPerusahaan->id]);
                }
            }
        } else {
            $perusahaanAsKasir = \App\Models\Perusahaan::query()->where('kasir_id', $user->id)->first();
            if ($perusahaanAsKasir) {
                $user->update(['perusahaan_id' => $perusahaanAsKasir->id]);
            } else {
                $hasAccess = $user->perusahaans()->where('perusahaan_id', $user->perusahaan_id)->exists();
                if (is_null($user->perusahaan_id) || !$hasAccess) {
                    $firstPerusahaan = $user->perusahaans()->first();
                    if ($firstPerusahaan) {
                        $user->update(['perusahaan_id' => $firstPerusahaan->id]);
                    }
                }
            }
        }

        return response()->json([
            'token' => $user->createToken($request->device_name)->plainTextToken,
            'user' => new UserResource($user),
        ]);
    }

    public function getPerusahaans(Request $request)
    {
        $user = $request->user();
        if ($user->email === 'superadmin@gmail.com') {
            $perusahaans = \App\Models\Perusahaan::with('kasir')->withCount('transaksiDo')->get();
        } else {
            $perusahaans = $user->perusahaans()->with('kasir')->withCount('transaksiDo')->get();
        }

        return response()->json($perusahaans);
    }

    public function switchPerusahaan(Request $request)
    {
        $request->validate([
            'perusahaan_id' => 'required|exists:perusahaan,id',
        ]);

        $user = $request->user();

        // Cek akses
        if ($user->email !== 'superadmin@gmail.com') {
            if (!$user->perusahaans()->where('perusahaan_id', $request->perusahaan_id)->exists()) {
                return response()->json(['message' => 'Anda tidak memiliki akses ke perusahaan ini.'], 403);
            }
        }

        $user->update(['perusahaan_id' => $request->perusahaan_id]);

        return response()->json([
            'message' => 'Berhasil pindah perusahaan.',
            'perusahaan_id' => $user->perusahaan_id
        ]);
    }

    public function logout(Request $request)
    {
        /** @var \Laravel\Sanctum\PersonalAccessToken $token */
        $token = $request->user()->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Berhasil logout.'
        ]);
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user = $request->user();

        if ($request->hasFile('photo')) {
            // Hapus foto lama jika ada
            if ($user->photo) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($user->photo);
            }

            $path = $request->file('photo')->store('profile_photos', 'public');
            $user->update(['photo' => $path]);

            return response()->json([
                'message' => 'Foto profil berhasil diperbarui.',
                'photo_url' => asset('storage/' . $path),
                'user' => new UserResource($user)
            ]);
        }

        return response()->json(['message' => 'Gagal mengunggah foto.'], 400);
    }

    public function updateCompanyLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $user = $request->user();
        $perusahaan = $user->perusahaan;

        if (!$perusahaan) {
            return response()->json(['message' => 'Anda tidak memiliki unit bisnis yang aktif.'], 403);
        }

        if ($request->hasFile('logo')) {
            // Hapus logo lama jika ada file fisiknya
            // Gunakan getRawOriginal karena attribute 'logo' mengembalikan URL lengkap
            $oldPath = $perusahaan->getRawOriginal('logo');
            if ($oldPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldPath)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file('logo')->store('company_logos', 'public');
            $perusahaan->update(['logo' => $path]);

            return response()->json([
                'message' => 'Logo unit bisnis berhasil diperbarui.',
                'logo_url' => $perusahaan->logo_url,
                'user' => new UserResource($user->refresh())
            ]);
        }

        return response()->json(['message' => 'Gagal mengunggah logo.'], 400);
    }

    public function updateCompany(Request $request)
    {
        $request->validate([
            'name' => 'nullable|string|max:255',
            'alamat' => 'nullable|string|max:255',
            'kasir_id' => 'nullable|exists:users,id',
        ]);

        $user = $request->user();
        if (!$user->isAdminOrSuperAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $perusahaan = $user->perusahaan;
        if (!$perusahaan) {
            return response()->json(['message' => 'Anda tidak memiliki unit bisnis yang aktif.'], 403);
        }

        $data = $request->only(['name', 'alamat', 'kasir_id']);
        $perusahaan->update(array_filter($data, function($value) {
            return $value !== null;
        }));

        return response()->json([
            'message' => 'Pengaturan perusahaan berhasil diperbarui.',
            'user' => new UserResource($user->refresh())
        ]);
    }
}
