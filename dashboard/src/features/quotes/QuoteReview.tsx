import { useEffect, useMemo, useState, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, Input } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime } from '@/lib/date'
import { amount, CURRENCY_CODE, money } from '@/lib/money'
import { approveQuote, rejectQuote, sendQuote, showQuote, updateQuotePrice } from './api'
import { StatusPill } from './StatusPill'
import { PERIOD_MONTHS, type Quote } from './types'

/*
|--------------------------------------------------------------------------
| Quote Review
|--------------------------------------------------------------------------
|
| كل الإجراءات هون بدل أزرار متفرّقة على الصفوف. السبب إن قرار السعر
| ما بينعمل من صف جدول — لازم تشوف الخطة والكميات والسعر المرجعي قبل
| ما تكتب رقم.
|
| الباك إند بيسمح بالتعديل والاعتماد والرفض للعروض المعلّقة فقط
| (QuoteService بترمي ValidationException غير هيك)، فالواجهة بتعرض
| الأزرار حسب الحالة بدل ما تتركك تضغط وتاخد خطأ.
|
*/

export function QuoteReview({ quoteId, onClose }: { quoteId: number; onClose: () => void }) {
  const queryClient = useQueryClient()

  const query = useQuery({
    queryKey: ['quote', quoteId],
    queryFn: () => showQuote(quoteId),
  })

  const quote = query.data

  const [price, setPrice] = useState('')
  const [rejecting, setRejecting] = useState(false)
  const [reason, setReason] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [notice, setNotice] = useState<string | null>(null)

  useEffect(() => {
    if (!quote) return

    /*
    | نبدأ من السعر المحفوظ إن وُجد، وإلا من السعر المرجعي — الأدمن
    | غالباً بيعدّل عليه مش بيكتبه من الصفر.
    */
    setPrice(trim2(quote.pricing.final_price ?? quote.pricing.base_price))
  }, [quote])

  function refresh() {
    void queryClient.invalidateQueries({ queryKey: ['quotes'] })
    void queryClient.invalidateQueries({ queryKey: ['quote', quoteId] })
  }

  const savePrice = useMutation({
    mutationFn: () => updateQuotePrice(quoteId, Number(price)),
    onSuccess: () => {
      setNotice('Price saved. The client has not been notified.')
      refresh()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  const approve = useMutation({
    mutationFn: () => approveQuote(quoteId, Number(price)),
    onSuccess: () => {
      setNotice('Approved. The email is queued for the client.')
      refresh()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  const reject = useMutation({
    mutationFn: () => rejectQuote(quoteId, reason.trim()),
    onSuccess: () => {
      setNotice('Quote rejected.')
      setRejecting(false)
      refresh()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  const resend = useMutation({
    mutationFn: () => sendQuote(quoteId),
    onSuccess: () => {
      setNotice('The email is queued for the client again.')
      refresh()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  const busy =
    savePrice.isPending || approve.isPending || reject.isPending || resend.isPending

  /* السعر المرجعي مقابل المكتوب — الرقم اللي بيهمّ الأدمن فعلياً */
  const delta = useMemo(() => {
    if (!quote) return null

    const base = Number(quote.pricing.base_price) || 0
    const value = Number(price)

    if (!Number.isFinite(value) || base <= 0) return null

    const diff = value - base
    if (Math.abs(diff) < 0.005) return null

    return { diff, percent: (diff / base) * 100 }
  }, [price, quote])

  const priceValid = Number(price) >= 0.01 && Number.isFinite(Number(price))

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-charcoal/30 px-4 py-8 backdrop-blur-[2px]">
      <Card className="flex max-h-[calc(100vh_-_4rem)] w-full max-w-4xl flex-col overflow-hidden">
        <header className="flex shrink-0 items-start justify-between gap-4 border-b border-line px-7 py-5">
          <div className="flex items-center gap-3">
            <h2 className="font-display text-xl text-charcoal">
              Quote #{quoteId}
            </h2>
            {quote && <StatusPill status={quote.status} />}
          </div>

          <Button type="button" variant="ghost" onClick={onClose}>
            Close
          </Button>
        </header>

        {query.isPending ? (
          <div className="px-7 py-24 text-center text-sm text-greige">Loading…</div>
        ) : query.isError || !quote ? (
          <div className="px-7 py-24 text-center text-sm text-danger">
            {errorMessage(query.error)}
          </div>
        ) : (
          <div className="grid min-h-0 flex-1 overflow-y-auto lg:grid-cols-[1fr_1fr] lg:overflow-hidden">
            {/* ---------------------------------------- request */}
            <div className="px-7 py-6 lg:overflow-y-auto">
              <Section title="Client">
                <p className="text-charcoal">{quote.client.name ?? '—'}</p>

                {quote.client.email && (
                  <a
                    href={`mailto:${quote.client.email}`}
                    className="mt-0.5 block text-xs text-muted underline-offset-4 hover:text-charcoal hover:underline"
                  >
                    {quote.client.email}
                  </a>
                )}

                {quote.client.phone && (
                  <p dir="ltr" className="mt-0.5 text-xs text-muted tabular-nums">
                    {quote.client.phone}
                  </p>
                )}
              </Section>

              <Section title="What they asked for">
                <dl className="space-y-2 text-sm">
                  <Row label="Plan" value={quote.plan.name ?? '—'} />
                  <Row label="Users" value={quote.requested_users.toLocaleString()} />
                  <Row label="Branches" value={quote.requested_branches.toLocaleString()} />
                  <Row
                    label="Billing period"
                    value={`${titleCase(quote.billing_period)} · ${
                      PERIOD_MONTHS[quote.billing_period]
                    } ${PERIOD_MONTHS[quote.billing_period] === 1 ? 'month' : 'months'}`}
                  />
                </dl>
              </Section>

              <Section
                title="Reference price"
                hint="Snapshot of the plan's unit prices when the request was made."
              >
                <dl className="space-y-2 text-sm">
                  <Row
                    label={`${quote.requested_users} × price per user`}
                    value={money(quote.pricing.price_per_user)}
                  />
                  <Row
                    label={`${quote.requested_branches} × price per branch`}
                    value={money(quote.pricing.price_per_branch)}
                  />

                  <div className="flex items-baseline justify-between gap-3 border-t border-line pt-2">
                    <dt className="text-muted">Base price</dt>
                    <dd className="text-charcoal tabular-nums">
                      {money(quote.pricing.base_price)}
                    </dd>
                  </div>
                </dl>
              </Section>

              <Section title="Timeline">
                <dl className="space-y-2 text-xs">
                  <Row label="Requested" value={formatDateTime(quote.created_at)} />

                  {quote.approval.approved_at && (
                    <Row
                      label="Approved"
                      value={`${formatDateTime(quote.approval.approved_at)}${
                        quote.approval.approved_by ? ` · ${quote.approval.approved_by.name}` : ''
                      }`}
                    />
                  )}

                  {quote.approval.rejected_at && (
                    <Row
                      label="Rejected"
                      value={`${formatDateTime(quote.approval.rejected_at)}${
                        quote.approval.rejected_by ? ` · ${quote.approval.rejected_by.name}` : ''
                      }`}
                    />
                  )}

                  {/*
                    sent_at بينكتب في send() بس. approve() بتبعت نفس
                    الإيميل وما بتلمسه — لهيك الصياغة بتفرّق بين
                    "آخر إرسال يدوي" و"إيميل الاعتماد".
                  */}
                  <Row
                    label="Last manual resend"
                    value={quote.sent_at ? formatDateTime(quote.sent_at) : 'Never'}
                  />
                </dl>
              </Section>
            </div>

            {/* ---------------------------------------- decision */}
            <aside className="border-t border-line bg-sand-50/60 px-7 py-6 lg:overflow-y-auto lg:border-t-0 lg:border-l">
              {quote.status === 'pending' ? (
                <>
                  <p className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">
                    Set the price
                  </p>

                  <div className="relative mt-3">
                    <Input
                      id="q-price"
                      type="number"
                      inputMode="decimal"
                      min={0.01}
                      step={0.01}
                      value={price}
                      onChange={(e) => setPrice(e.target.value)}
                      onBlur={() => setPrice(trim2(price))}
                      className="pr-14 text-lg tabular-nums"
                    />
                    <span className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-[11px] font-medium tracking-wide text-greige">
                      {CURRENCY_CODE}
                    </span>
                  </div>

                  <p className="mt-2 text-xs text-muted">
                    Base price {money(quote.pricing.base_price)}
                    {delta && (
                      <>
                        {' · '}
                        <span className={delta.diff < 0 ? 'text-success' : 'text-warning'}>
                          {delta.diff < 0 ? '−' : '+'}
                          {amount(Math.abs(delta.diff))} ({delta.percent < 0 ? '−' : '+'}
                          {Math.abs(delta.percent).toFixed(1)}%)
                        </span>
                      </>
                    )}
                  </p>

                  <div className="mt-6 space-y-2.5">
                    <Button
                      className="w-full"
                      loading={approve.isPending}
                      disabled={!priceValid || busy}
                      onClick={() => {
                        setError(null)
                        approve.mutate()
                      }}
                    >
                      Approve &amp; email client
                    </Button>

                    <Button
                      variant="secondary"
                      className="w-full"
                      loading={savePrice.isPending}
                      disabled={!priceValid || busy}
                      onClick={() => {
                        setError(null)
                        savePrice.mutate()
                      }}
                    >
                      Save price only
                    </Button>
                  </div>

                  <p className="mt-2 text-[11px] font-medium text-greige">
                    Approving sends the quote to the client straight away. “Save price only”
                    records it without telling them.
                  </p>

                  {/* ------------------------------------ reject */}
                  <div className="mt-7 border-t border-line pt-5">
                    {rejecting ? (
                      <>
                        <label
                          htmlFor="q-reason"
                          className="mb-1.5 block text-xs tracking-wide text-muted"
                        >
                          Why is it rejected?
                        </label>

                        <textarea
                          id="q-reason"
                          value={reason}
                          onChange={(e) => setReason(e.target.value)}
                          maxLength={1000}
                          rows={3}
                          placeholder="The client sees this reason."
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
                            Reject quote
                          </Button>
                        </div>
                      </>
                    ) : (
                      <button
                        type="button"
                        onClick={() => setRejecting(true)}
                        className="text-xs text-muted underline underline-offset-4 hover:text-danger"
                      >
                        Reject this request instead
                      </button>
                    )}
                  </div>
                </>
              ) : quote.status === 'approved' ? (
                <>
                  <p className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">
                    Agreed price
                  </p>

                  <div className="mt-1 flex items-end gap-1.5">
                    <span className="font-display text-[2.4rem] leading-none text-charcoal tabular-nums">
                      {amount(quote.pricing.final_price)}
                    </span>
                    <span className="pb-1 text-xs tracking-[0.14em] text-muted uppercase">
                      {CURRENCY_CODE}
                    </span>
                  </div>

                  <p className="mt-2 text-xs text-muted">
                    Base price was {money(quote.pricing.base_price)}
                  </p>

                  <Button
                    className="mt-6 w-full"
                    variant="secondary"
                    loading={resend.isPending}
                    disabled={busy}
                    onClick={() => {
                      setError(null)
                      resend.mutate()
                    }}
                  >
                    Resend email to client
                  </Button>

                  {/*
                    الباك إند بيمنع التعديل بعد الاعتماد — QuoteService
                    بترمي "Only pending quotes can be updated". منقولها
                    بدل ما نعرض حقل بيفشل.
                  */}
                  <p className="mt-6 border-t border-line pt-5 text-[11px] font-medium text-greige">
                    An approved quote is final. To change the price, the client needs to submit a
                    new request.
                  </p>
                </>
              ) : quote.status === 'rejected' ? (
                <>
                  <p className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">
                    Rejected
                  </p>

                  <p className="mt-3 rounded-lg border border-line bg-surface px-3.5 py-3 text-sm text-charcoal">
                    {quote.approval.rejection_reason || '—'}
                  </p>

                  <p className="mt-6 border-t border-line pt-5 text-[11px] font-medium text-greige">
                    Rejected quotes cannot be reopened. The client can submit a new request.
                  </p>
                </>
              ) : (
                <p className="text-sm text-muted">No actions available for this quote.</p>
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

function titleCase(value: string): string {
  return value.charAt(0).toUpperCase() + value.slice(1)
}

/** "1680" → "1680.00" و "1680.456" → "1680.46" — العمود decimal:2. */
function trim2(value: string | null | undefined): string {
  const n = Number(value ?? '')
  return Number.isFinite(n) ? n.toFixed(2) : ''
}

function Section({
  title,
  hint,
  children,
}: {
  title: string
  hint?: string
  children: ReactNode
}) {
  return (
    <section className="mt-6 first:mt-0">
      <h3 className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">{title}</h3>
      {hint && <p className="mt-1 text-xs text-greige">{hint}</p>}

      <div className="mt-2.5">{children}</div>
    </section>
  )
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-baseline justify-between gap-3">
      <dt className="text-muted">{label}</dt>
      <dd className="text-right text-charcoal tabular-nums">{value}</dd>
    </div>
  )
}

export type { Quote }
