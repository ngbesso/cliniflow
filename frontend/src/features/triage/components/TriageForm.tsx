import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { Activity } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { Alert } from '../../../shared/ui/Alert'
import { Button } from '../../../shared/ui/Button'
import { cn } from '../../../shared/ui/cn'
import { TextField } from '../../../shared/ui/TextField'
import {
  consciousnessOptions,
  recordTriage,
  reviseTriage,
  symptomOptions,
  TriageLockedError,
  TriageValidationError,
  type RecordTriageResult,
  type Triage,
  type TriageField,
} from '../api/triageApi'
import { PriorityBadge } from './PriorityBadge'

// Mêmes plages que le Domaine, pour répondre sans attendre le serveur.
function measure(label: string, min: number, max: number, unit: string, integer = true) {
  const range = `${label} doit être comprise entre ${min} et ${max}${unit ? ` ${unit}` : ''}.`
  const base = z.number({ error: `${label} est obligatoire.` })

  return (integer ? base.int('Saisissez un nombre entier.') : base)
    .min(min, range)
    .max(max, range)
}

const triageFormSchema = z.object({
  spo2: measure('La SpO2', 50, 100, '%'),
  heartRate: measure('La fréquence cardiaque', 20, 250, '/min'),
  respiratoryRate: measure('La fréquence respiratoire', 4, 60, '/min'),
  systolicBloodPressure: measure('La tension systolique', 40, 280, 'mmHg'),
  temperature: z
    .number({ error: 'La température est obligatoire.' })
    .min(30, 'La température doit être comprise entre 30,0 et 43,0 °C.')
    .max(43, 'La température doit être comprise entre 30,0 et 43,0 °C.'),
  pain: measure('La douleur', 0, 10, ''),
  consciousness: z.enum(['alert', 'voice', 'pain', 'unresponsive'], {
    error: 'Choisissez le niveau de conscience.',
  }),
  symptoms: z.array(
    z.enum([
      'chest-pain',
      'respiratory-distress',
      'stroke-signs',
      'severe-bleeding',
      'open-fracture',
      'poisoning',
    ]),
  ),
})

type TriageFormValues = z.infer<typeof triageFormSchema>

type Props = {
  patientId: string
  /** Triage en cours à corriger : le formulaire est prérempli avec sa mesure. */
  triageToRevise?: Triage
  onRecorded: (triage: Triage) => void
  /** Appelé quand l'infirmière choisit de corriger le triage déjà en cours. */
  onReviseExisting?: (triage: Triage) => void
}

const vitalFields: Array<{
  name: Exclude<TriageField, 'consciousness' | 'symptoms'>
  label: string
  unit: string
  step?: string
}> = [
  { name: 'spo2', label: 'SpO2', unit: '%' },
  { name: 'heartRate', label: 'Fréquence cardiaque', unit: '/min' },
  { name: 'respiratoryRate', label: 'Fréquence respiratoire', unit: '/min' },
  { name: 'systolicBloodPressure', label: 'Tension systolique', unit: 'mmHg' },
  { name: 'temperature', label: 'Température', unit: '°C', step: '0.1' },
  { name: 'pain', label: 'Douleur (0 à 10)', unit: '/10' },
]

