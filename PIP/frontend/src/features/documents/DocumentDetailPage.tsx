import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router-dom'
import { getDocument } from '../../api/endpoints'
import { Badge } from '../../components/ui/Badge'

export function DocumentDetailPage() {
  const { id } = useParams<{ id: string }>()
  const documentId = Number(id)

  const { data: document, isLoading, error } = useQuery({
    queryKey: ['documents', documentId],
    queryFn: () => getDocument(documentId),
    enabled: !Number.isNaN(documentId),
  })

  if (isLoading) {
    return (
      <div className="flex h-64 items-center justify-center">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-slate-700 border-t-blue-500" />
      </div>
    )
  }

  if (error || !document) {
    return (
      <div className="rounded-xl border border-red-500/30 bg-red-950/30 p-6 text-red-300">
        Document not found.
      </div>
    )
  }

  return (
    <div className="space-y-6">
      <div>
        <Link to="/knowledge" className="text-sm text-slate-500 hover:text-slate-300">
          ← Back to knowledge
        </Link>
        <h1 className="mt-2 text-2xl font-bold text-white">{document.original_filename}</h1>
        <div className="mt-2 flex flex-wrap gap-2">
          {document.document_type && <Badge variant="fact">{document.document_type}</Badge>}
          <Badge>{document.mime_type}</Badge>
        </div>
      </div>

      <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
        <h2 className="mb-4 text-lg font-semibold text-white">Document Metadata</h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <DetailItem label="Checksum" value={document.checksum ?? '—'} />
          <DetailItem
            label="Ingested"
            value={
              document.ingested_at
                ? new Date(document.ingested_at).toLocaleString()
                : '—'
            }
          />
          <DetailItem
            label="Created"
            value={new Date(document.created_at).toLocaleString()}
          />
        </dl>
      </section>

      {document.ocr_text && (
        <section className="rounded-xl border border-slate-800 bg-slate-900 p-6">
          <h2 className="mb-4 text-lg font-semibold text-white">OCR Text</h2>
          <pre className="max-h-96 overflow-auto whitespace-pre-wrap rounded-lg bg-slate-850 p-4 text-sm leading-relaxed text-slate-300">
            {document.ocr_text}
          </pre>
        </section>
      )}

      <Link
        to={`/knowledge/document/${document.id}`}
        className="text-sm text-blue-400 hover:text-blue-300"
      >
        View in knowledge browser →
      </Link>
    </div>
  )
}

function DetailItem({ label, value }: { label: string; value: string }) {
  return (
    <div>
      <dt className="text-xs text-slate-500">{label}</dt>
      <dd className="mt-0.5 break-all text-sm font-medium text-slate-200">{value}</dd>
    </div>
  )
}
