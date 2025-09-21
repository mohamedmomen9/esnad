<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class IngredientOutOfStockException extends Exception
{
    public function __construct(
        string $message = 'One or more of the needed ingredient is insufficient',
        public int $status = 422,
        public ?array $errors = null
    ) {
        parent::__construct($message, $this->status);
    }
    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): Response
    {
        return response()->error($this->getMessage(), $this->status, $this->errors);
    }
}
