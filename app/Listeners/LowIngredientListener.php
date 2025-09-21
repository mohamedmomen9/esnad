<?php

namespace App\Listeners;

use App\Events\LowIngredientEvent;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Notifications\IngredientLowStockNotification;

class LowIngredientListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(LowIngredientEvent $event): void
    {
        // notify a configured merchant email (or a User model if you have one)
        $email = config('mail.admin_email', env('DEFAULT_ALERT_EMAIL'));
        if (!$email) return;

        \Notification::route('mail', $email)
            ->notify(new IngredientLowStockNotification($event->ingredient));
    }
}
