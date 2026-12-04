<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FeePaymentReceived implements ShouldBroadcast
{
  use Dispatchable, InteractsWithSockets, SerializesModels;



  public $payment;



  public function __construct($payment)
  {
    $this->payment = $payment;
  }



  public function broadcastOn()
  {
    return new Channel('fees.payments.' . ($this->payment['school_id'] ?? 'all'));
  }



  public function broadcastAs()
  {
    return 'payment.received';
  }
}
