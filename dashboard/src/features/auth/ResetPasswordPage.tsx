import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { AuthLayout } from '@/components/AuthLayout'
import { Field, SubmitButton } from '@/components/Field'
import { LockIcon } from '@/components/icons'
import { PasswordChecklist } from '@/components/PasswordChecklist'
import { errorMessage } from '@/lib/api'
import { passwordMeetsRules } from './passwordRules'
import { resetPassword } from './passwordApi'

export default function ResetPasswordPage() {
  const navigate = useNavigate()
  const [params] = useSearchParams()

  /*
  | التوكن والإيميل بينقرأوا من الرابط وبيضلوا في الذاكرة — ما بينعرضوا
  | ولا بينحطوا في حقول.
  |
  | عرضهم كان غلط لسببين: التوكن سرّ لمرة وحدة فإظهاره بيخليه ينقرأ من
  | فوق الكتف أو ينحفظ في لقطة شاشة، والمستخدم ما إله شي يعمله فيه —
  | هو مش بيانات بيدخلها، هو إثبات جاي مع الرابط.
  */
  const token = params.get('token') ?? ''
  const email = params.get('email') ?? ''

  const [password, setPassword] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [error, setError] = useState<string | null>(null)

  const mutation = useMutation({
    mutationFn: resetPassword,
    onSuccess: () => navigate('/login', { replace: true }),
    onError: (err) => setError(errorMessage(err)),
  })

  /*
  | رابط ناقص = ما في شي يعمله المستخدم هون. منوقفه بوضوح بدل ما
  | نعرض نموذج رح يفشل حتماً عند الإرسال.
  */
  if (!token || !email) {
    return (
      <AuthLayout
        title="This Link Is Incomplete"
        subtitle="The reset link is missing information. It may have been cut short by your email client, or copied only partially."
        footer={
          <p className="text-center text-[13px] text-ink-soft">
            <Link to="/login" className="underline underline-offset-4 hover:text-ink">
              Back to sign in
            </Link>
          </p>
        }
      >
        <Link
          to="/forgot-password"
          className="block w-full rounded-xl bg-[#1a1a1a] py-3.5 text-center text-sm tracking-wide text-ivory transition-colors hover:bg-black"
        >
          Request a new link
        </Link>
      </AuthLayout>
    )
  }

  const passwordsMatch = password.length > 0 && password === confirmation
  const canSubmit = passwordMeetsRules(password) && passwordsMatch

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)

    mutation.mutate({
      email,
      token,
      password,
      password_confirmation: confirmation,
    })
  }

  return (
    <AuthLayout
      title="Choose a New Password"
      subtitle={`Setting a new password for ${email}. This link works once and expires 10 minutes after it was sent.`}
      footer={
        <p className="text-center text-[13px] text-ink-soft">
          Link expired?{' '}
          <Link to="/forgot-password" className="underline underline-offset-4 hover:text-ink">
            Request a new one
          </Link>
        </p>
      }
    >
      <form onSubmit={onSubmit} noValidate>
        {/* الإيميل مخفي بس مرسل — الباك إند بيطلبه مع التوكن */}
        <input type="hidden" name="email" value={email} readOnly />

        <Field
          id="password"
          label="New password"
          placeholder="Create a secure password"
          autoComplete="new-password"
          icon={<LockIcon />}
          revealable
          autoFocus
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          required
        />

        <PasswordChecklist value={password} />

        <Field
          id="confirmation"
          label="Confirm new password"
          placeholder="Repeat your password"
          autoComplete="new-password"
          icon={<LockIcon />}
          revealable
          value={confirmation}
          onChange={(e) => setConfirmation(e.target.value)}
          error={confirmation.length > 0 && !passwordsMatch ? 'Passwords do not match.' : undefined}
          required
        />

        {error && (
          <p role="alert" className="mt-4 text-sm text-danger">
            {error}
          </p>
        )}

        <SubmitButton loading={mutation.isPending} disabled={!canSubmit}>
          Reset Password
        </SubmitButton>
      </form>
    </AuthLayout>
  )
}
