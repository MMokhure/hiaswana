@extends('admin.layouts.app')
@section('title', 'System Check')

@section('content')
<div class="d-flex align-items-center mb-2">
  <h5 class="mb-0 fw-semibold">System Check</h5>
  @php($failed = $checks->flatten(1)->where('ok', false)->count())
  <span class="badge ms-2 {{ $failed ? 'bg-danger' : 'bg-success' }}">{{ $failed ? $failed . ' problem(s)' : 'All good' }}</span>
</div>
<p class="text-muted small mb-4">What this server needs for PDFs, QR codes, emails and uploads. If something fails, the error is shown here so it can be fixed.</p>

@foreach($checks as $area => $items)
  <div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">{{ $area }}</div>
    <ul class="list-group list-group-flush">
      @foreach($items as $c)
        <li class="list-group-item d-flex gap-3 align-items-start">
          <i class="bi {{ $c['ok'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }} fs-5"></i>
          <div>
            <div class="fw-semibold">{{ $c['name'] }}</div>
            @if($c['detail'])<div class="small {{ $c['ok'] ? 'text-muted' : 'text-danger' }}" style="word-break:break-word">{{ $c['detail'] }}</div>@endif
            @if(! $c['ok'] && $c['fix'])<div class="small mt-1"><strong>Fix:</strong> {{ $c['fix'] }}</div>@endif
          </div>
        </li>
      @endforeach
    </ul>
  </div>
@endforeach
@endsection
