@if(!empty($screen))
<style>
  /* Shown inside the admin page: an A4 sheet on screen. */
  html { background: #eef1f5; }
  body { background: #fff; max-width: 210mm; margin: 0 auto; padding: 16mm 20mm 10mm; box-sizing: border-box; min-height: 297mm; position: relative; overflow: hidden; }
  .verify, .footer { position: static !important; margin-top: 30px; }
  .watermark { position: absolute !important; }
  .lh-ribbon { position: absolute !important; top: 0 !important; right: 0 !important; left: auto !important; }
  body { padding-top: 14mm !important; padding-left: 22mm !important; padding-right: 22mm !important; }
  @media (max-width: 600px) { body { padding: 12mm 7mm 8mm !important; font-size: 9.5pt; min-height: 0; } .lh-logo img { height: 15mm; } .lh-ribbon, .lh-ribbon img { width: 40mm !important; height: 5.3mm !important; } }
</style>
@endif
