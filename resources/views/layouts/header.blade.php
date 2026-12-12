  <header id="header" class="header d-flex align-items-center fixed-top">
      <div class="header-container container-fluid container-xl position-relative d-flex align-items-center justify-content-between">

          <a href="{{ url('/') }}" class="logo d-flex align-items-center me-auto me-xl-0">
              <div class="logo-wrapper">
                <img src="{{ setting('site_logo') ? Storage::url(setting('site_logo')) : asset('assets/img/logo.png') }}" alt="HIASWANA - Health Informatics Association of Botswana logo" class="logo-img">
              </div>
              <div class="logo-text-wrapper d-none d-md-block">
                <h4 class="sitename">{{ setting('site_name','HIASWANA') }}</h4>
                <span class="logo-tagline">{{ setting('site_tagline','Health Informatics Association of Botswana') }}</span>
              </div>
          </a>

          <nav id="navmenu" class="navmenu" aria-label="Main menu">
              <ul>
                  <li><a href="{{ url('/') }}" class="nav-link"><i class="bi bi-house-door-fill d-xl-none"></i><span class="nav-text">Home</span></a></li>
                  <li><a href="{{ url('/membership') }}" class="nav-link"><i class="bi bi-people-fill d-xl-none"></i><span class="nav-text">Membership</span></a></li>
                  <li><a href="{{ url('/events') }}" class="nav-link"><i class="bi bi-calendar-event-fill d-xl-none"></i><span class="nav-text">Events</span></a></li>
                  <li><a href="{{ url('/team') }}" class="nav-link"><i class="bi bi-person-badge-fill d-xl-none"></i><span class="nav-text">Team</span></a></li>
                  <li><a href="{{ url('/publications') }}" class="nav-link"><i class="bi bi-journal-text d-xl-none"></i><span class="nav-text">Publications</span></a></li>
                    <li><a href="{{ url('/newsletter') }}" class="nav-link"><i class="bi bi-facebook d-xl-none"></i><span class="nav-text">Newsletter</span></a></li>
                  <li><a href="{{ url('/contact') }}" class="nav-link"><i class="bi bi-envelope-fill d-xl-none"></i><span class="nav-text">Contact</span></a></li>
                  <li class="d-xl-none nav-cta"><a href="{{ url('/membership') }}" class="nav-cta-btn"><i class="bi bi-person-plus-fill"></i><span class="nav-text">{{ setting('join_cta_label','Join HIASWANA') }}</span></a></li>
              </ul>
              <button type="button" class="mobile-nav-toggle d-xl-none bi bi-list" aria-label="Open menu" aria-controls="navmenu" aria-expanded="false"></button>
          </nav>

          <a class="btn-getstarted" href="{{ url('/membership') }}">{{ setting('join_cta_label','Join HIASWANA') }}</a>

      </div>
  </header>