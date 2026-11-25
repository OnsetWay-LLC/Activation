import { useEffect, useState, type FormEvent, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, ErrorState, Input } from '@/components/ui'
import { Checkbox } from '@/components/Checkbox'
import { EyeIcon, MailIcon } from '@/components/icons'
import { errorMessage } from '@/lib/api'
import { formatDateTime } from '@/lib/date'
import { getMailSettings, sendTestEmail, updateMailSettings } from './api'
import type { MailEncryption, MailSettings } from './types'

/*
|--------------------------------------------------------------------------
| SMTP Settings
|--------------------------------------------------------------------------
|
| الإعدادات اللي بينبعت فيها كل إيميل من المنصّة — التفعيل، الفواتير،
| التحقق، استرجاع كلمة المرور.
|
| ثلاث أشياء في الباك إند شكّلت هذه الشاشة:
|
|   1. كلمة المرور ما بترجع أبداً. بيرجع password_configured فقط.
|      فالحقل بيضل فاضي، والفراغ معناه "خلّي القديمة" — مش "امسحها".
|
|   2. اختبار الإرسال بيستعمل الإعدادات **المحفوظة** مش اللي بالنموذج
|      (sendTest → apply → قراءة من قاعدة البيانات). لهيك هو بطاقة
|      مستقلة في العمود الجانبي، مش زر جنب "حفظ".
|
|   3. is_active=false ما بتوقف الإيميلات — بترجّع التطبيق لإعدادات
|      .env. فالصياغة "تُستخدم/لا تُستخدم" مش "مفعّل/متوقف".
|
| التخطيط عمودين على الشاشات العريضة: النموذج يسار، والحالة والاختبار
| في عمود جانبي. كانوا فوق بعض، والصفحة كانت تطلع أطول من الشاشة
| لسبع حقول — يعني الأدمن بدو يلفّ عشان يشوف زر الحفظ.
|
*/

const ENCRYPTIONS: Array<{ value: MailEncryption; label: string; port: number }> = [
  { value: 'tls', label: 'TLS (STARTTLS)', port: 587 },
  { value: 'ssl', label: 'SSL', port: 465 },
]

type FormState = {
  host: string
  port: string
  encryption: MailEncryption
  username: string
  password: string
  from_address: string
  from_name: string
  is_active: boolean
}

const BLANK: FormState = {
  host: '',
  port: '587',
  encryption: 'tls',
  username: '',
  password: '',
  from_address: '',
  from_name: '',
  is_active: true,
}

function fromSettings(settings: MailSettings): FormState {
  return {
    host: settings.host,
    port: String(settings.port),
    encryption: settings.encryption,
    username: settings.username,
    /* دايماً فاضية — القيمة المحفوظة ما بتوصل للواجهة أصلاً */
    password: '',
    from_address: settings.from_address,
    from_name: settings.from_name,
    is_active: settings.is_active,
  }
}

/* ------------------------------------------------------------------ */

