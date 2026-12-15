import {
  ArrowLeft,
  ClipboardList,
  FlaskConical,
  FolderOpen,
  History,
  LoaderCircle,
  UserRound,
} from 'lucide-react'
import type { ReactNode } from 'react'
import { Link, useLocation, useParams } from 'react-router'
import { Alert } from '../../../shared/ui/Alert'
import { Card } from '../../../shared/ui/Card'
import { consciousnessOptions, symptomOptions } from '../../triage/api/triageApi'
import { PriorityBadge } from '../../triage/components/PriorityBadge'
import type { CurrentTriage, LabResult, PatientRecord } from '../api/patientRecordApi'
import { NamField } from '../components/NamField'
import { usePatientRecord } from '../hooks/usePatientRecord'

const backLabels: Record<string, string> = {
  '/file-attente': "Retour à la file d'attente",
  '/mes-patients': 'Retour à mes patients',
  '/patients': 'Retour à la recherche',
}

function backTarget(state: unknown): string {
  const from = (state as { from?: unknown } | null)?.from

  return typeof from === 'string' && from in backLabels ? from : '/patients'
}

const statusLabels: Record<CurrentTriage['status'], string> = {
  in_progress: 'Triage en cours de saisie',
  validated: "En attente d'un médecin",
  taken_in_charge: 'Pris en charge',
}

function formatDateTime(iso: string): string {
  return new Intl.DateTimeFormat('fr-CA', {
    dateStyle: 'long',
    timeStyle: 'short',
  }).format(new Date(iso))
}

function formatDate(isoDate: string): string {
  // Date civile : affichée telle quelle, sans décalage de fuseau.
  return new Intl.DateTimeFormat('fr-CA', { dateStyle: 'long', timeZone: 'UTC' }).format(
    new Date(`${isoDate}T00:00:00Z`),
  )
}

function labelOf(options: readonly { value: string; label: string }[], value: string) {
  return options.find((option) => option.value === value)?.label ?? value
}

function Section({
  title,
  icon,
  children,
}: {
  title: string
  icon: ReactNode
  children: ReactNode
}) {
  return (
    <Card className="p-6" aria-label={title}>
      <h2 className="flex items-center gap-2 text-base font-semibold text-slate-900">
        <span aria-hidden="true" className="text-brand-600 [&>svg]:size-5">
          {icon}
        </span>
        {title}
      </h2>
      <div className="mt-4">{children}</div>
    </Card>
  )
}

function Fact({ label, children }: { label: string; children: ReactNode }) {
  return (
    <div>
      <dt className="text-xs font-medium uppercase tracking-wide text-slate-400">
        {label}
      </dt>
      <dd className="mt-0.5 text-slate-900">{children}</dd>
    </div>
  )
}

function Identity({ record }: { record: PatientRecord }) {
  return (
    <Section title="Identité" icon={<UserRound />}>
      <dl className="grid gap-4 sm:grid-cols-2">
        <Fact label="Nom">{record.lastName}</Fact>
        <Fact label="Prénom">{record.firstName}</Fact>
        <Fact label="Date de naissance">
          {formatDate(record.birthDate)} ({record.age} ans)
        </Fact>
        <Fact label="NAM">
          <NamField patientId={record.id} maskedNam={record.maskedNam} />
        </Fact>
      </dl>
    </Section>
  )
}

