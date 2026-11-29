import { LogOut } from 'lucide-react'
import { useNavigate } from 'react-router'
import { cn } from '../../../shared/ui/cn'
import { useLogout } from '../hooks/useLogout'

type Props = {
  className?: string
}

export function LogoutButton({ className }: Props) {
  const navigate = useNavigate()
  const logoutMutation = useLogout()

  return (
    <button
      type="button"
      onClick={() =>
        logoutMutation.mutate(undefined, {
          onSuccess: () => navigate('/login', { replace: true }),
        })
      }
      disabled={logoutMutation.isPending}
      className={cn(
        'inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-red-50 hover:text-red-700',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-60',
        className,
      )}
    >
      <LogOut aria-hidden="true" className="size-4" />
      {logoutMutation.isPending ? 'Déconnexion…' : 'Déconnexion'}
    </button>
  )
}
