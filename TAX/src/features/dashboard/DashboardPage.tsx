import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { EmptyState, Page } from '@property-system/ui'
import { getTaxHealth, getTaxProfiles } from '../../api/endpoints'
import { PageLoader, QueryStatus } from '../../components/ui'
import { TaxHealthView } from '../taxhealth/TaxHealthView'

export function DashboardPage() {
  const { data: profiles, isLoading, error, refetch } = useQuery({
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

  return (
    <Page
      title="Tax Health"
      subtitle={
        profiles?.length
          ? 'Every figure carries its provenance; warnings are hedged, never bare'
          : 'Value-labelled tax-health summary per profile'
      }
      actions={
        profiles?.length ? (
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
        ) : undefined
      }
    >
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load tax profiles"
        onRetry={() => {
          void refetch()
        }}
      >
        {!profiles?.length ? (
          <EmptyState
            title="No tax profiles yet"
            description="No tax profiles are available yet. Open a year for a person or company first."
          />
        ) : healthLoading ? (
          <PageLoader />
        ) : health ? (
          <TaxHealthView summary={health} />
        ) : null}
      </QueryStatus>
    </Page>
  )
}
