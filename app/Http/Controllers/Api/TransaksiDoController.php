<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesOfflineSync;
use App\Http\Controllers\Controller;
use App\Models\TransaksiDo;
use App\Models\Penjual;
use App\Models\Perusahaan;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class TransaksiDoController extends Controller
{
    use HandlesOfflineSync;

    public function index(Request $request)
    {
        $user = $request->user();
        $perusahaanId = $user->perusahaan_id;

        // Non-admin wajib punya perusahaan_id yang valid
        // Jangan gunakan Perusahaan::first() sebagai fallback karena bisa menampilkan data perusahaan lain
        if (is_null($perusahaanId) && !$user->isAdminOrSuperAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda belum terhubung ke perusahaan manapun. Hubungi administrator.',
            ], 403);
        }

        $query = TransaksiDo::withoutGlobalScopes()
            ->with(['penjual:id,nama', 'supir:id,nama', 'perusahaan:id,name']);

        // Filter by perusahaan_id:
        // - Jika user punya perusahaan_id aktif → SELALU filter (termasuk admin & pimpinan)
        // - Hanya super_admin tanpa perusahaan_id yang bisa lihat semua data
        if (!is_null($perusahaanId)) {
            $query->where('perusahaan_id', $perusahaanId);
        } elseif (!$user->isSuperAdmin()) {
            // Admin/pimpinan tanpa perusahaan_id → return kosong (data tidak bocor)
            return response()->json(['data' => [], 'message' => 'Tidak ada perusahaan aktif.']);
        }
        // else: super_admin tanpa perusahaan_id → lihat semua (untuk keperluan admin pusat)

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

        return $query->latest()->paginate($request->per_page ?? 10);

    }

    public function show(string $id, Request $request)
    {
        $perusahaan_id = $request->user()->perusahaan_id;

        $transaksi = TransaksiDo::where('perusahaan_id', $perusahaan_id)
            ->with(['supir', 'kendaraan', 'penjual', 'detailTransaksiDo', 'pembayaranHutang'])
            ->findOrFail($id);

        return response()->json($transaksi);
    }

    public function store(Request $request)
    {
        Log::info('TransaksiDo API Store Request:', $request->except(['bukti_transfer']));
        $validator = Validator::make($request->all(), [
            'tanggal' => 'required|date',
            'penjual_id' => 'required|integer',
            'supir_id' => 'nullable|integer',
            'no_polisi' => 'nullable|string',
            'tonase' => 'required|numeric',
            'harga_satuan' => 'required|numeric',
            'upah_bongkar' => 'nullable|numeric',
            'biaya_lain' => 'nullable|numeric',
            'keterangan_biaya_lain' => 'nullable|string',
            'pembayaran_hutang' => 'nullable|numeric|min:0',
            'cara_bayar' => 'required|in:tunai,transfer,cair di luar,belum dibayar',
            'bukti_transfer' => 'nullable|image|max:2048',
            'keterangan_pembayaran' => 'nullable|string',
            ...$this->offlineSyncValidationRules(),
        ]);

        if ($validator->fails()) {
            Log::warning('Validation Failed on TransaksiDo API Store:', [
                'errors' => $validator->errors()->toArray(),
                'request' => $request->except(['bukti_transfer']),
                'user_id' => $request->user()->id
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: ' . implode(', ', $validator->errors()->all()),
                'errors' => $validator->errors()
            ], 422);
        }

        if ($existing = $this->findExistingOfflineRecord(TransaksiDo::class, $request)) {
            return $this->idempotentResponse($existing, ['penjual', 'supir']);
        }

        $user = $request->user();

        // Validasi duplikat manual (tanggal + penjual + tonase yang sama)
        $isDuplicateDo = TransaksiDo::where('perusahaan_id', $user->perusahaan_id ?? Perusahaan::first()?->id)
            ->where('tanggal', $request->tanggal)
            ->where('penjual_id', $request->penjual_id)
            ->where('tonase', (float) $request->tonase)
            ->exists();

        if ($isDuplicateDo) {
            return response()->json([
                'success' => false,
                'message' => 'Data DO dengan Penjual dan Tonase yang sama persis di hari ini sudah pernah diinput.'
            ], 422);
        }

        if (!\App\Models\TutupHari::canModify($request->tanggal, (string) $user->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa menambah data.'], 422);
        }

        $bukti_transfer_path = null;
        if ($request->hasFile('bukti_transfer')) {
            $bukti_transfer_path = $request->file('bukti_transfer')->store('bukti_transfer', 'public');
        }

        try {
            return DB::transaction(function () use ($request, $bukti_transfer_path) {
                $upah_bongkar = (float) ($request->upah_bongkar ?? 0);
                $biaya_lain = (float) ($request->biaya_lain ?? 0);
                $pembayaran_hutang = (float) ($request->pembayaran_hutang ?? 0);

                // Ambil data penjual untuk hutang_awal
                $penjual = Penjual::find($request->penjual_id);
                if (!$penjual) {
                    throw new \Exception("Data penjual tidak ditemukan untuk ID: " . $request->penjual_id);
                }

                $attributes = array_merge($this->offlineSyncAttributes($request), [
                    'perusahaan_id' => $request->user()->perusahaan_id ?? Perusahaan::first()?->id,
                    'user_id' => $request->user()->id,
                    'nomor' => null, // Generated by observer
                    'tanggal' => $request->tanggal,
                    'penjual_id' => $request->penjual_id,
                    'supir_id' => $request->supir_id,
                    'no_polisi' => $request->no_polisi,
                    'tonase' => (float) $request->tonase,
                    'harga_satuan' => (float) $request->harga_satuan,
                    'upah_bongkar' => $upah_bongkar,
                    'biaya_lain' => $biaya_lain,
                    'keterangan_biaya_lain' => $request->keterangan_biaya_lain,
                    'pembayaran_hutang' => $pembayaran_hutang,
                    'cara_bayar' => $request->cara_bayar,
                    'bukti_transfer' => $bukti_transfer_path,
                    'keterangan_pembayaran' => $request->keterangan_pembayaran,
                    'hutang_awal' => (float) ($penjual->sisa_hutang ?? 0),
                ]);

                $transaksi = TransaksiDo::create($attributes);

                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil disimpan',
                    'data' => $transaksi->load(['penjual', 'supir']),
                ], 201);
            });
        } catch (QueryException $exception) {
            if ($this->isDuplicateOfflineSyncKey($exception) && $existing = $this->findExistingOfflineRecord(TransaksiDo::class, $request)) {
                return $this->idempotentResponse($existing, ['penjual', 'supir']);
            }
            Log::error('Database Error on TransaksiDo API Store:', [
                'error' => $exception->getMessage(),
                'request' => $request->except(['bukti_transfer'])
            ]);
            throw $exception;
        } catch (\Exception $e) {
            if ($bukti_transfer_path) {
                Storage::disk('public')->delete($bukti_transfer_path);
            }
            Log::error('General Error on TransaksiDo API Store:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['bukti_transfer'])
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan transaksi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function generateNumber(Request $request)
    {
        $tanggal = $request->get('tanggal', now()->toDateString());
        return response()->json([
            'success' => true,
            'data' => TransaksiDo::generateMonthlyNumber($tanggal, $request->user()->perusahaan_id)
        ]);
    }

    public function update(string $id, Request $request)
    {
        Log::info('TransaksiDo API Update Request:', $request->except(['bukti_transfer']));
        
        $validator = Validator::make($request->all(), [
            'tanggal' => 'required|date',
            'penjual_id' => 'required|integer',
            'supir_id' => 'nullable|integer',
            'no_polisi' => 'nullable|string',
            'tonase' => 'required|numeric',
            'harga_satuan' => 'required|numeric',
            'upah_bongkar' => 'nullable|numeric',
            'biaya_lain' => 'nullable|numeric',
            'keterangan_biaya_lain' => 'nullable|string',
            'pembayaran_hutang' => 'nullable|numeric|min:0',
            'cara_bayar' => 'required|in:tunai,transfer,cair di luar,belum dibayar',
            'bukti_transfer' => $request->hasFile('bukti_transfer') ? 'nullable|image|max:2048' : 'nullable|string',
            'keterangan_pembayaran' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal: ' . implode(', ', $validator->errors()->all()),
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        $transaksi = TransaksiDo::where('perusahaan_id', $user->perusahaan_id)
            ->findOrFail($id);

        if (!\App\Models\TutupHari::canModify($transaksi->tanggal, (string) $transaksi->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa mengubah data.'], 422);
        }
        
        // Cek juga jika tanggal diubah ke tanggal yang sudah ditutup
        if ($request->tanggal !== $transaksi->tanggal->toDateString() && !\App\Models\TutupHari::canModify($request->tanggal, (string) $transaksi->perusahaan_id, $user)) {
            return response()->json(['message' => 'Tanggal baru sudah ditutup, tidak bisa memindahkan transaksi ke tanggal tersebut.'], 422);
        }

        $bukti_transfer_path = $transaksi->bukti_transfer;
        if ($request->hasFile('bukti_transfer')) {
            if ($transaksi->bukti_transfer) {
                Storage::disk('public')->delete($transaksi->bukti_transfer);
            }
            $bukti_transfer_path = $request->file('bukti_transfer')->store('bukti_transfer', 'public');
        } elseif ($request->exists('bukti_transfer') && ($request->input('bukti_transfer') === null || $request->input('bukti_transfer') === '')) {
            if ($transaksi->bukti_transfer) {
                Storage::disk('public')->delete($transaksi->bukti_transfer);
            }
            $bukti_transfer_path = null;
        }

        try {
            return DB::transaction(function () use ($request, $transaksi, $bukti_transfer_path) {
                $upah_bongkar = (float) ($request->upah_bongkar ?? 0);
                $biaya_lain = (float) ($request->biaya_lain ?? 0);
                $pembayaran_hutang = (float) ($request->pembayaran_hutang ?? 0);

                // Ambil data penjual untuk hutang_awal
                $penjual = Penjual::find($request->penjual_id);
                if (!$penjual) {
                    throw new \Exception("Data penjual tidak ditemukan untuk ID: " . $request->penjual_id);
                }

                $transaksi->update([
                    'tanggal' => $request->tanggal,
                    'penjual_id' => $request->penjual_id,
                    'supir_id' => $request->supir_id,
                    'no_polisi' => $request->no_polisi,
                    'tonase' => (float) $request->tonase,
                    'harga_satuan' => (float) $request->harga_satuan,
                    'upah_bongkar' => $upah_bongkar,
                    'biaya_lain' => $biaya_lain,
                    'keterangan_biaya_lain' => $request->keterangan_biaya_lain,
                    'pembayaran_hutang' => $pembayaran_hutang,
                    'cara_bayar' => $request->cara_bayar,
                    'bukti_transfer' => $bukti_transfer_path,
                    'keterangan_pembayaran' => $request->keterangan_pembayaran,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi berhasil diperbarui',
                    'data' => $transaksi->load(['penjual', 'supir']),
                ]);
            });
        } catch (\Exception $e) {
            Log::error('General Error on TransaksiDo API Update:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui transaksi: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy(string $id, Request $request)
    {
        $user = $request->user();
        $transaksi = TransaksiDo::where('perusahaan_id', $user->perusahaan_id)
            ->findOrFail($id);

        if (!\App\Models\TutupHari::canModify($transaksi->tanggal, (string) $transaksi->perusahaan_id, $user)) {
            return response()->json(['message' => 'Hari sudah ditutup, tidak bisa menghapus data.'], 422);
        }

        try {
            DB::transaction(function () use ($transaksi) {
                if ($transaksi->bukti_transfer) {
                    Storage::disk('public')->delete($transaksi->bukti_transfer);
                }
                $transaksi->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            Log::error('General Error on TransaksiDo API Destroy:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus transaksi: ' . $e->getMessage()
            ], 500);
        }
    }
}
