<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        Product::query()->create([
            'name' => 'Es Kopi Susu',
            'category' => 'Kopi',
            'price' => 18000,
            'description' => 'Espresso, susu segar, gula aren',
            'image' => 'photo-1461023058943-07fcbe16d735',
            'stock' => 20,
        ]);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('CafePOS')
            ->assertSee('Menu favorit')
            ->assertSee('Es Kopi Susu')
            ->assertSee('Lanjut ke pembayaran');
    }
}
