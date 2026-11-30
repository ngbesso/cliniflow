import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { fireEvent, render } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { server } from '../../../test/server'
import { consumeSessionExpiredNotice } from '../session'
import { currentUserQueryKey } from './useCurrentUser'
import { IDLE_TIMEOUT_MS, useIdleLogout } from './useIdleLogout'

function Idle() {
  useIdleLogout()
  return null
}

function renderLoggedIn() {
  const queryClient = new QueryClient()
  queryClient.setQueryData(currentUserQueryKey, { id: 1, name: 'Julie' })
  render(
    <QueryClientProvider client={queryClient}>
      <Idle />
    </QueryClientProvider>,
  )
  return queryClient
}

describe('useIdleLogout', () => {
  let logoutCalls = 0

  beforeEach(() => {
    sessionStorage.clear()
    logoutCalls = 0
    server.use(
      http.post('*/api/logout', () => {
        logoutCalls++
        return new HttpResponse(null, { status: 204 })
      }),
    )
    vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval', 'Date'] })
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('logs out after 15 minutes without any activity', async () => {
    const queryClient = renderLoggedIn()

    vi.advanceTimersByTime(IDLE_TIMEOUT_MS + 15_000)

    await vi.waitFor(() =>
      expect(queryClient.getQueryData(currentUserQueryKey)).toBeNull(),
    )
    expect(logoutCalls).toBe(1)
    expect(consumeSessionExpiredNotice()).toBe(true)
  })

  it('stays logged in while the user is active', async () => {
    const queryClient = renderLoggedIn()

    vi.advanceTimersByTime(10 * 60 * 1000)
    fireEvent.keyDown(window, { key: 'a' })
    vi.advanceTimersByTime(10 * 60 * 1000)

    expect(queryClient.getQueryData(currentUserQueryKey)).toEqual({
      id: 1,
      name: 'Julie',
    })
    expect(logoutCalls).toBe(0)
  })

  it('logs out only once', async () => {
    const queryClient = renderLoggedIn()

    vi.advanceTimersByTime(IDLE_TIMEOUT_MS + 60_000)

    await vi.waitFor(() =>
      expect(queryClient.getQueryData(currentUserQueryKey)).toBeNull(),
    )
    expect(logoutCalls).toBe(1)
  })
})
