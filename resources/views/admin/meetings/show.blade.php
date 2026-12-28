@extends('admin.layouts.app')
@section('title', 'Meeting')

@section('content')
<div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
  <a href="{{ route('admin.meetings.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <h5 class="mb-0 fw-semibold">{{ $meeting->title }}</h5>
  <div class="ms-auto d-flex gap-2 flex-wrap">
    <a href="{{ route('admin.meetings.desk', $meeting) }}" class="btn btn-sm btn-success"><i class="bi bi-qr-code-scan me-1"></i>Check-in desk</a>
    <div class="btn-group">
      <button class="btn btn-sm btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-file-earmark-pdf me-1"></i>PDFs</button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="{{ route('admin.meetings.badges', [$meeting, 'which' => 'attending']) }}">Name badges: attending</a></li>
        <li><a class="dropdown-item" href="{{ route('admin.meetings.badges', [$meeting, 'which' => 'checked_in']) }}">Name badges: checked in</a></li>
        <li><a class="dropdown-item" href="{{ route('admin.meetings.badges', [$meeting, 'which' => 'all']) }}">Name badges: everyone invited</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="{{ route('admin.meetings.attendance', $meeting) }}">Attendance register</a></li>
        <li><a class="dropdown-item" href="{{ route('admin.meetings.agenda', $meeting) }}">Agenda</a></li>
        @if($meeting->minutes)<li><a class="dropdown-item" href="{{ route('admin.meetings.minutes.pdf', $meeting) }}">Minutes</a></li>@endif
      </ul>
    </div>
    <a href="{{ route('admin.meetings.voting', $meeting) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-check2-square me-1"></i>Voting</a>
    <a href="{{ route('admin.meetings.minutes.edit', $meeting) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-journal-text me-1"></i>Minutes</a>
    <a href="{{ route('admin.meetings.edit', $meeting) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
  </div>
</div>
<p class="text-muted small mb-4">
  {{ $meeting->typeLabel() }} &middot; {{ $meeting->whenLabel('l, d M Y') }}@if($meeting->venue) &middot; {{ $meeting->venue }}@endif
  @if($meeting->participationLabel()) &middot; {{ $meeting->participationLabel() }}@endif
  @if($meeting->rsvp_deadline) &middot; RSVP by {{ $meeting->rsvp_deadline->format('d M Y H:i') }}@endif
  &middot; <span class="badge {{ $meeting->rsvpOpen() ? 'bg-success' : 'bg-secondary' }}">{{ $meeting->rsvpOpen() ? 'Replies open' : 'Replies closed' }}</span>
</p>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="row g-3 mb-4">
  @foreach([['Invited','invited','bi-envelope','primary'],['Attending','attending','bi-check-circle','success'],['Declined','declined','bi-x-circle','secondary'],['No reply','pending','bi-hourglass-split','warning'],['Checked in','checked_in','bi-person-check','info']] as [$label,$key,$icon,$color])
  <div class="col">
    <a href="{{ route('admin.meetings.show', [$meeting, 'filter' => $key === 'invited' ? 'all' : $key]) }}" class="text-decoration-none">
      <div class="card border-0 shadow-sm {{ ($filter === $key || ($key === 'invited' && $filter === 'all')) ? 'border-start border-4 border-' . $color : '' }}">
        <div class="card-body py-3">
          <div class="small text-muted"><i class="bi {{ $icon }} text-{{ $color }}"></i> {{ $label }}</div>
          <div class="fs-4 fw-bold text-dark">{{ $stats[$key] }}</div>
        </div>
      </div>
    </a>
  </div>
  @endforeach
</div>

