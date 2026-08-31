import { useMutation } from '@tanstack/react-query'
import { useState, type ChangeEvent, type FormEvent } from 'react'
import { Button, Input, PageHeader, parseZaMoneyToCents, parseZaPercentToBps } from '@property-system/ui'
import { runScenario, type ScenarioPayload } from '../../api/endpoints'
import { ErrorPanel, Panel, ValueLabelBadge } from '../../components/ui'
import { formatBps, formatCents, type ScenarioResult } from '../../types'

type CentsKey = keyof Omit<ScenarioResult, 'scenario' | 'rate_bps' | 'label'>

interface FigureColumn {
  key: CentsKey
  label: string
}

const FIGURES: FigureColumn[] = [
  { key: 'annual_contractual_interest_cents', label: 'Annual contractual interest' },
  { key: 'company_interest_expense_cents', label: 'Company interest expense' },
  { key: 'potential_company_tax_effect_cents', label: 'Potential company tax effect' },
  { key: 'personal_interest_income_cents', label: 'Personal interest income' },
  { key: 'personal_interest_exemption_used_cents', label: 'Personal interest exemption used' },
  { key: 'additional_taxable_personal_income_cents', label: 'Additional taxable personal income' },
  { key: 'estimated_personal_income_tax_effect_cents', label: 'Estimated personal income tax effect' },
  { key: 'section_7c_deemed_donation_cents', label: 'Section 7C deemed donation' },
  { key: 'donations_exemption_used_cents', label: 'Donations exemption used' },
  { key: 'potential_donations_tax_cents', label: 'Potential donations tax' },
  { key: 'net_company_cash_impact_cents', label: 'Net company cash impact' },
  { key: 'net_personal_cash_impact_cents', label: 'Net personal cash impact' },
  { key: 'net_estimated_tax_impact_cents', label: 'Net estimated tax impact' },
]

