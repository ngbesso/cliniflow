import { useQuery } from '@tanstack/react-query'
import { fetchPatientRecord } from '../api/patientRecordApi'

export function usePatientRecord(patientId: string) {
  return useQuery({
    queryKey: ['patient-record', patientId] as const,
    queryFn: () => fetchPatientRecord(patientId),
    // Données médicales : rien n'est gardé en mémoire une fois le dossier
    // fermé. Chaque ouverture relit le serveur, qui la journalise.
    gcTime: 0,
  })
}
