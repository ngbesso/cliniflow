import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { http, HttpResponse } from 'msw'
import { MemoryRouter } from 'react-router'
import { describe, expect, it } from 'vitest'
import { renderWithProviders } from '../../../test/renderWithProviders'
import { server } from '../../../test/server'
import { TriagePage } from './TriagePage'

const julie = {
  id: 'aaaaaaaa-0000-4000-8000-000000000001',
  lastName: 'Tremblay',
  firstName: 'Julie',
  birthDate: '1985-12-01',
}

describe('TriagePage', () => {
  it('lets the nurse pick a patient, then shows the priority and its reasons', async () => {
    server.use(
      http.get('*/api/patients', () =>
        HttpResponse.json({ data: [julie], meta: { exactMatch: false } }),
      ),
      http.post('*/api/patients/:id/triages', () =>
        HttpResponse.json(
          {
            data: {
              id: 't1',
              patientId: julie.id,
              nurseId: 1,
              priority: 3,
              priorityLabel: 'Urgent',
              targetMinutes: 30,
              reasons: ['Douleur 6/10 → P3'],
              vitals: {
                spo2: 98,
                heartRate: 80,
                respiratoryRate: 16,
                systolicBloodPressure: 120,
                temperature: 37,
                pain: 6,
                consciousness: 'alert',
              },
              symptoms: [],
              measuredBy: 1,
              measuredAt: '2026-11-30T10:15:00-05:00',
              history: [],
              status: 'in_progress',
              recordedAt: '2026-11-30T10:15:00-05:00',
              validatedBy: null,
              validatedAt: null,
            },
          },
          { status: 201 },
        ),
      ),
    )
    renderWithProviders(
      <MemoryRouter>
        <TriagePage />
      </MemoryRouter>,
    )
    const user = userEvent.setup()

    await user.type(screen.getByLabelText('Patient à trier'), 'trem')
    await user.click(await screen.findByRole('button', { name: 'Trier Julie Tremblay' }))

    expect(screen.getByText('Tremblay, Julie')).toBeInTheDocument()

    for (const [label, value] of [
      ['SpO2', '98'],
      ['Fréquence cardiaque', '80'],
      ['Fréquence respiratoire', '16'],
      ['Tension systolique', '120'],
      ['Température', '37'],
      ['Douleur (0 à 10)', '6'],
    ]) {
      await user.type(screen.getByLabelText(label), value)
    }
    await user.click(screen.getByRole('button', { name: 'Enregistrer le triage' }))

    expect(await screen.findByText('Priorité 3 : Urgent')).toBeInTheDocument()
    expect(screen.getByText('• Douleur 6/10 → P3')).toBeInTheDocument()
    expect(screen.getByText('Prise en charge sous 30 min')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: 'Trier un autre patient' }))
    expect(screen.getByLabelText('Patient à trier')).toBeInTheDocument()
  })
})
