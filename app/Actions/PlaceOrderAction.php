<?php
namespace App\Actions;

use App\Events\LowIngredientEvent;
use App\Exceptions\IngredientOutOfStockException;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\DatabaseManager as DB;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class PlaceOrderAction
{
    public function __construct(private DB $db) {}

    /**
     * @param array{products: array<array{product_id:int,quantity:int}>} $payload
     */
    public function execute(array $payload): Order
    {
        // collect product IDs and quantities
        $lines = collect($payload['products'] ?? [])
            ->map(fn($l) => ['product_id' => (int)$l['product_id'], 'quantity' => (int)$l['quantity']])
            ->filter(fn($l) => $l['quantity'] > 0);

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['products' => 'At least one product with quantity > 0 is required.']);
        }

        // Load products with ingredient recipes
        $products = Product::with(['ingredients' => fn($q) => $q->withPivot('grams_per_unit')])
            ->findMany($lines->pluck('product_id'));

        // Compute total ingredient requirements (in grams) across all order lines
        $requiredByIngredient = [];
        foreach ($lines as $line) {
            $product = $products->firstWhere('id', $line['product_id'])??
                throw ValidationException::withMessages(['products' => 'Product ' . $line['product_id'] . ' not found'])->status(422);
            foreach ($product->ingredients as $ing) {
                $requiredByIngredient[$ing->id] = ($requiredByIngredient[$ing->id] ?? 0)
                    + ($ing->pivot->grams_per_unit * $line['quantity']);
            }
        }

        return $this->db->transaction(function () use ($lines, $requiredByIngredient, $products) {
            // Lock the ingredient rows to avoid race conditions
            /** @var \Illuminate\Database\Eloquent\Collection<int,Ingredient> $ingredients */
            $ingredients = Ingredient::whereIn('id', array_keys($requiredByIngredient))
                ->lockForUpdate()
                ->get();

            // Ensure sufficient stock
            foreach ($requiredByIngredient as $ingredientId => $required) {
                $ing = $ingredients->firstWhere('id', $ingredientId);
                if ($ing->stock_grams < $required) {
                    throw new IngredientOutOfStockException(
                        "Insufficient stock for ingredient: {$ing->name}.",422
                    );
                }
            }

            // Create order & products
            $order = Order::create();
            foreach ($lines as $line) {
                $order->products()->create($line);
            }

            $ingredientsCrossed = []; // to check threshold crossing only once

            // Deduct stock
            foreach ($requiredByIngredient as $ingredientId => $required) {
                /** @var Ingredient $ing */
                $ing = $ingredients->firstWhere('id', $ingredientId);

                $wasBelow = $ing->belowThreshold();
                $ing->stock_grams -= $required;
                $ing->save();

                $isBelow = $ing->belowThreshold();

                // Fire event only if we crossed from >= threshold to < threshold AND no prior notification sent
                if (!$wasBelow && $isBelow && is_null($ing->low_stock_notified_at)) {
                    $ingredientsCrossed[] = $ing->id;
                }
            }

            // Mark notified and dispatch events after commit
            if (!empty($ingredientsCrossed)) {
                $toNotify = Ingredient::whereIn('id', $ingredientsCrossed)->get();
                foreach ($toNotify as $ing) {
                    // mark immediately to guarantee single email even if multiple workers race
                    $ing->forceFill(['low_stock_notified_at' => now()])->save();
                    LowIngredientEvent::dispatchAfterCommit($ing);
                }
            }

            return $order;
        });
    }
}
