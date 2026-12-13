import { FolderOpen } from 'lucide-react'
import { Link } from 'react-router'
import { useCurrentUser } from '../../auth/hooks/useCurrentUser'

type Props = {
  patient: { id: string; firstName: string; lastName: string }
  /** Page où revenir après la consultation. */
  from: '/file-attente' | '/mes-patients' | '/patients'
}

export function PatientRecordLink({ patient, from }: Props) {
  const { data: user } = useCurrentUser()

  if (!user?.abilities.includes('view-patient-record')) {
    return null
  }

  return (
    <Link
      to={`/patients/${patient.id}`}
      state={{ from }}
      aria-label={`Dossier : ${patient.firstName} ${patient.lastName}`}
      className="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
    >
      <FolderOpen aria-hidden="true" className="size-4" />
      Dossier
    </Link>
  )
}
