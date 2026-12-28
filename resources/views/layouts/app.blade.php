<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>@hasSection('title')@yield('title') - {{ setting('site_name','HIASWANA') }}@else{{ setting('site_name','HIASWANA') }} - {{ setting('site_tagline','Health Informatics Association of Botswana') }}@endif</title>
  <meta name="description" content="{{ setting('site_description') }}">
  <meta name="keywords" content="{{ setting('site_keywords','health informatics, digital health, Botswana') }}">

  <!-- Favicons -->
  @php $favicon = setting('site_favicon'); @endphp
  <link href="{{ $favicon ? Storage::url($favicon) : asset('assets/img/favicon.png') }}" rel="icon">
  <link href="{{ $favicon ? Storage::url($favicon) : asset('assets/img/apple-touch-icon.png') }}" rel="apple-touch-icon">

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com" rel="preconnect">
  <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Lato:ital,wght@0,100;0,300;0,400;0,700;0,900;1,100;1,300;1,400;1,700;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">

  <!-- Vendor CSS Files -->
  <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/css/modals.css') }}?v={{ @filemtime(public_path('assets/css/modals.css')) }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/aos/aos.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/swiper/swiper-bundle.min.css') }}" rel="stylesheet">
  <link href="{{ asset('assets/vendor/glightbox/css/glightbox.min.css') }}" rel="stylesheet">
  <!-- Main CSS File -->
  <link href="{{ asset('assets/css/main.css') }}?v={{ filemtime(public_path('assets/css/main.css')) }}" rel="stylesheet">
  <link href="{{ asset('assets/css/theme.css') }}?v={{ @filemtime(public_path('assets/css/theme.css')) }}" rel="stylesheet">

</head>

<body class="index-page">

  @include('layouts.header')

  <main class="main">
    @yield('content')

    </main>
  @include('layouts.footer')
  @include('layouts.scripts')
  @include('partials.confirm-modal')
  @include('partials.payment-modal')
  <script src="{{ asset('assets/js/modals.js') }}?v={{ @filemtime(public_path('assets/js/modals.js')) }}"></script>
</body>

</html>