function CurrentTriageSection({ triage }: { triage: CurrentTriage | null }) {
  if (triage === null) {
    return (
      <Section title="Triage en cours" icon={<ClipboardList />}>
        <p className="text-sm text-slate-500">Ce patient n'a jamais été trié.</p>
      </Section>
    )
  }

  const { vitals } = triage

  return (
    <Section title="Triage en cours" icon={<ClipboardList />}>
      <div className="flex flex-wrap items-center gap-3">
        <PriorityBadge priority={triage.priority} />
        <p className="font-medium text-slate-900">{triage.priorityLabel}</p>
        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
          {statusLabels[triage.status]}
        </span>
      </div>

      <dl className="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
        <Fact label="SpO2">{vitals.spo2} %</Fact>
        <Fact label="Fréq. cardiaque">{vitals.heartRate} /min</Fact>
        <Fact label="Fréq. respiratoire">{vitals.respiratoryRate} /min</Fact>
        <Fact label="Tension systolique">{vitals.systolicBloodPressure} mmHg</Fact>
        <Fact label="Température">
          {vitals.temperature.toLocaleString('fr-CA', { minimumFractionDigits: 1 })} °C
        </Fact>
        <Fact label="Douleur">{vitals.pain}/10</Fact>
        <Fact label="Conscience">
          {labelOf(consciousnessOptions, vitals.consciousness)}
        </Fact>
      </dl>

      <div className="mt-5 grid gap-4 sm:grid-cols-2">
        <div>
          <p className="text-sm font-semibold text-slate-900">Symptômes</p>
          {triage.symptoms.length === 0 ? (
            <p className="mt-1 text-sm text-slate-500">Aucun symptôme signalé.</p>
          ) : (
            <ul aria-label="Symptômes" className="mt-1 space-y-1 text-sm text-slate-700">
              {triage.symptoms.map((symptom) => (
                <li key={symptom}>• {labelOf(symptomOptions, symptom)}</li>
              ))}
            </ul>
          )}
        </div>
        <div>
          <p className="text-sm font-semibold text-slate-900">
            Ce qui détermine la priorité
          </p>
          {triage.reasons.length === 0 ? (
            <p className="mt-1 text-sm text-slate-500">Aucun critère anormal.</p>
          ) : (
            <ul
              aria-label="Critères de priorité"
              className="mt-1 space-y-1 text-sm text-slate-700"
            >
              {triage.reasons.map((reason) => (
                <li key={reason}>• {reason}</li>
              ))}
            </ul>
          )}
        </div>
      </div>

      <ul className="mt-5 space-y-1 border-t border-slate-100 pt-4 text-sm text-slate-500">
        <li>
          Triage ouvert le {formatDateTime(triage.recordedAt)} par {triage.nurseName}
        </li>
        {triage.validatedAt && <li>Validé le {formatDateTime(triage.validatedAt)}</li>}
        {triage.takenInChargeAt && (
          <li>
            Pris en charge le {formatDateTime(triage.takenInChargeAt)}
            {triage.doctorName && ` par ${triage.doctorName}`}
          </li>
        )}
      </ul>
    </Section>
  )
}

function PastTriagesSection({ record }: { record: PatientRecord }) {
  const { data: triages, total } = record.pastTriages
  const current = record.currentTriage
  const historyQuery = current ? `?${new URLSearchParams({ before: current.id })}` : ''

  return (
    <Section title="Triages passés" icon={<History />}>
      {total === 0 ? (
        <p className="text-sm text-slate-500">Aucun triage antérieur.</p>
      ) : (
        <>
          <ol aria-label="Triages passés" className="divide-y divide-slate-100">
            {triages.map((triage) => (
              <li
                key={triage.triageId}
                className="flex flex-wrap items-center gap-x-4 gap-y-1 py-3"
              >
                <PriorityBadge priority={triage.priority} />
                <div className="min-w-0 flex-1">
                  <p className="font-medium text-slate-900">
                    <time dateTime={triage.recordedAt}>
                      {formatDateTime(triage.recordedAt)}
                    </time>
                  </p>
                  <p className="text-sm text-slate-500">{triage.priorityLabel}</p>
                </div>
                <p className="w-full text-sm text-slate-500 sm:w-auto">
                  Triage par {triage.nurseName}
                </p>
              </li>
            ))}
          </ol>
          {total > triages.length && (
            <Link
              to={`/patients/${record.id}/triages${historyQuery}`}
              className="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline"
            >
              <History aria-hidden="true" className="size-4" />
              Voir les {total} triages passés
            </Link>
          )}
        </>
      )}
    </Section>
  )
}

