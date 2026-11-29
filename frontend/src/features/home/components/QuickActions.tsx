import { ArrowRight } from 'lucide-react'
import { Link } from 'react-router'
import type { User } from '../../auth/api/authApi'
import { navigationItemsFor } from '../navigation'

type Props = {
  user: Pick<User, 'abilities'>
}

export function QuickActions({ user }: Props) {
  const items = navigationItemsFor(user.abilities)

  if (items.length === 0) {
    return null
  }

  return (
    <section aria-labelledby="quick-actions-title">
      <h2 id="quick-actions-title" className="text-base font-semibold text-slate-900">
        Accès rapide
      </h2>
      <ul className="mt-4 grid gap-4 sm:grid-cols-2">
        {items.map(({ to, label, description, icon: Icon }) => (
          <li key={to}>
            <Link
              to={to}
              className="group flex h-full flex-col rounded-2xl bg-white p-5 shadow-soft ring-1 ring-slate-200/70 transition duration-200 hover:-translate-y-0.5 hover:shadow-lift hover:ring-brand-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
              <span className="flex items-start justify-between">
                <span className="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-brand-100 transition group-hover:bg-brand-600 group-hover:text-white">
                  <Icon aria-hidden="true" className="size-5" />
                </span>
                <ArrowRight
                  aria-hidden="true"
                  className="size-4.5 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-brand-600"
                />
              </span>
              <span className="mt-4 font-semibold text-slate-900">{label}</span>
              <span className="mt-1 text-sm text-slate-500">{description}</span>
            </Link>
          </li>
        ))}
      </ul>
    </section>
  )
}
