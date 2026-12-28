{{-- A member's photo, or their initials when there is none. Expects $person. --}}
@php
  $plainName = trim(preg_replace('/^((dr|prof|mr|mrs|ms|miss|eng|rev|hon)\b\.?\s*)+/iu', '', $person->name)) ?: $person->name;
  $parts = preg_split('/\s+/u', $plainName);
  $initials = mb_strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
@endphp
<div class="tm-photo">
  @if($person->photo)
  <img src="{{ Storage::url($person->photo) }}" alt="{{ $person->name }}" loading="lazy">
  @else
  <span aria-hidden="true">{{ $initials }}</span>
  @endif
</div>
