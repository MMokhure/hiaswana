@extends('admin.layouts.app')
@section('title', 'Letters')

@section('content')
<div class="d-flex align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h5 class="fw-semibold mb-0">Letter register</h5>
    <div class="small text-muted">Every letter written on the HIASWANA letterhead, with its reference, who issued it and whether it was sent.</div>
  </div>
  <div class="ms-auto d-flex gap-2">
    <a href="{{ route('admin.letters.signatories.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pen me-1"></i>Signatories</a>
    <a href="{{ route('admin.letters.templates.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-files me-1"></i>Templates</a>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#newLetterModal"><i class="bi bi-plus-lg me-1"></i>New letter</button>
  </div>
</div>

<div class="row g-3 mb-3">
  @foreach([['Issued this year', $counts['issued'], 'bi-file-earmark-check', 'text-success', ['status' => 'issued', 'year' => now()->year]], ['Emailed this year', $counts['emailed'], 'bi-envelope-check', 'text-primary', []], ['Confirmations this year', $counts['confirmations'], 'bi-person-check', 'text-info', ['template' => \App\Models\Letter::KIND_CONFIRMATION, 'year' => now()->year]], ['Drafts', $counts['drafts'], 'bi-pencil-square', 'text-secondary', ['status' => 'draft']]] as [$label, $n, $icon, $cls, $q])
  <div class="col-6 col-lg">
    <a href="{{ $q ? route('admin.letters.index', $q) : '#' }}" class="card border-0 shadow-sm text-decoration-none h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <i class="bi {{ $icon }} fs-3 {{ $cls }}"></i>
        <div><div class="fs-4 fw-bold text-dark lh-1">{{ $n }}</div><div class="small text-muted">{{ $label }}</div></div>
      </div>
    </a>
  </div>
  @endforeach
</div>

<form class="row g-2 mb-3" method="GET">
  <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search reference, recipient or subject"></div>
  <div class="col-6 col-md-2">
    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">All statuses</option>
      @foreach(['draft' => 'Drafts', 'issued' => 'Issued', 'void' => 'Void'] as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
    </select>
  </div>
  <div class="col-6 col-md-3">
    <select name="template" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">All letter types</option>
      <option value="{{ \App\Models\Letter::KIND_CONFIRMATION }}" @selected(request('template') === \App\Models\Letter::KIND_CONFIRMATION)>Membership confirmation</option>
      @foreach($templates as $t)<option value="{{ $t->id }}" @selected(request('template') == $t->id)>{{ $t->name }}</option>@endforeach
    </select>
  </div>
  <div class="col-6 col-md-2">
    <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="">All years</option>
      @foreach($years as $y)<option value="{{ $y }}" @selected(request('year') == $y)>{{ $y }}</option>@endforeach
    </select>
  </div>
  <div class="col-6 col-md-1"><button class="btn btn-sm btn-outline-secondary w-100">Filter</button></div>
</form>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr>
        <th class="ps-3">Reference</th><th>Date</th><th>To</th><th class="d-none d-lg-table-cell">Subject</th>
        <th class="d-none d-md-table-cell">Signed by</th><th>Status</th><th class="text-end pe-3"></th>
      </tr></thead>
      <tbody>
      @forelse($letters as $l)
        <tr>
          <td class="ps-3"><a href="{{ route('admin.letters.show', $l) }}" class="fw-semibold text-decoration-none">{{ $l->reference ?? 'Draft' }}</a>
            <div class="small text-muted">{{ $l->typeLabel() }}</div></td>
          <td class="small text-nowrap">{{ $l->letter_date->format('d M Y') }}</td>
          <td>{{ $l->recipient_name }}@if($l->member?->membership_number)<div class="small text-muted">{{ $l->member->membership_number }}</div>@endif</td>
          <td class="small d-none d-lg-table-cell">{{ \Illuminate\Support\Str::limit($l->subject, 60) }}</td>
          <td class="small d-none d-md-table-cell">
            <div>@if($l->signature_path)<i class="bi bi-pen text-primary me-1" title="Signed with an uploaded signature"></i>@endif{{ $l->signatory_name ?: '—' }}</div>
            <div class="text-muted">{{ $l->isDraft() ? 'written' : 'issued' }} by {{ $l->issuer?->name ?? $l->creator?->name ?? '—' }}</div>
          </td>
          <td>
            <span class="badge {{ $l->statusBadge() }}">{{ ucfirst($l->status) }}</span>
            @if($l->emailed_at)<i class="bi bi-envelope-check text-primary ms-1" title="Emailed {{ $l->emailed_at->format('d M Y') }} to {{ $l->emailed_to }}"></i>@endif
            @if($l->download_count)<span class="small text-muted ms-1" title="Downloads"><i class="bi bi-download"></i> {{ $l->download_count }}</span>@endif
          </td>
          <td class="text-end pe-3 text-nowrap">
            <a href="{{ route('admin.letters.pdf', [$l, 'inline' => 1]) }}" target="_blank" class="btn btn-sm btn-outline-secondary" title="Open PDF"><i class="bi bi-file-earmark-pdf"></i></a>
            <a href="{{ route('admin.letters.show', $l) }}" class="btn btn-sm btn-outline-primary">Open</a>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-muted py-5">
          No letters yet. <a href="#" data-bs-toggle="modal" data-bs-target="#newLetterModal">Write the first one</a>.
        </td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
<div class="mt-3">{{ $letters->links() }}</div>

@include('admin.letters._new-modal', ['templates' => \App\Models\LetterTemplate::active()->get()])
@endsection
