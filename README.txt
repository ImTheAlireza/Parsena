پارسنا — مخزن محصولات برند
==========================

website/                 سایت کلی پارسنا (parsena.ir) — لندینگ برند
  index.html  css/  js/  assets/  .htaccess  serve.py  tests/
  ➜ محتوای همین پوشه روی ریشهٔ دامنه parsena.ir آپلود می‌شود.

products/ashna/          محصول «آشنا» — افزونهٔ ورود و ثبت‌نام وردپرس (v3.2.0 منتشرشده)
  ashna.php …            فایل‌های افزونه (بیلد ۳.۲.۰)
  ashna-landing/         لندینگ محصول → parsena.ir/ashna/
  product-images/        کاور، گالری، اینفوگرافیک، آیکون
  rightchin/             متن صفحهٔ محصول راست‌چین
  archive-v3.1.4-src/    سورس ماژولار نسخهٔ ۳.۱.۴ (فقط آرشیو)
  scripts/ tools/ tests/

products/ashna-staging/  سورس نسخهٔ بعدی آشنا (بیلد استیجینگ ۳.۲.۰+)

products/rasadkhaneh/    محصول «رصدخانه» — افزونهٔ وردپرس (v2.0.1)

قاعده: هر چیز مربوط به سایت برند در website/ و هر چیز مربوط به محصول در پوشهٔ خودش.

دانلود سریع (بسته‌های آماده)
-----------------------------
ashna-landing.zip         محتوای products/ashna/ashna-landing  → public_html/ashna/
parsena-website.zip       محتوای website/                     → ریشهٔ parsena.ir
  ساخت مجدد: ./scripts/build-site-zips.sh

پنل داخل صفحهٔ فرود (بخش #admin)
---------------------------------
مارک‌آپ پنل، رندر واقعی includes/admin/views/settings-page.php است و CSS/JS آن
همان فایل‌های خود افزونه؛ هیچ بازسازی دستی‌ای در کار نیست. اگر ویوهای افزونه
عوض شدند، سه اسکریپت زیر دوباره اجرا می‌شوند (نیازمند @php-wasm/node):
  node scripts/panel-render/render.js
  python3 scripts/panel-render/make-panel.py
  python3 scripts/panel-render/inject-panel.py
