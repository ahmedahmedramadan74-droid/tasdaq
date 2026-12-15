/* =====================================================================
   نافذة الإطار: الضغط على إطار مضاف يفتح محتواه فوق الصفحة الرئيسية.
   ---------------------------------------------------------------------
   المحتوى مطبوع من PHP داخل <template id="fp-ID">، فلا حاجة إلى أي طلب
   إضافي. هذا الملف يعمل مع الإطارات التي يطبعها PHP ومع الإطارات التي
   يعيد dynamic.js رسمها (data-frame أو data-dyn).
   الإطاران الأصليان (data-id) لا يمرّان من هنا، لهما سلوكهما القديم.
   ===================================================================== */
(function () {
  "use strict";

  var overlay = document.getElementById("frameOverlay");
  if (!overlay) return;

  var body = document.getElementById("foBody");
  var panel = overlay.querySelector(".fo-panel");
  var lastFocus = null;

  function isOpen() {
    return !overlay.hidden;
  }

  function close() {
    if (!isOpen()) return;
    overlay.hidden = true;
    document.documentElement.classList.remove("fo-open");
    body.innerHTML = "";
    if (lastFocus && typeof lastFocus.focus === "function") {
      try { lastFocus.focus({ preventScroll: true }); } catch (e) { lastFocus.focus(); }
    }
    lastFocus = null;
  }

  function open(id, trigger) {
    var tpl = document.getElementById("fp-" + id);
    if (!tpl || !tpl.content) return false;
    body.innerHTML = "";
    body.appendChild(tpl.content.cloneNode(true));
    overlay.hidden = false;
    document.documentElement.classList.add("fo-open");
    lastFocus = trigger || null;
    if (panel) {
      panel.scrollTop = 0;
      panel.focus({ preventScroll: true });
    }
    var btn = overlay.querySelector(".fo-close");
    if (btn) btn.focus({ preventScroll: true });
    return true;
  }

  function triggerOf(node) {
    while (node && node !== document) {
      if (node.matches && node.matches("#frames .frame")) {
        var id = node.getAttribute("data-frame") || node.getAttribute("data-dyn");
        if (id) return { id: id, node: node };
        return null;
      }
      node = node.parentNode;
    }
    return null;
  }

  document.addEventListener("click", function (ev) {
    if (ev.defaultPrevented || ev.button !== 0) return;

    var closeBtn = ev.target.closest ? ev.target.closest("[data-fo-close]") : null;
    if (closeBtn) {
      ev.preventDefault();
      close();
      return;
    }

    var hit = triggerOf(ev.target);
    if (hit && open(hit.id, hit.node)) {
      ev.preventDefault();
    }
  });

  document.addEventListener("keydown", function (ev) {
    if (!isOpen()) return;
    if (ev.key === "Escape" || ev.key === "Esc" || ev.keyCode === 27) {
      ev.preventDefault();
      close();
      return;
    }
    // Keep the keyboard inside the panel while it is open.
    if (ev.key === "Tab" && panel) {
      var focusables = panel.querySelectorAll('a[href], button, [tabindex]:not([tabindex="-1"])');
      if (!focusables.length) return;
      var first = focusables[0];
      var last = focusables[focusables.length - 1];
      if (ev.shiftKey && document.activeElement === first) {
        ev.preventDefault();
        last.focus();
      } else if (!ev.shiftKey && document.activeElement === last) {
        ev.preventDefault();
        first.focus();
      }
    }
  });
})();
