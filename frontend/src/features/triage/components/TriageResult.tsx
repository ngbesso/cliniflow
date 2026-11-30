import { Clock, History, PencilLine, RotateCcw } from 'lucide-react'
import { Button } from '../../../shared/ui/Button'
import type { Triage } from '../api/triageApi'
import { PriorityBadge } from './PriorityBadge'

type Props = {
  triage: Triage
  patientName: string
  onRevise: () => void
  onNext: () => void
}

function time(iso: string): string {
  return new Intl.DateTimeFormat('fr-CA', { hour: '2-digit', minute: '2-digit' }).format(
    new Date(iso),
  )
}

function delayLabel(minutes: number): string {
  return minutes === 0
    ? 'Prise en charge immédiate'
    : `Prise en charge sous ${minutes} min`
}

export function TriageResult({ triage, patientName, onRevise, onNext }: Props) {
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

      {triage.history.length > 0 && (
        <div className="mt-4 rounded-xl p-4 ring-1 ring-slate-200/70">
          <p className="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-900">
            <History aria-hidden="true" className="size-4" />
            Mesures précédentes
          </p>
          <ul
            aria-label="Mesures précédentes"
            className="mt-2 space-y-2 text-sm text-slate-600"
          >
            {[...triage.history].reverse().map((measurement) => (
              <li key={measurement.measuredAt} className="flex items-center gap-2">
                <span className="w-12 text-slate-400">
                  {time(measurement.measuredAt)}
                </span>
                <PriorityBadge priority={measurement.priority} />
                <span>{measurement.priorityLabel}</span>
                <span className="text-slate-400">
                  · SpO2 {measurement.vitals.spo2} %, douleur {measurement.vitals.pain}/10
                </span>
              </li>
            ))}
          </ul>
        </div>
      )}

      <p className="mt-4 text-xs text-slate-400">
        Grille fictive, sans valeur clinique (projet d’apprentissage).
      </p>

      <div className="mt-6 flex flex-wrap gap-3">
        {triage.status === 'in_progress' && (
          <Button
            variant="secondary"
            icon={<PencilLine aria-hidden="true" className="size-4" />}
            onClick={onRevise}
          >
            Corriger les signes vitaux
          </Button>
        )}
        <Button
          variant="ghost"
          icon={<RotateCcw aria-hidden="true" className="size-4" />}
          onClick={onNext}
        >
          Trier un autre patient
        </Button>
      </div>
    </div>
  )
}
