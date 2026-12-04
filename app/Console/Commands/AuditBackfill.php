<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Turns existing history into audit-trail entries without deleting anything.
 *
 *  1. Gives school-less activity rows the school of their causer (or, when
 *     nobody caused it, of the user the entry is about).
 *  2. Imports legacy trails (deactivations, journal entries, accounts, roles,
 *     attendance marking) as activity rows, keeping their original times.
 *
 * Safe to run more than once: imported rows carry properties.legacy_source
 * ("table:id") and are skipped when already present.
 */
class AuditBackfill extends Command
{
    protected $signature = 'audit:backfill {--dry-run : Show what would change without writing}';

    protected $description = 'Backfill school on activity rows and import legacy trails into the audit trail';

    private const USER = 'App\\Models\\User';

    private array $userSchools = [];

    private array $userNames = [];

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $this->userSchools = DB::table('users')->pluck('school_id', 'id')->all();
        $this->userNames = DB::table('users')->pluck('name', 'id')->all();

        $this->info($dry ? 'Dry run: nothing will be written.' : 'Writing changes.');

        $this->backfillSchools($dry);

        $existing = DB::table('activity_log')
            ->whereNotNull(DB::raw("JSON_EXTRACT(properties, '$.legacy_source')"))
            ->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(properties, '$.legacy_source')) as src")
            ->pluck('src')
            ->flip()->all();

        $rows = array_merge(
            $this->fromDeactivations(),
            $this->fromJournal(),
            $this->fromAccounts(),
            $this->fromRoles(),
            $this->fromAttendance(),
        );

        $new = array_values(array_filter($rows, fn ($r) => ! isset($existing[$r['_source']])));
        $bySource = collect($new)->groupBy(fn ($r) => Str::before($r['_source'], ':'))->map->count();

        $this->table(['Legacy source', 'New entries'], $bySource->map(fn ($n, $k) => [$k, $n])->values()->all() ?: [['—', 0]]);
        $this->line(sprintf('%d already imported, %d new.', count($rows) - count($new), count($new)));

        if (! $dry && $new) {
            foreach (array_chunk($new, 200) as $chunk) {
                DB::table('activity_log')->insert(array_map(function ($r) {
                    unset($r['_source']);

                    return $r;
                }, $chunk));
            }
            $this->info('Imported '.count($new).' entries.');
        }

        return self::SUCCESS;
    }

    private function backfillSchools(bool $dry): void
    {
        $byCauser = DB::table('activity_log as a')
            ->join('users as u', function ($j) {
                $j->on('u.id', '=', 'a.causer_id')->where('a.causer_type', self::USER);
            })
            ->whereNull('a.school_id')->whereNotNull('u.school_id');

        $bySubject = DB::table('activity_log as a')
            ->join('users as u', function ($j) {
                $j->on('u.id', '=', 'a.subject_id')->where('a.subject_type', self::USER);
            })
            ->whereNull('a.school_id')->whereNull('a.causer_id')->whereNotNull('u.school_id');

        $this->line(sprintf(
            'School backfill: %d rows from their causer, %d from the user they describe.',
            (clone $byCauser)->count(), (clone $bySubject)->count()
        ));

        if ($dry) {
            return;
        }

        $byCauser->update(['a.school_id' => DB::raw('u.school_id')]);
        $bySubject->update(['a.school_id' => DB::raw('u.school_id')]);
    }

    private function row(string $source, string $log, string $event, string $description, ?string $subjectType, $subjectId, $causerId, $schoolId, array $props, $at): array
    {
        $schoolId = $schoolId ?: ($causerId ? ($this->userSchools[$causerId] ?? null) : null);

        return [
            '_source' => $source,
            'school_id' => $schoolId,
            'log_name' => $log,
            'description' => $description,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'event' => $event,
            'causer_type' => $causerId ? self::USER : null,
            'causer_id' => $causerId ?: null,
            'properties' => json_encode($props + ['legacy_source' => $source]),
            'batch_uuid' => null,
            'created_at' => $at,
            'updated_at' => $at,
        ];
    }

    private function fromDeactivations(): array
    {
        return DB::table('deactivation_logs')->get()->map(function ($d) {
            $verb = $d->action === 'reactivate' ? 'reactivated' : 'deactivated';
            $type = $d->entity_type === 'student' ? 'App\\Models\\Student' : null;

            return $this->row(
                "deactivation_logs:{$d->id}", $d->entity_type === 'student' ? 'students' : 'records', $verb,
                "{$verb} {$d->entity_type} {$d->entity_name}",
                $type, $d->entity_id, $d->performed_by, $d->school_id,
                array_filter(['name' => $d->entity_name, 'reason' => $d->reason]),
                $d->performed_at ?? $d->created_at
            );
        })->all();
    }

    private function fromJournal(): array
    {
        $out = [];
        foreach (DB::table('journal_entries')->get() as $j) {
            $props = ['entry_no' => $j->entry_no, 'memo' => $j->memo, 'total' => (float) $j->total, 'source' => $j->source_type];
            $out[] = $this->row("journal_entries:{$j->id}", 'accounting', 'created', "created journal entry {$j->entry_no}",
                'App\\Models\\JournalEntry', $j->id, $j->created_by, $j->school_id, $props, $j->created_at);
            if ($j->posted_at) {
                $out[] = $this->row("journal_entries:{$j->id}:posted", 'accounting', 'posted', "posted journal entry {$j->entry_no}",
                    'App\\Models\\JournalEntry', $j->id, $j->posted_by ?: $j->created_by, $j->school_id, $props, $j->posted_at);
            }
        }

        return $out;
    }

    private function fromAccounts(): array
    {
        return DB::table('accounts')->whereNotNull('created_by')->get()->map(fn ($a) => $this->row(
            "accounts:{$a->id}", 'accounting', 'created', "created account {$a->code} {$a->name}",
            'App\\Models\\Account', $a->id, $a->created_by, $a->school_id,
            ['code' => $a->code, 'name' => $a->name, 'type' => $a->type], $a->created_at
        ))->all();
    }

    private function fromRoles(): array
    {
        return DB::table('roles')->whereNotNull('created_by')->get()->map(fn ($r) => $this->row(
            "roles:{$r->id}", 'access', 'created', "created role {$r->name}",
            'Spatie\\Permission\\Models\\Role', $r->id, $r->created_by, $r->school_id,
            ['name' => $r->name], $r->created_at
        ))->all();
    }

    /** One entry per register: who marked which class on which day. */
    private function fromAttendance(): array
    {
        $groups = DB::table('attendance')
            ->whereNotNull('marked_by')->whereNull('deleted_at')
            ->selectRaw('marked_by, class_id, school_id, date, status, COUNT(*) n, MIN(created_at) first_at')
            ->groupBy('marked_by', 'class_id', 'school_id', 'date', 'status')
            ->get()
            ->groupBy(fn ($g) => "{$g->marked_by}-{$g->class_id}-{$g->date}");

        $classes = DB::table('classes')->pluck('name', 'id')->all();

        return $groups->map(function ($set) use ($classes) {
            $g = $set->first();
            $class = $classes[$g->class_id] ?? "class #{$g->class_id}";
            $date = substr((string) $g->date, 0, 10);

            return $this->row(
                "attendance:{$g->marked_by}:{$g->class_id}:{$date}", 'attendance', 'marked',
                "marked attendance for {$class}",
                'App\\Models\\Classes', $g->class_id, $g->marked_by, $g->school_id,
                ['class' => $class, 'date' => $date, 'students' => (int) $set->sum('n'),
                    'statuses' => $set->pluck('n', 'status')->map(fn ($n) => (int) $n)->all()],
                $set->min('first_at')
            );
        })->values()->all();
    }
}
