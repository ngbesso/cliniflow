import { useQuery } from '@tanstack/react-query'
import { fetchMyPatients } from '../api/queueApi'

export const myPatientsQueryKey = ['my-patients'] as const

export function useMyPatients() {
  return useQuery({ queryKey: myPatientsQueryKey, queryFn: fetchMyPatients })
}
