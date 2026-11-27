(function () {
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
    });
  }

  var deferredPrompt = null;
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;

    if (document.getElementById('efanabe-install-btn')) return;

    var btn = document.createElement('button');
    btn.id = 'efanabe-install-btn';
    btn.type = 'button';
    btn.textContent = 'Hametraka ny fampiharana (Installer)';
    btn.style.cssText = [
      'position:fixed',
      'bottom:16px',
      'right:16px',
      'z-index:9999',
      'background:#1877f2',
      'color:#fff',
      'border:none',
      'border-radius:999px',
      'padding:10px 16px',
      'font-size:14px',
      'font-weight:600',
      'box-shadow:0 4px 12px rgba(0,0,0,0.2)',
      'cursor:pointer'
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
})();
