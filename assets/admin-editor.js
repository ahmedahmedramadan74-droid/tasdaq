/* =====================================================================
   محرر المقالات: Quill (مُضمَّن في المشروع، بدون أي اتصال بخدمات خارجية)
   + تحويل بين المحرر وHTML والنص العادي + إدراج صورة من مكتبة الصور.
   ===================================================================== */
(function(){
"use strict";

var wrap     = document.getElementById("editor");
var source   = document.getElementById("body_source");
var field    = document.getElementById("body_field");
var formatEl = document.getElementById("body_format");
var initial  = document.getElementById("initial_body");
var form     = field ? field.form : null;
var panel    = document.getElementById("media-panel");

var mode = "rich";
var quill = null;

function plain(html){
  var d = document.createElement("div");
  d.innerHTML = String(html || "").replace(/<\/(p|div|li|h[1-6]|blockquote)>/gi, "\n");
  return (d.textContent || "").replace(/\n{3,}/g, "\n\n").trim();
}

function fromText(text){
  return String(text || "").split(/\n{2,}/).map(function(p){
    return "<p>" + p.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/\n/g,"<br>") + "</p>";
  }).join("");
}

function html(){
  if(!quill) return source ? source.value : "";
  try {
    if(typeof quill.getSemanticHTML === "function") return quill.getSemanticHTML();
  } catch(e){}
  return quill.root.innerHTML;
}

function setMode(next){
  if(next === mode) return;
  var value = mode === "rich" ? html() : (source ? source.value : "");

  if(next === "html" && mode !== "html" && mode !== "text"){
    // rich -> html
  } else if(next === "text" && mode === "rich"){
    value = plain(value);
  } else if(next === "rich" && mode === "text"){
    value = fromText(value);
  }

  mode = next;

  document.querySelectorAll(".editor-modes .mode").forEach(function(b){
    b.classList.toggle("on", b.dataset.mode === next);
  });

  var editorWrap = document.getElementById("editor-wrap");
  if(next === "rich"){
    if(editorWrap) editorWrap.hidden = false;
    if(source) source.hidden = true;
    if(quill){
      try { quill.clipboard.dangerouslyPasteHTML(value || "") } catch(e){ quill.root.innerHTML = value || "" }
    }
    if(formatEl) formatEl.value = "html";
  } else {
    if(editorWrap) editorWrap.hidden = true;
    if(source){ source.hidden = false; source.value = value; }
    if(formatEl) formatEl.value = next === "text" ? "text" : "html";
    if(source) source.focus();
  }
}

if(wrap && typeof Quill !== "undefined"){
  quill = new Quill(wrap, {
    theme: "snow",
    placeholder: "اكتب المقال هنا...",
    modules: {
      toolbar: [
        ["bold", "italic", "underline", "strike"],
        [{ header: [2, 3, 4, false] }],
        [{ list: "ordered" }, { list: "bullet" }],
        ["blockquote", "link"],
        ["clean"]
      ]
    }
  });
  var start = initial ? initial.value : "";
  if(start){
    try { quill.clipboard.dangerouslyPasteHTML(start) } catch(e){ quill.root.innerHTML = start }
  }
  if(formatEl) formatEl.value = "html";
}

document.querySelectorAll(".editor-modes .mode").forEach(function(btn){
  btn.addEventListener("click", function(){ setMode(btn.dataset.mode) });
});

if(panel){
  var openBtn = document.getElementById("insert-media");
  var closeBtn = document.getElementById("media-close");
  if(openBtn) openBtn.addEventListener("click", function(){ panel.hidden = !panel.hidden });
  if(closeBtn) closeBtn.addEventListener("click", function(){ panel.hidden = true });
  panel.addEventListener("click", function(ev){
    var thumb = ev.target.closest ? ev.target.closest(".media-thumb") : null;
    if(!thumb) return;
    var url = thumb.getAttribute("data-url");
    if(!url) return;
    if(mode !== "rich"){
      // في وضع HTML أو النص: أضف وسم الصورة في مكان المؤشر
      if(source){
        var tag = '<p><img src="' + url + '" alt=""></p>';
        var pos = source.selectionStart || source.value.length;
        source.value = source.value.slice(0, pos) + tag + source.value.slice(pos);
      }
    } else if(quill){
      var range = quill.getSelection(true) || { index: quill.getLength() };
      quill.insertEmbed(range.index, "image", url, "user");
      quill.setSelection(range.index + 1);
    }
    panel.hidden = true;
  });
}

if(form){
  form.addEventListener("submit", function(){
    if(!field) return;
    if(mode === "rich"){ field.value = html(); if(formatEl) formatEl.value = "html" }
    else { field.value = source ? source.value : ""; if(formatEl) formatEl.value = mode === "text" ? "text" : "html" }
  });
}

// إن كان المقال محفوظًا كنص عادي، ابدأ في وضع النص العادي.
if(formatEl && formatEl.value === "text"){
  mode = "rich"; // حتى يمر التحويل من الحالة الأولى
  setMode("text");
}
})();
