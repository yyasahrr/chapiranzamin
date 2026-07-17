# DECISIONS.md

## D1 — CSS-first theming instead of a Tailwind config
- **Decision:** Use Tailwind v4 CSS variables + custom classes in `src/index.css` rather than utility classes or a UI library.
- **Why:** The site must port to an Elementor Pro / WordPress widget. Framework-agnostic CSS keeps the bundle light and the styles reusable without React.
- **Trade-off:** More CSS to write; less utility-class terseness.

## D2 — Demo auth via localStorage + OTP event contract
- **Decision:** Login/register uses a 6-digit OTP flow. In demo, any 6 digits pass. State is kept in `localStorage` under `chap-roshan-user`.
- **Why:** Lets the UI ship before the backend exists while documenting the integration contract (`ELEMENTOR-HANDOFF.md`).
- **Trade-off:** Not secure; must be replaced with Digits/WooCommerce auth before production.

## D3 — react-router-dom for routes
- **Decision:** Multi-page SPA with BrowserRouter: `/`, `/login`, `/profile`, `/portfolio/:slug`.
- **Why:** Clean separation of landing, auth, profile, and detail surfaces while remaining a single bundle.

## D4 — Centralized portfolio data
- **Decision:** All project content lives in `src/data/portfolio.ts` as a typed array.
- **Why:** A single machine-readable source of truth for both the grid and the detail pages, easy to swap for a CMS later.

## D5 — کدهای وردپرس در `wp-content/` + ممنوعیت کامیت افزونه‌های تجاری
- **Decision:** افزونه اختصاصی در `wp-content/plugins/iranzamin-core/` و قالب پایه در `wp-content/themes/iranzamin/`.`.gitignore` همه افزونه/قالب‌های دیگر، ZIPها، `wp-config.php` و فایل‌های مخفی را بیرون نگه می‌دارد.
- **Why:** ساختار آماده انتقال به هر نصب وردپرس؛ تضمین این‌که لایسنس و کد تجاری هرگز وارد ریپازیتوری عمومی نشود.
- **Trade-off:** مسیر عمیق‌تر از ریشه، ولی شفاف و استاندارد.

## D6 — مدل داده CPTمحور (سازمان، درخواست) + متای کاربر
- **Decision:** سازمان = CPT `irz_organization` (فیلدها در متا، اعضا در `_irz_members`)؛ درخواست = CPT `irz_request` با وضعیت‌های سفارشی؛ اتصال کاربر→سازمان با متای `irz_organization_id` و موبایل واحد در `irz_mobile`.
- **Why:** استفاده از APIهای استاندارد وردپرس (UI، کوئری، revisions، دسترسی) به‌جای جدول سفارشی در فاز اول؛ مهاجرت بعدی در صورت نیاز ساده است.
- **Trade-off:** کوئری‌های پیچیده گزارش‌گیری روی متا در مقیاس خیلی بزرگ کندتر از جدول اختصاصی است — در صورت نیاز فازهای بعد بازبینی می‌شود.

## D7 — نقش‌ها به‌صورت افزودنی (حفظ نقش customer ووکامرس)
- **Decision:** نقش‌های سازمانی/کارشناسی با `WP_User::add_role` اضافه می‌شوند و نقش پایه (customer) حذف نمی‌شود. مدیر کل = administrator با همه capهای `irz_*`.
- **Why:** ووکامرس به نقش customer برای حساب/سفارش‌ها تکیه دارد؛ نباید با نقش‌های سازمانی جایگزین شود.

## D8 — Digits تنها سیستم ورود؛ گرویتی فرمز فقط حامل فرم؛ اتصال معوق سازمان با موبایل
- **Decision:** احراز هویت فقط Digits (بدون GF User Registration). فرم سازمانی فقط داده جمع می‌کند؛ شناسه فرم و نگاشت فیلدها در تنظیمات. اگر مهمان فرم را پر کند، سازمان با `_irz_pending_phone` علامت می‌خورد و با اولین ورود Digits همان شماره به‌صورت خودکار متصل می‌شود.
- **Why:** تطابق با معماری درخواستی کارفرما و پوشش هر دو ترتیب ممکن (اول ورود یا اول فرم).
- **Trade-off:** تا بررسی ZIP افزونه Digits، تشخیص موبایل چندکلیدی و فیلترپذیر است (`irz_mobile_meta_keys`).

## D9 — اعتبارنامه پیامک فقط از wp-config + درایور قابل‌تعویض
- **Decision:** پیامک عملیاتی سفارش از `IRZ_SMS_Adapter` و اکشن `irz_send_sms` می‌گذرد؛ درایورها با فیلتر `irz_sms_drivers` ثبت می‌شوند؛ کلیدها فقط از ثابت‌های `wp-config.php` (مثل `IRZ_SMS_API_KEY`) خوانده می‌شوند. پیش‌فرض: درایور `none`/`log`.
- **Why:** تعویض پنل پیامکی بدون تغییر منطق سفارش + جلوگیری از نشت کلید در Git/دیتابیس.

## D10 — نسخه‌بندی قوانین قیمت و ذخیره نسخه روی سفارش
- **Decision:** نسخه قوانین قیمت (`irz_pricing_rules_version`) با هر تغییر نرخ bump و هنگام ساخت سفارش در متای سفارش ذخیره می‌شود؛ قیمت فقط سمت سرور با `IRZ_Pricing_Engine` محاسبه می‌شود.
- **Why:** سفارش‌های قبلی با تغییر نرخ‌های آینده تغییر نمی‌کنند؛ کاربر نمی‌تواند با دستکاری JS مبلغ را عوض کند.
- **Status:** از فاز ۲ پیاده‌سازی شد — bump خودکار با هش کتابخانه و کارت نرخ محصول.

## D11 — مدل نرخ دولایه: کتابخانه مشترک + کارت نرخ محصول
- **Decision:** گزینه‌های مشترک (جنس/گرماژ/چاپ/رنگ، خدمات تکمیلی) در گزینه `irz_pricing_library` با نرخ پیش‌فرض مدیریت می‌شوند؛ هر محصول (`irz_print_product`) کارت نرخ متا دارد (واحد، پله تعداد، ابعاد/متراژ، صفحات، ضریب دورو، override، تخفیف، قواعد شرطی). ویژگی‌های فعال محصول اجباری‌اند و موتور بهترین تخفیف مجاز را خودکار اعمال می‌کند.
- **Why:** جلوگیری از تکرار نرخ‌ها بین محصولات + انعطاف کامل برای «فرمول متفاوت هر محصول» بدون کدنویسی؛ ویرایشگر کتابخانه خط‌به‌خط (`key | عنوان | افزایه | ضریب`) از پیچیدگی JS تو‌در‌تو جلوگیری می‌کند.
- **Trade-off:** مدیر باید الگوی قیمت هر محصول را به این بلوک‌ها نگاشت کند؛ فرمول‌های خیلی خاص با فیلترهای `irz_product_rate_card` / `irz_pricing_result` پوشش داده می‌شوند (از جمله ضریب سفارش فوری آینده).
