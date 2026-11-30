import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { describe, expect, it, vi } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import type { Triage } from '../api/triageApi'
import { TriageResult } from './TriageResult'

const vitals = {
  spo2: 98,
  heartRate: 80,
  respiratoryRate: 16,
  systolicBloodPressure: 120,
  temperature: 37,
  pain: 6,
  consciousness: 'alert' as const,
}

const revised: Triage = {
  id: 't1',
  patientId: 'p1',
  nurseId: 1,
  priority: 3,
  priorityLabel: 'Urgent',
  targetMinutes: 30,
  reasons: ['Douleur 6/10 → P3'],
  vitals,
  symptoms: [],
  measuredBy: 2,
  measuredAt: '2026-11-30T15:40:00Z',
  history: [
    {
      priority: 5,
      priorityLabel: 'Non urgent',
      reasons: [],
      vitals: { ...vitals, pain: 0 },
      symptoms: [],
      measuredBy: 1,
      measuredAt: '2026-11-30T15:15:00Z',
    },
  ],
  status: 'in_progress',
  recordedAt: '2026-11-30T15:15:00Z',
  validatedBy: null,
  validatedAt: null,
}

const validated: Triage = {
  ...revised,
  status: 'validated',
  validatedBy: 1,
  validatedAt: '2026-11-30T15:45:00Z',
}

function renderResult(
  props: Partial<{
    triage: Triage
    onRevise: () => void
    onValidated: (triage: Triage) => void
  }> = {},
) {
  renderWithProviders(
    <TriageResult
      triage={props.triage ?? revised}
      patientName="Julie Tremblay"
      onRevise={props.onRevise ?? vi.fn()}
      onValidated={props.onValidated ?? vi.fn()}
      onNext={vi.fn()}
    />,
  )
}

describe('TriageResult', () => {
  it('shows the previous measurements', () => {
    renderResult()

    const history = screen.getByRole('list', { name: 'Mesures précédentes' })
    expect(within(history).getByText('P5')).toBeInTheDocument()
    expect(within(history).getByText('Non urgent')).toBeInTheDocument()
    expect(within(history).getByText(/douleur 0\/10/)).toBeInTheDocument()
  })

  it('offers to correct a triage in progress', async () => {
    const onRevise = vi.fn()
    renderResult({ onRevise })

    await userEvent
      .setup()
      .click(screen.getByRole('button', { name: 'Corriger les signes vitaux' }))

    expect(onRevise).toHaveBeenCalled()
  })

  it('validates the triage', async () => {
    let calledFor: string | null = null
    server.use(
      http.post('*/api/triages/:id/validate', ({ params }) => {
        calledFor = String(params.id)
        return HttpResponse.json({ data: validated })
      }),
    )
    const onValidated = vi.fn()
    renderResult({ onValidated })

    await userEvent
      .setup()
      .click(screen.getByRole('button', { name: 'Valider le triage' }))

    await vi.waitFor(() => expect(onValidated).toHaveBeenCalledWith(validated))
    expect(calledFor).toBe('t1')
  })

  it('explains a refused validation', async () => {
    server.use(
      http.post('*/api/triages/:id/validate', () =>
        HttpResponse.json({ message: 'Ce triage est déjà validé.' }, { status: 422 }),
      ),
    )
    renderResult()

    await userEvent
      .setup()
      .click(screen.getByRole('button', { name: 'Valider le triage' }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Ce triage est déjà validé.',
    )
  })

  it('shows that a validated triage is in the queue and can no longer change', () => {
    renderResult({ triage: validated })

    expect(
      screen.getByText(/le patient est dans la file d’attente des médecins/),
    ).toBeInTheDocument()
    expect(
      screen.queryByRole('button', { name: 'Valider le triage' }),
    ).not.toBeInTheDocument()
    expect(
      screen.queryByRole('button', { name: 'Corriger les signes vitaux' }),
    ).not.toBeInTheDocument()
  })
})
