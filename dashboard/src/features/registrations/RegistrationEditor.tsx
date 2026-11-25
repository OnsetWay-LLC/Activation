import { useEffect, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, Input } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime } from '@/lib/date'
import { showRegistration, updateRegistration } from './api'
import { StatusPill } from './StatusPill'

/*
|--------------------------------------------------------------------------
| Registration Editor
|--------------------------------------------------------------------------
|
| تعديل فقط — ما في إنشاء. العميل بينشئ حسابه بنفسه من موقع التسجيل،
| واللوحة بتصحّح بياناته لا أكثر.
|
| UpdateRegistrationRequest بيقبل name و email و phone حصراً. الحالة
| والتحقق من الإيميل مش من ضمنهم، فمنعرضهم للقراءة بدل ما نحط حقول
| بتفشل عند الحفظ.
|
*/

export function RegistrationEditor({
  registrationId,
  onClose,
}: {
  registrationId: number
  onClose: () => void
}) {
  const queryClient = useQueryClient()

  const query = useQuery({
    queryKey: ['registration', registrationId],
    queryFn: () => showRegistration(registrationId),
  })

  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [phone, setPhone] = useState('')
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    const registration = query.data
    if (!registration) return

    setName(registration.name)
    setEmail(registration.email)
    setPhone(registration.phone ?? '')
  }, [query.data])

  const mutation = useMutation({
    mutationFn: () =>
      updateRegistration(registrationId, {
        name: name.trim(),
        email: email.trim(),
        /* حقل فاضي معناه "امسح الرقم"، والباك إند بيقبل null */
        phone: phone.trim() === '' ? null : phone.trim(),
      }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['registrations'] })
      void queryClient.invalidateQueries({ queryKey: ['registration', registrationId] })
      onClose()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)
    mutation.mutate()
  }

  const canSubmit = name.trim() !== '' && email.trim() !== ''

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-charcoal/30 px-4 py-8 backdrop-blur-[2px]">
      <Card className="flex max-h-[calc(100vh_-_4rem)] w-full max-w-xl flex-col overflow-hidden">
        <form onSubmit={onSubmit} noValidate className="flex min-h-0 flex-1 flex-col">
          <header className="flex shrink-0 items-start justify-between gap-4 border-b border-line px-7 py-5">
            <div>
              <h2 className="font-display text-xl text-charcoal">Edit client</h2>
              <p className="mt-0.5 text-xs text-muted">Contact details only.</p>
            </div>

            <Button type="button" variant="ghost" onClick={onClose}>
              Close
            </Button>
          </header>

          {query.isPending ? (
            <div className="px-7 py-20 text-center text-sm text-greige">Loading…</div>
          ) : query.isError ? (
            <div className="px-7 py-20 text-center text-sm text-danger">
              {errorMessage(query.error)}
            </div>
          ) : (
            <div className="min-h-0 flex-1 overflow-y-auto px-7 py-6">
              <div>
                <label className="mb-1.5 block text-xs tracking-wide text-muted" htmlFor="r-name">
                  Name
                </label>
                <Input
                  id="r-name"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  maxLength={150}
                  required
                />
              </div>

              <div className="mt-5">
                <label className="mb-1.5 block text-xs tracking-wide text-muted" htmlFor="r-email">
                  Email
                </label>
                <Input
                  id="r-email"
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  maxLength={190}
                  autoComplete="off"
                  required
                />
                {/*
                  تغيير الإيميل ما بيلغي التحقق — الباك إند بيعدّل الحقل
                  وبس، و email_verified_at بيضل كما هو. يعني بيصير حساب
                  "متحقّق" على عنوان ما وصلته ولا رسالة. منقولها صراحة
                  لأن الأدمن ما بيتوقعها.
                */}
                {query.data.email_verified_at && (
                  <p className="mt-1.5 text-[11px] font-medium text-greige">
                    Changing this keeps the account verified — no new email is sent.
                  </p>
                )}
              </div>

              <div className="mt-5">
                <label className="mb-1.5 block text-xs tracking-wide text-muted" htmlFor="r-phone">
                  Phone
                </label>
                <Input
                  id="r-phone"
                  value={phone}
                  onChange={(e) => setPhone(e.target.value)}
                  maxLength={30}
                  placeholder="Optional"
                />
              </div>

              {/* ------------------------------------------ read-only */}
              <div className="mt-7 rounded-lg border border-line bg-sand-50/60 px-4 py-3.5">
                <p className="text-[11px] font-medium tracking-[0.16em] text-muted uppercase">
                  Set by the client
                </p>

                <dl className="mt-3 space-y-2 text-xs">
                  {/*
                    اسم الصالون والعنوان مطلوبين وقت التسجيل، بس
                    UpdateRegistrationRequest ما بيقبلهم — فللقراءة فقط
                    هون، مش حقول بتفشل عند الحفظ.
                  */}
                  <div className="flex items-baseline justify-between gap-3">
                    <dt className="text-muted">Customer</dt>
                    <dd className="min-w-0 truncate text-charcoal">
                      {query.data.business_name || '—'}
                    </dd>
                  </div>

                  <div className="flex items-baseline justify-between gap-3">
                    <dt className="shrink-0 text-muted">Address</dt>
                    <dd className="min-w-0 text-right text-charcoal">
                      {query.data.address || '—'}
                    </dd>
                  </div>

                  <div className="flex items-center justify-between gap-3">
                    <dt className="text-muted">Status</dt>
                    <dd>
                      <StatusPill status={query.data.status} />
                    </dd>
                  </div>

                  <div className="flex items-baseline justify-between gap-3">
                    <dt className="text-muted">Email verified</dt>
                    <dd className="text-charcoal">
                      {formatDateTime(query.data.email_verified_at)}
                    </dd>
                  </div>

                  <div className="flex items-baseline justify-between gap-3">
                    <dt className="text-muted">Signed up</dt>
                    <dd className="text-charcoal">{formatDateTime(query.data.created_at)}</dd>
                  </div>
                </dl>
              </div>
            </div>
          )}

          {error && (
            <p role="alert" className="shrink-0 border-t border-line px-7 py-3 text-sm text-danger">
              {error}
            </p>
          )}

          <footer className="flex shrink-0 justify-end gap-3 border-t border-line px-7 py-4">
            <Button type="button" variant="secondary" onClick={onClose}>
              Cancel
            </Button>
            <Button
              type="submit"
              loading={mutation.isPending}
              disabled={!canSubmit || query.isPending}
            >
              Save changes
            </Button>
          </footer>
        </form>
      </Card>
    </div>
  )
}
