<?php

namespace App\Services\audit;

use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Turns an activity row into something a person can read:
 * "Jane added student John Doe", with an old → new list of what changed.
 */
class AuditEntryPresenter
{
    /** Areas (log names) shown on the page: label + boxicon. */
    public const AREAS = [
        'payments' => ['Payments', 'bx-receipt'],
        'fees' => ['Fees', 'bx-money'],
        'fee-adjustments' => ['Fee adjustments', 'bx-slider-alt'],
        'fee-structures' => ['Fee structures', 'bx-layer'],
        'students' => ['Students', 'bx-child'],
        'classes' => ['Classes', 'bxs-school'],
        'terms' => ['Terms', 'bx-calendar'],
        'access' => ['Roles & access', 'bx-shield-quarter'],
        'auth' => ['Sign-ins', 'bx-log-in'],
        'accounting' => ['Accounting', 'bx-book-bookmark'],
        'attendance' => ['Attendance', 'bx-calendar-check'],
        'records' => ['Records', 'bx-folder'],
        'report' => ['Reports', 'bx-file'],
        'default' => ['Users', 'bx-user'],
    ];

    public const EVENTS = [
        'created' => 'Added',
        'updated' => 'Changed',
        'deleted' => 'Removed',
        'signed-in' => 'Signed in',
        'signed-out' => 'Signed out',
        'sign-in-failed' => 'Failed sign-in',
        'password-reset' => 'Password reset',
        '2fa-passed' => 'Two-step passed',
        '2fa-failed' => 'Two-step failed',
        'role-granted' => 'Role granted',
        'role-removed' => 'Role removed',
        'permission-granted' => 'Permission granted',
        'permission-removed' => 'Permission removed',
        'bulk-applied' => 'Bulk adjustment',
        'applied' => 'Adjustment applied',
        'deactivated' => 'Deactivated',
        'reactivated' => 'Reactivated',
        'posted' => 'Posted',
        'marked' => 'Marked',
    ];

    public const ALERT_EVENTS = ['sign-in-failed', '2fa-failed', 'deleted', 'role-removed', 'permission-removed', 'deactivated'];

    private const VERBS = ['created' => 'added', 'updated' => 'changed', 'deleted' => 'removed'];

    private const HIDDEN = ['password', 'remember_token', 'backup_codes', 'settings', 'two_factor_secret', 'two_factor_recovery_codes', 'secret', 'updated_at', 'created_at'];

    private const INTERNAL = ['ip', 'agent', 'legacy_source', 'names', 'target', 'attributes', 'old'];

    private const NOUNS = [
        'Student' => 'student',
        'Classes' => 'class',
        'Term' => 'term',
        'FeesStructure' => 'fee structure',
        'Fees' => 'fee record',
        'FeesAdjustment' => 'fee adjustment',
        'StudentStatement' => 'ledger entry',
        'User' => 'user',
        'Role' => 'role',
        'Permission' => 'permission',
        'Report' => 'report',
        'JournalEntry' => 'journal entry',
        'Account' => 'account',
        'TwoFactorAuthentication' => 'two-step verification settings',
    ];

    public static function area(?string $log): array
    {
        return self::AREAS[$log ?: 'default'] ?? [Str::headline((string) $log), 'bx-history'];
    }

    public static function present(Activity $a): array
    {
        $props = $a->properties?->toArray() ?? [];
        [$areaLabel, $areaIcon] = self::area($a->log_name);
        $event = (string) $a->event;

        $actor = $a->causer?->name
            ?? ($event === 'sign-in-failed' ? ($props['identifier'] ?? 'Someone') : null)
            ?? 'System';

        return [
            'id' => $a->id,
            'actor' => $actor,
            'initials' => self::initials($actor),
            'tone_ava' => crc32($actor) % 5,
            'sentence' => self::sentence($a, $props),
            'area' => $areaLabel,
            'icon' => $areaIcon,
            'event' => $event,
            'event_label' => self::EVENTS[$event] ?? Str::headline($event),
            'tone' => self::tone($event),
            'changes' => self::changes($event, $props),
            'ip' => $props['ip'] ?? null,
            'device' => self::device($props['agent'] ?? null),
            'imported' => isset($props['legacy_source']),
            'at' => $a->created_at,
            'batch' => $a->batch_uuid,
        ];
    }

    private static function sentence(Activity $a, array $props): string
    {
        $event = (string) $a->event;
        $desc = trim((string) $a->description);
        $subject = self::subjectLabel($a, $props);
        $names = implode(', ', (array) ($props['names'] ?? []));

        switch ($event) {
            case 'role-granted': return "granted role {$names} to {$subject}";
            case 'role-removed': return "removed role {$names} from {$subject}";
            case 'permission-granted': return "granted permission {$names} to {$subject}";
            case 'permission-removed': return "removed permission {$names} from {$subject}";
            case 'applied': return "applied a fee adjustment to {$subject}";
            case 'signed-in': return 'signed in';
            case 'signed-out': return 'signed out';
            case 'sign-in-failed': return 'failed to sign in';
        }

        $generic = $desc === '' || $desc === $event
            || preg_match('/^(a|an)\s+\S+\s+model has been/i', $desc)
            || preg_match('/^(created|updated|deleted)$/i', $desc);

        if ($generic && isset(self::VERBS[$event])) {
            $noun = self::noun($a->subject_type);
            $two = $noun === 'two-step verification settings';

            return trim(self::VERBS[$event].' '.($two ? "the {$noun} of {$subject}" : "{$noun} {$subject}"));
        }

        return $desc !== '' ? Str::lcfirst($desc) : Str::headline($event);
    }

