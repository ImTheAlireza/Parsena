# Parsena (پارسنا)

مخزن محصولات برند **پارسنا** — هر محصول در پوشهٔ خودش، و سایت کلی برند در `website/`.

## ساختار

```
Parsena/
├── website/              → سایت اصلی پارسنا (parsena.ir) — لندینگ برند
├── products/
│   ├── ashna/            → محصول «آشنا» (افزونه وردپرس + لندینگ اختصاصی)
│   │   ├── ashna.php ...             سورس افزونه (ریشهٔ افزونه)
│   │   ├── ashna-landing/            لندینگ اختصاصی محصول آشنا
│   │   ├── parsna-landing/           نسخهٔ آرشیوی لندینگ برند داخل بستهٔ آشنا
│   │   ├── deliverables/             زیپ‌های آمادهٔ انتشار
│   │   └── Ashna-main.zip            آرشیو اصلی دریافتی (بکاپ)
│   └── rasadkhaneh/      → محصول «رصدخانه» (افزونه وردپرس)
│       ├── rasadkhaneh.php ...       سورس افزونه (ریشهٔ افزونه)
│       ├── rasadkhaneh.zip           بستهٔ نصبی
│       └── Rasadkhaneh-main.zip      آرشیو اصلی دریافتی (بکاپ)
```

## محصولات

| محصول | مسیر | نوع |
|---|---|---|
| آشنا | `products/ashna` | افزونه وردپرس + لندینگ |
| رصدخانه | `products/rasadkhaneh` | افزونه وردپرس |
| سایت پارسنا | `website` | لندینگ استاتیک (HTML/CSS/JS) |

## اجرای محلی سایت پارسنا

```bash
cd website
python3 serve.py 8080      # http://localhost:8080
```

## انتشار

- **سایت پارسنا (parsena.ir):** محتوای پوشهٔ `website/` را در ریشهٔ دامنه آپلود کنید (`.htaccess` شامل هدرهای امنیتی و ریدایرکت HTTPS است).
- **افزونه‌ها:** پوشهٔ محصول (`products/ashna` یا `products/rasadkhaneh`) را در `wp-content/plugins/` قرار دهید، یا از زیپ‌های آماده در `deliverables/` / `rasadkhaneh.zip` نصب کنید.

> نکته: پوشهٔ `product-images/`، `docs/` و فایل‌های README/CHECKLIST هر محصول مستندات داخلی هستند و لازم نیست روی سرور آپلود شوند.
