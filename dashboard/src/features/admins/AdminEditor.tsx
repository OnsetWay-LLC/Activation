import { useEffect, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, Input } from '@/components/ui'
import { PasswordChecklist } from '@/components/PasswordChecklist'
import { passwordMeetsRules } from '@/features/auth/passwordRules'
import { errorMessage } from '@/lib/api'
import { createAdmin, getAdminOptions, showAdmin, updateAdmin } from './api'

/*
| نموذج واحد للإنشاء والتعديل.
|
| فروق جوهرية بين الحالتين:
|   إنشاء : password مطلوبة · ما في status
|   تعديل : ما في password إطلاقاً (UpdateAdminRequest ما بيقبلها —
|           تغيير كلمة مرور أدمن تاني مش متاح من هاي النقطة) · status متاح
*/

export function AdminEditor({
  adminId,
  onClose,
}: {
  adminId: number | null
  onClose: () => void
}) {
  const isEditing = adminId !== null
  const queryClient = useQueryClient()

  /*
  | بلا staleTime طويل عن قصد: كان عشر دقائق، فلو أدمن تاني (أو تبويب
  | تاني) أضاف دور، القائمة بتضلّ فاضية لحدّ ما ينتهي الكاش. الافتراضي
  | العام ٣٠ ثانية، وطلب واحد كل ما تنفتح النافذة مش حمل يُذكر.
  */
  const optionsQuery = useQuery({
    queryKey: ['admin-options'],
    queryFn: getAdminOptions,
  })

  const adminQuery = useQuery({
    queryKey: ['admin', adminId],
    queryFn: () => showAdmin(adminId!),
    enabled: isEditing,
  })

  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [roleId, setRoleId] = useState<number | ''>('')
  const [status, setStatus] = useState<'active' | 'inactive'>('active')
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    const admin = adminQuery.data
    if (!admin) return

    setName(admin.name)
    setEmail(admin.email)
    setRoleId(admin.role.id ?? '')
    setStatus(admin.status)
  }, [adminQuery.data])


  const mutation = useMutation({
    mutationFn: () =>
      isEditing
        ? updateAdmin(adminId, {
            name: name.trim(),
            email: email.trim(),
            role_id: Number(roleId),
            status,
          })
        : createAdmin({
            name: name.trim(),
            email: email.trim(),
            password,
            role_id: Number(roleId),
          }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['admins'] })
      void queryClient.invalidateQueries({ queryKey: ['admin', adminId] })
      onClose()
    },
    onError: (err) => setError(errorMessage(err)),
  })


  const canSubmit =
    name.trim() !== '' &&
    email.trim() !== '' &&
    roleId !== '' &&
    (isEditing || passwordMeetsRules(password))

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)
    mutation.mutate()
  }

  const loading = optionsQuery.isPending || (isEditing && adminQuery.isPending)

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-charcoal/30 px-4 py-8 backdrop-blur-[2px]">
      <Card className="flex max-h-[calc(100vh_-_4rem)] w-full max-w-2xl flex-col overflow-hidden">
        <form onSubmit={onSubmit} noValidate className="flex min-h-0 flex-1 flex-col">
          <header className="flex shrink-0 items-start justify-between gap-4 border-b border-line px-7 py-5">
            <h2 className="text-xl text-charcoal">{isEditing ? 'Edit admin' : 'New admin'}</h2>
            <Button type="button" variant="ghost" onClick={onClose}>
              Close
            </Button>
          </header>

          <div className="min-h-0 flex-1 overflow-y-auto">
          {loading ? (
            <div className="px-7 py-16 text-center text-sm text-greige">Loading…</div>
          ) : (
            <div className="px-7 py-6">
              <div className="grid gap-x-6 sm:grid-cols-2">
                <div>
                  <label className="mb-1.5 block text-xs tracking-wide text-muted" htmlFor="a-name">
                    Name
                  </label>
                  <Input
                    id="a-name"
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    maxLength={150}
                    required
                  />
                </div>

                <div className="mt-5 sm:mt-0">
                  <label className="mb-1.5 block text-xs tracking-wide text-muted" htmlFor="a-email">
                    Email
                  </label>
                  <Input
                    id="a-email"
                    type="email"
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    autoComplete="off"
                    required
                  />
                </div>
              </div>

              {!isEditing && (
                <>
                  <label
                    className="mt-5 mb-1.5 block text-xs tracking-wide text-muted"
                    htmlFor="a-password"
                  >
                    Password
                  </label>
                  <Input
                    id="a-password"
                    type="password"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    autoComplete="new-password"
                    required
                  />
                  <PasswordChecklist value={password} />
                </>
              )}

              <div className="mt-5 grid gap-x-6 sm:grid-cols-2">
                <div>
                  <label className="mb-1.5 block text-xs tracking-wide text-muted" htmlFor="a-role">
                    Role
                  </label>
                  <select
                    id="a-role"
                    value={roleId}
                    onChange={(e) => setRoleId(e.target.value ? Number(e.target.value) : '')}
                    required
                    className="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
                  >
                    <option value="">Select a role…</option>
                    {optionsQuery.data?.roles.map((role) => (
                      <option key={role.id} value={role.id}>
                        {role.name}
                      </option>
                    ))}
                  </select>
                  {/*
                    القائمة بتستثني super_admin في الباك إند عمداً، فما
                    بينقدر ينعطى من هون. ولو ما في غيره، المنسدلة بتطلع
                    فاضية — منقول السبب بدل ما المستخدم يحزر.
                  */}
                  {optionsQuery.data?.roles.length === 0 && (
                    <p className="mt-1.5 text-xs text-muted">
                      No roles yet — create one from the Roles page first.
                    </p>
                  )}
                </div>

                {isEditing && (
                  <div className="mt-5 sm:mt-0">
                    <label
                      className="mb-1.5 block text-xs tracking-wide text-muted"
                      htmlFor="a-status"
                    >
                      Status
                    </label>
                    <select
                      id="a-status"
                      value={status}
                      onChange={(e) => setStatus(e.target.value as 'active' | 'inactive')}
                      className="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
                    >
                      <option value="active">Active</option>
                      <option value="inactive">Inactive</option>
                    </select>
                  </div>
                )}
              </div>

              {error && (
                <p role="alert" className="mt-5 text-sm text-danger">
                  {error}
                </p>
              )}
            </div>
          )}

          </div>

          <footer className="flex shrink-0 justify-end gap-3 border-t border-line px-7 py-4">
            <Button type="button" variant="secondary" onClick={onClose}>
              Cancel
            </Button>
            <Button type="submit" loading={mutation.isPending} disabled={!canSubmit || loading}>
              {isEditing ? 'Save changes' : 'Create admin'}
            </Button>
          </footer>
        </form>
      </Card>
    </div>
  )
}
