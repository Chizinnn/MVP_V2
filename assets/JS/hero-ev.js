(function () {
  const boxSelfDrive = document.getElementById('serviceBoxSelfDrive');
  const boxChauffeur = document.getElementById('serviceBoxChauffeur');
  const navSelfDrive = document.getElementById('navTabSelfDrive');
  const navChauffeur = document.getElementById('navTabChauffeur');
  const panelSelfDrive = document.getElementById('panelBookJourney');
  const panelChauffeur = document.getElementById('panelChauffeurDrive');
  const quoteCard = document.getElementById('chauffeurQuoteCard');

  const BOX_ACTIVE = ['bg-white', 'text-slate-900', 'shadow-sm'];
  const BOX_INACTIVE = ['text-slate-300', 'hover:text-white'];
  const NAV_ACTIVE = ['text-white', 'border-b-2', 'border-emerald-500', 'pb-1', 'font-bold'];
  const NAV_INACTIVE = ['hover:text-white', 'transition-colors'];

  function swapClasses(el, addList, removeList) {
    if (!el) return;
    el.classList.remove(...removeList);
    el.classList.add(...addList);
  }

  function setActiveService(service, syncUrl) {
    const isSelfDrive = service !== 'chauffeur';

    if (panelSelfDrive) panelSelfDrive.classList.toggle('hidden', !isSelfDrive);
    if (panelChauffeur) panelChauffeur.classList.toggle('hidden', isSelfDrive);
    if (quoteCard) quoteCard.classList.toggle('hidden', isSelfDrive);

    if (boxSelfDrive) {
      boxSelfDrive.setAttribute('aria-selected', isSelfDrive ? 'true' : 'false');
      swapClasses(boxSelfDrive, isSelfDrive ? BOX_ACTIVE : BOX_INACTIVE, isSelfDrive ? BOX_INACTIVE : BOX_ACTIVE);
    }

    if (boxChauffeur) {
      boxChauffeur.setAttribute('aria-selected', !isSelfDrive ? 'true' : 'false');
      swapClasses(boxChauffeur, !isSelfDrive ? BOX_ACTIVE : BOX_INACTIVE, !isSelfDrive ? BOX_INACTIVE : BOX_ACTIVE);
    }

    if (navSelfDrive) {
      swapClasses(navSelfDrive, isSelfDrive ? NAV_ACTIVE : NAV_INACTIVE, isSelfDrive ? NAV_INACTIVE : NAV_ACTIVE);
    }
    if (navChauffeur) {
      swapClasses(navChauffeur, !isSelfDrive ? NAV_ACTIVE : NAV_INACTIVE, !isSelfDrive ? NAV_INACTIVE : NAV_ACTIVE);
    }

    if (syncUrl && window.history && window.history.replaceState) {
      const url = new URL(window.location.href);
      url.searchParams.set('service', isSelfDrive ? 'self_drive' : 'chauffeur');
      window.history.replaceState({}, '', url.toString());
    }
  }

  document.querySelectorAll('[data-service-trigger]').forEach(function (trigger) {
    trigger.addEventListener('click', function (event) {
      event.preventDefault();
      const targetService = trigger.getAttribute('data-service-trigger');
      setActiveService(targetService, true);
    });
  });

  // Flow 2: Self-Drive duration calculation, +30m ASAP & date validation
  const formSelfDrive = document.getElementById('formSelfDrive');
  if (formSelfDrive) {
    const pickupDateEl = formSelfDrive.querySelector('input[name="pickup_date"]');
    const pickupTimeEl = formSelfDrive.querySelector('input[name="pickup_time"]');
    const returnDateEl = formSelfDrive.querySelector('input[name="return_date"]');
    const returnTimeEl = formSelfDrive.querySelector('input[name="return_time"]');
    const durationBadge = document.getElementById('rentalDurationBadge');
    const btnAsap = document.getElementById('btnPickupAsap');
    const dateErrorEl = document.getElementById('selfDriveDateError');

    function toLocalDateStr(dt) {
      const y = dt.getFullYear();
      const m = String(dt.getMonth() + 1).padStart(2, '0');
      const d = String(dt.getDate()).padStart(2, '0');
      return y + '-' + m + '-' + d;
    }

    function toLocalTimeStr(dt) {
      const hh = String(dt.getHours()).padStart(2, '0');
      const mm = String(dt.getMinutes()).padStart(2, '0');
      return hh + ':' + mm;
    }

    function parseSchedule(dateStr, timeStr) {
      if (!dateStr || !timeStr) return null;
      const dt = new Date(dateStr + 'T' + timeStr + ':00');
      return Number.isNaN(dt.getTime()) ? null : dt;
    }

    function formatDurationLabel(totalMinutes) {
      const totalHours = Math.max(1, Math.round(totalMinutes / 60));
      if (totalHours < 24) {
        return totalHours + (totalHours === 1 ? ' Hour Rental (' : ' Hours Rental (') + totalHours + 'h)';
      }
      const days = Math.floor(totalHours / 24);
      const remHours = totalHours % 24;
      const dayLabel = days + (days === 1 ? ' Day' : ' Days');
      if (remHours === 0) {
        return dayLabel + ' Rental (' + totalHours + 'h)';
      }
      return dayLabel + ' ' + remHours + 'h Rental (' + totalHours + 'h)';
    }

    function updateRentalDuration() {
      const pickupDt = parseSchedule(pickupDateEl && pickupDateEl.value, pickupTimeEl && pickupTimeEl.value);
      const returnDt = parseSchedule(returnDateEl && returnDateEl.value, returnTimeEl && returnTimeEl.value);
      const diffMs = (pickupDt && returnDt) ? (returnDt.getTime() - pickupDt.getTime()) : 0;
      const isValid = diffMs > 0;

      if (durationBadge) {
        if (isValid) {
          durationBadge.classList.remove('bg-red-100', 'text-red-700');
          durationBadge.classList.add('bg-emerald-100', 'text-emerald-800');
          durationBadge.textContent = formatDurationLabel(diffMs / 60000);
        } else {
          durationBadge.classList.remove('bg-emerald-100', 'text-emerald-800');
          durationBadge.classList.add('bg-red-100', 'text-red-700');
          durationBadge.textContent = 'Invalid return time';
        }
      }

      if (isValid && dateErrorEl) {
        dateErrorEl.classList.add('hidden');
      }

      return isValid;
    }

    if (btnAsap) {
      btnAsap.addEventListener('click', function () {
        const asap = new Date(Date.now() + 30 * 60000);
        if (pickupDateEl) pickupDateEl.value = toLocalDateStr(asap);
        if (pickupTimeEl) pickupTimeEl.value = toLocalTimeStr(asap);

        const currentReturn = parseSchedule(returnDateEl && returnDateEl.value, returnTimeEl && returnTimeEl.value);
        if (!currentReturn || currentReturn.getTime() <= asap.getTime()) {
          const nextDay = new Date(asap.getTime() + 24 * 60 * 60000);
          if (returnDateEl) returnDateEl.value = toLocalDateStr(nextDay);
          if (returnTimeEl) returnTimeEl.value = toLocalTimeStr(nextDay);
        }

        updateRentalDuration();
      });
    }

    [pickupDateEl, pickupTimeEl, returnDateEl, returnTimeEl].forEach(function (el) {
      if (!el) return;
      el.addEventListener('input', updateRentalDuration);
      el.addEventListener('change', updateRentalDuration);
    });

    formSelfDrive.addEventListener('submit', function (event) {
      if (!updateRentalDuration()) {
        event.preventDefault();
        if (dateErrorEl) dateErrorEl.classList.remove('hidden');
        if (returnTimeEl) returnTimeEl.focus();
      }
    });

    updateRentalDuration();
  }
})();
