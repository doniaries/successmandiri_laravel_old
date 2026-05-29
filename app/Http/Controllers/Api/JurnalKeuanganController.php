<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\JurnalKeuangan;

class JurnalKeuanganController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;

        $query = JurnalKeuangan::where('mempengaruhi_kas', true)->with('perusahaan');
        if (!$user->isAdminOrSuperAdmin()) {
            $query->where('perusahaan_id', $perusahaanId);
        }

        if ($request->has('jenis_transaksi')) {
            $query->where('jenis_transaksi', $request->jenis_transaksi);
        }

        if ($request->has('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date)->startOfDay();
            $endDate = \Carbon\Carbon::parse($request->end_date)->endOfDay();
            $query->whereBetween('tanggal', [$startDate, $endDate]);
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

        $perPage = $request->get('per_page', 10);
        $paginated = $query->orderBy('tanggal', 'desc')->paginate($perPage);

        $statsQuery = JurnalKeuangan::where('mempengaruhi_kas', true);
        if (!$user->isAdminOrSuperAdmin()) {
            $statsQuery->where('perusahaan_id', $perusahaanId);
        }
        
        // Sesuaikan filter jika ada
        if ($request->has('start_date') && $request->has('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date)->startOfDay();
            $endDate = \Carbon\Carbon::parse($request->end_date)->endOfDay();
            $statsQuery->whereBetween('tanggal', [$startDate, $endDate]);
        }

        $summary = [
            'total_pemasukan' => (float) $statsQuery->clone()->where('jenis_transaksi', 'Pemasukan')->sum('nominal'),
            'total_pengeluaran' => (float) $statsQuery->clone()->where('jenis_transaksi', 'Pengeluaran')->sum('nominal'),
        ];

        return response()->json(array_merge($paginated->toArray(), [
            'summary' => $summary
        ]));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
