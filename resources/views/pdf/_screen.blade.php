@if(!empty($screen))
<style>
  /* Shown inside the admin page: an A4 sheet on screen. */
  html { background: #eef1f5; }
  body { background: #fff; max-width: 210mm; margin: 0 auto; padding: 16mm 20mm 10mm; box-sizing: border-box; min-height: 297mm; position: relative; overflow: hidden; }
  .verify, .footer { position: static !important; margin-top: 30px; }
  .watermark { position: absolute !important; }
  @media (max-width: 600px) { body { padding: 8mm 7mm; font-size: 9.5pt; min-height: 0; } }
</style>
@endif
