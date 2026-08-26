import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, PageHeader } from '@property-system/ui'
import { createAdminUser, getAdminUsers } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'

export function AdminUsersPage() {
  const queryClient = useQueryClient()
  const { data: users, isLoading, error } = useQuery({
    queryKey: ['admin-users'],
    queryFn: getAdminUsers,
  })
  const create = useMutation({
    mutationFn: createAdminUser,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-users'] }),
  })
  const [formError, setFormError] = useState<string | null>(null)

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    setFormError(null)
    const form = new FormData(e.currentTarget)
    try {
      await create.mutateAsync({
        name: String(form.get('name')),
        email: String(form.get('email')),
        password: String(form.get('password')),
        is_admin: form.get('is_admin') === 'on',
      })
      e.currentTarget.reset()
    } catch {
      setFormError('Could not create the login.')
    }
  }

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load users. Administrator access is required." />

  return (
    <div className="space-y-6">
      <PageHeader
        title="Users"
        subtitle="Provision logins only. Admin is not implicitly granted every ownership entity."
      />
      <Panel title="Create login">
        {formError && <p className="mb-3 text-sm text-red-300">{formError}</p>}
        <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
          <Input name="name" label="Name" required />
          <Input name="email" label="Email" type="email" required />
          <Input name="password" label="Password" type="password" required minLength={8} />
          <label className="flex items-center gap-2 text-sm text-slate-300">
            <input type="checkbox" name="is_admin" />
            Platform admin
          </label>
          <Button type="submit" disabled={create.isPending}>
            Create
          </Button>
        </form>
      </Panel>
      <Panel title="Logins">
        <ul className="divide-y divide-slate-800">
          {(users ?? []).map((user) => (
            <li key={user.id} className="py-3">
              <p className="text-white">{user.name}</p>
              <p className="text-xs text-slate-500">
                {user.email} · {user.is_admin ? 'admin' : 'user'} · {user.is_active ? 'active' : 'disabled'}
              </p>
            </li>
          ))}
        </ul>
      </Panel>
    </div>
  )
}
