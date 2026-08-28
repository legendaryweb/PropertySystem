import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { getOwnershipEntities } from '../../api/endpoints'

export function useActiveEntity() {
  const query = useQuery({
    queryKey: ['ownership-entities'],
    queryFn: getOwnershipEntities,
  })
  const [selectedId, setSelectedId] = useState('')
  const activeId = selectedId || query.data?.[0]?.id || ''
  const active = query.data?.find((entity) => entity.id === activeId) ?? null

  return { ...query, entities: query.data ?? [], activeId, active, setSelectedId }
}
