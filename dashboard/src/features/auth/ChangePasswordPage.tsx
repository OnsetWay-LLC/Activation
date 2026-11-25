import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Card } from '@/components/ui'
import { Field, SubmitButton } from '@/components/Field'
import { LockIcon } from '@/components/icons'
import { PasswordChecklist } from '@/components/PasswordChecklist'
import { errorMessage } from '@/lib/api'
import { useAuth } from './AuthContext'
import { passwordMeetsRules } from './passwordRules'
import { changePassword } from './passwordApi'

export default function ChangePasswordPage() {
  const { logout } = useAuth()

  const [current, setCurrent] = useState('')
  const [password, setPassword] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [error, setError] = useState<string | null>(null)

  const mutation = useMutation({
    mutationFn: changePassword,
    /*
    | رسالة الباك إند صريحة: "Please login again."
    | تغيير كلمة المرور بيبطّل الجلسة على الأغلب، فالإبقاء على التوكن
    | بيخلّي المستخدم يصطدم بـ 401 عند أول نداء. منسجّل خروج فوراً
    | وبيرجع لشاشة الدخول لحاله عبر RequireAuth.
    */
    onSuccess: () => void logout(),
    onError: (err) => setError(errorMessage(err)),
  })

  const passwordsMatch = password.length > 0 && password === confirmation
  /* different:current_password في الباك إند — منفحصها قبل الإرسال */
  const isDifferent = password !== current
  const canSubmit =
    current !== '' && passwordMeetsRules(password) && passwordsMatch && isDifferent

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)

    mutation.mutate({
      current_password: current,
      password,
      password_confirmation: confirmation,
    })
  }

  return (
    <div className="mx-auto max-w-xl px-6 py-9">
      <header className="mb-7">
        <h1 className="text-3xl text-charcoal">Change password</h1>
        <p className="mt-1.5 text-sm text-muted">
          You will be signed out and asked to log in again with the new password.
        </p>
      </header>

      <Card className="px-7 py-8 sm:px-9">
        <form onSubmit={onSubmit} noValidate>
          <Field
            id="current_password"
            label="Current password"
            placeholder="Your current password"
            autoComplete="current-password"
            icon={<LockIcon />}
            revealable
            value={current}
            onChange={(e) => setCurrent(e.target.value)}
            required
          />

          <Field
            id="password"
            label="New password"
            placeholder="Create a secure password"
            autoComplete="new-password"
            icon={<LockIcon />}
            revealable
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            error={
              password.length > 0 && !isDifferent
                ? 'The new password must be different from the current one.'
                : undefined
            }
            required
          />

          <PasswordChecklist value={password} />

          <Field
            id="confirmation"
            label="Confirm new password"
            placeholder="Repeat your new password"
            autoComplete="new-password"
            icon={<LockIcon />}
            revealable
            value={confirmation}
            onChange={(e) => setConfirmation(e.target.value)}
            error={
              confirmation.length > 0 && !passwordsMatch ? 'Passwords do not match.' : undefined
            }
            required
          />

          {error && (
            <p role="alert" className="mt-4 text-sm text-danger">
              {error}
            </p>
          )}

          <SubmitButton loading={mutation.isPending} disabled={!canSubmit}>
            Change Password
          </SubmitButton>
        </form>
      </Card>
    </div>
  )
}
