<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pekerja;
use App\Actions\Finance\CreateResourceAction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PekerjaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;
        $query = Pekerja::query()->where('is_active', true);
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

        // Summary data untuk semua pekerja aktif di perusahaan ini
        $summaryQuery = Pekerja::query()->where('is_active', true);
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
        $pekerja = Pekerja::with(['operasional', 'mutasiHutang' => function($query) {
                $query->latest()->limit(50);
            }])
            ->findOrFail($id);
        return response()->json($pekerja);
    }

    public function store(Request $request, CreateResourceAction $action)
    {
        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pekerja')->where('perusahaan_id', $request->user()->perusahaan_id),
            ],
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'hutang' => 'nullable|numeric',
        ]);

        $pekerja = $action->execute('pekerja', $request->all());

        return response()->json($pekerja, 201);
    }

    public function update(int $id, Request $request)
    {
        $pekerja = Pekerja::findOrFail($id);

        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('pekerja')->where('perusahaan_id', $request->user()->perusahaan_id)->ignore($id),
            ],
            'alamat' => 'nullable|string',
            'telepon' => 'nullable|string|max:20',
            'is_active' => 'nullable|boolean',
        ]);

        $pekerja->update([
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'is_active' => $request->has('is_active') ? $request->is_active : $pekerja->is_active,
        ]);

        return response()->json($pekerja);
    }

    public function destroy(int $id)
    {
        $pekerja = Pekerja::findOrFail($id);

        if ($pekerja->sisa_hutang > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak bisa dihapus karena masih memiliki sisa hutang. Anda hanya dapat menonaktifkannya.'
            ], 422);
        }

        try {
            $pekerja->delete();
            return response()->json([
                'success' => true,
                'message' => 'Pekerja berhasil dihapus secara permanen.'
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak bisa dihapus karena masih terhubung dengan transaksi. Anda hanya dapat menonaktifkannya.'
            ], 422);
        }
    }
}