export default function MailSettingsPage() {
  const queryClient = useQueryClient()

  const query = useQuery({
    queryKey: ['mail-settings'],
    queryFn: getMailSettings,
  })

  const settings = query.data ?? null
  const firstTime = query.isSuccess && settings === null

  const [form, setForm] = useState<FormState>(BLANK)
  const [revealPassword, setRevealPassword] = useState(false)
  const [banner, setBanner] = useState<{ tone: 'ok' | 'bad'; text: string } | null>(null)

  useEffect(() => {
    if (settings) setForm(fromSettings(settings))
  }, [settings])

  function set<K extends keyof FormState>(key: K, value: FormState[K]) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  const save = useMutation({
    mutationFn: () =>
      updateMailSettings({
        host: form.host.trim(),
        port: Number(form.port),
        encryption: form.encryption,
        username: form.username.trim(),
        /*
          الحقل الفاضي بينحذف من الحمولة بدل ما ينبعت "" — الباك إند
          بيتعامل مع الاثنين نفس المعاملة، بس عدم الإرسال أوضح في النية.
        */
        ...(form.password !== '' ? { password: form.password } : {}),
        from_address: form.from_address.trim(),
        from_name: form.from_name.trim(),
        is_active: form.is_active,
      }),
    onSuccess: () => {
      setBanner({ tone: 'ok', text: 'SMTP settings saved.' })
      setForm((current) => ({ ...current, password: '' }))
      void queryClient.invalidateQueries({ queryKey: ['mail-settings'] })
    },
    onError: (err) => setBanner({ tone: 'bad', text: errorMessage(err) }),
  })

  const encryptionMeta = ENCRYPTIONS.find((e) => e.value === form.encryption)

  const problems: string[] = []
  if (form.host.trim() === '') problems.push('Host is required.')
  if (!(Number(form.port) >= 1 && Number(form.port) <= 65535))
    problems.push('Port must be between 1 and 65535.')
  if (form.username.trim() === '') problems.push('Username is required.')
  if (form.from_address.trim() === '') problems.push('From address is required.')
  if (form.from_name.trim() === '') problems.push('From name is required.')
  if (firstTime && form.password === '')
    problems.push('A password is required the first time you configure SMTP.')

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setBanner(null)

    if (problems.length > 0) {
      setBanner({ tone: 'bad', text: problems[0] })
      return
    }

    save.mutate()
  }

  if (query.isPending) {
    return (
      <div className="mx-auto max-w-[1060px] px-6 py-9">
        <div className="grid gap-5 lg:grid-cols-[1.45fr_1fr]">
          <div className="h-[440px] animate-pulse rounded-[var(--radius-card)] border border-line bg-surface" />
          <div className="h-[280px] animate-pulse rounded-[var(--radius-card)] border border-line bg-surface" />
        </div>
      </div>
    )
  }

  if (query.isError) {
    return (
      <div className="mx-auto max-w-[1060px] px-6 py-9">
        <Card>
          <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
        </Card>
      </div>
    )
  }

  return (
    <div className="mx-auto max-w-[1060px] px-6 py-9">
      <header className="mb-5">
        <h1 className="text-3xl text-charcoal">Email delivery</h1>
        <p className="mt-1 text-sm text-muted">
          The SMTP account every message leaves from.
        </p>
      </header>

      {banner && (
        <div
          role="status"
          className={`mb-5 flex items-start justify-between gap-4 rounded-lg border px-4 py-2.5 text-sm ${
            banner.tone === 'ok'
              ? 'border-success/25 bg-success/10 text-success'
              : 'border-danger/25 bg-danger/10 text-danger'
          }`}
        >
          <span>{banner.text}</span>
          <button onClick={() => setBanner(null)} className="shrink-0 opacity-60 hover:opacity-100">
            Dismiss
          </button>
        </div>
      )}

      <div className="grid items-start gap-5 lg:grid-cols-[1.45fr_1fr]">
        {/* -------------------------------------------- form */}
        <Card className="overflow-hidden">
          <form onSubmit={onSubmit} noValidate>
            <div className="px-6 py-5">
              <Section title="Server">
                <div className="sm:col-span-2">
                  <Label htmlFor="m-host">Host</Label>
                  <Input
                    id="m-host"
                    value={form.host}
                    onChange={(e) => set('host', e.target.value)}
                    maxLength={255}
                    placeholder="smtp.example.com"
                    autoComplete="off"
                  />
                </div>

                <div>
                  <Label htmlFor="m-encryption">Encryption</Label>
                  <select
                    id="m-encryption"
                    value={form.encryption}
                    onChange={(e) => set('encryption', e.target.value as MailEncryption)}
                    className="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
                  >
                    {ENCRYPTIONS.map((option) => (
                      <option key={option.value} value={option.value}>
                        {option.label}
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <Label htmlFor="m-port">Port</Label>
                  <Input
                    id="m-port"
                    type="number"
                    inputMode="numeric"
                    min={1}
                    max={65535}
                    value={form.port}
                    onChange={(e) => set('port', e.target.value)}
                    className="tabular-nums"
                  />

                  {/*
                    تذكير بالمنفذ المعتاد بدل ما نغيّره تلقائياً — في
                    خوادم بتستعمل منافذ غير قياسية، والتبديل الصامت
                    بيكسرها.
                  */}
                  {encryptionMeta && Number(form.port) !== encryptionMeta.port && (
                    <p className="mt-1 text-[11px] font-medium text-greige">
                      Usually{' '}
                      <button
                        type="button"
                        onClick={() => set('port', String(encryptionMeta.port))}
                        className="underline underline-offset-2 hover:text-charcoal"
                      >
                        {encryptionMeta.port}
                      </button>
                    </p>
                  )}
                </div>
              </Section>

              <Section title="Credentials">
                <div>
                  <Label htmlFor="m-username">Username</Label>
                  <Input
                    id="m-username"
                    value={form.username}
                    onChange={(e) => set('username', e.target.value)}
                    maxLength={255}
                    autoComplete="off"
                    placeholder="you@example.com"
                  />
                </div>

                <div>
                  <Label htmlFor="m-password">Password</Label>

                  <div className="relative">
                    <Input
                      id="m-password"
                      type={revealPassword ? 'text' : 'password'}
                      value={form.password}
                      onChange={(e) => set('password', e.target.value)}
                      maxLength={1000}
                      autoComplete="new-password"
                      placeholder={
                        settings?.password_configured ? 'Leave blank to keep current' : 'Required'
                      }
                      className="pr-10"
                    />

                    <button
                      type="button"
                      onClick={() => setRevealPassword((v) => !v)}
                      aria-label={revealPassword ? 'Hide password' : 'Show password'}
                      className="absolute top-1/2 right-3 -translate-y-1/2 text-greige transition-colors hover:text-charcoal"
                    >
                      <EyeIcon open={revealPassword} />
                    </button>
                  </div>

                  <p className="mt-1 text-[11px] font-medium text-greige">
                    {settings?.password_configured
                      ? 'Stored — never sent back to this screen.'
                      : 'No password stored yet.'}
                  </p>
                </div>
              </Section>

              <Section title="Sender">
                <div>
                  <Label htmlFor="m-from-address">From address</Label>
                  <Input
                    id="m-from-address"
                    type="email"
                    value={form.from_address}
                    onChange={(e) => set('from_address', e.target.value)}
                    maxLength={255}
                    autoComplete="off"
                    placeholder="no-reply@example.com"
                  />
                </div>

                <div>
                  <Label htmlFor="m-from-name">From name</Label>
                  <Input
                    id="m-from-name"
                    value={form.from_name}
                    onChange={(e) => set('from_name', e.target.value)}
                    maxLength={255}
                    placeholder="Onset Way"
                  />
                </div>
              </Section>
            </div>

            <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-line px-6 py-3.5">
              <Checkbox
                id="m-active"
                checked={form.is_active}
                onChange={(v) => set('is_active', v)}
              >
                Use for outgoing mail
              </Checkbox>

              <Button type="submit" loading={save.isPending} disabled={problems.length > 0}>
                Save settings
              </Button>
            </footer>
          </form>
        </Card>

        {/* -------------------------------------------- side rail */}
        <div className="space-y-5">
          <StatusCard firstTime={firstTime} settings={settings} />
          <TestCard disabled={firstTime} />
        </div>
      </div>
    </div>
  )
}

/* ------------------------------------------------------------------ */

function StatusCard({
  firstTime,
  settings,
}: {
  firstTime: boolean
  settings: MailSettings | null
}) {
  const active = Boolean(settings?.is_active)

  return (
    <Card className="px-5 py-4">
      <div className="flex items-start gap-3">
        <span
          aria-hidden
          className={`flex size-9 shrink-0 items-center justify-center rounded-full ${
            active ? 'bg-success/12 text-success' : 'bg-sand text-muted'
          }`}
        >
          <MailIcon className="size-4" />
        </span>

        <div className="min-w-0">
          <p className="text-sm text-charcoal">
            {firstTime ? 'Not configured yet' : active ? 'In use' : 'Saved, not in use'}
          </p>

          {/*
            نقطة غير بديهية: إطفاء الإعدادات ما بيوقف الإيميل — بيرجّع
            التطبيق لإعدادات .env. الأدمن لازم يعرف إن الرسائل رح تضل
            تنبعت من مكان تاني.
          */}
          <p className="mt-0.5 text-xs break-words text-muted">
            {firstTime || !settings
              ? 'Mail falls back to the server environment settings.'
              : active
                ? `${settings.host}:${settings.port} · ${settings.encryption.toUpperCase()}`
                : 'Mail falls back to the server environment settings instead.'}
          </p>

          {settings?.updated_at && (
            <p className="mt-1.5 text-[11px] font-medium text-greige">
              Changed {formatDateTime(settings.updated_at)}
              {settings.updated_by ? ` · ${settings.updated_by.name}` : ''}
            </p>
          )}
        </div>
      </div>
    </Card>
  )
}

/*
| بطاقة منفصلة عن نموذج الحفظ عن قصد.
|
| الاختبار بيقرأ الإعدادات من قاعدة البيانات، فلو حطيناه جنب "حفظ"
| رح يوحي إنه بيختبر اللي كاتبه الأدمن هلق — وهو بيختبر المحفوظ.
*/
function TestCard({ disabled }: { disabled: boolean }) {
  const [email, setEmail] = useState('')
  const [result, setResult] = useState<{ tone: 'ok' | 'bad'; text: string } | null>(null)

  const test = useMutation({
    mutationFn: () => sendTestEmail(email.trim()),
    onSuccess: (message) => setResult({ tone: 'ok', text: message }),
    onError: (err) => setResult({ tone: 'bad', text: errorMessage(err) }),
  })

  return (
    <Card className="px-5 py-4">
      <h2 className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">
        Send a test
      </h2>

      <p className="mt-1.5 text-xs text-muted">
        Sends a real message using the <span className="text-charcoal">saved</span> settings — save
        first, or you are testing the old ones.
      </p>

      <Input
        type="email"
        value={email}
        onChange={(e) => setEmail(e.target.value)}
        placeholder="Where should it go?"
        autoComplete="off"
        aria-label="Test recipient"
        className="mt-3"
      />

      <Button
        variant="secondary"
        className="mt-2.5 w-full"
        loading={test.isPending}
        disabled={disabled || email.trim() === ''}
        onClick={() => {
          setResult(null)
          test.mutate()
        }}
      >
        Send test email
      </Button>

      {disabled && (
        <p className="mt-2 text-[11px] font-medium text-greige">
          Configure and save SMTP settings first.
        </p>
      )}

      {result && (
        <p
          role="status"
          className={`mt-3 rounded-lg border px-3 py-2 text-xs ${
            result.tone === 'ok'
              ? 'border-success/25 bg-success/10 text-success'
              : 'border-danger/25 bg-danger/10 text-danger'
          }`}
        >
          {result.text}
        </p>
      )}
    </Card>
  )
}

function Section({ title, children }: { title: string; children: ReactNode }) {
  return (
    <section className="mt-5 first:mt-0">
      <h2 className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">{title}</h2>

      <div className="mt-2.5 grid gap-x-5 gap-y-3.5 sm:grid-cols-2">{children}</div>
    </section>
  )
}

function Label({ htmlFor, children }: { htmlFor: string; children: ReactNode }) {
  return (
    <label htmlFor={htmlFor} className="mb-1 block text-xs tracking-wide text-muted">
      {children}
    </label>
  )
}
