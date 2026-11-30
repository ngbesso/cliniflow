import { Activity, ArrowLeftRight, LoaderCircle, Search } from 'lucide-react'
import { useState } from 'react'
import { useDebouncedValue } from '../../../shared/hooks/useDebouncedValue'
import { Avatar } from '../../../shared/ui/Avatar'
import { Button } from '../../../shared/ui/Button'
import { Card } from '../../../shared/ui/Card'
import { TextField } from '../../../shared/ui/TextField'
import type { Patient } from '../../patients/api/patientsApi'
import {
  SEARCH_MINIMUM_LENGTH,
  useSearchPatients,
} from '../../patients/hooks/useSearchPatients'
import type { Triage } from '../api/triageApi'
import { TriageForm } from '../components/TriageForm'
import { TriageResult } from '../components/TriageResult'

function PatientPicker({ onPick }: { onPick: (patient: Patient) => void }) {
  const [term, setTerm] = useState('')
  const debouncedTerm = useDebouncedValue(term)
  const { data, isFetching } = useSearchPatients(debouncedTerm)
  const tooShort = term.trim().length < SEARCH_MINIMUM_LENGTH

  return (
    <div>
      <TextField
        id="triage-patient-search"
        label="Patient à trier"
        type="search"
        autoComplete="off"
        autoFocus
        placeholder="Nom, prénom ou NAM"
        icon={isFetching ? <LoaderCircle className="animate-spin" /> : <Search />}
        hint={
          tooShort ? `Saisissez au moins ${SEARCH_MINIMUM_LENGTH} caractères.` : undefined
        }
        value={term}
        onChange={(event) => setTerm(event.target.value)}
      />
      {!tooShort && data && (
        <ul aria-label="Patients trouvés" className="mt-4 divide-y divide-slate-100">
          {data.patients.length === 0 && (
            <li className="py-4 text-sm text-slate-500">Aucun patient trouvé.</li>
          )}
          {data.patients.map((patient) => (
            <li key={patient.id} className="flex items-center gap-4 py-3">
              <Avatar name={`${patient.firstName} ${patient.lastName}`} />
              <div className="min-w-0 flex-1">
                <p className="truncate font-medium text-slate-900">
                  {patient.lastName}, {patient.firstName}
                </p>
                <p className="text-sm text-slate-500">Né(e) le {patient.birthDate}</p>
              </div>
              <Button
                variant="secondary"
                className="px-3 py-1.5"
                onClick={() => onPick(patient)}
                aria-label={`Trier ${patient.firstName} ${patient.lastName}`}
              >
                Trier
              </Button>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

export function TriagePage() {
  const [patient, setPatient] = useState<Patient | null>(null)
  const [triage, setTriage] = useState<Triage | null>(null)
  const [triageToRevise, setTriageToRevise] = useState<Triage | null>(null)

  const patientName = patient ? `${patient.firstName} ${patient.lastName}` : ''

  return (
    <div className="mx-auto max-w-4xl space-y-6 animate-fade-in">
      <div className="flex items-center gap-4">
        <span className="flex size-12 items-center justify-center rounded-2xl bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow">
          <Activity aria-hidden="true" className="size-6" />
        </span>
        <div>
          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">Triage</h1>
          <p className="text-sm text-slate-500">
            Saisissez les signes vitaux : la priorité est calculée automatiquement.
          </p>
        </div>
      </div>

      <Card className="p-6 sm:p-8">
        {!patient && <PatientPicker onPick={setPatient} />}

        {patient && (!triage || triageToRevise) && (
          <>
            <div className="mb-8 flex flex-wrap items-center gap-4 rounded-xl bg-slate-50 p-4 ring-1 ring-slate-200/70">
              <Avatar name={patientName} />
              <div className="min-w-0 flex-1">
                <p className="font-semibold text-slate-900">
                  {patient.lastName}, {patient.firstName}
                </p>
                <p className="text-sm text-slate-500">Né(e) le {patient.birthDate}</p>
              </div>
              <Button
                variant="ghost"
                className="px-3 py-1.5"
                icon={<ArrowLeftRight aria-hidden="true" className="size-4" />}
                onClick={() => {
                  setPatient(null)
                  setTriage(null)
                  setTriageToRevise(null)
                }}
              >
                Changer de patient
              </Button>
            </div>
            {triageToRevise && (
              <p className="mb-6 text-sm text-slate-600">
                Correction du triage en cours : la nouvelle mesure remplace l’actuelle,
                qui reste conservée dans l’historique.
              </p>
            )}
            <TriageForm
              key={triageToRevise?.id ?? 'new'}
              patientId={patient.id}
              triageToRevise={triageToRevise ?? undefined}
              onRecorded={(recorded) => {
                setTriage(recorded)
                setTriageToRevise(null)
              }}
              onReviseExisting={setTriageToRevise}
            />
          </>
        )}

        {patient && triage && !triageToRevise && (
          <TriageResult
            triage={triage}
            patientName={patientName}
            onRevise={() => setTriageToRevise(triage)}
            onValidated={setTriage}
            onNext={() => {
              setTriage(null)
              setPatient(null)
            }}
          />
        )}
      </Card>
    </div>
  )
}
