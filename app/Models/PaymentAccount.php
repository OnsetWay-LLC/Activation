<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * حساباتنا نحن — وين يحوّل العميل. شوف المهاجرة للتفاصيل.
 */
class PaymentAccount extends Model
{
    use SoftDeletes;

    /* نفس قيم payments.payment_method القابلة للتحقق يدوياً */
    public const METHODS = [
        'bank_transfer',
        'cliq',
        'cash',
    ];

    protected $fillable = [
        'method',
        'label',
        'bank_name',
        'account_name',
        'iban',
        'account_number',
        'swift',
        'cliq_alias',
        'instructions',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * اللي بيوصل للعميل: الفعّال فقط، بترتيب الأدمن ثم الأقدم.
     *
     * الترتيب مهم — الأدمن بيحط الحساب المفضّل أولاً، والعميل بياخد
     * أول واحد غالباً.
     */
    public function scopeVisibleToClient(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
