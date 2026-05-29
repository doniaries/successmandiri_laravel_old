<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supir;
use App\Models\Kendaraan;
use App\Actions\Finance\CreateResourceAction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LogistikController extends Controller
{
    public function supir(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;
        $query = Supir::query()->where('is_active', true)->latest();
        $query->where('perusahaan_id', $perusahaanId);

        if ($request->boolean('all')) {
            $updatedSince = $request->query('updated_since');
            $activeIds = $query->pluck('id');

            if ($updatedSince) {
                $query->where('updated_at', '>=', \Carbon\Carbon::parse($updatedSince)->setTimezone('UTC')->format('Y-m-d H:i:s'));
            }

            return response()->json([
                'data' => $query->get(),
                'active_ids' => $activeIds
            ]);
        }

        $perPage = $request->get('per_page', 20);
        $paginator = $query->paginate($perPage);

        // Summary data untuk semua supir aktif di perusahaan ini
        $summaryQuery = Supir::query()->where('is_active', true);
        $summaryQuery->where('perusahaan_id', $perusahaanId);
        $totalCount = $summaryQuery->count();
        $totalHutang = $summaryQuery->withSisaHutang()->get()->sum('sisa_hutang');

        return response()->json(array_merge($paginator->toArray(), [
            'summary' => [
                'total_count' => $totalCount,
                'total_hutang' => (float) $totalHutang,
            ]
        ]));
    }

    public function showSupir(int $id, Request $request)
    {
        $supir = Supir::with(['transaksiDo', 'mutasiHutang' => function($query) {
                $query->latest()->limit(50);
            }])
            ->findOrFail($id);
        return response()->json($supir);
    }

    public function storeSupir(Request $request, CreateResourceAction $action)
    {
        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('supir')->where('perusahaan_id', $request->user()->perusahaan_id),
            ],
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'hutang' => 'nullable|numeric',
        ]);

        $supir = $action->execute('supir', $request->all());

        return response()->json($supir, 201);
    }

    public function updateSupir(int $id, Request $request)
    {
        $supir = Supir::findOrFail($id);

        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('supir')->where('perusahaan_id', $request->user()->perusahaan_id)->ignore($id),
            ],
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'status_supir' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $supir->update([
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'status_supir' => $request->status_supir,
            'is_active' => $request->has('is_active') ? $request->is_active : $supir->is_active,
        ]);

        return response()->json($supir);
    }

    public function kendaraan(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;
        $query = Kendaraan::query()->latest();
        $query->where('perusahaan_id', $perusahaanId);

        if ($request->boolean('all')) {
            $updatedSince = $request->query('updated_since');
            $activeIds = $query->pluck('id');

            if ($updatedSince) {
                $query->where('updated_at', '>=', \Carbon\Carbon::parse($updatedSince)->setTimezone('UTC')->format('Y-m-d H:i:s'));
            }

            return response()->json([
                'data' => $query->get(),
                'active_ids' => $activeIds
            ]);
        }

        return $query->paginate($request->per_page ?? 10);
    }

    public function showKendaraan(int $id, Request $request)
    {
        $kendaraan = Kendaraan::findOrFail($id);
        return response()->json($kendaraan);
    }

    public function storeKendaraan(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'no_polisi' => 'required|string|max:20',
        ]);

        $kendaraan = Kendaraan::create([
            'nama' => $request->nama,
            'no_polisi' => $request->no_polisi,
            'is_maintenance' => false,
        ]);

        return response()->json($kendaraan, 201);
    }

    public function tambahHutangSupir(int $id, Request $request)
    {
        $supir = Supir::findOrFail($id);

        $request->validate([
            'nominal' => 'required|numeric|min:1',
            'keterangan' => 'required|string',
        ]);

        try {
            \App\Services\DebtService::increaseDebt(
                $supir,
                (float) $request->nominal,
                null,
                $request->keterangan
            );

            return response()->json([
                'success' => true,
                'message' => 'Hutang berhasil ditambahkan',
                'sisa_hutang' => $supir->fresh()->sisa_hutang
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function destroySupir(int $id)
    {
        $supir = Supir::findOrFail($id);

        if ($supir->sisa_hutang > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak bisa dihapus karena masih memiliki sisa hutang. Anda hanya dapat menonaktifkannya.'
            ], 422);
        }

        try {
            $supir->delete();
            return response()->json([
                'success' => true,
                'message' => 'Supir berhasil dihapus secara permanen.'
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak bisa dihapus karena masih terhubung dengan transaksi. Anda hanya dapat menonaktifkannya.'
            ], 422);
        }
    }
}
