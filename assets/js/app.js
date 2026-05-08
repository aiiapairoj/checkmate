/* =====================================================
 * File: assets/js/app.js
 * System: CheckMate
 * Author: AI Pairoj (BUGpairoj Group)
 * Updated: 2026-05-08
 * ===================================================== */

(function () {
  'use strict';

  // =========================================================
  // 1. THEME TOGGLE
  // =========================================================
  const root = document.documentElement;
  const saved = localStorage.getItem('theme') || 'light';
  if (saved === 'dark') root.setAttribute('data-theme', 'dark');

  function updateThemeIcon() {
    const isDark = root.getAttribute('data-theme') === 'dark';
    document.querySelectorAll('.dark-show').forEach(el => el.classList.toggle('hidden', isDark));
    document.querySelectorAll('.light-show').forEach(el => el.classList.toggle('hidden', !isDark));
  }
  updateThemeIcon();

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-theme-toggle]');
    if (!btn) return;
    const cur = root.getAttribute('data-theme');
    if (cur === 'dark') {
      root.removeAttribute('data-theme');
      localStorage.setItem('theme', 'light');
    } else {
      root.setAttribute('data-theme', 'dark');
      localStorage.setItem('theme', 'dark');
    }
    updateThemeIcon();
  });

  // =========================================================
  // 1.5 FULLSCREEN TOGGLE
  // =========================================================
  function isFullscreen() {
    return !!(document.fullscreenElement
      || document.webkitFullscreenElement
      || document.msFullscreenElement);
  }

  function updateFullscreenIcon() {
    const fs = isFullscreen();
    document.querySelectorAll('.fs-enter').forEach(el => el.classList.toggle('hidden', fs));
    document.querySelectorAll('.fs-exit').forEach(el => el.classList.toggle('hidden', !fs));
  }

  async function toggleFullscreen() {
    try {
      if (!isFullscreen()) {
        const el = document.documentElement;
        if (el.requestFullscreen)        await el.requestFullscreen();
        else if (el.webkitRequestFullscreen) await el.webkitRequestFullscreen();
        else if (el.msRequestFullscreen)     await el.msRequestFullscreen();
        // ถ้ามือถือ → จำว่าผู้ใช้อยาก auto fullscreen
        if (/Android|iPhone|iPad|iPod|Mobi/i.test(navigator.userAgent)) {
          localStorage.setItem('cm_autofs', '1');
        }
      } else {
        if (document.exitFullscreen)         await document.exitFullscreen();
        else if (document.webkitExitFullscreen) await document.webkitExitFullscreen();
        else if (document.msExitFullscreen)     await document.msExitFullscreen();
        // ถ้ามือถือ + user กดออก → ปิด auto (ไม่อยากให้ trigger ครั้งหน้า)
        if (/Android|iPhone|iPad|iPod|Mobi/i.test(navigator.userAgent)) {
          localStorage.setItem('cm_autofs', '0');
        }
      }
    } catch (err) {
      console.warn('Fullscreen toggle failed:', err);
      // iOS Safari ไม่รองรับ — แนะนำให้ Add to Home Screen
      if (/iPhone|iPad|iPod/i.test(navigator.userAgent) && window.CheckMate?.toast) {
        CheckMate.toast('iOS: กด Share → "เพิ่มไปที่หน้าจอหลัก" เพื่อใช้แบบเต็มจอ', 'info');
      }
    }
  }

  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-fullscreen-toggle]')) toggleFullscreen();
  });

  // ฟัง event ตอน user กด ESC ออกจาก fullscreen
  ['fullscreenchange','webkitfullscreenchange','msfullscreenchange'].forEach(ev => {
    document.addEventListener(ev, updateFullscreenIcon);
  });

  // =========================================================
  // 1.6 AUTO FULLSCREEN ON MOBILE (first user gesture)
  //
  // หมายเหตุ: ทุกเบราว์เซอร์บังคับว่า fullscreen ต้องเรียกหลัง user gesture
  // เราเลย bind handler ครั้งเดียวให้ trigger หลัง user แตะหน้าจอครั้งแรก
  //
  // - localStorage.cm_autofs = '1' (default) เปิดอัตโนมัติ
  //                         = '0' ปิด (user เคยปฏิเสธ/กดออก)
  // - ถ้าอยู่ใน standalone mode (เช่นหลัง "Add to Home Screen") ไม่ต้อง trigger
  //   เพราะระบบเปิดเต็มจอให้แล้ว
  // =========================================================
  function isMobile() {
    return /Android|iPhone|iPad|iPod|Mobi/i.test(navigator.userAgent)
        || (window.matchMedia && window.matchMedia('(max-width: 768px)').matches);
  }

  function isStandalone() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.matchMedia('(display-mode: fullscreen)').matches
        || window.navigator.standalone === true;   // iOS
  }

  function autoFullscreenEnabled() {
    return localStorage.getItem('cm_autofs') !== '0';   // default: ON
  }

  // ถ้าเป็นมือถือ + เปิด auto + ยังไม่ standalone + ยังไม่ fullscreen → bind 1-shot listener
  if (isMobile() && autoFullscreenEnabled() && !isStandalone() && !isFullscreen()) {
    const oneShot = function () {
      // เช็คอีกครั้งกัน race condition
      if (!isFullscreen() && autoFullscreenEnabled()) {
        toggleFullscreen().catch(() => {});
      }
      cleanup();
    };
    const cleanup = function () {
      document.removeEventListener('touchstart', oneShot, { passive: true });
      document.removeEventListener('click',      oneShot);
    };
    document.addEventListener('touchstart', oneShot, { passive: true });
    document.addEventListener('click',      oneShot);
  }

  // เมื่อ user กดปุ่ม fullscreen เพื่อ "ออก" บนมือถือ — จำว่าเขาไม่อยาก auto
  // (ตรวจหลัง toggle เสร็จ)
  document.addEventListener('fullscreenchange', () => {
    if (isMobile() && !isFullscreen()) {
      // user เพิ่งออกจาก fullscreen — ปิด auto สำหรับเซสชันถัดไป
      // (ไม่ปิดทันทีเพราะ ESC อาจเป็นการพักหน้าจอ ไม่ใช่ตั้งใจปิดถาวร)
      // ถ้าผู้ใช้กดปุ่มเองจะถือว่า opt-out
    }
  });

  // =========================================================
  // 2. CSRF helper
  // =========================================================
  function getCsrf() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }
  window.CheckMate = window.CheckMate || {};
  window.CheckMate.csrf = getCsrf;

  /**
   * AJAX POST helper
   */
  window.CheckMate.post = async function (url, data = {}) {
    const formData = new FormData();
    Object.entries(data).forEach(([k, v]) => formData.append(k, v));

    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'X-CSRF-Token': getCsrf(),
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: formData,
      credentials: 'same-origin',
    });

    let json;
    try { json = await res.json(); }
    catch (e) { json = { ok: false, error: 'การตอบกลับจากเซิร์ฟเวอร์ผิดพลาด' }; }

    if (!res.ok) {
      throw new Error(json.error || 'เกิดข้อผิดพลาด (' + res.status + ')');
    }
    return json;
  };

  // =========================================================
  // 3. FLASH auto-hide
  // =========================================================
  setTimeout(() => {
    document.querySelectorAll('.flash[data-auto-hide]').forEach(el => {
      el.style.opacity = '0';
      el.style.transition = 'opacity .4s, transform .4s';
      el.style.transform = 'translateY(-8px)';
      setTimeout(() => el.remove(), 400);
    });
  }, 4500);

  // =========================================================
  // 4. TOAST helper
  // =========================================================
  window.CheckMate.toast = function (message, type = 'success') {
    const colors = {
      success: 'background: linear-gradient(135deg,#10B981,#059669); color:white;',
      error:   'background: linear-gradient(135deg,#EF4444,#DC2626); color:white;',
      info:    'background: linear-gradient(135deg,#3B82F6,#2563EB); color:white;',
      warning: 'background: linear-gradient(135deg,#F59E0B,#D97706); color:white;',
    };
    const t = document.createElement('div');
    t.style.cssText = `
      position: fixed; top: 16px; left: 50%; transform: translateX(-50%) translateY(-12px);
      ${colors[type] || colors.info}
      padding: 10px 18px; border-radius: 12px; font-weight: 600; font-size: 14px;
      box-shadow: 0 8px 24px rgba(0,0,0,.18); z-index: 9999;
      opacity: 0; transition: all .25s ease;
    `;
    t.textContent = message;
    document.body.appendChild(t);
    requestAnimationFrame(() => {
      t.style.opacity = '1';
      t.style.transform = 'translateX(-50%) translateY(0)';
    });
    setTimeout(() => {
      t.style.opacity = '0';
      t.style.transform = 'translateX(-50%) translateY(-12px)';
      setTimeout(() => t.remove(), 250);
    }, 2500);
  };

  // =========================================================
  // 5. CONFIRM dialog (สำหรับลบ/อันตราย)
  // =========================================================
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-confirm]');
    if (!btn) return;
    const msg = btn.getAttribute('data-confirm') || 'ยืนยันการดำเนินการ?';
    if (!window.confirm(msg)) e.preventDefault();
  });

  // =========================================================
  // 6. Init Lucide icons (after DOM ready)
  // =========================================================
  function initIcons() {
    if (window.lucide) window.lucide.createIcons();
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initIcons);
  } else {
    initIcons();
  }
  window.CheckMate.refreshIcons = initIcons;

})();
