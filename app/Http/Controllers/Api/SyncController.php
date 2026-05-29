<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Customer;
use App\Models\TransaksiDo;
use Carbon\Carbon;

class SyncController extends Controller
{
    /**
     * Menangani data yang dikirim dari aplikasi mobile (Push)
     */
    public function sync(Request $request)
    {
        $request->validate([
            'id' => 'required',
            'type' => 'required|string',
            'data' => 'required|array',
            'updated_at' => 'required'
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $type = $request->type;
                $data = $request->data;
                $mobileId = $request->id;
                $updatedAt = Carbon::parse($request->updated_at);

                switch ($type) {
                    case 'customer':
                        $record = Customer::updateOrCreate(
                            ['mobile_id' => $mobileId], // Perlu kolom mobile_id di tabel
                            [
                                'name' => $data['name'],
                                'address' => $data['address'],
                                'updated_at' => $updatedAt
                            ]
                        );
                        break;
                    
                    case 'transaction':
                        // Pastikan user hanya bisa sync ke perusahaan miliknya
                        $perusahaanId = $request->user()->perusahaan_id;
                        if (is_null($perusahaanId)) {
                            return response()->json([
                                'status' => 'error',
                                'message' => 'Akun tidak terhubung ke perusahaan manapun.'
                            ], 403);
                        }

                        $record = TransaksiDo::updateOrCreate(
                            ['client_uuid' => $mobileId],
                            [
                                'perusahaan_id'           => $perusahaanId,
                                'penjual_id'              => $data['penjual_id'] ?? null,
                                'keterangan_biaya_lain'   => ($data['customer_name'] ?? '') . ' - ' . ($data['item_name'] ?? ''),
                                'tonase'                  => $data['qty'] ?? 0,
                                'keterangan_pembayaran'   => $data['note'] ?? null,
                                'client_created_at'       => $data['created_at'] ?? now(),
                                'client_updated_at'       => $updatedAt,
                                'user_id'                 => $request->user()->id,
                                'status_bayar'            => 'Belum Lunas',
                                'tanggal'                 => $updatedAt,
                                'synced_at'               => now()
                            ]
                        );
                        break;
                    
                    default:
                        return response()->json(['message' => 'Unknown type'], 400);
                }

                return response()->json([
                    'status' => 'success',
                    'server_id' => $record->id,
                    'synced_at' => now()
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mengirim data terbaru dari server ke mobile (Pull)
     */
    public function pull(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;
        $since = $request->query('since', '2000-01-01 00:00:00');

        // Ambil data yang berubah setelah tanggal 'since', filter per perusahaan
        $customers = Customer::where('updated_at', '>', $since)
            ->when($perusahaanId, fn($q) => $q->where('perusahaan_id', $perusahaanId))
            ->get()
            ->map(function($item) {
                return [
                    'id'   => $item->mobile_id ?? $item->id,
                    'type' => 'customer',
                    'data' => [
                        'name'    => $item->name,
                        'address' => $item->address
                    ]
                ];
            });

        // Gabungkan dengan tabel lain jika perlu
        $updates = $customers; // collect($customers)->merge($transactions)

        return response()->json($updates);
    }
}
