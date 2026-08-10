<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;

class OwnerPerformanceProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_access_performance_product_dashboard()
    {
        // Create an Owner user
        $owner = User::factory()->create([
            'role' => 'owner'
        ]);

        // Access the performance-product route
        $response = $this->actingAs($owner)->get('/owner/performance-product');
        $response->assertStatus(200);

        // Test Livewire component renders successfully
        Livewire::actingAs($owner)
            ->test('owner.performance-product-dashboard')
            ->assertStatus(200);
    }
}
