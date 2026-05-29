<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TutupHari;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class TutupHariController extends Controller
{
    /**
     * Get history of Tutup Hari
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $request->header('X-Perusahaan-ID');

        if (!$perusahaanId) {
            return response()->json([
                'success' => false,
                'message' => 'Perusahaan ID is required (X-Perusahaan-ID header)',
            ], 400);
        }

        $query = TutupHari::where('perusahaan_id', $perusahaanId);
        
        // Filter by date if provided
        if ($request->has('tanggal')) {
            $query->whereDate('tanggal', $request->tanggal);
        }

        $tutupHaris = $query->orderBy('tanggal', 'desc')->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil data tutup hari',
            'data' => $tutupHaris
        ]);
    }

    /**
     * Check if a specific date is closed
     */
    public function checkStatus(Request $request)
    {
        $perusahaanId = $request->header('X-Perusahaan-ID');
        
        if (!$perusahaanId) {
            return response()->json([
                'success' => false,
                'message' => 'Perusahaan ID is required (X-Perusahaan-ID header)',
            ], 400);
        }

        $tanggal = $request->query('tanggal', now()->toDateString());
        
        $isClosed = TutupHari::isClosed($tanggal, $perusahaanId);

        return response()->json([
            'success' => true,
            'message' => 'Status tutup hari',
            'data' => [
                'tanggal' => $tanggal,
                'is_closed' => $isClosed
            ]
        ]);
    }

    /**
     * Perform closing for a specific date
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $request->header('X-Perusahaan-ID');

        if (!$perusahaanId) {
            return response()->json([
                'success' => false,
                'message' => 'Perusahaan ID is required (X-Perusahaan-ID header)',
            ], 400);
        }

        $validator = Validator::make($request->all(), [
            'tanggal' => 'required|date',
            'saldo_akhir_fisik' => 'required|numeric',
            'catatan' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        $tanggal = $request->tanggal;

        // Check if already closed
        if (TutupHari::isClosed($tanggal, $perusahaanId)) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal ini sudah ditutup!',
            ], 400);
        }

        try {
            DB::beginTransaction();

            $data = [
                'tanggal' => $tanggal,
                'saldo_akhir_fisik' => $request->saldo_akhir_fisik,
                'catatan' => $request->catatan,
            ];

            $closing = TutupHari::performClosing($data, $perusahaanId);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Berhasil melakukan tutup hari',
                'data' => $closing
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal melakukan tutup hari: ' . $e->getMessage(),
            ], 500);
        }
    }
}
