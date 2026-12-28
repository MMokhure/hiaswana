{{-- Sponsor and partner logos of an event. Expects $event. --}}
@php([$eventPartners, $eventSponsors] = $event->sponsorsInOrder()->partition(fn ($s) => $s->level === 'partner'))
@foreach(['Sponsors' => $eventSponsors, 'Partners' => $eventPartners] as $heading => $group)
@if($group->isNotEmpty())
<div class="sponsor-group">
  <h4>{{ $heading }}</h4>
  <ul class="sponsor-list">
    @foreach($group as $sponsor)
    <li>
      @if($sponsor->logo)<span class="sponsor-logo"><img src="{{ $sponsor->logoUrl() }}" alt="" loading="lazy"></span>@endif
      <span class="sponsor-name">{{ $sponsor->name }}</span>
      @if(! in_array($sponsor->level, ['partner', 'sponsor']))<span class="sponsor-level">{{ $sponsor->levelLabel() }}</span>@endif
    </li>
    @endforeach
  </ul>
</div>
@endif
@endforeach
