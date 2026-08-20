import { useQuery } from '@tanstack/react-query'
import { useParams } from 'react-router-dom'
import { PageHeader } from '@property-system/ui'
import { getProfileGrants, getTaxHealth, getTaxProfile } from '../../api/endpoints'
import { ErrorPanel, PageLoader, Panel, ValueLabelBadge } from '../../components/ui'
import { formatCents, type TaxHealthFigure } from '../../types'

function FigureRow({ figure }: { figure: TaxHealthFigure }) {
  return (
    <div className="flex items-center justify-between gap-3 border-b border-slate-800 py-2 last:border-0">
      <span className="text-sm text-slate-400">{figure.key}</span>
      <div className="flex items-center gap-2">
        <ValueLabelBadge label={figure.label} />
        {figure.cents != null && <span className="text-sm font-medium text-white">{formatCents(figure.cents)}</span>}
        {figure.text != null && <span className="text-sm font-medium text-white">{figure.text}</span>}
      </div>
    </div>
  )
}

export function ProfileDetailPage() {
  const { id } = useParams<{ id: string }>()

  const { data: profile, isLoading, error } = useQuery({
    queryKey: ['tax-profile', id],
    queryFn: () => getTaxProfile(id!),
    enabled: id != null,
  })

  const { data: grants } = useQuery({
    queryKey: ['profile-grants', id],
    queryFn: () => getProfileGrants(id!),
    enabled: id != null,
  })

  const { data: health } = useQuery({
    queryKey: ['tax-health', id],
    queryFn: () => getTaxHealth(id!),
    enabled: id != null,
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load tax profile." />
  if (!profile) return null

  return (
    <div className="space-y-6">
      <PageHeader
        title={profile.entity?.name ?? profile.tax_entity_id}
        subtitle={`${profile.tax_year?.label ?? 'current'} · ${profile.start_date} → ${profile.end_date}`}
      />

      <div className="grid gap-4 md:grid-cols-2">
        <Panel title="Grants">
          {!grants?.length ? (
            <p className="text-sm text-slate-500">No grants.</p>
          ) : (
            <ul className="divide-y divide-slate-800">
              {grants.map((grant) => (
                <li key={grant.id} className="flex items-center justify-between py-2">
                  <span className="text-sm text-white">{grant.user?.email ?? grant.user_id}</span>
                  <span className="text-xs text-slate-400">{grant.grant_level}</span>
                </li>
              ))}
            </ul>
          )}
        </Panel>

        <Panel title="Tax health">
          {!health ? (
            <p className="text-sm text-slate-500">No tax-health summary available.</p>
          ) : (
            <div>
              {health.figures.map((figure) => (
                <FigureRow key={figure.key} figure={figure} />
              ))}
              {health.figures.length === 0 && <p className="text-sm text-slate-500">No figures.</p>}
            </div>
          )}
        </Panel>
      </div>
    </div>
  )
}
