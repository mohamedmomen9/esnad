<?php

namespace App\Notifications;

use App\Models\Ingredient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IngredientLowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Ingredient $ingredient)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $i = $this->ingredient;
        $pct = round(($i->stock_grams * 100) / max(1, $i->capacity_grams), 1);
        return (new MailMessage)
            ->subject("Low stock: {$i->name}")
            ->line("Ingredient **{$i->name}** fell below {$i->reorder_threshold_pct}% capacity.")
            ->line("Current: {$i->stock_grams}g ({$pct}% of capacity).")
            ->line('Please reorder soon.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
