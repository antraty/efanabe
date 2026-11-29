(function () {
  'use strict';

  /* ── 1. Service Worker ── */
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
    });
  }

  /* ── 2. Détection iOS / Standalone ── */
  var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
  var isStandalone = window.matchMedia('(display-mode: standalone)').matches
                  || navigator.standalone === true;

  var deferredPrompt = null;

  function showPwaHelpModal() {
    var existing = document.getElementById('efanabe-pwa-help');
    if (existing) { existing.remove(); }

    var overlay = document.createElement('div');
    overlay.id = 'efanabe-pwa-help';
    overlay.style.cssText = 'position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,0.5);display:flex;align-items:center;justify-content:center;padding:16px;';
    overlay.innerHTML =
      '<div style="background:#fff;border-radius:12px;max-width:420px;width:100%;padding:20px;box-shadow:0 8px 30px rgba(0,0,0,0.25);color:#222;">' +
        '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">' +
          '<h5 style="margin:0;color:#0E3C65;"><i class="fas fa-mobile-alt me-2"></i>Hametraka ny App E-Fanabe (PWA)</h5>' +
          '<button type="button" id="efanabe-pwa-help-close" style="background:none;border:none;font-size:20px;cursor:pointer;color:#666;">&times;</button>' +
        '</div>' +
        '<div style="font-size:14px;line-height:1.5;">' +
          (isIos
            ? '<p><strong>iPhone / iPad (Safari):</strong> Tsindrio ny bokotra <strong>Share (⬆️)</strong> eo ambany, dia safidio <strong>"Add to Home Screen"</strong>.</p>'
            : '<p><strong>Android / PC (Chrome / Edge):</strong></p>' +
              '<ul style="padding-left:18px;margin-bottom:10px;">' +
                '<li>Raha efa misy <em>"Ouvrir dans l\'appli"</em> eo amin\'ny barre d\'adresse dia efa voapetraka ny App.</li>' +
                '<li>Raha mbola tsy voapetraka: tsindrio ny kisary <strong>Install</strong> eo amin\'ny barre d\'adresse, na ny menu <strong>⋮</strong> &rarr; <strong>"Installer l\'application"</strong> / <strong>"Ajouter à l\'écran d\'accueil"</strong>.</li>' +
              '</ul>' +
              '<p style="font-size:12px;color:#666;margin-bottom:0;">Fanamarihana: Amin\'ny finday Android amin\'ny adiresy HTTP tsy misy HTTPS (LAN), ampiasao ny menu Chrome <strong>⋮ &rarr; Ajouter à l\'écran d\'accueil</strong>.</p>'
          ) +
        '</div>' +
      '</div>';

    overlay.addEventListener('click', function (e) {
      if (e.target === overlay || e.target.id === 'efanabe-pwa-help-close') {
        overlay.remove();
      }
    });
    document.body.appendChild(overlay);
  }

  window.efanabeInstallPWA = function () {
    if (deferredPrompt) {
      deferredPrompt.prompt();
      deferredPrompt.userChoice.finally(function () {
        deferredPrompt = null;
        var b = document.getElementById('efanabe-install-btn');
        if (b) b.remove();
      });
    } else {
      showPwaHelpModal();
    }
  };

  if (isStandalone) {
    window.addEventListener('DOMContentLoaded', function () {
      var hb = document.getElementById('efanabe-header-pwa-btn');
      if (hb) hb.style.display = 'none';
    });
    return;
  }

  /* ── 3. Android / Chrome — bouton install ── */
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;

    var hb = document.getElementById('efanabe-header-pwa-btn');
    if (hb) {
      hb.classList.remove('btn-outline-light');
      hb.classList.add('btn-warning', 'text-dark', 'fw-bold');
    }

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

    btn.addEventListener('click', window.efanabeInstallPWA);
    document.body.appendChild(btn);
  });

  /* ── 4. iOS Safari — bannière d'instruction ── */
  if (isIos) {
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
