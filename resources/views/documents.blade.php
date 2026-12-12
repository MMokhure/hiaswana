@extends('layouts.app')
@section('content')
<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <h1 class="display-5 fw-bold mb-3">Governance Documents</h1>
    <p class="lead mb-0">Our constitution, meeting minutes, financial statements and policies.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    @forelse($groups as $category => $docs)
      <h2 class="h4 mb-3 mt-2">{{ \App\Models\Document::CATEGORIES[$category] ?? ucfirst($category) }}</h2>
      <div class="list-group mb-5 shadow-sm">
        @foreach($docs as $d)
          <a href="{{ route('documents.download', $d) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-start py-3">
            <i class="bi {{ $d->icon() }} fs-3" style="color:#264A9D"></i>
            <div class="flex-grow-1">
              <div class="fw-semibold">{{ $d->title }}</div>
              @if($d->description)<div class="small text-muted">{{ $d->description }}</div>@endif
            </div>
            <div class="text-end small text-muted text-nowrap">
              {{ $d->document_date?->format('d M Y') }}<br>{{ $d->sizeLabel() }} <i class="bi bi-download ms-1"></i>
            </div>
          </a>
        @endforeach
      </div>
    @empty
      <p class="text-muted text-center py-5">No documents have been published yet. Please contact {{ setting('contact_email', 'info@hiaswana.co.bw') }} for copies.</p>
    @endforelse
  </div>
</section>
@endsection
