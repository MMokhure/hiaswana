@extends('emails.layout')
@section('body')
@foreach(preg_split("/\R{2,}/", trim($body)) as $para)
<p>{!! nl2br(e($para)) !!}</p>
@endforeach
@endsection
@section('footer')
Sent by the Health Informatics Association of Botswana. Questions? Contact {{ setting('contact_email', 'info@hiaswana.co.bw') }}.
@endsection
