import { HeartPulse } from 'lucide-react'
import { cn } from './cn'

type Props = {
  inverted?: boolean
  className?: string
}

export function Logo({ inverted = false, className }: Props) {
  return (
    <span className={cn('inline-flex items-center gap-2.5', className)}>
      <span
        aria-hidden="true"
        className={cn(
          'flex size-9 items-center justify-center rounded-xl',
          inverted
            ? 'bg-white/15 text-white ring-1 ring-white/25 backdrop-blur'
            : 'bg-linear-to-br from-brand-500 to-brand-700 text-white shadow-glow',
        )}
      >
        <HeartPulse className="size-5" strokeWidth={2.25} />
      </span>
      <span
        className={cn(
          'text-lg font-semibold tracking-tight',
          inverted ? 'text-white' : 'text-slate-900',
        )}
      >
        Clini<span className={inverted ? 'text-brand-200' : 'text-brand-600'}>Flow</span>
      </span>
    </span>
  )
}