<div class="card border-0 shadow-sm mb-4">
  <div class="card-body">
    <form method="POST" action="{{ route('admin.meetings.invite', $meeting) }}" class="row g-2 align-items-end">
      @csrf
      <div class="col-md-6">
        <label class="form-label small fw-semibold" for="audience">Invite members</label>
        <select id="audience" name="audience" class="form-select form-select-sm">
          @foreach(\App\Models\Member::AUDIENCES as $key => $label)
            <option value="{{ $key }}">{{ $label }} ({{ $audienceCounts[$key] }} not yet invited)</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <div class="form-check mb-1">
          <input class="form-check-input" type="checkbox" name="send_email" value="1" id="send_email" checked>
          <label class="form-check-label small" for="send_email">Email invitations now</label>
        </div>
      </div>
      <div class="col-md-3">
        <button class="btn btn-sm btn-primary w-100" data-confirm="Invite the selected members?"><i class="bi bi-send me-1"></i>Invite</button>
      </div>
    </form>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-header bg-white">
    <form class="d-flex gap-2" method="GET">
      <input type="hidden" name="filter" value="{{ $filter }}">
      <input name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, membership no. or email" style="max-width:320px">
      <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light"><tr>
        <th class="ps-3">Member</th><th>Membership</th><th>Invited</th><th>Reply</th><th>Check-in</th><th class="text-end pe-3">Actions</th>
      </tr></thead>
      <tbody>
      @forelse($invitations as $inv)
        @php $mem = $inv->member; @endphp
        <tr>
          <td class="ps-3">
            <a href="{{ route('admin.members.show', $mem) }}" class="text-decoration-none fw-semibold">{{ $mem->full_name }}</a>
            <div class="small text-muted">{{ $mem->email }}</div>
          </td>
          <td>
            <code>{{ $mem->membership_number ?? '—' }}</code>
            <div>@if($mem->isInGoodStanding())<span class="badge bg-success">Good standing</span>@else<span class="badge bg-danger">Not current</span>@endif</div>
          </td>
          <td class="text-nowrap small">{{ $inv->invited_at?->format('M d, H:i') ?? 'Not emailed' }}</td>
          <td>
            <form method="POST" action="{{ route('admin.meetings.rsvp', [$meeting, $inv]) }}">
              @csrf
              <select name="rsvp_status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                @foreach(['pending' => 'No reply', 'attending' => 'Attending', 'declined' => 'Declined'] as $k => $label)
                  <option value="{{ $k }}" {{ $inv->rsvp_status === $k ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
              </select>
            </form>
            @if($inv->rsvp_note)<div class="small text-muted mt-1"><i class="bi bi-chat-left-text"></i> {{ $inv->rsvp_note }}</div>@endif
          </td>
          <td class="small">
            @if($inv->checked_in_at)
              <span class="badge bg-info text-dark">{{ $inv->checked_in_at->format('H:i') }}</span>
              @if($inv->checker)<div class="text-muted">by {{ $inv->checker->name }}</div>@endif
            @else — @endif
          </td>
          <td class="text-end pe-3 text-nowrap">
            <form method="POST" action="{{ route('admin.meetings.checkin', [$meeting, $inv]) }}" class="d-inline">
              @csrf
              <button class="btn btn-sm {{ $inv->checked_in_at ? 'btn-outline-warning' : 'btn-outline-success' }}" title="{{ $inv->checked_in_at ? 'Undo check-in' : 'Check in' }}">
                <i class="bi {{ $inv->checked_in_at ? 'bi-arrow-counterclockwise' : 'bi-person-check' }}"></i>
              </button>
            </form>
            <form method="POST" action="{{ route('admin.meetings.resend', [$meeting, $inv]) }}" class="d-inline">
              @csrf
              <button class="btn btn-sm btn-outline-primary" title="{{ $inv->invited_at ? 'Resend invitation' : 'Send invitation' }}"><i class="bi bi-envelope"></i></button>
            </form>
            <a href="{{ $inv->rsvpUrl() }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Open member's RSVP page"><i class="bi bi-box-arrow-up-right"></i></a>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="text-center text-muted py-4">No invitations{{ $filter !== 'all' || $search ? ' match this filter' : ' yet. Use "Invite members" above' }}.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $invitations->links() }}</div>

<form method="POST" action="{{ route('admin.meetings.destroy', $meeting) }}" class="mt-4" data-confirm="Delete this meeting and all its invitations, replies and check-ins?">
  @csrf @method('DELETE')
  <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete meeting</button>
</form>
@endsection
