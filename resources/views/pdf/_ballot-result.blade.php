@php($res = $ballot->results())
<div style="margin-bottom:12px; page-break-inside: avoid;">
  @if(! empty($heading))<h3>{{ $heading }}</h3>@endif
  <div><strong>{{ $ballot->title }}</strong>
    <span class="muted">({{ $ballot->kind === 'election' ? 'Election, ' . $ballot->maxChoices() . ' seat' . ($ballot->maxChoices() > 1 ? 's' : '') : (\App\Models\Ballot::THRESHOLDS[$ballot->threshold] ?? '') }})</span></div>
  @if($ballot->description)<div class="muted" style="font-size:8.5pt">{{ $ballot->description }}</div>@endif
  <table class="grid result" style="width:80%; margin-top:4px">
    <thead><tr><th>{{ $ballot->kind === 'election' ? 'Candidate' : 'Option' }}</th><th style="text-align:right">Online / proxy</th><th style="text-align:right">In the room</th><th style="text-align:right">Total</th>@if($ballot->kind === 'election')<th></th>@endif</tr></thead>
    <tbody>
    @foreach($res['rows'] as $r)
      <tr>
        <td>{{ $r['option']->label }}</td>
        <td style="text-align:right">{{ $r['online'] }}</td>
        <td style="text-align:right">{{ $r['manual'] }}</td>
        <td style="text-align:right"><strong>{{ $r['total'] }}</strong></td>
        @if($ballot->kind === 'election')<td>@if(! empty($r['elected']))<span class="ok">Elected</span>@endif</td>@endif
      </tr>
    @endforeach
    </tbody>
  </table>
  <div style="margin-top:3px"><strong class="{{ $res['passed'] === false || $res['tie'] ? 'bad' : 'ok' }}">{{ $res['outcome'] }}</strong>
    <span class="muted">· {{ $res['voters'] }} online/proxy voter{{ $res['voters'] === 1 ? '' : 's' }}</span></div>
</div>
