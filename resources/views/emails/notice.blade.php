@extends('emails.layout')
@section('body')
@if($greeting)<p>{{ $greeting }}</p>@endif
@foreach($paragraphs as $para)
<p>{!! nl2br(e($para)) !!}</p>
@endforeach
@if($facts)
<table cellpadding="0" cellspacing="0" style="margin:12px 0;font-size:14px;">
  @foreach($facts as $label => $value)
  <tr><td style="color:#6b7280;padding:2px 16px 2px 0;vertical-align:top;">{{ $label }}</td><td style="padding:2px 0;"><strong>{{ $value }}</strong></td></tr>
  @endforeach
</table>
@endif
@if($button)
<p style="margin:22px 0;"><a href="{{ $button[1] }}" style="background:#264A9D;color:#ffffff;padding:11px 20px;border-radius:6px;text-decoration:none;font-weight:bold;">{{ $button[0] }}</a></p>
@endif
@endsection
