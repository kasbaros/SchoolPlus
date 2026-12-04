<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class DeactivatedUserScope implements Scope
{
  public function apply(Builder $builder, Model $model)
  {
    $builder->whereNull('deactivated_at');
  }
}
