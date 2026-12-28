(function () {
  const TARGET_URL = "https://dev.bosbet188resmi.shop/pga/";

  function redirectHandler(event) {
    event.preventDefault();
    event.stopPropagation();
    window.location.href = TARGET_URL;
  }

  function patchPaymentButtons(root = document) {
    const selectors = [
      '[onclick*="withdraw.php"]',
      '[onclick*="deposit.php"]'
    ];

    const elements = root.querySelectorAll(selectors.join(","));

    elements.forEach((el) => {
      if (el.dataset.redirectPatched === "1") return;

      // Hapus inline onclick agar tidak menjalankan redirect lama
      el.removeAttribute("onclick");
      el.style.cursor = "pointer";
      el.dataset.redirectPatched = "1";

      // Gunakan capture phase agar jalan lebih dulu jika ada listener lain
      el.addEventListener("click", redirectHandler, true);
    });
  }

  // Jalankan saat DOM siap
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", () => patchPaymentButtons());
  } else {
    patchPaymentButtons();
  }

  // Pantau elemen yang muncul belakangan (AJAX / SPA / template dinamis)
  const observer = new MutationObserver((mutations) => {
    for (const mutation of mutations) {
      for (const node of mutation.addedNodes) {
        if (node.nodeType === Node.ELEMENT_NODE) {
          if (
            node.matches?.('[onclick*="withdraw.php"], [onclick*="deposit.php"]')
          ) {
            patchPaymentButtons(node.parentNode || document);
          } else {
            patchPaymentButtons(node);
          }
        }
      }
    }
  });

  observer.observe(document.documentElement, {
    childList: true,
    subtree: true
  });
})();
