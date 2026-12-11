@php
  $u = auth()->user();
  $sjCanManage = ($u->role ?? null) === 'admin' || rescue(fn() => $u->hasPermissionTo('manage subject combinations'), false, false);
  $sjCanApprove = ($u->role ?? null) === 'admin' || rescue(fn() => $u->hasPermissionTo('approve subject changes'), false, false);
  $sjSourceLabels = ['compulsory' => 'Compulsory', 'combination' => 'Combination', 'elective' => 'Electives', 'manual' => 'Added by hand'];
  $sjStatusPill = ['pending' => 'warn', 'approved' => 'ok', 'rejected' => 'danger', 'cancelled' => 'plain'];
@endphp

<style>
  .sj-chips { display: flex; flex-wrap: wrap; gap: 6px; }
  .sj-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: var(--pf-surface-2); border: 1px solid var(--pf-border); font-size: 13px; color: var(--pf-text); }
  .sj-chip i.dot { width: 8px; height: 8px; border-radius: 50%; background: var(--sj-c, var(--pf-text-muted)); display: inline-block; }
  .sj-chip .code { color: var(--pf-text-muted); font-size: 11px; letter-spacing: .02em; }
  .sj-group + .sj-group { margin-top: 14px; }
  .sj-group-label { font-size: 12px; font-weight: 600; color: var(--pf-text-2); margin-bottom: 6px; }
  .sj-pick { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 8px; }
  .sj-pick label { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1px solid var(--pf-border); border-radius: var(--pf-radius); cursor: pointer; background: var(--pf-surface); transition: border-color .15s ease, background-color .15s ease; }
  .sj-pick label:hover { border-color: var(--pf-border-strong); }
  .sj-pick label:has(input:checked) { border-color: var(--pf-primary); background: var(--pf-primary-soft); }
  .sj-pick label:has(input:disabled) { opacity: .55; cursor: not-allowed; }
  .sj-pick .meta { display: block; font-size: 12px; color: var(--pf-text-muted); }
  .sj-count { font-variant-numeric: tabular-nums; font-size: 13px; color: var(--pf-text-2); }
  .sj-count.bad { color: var(--pf-danger); }
  .sj-muted { color: var(--pf-text-2); }
  .sj-faint { color: var(--pf-text-muted); }
  .sj-note { font-size: 12px; color: var(--pf-text-muted); }
  .sj-small { font-size: 13px; }
  .sj-code-lg { font-size: 14px; }
  .sj-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-top: 14px; }
  .sj-banner { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border-radius: var(--pf-radius); border: 1px solid var(--pf-border); background: var(--pf-surface-2); margin-bottom: 16px; }
  .sj-banner i { font-size: 20px; color: var(--pf-primary); margin-top: 1px; }
  .sj-banner .grow { flex: 1; min-width: 0; }
  .sj-banner p { margin: 2px 0 0; font-size: 13px; color: var(--pf-text-2); }
  .sj-seg { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  [data-sj-when] { display: none; }
  [data-sj-when].on { display: block; }
  .sj-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  @media (max-width: 640px) { .sj-row, .sj-seg { grid-template-columns: 1fr 1fr; } }
  .sj-stack { display: grid; gap: 14px; }
  .sj-stack > * { min-width: 0; }
  .sj-fees { display: grid; }
  .sj-fee-row { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid var(--pf-border); font-size: 14px; color: var(--pf-text); }
  .sj-fee-row.total { border-bottom: 0; font-weight: 600; }
  .sj-fee-amt { font-variant-numeric: tabular-nums; white-space: nowrap; }
</style>

<div class="sj-stack">

@if (!$sub || !$sub['stage'])
  <div class="pf-card">
    <div class="pf-empty">
      <div class="pf-empty-icon"><i class="bx bx-book-bookmark"></i></div>
      <h4>No subject choices for this class</h4>
      <p>Electives start in S3 and combinations in S5. Earlier classes take the full set of subjects.</p>
    </div>
  </div>
@else
  @php
    $isElectives = $sub['stage'] === 'electives';
    $electives = $sub['offered']['electives'] ?? collect();
    $activeElectiveIds = $sub['active']->where('source', 'elective')->pluck('subject_id')->map(fn($id) => (int) $id)->all();
    $pending = $sub['pending'];
    $classId = $student->class_id;
  @endphp

  {{-- Header --}}
  <div class="pf-card">
    <div class="pf-card-head">
      <h3><i class="bx bx-book-bookmark"></i> Subjects <span class="pf-sub">{{ $sub['levelName'] }} · {{ $sub['year'] }}</span></h3>
      <div class="d-flex gap-2 flex-wrap align-items-center">
        @if ($sub['locked'])
          <span class="pf-pill plain" title="Combinations can't change once a student is in S6"><i class="bx bx-lock-alt"></i> Locked in S6</span>
        @endif
        @if ($sjCanManage && $classId)
          <a class="pf-btn pf-btn-sm" href="{{ route('subjects.assign', ['class' => $classId]) }}"><i class="bx bx-group"></i> Whole class</a>
        @endif
        <a class="pf-btn pf-btn-sm" href="{{ route('subjects.changes') }}"><i class="bx bx-check-shield"></i> Approvals</a>
      </div>
    </div>
    <div class="pf-card-body">
      @if ($pending)
        <div class="sj-banner">
          <i class="bx bx-time-five"></i>
          <div class="grow">
            <strong>{{ \App\Models\SubjectChangeRequest::TYPES[$pending->type] ?? 'Change' }} is waiting for the DOS</strong>
            <p>
              @include('content.students.partials.subjects-change-summary', ['r' => $pending])
              · from {{ $pending->effective_date?->format('j M Y') }} · asked by {{ $pending->requester?->name ?? 'someone' }}
            </p>
          </div>
          @if ($sjCanApprove || ($sjCanManage && (int) $pending->requested_by === (int) auth()->id()))
            <form method="POST" action="{{ route('subjects.changes.cancel', $pending->id) }}">
              @csrf
              <button class="pf-btn pf-btn-sm" type="submit">Cancel request</button>
            </form>
          @endif
          @if ($sjCanApprove)
            <a class="pf-btn pf-btn-sm pf-btn-primary" href="{{ route('subjects.changes') }}">Review</a>
          @endif
        </div>
      @endif

      @if ($sub['active']->isEmpty())
        <p class="mb-0 sj-muted">
          {{ $isElectives ? 'No electives picked for ' . $sub['year'] . ' yet.' : 'No combination set for ' . $sub['year'] . ' yet.' }}
        </p>
      @else
        @if (!$isElectives && $sub['combination'])
          <div class="sj-group">
            <div class="sj-group-label">Combination</div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="pf-pill ok sj-code-lg">{{ $sub['combination']->code }}</span>
              @if ($sub['combination']->name)<span class="sj-muted">{{ $sub['combination']->name }}</span>@endif
              <span class="pf-pill plain">{{ $sub['combination']->subsidiary_label }}</span>
            </div>
          </div>
        @endif
        @foreach (['combination', 'elective', 'compulsory', 'manual'] as $src)
          @if (($rows = $sub['bySource']->get($src)) && $rows->isNotEmpty())
            <div class="sj-group">
              <div class="sj-group-label">{{ $sjSourceLabels[$src] }} <span class="sj-count">({{ $rows->count() }})</span></div>
              <div class="sj-chips">
                @foreach ($rows as $row)
                  <span class="sj-chip" style="--sj-c: {{ $row->subject?->color ?: 'var(--pf-text-muted)' }}">
                    <i class="dot"></i>{{ $row->subject?->name ?? 'Removed subject' }}
                    @if ($row->subject?->code)<span class="code">{{ $row->subject->code }}</span>@endif
                  </span>
                @endforeach
              </div>
            </div>
          @endif
        @endforeach
      @endif
    </div>
  </div>

  {{-- First setup --}}
  @if (!$sub['isSet'] && $sjCanManage)
    @if ($isElectives)
      @php $min = $sub['rule']['min'] ?? 0; $max = $sub['maxElectives'] ?? 0; @endphp
      <form class="pf-card" method="POST" action="{{ route('subjects.students.electives', $student->id) }}" data-sj-electives data-min="{{ $min }}" data-max="{{ $max }}">
        @csrf
        <div class="pf-card-head">
          <h3><i class="bx bx-list-check"></i> Pick electives</h3>
          <span class="pf-sub">{{ $min === $max ? "Pick {$max}" : "Pick {$min}–{$max}" }}</span>
        </div>
        <div class="pf-card-body">
          @if ($electives->isEmpty())
            <p class="mb-0 sj-muted">This class offers no electives. Mark subjects as electives on the subjects page first.</p>
          @else
            <div class="sj-pick">
              @foreach ($electives as $s)
                <label>
                  <input type="checkbox" class="form-check-input m-0" name="subject_ids[]" value="{{ $s->id }}" @checked(in_array($s->id, old('subject_ids', [])))>
                  <span>{{ $s->name }} @if($s->code)<span class="meta">{{ $s->code }}</span>@endif</span>
                </label>
              @endforeach
            </div>
            <div class="sj-foot">
              <span class="sj-count" data-sj-count>0 picked</span>
              <button class="pf-btn pf-btn-primary" type="submit"><i class="bx bx-check"></i> Save electives</button>
            </div>
            <p class="mb-0 mt-2 sj-note">This first setup applies straight away. Later changes go to the DOS.</p>
          @endif
        </div>
      </form>
    @else
      <form class="pf-card" method="POST" action="{{ route('subjects.students.combination', $student->id) }}" data-sj-combination>
        @csrf
        <div class="pf-card-head">
          <h3><i class="bx bx-layer"></i> Pick a combination</h3>
          <span class="pf-sub">{{ $sub['combinations']->count() }} offered</span>
        </div>
        <div class="pf-card-body">
          @if ($sub['combinations']->isEmpty())
            <p class="mb-0 sj-muted">No combinations are open to this class. Set them up under <a href="{{ route('subjects.combinations.index') }}">Settings › Subjects setup</a>.</p>
          @else
            <div class="sj-pick">
              @foreach ($sub['combinations'] as $c)
                @php $full = $c->places_left !== null && $c->places_left <= 0; @endphp
                <label>
                  <input type="radio" class="form-check-input m-0" name="combination_id" value="{{ $c->id }}" data-subsidiary="{{ $c->subsidiary }}" @checked((int) old('combination_id') === $c->id) @disabled($full)>
                  <span>
                    <strong>{{ $c->code }}</strong>
                    <span class="meta">{{ $c->subjects->where('pivot.role', 'principal')->pluck('name')->join(', ') }}</span>
                    <span class="meta">{{ $c->subsidiary_label }} · {{ $c->places_left === null ? 'open' : ($full ? 'full' : $c->places_left . ' places left') }}</span>
                  </span>
                </label>
              @endforeach
            </div>
            <div class="pf-field mt-3" data-sj-subsidiary hidden>
              <label class="pf-label" for="sj-sub">Second subsidiary <span class="req">*</span></label>
              <select class="pf-input" id="sj-sub" name="subsidiary_id">
                <option value="">Choose…</option>
                @foreach ($sub['subsidiaryChoices'] as $s)
                  <option value="{{ $s->id }}" @selected((int) old('subsidiary_id') === $s->id)>{{ $s->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="sj-foot">
              <span class="sj-note">This first setup applies straight away. Later changes go to the DOS.</span>
              <button class="pf-btn pf-btn-primary" type="submit"><i class="bx bx-check"></i> Save combination</button>
            </div>
          @endif
        </div>
      </form>
    @endif
  @endif

  {{-- Change after setup --}}
  @if ($sub['isSet'] && $sjCanManage && !$pending)
    @php
      $types = $isElectives ? ['add', 'drop', 'swap'] : ($sub['locked'] ? [] : ['combination']);
      $notActive = $electives->reject(fn($s) => in_array((int) $s->id, $activeElectiveIds, true));
      $activeElectives = $sub['active']->where('source', 'elective');
      $oldType = old('type', $types[0] ?? null);
    @endphp
    @if ($types)
      <form class="pf-card" method="POST" action="{{ route('subjects.students.request', $student->id) }}" data-sj-change>
        @csrf
        <div class="pf-card-head">
          <h3><i class="bx bx-transfer-alt"></i> Request a change</h3>
          <span class="pf-sub">The DOS approves every change</span>
        </div>
        <div class="pf-card-body">
          @if (count($types) > 1)
            <div class="pf-seg sj-seg mb-3" role="radiogroup" aria-label="Kind of change">
              @foreach ($types as $t)
                <label><input type="radio" name="type" value="{{ $t }}" @checked($oldType === $t)> {{ \App\Models\SubjectChangeRequest::TYPES[$t] }}</label>
              @endforeach
            </div>
          @else
            <input type="hidden" name="type" value="{{ $types[0] }}">
          @endif

          <div class="sj-row">
            <div class="pf-field" data-sj-when="drop swap">
              <label class="pf-label" for="sj-from">Subject to drop <span class="req">*</span></label>
              <select class="pf-input" id="sj-from" name="from_subject_id">
                <option value="">Choose…</option>
                @foreach ($activeElectives as $row)
                  <option value="{{ $row->subject_id }}" @selected((int) old('from_subject_id') === (int) $row->subject_id)>{{ $row->subject?->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="pf-field" data-sj-when="add swap">
              <label class="pf-label" for="sj-to">{{ 'Subject to take' }} <span class="req">*</span></label>
              <select class="pf-input" id="sj-to" name="to_subject_id">
                <option value="">Choose…</option>
                @foreach ($notActive as $s)
                  <option value="{{ $s->id }}" @selected((int) old('to_subject_id') === $s->id)>{{ $s->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="pf-field" data-sj-when="combination">
              <label class="pf-label" for="sj-tocomb">New combination <span class="req">*</span></label>
              <select class="pf-input" id="sj-tocomb" name="to_combination_id">
                <option value="">Choose…</option>
                @foreach ($sub['combinations']->where('id', '!=', $student->combination_id) as $c)
                  @php $full = $c->places_left !== null && $c->places_left <= 0; @endphp
                  <option value="{{ $c->id }}" data-subsidiary="{{ $c->subsidiary }}" @selected((int) old('to_combination_id') === $c->id) @disabled($full)>
                    {{ $c->code }} — {{ $c->subsidiary_label }}{{ $full ? ' (full)' : '' }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="pf-field" data-sj-when="combination" data-sj-change-sub>
              <label class="pf-label" for="sj-csub">Second subsidiary</label>
              <select class="pf-input" id="sj-csub" name="subsidiary_id">
                <option value="">Choose…</option>
                @foreach ($sub['subsidiaryChoices'] as $s)
                  <option value="{{ $s->id }}" @selected((int) old('subsidiary_id') === $s->id)>{{ $s->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="pf-field on" data-sj-when="add drop swap combination">
              <label class="pf-label" for="sj-eff">Applies from</label>
              <input class="pf-input" type="date" id="sj-eff" name="effective_date" value="{{ old('effective_date', now()->toDateString()) }}">
            </div>
          </div>
          <div class="pf-field mt-2">
            <label class="pf-label" for="sj-reason">Reason <span class="req">*</span></label>
            <textarea class="pf-input" id="sj-reason" name="reason" rows="2" maxlength="500" placeholder="e.g. Parent asked, timetable clash, struggling with the subject">{{ old('reason') }}</textarea>
          </div>
          <div class="sj-foot">
            @if ($sjCanApprove)
              <label class="d-flex align-items-center gap-2 m-0 sj-small">
                <input type="checkbox" class="form-check-input m-0" name="approve_now" value="1" @checked(old('approve_now'))> Approve it now (you're the DOS)
              </label>
            @else
              <span></span>
            @endif
            <button class="pf-btn pf-btn-primary" type="submit"><i class="bx bx-send"></i> Send request</button>
          </div>
        </div>
      </form>
    @elseif ($sub['locked'])
      <div class="pf-card"><div class="pf-card-body sj-muted">
        <i class="bx bx-lock-alt"></i> The combination is fixed in S6. Changes were only possible in S5.
      </div></div>
    @endif
  @endif

  {{-- Extra elective (DOS) --}}
  @if ($isElectives && $sjCanApprove && ($sub['rule']['exception'] ?? 0) > ($sub['rule']['max'] ?? 0))
    <div class="pf-card">
      <div class="pf-card-body d-flex align-items-center justify-content-between gap-3 flex-wrap">
        <div>
          <strong>Extra elective</strong>
          <div class="sj-small sj-muted">
            {{ $student->extra_elective_allowed
              ? 'This student may take up to ' . $sub['rule']['exception'] . ' electives.'
              : 'Normally up to ' . $sub['rule']['max'] . '. Allow ' . $sub['rule']['exception'] . ' for a strong student.' }}
          </div>
        </div>
        <form method="POST" action="{{ route('subjects.students.extra', $student->id) }}">
          @csrf @method('PATCH')
          <button class="pf-btn pf-btn-sm" type="submit">{{ $student->extra_elective_allowed ? 'Remove allowance' : 'Allow one more' }}</button>
        </form>
      </div>
    </div>
  @endif

  {{-- Subject charges (preview) --}}
  @if (!empty($sub['fees']['enabled']))
    <div class="pf-card">
      <div class="pf-card-head">
        <h3><i class="bx bx-receipt"></i> Subject charges <span class="pf-sub">per term</span></h3>
        <span class="pf-pill plain" title="These amounts are not added to the statement">Preview</span>
      </div>
      <div class="pf-card-body">
        @if (empty($sub['fees']['items']))
          <p class="mb-0 sj-muted">None of this student's subjects carry a fee.</p>
        @else
          <div class="sj-fees">
            @foreach ($sub['fees']['items'] as $item)
              <div class="sj-fee-row">
                <span>{{ $item['label'] }}</span>
                <span class="sj-fee-amt">UGX {{ number_format($item['amount']) }}</span>
              </div>
            @endforeach
            <div class="sj-fee-row total">
              <span>Total per term</span>
              <span class="sj-fee-amt">UGX {{ number_format($sub['fees']['total']) }}</span>
            </div>
          </div>
        @endif
        <p class="sj-note mb-0 mt-2">Preview only. Nothing is billed to the statement.</p>
      </div>
    </div>
  @endif

  <div class="pf-grid">
    {{-- Requests --}}
    <div class="pf-card">
      <div class="pf-card-head"><h3><i class="bx bx-git-pull-request"></i> Change requests</h3></div>
      <div class="pf-card-body">
        @forelse ($sub['requests'] as $r)
          <div class="pf-item">
            <div class="pf-item-head">
              <div class="pf-item-title">{{ \App\Models\SubjectChangeRequest::TYPES[$r->type] ?? $r->type }}</div>
              <span class="pf-pill {{ $sjStatusPill[$r->status] ?? 'plain' }}">{{ ucfirst($r->status) }}</span>
            </div>
            <div class="pf-item-text">@include('content.students.partials.subjects-change-summary', ['r' => $r])</div>
            <div class="pf-item-meta">
              From {{ $r->effective_date?->format('j M Y') ?? '—' }} · {{ $r->requester?->name ?? '—' }}
              @if ($r->reason) · “{{ \Illuminate\Support\Str::limit($r->reason, 80) }}”@endif
            </div>
            @if ($r->review_note && $r->status !== 'pending')
              <div class="pf-item-meta">{{ $r->reviewer?->name ?? 'DOS' }}: {{ $r->review_note }}</div>
            @endif
          </div>
        @empty
          <p class="mb-0 sj-faint">No changes requested.</p>
        @endforelse
      </div>
    </div>

    {{-- History --}}
    <div class="pf-card">
      <div class="pf-card-head"><h3><i class="bx bx-history"></i> History</h3></div>
      <div class="pf-card-body p-0">
        @if ($sub['history']->isEmpty())
          <p class="m-3 sj-faint">Nothing recorded yet.</p>
        @else
          <div class="pf-scroll">
            <table class="pf-table">
              <thead><tr><th>Year</th><th>Subject</th><th>From</th><th>To</th></tr></thead>
              <tbody>
                @foreach ($sub['history'] as $h)
                  <tr>
                    <td class="num">{{ $h->academic_year }}</td>
                    <td>
                      {{ $h->subject?->name ?? 'Removed subject' }}
                      <div class="sj-note">{{ $sjSourceLabels[$h->source] ?? $h->source }}{{ $h->combination ? ' · ' . $h->combination->code : '' }}</div>
                    </td>
                    <td class="num">{{ $h->enrolled_at ? \Illuminate\Support\Carbon::parse($h->enrolled_at)->format('j M y') : '—' }}</td>
                    <td class="num">
                      @if ($h->status === 'dropped')
                        {{ $h->dropped_at ? \Illuminate\Support\Carbon::parse($h->dropped_at)->format('j M y') : 'Dropped' }}
                      @else
                        <span class="pf-pill ok">Now</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  </div>

  <script>
    (function () {
      const el = document.getElementById('tab-subjects');
      if (!el) return;

      const pick = el.querySelector('[data-sj-electives]');
      if (pick) {
        const min = +pick.dataset.min, max = +pick.dataset.max;
        const out = pick.querySelector('[data-sj-count]');
        const boxes = [...pick.querySelectorAll('input[type=checkbox]')];
        const sync = () => {
          const n = boxes.filter(b => b.checked).length;
          out.textContent = n + ' of ' + (min === max ? max : min + '–' + max) + ' picked';
          out.classList.toggle('bad', n < min || n > max);
          boxes.forEach(b => { b.disabled = !b.checked && n >= max; });
        };
        boxes.forEach(b => b.addEventListener('change', sync));
        sync();
      }

      const comb = el.querySelector('[data-sj-combination]');
      if (comb) {
        const field = comb.querySelector('[data-sj-subsidiary]');
        const sync = () => {
          const c = comb.querySelector('input[name=combination_id]:checked');
          field.hidden = !(c && c.dataset.subsidiary === 'choice');
        };
        comb.querySelectorAll('input[name=combination_id]').forEach(r => r.addEventListener('change', sync));
        sync();
      }

      const change = el.querySelector('[data-sj-change]');
      if (change) {
        const toComb = change.querySelector('#sj-tocomb');
        const subField = change.querySelector('[data-sj-change-sub]');
        const sync = () => {
          const r = change.querySelector('input[name=type]:checked') || change.querySelector('input[name=type]');
          const type = r ? r.value : '';
          change.querySelectorAll('[data-sj-when]').forEach(f => {
            const on = f.dataset.sjWhen.split(' ').includes(type);
            f.classList.toggle('on', on);
            f.querySelectorAll('select,input').forEach(i => i.disabled = !on);
          });
          if (subField && type === 'combination') {
            const opt = toComb && toComb.selectedOptions[0];
            const on = !!(opt && opt.dataset.subsidiary === 'choice');
            subField.classList.toggle('on', on);
            subField.querySelectorAll('select').forEach(i => i.disabled = !on);
          }
        };
        change.querySelectorAll('input[name=type]').forEach(r => r.addEventListener('change', sync));
        if (toComb) toComb.addEventListener('change', sync);
        sync();
      }
    })();
  </script>
@endif
</div>
