<?php

namespace App\ProjectAdmin\Services\PaymentAccount;

use App\Models\PaymentAccount;
use Illuminate\Database\Eloquent\Collection;

class PaymentAccountService
{
    /**
     * كل الحسابات — بما فيها المعطّلة. الأدمن لازم يشوفهم كلهم.
     *
     * مرتّبة بالطريقة ثم بترتيب الأدمن، فالشاشة بتقدر تجمّعهم
     * بلا فرز إضافي.
     */
    public function getAll(): Collection
    {
        return PaymentAccount::query()
            ->orderBy('method')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    public function getById(int $id): PaymentAccount
    {
        return PaymentAccount::query()->findOrFail($id);
    }

    public function create(array $data, int $adminId): PaymentAccount
    {
        return PaymentAccount::create(
            $this->scrub($data, $adminId) + ['created_by' => $adminId]
        );
    }

    public function update(int $id, array $data, int $adminId): PaymentAccount
    {
        $account = $this->getById($id);

        $account->update($this->scrub($data, $adminId));

        return $account->fresh();
    }

    /**
     * حذف ناعم عن قصد: دفعة قديمة حُوّلت لهذا الحساب لازم تضل
     * قابلة للمراجعة، والسجل بينحذف من العرض مش من التاريخ.
     */
    public function delete(int $id): void
    {
        $this->getById($id)->delete();
    }

    /* ------------------------------------------------------------ */

    /**
     * تفريغ الحقول اللي ما إلها معنى للطريقة المختارة.
     *
     * بلاها، أدمن بيحوّل حساب من حوالة لكليك بيضل عنده آيبان مخزّن
     * ما بينعرض ولا بينمسح — وبيطلع في التقارير والتدقيق كأنه صالح.
     */
    private function scrub(array $data, int $adminId): array
    {
        $method = $data['method'] ?? null;

        $clearFor = [
            'bank_transfer' => ['cliq_alias'],
            'cliq' => ['iban', 'account_number', 'swift'],
            'cash' => [
                'bank_name',
                'account_name',
                'iban',
                'account_number',
                'swift',
                'cliq_alias',
            ],
        ];

        foreach ($clearFor[$method] ?? [] as $field) {
            $data[$field] = null;
        }

        $data['updated_by'] = $adminId;

        return $data;
    }
}
