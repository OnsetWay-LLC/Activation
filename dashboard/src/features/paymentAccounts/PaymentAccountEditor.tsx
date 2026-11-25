import { useState, type FormEvent } from 'react'
import { Button, Input } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import {
  METHOD_LABEL,
  PAYMENT_METHODS,
  type PaymentAccount,
  type PaymentAccountPayload,
  type PaymentMethod,
} from './api'

/*
|--------------------------------------------------------------------------
| Payment Account Editor
|--------------------------------------------------------------------------
|
| الحقول بتتغيّر مع الطريقة — عرضها كلها مع بعض بيخلّي الأدمن يعبّي
| آيبان لمحفظة كليك.
|
|   bank_transfer  البنك · اسم الحساب · IBAN · رقم الحساب · SWIFT
|   cliq           البنك · اسم الحساب · الاسم أو الرقم
|   cash           تعليمات فقط
|
| نفس التقسيم في CreatePaymentAccountRequest — المطلوب هناك مطلوب هون.
|
*/

const EMPTY: PaymentAccountPayload = {
  method: 'bank_transfer',
  label: null,
  bank_name: null,
  account_name: null,
  iban: null,
  account_number: null,
  swift: null,
  cliq_alias: null,
  instructions: null,
  is_active: true,
  sort_order: 0,
}

export function PaymentAccountEditor({
  account,
  onSave,
  onCancel,
}: {
  account: PaymentAccount | null
  onSave: (payload: PaymentAccountPayload) => Promise<void>
  onCancel: () => void
}) {
  const [form, setForm] = useState<PaymentAccountPayload>(() =>
    account
      ? {
          method: account.method,
          label: account.label,
          bank_name: account.bank_name,
          account_name: account.account_name,
          iban: account.iban,
          account_number: account.account_number,
          swift: account.swift,
          cliq_alias: account.cliq_alias,
          instructions: account.instructions,
          is_active: account.is_active,
          sort_order: account.sort_order,
        }
      : EMPTY,
  )

  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)

  function set<K extends keyof PaymentAccountPayload>(key: K, value: PaymentAccountPayload[K]) {
    setForm((prev) => ({ ...prev, [key]: value }))
  }

  /* النص الفاضي بيتحوّل null — عمود فاضي أصدق من سلسلة فاضية */
  function text(key: keyof PaymentAccountPayload) {
    return {
      value: (form[key] as string | null) ?? '',
      onChange: (e: { target: { value: string } }) =>
        set(key, (e.target.value.trim() === '' ? null : e.target.value) as never),
    }
  }

  const isBank = form.method === 'bank_transfer'
  const isCliq = form.method === 'cliq'
  const isCash = form.method === 'cash'

  async function submit(event: FormEvent) {
    event.preventDefault()
    setError(null)
    setBusy(true)

    try {
      await onSave(form)
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <form onSubmit={submit} className="space-y-5">
      <Field label="Method">
        <div className="flex flex-wrap gap-2">
          {PAYMENT_METHODS.map((option) => (
            <button
              key={option}
              type="button"
              onClick={() => set('method', option as PaymentMethod)}
              className={
                'rounded-lg border px-3.5 py-2 text-sm transition-colors ' +
                (form.method === option
                  ? 'border-mocha bg-mocha/10 text-charcoal'
                  : 'border-line bg-surface text-muted hover:border-mocha/50')
              }
            >
              {METHOD_LABEL[option]}
            </button>
          ))}
        </div>
      </Field>

      <Field label="Label" hint="Shown to the client as the card title, e.g. Arab Bank — main.">
        <Input maxLength={120} placeholder="Optional" {...text('label')} />
      </Field>

      {/*
        صف الهوية. كليك بياخد ثلاثة أعمدة لأن الاسم المستعار جزء من
        التعريف مش تفصيل إضافي — فصله لصف لحاله كان بيفكّ الوحدة.
      */}
      {(isBank || isCliq) && (
        <div className={`grid gap-5 ${isCliq ? 'sm:grid-cols-3' : 'sm:grid-cols-2'}`}>
          <Field label="Bank name" required>
            <Input maxLength={120} {...text('bank_name')} />
          </Field>

          <Field label="Account name" required={isBank}>
            <Input maxLength={150} {...text('account_name')} />
          </Field>

          {isCliq && (
            <Field label="CliQ name or number" required>
              <Input maxLength={100} dir="ltr" {...text('cliq_alias')} />
            </Field>
          )}
        </div>
      )}

      {/*
        الأرقام الثلاثة صف واحد: الآيبان أوسع لأنه أطول قيمة (30 خانة)
        وهو المطلوب، والاثنان الباقيان اختياريان وأقصر.
      */}
      {isBank && (
        <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
          <Field label="IBAN" required className="lg:col-span-2">
            <Input maxLength={40} dir="ltr" className="font-mono" {...text('iban')} />
          </Field>

          <Field label="Account number">
            <Input maxLength={60} dir="ltr" placeholder="Optional" {...text('account_number')} />
          </Field>

          <Field label="SWIFT / BIC">
            <Input maxLength={20} dir="ltr" placeholder="Optional" {...text('swift')} />
          </Field>
        </div>
      )}

      <Field
        label="Instructions"
        required={isCash}
        hint={
          isCash
            ? 'The client sees only this for cash — say where and when to pay.'
            : 'Extra notes shown under the account details.'
        }
      >
        <textarea
          rows={3}
          maxLength={2000}
          value={form.instructions ?? ''}
          onChange={(e) => set('instructions', e.target.value.trim() === '' ? null : e.target.value)}
          className="w-full resize-none rounded-lg border border-line bg-surface px-3.5 py-2.5 text-sm text-charcoal transition-colors focus:border-mocha/60 focus:outline-none focus:ring-[3px] focus:ring-mocha/18"
        />
      </Field>

      <div className="grid gap-5 sm:grid-cols-2">
        <Field label="Order" hint="Lower shows first to the client.">
          <Input
            type="number"
            min={0}
            max={65535}
            value={form.sort_order}
            onChange={(e) => set('sort_order', Number(e.target.value) || 0)}
          />
        </Field>

        <Field label="Status" hint="Inactive accounts are never sent to clients.">
          <label className="flex cursor-pointer items-center gap-2.5 pt-2 select-none">
            <input
              type="checkbox"
              checked={form.is_active}
              onChange={(e) => set('is_active', e.target.checked)}
              className="size-4 accent-[var(--color-mocha)]"
            />
            <span className="text-sm text-charcoal">Active</span>
          </label>
        </Field>
      </div>

      {error && (
        <p role="alert" className="text-sm text-danger">
          {error}
        </p>
      )}

      <div className="flex justify-end gap-2 border-t border-line pt-4">
        <Button type="button" variant="ghost" onClick={onCancel}>
          Cancel
        </Button>
        <Button type="submit" loading={busy}>
          {account ? 'Save changes' : 'Add account'}
        </Button>
      </div>
    </form>
  )
}

function Field({
  label,
  hint,
  required = false,
  className = '',
  children,
}: {
  label: string
  hint?: string
  required?: boolean
  className?: string
  children: React.ReactNode
}) {
  return (
    <div className={className}>
      <label className="mb-1.5 block text-[11px] font-medium tracking-[0.16em] text-muted uppercase">
        {label}
        {required && <span className="text-danger"> *</span>}
      </label>

      {children}

      {hint && <p className="mt-1.5 text-[11.5px] text-greige">{hint}</p>}
    </div>
  )
}
