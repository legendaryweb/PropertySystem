import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { PageHeader } from '@property-system/ui'
import { getTaxHealth, getTaxProfiles } from '../../api/endpoints'
import { ErrorPanel, PageLoader } from '../../components/ui'
import { TaxHealthView } from '../taxhealth/TaxHealthView'

export function DashboardPage() {
  const { data: profiles, isLoading, error } = useQuery({
    queryKey: ['tax-profiles'],
    queryFn: getTaxProfiles,
  })

  const [selectedId, setSelectedId] = useState<string | null>(null)

  const activeId = selectedId ?? profiles?.[0]?.id ?? null

  const { data: health, isLoading: healthLoading } = useQuery({
    queryKey: ['tax-health', activeId],
    queryFn: () => getTaxHealth(activeId!),
    enabled: activeId != null,
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load tax profiles." />

  if (!profiles?.length) {
    return (
      <div className="space-y-6">
        <PageHeader title="Tax Health" subtitle="Value-labelled tax-health summary per profile" />
        <div className="rounded-xl border border-slate-800 bg-slate-900 p-12 text-center">
          <p className="text-slate-400">No tax profiles are available yet.</p>
        </div>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Tax Health"
        subtitle="Every figure carries its provenance; warnings are hedged, never bare"
        actions={
          <select
            aria-label="Select profile"
            value={activeId ?? ''}
            onChange={(e) => setSelectedId(e.target.value)}
            className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white focus:border-blue-500 focus:outline-none"
          >
            {profiles.map((profile) => (
              <option key={profile.id} value={profile.id}>
                {profile.entity?.name ?? profile.tax_entity_id} · {profile.tax_year?.label ?? 'current'}
              </option>
            ))}
          </select>
        }
      />

      {healthLoading ? <PageLoader /> : health ? <TaxHealthView summary={health} /> : null}
    </div>
  )
}
