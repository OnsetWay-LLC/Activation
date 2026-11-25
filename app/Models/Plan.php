<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'product_id',
        'name',
        'description',
        'user_limit',
        'branch_limit',
        'warehouse_limit',
        'price_per_user',
        'price_per_branch',
        'price_per_warehouse',
        'monthly_discount_percent', //نسبة الخصم إذا العميل اختار دفع شهري.
        'quarterly_discount_percent',//نسبة الخصم إذا اختار 3 أشهر.
        'yearly_discount_percent',//نسبة الخصم إذا اختار سنة.
        'max_additional_discount_percent',//max_additional_discount_percent //أعلى خصم إضافي مسموح للإدارة تعطيه لاحقًا على Quote أو Order.
        'quote_enabled',//هل يمكن للعميل طلب عرض سعر Quote من خلال النظام.
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'user_limit' => 'integer',
        'branch_limit' => 'integer',
        'warehouse_limit' => 'integer',

        'price_per_user' => 'decimal:2',
        'price_per_branch' => 'decimal:2',
        'price_per_warehouse' => 'decimal:2',

        'monthly_discount_percent' => 'decimal:2',
        'quarterly_discount_percent' => 'decimal:2',
        'yearly_discount_percent' => 'decimal:2',
        'max_additional_discount_percent' => 'decimal:2',
        'quote_enabled' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function product(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /* الخطط المعروضة للعميل: فعّالة وتابعة لمنتج فعّال. */
    public function scopeForProduct($query, int $productId)
    {
        return $query->where('product_id', $productId);
    }
}
