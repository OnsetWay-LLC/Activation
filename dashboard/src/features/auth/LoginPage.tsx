import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { AuthLayout } from '@/components/AuthLayout'
import { Checkbox } from '@/components/Checkbox'
import { Field, SubmitButton } from '@/components/Field'
import { LockIcon, MailIcon } from '@/components/icons'
import { errorMessage } from '@/lib/api'
import { useAuth } from './AuthContext'

export default function LoginPage() {
  const { login } = useAuth()
  const navigate = useNavigate()

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [keepSignedIn, setKeepSignedIn] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)

  async function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)
    setBusy(true)

    try {
      /*
      | keepSignedIn بتقرر localStorage مقابل sessionStorage — يعني
      | بتضل مسجّل بعد إغلاق المتصفح أو لأ. شوف lib/api.ts.
      */
      await login(email, password, keepSignedIn)
      navigate('/dashboard', { replace: true })
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <AuthLayout
      badge="Admin panel"
      title="Welcome Back"
      subtitle="Log in to manage customers, subscriptions and activations."
    >
      <form onSubmit={onSubmit} noValidate>
        <Field
          id="email"
          label="Email"
          type="email"
          placeholder="you@example.com"
          autoComplete="username"
          icon={<MailIcon />}
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          required
        />

        <Field
          id="password"
          label="Password"
          placeholder="Enter your password"
          autoComplete="current-password"
          icon={<LockIcon />}
          revealable
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          required
        />

        <div className="mt-5 flex items-center justify-between gap-4">
          <Checkbox id="keep-signed-in" checked={keepSignedIn} onChange={setKeepSignedIn}>
            Keep me signed in
          </Checkbox>

          <Link
            to="/forgot-password"
            className="text-[13px] text-ink-soft underline underline-offset-4 transition-colors hover:text-ink"
          >
            Forgot password?
          </Link>
        </div>

        {error && (
          <p role="alert" className="mt-4 text-sm text-danger">
            {error}
          </p>
        )}

        <SubmitButton loading={busy}>Log In</SubmitButton>
      </form>
    </AuthLayout>
  )
}
