import { Activity, FlaskConical, ShieldCheck } from 'lucide-react'
import { useState } from 'react'
import { Navigate, useNavigate } from 'react-router'
import { Alert } from '../../../shared/ui/Alert'
import { Logo } from '../../../shared/ui/Logo'
import { LoginForm } from '../components/LoginForm'
import { useCurrentUser } from '../hooks/useCurrentUser'
import { consumeSessionExpiredNotice } from '../session'

const highlights = [
  {
    icon: Activity,
    title: 'Triage priorisé',
    text: 'Une priorité de P1 à P5 calculée à partir des signes vitaux.',
  },
  {
    icon: FlaskConical,
    title: 'Résultats en continu',
    text: 'Les résultats de laboratoire rattachés au bon dossier.',
  },
  {
    icon: ShieldCheck,
    title: 'Données protégées',
    text: 'Accès selon le rôle, NAM chiffré et journal d’audit.',
  },
]

export function LoginPage() {
  const navigate = useNavigate()
  const { data: user } = useCurrentUser()
  const [sessionExpired] = useState(consumeSessionExpiredNotice)

  if (user) {
    return <Navigate to="/" replace />
  }

  return (
    <div className="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
      {/* Panneau de marque, à partir des écrans larges */}
      <aside className="relative hidden overflow-hidden bg-brand-950 p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-[radial-gradient(60rem_40rem_at_10%_0%,var(--color-brand-600),transparent_60%),radial-gradient(40rem_30rem_at_100%_100%,var(--color-indigo-600),transparent_60%)] opacity-80"
        />
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-[linear-gradient(to_right,rgb(255_255_255/0.06)_1px,transparent_1px),linear-gradient(to_bottom,rgb(255_255_255/0.06)_1px,transparent_1px)] bg-size-[48px_48px] mask-[radial-gradient(ellipse_at_center,black_30%,transparent_75%)]"
        />

        <Logo inverted className="relative" />

        <div className="relative max-w-lg">
          <h2 className="text-4xl leading-tight font-semibold tracking-tight text-balance">
            Le bon patient, au bon moment, devant le bon soignant.
          </h2>
          <ul className="mt-10 space-y-5">
            {highlights.map(({ icon: Icon, title, text }) => (
              <li key={title} className="flex gap-4">
                <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20 backdrop-blur">
                  <Icon aria-hidden="true" className="size-5 text-brand-200" />
                </span>
                <span>
                  <span className="block font-semibold">{title}</span>
                  <span className="block text-sm text-brand-100/80">{text}</span>
                </span>
              </li>
            ))}
          </ul>
        </div>

        <p className="relative text-sm text-brand-100/60">
          Projet d’apprentissage — toutes les données sont fictives.
        </p>
      </aside>

      <main className="flex items-center justify-center bg-[radial-gradient(40rem_30rem_at_50%_-10%,var(--color-brand-100),transparent_70%)] px-4 py-12 sm:px-8">
        <div className="w-full max-w-sm animate-fade-in">
          <Logo className="mb-10 lg:hidden" />

          <h1 className="text-2xl font-semibold tracking-tight text-slate-900">
            Connexion
          </h1>
          <p className="mt-2 text-sm text-slate-500">
            Connectez-vous avec votre compte CliniFlow pour accéder à votre espace.
          </p>

          {sessionExpired && (
            <Alert tone="warning" role="status" className="mt-6">
              Votre session a expiré après une période d'inactivité. Reconnectez-vous.
            </Alert>
          )}

          <div className="mt-8">
            <LoginForm onSuccess={() => navigate('/', { replace: true })} />
          </div>
        </div>
      </main>
    </div>
  )
}
