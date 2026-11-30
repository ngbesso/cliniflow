import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import { http, HttpResponse } from 'msw'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { server } from '../../../test/server'
import { QUEUE_REFRESH_MS, useWaitingQueue } from './useWaitingQueue'

function Queue() {
  useWaitingQueue()
  return null
}

describe('useWaitingQueue', () => {
  afterEach(() => vi.useRealTimers())

  it('refreshes the queue every 30 seconds', async () => {
    let calls = 0
    server.use(
      http.get('*/api/queue', () => {
        calls++
        return HttpResponse.json({ data: [], meta: { count: 0 } })
      }),
    )
    vi.useFakeTimers({
      toFake: ['setInterval', 'clearInterval', 'setTimeout', 'clearTimeout'],
      shouldAdvanceTime: true,
    })
    render(
      <QueryClientProvider client={new QueryClient()}>
        <Queue />
      </QueryClientProvider>,
    )

    await vi.waitFor(() => expect(calls).toBe(1))
    await vi.advanceTimersByTimeAsync(QUEUE_REFRESH_MS)
    await vi.waitFor(() => expect(calls).toBe(2))
    await vi.advanceTimersByTimeAsync(QUEUE_REFRESH_MS)
    await vi.waitFor(() => expect(calls).toBe(3))
  })
})
