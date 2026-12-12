<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Membership List</title>
@include('pdf._styles')
<style>
  @page { margin: 12mm 10mm 16mm 10mm; }
  .pfoot { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7pt; color: #6b7280; }
  .pfoot .num:after { content: "Page " counter(page); }
</style>
</head><body>
<div class="pfoot"><table width="100%"><tr>
  <td>Confidential: contains personal data. Handle under the HIASWANA Privacy Notice.</td>
  <td align="right"><span class="num"></span></td>
</tr></table></div>

<table class="brand-bar" width="100%"><tr>
  <td width="110">@if($logo)<img src="{{ $logo }}" height="40">@endif</td>
  <td>
    <h2>{{ setting('doc_org_name', 'HIASWANA') }}</h2>
    <div class="muted">Membership Register{{ $filterLabel ? ' — ' . $filterLabel : '' }}</div>
  </td>
  <td align="right" class="muted">
    Generated {{ now()->format('d M Y H:i') }}<br>
    {{ $members->count() }} member{{ $members->count() === 1 ? '' : 's' }} &middot; {{ $activeCount }} in good standing
  </td>
</tr></table>

<table class="grid">
  <thead><tr>
    <th>#</th><th>Membership No.</th><th>Name</th><th>ID / Passport</th><th>Nationality</th>
    <th>Contact</th><th>Email</th><th>Category</th><th>Organisation</th><th>Approved</th><th>Valid Until</th><th>Standing</th>
  </tr></thead>
  <tbody>
  @forelse($members as $i => $m)
    <tr>
      <td>{{ $i + 1 }}</td>
      <td><strong>{{ $m->membership_number }}</strong></td>
      <td>{{ $m->full_name }}</td>
      <td>{{ $m->identification_number ?: '—' }}</td>
      <td>{{ $m->nationality ?: '—' }}</td>
      <td>{{ $m->phone ?: '—' }}</td>
      <td>{{ $m->email }}</td>
      <td>{{ $m->category }}</td>
      <td>{{ $m->organization ?: '—' }}</td>
      <td>{{ $m->approved_at?->format('d M Y') ?? '—' }}</td>
      <td>{{ $m->membership_expires_at?->format('d M Y') ?? '—' }}</td>
      <td>
        @if($m->isMembershipActive())<span class="ok">Good</span>
        @elseif($m->membership_expires_at)<span class="bad">Expired</span>
        @else<span class="bad">Unpaid</span>@endif
      </td>
    </tr>
  @empty
    <tr><td colspan="12" align="center" class="muted">No approved members found.</td></tr>
  @endforelse
  </tbody>
</table>


</body></html>
