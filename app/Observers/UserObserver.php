<?php

namespace App\Observers;

use App\Models\User;

class UserObserver
{
  public function created(User $user)
  {
    $this->syncRole($user);
  }

  private function syncRole(User $user)
  {
    if ($user->role) {
      $user->syncRoles([$user->role]);
    }
  }

  public function updated(User $user)
  {
    if ($user->isDirty('role')) {
      $this->syncRole($user);
    }
  }
}
