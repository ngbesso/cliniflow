import { useQuery } from '@tanstack/react-query'
import { fetchWaitingQueue } from '../api/queueApi'

export const QUEUE_REFRESH_MS = 30_000

export const queueQueryKey = ['queue'] as const

export function useWaitingQueue() {
  return useQuery({
    queryKey: queueQueryKey,
    queryFn: fetchWaitingQueue,
    // Rafraîchie toutes les 30 s, seulement quand l'onglet est visible.
    refetchInterval: QUEUE_REFRESH_MS,
    refetchIntervalInBackground: false,
  })
}
