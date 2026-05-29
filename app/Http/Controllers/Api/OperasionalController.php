<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesOfflineSync;
use App\Http\Controllers\Controller;
use App\Models\TransaksiOperasional;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

class OperasionalController extends Controller
{
    use HandlesOfflineSync;

    public function index(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;
        
        $query = TransaksiOperasional::with(['user:id,name', 'pihak', 'perusahaan']);
        if (!$user->isAdminOrSuperAdmin()) {
            $query->where('perusahaan_id', $perusahaanId);
        }

        if ($request->has('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        if ($request->boolean('all')) {
            $updatedSince = $request->query('updated_since');
            $activeIds = $query->pluck('id');

            if ($updatedSince) {
                $query->where('updated_at', '>=', \Carbon\Carbon::parse($updatedSince)->setTimezone('UTC')->format('Y-m-d H:i:s'));
            }

            return response()->json([
                'data' => $query->latest()->get(),
                'active_ids' => $activeIds
            ]);
        }

        return response()->json($query->latest()->paginate($request->per_page ?? 10));
    }

    public function show($id, Request $request)
    {
        $perusahaan_id = $request->user()->perusahaan_id;
        $operasional = TransaksiOperasional::where('perusahaan_id', $perusahaan_id)
            ->with(['pihak', 'user'])
            ->findOrFail($id);
        return response()->json($operasional);
    }

    public function store(Request $request)
    {
        $request->validate([
            ...$this->offlineSyncValidationRules(),
            'tanggal' => 'required|date',
            'kategori' => 'required',
            'nominal' => 'required|numeric',
            'keterangan' => 'nullable|string',
            'pihak_type' => [
                'nullable',
                'string',
                'required_with:pihak_id',
                function ($attribute, $value, $fail) use ($request) {
                    $kategori = \App\Enums\KategoriOperasional::tryFrom($request->kategori);
                    if ($kategori && $kategori->isHutangRelated() && empty($value)) {
                        $fail('Jenis pihak wajib diisi untuk transaksi hutang/piutang.');
                    }
                }
            ],
            'pihak_id' => [
                'nullable',
                'integer',
                'required_with:pihak_type',
                function ($attribute, $value, $fail) use ($request) {
                    $kategori = \App\Enums\KategoriOperasional::tryFrom($request->kategori);
                    if ($kategori && $kategori->isHutangRelated() && empty($value)) {
                        $fail('Nama pihak wajib diisi untuk transaksi hutang/piutang.');
                    }
                }
            ],
        ]);

        $kategori = \App\Enums\KategoriOperasional::tryFrom($request->kategori);
        if (!$kategori) {
            return response()->json(['message' => 'Kategori tidak valid'], 422);
        }

        if ($existing = $this->findExistingOfflineRecord(TransaksiOperasional::class, $request)) {
            return $this->idempotentResponse($existing, ['pihak']);
        }

        $user = $request->user();

        // Validasi duplikat manual (tanggal + kategori + nominal + keterangan yang sama)
        $isDuplicate = TransaksiOperasional::where('perusahaan_id', $user->perusahaan_id)
            ->where('tanggal', $request->tanggal)
            ->where('kategori', $request->kategori)
            ->where('nominal', (float) $request->nominal)
            ->where('keterangan', $request->keterangan)
            ->exists();

        if ($isDuplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Data Operasional dengan kategori, nominal dan keterangan yang sama persis di hari ini sudah pernah diinput.'
            ], 422);
        }

        if (!\App\Models\TutupHari::canModify($request->tanggal, (string) $user->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa menambah data.'], 422);
        }

        try {
            $operasional = TransaksiOperasional::create([
                ...$this->offlineSyncAttributes($request),
                'perusahaan_id' => $request->user()->perusahaan_id,
                'user_id' => $request->user()->id,
                'tanggal' => $request->tanggal,
                'operasional' => $kategori->getJenisOperasional(),
                'kategori' => $kategori,
                'nominal' => $request->nominal,
                'keterangan' => $request->keterangan,
                'pihak_id' => $request->pihak_id,
                'pihak_type' => $request->pihak_type,
                'is_from_transaksi' => false,
            ]);
        } catch (QueryException $exception) {
            if ($this->isDuplicateOfflineSyncKey($exception) && $existing = $this->findExistingOfflineRecord(TransaksiOperasional::class, $request)) {
                return $this->idempotentResponse($existing, ['pihak']);
            }

            throw $exception;
        }

        return response()->json($operasional->load('pihak'), 201);
    }

    public function update($id, Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'kategori' => 'required',
            'nominal' => 'required|numeric',
            'keterangan' => 'nullable|string',
            'pihak_type' => [
                'nullable',
                'string',
                'required_with:pihak_id',
                function ($attribute, $value, $fail) use ($request) {
                    $kategori = \App\Enums\KategoriOperasional::tryFrom($request->kategori);
                    if ($kategori && $kategori->isHutangRelated() && empty($value)) {
                        $fail('Jenis pihak wajib diisi untuk transaksi hutang/piutang.');
                    }
                }
            ],
            'pihak_id' => [
                'nullable',
                'integer',
                'required_with:pihak_type',
                function ($attribute, $value, $fail) use ($request) {
                    $kategori = \App\Enums\KategoriOperasional::tryFrom($request->kategori);
                    if ($kategori && $kategori->isHutangRelated() && empty($value)) {
                        $fail('Nama pihak wajib diisi untuk transaksi hutang/piutang.');
                    }
                }
            ],
        ]);

        $kategori = \App\Enums\KategoriOperasional::tryFrom($request->kategori);
        if (!$kategori) {
            return response()->json(['message' => 'Kategori tidak valid'], 422);
        }

        $user = $request->user();
        $operasional = TransaksiOperasional::where('perusahaan_id', $user->perusahaan_id)
            ->findOrFail($id);

        if (!\App\Models\TutupHari::canModify($operasional->tanggal, (string) $operasional->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa mengubah data.'], 422);
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $operasional, $kategori) {
            $operasional->update([
                'tanggal' => $request->tanggal,
                'operasional' => $kategori->getJenisOperasional(),
                'kategori' => $kategori,
                'nominal' => $request->nominal,
                'keterangan' => $request->keterangan,
                'pihak_id' => $request->pihak_id,
                'pihak_type' => $request->pihak_type,
            ]);

            return response()->json($operasional->load('pihak'));
        });
    }

    public function destroy($id, Request $request)
    {
        $user = $request->user();
        $operasional = TransaksiOperasional::where('perusahaan_id', $user->perusahaan_id)
            ->findOrFail($id);

        if (!\App\Models\TutupHari::canModify($operasional->tanggal, (string) $operasional->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa menghapus data.'], 422);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($operasional) {
            $operasional->delete();
        });

        return response()->json(['success' => true, 'message' => 'Data berhasil dihapus']);
    }
}
