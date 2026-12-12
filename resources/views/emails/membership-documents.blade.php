@extends('emails.layout')
@section('body')
<p>Dear {{ $member->name }},</p>
<p>Please find attached your <strong>HIASWANA membership card</strong> and <strong>confirmation of membership letter</strong>.</p>
<table cellpadding="0" cellspacing="0" style="margin:12px 0;font-size:14px;">
  <tr><td style="color:#6b7280;padding-right:16px;">Membership number</td><td><strong>{{ $member->membership_number }}</strong></td></tr>
  <tr><td style="color:#6b7280;padding-right:16px;">Category</td><td>{{ $member->category }}</td></tr>
  <tr><td style="color:#6b7280;padding-right:16px;">Valid until</td><td>{{ $member->membership_expires_at?->format('d F Y') ?? 'Fees outstanding' }}</td></tr>
</table>
<p>Anyone can confirm your membership at <a href="{{ $member->verificationUrl() }}" style="color:#264A9D;">your verification page</a> or by scanning the QR code on your card.</p>
@endsection
