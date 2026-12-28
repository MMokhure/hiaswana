@extends('layouts.app')
@section('content')
<!-- ======= Hero Section ======= -->
@include('layouts.hero')

<!-- ======= Coming Up (AGM, next conference) ======= -->
@include('layouts.whats_on')

<!-- ======= About Section ======= -->
@include('layouts.about')

<!-- ======= Past Events ======= -->
@include('layouts.past_events')

<!-- ======= Partners ======= -->
@include('layouts.partners')

<!-- ======= Services Section ======= -->
@include('layouts.services')

<!-- ======= New Patient Section ======= -->
@include('layouts.new_patient')

@endsection
