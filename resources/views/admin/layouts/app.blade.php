<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HIASWANA Admin – @yield('title', 'Dashboard')</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <style>
    :root { --sb-w: 260px; --sb-bg: #1a2e4a; --topbar-h: 58px; }
    html { -webkit-text-size-adjust: 100%; }
    body { background-color: #f4f6f9; overflow-x: hidden; }

    /* ── Sidebar: full height, links scroll inside, account + logout pinned at the bottom ── */
    .sidebar {
      position: fixed; top: 0; left: 0; bottom: 0;
      width: var(--sb-w); height: 100vh; height: 100dvh;
      background: var(--sb-bg); color: #c0cfe0;
      display: flex; flex-direction: column;
      z-index: 1040;
      transition: transform .28s ease;
    }
    .sidebar .brand {
      flex: 0 0 auto;
      display: flex; align-items: center; justify-content: space-between;
      height: var(--topbar-h); padding: 0 1rem 0 1.25rem;
      font-size: 1.05rem; font-weight: 700; color: #fff; text-decoration: none;
      border-bottom: 1px solid rgba(255,255,255,.1);
    }
    .sidebar .brand:hover { color: #fff; }
    .sidebar .sidebar-close { display: none; color: #c0cfe0; font-size: 1.5rem; line-height: 1; background: none; border: 0; padding: .25rem; }
    .sidebar .sidebar-nav {
      flex: 1 1 auto; min-height: 0;
      overflow-y: auto; overscroll-behavior: contain;
      padding: .5rem 0 1rem;
      scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.25) transparent;
    }
    .sidebar .sidebar-nav::-webkit-scrollbar { width: 6px; }
    .sidebar .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,.22); border-radius: 3px; }
    .sidebar .nav-link {
      color: #c0cfe0;
      padding: .55rem 1rem;
      border-radius: 6px;
      margin: 1px 10px;
      display: flex; align-items: center; gap: .65rem;
      font-size: .95rem;
    }
    .sidebar .nav-link i { font-size: 1.05rem; width: 1.25rem; text-align: center; flex-shrink: 0; }
    .sidebar .nav-link:hover { background: rgba(255,255,255,.08); color: #fff; }
    .sidebar .nav-link.active { background: rgba(71,196,242,.18); color: #fff; box-shadow: inset 3px 0 0 #47C4F2; }
    .sidebar .nav-link:focus-visible { outline: 2px solid #47C4F2; outline-offset: -2px; }
    .sidebar .nav-section {
      font-size: .68rem; text-transform: uppercase; letter-spacing: .08em;
      color: #6b8aaa; padding: .9rem 1.25rem .25rem;
    }
    .sidebar .sidebar-footer {
      flex: 0 0 auto;
      padding: .75rem 1rem calc(.75rem + env(safe-area-inset-bottom));
      border-top: 1px solid rgba(255,255,255,.1);
      background: rgba(0,0,0,.12);
    }
    .sidebar .sidebar-user { display: flex; align-items: center; gap: .6rem; color: #fff; text-decoration: none; min-width: 0; }
    .sidebar .sidebar-user .avatar {
      width: 34px; height: 34px; border-radius: 50%; flex-shrink: 0;
      background: #47C4F2; color: #0d1b3e; font-weight: 700;
      display: flex; align-items: center; justify-content: center;
    }
    .sidebar .sidebar-user .who { min-width: 0; line-height: 1.2; }
    .sidebar .sidebar-user .who small { color: #8fa6bf; display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sidebar .sidebar-user .who strong { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .9rem; }

    .sidebar-backdrop {
      position: fixed; inset: 0; background: rgba(10,20,35,.55);
      z-index: 1035; opacity: 0; visibility: hidden; transition: opacity .25s ease, visibility .25s;
    }

    /* ── Top bar ── */
    .topbar {
      background: #fff;
      border-bottom: 1px solid #e3e8ef;
      height: var(--topbar-h);
      padding: 0 2rem;
      margin-left: var(--sb-w);
      display: flex; align-items: center; gap: .75rem;
      position: sticky; top: 0; z-index: 1020;
    }
    .topbar .page-title { flex: 1 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sidebar-toggle { display: none; flex-shrink: 0; }

    .main-content { margin-left: var(--sb-w); padding: 2rem; min-width: 0; }
    .badge-pending { background-color: #ffc107; color:#000; }

    /* ── Content that adapts to any screen ── */
    .main-content img, .main-content video, .main-content iframe { max-width: 100%; }
    .main-content .table-responsive, .table-responsive-custom { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .main-content .card-header { flex-wrap: wrap; row-gap: .5rem; }
    .main-content .nav-tabs, .main-content .nav-pills { flex-wrap: nowrap; overflow-x: auto; overflow-y: hidden; scrollbar-width: thin; }
    .main-content .nav-tabs .nav-link, .main-content .nav-pills .nav-link { white-space: nowrap; }
    .main-content .pagination { flex-wrap: wrap; }
    .text-break-any { word-break: break-word; overflow-wrap: anywhere; }

    /* Laptops */
    @media (max-width: 1199.98px) {
      :root { --sb-w: 230px; }
      .main-content { padding: 1.5rem; }
      .topbar { padding: 0 1.5rem; }
    }

    /* Tablets and phones: the sidebar slides in from the menu button */
    @media (max-width: 991.98px) {
      .sidebar { width: min(290px, 86vw); transform: translateX(-100%); box-shadow: none; }
      body.sidebar-open .sidebar { transform: translateX(0); box-shadow: 0 0 40px rgba(0,0,0,.35); }
      body.sidebar-open .sidebar-backdrop { opacity: 1; visibility: visible; }
      body.sidebar-open { overflow: hidden; }
      .sidebar .sidebar-close { display: inline-flex; }
      .sidebar-toggle { display: inline-flex; }
      .topbar, .main-content { margin-left: 0; }
      .main-content { padding: 1.25rem; }
      .topbar { padding: 0 1rem; }
    }

    /* Phones */
    @media (max-width: 575.98px) {
      .main-content { padding: .85rem; }
      .topbar .user-name { display: none; }
      .main-content h5 { font-size: 1.05rem; }
      .main-content .card-body { padding: .9rem; }
      .main-content .table { font-size: .875rem; }
      .main-content > .d-flex, .main-content form.d-flex, .main-content .card-header.d-flex { flex-wrap: wrap; gap: .5rem; }
      .main-content .ms-auto.d-flex { margin-left: 0 !important; flex-wrap: wrap; }
      .main-content .btn-group { flex-wrap: wrap; }
      .error-code { font-size: 4rem !important; }
      .error-title { font-size: 1.4rem !important; }
      .error-actions { flex-direction: column; }
      .error-actions .btn { width: 100%; }
    }

    @media (prefers-reduced-motion: reduce) {
      .sidebar, .sidebar-backdrop { transition: none; }
    }
    @media print {
      .sidebar, .topbar, .sidebar-backdrop { display: none !important; }
      .main-content { margin: 0; padding: 0; }
    }
  </style>
  <link href="{{ asset('assets/css/modals.css') }}?v={{ @filemtime(public_path('assets/css/modals.css')) }}" rel="stylesheet">
  <link href="{{ asset('assets/css/admin.css') }}?v={{ @filemtime(public_path('assets/css/admin.css')) }}" rel="stylesheet">
  @stack('styles')
</head>
<body>

<div class="sidebar-backdrop" data-sidebar-close></div>

<!-- Sidebar -->
<aside class="sidebar" id="adminSidebar" aria-label="Admin menu">
  <div class="brand">
    <a href="{{ route('admin.dashboard') }}" class="text-white text-decoration-none"><i class="bi bi-hospital me-2"></i>HIASWANA CMS</a>
    <button type="button" class="sidebar-close" data-sidebar-close aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>

    <div class="nav-section">Content</div>
    <a href="{{ route('admin.events.index') }}" class="nav-link {{ request()->routeIs('admin.events*') ? 'active' : '' }}">
      <i class="bi bi-calendar-event"></i> Events
    </a>
    <a href="{{ route('admin.partners.index') }}" class="nav-link {{ request()->routeIs('admin.partners*') ? 'active' : '' }}">
      <i class="bi bi-building"></i> Partners
    </a>
    <a href="{{ route('admin.team.index') }}" class="nav-link {{ request()->routeIs('admin.team*') ? 'active' : '' }}">
      <i class="bi bi-people"></i> Team Members
    </a>
    <a href="{{ route('admin.publications.index') }}" class="nav-link {{ request()->routeIs('admin.publications*') ? 'active' : '' }}">
      <i class="bi bi-journal-text"></i> Publications
    </a>
    <a href="{{ route('admin.slides.index') }}" class="nav-link {{ request()->routeIs('admin.slides*') ? 'active' : '' }}">
      <i class="bi bi-images"></i> Slideshows
    </a>

    <div class="nav-section">Membership</div>
    <a href="{{ route('admin.members.index') }}" class="nav-link {{ request()->routeIs('admin.members.*') ? 'active' : '' }}">
      <i class="bi bi-person-check"></i> Applications
    </a>
    <a href="{{ route('admin.membershiplist.index') }}" class="nav-link {{ request()->routeIs('admin.membershiplist*') ? 'active' : '' }}">
      <i class="bi bi-card-list"></i> Membership List
    </a>
    <a href="{{ route('admin.broadcasts.index') }}" class="nav-link {{ request()->routeIs('admin.broadcasts*') ? 'active' : '' }}">
      <i class="bi bi-megaphone"></i> Broadcasts
    </a>
    <a href="{{ route('admin.letters.index') }}" class="nav-link {{ request()->routeIs('admin.letters*') ? 'active' : '' }}">
      <i class="bi bi-file-earmark-text"></i> Letters
    </a>
    <a href="{{ route('admin.email.index') }}" class="nav-link {{ request()->routeIs('admin.email.index','admin.email.create','admin.email.send') ? 'active' : '' }}">
      <i class="bi bi-envelope"></i> Email
    </a>
    <a href="{{ route('admin.meetings.index') }}" class="nav-link {{ request()->routeIs('admin.meetings*') ? 'active' : '' }}">
      <i class="bi bi-calendar-check"></i> Meetings &amp; AGM
    </a>
    <a href="{{ route('admin.documents.index') }}" class="nav-link {{ request()->routeIs('admin.documents*') ? 'active' : '' }}">
      <i class="bi bi-folder2-open"></i> Documents
    </a>
    <a href="{{ route('admin.committees.index') }}" class="nav-link {{ request()->routeIs('admin.committees*') ? 'active' : '' }}">
      <i class="bi bi-diagram-3"></i> Committees
    </a>

    <div class="nav-section">Finance</div>
    <a href="{{ route('admin.payments.index') }}" class="nav-link {{ request()->routeIs('admin.payments*') ? 'active' : '' }}">
      <i class="bi bi-cash-stack"></i> Payments
      @php($__pendingPayments = \App\Models\MembershipPayment::pending()->count())
      @if($__pendingPayments)<span class="badge bg-warning text-dark ms-auto">{{ $__pendingPayments }}</span>@endif
    </a>
    <a href="{{ route('admin.donations.index') }}" class="nav-link {{ request()->routeIs('admin.donations*') ? 'active' : '' }}">
      <i class="bi bi-gift"></i> Donations
    </a>
    <a href="{{ route('admin.finance.report') }}" class="nav-link {{ request()->routeIs('admin.finance*') ? 'active' : '' }}">
      <i class="bi bi-graph-up"></i> Income Report
    </a>

    <div class="nav-section">Site</div>
    <a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
      <i class="bi bi-sliders"></i> Site Settings
    </a>
    <a href="{{ route('admin.email.settings') }}" class="nav-link {{ request()->routeIs('admin.email.settings*') ? 'active' : '' }}">
      <i class="bi bi-envelope-at"></i> Email Settings
    </a>
    <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
      <i class="bi bi-people"></i> Users &amp; Access
    </a>
    <a href="{{ route('admin.system-check') }}" class="nav-link {{ request()->routeIs('admin.system-check') ? 'active' : '' }}">
      <i class="bi bi-heart-pulse"></i> System Check
    </a>
    <a href="{{ url('/') }}" target="_blank" class="nav-link">
      <i class="bi bi-box-arrow-up-right"></i> View Website
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="d-flex align-items-center gap-2">
      <a href="{{ route('admin.account') }}" class="sidebar-user flex-grow-1" title="My account &amp; security">
        <span class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <span class="who"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
      </a>
      <form method="POST" action="{{ route('admin.logout') }}" class="m-0">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-light text-nowrap" title="Log out">
          <i class="bi bi-box-arrow-right"></i><span class="ms-1">Log out</span>
        </button>
      </form>
    </div>
  </div>
</aside>

<!-- Topbar -->
<header class="topbar">
  <button type="button" class="sidebar-toggle btn btn-light border" aria-controls="adminSidebar" aria-expanded="false" aria-label="Open menu">
    <i class="bi bi-list fs-5"></i>
  </button>
  <div class="page-title fw-semibold text-muted">@yield('title', 'Dashboard')</div>
  <div class="dropdown">
    <button class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
      <i class="bi bi-person-circle"></i><span class="user-name ms-1">{{ auth()->user()->name }}</span>
      @if(auth()->user()->hasTwoFactor())<i class="bi bi-shield-check text-success ms-1" title="Two-factor on"></i>@endif
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
      <li><a class="dropdown-item" href="{{ route('admin.account') }}"><i class="bi bi-person-gear me-2"></i>My account &amp; security</a></li>
      <li><hr class="dropdown-divider"></li>
      <li><form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button></form></li>
    </ul>
  </div>
</header>

<!-- Main Content -->
<div class="main-content">
  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  @yield('content')
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('partials.confirm-modal')
<script src="{{ asset('assets/js/modals.js') }}?v={{ @filemtime(public_path('assets/js/modals.js')) }}"></script>
<script>
// Sidebar: open/close on small screens, keep the current page's link in view.
(function () {
  const body = document.body, sidebar = document.getElementById('adminSidebar');
  const toggle = document.querySelector('.sidebar-toggle');
  const mq = window.matchMedia('(max-width: 991.98px)');
  function setOpen(open) {
    body.classList.toggle('sidebar-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { const f = sidebar.querySelector('.nav-link.active') || sidebar.querySelector('.nav-link'); f && f.focus({ preventScroll: true }); }
  }
  toggle.addEventListener('click', () => setOpen(!body.classList.contains('sidebar-open')));
  document.querySelectorAll('[data-sidebar-close]').forEach(el => el.addEventListener('click', () => { setOpen(false); toggle.focus(); }));
  sidebar.querySelectorAll('.sidebar-nav a').forEach(a => a.addEventListener('click', () => { if (mq.matches) setOpen(false); }));
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && body.classList.contains('sidebar-open')) { setOpen(false); toggle.focus(); } });
  mq.addEventListener('change', e => { if (!e.matches) setOpen(false); });
  const nav = sidebar.querySelector('.sidebar-nav'), active = sidebar.querySelector('.nav-link.active');
  const top = active ? active.offsetTop - nav.offsetTop : 0;
  if (active && top + active.offsetHeight > nav.clientHeight) {
    nav.scrollTop = top - nav.clientHeight / 2;
  }

  // Any table not already inside a scroll wrapper gets one, so wide tables scroll
  // sideways on phones instead of stretching the page.
  document.querySelectorAll('.main-content table.table').forEach(function (t) {
    if (t.closest('.table-responsive, .table-responsive-custom, .modal')) return;
    const w = document.createElement('div');
    w.className = 'table-responsive';
    t.parentNode.insertBefore(w, t);
    w.appendChild(t);
  });
})();
</script>
<script>
// File preview helper - shows a preview when a file input changes
function previewImage(input, previewId) {
  const preview = document.getElementById(previewId);
  if (!preview) return;
  preview.innerHTML = '';
  const file = input.files && input.files[0];
  if (!file) return;
  if (file.type.startsWith('image/')) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const img = document.createElement('img');
      img.src = e.target.result;
      img.className = 'rounded border mt-1';
      img.style.maxHeight = '100px';
      img.style.maxWidth = '150px';
      img.style.objectFit = 'cover';
      preview.appendChild(img);
    };
    reader.readAsDataURL(file);
  } else {
    // For non-image files (PDF, DOC), show file icon with name
    const icon = document.createElement('div');
    icon.className = 'd-flex align-items-center gap-2 mt-1 p-2 bg-light rounded border';
    icon.innerHTML = '<i class="bi bi-file-earmark-text fs-3 text-primary"></i><div><div class="fw-semibold">' + file.name + '</div><div class="small text-muted">' + (file.size / 1024).toFixed(1) + ' KB</div></div>';
    preview.appendChild(icon);
  }
}
</script>
@stack('scripts')
</body>
</html>