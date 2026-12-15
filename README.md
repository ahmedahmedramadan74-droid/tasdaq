# تصدّق وانصر — Tasdaq W Ansor

موقع تبرّع عربي بالكامل (RTL) يجمع حالات الأشخاص الأكثر احتياجًا في قطاع غزة، ويعرض حساباتهم
وأرقامهم الموثّقة حتى تصل الصدقات إليهم مباشرة. الموقع مبني بـPHP وقاعدة بيانات MySQL،
ولوحة تحكم كاملة تتيح إدارة كل المحتوى دون لمس الكود.

---

## الموقع المنشور
`https://tasdaq-w-ansar.infinityfree.me/`

> ملاحظة: الموقع متوقف مؤقتًا وقت كتابة هذا الملف (يُعاد تشغيله بإزالة كتلة الحجب من `.htaccess`).
> عند تشغيله من جديد، يعمل الرابط أعلاه كما هو.

## التقنيات
- **الواجهة الخلفية:** PHP 8 (بدون أي إطار عمل)، MySQL عبر MySQLi.
- **الواجهة الأمامية:** HTML وCSS وJavaScript عادي، بلا مكتبات بناء أو npm.
- **الاستضافة:** Apache / LiteSpeed مع `mod_rewrite` لإعادة كتابة الروابط، ومجلد `htdocs` هو جذر الموقع.
- **الخطوط:** من Google Fonts.
- **محرر المحتوى في لوحة التحكم:** Quill (مضمّن داخل `assets/quill`).

## التشغيل محليًا
1. ثبّت PHP 8.1 أو أحدث مع إضافة `mysqli`، وسيرفر MySQL.
2. أنشئ قاعدة بيانات جديدة، ثم استورد `schema.sql`.
3. انسخ `config.sample.php` إلى `config.php` واملأ بيانات الاتصال:
   `host` و`name` و`user` و`pass`، واضبط `install_key` على نص عشوائي طويل.
4. تأكد أن `uploads/` و`data/` قابلة للكتابة.
5. شغّل الموقع:
   ```bash
   php -S localhost:8000
   ```
   ثم افتح `http://localhost:8000`.
6. على استضافة Apache تأكد من أن `.htaccess` مرفوع، فهو الذي يوجّه الروابط مثل `/accounts` إلى `index.php`.

## خريطة المجلدات
```
index.php            الصفحة الرئيسية (النصوص، الإطارات، البحث)
item.php             صفحة الحالة الواحدة
frame.php            صفحة إطار من لوحة التحكم
section.php          صفحة قسم
article.php          صفحة مقال
report.php           نموذج «بلّغ عن حالة محتاجة»
search.php           البحث في الموقع
track.php            عدّاد الزيارات
admin/               لوحة التحكم كاملة (مقالات، أقسام، إطارات، حالات، روابط، زيارات، صور، نصوص الرئيسية)
includes/            الملفات المشتركة (الاتصال بقاعدة البيانات، تنقية المدخلات، دوال الحالات)
templates/           الهيدر والفوتر وبطاقات المقالات والترقيم
assets/              ملفات الواجهة: اللغة، محرر Quill، الحماية، سكربتات الصفحات
data/                محتوى ثابت بصيغة JS (المصادر، الصور، الترجمات)
images/              صور الموقع الثابتة
uploads/             الصور المرفوعة من لوحة التحكم
videos/              فيديوهات الموقع
script.js            السكربت الرئيسي للواجهة
style.css            تنسيقات الموقع
dynamic.css / dynamic.js   تنسيقات وسكربتات العناصر المضافة من لوحة التحكم
schema.sql           هيكل قاعدة البيانات
config.sample.php    نموذج ملف الإعدادات
.htaccess            قواعد الروابط والحماية والكاش
```

## لوحة التحكم
- العنوان: `/admin/`
- الدخول بكلمة المرور المحددة في الإعدادات.
- من اللوحة تُدار: المقالات، الأقسام، الإطارات، الحالات (بما فيها بياناتها وصورها)، الروابط، الزيارات، الصور، ونصوص الصفحة الرئيسية.

## ملاحظات
- الصور المرفوعة تُخزَّن في `uploads/`، ولا تُقبل هناك ملفات PHP (محمي بـ`.htaccess`).
- ملف `config.php` غير مرفوع للمستودع، ويُبنى محليًا من `config.sample.php`.
- الخطوط تُحمَّل من Google Fonts، فالاتصال بالإنترنت مطلوب لعرض الموقع بشكله الصحيح.
- الفيديو المستخدم في صفحة «التبرع وعرض الحسابات» هو `1-case-reel-land.mp4` مع صورته `2-case-reel-land.jpg`.

## الرخصة والتواصل
- © 2026 — جميع الحقوق محفوظة لصاحب المشروع. الكود ليس مفتوح المصدر ولا يُسمح بإعادة نشره أو استخدامه دون إذن.
- للتواصل: [github.com/ahmedahmedramadan74-droid](https://github.com/ahmedahmedramadan74-droid)

---

## English summary

**Tasdaq W Ansor** is a fully Arabic (RTL) donation site that lists people in need in the Gaza Strip with
their verified accounts and contact numbers, so donations reach them directly. It also includes a boycott
products guide and a complete admin panel for managing all content without touching code.

- **Live:** https://tasdaq-w-ansar.infinityfree.me/ (currently paused; re-enable by removing the block at the top of `.htaccess`)
- **Stack:** PHP 8 (no framework), MySQL (MySQLi), plain HTML/CSS/JS, Apache `mod_rewrite`, Google Fonts, Quill for the admin editor.
- **Run locally:** import `schema.sql` into MySQL, copy `config.sample.php` to `config.php` and fill in the database details, make `uploads/` writable, then `php -S localhost:8000`.
- **Admin:** `/admin/`, password protected, manages articles, sections, frames, cases, links, views, images and the home page texts.
- **Licence:** proprietary, all rights reserved. Not open source; no reuse or redistribution without permission.
- **Contact:** [github.com/ahmedahmedramadan74-droid](https://github.com/ahmedahmedramadan74-droid)
