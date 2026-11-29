import { useMutation } from '@tanstack/react-query'
import { registerPatient } from '../api/patientsApi'

export function useRegisterPatient() {
  return useMutation({ mutationFn: registerPatient })
}
