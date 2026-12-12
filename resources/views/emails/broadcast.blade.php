@extends('emails.layout')
@section('body')
{!! nl2br(e($body)) !!}
@endsection
