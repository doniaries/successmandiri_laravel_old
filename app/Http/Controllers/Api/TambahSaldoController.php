<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesOfflineSync;
use App\Http\Controllers\Controller;
use App\Models\TambahSaldo as PengajuanDana;
use App\Models\JurnalKeuangan;
use App\Models\Perusahaan;
use App\Enums\TipeNama;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TambahSaldoController extends Controller
{
    use HandlesOfflineSync;

    public function index(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;
        
        $query = PengajuanDana::query();
        if (!$user->isAdminOrSuperAdmin()) {
            $query->where('perusahaan_id', $perusahaanId);
        }

        if ($request->boolean('all')) {
            $updatedSince = $request->query('updated_since');
            $activeIds = $query->pluck('id');

            if ($updatedSince) {
                $query->where('updated_at', '>=', \Carbon\Carbon::parse($updatedSince)->setTimezone('UTC')->format('Y-m-d H:i:s'));
            }

            return response()->json([
                'data' => $query->with(['user', 'perusahaan'])->latest()->get(),
                'active_ids' => $activeIds
            ]);
        }

        return response()->json(
            $query->with(['user', 'perusahaan'])->latest()->paginate($request->per_page ?? 20)
        );
    }

    public function show($id, Request $request)
    {
        $perusahaan_id = $request->user()->perusahaan_id;
        
        $pengajuan = PengajuanDana::where('perusahaan_id', $perusahaan_id)
            ->with('user')
            ->findOrFail($id);

        return response()->json($pengajuan);
    }

    public function store(Request $request)
    {
        $request->validate([
            ...$this->offlineSyncValidationRules(),
            'nominal' => 'required|numeric',
            'keterangan' => 'required|string',
            'tanggal' => 'required|date',
            'bukti_transfer' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user = $request->user();

        // Validasi duplikat manual (tanggal + nominal + keterangan yang sama)
        $isDuplicate = PengajuanDana::where('perusahaan_id', $user->perusahaan_id)
            ->where('tanggal', $request->tanggal)
            ->where('nominal', (float) $request->nominal)
            ->where('keterangan', $request->keterangan)
            ->exists();

        if ($isDuplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Data Tambah Saldo dengan nominal dan keterangan yang sama persis di hari ini sudah pernah diinput.'
            ], 422);
        }

        if ($existing = $this->findExistingOfflineRecord(PengajuanDana::class, $request)) {
            return $this->idempotentResponse($existing);
        }

        if (!\App\Models\TutupHari::canModify($request->tanggal, (string) $user->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa menambah data.'], 422);
        }

        return DB::transaction(function () use ($request, $user) {
            $buktiPath = null;
            if ($request->hasFile('bukti_transfer')) {
                $file = $request->file('bukti_transfer');
                $filename = 'transfer_' . time() . '_' . $user->id . '.' . $file->getClientOriginalExtension();
                $file->storeAs('public/bukti_transfer', $filename);
                $buktiPath = 'bukti_transfer/' . $filename;
            }

            try {
                $pengajuan = PengajuanDana::create([
                    ...$this->offlineSyncAttributes($request),
                    'perusahaan_id' => $user->perusahaan_id,
                    'user_id' => $user->id,
                    'nominal' => $request->nominal,
                    'keterangan' => $request->keterangan,
                    'tanggal' => $request->tanggal,
                    'bukti_transfer' => $buktiPath,
                ]);
            } catch (QueryException $exception) {
                if ($this->isDuplicateOfflineSyncKey($exception) && $existing = $this->findExistingOfflineRecord(PengajuanDana::class, $request)) {
                    return $this->idempotentResponse($existing);
                }

                throw $exception;
            }

            return response()->json($pengajuan, 201);
        });
    }

    public function update($id, Request $request)
    {
        $request->validate([
            'nominal' => 'required|numeric',
            'keterangan' => 'required|string',
            'tanggal' => 'required|date',
            'bukti_transfer' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $user = $request->user();
        $pengajuan = PengajuanDana::where('perusahaan_id', $user->perusahaan_id)
            ->findOrFail($id);

        if (!\App\Models\TutupHari::canModify($pengajuan->tanggal, (string) $pengajuan->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa mengubah data.'], 422);
        }

        return DB::transaction(function () use ($request, $user, $pengajuan) {
            $buktiPath = $pengajuan->bukti_transfer;
            if ($request->hasFile('bukti_transfer')) {
                if ($buktiPath) {
                    Storage::delete('public/' . $buktiPath);
                }
                $file = $request->file('bukti_transfer');
                $filename = 'transfer_' . time() . '_' . $user->id . '.' . $file->getClientOriginalExtension();
                $file->storeAs('public/bukti_transfer', $filename);
                $buktiPath = 'bukti_transfer/' . $filename;
            }

            $pengajuan->update([
                'nominal' => $request->nominal,
                'keterangan' => $request->keterangan,
                'tanggal' => $request->tanggal,
                'bukti_transfer' => $buktiPath,
            ]);

            return response()->json($pengajuan);
        });
    }

    public function destroy($id, Request $request)
    {
        $user = $request->user();
        $pengajuan = PengajuanDana::where('perusahaan_id', $user->perusahaan_id)
            ->findOrFail($id);

        if (!\App\Models\TutupHari::canModify($pengajuan->tanggal, (string) $pengajuan->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa menghapus data.'], 422);
        }

        DB::transaction(function () use ($pengajuan) {
            if ($pengajuan->bukti_transfer) {
                Storage::delete('public/' . $pengajuan->bukti_transfer);
            }
            $pengajuan->delete();
        });

        return response()->json(['success' => true, 'message' => 'Data berhasil dihapus']);
    }
}
