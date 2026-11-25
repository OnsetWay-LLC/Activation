# OnsetWay Activation

خدمة تفعيل واشتراكات **مستقلة** بتخدم أكثر من منتج (الصالون، المطعم، …). كل منتج نظام منفصل بلغته وقاعدته (Laravel أو Node أو غيره)، وبيرتبط بالخدمة عبر HTTP موقّع فقط — ما في قاعدة بيانات مشتركة ولا كود مشترك.

| الجزء | المجلد | التقنية |
|---|---|---|
| الخادم (API) | الجذر | Laravel 12 · PostgreSQL · JWT |
| لوحة إدارة المنصة | `dashboard/` | React · TypeScript · Vite |
| موقع التسجيل والتفعيل للعميل | `client/` | React · TypeScript · Vite · i18next |

## الفكرة باختصار

```
العميل ← موقع التسجيل (client/) ← يختار باقة المنتج ← يدفع ← الأدمن يتحقق ← رابط تفعيل
                                                                              │
                     ┌────────────────────────────────────────────────────────┘
                     ▼
     خدمة التفعيل ── POST موقّع (tenant.provision) ──►  المنتج ينشئ المستأجر وحساب المالك
                     ◄── 2xx {external_ref} ─────────
                     ── أحداث موقّعة (subscription.*) ──►  المنتج يحدّث الحدود/الحالة
     المنتج ── GET موقّع /api/product/v1/tenants/{id}/license ──►  ترخيص JWT (RS256)
```

- **المنتج** (`products`): كود، روابط الإنشاء والأحداث، رابط التطبيق، سر التوقيع، بادئة كود العميل.
- **الباقات والتسجيلات والعملاء** كلها مربوطة بمنتج واحد.
- **الترخيص** توكن RS256 بيتحقق منه المنتج محلياً بالمفتاح العام — ما بيحتاج يسأل الخدمة كل طلب.

## التشغيل محلياً

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
# عدّلي DB_* في .env (قاعدة PostgreSQL جديدة، مثلاً onsetway_activation) ثم:
php artisan migrate --path=database/migrations/central
php artisan migrate
php artisan db:seed
php artisan license:keys            # مفاتيح الترخيص (مرة وحدة)
php artisan serve
php artisan queue:work              # الإنشاء والأحداث بتشتغل بالطابور
php artisan schedule:work           # webhooks:retry كل دقيقة + انتهاء الاشتراكات

cd dashboard && npm install && npm run dev
cd client && npm install && npm run dev     # VITE_PRODUCT_CODE في client/.env
```

موقع العميل بيبيع **منتج واحد** لكل نسخة: `VITE_PRODUCT_CODE=restaurant` مثلاً. لمنتجين، ابني نسختين بقيمتين.

## ربط منتج جديد (خطوات الأدمن)

1. لوحة الإدارة ← **Products** ← Add product: الكود (`restaurant`)، رابط الإنشاء، رابط الأحداث، رابط التطبيق.
2. انسخي **سر التوقيع** (`whsec_…`) فوراً — بيظهر مرة وحدة. حطّيه بإعدادات المنتج.
3. انسخي **المفتاح العام للترخيص** من نفس الصفحة (أو من `GET /api/product/v1/license/public-key`).
4. اضغطي **Send test ping** — المنتج لازم يرد 2xx.
5. Plans ← أنشئي باقات واختاري المنتج لكل باقة.

## العقد بين الخدمة والمنتج

### التوقيع (بالاتجاهين)

| الهيدر | القيمة |
|---|---|
| `X-Activation-Timestamp` | ثواني Unix |
| `X-Activation-Signature` | `sha256=` + hex(HMAC-SHA256(secret, `"{timestamp}.{rawBody}"`)) |
| `X-Activation-Product` | كود المنتج |
| `X-Activation-Event` | اسم الحدث (بالطلبات الصادرة من الخدمة) |

- التوقيع على **الجسم الخام** كما وصل (قبل JSON.parse). طلبات GET جسمها فاضي.
- فرق الوقت المسموح 300 ثانية (`PRODUCT_SIGNATURE_TOLERANCE`). ارفض الأقدم.
- قارن بـ `timingSafeEqual`، مش `===`.

### 1) طلب الإنشاء: `tenant.provision` (الخدمة ← المنتج)

`POST {provision_url}`:

```json
{
  "event": "tenant.provision",
  "activation_id": 41,
  "tenant": { "id": "uuid", "code": "RMS-000012", "name": "مطعم البيت" },
  "owner": { "name": "…", "email": "…", "phone": "…", "password_hash": "$2y$12$…", "email_verified_at": "…" },
  "plan": { "id": 3, "name": "Basic" },
  "limits": { "users": 5, "branches": 1, "warehouses": 0 },
  "subscription": { "id": 12, "billing_period": "monthly", "starts_at": "…", "expires_at": "…" }
}
```

- المنتج بينشئ المستأجر وحساب المالك **بنفس كلمة المرور** (`password_hash` bcrypt بصيغة `$2y$`؛ `bcryptjs` بيقبلها مباشرة، ومع حزمة `bcrypt` الأصلية بدّلي البادئة لـ `$2b$`).
- لازم يكون **idempotent** على `tenant.id`: الخدمة بتعيد المحاولة لو فشل الرد (3 محاولات، وبعدها الأدمن بيعيد من Activations).
- الرد: `2xx` واختيارياً `{"external_ref": "…", "database_name": "…"}`. أي رد غير 2xx = فشل.

### 2) الأحداث (الخدمة ← المنتج)

`POST {webhook_url}` (أو رابط الإنشاء لو فاضي). الجسم:

```json
{ "id": "uuid", "event": "subscription.changed", "occurred_at": "…",
  "tenant": { "id": "…", "code": "…" }, "license": "eyJ…", "data": { } }
