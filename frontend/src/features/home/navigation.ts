import {
  Activity,
  FlaskConical,
  ListOrdered,
  ScrollText,
  Search,
  Stethoscope,
  UserCog,
  UserPlus,
  type LucideIcon,
} from 'lucide-react'
import type { Ability } from '../auth/api/authApi'

export type NavigationItem = {
  label: string
  description: string
  to: string
  ability: Ability
  icon: LucideIcon
}

// Simple confort d'affichage : le serveur refuse de toute façon (403)
// ce que le rôle n'a pas le droit de faire.
export const navigationItems: NavigationItem[] = [
  {
    label: 'Rechercher un patient',
    description: 'Retrouver un dossier par nom ou par NAM.',
    to: '/patients',
    ability: 'search-patients',
    icon: Search,
  },
  {
    label: 'Enregistrer un patient',
    description: "Ouvrir le dossier d'un patient qui arrive à l'urgence.",
    to: '/patients/nouveau',
    ability: 'register-patient',
    icon: UserPlus,
  },
  {
    label: 'Triage',
    description: 'Saisir les signes vitaux et attribuer une priorité.',
    to: '/triage',
    ability: 'perform-triage',
    icon: Activity,
  },
  {
    label: "File d'attente",
    description: 'Voir les patients à prendre en charge, par priorité.',
    to: '/file-attente',
    ability: 'view-queue',
    icon: ListOrdered,
  },
  {
    label: 'Mes patients',
    description: 'Retrouver les patients que vous avez pris en charge.',
    to: '/mes-patients',
    ability: 'take-charge-of-patient',
    icon: Stethoscope,
  },
  {
    label: 'Résultats de laboratoire',
    description: 'Consulter les résultats et les valeurs hors norme.',
    to: '/resultats',
    ability: 'view-lab-results',
    icon: FlaskConical,
  },
  {
    label: 'Comptes',
    description: 'Créer les comptes du personnel et attribuer les rôles.',
    to: '/comptes',
    ability: 'manage-accounts',
    icon: UserCog,
  },
  {
    label: "Journal d'audit",
    description: 'Savoir qui a consulté quel dossier, et quand.',
    to: '/audit',
    ability: 'view-audit-log',
    icon: ScrollText,
  },
]

export function navigationItemsFor(abilities: readonly Ability[]): NavigationItem[] {
  return navigationItems.filter((item) => abilities.includes(item.ability))
}
