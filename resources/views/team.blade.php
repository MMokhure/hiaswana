@extends('layouts.app')
@section('content')

<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <div class="row align-items-center">
      <div class="col-lg-7">
        <h1 class="display-5">{{ setting('page_team_title','Our Team') }}</h1>
        <p class="lead">
          {{ setting('page_team_subtitle','HIASWANA is led by volunteers from health, ICT, academia, and development partners who are passionate about using data and technology to improve health.') }}
        </p>
      </div>
    </div>
  </div>
</section>

@php $leaders = setting('page_team_section_heading','Leadership & Coordination'); @endphp
<section class="section light-background">
  <div class="container">
    <div class="section-header text-center mb-5">
      <h2>{{ $leaders }}</h2>
      <p class="muted">{{ setting('page_team_section_subtitle','Current HIASWANA office bearers.') }}</p>
    </div>
    {{-- President, then Vice President, then the other office bearers in their sort order --}}
    <div class="tm-tiers">
      @forelse($members->groupBy(fn ($m) => $m->tier())->sortKeys() as $tier => $people)
      <div class="tm-grid">
        @foreach($people as $member)
          @include('partials.member-card', ['person' => $member, 'key' => 'team-' . $member->id, 'size' => [1 => 'lead', 2 => 'second'][$tier] ?? ''])
        @endforeach
      </div>
      @empty
      <p class="text-center text-muted py-4 mb-0">Team information coming soon.</p>
      @endforelse
    </div>
  </div>
</section>

{{-- Committees --}}
@foreach($committees as $committee)
<section class="section {{ $loop->even ? 'light-background' : '' }}">
  <div class="container">
    <div class="section-header text-center mb-5">
      <h2>{{ $committee->name }}</h2>
      @if($committee->description)<p class="muted">{{ $committee->description }}</p>@endif
    </div>
    <div class="tm-grid tm-grid-compact">
      @foreach($committee->members as $cm)
        @include('partials.member-card', ['person' => $cm, 'key' => 'committee-' . $cm->id, 'size' => 'compact'])
      @endforeach
    </div>
  </div>
</section>
@endforeach

{{-- Full profiles, opened from the cards --}}
@foreach($members->filter(fn ($m) => $m->bio) as $member)
  @include('partials.member-details', ['person' => $member, 'key' => 'team-' . $member->id, 'group' => $leaders])
@endforeach
@foreach($committees as $committee)
  @foreach($committee->members->filter(fn ($m) => $m->bio) as $cm)
    @include('partials.member-details', ['person' => $cm, 'key' => 'committee-' . $cm->id, 'group' => $committee->name])
  @endforeach
@endforeach

@endsection
