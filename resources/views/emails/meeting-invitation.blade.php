@extends('emails.layout')
@section('body')
<p>Dear {{ $invitation->member->name }},</p>
<p>You are invited to the <strong>{{ $meeting->title }}</strong>.</p>
<table cellpadding="0" cellspacing="0" style="margin:12px 0;font-size:14px;">
  <tr><td style="color:#6b7280;padding-right:16px;">Date &amp; time</td><td><strong>{{ $meeting->whenLabel() }}</strong></td></tr>
  @if($meeting->venue)<tr><td style="color:#6b7280;padding-right:16px;">Venue</td><td>{{ $meeting->venue }}</td></tr>@endif
  @if($meeting->participationLabel())<tr><td style="color:#6b7280;padding-right:16px;">Participation</td><td>{{ $meeting->participationLabel() }}</td></tr>@endif
  @if($meeting->rsvp_deadline)<tr><td style="color:#6b7280;padding-right:16px;">Please reply by</td><td>{{ $meeting->rsvp_deadline->format('d F Y H:i') }}</td></tr>@endif
</table>
@if($meeting->description)<p>{!! nl2br(e($meeting->description)) !!}</p>@endif
            @if($meeting->agendaItems())
              <p style="margin-bottom:4px"><strong>Agenda</strong></p>
              <ol style="margin-top:0">@foreach($meeting->agendaItems() as $item)<li>{{ $item }}</li>@endforeach</ol>
            @endif
<p style="margin:24px 0;">
  <a href="{{ $invitation->rsvpUrl() }}" style="background:#264A9D;color:#ffffff;padding:12px 22px;border-radius:6px;text-decoration:none;font-weight:bold;">Reply to this invitation</a>
</p>
@if($meeting->contactList())<p style="font-size:13px;">For clarification, email @foreach($meeting->contactList() as $c){{ $loop->first ? '' : ' or ' }}{{ $c['name'] }} (<a href="mailto:{{ $c['email'] }}" style="color:#264A9D;">{{ $c['email'] }}</a>)@endforeach.</p>@endif
<p style="font-size:13px;color:#6b7280;">Once you confirm, you'll receive an entry pass with a QR code to show at check-in.</p>
@endsection
