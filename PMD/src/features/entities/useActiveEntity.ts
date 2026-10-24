import { useQuery } from '@tanstack/react-query'
import { getOwnershipEntities } from '../../api/endpoints'
import { useActiveEntityContext } from './ActiveEntityContext'

export function useActiveEntity() {
  const { selectedId, setSelectedId } = useActiveEntityContext()
  const query = useQuery({
    queryKey: ['ownership-entities'],
    queryFn: getOwnershipEntities,
  })
  const activeId = selectedId || query.data?.[0]?.id || ''
  const active = query.data?.find((entity) => entity.id === activeId) ?? null

  return { ...query, entities: query.data ?? [], activeId, active, setSelectedId }
}
