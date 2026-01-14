<?php

namespace App\Events;

use App\Models\Ticket;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TicketCalled implements ShouldBroadcast
{
    public function __construct(public Ticket $ticket) {}

    public function broadcastOn()
    {
        return [
            new Channel('tickets'), // écran public
            new Channel('agent.' . $this->ticket->agent_id), // agent ciblé
        ];
    }

    public function broadcastAs()
    {
        return 'TicketCalled';
    }

    public function broadcastWith()
    {
        return [
            'id'    => $this->ticket->id,
            'code'  => $this->ticket->code,
            'agent' => $this->ticket->agent_id,
        ];
    }
}
