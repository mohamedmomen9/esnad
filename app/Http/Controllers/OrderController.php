<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Actions\PlaceOrderAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Request;
use App\Http\Requests\CreateOrderRequest;

class OrderController extends Controller
{
    public function get()
    {
        return Product::all();
    }

    /**
     * Show the form for creating a new resource.
     */
    public function store(CreateOrderRequest $request, PlaceOrderAction $placeOrder): JsonResponse
    {
        $validated = $request->validated();

        $order = $placeOrder->execute($validated);

        return response()->json($order, 201);
    }
}
