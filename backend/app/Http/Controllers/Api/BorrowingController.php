<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Borrowing;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class BorrowingController extends Controller
{
    private const MAX_ACTIVE_BORROWINGS_PER_BORROWER = 3;

    /**
     * Tampilkan seluruh transaksi peminjaman alat.
     */
    public function index(): JsonResponse
    {
        $borrowings = Borrowing::with('equipment')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $borrowings,
        ], 200);
    }

    /**
     * Catat transaksi peminjaman alat baru dengan penegakan aturan bisnis.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'equipment_id' => ['required', 'integer', 'exists:equipments,id'],
            'borrower_name' => ['required', 'string', 'max:255'],
            'borrower_identifier' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $actorId = $request->user()?->id;

        $borrowing = DB::transaction(function () use ($validated, $actorId) {
            $equipment = Equipment::lockForUpdate()->findOrFail($validated['equipment_id']);

            // Aturan bisnis 1: Alat rusak_berat dilarang dipinjam
            if ($equipment->condition === 'rusak_berat') {
                Log::warning('Peminjaman ditolak karena kondisi alat rusak berat', [
                    'action' => 'borrowing_create',
                    'component' => 'borrowing',
                    'actor' => ['type' => 'user', 'id' => $actorId],
                    'equipment_id' => $equipment->id,
                    'reason' => 'Alat berstatus rusak_berat tidak boleh dipinjam',
                ]);

                throw ValidationException::withMessages([
                    'equipment_id' => ['Alat dengan kondisi rusak_berat tidak boleh dipinjam.'],
                ]);
            }

            // Aturan bisnis 2: Maksimal 3 peminjaman aktif per peminjam
            $activeCount = Borrowing::where('borrower_identifier', $validated['borrower_identifier'])
                ->where('status', 'borrowed')
                ->count();

            if ($activeCount >= self::MAX_ACTIVE_BORROWINGS_PER_BORROWER) {
                Log::warning('Peminjaman ditolak karena kuota aktif peminjam penuh', [
                    'action' => 'borrowing_create',
                    'component' => 'borrowing',
                    'actor' => ['type' => 'user', 'id' => $actorId],
                    'equipment_id' => $equipment->id,
                    'reason' => 'Peminjam telah mencapai batas maksimal 3 peminjaman aktif',
                ]);

                throw ValidationException::withMessages([
                    'borrower_identifier' => ['Peminjam sudah mencapai batas maksimal 3 peminjaman aktif.'],
                ]);
            }

            // Aturan bisnis 3: Jumlah pinjam tidak boleh melebihi sisa stok tersedia
            $activeBorrowedQty = (int) Borrowing::where('equipment_id', $equipment->id)
                ->where('status', 'borrowed')
                ->sum('quantity');

            $availableStock = max(0, $equipment->quantity - $activeBorrowedQty);

            if ($validated['quantity'] > $availableStock) {
                Log::warning('Peminjaman ditolak karena sisa stok tidak mencukupi', [
                    'action' => 'borrowing_create',
                    'component' => 'borrowing',
                    'actor' => ['type' => 'user', 'id' => $actorId],
                    'equipment_id' => $equipment->id,
                    'reason' => 'Jumlah permintaan melebihi sisa stok tersedia',
                ]);

                throw ValidationException::withMessages([
                    'quantity' => ["Jumlah pinjam melebihi sisa stok tersedia ({$availableStock} unit)."],
                ]);
            }

            return Borrowing::create([
                'equipment_id' => $equipment->id,
                'user_id' => $actorId,
                'borrower_name' => $validated['borrower_name'],
                'borrower_identifier' => $validated['borrower_identifier'],
                'quantity' => $validated['quantity'],
                'status' => 'borrowed',
                'borrowed_at' => now(),
                'returned_at' => null,
                'notes' => $validated['notes'] ?? null,
            ]);
        });

        Log::info('Transaksi peminjaman alat berhasil dicatat', [
            'action' => 'borrowing_create',
            'component' => 'borrowing',
            'actor' => ['type' => 'user', 'id' => $actorId],
            'borrowing_id' => $borrowing->id,
            'equipment_id' => $borrowing->equipment_id,
            'reason' => 'Peminjaman memenuhi seluruh aturan bisnis dan stok tersedia',
        ]);

        return response()->json([
            'message' => 'Peminjaman alat berhasil dicatat.',
            'data' => $borrowing->load('equipment'),
        ], 201);
    }

    /**
     * Tandai transaksi peminjaman telah dikembalikan.
     */
    public function returnEquipment(Request $request, int $id): JsonResponse
    {
        $actorId = $request->user()?->id;
        $borrowing = Borrowing::findOrFail($id);

        if ($borrowing->status === 'returned') {
            Log::warning('Pengembalian alat ditolak karena sudah dikembalikan sebelumnya', [
                'action' => 'borrowing_return',
                'component' => 'borrowing',
                'actor' => ['type' => 'user', 'id' => $actorId],
                'borrowing_id' => $borrowing->id,
                'reason' => 'Status peminjaman sudah bernilai returned',
            ]);

            throw ValidationException::withMessages([
                'status' => ['Transaksi peminjaman ini sudah dikembalikan sebelumnya.'],
            ]);
        }

        $borrowing->update([
            'status' => 'returned',
            'returned_at' => now(),
        ]);

        Log::info('Alat laboratorium berhasil dikembalikan', [
            'action' => 'borrowing_return',
            'component' => 'borrowing',
            'actor' => ['type' => 'user', 'id' => $actorId],
            'borrowing_id' => $borrowing->id,
            'equipment_id' => $borrowing->equipment_id,
            'reason' => 'Status peminjaman diperbarui menjadi returned',
        ]);

        return response()->json([
            'message' => 'Alat berhasil dikembalikan.',
            'data' => $borrowing->load('equipment'),
        ], 200);
    }
}
