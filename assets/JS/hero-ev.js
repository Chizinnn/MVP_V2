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

  // User account dropdown on header
  const userMenuBtn = document.getElementById('userMenuButton');
  const userMenuDropdown = document.getElementById('userMenuDropdown');
  if (userMenuBtn && userMenuDropdown) {
    userMenuBtn.addEventListener('click', function (event) {
      event.stopPropagation();
      userMenuDropdown.classList.toggle('hidden');
    });

    userMenuDropdown.addEventListener('click', function (event) {
      event.stopPropagation();
    });

    document.addEventListener('click', function () {
      userMenuDropdown.classList.add('hidden');
    });
  }

  // Flow 2: Self-Drive 2-Month Calendar Modal + Time Selectors
  const formSelfDrive = document.getElementById('formSelfDrive');
  if (formSelfDrive) {
    const hiddenPickupDate = document.getElementById('inputPickupDate');
    const hiddenPickupTime = document.getElementById('inputPickupTime');
    const hiddenReturnDate = document.getElementById('inputReturnDate');
    const hiddenReturnTime = document.getElementById('inputReturnTime');

    const chaufPickupDate = document.getElementById('chaufPickupDate');
    const chaufPickupTime = document.getElementById('chaufPickupTime');
    const chaufReturnDate = document.getElementById('chaufReturnDate');
    const chaufReturnTime = document.getElementById('chaufReturnTime');

    const modalEl = document.getElementById('rentalTimeModal');
    const closeBtn = document.getElementById('btnCloseRentalModal');
    const applyBtn = document.getElementById('btnApplyRentalTime');
    const applyAndSearchBtn = document.getElementById('btnApplyAndSearch');
    const prevBtn = document.getElementById('btnCalPrev');
    const nextBtn = document.getElementById('btnCalNext');
    const calContainer = document.getElementById('calendarMonthsContainer');
    const modalPickupTime = document.getElementById('modalPickupTime');
    const modalReturnTime = document.getElementById('modalReturnTime');
    const summaryTextEl = document.getElementById('modalSummaryText');
    const durationBadge = document.getElementById('rentalDurationBadge');
    const btnAsap = document.getElementById('btnPickupAsap');
    const dateErrorEl = document.getElementById('selfDriveDateError');

    const CHAUF_TAB_ACTIVE = ['bg-white', 'text-slate-950', 'font-extrabold'];
    const CHAUF_TAB_INACTIVE = ['text-slate-300', 'hover:text-white', 'hover:bg-slate-800'];
    const inputChauffeurType = document.getElementById('inputChauffeurType');

    document.querySelectorAll('[data-chauffeur-tab]').forEach(function (tabBtn) {
      tabBtn.addEventListener('click', function () {
        const selectedType = tabBtn.getAttribute('data-chauffeur-tab') || 'airport';
        if (inputChauffeurType) inputChauffeurType.value = selectedType;

        document.querySelectorAll('[data-chauffeur-tab]').forEach(function (otherBtn) {
          const isCurrent = otherBtn === tabBtn;
          swapClasses(otherBtn, isCurrent ? CHAUF_TAB_ACTIVE : CHAUF_TAB_INACTIVE, isCurrent ? CHAUF_TAB_INACTIVE : CHAUF_TAB_ACTIVE);
        });
      });
    });

    const MONTH_NAMES = [
      'January', 'February', 'March', 'April', 'May', 'June',
      'July', 'August', 'September', 'October', 'November', 'December'
    ];
    const WEEKDAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    function toLocalDateStr(dt) {
      const y = dt.getFullYear();
      const m = String(dt.getMonth() + 1).padStart(2, '0');
      const d = String(dt.getDate()).padStart(2, '0');
      return y + '-' + m + '-' + d;
    }

    function formatShortDate(dt) {
      const d = String(dt.getDate()).padStart(2, '0');
      const m = String(dt.getMonth() + 1).padStart(2, '0');
      return d + '/' + m;
    }

    function parseDateOnly(str) {
      const parts = (str || '').split('-');
      if (parts.length !== 3) return null;
      return new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    }

    function stripTime(dt) {
      return new Date(dt.getFullYear(), dt.getMonth(), dt.getDate());
    }

    function combineDateTime(dateObj, timeStr) {
      if (!dateObj || !timeStr) return null;
      const parts = timeStr.split(':');
      return new Date(
        dateObj.getFullYear(),
        dateObj.getMonth(),
        dateObj.getDate(),
        parseInt(parts[0], 10),
        parseInt(parts[1], 10),
        0
      );
    }

    function formatDurationLabel(totalMinutes) {
      let totalHours = Math.ceil(totalMinutes / 30) * 0.5;
      if (totalHours < 3) {
        totalHours = 3;
      }

      if (totalHours < 24) {
        return totalHours + ' Hours Rental (' + totalHours + 'h)';
      }

      const days = Math.floor(totalHours / 24);
      const remHours = totalHours - (days * 24);
      const dayLabel = (days === 1) ? '1 Day' : (days + ' Days');
      if (remHours <= 0) {
        return dayLabel + ' Rental (' + totalHours + 'h)';
      }
      return dayLabel + ' ' + remHours + 'h Rental (' + totalHours + 'h)';
    }

    // Populate 30-minute time options (00:00 -> 23:30)
    function populateTimeOptions(selectEl, selectedVal) {
      if (!selectEl) return;
      selectEl.innerHTML = '';
      for (let h = 0; h < 24; h++) {
        for (let m = 0; m < 60; m += 30) {
          const val = String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
          const opt = document.createElement('option');
          opt.value = val;
          opt.textContent = val;
          if (val === selectedVal) opt.selected = true;
          selectEl.appendChild(opt);
        }
      }
    }

    const pageLoadedAtMs = Date.now();
    const ukBaseNowMs = window.ECAR_UK_NOW_STR ? new Date(window.ECAR_UK_NOW_STR).getTime() : pageLoadedAtMs;
    function getUkNowMs() {
      return ukBaseNowMs + (Date.now() - pageLoadedAtMs);
    }

    const todayDate = stripTime(new Date(getUkNowMs()));
    let startDate = parseDateOnly(hiddenPickupDate && hiddenPickupDate.value) || todayDate;
    let endDate = parseDateOnly(hiddenReturnDate && hiddenReturnDate.value) || new Date(todayDate.getTime() + 86400000);
    let viewYear = startDate.getFullYear();
    let viewMonth = startDate.getMonth();

    populateTimeOptions(modalPickupTime, (hiddenPickupTime && hiddenPickupTime.value) || '13:00');
    populateTimeOptions(modalReturnTime, (hiddenReturnTime && hiddenReturnTime.value) || '10:00');

    function setActionButtonsEnabled(isEnabled) {
      if (applyBtn) {
        applyBtn.disabled = !isEnabled;
        applyBtn.classList.toggle('opacity-50', !isEnabled);
        applyBtn.classList.toggle('cursor-not-allowed', !isEnabled);
      }
      if (applyAndSearchBtn) {
        applyAndSearchBtn.disabled = !isEnabled;
        applyAndSearchBtn.classList.toggle('opacity-50', !isEnabled);
        applyAndSearchBtn.classList.toggle('cursor-not-allowed', !isEnabled);
      }
    }

    function updateSummaryAndValidation() {
      const pTime = (modalPickupTime && modalPickupTime.value) || '13:00';
      const rTime = (modalReturnTime && modalReturnTime.value) || '10:00';

      if (!startDate || !endDate) {
        if (summaryTextEl) {
          summaryTextEl.textContent = startDate
            ? pTime + ', ' + formatShortDate(startDate) + ' - Select return date'
            : 'Select pick-up & return dates';
        }
        if (durationBadge) {
          durationBadge.className = 'inline-block text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-slate-200 text-slate-600';
          durationBadge.textContent = 'Select return date';
        }
        setActionButtonsEnabled(false);
        return false;
      }

      const startDt = combineDateTime(startDate, pTime);
      const endDt = combineDateTime(endDate, rTime);
      const diffMs = endDt.getTime() - startDt.getTime();
      const minStartMs = getUkNowMs() + 30 * 60000;
      const minDurationMs = 3 * 3600000;

      let errorMsg = '';
      if (startDt.getTime() < minStartMs) {
        errorMsg = 'Pick-up must be at least 30 mins ahead';
      } else if (diffMs <= 0) {
        errorMsg = 'Return time must be after pick-up';
      } else if (diffMs < minDurationMs) {
        errorMsg = 'Minimum rental duration is 3 hours';
      }
      const isValid = errorMsg === '';

      if (summaryTextEl) {
        summaryTextEl.textContent = pTime + ', ' + formatShortDate(startDate) + ' - ' + rTime + ', ' + formatShortDate(endDate);
      }

      if (durationBadge) {
        if (isValid) {
          durationBadge.className = 'inline-block text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800';
          durationBadge.textContent = formatDurationLabel(diffMs / 60000);
        } else {
          durationBadge.className = 'inline-block text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-red-100 text-red-700';
          durationBadge.textContent = errorMsg;
        }
      }

      setActionButtonsEnabled(isValid);

      return isValid;
    }

    function renderMonthCard(year, month) {
      const card = document.createElement('div');
      card.className = 'space-y-3';

      const title = document.createElement('h3');
      title.className = 'text-center text-sm font-bold text-slate-900';
      title.textContent = MONTH_NAMES[month] + ' ' + year;
      card.appendChild(title);

      const headerRow = document.createElement('div');
      headerRow.className = 'grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-slate-400';
      WEEKDAYS.forEach(function (wd) {
        const span = document.createElement('span');
        span.textContent = wd;
        headerRow.appendChild(span);
      });
      card.appendChild(headerRow);

      const daysGrid = document.createElement('div');
      daysGrid.className = 'grid grid-cols-7 gap-1 text-center text-xs';

      const firstDay = new Date(year, month, 1);
      // Convert JS Sunday=0..Saturday=6 to Monday=0..Sunday=6
      const startOffset = (firstDay.getDay() + 6) % 7;
      const daysInMonth = new Date(year, month + 1, 0).getDate();

      for (let i = 0; i < startOffset; i++) {
        daysGrid.appendChild(document.createElement('div'));
      }

      for (let d = 1; d <= daysInMonth; d++) {
        const cellDate = new Date(year, month, d);
        const isPast = cellDate.getTime() < todayDate.getTime();
        const isStart = startDate && cellDate.getTime() === startDate.getTime();
        const isEnd = endDate && cellDate.getTime() === endDate.getTime();
        const inRange = startDate && endDate && cellDate.getTime() > startDate.getTime() && cellDate.getTime() < endDate.getTime();

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = String(d);

        if (isPast) {
          btn.disabled = true;
          btn.className = 'h-9 rounded-lg text-slate-300 cursor-not-allowed';
        } else if (isStart || isEnd) {
          btn.className = 'h-9 rounded-lg bg-[#007A53] text-white font-bold shadow-xs cursor-pointer';
        } else if (inRange) {
          btn.className = 'h-9 rounded-lg bg-[#EDF7F0] text-[#00583B] font-semibold hover:bg-emerald-100 cursor-pointer';
        } else {
          btn.className = 'h-9 rounded-lg text-slate-700 font-medium hover:bg-slate-100 cursor-pointer';
        }

        if (!isPast) {
          btn.addEventListener('click', function () {
            if (!startDate || (startDate && endDate) || cellDate.getTime() < startDate.getTime()) {
              startDate = cellDate;
              endDate = null;
            } else {
              endDate = cellDate;
            }
            renderCalendar();
            updateSummaryAndValidation();
          });
        }

        daysGrid.appendChild(btn);
      }

      card.appendChild(daysGrid);
      return card;
    }

    function renderCalendar() {
      if (!calContainer) return;
      calContainer.innerHTML = '';

      calContainer.appendChild(renderMonthCard(viewYear, viewMonth));

      let nextM = viewMonth + 1;
      let nextY = viewYear;
      if (nextM > 11) {
        nextM = 0;
        nextY += 1;
      }
      calContainer.appendChild(renderMonthCard(nextY, nextM));
    }

    function syncToMainForm() {
      if (!startDate || !endDate) return;
      const pTime = (modalPickupTime && modalPickupTime.value) || '13:00';
      const rTime = (modalReturnTime && modalReturnTime.value) || '10:00';
      const pDateStr = toLocalDateStr(startDate);
      const rDateStr = toLocalDateStr(endDate);

      if (hiddenPickupDate) hiddenPickupDate.value = pDateStr;
      if (hiddenPickupTime) hiddenPickupTime.value = pTime;
      if (hiddenReturnDate) hiddenReturnDate.value = rDateStr;
      if (hiddenReturnTime) hiddenReturnTime.value = rTime;

      if (chaufPickupDate) chaufPickupDate.value = pDateStr;
      if (chaufPickupTime) chaufPickupTime.value = pTime;
      if (chaufReturnDate) chaufReturnDate.value = rDateStr;
      if (chaufReturnTime) chaufReturnTime.value = rTime;

      const labelText = pTime + ', ' + formatShortDate(startDate) + ' - ' + rTime + ', ' + formatShortDate(endDate);
      document.querySelectorAll('[data-rental-display]').forEach(function (el) {
        el.textContent = labelText;
      });
      if (dateErrorEl) dateErrorEl.classList.add('hidden');
    }

    function openModal() {
      if (!modalEl) return;
      renderCalendar();
      updateSummaryAndValidation();
      modalEl.classList.remove('hidden');
    }

    function closeModal() {
      if (!modalEl) return;
      modalEl.classList.add('hidden');
    }

    document.querySelectorAll('[data-open-rental-modal]').forEach(function (btn) {
      btn.addEventListener('click', openModal);
    });
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (modalEl) {
      modalEl.addEventListener('click', function (event) {
        if (event.target === modalEl) closeModal();
      });
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        viewMonth -= 1;
        if (viewMonth < 0) {
          viewMonth = 11;
          viewYear -= 1;
        }
        renderCalendar();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        viewMonth += 1;
        if (viewMonth > 11) {
          viewMonth = 0;
          viewYear += 1;
        }
        renderCalendar();
      });
    }

    if (modalPickupTime) modalPickupTime.addEventListener('change', updateSummaryAndValidation);
    if (modalReturnTime) modalReturnTime.addEventListener('change', updateSummaryAndValidation);

    document.querySelectorAll('[data-preset-days]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const days = parseInt(btn.getAttribute('data-preset-days') || '1', 10);
        if (!startDate) startDate = todayDate;
        endDate = new Date(startDate.getTime() + days * 86400000);
        renderCalendar();
        updateSummaryAndValidation();
      });
    });

    if (btnAsap) {
      btnAsap.addEventListener('click', function () {
        const minMs = getUkNowMs() + 30 * 60000;
        const roundedStart = new Date(Math.ceil(minMs / 1800000) * 1800000);
        const roundedEnd = new Date(roundedStart.getTime() + 3 * 3600000);

        const startTimeStr = String(roundedStart.getHours()).padStart(2, '0') + ':' + String(roundedStart.getMinutes()).padStart(2, '0');
        const endTimeStr = String(roundedEnd.getHours()).padStart(2, '0') + ':' + String(roundedEnd.getMinutes()).padStart(2, '0');

        startDate = stripTime(roundedStart);
        endDate = stripTime(roundedEnd);
        if (modalPickupTime) modalPickupTime.value = startTimeStr;
        if (modalReturnTime) modalReturnTime.value = endTimeStr;

        viewYear = startDate.getFullYear();
        viewMonth = startDate.getMonth();
        renderCalendar();
        updateSummaryAndValidation();
      });
    }

    if (applyBtn) {
      applyBtn.addEventListener('click', function () {
        if (updateSummaryAndValidation()) {
          syncToMainForm();
          closeModal();
          const url = new URL(window.location.href);
          if (hiddenPickupDate) url.searchParams.set('pickup_date', hiddenPickupDate.value);
          if (hiddenPickupTime) url.searchParams.set('pickup_time', hiddenPickupTime.value);
          if (hiddenReturnDate) url.searchParams.set('return_date', hiddenReturnDate.value);
          if (hiddenReturnTime) url.searchParams.set('return_time', hiddenReturnTime.value);
          const carSizeSelect = document.getElementById('carSizeSelect');
          if (carSizeSelect) url.searchParams.set('car_size', carSizeSelect.value);
          window.location.href = url.toString();
        }
      });
    }

    const carSizeSelect = document.getElementById('carSizeSelect');
    if (carSizeSelect) {
      carSizeSelect.addEventListener('change', function () {
        const url = new URL(window.location.href);
        url.searchParams.set('car_size', carSizeSelect.value);
        window.location.href = url.toString();
      });
    }

    if (applyAndSearchBtn) {
      applyAndSearchBtn.addEventListener('click', function () {
        if (updateSummaryAndValidation()) {
          syncToMainForm();
          closeModal();
          formSelfDrive.submit();
        }
      });
    }

    formSelfDrive.addEventListener('submit', function (event) {
      if (!updateSummaryAndValidation()) {
        event.preventDefault();
        openModal();
        if (dateErrorEl) dateErrorEl.classList.remove('hidden');
      } else {
        syncToMainForm();
      }
    });

    syncToMainForm();
  }
})();
