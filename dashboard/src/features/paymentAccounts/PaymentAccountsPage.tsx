import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import {
  createPaymentAccount,
  deletePaymentAccount,
  listPaymentAccounts,
  METHOD_LABEL,
  PAYMENT_METHODS,
  updatePaymentAccount,
  type PaymentAccount,
  type PaymentAccountPayload,
} from './api'
import { PaymentAccountEditor } from './PaymentAccountEditor'

/*
|--------------------------------------------------------------------------
| Payment Accounts
|--------------------------------------------------------------------------
|
| حساباتنا نحن — وين يحوّل العميل. **مش** حسابات العملاء ولا دفعاتهم
| (هديك في /payments).
|
| العميل بيشوف الفعّال فقط، وبيشوف حسابات الطريقة اللي اختارها بس —
| شاشة الدفع عنده بتنادي /api/salon/payment-accounts.
|
| مجمّعة بالطريقة لأن هيك بيفكّر فيها الأدمن: "شو حساباتنا البنكية"
| مش "شو الحساب رقم ٧".
|
*/

export default function PaymentAccountsPage() {
  const queryClient = useQueryClient()
  const [editing, setEditing] = useState<PaymentAccount | null | undefined>(undefined)

  const accounts = useQuery({
    queryKey: ['payment-accounts'],
    queryFn: listPaymentAccounts,
  })

  const save = useMutation({
    mutationFn: (payload: PaymentAccountPayload) =>
      editing ? updatePaymentAccount(editing.id, payload) : createPaymentAccount(payload),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['payment-accounts'] })
      setEditing(undefined)
    },
  })

  const remove = useMutation({
    mutationFn: deletePaymentAccount,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['payment-accounts'] }),
  })

  /* undefined = القائمة، null = إضافة، كائن = تعديل */
  if (editing !== undefined) {
    return (
      <div className="mx-auto max-w-[1100px] px-6 py-9">
        <h1 className="font-display text-2xl text-charcoal">
          {editing ? 'Edit payment account' : 'Add payment account'}
        </h1>

        <p className="mt-2 text-sm text-muted">
          Clients see these on the payment screen after they pick a method.
        </p>

        <Card className="mt-6 p-6 sm:p-7">
          <PaymentAccountEditor
            account={editing}
            onCancel={() => setEditing(undefined)}
            onSave={async (payload) => {
              await save.mutateAsync(payload)
            }}
          />
        </Card>
      </div>
    )
  }

  return (
    <div className="mx-auto max-w-[1400px] px-6 py-9">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl text-charcoal">Payment accounts</h1>
          <p className="mt-2 max-w-[42rem] text-sm text-muted">
            Where clients send the money. Each method shows its own accounts on the client payment
            screen — a method with no active account tells the client to contact us.
          </p>
        </div>

        <Button onClick={() => setEditing(null)}>Add account</Button>
      </div>

      {remove.isError && (
        <p role="alert" className="mt-4 text-sm text-danger">
          {errorMessage(remove.error)}
        </p>
      )}

      <div className="mt-7 grid gap-x-6 gap-y-9 md:grid-cols-2 xl:grid-cols-3">
        {accounts.isPending ? (
          <TableSkeleton rows={3} cols={4} />
        ) : accounts.isError ? (
          <ErrorState message={errorMessage(accounts.error)} onRetry={() => accounts.refetch()} />
        ) : accounts.data.length === 0 ? (
          <EmptyState
            title="No payment accounts yet"
            hint="Add your bank account and CliQ wallet so clients know where to transfer."
          />
        ) : (
          PAYMENT_METHODS.map((method) => {
            const rows = accounts.data.filter((a) => a.method === method)

            return (
              <section key={method}>
                <div className="flex items-center gap-3">
                  <h2 className="text-[11px] font-medium tracking-[0.2em] text-greige uppercase">
                    {METHOD_LABEL[method]}
                  </h2>

                  {rows.length > 0 && (
                    <span className="rounded-full bg-sand-50 px-2 py-0.5 text-[10.5px] text-greige tabular-nums">
                      {rows.length}
                    </span>
                  )}

                  <span aria-hidden className="h-px flex-1 bg-line" />
                </div>

                {rows.length === 0 ? (
                  <p className="mt-3 text-[13px] text-greige italic">
                    No account — clients picking this method are told to contact us.
                  </p>
                ) : (
                  <div className="mt-3 space-y-4">
                    {rows.map((account) => (
                      <AccountRow
                        key={account.id}
                        account={account}
                        busy={remove.isPending && remove.variables === account.id}
                        onEdit={() => setEditing(account)}
                        onDelete={() => remove.mutate(account.id)}
                      />
                    ))}
                  </div>
                )}
              </section>
            )
          })
        )}
      </div>
    </div>
  )
}