```

| الحدث | متى | data |
|---|---|---|
| `subscription.activated` | بعد نجاح الإنشاء | — |
| `subscription.renewed` | تجديد أو ترقية | الحدود الجديدة |
| `subscription.changed` | تخفيض صار ساري | `{reason, limits, keep, log_id}` — `keep` = العناصر اللي اختارها العميل تضل فعّالة؛ الباقي المنتج يوقفه |
| `subscription.downgrade_scheduled` | تخفيض مدفوع بيستنّى نهاية الفترة | تفاصيل التخفيض وتاريخه |
| `subscription.expired` | انتهى الاشتراك | — |
| `limit_request.updated` | الأدمن سعّر/رفض/طبّق طلب حدود | `{status_event, request}` |
| `product.ping` | زر الاختبار باللوحة | — |

- كل حدث معه **ترخيص جديد** (`license`) — أبسط شي يخزّنه المنتج ويعتمد عليه.
- `id` ثابت بإعادة المحاولة — استخدمه لتجاهل التكرار.
- إعادة المحاولة: 1، 2، 4… دقائق حتى 6 ساعات، 10 محاولات. السجل بشاشة المنتج باللوحة مع زر Retry.

### 3) Product API (المنتج ← الخدمة)

كل الطلبات موقّعة بسر المنتج. `{tenant}` = معرّف المستأجر أو كوده، ولازم يكون تابع لنفس المنتج (غير هيك 404).

| الطريقة | المسار | الغرض |
|---|---|---|
| GET | `/api/product/v1/license/public-key` | المفتاح العام (بلا توقيع) |
| GET | `/api/product/v1/tenants/{tenant}/license` | `{license, claims}` |
| GET | `/api/product/v1/tenants/{tenant}/subscription?usage[users]=4` | الاشتراك + باقات المنتج مع `change_type` و`over` حسب الاستعمال |
| POST | `/api/product/v1/tenants/{tenant}/renewals` | تجديد/تغيير باقة: `plan_id, billing_period, payment_method, transaction_reference?, payment_proof?, usage?, keep?` |
| GET | `/api/product/v1/tenants/{tenant}/limit-requests` | طلبات زيادة/تقليل الحدود |
| POST | `/api/product/v1/tenants/{tenant}/limit-requests` | `resource, direction, quantity, usage?, keep?, requested_by?` |
| POST | `…/limit-requests/{id}/accept` · `decline` · `cancel` | رد العميل على عرض السعر |

- `payment_proof`: `{"name":"proof.png","mime":"image/png","content_base64":"…"}` — jpg/png/pdf حتى 5MB.
- تخفيض تحت الاستعمال الحالي بيحتاج `keep` (مثلاً `{"users":[11,12,13]}`) — المنتج هو اللي بيعرف عناصره.

### 4) الترخيص (JWT RS256)

```json
{ "iss": "onsetway-activation", "aud": "restaurant", "sub": "<tenant id>", "exp": 0,
  "tenant": { "id": "…", "code": "…", "name": "…", "status": "active", "external_ref": "…" },
  "subscription": { "id": 12, "status": "active", "billing_period": "monthly", "starts_at": "…", "expires_at": "…" },
  "plan": { "id": 3, "name": "Basic" },
  "limits": { "users": 5, "branches": 1, "warehouses": 0 },
  "pending": null }
```

- `subscription.status` بيطلع `expired` لما يعدّي تاريخ الانتهاء حتى قبل ما يمرّ الـcron.
- `exp` = الأقرب بين (انتهاء الاشتراك + أيام السماح) و(الآن + 30 يوم). المنتج يجدّده دورياً أو يعتمد على الترخيص اللي بيجي مع كل حدث.
- `pending` = تخفيض مجدول `{limits, effective_at, keep}`.
- تحقّقي دايماً من `iss` و`aud` (= كود منتجك).

## مثال Node.js (Express)

```js
// npm i express jose bcryptjs
import crypto from 'node:crypto'
import express from 'express'
import { importSPKI, jwtVerify } from 'jose'

