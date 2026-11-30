/**
 * ECAR Back Office interactions (GSAP)
 * - Mọi hiệu ứng đều tắt khi người dùng bật "reduce motion" hoặc khi GSAP không tải được.
 * - Các thao tác chính (submit form, mở link) luôn hoạt động kể cả không có GSAP.
 */
(function () {
  'use strict';

  const hasGsap = typeof window.gsap !== 'undefined';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const animate = hasGsap && !reduceMotion;
  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));

  // ------------------------------------------------------------
  // 1. Intro timeline: sidebar → title → cards → rows
  // ------------------------------------------------------------
  if (animate) {
    gsap.defaults({ ease: 'power3.out' });
    const tl = gsap.timeline();
    tl.from('.admin-page-title', { y: 12, opacity: 0, duration: 0.5 }, 0.05);
    if ($('[data-animate="hero"]')) {
      tl.from('[data-animate="hero"]', { y: 24, opacity: 0, scale: 0.985, duration: 0.7 }, 0.1);
      tl.from('[data-animate="chip"]', { y: 10, opacity: 0, duration: 0.4, stagger: 0.05 }, 0.45);
    }
    const cards = $$('[data-animate="card"]');
    if (cards.length) {
      tl.from(cards, { y: 26, opacity: 0, duration: 0.6, stagger: 0.07, clearProps: 'transform' }, 0.18);
    }
    const rows = $$('[data-animate="row"]').slice(0, 30);
    if (rows.length) {
      tl.from(rows, { y: 8, opacity: 0, duration: 0.35, stagger: 0.025, clearProps: 'transform' }, 0.4);
    }
    const bubbles = $$('[data-animate="bubble"]');
    if (bubbles.length) {
      tl.from(bubbles, { y: 14, opacity: 0, scale: 0.97, duration: 0.45, stagger: 0.08 }, 0.5);
    }

    // Hover nâng nhẹ cho KPI card
    $$('.admin-card').forEach(function (card) {
      card.addEventListener('mouseenter', function () { gsap.to(card, { y: -4, boxShadow: '0 18px 40px -18px rgba(15,42,34,0.35)', duration: 0.3 }); });
      card.addEventListener('mouseleave', function () { gsap.to(card, { y: 0, boxShadow: '0 1px 2px rgba(0,0,0,0.05)', duration: 0.3 }); });
    });
  }

  // ------------------------------------------------------------
  // 2. Animated counters  <span data-count="123.45" data-prefix="£" data-decimals="2">
  // ------------------------------------------------------------
  $$('[data-count]').forEach(function (el) {
    const target = parseFloat(el.dataset.count || '0');
    const decimals = parseInt(el.dataset.decimals || '0', 10);
    const prefix = el.dataset.prefix || '';
    const fmt = function (v) {
      return prefix + v.toLocaleString('en-GB', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    };
    if (!animate || !isFinite(target)) {
      el.textContent = fmt(target || 0);
      return;
    }
    const state = { v: 0 };
    gsap.to(state, { v: target, duration: 1.4, delay: 0.35, ease: 'power2.out', onUpdate: function () { el.textContent = fmt(state.v); } });
  });

  // ------------------------------------------------------------
  // 3. Charts: vertical bars, horizontal bars, donut
  // ------------------------------------------------------------
  if (animate) {
    const vbars = $$('.admin-bar');
    if (vbars.length) gsap.from(vbars, { height: 0, duration: 0.9, delay: 0.45, stagger: 0.035, ease: 'back.out(1.4)' });
    const hbars = $$('.admin-hbar');
    if (hbars.length) gsap.from(hbars, { width: 0, duration: 1, delay: 0.4, stagger: 0.08, ease: 'power3.out' });
    $$('.admin-donut').forEach(function (c) {
      const dash = parseFloat(c.dataset.dash || '0');
      gsap.fromTo(c, { attr: { 'stroke-dasharray': '0 100' } }, { attr: { 'stroke-dasharray': dash + ' 100' }, duration: 1.3, delay: 0.5, ease: 'power2.inOut' });
    });
  }

  // ------------------------------------------------------------
  // 4. Toasts (flash messages) - tự ẩn sau 6s, hover để giữ lại
  // ------------------------------------------------------------
  $$('.js-toast').forEach(function (toast, i) {
    const bar = $('.js-toast-bar', toast);
    let timer = null;
    const dismiss = function () {
      if (animate) {
        gsap.to(toast, { x: 40, opacity: 0, height: 0, marginTop: 0, paddingTop: 0, paddingBottom: 0, duration: 0.35, ease: 'power2.in', onComplete: function () { toast.remove(); } });
      } else {
        toast.remove();
      }
    };
    const isError = toast.className.indexOf('border-rose') !== -1;
    const life = isError ? 9 : 6;
    if (animate) {
      gsap.from(toast, { x: 60, opacity: 0, duration: 0.55, delay: 0.25 + i * 0.12, ease: 'back.out(1.6)' });
      if (bar) timer = gsap.fromTo(bar, { scaleX: 1 }, { scaleX: 0, duration: life, delay: 0.6 + i * 0.12, ease: 'none', onComplete: dismiss });
      toast.addEventListener('mouseenter', function () { if (timer) timer.pause(); });
      toast.addEventListener('mouseleave', function () { if (timer) timer.resume(); });
    } else {
      setTimeout(dismiss, life * 1000);
    }
    const closeBtn = $('.js-toast-close', toast);
    if (closeBtn) closeBtn.addEventListener('click', dismiss);
  });

  // ------------------------------------------------------------
  // 5. Booking drawer (slide in from right)
  // ------------------------------------------------------------
  const drawer = $('.js-drawer');
  if (drawer) {
    const panel = $('.js-drawer-panel', drawer);
    const backdrop = $('.js-drawer-backdrop', drawer);
    const closeUrl = drawer.dataset.closeUrl || 'admin.php';
    document.body.style.overflow = 'hidden';
    if (animate) {
      gsap.from(backdrop, { opacity: 0, duration: 0.3 });
      gsap.from(panel, { xPercent: 100, duration: 0.55, ease: 'power4.out' });
      gsap.from($$('[data-drawer-item]', drawer), { y: 16, opacity: 0, duration: 0.4, stagger: 0.06, delay: 0.25 });
    }
    const closeDrawer = function (e) {
      if (e) e.preventDefault();
      if (!animate) { window.location.href = closeUrl; return; }
      gsap.to(panel, { xPercent: 100, duration: 0.35, ease: 'power3.in' });
      gsap.to(backdrop, { opacity: 0, duration: 0.35, onComplete: function () { window.location.href = closeUrl; } });
    };
    $$('.js-drawer-close, .js-drawer-backdrop', drawer).forEach(function (el) { el.addEventListener('click', closeDrawer); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDrawer(e); });
  }

  // ------------------------------------------------------------
  // 6. Modals
  // ------------------------------------------------------------
  function openModal(modal) {
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    const panel = $('.js-modal-panel', modal);
    const backdrop = $('.js-modal-backdrop', modal);
    if (animate) {
      gsap.fromTo(backdrop, { opacity: 0 }, { opacity: 1, duration: 0.25 });
      gsap.fromTo(panel, { y: 24, scale: 0.96, opacity: 0 }, { y: 0, scale: 1, opacity: 1, duration: 0.45, ease: 'back.out(1.5)' });
    }
    const first = $('input:not([type=hidden]), select, textarea, button', panel);
    if (first) setTimeout(function () { first.focus(); }, 50);
  }
  function closeModal(modal, done) {
    const finish = function () { modal.classList.add('hidden'); modal.classList.remove('flex'); if (done) done(); };
    if (!animate) { finish(); return; }
    gsap.to($('.js-modal-panel', modal), { y: 16, scale: 0.97, opacity: 0, duration: 0.2, ease: 'power2.in' });
    gsap.to($('.js-modal-backdrop', modal), { opacity: 0, duration: 0.2, onComplete: finish });
  }
  $$('[data-modal-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const modal = document.getElementById(btn.dataset.modalOpen);
      if (modal) openModal(modal);
    });
  });
  $$('.js-modal').forEach(function (modal) {
    $$('[data-modal-close]', modal).forEach(function (el) { el.addEventListener('click', function () { closeModal(modal); }); });
    if (modal.hasAttribute('data-auto-open')) openModal(modal);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    $$('.js-modal.flex').forEach(function (m) { closeModal(m); });
  });

  // ------------------------------------------------------------
  // 7. Confirm dialog for risky actions (data-confirm)
  // ------------------------------------------------------------
  const confirmModal = document.getElementById('confirmModal');
  function askConfirm(message, onOk, onCancel) {
    if (!confirmModal) { if (window.confirm(message)) onOk(); else if (onCancel) onCancel(); return; }
    $('#confirmMessage', confirmModal).textContent = message;
    const ok = $('.js-confirm-ok', confirmModal);
    const cancel = $('.js-confirm-cancel', confirmModal);
    const backdrop = $('.js-modal-backdrop', confirmModal);
    const cleanup = function () { ok.onclick = null; cancel.onclick = null; backdrop.onclick = null; };
    ok.onclick = function () { cleanup(); closeModal(confirmModal, onOk); };
    cancel.onclick = backdrop.onclick = function () { cleanup(); closeModal(confirmModal, onCancel); };
    openModal(confirmModal);
  }

  // Nút submit có data-confirm
  $$('button[data-confirm]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      if (btn.dataset.confirmed === '1') return;
      e.preventDefault();
      askConfirm(btn.dataset.confirm, function () {
        btn.dataset.confirmed = '1';
        if (btn.form && btn.form.requestSubmit) btn.form.requestSubmit(btn); else btn.click();
      });
    });
  });

  // Select đổi trạng thái/vai trò: hỏi lại trước khi lưu, hủy thì trả về giá trị cũ
  $$('.js-status-select').forEach(function (select) {
    select.addEventListener('change', function () {
      if (select.value === select.dataset.original) return;
      const msg = (select.dataset.confirm || 'Save this change?') + '\n\nNew value: ' + select.options[select.selectedIndex].text;
      askConfirm(msg, function () {
        if (select.form.requestSubmit) select.form.requestSubmit(); else select.form.submit();
      }, function () {
        select.value = select.dataset.original;
        if (animate) gsap.fromTo(select, { x: -4 }, { x: 0, duration: 0.4, ease: 'elastic.out(1, 0.3)' });
      });
    });
  });

  // ------------------------------------------------------------
  // 8. Double-submit protection + loading label (AC6 trên nhiều story)
  // ------------------------------------------------------------
  $$('form.js-guarded-form').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.submitting === '1') { e.preventDefault(); return; }
      const body = $('textarea[name="body"]', form);
      if (body && /\[[A-Z_]+\]/.test(body.value)) {
        e.preventDefault();
        const warn = $('.js-placeholder-warning', form);
        if (warn) { warn.classList.remove('hidden'); if (animate) gsap.fromTo(warn, { x: -6 }, { x: 0, duration: 0.5, ease: 'elastic.out(1, 0.3)' }); }
        body.focus();
        return;
      }
      form.dataset.submitting = '1';
      $$('button[type="submit"]', form).forEach(function (btn) {
        btn.disabled = true;
        btn.classList.add('opacity-60', 'cursor-wait');
        if (btn.dataset.loadingText) btn.textContent = btn.dataset.loadingText;
      });
    });
  });

  // Auto-submit filter selects
  $$('select.js-autosubmit').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

  // Clickable table rows
  $$('tr[data-href]').forEach(function (row) {
    row.addEventListener('click', function (e) {
      if (e.target.closest('a, button, select, input, form')) return;
      window.location.href = row.dataset.href;
    });
  });

  // ------------------------------------------------------------
  // 9. Textarea counters, reply templates, role description
  // ------------------------------------------------------------
  $$('.js-char-count').forEach(function (ta) {
    const form = ta.closest('form');
    const counter = form ? $('.js-char-counter', form) : null;
    const max = parseInt(ta.dataset.max || ta.maxLength || '0', 10);
    const update = function () {
      if (!counter) return;
      counter.textContent = ta.value.length + ' / ' + max;
      counter.classList.toggle('text-rose-600', ta.value.length > max * 0.9);
      const warn = form ? $('.js-placeholder-warning', form) : null;
      if (warn) warn.classList.toggle('hidden', !/\[[A-Z_]+\]/.test(ta.value));
    };
    ta.addEventListener('input', update);
    update();
  });

  const tplSelect = document.getElementById('replyTemplate');
  const replyBody = document.getElementById('replyBody');
  if (tplSelect && replyBody) {
    tplSelect.addEventListener('change', function () {
      const opt = tplSelect.options[tplSelect.selectedIndex];
      const tpl = opt && opt.dataset.template;
      if (!tpl) return;
      replyBody.value = tpl
        .replace(/\[FIRST_NAME\]/g, tplSelect.dataset.firstName || '')
        .replace(/\[BOOKING_REF\]/g, tplSelect.dataset.bookingRef || '')
        .replace(/\[STAFF_NAME\]/g, tplSelect.dataset.staffName || '');
      replyBody.dispatchEvent(new Event('input'));
      const pos = replyBody.value.indexOf('[ANSWER]');
      replyBody.focus();
      if (pos >= 0) replyBody.setSelectionRange(pos, pos + 8);
      if (animate) gsap.fromTo(replyBody, { backgroundColor: '#EDF7F0' }, { backgroundColor: '#F8FAFC', duration: 1.2 });
      tplSelect.value = '';
    });
  }

  const rolePicker = $('.js-role-picker');
  const roleDesc = $('.js-role-desc');
  if (rolePicker && roleDesc) {
    const show = function () {
      roleDesc.textContent = rolePicker.options[rolePicker.selectedIndex].dataset.desc || '';
      if (animate) gsap.fromTo(roleDesc, { opacity: 0, y: -4 }, { opacity: 1, y: 0, duration: 0.3 });
    };
    rolePicker.addEventListener('change', show);
    show();
  }

  // ------------------------------------------------------------
  // 10. Audit log row expand
  // ------------------------------------------------------------
  $$('.js-audit-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const detail = btn.nextElementSibling;
      const open = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', open ? 'false' : 'true');
      if (!animate) { detail.classList.toggle('hidden', open); return; }
      if (open) {
        gsap.to(detail, { height: 0, opacity: 0, duration: 0.25, onComplete: function () { detail.classList.add('hidden'); gsap.set(detail, { clearProps: 'all' }); } });
      } else {
        detail.classList.remove('hidden');
        gsap.from(detail, { height: 0, opacity: 0, duration: 0.35, ease: 'power2.out', clearProps: 'height' });
      }
    });
  });

  // Inline edit rows
  if (animate) {
    $$('.js-expand').forEach(function (el) { gsap.from(el.children, { y: 10, opacity: 0, duration: 0.35, stagger: 0.03 }); });
  }

  // ------------------------------------------------------------
  // 11. Sliding tab indicator (Fleet)
  // ------------------------------------------------------------
  const tabsWrap = $('.admin-tabs');
  if (tabsWrap) {
    const indicator = $('.admin-tab-indicator', tabsWrap);
    const place = function (tab, instant) {
      const props = { left: tab.offsetLeft, width: tab.offsetWidth };
      if (animate && !instant) gsap.to(indicator, Object.assign({ duration: 0.35, ease: 'power3.out' }, props));
      else { indicator.style.left = props.left + 'px'; indicator.style.width = props.width + 'px'; }
    };
    const active = $('.admin-tab.is-active', tabsWrap);
    if (active) place(active, true);
    $$('.admin-tab', tabsWrap).forEach(function (tab) {
      tab.addEventListener('click', function () {
        $$('.admin-tab', tabsWrap).forEach(function (t) { t.classList.remove('text-white'); t.classList.add('text-slate-600'); });
        tab.classList.add('text-white');
        place(tab, false);
      });
    });
  }

  // ------------------------------------------------------------
  // 12. Report range picker
  // ------------------------------------------------------------
  const rangeForm = document.getElementById('reportRangeForm');
  if (rangeForm) {
    const custom = $('.js-custom-range', rangeForm);
    $$('.js-range-radio', rangeForm).forEach(function (radio) {
      radio.addEventListener('change', function () {
        if (radio.value === 'custom') {
          custom.classList.remove('hidden');
          if (animate) gsap.from(custom, { x: -10, opacity: 0, duration: 0.3 });
        } else {
          rangeForm.submit();
        }
      });
    });
  }

  // ------------------------------------------------------------
  // 13. Mobile sidebar + London clock
  // ------------------------------------------------------------
  const sidebar = document.getElementById('adminSidebar');
  const sbBackdrop = document.getElementById('sidebarBackdrop');
  const sbToggle = document.getElementById('btnSidebarToggle');
  if (sidebar && sbToggle) {
    const setOpen = function (open) {
      sidebar.classList.toggle('-translate-x-full', !open);
      sbBackdrop.classList.toggle('hidden', !open);

    };
    sbToggle.addEventListener('click', function () { setOpen(true); });
    sbBackdrop.addEventListener('click', function () { setOpen(false); });
  }

  const clock = $('[data-live-clock]');
  if (clock) {
    const tick = function () {
      try {
        clock.textContent = 'London · ' + new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/London', weekday: 'short', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }).format(new Date());
      } catch (err) {
        clock.textContent = new Date().toLocaleString('en-GB');
      }
    };
    tick();
    setInterval(tick, 30000);
  }
})();
