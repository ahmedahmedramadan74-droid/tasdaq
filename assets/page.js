/* =====================================================================
   صفحة داخلية (مقال / قسم / بحث): تبديل اللغة ورابط التليجرام فقط.
   لا تُحمَّل هنا ملفات الصفحة الرئيسية الكبيرة (script.js وdata/*)،
   فالصفحات الداخلية تبقى خفيفة وسريعة.
   الترجمة الكاملة (نصوص الواجهة والاتجاه والحفظ) في assets/lang.js.
   ===================================================================== */
(function(){
"use strict";
var C = window.SITE_CONTENT || {};
var TELEGRAM_URL = C.telegram_url || "";

var UI = {
  en:{siteUrl:"Tasadaq Wansor Telegram",brand:"Tasadaq Wansor",langLabel:"Language",
      joinLabel:"Join our Telegram channel",back:"← Back",
      views:"Views",
      joinMissing:"Add the Telegram link from the admin panel -> Home page"},
  ar:{siteUrl:"Tasadaq Wansor Telegram",brand:"Tasadaq Wansor",langLabel:"اللغة",
      joinLabel:"انضم إلى قناتنا على تليجرام",back:"→ رجوع",
      views:"عدد الزيارات",
      joinMissing:"أضف رابط التليجرام من لوحة التحكم ← الصفحة الرئيسية"}
};

var $ = function(s){ return document.querySelector(s) };
var $$ = function(s){ return Array.prototype.slice.call(document.querySelectorAll(s)) };

function showToast(msg){
  var t = $("#toast");
  if(!t) return;
  t.textContent = msg; t.hidden = false;
  clearTimeout(t._h);
  t._h = setTimeout(function(){ t.hidden = true }, 2600);
}

/* طبقة data-i18n فقط؛ الترجمة العامة والاتجاه والحفظ يتولاها assets/lang.js */
function applyLang(l){
  l = l === "ar" ? "ar" : "en";
  if(window.SITE_I18N){ window.SITE_I18N.set(l) }
  else {
    try { localStorage.setItem("lang", l) } catch(e){}
    document.documentElement.lang = l;
    document.documentElement.dir = l === "ar" ? "rtl" : "ltr";
  }
  $$("[data-i18n]").forEach(function(e){ if(UI[l][e.dataset.i18n]) e.textContent = UI[l][e.dataset.i18n] });
  $$("[data-i18n-aria]").forEach(function(e){ if(UI[l][e.dataset.i18nAria]) e.setAttribute("aria-label", UI[l][e.dataset.i18nAria]) });
  $$("[data-i18n-title]").forEach(function(e){ if(UI[l][e.dataset.i18nTitle]) e.title = UI[l][e.dataset.i18nTitle] });
  $$("#langMenu button").forEach(function(b){ b.classList.toggle("active", b.dataset.lang === l) });
  if(C.home){
    var h = C.home;
    [["heroTitle",h.heroTitle],["heroSub",h.heroSub],["lead",h.lead],["sectionTitle",h.sectionTitle]].forEach(function(p){
      if(p[1]){ var el = document.querySelector('[data-i18n="' + p[0] + '"]'); if(el) el.textContent = p[1] }
    });
  }
  if(window.SITE_I18N){ window.SITE_I18N.apply() }
}

var langBtn = $("#langBtn"), menu = $("#langMenu");
if(langBtn && menu){
  langBtn.onclick = function(e){ e.stopPropagation(); menu.hidden = !menu.hidden };
  document.onclick = function(){ menu.hidden = true };
  $$("#langMenu button").forEach(function(b){
    b.onclick = function(){ applyLang(b.dataset.lang); menu.hidden = true };
  });
}

var joinLink = $("#joinLink");
if(joinLink){
  if(TELEGRAM_URL){ joinLink.href = TELEGRAM_URL }
  joinLink.addEventListener("click", function(e){
    if(!TELEGRAM_URL){ e.preventDefault(); showToast(UI[document.documentElement.lang === "ar" ? "ar" : "en"].joinMissing) }
  });
}

/* العربي هو الافتراضي */
var stored = "ar";
try { stored = localStorage.getItem("lang") || "ar" } catch(e){}
applyLang(stored);
})();
