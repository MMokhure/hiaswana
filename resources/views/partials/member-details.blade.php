{{-- The full profile that opens from a team page card. Expects $person, $key and $group. --}}
<div class="modal fade tm-modal" id="member-{{ $key }}" tabindex="-1" aria-labelledby="member-{{ $key }}-name" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      <div class="modal-body">
        @include('partials.member-photo')
        <div class="tm-full">
          <p class="tm-group">{{ $group }}</p>
          <h2 id="member-{{ $key }}-name">{{ $person->name }}</h2>
          <p class="tm-role">{{ $person->role }}</p>
          @if($person->organization)<p class="tm-org">{{ $person->organization }}</p>@endif
          <p class="tm-full-bio">{{ $person->bio }}</p>
        </div>
      </div>
    </div>
  </div>
</div>
