import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { Page, PageError, PageHeader, PageLoader } from '@property-system/ui'
import { getTaxHealth, getTaxProfiles } from '../../api/endpoints'
import { EmptyState, Panel, ValueLabelBadge } from '../../components/ui'
import { formatCents, type TaxHealthFigure, type ValueLabel } from '../../types'

const DONATION_KEYS = [
  'taxable_donation',
  'donations_exemption_utilisation',
  'section_7c_deemed_donation',
]

const KEY_LABELS: Record<string, string> = {
  taxable_donation: 'Taxable donation',
  donations_exemption_utilisation: 'Exemption utilisation',
  section_7c_deemed_donation: 'Section 7C deemed donation',
}

const BAND_STYLES: Record<string, string> = {
  GREEN: 'text-green-400',
  AMBER: 'text-amber-400',
  ORANGE: 'text-orange-400',
  RED: 'text-red-400',
  CRITICAL: 'text-red-500',
}

export function exemptionTotalUsed(figures: TaxHealthFigure[]): {
  totalCents: number | null
  usedCents: number | null
  label: ValueLabel
} | null {
  const total = figures.find((figure) => figure.key === 'annual_donations_exemption')
  const available = figures.find((figure) => figure.key === 'donations_exemption_available')
  if (total == null && available == null) return null

  const totalCents = total?.cents ?? null
  const availableCents = available?.cents ?? null
  const usedCents =
    totalCents != null && availableCents != null ? Math.max(0, totalCents - availableCents) : null

  return {
    totalCents,
    usedCents,
    label: total?.label ?? available?.label ?? 'CALCULATED',
  }
}

export function DonationsThresholdPage() {
  const { data: profiles, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-profiles'],
    queryFn: getTaxProfiles,
  })

  const personalProfiles = (profiles ?? []).filter((p) => p.entity?.type === 'personal')

  const [selectedId, setSelectedId] = useState<string | null>(null)
  const activeId = selectedId ?? personalProfiles[0]?.id ?? null

  const { data: health, isLoading: healthLoading } = useQuery({
    queryKey: ['tax-health', activeId],
    queryFn: () => getTaxHealth(activeId!),
    enabled: activeId != null,
  })

  if (isLoading) {
    return (
      <Page title="Donations & Threshold" subtitle="Natural-person donations allowance">
        <PageLoader />
      </Page>
    )
  }

  if (error) {
    return (
      <Page title="Donations & Threshold" subtitle="Natural-person donations allowance">
        <PageError
          title="Could not load tax profiles"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }

  if (!personalProfiles.length) {
    return (
      <Page title="Donations & Threshold" subtitle="Natural-person donations allowance">
        <EmptyState
          title="No personal tax profiles yet"
          description="No personal tax profiles are visible to you. Add a person to open a year."
        />
      </Page>
    )
  }

  const figures = health?.figures.filter((f) => DONATION_KEYS.includes(f.key)) ?? []
  const exemption = health ? exemptionTotalUsed(health.figures) : null
  const hasDonationFigures = figures.length > 0 || exemption != null

  return (
    <div className="space-y-6">
      <PageHeader
        title="Donations & Threshold"
        subtitle="Annual donations exemption consumption and the warning band"
        actions={
          <select
            aria-label="Select personal profile"
            value={activeId ?? ''}
            onChange={(e) => setSelectedId(e.target.value)}
            className="rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white focus:border-blue-500 focus:outline-none"
          >
            {personalProfiles.map((profile) => (
              <option key={profile.id} value={profile.id}>
                {profile.entity?.name ?? profile.tax_entity_id} · {profile.tax_year?.label ?? 'current'}
              </option>
            ))}
          </select>
        }
      />

      {healthLoading ? (
        <PageLoader />
      ) : health ? (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {exemption ? (
            <Panel>
              <div className="flex items-center justify-between gap-2">
                <span className="text-xs text-slate-400">Donations exemption</span>
                <ValueLabelBadge label={exemption.label} />
              </div>
              <div className="mt-2 flex items-baseline gap-2">
                <span className="text-lg font-semibold text-white">{formatCents(exemption.totalCents)}</span>
                <span className="text-slate-500">/</span>
                <span className="text-lg font-semibold text-white">{formatCents(exemption.usedCents)}</span>
              </div>
              <p className="mt-2 text-xs text-slate-500">Total / used</p>
            </Panel>
          ) : null}
          {figures.map((figure) => (
            <Panel key={figure.key}>
              <div className="flex items-center justify-between gap-2">
                <span className="text-xs text-slate-400">{KEY_LABELS[figure.key] ?? figure.key}</span>
                <ValueLabelBadge label={figure.label} />
              </div>
              <div className="mt-2">
                {figure.cents != null ? (
                  <span className="text-lg font-semibold text-white">{formatCents(figure.cents)}</span>
                ) : figure.text ? (
                  <span className={`text-lg font-semibold ${BAND_STYLES[figure.text] ?? 'text-white'}`}>
                    {figure.text}
                  </span>
                ) : (
                  <span className="text-slate-500">—</span>
                )}
              </div>
              {figure.wording && <p className="mt-2 text-xs text-slate-500">{figure.wording}</p>}
            </Panel>
          ))}
        </div>
      ) : null}

      {health && !hasDonationFigures && (
        <EmptyState
          title="No donations figures yet"
          description="No donations figures are available for this profile."
        />
      )}
    </div>
  )
}
