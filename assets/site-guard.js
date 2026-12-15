/* =====================================================================
   Public pages only (never loaded in /admin).
   Keeps the console quiet and discourages casual copying / devtools.
   This is a deterrent, not protection: anyone can disable it.
   ===================================================================== */
(function () {
  "use strict";

  /* 1. Quiet console: log / info / debug / warn do nothing.
        console.error is left alone so real problems stay visible. */
  try {
    var noop = function () {};
    console.log = noop;
    console.info = noop;
    console.debug = noop;
    console.warn = noop;
  } catch (e) {}

  /* 2. Block copy, cut, selection, drag, right-click and the devtools
        shortcuts. Fields stay usable so the search box still works. */
  var isField = function (t) {
    return !!t && (t.tagName === "INPUT" || t.tagName === "TEXTAREA" || t.isContentEditable === true);
  };
  var stop = function (e) {
    if (isField(e.target)) return;
    e.preventDefault();
    return false;
  };

  ["contextmenu", "selectstart", "dragstart", "copy", "cut"].forEach(function (name) {
    document.addEventListener(name, stop, true);
  });

  document.addEventListener("keydown", function (e) {
    if (isField(e.target)) return;
    var k = (e.key || "").toLowerCase();
    if (k === "f12") return stop(e);
    if (e.ctrlKey && e.shiftKey && (k === "i" || k === "j" || k === "c")) return stop(e);
    if (e.ctrlKey && (k === "u" || k === "s")) return stop(e);
  }, true);
})();

/* تحميل محرّك اللغة (assets/lang.js) على كل صفحة عامة.
   العربي افتراضي، والاختيار يُحفظ ويُطبَّق على كل الصفحات. */
(function () {
  if (window.SITE_I18N) return;
  var s = document.createElement("script");
  s.src = "assets/lang.js?v=20261210e";
  s.async = false;
  (document.head || document.documentElement).appendChild(s);
})();
