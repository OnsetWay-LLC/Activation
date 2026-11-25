import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { PaymentAccount, PaymentMethod } from './api'

/*
|--------------------------------------------------------------------------
| Where To Pay
|--------------------------------------------------------------------------
|
| تفاصيل حساباتنا للطريقة المختارة — الأدمن بيدخلها من لوحة التحكم.
|
| بتظهر تحت اختيار الطريقة مباشرة مش فوق النموذج: العميل بيختار
| الطريقة أولاً، وعرض تفاصيل كل الطرق مع بعض بيخلّيه يحوّل للحساب
| الغلط.
|
| أكثر من حساب لنفس الطريقة وارد (أكثر من بنك) — فبطاقة لكل واحد.
|
*/

export function PaymentDetails({
  method,
  accounts,
}: {
  method: PaymentMethod
  accounts: PaymentAccount[] | null
}) {
  const { t } = useTranslation()

  /* لسا عم تحمّل — بلا هيكل، الصندوق بيظهر مع البيانات */
  if (accounts === null) return null

  const matching = accounts.filter((account) => account.method === method)

  return (
    <div className="mt-4 rounded-[14px] border border-cream-line bg-cream-field/60 p-4">
      <div className="text-[11px] tracking-[0.16em] text-greige uppercase">
        {t('payment.details.title')}
      </div>

      {matching.length === 0 ? (
        /*
          الأدمن ما دخّل حساباً لهاي الطريقة. منقول الحقيقة بدل ما
          نخفي الصندوق: العميل لازم يعرف إنه ما في وين يحوّل، مش
          يحوّل لمكان اخترعه.
        */
        <p className="mt-2 text-[13px] text-ink-soft">{t('payment.details.none')}</p>
      ) : (
        <div className="mt-3 space-y-3">
          {matching.map((account) => (
            <AccountCard key={account.id} account={account} />
          ))}
        </div>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function AccountCard({ account }: { account: PaymentAccount }) {
  const { t } = useTranslation()

  /*
    الترتيب مقصود: البنك واسم الحساب أولاً (بيطمّنوا إنه الحساب
    الصح)، بعدين الأرقام اللي بينسخها.
  */
  const rows: Array<{ label: string; value: string; copy?: boolean }> = []

  if (account.bank_name) rows.push({ label: t('payment.details.bank'), value: account.bank_name })
  if (account.account_name)
    rows.push({ label: t('payment.details.holder'), value: account.account_name })
  if (account.cliq_alias)
    rows.push({ label: t('payment.details.alias'), value: account.cliq_alias, copy: true })
  if (account.iban) rows.push({ label: t('payment.details.iban'), value: account.iban, copy: true })
  if (account.account_number)
    rows.push({ label: t('payment.details.account'), value: account.account_number, copy: true })
  if (account.swift) rows.push({ label: t('payment.details.swift'), value: account.swift })

  return (
    <div className="rounded-[10px] border border-cream-line bg-surface/70 px-4 py-3">
      {account.label && (
        <div className="bidi-auto mb-2 text-[13px] font-medium text-ink">{account.label}</div>
      )}

      {rows.length > 0 && (
        <dl className="space-y-1.5">
          {rows.map((row) => (
            <Row key={row.label} {...row} />
          ))}
        </dl>
      )}

      {account.instructions && (
        <p
          className={`bidi-auto text-[12.5px] leading-relaxed whitespace-pre-line text-ink-soft ${
            rows.length > 0 ? 'mt-3 border-t border-cream-line pt-3' : ''
          }`}
        >
          {account.instructions}
        </p>
      )}
    </div>
  )
}

function Row({ label, value, copy = false }: { label: string; value: string; copy?: boolean }) {
  const { t } = useTranslation()
  const [copied, setCopied] = useState(false)

  async function onCopy() {
    try {
      await navigator.clipboard.writeText(value)
      setCopied(true)
      window.setTimeout(() => setCopied(false), 1600)
    } catch {
      /* الحافظة محجوبة (بلا https أو رُفض الإذن) — النص ظاهر وقابل للتحديد */
    }
  }

  return (
    <div className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
      <dt className="text-[11.5px] text-greige">{label}</dt>

      <dd className="flex min-w-0 items-baseline gap-2">
        {/*
          dir="ltr" على القيمة: الآيبان ورقم الحساب لاتينيان دائماً،
          وبلاها بتنعكس أجزاؤهم في الوضع العربي. select-all عشان
          الضغطة الواحدة تحدّدهم كاملين لو الحافظة محجوبة.
        */}
        <span
          dir="ltr"
          className="min-w-0 font-mono text-[12.5px] break-all text-ink select-all"
        >
          {value}
        </span>

        {copy && (
          <button
            type="button"
            onClick={onCopy}
            className="shrink-0 text-[11px] tracking-[0.08em] text-mocha uppercase transition-colors hover:text-mocha-dark"
          >
            {copied ? t('payment.details.copied') : t('payment.details.copy')}
          </button>
        )}
      </dd>
    </div>
  )
}
