import { render, screen, within } from '@testing-library/react'
import { MemoryRouter } from 'react-router'
import { describe, expect, it } from 'vitest'
import type { Ability } from '../../auth/api/authApi'
import { MainMenu } from './MainMenu'

function renderMenu(abilities: Ability[]) {
  render(
    <MemoryRouter>
      <MainMenu user={{ abilities }} />
    </MemoryRouter>,
  )
}

function menuLabels(): string[] {
  const menu = screen.getByRole('navigation', { name: 'Menu principal' })

  return within(menu)
    .getAllByRole('link')
    .map((link) => link.textContent ?? '')
}

describe('MainMenu', () => {
  it('shows a nurse only patient registration and triage', () => {
    renderMenu(['register-patient', 'perform-triage'])

    expect(menuLabels()).toEqual(['Enregistrer un patient', 'Triage'])
  })

  it('shows a doctor the queue and lab results but not triage', () => {
    renderMenu([
      'register-patient',
      'view-queue',
      'take-charge-of-patient',
      'view-lab-results',
    ])

    expect(menuLabels()).toEqual([
      'Enregistrer un patient',
      "File d'attente",
      'Mes patients',
      'Résultats de laboratoire',
    ])
  })

  it('shows an administrator only accounts and the audit log', () => {
    renderMenu(['manage-accounts', 'view-audit-log'])

    expect(menuLabels()).toEqual(['Comptes', "Journal d'audit"])
  })

  it('renders nothing for a user without any ability', () => {
    renderMenu([])

    expect(screen.queryByRole('navigation')).not.toBeInTheDocument()
  })
})
