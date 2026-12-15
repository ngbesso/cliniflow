import { useQuery } from '@tanstack/react-query'
import { fetchPendingLabResults } from '../api/labApi'

export const pendingLabResultsQueryKey = ['lab-results', 'pending'] as const

export function usePendingLabResults() {
  return useQuery({
    queryKey: pendingLabResultsQueryKey,
    queryFn: fetchPendingLabResults,
    // Données de santé : pas gardées en mémoire une fois la page quittée.
    gcTime: 0,
  })
}
