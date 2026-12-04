@switch($r->type)
  @case('add'){{ 'Add ' . ($r->toSubject?->name ?? '—') }}@break
  @case('drop'){{ 'Drop ' . ($r->fromSubject?->name ?? '—') }}@break
  @case('swap'){{ ($r->fromSubject?->name ?? '—') . ' → ' . ($r->toSubject?->name ?? '—') }}@break
  @case('combination'){{ ($r->fromCombination?->code ?? 'none') . ' → ' . ($r->toCombination?->code ?? '—') }}@break
@endswitch
