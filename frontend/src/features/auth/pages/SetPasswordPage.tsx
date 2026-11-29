import { ArrowRight, CircleCheck } from 'lucide-react'
import { useState } from 'react'
import { Link, useSearchParams } from 'react-router'
import { Alert } from '../../../shared/ui/Alert'
import { Logo } from '../../../shared/ui/Logo'
import { SetPasswordForm } from '../components/SetPasswordForm'

export function SetPasswordPage() {
  const [searchParams] = useSearchParams()
  const token = searchParams.get('token') ?? ''
  const email = searchParams.get('email') ?? ''
  const [done, setDone] = useState(false)

  return (
    <main className="flex min-h-screen items-center justify-center bg-[radial-gradient(40rem_30rem_at_50%_-10%,var(--color-brand-100),transparent_70%)] px-4 py-12">
      <div className="w-full max-w-sm animate-fade-in">
        <Logo className="mb-10" />

        {done ? (
          <div role="status">
            <span className="flex size-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-8 ring-emerald-50/60">
              <CircleCheck aria-hidden="true" className="size-6" />
            </span>
            <h1 className="mt-6 text-2xl font-semibold tracking-tight text-slate-900">
              Mot de passe enregistré
            </h1>
            <p className="mt-2 text-sm text-slate-500">
              Vous pouvez maintenant vous connecter à CliniFlow.
            </p>
            <Link
              to="/login"
              className="mt-8 inline-flex items-center gap-2 rounded-xl bg-linear-to-b from-brand-600 to-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-glow hover:from-brand-500"
            >
              Se connecter
              <ArrowRight aria-hidden="true" className="size-4" />
            </Link>
          </div>
        ) : (
          <>
            <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
              Définir votre mot de passe
            </h1>
            {email && (
              <p className="mt-2 text-sm text-slate-500">
                Compte : <span className="font-medium text-slate-700">{email}</span>
              </p>
            )}

            <div className="mt-8">
              {token && email ? (
                <SetPasswordForm
                  token={token}
                  email={email}
                  onDone={() => setDone(true)}
                />
              ) : (
                <Alert tone="danger" role="alert">
                  Ce lien est invalide ou a expiré. Demandez un nouveau lien à un
                  administrateur.
                </Alert>
              )}
            </div>
          </>
        )}
      </div>
    </main>
  )
}
