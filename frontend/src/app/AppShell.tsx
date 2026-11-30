import { LayoutDashboard, Menu, X } from 'lucide-react'
import { useState } from 'react'
import { NavLink, Outlet } from 'react-router'
import { LogoutButton } from '../features/auth/components/LogoutButton'
import { useCurrentUser } from '../features/auth/hooks/useCurrentUser'
import { useIdleLogout } from '../features/auth/hooks/useIdleLogout'
import { MainMenu } from '../features/home/components/MainMenu'
import { Avatar } from '../shared/ui/Avatar'
import { cn } from '../shared/ui/cn'
import { Logo } from '../shared/ui/Logo'

export function AppShell() {
  const { data: user } = useCurrentUser()
  const [menuOpen, setMenuOpen] = useState(false)
  useIdleLogout()

  if (!user) {
    return null
  }

  const closeMenu = () => setMenuOpen(false)

  return (
    <div className="min-h-screen">
      {/* Barre du haut, sur mobile seulement */}
      <header className="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200/70 bg-white/80 px-4 py-3 backdrop-blur-lg lg:hidden">
        <Logo />
        <button
          type="button"
          onClick={() => setMenuOpen(true)}
          aria-label="Ouvrir le menu"
          aria-expanded={menuOpen}
          aria-controls="sidebar"
          className="rounded-xl p-2 text-slate-600 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand-600"
        >
          <Menu aria-hidden="true" className="size-5" />
        </button>
      </header>

      {menuOpen && (
        <div
          aria-hidden="true"
          onClick={closeMenu}
          className="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden"
        />
      )}

      <aside
        id="sidebar"
        className={cn(
          'fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200/70 bg-white transition-transform duration-200 lg:translate-x-0',
          menuOpen ? 'translate-x-0 shadow-lift' : '-translate-x-full',
        )}
      >
        <div className="flex items-center justify-between px-6 pt-6 pb-8">
          <Logo />
          <button
            type="button"
            onClick={closeMenu}
            aria-label="Fermer le menu"
            className="rounded-xl p-2 text-slate-500 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-brand-600 lg:hidden"
          >
            <X aria-hidden="true" className="size-5" />
          </button>
        </div>

        <div className="flex-1 space-y-6 overflow-y-auto px-3">
          <NavLink
            to="/"
            end
            onClick={closeMenu}
            className={({ isActive }) =>
              cn(
                'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition duration-150',
                'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
                isActive
                  ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-100'
                  : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
              )
            }
          >
            <LayoutDashboard aria-hidden="true" className="size-4.5 shrink-0" />
            Tableau de bord
          </NavLink>

          <MainMenu user={user} onNavigate={closeMenu} />
        </div>

        <div className="m-3 rounded-2xl bg-slate-50 p-3 ring-1 ring-slate-200/70">
          <div className="flex items-center gap-3">
            <Avatar name={user.name} />
            <div className="min-w-0">
              <p className="truncate text-sm font-semibold text-slate-900">{user.name}</p>
              <p className="truncate text-xs text-slate-500">{user.roleLabel}</p>
            </div>
          </div>
          <LogoutButton className="mt-3 w-full justify-center" />
        </div>
      </aside>

      <div className="lg:pl-72">
        <main className="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
          <Outlet />
        </main>
      </div>
    </div>
  )
}
