<section id="hero" class="hero section">
  {{-- For search engines and screen readers; the slides carry the visible wording --}}
  <h1 class="visually-hidden">{{ setting('hero_title','Building a Connected, Data-Driven Health System') }}</h1>
  @include('partials.slideshow', ['slides' => $heroSlides, 'fallback' => ['bg-img.jpeg', 'P1.jpg', 'about.jpeg'], 'label' => 'HIASWANA in pictures', 'eager' => true, 'full' => true])
  <nav class="quick-links" aria-label="Quick links">
    <a href="{{ url('/contact') }}">
      <i class="bi bi-telephone-fill" aria-hidden="true"></i>
      <span>{{ setting('hero_cta1_label','Get in touch') }} <strong>{{ setting('contact_phone','+267 71 234 567') }}</strong></span>
    </a>
    <a href="{{ url('/events') }}">
      <i class="bi bi-calendar-event-fill" aria-hidden="true"></i>
      <span>{{ setting('hero_cta2_label','Community Activities') }} <strong>{{ setting('hero_cta2_sub','Workshops & trainings, Conference, webinars, forums') }}</strong></span>
    </a>
    @if(setting('payment_gateway_enabled', '1') === '1' && setting('payment_gateway_link'))
    <a href="#" data-bs-toggle="modal" data-bs-target="#paymentGatewayModal">
      <i class="bi bi-credit-card-fill" aria-hidden="true"></i>
      <span>Pay online <strong>{{ setting('payment_gateway_name', 'Payment Gateway') }}</strong></span>
    </a>
    @endif
  </nav>
</section>