/* ------------------------------------------------------------------ */

function AccountRow({
  account,
  busy,
  onEdit,
  onDelete,
}: {
  account: PaymentAccount
  busy: boolean
  onEdit: () => void
  onDelete: () => void
}) {
  /*
  | المعرّف الرئيسي هو اللي بينسخه العميل فعلياً — الآيبان للحوالة
  | واسم كليك للمحفظة. بياخد وزن بصري مستقل فوق، وباقي الحقول
  | بتصير سياق تحته.
  |
  | الشكل القديم كان بيعطي "اسم البنك" نفس وزن "الآيبان"، فالعين
  | بتضيع بينهم والرقم المهم بيتوه.
  */
  const primary =
    account.iban ?? account.cliq_alias ?? account.account_number ?? null

  const primaryLabel = account.iban ? 'IBAN' : account.cliq_alias ? 'CliQ' : 'Account number'

  const meta: Array<[string, string]> = []
  if (account.bank_name) meta.push(['Bank', account.bank_name])
  if (account.account_name) meta.push(['Account name', account.account_name])
  if (account.iban && account.account_number) meta.push(['Account no.', account.account_number])
  if (account.swift) meta.push(['SWIFT', account.swift])

  return (
    <Card className={'flex h-full flex-col p-5 ' + (account.is_active ? '' : 'opacity-60')}>
      {/* ------------------------------------------------- heading */}
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <div className="truncate text-[15px] font-medium text-charcoal">
            {account.label ?? METHOD_LABEL[account.method]}
          </div>
          <div className="mt-0.5 text-[11px] tracking-[0.12em] text-greige uppercase">
            {METHOD_LABEL[account.method]} &middot; Order {account.sort_order}
          </div>
        </div>

        {!account.is_active && (
          <span className="shrink-0 rounded-full border border-line bg-sand-50 px-2 py-0.5 text-[10.5px] tracking-[0.1em] text-greige uppercase">
            Inactive
          </span>
        )}
      </div>

      {/* ------------------------------------------------- primary */}
      {primary && (
        <div className="mt-4 rounded-lg border border-line bg-sand-50/60 px-3.5 py-3">
          <div className="text-[10px] tracking-[0.16em] text-greige uppercase">{primaryLabel}</div>

          <div className="mt-1 flex items-center justify-between gap-3">
            <span dir="ltr" className="min-w-0 font-mono text-[13.5px] break-all text-charcoal">
              {primary}
            </span>

            <CopyButton value={primary} />
          </div>
        </div>
      )}

      {/* --------------------------------------------------- meta */}
      {meta.length > 0 && (
        <dl className="mt-3 grid gap-x-4 gap-y-1.5 sm:grid-cols-2">
          {meta.map(([label, value]) => (
            <div key={label} className="min-w-0">
              <dt className="text-[10.5px] tracking-[0.1em] text-greige uppercase">{label}</dt>
              <dd className="truncate text-[13px] text-charcoal" title={value}>
                {value}
              </dd>
            </div>
          ))}
        </dl>
      )}

      {account.instructions && (
        <p className="mt-3 rounded-lg bg-sand-50/50 px-3.5 py-2.5 text-[12.5px] leading-relaxed whitespace-pre-line text-muted">
          {account.instructions}
        </p>
      )}

      {/* mt-auto بيثبّت الأزرار بالأسفل فالبطاقات بتضل متساوية */}
      <div className="mt-auto flex justify-end gap-2 pt-4">
        <Button variant="ghost" onClick={onDelete} loading={busy}>
          Delete
        </Button>
        <Button variant="secondary" onClick={onEdit}>
          Edit
        </Button>
      </div>
    </Card>
  )
}

/* نسخ المعرّف — الأدمن بيحتاجه ليتأكد من دفعة، مش العميل وحده */
function CopyButton({ value }: { value: string }) {
  const [copied, setCopied] = useState(false)

  return (
    <button
      type="button"
      onClick={async () => {
        try {
          await navigator.clipboard.writeText(value)
          setCopied(true)
          window.setTimeout(() => setCopied(false), 1600)
        } catch {
          /* الحافظة محجوبة — النص ظاهر وقابل للتحديد */
        }
      }}
      className="shrink-0 text-[10.5px] tracking-[0.1em] text-mocha uppercase transition-colors hover:text-mocha-dark"
    >
      {copied ? 'Copied' : 'Copy'}
    </button>
  )
}
