@extends('admin.layouts.app')
@section('title', 'Voting')

@section('content')
<div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
  <a href="{{ route('admin.meetings.show', $meeting) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">Voting &amp; elections: {{ $meeting->title }}</h5>
  <a href="{{ route('admin.meetings.voting.results', $meeting) }}" target="_blank" class="btn btn-sm btn-outline-danger ms-auto"><i class="bi bi-file-earmark-pdf me-1"></i>Results PDF</a>
</div>
<p class="text-muted small mb-4">{{ $eligible }} invited member{{ $eligible === 1 ? '' : 's' }} currently in good standing can vote. Members vote online from their RSVP link; a proxy holder sees a ballot for each member they represent. Votes are secret. For votes in the room, enter the counts below each ballot.</p>

@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="row g-4">
  <div class="col-xl-8">
    @forelse($ballots as $ballot)
      @php($res = $ballot->results())
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white d-flex align-items-center gap-2 flex-wrap">
          <span class="badge {{ ['draft' => 'bg-secondary', 'open' => 'bg-success', 'closed' => 'bg-dark'][$ballot->status] }}">{{ ucfirst($ballot->status) }}</span>
          <strong>{{ $ballot->title }}</strong>
          <small class="text-muted">{{ $ballot->kind === 'election' ? 'Election · ' . $ballot->maxChoices() . ' seat(s)' : \App\Models\Ballot::THRESHOLDS[$ballot->threshold] }}{{ $ballot->allow_online ? '' : ' · in-room only' }}</small>
          <div class="ms-auto d-flex gap-1">
            @if($ballot->status !== 'open')
              <form method="POST" action="{{ route('admin.meetings.ballots.status', [$meeting, $ballot]) }}">@csrf<input type="hidden" name="status" value="open">
                <button class="btn btn-sm btn-success"><i class="bi bi-play-fill"></i> {{ $ballot->status === 'closed' ? 'Reopen' : 'Open voting' }}</button></form>
            @else
              <form method="POST" action="{{ route('admin.meetings.ballots.status', [$meeting, $ballot]) }}" onsubmit="return confirm('Close voting on this item?')">@csrf<input type="hidden" name="status" value="closed">
                <button class="btn btn-sm btn-dark"><i class="bi bi-stop-fill"></i> Close</button></form>
            @endif
            @if($res['voters'] === 0)
              <form method="POST" action="{{ route('admin.meetings.ballots.destroy', [$meeting, $ballot]) }}" onsubmit="return confirm('Delete this ballot?')">@csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            @endif
          </div>
        </div>
        <div class="card-body">
          @if($ballot->description)<p class="small text-muted">{{ $ballot->description }}</p>@endif
          <form method="POST" action="{{ route('admin.meetings.ballots.tallies', [$meeting, $ballot]) }}">
            @csrf
            <table class="table table-sm align-middle mb-2">
              <thead><tr><th>{{ $ballot->kind === 'election' ? 'Candidate' : 'Option' }}</th><th class="text-end">Online / proxy</th><th class="text-end" style="width:140px">In the room</th><th class="text-end">Total</th></tr></thead>
              <tbody>
              @foreach($res['rows'] as $r)
                <tr>
                  <td>{{ $r['option']->label }} @if($ballot->status === 'closed' && ! empty($r['elected']))<span class="badge bg-success ms-1">Elected</span>@endif</td>
                  <td class="text-end">{{ $ballot->status === 'closed' ? $r['online'] : '—' }}</td>
                  <td class="text-end"><input type="number" min="0" name="manual[{{ $r['option']->id }}]" value="{{ $r['manual'] }}" class="form-control form-control-sm text-end" {{ $ballot->status === 'draft' ? 'disabled' : '' }}></td>
                  <td class="text-end fw-semibold">{{ $ballot->status === 'closed' ? $r['total'] : '—' }}</td>
                </tr>
              @endforeach
              </tbody>
            </table>
            <div class="d-flex align-items-center gap-3">
              <span class="small text-muted"><i class="bi bi-person-check me-1"></i>{{ $res['voters'] }} voted online/by proxy</span>
              @if($ballot->status === 'closed')<strong class="small {{ $res['passed'] === false || $res['tie'] ? 'text-danger' : 'text-success' }}">{{ $res['outcome'] }}</strong>
              @elseif($ballot->status === 'open')<span class="small text-muted">Online counts are hidden until voting closes.</span>@endif
              @if($ballot->status !== 'draft')<button class="btn btn-sm btn-outline-primary ms-auto">Save room counts</button>@endif
            </div>
          </form>
        </div>
      </div>
    @empty
      <div class="card border-0 shadow-sm mb-3"><div class="card-body text-muted text-center py-4">No ballots yet. Add motions and elections on the right.</div></div>
    @endforelse
  </div>

  <div class="col-xl-4">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-white fw-semibold">Add a ballot</div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.meetings.ballots.store', $meeting) }}" id="ballotForm">
          @csrf
          <div class="btn-group w-100 mb-3" role="group">
            <input type="radio" class="btn-check" name="kind" id="kMotion" value="motion" @checked(old('kind', 'motion') === 'motion')>
            <label class="btn btn-sm btn-outline-primary" for="kMotion">Motion</label>
            <input type="radio" class="btn-check" name="kind" id="kElection" value="election" @checked(old('kind') === 'election')>
            <label class="btn btn-sm btn-outline-primary" for="kElection">Election</label>
          </div>
          <input name="title" class="form-control form-control-sm mb-2" required maxlength="255" value="{{ old('title') }}" placeholder="e.g. Adopt the 2025 financial statements">
          <textarea name="description" rows="2" class="form-control form-control-sm mb-2" placeholder="Wording of the motion / position (optional)">{{ old('description') }}</textarea>
          <div class="motion-only mb-2">
            <select name="threshold" class="form-select form-select-sm">
              @foreach(\App\Models\Ballot::THRESHOLDS as $k => $v)<option value="{{ $k }}" @selected(old('threshold') === $k)>{{ $v }}</option>@endforeach
            </select>
            <div class="form-text">Options: For, Against, Abstain. Abstentions don't count towards the majority.</div>
          </div>
          <div class="election-only mb-2">
            <label class="form-label small mb-1">Seats to fill</label>
            <input type="number" name="seats" min="1" max="20" value="{{ old('seats', 1) }}" class="form-control form-control-sm mb-2">
            <label class="form-label small mb-1">Candidates, one per line</label>
            <textarea name="candidates" rows="4" class="form-control form-control-sm">{{ old('candidates') }}</textarea>
          </div>
          <div class="form-check mb-3">
            <input type="hidden" name="allow_online" value="0">
            <input type="checkbox" class="form-check-input" name="allow_online" value="1" id="allowOnline" @checked(old('allow_online', '1') === '1')>
            <label class="form-check-label small" for="allowOnline">Allow online / proxy voting</label>
          </div>
          <button class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Add ballot</button>
        </form>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header bg-white fw-semibold">Proxies <small class="text-muted fw-normal">(max {{ $meeting->max_proxies }} per holder)</small></div>
      <div class="card-body">
        <form method="POST" action="{{ route('admin.meetings.proxies.store', $meeting) }}" class="mb-3">
          @csrf
          <div class="row g-2">
            <div class="col-6"><input name="grantor" class="form-control form-control-sm" placeholder="Member giving vote" value="{{ old('grantor') }}" required></div>
            <div class="col-6"><input name="holder" class="form-control form-control-sm" placeholder="Proxy holder" value="{{ old('holder') }}" required></div>
            <div class="col-12"><input name="instructions" class="form-control form-control-sm" placeholder="Instructions on the proxy form (optional)" value="{{ old('instructions') }}"></div>
            <div class="col-5"><input type="number" name="max_proxies" min="1" max="50" class="form-control form-control-sm" value="{{ $meeting->max_proxies }}" title="Maximum proxies per holder"></div>
            <div class="col-7"><button class="btn btn-sm btn-outline-primary w-100">Record proxy</button></div>
          </div>
          <div class="form-text">Enter membership numbers, e.g. HIAB2600001.</div>
        </form>
        @forelse($proxies as $p)
          <div class="d-flex align-items-center border-top py-2 small">
            <div><strong>{{ $p->holder?->full_name }}</strong> votes for {{ $p->grantor?->full_name }}
              @if($p->instructions)<div class="text-muted">{{ $p->instructions }}</div>@endif</div>
            <form method="POST" action="{{ route('admin.meetings.proxies.destroy', [$meeting, $p]) }}" class="ms-auto" onsubmit="return confirm('Remove this proxy?')">@csrf @method('DELETE')
              <button class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-x-circle"></i></button></form>
          </div>
        @empty
          <p class="small text-muted mb-0">No proxies recorded.</p>
        @endforelse
      </div>
    </div>
  </div>
</div>

<script>
  (function () {
    const f = document.getElementById('ballotForm');
    function sync() {
      const election = f.querySelector('input[name="kind"]:checked').value === 'election';
      f.querySelectorAll('.motion-only').forEach(e => e.style.display = election ? 'none' : '');
      f.querySelectorAll('.election-only').forEach(e => e.style.display = election ? '' : 'none');
    }
    f.querySelectorAll('input[name="kind"]').forEach(r => r.addEventListener('change', sync));
    sync();
  })();
</script>
@endsection
