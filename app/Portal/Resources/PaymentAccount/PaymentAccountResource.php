<?php

namespace App\Portal\Resources\PaymentAccount;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/*
| نسخة العميل — أضيق من نسخة الأدمن عن قصد.
|
| بلا is_active و sort_order (فلترة وترتيب داخليان)، وبلا
| created_by/updated_by والتواريخ (تدقيق داخلي، ما إله معنى لصاحب
| الصالون ويكشف بنية الفريق).
|
| الحقول الفاضية بتنشال بالكامل بدل ما ترجع null: الواجهة بترسم
| كل مفتاح موجود كسطر، فـnull كان بيطلع سطر "SWIFT —" فاضي.
*/
class PaymentAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return array_filter([
            'id' => $this->id,
            'method' => $this->method,
            'label' => $this->label,

            'bank_name' => $this->bank_name,
            'account_name' => $this->account_name,

            'iban' => $this->iban,
            'account_number' => $this->account_number,
            'swift' => $this->swift,

            'cliq_alias' => $this->cliq_alias,

            'instructions' => $this->instructions,
        ], static fn ($value) => $value !== null && $value !== '');
    }
}
