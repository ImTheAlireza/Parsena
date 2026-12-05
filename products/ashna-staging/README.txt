آشنا — نسخهٔ آزمایشی (Ashna Staging)
پارسنا | نسخهٔ ۳.۱.۴ (بر پایهٔ ashna-anti.zip)

این پوشه صرفاً برای تست و بررسی نسخهٔ جدید رابط کاربری (برگرفته از فایل ashna-anti.zip
در کامیت b8aa99c برنچ main) ساخته شده و پوشهٔ اصلی products/ashna بدون تغییر باقی مانده است.

اطلاعات لایسنس اعمال‌شده
------------------------
- فایل لایسنس رسمی: RTL_License_c1595a7238d64f3a.php (بدون تغییر از products/ashna)
- هش SHA-1 فعال: 9552b673b2377c68fa3025e19b17993b38b66d1e
- گیت‌های لایسنس: ashna.php، includes/class-ashna-license-guard.php و scripts/templates/rtl-protected-wrapper.php
- حداقل نیازمندی‌ها: وردپرس 5.8 و PHP 8.2 + ionCube Loader سازگار برای فایل لایسنس

بسته‌های خروجی (deliverables/)
------------------------------
- deliverables/ashna.zip             زیپ نصبی وردپرس (با ریشهٔ ashna/ و فایل لایسنس اعمال‌شده؛
                                     چهار فایل قابل‌محافظت در حالت خام هستند برای تست)
- deliverables/ashna-protection.zip  چهار فایل PHP آماده برای انکود/مبهم‌سازی پیش از فروش نهایی
- deliverables/checksums.json        مشخصات و هش SHA-256 خروجی‌ها

ساخت مجدد بسته‌ها
-----------------
python3 products/ashna-staging/scripts/package-deliverables.py
python3 products/ashna-staging/tests/package-license.py
