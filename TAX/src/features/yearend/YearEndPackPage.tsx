import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Button, Page, PageError, PageHeader } from '@property-system/ui'
import { getTaxProfiles, getYearEndPack } from '../../api/endpoints'
import { EmptyState, PageLoader, Panel, ValueLabelBadge } from '../../components/ui'
import { formatCents } from '../../types'

export function YearEndPackPage() {
  const { data: profiles, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-profiles'],
    queryFn: getTaxProfiles,
  })
  const [profileId, setProfileId] = useState('')
  const activeId = profileId || profiles?.[0]?.id || ''

  const { data: pack } = useQuery({
    queryKey: ['year-end-pack', activeId],
    queryFn: () => getYearEndPack(activeId),
    enabled: activeId !== '',
  })

  if (isLoading) {
    return (
      <Page title="Year-end pack" subtitle="SARS-shaped evidence for a human to file. TAX does not eFile.">
        <PageLoader />
      </Page>
    )
  }
  if (error) {
    return (
      <Page title="Year-end pack" subtitle="SARS-shaped evidence for a human to file. TAX does not eFile.">
        <PageError
          title="Could not load profiles"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }
  if (!profiles?.length) {
    return (
      <Page title="Year-end pack" subtitle="SARS-shaped evidence for a human to file. TAX does not eFile.">
        <EmptyState
          title="No tax year open"
          description="Open a tax year before assembling a pack."
          action={
            <Link to="/people">
              <Button>Add a person or company</Button>
            </Link>
          }
        />
      </Page>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Year-end pack"
        subtitle="SARS-shaped evidence for a human to file. TAX does not eFile."
        actions={
          <select
            aria-label="Profile"
            value={activeId}
            onChange={(e) => setProfileId(e.target.value)}
            className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
          >
            {profiles.map((profile) => (
              <option key={profile.id} value={profile.id}>
                {profile.entity?.name} · {profile.tax_year?.label}
              </option>
            ))}
          </select>
        }
      />

      {pack && (
        <>
          <Panel title="Who">
            <p className="text-white">{pack.who.name}</p>
            <p className="text-sm capitalize text-slate-400">{pack.who.type}</p>
            <p className="text-sm text-slate-400">TRN {pack.who.tax_reference_number ?? '—'}</p>
            {pack.who.date_of_birth && (
              <p className="text-sm text-slate-400">Born {pack.who.date_of_birth}</p>
            )}
            {pack.who.marital_status && (
              <p className="text-sm capitalize text-slate-400">
                {pack.who.marital_status.replaceAll('_', ' ')}
                {pack.who.marriage_type ? ` · ${pack.who.marriage_type.replaceAll('_', ' ')}` : ''}
              </p>
            )}
            <Link
              to={pack.who.id ? `/personal-details?person=${pack.who.id}` : '/personal-details'}
              className="mt-3 inline-flex text-sm font-medium text-accent hover:text-accent-hover"
            >
              Edit personal details
            </Link>
            <p className="mt-2 text-xs text-slate-500">{pack.filing_note}</p>
          </Panel>
          <Panel title="Year">
            <p className="text-white">{pack.year.label}</p>
            <p className="text-sm text-slate-400">
              {pack.year.start_date} → {pack.year.end_date}
            </p>
          </Panel>
          <Panel title="Outcome">
            <div className="mb-2">
              <ValueLabelBadge label={pack.estimate.value_label} />
            </div>
            <p className="text-2xl font-bold text-white">{formatCents(pack.estimate.tax_payable_cents)}</p>
            <p className="text-xs text-slate-500">Expected tax payable</p>
          </Panel>
          <Panel title="Confirmed lines">
            {!pack.lines.length ? (
              <p className="text-sm text-slate-500">None confirmed.</p>
            ) : (
              <ul className="divide-y divide-slate-800">
                {pack.lines.map((line) => (
                  <li key={line.id} className="flex justify-between py-2 text-sm">
                    <span className="text-slate-300">
                      {line.occurred_on} · {line.code}
                    </span>
                    <span className="text-white">{formatCents(line.amount_cents)}</span>
                  </li>
                ))}
              </ul>
            )}
          </Panel>
          <Panel title="Slips on file">
            {!pack.documents.length ? (
              <p className="text-sm text-slate-500">No originals stored yet.</p>
            ) : (
              <ul className="space-y-1 text-sm text-slate-300">
                {pack.documents.map((doc) => (
                  <li key={doc.id}>{doc.original_filename}</li>
                ))}
              </ul>
            )}
          </Panel>
        </>
      )}
    </div>
  )
}
