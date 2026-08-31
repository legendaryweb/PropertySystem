import { useState, type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Input, Page } from '@property-system/ui'
import { createTaxEntity, createTaxProfile, getTaxEntities, getTaxYears } from '../../api/endpoints'
import { EmptyState, ErrorPanel, Panel, QueryStatus } from '../../components/ui'
import { SELECT_CLASS } from './particulars'
import { readParticulars, TaxpayerParticularsFields } from './TaxpayerParticularsFields'

export function PeoplePage() {
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  const { data: entities, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-entities'],
    queryFn: getTaxEntities,
  })
  const { data: years } = useQuery({ queryKey: ['tax-years'], queryFn: getTaxYears })
  const [searchParams] = useSearchParams()
  const [open, setOpen] = useState(searchParams.get('setup') === '1')
  const [type, setType] = useState<'personal' | 'business' | 'trust'>('personal')

  const create = useMutation({
    mutationFn: createTaxEntity,
    onSuccess: (entity) => {
      queryClient.invalidateQueries({ queryKey: ['tax-entities'] })
      setOpen(false)
      navigate(entity.type === 'personal' ? `/personal-details?person=${entity.id}` : `/entities/${entity.id}`)
    },
  })

  const openYear = useMutation({
    mutationFn: createTaxProfile,
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['tax-profiles'] }),
  })

  async function onCreate(e: FormEvent<HTMLFormElement>) {
    e.preventDefault()
    const form = new FormData(e.currentTarget)
    await create.mutateAsync({
      type: String(form.get('type')) as 'personal' | 'business' | 'trust',
      name: String(form.get('name')),
      ...readParticulars(form),
    })
  }

  return (
    <Page
      title="People and companies"
      subtitle="Set up ITR12 personal particulars here — identity, date of birth, marital status and medical scheme."
      actions={
        <Button onClick={() => setOpen((value) => !value)}>{open ? 'Close' : 'Add person or company'}</Button>
      }
    >
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load people and companies"
        onRetry={() => {
          void refetch()
        }}
      >

      {open && (
        <Panel title="New taxpayer">
          <form onSubmit={onCreate} className="grid gap-3 sm:grid-cols-2">
            <label className="text-sm font-medium text-slate-300">
              Type
              <select
                name="type"
                value={type}
                onChange={(e) => setType(e.target.value as typeof type)}
                className={SELECT_CLASS}
              >
                <option value="personal">Personal</option>
                <option value="business">Business</option>
                <option value="trust">Trust</option>
              </select>
            </label>
            <Input name="name" label="Full name" required />
            <TaxpayerParticularsFields showPersonal={type === 'personal'} />
            <div className="flex items-end sm:col-span-2">
              <Button type="submit" disabled={create.isPending}>
                Save and continue
              </Button>
            </div>
          </form>
        </Panel>
      )}

      {!entities?.length ? (
        <EmptyState
          title="No people or companies yet"
          description="Add a person or company to file for, then open a tax year."
        />
      ) : (
        <div className="grid gap-4 md:grid-cols-2">
          {entities.map((entity) => (
            <Panel key={entity.id}>
              <div className="flex items-start justify-between gap-3">
                <div>
                  <p className="font-semibold text-white">{entity.name}</p>
                  <p className="text-xs capitalize text-slate-500">{entity.type}</p>
                  {entity.date_of_birth && (
                    <p className="mt-2 text-xs text-slate-400">Born {entity.date_of_birth}</p>
                  )}
                  {entity.marital_status && (
                    <p className="text-xs capitalize text-slate-400">
                      {entity.marital_status.replaceAll('_', ' ')}
                      {entity.marriage_type ? ` · ${entity.marriage_type.replaceAll('_', ' ')}` : ''}
                    </p>
                  )}
                  <Link
                    to={
                      entity.type === 'personal'
                        ? `/personal-details?person=${entity.id}`
                        : `/entities/${entity.id}`
                    }
                    className="mt-3 inline-flex text-sm font-medium text-accent hover:text-accent-hover"
                  >
                    {entity.type === 'personal' ? 'Set up personal details' : 'Entity details'}
                  </Link>
                </div>
                <form
                  onSubmit={(e) => {
                    e.preventDefault()
                    const yearId = String(new FormData(e.currentTarget).get('tax_year_id'))
                    if (yearId) openYear.mutate({ tax_entity_id: entity.id, tax_year_id: yearId })
                  }}
                  className="flex items-end gap-2"
                >
                  <select name="tax_year_id" className="rounded-lg border border-slate-700 bg-slate-850 px-2 py-1.5 text-xs text-white">
                    {(years ?? []).map((year) => (
                      <option key={year.id} value={year.id}>
                        {year.label}
                      </option>
                    ))}
                  </select>
                  <Button size="sm" type="submit">
                    Open year
                  </Button>
                </form>
              </div>
            </Panel>
          ))}
        </div>
      )}
      </QueryStatus>
    </Page>
  )
}
