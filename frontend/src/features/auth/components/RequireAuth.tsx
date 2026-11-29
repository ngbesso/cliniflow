import { LoaderCircle } from 'lucide-react'
import type { ReactNode } from 'react'
import { Navigate } from 'react-router'
import { useCurrentUser } from '../hooks/useCurrentUser'

type Props = {
  children: ReactNode
}

export function RequireAuth({ children }: Props) {
  const { data: user, isPending } = useCurrentUser()

  if (isPending) {
    return (
      <p className="flex min-h-screen items-center justify-center gap-2 text-slate-500">
        <LoaderCircle aria-hidden="true" className="size-5 animate-spin text-brand-600" />
        Chargement…
      </p>
    )
  }

  if (!user) {
    return <Navigate to="/login" replace />
  }

  return children
}
