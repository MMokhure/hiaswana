{{-- Signature block: the signature image (if any) on a line, then the signer's name and title. --}}
@if(!empty($signature))
  <div style="margin-top:6px; height:58px; width:210px; border-bottom:1px solid #9ca3af"><img src="{{ $signature }}" style="max-height:56px; max-width:210px" alt="Signature"></div>
  <div style="padding-top:3px">
@else
  <div style="margin-top:{{ $gap ?? 40 }}px">
@endif
  <strong>{{ $name }}</strong>@if($title)<br>{{ $title }}@endif
  </div>
