import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { deleteRole, listRoles } from './api'
import { RoleEditor } from './RoleEditor'
import type { Role } from './types'

export default function RolesPage() {
  const queryClient = useQueryClient()

  /* null = مغلق · 'new' = إنشاء · رقم = تعديل */
  const [editing, setEditing] = useState<number | 'new' | null>(null)
  const [confirmDelete, setConfirmDelete] = useState<Role | null>(null)
  const [banner, setBanner] = useState<{ tone: 'ok' | 'bad'; text: string } | null>(null)

  const query = useQuery({ queryKey: ['roles'], queryFn: listRoles })

  const remove = useMutation({
    mutationFn: deleteRole,
    onSuccess: () => {
      setBanner({ tone: 'ok', text: 'Role deleted.' })
      setConfirmDelete(null)
      void queryClient.invalidateQueries({ queryKey: ['roles'] })
      void queryClient.invalidateQueries({ queryKey: ['admin-options'] })
    },
    onError: (err) => {
      /*
      | الباك إند بيرفض حذف دور مسند لأدمن أو دور نظام. منعرض رسالته
      | كما هي — هي أدق من أي صياغة نخمّنها هون.
      */
      setBanner({ tone: 'bad', text: errorMessage(err) })
      setConfirmDelete(null)
    },
  })

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-3xl text-charcoal">Roles</h1>
          <p className="mt-1.5 text-sm text-muted">
            Group permissions and assign them to admin accounts.
          </p>
        </div>
        <Button onClick={() => setEditing('new')}>New role</Button>
      </header>

      {banner && (
        <div
          role="status"
          className={`mb-5 flex items-start justify-between gap-4 rounded-lg border px-4 py-3 text-sm ${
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

      <Card className="overflow-hidden">
        {query.isPending ? (
          <TableSkeleton cols={4} />
        ) : query.isError ? (
          <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
        ) : query.data.length === 0 ? (
          <EmptyState title="No roles yet" hint="Create one to start grouping permissions." />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[720px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">Role</th>
                  <th className="px-6 py-3 font-normal">Key</th>
                  <th className="px-6 py-3 font-normal">Admins</th>
                  <th className="px-6 py-3 font-normal">Status</th>
                  <th className="px-6 py-3 text-right font-normal">Actions</th>
                </tr>
              </thead>

              <tbody className="divide-y divide-line">
                {query.data.map((role) => (
                  <tr key={role.id} className="align-top hover:bg-sand/20">
                    <td className="px-6 py-4">
                      <div className="flex items-center gap-2">
                        <span className="text-charcoal">{role.name}</span>
                        {role.is_system && (
                          <span className="rounded-full border border-taupe/50 bg-sand px-2 py-0.5 text-[11px] font-medium whitespace-nowrap text-muted">
                            System
                          </span>
                        )}
                      </div>
                      {role.description && (
                        <p className="mt-0.5 max-w-sm truncate text-xs text-muted">
                          {role.description}
                        </p>
                      )}
                    </td>

                    <td className="px-6 py-4">
                      <code className="text-xs text-muted">{role.key}</code>
                    </td>

                    <td className="px-6 py-4 text-muted tabular-nums">
                      {role.admins_count ?? '—'}
                    </td>

                    <td className="px-6 py-4">
                      <span
                        className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs ${
                          role.is_active
                            ? 'border-success/25 bg-success/12 text-success'
                            : 'border-greige/40 bg-soft-gray/40 text-muted'
                        }`}
                      >
                        {role.is_active ? 'Active' : 'Inactive'}
                      </span>
                    </td>

                    <td className="px-6 py-4">
                      <div className="flex justify-end gap-2">
                        <Button variant="secondary" onClick={() => setEditing(role.id)}>
                          Edit
                        </Button>

                        {/*
                          أدوار النظام ما بتنحذف — الباك إند بيرفضها.
                          إخفاء الزر أصدق من عرضه وتركه يفشل.
                        */}
                        {!role.is_system && (
                          <Button variant="ghost" onClick={() => setConfirmDelete(role)}>
                            Delete
                          </Button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {editing !== null && (
        <RoleEditor
          roleId={editing === 'new' ? null : editing}
          onClose={() => setEditing(null)}
        />
      )}

      {confirmDelete && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-charcoal/25 px-4 backdrop-blur-[2px]">
          <Card className="w-full max-w-md p-7">
            <h2 className="text-xl text-charcoal">Delete “{confirmDelete.name}”?</h2>
            <p className="mt-2.5 text-sm text-muted">
              This cannot be undone. Admins currently holding this role must be reassigned first —
              the server will refuse otherwise.
            </p>

            <div className="mt-7 flex justify-end gap-3">
              <Button variant="secondary" onClick={() => setConfirmDelete(null)}>
                Cancel
              </Button>
              <Button
                loading={remove.isPending}
                onClick={() => remove.mutate(confirmDelete.id)}
                className="bg-danger hover:bg-danger/90"
              >
                Delete role
              </Button>
            </div>
          </Card>
        </div>
      )}
    </div>
  )
}
