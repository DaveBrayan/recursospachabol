<div class="cart-backdrop" id="cartBackdrop" aria-hidden="true"></div>
<aside class="cart-drawer" id="cartDrawer" aria-label="Carrito de compras" aria-hidden="true">
  <div class="cart-drawer-header">
    <div class="cart-drawer-title">
      <span class="cart-drawer-icon"><i data-lucide="shopping-bag" aria-hidden="true"></i></span>
      <div>
        <h3>Tu Carrito</h3>
        <small id="cartDrawerSubtitle">0 recursos seleccionados</small>
      </div>
    </div>
    <button type="button" class="cart-drawer-close" id="cartDrawerClose" aria-label="Cerrar carrito">
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
  </div>

  <div class="cart-drawer-body" id="cartItemsContainer"></div>

  <div class="cart-drawer-footer">
    {{-- Cupón desplegable (oculto por defecto para mantener el carrito limpio) --}}
    <div class="coupon-accordion">
      <button type="button"
              class="coupon-toggle-btn"
              id="couponToggleBtn"
              aria-expanded="false"
              aria-controls="couponBody">
        <span class="coupon-toggle-left">
          <i data-lucide="ticket-percent" aria-hidden="true"></i>
          <span id="couponToggleText">¿Tienes un código de descuento?</span>
        </span>
        <i data-lucide="chevron-down" class="coupon-chevron" aria-hidden="true"></i>
      </button>

      <div class="coupon-body is-hidden" id="couponBody">
        <form class="coupon-box" id="couponForm" novalidate>
          <div class="coupon-row">
            <input type="text"
                   id="couponInput"
                   placeholder="Ej. PACHABOL10"
                   autocomplete="off"
                   aria-label="Código de descuento">
            <button type="submit" class="btn btn-secondary btn-sm" id="applyCouponBtn">
              Aplicar
            </button>
          </div>
          <div class="coupon-feedback is-hidden" id="couponFeedback" role="status" aria-live="polite"></div>
        </form>
      </div>
    </div>

    <div class="cart-summary">
      <div class="cart-summary-row">
        <span>Subtotal</span>
        <strong id="cartSubtotalDisplay">Bs. 0.00</strong>
      </div>
      <div class="cart-summary-row cart-summary-discount is-hidden" id="cartDiscountRow">
        <span id="cartDiscountLabel">Descuento</span>
        <div class="cart-discount-right">
          <strong id="cartDiscountAmount">- Bs. 0.00</strong>
          <button type="button" class="coupon-remove-btn" id="removeCouponBtn" aria-label="Quitar cupón" title="Quitar cupón">
            <i data-lucide="x" aria-hidden="true"></i>
          </button>
        </div>
      </div>
      <div class="cart-summary-row cart-summary-total">
        <span>Total a pagar</span>
        <strong id="cartTotalDisplay">Bs. 0.00</strong>
      </div>
    </div>

    <div class="cart-drawer-actions">
      <x-button variant="primary" size="md" class="btn-block" id="cartCheckoutBtn" icon="qr-code" iconRight="arrow-right">
        Ir a Pagar · Generar QR
      </x-button>
      <button type="button" class="btn btn-outline btn-md btn-block" id="cartWhatsappBtn">
        <i data-lucide="message-circle" aria-hidden="true"></i>
        <span>Consultar por WhatsApp</span>
      </button>
      <a href="{{ route('tienda') }}" class="btn btn-outline btn-md btn-block cart-continue-btn" id="cartContinueBtn">
        <i data-lucide="plus-circle" aria-hidden="true"></i>
        <span>Seguir Comprando</span>
        <i data-lucide="arrow-right" class="cart-continue-arrow" aria-hidden="true"></i>
      </a>
      <button type="button" class="cart-clear-btn" id="cartClearBtn">
        <i data-lucide="trash-2" aria-hidden="true"></i> Vaciar carrito
      </button>
    </div>
  </div>
</aside>
