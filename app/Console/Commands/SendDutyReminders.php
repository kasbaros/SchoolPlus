<?php

namespace App\Console\Commands;

use App\Services\duty\DutyRoster;
use Illuminate\Console\Command;

/** Remind every team whose duty turn starts in the next three days (runs Friday afternoon). */
class SendDutyReminders extends Command
{
  protected $signature = 'duty:remind {--rotation= : Only weekly or weekend duties} {--dry-run : Count who would be reminded without sending anything}';

  protected $description = 'Text and notify teachers whose duty starts in the next three days';

  public function handle(DutyRoster $roster): int
  {
    $n = $roster->sendReminders(now()->startOfDay(), (bool) $this->option('dry-run'), $this->option('rotation') ?: null);
    $this->info(($this->option('dry-run') ? 'Would remind ' : 'Reminded ') . $n . ' ' . ($n === 1 ? 'teacher' : 'teachers') . '.');
    return self::SUCCESS;
  }
}
