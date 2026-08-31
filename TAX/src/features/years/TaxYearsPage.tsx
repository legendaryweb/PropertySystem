import { useQuery } from '@tanstack/react-query'
import { Page } from '@property-system/ui'
import { getTaxYears } from '../../api/endpoints'
import { EmptyState, QueryStatus } from '../../components/ui'

export function TaxYearsPage() {
  const { data: years, isLoading, error, refetch } = useQuery({
    queryKey: ['tax-years'],
    queryFn: getTaxYears,
  })

  return (
    <Page title="Tax Years" subtitle="Shared SARS year-of-assessment catalogue">
      <QueryStatus
        isLoading={isLoading}
        error={error}
        errorTitle="Could not load tax years"
        onRetry={() => {
          void refetch()
        }}
      >
      {!years?.length ? (
        <EmptyState title="No tax years yet" description="No tax years are configured." />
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
      </QueryStatus>
    </Page>
  )
}
