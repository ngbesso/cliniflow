import { useMutation, useQueryClient } from '@tanstack/react-query'
import { takeCharge, type WaitingPatient } from '../api/queueApi'
import { myPatientsQueryKey } from './useMyPatients'
import { queueQueryKey } from './useWaitingQueue'

export function useTakeCharge() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (entry: WaitingPatient) => takeCharge(entry.triageId),
    // Même en cas de refus : un collègue a pris le patient, la file
    // affichée n'est plus à jour.
    onSettled: () =>
      Promise.all([
        queryClient.invalidateQueries({ queryKey: queueQueryKey }),
        queryClient.invalidateQueries({ queryKey: myPatientsQueryKey }),
      ]),
  })
}
