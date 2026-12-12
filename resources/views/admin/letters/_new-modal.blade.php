{{-- "New letter" pop-up: pick a template (and, from a member's page, the member is already set). --}}
<div class="modal fade" id="newLetterModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <form method="GET" action="{{ route('admin.letters.create') }}" class="modal-content">
      @isset($forMember)<input type="hidden" name="member" value="{{ $forMember->id }}">@endisset
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-file-earmark-text me-1"></i>New letter{{ isset($forMember) ? ' to ' . $forMember->full_name : '' }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted">Choose what kind of letter to write. You can change every word before issuing it.</p>
        <div class="row g-2">
          @foreach($templates as $i => $t)
          <div class="col-md-6">
            <input type="radio" class="btn-check" name="template" id="tpl{{ $t->id }}" value="{{ $t->id }}" @checked($i === 0)>
            <label class="btn btn-outline-primary w-100 text-start h-100 p-3" for="tpl{{ $t->id }}">
              <span class="fw-semibold d-block">{{ $t->name }} @if($t->for_members)<span class="badge bg-info-subtle text-info-emphasis fw-normal ms-1">Member</span>@endif</span>
              <span class="small opacity-75">{{ $t->description }}</span>
            </label>
          </div>
          @endforeach
        </div>
      </div>
      <div class="modal-footer">
        <a href="{{ route('admin.letters.templates.index') }}" class="btn btn-link me-auto">Manage templates</a>
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary">Continue <i class="bi bi-arrow-right ms-1"></i></button>
      </div>
    </form>
  </div>
</div>
