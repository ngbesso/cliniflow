import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { KeyRound, Lock } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { Alert } from '../../../shared/ui/Alert'
import { Button } from '../../../shared/ui/Button'
import { TextField } from '../../../shared/ui/TextField'
import { SetPasswordError, setPassword } from '../api/authApi'

const setPasswordSchema = z
  .object({
    password: z
      .string()
      .min(12, 'Le mot de passe doit contenir au moins 12 caractères.')
      .refine(
        (password) => /[A-Za-z]/.test(password) && /\d/.test(password),
        'Le mot de passe doit contenir au moins une lettre et un chiffre.',
      ),
    confirmation: z.string(),
  })
  .refine((values) => values.password === values.confirmation, {
    message: 'Les deux mots de passe ne correspondent pas.',
    path: ['confirmation'],
  })

type SetPasswordFormValues = z.infer<typeof setPasswordSchema>

type Props = {
  token: string
  email: string
  onDone: () => void
}

export function SetPasswordForm({ token, email, onDone }: Props) {
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm<SetPasswordFormValues>({
    resolver: zodResolver(setPasswordSchema),
    defaultValues: { password: '', confirmation: '' },
  })

  const mutation = useMutation({ mutationFn: setPassword })

  const onSubmit = handleSubmit(({ password, confirmation }) => {
    mutation.mutate(
      { token, email, password, password_confirmation: confirmation },
      {
        onSuccess: onDone,
        onError: (error) => {
          if (error instanceof SetPasswordError && error.field === 'password') {
            setError('password', { message: error.message })
          }
        },
      },
    )
  })

  const linkError =
    mutation.error instanceof SetPasswordError
      ? mutation.error.field === 'link'
        ? mutation.error.message
        : null
      : mutation.error
        ? 'Une erreur est survenue. Réessayez plus tard.'
        : null

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-5">
      <TextField
        id="new-password"
        label="Nouveau mot de passe"
        type="password"
        autoComplete="new-password"
        icon={<Lock />}
        hint="Au moins 12 caractères, dont une lettre et un chiffre."
        error={errors.password?.message}
        {...register('password')}
      />
      <TextField
        id="password-confirmation"
        label="Confirmer le mot de passe"
        type="password"
        autoComplete="new-password"
        icon={<Lock />}
        error={errors.confirmation?.message}
        {...register('confirmation')}
      />

      {linkError && (
        <Alert tone="danger" role="alert">
          {linkError}
        </Alert>
      )}

      <Button
        type="submit"
        fullWidth
        loading={mutation.isPending}
        icon={<KeyRound aria-hidden="true" className="size-4" />}
        className="py-3"
      >
        {mutation.isPending ? 'Enregistrement…' : 'Définir mon mot de passe'}
      </Button>
    </form>
  )
}
