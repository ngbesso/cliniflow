import { Clock, RotateCcw } from 'lucide-react'
import { Button } from '../../../shared/ui/Button'
import type { Triage } from '../api/triageApi'
import { PriorityBadge } from './PriorityBadge'

type Props = {
  triage: Triage
  patientName: string
  onNext: () => void
}

function delayLabel(minutes: number): string {
  return minutes === 0
    ? 'Prise en charge immédiate'
    : `Prise en charge sous ${minutes} min`
}

export function TriageResult({ triage, patientName, onNext }: Props) {
  return (
    <div role="status" className="animate-fade-in">
      <div className="flex flex-col items-center gap-5 text-center sm:flex-row sm:text-left">
        <PriorityBadge priority={triage.priority} size="lg" />
        <div>
          <p className="text-sm text-slate-500">Triage enregistré pour {patientName}</p>
          <p className="mt-1 text-2xl font-semibold tracking-tight text-slate-900">
            Priorité {triage.priority} : {triage.priorityLabel}
          </p>
          <p className="mt-1 inline-flex items-center gap-1.5 text-sm text-slate-600">
            <Clock aria-hidden="true" className="size-4" />
            {delayLabel(triage.targetMinutes)}
          </p>
        </div>
      </div>

      <div className="mt-6 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200/70">
        <p className="text-sm font-semibold text-slate-900">
          Ce qui détermine la priorité
        </p>
        {triage.reasons.length === 0 ? (
          <p className="mt-2 text-sm text-slate-600">Aucun critère anormal.</p>
        ) : (
          <ul className="mt-2 space-y-1 text-sm text-slate-700">
            {triage.reasons.map((reason) => (
              <li key={reason}>• {reason}</li>
            ))}
          </ul>
        )}
      </div>

      <p className="mt-4 text-xs text-slate-400">
        Grille fictive, sans valeur clinique (projet d’apprentissage).
      </p>

      <Button
        variant="secondary"
        className="mt-6"
        icon={<RotateCcw aria-hidden="true" className="size-4" />}
        onClick={onNext}
      >
        Trier un autre patient
      </Button>
    </div>
  )
}
