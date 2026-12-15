/* يعرض الإطارات والمقالات المضافة من صفحة الإدارة (data/content.json). لا يغيّر شيئًا في الإطارات الأصلية. */
(function(){
 var C={frames:[],articles:[],donate:null,home:null};
 var esc=function(s){return String(s==null?"":s).replace(/[&<>"']/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]})};
 var nl=function(s){return esc(s).replace(/\n/g,"<br>")};
 var img=function(u){return u&&/^(images\/|https:\/\/)/.test(u)?u:""};

 function safeUrl(u){return /^(https?:\/\/|mailto:|tel:)/i.test(u||"")?u:""}
 function pct(v){v=+v||100;return Math.max(10,Math.min(100,v))}
 function blocksHtml(f){
  var bl=f.blocks||(f.body?[{type:"text",text:f.body}]:[]);
  return bl.map(function(b){
   if(b.type==="text")return '<p>'+nl(b.text)+'</p>';
   if(b.type==="image"&&img(b.src))return '<figure class="dyn-fig" style="width:'+pct(b.size)+'%"><img class="dyn-img" src="'+esc(img(b.src))+'" alt="">'+(b.caption?'<figcaption>'+esc(b.caption)+'</figcaption>':'')+'</figure>';
   if(b.type==="link"&&safeUrl(b.url))return '<p><a class="dyn-link" href="'+esc(safeUrl(b.url))+'" target="_blank" rel="noopener noreferrer">'+esc(b.label||b.url)+'</a></p>';
   return ""}).join("");
 }
 var dynOpen=false,dynY=0;
 function dynPage(){
  var p=document.getElementById("dynPage");
  if(!p){p=document.createElement("main");p.id="dynPage";p.className="view";p.hidden=true;
   p.innerHTML='<button id="dynBack" class="back"></button><img id="dynHero" class="gallery-hero" src="" alt=""><h2 id="dynTitle" class="g-title"></h2><div id="dynBody" class="dyn-body"></div>';
   document.getElementById("gallery").parentNode.appendChild(p);
   p.querySelector("#dynBack").onclick=function(){if(dynOpen){try{history.back()}catch(e){closeDyn()}}};
  }
  return p;
 }
 function openDyn(f){
  var p=dynPage(),hero=p.querySelector("#dynHero"),bb=document.getElementById("backBtn");
  p.querySelector("#dynBack").textContent=bb?bb.textContent:"←";
  if(img(f.image)){hero.src=img(f.image);hero.hidden=false;hero.style.width=pct(f.heroSize)+"%";hero.style.marginInline="auto"}else{hero.removeAttribute("src");hero.hidden=true}
  p.querySelector("#dynTitle").textContent=f.title||"";
  p.querySelector("#dynBody").innerHTML=blocksHtml(f);
  dynY=window.scrollY;document.getElementById("home").hidden=true;p.hidden=false;scrollTo(0,0);dynOpen=true;
  try{history.pushState({d:1,dyn:1},"")}catch(e){}
 }
 function closeDyn(){
  var p=document.getElementById("dynPage");if(p)p.hidden=true;
  document.getElementById("home").hidden=false;scrollTo(0,dynY);dynOpen=false;
 }
 addEventListener("popstate",function(){if(dynOpen)closeDyn()});
 function render(){
  var fr=document.getElementById("frames"); if(!fr) return;
  fr.querySelectorAll(".dyn-frame").forEach(function(n){n.remove()});
  C.frames.forEach(function(f){
   var b=document.createElement("button");b.className="frame dyn-frame";b.dataset.dyn=f.id;
   b.innerHTML='<div><h4>'+esc(f.title)+'</h4><p>'+esc(f.desc)+'</p></div>'+(img(f.image)?'<img class="thumb" src="'+esc(img(f.image))+'" alt="">':'');
   b.onclick=function(){openDyn(f)};
   fr.appendChild(b);
  });
  var sec=document.getElementById("dynArticles");
  if(!C.articles.length){if(sec)sec.remove();return}
  if(!sec){sec=document.createElement("section");sec.id="dynArticles";fr.parentNode.appendChild(sec)}
  sec.innerHTML='<hr><h3 class="section-title">المقالات</h3>'+C.articles.map(function(a){
   return '<article class="dyn-article">'+(img(a.image)?'<img class="dyn-img" style="display:block;margin:0 auto;width:'+pct(a.size)+'%" src="'+esc(img(a.image))+'" alt="">':'')+'<h4>'+esc(a.title)+'</h4><small>'+esc(a.date||"")+'</small><p>'+nl(a.text)+'</p></article>'}).join("");
 }


 function applyHome(){
  var h=C.home; if(!h)return;
  function set(sel,t){if(t){var e=document.querySelector(sel);if(e)e.textContent=t}}
  set('[data-i18n="heroTitle"]',h.heroTitle);set('[data-i18n="heroSub"]',h.heroSub);set('[data-i18n="lead"]',h.lead);set('[data-i18n="sectionTitle"]',h.sectionTitle);
  if(img(h.circleImage)){var c=document.getElementById("homeCircle");if(c)c.src=img(h.circleImage)}
  [["1",h.f1],["2",h.f2]].forEach(function(p){var f=p[1];if(!f)return;var b=document.querySelector('#frames .frame[data-id="'+p[0]+'"]');if(!b)return;
   if(f.title){var t=b.querySelector("h4");if(t)t.textContent=f.title}
   if(f.desc){var d=b.querySelector("p");if(d)d.textContent=f.desc}
   if(img(f.image)){var m=b.querySelector("img.thumb");if(m)m.src=img(f.image)}});
 }
 function homeHook(){
  if(typeof applyLang!=="function")return;
  var o=applyLang; window.applyLang=applyLang=function(l){o(l);applyHome()};
 }
 function donateHook(){
  if(typeof renderGallery!=="function")return;
  var orig=renderGallery;
  window.renderGallery=renderGallery=function(id){
   orig(id);
   var d=C.donate; if(String(id)!=="1"||!d)return;
   if(d.title){var t=document.getElementById("gTitle");if(t)t.textContent=d.title}
   if(d.text){var x=document.getElementById("gText");if(x)x.textContent=d.text}
   if(d.cards){
    var cb=typeof copyBtn==="function"?copyBtn:function(){return""};
    document.getElementById("grid").innerHTML=d.cards.map(function(k){
     return '<article class="card"><img style="display:block;margin-inline:auto;width:'+pct(k.size)+'%" src="'+esc(img(k.image)||"images/gallery1-1.svg")+'" alt="" loading="lazy"><h5><span>'+esc(k.title)+'</span>'+cb("copyName")+'</h5><p><span>'+nl(k.desc)+'</span>'+cb("copyDesc")+'</p></article>'}).join("");
   }
  };
 }
 donateHook();homeHook();
 fetch("data/content.json?t="+Date.now()).then(function(r){return r.json()}).then(function(j){
  C.frames=j.frames||[];C.articles=j.articles||[];C.donate=j.donate||null;C.home=j.home||null;render();applyHome();
  new MutationObserver(function(){if(!document.querySelector("#frames .dyn-frame")&&C.frames.length)render()}).observe(document.getElementById("frames"),{childList:true});
 }).catch(function(){});
})();
