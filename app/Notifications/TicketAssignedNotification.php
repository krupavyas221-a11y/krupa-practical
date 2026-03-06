<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAssignedNotification extends Notification
{
    public function __construct(
        public readonly Ticket $ticket,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Ticket Assigned: #' . $this->ticket->id)
            ->greeting('Hello ' . $notifiable->name . ',')
            ->line('A new support ticket has been assigned to you.')
            ->line('**Ticket #' . $this->ticket->id . ':** ' . $this->ticket->title)
            ->line('**Status:** ' . $this->ticket->status)
            ->action('View Ticket', url('/api/tickets/' . $this->ticket->id));
    }
}
