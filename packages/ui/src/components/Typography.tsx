import type { HTMLAttributes, ReactNode } from 'react'

interface TypographyProps extends HTMLAttributes<HTMLElement> {
  children: ReactNode
  className?: string
}

export function Heading({ children, className = '', ...props }: TypographyProps) {
  return (
    <h2
      className={`text-2xl font-bold text-white ${className}`}
      {...(props as HTMLAttributes<HTMLHeadingElement>)}
    >
      {children}
    </h2>
  )
}

export function Subheading({ children, className = '', ...props }: TypographyProps) {
  return (
    <h3
      className={`text-lg font-semibold text-white ${className}`}
      {...(props as HTMLAttributes<HTMLHeadingElement>)}
    >
      {children}
    </h3>
  )
}

export function Text({ children, className = '', ...props }: TypographyProps) {
  return (
    <p
      className={`text-sm text-slate-300 ${className}`}
      {...(props as HTMLAttributes<HTMLParagraphElement>)}
    >
      {children}
    </p>
  )
}

export function Label({ children, className = '', ...props }: TypographyProps) {
  return (
    <span
      className={`text-xs font-medium text-slate-400 ${className}`}
      {...(props as HTMLAttributes<HTMLSpanElement>)}
    >
      {children}
    </span>
  )
}
