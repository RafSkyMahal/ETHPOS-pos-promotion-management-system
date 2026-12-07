<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CashierManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kepala_gudang_can_view_and_create_new_cashier(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();

        $this->actingAs($gudang)
            ->get(route('cashiers.index'))
            ->assertStatus(200)
            ->assertSee('Tambah Kasir Baru');

        $response = $this->actingAs($gudang)
            ->post(route('cashiers.store'), [
                'name' => 'Kasir Baru Test',
                'username' => 'kasir_test_baru',
                'email' => 'kasir.baru@ethpos.local',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Kasir Baru Test',
            'username' => 'kasir_test_baru',
            'email' => 'kasir.baru@ethpos.local',
            'role' => 'kasir',
        ]);

        // Pastikan kasir baru bisa mengakses halaman POS
        $newCashier = User::where('username', 'kasir_test_baru')->firstOrFail();
        $this->actingAs($newCashier)
            ->get('/pos')
            ->assertStatus(200);
    }

    public function test_kepala_gudang_can_update_and_delete_cashier(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();

        $cashier = User::create([
            'name' => 'Kasir Sementara',
            'username' => 'kasir_temp',
            'email' => 'kasir.temp@ethpos.local',
            'role' => 'kasir',
            'password' => Hash::make('secret123'),
        ]);

        // Edit tanpa ubah password
        $updateResponse = $this->actingAs($gudang)
            ->put(route('cashiers.update', $cashier), [
                'name' => 'Kasir Updated',
                'username' => 'kasir_updated',
                'email' => 'kasir.updated@ethpos.local',
                'password' => '',
                'password_confirmation' => '',
            ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'id' => $cashier->id,
            'name' => 'Kasir Updated',
            'username' => 'kasir_updated',
            'email' => 'kasir.updated@ethpos.local',
        ]);
        $this->assertTrue(Hash::check('secret123', $cashier->fresh()->password));

        // Edit dengan password baru
        $this->actingAs($gudang)
            ->put(route('cashiers.update', $cashier), [
                'name' => 'Kasir Updated',
                'username' => 'kasir_updated',
                'email' => 'kasir.updated@ethpos.local',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('newpass123', $cashier->fresh()->password));

        // Hapus kasir yang belum punya transaksi
        $deleteResponse = $this->actingAs($gudang)
            ->delete(route('cashiers.destroy', $cashier));

        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $cashier->id]);
    }

    public function test_kepala_gudang_cannot_edit_or_delete_non_cashier_user(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();

        $this->actingAs($gudang)
            ->put(route('cashiers.update', $gudang), [
                'name' => 'Hacked',
                'username' => 'kepalagudang',
                'email' => $gudang->email,
            ])
            ->assertStatus(404);

        $this->actingAs($gudang)
            ->delete(route('cashiers.destroy', $gudang))
            ->assertStatus(404);
    }

    public function test_kasir_cannot_access_cashier_management(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();

        $this->actingAs($kasir)
            ->get(route('cashiers.index'))
            ->assertStatus(403);

        $this->actingAs($kasir)
            ->post(route('cashiers.store'), [
                'name' => 'Unauthorized',
                'username' => 'unauth_kasir',
                'email' => 'unauth@ethpos.local',
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertStatus(403);

        $this->actingAs($kasir)
            ->put(route('cashiers.update', $kasir), [
                'name' => 'Unauthorized Edit',
                'username' => $kasir->username,
                'email' => $kasir->email,
            ])
            ->assertStatus(403);

        $this->actingAs($kasir)
            ->delete(route('cashiers.destroy', $kasir))
            ->assertStatus(403);
    }

    public function test_cashier_creation_validates_unique_username_and_password_confirmation(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();

        $response = $this->actingAs($gudang)
            ->post(route('cashiers.store'), [
                'name' => 'Duplicate Kasir',
                'username' => 'kasir',
                'email' => 'dup@ethpos.local',
                'password' => 'secret123',
                'password_confirmation' => 'tidak_sama',
            ]);

        $response->assertSessionHasErrors(['username', 'password']);
    }
}