export function TriageForm({
  patientId,
  triageToRevise,
  onRecorded,
  onReviseExisting,
}: Props) {
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<TriageFormValues>({
    resolver: zodResolver(triageFormSchema),
    defaultValues: triageToRevise
      ? { ...triageToRevise.vitals, symptoms: triageToRevise.symptoms }
      : { consciousness: 'alert', symptoms: [] },
  })

  const mutation = useMutation({
    mutationFn: async (values: TriageFormValues): Promise<RecordTriageResult> =>
      triageToRevise
        ? { kind: 'created', triage: await reviseTriage(triageToRevise.id, values) }
        : recordTriage(patientId, values),
  })

  const onSubmit = handleSubmit((values) => {
    mutation.mutate(values, {
      onSuccess: (result) => {
        if (result.kind === 'created') {
          onRecorded(result.triage)
        }
      },
      onError: (error) => {
        if (error instanceof TriageValidationError) {
          for (const [field, message] of Object.entries(error.fieldErrors)) {
            setError(field as TriageField, { message })
          }
        }
      },
    })
  })

  const existingTriage =
    mutation.data?.kind === 'alreadyInProgress' ? mutation.data.existingTriage : null
  const lockedError =
    mutation.error instanceof TriageLockedError ? mutation.error.message : null
  const unexpectedError =
    mutation.error &&
    !(mutation.error instanceof TriageValidationError) &&
    !(mutation.error instanceof TriageLockedError)

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-8">
      <fieldset>
        <legend className="text-sm font-semibold text-slate-900">Signes vitaux</legend>
        <div className="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {vitalFields.map(({ name, label, unit, step }) => (
            <div key={name} className="relative">
              <TextField
                id={name}
                label={label}
                type="number"
                inputMode="decimal"
                step={step ?? '1'}
                error={errors[name]?.message}
                {...register(name, { valueAsNumber: true })}
              />
              <span
                aria-hidden="true"
                className="pointer-events-none absolute top-9.5 right-3.5 text-sm text-slate-400"
              >
                {unit}
              </span>
            </div>
          ))}
        </div>
      </fieldset>

      <div className="border-t border-slate-100 pt-8">
        <fieldset>
          <legend className="text-sm font-semibold text-slate-900">
            Niveau de conscience
          </legend>
          <div className="mt-4 grid gap-2 sm:grid-cols-2">
            {consciousnessOptions.map(({ value, label }) => (
              <label
                key={value}
                className="flex cursor-pointer items-center gap-3 rounded-xl px-4 py-3 text-sm text-slate-700 ring-1 ring-slate-200 transition has-checked:bg-brand-50 has-checked:text-brand-900 has-checked:ring-brand-300 hover:bg-slate-50"
              >
                <input
                  type="radio"
                  value={value}
                  className="size-4 accent-brand-600"
                  {...register('consciousness')}
                />
                {label}
              </label>
            ))}
          </div>
          {errors.consciousness && (
            <p className="mt-1.5 text-sm font-medium text-red-600">
              {errors.consciousness.message}
            </p>
          )}
        </fieldset>
      </div>

      <div className="border-t border-slate-100 pt-8">
        <fieldset>
          <legend className="text-sm font-semibold text-slate-900">Symptômes</legend>
          <p className="mt-1 text-sm text-slate-500">
            Chaque symptôme coché impose sa priorité, quels que soient les signes vitaux.
          </p>
          <div className="mt-4 grid gap-2 sm:grid-cols-2">
            {symptomOptions.map(({ value, label }) => (
              <label
                key={value}
                className={cn(
                  'flex cursor-pointer items-center gap-3 rounded-xl px-4 py-3 text-sm text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50',
                  'has-checked:bg-red-50 has-checked:text-red-900 has-checked:ring-red-200',
                )}
              >
                <input
                  type="checkbox"
                  value={value}
                  className="size-4 accent-red-600"
                  {...register('symptoms')}
                />
                {label}
              </label>
            ))}
          </div>
          {errors.symptoms && (
            <p className="mt-1.5 text-sm font-medium text-red-600">
              {errors.symptoms.message}
            </p>
          )}
        </fieldset>
      </div>

      {existingTriage && (
        <Alert
          tone="warning"
          role="alert"
          title={
            existingTriage.status === 'validated'
              ? 'Ce patient est déjà trié et attend un médecin.'
              : 'Un triage est déjà en cours pour ce patient.'
          }
        >
          <p className="mt-1 flex items-center gap-2">
            Priorité actuelle : <PriorityBadge priority={existingTriage.priority} />{' '}
            {existingTriage.priorityLabel}.
            {existingTriage.status === 'in_progress' &&
              ' Modifiez ce triage au lieu d’en créer un nouveau.'}
          </p>
          {onReviseExisting && existingTriage.status === 'in_progress' && (
            <button
              type="button"
              onClick={() => onReviseExisting(existingTriage)}
              className="mt-2 font-semibold text-amber-900 underline-offset-4 hover:underline"
            >
              Modifier ce triage
            </button>
          )}
        </Alert>
      )}

      {lockedError && (
        <Alert tone="danger" role="alert">
          {lockedError}
        </Alert>
      )}

      {unexpectedError && (
        <Alert tone="danger" role="alert">
          Une erreur est survenue. Réessayez plus tard.
        </Alert>
      )}

      <div className="flex justify-end border-t border-slate-100 pt-6">
        <Button
          type="submit"
          loading={mutation.isPending}
          icon={<Activity aria-hidden="true" className="size-4" />}
          className="w-full sm:w-auto"
        >
          {mutation.isPending
            ? 'Calcul…'
            : triageToRevise
              ? 'Enregistrer la correction'
              : 'Enregistrer le triage'}
        </Button>
      </div>
    </form>
  )
}
