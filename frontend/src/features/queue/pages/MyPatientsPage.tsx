import { ListOrdered, LoaderCircle, Stethoscope } from 'lucide-react'
import { Link } from 'react-router'
import { formatTime } from '../../../shared/formatTime'
import { Alert } from '../../../shared/ui/Alert'
import { Avatar } from '../../../shared/ui/Avatar'
import { Card } from '../../../shared/ui/Card'
import { PriorityBadge } from '../../triage/components/PriorityBadge'
import { PatientRecordLink } from '../../patients/components/PatientRecordLink'
import { TriageHistoryLink } from '../../triage/components/TriageHistoryLink'
import { useMyPatients } from '../hooks/useMyPatients'

export function MyPatientsPage() {
  const { data, isPending, isError } = useMyPatients()

  return (
    <div className="mx-auto max-w-4xl space-y-6 animate-fade-in">
      <div className="flex items-center gap-4">
        <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
          <Stethoscope aria-hidden="true" className="size-6" />
        </span>
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Mes patients
          </h1>
          <p className="text-sm text-slate-500">
            Les patients que vous avez pris en charge, du plus urgent au moins urgent.
          </p>
        </div>
      </div>

      <Card className="p-6">
        {isPending && (
          <p className="flex items-center gap-2 text-sm text-slate-500">
            <LoaderCircle
              aria-hidden="true"
              className="size-4 animate-spin text-brand-600"
            />
            Chargement de vos patients…
          </p>
        )}

        {isError && !data && (
          <Alert tone="danger" role="alert">
            Impossible de charger vos patients.
          </Alert>
        )}

        {data && data.length === 0 && (
          <div className="flex flex-col items-center py-10 text-center">
            <span className="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
              <Stethoscope aria-hidden="true" className="size-6" />
            </span>
            <p className="mt-4 font-medium text-slate-900">
              Aucun patient pris en charge
            </p>
            <Link
              to="/file-attente"
              className="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-brand-700 hover:underline"
            >
              <ListOrdered aria-hidden="true" className="size-4" />
              Voir la file d'attente
            </Link>
          </div>
        )}

        {data && data.length > 0 && (
          <ul aria-label="Mes patients" className="divide-y divide-slate-100">
            {data.map((entry) => (
              <li key={entry.triageId} className="flex flex-wrap items-center gap-4 py-4">
                <PriorityBadge priority={entry.priority} />
                <Avatar name={`${entry.patient.firstName} ${entry.patient.lastName}`} />
                <div className="min-w-0 flex-1">
                  <p className="truncate font-medium text-slate-900">
                    {entry.patient.lastName}, {entry.patient.firstName}
                  </p>
                  <p className="text-sm text-slate-500">
                    {entry.patient.age} ans · {entry.priorityLabel}
                  </p>
                </div>
                <p className="w-full text-sm text-slate-500 sm:w-auto">
                  Prise en charge à {formatTime(entry.takenInChargeAt)}
                </p>
                <PatientRecordLink patient={entry.patient} from="/mes-patients" />
                <TriageHistoryLink
                  patient={entry.patient}
                  beforeTriageId={entry.triageId}
                  from="/mes-patients"
                />
              </li>
            ))}
          </ul>
        )}
      </Card>
    </div>
  )
}
