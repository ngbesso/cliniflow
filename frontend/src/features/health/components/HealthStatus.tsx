import { Server } from 'lucide-react'
import type { Health } from '../api/healthApi'
import { Card } from '../../../shared/ui/Card'
import { cn } from '../../../shared/ui/cn'

type CheckName = keyof Health['checks']

const labels: Record<CheckName, string> = {
  database: 'Base de données',
  redis: 'Redis',
}

type Props = {
  health: Health
}

export function HealthStatus({ health }: Props) {
  const checkNames = Object.keys(health.checks) as CheckName[]
  const isHealthy = health.status === 'ok'

  return (
    <Card aria-label="État du système" className="p-5">
      <div className="flex items-center gap-3">
        <span
          aria-hidden="true"
          className={cn(
            'flex size-10 items-center justify-center rounded-xl ring-1',
            isHealthy
              ? 'bg-emerald-50 text-emerald-600 ring-emerald-100'
              : 'bg-red-50 text-red-600 ring-red-100',
          )}
        >
          <Server className="size-5" />
        </span>
        <h2 className="font-semibold text-slate-900">
          {isHealthy ? 'Système opérationnel' : 'Système dégradé'}
        </h2>
      </div>
      <ul className="mt-4 divide-y divide-slate-100 text-sm">
        {checkNames.map((name) => {
          const isUp = health.checks[name] === 'ok'

          return (
            <li
              key={name}
              className={cn(
                'flex items-center py-2.5',
                isUp ? 'text-slate-600' : 'font-medium text-red-700',
              )}
            >
              <span aria-hidden="true" className="relative mr-3 flex size-2.5">
                {isUp && (
                  <span className="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-60" />
                )}
                <span
                  className={cn(
                    'relative inline-flex size-2.5 rounded-full',
                    isUp ? 'bg-emerald-500' : 'bg-red-600',
                  )}
                />
              </span>
              {labels[name]} : {isUp ? 'OK' : 'En panne'}
            </li>
          )
        })}
      </ul>
    </Card>
  )
}
