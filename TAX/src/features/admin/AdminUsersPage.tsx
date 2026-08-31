import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, Page, PageError, PageHeader } from '@property-system/ui'
import {
  createAdminUser,
  getAdminUsers,
  resetAdminUserPassword,
  updateAdminUser,
} from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel } from '../../components/ui'

export function AdminUsersPage() {
  const queryClient = useQueryClient()
  const { data: users, isLoading, error, refetch } = useQuery({
    queryKey: ['admin-users'],
    queryFn: getAdminUsers,
  })
  const create = useMutation({
    mutationFn: createAdminUser,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-users'] }),
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await create.mutateAsync({
      name: String(form.get('name')),
      email: String(form.get('email')),
      password: String(form.get('password')),
      is_admin: form.get('is_admin') === 'on',
    })
    e.currentTarget.reset()
  }

  if (isLoading) {
    return (
      <Page
        title="Users"
        subtitle="Provision logins only. Admin does not see tax, medical or disability records without a grant."
      >
        <PageLoader />
      </Page>
    )
  }
  if (error) {
    return (
      <Page
        title="Users"
        subtitle="Provision logins only. Admin does not see tax, medical or disability records without a grant."
      >
        <PageError
          title="Could not load users"
          message="Administrator access is required."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Users"
        subtitle="Provision logins only. Admin does not see tax, medical or disability records without a grant."
      />

      <Panel title="Create login">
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
            <li key={user.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
              <div>
                <p className="text-white">{user.name}</p>
                <p className="text-xs text-slate-500">{user.email}</p>
              </div>
              <div className="flex items-center gap-2">
                <Button
                  size="sm"
                  variant="secondary"
                  onClick={() =>
                    updateAdminUser(user.id, { is_active: !user.is_active }).then(() =>
                      queryClient.invalidateQueries({ queryKey: ['admin-users'] }),
                    )
                  }
                >
                  {user.is_active ? 'Disable' : 'Enable'}
                </Button>
                <ResetPassword userId={user.id} />
              </div>
            </li>
          ))}
        </ul>
      </Panel>
    </div>
  )
}

function ResetPassword({ userId }: { userId: number }) {
  const [open, setOpen] = useState(false)
  const reset = useMutation({ mutationFn: (password: string) => resetAdminUserPassword(userId, password) })

  if (!open) {
    return (
      <Button size="sm" variant="ghost" onClick={() => setOpen(true)}>
        Reset password
      </Button>
    )
  }

  return (
    <form
      onSubmit={(e) => {
        e.preventDefault()
        const password = String(new FormData(e.currentTarget).get('password'))
        reset.mutate(password, { onSuccess: () => setOpen(false) })
      }}
      className="flex gap-2"
    >
      <input
        name="password"
        type="password"
        minLength={8}
        required
        className="rounded border border-slate-700 bg-slate-850 px-2 py-1 text-sm"
      />
      <Button size="sm" type="submit">
        Save
      </Button>
    </form>
  )
}
