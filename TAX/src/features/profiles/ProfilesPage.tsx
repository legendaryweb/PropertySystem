import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { PageHeader } from '@property-system/ui'
import { getTaxProfiles } from '../../api/endpoints'
import { EmptyState, ErrorPanel, PageLoader } from '../../components/ui'

export function ProfilesPage() {
  const { data: profiles, isLoading, error } = useQuery({
    queryKey: ['tax-profiles'],
    queryFn: getTaxProfiles,
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load tax profiles." />

  return (
    <div className="space-y-6">
      <PageHeader title="Profiles" subtitle="Per-entity, per-tax-year tax profiles" />

      {!profiles?.length ? (
        <EmptyState>No tax profiles are visible to you.</EmptyState>
      ) : (
        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          {profiles.map((profile) => (
            <Link
              key={profile.id}
              to={`/profiles/${profile.id}`}
              className="group rounded-xl border border-slate-800 bg-slate-900 p-5 transition-colors hover:border-slate-700"
            >
              <h2 className="font-semibold text-white group-hover:text-blue-300">
                {profile.entity?.name ?? profile.tax_entity_id}
              </h2>
              <p className="mt-1 text-sm text-slate-500">
                {profile.tax_year?.label ?? 'current'} · {profile.start_date} → {profile.end_date}
              </p>
              <div className="mt-3">
                <span
                  className={`rounded-md border px-2 py-0.5 text-xs ${
                    profile.is_open
                      ? 'border-green-500/30 bg-green-950/40 text-green-300'
                      : 'border-slate-700 text-slate-500'
                  }`}
                >
                  {profile.is_open ? 'Open' : 'Closed'}
                </span>
              </div>
            </Link>
          ))}
        </div>
      )}
    </div>
  )
}