const numberFormat = new Intl.NumberFormat('fr-CA', { maximumFractionDigits: 4 })

function formatRange({ referenceLow: low, referenceHigh: high }: LabResult): string {
  if (low === null && high === null) {
    return '—'
  }
  if (low === null) {
    return `≤ ${numberFormat.format(high as number)}`
  }
  if (high === null) {
    return `≥ ${numberFormat.format(low)}`
  }
  return `${numberFormat.format(low)} – ${numberFormat.format(high)}`
}

function LabResultsSection({ record }: { record: PatientRecord }) {
  const { data: results, total } = record.labResults

  return (
    <Section title="Résultats de laboratoire" icon={<FlaskConical />}>
      {total === 0 ? (
        <p className="text-sm text-slate-500">Aucun résultat de laboratoire.</p>
      ) : (
        <>
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <caption className="sr-only">Résultats de laboratoire</caption>
              <thead className="text-xs uppercase tracking-wide text-slate-400">
                <tr>
                  <th scope="col" className="py-2 pr-4 font-medium">
                    Analyse
                  </th>
                  <th scope="col" className="py-2 pr-4 text-right font-medium">
                    Valeur
                  </th>
                  <th scope="col" className="py-2 pr-4 font-medium">
                    Intervalle de référence
                  </th>
                  <th scope="col" className="py-2 font-medium">
                    Prélevé le
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {results.map((result) => (
                  <tr key={result.id}>
                    <th scope="row" className="py-2.5 pr-4 font-medium text-slate-900">
                      {result.label}
                    </th>
                    <td className="py-2.5 pr-4 text-right tabular-nums text-slate-900">
                      {numberFormat.format(result.value)} {result.unit}
                    </td>
                    <td className="py-2.5 pr-4 tabular-nums text-slate-500">
                      {formatRange(result)}
                    </td>
                    <td className="py-2.5 text-slate-500">
                      <time dateTime={result.observedAt}>
                        {formatDateTime(result.observedAt)}
                      </time>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          {total > results.length && (
            <p className="mt-3 text-sm text-slate-500">
              Les {results.length} résultats les plus récents sur {total}.
            </p>
          )}
        </>
      )}
    </Section>
  )
}

export function PatientRecordPage() {
  const { patientId = '' } = useParams()
  const location = useLocation()
  const { data, isPending, isError } = usePatientRecord(patientId)
  const back = backTarget(location.state)

  return (
    <div className="mx-auto max-w-4xl space-y-6 animate-fade-in">
      <Link
        to={back}
        className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-brand-700"
      >
        <ArrowLeft aria-hidden="true" className="size-4" />
        {backLabels[back]}
      </Link>

      <div className="flex items-center gap-4">
        <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
          <FolderOpen aria-hidden="true" className="size-6" />
        </span>
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Dossier du patient
          </h1>
          {data && (
            <p className="text-sm text-slate-500">
              {data.lastName}, {data.firstName}
            </p>
          )}
        </div>
      </div>

      {isPending && (
        <p className="flex items-center gap-2 text-sm text-slate-500">
          <LoaderCircle
            aria-hidden="true"
            className="size-4 animate-spin text-brand-600"
          />
          Chargement du dossier…
        </p>
      )}

      {isError && (
        <Alert tone="danger" role="alert">
          Impossible de charger le dossier.
        </Alert>
      )}

      {data === null && (
        <Alert tone="warning" role="alert">
          Ce patient est introuvable.
        </Alert>
      )}

      {data && (
        <>
          <Identity record={data} />
          <CurrentTriageSection triage={data.currentTriage} />
          <PastTriagesSection record={data} />
          <LabResultsSection record={data} />
        </>
      )}
    </div>
  )
}
