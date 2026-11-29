import { zodResolver } from '@hookform/resolvers/zod'
import { ArrowRight, IdCard, Save, User } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link } from 'react-router'
import { z } from 'zod'
import { Alert } from '../../../shared/ui/Alert'
import { Button } from '../../../shared/ui/Button'
import { TextField } from '../../../shared/ui/TextField'
import {
  PatientValidationError,
  type Patient,
  type RegisterPatientField,
} from '../api/patientsApi'
import { useRegisterPatient } from '../hooks/useRegisterPatient'

function todayIso(): string {
  const now = new Date()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')

  return `${now.getFullYear()}-${month}-${day}`
}

const normalizeNam = (nam: string) => nam.replaceAll(' ', '').toUpperCase()

// Mêmes règles que le Domaine, pour répondre sans attendre le serveur.
// Le serveur reste seul juge.
const registerPatientSchema = z.object({
  lastName: z.string().trim().min(1, 'Le nom est obligatoire.'),
  firstName: z.string().trim().min(1, 'Le prénom est obligatoire.'),
  birthDate: z
    .string()
    .min(1, 'La date de naissance est obligatoire.')
    .refine(
      (date) => date <= todayIso(),
      'La date de naissance ne peut pas être dans le futur.',
    ),
  nam: z
    .string()
    .min(1, 'Le NAM est obligatoire.')
    .refine(
      (nam) => /^[A-Z]{4}\d{8}$/.test(normalizeNam(nam)),
      'Le NAM doit contenir 4 lettres suivies de 8 chiffres.',
    ),
})

type RegisterPatientFormValues = z.infer<typeof registerPatientSchema>

type Props = {
  onRegistered: (patient: Patient) => void
}

export function RegisterPatientForm({ onRegistered }: Props) {
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<RegisterPatientFormValues>({
    resolver: zodResolver(registerPatientSchema),
    defaultValues: { lastName: '', firstName: '', birthDate: '', nam: '' },
  })

  const registerMutation = useRegisterPatient()

  const onSubmit = handleSubmit((values) => {
    registerMutation.mutate(
      { ...values, nam: normalizeNam(values.nam) },
      {
        onSuccess: (result) => {
          if (result.kind === 'created') {
            onRegistered(result.patient)
          }
        },
        onError: (error) => {
          if (error instanceof PatientValidationError) {
            for (const [field, message] of Object.entries(error.fieldErrors)) {
              setError(field as RegisterPatientField, { message })
            }
          }
        },
      },
    )
  })

  const existingPatient =
    registerMutation.data?.kind === 'alreadyRegistered'
      ? registerMutation.data.existingPatient
      : null

  const unexpectedError =
    registerMutation.error && !(registerMutation.error instanceof PatientValidationError)

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-8">
      <fieldset className="space-y-5">
        <legend className="text-sm font-semibold text-slate-900">Identité</legend>
        <div className="grid gap-5 sm:grid-cols-2">
          <TextField
            id="lastName"
            label="Nom"
            autoComplete="off"
            icon={<User />}
            error={errors.lastName?.message}
            {...register('lastName')}
          />
          <TextField
            id="firstName"
            label="Prénom"
            autoComplete="off"
            icon={<User />}
            error={errors.firstName?.message}
            {...register('firstName')}
          />
        </div>
        <TextField
          id="birthDate"
          label="Date de naissance"
          type="date"
          max={todayIso()}
          error={errors.birthDate?.message}
          className="sm:max-w-xs"
          {...register('birthDate')}
        />
      </fieldset>

      <div className="border-t border-slate-100 pt-8">
        <fieldset className="space-y-5">
          <legend className="text-sm font-semibold text-slate-900">
            Assurance maladie
          </legend>
          <TextField
            id="nam"
            label="NAM"
            autoComplete="off"
            placeholder="TREJ 8512 0112"
            icon={<IdCard />}
            hint="4 lettres suivies de 8 chiffres, par exemple TREJ 8512 0112."
            error={errors.nam?.message}
            className="sm:max-w-md"
            {...register('nam')}
          />
        </fieldset>
      </div>

      {existingPatient && (
        <Alert tone="warning" role="alert">
          <p>
            Un dossier existe déjà pour ce NAM : {existingPatient.lastName},{' '}
            {existingPatient.firstName}, né(e) le {existingPatient.birthDate}.
          </p>
          <Link
            to={`/patients/${existingPatient.id}`}
            className="mt-2 inline-flex items-center gap-1.5 font-semibold text-amber-900 underline-offset-4 hover:underline"
          >
            Ouvrir le dossier existant
            <ArrowRight aria-hidden="true" className="size-4" />
          </Link>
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
          loading={registerMutation.isPending}
          icon={<Save aria-hidden="true" className="size-4" />}
          className="w-full sm:w-auto"
        >
          {registerMutation.isPending ? 'Enregistrement…' : 'Enregistrer le patient'}
        </Button>
      </div>
    </form>
  )
}
