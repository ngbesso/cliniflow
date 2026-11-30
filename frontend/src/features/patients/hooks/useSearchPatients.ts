import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { searchPatients } from '../api/patientsApi'

export const SEARCH_MINIMUM_LENGTH = 2

export function useSearchPatients(term: string) {
  const query = term.trim()

  return useQuery({
    queryKey: ['patients', 'search', query],
    queryFn: () => searchPatients(query),
    enabled: query.length >= SEARCH_MINIMUM_LENGTH,
    placeholderData: keepPreviousData,
  })
}
