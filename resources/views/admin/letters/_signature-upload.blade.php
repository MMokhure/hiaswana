{{-- Signature upload with a live preview. $current: data URI of the current signature, $key: unique id. --}}
<div class="sig-upload" data-sig-upload>
  <div class="sig-box" data-sig-box>
    <img src="{{ $current }}" alt="Signature" data-sig-img @unless($current) hidden @endunless>
    <span class="text-muted small" data-sig-empty @if($current) hidden @endif><i class="bi bi-pen me-1"></i>No signature</span>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
    <label class="btn btn-sm btn-outline-primary mb-0" for="sigFile{{ $key }}"><i class="bi bi-upload me-1"></i>{{ $current ? 'Upload a new signature' : 'Upload signature' }}</label>
    <input type="file" name="signature" id="sigFile{{ $key }}" accept="image/png,image/jpeg,image/webp" class="visually-hidden" data-sig-file>
    <span class="small text-muted" data-sig-name></span>
  </div>
  <div class="form-text">Sign on plain white paper with a dark pen, then take a clear photo or scan it (PNG or JPG, up to 4 MB). The paper background is removed automatically.</div>
</div>
@once
@push('styles')
<style>
  .sig-box { min-height: 92px; border: 1px dashed #cbd5e1; border-radius: .5rem; background: #fff; display: flex; align-items: center; justify-content: center; padding: .5rem; }
  .sig-box img { max-height: 80px; max-width: 100%; }
</style>
@endpush
@push('scripts')
<script>
document.addEventListener('change', function (e) {
  const input = e.target.closest('[data-sig-file]');
  if (!input) return;
  const wrap = input.closest('[data-sig-upload]'), img = wrap.querySelector('[data-sig-img]'), empty = wrap.querySelector('[data-sig-empty]');
  const file = input.files[0];
  wrap.querySelector('[data-sig-name]').textContent = file ? file.name : '';
  if (!file) return;
  const r = new FileReader();
  r.onload = () => { img.src = r.result; img.hidden = false; empty.hidden = true; wrap.dispatchEvent(new CustomEvent('signature:chosen', { bubbles: true })); };
  r.readAsDataURL(file);
});
</script>
@endpush
@endonce
