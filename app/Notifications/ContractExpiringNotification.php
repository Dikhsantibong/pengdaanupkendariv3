<?php

namespace App\Notifications;

use App\Models\Procurement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Alerts a Manager UL or Pemantau UL (TL/Admin UL) that an active contract
 * within their monitored unit scope is nearing or past its end date.
 */
class ContractExpiringNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Procurement $procurement,
        public string $endDate,
        public int $daysRemaining,
        public string $milestone,
        public string $title,
        public string $message,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'procurement_id' => $this->procurement->id,
            'procurement_number' => $this->procurement->number,
            'end_date' => $this->endDate,
            'days_remaining' => $this->daysRemaining,
            'milestone' => $this->milestone,
            'url' => route('ul-monitoring.index', ['search' => $this->procurement->number]),
        ];
    }
}
