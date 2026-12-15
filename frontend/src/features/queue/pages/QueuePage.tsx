import {
  Clock,
  ListOrdered,
  LoaderCircle,
  RefreshCw,
  Stethoscope,
  Users,
} from 'lucide-react'
import { Link } from 'react-router'
import { formatTime } from '../../../shared/formatTime'
import { Alert } from '../../../shared/ui/Alert'
import { Avatar } from '../../../shared/ui/Avatar'
import { Button } from '../../../shared/ui/Button'
import { Card } from '../../../shared/ui/Card'
import { cn } from '../../../shared/ui/cn'
import { useCurrentUser } from '../../auth/hooks/useCurrentUser'
import { PriorityBadge } from '../../triage/components/PriorityBadge'
import { PatientRecordLink } from '../../patients/components/PatientRecordLink'
import { TriageHistoryLink } from '../../triage/components/TriageHistoryLink'
import { AlreadyTakenInChargeError, type WaitingPatient } from '../api/queueApi'
import { useTakeCharge } from '../hooks/useTakeCharge'
import { useWaitingQueue } from '../hooks/useWaitingQueue'

function waitingLabel(minutes: number): string {
  if (minutes < 60) {
    return `${minutes} min`
  }

  const hours = Math.floor(minutes / 60)
  const rest = minutes % 60

  return rest === 0 ? `${hours} h` : `${hours} h ${String(rest).padStart(2, '0')}`
}

type QueueRowProps = {
  entry: WaitingPatient
  rank: number
  canTakeCharge: boolean
  isTaking: boolean
  disabled: boolean
  onTakeCharge: () => void
}

function QueueRow({
  entry,
  rank,
  canTakeCharge,
  isTaking,
  disabled,
  onTakeCharge,
}: QueueRowProps) {
  const overdue = entry.waitingMinutes > entry.targetMinutes
  const name = `${entry.patient.firstName} ${entry.patient.lastName}`

  return (
    <li className="flex flex-wrap items-center gap-4 py-4">
      <span className="w-6 text-right text-sm font-semibold text-slate-400">{rank}</span>
      <PriorityBadge priority={entry.priority} />
      <Avatar name={name} />
      <div className="min-w-0 flex-1">
        <p className="truncate font-medium text-slate-900">
          {entry.patient.lastName}, {entry.patient.firstName}
        </p>
        <p className="text-sm text-slate-500">
          {entry.patient.age} ans · {entry.priorityLabel}
        </p>
      </div>
      <div className="text-right">
        <p
          className={cn(
            'inline-flex items-center gap-1.5 text-sm font-semibold',
            overdue ? 'text-red-700' : 'text-slate-700',
          )}
        >
          <Clock aria-hidden="true" className="size-4" />
          <span>
            Attend depuis{' '}
            <span className="tabular-nums">{waitingLabel(entry.waitingMinutes)}</span>
          </span>
        </p>
        <p className="text-xs text-slate-400">
          Validé à {formatTime(entry.validatedAt)}
          {overdue && ' · délai cible dépassé'}
        </p>
      </div>
      <PatientRecordLink patient={entry.patient} from="/file-attente" />
      <TriageHistoryLink
        patient={entry.patient}
        beforeTriageId={entry.triageId}
        from="/file-attente"
      />
      {canTakeCharge && (
        <Button
          className="w-full px-3 py-1.5 sm:w-auto"
          loading={isTaking}
          disabled={disabled}
          icon={<Stethoscope aria-hidden="true" className="size-4" />}
          onClick={onTakeCharge}
          aria-label={`Prendre en charge ${name}`}
        >
          Prendre en charge
        </Button>
      )}
    </li>
  )
}

export function QueuePage() {
  const { data, isPending, isError, isFetching, dataUpdatedAt } = useWaitingQueue()
  const { data: user } = useCurrentUser()
  const taking = useTakeCharge()
  const canTakeCharge = user?.abilities.includes('take-charge-of-patient') ?? false
  const target = taking.variables?.patient
  const targetName = target ? `${target.firstName} ${target.lastName}` : ''

  return (
    <div className="mx-auto max-w-4xl space-y-6 animate-fade-in">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-4">
          <span className="flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
            <ListOrdered aria-hidden="true" className="size-6" />
          </span>
          <div>
            <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
              File d'attente
            </h1>
            <p className="text-sm text-slate-500">
              Les patients triés, du plus urgent au moins urgent.
            </p>
          </div>
        </div>
        {data && (
          <p className="inline-flex items-center gap-1.5 text-xs text-slate-400">
            <RefreshCw
              aria-hidden="true"
              className={cn('size-3.5', isFetching && 'animate-spin text-brand-600')}
            />
            Mise à jour automatique toutes les 30 s ·{' '}
            {formatTime(new Date(dataUpdatedAt).toISOString())}
          </p>
        )}
      </div>

      {taking.isSuccess && (
        <Alert tone="success" role="status">
          {targetName} fait maintenant partie de vos patients.{' '}
          <Link to="/mes-patients" className="font-semibold underline">
            Voir mes patients
          </Link>
        </Alert>
      )}

      {taking.error instanceof AlreadyTakenInChargeError && (
        <Alert tone="warning" role="alert" title={targetName}>
          {taking.error.message} La file a été mise à jour.
        </Alert>
      )}

      {taking.error && !(taking.error instanceof AlreadyTakenInChargeError) && (
        <Alert tone="danger" role="alert">
          La prise en charge de {targetName} a échoué. Réessayez.
        </Alert>
      )}

      <Card className="p-6">
        {isPending && (
          <p className="flex items-center gap-2 text-sm text-slate-500">
            <LoaderCircle
              aria-hidden="true"
              className="size-4 animate-spin text-brand-600"
            />
            Chargement de la file…
          </p>
        )}

        {isError && !data && (
          <Alert tone="danger" role="alert">
            Impossible de charger la file d'attente.
          </Alert>
        )}

        {data && data.length === 0 && (
          <div className="flex flex-col items-center py-10 text-center">
            <span className="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
              <Users aria-hidden="true" className="size-6" />
            </span>
            <p className="mt-4 font-medium text-slate-900">Aucun patient en attente</p>
            <p className="mt-1 text-sm text-slate-500">
              Les patients apparaissent ici dès que leur triage est validé.
            </p>
          </div>
        )}

        {data && data.length > 0 && (
          <>
            <p className="text-sm text-slate-500">
              {data.length === 1
                ? '1 patient en attente'
                : `${data.length} patients en attente`}
            </p>
            <ol
              aria-label="Patients en attente"
              className="mt-2 divide-y divide-slate-100"
            >
              {data.map((entry, index) => (
                <QueueRow
                  key={entry.triageId}
                  entry={entry}
                  rank={index + 1}
                  canTakeCharge={canTakeCharge}
                  isTaking={
                    taking.isPending && taking.variables.triageId === entry.triageId
                  }
                  disabled={taking.isPending}
                  onTakeCharge={() => taking.mutate(entry)}
                />
              ))}
            </ol>
          </>
        )}
      </Card>
    </div>
  )
}
