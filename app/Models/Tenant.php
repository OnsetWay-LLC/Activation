<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/*
|--------------------------------------------------------------------------
| Tenant — عميل مفعّل على منتج
|--------------------------------------------------------------------------
|
| خدمة التفعيل ما بتملك قاعدة بيانات المستأجر: المنتج (الصالون، المطعم…)
| هو اللي بيجهّز نفسه لما يوصله webhook التجهيز. هون بنحفظ هوية المستأجر
| (id = UUID بيتبعت للمنتج) + المنتج + المالك + مرجع المنتج (external_ref)
| وحالة التجهيز.
|
*/
class Tenant extends Model
{
    public const STATUS_PROVISIONING = 'provisioning';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    protected $table = 'tenants';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'code',
        'product_id',
        'external_ref',
        'owner_registration_user_id',
        'business_name',
        'database_name',
        'status',
        'provisioning_started_at',
        'provisioning_completed_at',
        'activated_at',
        'setup_completed_at',
        'data',
        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'provisioning_started_at' => 'datetime',
            'provisioning_completed_at' => 'datetime',
            'activated_at' => 'datetime',
            'setup_completed_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function ownerRegistrationUser(): BelongsTo
    {
        return $this->belongsTo(RegistrationUser::class, 'owner_registration_user_id');
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'created_by_admin_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'tenant_id');
    }
}
