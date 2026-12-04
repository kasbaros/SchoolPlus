<?php

namespace App\Http\Controllers;

use App\Models\Fees;
use App\Models\StudentStatement;
use App\Models\User;
use App\Services\audit\AuditEntryPresenter as P;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

/**
 * In-app audit trail: who did what, when, for the signed-in user's school.
 * Updates that changed nothing (old values equal new) are hidden, not deleted.
 */
class AuditTrailController extends Controller
{
    private const NO_OP = "NOT (COALESCE(event,'') = 'updated' AND (properties IS NULL
        OR JSON_EXTRACT(properties, '$.attributes') IS NULL
        OR JSON_LENGTH(JSON_EXTRACT(properties, '$.attributes')) = 0
        OR COALESCE(JSON_EXTRACT(properties, '$.attributes') = JSON_EXTRACT(properties, '$.old'), 0) = 1))";

    public function index(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        $base = fn (): Builder => Activity::query()->where('school_id', $schoolId)->whereRaw(self::NO_OP);

        $f = [
            'view' => in_array($request->query('view'), ['changes', 'signins', 'alerts'], true) ? $request->query('view') : 'all',
            'who' => $request->integer('who') ?: null,
            'area' => $request->query('area') ?: null,
            'event' => $request->query('event') ?: null,
            'from' => $this->date($request->query('from')),
            'to' => $this->date($request->query('to')),
            'q' => trim((string) $request->query('q')) ?: null,
        ];

        $query = $this->filter($base(), $f);
        $views = [
            'all' => ['All activity', $this->filter($base(), ['view' => 'all'] + $f)->count()],
            'changes' => ['Changes', $this->filter($base(), ['view' => 'changes'] + $f)->count()],
            'signins' => ['Sign-ins', $this->filter($base(), ['view' => 'signins'] + $f)->count()],
            'alerts' => ['Needs a look', $this->filter($base(), ['view' => 'alerts'] + $f)->count()],
        ];

        $page = $query
            ->with(['causer', 'subject' => fn (MorphTo $m) => $m->morphWith([
                Fees::class => ['student'],
                StudentStatement::class => ['student'],
            ])])
            ->latest()->orderByDesc('id')
            ->paginate(50)->withQueryString();

        $now = Carbon::now();
        $stats = [
            'today' => $base()->where('created_at', '>=', $now->copy()->startOfDay())->count(),
            'week' => $base()->where('created_at', '>=', $now->copy()->subDays(7))->count(),
            'signins' => $base()->where('event', 'signed-in')->where('created_at', '>=', $now->copy()->subDays(7))->count(),
            'failed' => $base()->whereIn('event', ['sign-in-failed', '2fa-failed'])->where('created_at', '>=', $now->copy()->subDays(7))->count(),
        ];

        $causerIds = $base()->where('causer_type', User::class)->distinct()->pluck('causer_id');
        $people = User::withoutGlobalScopes()->whereIn('id', $causerIds)->orderBy('name')->pluck('name', 'id');

        $areas = $base()->selectRaw("COALESCE(log_name, 'default') as log, COUNT(*) as n")->groupBy('log')->pluck('n', 'log')
            ->map(fn ($n, $log) => ['label' => P::area($log)[0], 'n' => $n])->sortBy('label');
        $events = $base()->whereNotNull('event')->distinct()->pluck('event')
            ->mapWithKeys(fn ($e) => [$e => P::EVENTS[$e] ?? \Illuminate\Support\Str::headline($e)])->sort();

        return view('content.audit-trail.index', [
            'days' => $this->group($page->getCollection()->map(fn ($a) => P::present($a))),
            'page' => $page,
            'f' => $f,
            'views' => $views,
            'stats' => $stats,
            'people' => $people,
            'areas' => $areas,
            'events' => $events,
            'filtered' => (bool) ($f['who'] || $f['area'] || $f['event'] || $f['from'] || $f['to'] || $f['q']),
        ]);
    }

    private function filter(Builder $q, array $f): Builder
    {
        match ($f['view']) {
            'changes' => $q->where(fn ($w) => $w->whereNull('log_name')->orWhere('log_name', '!=', 'auth')),
            'signins' => $q->where('log_name', 'auth'),
            'alerts' => $q->whereIn('event', P::ALERT_EVENTS),
            default => null,
        };

        if ($f['who']) {
            $q->where('causer_type', User::class)->where('causer_id', $f['who']);
        }
        if ($f['area']) {
            $f['area'] === 'default'
                ? $q->where(fn ($w) => $w->whereNull('log_name')->orWhere('log_name', 'default'))
                : $q->where('log_name', $f['area']);
        }
        if ($f['event']) {
            $q->where('event', $f['event']);
        }
        if ($f['from']) {
            $q->where('created_at', '>=', $f['from'].' 00:00:00');
        }
        if ($f['to']) {
            $q->where('created_at', '<=', $f['to'].' 23:59:59');
        }
        if ($f['q']) {
            $like = '%'.addcslashes($f['q'], '%_\\').'%';
            $q->where(fn ($w) => $w->where('description', 'like', $like)->orWhere('properties', 'like', $like)
                ->orWhereHasMorph('causer', [User::class], fn ($u) => $u->withoutGlobalScopes()->where('name', 'like', $like)));
        }

        return $q;
    }

    private function date($v): ?string
    {
        return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }

    /** Day groups; consecutive entries sharing a batch fold into one item. */
    private function group($items): array
    {
        $days = [];
        foreach ($items as $e) {
            $d = $e['at']->copy()->startOfDay();
            $key = $d->toDateString();
            $days[$key] ??= [
                'label' => $d->isToday() ? 'Today' : ($d->isYesterday() ? 'Yesterday' : $d->format('l, j F Y')),
                'items' => [],
            ];
            $list = &$days[$key]['items'];
            $last = array_key_last($list);
            if ($e['batch'] && $last !== null && ($list[$last]['batch'] ?? null) === $e['batch']) {
                if (! isset($list[$last]['children'])) {
                    $list[$last] = ['batch' => $e['batch'], 'children' => [$list[$last]]] + $list[$last];
                }
                $list[$last]['children'][] = $e;
            } else {
                $list[] = $e;
            }
            unset($list);
        }

        return $days;
    }
}
