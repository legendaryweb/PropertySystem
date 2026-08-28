import { useQuery } from '@tanstack/react-query'
import { PageHeader } from '@property-system/ui'
import { getTaxYears } from '../../api/endpoints'
import { EmptyState, ErrorPanel, PageLoader } from '../../components/ui'

export function TaxYearsPage() {
  const { data: years, isLoading, error } = useQuery({
    queryKey: ['tax-years'],
    queryFn: getTaxYears,
  })

  if (isLoading) return <PageLoader />
  if (error) return <ErrorPanel message="Failed to load tax years." />

  return (
    <div className="space-y-6">
      <PageHeader title="Tax Years" subtitle="Shared SARS year-of-assessment catalogue" />

      {!years?.length ? (
        <EmptyState>No tax years are configured.</EmptyState>
      ) : (
        <div className="overflow-hidden rounded-xl border border-slate-800">
          <table className="w-full text-sm">
            <thead className="bg-slate-900">
              <tr className="text-left text-xs text-slate-500">
                <th className="px-4 py-3">Label</th>
                <th className="px-4 py-3">Start</th>
                <th className="px-4 py-3">End</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800">
              {years.map((year) => (
                <tr key={year.id} className="bg-slate-950">
                  <td className="px-4 py-3 font-medium text-white">{year.label}</td>
                  <td className="px-4 py-3 text-slate-400">{year.start_date}</td>
                  <td className="px-4 py-3 text-slate-400">{year.end_date}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </div>
  )
}
