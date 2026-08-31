import { useMemo, useRef, useState, type DragEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { Button, Page, PageError, PageHeader } from '@property-system/ui'
import {
  confirmTaxDocument,
  getTaxDocuments,
  getTaxProfiles,
  updateTaxDocument,
  uploadTaxDocument,
} from '../../api/endpoints'
import { EmptyState, ErrorPanel, PageLoader, Panel } from '../../components/ui'
import { formatCents } from '../../types'
import type { TaxDocument, TaxSlipItem } from '../../types'
import { SlipReviewForm } from './SlipReviewForm'

const ACCEPT = 'application/pdf,image/jpeg,image/png,image/webp,image/heic,image/heif,.pdf,.jpg,.jpeg,.png,.webp,.heic,.heif'

export function SlipsPage() {
  const queryClient = useQueryClient()
  const [params] = useSearchParams()
  const { data: profiles } = useQuery({ queryKey: ['tax-profiles'], queryFn: getTaxProfiles })
  const [profileId, setProfileId] = useState(params.get('profile') ?? '')
  const activeId = profileId || profiles?.[0]?.id || ''
  const fileRef = useRef<HTMLInputElement>(null)
  const cameraRef = useRef<HTMLInputElement>(null)
  const [dragging, setDragging] = useState(false)
  const [uploadError, setUploadError] = useState<string | null>(null)

  const { data: documents, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-documents', activeId],
    queryFn: () => getTaxDocuments(activeId),
    enabled: activeId !== '',
  })

  const invalidate = () => {
    queryClient.invalidateQueries({ queryKey: ['tax-documents'] })
    queryClient.invalidateQueries({ queryKey: ['tax-line-items'] })
    queryClient.invalidateQueries({ queryKey: ['estimate'] })
  }

  const upload = useMutation({
    mutationFn: async (files: File[]) => {
      setUploadError(null)
      for (const file of files) {
        await uploadTaxDocument(activeId, file)
      }
    },
    onSuccess: invalidate,
    onError: () => setUploadError('One or more slips could not be uploaded.'),
  })

  const save = useMutation({
    mutationFn: async (payload: {
      id: string
      confirm: boolean
      kind: TaxDocument['kind']
      supplier: string
      occurred_on: string
      property_label: string
      items: TaxSlipItem[]
    }) => {
      await updateTaxDocument(payload.id, {
        kind: payload.kind,
        supplier: payload.supplier,
        occurred_on: payload.occurred_on,
        property_label: payload.property_label,
        items: payload.items.map((item) => ({
          description: item.description,
          quantity: item.quantity,
          line_total_cents: item.line_total_cents,
          catalogue_key: item.catalogue_key,
          treatment: item.treatment,
          taxable: item.taxable,
          tax_line_code: item.tax_line_code,
        })),
      })
      if (payload.confirm) {
        await confirmTaxDocument(payload.id)
      }
    },
    onSuccess: invalidate,
  })

  const queue = useMemo(
    () => (documents ?? []).filter((doc) => doc.review_status === 'needs_review'),
    [documents],
  )
  const confirmed = useMemo(
    () => (documents ?? []).filter((doc) => doc.review_status === 'confirmed'),
    [documents],
  )
  const current = queue[0]

  function takeFiles(list: FileList | File[] | null) {
    if (!list || !activeId) return
    const files = [...list].filter((file) => file.size > 0)
    if (files.length === 0) return
    upload.mutate(files)
  }

  function onDrop(e: DragEvent<HTMLDivElement>) {
    e.preventDefault()
    setDragging(false)
    takeFiles(e.dataTransfer.files)
  }

  const subtitle = useMemo(
    () => 'Drop photos or PDFs, take a picture on your phone, then confirm each slip in turn. Tesseract reads the photo on this machine — you still confirm the lines.',
    [],
  )

  if (error) {
    return (
      <Page title="Slips" subtitle={subtitle}>
        <PageError
          title="Could not load slips"
          message="Check your connection and try again."
          onRetry={() => {
            void refetch()
          }}
        />
      </Page>
    )
  }

  return (
    <div className="space-y-6">
      <PageHeader title="Slips" subtitle={subtitle} />

      <Panel title="Add slips">
        <label className="mb-3 block text-xs text-slate-400">
          Profile
          <select
            value={activeId}
            onChange={(e) => setProfileId(e.target.value)}
            className="mt-1 block rounded-lg border border-slate-700 bg-slate-850 px-3 py-2 text-sm text-white"
          >
            {(profiles ?? []).map((profile) => (
              <option key={profile.id} value={profile.id}>
                {profile.entity?.name} · {profile.tax_year?.label}
              </option>
            ))}
          </select>
        </label>
        <div
          onDragOver={(e) => {
            e.preventDefault()
            setDragging(true)
          }}
          onDragLeave={() => setDragging(false)}
          onDrop={onDrop}
          className={`rounded-xl border-2 border-dashed px-4 py-8 text-center ${
            dragging ? 'border-accent bg-slate-850' : 'border-slate-700 bg-slate-925'
          }`}
        >
          <p className="text-sm text-slate-200">Drag one or many slips here</p>
          <p className="mt-1 text-xs text-slate-500">Photograph or PDF. Tesseract reads it locally. The original is kept. You confirm what was read.</p>
          <div className="mt-4 flex flex-wrap justify-center gap-2">
            <Button type="button" onClick={() => fileRef.current?.click()} disabled={upload.isPending || !activeId}>
              {upload.isPending ? 'Uploading…' : 'Choose files'}
            </Button>
            <Button
              type="button"
              variant="secondary"
              onClick={() => cameraRef.current?.click()}
              disabled={upload.isPending || !activeId}
            >
              Take a photo
            </Button>
          </div>
          <input
            ref={fileRef}
            className="hidden"
            type="file"
            accept={ACCEPT}
            multiple
            aria-label="Choose slip files"
            onChange={(e) => {
              takeFiles(e.target.files)
              e.target.value = ''
            }}
          />
          <input
            ref={cameraRef}
            className="hidden"
            type="file"
            accept="image/*"
            capture="environment"
            aria-label="Take a photo of a slip"
            onChange={(e) => {
              takeFiles(e.target.files)
              e.target.value = ''
            }}
          />
        </div>
        {uploadError && <p className="mt-2 text-sm text-red-400">{uploadError}</p>}
      </Panel>

      {isLoading ? (
        <PageLoader />
      ) : current ? (
        <Panel title="Review this slip">
          <SlipReviewForm
            key={current.id}
            document={current}
            remaining={queue.length}
            busy={save.isPending}
            onSave={async (payload) => {
              await save.mutateAsync({ id: current.id, ...payload })
            }}
          />
        </Panel>
      ) : (
        <EmptyState>
          {confirmed.length > 0 ? 'All slips on this profile are confirmed.' : 'No slips on this profile yet.'}
        </EmptyState>
      )}

      {confirmed.length > 0 && (
        <Panel title="Confirmed">
          <ul className="space-y-2 text-sm">
            {confirmed.map((doc) => (
              <li key={doc.id} className="flex flex-wrap justify-between gap-2 text-slate-300">
                <span>
                  {doc.original_filename}
                  {doc.supplier ? ` · ${doc.supplier}` : ''}
                  {doc.occurred_on ? ` · ${doc.occurred_on}` : ''}
                </span>
                <span className="text-slate-500">{formatCents(doc.calculated_total_cents ?? 0)}</span>
              </li>
            ))}
          </ul>
        </Panel>
      )}
    </div>
  )
}
