import { useState, type FormEvent } from 'react'
import { useMutation } from '@tanstack/react-query'
import { parseZaMoneyToCents } from '@property-system/ui'
import { ingest } from '../../api/endpoints'
import type { IngestType } from '../../types'

const INGEST_TYPES: { type: IngestType; label: string; description: string }[] = [
  {
    type: 'manual_note',
    label: 'Manual Note',
    description: 'Record field observations or research notes',
  },
  {
    type: 'property_listing',
    label: 'Property Listing',
    description: 'Add a new property listing to the system',
  },
  {
    type: 'pdf',
    label: 'PDF Upload',
    description: 'Upload a PDF document for OCR and extraction',
  },
  {
    type: 'document',
    label: 'Document',
    description: 'Upload any supported document type',
  },
]

export function IngestPage() {
  const [activeType, setActiveType] = useState<IngestType>('manual_note')
  const [content, setContent] = useState('')
  const [address, setAddress] = useState('')
  const [description, setDescription] = useState('')
  const [listingPrice, setListingPrice] = useState('')
  const [source, setSource] = useState('')
  const [url, setUrl] = useState('')
  const [file, setFile] = useState<File | null>(null)
  const [entityType, setEntityType] = useState('')
  const [entityId, setEntityId] = useState('')
  const [success, setSuccess] = useState<string | null>(null)

  const mutation = useMutation({
    mutationFn: ingest,
    onSuccess: (result) => {
      setSuccess('Data ingested successfully.')
      setContent('')
      setAddress('')
      setDescription('')
      setListingPrice('')
      setSource('')
      setUrl('')
      setFile(null)
      console.info('Ingest result:', result)
    },
  })

  function handleSubmit(e: FormEvent) {
    e.preventDefault()
    setSuccess(null)
    mutation.mutate({
      type: activeType,
      content: content || undefined,
      address: address || undefined,
      description: description || undefined,
      listing_price: listingPrice ? (parseZaMoneyToCents(listingPrice) ?? 0) / 100 : undefined,
      source: source || undefined,
      url: url || undefined,
      file: file ?? undefined,
      entity_type: entityType || undefined,
      entity_id: entityId ? Number(entityId) : undefined,
    })
  }

  const isFileType = activeType === 'pdf' || activeType === 'document'
  const isListing = activeType === 'property_listing'

  return (
    <div className="space-y-6">
      <header>
        <h1 className="text-2xl font-bold text-white">Data Ingestion</h1>
        <p className="mt-1 text-sm text-slate-400">
          Upload documents, add listings, or record manual intelligence
        </p>
      </header>

      <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        {INGEST_TYPES.map((item) => (
          <button
            key={item.type}
            type="button"
            onClick={() => setActiveType(item.type)}
            className={`rounded-xl border p-4 text-left transition-colors ${
              activeType === item.type
                ? 'border-blue-500/50 bg-blue-950/30'
                : 'border-slate-800 bg-slate-900 hover:border-slate-700'
            }`}
          >
            <p className="font-medium text-white">{item.label}</p>
            <p className="mt-1 text-xs text-slate-500">{item.description}</p>
          </button>
        ))}
      </div>

      <form
        onSubmit={handleSubmit}
        className="rounded-xl border border-slate-800 bg-slate-900 p-6"
      >
        {mutation.error && (
          <div className="mb-4 rounded-lg border border-red-500/30 bg-red-950/50 px-4 py-3 text-sm text-red-300">
            Ingestion failed. Please check your input and try again.
          </div>
        )}

        {success && (
          <div className="mb-4 rounded-lg border border-green-500/30 bg-green-950/50 px-4 py-3 text-sm text-green-300">
            {success}
          </div>
        )}

        <div className="grid gap-4 sm:grid-cols-2">
          {(activeType === 'manual_note' || isFileType) && (
            <div className="sm:col-span-2">
              <label className="mb-1.5 block text-sm font-medium text-slate-300">
                Content / Notes
              </label>
              <textarea
                value={content}
                onChange={(e) => setContent(e.target.value)}
                rows={4}
                className="w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-blue-500 focus:outline-none"
                placeholder="Enter your observations or notes…"
              />
            </div>
          )}

          {isListing && (
            <>
              <FormField label="Address" value={address} onChange={setAddress} required />
              <FormField
                label="Listing Price (ZAR)"
                value={listingPrice}
                onChange={setListingPrice}
                inputMode="decimal"
              />
              <div className="sm:col-span-2">
                <label className="mb-1.5 block text-sm font-medium text-slate-300">
                  Description
                </label>
                <textarea
                  value={description}
                  onChange={(e) => setDescription(e.target.value)}
                  rows={3}
                  className="w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-blue-500 focus:outline-none"
                />
              </div>
            </>
          )}

          {isFileType && (
            <div className="sm:col-span-2">
              <label className="mb-1.5 block text-sm font-medium text-slate-300">
                File Upload
              </label>
              <input
                type="file"
                accept={activeType === 'pdf' ? '.pdf' : undefined}
                onChange={(e) => setFile(e.target.files?.[0] ?? null)}
                className="w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-slate-300 file:mr-4 file:rounded file:border-0 file:bg-slate-700 file:px-3 file:py-1 file:text-sm file:text-white"
              />
            </div>
          )}

          <FormField label="Source" value={source} onChange={setSource} />
          <FormField label="URL" value={url} onChange={setUrl} type="url" />

          <FormField
            label="Link to Entity Type"
            value={entityType}
            onChange={setEntityType}
            placeholder="e.g. property"
          />
          <FormField
            label="Entity ID"
            value={entityId}
            onChange={setEntityId}
            type="number"
          />
        </div>

        <button
          type="submit"
          disabled={mutation.isPending}
          className="mt-6 rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-blue-500 disabled:opacity-50"
        >
          {mutation.isPending ? 'Ingesting…' : 'Submit'}
        </button>
      </form>
    </div>
  )
}

function FormField({
  label,
  value,
  onChange,
  type = 'text',
  required = false,
  placeholder,
  inputMode,
}: {
  label: string
  value: string
  onChange: (v: string) => void
  type?: string
  required?: boolean
  placeholder?: string
  inputMode?: 'decimal' | 'numeric' | 'text'
}) {
  return (
    <div>
      <label className="mb-1.5 block text-sm font-medium text-slate-300">{label}</label>
      <input
        type={type}
        inputMode={inputMode}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        required={required}
        placeholder={placeholder}
        className="w-full rounded-lg border border-slate-700 bg-slate-850 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-blue-500 focus:outline-none"
      />
    </div>
  )
}
