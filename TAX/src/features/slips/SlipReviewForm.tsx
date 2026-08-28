import { useState, type FormEvent } from 'react'
import { Button, Input } from '@property-system/ui'
import type { TaxDocument, TaxSlipItem } from '../../types'
import { formatCents } from '../../types'
import {
  codeFromTreatment,
  centsFromRands,
  emptySlipItem,
  GAP_COPY,
  KIND_OPTIONS,
  randsFromCents,
  SELECT_CLASS,
  slipTotalCents,
  taxableFromTreatment,
  TREATMENT_OPTIONS,
} from './review'

export function SlipReviewForm({
  document,
  remaining,
  onSave,
  busy,
}: {
  document: TaxDocument
  remaining: number
  onSave: (payload: {
    kind: TaxDocument['kind']
    supplier: string
    occurred_on: string
    property_label: string
    confirm: boolean
    items: TaxSlipItem[]
  }) => Promise<void>
  busy: boolean
}) {
  const [kind, setKind] = useState(document.kind)
  const [supplier, setSupplier] = useState(document.supplier ?? '')
  const [occurredOn, setOccurredOn] = useState(document.occurred_on ?? '')
  const [propertyLabel, setPropertyLabel] = useState(document.property_label ?? '')
  const [items, setItems] = useState<TaxSlipItem[]>(() => {
    const current = document.items ?? []
    return current.length > 0 ? current : [emptySlipItem()]
  })

  const total = slipTotalCents(items)

  function updateItem(index: number, patch: Partial<TaxSlipItem>) {
    setItems((current) => current.map((item, i) => (i === index ? { ...item, ...patch } : item)))
  }

  async function submit(confirm: boolean, e: FormEvent) {
    e.preventDefault()
    await onSave({
      kind,
      supplier,
      occurred_on: occurredOn,
      property_label: propertyLabel,
      confirm,
      items: items.filter((item) => item.description.trim() !== ''),
    })
  }

  return (
    <form className="space-y-4" onSubmit={(e) => void submit(true, e)}>
      <p className="text-xs text-slate-400">
        Slip {`1 of ${remaining}`} · {document.original_filename}
      </p>
      {document.gaps.length > 0 && (
        <ul className="space-y-1 rounded-lg border border-amber-500/30 bg-amber-950/30 px-3 py-2 text-sm text-amber-200">
          {document.gaps.map((gap) => (
            <li key={gap}>{GAP_COPY[gap]}</li>
          ))}
        </ul>
      )}
      {document.ocr_text ? (
        <details className="rounded-lg border border-slate-800 px-3 py-2 text-sm text-slate-300">
          <summary className="cursor-pointer">What was read from the photo</summary>
          <pre className="mt-2 whitespace-pre-wrap text-xs text-slate-400">{document.ocr_text}</pre>
        </details>
      ) : null}
      <div className="grid gap-3 sm:grid-cols-2">
        <label className="text-sm font-medium text-slate-300">
          Type of slip
          <select value={kind} onChange={(e) => setKind(e.target.value as TaxDocument['kind'])} className={SELECT_CLASS}>
            {KIND_OPTIONS.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
        </label>
        <Input label="Date on the slip" type="date" value={occurredOn} onChange={(e) => setOccurredOn(e.target.value)} />
        <Input label="Shop / supplier" value={supplier} onChange={(e) => setSupplier(e.target.value)} />
        {kind === 'property' && (
          <Input
            label="Property (if this is for a rental)"
            value={propertyLabel}
            onChange={(e) => setPropertyLabel(e.target.value)}
          />
        )}
      </div>
      <div className="space-y-2">
        <div className="flex items-center justify-between">
          <h3 className="text-sm font-semibold text-white">Items on the slip</h3>
          <Button
            type="button"
            size="sm"
            variant="secondary"
            onClick={() => setItems((current) => [...current, emptySlipItem()])}
          >
            Add item
          </Button>
        </div>
        {items.map((item, index) => (
          <div key={item.id ?? `new-${index}`} className="grid gap-2 rounded-lg border border-slate-800 p-3 sm:grid-cols-12">
            <div className="sm:col-span-4">
              <Input
                label="Description"
                value={item.description}
                onChange={(e) => updateItem(index, { description: e.target.value })}
              />
            </div>
            <div className="sm:col-span-2">
              <Input
                label="Amount (R)"
                inputMode="decimal"
                value={randsFromCents(item.line_total_cents)}
                onChange={(e) => updateItem(index, { line_total_cents: centsFromRands(e.target.value) })}
              />
            </div>
            <label className="text-sm font-medium text-slate-300 sm:col-span-4">
              Claimable?
              <select
                value={item.treatment}
                className={SELECT_CLASS}
                onChange={(e) => {
                  const treatment = e.target.value as TaxSlipItem['treatment']
                  updateItem(index, {
                    treatment,
                    taxable: taxableFromTreatment(treatment),
                    tax_line_code: codeFromTreatment(treatment),
                  })
                }}
              >
                {TREATMENT_OPTIONS.map((option) => (
                  <option key={option.value} value={option.value}>
                    {option.label}
                  </option>
                ))}
              </select>
            </label>
            <div className="flex items-end sm:col-span-2">
              <Button
                type="button"
                size="sm"
                variant="ghost"
                onClick={() => setItems((current) => current.filter((_, i) => i !== index))}
              >
                Remove
              </Button>
            </div>
          </div>
        ))}
        <p className="text-sm text-slate-300">
          Calculated total {formatCents(total)}
          {document.printed_total_cents != null && document.printed_total_cents !== total
            ? ` · printed ${formatCents(document.printed_total_cents)}`
            : ''}
        </p>
      </div>
      <div className="flex flex-wrap gap-2">
        <Button type="submit" disabled={busy}>
          {busy ? 'Saving…' : remaining > 1 ? 'Confirm and next slip' : 'Confirm this slip'}
        </Button>
        <Button type="button" variant="secondary" disabled={busy} onClick={(e) => void submit(false, e)}>
          Save without confirming
        </Button>
      </div>
    </form>
  )
}
