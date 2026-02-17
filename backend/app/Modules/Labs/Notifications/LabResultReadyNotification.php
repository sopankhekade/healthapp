<?php

namespace App\Modules\Labs\Notifications;

use App\Modules\Labs\Models\LabBooking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LabResultReadyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly LabBooking $booking
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your lab report is ready')
            ->line('Your lab report for booking ' . $this->booking->booking_number . ' is now ready.')
            ->action('View booking', url('/lab-bookings/' . $this->booking->id));
    }
}
