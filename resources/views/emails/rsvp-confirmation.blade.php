@extends('emails.layout')
@section('body')
<p>Dear {{ $invitation->member->name }},</p>
<p>Thank you, your attendance at the <strong>{{ $meeting->title }}</strong> is confirmed.</p>
<table cellpadding="0" cellspacing="0" style="margin:12px 0;font-size:14px;">
  <tr><td style="color:#6b7280;padding-right:16px;">Date &amp; time</td><td><strong>{{ $meeting->whenLabel() }}</strong></td></tr>
  @if($meeting->venue)<tr><td style="color:#6b7280;padding-right:16px;">Venue</td><td>{{ $meeting->venue }}</td></tr>@endif
  @if($meeting->participationLabel())<tr><td style="color:#6b7280;padding-right:16px;">Participation</td><td>{{ $meeting->participationLabel() }}</td></tr>@endif
</table>
<div style="text-align:center;border:1px solid #d6e4f5;background:#f5f9fd;border-radius:8px;padding:16px;margin:18px 0;">
  <div style="font-weight:bold;color:#264A9D;margin-bottom:6px;">Your entry pass</div>
  @if(\App\Support\Qr::canPng())
  <img src="{{ $message->embedData(\App\Support\Qr::png($invitation->rsvpUrl()), 'entry-pass.png', 'image/png') }}" width="180" height="180" alt="Entry pass QR code">
  @else
  <div style="font-size:13px;"><a href="{{ $invitation->rsvpUrl() }}" style="color:#264A9D;">Open your entry pass (QR code)</a></div>
  @endif
  <div style="font-size:13px;margin-top:6px;">Check-in code: <strong style="letter-spacing:2px;">{{ $invitation->shortCode() }}</strong></div>
</div>
@if($meeting->contactList())<p style="font-size:13px;">For clarification, email @foreach($meeting->contactList() as $c){{ $loop->first ? '' : ' or ' }}{{ $c['name'] }} (<a href="mailto:{{ $c['email'] }}" style="color:#264A9D;">{{ $c['email'] }}</a>)@endforeach.</p>@endif
<p style="font-size:13px;">Can't make it any more? <a href="{{ $invitation->rsvpUrl() }}" style="color:#264A9D;">Update your reply</a>.</p>
@endsection
