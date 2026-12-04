<?php

namespace App\Events;

use App\Models\School;
use App\Models\Term;
use Illuminate\Queue\SerializesModels;

class FutureTermSetAsCurrent
{
  use SerializesModels;

  public School $school;
  public Term $term;

  public function __construct(School $school, Term $term)
  {
    $this->school = $school;
    $this->term = $term;
  }
}
