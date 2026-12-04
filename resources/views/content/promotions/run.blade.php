@extends('layouts/contentNavbarLayout')

@section('title', 'Promotion run ' . $run->from_year . ' → ' . $run->to_year)

@section('content')
@include('content.promotions._style')

@php
  $canUndo = $undoable && $undoable->id === $run->id;
  $cls = fn($id) => $id && isset($classes[$id]) ? $classes[$id]->display_name : ($id ? 'Class #' . $id : '—');
  $byFrom = $rows->groupBy('from_class_id');
@endphp

<div class="sp-page">

  <x-sp.page-header eyebrow="Year-end promotion" :title="'Run ' . $run->from_year . ' → ' . $run->to_year"
    :lede="'Run by ' . ($run->runner->name ?? 'someone') . ' on ' . $run->created_at->format('j M Y \a\t H:i') . '.'">
    <x-slot:actions>
      <a href="{{ route('promotions.index') }}" class="sp-button sp-quiet"><i class="bx bx-left-arrow-alt"></i> All runs</a>
      @if ($canUndo)
        <button type="button" class="sp-button sp-danger" data-bs-toggle="modal" data-bs-target="#prUndo"><i class="bx bx-undo"></i> Undo this run</button>
      @endif
    </x-slot:actions>
  </x-sp.page-header>

  @if ($run->undone_at)
    <div class="sp-note" role="note"><i class="bx bx-undo" aria-hidden="true"></i>
      <div><strong>This run was undone</strong><p>{{ $run->undoer->name ?? 'Someone' }} undid it on {{ $run->undone_at->format('j M Y \a\t H:i') }}. Students went back to their old classes.</p></div>
    </div>
  @elseif (!$canUndo)
    <div class="sp-note" role="note"><i class="bx bx-info-circle" aria-hidden="true"></i>
      <div><strong>Can't be undone any more</strong><p>A newer run exists. Only the latest run can be undone.</p></div>
    </div>
  @endif

  @if ($rebalance->isNotEmpty())
    @php $lvName = fn ($lv) => optional($classes->firstWhere('level', $lv))->level_name ?? $lv; @endphp
    <div class="sp-note" role="note"><i class="bx bx-transfer-alt" aria-hidden="true"></i>
      <div>
        <strong>Streams uneven after this run?</strong>
        <p>Move students between streams of the same level. Fees stay as they are.
          @foreach ($rebalance as $lv)
            <a href="{{ route('streams.index', ['level' => $lv]) }}">Rebalance {{ $lvName($lv) }}</a>@if (!$loop->last) · @endif
          @endforeach
        </p>
      </div>
    </div>
  @endif

  <section class="sp-stats" aria-label="Summary">
    <x-sp.stat :value="number_format($run->promoted_count)" label="Moved up" />
    <x-sp.stat :value="number_format($run->retained_count)" label="Repeating" />
    <x-sp.stat :value="number_format($run->graduated_count)" label="Graduated" />
    <x-sp.stat :value="number_format($run->total)" label="Students in run" />
  </section>

  @if ($rows->isEmpty())
    <x-sp.box title="Students">
      <x-sp.empty icon="bx-history" title="No students listed"
        text="{{ $run->undone_at ? 'The students were removed from this run when it was undone.' : 'Nothing was recorded for this run.' }}" />
    </x-sp.box>
  @else
    @foreach ($byFrom as $fromId => $list)
      <x-sp.box :id="'prRunG' . $fromId" :title="$cls($fromId) . ' (' . $list->count() . ')'">
        <ul class="pr-list">
          @foreach ($list as $p)
            @php $name = trim($p->first_name . ' ' . $p->surname); $code = $p->student_code ?: $p->legacy_code; @endphp
            <li class="pr-stu">
              <div class="who"><strong>{{ $name ?: 'Unnamed student' }}</strong><small>{{ $code ?: 'No code' }}</small></div>
              <div>
                @if ($p->status === 'graduated' && ($run->plan[$p->from_class_id] ?? null) !== 'graduate')<span class="sp-pill hod">Finished, left school</span>
                @elseif ($p->status === 'graduated')<span class="sp-pill hod">Graduated</span>
                @elseif ($p->status === 'retained')<span class="sp-pill warn">Repeating {{ $cls($p->to_class_id) }}</span>
                @else<span class="sp-pill on">→ {{ $cls($p->to_class_id) }}</span>@endif
              </div>
            </li>
          @endforeach
        </ul>
      </x-sp.box>
    @endforeach
  @endif
</div>

@if ($canUndo)
  <div class="modal fade sp-dialog" id="prUndo" tabindex="-1" aria-labelledby="prUndoT" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="POST" action="{{ route('promotions.runs.undo', $run->id) }}" class="modal-content">
        @csrf
        <div class="modal-header">
          <h2 class="modal-title h5" id="prUndoT">Undo this run?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <p>All {{ number_format($run->total) }} students go back to the class they were in before, and graduates become current students again. Subjects added for {{ $run->to_year }} by this run are removed.</p>
          <p class="sp-hint">Anyone moved to another class since this run is left where they are.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="sp-button sp-quiet" data-bs-dismiss="modal">Keep it</button>
          <button type="submit" class="sp-button sp-danger-solid">Undo run</button>
        </div>
      </form>
    </div>
  </div>
@endif
@endsection
