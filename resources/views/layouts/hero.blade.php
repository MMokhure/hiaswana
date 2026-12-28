<section id="hero" class="hero section dark-background">
  <div class="container hero-split">
    <div class="hero-copy">
      <h1>{{ setting('hero_title','Building a Connected, Data-Driven Health System') }}</h1>
      <p class="hero-lead">{{ setting('hero_description','We bring together clinicians, technologists, academics, and policymakers to strengthen digital health and health information systems across Botswana.') }}</p>
    </div>
    <div class="hero-show">
      @include('partials.slideshow', ['slides' => $heroSlides, 'fallback' => ['bg-img.jpeg', 'P1.jpg', 'about.jpeg'], 'label' => 'HIASWANA in pictures', 'eager' => true])
    </div>
    <div class="hero-cta-cards">
      <a href="{{ url('/contact') }}" class="hero-cta-card">
        <div class="cta-card-icon">
          <i class="bi bi-telephone-fill"></i>
        </div>
        <div class="cta-card-content">
          <span class="cta-card-label">{{ setting('hero_cta1_label','Get in touch') }}</span>
          <strong class="cta-card-value">{{ setting('contact_phone','+267 71 234 567') }}</strong>
        </div>
        <div class="cta-card-arrow">
          <i class="bi bi-arrow-right"></i>
        </div>
      </a>
      <a href="{{ url('/events') }}" class="hero-cta-card">
        <div class="cta-card-icon">
          <i class="bi bi-calendar-event-fill"></i>
        </div>
        <div class="cta-card-content">
          <span class="cta-card-label">{{ setting('hero_cta2_label','Community Activities') }}</span>
          <strong class="cta-card-value">{{ setting('hero_cta2_sub','Workshops & trainings, Conference, webinars, forums') }}</strong>
        </div>
        <div class="cta-card-arrow">
          <i class="bi bi-arrow-right"></i>
        </div>
      </a>
      @if(setting('payment_gateway_enabled', '1') === '1' && setting('payment_gateway_link'))
      <a href="#" class="hero-cta-card" data-bs-toggle="modal" data-bs-target="#paymentGatewayModal">
        <div class="cta-card-icon">
          <i class="bi bi-credit-card-fill"></i>
        </div>
        <div class="cta-card-content">
          <span class="cta-card-label">Pay Online Now</span>
          <strong class="cta-card-value">{{ setting('payment_gateway_name', 'Payment Gateway') }}</strong>
        </div>
        <div class="cta-card-arrow">
          <i class="bi bi-arrow-right"></i>
        </div>
      </a>
      @endif
    </div>
  </div>
</section>
