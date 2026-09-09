@if(setting('payment_gateway_enabled', '1') === '1' && setting('payment_gateway_link'))
<div class="modal fade" id="paymentGatewayModal" tabindex="-1" aria-labelledby="paymentGatewayModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="border:0;border-radius:14px;overflow:hidden;">
      <div class="modal-header" style="background:#264A9D;border-bottom:3px solid #47C4F2;">
        <h5 class="modal-title text-white" id="paymentGatewayModalLabel">
          <i class="bi bi-credit-card-fill" style="color:#47C4F2;"></i>
          Pay Online Now &mdash; {{ setting('payment_gateway_name', 'Payment Gateway') }}
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body text-center py-4" style="background:#f2f8f9;">
        <i class="bi bi-shield-lock-fill" style="font-size:2.5rem;color:#264A9D;"></i>
        <p class="mt-3 mb-1 fw-semibold" style="color:#264A9D;">You'll be securely redirected to {{ setting('payment_gateway_name', 'Payment Gateway') }} to complete your payment.</p>
        @if(setting('payment_gateway_instructions'))
          <p class="small text-muted mb-0">{{ setting('payment_gateway_instructions') }}</p>
        @endif
      </div>
      <div class="modal-footer justify-content-between" style="background:#ffffff;">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <a href="{{ setting('payment_gateway_link') }}" target="_blank" rel="noopener noreferrer" class="btn fw-semibold" style="background:#47C4F2;color:#264A9D;">
          Continue to Secure Payment <i class="bi bi-box-arrow-up-right ms-1"></i>
        </a>
      </div>
    </div>
  </div>
</div>
@endif
