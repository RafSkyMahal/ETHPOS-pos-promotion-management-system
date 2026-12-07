<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SalesReportVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_kasir_sees_sales_report_only_without_gross_profit(): void
    {
        $kasir = User::where('username', 'kasir')->firstOrFail();

        $response = $this->actingAs($kasir)->get(route('reports.sales'));

        $response->assertStatus(200);
        $response->assertSee('Laporan Penjualan');
        $response->assertSee('Penjualan Kotor');
        $response->assertSee('Penjualan Bersih (Net Sales)');

        $response->assertDontSee('Laba Kotor Sederhana');
        $response->assertDontSee('Laba Kotor (Gross Profit)');
        $response->assertDontSee('Total HPP (Termasuk HPP Bonus)');
        $response->assertDontSee('HPP (+Bonus)');
    }

    public function test_kepala_gudang_sees_sales_report_with_gross_profit(): void
    {
        $gudang = User::where('username', 'kepalagudang')->firstOrFail();

        $response = $this->actingAs($gudang)->get(route('reports.sales'));

        $response->assertStatus(200);
        $response->assertSee('Laporan Penjualan &amp; Laba Kotor Sederhana', false);
        $response->assertSee('Laba Kotor (Gross Profit)');
        $response->assertSee('Total HPP (Termasuk HPP Bonus)');
        $response->assertSee('HPP (+Bonus)');
    }
}
