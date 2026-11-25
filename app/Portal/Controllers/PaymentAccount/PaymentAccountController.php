<?php

namespace App\Portal\Controllers\PaymentAccount;

use App\Http\Controllers\Controller;
use App\Models\PaymentAccount;
use App\Portal\Resources\PaymentAccount\PaymentAccountResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/*
| وين يحوّل العميل. محمي بـ client-api عن قصد — تفاصيل حساباتنا
| البنكية ما بتنكشف لزائر مجهول ولا للزواحف.
|
| قراءة فقط: الأدمن وحده بيكتب (‎/api/admin/payment-accounts).
*/
class PaymentAccountController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PaymentAccountResource::collection(
            PaymentAccount::query()
                ->visibleToClient()
                ->get()
        );
    }
}
