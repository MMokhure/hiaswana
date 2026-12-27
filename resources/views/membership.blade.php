@extends('layouts.app')
@section('content')

<section class="page-hero section dark-background">
  <div class="container mt-5 py-5">
    <div class="row align-items-center">
      <div class="col-lg-8">
        <h1 class="display-5 fw-bold mb-3">{{ setting('page_membership_title','Join HIASWANA') }}</h1>
        <p class="lead">
          {{ setting('page_membership_subtitle','Connect with a growing community of health informatics professionals, students, and partners shaping digital health in Botswana.') }}
        </p>
      </div>
    </div>
  </div>
</section>

<!-- Benefits Section -->
<section class="section membership-benefits">
  <div class="container">
    <div class="membership-header text-center mb-5" data-aos="fade-up">
      <h2 class="membership-section-title">{{ setting('page_membership_benefits_heading','Why Become a Member?') }}</h2>
      <p class="membership-section-subtitle">{{ setting('page_membership_benefits_subtitle','Join a vibrant community dedicated to advancing digital health') }}</p>
    </div>

    <div class="row g-4">
      <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
        <div class="benefit-card">
          <div class="benefit-icon">
            <i class="bi bi-mortarboard-fill"></i>
          </div>
          <h3 class="benefit-title">{{ setting('page_membership_benefit1_title','Learning & Development') }}</h3>
          <p class="benefit-description">{{ setting('page_membership_benefit1_desc','Access to workshops, training sessions, and communities of practice') }}</p>
        </div>
      </div>

      <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
        <div class="benefit-card">
          <div class="benefit-icon">
            <i class="bi bi-people-fill"></i>
          </div>
          <h3 class="benefit-title">{{ setting('page_membership_benefit2_title','Networking') }}</h3>
          <p class="benefit-description">{{ setting('page_membership_benefit2_desc','Connect with peers across health, ICT, academia, and government') }}</p>
        </div>
      </div>

      <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
        <div class="benefit-card">
          <div class="benefit-icon">
            <i class="bi bi-briefcase-fill"></i>
          </div>
          <h3 class="benefit-title">{{ setting('page_membership_benefit3_title','Career Opportunities') }}</h3>
          <p class="benefit-description">{{ setting('page_membership_benefit3_desc','Contribute to working groups and national health informatics initiatives') }}</p>
        </div>
      </div>

      <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="400">
        <div class="benefit-card">
          <div class="benefit-icon">
            <i class="bi bi-star-fill"></i>
          </div>
          <h3 class="benefit-title">{{ setting('page_membership_benefit4_title','Visibility') }}</h3>
          <p class="benefit-description">{{ setting('page_membership_benefit4_desc','Showcase your work and projects in health informatics') }}</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Membership Categories Section -->
<section class="section light-background membership-categories">
  <div class="container">
    <div class="membership-header text-center mb-5" data-aos="fade-up">
      <h2 class="membership-section-title">{{ setting('page_membership_categories_heading','Membership Categories') }}</h2>
      <p class="membership-section-subtitle">{{ setting('page_membership_categories_subtitle','Choose the membership type that fits your profile') }}</p>
    </div>

    <div class="row g-4 justify-content-center">
      <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
        <div class="membership-category-card">
          <div class="category-icon">
            <i class="bi bi-person-badge-fill"></i>
          </div>
          <h3 class="category-title">{{ setting('page_membership_cat1_title','Individual Professional') }}</h3>
          <p class="category-description">{{ setting('page_membership_cat1_desc','For health informatics professionals, clinicians, technologists, and researchers working in the field.') }}</p>
          <ul class="category-features">
            <li><i class="bi bi-check-circle-fill"></i> Full access to events</li>
            <li><i class="bi bi-check-circle-fill"></i> Networking opportunities</li>
            <li><i class="bi bi-check-circle-fill"></i> Working group participation</li>
          </ul>
        </div>
      </div>

      <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
        <div class="membership-category-card featured">
          <div class="category-badge">Popular</div>
          <div class="category-icon">
            <i class="bi bi-mortarboard-fill"></i>
          </div>
          <h3 class="category-title">{{ setting('page_membership_cat2_title','Student / Early Career') }}</h3>
          <p class="category-description">{{ setting('page_membership_cat2_desc','For students and early-career professionals interested in health informatics and digital health.') }}</p>
          <ul class="category-features">
            <li><i class="bi bi-check-circle-fill"></i> Reduced membership fees</li>
            <li><i class="bi bi-check-circle-fill"></i> Mentorship programs</li>
            <li><i class="bi bi-check-circle-fill"></i> Student forums</li>
            <li><i class="bi bi-check-circle-fill"></i> Career guidance</li>
          </ul>
        </div>
      </div>

      <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
        <div class="membership-category-card">
          <div class="category-icon">
            <i class="bi bi-building"></i>
          </div>
          <h3 class="category-title">{{ setting('page_membership_cat3_title','Institutional') }}</h3>
          <p class="category-description">{{ setting('page_membership_cat3_desc','For organizations, institutions, and companies supporting health informatics initiatives.') }}</p>
          <ul class="category-features">
            <li><i class="bi bi-check-circle-fill"></i> Multiple member access</li>
            <li><i class="bi bi-check-circle-fill"></i> Partnership opportunities</li>
            <li><i class="bi bi-check-circle-fill"></i> Corporate visibility</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Application Form Section -->
