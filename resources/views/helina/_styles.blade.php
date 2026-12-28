<style>
  .hl-intro { display: flex; flex-wrap: wrap; gap: 1.25rem 2rem; align-items: center; justify-content: space-between; margin-bottom: 1.75rem; }
  .hl-intro p { margin: 0; max-width: 46rem; color: #475569; }
  .hl-stats { display: flex; gap: 1.5rem; flex-wrap: wrap; }
  .hl-stat strong { display: block; font-size: 1.6rem; line-height: 1.1; color: #264A9D; }
  .hl-stat span { font-size: .8rem; color: #64748b; text-transform: uppercase; letter-spacing: .04em; }
  .hl-tools { position: sticky; top: 76px; z-index: 5; background: #fff; padding: .75rem 0; border-bottom: 1px solid #e2e8f0; margin-bottom: 1.25rem; }
  .hl-tools .form-control, .hl-tools .form-select { border-radius: 10px; }
  .hl-count { font-size: .9rem; color: #64748b; }
  .hl-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 1.1rem; }
  .hl-card { display: flex; flex-direction: column; border: 1px solid #e2e8f0; border-radius: 14px; padding: 1.15rem 1.2rem; background: #fff; transition: box-shadow .15s, border-color .15s, transform .15s; }
  .hl-card:hover { border-color: #b9c8ea; box-shadow: 0 8px 24px rgba(38,74,157,.10); transform: translateY(-2px); }
  .hl-num { font-size: .75rem; font-weight: 700; color: #fff; background: #264A9D; border-radius: 6px; padding: .1rem .45rem; }
  .hl-country { font-size: .78rem; color: #264A9D; background: #eef3fc; border-radius: 999px; padding: .15rem .6rem; white-space: nowrap; }
  .hl-card h3 { font-size: 1.02rem; line-height: 1.35; margin: .65rem 0 .4rem; }
  .hl-card h3 a { color: #0f172a; text-decoration: none; }
  .hl-card h3 a::after { content: ""; position: absolute; inset: 0; }
  .hl-card { position: relative; }
  .hl-authors { font-size: .86rem; color: #475569; font-style: italic; margin-bottom: .5rem; }
  .hl-excerpt { font-size: .88rem; color: #64748b; margin-bottom: .75rem; flex: 1; }
  .hl-kws { display: flex; flex-wrap: wrap; gap: .35rem; }
  .hl-kw { position: relative; z-index: 1; font-size: .75rem; border: 1px solid #d5e9d2; background: #f3faf2; color: #3f7d3a; border-radius: 999px; padding: .12rem .55rem; cursor: pointer; text-decoration: none; }
  .hl-kw:hover { background: #e2f3df; color: #2f6a2b; }
  .hl-empty { text-align: center; color: #64748b; padding: 3rem 0; }
  .hl-meta dt { font-size: .75rem; text-transform: uppercase; letter-spacing: .05em; color: #64748b; font-weight: 600; }
  .hl-meta dd { margin-bottom: .9rem; }
  .hl-abstract p { text-align: justify; line-height: 1.75; font-size: 1.02rem; color: #1e293b; }
  .hl-pager a { display: block; border: 1px solid #e2e8f0; border-radius: 12px; padding: .75rem 1rem; text-decoration: none; height: 100%; }
  .hl-pager a:hover { border-color: #b9c8ea; background: #f8fafc; }
  .hl-pager small { color: #64748b; display: block; }
  @media (max-width: 767.98px) { .hl-tools { position: static; } }
  @media (max-width: 575.98px) { .hl-grid { grid-template-columns: 1fr; } }
</style>
