import type { InputHTMLAttributes, ReactNode, Ref } from 'react'
import { cn } from './cn'

type Props = InputHTMLAttributes<HTMLInputElement> & {
  id: string
  label: string
  error?: string
  hint?: string
  icon?: ReactNode
  ref?: Ref<HTMLInputElement>
}

export function TextField({
  id,
  label,
  error,
  hint,
  icon,
  className,
  ref,
  ...inputProps
}: Props) {
  const describedBy = [hint && `${id}-hint`, error && `${id}-error`]
    .filter(Boolean)
    .join(' ')

  return (
    <div className={className}>
      <label htmlFor={id} className="block text-sm font-medium text-slate-700">
        {label}
      </label>
      <div className="relative mt-1.5">
        {icon && (
          <span
            aria-hidden="true"
            className={cn(
              'pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 [&>svg]:size-4.5',
              error ? 'text-red-500' : 'text-slate-400',
            )}
          >
            {icon}
          </span>
        )}
        <input
          ref={ref}
          id={id}
          aria-invalid={error ? true : undefined}
          aria-describedby={describedBy || undefined}
          className={cn(
            'block w-full rounded-xl border bg-white py-2.5 text-slate-900 shadow-xs transition duration-150 placeholder:text-slate-400',
            'focus:ring-4 focus:outline-none',
            icon ? 'pr-3.5 pl-10' : 'px-3.5',
            error
              ? 'border-red-400 focus:border-red-500 focus:ring-red-100'
              : 'border-slate-200 hover:border-slate-300 focus:border-brand-500 focus:ring-brand-100',
          )}
          {...inputProps}
        />
      </div>
      {hint && !error && (
        <p id={`${id}-hint`} className="mt-1.5 text-sm text-slate-500">
          {hint}
        </p>
      )}
      {error && (
        <p id={`${id}-error`} className="mt-1.5 text-sm font-medium text-red-600">
          {error}
        </p>
      )}
    </div>
  )
}