<section class="section membership-form-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="membership-form-wrapper" data-aos="fade-up">
          <div class="form-header text-center mb-4">
            <h2 class="form-title">{{ setting('page_membership_form_heading','Apply for Membership') }}</h2>
            <p class="form-subtitle">{{ setting('page_membership_form_subtitle','Complete this form to apply. HIASWANA will review your application and contact you with next steps.') }}</p>
          </div>

          @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              {{ session('success') }}
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
          @endif

          @if($errors->any())
            <div class="alert alert-danger">
              <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
          @endif

          <div class="membership-form-card">
            <form action="{{ route('membership.store') }}" method="POST" class="membership-form" enctype="multipart/form-data">
              @csrf
              @include('partials.spam-guard')

              <div class="row g-4">
                {{-- Name & Surname --}}
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="name" class="form-label">
                      <i class="bi bi-person"></i> First Name <span class="required">*</span>
                    </label>
                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" required
                           value="{{ old('name') }}" placeholder="First name">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="surname" class="form-label">
                      <i class="bi bi-person"></i> Surname <span class="required">*</span>
                    </label>
                    <input type="text" id="surname" name="surname" class="form-control @error('surname') is-invalid @enderror" required
                           value="{{ old('surname') }}" placeholder="Last name">
                    @error('surname')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

                {{-- ID Number & Nationality --}}
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="identification_number" class="form-label">
                      <i class="bi bi-credit-card-2-front"></i> Identification Number <span class="required">*</span>
                    </label>
                    <input type="text" id="identification_number" name="identification_number"
                           class="form-control @error('identification_number') is-invalid @enderror" required
                           value="{{ old('identification_number') }}" placeholder="National ID or Passport number">
                    @error('identification_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="nationality" class="form-label">
                      <i class="bi bi-globe"></i> Nationality <span class="required">*</span>
                    </label>
                    <input type="text" id="nationality" name="nationality"
                           class="form-control @error('nationality') is-invalid @enderror" required
                           value="{{ old('nationality') }}" placeholder="e.g. Motswana">
                    @error('nationality')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

                {{-- Addresses --}}
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="residential_address" class="form-label">
                      <i class="bi bi-house"></i> Residential Address <span class="required">*</span>
                    </label>
                    <textarea id="residential_address" name="residential_address" rows="2"
                              class="form-control @error('residential_address') is-invalid @enderror" required
                              placeholder="Street, city, district">{{ old('residential_address') }}</textarea>
                    @error('residential_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="postal_address" class="form-label">
                      <i class="bi bi-mailbox"></i> Postal Address
                    </label>
                    <textarea id="postal_address" name="postal_address" rows="2"
                              class="form-control"
                              placeholder="P.O. Box or postal address">{{ old('postal_address') }}</textarea>
                    @error('postal_address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                  </div>
                </div>

                {{-- Contact Number & Email --}}
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="phone" class="form-label">
                      <i class="bi bi-telephone"></i> Contact Number <span class="required">*</span>
                    </label>
                    <input type="text" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" required
                           value="{{ old('phone') }}" placeholder="+267 xxxxxxxx">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="email" class="form-label">
                      <i class="bi bi-envelope"></i> Email Address <span class="required">*</span>
                    </label>
                    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" required
                           value="{{ old('email') }}" placeholder="your.email@example.com">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>

                {{-- Organisation & Category --}}
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="organisation" class="form-label">
                      <i class="bi bi-building"></i> Organisation / Institution
                    </label>
                    <input type="text" id="organisation" name="organization" class="form-control"
                           value="{{ old('organization') }}" placeholder="Your organization name">
                    @error('organization')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="category" class="form-label">
                      <i class="bi bi-tag"></i> Membership Category <span class="required">*</span>
                    </label>
                    <select id="category" name="category" class="form-select @error('category') is-invalid @enderror" required>
                      <option value="">Select a category</option>
                      @foreach(['Professional', 'Student', 'Associate', 'Institutional'] as $cat)
                        @php $fee = \App\Models\Member::feeForCategory($cat); @endphp
                        <option value="{{ $cat }}" {{ old('category') === $cat ? 'selected' : '' }}>
                          {{ $cat }}@if($fee > 0) &mdash; {{ \App\Models\Member::feeCurrency() }} {{ number_format($fee, 2) }} / {{ \App\Models\Member::periodYears() > 1 ? \App\Models\Member::periodYears() . ' years' : 'year' }}@endif
                        </option>
                      @endforeach
                    </select>
                    @error('category')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                  </div>
                </div>

                <div class="col-12">
                  <div class="form-group">
                    <label for="motivation" class="form-label">
                      <i class="bi bi-card-text"></i> Motivation / Areas of Interest
                    </label>
                    <textarea id="motivation" name="motivation" rows="4" class="form-control"
                              placeholder="Briefly describe your interest in health informatics and HIASWANA.">{{ old('motivation') }}</textarea>
                    @error('motivation')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                  </div>
                </div>

                <div class="col-12">
                  <div class="payment-info-box" id="payment">
                    <div class="payment-info-header">
                      <i class="bi bi-credit-card"></i>
                      <strong>Membership Fee Payment</strong>
                    </div>
                    <p class="payment-info-text">
                      {{ setting('page_membership_payment_info','After submitting this form, HIASWANA will email you payment details (bank transfer / mobile money) and confirm your membership once payment is received.') }}
                    </p>

                    @if(\App\Support\PayGate::enabled())
                    <div class="payment-online-section mt-3">
                      <a href="{{ route('pay.form') }}" class="btn btn-primary" style="background:#264A9D;border-color:#264A9D;">
                        <i class="bi bi-credit-card"></i> Pay Online Now by Card
                      </a>
                      <p class="form-text mt-2 mb-0">Submit your application first, then pay online using the same email address. Your payment is recorded automatically.</p>
                    </div>
                    @elseif(setting('payment_gateway_enabled', '1') === '1' && setting('payment_gateway_link'))
                    <div class="payment-online-section mt-3">
                      <a href="#" class="btn btn-primary" style="background:#264A9D;border-color:#264A9D;" data-bs-toggle="modal" data-bs-target="#paymentGatewayModal">
                        <i class="bi bi-credit-card"></i> Pay Online Now via {{ setting('payment_gateway_name', 'Payment Gateway') }}
                      </a>
                      @if(setting('payment_gateway_instructions'))
                        <p class="form-text mt-2 mb-0">{{ setting('payment_gateway_instructions') }}</p>
                      @endif
                    </div>
                    @endif

                    @if(setting('membership_bank_visible', '1') === '1')
                    <div class="payment-bank-details mt-3">
                      <h4 class="payment-bank-title"><i class="bi bi-bank"></i> {{ setting('membership_bank_section_title', 'Bank Details for Membership Payments and Donations') }}</h4>
                      <dl class="row mb-2">
                        <dt class="col-sm-4">Bank Name</dt>
                        <dd class="col-sm-8">{{ setting('membership_bank_name', 'First National Bank Botswana') }}</dd>
                        <dt class="col-sm-4">Account Name</dt>
                        <dd class="col-sm-8">{{ setting('membership_bank_account_name', 'HIASWANA') }}</dd>
                        <dt class="col-sm-4">Account Number</dt>
                        <dd class="col-sm-8">{{ setting('membership_bank_account_number', 'Please contact HIASWANA for the account number') }}</dd>
                        <dt class="col-sm-4">Branch Code</dt>
                        <dd class="col-sm-8">{{ setting('membership_bank_branch_code', 'Please contact HIASWANA') }}</dd>
                        <dt class="col-sm-4">Reference</dt>
                        <dd class="col-sm-8">{{ setting('membership_bank_reference_note', 'Use your Full Name + Phone Number as payment reference.') }}</dd>
                      </dl>
                      <p class="mb-0">{{ setting('membership_donation_note', 'For donations, use the same account details and include "Donation" in your transfer reference.') }}</p>
                    </div>
                    @endif

                    <div class="payment-upload-section mt-3">
                      <label for="payment_proof" class="form-label fw-semibold">
                        <i class="bi bi-upload"></i> Upload Proof of Payment (optional)
                      </label>
                      <input type="file" id="payment_proof" name="payment_proof"
                             class="form-control @error('payment_proof') is-invalid @enderror"
                             accept=".jpg,.jpeg,.png,.pdf">
                      <div class="form-text">Accepted formats: JPG, PNG, PDF (max 5MB). If you have already paid, upload your payment receipt here.</div>
                      @error('payment_proof')<div class="invalid-feedback">{{ $message }}</div>@enderror

                      <div class="row g-3 mt-1">
                        <div class="col-md-6">
                          <label for="payment_method" class="form-label">How did you pay?</label>
                          <select id="payment_method" name="payment_method" class="form-select @error('payment_method') is-invalid @enderror">
                            <option value="">Select (optional)</option>
                            @foreach(\App\Models\MembershipPayment::METHODS as $value => $label)
                              <option value="{{ $value }}" {{ old('payment_method') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                          </select>
                          @error('payment_method')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                          <label for="payment_reference" class="form-label">Payment reference</label>
                          <input type="text" id="payment_reference" name="payment_reference" maxlength="255"
                                 class="form-control @error('payment_reference') is-invalid @enderror"
                                 value="{{ old('payment_reference') }}" placeholder="Reference used when paying (optional)">
                          @error('payment_reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="col-12">
                  <div class="data-rights-box">
                    <h3 class="data-rights-title"><i class="bi bi-shield-lock"></i> Data Subject Rights Notice</h3>
                    <p class="mb-2">By submitting this application, you can request access, correction, deletion, objection, or restriction of processing of your personal data, subject to applicable law.</p>
                    <p class="mb-0">To exercise your rights, contact us via <a href="mailto:{{ setting('contact_email','info@hiaswana.co.bw') }}">{{ setting('contact_email','info@hiaswana.co.bw') }}</a> or visit our <a href="{{ route('privacy') }}">Privacy Notice</a>.</p>
                  </div>
                </div>

                <div class="col-12">
                  <div class="consent-box">
                    <div class="form-check mb-3">
                      <input class="form-check-input @error('consent_privacy') is-invalid @enderror" type="checkbox" id="consent_privacy" name="consent_privacy" value="1" {{ old('consent_privacy') ? 'checked' : '' }} required>
                      <label class="form-check-label" for="consent_privacy">
                        I have read and understood the <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Privacy Notice</a> and consent to the processing of my personal data for membership administration. <span class="required">*</span>
                      </label>
                      @error('consent_privacy')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-check">
                      <input class="form-check-input @error('consent_terms') is-invalid @enderror" type="checkbox" id="consent_terms" name="consent_terms" value="1" {{ old('consent_terms') ? 'checked' : '' }} required>
                      <label class="form-check-label" for="consent_terms">
                        I agree to the <a href="{{ route('terms') }}" target="_blank" rel="noopener">Terms of Use</a>. <span class="required">*</span>
                      </label>
                      @error('consent_terms')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                  </div>
                </div>

                <div class="col-12 text-center">
                  <button type="submit" class="btn-submit-membership">
                    <i class="bi bi-send"></i> Submit Membership Application
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

@endsection
