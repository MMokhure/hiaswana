@extends('layouts.app')
@section('title', $event->title)
@section('content')

<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <div class="row">
      <div class="col-lg-9">
        <p class="mb-2">{{ $event->categoryLabel() }}</p>
        <h1 class="display-5 fw-bold mb-3">{{ $event->title }}</h1>
        @if($event->theme)<p class="lead">{{ $event->theme }}</p>@endif
      </div>
    </div>
  </div>
</section>

<section class="section event-page">
  <div class="container">
    <div class="event-main {{ $event->image ? '' : 'is-plain' }}">
      @if($event->image)<img class="event-photo" src="{{ $event->imageUrl() }}" alt="{{ $event->title }}">@endif
      <div>
        <ul class="on-meta">
          <li><i class="bi bi-calendar-event"></i>{{ $event->dateLabel() }}</li>
          @if($event->location)<li><i class="bi bi-geo-alt"></i>{{ $event->location }}</li>@endif
        </ul>
        @if($event->description)<div class="event-text">{!! nl2br(e($event->description)) !!}</div>@endif
        <div class="on-actions">
          @if($event->link_url && ! $event->isOver())<a href="{{ $event->link_url }}" target="_blank" rel="noopener" class="btn btn-primary">Register</a>@endif
          <a href="{{ url('/events') }}" class="btn btn-outline-primary">All events</a>
        </div>
      </div>
    </div>
    @include('partials.event-sponsors')
  </div>
</section>
@endsection
