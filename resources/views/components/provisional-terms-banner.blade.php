@auth
  @can('edit terms')
    @php
      try {
        $ntyPending = app(\App\Services\term\NextYearTermsService::class)->pending((int) auth()->user()->school_id);
      } catch (\Throwable $e) {
        $ntyPending = ['terms' => collect(), 'fees' => collect()];
      }
      $ntyTerms = $ntyPending['terms'];
      $ntyFees = $ntyPending['fees'];
    @endphp
    @if ($ntyTerms->isNotEmpty() || $ntyFees->isNotEmpty())
      <div class="nty-banner" role="alert">
        <i class="bx bx-error nty-icon" aria-hidden="true"></i>
        <div class="nty-text">
          <strong>{{ $ntyTerms->isNotEmpty() ? "Next year isn't set up properly yet." : 'Next term\'s fees are not confirmed yet.' }}</strong>
          @if ($ntyTerms->isNotEmpty())
            <span>
              {{ $ntyTerms->count() === 1 ? 'One term has' : $ntyTerms->count() . ' terms have' }} dates copied from last year
              ({{ $ntyTerms->map(fn ($t) => $t->type . ' ' . $t->academic_year . ': ' . ($t->start_date?->format('j M') ?? '?') . '–' . ($t->end_date?->format('j M') ?? '?'))->implode('; ') }}).
            </span>
          @endif
          @if ($ntyFees->isNotEmpty())
            <span>
              @foreach ($ntyFees as $f)
                {{ $f->structures }} fee {{ \Illuminate\Support\Str::plural('amount', $f->structures) }} for {{ $f->type }} {{ $f->academic_year }}
                {{ $f->structures === 1 ? 'is a draft' : 'are drafts' }} copied from the term before. Students are billed on {{ $f->bills_on->format('j M Y') }} at whatever is set then.
              @endforeach
              Change what needs changing, then press Confirm fees.
            </span>
          @endif
        </div>
        <div class="nty-actions">
          @if ($ntyTerms->isNotEmpty())
            <a href="{{ route('terms.index') }}" class="nty-btn">Review dates</a>
          @endif
          @if ($ntyFees->isNotEmpty())
            <a href="{{ route('feesStructures.index') }}" class="nty-btn">Confirm fees</a>
          @endif
        </div>
      </div>
      <style>
        .nty-banner { display:flex; align-items:center; gap:14px; flex-wrap:wrap; background:#b42318; color:#fff; padding:12px 20px; font-size:14px; line-height:1.45; box-shadow:0 2px 10px rgba(0,0,0,.15); position:relative; z-index:1045; }
        .nty-icon { font-size:24px; flex:none; }
        .nty-text { flex:1 1 320px; min-width:0; }
        .nty-text strong { display:block; font-size:15px; }
        .nty-text span { display:block; opacity:.95; }
        .nty-actions { display:flex; gap:8px; flex-wrap:wrap; }
        .nty-btn { background:#fff; color:#b42318; font-weight:600; border-radius:6px; padding:6px 14px; text-decoration:none; white-space:nowrap; }
        .nty-btn:hover { background:#fde8e6; color:#912018; }
        @media (max-width: 575.98px) { .nty-banner { padding:12px 16px; } .nty-actions { width:100%; } .nty-btn { flex:1; text-align:center; } }
      </style>
    @endif
  @endcan
@endauth
