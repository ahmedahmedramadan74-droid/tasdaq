/* =====================================================================
   محرّك اللغة: عربي (افتراضي) ⇄ إنجليزي
   ---------------------------------------------------------------------
   - كل نصوص الواجهة مكتوبة داخل هذا الملف (قاموس)، بلا أي خدمة ترجمة خارجية.
   - يترجم: عناصر data-i18n (عبر ملفات الصفحة)، وكل نص عربي مطابق للقاموس،
     و placeholder / aria-label / title / alt، وعنوان الصفحة، والاتجاه (rtl/ltr).
   - الاختيار يُحفظ في localStorage ويُطبَّق على كل صفحات الموقع.
   - المحتوى القادم من لوحة التحكم (البطاقات والمقالات والمنتجات) يبقى عربيًا:
     لا يُترجم إلا النص الموجود في القاموس حرفيًا.
   ===================================================================== */
(function () {
  "use strict";

  var KEY = "lang", DEFAULT = "ar";
  var lang = DEFAULT;
  try { var s = localStorage.getItem(KEY); if (s === "ar" || s === "en") lang = s; } catch (e) {}

  /* ---------- القاموس: النص العربي كما هو ⇐ النص الإنجليزي ---------- */
  var EN = {
    /* الهيدر والقوائم */
    "الرئيسية": "Home",
    "الأقسام": "Sections",
    "ابحث في الموقع": "Search the site",
    "بحث": "Search",
    "→ رجوع": "← Back",
    "الرجوع إلى الصفحة الرئيسية": "Back to the home page",
    "انضم إلى قناتنا على تليجرام": "Join our Telegram channel",
    "اللغة": "Language",

    /* صفحات الخطأ والبحث */
    "هذه الصفحة غير موجودة.": "This page does not exist.",
    "هذا الإطار غير موجود أو غير منشور.": "This frame does not exist or is not published.",
    "البحث": "Search",
    "اكتب حرفين على الأقل للبحث.": "Type at least two characters to search.",
    "لا توجد نتائج.": "No results.",
    "نتائج البحث": "Search results",

    /* نموذج الإبلاغ عن حالة */
    "بلغ عن حالة محتاجة": "Report a case in need",
    "لو تعرف شخص أو أسرة محتاجة تبرع، اكتب بياناتها هنا. فريق تصدّق وانصر بيراجع كل حالة قبل ما تنشر، وبيتواصل مع صاحب الحالة للتأكد.":
      "If you know a person or a family in need of a donation, write their details here. The Tasadaq Wansor team reviews every case before it is published and contacts the person to verify it.",
    "اترك هذا الحقل فارغًا": "Leave this field empty",
    "اسم الشخص المحتاج": "Name of the person in need",
    "الاسم الأول واسم العائلة": "First and last name",
    "رقم تواصل أو حساب للشخص": "Contact number or account for the person",
    "رقم واتساب أو حساب إنستجرام أو تليجرام": "WhatsApp number, Instagram or Telegram account",
    "بنحتاجه عشان نتأكد من الحالة قبل النشر. مش هيظهر على الموقع.":
      "We need it to verify the case before publishing. It will not appear on the site.",
    "البلد أو المنطقة": "Country or area",
    "مثال: غزة - خان يونس": "Example: Gaza - Khan Younis",
    "نوع المساعدة المطلوبة": "Type of help needed",
    "اختر…": "Choose…",
    "تبرع مالي": "Financial donation",
    "طعام ومياه": "Food and water",
    "ملابس": "Clothes",
    "علاج ودواء": "Medical treatment and medicine",
    "سكن وإيواء": "Housing and shelter",
    "تعليم ومستلزمات دراسة": "Education and school supplies",
    "حاجة أخرى": "Other need",
    "وصف الحالة": "Case description",
    "مين الشخص، إيه ظروفه، وإيه اللي محتاجه بالظبط؟":
      "Who is the person, what are their circumstances, and what exactly do they need?",
    "رابط حساب أو منشور يوضح الحالة (اختياري)": "Link to an account or post showing the case (optional)",
    "بياناتك إنت (اختياري)": "Your details (optional)",
    "بيانات المرسل (اختياري)": "Sender details (optional)",
    "لو حابب نعرف مين بلّغ، أو نقدر نرجعلك بسؤال عن الحالة. مش بتظهر على الموقع.":
      "If you would like us to know who reported it, or to be able to ask you a question about the case. It does not appear on the site.",
    "لو حابب نعرف مين بلّغ، أو نقدر نرجّعلك بسؤال عن الحالة. مش بيتظهر على الموقع.":
      "If you would like us to know who reported it, or to be able to ask you a question about the case. It does not appear on the site.",
    "اسمك": "Your name",
    "اسمك (اختياري)": "Your name (optional)",
    "رقمك": "Your number",
    "01xxxxxxxxx (اختياري)": "01xxxxxxxxx (optional)",
    "إرسال الحالة": "Send the case",
    "بإرسالك الحالة، أنت بتأكد إن البيانات صحيحة على حد علمك.":
      "By sending the case you confirm the information is correct to the best of your knowledge.",
    "تم إرسال الحالة، شكرًا لك.": "The case was sent. Thank you.",
    "تم استلام الحالة بنجاح.": "The case was received.",
    "من فضلك املأ الحقول المطلوبة.": "Please fill in the required fields.",

    /* إطار «بلّغ عن حالة محتاجة» في الرئيسية (dynamic.js) */
    "لو تعرف حد محتاج تبرع، ابعت بياناته لفريق الموقع. البيانات مش بتظهر على الموقع.":
      "If you know someone who needs a donation, send their details to the site team. The details do not appear on the site.",

    /* رسائل الإرسال والبحث */
    "وصلتنا الحالة، شكرًا لك.": "We received the case. Thank you.",
    "هنراجعها ونتواصل مع صاحبها للتأكد قبل أي نشر. مش محتاج تبعت تاني.":
      "We will review it and contact the person to verify before anything is published. You do not need to send it again.",
    "اكتب كلمة أو أكثر للبحث في كل المقالات المنشورة.": "Type one or more words to search all published articles.",
    "المزيد من": "More from",
    "قاعدة البيانات غير مهيّأة بعد. افتح install.php لإعداد الجداول، ثم احذف الملف.":
      "The database is not set up yet. Open install.php to create the tables, then delete that file.",

    /* أجزاء عناوين الصفحات */
    "تصدق وانصر": "Tasadaq Wansor",
    "للتبرع وعرض الحسابات": "Donate and view accounts",
    "دليل منتجات المقاطعة": "Boycott products guide",

    /* نصوص الرئيسية الثابتة */
    "يجري حالياً تحديث الموقع وهناك المزيد في الطريق وسنوافيكم بالمستجدات فور إضافة تحديثات أخرى":
      "The site is being updated and there is more on the way. We will keep you posted as soon as new updates are added."
  };

  /* عناوين الصفحات (document.title) */
  var TITLES = {
    "تصدق وانصر": "Tasadaq Wansor",
    "بلغ عن حالة محتاجة - تصدق وانصر": "Report a case in need - Tasadaq Wansor",
    "الصفحة غير موجودة - تصدق وانصر": "Page not found - Tasadaq Wansor",
    "البحث - تصدق وانصر": "Search - Tasadaq Wansor"
  };

  /* بدايات نصوص تُبنى مع متغير (نتائج البحث مثلًا) */
  var PREFIX = [
    ["لا توجد نتائج لـ «", "No results for «"],
    ["نتيجة لـ «", "Result for «"],
    ["المزيد من ", "More from "]
  ];

  var ATTRS = ["placeholder", "aria-label", "title", "alt", "value"];
  var norm = function (t) { return String(t).replace(/\s+/g, " ").trim(); };
  var lookup = function (t) { var k = norm(t); return Object.prototype.hasOwnProperty.call(EN, k) ? EN[k] : null; };

  var textOrig = new WeakMap();   // عقدة نصية ⇐ النص العربي الأصلي
  var attrOrig = new WeakMap();   // عنصر ⇐ {اسم الخاصية: النص العربي}
  var titleOrig = null;
  var writing = false, listeners = [];

  function setHtml(l) {
    var h = document.documentElement;
    h.setAttribute("lang", l);
    h.setAttribute("dir", l === "ar" ? "rtl" : "ltr");
  }

  function translateText(root) {
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode: function (n) {
        if (!n.nodeValue || !n.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
        var p = n.parentNode; if (!p) return NodeFilter.FILTER_REJECT;
        var tag = p.nodeName;
        if (tag === "SCRIPT" || tag === "STYLE" || tag === "NOSCRIPT") return NodeFilter.FILTER_REJECT;
        return NodeFilter.FILTER_ACCEPT;
      }
    }, false);
    var nodes = [], n;
    while ((n = walker.nextNode())) nodes.push(n);
    nodes.forEach(function (t) {
      if (lang === "en") {
        if (textOrig.has(t)) return;
        var en = lookup(t.nodeValue);
        if (en === null) {
          var k = norm(t.nodeValue);
          for (var pi = 0; pi < PREFIX.length; pi++) {
            if (k.indexOf(PREFIX[pi][0]) === 0) { en = PREFIX[pi][1] + k.slice(PREFIX[pi][0].length); break; }
          }
        }
        if (en === null) return;
        var lead = /^\s*/.exec(t.nodeValue)[0], trail = /\s*$/.exec(t.nodeValue)[0];
        textOrig.set(t, t.nodeValue);
        writing = true; t.nodeValue = lead + en + trail; writing = false;
      } else if (textOrig.has(t)) {
        writing = true; t.nodeValue = textOrig.get(t); writing = false;
      }
    });
  }

  function translateAttrs(root) {
    if (!root || root.nodeType !== 1) return;
    var els = [root].concat(Array.prototype.slice.call(root.querySelectorAll("[placeholder],[aria-label],[title],[alt],[value]")));
    els.forEach(function (el) {
      var store = attrOrig.get(el);
      ATTRS.forEach(function (a) {
        if (!el.hasAttribute(a)) return;
        if (lang === "en") {
          var en = lookup(el.getAttribute(a));
          if (en === null) return;
          if (!store) { store = {}; attrOrig.set(el, store); }
          if (!(a in store)) store[a] = el.getAttribute(a);
          el.setAttribute(a, en);
        } else if (store && (a in store)) {
          el.setAttribute(a, store[a]);
        }
      });
    });
  }

  /* العناصر التي كُتبت في القالب باتجاه عربي (مثل نموذج الإبلاغ) تتبع لغة الصفحة،
     بينما تبقى حقول الروابط والأرقام (dir="ltr") وحقول dir="auto" كما هي. */
  var dirTracked = [];
  function applyDir() {
    var want = lang === "ar" ? "rtl" : "ltr";
    var els = document.querySelectorAll('[dir="rtl"]');
    for (var i = 0; i < els.length; i++) {
      var el = els[i];
      if (el.tagName === "INPUT" || el.tagName === "TEXTAREA") continue;
      if (dirTracked.indexOf(el) === -1) dirTracked.push(el);
    }
    for (var j = 0; j < dirTracked.length; j++) dirTracked[j].setAttribute("dir", want);
  }

  function applyTitle() {
    if (titleOrig === null) titleOrig = document.title;
    if (lang === "en") {
      var en = TITLES[norm(titleOrig)];
      if (en) { document.title = en; return; }
      /* عنوان مُركّب (بحث/قسم): نترجم كل مقطع على حدة */
      var parts = norm(titleOrig).split(/(\s+-\s+|:\s*)/);
      var changed = false;
      for (var i = 0; i < parts.length; i++) {
        var seg = parts[i];
        if (!seg || /^\s+-\s+$/.test(seg) || /:\s*$/.test(seg)) continue;
        var tr = lookup(seg);
        if (tr !== null) { parts[i] = tr; changed = true; }
      }
      document.title = changed ? parts.join("") : titleOrig;
    } else {
      document.title = titleOrig;
    }
  }

  function apply(root) {
    setHtml(lang);
    translateText(root || document.body);
    translateAttrs(root || document.body);
    applyDir();
    applyTitle();
    listeners.forEach(function (fn) { try { fn(lang); } catch (e) { if (window.console) console.error(e); } });
  }

  function set(l) {
    lang = l === "en" ? "en" : "ar";
    try { localStorage.setItem(KEY, lang); } catch (e) {}
    apply();
  }

  window.SITE_I18N = {
    get lang() { return lang; },
    set: set,
    apply: apply,
    t: function (s) { return lookup(s) || s; },
    onChange: function (fn) { listeners.push(fn); },
    dict: EN
  };

  /* اتجاه الصفحة من أول لحظة (قبل الرسم) ثم الترجمة بعد جاهزية الصفحة */
  setHtml(lang);
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () { apply(); });
  } else {
    apply();
  }

  /* أي محتوى يُضاف لاحقًا (إطارات، بطاقات، رسائل) يُترجم أيضًا */
  var pending = null;
  var obs = new MutationObserver(function () {
    if (writing || lang !== "en") return;
    if (pending) return;
    pending = setTimeout(function () { pending = null; apply(); }, 60);
  });
  var startObs = function () {
    if (document.body) obs.observe(document.body, { childList: true, subtree: true, characterData: true });
  };
  if (document.body) startObs(); else document.addEventListener("DOMContentLoaded", startObs);
})();
