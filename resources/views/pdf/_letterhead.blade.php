{{-- Official HIASWANA letterhead: corner ribbon, logo on the left, contact details on the right. --}}
@php($lhLogo = \App\Support\Branding::letterheadLogoDataUri())
@if($ribbon = \App\Support\Branding::ribbonDataUri())<div class="lh-ribbon"><img src="{{ $ribbon }}" alt=""></div>@endif
<table class="lh" width="100%"><tr>
  <td class="lh-logo">@if($lhLogo)<img src="{{ $lhLogo }}" alt="HIASWANA">@endif</td>
  <td class="lh-contact">
    {{ setting('doc_email', setting('contact_email', '')) }}<br>
    {!! nl2br(e(setting('doc_org_address', ''))) !!}<br>
    {{ setting('doc_phone', setting('contact_phone', '')) }}
  </td>
</tr></table>
