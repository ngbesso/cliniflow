import { useQuery } from '@tanstack/react-query'
import { fetchTriageHistory } from '../api/triageHistoryApi'

export function useTriageHistory(patientId: string, before: string | null, page: number) {
  return useQuery({
    queryKey: ['triage-history', patientId, before, page] as const,
    queryFn: () => fetchTriageHistory(patientId, before, page),
    // Garde la page précédente pendant le chargement de la suivante, mais
    // jamais l'historique d'un autre patient ou d'une autre visite.
    placeholderData: (previous, previousQuery) =>
      previousQuery?.queryKey[1] === patientId && previousQuery.queryKey[2] === before
        ? previous
        : undefined,
  })
}
