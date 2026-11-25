import { useEffect, useMemo, useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, Input } from '@/components/ui'
import { Checkbox } from '@/components/Checkbox'
import { PermissionPicker } from './PermissionPicker'
import { errorMessage } from '@/lib/api'
import { createRole, listPermissionGroups, showRole, updateRole } from './api'
import type { Role } from './types'

/*
| نموذج واحد للإنشاء والتعديل — الفرق بينهم حقلان فقط، ففصلهم بيعني
| تكرار منطق اختيار الصلاحيات كله.
|
|   roleId = null  →  إنشاء
|   roleId = رقم   →  تعديل (بنجيب الدور كامل لأن index ما بيرجّع الصلاحيات)
*/

export function RoleEditor({
  roleId,
  onClose,
}: {
  roleId: number | null
  onClose: () => void
}) {
  const isEditing = roleId !== null
  const queryClient = useQueryClient()

  const permissionsQuery = useQuery({
    queryKey: ['admin-permissions'],
    queryFn: listPermissionGroups,
    staleTime: 10 * 60_000, /* قائمة ثابتة عملياً */
  })

  const roleQuery = useQuery({
    queryKey: ['role', roleId],
    queryFn: () => showRole(roleId!),
    enabled: isEditing,
  })

  const [name, setName] = useState('')
  const [description, setDescription] = useState('')
  const [isActive, setIsActive] = useState(true)
  const [selected, setSelected] = useState<Set<string>>(new Set())
  const [error, setError] = useState<string | null>(null)

  /* تعبئة النموذج لما يوصل الدور */
  useEffect(() => {
    const role = roleQuery.data
    if (!role) return

    setName(role.name)
    setDescription(role.description ?? '')
    setIsActive(role.is_active)
    setSelected(new Set(role.permissions?.map((p) => p.key) ?? []))
  }, [roleQuery.data])

  /*
  | الباك إند بيرجّعهم مجمّعين حسب الوحدة أصلاً، فما منعيد التجميع.
  | منرتّب الوحدات أبجدياً بس عشان الترتيب يثبت بين الطلبات.
  */
  const grouped = useMemo(
    () => [...(permissionsQuery.data ?? [])].sort((a, b) => a.module.localeCompare(b.module)),
    [permissionsQuery.data],
  )

  const mutation = useMutation({
    mutationFn: (payload: { name: string; description: string | null; permissions: string[] }) =>
      isEditing
        ? updateRole(roleId, { ...payload, is_active: isActive })
        : createRole(payload),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['roles'] })
      void queryClient.invalidateQueries({ queryKey: ['role', roleId] })

      /*
      | قائمة الأدوار جوّا نموذج الأدمن مخزّنة تحت مفتاح تاني
      | ('admin-options'). بلا تفريغه، الدور الجديد ما بيظهر بالقائمة
      | المنسدلة لحدّ ما ينتهي الكاش — والمستخدم بيشوف "ما في أدوار"
      | مع إنه لساته عامل واحد.
      */
      void queryClient.invalidateQueries({ queryKey: ['admin-options'] })

      onClose()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  function toggle(key: string) {
    setSelected((current) => {
      const next = new Set(current)
      next.has(key) ? next.delete(key) : next.add(key)
      return next
    })
  }

  function toggleModule(moduleKeys: string[]) {
    const allOn = moduleKeys.every((k) => selected.has(k))
    setSelected((current) => {
      const next = new Set(current)
      for (const key of moduleKeys) {
        allOn ? next.delete(key) : next.add(key)
      }
      return next
    })
  }

  /* permissions: required|min:1 في الباك إند — منفحصها قبل الإرسال */
  const canSubmit = name.trim() !== '' && selected.size > 0

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)

    mutation.mutate({
      name: name.trim(),
      description: description.trim() || null,
      permissions: [...selected],
    })
  }

  const role: Role | undefined = roleQuery.data
  const loading = permissionsQuery.isPending || (isEditing && roleQuery.isPending)

  return (
    /*
    | النافذة محصورة بارتفاع الشاشة والتمرير جوّاها — على شاشة 375×812
    | هذا النموذج بيطلع 932px، يعني زر الحفظ كان بينزل تحت حافة الشاشة
    | وبدو تمرير للخلفية عشان يوصله.
    */
    <div className="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-charcoal/30 px-4 py-8 backdrop-blur-[2px]">
      <Card className="flex max-h-[calc(100vh_-_4rem)] w-full max-w-2xl flex-col overflow-hidden">
        <form onSubmit={onSubmit} noValidate className="flex min-h-0 flex-1 flex-col">
          <header className="flex shrink-0 items-start justify-between gap-4 border-b border-line px-7 py-5">
            <div>
              <h2 className="text-xl text-charcoal">{isEditing ? 'Edit role' : 'New role'}</h2>
              {role?.is_system && (
                <p className="mt-1 text-xs text-warning">
                  System role — it cannot be deleted.
                </p>
              )}
            </div>
            <Button type="button" variant="ghost" onClick={onClose}>
              Close
            </Button>
          </header>

          <div className="min-h-0 flex-1 overflow-y-auto">
          {loading ? (
            <div className="px-7 py-16 text-center text-sm text-greige">Loading…</div>
          ) : (
            <div className="px-7 py-6">
              <label className="mb-1.5 block text-xs tracking-wide text-muted" htmlFor="role-name">
                Name
              </label>
              <Input
                id="role-name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                maxLength={100}
                required
              />

              <label
                className="mt-5 mb-1.5 block text-xs tracking-wide text-muted"
                htmlFor="role-description"
              >
                Description <span className="text-greige">(optional)</span>
              </label>
              <Input
                id="role-description"
                value={description}
                onChange={(e) => setDescription(e.target.value)}
                maxLength={500}
              />

              {isEditing && (
                <div className="mt-5">
                  <Checkbox id="role-active" checked={isActive} onChange={setIsActive}>
                    Active
                  </Checkbox>
                </div>
              )}

              <div className="mt-7 mb-3 flex items-baseline justify-between">
                <h3 className="text-sm text-charcoal">Permissions</h3>
                <span className="text-xs text-greige">{selected.size} selected</span>
              </div>

              {selected.size === 0 && (
                <p className="mb-3 text-xs text-danger">
                  Pick at least one permission — the backend rejects an empty role.
                </p>
              )}

              <PermissionPicker
                groups={grouped}
                selected={selected}
                onToggle={toggle}
                onToggleModule={toggleModule}
              />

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
              {isEditing ? 'Save changes' : 'Create role'}
            </Button>
          </footer>
        </form>
      </Card>
    </div>
  )
}
