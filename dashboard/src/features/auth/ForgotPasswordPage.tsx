import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { AuthLayout } from '@/components/AuthLayout'
import { Field, SubmitButton } from '@/components/Field'
import { MailIcon } from '@/components/icons'
import { errorMessage } from '@/lib/api'
import { forgotPassword } from './passwordApi'

export default function ForgotPasswordPage() {

  const [email, setEmail] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [sentTo, setSentTo] = useState<string | null>(null)

  const mutation = useMutation({
    mutationFn: forgotPassword,
    onSuccess: () => setSentTo(email.trim()),
    onError: (err) => setError(errorMessage(err)),
  })

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)
    mutation.mutate(email.trim())
  }

  /*
  | حالة النجاح: الباك إند بيرجّع نفس الرد سواء الإيميل مسجّل أو لأ.
  | فما منقول "تم الإرسال لإيميلك" — منقول الصيغة المبهمة نفسها، وإلا
  | منكون فضحنا وجود الحساب من خلال نص الواجهة بدل الـ API.
  */
  if (sentTo) {
    return (
      <AuthLayout
        title="Reset Link Sent"
        subtitle={`If an account exists for ${sentTo}, a reset link is on its way. The link expires in 10 minutes.`}
        footer={
          <p className="text-center text-[13px] text-ink-soft">
            <Link to="/login" className="underline underline-offset-4 hover:text-ink">
              Back to sign in
            </Link>
          </p>
        }
      >
        {/*
          ما في زر "عندي توكن" — التوكن بيوصل داخل الرابط وبينمسك تلقائياً.
          المستخدم ما بده يتعامل معه إطلاقاً.
        */}
        <button
          type="button"
          onClick={() => {
            setSentTo(null)
            setError(null)
          }}
          className="w-full rounded-xl border border-line bg-surface py-3.5 text-sm text-charcoal transition-colors hover:bg-sand/40"
        >
          Use a different email
        </button>
      </AuthLayout>
    )
  }

  return (
    <AuthLayout
      title="Reset Your Password"
      subtitle="Enter the email on your admin account and we will send you a reset link."
      footer={
        <p className="text-center text-[13px] text-ink-soft">
          Remembered it?{' '}
          <Link to="/login" className="underline underline-offset-4 hover:text-ink">
            Back to sign in
          </Link>
        </p>
      }
    >
      <form onSubmit={onSubmit} noValidate>
        <Field
          id="email"
          label="Email address"
          type="email"
          placeholder="you@youremail.com"
          autoComplete="username"
          icon={<MailIcon />}
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          required
        />

        {error && (
          <p role="alert" className="mt-4 text-sm text-danger">
            {error}
          </p>
        )}

        <SubmitButton loading={mutation.isPending} disabled={email.trim() === ''}>
          Send Reset Link
        </SubmitButton>
      </form>
    </AuthLayout>
  )
}
