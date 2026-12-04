@extends('layouts/contentNavbarLayout')

@section('title', 'Admin - Dashboard')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
  <div class="sp-page">
    <x-sp.page-header eyebrow="Admin" title="Term update jobs" lede="Queued jobs that roll students' fees into a new term. Clear stuck jobs or run the chain again." />

    <section class="sp-stats" aria-label="Summary" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
      <x-sp.stat :value="$totalJobs" label="Total jobs" />
      <x-sp.stat :value="$oldestJob" label="Oldest job" />
    </section>

    <div class="sp-cols mb-3">
      <x-sp.box title="Clear stale jobs" id="tjClearH">
        <form action="{{ route('admin.maintenance.clear-stale-jobs') }}" method="POST">
          @csrf
          <div class="sp-fld mb-3">
            <label for="older_than">Clear jobs older than (minutes)</label>
            <input type="number" name="older_than" id="older_than" class="form-control" value="60" min="1">
          </div>
          <button type="submit" class="sp-button sp-danger"><i class="bx bx-trash" aria-hidden="true"></i> Clear stale jobs</button>
        </form>
      </x-sp.box>

      <x-sp.box title="Run term update chain" id="tjRunH">
        <form action="{{ route('admin.maintenance.run-term-update') }}" method="POST">
          @csrf
          <div class="sp-fld mb-3">
            <label for="school_id">School ID <span class="opt">optional</span></label>
            <input type="text" name="school_id" id="school_id" class="form-control" aria-describedby="school_id_hint">
            <p class="sp-hint" id="school_id_hint">Use "all" for all schools, or leave empty for the default.</p>
          </div>

          <div class="d-flex flex-column mb-3">
            <label class="sp-check" for="dry_run"><input type="checkbox" name="dry_run" id="dry_run" value="1"> Dry run</label>
            <label class="sp-check" for="detailed"><input type="checkbox" name="detailed" id="detailed" value="1"> Detailed output</label>
            <label class="sp-check" for="ignore_pending"><input type="checkbox" name="ignore_pending" id="ignore_pending" value="1"> Ignore pending jobs</label>
            <label class="sp-check" for="detailed"><input type="checkbox" name="detailed" id="detailed" value="1"> Show detailed information in logs</label>
          </div>

          <button type="submit" class="sp-button sp-go"><i class="bx bx-play" aria-hidden="true"></i> Run term update chain</button>
        </form>
      </x-sp.box>
    </div>

    @if($jobs->isEmpty())
      <x-sp.empty icon="bx-check-circle" title="No term update jobs" text="The queue is clear. Nothing is waiting to run." />
    @else
      <x-sp.box title="Current term update jobs" id="tjListH">
        <div class="sp-table-wrapper table-responsive">
          <table class="table sp-table sp-table-striped mb-0">
            <thead>
            <tr>
              <th scope="col">ID</th>
              <th scope="col">Type</th>
              <th scope="col">Queue</th>
              <th scope="col">Attempts</th>
              <th scope="col">Age</th>
              <th scope="col">Created at</th>
              <th scope="col">Available at</th>
            </tr>
            </thead>
            <tbody>
            @foreach($jobs as $job)
              <tr>
                <td>{{ $job['id'] }}</td>
                <td>{{ $job['type'] }}</td>
                <td>{{ $job['queue'] }}</td>
                <td>{{ $job['attempts'] }}</td>
                <td>{{ $job['age'] }}</td>
                <td>{{ $job['created_at'] }}</td>
                <td>{{ $job['available_at'] }}</td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </x-sp.box>
    @endif
  </div>
  </div>
@endsection
