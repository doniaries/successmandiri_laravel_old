<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Penjual;
use App\Actions\Finance\CreateResourceAction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenjualController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;
        $query = Penjual::query()->where('is_active', true);
        $query->where('perusahaan_id', $perusahaanId);
        
        if ($request->has('search')) {
            $query->where('nama', 'like', '%' . $request->search . '%');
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

        $paginator = $query->latest()->paginate($request->per_page ?? 10);

        // Summary data untuk semua penjual aktif di perusahaan ini
        $summaryQuery = Penjual::query()->where('is_active', true);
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

    public function show(int $id, Request $request)
    {
        $penjual = Penjual::with(['transaksiDo', 'mutasiHutang' => function($query) {
                $query->latest()->limit(50);
            }])
            ->findOrFail($id);
        return response()->json($penjual);
    }

    public function store(Request $request, CreateResourceAction $action)
    {
        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('penjual')->where('perusahaan_id', $request->user()->perusahaan_id),
            ],
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'hutang' => 'nullable|numeric',
        ]);

        $penjual = $action->execute('penjual', $request->all());

        return response()->json($penjual, 201);
    }

    public function update(int $id, Request $request)
    {
        $penjual = Penjual::findOrFail($id);

        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('penjual')->where('perusahaan_id', $request->user()->perusahaan_id)->ignore($id),
            ],
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'is_active' => 'nullable|boolean',
        ]);

        $penjual->update([
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'is_active' => $request->has('is_active') ? $request->is_active : $penjual->is_active,
        ]);

        return response()->json($penjual);
    }

    public function tambahHutang(int $id, Request $request)
    {
        $penjual = Penjual::findOrFail($id);

        $request->validate([
            'nominal' => 'required|numeric|min:1',
            'keterangan' => 'required|string',
        ]);

        try {
            \App\Services\DebtService::increaseDebt(
                $penjual,
                (float) $request->nominal,
                null,
                $request->keterangan
            );

            return response()->json([
                'success' => true,
                'message' => 'Hutang berhasil ditambahkan',
                'sisa_hutang' => $penjual->fresh()->sisa_hutang
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy(int $id)
    {
        $penjual = Penjual::findOrFail($id);

        if ($penjual->sisa_hutang > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak bisa dihapus karena masih memiliki sisa hutang. Anda hanya dapat menonaktifkannya.'
            ], 422);
        }

        try {
            $penjual->delete();
            return response()->json([
                'success' => true,
                'message' => 'Penjual berhasil dihapus secara permanen.'
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Jika gagal dihapus karena ada relasi data (constraint)
            return response()->json([
                'success' => false,
                'message' => 'Data tidak bisa dihapus karena masih terhubung dengan transaksi. Anda hanya dapat menonaktifkannya.'
            ], 422);
        }
    }
}
