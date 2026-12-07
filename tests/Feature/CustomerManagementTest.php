<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cannot_register_customer_with_existing_name(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();
        $existingCustomer = Customer::firstOrFail();
        $level = CustomerLevel::firstOrFail();

        $response = $this->actingAs($kasir)
            ->post(route('customers.store'), [
                'name' => $existingCustomer->name,
                'phone' => '08123456789',
                'address' => 'Jl. Test',
                'customer_level_id' => $level->id,
            ]);

        $response->assertSessionHasErrors('name');
        $this->assertEquals('Nama telah digunakan.', session('errors')->first('name'));
    }

    public function test_can_create_and_delete_customer_without_sales(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();
        $level = CustomerLevel::firstOrFail();

        $createResponse = $this->actingAs($gudang)
            ->post(route('customers.store'), [
                'name' => 'Customer Baru Unik Test',
                'phone' => '081299998888',
                'address' => 'Jl. Mawar No. 1',
                'customer_level_id' => $level->id,
            ]);

        $createResponse->assertRedirect();
        $createResponse->assertSessionHas('success');

        $customer = Customer::where('name', 'Customer Baru Unik Test')->firstOrFail();

        $deleteResponse = $this->actingAs($gudang)
            ->delete(route('customers.destroy', $customer));

        $deleteResponse->assertRedirect();
        $deleteResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }
}
