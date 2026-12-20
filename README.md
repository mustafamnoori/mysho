# متجري — متجر إلكتروني عربي

متجر إلكتروني كامل مبني على **Laravel 13** و **Tailwind CSS**، بواجهة عربية (RTL) تشمل:
تصفح المنتجات والبحث والتصنيفات، السلة والكوبونات، إتمام الطلب والدفع عند الاستلام،
المفضلة، طلبات العميل وفاتورة قابلة للطباعة، ولوحة تحكم للمشرف
(منتجات، تصنيفات، طلبات، كوبونات، أسعار توصيل حسب المحافظة، إحصاءات).

## المتطلبات

- PHP 8.3 أو أحدث مع الإضافات المعتادة (`pdo_mysql`, `mbstring`, `fileinfo`, `gd` أو `imagick`)
- Composer
- Node.js 20+ و npm
- MySQL (أو أي قاعدة بيانات يدعمها Laravel)

## التثبيت

```bash
composer install
cp .env.example .env          # في ويندوز: copy .env.example .env
php artisan key:generate
```

عدّل بيانات قاعدة البيانات في `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shopmaster_db
DB_USERNAME=root
DB_PASSWORD=
```

ثم:

```bash
php artisan migrate
npm install
npm run build
```

### إنشاء حساب المشرف

لا توجد كلمة مرور افتراضية. أضف إلى `.env`:

```env
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=كلمة-مرور-قوية
```

ثم نفّذ:

```bash
php artisan db:seed --class=AdminSeeder
```

بعدها سجّل الدخول من `/login` وستجد رابط **لوحة التحكم** في قائمة الحساب.

### ربط صور المنتجات

الصور تُخزَّن في `storage/app/public`، لذلك أنشئ الرابط مرة واحدة:

```bash
php artisan storage:link
```

## التشغيل

```bash
php artisan serve
```

أو باستخدام Herd / Valet على نطاق محلي مثل `http://myshop.test` (حدّث `APP_URL` في `.env`).

للتطوير مع إعادة البناء التلقائي للأصول:

```bash
npm run dev
```

## الاختبارات

```bash
php artisan test
# أو مباشرة
vendor/bin/pest
```

تشمل الاختبارات المصادقة، الملف الشخصي، لوحة التحكم، التصنيفات، التوصيل،
وفحصاً لكل صفحات الموقع والمسارات المحمية.

## ملاحظات

- الأسعار بالدينار العراقي، والدفع عند الاستلام.
- العملة والتوصيل يُحسبان على الخادم عند تأكيد الطلب وليس من المتصفح.
- الكوبونات تدعم نسبة مئوية أو مبلغاً ثابتاً، مع حد أدنى للطلب وحد أقصى للاستخدام.
- إلغاء الطلب يعيد الكميات للمخزون ويحرّر استخدام الكوبون.
