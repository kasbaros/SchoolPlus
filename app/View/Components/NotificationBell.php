<?php

namespace App\View\Components;

use Illuminate\View\Component;

class NotificationBell extends Component
{
  public $unreadCount;

  public function __construct()
  {
    $this->unreadCount = auth()->user()->unreadNotifications()->count();
  }

  public function render()
  {
    return view('components.notification-bell');
  }
}
