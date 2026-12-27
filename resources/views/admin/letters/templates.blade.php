@extends('admin.layouts.app')
@section('title', 'Letter Templates')

@section('content')
@if($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="d-flex align-items-center flex-wrap gap-2 mb-3">
  <a href="{{ route('admin.letters.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i></a>
  <div>
    <h5 class="fw-semibold mb-0">Letter templates</h5>
    <div class="small text-muted">Standard wording you can start a letter from. Changing a template does not change letters already written.</div>
  </div>
  <button class="btn btn-sm btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#tplNew"><i class="bi bi-plus-lg me-1"></i>New template</button>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light"><tr><th class="ps-3">Template</th><th class="d-none d-md-table-cell">For</th><th>Used</th><th>Status</th><th class="text-end pe-3"></th></tr></thead>
      <tbody>
      @foreach($templates as $t)
        <tr class="{{ $t->is_active ? '' : 'text-muted' }}">
          <td class="ps-3"><div class="fw-semibold">{{ $t->name }}</div><div class="small text-muted">{{ $t->description }}</div></td>
          <td class="small d-none d-md-table-cell">{{ $t->for_members ? 'Members' : 'Anyone' }}</td>
          <td class="small">{{ $t->letters_count }}</td>
          <td>@if($t->is_active)<span class="badge bg-success-subtle text-success-emphasis">Active</span>@else<span class="badge bg-secondary">Hidden</span>@endif</td>
          <td class="text-end pe-3 text-nowrap">
            <a href="{{ route('admin.letters.create', ['template' => $t->id]) }}" class="btn btn-sm btn-outline-primary">Use</a>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#tpl{{ $t->id }}"><i class="bi bi-pencil"></i></button>
            <form method="POST" action="{{ route('admin.letters.templates.destroy', $t) }}" class="d-inline" data-confirm="Delete the template “{{ $t->name }}”? Letters already written from it keep their text.">
              @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>

@foreach($templates->push(new \App\Models\LetterTemplate(['is_active' => true, 'for_members' => false])) as $t)
<div class="modal fade" id="{{ $t->exists ? 'tpl' . $t->id : 'tplNew' }}" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <form method="POST" action="{{ $t->exists ? route('admin.letters.templates.update', $t) : route('admin.letters.templates.store') }}" class="modal-content">
      @csrf @if($t->exists) @method('PUT') @endif
      <div class="modal-header"><h5 class="modal-title"><i class="bi bi-files"></i>{{ $t->exists ? 'Edit ' . $t->name : 'New template' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label small fw-semibold">Name</label><input name="name" class="form-control" required value="{{ $t->name }}"></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">Short description</label><input name="description" class="form-control" value="{{ $t->description }}"></div>
          <div class="col-12"><label class="form-label small fw-semibold">Subject</label><input name="subject" class="form-control" value="{{ $t->subject }}"></div>
          <div class="col-12"><label class="form-label small fw-semibold">Text</label>@include('admin.letters._editor', ['name' => 'body', 'value' => \App\Support\RichText::toHtml($t->body), 'height' => 260, 'placeholder' => 'Standard wording for this template…'])
            <div class="form-text">Placeholders: @foreach($placeholders as $ph => $d)<code title="{{ $d }}">{{ $ph }}</code> @endforeach</div></div>
          <div class="col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="for_members" value="1" id="fm{{ $t->id ?? 'n' }}" @checked($t->for_members)><label class="form-check-label small" for="fm{{ $t->id ?? 'n' }}">Written to a member</label></div></div>
          <div class="col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ia{{ $t->id ?? 'n' }}" @checked($t->is_active)><label class="form-check-label small" for="ia{{ $t->id ?? 'n' }}">Show in the template list</label></div></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save template</button></div>
    </form>
  </div>
</div>
@endforeach
@endsection
