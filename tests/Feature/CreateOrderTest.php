<?php

namespace Tests\Feature;

use App\Events\LowIngredientEvent;
use Tests\TestCase;
use App\Models\Product;
use App\Models\Ingredient;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Notifications\IngredientLowStockNotification;

class CreateOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(); // uses DatabaseSeeder above
    }

    public function test_it_stores_order_and_updates_stock()
    {
        $burger = Product::where('name','Burger')->firstOrFail();
        $beef = Ingredient::where('name','Beef')->firstOrFail();
        $cheese = Ingredient::where('name','Cheese')->firstOrFail();
        $onion = Ingredient::where('name','Onion')->firstOrFail();

        $payload = [
            'products' => [
                ['id' => $burger->id, 'quantity' => 2],
            ]
        ];

        $res = $this->postJson('/api/order', $payload)
            ->assertCreated()
            ->json();

        $this->assertArrayHasKey('id', $res);

        // Each burger: 150g beef, 30g cheese, 20g onion
        $this->assertEquals(20000 - (2*150), $beef->fresh()->stock_grams);
        $this->assertEquals(5000  - (2*30),  $cheese->fresh()->stock_grams);
        $this->assertEquals(1000  - (2*20),  $onion->fresh()->stock_grams);

        $this->assertDatabaseHas('orders', ['id' => $res['id']]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $res['id'],
            'product_id' => $burger->id,
            'quantity' => 2,
        ]);
    }

    public function test_it_sends_email_once_when_crossing_below_limit()
    {
        Notification::fake();
        Event::fake([LowIngredientEvent::class]);

        $burger = Product::where('name','Burger')->firstOrFail();
        $onion = Ingredient::where('name','Onion')->firstOrFail(); // capacity 1000g, 50% = 500g

        // First order to cross from >=50% to <50%.
        // Onion per burger = 20g. Start 1000g. Need to consume 520g to get to 480g (<50%).
        $qty = intdiv(520, 20); // 26 burgers

        $this->postJson('/api/order', [
            'products' => [['product_id' => $burger->id, 'quantity' => $qty]]
        ])->assertCreated();

        $onion = $onion->fresh();
        $this->assertTrue($onion->stock_grams < 500);
        $this->assertNotNull($onion->low_stock_notified_at);

        // Notification sent exactly once
        Notification::assertSentTimes(IngredientLowStockNotification::class, 1);

        // Further consumption below 50% should NOT send again
        $this->postJson('/api/order', [
            'products' => [['product_id' => $burger->id, 'quantity' => 1]]
        ])->assertCreated();

        Notification::assertSentTimes(IngredientLowStockNotification::class, 1);
    }

    public function test_it_does_not_allow_order_if_insufficient_stock()
    {
        $burger = Product::where('name','Burger')->firstOrFail();
        // Try to order an absurd number that exceeds beef stock
        $response = $this->postJson('/api/order', [
            'products' => [['product_id' => $burger->id, 'quantity' => 100000]]
        ])->assertUnprocessable();

        $response->assertJsonValidationErrors(['stock']);
    }
}
