<section id="hero" class="hero section">
  {{-- For search engines and screen readers; the banner itself is photos only --}}
  <h1 class="visually-hidden">{{ setting('hero_title','Building a Connected, Data-Driven Health System') }}</h1>
  @include('partials.slideshow', ['slides' => $heroSlides, 'fallback' => ['bg-img.jpeg', 'P1.jpg', 'about.jpeg'], 'label' => 'HIASWANA in pictures', 'eager' => true, 'captions' => false])
  <nav class="quick-links" aria-label="Quick links">
    <div class="container">
      <a href="{{ url('/contact') }}">
        <span>{{ setting('hero_cta1_label','Get in touch') }}</span>
        <strong>{{ setting('contact_phone','+267 71 234 567') }}</strong>
      </a>
      <a href="{{ url('/events') }}">
        <span>{{ setting('hero_cta2_label','Community Activities') }}</span>
        <strong>{{ setting('hero_cta2_sub','Workshops & trainings, Conference, webinars, forums') }}</strong>
      </a>
      @if(setting('payment_gateway_enabled', '1') === '1' && setting('payment_gateway_link'))
      <a href="#" data-bs-toggle="modal" data-bs-target="#paymentGatewayModal">
        <span>Pay online</span>
        <strong>{{ setting('payment_gateway_name', 'Payment Gateway') }}</strong>
      </a>
      @endif
    </div>
  </nav>
</section>
