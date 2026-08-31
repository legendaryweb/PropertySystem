import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, Page, PageError, PageLoader } from '@property-system/ui'
import {
  createUser,
  getUsers,
  resetUserPassword,
  updateUser,
  type UpdateAdminUserPayload,
} from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'

function extractError(error: unknown): string {
  if (error && typeof error === 'object' && 'response' in error) {
    const response = (error as { response?: { data?: { message?: string } } }).response
    return response?.data?.message ?? 'Request failed'
  }
  return 'Request failed'
}

export function AdminUsersPage() {
  const queryClient = useQueryClient()
  const { data: users, isLoading, error, refetch } = useQuery({
    queryKey: ['admin', 'users'],
    queryFn: getUsers,
  })

  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [isAdmin, setIsAdmin] = useState(false)
  const [resettingId, setResettingId] = useState<number | null>(null)
  const [newPassword, setNewPassword] = useState('')
  const [formError, setFormError] = useState<string | null>(null)

  const invalidate = () => queryClient.invalidateQueries({ queryKey: ['admin', 'users'] })

  const createMutation = useMutation({
    mutationFn: () => createUser({ name, email, password, is_admin: isAdmin }),
    onSuccess: () => {
      setName('')
      setEmail('')
      setPassword('')
      setIsAdmin(false)
      setFormError(null)
      invalidate()
    },
    onError: (e: unknown) => setFormError(extractError(e)),
  })

  const updateMutation = useMutation({
    mutationFn: ({ id, payload }: { id: number; payload: UpdateAdminUserPayload }) =>
      updateUser(id, payload),
    onSuccess: invalidate,
  })

  const resetMutation = useMutation({
    mutationFn: ({ id, password: pw }: { id: number; password: string }) =>
      resetUserPassword(id, pw),
    onSuccess: () => {
      setResettingId(null)
      setNewPassword('')
    },
  })

  if (isLoading) {
    return (
      <Page title="Users" subtitle="Manage login profiles. All users share the same intelligence pool.">
        <PageLoader />
      </Page>
    )
  }

  if (error) {
    return (
      <Page title="Users" subtitle="Manage login profiles. All users share the same intelligence pool.">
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

  const userList = users ?? []

  return (
    <div className="space-y-6">
      <header>
        <h1 className="text-2xl font-bold text-white">Users</h1>
        <p className="mt-1 text-sm text-slate-400">
          Manage login profiles. All users share the same intelligence pool.
        </p>
      </header>

      <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
        <h2 className="mb-4 text-lg font-semibold text-white">Create user</h2>
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <Input
            label="Name"
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Jane Partner"
          />
          <Input
            label="Email"
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="jane@pip.local"
          />
          <Input
            label="Password"
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="Min 8 characters"
          />
          <label className="flex items-end gap-2 pb-2 text-sm text-slate-300">
            <input
              type="checkbox"
              checked={isAdmin}
              onChange={(e) => setIsAdmin(e.target.checked)}
              className="h-4 w-4 rounded border-slate-700 bg-slate-850"
            />
            Administrator
          </label>
        </div>

        <div className="mt-4 flex items-center gap-3">
          <Button
            onClick={() => createMutation.mutate()}
            disabled={
              createMutation.isPending || name.trim() === '' || email.trim() === '' || password === ''
            }
          >
            {createMutation.isPending ? 'Creating…' : 'Create user'}
          </Button>
          {formError && <p className="text-sm text-red-400">{formError}</p>}
        </div>
      </section>

      <section className="rounded-xl border border-slate-800 bg-slate-900">
        <div className="divide-y divide-slate-800">
          {userList.length === 0 ? (
            <p className="p-8 text-center text-sm text-slate-500">No users yet</p>
          ) : (
            userList.map((user) => (
              <div key={user.id} className="flex flex-wrap items-center gap-4 px-5 py-4">
                <div className="min-w-0 flex-1">
                  <div className="flex items-center gap-2">
                    <p className="truncate font-medium text-white">{user.name}</p>
                    {user.is_admin && <Badge variant="fact">Admin</Badge>}
                    {!user.is_active && <Badge variant="danger">Disabled</Badge>}
                  </div>
                  <p className="mt-0.5 truncate text-xs text-slate-500">{user.email}</p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  {resettingId === user.id ? (
                    <>
                      <Input
                        type="password"
                        value={newPassword}
                        onChange={(e) => setNewPassword(e.target.value)}
                        placeholder="New password"
                        className="w-44"
                      />
                      <Button
                        size="sm"
                        onClick={() => resetMutation.mutate({ id: user.id, password: newPassword })}
                        disabled={resetMutation.isPending || newPassword.length < 8}
                      >
                        Save
                      </Button>
                      <Button size="sm" variant="ghost" onClick={() => setResettingId(null)}>
                        Cancel
                      </Button>
                    </>
                  ) : (
                    <>
                      <Button
                        size="sm"
                        variant="secondary"
                        onClick={() => {
                          setResettingId(user.id)
                          setNewPassword('')
                        }}
                      >
                        Reset password
                      </Button>
                      <Button
                        size="sm"
                        variant="secondary"
                        onClick={() =>
                          updateMutation.mutate({ id: user.id, payload: { is_admin: !user.is_admin } })
                        }
                      >
                        {user.is_admin ? 'Revoke admin' : 'Make admin'}
                      </Button>
                      <Button
                        size="sm"
                        variant={user.is_active ? 'secondary' : 'primary'}
                        onClick={() =>
                          updateMutation.mutate({
                            id: user.id,
                            payload: { is_active: !user.is_active },
                          })
                        }
                      >
                        {user.is_active ? 'Disable' : 'Enable'}
                      </Button>
                    </>
                  )}
                </div>
              </div>
            ))
          )}
        </div>
      </section>
    </div>
  )
}
