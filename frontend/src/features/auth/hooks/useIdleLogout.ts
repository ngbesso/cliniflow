import { useQueryClient } from '@tanstack/react-query'
import { useEffect, useRef } from 'react'
import { logout } from '../api/authApi'
import { handleSessionExpired } from '../session'

/** Même durée que la session côté serveur (SESSION_LIFETIME). */
export const IDLE_TIMEOUT_MS = 15 * 60 * 1000

const CHECK_EVERY_MS = 15 * 1000

const ACTIVITY_EVENTS = [
  'pointerdown',
  'pointermove',
  'keydown',
  'wheel',
  'touchstart',
] as const

/**
 * Déconnecte l'utilisateur après 15 minutes sans souris ni clavier.
 *
 * Nécessaire depuis la file d'attente : son rafraîchissement automatique
 * envoie des requêtes authentifiées qui prolongent la session côté serveur.
 * Sans ce garde-fou, un poste laissé ouvert resterait connecté indéfiniment.
 */
export function useIdleLogout(timeoutMs = IDLE_TIMEOUT_MS) {
  const queryClient = useQueryClient()
  const lastActivity = useRef(0)
  const loggingOut = useRef(false)

  useEffect(() => {
    lastActivity.current = Date.now()

    const markActive = () => {
      lastActivity.current = Date.now()
    }

    const logoutIfIdle = () => {
      if (loggingOut.current || Date.now() - lastActivity.current < timeoutMs) {
        return
      }

      loggingOut.current = true
      logout()
        .catch(() => undefined)
        .finally(() => handleSessionExpired(queryClient))
    }

    const onVisibilityChange = () => {
      if (document.visibilityState === 'visible') {
        logoutIfIdle()
      }
    }

    for (const event of ACTIVITY_EVENTS) {
      window.addEventListener(event, markActive, { passive: true })
    }
    document.addEventListener('visibilitychange', onVisibilityChange)
    const timer = window.setInterval(logoutIfIdle, CHECK_EVERY_MS)

    return () => {
      for (const event of ACTIVITY_EVENTS) {
        window.removeEventListener(event, markActive)
      }
      document.removeEventListener('visibilitychange', onVisibilityChange)
      window.clearInterval(timer)
    }
  }, [queryClient, timeoutMs])
}