const SECRET = process.env.ACTIVATION_WEBHOOK_SECRET      // whsec_…
const BASE = process.env.ACTIVATION_URL                    // https://activation.example.com
const PRODUCT = 'restaurant'
const PUBLIC_KEY = await importSPKI(process.env.ACTIVATION_LICENSE_PUBLIC_KEY, 'RS256')

function sign(ts, body) {
  return 'sha256=' + crypto.createHmac('sha256', SECRET).update(`${ts}.${body}`).digest('hex')
}

function verify(req) {
  const ts = Number(req.get('X-Activation-Timestamp'))
  if (!ts || Math.abs(Date.now() / 1000 - ts) > 300) return false
  const expected = Buffer.from(sign(ts, req.rawBody ?? ''))
  const given = Buffer.from(req.get('X-Activation-Signature') ?? '')
  return expected.length === given.length && crypto.timingSafeEqual(expected, given)
}

export async function verifyLicense(token) {
  const { payload } = await jwtVerify(token, PUBLIC_KEY, { issuer: 'onsetway-activation', audience: PRODUCT })
  return payload   // payload.limits, payload.subscription.status …
}

const app = express()
// الجسم الخام لازم ينحفظ قبل التحليل — التوقيع عليه
app.use('/internal/activation', express.json({ verify: (req, _res, buf) => { req.rawBody = buf.toString('utf8') } }))

app.post('/internal/activation/provision', async (req, res) => {
  if (!verify(req)) return res.status(401).end()
  if (req.body.event === 'product.ping') return res.json({ ok: true })
  const { tenant, owner, limits } = req.body
  // idempotent: لو المستأجر موجود بنفس tenant.id رجّعي نفس الرد
  const created = await createTenantIfMissing({ id: tenant.id, code: tenant.code, name: tenant.name, limits })
  await createOwnerIfMissing(created, { ...owner, passwordHash: owner.password_hash }) // bcryptjs.compare بيقبل $2y$
  res.json({ external_ref: created.id })
})

app.post('/internal/activation/events', async (req, res) => {
  if (!verify(req)) return res.status(401).end()
  if (req.body.event === 'product.ping') return res.json({ ok: true })
  if (await alreadyHandled(req.body.id)) return res.json({ ok: true })
  const license = await verifyLicense(req.body.license)
  await saveLicense(req.body.tenant.id, req.body.license, license)
  if (req.body.event === 'subscription.changed') await applyDowngrade(req.body.tenant.id, req.body.data.keep)
  res.json({ ok: true })
})

// طلب صادر للخدمة
export async function activationGet(path) {
  const ts = Math.floor(Date.now() / 1000)
  const r = await fetch(BASE + path, { headers: {
    'X-Activation-Timestamp': String(ts), 'X-Activation-Signature': sign(ts, ''), 'X-Activation-Product': PRODUCT, Accept: 'application/json' } })
  if (!r.ok) throw new Error(`activation ${r.status}`)
  return r.json()
}
// activationGet(`/api/product/v1/tenants/${tenantId}/license`)
```

بطلب POST وقّعي **نفس النص** اللي رح تبعتيه: `const body = JSON.stringify(data)` ثم `sign(ts, body)` و`fetch(url, { method: 'POST', body, headers: { 'Content-Type': 'application/json', … } })`.

## الاختبارات

```bash
vendor/bin/phpunit tests/Feature
```

بتنشئ قاعدة `activation_test` (لاحقة اختيارية `TEST_DB_SUFFIX`) وبتقرأ `DB_HOST/DB_USERNAME/DB_PASSWORD` من `.env`. بتغطي: الإنشاء الكامل والفشل وإعادة المحاولة، التوقيع والترخيص (تلاعب، انتهاء، سماح)، Product API، إدارة المنتجات والصلاحيات، وتسجيل العميل حسب المنتج.

الحالة عند التسليم: **17 اختبار ناجح (132 تحقق)** · `tsc --noEmit` نظيف للواجهتين.

## ملاحظات

- البريد بجدول `registration_users` فريد على مستوى الخدمة كلها: نفس البريد ما بيقدر يسجّل بمنتجين لحد الآن.
- حزمة `stancl/tenancy` لسا بـ `composer.json` بس مش مستعملة — بتنشال بـ `composer remove stancl/tenancy` بخطوة منفصلة.
- نصوص موقع العميل بالإنجليزي والعربي صارت عامة؛ اللغات السبع الباقية لسا بتذكر «الصالون» وبدها مراجعة ترجمة.
