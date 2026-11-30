import { render, screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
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
}

describe('TriageResult', () => {
  it('shows the previous measurements', () => {
    render(
      <TriageResult
        triage={revised}
        patientName="Julie Tremblay"
        onRevise={vi.fn()}
        onNext={vi.fn()}
      />,
    )

    const history = screen.getByRole('list', { name: 'Mesures précédentes' })
    expect(within(history).getByText('P5')).toBeInTheDocument()
    expect(within(history).getByText('Non urgent')).toBeInTheDocument()
    expect(within(history).getByText(/douleur 0\/10/)).toBeInTheDocument()
  })

  it('offers to correct a triage in progress', async () => {
    const onRevise = vi.fn()
    render(
      <TriageResult
        triage={revised}
        patientName="Julie Tremblay"
        onRevise={onRevise}
        onNext={vi.fn()}
      />,
    )

    await userEvent
      .setup()
      .click(screen.getByRole('button', { name: 'Corriger les signes vitaux' }))

    expect(onRevise).toHaveBeenCalled()
  })

  it('does not offer to correct a validated triage', () => {
    render(
      <TriageResult
        triage={{ ...revised, status: 'validated' }}
        patientName="Julie Tremblay"
        onRevise={vi.fn()}
        onNext={vi.fn()}
      />,
    )

    expect(
      screen.queryByRole('button', { name: 'Corriger les signes vitaux' }),
    ).not.toBeInTheDocument()
  })
})
