# PROGRESS.md

## Current State

- **WordPress backend — فاز ۱ پیاده‌سازی شد** (افزونه `iranzamin-core` + قالب پایه `iranzamin`).
- پروتوتایپ فرانت‌اند React دست‌نخورده باقی مانده است.
- تست PHP: در سندباکس PHP وجود ندارد؛ اعتبارسنجی اجرایی باید روی محیط وردپرس (لوکال/استیجینگ) انجام شود.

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

## Frontend prototype — Completed (جلسات قبلی)

- Landing page (hero, services, partners marquee, 4-step order wizard, portfolio, process, contact, footer)
- Enterprise section (#enterprise): stat bar، 3×2 service cards، contract timeline، callback form + رویداد `chap-roshan:callback-requested`
- Dark/light theme toggle، OTP login/register (`/login`)، profile panel (`/profile`)، portfolio detail (`/portfolio/:slug`)
- قرارداد انتقال به المنتور/ووکامرس در `ELEMENTOR-HANDOFF.md`

## Next Steps — WordPress

- **فاز ۲:** CPT نرخ‌های مصوب (`irz_pricing_rule`)، مدل محصول/خدمت، پنل نرخ‌ها در پیشخوان، پیاده‌سازی کامل Pricing Engine (تعداد، متراژ، جنس، گرماژ، ابعاد، صفحات، چاپ، خدمات تکمیلی)، `POST /irz/v1/pricing/calculate` با nonce
- **فاز ۳:** ویزارد سفارش چندمرحله‌ای، آپلود امن فایل، ساخت سفارش WooCommerce با قیمت سروری و متای کامل
- **فاز ۴:** روش‌های ارسال (پست/تیپاکس/پیک)
- **فاز ۵:** گردش کار Gravity Flow، وضعیت‌های سفارش wc-irz-*، اعلان پیامکی
- **فاز ۶:** پنل کاربر/سازمان، ویجت‌های Elementor، سخت‌سازی و تست

## Blockers

- پیاده‌سازی اجرایی PHP نیازمند محیط وردپرس است (سندباکس فعلی PHP ندارد).
- هوک‌های دقیق Digits / Gravity Flow / افزونه‌های حمل‌ونقل پس از دریافت فایل ZIP نسخه‌های نصب‌شده نهایی می‌شوند (فقط برای بررسی، بدون کامیت در Git).
- نام محصولات، نرخ‌های مصوب و فرمول‌های دقیق هر محصول برای فاز ۲ نیاز است.
