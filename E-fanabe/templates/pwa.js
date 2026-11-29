(function () {
  'use strict';

  /* ── 1. Service Worker ── */
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
    });
  }

  /* ── 2. Détection iOS ── */
  var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
  var isStandalone = window.matchMedia('(display-mode: standalone)').matches
                  || navigator.standalone === true;

  if (isStandalone) return; // Déjà installé, ne rien afficher

  /* ── 3. Android / Chrome — bouton install ── */
  var deferredPrompt = null;

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;

    if (document.getElementById('efanabe-install-btn')) return;

    var btn = document.createElement('button');
    btn.id = 'efanabe-install-btn';
    btn.type = 'button';
    btn.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" style="margin-right:6px;vertical-align:middle"><path d="M5 20h14v-2H5v2zm7-18l-5 5h3v6h4v-6h3l-5-5z"/></svg>Hametraka ny app';
    btn.style.cssText = [
      'position:fixed',
      'bottom:72px',
      'right:16px',
      'z-index:9999',
      'background:#0E3C65',
      'color:#fff',
      'border:none',
      'border-radius:999px',
      'padding:12px 20px',
      'font-size:14px',
      'font-weight:600',
      'box-shadow:0 4px 16px rgba(0,0,0,0.25)',
      'cursor:pointer',
      'display:flex',
      'align-items:center',
      'gap:4px',
      'transition:opacity 0.2s'
    ].join(';');

    btn.addEventListener('click', function () {
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      deferredPrompt.userChoice.finally(function () {
        deferredPrompt = null;
        btn.remove();
      });
    });

    document.body.appendChild(btn);
  });

  /* ── 4. iOS Safari — bannière d'instruction ── */
  if (isIos) {
    // N'afficher qu'une fois par session
    if (sessionStorage.getItem('efanabe-ios-banner-shown')) return;
    sessionStorage.setItem('efanabe-ios-banner-shown', '1');

    window.addEventListener('DOMContentLoaded', function () {
      var banner = document.createElement('div');
      banner.id = 'efanabe-ios-banner';
      banner.style.cssText = [
        'position:fixed',
        'bottom:0',
        'left:0',
        'right:0',
        'z-index:9999',
        'background:#0E3C65',
        'color:#fff',
        'padding:14px 16px',
        'font-size:13px',
        'display:flex',
        'align-items:center',
        'justify-content:space-between',
        'gap:12px',
        'box-shadow:0 -2px 10px rgba(0,0,0,0.2)'
      ].join(';');

      banner.innerHTML =
        '<span style="flex:1">📲 Hametraka e-Fanabe: tsindrio <strong>⬆️ Share</strong> dia <strong>"Add to Home Screen"</strong>.</span>' +
        '<button onclick="document.getElementById(\'efanabe-ios-banner\').remove()" ' +
        'style="background:rgba(255,255,255,0.2);border:none;color:#fff;border-radius:4px;padding:4px 10px;cursor:pointer;font-size:13px;">✕</button>';

      document.body.appendChild(banner);
    });
  }
})();
