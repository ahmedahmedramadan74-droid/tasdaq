/* =====================================================================
   الإطارات المضافة من لوحة التحكم + نصوص الصفحة الرئيسية
   ---------------------------------------------------------------------
   البيانات تصل من PHP (من قاعدة البيانات) في window.SITE_CONTENT:
     frames        = الإطارات المضافة (العنوان، الوصف، الصورة، المعرّف)
     home          = نصوص الصفحة الرئيسية (فارغة = استخدم النص الأصلي)
     telegram_url  = رابط قناة التليجرام (زر JOIN)
   المقالات تُطبع من PHP مباشرة في الصفحة، فلا تُبنى هنا.
   لا يغيّر شيئًا في الإطارين الأصليين.
   ===================================================================== */
(function(){
"use strict";
var C = window.SITE_CONTENT || {};
C.frames = C.frames || [];
C.home   = C.home   || null;

/* الإطار الثالث: «بلّغ عن حالة محتاجة» — يفتح صفحة الفورم report-case */
var REPORT = C.report || {title:"بلغ عن حالة محتاجة",
  desc:"لو تعرف حد محتاج تبرع، ابعت بياناته لفريق الموقع. البيانات مش بتظهر على الموقع.",
  image:"images/gaza.jpg", url:"report-case"};

var esc = function(s){return String(s==null?"":s).replace(/[&<>"']/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]})};
var img = function(u){return u && (/^(images\/|uploads\/|https:\/\/)/.test(u) || (u.charAt(0)==="/" && !u.startsWith("//"))) ? u : ""};

/* الإطار الثالث: يظهر بعد الإطارين الأصليين (التاني هو المقاطعة) وقبل أي إطار مضاف */
function renderReport(){
  var fr = document.getElementById("frames");
  if(!fr) return;
  var old = fr.querySelector(".report-frame");
  if(old) old.remove();
  var a = document.createElement("a");
  a.className = "frame report-frame";
  a.href = REPORT.url || "report-case";
  a.innerHTML = '<div><h4>' + esc(REPORT.title) + '</h4><p>' + esc(REPORT.desc) + '</p></div>'
    + (img(REPORT.image) ? '<img class="thumb" src="' + esc(img(REPORT.image)) + '" alt="' + esc(REPORT.title) + '">' : '');
  var boycott = fr.querySelector('.frame[data-id="2"]');
  var dyn = fr.querySelector(".dyn-frame");
  if(boycott){ fr.insertBefore(a, boycott) } else if(dyn){ fr.insertBefore(a, dyn) } else { fr.appendChild(a) }
}

/* الإطارات المضافة: تظهر بعد الإطارين الأصليين، وتفتح صفحة frame.php */
function render(){
  var fr = document.getElementById("frames");
  if(!fr) return;
  fr.querySelectorAll(".dyn-frame").forEach(function(n){ n.remove() });
  C.frames.forEach(function(f){
    var a = document.createElement("a");
    a.className = "frame dyn-frame";
    a.href = "frame.php?id=" + encodeURIComponent(f.id);
    a.setAttribute("data-dyn", f.id);
    a.innerHTML = '<div><h4>' + esc(f.title) + '</h4><p>' + esc(f.desc) + '</p></div>'
      + (img(f.image) ? '<img class="thumb" src="' + esc(img(f.image)) + '" alt="' + esc(f.title) + '">' : '');
    fr.appendChild(a);
  });
  renderReport();
}

/* نصوص الصفحة الرئيسية: أي حقل فارغ يبقى على النص الأصلي */
function applyHome(){
  var h = C.home; if(!h) return;
  function set(sel, t){ if(t){ var e = document.querySelector(sel); if(e) e.textContent = t } }
  set('[data-i18n="heroTitle"]', h.heroTitle);
  set('[data-i18n="heroSub"]', h.heroSub);
  set('[data-i18n="lead"]', h.lead);
  set('[data-i18n="sectionTitle"]', h.sectionTitle);
  if(img(h.circleImage)){ var c = document.getElementById("homeCircle"); if(c) c.src = img(h.circleImage) }
}

/* بعد تبديل اللغة يعيد applyLang بناء شبكة الإطارات، فنعيد الإطارات المضافة */
function homeHook(){
  if(typeof applyLang !== "function") return;
  var original = applyLang;
  window.applyLang = applyLang = function(l){ original(l); applyHome(); };
}

homeHook();
render();
applyHome();
/* Set the shared-element name only on the dynamic frame the visitor taps. */
var frameLinks = document.getElementById("frames");
if (frameLinks) frameLinks.addEventListener("click", function(e){
  var a = e.target.closest("a.dyn-frame, a.report-frame");
  if (!a) return;
  var im = a.querySelector(".thumb");
  if (im) im.style.viewTransitionName = "hero";
}, true);
var framesBox = document.getElementById("frames");
if(framesBox){
  new MutationObserver(function(){
    var box = document.getElementById("frames");
    if(!box) return;
    if(!box.querySelector(".report-frame") || (!box.querySelector(".dyn-frame") && C.frames.length)) render();
  }).observe(framesBox, {childList:true});
}
})();
