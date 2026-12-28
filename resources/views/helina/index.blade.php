@extends('layouts.app')
@section('title', 'HELINA 2025 Abstracts')
@section('content')
@include('helina._styles')

<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <div class="row"><div class="col-lg-9">
      <p class="mb-2"><a href="{{ url('/publications') }}" class="text-white-50 text-decoration-none"><i class="bi bi-arrow-left"></i> Publications</a></p>
      <h1 class="display-5 fw-bold mb-3">HELINA 2025 Accepted Abstracts</h1>
      <p class="lead mb-0">“Building Sustainable and Resilient Client Centered Health Informatics in Africa”, Gaborone, Botswana, 26–28 August 2025</p>
    </div></div>
  </div>
</section>

<section class="section pt-4">
  <div class="container">
    <div class="hl-intro">
      <p>The Pan-African Health Informatics conference (HELINA 2025), the annual meeting of IMIA’s African region, was co-hosted by HIASWANA together with the University of Botswana, BoHIMA and the Ministry of Health. Browse all {{ $abstracts->count() }} accepted abstracts below.</p>
      <div class="d-flex align-items-center gap-4 flex-wrap">
        <div class="hl-stats">
          <div class="hl-stat"><strong>{{ $abstracts->count() }}</strong><span>Abstracts</span></div>
          <div class="hl-stat"><strong>{{ $countries->count() }}</strong><span>Countries</span></div>
        </div>
        <a href="{{ url(\App\Support\HelinaAbstracts::PDF) }}" target="_blank" class="btn btn-primary"><i class="bi bi-file-earmark-pdf me-1"></i> Full proceedings (PDF)</a>
      </div>
    </div>

    <div class="hl-tools">
      <div class="row g-2 align-items-center">
        <div class="col-md-6">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input type="search" id="hlSearch" class="form-control" placeholder="Search titles, authors, keywords or text…" aria-label="Search abstracts">
          </div>
        </div>
        <div class="col-sm-6 col-md-3">
          <select id="hlCountry" class="form-select" aria-label="Country">
            <option value="">All countries</option>
            @foreach($countries as $country => $n)<option value="{{ $country }}">{{ $country }} ({{ $n }})</option>@endforeach
          </select>
        </div>
        <div class="col-sm-6 col-md-3 text-sm-end"><span class="hl-count" id="hlCount" aria-live="polite">{{ $abstracts->count() }} abstracts</span></div>
      </div>
    </div>

    <div class="hl-grid" id="hlGrid">
      @foreach($abstracts as $a)
      <article class="hl-card" data-country="{{ $a->country }}"
               data-text="{{ mb_strtolower($a->title.' '.$a->authors.' '.$a->affiliation.' '.$a->country.' '.implode(' ', $a->keywords).' '.$a->abstract) }}">
        <div class="d-flex justify-content-between align-items-start gap-2">
          <span class="hl-num">#{{ $a->number }}</span>
          <span class="hl-country"><i class="bi bi-geo-alt"></i> {{ $a->country }}</span>
        </div>
        <h3><a href="{{ route('helina.show', $a->number) }}">{{ $a->title }}</a></h3>
        <div class="hl-authors">{{ $a->authors }}</div>
        <div class="hl-excerpt">{{ \App\Support\HelinaAbstracts::excerpt($a, 200) }}</div>
        @if($a->keywords)
        <div class="hl-kws">
          @foreach(array_slice($a->keywords, 0, 4) as $kw)<button type="button" class="hl-kw" data-kw="{{ $kw }}">{{ $kw }}</button>@endforeach
        </div>
        @endif
      </article>
      @endforeach
    </div>
    <div class="hl-empty d-none" id="hlEmpty"><i class="bi bi-search fs-1 d-block mb-2"></i>No abstracts match your search. <a href="#" id="hlReset">Show all</a></div>
  </div>
</section>

<script>
(function () {
  var q = document.getElementById('hlSearch'), c = document.getElementById('hlCountry'),
      cards = [].slice.call(document.querySelectorAll('.hl-card')), count = document.getElementById('hlCount'),
      empty = document.getElementById('hlEmpty');
  var params = new URLSearchParams(location.search);
  q.value = params.get('q') || ''; c.value = params.get('country') || '';
  function apply(push) {
    var words = q.value.toLowerCase().split(/\s+/).filter(Boolean), country = c.value, shown = 0;
    cards.forEach(function (card) {
      var ok = (!country || card.dataset.country === country) && words.every(function (w) { return card.dataset.text.indexOf(w) !== -1; });
      card.hidden = !ok; if (ok) shown++;
    });
    count.textContent = shown === cards.length ? cards.length + ' abstracts' : shown + ' of ' + cards.length + ' abstracts';
    empty.classList.toggle('d-none', shown > 0);
    if (push) {
      var p = new URLSearchParams(); if (q.value) p.set('q', q.value); if (country) p.set('country', country);
      history.replaceState(null, '', location.pathname + (p.toString() ? '?' + p : ''));
    }
  }
  q.addEventListener('input', function () { apply(true); });
  c.addEventListener('change', function () { apply(true); });
  document.getElementById('hlGrid').addEventListener('click', function (e) {
    var kw = e.target.closest('.hl-kw'); if (!kw) return;
    q.value = kw.dataset.kw; apply(true); window.scrollTo({ top: document.querySelector('.hl-tools').offsetTop - 90, behavior: 'smooth' });
  });
  document.getElementById('hlReset').addEventListener('click', function (e) { e.preventDefault(); q.value = ''; c.value = ''; apply(true); });
  apply(false);
})();
</script>
@endsection
