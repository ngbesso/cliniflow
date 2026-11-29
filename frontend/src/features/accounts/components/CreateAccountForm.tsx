import { zodResolver } from '@hookform/resolvers/zod'
import { Mail, User, UserPlus } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { Alert } from '../../../shared/ui/Alert'
import { Button } from '../../../shared/ui/Button'
import { SelectField } from '../../../shared/ui/SelectField'
import { TextField } from '../../../shared/ui/TextField'
import {
  AccountValidationError,
  roleLabels,
  roleSchema,
  type Account,
  type CreateAccountField,
} from '../api/accountsApi'
import { useCreateAccount } from '../hooks/useAccounts'

const createAccountSchema = z.object({
  name: z.string().trim().min(1, 'Le nom est obligatoire.'),
  email: z.string().trim().pipe(z.email('Saisissez un courriel valide.')),
  role: roleSchema,
})

type CreateAccountFormValues = z.infer<typeof createAccountSchema>

type Props = {
  onCreated: (account: Account) => void
}

export function CreateAccountForm({ onCreated }: Props) {
  const {
    register,
    handleSubmit,
    setError,
    reset,
    formState: { errors },
  } = useForm<CreateAccountFormValues>({
    resolver: zodResolver(createAccountSchema),
    defaultValues: { name: '', email: '', role: 'nurse' },
  })

  const createMutation = useCreateAccount()

  const onSubmit = handleSubmit((values) => {
    createMutation.mutate(values, {
      onSuccess: (account) => {
        reset()
        onCreated(account)
      },
      onError: (error) => {
        if (error instanceof AccountValidationError) {
          for (const [field, message] of Object.entries(error.fieldErrors)) {
            setError(field as CreateAccountField, { message })
          }
        }
      },
    })
  })

  const unexpectedError =
    createMutation.error && !(createMutation.error instanceof AccountValidationError)

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-5">
      <TextField
        id="account-name"
        label="Nom complet"
        autoComplete="off"
        icon={<User />}
        error={errors.name?.message}
        {...register('name')}
      />
      <TextField
        id="account-email"
        label="Courriel"
        type="email"
        autoComplete="off"
        placeholder="prenom.nom@cliniflow.test"
        icon={<Mail />}
        error={errors.email?.message}
        {...register('email')}
      />
      <SelectField
        id="account-role"
        label="Rôle"
        error={errors.role?.message}
        {...register('role')}
      >
        {roleSchema.options.map((role) => (
          <option key={role} value={role}>
            {roleLabels[role]}
          </option>
        ))}
      </SelectField>

      {unexpectedError && (
        <Alert tone="danger" role="alert">
          Une erreur est survenue. Réessayez plus tard.
        </Alert>
      )}

      <Button
        type="submit"
        fullWidth
        loading={createMutation.isPending}
        icon={<UserPlus aria-hidden="true" className="size-4" />}
      >
        {createMutation.isPending ? 'Création…' : 'Créer le compte'}
      </Button>
    </form>
  )
}
