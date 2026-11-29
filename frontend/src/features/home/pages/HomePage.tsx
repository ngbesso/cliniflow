import { CalendarDays } from 'lucide-react'
import { useState } from 'react'
import { useCurrentUser } from '../../auth/hooks/useCurrentUser'
import { HealthPanel } from '../../health/components/HealthPanel'
import { QuickActions } from '../components/QuickActions'

function greeting(hour: number): string {
  return hour < 5 || hour >= 18 ? 'Bonsoir' : 'Bonjour'
}

export function HomePage() {
  const { data: user } = useCurrentUser()
  const [now] = useState(() => new Date())

  if (!user) {
    return null
  }

  const today = new Intl.DateTimeFormat('fr-CA', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
  }).format(now)
  const firstName = user.name.split(' ')[0]

  return (
    <div className="space-y-8 animate-fade-in">
      <section className="relative overflow-hidden rounded-3xl bg-brand-950 px-6 py-8 text-white shadow-lift sm:px-10 sm:py-10">
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-[radial-gradient(40rem_20rem_at_0%_0%,var(--color-brand-600),transparent_65%),radial-gradient(30rem_20rem_at_100%_100%,var(--color-indigo-600),transparent_65%)] opacity-90"
        />
        <div className="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
          <div>
            <p className="inline-flex items-center gap-2 text-sm text-brand-100/80 first-letter:uppercase">
              <CalendarDays aria-hidden="true" className="size-4" />
              <span className="first-letter:uppercase">{today}</span>
            </p>
            <h1 className="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">
              {greeting(now.getHours())}, {firstName}
            </h1>
            <p className="mt-2 max-w-xl text-brand-100/80">
              Voici les fonctions accessibles à votre rôle.
            </p>
          </div>
          <span className="inline-flex w-fit items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-sm font-medium ring-1 ring-white/20 backdrop-blur">
            <span aria-hidden="true" className="size-2 rounded-full bg-emerald-400" />
            {user.roleLabel}
          </span>
        </div>
      </section>

      <div className="grid gap-8 lg:grid-cols-[1fr_20rem]">
        <QuickActions user={user} />
        <aside className="space-y-4">
          <h2 className="text-base font-semibold text-slate-900">Système</h2>
          <HealthPanel />
        </aside>
      </div>
    </div>
  )
}