    private static function noun(?string $type): string
    {
        return self::NOUNS[class_basename((string) $type)] ?? Str::lower(Str::headline(class_basename((string) $type ?: 'record')));
    }

    private static function subjectLabel(Activity $a, array $props): string
    {
        $s = $a->subject;
        $attr = $props['attributes'] ?? [];
        $old = $props['old'] ?? [];

        if ($s) {
            $label = match (class_basename($s)) {
                'Student' => trim(($s->first_name ?? '').' '.($s->surname ?? '')) ?: ($s->student_code ?? null),
                'Classes', 'User', 'Role', 'Permission' => $s->name ?? null,
                'Term' => trim(($s->type ?? '').' '.($s->academic_year ?? '')),
                'FeesStructure' => trim(($s->class_level ?? '').' · '.($s->year ?? ''), ' ·'),
                'Fees', 'StudentStatement' => self::studentName($s->student ?? null),
                'FeesAdjustment' => $s->fee_name ?? null,
                'Report' => Str::headline((string) ($s->type ?? '')),
                'JournalEntry' => $s->entry_no ?? null,
                'Account' => trim(($s->code ?? '').' '.($s->name ?? '')),
                'TwoFactorAuthentication' => $s->user->name ?? null,
                default => $s->name ?? null,
            };
            if ($label) {
                return $label;
            }
        }

        return $attr['name'] ?? $old['name'] ?? $props['name'] ?? ($a->subject_id ? "#{$a->subject_id}" : '');
    }

    private static function studentName($st): ?string
    {
        return $st ? (trim(($st->first_name ?? '').' '.($st->surname ?? '')) ?: ($st->student_code ?? null)) : null;
    }

    private static function changes(string $event, array $props): array
    {
        $attr = (array) ($props['attributes'] ?? []);
        $old = (array) ($props['old'] ?? []);
        $rows = [];

        if ($event === 'updated') {
            foreach ($attr as $k => $v) {
                if (! array_key_exists($k, $old) || $old[$k] != $v) {
                    $rows[] = [$k, $old[$k] ?? null, $v];
                }
            }
        } elseif ($event === 'created' && $attr) {
            foreach ($attr as $k => $v) {
                $rows[] = [$k, null, $v];
            }
        } elseif ($event === 'deleted' && ($old ?: $attr)) {
            foreach ($old ?: $attr as $k => $v) {
                $rows[] = [$k, $v, null];
            }
        } else {
            foreach ($props as $k => $v) {
                if (! in_array($k, self::INTERNAL, true)) {
                    $rows[] = [$k, null, $v];
                }
            }
        }

        $out = [];
        foreach ($rows as [$k, $from, $to]) {
            if (in_array($k, self::HIDDEN, true) || str_contains($k, 'password') || str_contains($k, 'token')) {
                continue;
            }
            $out[] = ['field' => self::field($k), 'old' => self::value($k, $from), 'new' => self::value($k, $to), 'was' => $from !== null];
        }

        return $out;
    }

    private static function field(string $k): string
    {
        return Str::ucfirst(str_replace(['_id', '_'], ['', ' '], Str::snake($k)));
    }

    private static function value(string $k, $v): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        if (is_bool($v)) {
            return $v ? 'Yes' : 'No';
        }
        if (is_array($v)) {
            if (array_is_list($v)) {
                return implode(', ', array_map(fn ($x) => is_scalar($x) ? (string) $x : json_encode($x), $v));
            }

            return implode(', ', array_map(fn ($kk, $x) => $kk.': '.(is_scalar($x) ? $x : json_encode($x)), array_keys($v), $v));
        }
        if (is_numeric($v) && preg_match('/amount|total|balance|fee|paid|debit|credit|price/i', $k)) {
            return number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
        }
        if (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $v)) {
            try {
                return \Carbon\Carbon::parse($v)->format('j M Y, H:i');
            } catch (\Throwable) {
            }
        }

        return Str::limit((string) $v, 140);
    }

    private static function tone(string $event): string
    {
        return match (true) {
            in_array($event, ['sign-in-failed', '2fa-failed', 'deleted'], true) => 'bad',
            in_array($event, ['role-removed', 'permission-removed', 'deactivated'], true) => 'warn',
            in_array($event, ['created', 'signed-in', 'reactivated', '2fa-passed'], true) => 'ok',
            default => 'info',
        };
    }

    private static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/[^\pL\s]/u', ' ', $name))) ?: [];
        $i = mb_substr($parts[0] ?? '?', 0, 1).mb_substr($parts[1] ?? '', 0, 1);

        return mb_strtoupper($i ?: '?');
    }

    private static function device(?string $ua): ?string
    {
        if (! $ua) {
            return null;
        }
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => null,
        };
        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };

        return ($browser || $os) ? trim(($browser ?? 'Browser').($os ? " on {$os}" : '')) : Str::limit($ua, 40);
    }
}
