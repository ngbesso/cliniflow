import { Link } from 'react-router'
import type { Ability, User } from '../../auth/api/authApi'

type MenuItem = {
  label: string
  to: string
  ability: Ability
}

// Simple confort d'affichage : le serveur refuse de toute façon (403)
// ce que le rôle n'a pas le droit de faire.
const menuItems: MenuItem[] = [
  {
    label: 'Enregistrer un patient',
    to: '/patients/nouveau',
    ability: 'register-patient',
  },
  { label: 'Triage', to: '/triage', ability: 'perform-triage' },
  { label: "File d'attente", to: '/file-attente', ability: 'take-charge-of-patient' },
  { label: 'Résultats de laboratoire', to: '/resultats', ability: 'view-lab-results' },
  { label: 'Comptes', to: '/comptes', ability: 'manage-accounts' },
  { label: "Journal d'audit", to: '/audit', ability: 'view-audit-log' },
]

type Props = {
  user: Pick<User, 'abilities'>
}

export function MainMenu({ user }: Props) {
  const items = menuItems.filter((item) => user.abilities.includes(item.ability))

  if (items.length === 0) {
    return null
  }

  return (
    <nav aria-label="Menu principal">
      <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        {items.map((item) => (
          <li key={item.to}>
            <Link
              to={item.to}
              className="block rounded-xl bg-white p-4 font-medium text-slate-800 shadow-sm ring-1 ring-slate-200 hover:ring-teal-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700"
            >
              {item.label}
            </Link>
          </li>
        ))}
      </ul>
    </nav>
  )
}