export function ScenarioCalculatorPage() {
  const [form, setForm] = useState({
    principal: '180000.00',
    contractual_rate_bps: '4.00',
    user_defined_rate_bps: '9.00',
    from: '2026-03-01',
    to: '2027-02-28',
    as_of: '2026-03-01',
    tax_year: '2026/27',
    age_band: 'under_65',
    employment_income: '0',
    other_taxable_income: '0',
    donations_already_using_exemption: '0',
    connected_person: 'true',
    borrower_type: 'company',
  })

  const calculation = useMutation({
    mutationFn: (payload: ScenarioPayload) => runScenario(payload),
  })

  function update(field: keyof typeof form) {
    return (e: ChangeEvent<HTMLInputElement | HTMLSelectElement>) =>
      setForm((prev) => ({ ...prev, [field]: e.target.value }))
  }

  function handleSubmit(e: FormEvent) {
    e.preventDefault()
    calculation.mutate({
      principal: ((parseZaMoneyToCents(form.principal) ?? 0) / 100).toFixed(2),
      contractual_rate_bps: parseZaPercentToBps(form.contractual_rate_bps) ?? 0,
      user_defined_rate_bps: parseZaPercentToBps(form.user_defined_rate_bps) ?? 0,
      from: form.from,
      to: form.to,
      as_of: form.as_of,
      tax_year: form.tax_year,
      age_band: form.age_band as ScenarioPayload['age_band'],
      employment_income: ((parseZaMoneyToCents(form.employment_income) ?? 0) / 100).toFixed(2),
      other_taxable_income: ((parseZaMoneyToCents(form.other_taxable_income) ?? 0) / 100).toFixed(2),
      donations_already_using_exemption: ((parseZaMoneyToCents(form.donations_already_using_exemption) ?? 0) / 100).toFixed(2),
      connected_person:
        form.connected_person === '' ? null : form.connected_person === 'true',
      borrower_type: form.borrower_type as ScenarioPayload['borrower_type'],
    })
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Scenario Calculator"
        subtitle="Compare loan rates A (0%), B (contractual), C (official), D (user-defined)"
      />

      <Panel title="Inputs">
        <form onSubmit={handleSubmit} className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <Input label="Principal (ZAR)" value={form.principal} onChange={update('principal')} inputMode="decimal" required />
          <Input
            label="Contractual rate (%)"
            inputMode="decimal"
            min="0"
            value={form.contractual_rate_bps}
            onChange={update('contractual_rate_bps')}
            required
          />
          <Input
            label="User-defined rate (%)"
            inputMode="decimal"
            min="0"
            value={form.user_defined_rate_bps}
            onChange={update('user_defined_rate_bps')}
            required
          />
          <Input label="From" type="date" value={form.from} onChange={update('from')} required />
          <Input label="To" type="date" value={form.to} onChange={update('to')} required />
          <Input label="As of" type="date" value={form.as_of} onChange={update('as_of')} required />
          <Input label="Tax year" value={form.tax_year} onChange={update('tax_year')} required />
          <label className="space-y-1.5">
            <span className="block text-sm font-medium text-slate-300">Age band</span>
            <select
              value={form.age_band}
              onChange={update('age_band')}
              className="w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2.5 text-sm text-white focus:border-blue-500 focus:outline-none"
            >
              <option value="under_65">Under 65</option>
              <option value="65_and_over">65 and over</option>
            </select>
          </label>
          <label className="space-y-1.5">
            <span className="block text-sm font-medium text-slate-300">Borrower type</span>
            <select
              value={form.borrower_type}
              onChange={update('borrower_type')}
              className="w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2.5 text-sm text-white focus:border-blue-500 focus:outline-none"
            >
              <option value="company">Company</option>
              <option value="trust">Trust</option>
            </select>
          </label>
          <Input label="Employment income (ZAR)" value={form.employment_income} onChange={update('employment_income')} inputMode="decimal" />
          <Input label="Other taxable income (ZAR)" value={form.other_taxable_income} onChange={update('other_taxable_income')} inputMode="decimal" />
          <Input
            label="Donations already using exemption (ZAR)"
            inputMode="decimal"
            value={form.donations_already_using_exemption}
            onChange={update('donations_already_using_exemption')}
          />
          <label className="space-y-1.5">
            <span className="block text-sm font-medium text-slate-300">Connected person</span>
            <select
              value={form.connected_person}
              onChange={update('connected_person')}
              className="w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2.5 text-sm text-white focus:border-blue-500 focus:outline-none"
            >
              <option value="">Unknown (requires review)</option>
              <option value="true">Yes</option>
              <option value="false">No</option>
            </select>
          </label>

          <div className="sm:col-span-2 lg:col-span-3">
            <Button type="submit" disabled={calculation.isPending}>
              {calculation.isPending ? 'Calculating…' : 'Compare scenarios'}
            </Button>
          </div>
        </form>
      </Panel>

      {calculation.isError && (
        <ErrorPanel message="The scenario could not be calculated. Check the inputs and tax year." />
      )}

      {calculation.data && (
        <Panel title="Results">
          <p className="mb-4 text-xs text-slate-500">{calculation.data.assumptions}</p>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="text-left text-xs text-slate-500">
                  <th className="py-2 pr-4">Figure</th>
                  {calculation.data.scenarios.map((s) => (
                    <th key={s.scenario} className="py-2 pr-4">
                      <div className="flex flex-col gap-1">
                        <span className="text-white">{s.scenario} · {formatBps(s.rate_bps)}</span>
                        <ValueLabelBadge label={s.label} />
                      </div>
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {FIGURES.map((column) => (
                  <tr key={column.key}>
                    <td className="py-2 pr-4 text-slate-400">{column.label}</td>
                    {calculation.data!.scenarios.map((s) => (
                      <td key={s.scenario} className="py-2 pr-4 text-white">
                        {formatCents(s[column.key])}
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Panel>
      )}
    </div>
  )
}
