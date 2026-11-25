<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/*
|--------------------------------------------------------------------------
| Product — منتج بيشبك على خدمة التفعيل
|--------------------------------------------------------------------------
|
|   code           معرّف ثابت (salon · restaurant …) — بيروح بالترخيص (aud)
|   provision_url  بيستقبل tenant.provision عند التفعيل (لازم يرد 2xx)
|   webhook_url    أحداث الاشتراك (تجديد · تغيير حدود · انتهاء …)؛
|                  فاضي = نفس provision_url
|   webhook_secret مشترك بين الطرفين: توقيع HMAC-SHA256 بالاتجاهين
|                  (منّا للمنتج، ومن المنتج على Product API)
|   app_url        رابط دخول العميل على المنتج — بيبين بآخر رحلة التسجيل
|
*/
class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'app_url',
        'provision_url',
        'webhook_url',
        'webhook_secret',
        'tenant_code_prefix',
        'is_active',
    ];

    protected $hidden = ['webhook_secret'];

    protected function casts(): array
    {
        return [
            'webhook_secret' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function eventsUrl(): string
    {
        return $this->webhook_url ?: $this->provision_url;
    }

    public function codePrefix(): string
    {
        return strtoupper($this->tenant_code_prefix ?: substr($this->code, 0, 3));
    }
}
