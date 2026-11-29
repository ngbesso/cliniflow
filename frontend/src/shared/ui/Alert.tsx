import { CircleAlert, CircleCheck, Info, TriangleAlert } from 'lucide-react'
import type { ReactNode } from 'react'
import { cn } from './cn'

type Tone = 'danger' | 'warning' | 'success' | 'info'

type Props = {
  tone: Tone
  role?: 'alert' | 'status'
  title?: string
  children: ReactNode
  className?: string
}

const tones: Record<Tone, { box: string; icon: ReactNode }> = {
  danger: {
    box: 'bg-red-50 text-red-900 ring-red-200',
    icon: <CircleAlert className="text-red-600" />,
  },
  warning: {
    box: 'bg-amber-50 text-amber-950 ring-amber-200',
    icon: <TriangleAlert className="text-amber-600" />,
  },
  success: {
    box: 'bg-emerald-50 text-emerald-950 ring-emerald-200',
    icon: <CircleCheck className="text-emerald-600" />,
  },
  info: {
    box: 'bg-brand-50 text-brand-950 ring-brand-200',
    icon: <Info className="text-brand-600" />,
  },
}

export function Alert({ tone, role, title, children, className }: Props) {
  return (
    <div
      role={role}
      className={cn(
        'flex gap-3 rounded-xl px-4 py-3 text-sm ring-1 animate-fade-in',
        tones[tone].box,
        className,
      )}
    >
      <span aria-hidden="true" className="mt-0.5 shrink-0 [&>svg]:size-4.5">
        {tones[tone].icon}
      </span>
      <div className="min-w-0 flex-1">
        {title && <p className="font-semibold">{title}</p>}
        {children}
      </div>
    </div>
  )
}
