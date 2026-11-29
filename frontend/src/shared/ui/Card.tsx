import type { HTMLAttributes } from 'react'
import { cn } from './cn'

export function Card({ className, ...props }: HTMLAttributes<HTMLElement>) {
  return (
    <section
      className={cn(
        'rounded-2xl bg-white shadow-soft ring-1 ring-slate-200/70',
        className,
      )}
      {...props}
    />
  )
}
