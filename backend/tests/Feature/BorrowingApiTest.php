<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BorrowingApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $user = User::factory()->create([
            'email' => 'admin@ugm.ac.id',
        ]);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_borrowings_endpoints_require_authentication(): void
    {
        $this->getJson('/api/borrowings')->assertStatus(401);

        $this->postJson('/api/borrowings', [
            'equipment_id' => 1,
            'borrower_name' => 'Budi',
            'borrower_identifier' => '24/54454/SV/25445',
            'quantity' => 1,
        ])->assertStatus(401);

        $this->postJson('/api/borrowings/1/return')->assertStatus(401);
    }

    public function test_authenticated_admin_can_create_and_list_valid_borrowing(): void
    {
        $this->actingAsAdmin();

        $equipment = Equipment::create([
            'name' => 'Oscilloscope Digital',
            'category' => 'Elektronika',
            'serial_number' => 'OSC-001',
            'condition' => 'baik',
            'quantity' => 5,
        ]);

        $response = $this->postJson('/api/borrowings', [
            'equipment_id' => $equipment->id,
            'borrower_name' => 'Siti Aminah',
            'borrower_identifier' => '24/54454/SV/25445',
            'quantity' => 2,
            'notes' => 'Praktikum Elektronika Dasar',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.equipment_id', $equipment->id)
            ->assertJsonPath('data.borrower_identifier', '24/54454/SV/25445')
            ->assertJsonPath('data.quantity', 2)
            ->assertJsonPath('data.status', 'borrowed')
            ->assertJsonPath('data.returned_at', null);

        $this->getJson('/api/borrowings')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.equipment.name', 'Oscilloscope Digital');
    }

    public function test_fourth_active_borrowing_for_same_borrower_is_rejected_with_422(): void
    {
        $this->actingAsAdmin();

        $equipment = Equipment::create([
            'name' => 'Multimeter Fluke',
            'category' => 'Pengukuran',
            'serial_number' => 'MLT-100',
            'condition' => 'baik',
            'quantity' => 10,
        ]);

        $borrowerId = '24/54454/SV/25445';

        // 3 peminjaman aktif pertama harus berhasil (201)
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/borrowings', [
                'equipment_id' => $equipment->id,
                'borrower_name' => 'Budi Santoso',
                'borrower_identifier' => $borrowerId,
                'quantity' => 1,
            ])->assertStatus(201);
        }

        // Permintaan ke-4 oleh peminjam yang sama wajib ditolak 422
        $fourthResponse = $this->postJson('/api/borrowings', [
            'equipment_id' => $equipment->id,
            'borrower_name' => 'Budi Santoso',
            'borrower_identifier' => $borrowerId,
            'quantity' => 1,
        ]);

        $fourthResponse->assertStatus(422)
            ->assertJsonValidationErrors(['borrower_identifier']);
    }

    public function test_borrowing_rusak_berat_equipment_is_rejected_with_422(): void
    {
        $this->actingAsAdmin();

        $brokenEquipment = Equipment::create([
            'name' => 'Power Supply Rusak',
            'category' => 'Elektronika',
            'serial_number' => 'PSU-999',
            'condition' => 'rusak_berat',
            'quantity' => 3,
        ]);

        $response = $this->postJson('/api/borrowings', [
            'equipment_id' => $brokenEquipment->id,
            'borrower_name' => 'Andi Wijaya',
            'borrower_identifier' => '24/11111/SV/11111',
            'quantity' => 1,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['equipment_id']);
    }

    public function test_borrowing_exceeding_available_stock_is_rejected_with_422(): void
    {
        $this->actingAsAdmin();

        $equipment = Equipment::create([
            'name' => 'Mikroskop Binokuler',
            'category' => 'Optik',
            'serial_number' => 'MKR-007',
            'condition' => 'baik',
            'quantity' => 3,
        ]);

        // Pinjam 2 unit (sisa 1)
        $this->postJson('/api/borrowings', [
            'equipment_id' => $equipment->id,
            'borrower_name' => 'Peminjam Satu',
            'borrower_identifier' => 'NIM-001',
            'quantity' => 2,
        ])->assertStatus(201);

        // Pinjam 2 unit lagi padahal sisa 1 -> wajib ditolak 422
        $this->postJson('/api/borrowings', [
            'equipment_id' => $equipment->id,
            'borrower_name' => 'Peminjam Dua',
            'borrower_identifier' => 'NIM-002',
            'quantity' => 2,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);
    }

    public function test_returning_equipment_frees_quota_and_rejects_double_return(): void
    {
        $this->actingAsAdmin();

        $equipment = Equipment::create([
            'name' => 'Signal Generator',
            'category' => 'Elektronika',
            'serial_number' => 'SIG-002',
            'condition' => 'rusak_ringan',
            'quantity' => 5,
        ]);

        $borrowerId = '24/54454/SV/25445';
        $firstBorrowingId = null;

        for ($i = 1; $i <= 3; $i++) {
            $res = $this->postJson('/api/borrowings', [
                'equipment_id' => $equipment->id,
                'borrower_name' => 'Budi Santoso',
                'borrower_identifier' => $borrowerId,
                'quantity' => 1,
            ])->assertStatus(201);

            if ($i === 1) {
                $firstBorrowingId = $res->json('data.id');
            }
        }

        // Kembalikan peminjaman pertama
        $returnRes = $this->postJson("/api/borrowings/{$firstBorrowingId}/return");
        $returnRes->assertStatus(200)
            ->assertJsonPath('data.status', 'returned');
        $this->assertNotNull($returnRes->json('data.returned_at'));

        // Pengembalian ulang pada transaksi yang sama ditolak 422
        $this->postJson("/api/borrowings/{$firstBorrowingId}/return")
            ->assertStatus(422);

        // Sekarang peminjam hanya punya 2 aktif -> peminjaman baru harus berhasil 201
        $this->postJson('/api/borrowings', [
            'equipment_id' => $equipment->id,
            'borrower_name' => 'Budi Santoso',
            'borrower_identifier' => $borrowerId,
            'quantity' => 1,
        ])->assertStatus(201);
    }
}
