import { ArrowRight, BadgeCheck, CalendarDays } from 'lucide-react'
import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { Avatar } from '../../../shared/ui/Avatar'
import { useCurrentUser } from '../../auth/hooks/useCurrentUser'
import { TriageHistoryLink } from '../../triage/components/TriageHistoryLink'
import type { Patient } from '../api/patientsApi'

type Props = {
  patients: Patient[]
  exactMatch: boolean
}

const rowClass =
  'group flex min-w-0 flex-1 items-center gap-4 rounded-xl px-3 py-3.5 transition'

/** Le dossier n'est un lien que pour ceux qui ont le droit de l'ouvrir. */
function PatientRow({ patientId, children }: { patientId: string; children: ReactNode }) {
  const { data: user } = useCurrentUser()

  if (!user?.abilities.includes('view-patient-record')) {
    return <div className={rowClass}>{children}</div>
  }

  return (
    <Link
      to={`/patients/${patientId}`}
      state={{ from: '/patients' }}
      className={`${rowClass} hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-brand-600`}
    >
      {children}
      <ArrowRight
        aria-hidden="true"
        className="size-4.5 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-brand-600"
      />
    </Link>
  )
}

export function PatientSearchResults({ patients, exactMatch }: Props) {
  return (
    <ul aria-label="Résultats de la recherche" className="divide-y divide-slate-100">
      {patients.map((patient) => (
        <li key={patient.id} className="flex flex-wrap items-center gap-2">
          <PatientRow patientId={patient.id}>
            <Avatar name={`${patient.firstName} ${patient.lastName}`} />
            <div className="min-w-0 flex-1">
              <p className="truncate font-medium text-slate-900">
                {patient.lastName}, {patient.firstName}
              </p>
              <p className="mt-0.5 inline-flex items-center gap-1.5 text-sm text-slate-500">
                <CalendarDays aria-hidden="true" className="size-3.5" />
                Né(e) le {patient.birthDate}
              </p>
            </div>
            {exactMatch && (
              <span className="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-800 ring-1 ring-emerald-200">
                <BadgeCheck aria-hidden="true" className="size-3.5" />
                Trouvé par NAM
              </span>
            )}
          </PatientRow>
          <TriageHistoryLink patient={patient} from="/patients" />
        </li>
      ))}
    </ul>
  )
}
