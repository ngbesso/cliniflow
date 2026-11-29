import { NavLink } from 'react-router'
import type { User } from '../../auth/api/authApi'
import { cn } from '../../../shared/ui/cn'
import { navigationItemsFor } from '../navigation'

type Props = {
  user: Pick<User, 'abilities'>
  onNavigate?: () => void
}

export function MainMenu({ user, onNavigate }: Props) {
  const items = navigationItemsFor(user.abilities)

  if (items.length === 0) {
    return null
  }

  return (
    <nav aria-label="Menu principal">
      <p className="px-3 pb-2 text-xs font-semibold tracking-wider text-slate-400 uppercase">
        Fonctions
      </p>
      <ul className="space-y-1">
        {items.map(({ to, label, icon: Icon }) => (
          <li key={to}>
            <NavLink
              to={to}
              onClick={onNavigate}
              className={({ isActive }) =>
                cn(
                  'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition duration-150',
                  'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
                  isActive
                    ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-100'
                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                )
              }
            >
              <Icon
                aria-hidden="true"
                className="size-4.5 shrink-0 text-slate-400 transition group-hover:text-brand-600 group-aria-[current=page]:text-brand-600"
              />
              {label}
            </NavLink>
          </li>
        ))}
      </ul>
    </nav>
  )
}
