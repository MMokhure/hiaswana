{{-- Team page card. Expects $person, $key (unique on the page) and $size (lead, second, compact or empty). --}}
<article class="tm-card {{ $size ? 'tm-card-' . $size : '' }}">
  @include('partials.member-photo')
  <div class="tm-body">
    <h3>{{ $person->name }}</h3>
    <p class="tm-role">{{ $person->role }}</p>
    @if($person->organization)<p class="tm-org">{{ $person->organization }}</p>@endif
    @if($person->bio)
    @unless($size === 'compact')<p class="tm-bio">{{ $person->bio }}</p>@endunless
    <button type="button" class="tm-more" data-bs-toggle="modal" data-bs-target="#member-{{ $key }}" aria-label="Read more about {{ $person->name }}">Read more <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    @endif
  </div>
</article>
