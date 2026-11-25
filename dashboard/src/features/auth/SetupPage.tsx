import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { AuthLayout } from '@/components/AuthLayout'
import { Field, SubmitButton } from '@/components/Field'
import { KeyIcon, LockIcon, MailIcon, UserIcon } from '@/components/icons'
import { PasswordChecklist } from '@/components/PasswordChecklist'
import { errorMessage } from '@/lib/api'
import { passwordMeetsRules } from './passwordRules'
import { createSuperAdmin } from './setupApi'


export default function SetupPage() {
  const navigate = useNavigate()
  const queryClient = useQueryClient()

  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [setupKey, setSetupKey] = useState('')
  const [error, setError] = useState<string | null>(null)

  const mutation = useMutation({
    mutationFn: createSuperAdmin,
    onSuccess: () => {
      /*
      | البوابة بتخزّن setup_required بـ staleTime: Infinity، فبدون
      | تبطيلها بتفضل توجّه لـ /setup بعد ما صار في سوبر أدمن.
      */
      void queryClient.invalidateQueries({ queryKey: ['setup-status'] })
      navigate('/login', { replace: true })
    },
    onError: (err) => setError(errorMessage(err)),
  })

  const passwordsMatch = password.length > 0 && password === confirmation
  const rulesPassed = passwordMeetsRules(password)
  const canSubmit =
    name.trim() !== '' && email.trim() !== '' && rulesPassed && passwordsMatch && setupKey !== ''

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)

    mutation.mutate({
      name: name.trim(),
      email: email.trim(),
      password,
      password_confirmation: confirmation,
      setup_key: setupKey,
    })
  }

  return (
    <AuthLayout
      title="Create Your Account"
      subtitle="No super admin exists yet. Create the first account to take control of this installation."
      footer={
        <p className="text-center text-[13px] text-ink-soft">
          This screen disappears once the account exists.
        </p>
      }
    >
      <form onSubmit={onSubmit} noValidate>
                          <Field
            id="name"
            label="Owner name"
            placeholder="Your full name"
            autoComplete="name"
            maxLength={150}
            icon={<UserIcon />}
            value={name}
            onChange={(e) => setName(e.target.value)}
            required
          />

          <Field
            id="email"
            label="Email address"
            type="email"
            placeholder="you@youremail.com"
            autoComplete="username"
            maxLength={190}
            icon={<MailIcon />}
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
          />

        <Field
          id="password"
          label="Password"
          placeholder="Create a secure password"
          autoComplete="new-password"
          icon={<LockIcon />}
          revealable
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          required
        />

        <PasswordChecklist value={password} />

        <Field
          id="confirmation"
          label="Confirm password"
          placeholder="Repeat your password"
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

        {/* المفتاح لحاله بعرض كامل — أطول قيمة في النموذج */}
        <Field
          id="setup_key"
          label="Setup key"
          placeholder="From the server environment"
          autoComplete="off"
          icon={<KeyIcon />}
          revealable
          hint="ADMIN_INITIAL_SETUP_KEY in the server .env"
          value={setupKey}
          onChange={(e) => setSetupKey(e.target.value)}
          required
        />

        {error && (
          <p role="alert" className="mt-4 text-sm text-danger">
            {error}
          </p>
        )}

        <SubmitButton loading={mutation.isPending} disabled={!canSubmit}>
          Create Account
        </SubmitButton>
      </form>
    </AuthLayout>
  )
}
