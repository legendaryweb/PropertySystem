import { Panel, ValueLabelBadge } from '../../components/ui'
import { formatCents, type TaxHealthFigure, type TaxHealthSummary } from '../../types'

const FIGURE_LABELS: Record<string, string> = {
  section_7c_deemed_donation: 'Section 7C deemed donation',
  annual_donations_exemption: 'Annual donations exemption',
  donations_exemption_available: 'Donations exemption available',
  taxable_donation: 'Taxable donation',
  donations_exemption_utilisation: 'Donations exemption utilisation',
  shareholder_loan_balance: 'Shareholder loan balance',
}

function figureLabel(key: string): string {
  return FIGURE_LABELS[key] ?? key
}

function FigureValue({ figure }: { figure: TaxHealthFigure }) {
  if (figure.cents != null) {
    return <span className="text-lg font-semibold text-white">{formatCents(figure.cents)}</span>
  }

  if (figure.text != null) {
    return <span className="text-lg font-semibold text-white">{figure.text}</span>
  }

  return <span className="text-slate-500">—</span>
}

/**
 * Renders a profile tax-health summary with the K §18 value label on every
 * figure and each warning's hedged wording. A PROJECTED/WARNING/REQUIRES REVIEW
 * figure is never shown as a bare number.
 */
export function TaxHealthView({ summary }: { summary: TaxHealthSummary }) {
  return (
    <div className="space-y-6">
      <div className="flex items-center gap-2 text-sm text-slate-400">
        <span className="rounded-md border border-slate-800 bg-slate-900 px-2 py-1 text-xs capitalize">
          {summary.profile_type}
        </span>
        <span>Tax year {summary.tax_year}</span>
        <span className="text-slate-600">·</span>
        <span>As of {summary.as_of}</span>
      </div>

      {summary.warnings.length > 0 && (
        <div className="space-y-2">
          {summary.warnings.map((warning, i) => (
            <div
              key={i}
              className="flex items-start gap-3 rounded-lg border border-slate-800 bg-slate-900 p-3"
            >
              <ValueLabelBadge label={warning.label} />
              <p className="text-sm text-slate-300">{warning.message}</p>
            </div>
          ))}
        </div>
      )}

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        {summary.figures.map((figure) => (
          <Panel key={figure.key}>
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs text-slate-400">{figureLabel(figure.key)}</span>
              <ValueLabelBadge label={figure.label} />
            </div>
            <div className="mt-2">
              <FigureValue figure={figure} />
            </div>
            {figure.wording && <p className="mt-2 text-xs text-slate-500">{figure.wording}</p>}
          </Panel>
        ))}
      </div>

      {summary.figures.length === 0 && (
        <p className="text-sm text-slate-500">No tax-health figures are available for this profile.</p>
      )}
    </div>
  )
}
