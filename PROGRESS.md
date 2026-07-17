# PROGRESS.md

## Current State

- **WordPress backend — فاز ۱ و فاز ۲ پیاده‌سازی شد** (افزونه `iranzamin-core` v0.2.0 + قالب پایه `iranzamin`).
- پروتوتایپ فرانت‌اند React دست‌نخورده باقی مانده است.
- تست PHP: در سندباکس PHP وجود ندارد؛ اعتبارسنجی سینتکس با php-parser (همه فایل‌ها OK) انجام شد و تست واحد موتور در `tests/php/` برای اجرا روی محیط وردپرس آماده است.

## WordPress — Completed (فاز ۱)

- اسکلت افزونه `wp-content/plugins/iranzamin-core/` با لودر خودکار و ارکستراتور ماژول (`IRZ_Plugin`)
- ۱۶ ماژول مطابق ساختار توافق‌شده — ماژول‌های فاز ۲ تا ۶ به‌صورت اسکلت مستند و بی‌اثر
- نقش‌ها و دسترسی‌ها: مدیر سازمان، کاربر سازمان، کارشناس پشتیبانی/طراحی/چاپ، مدیر مالی + capهای `irz_*` برای مدیر کل (اعمال افزودنی، حفظ نقش customer ووکامرس)
- CPT `irz_organization` با متای کامل فیلدهای فرم سازمانی + متاباکس اطلاعات/اعضا + ستون‌های لیست
- CPT `irz_request` با ۴ وضعیت: ثبت‌شده، در حال بررسی، تأییدشده، ردشده
- اتصال Gravity Forms: انتخاب فرم و نگاشت فیلدها از تنظیمات، اعتبارسنجی شناسه ملی (فرمت + یکتایی)، ساخت رکورد سازمان
- اتصال Digits (دفاعی): ذخیره موبایل نرمال در `irz_mobile`، اتصال خودکار سازمان‌های «در انتظار» پس از اولین ورود
- آداپتور پیامک جدا از OTP با درایورهای `none`/`log`، اکشن `irz_send_sms`، فیلتر `irz_sms_drivers`
- REST: `GET /irz/v1/organization/me` با permission checks
- پنل مدیریت: منوی «چاپ ایران‌زمین»، تنظیمات چندتب (عمومی/فرم سازمانی/پیامک/وضعیت اتصالات)، محدودسازی پیشخوان برای نقش‌های غیرمدیر
- شورت‌کدها: `[irz_organization_name]`، `[irz_user_mobile]`
- قالب پایه `wp-content/themes/iranzamin/` (سبک، RTL، پشتیبانی WooCommerce، آماده المنتور)
- `.gitignore`: ممنوعیت کامیت افزونه‌های تجاری، ZIPها، wp-config و اسرار
- مستندات: `README.md` ریشه + `README.md` افزونه + تصمیم‌های D5 تا D10 در DECISIONS.md

## WordPress — Completed (فاز ۲)

- CPT `irz_print_product` («محصولات چاپی») + متاباکس «کارت نرخ محصول» با ۸ بخش کامل:
  واحد محاسبه، قیمت پایه، نرخ پلکانی تعداد، حداقل/حداکثر/گام تعداد، سایزهای ثابت (ضریب/افزایش واحد)،
  ابعاد سفارشی با متراژ و حداقل متراژ، تعداد صفحات، ضریب چاپ دورو، ویژگی‌ها و خدمات با override،
  تخفیف‌ها، قواعد شرطی (ضریب بر اساس انتخاب)
- کتابخانه نرخ‌های مصوب (گزینه `irz_pricing_library` + تب «قیمت‌گذاری و نرخ‌ها»):
  گروه‌های ویژگی مشترک (جنس/گرماژ/نوع چاپ/رنگ با قالب خط‌به‌خط `key | عنوان | افزایه | ضریب`) و خدمات تکمیلی
- موتور قیمت‌گذاری سمت سرور (`IRZ_Pricing_Engine::calculate`) با خط لوله کامل اعتبارسنجی → پله → ویژگی →
  متراژ → ضرایب → خدمات → بهترین تخفیف خودکار → رند؛ خروجی breakdown + notes + rules_version
- نسخه‌بندی قوانین: bump خودکار با تغییر کتابخانه یا کارت نرخ محصول (تشخیص با هش)
- REST: `POST /irz/v1/pricing/calculate` با اسکیمای ورودی، sanitize و permission (پیش‌فرض ورود؛ فیلتر `irz_pricing_public`)
- اکشن ساخت ۳ محصول نمونه (کارت ویزیت/تراکت/بنر فلکس) با nonce + capability برای تست سریع
- اسکریپت پیشخوان `assets/admin/rates.js` (تکرارشونده‌ها + تاگل overrideها) فقط در صفحات مربوط
- تست واحد موتور در `tests/php/test-pricing-engine.php` (پله، متراژ، خدمت، تخفیف، خطاها) برای اجرا با WP test suite
- فیلترهای توسعه: `irz_product_rate_card`، `irz_pricing_result`، `irz_pricing_public` (آماده‌سازی ضریب سفارش فوری آینده)

## Frontend prototype — Completed (جلسات قبلی)

- Landing page (hero, services, partners marquee, 4-step order wizard, portfolio, process, contact, footer)
- Enterprise section (#enterprise): stat bar، 3×2 service cards، contract timeline، callback form + رویداد `chap-roshan:callback-requested`
- Dark/light theme toggle، OTP login/register (`/login`)، profile panel (`/profile`)، portfolio detail (`/portfolio/:slug`)
- قرارداد انتقال به المنتور/ووکامرس در `ELEMENTOR-HANDOFF.md`

## Next Steps — WordPress

- **فاز ۳:** ویزارد سفارش چندمرحله‌ای (هفت مرحله مطابق سند)، آپلود امن فایل با کنترل دسترسی، ساخت سفارش WooCommerce با قیمت سروری + متای کامل + نسخه قوانین
- **فاز ۴:** روش‌های ارسال (پست/تیپاکس/پیک)
- **فاز ۵:** گردش کار Gravity Flow، وضعیت‌های سفارش wc-irz-*، اعلان پیامکی
- **فاز ۶:** پنل کاربر/سازمان، ویجت‌های Elementor، سخت‌سازی و تست

## Blockers

- پیاده‌سازی اجرایی PHP نیازمند محیط وردپرس است (سندباکس فعلی PHP ندارد).
- هوک‌های دقیق Digits / Gravity Flow / افزونه‌های حمل‌ونقل پس از دریافت فایل ZIP نسخه‌های نصب‌شده نهایی می‌شوند (فقط برای بررسی، بدون کامیت در Git).
- نرخ‌های مصوب واقعی هر محصول باید از پیشخوان (کارت نرخ محصول + کتابخانه نرخ‌ها) توسط مدیر وارد شود؛ محصولات نمونه قیمت فرضی دارند.
