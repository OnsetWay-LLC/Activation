/*
|--------------------------------------------------------------------------
| Payment Types
|--------------------------------------------------------------------------
|
| مشتقة من App\ProjectAdmin\Resources\Payment\PaymentResource.
|
| ملاحظة مهمة على الحالات: reject() بتكتب 'failed' مش 'rejected'.
| فالصف اللي رفضه أدمن والصف اللي فشل من بوابة الدفع بياخدوا نفس
| القيمة، والفرق الوحيد إن المرفوض عنده rejected_at و rejection_reason.
| الشاشة بتفرّق بينهم على هذا الأساس مش على الحالة لحالها.
|
*/

export type PaymentStatus = 'pending' | 'paid' | 'failed' | 'cancelled' | 'refunded'

export type PaymentMethod = 'visa' | 'cash' | 'bank_transfer' | 'cliq'

/** نوع تغيير الخطة بطلب التجديد. */
export type ChangeType = 'upgrade' | 'downgrade' | 'same'

/** الطرق اللي بينفع الأدمن يأكّدها يدوياً — PaymentService::MANUAL_METHODS. */
export const MANUAL_METHODS: PaymentMethod[] = ['cash', 'bank_transfer', 'cliq']

/** هدول لازم يكون معهم رقم عملية وقت التأكيد، وإلا 422. */
export const REFERENCE_REQUIRED: PaymentMethod[] = ['bank_transfer', 'cliq']

export type Payment = {
  id: number

  client: {
    id: number | null
    type: string
    name: string | null
    email: string | null
    phone: string | null
  }

  order: {
    id: number | null
    status: string | null
    billing_period: string | null
    /** decimal cast — نص مش رقم. */
    final_price: string | null

    /*
    | تجديد صالون قائم: التحقق بيمدّد نفس الاشتراك (ما في صالون جديد).
    | change_type null للطلب الجديد. tenant = الصالون (id + code).
    */
    order_type?: 'new' | 'renewal' | 'addon' | string
    change_type?: ChangeType | null
    tenant?: { id: string; code: string | null } | null
    /** اسم الخطة قبل التجديد. */
    previous_plan?: string | null
  }

  plan: {
    id: number | null
    name: string | null
  }

  payment_method: PaymentMethod
  payment_status: PaymentStatus

  /** decimal cast — نص. */
  amount: string

  transaction_reference: string | null
  gateway_transaction_id: string | null
  payment_proof: string | null
  notes: string | null

  paid_at: string | null

  /** معرّف أدمن بلا اسم — الـ Resource ما بيحمّل العلاقة. */
  verified_by: number | null
  verified_at: string | null

  rejected_by: number | null
  rejected_at: string | null
  rejection_reason: string | null

  /*
  | محسوبة في الباك إند: طريقة يدوية + الحالة pending. الواجهة ما
  | بتعيد اشتقاق القاعدة، بس الباك إند بيفرضها مرة تانية (409).
  */
  actions: {
    can_verify: boolean
    can_reject: boolean
  }

  created_at: string | null
  updated_at: string | null
}

export type PaymentFilters = {
  search?: string
  status?: string
  payment_method?: string
  page?: number
  per_page?: number
}

export type VerifyPayload = {
  transaction_reference?: string
  notes?: string
}
