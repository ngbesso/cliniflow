import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { Lock, LogIn, Mail } from 'lucide-react'
import { Alert } from '../../../shared/ui/Alert'
import { Button } from '../../../shared/ui/Button'
import { TextField } from '../../../shared/ui/TextField'
import { LoginError } from '../api/authApi'
import { useLogin } from '../hooks/useLogin'

const loginFormSchema = z.object({
  email: z.email('Saisissez un courriel valide.'),
  password: z.string().min(1, 'Saisissez votre mot de passe.'),
})

type LoginFormValues = z.infer<typeof loginFormSchema>

type Props = {
  onSuccess: () => void
}

export function LoginForm({ onSuccess }: Props) {
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<LoginFormValues>({ resolver: zodResolver(loginFormSchema) })

  const loginMutation = useLogin()

  const onSubmit = handleSubmit((values) => {
    loginMutation.mutate(values, { onSuccess })
  })

  let serverError: string | null = null
  if (loginMutation.error instanceof LoginError) {
    serverError = loginMutation.error.message
  } else if (loginMutation.error) {
    serverError = 'Une erreur est survenue. Réessayez plus tard.'
  }

  return (
    <form onSubmit={onSubmit} noValidate className="space-y-5">
      <TextField
        id="email"
        label="Courriel"
        type="email"
        autoComplete="username"
        placeholder="prenom.nom@cliniflow.test"
        icon={<Mail />}
        error={errors.email?.message}
        {...register('email')}
      />

      <TextField
        id="password"
        label="Mot de passe"
        type="password"
        autoComplete="current-password"
        placeholder="••••••••"
        icon={<Lock />}
        error={errors.password?.message}
        {...register('password')}
      />

      {serverError && (
        <Alert tone="danger" role="alert">
          {serverError}
        </Alert>
      )}

      <Button
        type="submit"
        fullWidth
        loading={loginMutation.isPending}
        icon={<LogIn aria-hidden="true" className="size-4" />}
        className="py-3"
      >
        {loginMutation.isPending ? 'Connexion…' : 'Se connecter'}
      </Button>
    </form>
  )
}
