<!-- ========================================================
     15% FIRST ONLINE BOOKING OFFER MODAL (PRESENTER LEFT + BANNER RIGHT)
     ======================================================== -->
<div
  id="offerPromoModal"
  class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4"
  role="dialog"
  aria-modal="true"
  aria-labelledby="offerPromoModalTitle"
>
  <div class="relative w-full max-w-3xl flex flex-col sm:flex-row items-center justify-center gap-4 sm:gap-2">
    <!-- Left: Presenter Image -->
    <div class="hidden sm:flex items-end justify-center shrink-0 w-52 md:w-60 select-none pointer-events-none">
      <img
        src="assets/images/offer-presenter.png"
        alt="First Online Booking 15% Off"
        class="w-full h-auto max-h-[340px] object-contain drop-shadow-[0_18px_28px_rgba(0,0,0,0.45)]"
      />
    </div>

    <!-- Right: Promo Banner (Cream Top + Deep Green Bottom) -->
    <div class="w-full max-w-md rounded-2xl overflow-hidden shadow-2xl border border-emerald-950/30 sm:-translate-y-4">
      <!-- Top Cream Strip -->
      <div class="bg-[#FDF2D0] px-6 py-4 flex items-center justify-between gap-4">
        <p class="font-serif text-lg sm:text-xl font-bold text-[#064E3B] tracking-tight">
          First Online Booking Only
        </p>
        <button
          type="button"
          id="btnCloseOfferPromoModal"
          class="w-8 h-8 rounded-full bg-[#064E3B]/10 hover:bg-[#064E3B]/20 text-[#064E3B] flex items-center justify-center text-sm font-bold shrink-0 cursor-pointer transition"
          aria-label="Close offer modal"
        >
          ✕
        </button>
      </div>

      <!-- Bottom Deep Green Block -->
      <div class="bg-[#064E3B] px-6 py-7 space-y-5">
        <div class="space-y-1.5">
          <h2 id="offerPromoModalTitle" class="text-5xl sm:text-6xl font-extrabold text-[#FDF2D0] tracking-tight leading-none">
            15% OFF
          </h2>
          <p class="text-base sm:text-lg font-medium text-[#FDF2D0]/95">
            Auto-applied on your first online ride!
          </p>
        </div>

        <!-- CTA + Horizontal Accent Line (matching reference layout) -->
        <div class="flex items-center gap-0 pt-1">
          <a
            href="booking.php?step=1"
            class="px-5 py-2.5 bg-[#FDF2D0] hover:bg-white text-[#064E3B] font-extrabold text-sm tracking-tight transition shrink-0"
          >
            Book Online Now
          </a>
          <div class="flex items-center flex-1 min-w-[40px]" aria-hidden="true">
            <span class="w-2.5 h-2.5 rounded-full bg-[#34D399] -ml-1 shrink-0"></span>
            <span class="h-[2px] w-full bg-[#34D399]/70"></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  const modal = document.getElementById('offerPromoModal');
  if (!modal) return;

  const openButtons = document.querySelectorAll('#btnSpecialOffersPromo, [data-open-offer-modal]');
  const closeBtn = document.getElementById('btnCloseOfferPromoModal');

  function openOfferModal(e) {
    if (e) e.preventDefault();
    modal.classList.remove('hidden');
  }

  function closeOfferModal() {
    modal.classList.add('hidden');
  }

  openButtons.forEach((btn) => btn.addEventListener('click', openOfferModal));
  if (closeBtn) closeBtn.addEventListener('click', closeOfferModal);

  modal.addEventListener('click', (e) => {
    if (e.target === modal || e.target === modal.firstElementChild) {
      closeOfferModal();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
      closeOfferModal();
    }
  });
})();
</script>
