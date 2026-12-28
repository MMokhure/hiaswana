@if($partners->isNotEmpty())
<section id="partners" class="section partners">
  <div class="container">
    <div class="on-head"><h2>Our partners</h2></div>
    <div class="partner-grid {{ $partners->count() === 1 ? 'is-single' : '' }}">
      @foreach($partners as $partner)
      <article class="partner-card {{ $partner->image ? 'has-photo' : '' }}">
        @if($partner->image)
        <img src="{{ Storage::disk('public')->url($partner->image) }}" alt="HIASWANA and {{ $partner->name }}" loading="lazy">
        @endif
        <div class="partner-body">
          <h3>{{ $partner->name }}</h3>
          @if($partner->headline)<p class="on-theme">{{ $partner->headline }}</p>@endif
          @if($partner->description)<p class="on-note">{{ $partner->description }}</p>@endif
          <div class="partner-foot">
            @if($partner->link_url)<a href="{{ $partner->link_url }}" target="_blank" rel="noopener">Read the announcement <i class="bi bi-box-arrow-up-right ms-1"></i></a>@endif
            @if($partner->announced_on)<span>Announced {{ $partner->announced_on->format('j F Y') }}</span>@endif
          </div>
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>
@endif
