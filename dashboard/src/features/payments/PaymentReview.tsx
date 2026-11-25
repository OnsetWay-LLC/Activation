import { useState, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, Input } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime } from '@/lib/date'
import { money } from '@/lib/money'
import { rejectPayment, showPayment, verifyPayment } from './api'
import { StatusPill } from './StatusPill'
import { RenewalBadge, changeLabel, isAddon, isRenewal } from './RenewalBadge'
import { REFERENCE_REQUIRED, type PaymentMethod } from './types'

/*
|--------------------------------------------------------------------------
| Payment Review
|--------------------------------------------------------------------------
|
| التأكيد هون مش تغيير حالة — هو الحدث اللي بيولّد الاشتراك كله.
| PaymentService::verify بتعمل في معاملة واحدة: الدفعة مدفوعة،
| الطلب مدفوع، اشتراك جديد، رابط تفعيل، فاتورة، إيصال، وإيميلين
| للعميل. وما في تراجع.
|
| لهيك النافذة بتسرد هذا قبل الزر بدل ما تكتشفه بعد الضغط.
|
*/

export function PaymentReview({
  paymentId,
  onClose,
}: {
  paymentId: number
  onClose: () => void
}) {
  const queryClient = useQueryClient()

  const query = useQuery({
    queryKey: ['payment', paymentId],
    queryFn: () => showPayment(paymentId),
  })

  const payment = query.data

  const [reference, setReference] = useState('')
  const [notes, setNotes] = useState('')
  const [rejecting, setRejecting] = useState(false)
  const [reason, setReason] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [notice, setNotice] = useState<string | null>(null)

  function refresh() {
    void queryClient.invalidateQueries({ queryKey: ['payments'] })
    void queryClient.invalidateQueries({ queryKey: ['payment', paymentId] })
    /* التأكيد بينشئ اشتراك وتفعيل، فالشاشتان التانيتان بطلن محدّثتين */
    void queryClient.invalidateQueries({ queryKey: ['subscriptions'] })
    void queryClient.invalidateQueries({ queryKey: ['activations'] })
    /* تجديد: اشتراك الصالون نفسه اتمدّد/اتغيّر */
    void queryClient.invalidateQueries({ queryKey: ['tenant'] })
    void queryClient.invalidateQueries({ queryKey: ['notifications-unread'] })
  }

  const verify = useMutation({
    mutationFn: () =>
      verifyPayment(paymentId, {
        ...(reference.trim() !== '' ? { transaction_reference: reference.trim() } : {}),
        ...(notes.trim() !== '' ? { notes: notes.trim() } : {}),
      }),
    onSuccess: () => {
      setNotice(
        payment && isAddon(payment)
          ? "Payment verified. The customer's new limit applies now (same expiry date)."
          : payment && isRenewal(payment)
          ? payment.order.change_type === 'downgrade'
            ? "Payment verified. The customer's subscription was extended; the downgrade takes effect at the end of the paid period (or now, if it had expired)."
            : "Payment verified. The customer's subscription was extended and the new limits apply now."
          : 'Payment verified. The subscription was created and is waiting for an activation link.',
      )
      refresh()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  const reject = useMutation({
    mutationFn: () => rejectPayment(paymentId, reason.trim()),
    onSuccess: () => {
      setNotice('Payment rejected.')
      setRejecting(false)
      refresh()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  const busy = verify.isPending || reject.isPending

  const method = payment?.payment_method as PaymentMethod | undefined
  const referenceRequired = method ? REFERENCE_REQUIRED.includes(method) : false

  /*
  | النقدي ما إله رقم عملية — الخدمة بتفرض null عليه مهما بعتنا.
  | فمنخفي الحقل بدل ما نعرضه وتتجاهله.
  */
  const showReference = method !== 'cash'

  const canSubmitVerify =
    Boolean(payment?.actions.can_verify) && (!referenceRequired || reference.trim() !== '')

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-charcoal/30 px-4 py-8 backdrop-blur-[2px]">
      <Card className="flex max-h-[calc(100vh_-_4rem)] w-full max-w-4xl flex-col overflow-hidden">
        <header className="flex shrink-0 items-start justify-between gap-4 border-b border-line px-7 py-5">
          <div className="flex items-center gap-3">
            <h2 className="font-display text-xl text-charcoal">Payment #{paymentId}</h2>
            {payment && <StatusPill payment={payment} />}
            {payment && <RenewalBadge payment={payment} />}
          </div>

          <Button type="button" variant="ghost" onClick={onClose}>
            Close
          </Button>
        </header>

        {query.isPending ? (
          <div className="px-7 py-24 text-center text-sm text-greige">Loading…</div>
        ) : query.isError || !payment ? (
          <div className="px-7 py-24 text-center text-sm text-danger">
            {errorMessage(query.error)}
          </div>
        ) : (
          <div className="grid min-h-0 flex-1 overflow-y-auto lg:grid-cols-[1fr_1fr] lg:overflow-hidden">
            {/* ---------------------------------------- facts */}
            <div className="px-7 py-6 lg:overflow-y-auto">
              <Section title="Client">
                <p className="text-charcoal">{payment.client.name ?? '—'}</p>
                {payment.client.email && (
                  <a
                    href={`mailto:${payment.client.email}`}
                    className="mt-0.5 block text-xs text-muted underline-offset-4 hover:text-charcoal hover:underline"
                  >
                    {payment.client.email}
                  </a>
                )}
                {payment.client.phone && (
                  <p dir="ltr" className="mt-0.5 text-xs text-muted tabular-nums">
                    {payment.client.phone}
                  </p>
                )}
              </Section>

              <Section title="What was bought">
                <dl className="space-y-2 text-sm">
                  {isRenewal(payment) && (
                    <>
                      <Row label="Type" value={`${isAddon(payment) ? 'Limit change' : 'Renewal'} · ${changeLabel(payment.order.change_type)}`} />
                      <Row label="Customer" value={payment.order.tenant?.code ?? '—'} />
                      <Row label="Previous plan" value={payment.order.previous_plan ?? '—'} />
                    </>
                  )}
                  <Row label="Plan" value={payment.plan.name ?? '—'} />
                  <Row label="Billing period" value={payment.order.billing_period ?? '—'} />
                  <Row label="Order" value={payment.order.id ? `#${payment.order.id}` : '—'} />
                  <Row label="Order status" value={payment.order.status ?? '—'} />
                  <Row label="Order total" value={money(payment.order.final_price)} />
                </dl>
              </Section>

              <Section title="Payment">
                <dl className="space-y-2 text-sm">
                  <Row label="Amount" value={money(payment.amount)} />
                  <Row
                    label="Method"
                    value={payment.payment_method.replace(/_/g, ' ')}
                  />
                  <Row label="Reference" value={payment.transaction_reference || '—'} />
                  <Row label="Gateway id" value={payment.gateway_transaction_id || '—'} />
                  <Row label="Submitted" value={formatDateTime(payment.created_at)} />
                  {payment.paid_at && (
                    <Row label="Marked paid" value={formatDateTime(payment.paid_at)} />
                  )}
                  {payment.verified_at && (
                    <Row
                      label="Verified"
                      value={`${formatDateTime(payment.verified_at)}${
                        payment.verified_by ? ` · admin #${payment.verified_by}` : ''
                      }`}
                    />
                  )}
                  {payment.rejected_at && (
                    <Row
                      label="Rejected"
                      value={`${formatDateTime(payment.rejected_at)}${
                        payment.rejected_by ? ` · admin #${payment.rejected_by}` : ''
                      }`}
                    />
                  )}
                </dl>

                {payment.notes && (
                  <p className="mt-3 rounded-lg border border-line bg-sand-50 px-3.5 py-2.5 text-xs text-muted">
                    {payment.notes}
                  </p>
                )}

                {payment.rejection_reason && (
                  <p className="mt-3 rounded-lg border border-danger/25 bg-danger/10 px-3.5 py-2.5 text-xs text-danger">
                    {payment.rejection_reason}
                  </p>
                )}

                {/*
                  payment_proof عمود نصّي — بيتخزّن فيه مسار أو اسم ملف.
                  ما في نقطة في الباك إند بتخدم الملف، فمنعرض القيمة
                  كنص بدل ما نبني رابط بينكسر.
                */}
                {payment.payment_proof && (
                  <div className="mt-3 rounded-lg border border-line bg-surface px-3.5 py-2.5">
                    <p className="text-[11px] font-medium tracking-[0.14em] text-muted uppercase">
                      Proof on file
                    </p>
                    <p className="mt-1 text-xs break-all text-charcoal">{payment.payment_proof}</p>
                  </div>
                )}
              </Section>
            </div>

            {/* ---------------------------------------- decision */}
            <aside className="border-t border-line bg-sand-50/60 px-7 py-6 lg:overflow-y-auto lg:border-t-0 lg:border-l">
              {payment.actions.can_verify || payment.actions.can_reject ? (
                <>
                  <p className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">
                    Confirm the money arrived
                  </p>

                  {showReference && (
                    <div className="mt-3">
                      <label
                        htmlFor="p-reference"
                        className="mb-1.5 block text-xs tracking-wide text-muted"
                      >
                        Transaction reference {referenceRequired && <span className="text-danger">*</span>}
                      </label>
                      <Input
                        id="p-reference"
                        value={reference}
                        onChange={(e) => setReference(e.target.value)}
                        maxLength={190}
                        placeholder={referenceRequired ? 'Required for this method' : 'Optional'}
                      />
                    </div>
                  )}

                  <div className="mt-4">
                    <label
                      htmlFor="p-notes"
                      className="mb-1.5 block text-xs tracking-wide text-muted"
                    >
                      Notes
                    </label>
                    <textarea
                      id="p-notes"
                      value={notes}
                      onChange={(e) => setNotes(e.target.value)}
                      maxLength={2000}
                      rows={2}
                      placeholder="Internal — the client does not see this."
                      className="w-full resize-y rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal placeholder:text-placeholder focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
                    />
                  </div>

                  {/*
                    قائمة الآثار قبل الزر. الأدمن بيضغط "تأكيد" وهو
                    فاكر إنه بيغيّر حالة، وفعلياً بينشئ اشتراك وبيبعت
                    إيميلين — ما في تراجع عن أي منهم.

                    ملاحظة مقاسة: verify **ما بتولّد** رابط التفعيل.
                    PaymentService بيحقن ActivationService وما بيناديه
                    أبداً، فالاشتراك بيوقف على pending_activation لحد
                    ما تضغط "Generate" في شاشة التفعيلات.
                  */}
                  {isAddon(payment) ? (
                    /* تعديل حدود (Limit requests): الحد بيتغيّر فوراً، بلا تمديد. */
                    <ul data-addon-effects className="mt-5 space-y-1 rounded-lg border border-line bg-surface px-3.5 py-3 text-[11px] font-medium text-muted">
                      <li>· Order marked paid</li>
                      <li>
                        · Customer {payment.order.tenant?.code ?? ''}&rsquo;s limit changes now — the expiry date stays the same
                      </li>
                      <li>· The extra seats carry into future renewals at the plan&rsquo;s unit price</li>
                      <li>· The customer owner is notified</li>
                    </ul>
                  ) : isRenewal(payment) ? (
                    /*
                      تجديد صالون قائم: التحقق بيمدّد نفس الاشتراك (ما في صالون
                      جديد ولا تفعيل). التخفيض بيستنّى آخر الفترة المدفوعة.
                    */
                    <>
                      <ul data-renewal-effects className="mt-5 space-y-1 rounded-lg border border-line bg-surface px-3.5 py-3 text-[11px] font-medium text-muted">
                        <li>· Order marked paid</li>
                        <li>
                          · Customer {payment.order.tenant?.code ?? ''}&rsquo;s existing subscription is extended by
                          the billing period (from its current expiry, or from today if it has expired) — no
                          new customer is provisioned in the product
                        </li>
                        {payment.order.change_type === 'downgrade' ? (
                          <li>
                            · Downgrade: the lower limits take effect at the end of the paid period (immediately
                            if the subscription has expired). Users, branches and warehouses the owner did not
                            keep are paused then
                          </li>
                        ) : (
                          <li>· New limits apply as soon as you verify</li>
                        )}
                        <li>· Invoice and receipt issued and emailed to the owner</li>
                      </ul>

                      <p className="mt-2 text-[11px] font-medium text-greige">
                        No activation link is needed — the customer keeps working on its current account.
                      </p>
                    </>
                  ) : (
                    <>
                      <ul className="mt-5 space-y-1 rounded-lg border border-line bg-surface px-3.5 py-3 text-[11px] font-medium text-muted">
                        <li>· Order marked paid</li>
                        <li>· Subscription created, waiting for activation</li>
                        <li>· Invoice and receipt issued</li>
                        <li>· Both emailed to the client</li>
                      </ul>

                      <p className="mt-2 text-[11px] font-medium text-greige">
                        The activation link is not sent automatically — generate it on the Activations
                        screen afterwards.
                      </p>
                    </>
                  )}

                  <Button
                    className="mt-4 w-full"
                    loading={verify.isPending}
                    disabled={!canSubmitVerify || busy}
                    onClick={() => {
                      setError(null)
                      verify.mutate()
                    }}
                  >
                    {isAddon(payment) ? 'Verify & apply the new limit' : isRenewal(payment) ? 'Verify & extend the subscription' : 'Verify & start the subscription'}
                  </Button>

                  {referenceRequired && reference.trim() === '' && (
                    <p className="mt-2 text-[11px] font-medium text-greige">
                      {payment.payment_method.replace(/_/g, ' ')} needs a transaction reference.
                    </p>
                  )}

                  <div className="mt-7 border-t border-line pt-5">
                    {rejecting ? (
                      <>
                        <label
                          htmlFor="p-reason"
                          className="mb-1.5 block text-xs tracking-wide text-muted"
                        >
                          Why is it rejected?
                        </label>
                        <textarea
                          id="p-reason"
                          value={reason}
                          onChange={(e) => setReason(e.target.value)}
                          maxLength={1000}
                          rows={3}
                          placeholder="Stored on the payment record."
                          className="w-full resize-y rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal placeholder:text-placeholder focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
                        />

                        <div className="mt-3 flex gap-2.5">
                          <Button
                            variant="secondary"
                            className="flex-1"
                            disabled={busy}
                            onClick={() => setRejecting(false)}
                          >
                            Cancel
                          </Button>
                          <Button
                            className="flex-1 bg-danger hover:bg-danger/90"
                            loading={reject.isPending}
                            disabled={reason.trim() === '' || busy}
                            onClick={() => {
                              setError(null)
                              reject.mutate()
                            }}
                          >
                            Reject payment
                          </Button>
                        </div>
                      </>
                    ) : (
                      <button
                        type="button"
                        onClick={() => setRejecting(true)}
                        className="text-xs text-muted underline underline-offset-4 hover:text-danger"
                      >
                        Reject this payment instead
                      </button>
                    )}
                  </div>
                </>
              ) : (
                <>
                  <p className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">
                    No action available
                  </p>

                  {/*
                    سببان ممكنان، والفرق مهم: إما إنها انحسمت، وإما
                    إنها بطاقة والتأكيد اليدوي ممنوع عليها أصلاً.
                  */}
                  <p className="mt-3 text-sm text-muted">
                    {payment.payment_status !== 'pending'
                      ? 'This payment has already been settled.'
                      : 'Card payments are settled by the gateway and cannot be verified by hand.'}
                  </p>
                </>
              )}

              {notice && (
                <p
                  role="status"
                  className="mt-5 rounded-lg border border-success/25 bg-success/10 px-3.5 py-2.5 text-xs text-success"
                >
                  {notice}
                </p>
              )}

              {error && (
                <p
                  role="alert"
                  className="mt-5 rounded-lg border border-danger/25 bg-danger/10 px-3.5 py-2.5 text-xs text-danger"
                >
                  {error}
                </p>
              )}
            </aside>
          </div>
        )}

        <footer className="flex shrink-0 justify-end border-t border-line px-7 py-4">
          <Button variant="secondary" onClick={onClose}>
            Done
          </Button>
        </footer>
      </Card>
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="mt-6 first:mt-0">
      <h3 className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">{title}</h3>
      <div className="mt-2.5">{children}</div>
    </section>
  )
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-baseline justify-between gap-3">
      <dt className="text-muted">{label}</dt>
      <dd className="text-right text-charcoal capitalize tabular-nums">{value}</dd>
    </div>
  )
}
