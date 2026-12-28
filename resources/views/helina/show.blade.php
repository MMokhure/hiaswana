@extends('layouts.app')
@section('title', $abstract->title . ' (HELINA 2025)')
@section('content')
@include('helina._styles')

<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <div class="row"><div class="col-lg-10">
      <p class="mb-2"><a href="{{ route('helina.index') }}" class="text-white-50 text-decoration-none"><i class="bi bi-arrow-left"></i> HELINA 2025 abstracts</a></p>
      <p class="mb-2"><span class="badge bg-light text-primary">Abstract #{{ $abstract->number }}</span></p>
      <h1 class="fw-bold mb-0" style="font-size:clamp(1.5rem,2.6vw,2.2rem); line-height:1.25">{{ $abstract->title }}</h1>
    </div></div>
  </div>
</section>

<section class="section pt-4">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-8 order-2 order-lg-1">
        <h2 class="h5 mb-3">Abstract</h2>
        <div class="hl-abstract">
          @foreach(explode("\n\n", $abstract->abstract) as $para)<p>{{ $para }}</p>@endforeach
        </div>
        <div class="row g-3 hl-pager mt-3">
          <div class="col-sm-6">@if($prev)<a href="{{ route('helina.show', $prev->number) }}"><small><i class="bi bi-arrow-left"></i> Previous</small>{{ \Illuminate\Support\Str::limit($prev->title, 80) }}</a>@endif</div>
          <div class="col-sm-6 text-sm-end">@if($next)<a href="{{ route('helina.show', $next->number) }}"><small>Next <i class="bi bi-arrow-right"></i></small>{{ \Illuminate\Support\Str::limit($next->title, 80) }}</a>@endif</div>
        </div>
      </div>
      <aside class="col-lg-4 order-1 order-lg-2">
        <div class="card border-0 shadow-sm" style="border-radius:14px">
          <div class="card-body">
            <dl class="hl-meta mb-0">
              <dt>Authors</dt><dd>{{ $abstract->authors }}</dd>
              @if($abstract->affiliation)<dt>Affiliation</dt><dd>{{ $abstract->affiliation }}</dd>@endif
              <dt>Country</dt><dd><a href="{{ route('helina.index', ['country' => $abstract->country]) }}">{{ $abstract->country }}</a></dd>
              @if($abstract->keywords)
              <dt>Keywords</dt>
              <dd class="hl-kws">@foreach($abstract->keywords as $kw)<a class="hl-kw" href="{{ route('helina.index', ['q' => $kw]) }}">{{ $kw }}</a>@endforeach</dd>
              @endif
              <dt>Conference</dt><dd>HELINA 2025, Gaborone, Botswana, 26–28 August 2025</dd>
            </dl>
            <a href="{{ url(\App\Support\HelinaAbstracts::PDF) }}" target="_blank" class="btn btn-outline-primary w-100"><i class="bi bi-file-earmark-pdf me-1"></i> Full proceedings (PDF)</a>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>
@endsection
