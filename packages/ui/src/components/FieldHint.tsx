import {
  useId,
  useLayoutEffect,
  useRef,
  useState,
  type ReactNode,
} from 'react'
import { createPortal } from 'react-dom'

export function FieldHint({
  text,
  subject,
}: {
  text: string
  subject: string
}) {
  const triggerRef = useRef<HTMLButtonElement>(null)
  const [open, setOpen] = useState(false)
  const id = useId()

  return (
    <span className="inline-flex">
      <button
        ref={triggerRef}
        type="button"
        aria-label={`About ${subject}`}
        aria-describedby={open ? id : undefined}
        onMouseEnter={() => setOpen(true)}
        onMouseLeave={() => {
          if (document.activeElement !== triggerRef.current) setOpen(false)
        }}
        onFocus={() => setOpen(true)}
        onBlur={() => setOpen(false)}
        className="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-slate-600 text-[10px] font-semibold leading-none text-slate-400 hover:border-accent hover:text-accent focus:border-accent focus:text-accent focus:outline-none"
      >
        ?
      </button>
      {open && triggerRef.current && (
        <FloatingTooltip id={id} text={text} anchor={triggerRef.current} />
      )}
    </span>
  )
}

export function HintedField({
  text,
  children,
}: {
  text: string
  children: ReactNode
}) {
  const wrapRef = useRef<HTMLDivElement>(null)
  const [open, setOpen] = useState(false)

  return (
    <div
      ref={wrapRef}
      onMouseEnter={() => setOpen(true)}
      onMouseLeave={(event) => {
        if (!event.currentTarget.contains(document.activeElement)) setOpen(false)
      }}
      onFocusCapture={() => setOpen(true)}
      onBlurCapture={(event) => {
        if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
          setOpen(false)
        }
      }}
    >
      {children}
      {open && wrapRef.current && (
        <FloatingTooltip
          text={text}
          anchor={
            (wrapRef.current.querySelector('[data-tooltip-anchor]') as HTMLElement | null) ??
            wrapRef.current
          }
        />
      )}
    </div>
  )
}

function FloatingTooltip({
  id,
  text,
  anchor,
}: {
  id?: string
  text: string
  anchor: HTMLElement
}) {
  const bubbleRef = useRef<HTMLDivElement>(null)
  const [box, setBox] = useState<{
    top: number
    left: number
    caretTop: number
    caretLeft: number
  } | null>(null)

  useLayoutEffect(() => {
    const bubble = bubbleRef.current
    if (!bubble) return

    const place = () => {
      const trigger = anchor.getBoundingClientRect()
      const size = bubble.getBoundingClientRect()
      const gap = 10
      const pad = 10
      let left = trigger.right + gap
      let top = trigger.top + trigger.height / 2 - size.height / 2
      let side: 'right' | 'below' = 'right'

      if (left + size.width > window.innerWidth - pad) {
        side = 'below'
        left = trigger.left
        top = trigger.bottom + gap
      }

      top = Math.max(pad, Math.min(top, window.innerHeight - size.height - pad))
      left = Math.max(pad, Math.min(left, window.innerWidth - size.width - pad))

      const midY = trigger.top + trigger.height / 2 - top
      const midX = trigger.left + trigger.width / 2 - left
      let caretLeft = -4
      let caretTop = Math.max(10, Math.min(midY, size.height - 10)) - 4
      if (side === 'below') {
        caretTop = -4
        caretLeft = Math.max(10, Math.min(midX, size.width - 10)) - 4
      }

      setBox({ top, left, caretTop, caretLeft })
    }

    place()
    window.addEventListener('scroll', place, true)
    window.addEventListener('resize', place)
    return () => {
      window.removeEventListener('scroll', place, true)
      window.removeEventListener('resize', place)
    }
  }, [anchor, text])

  if (typeof document === 'undefined') return null

  return createPortal(
    <div
      ref={bubbleRef}
      id={id}
      role="tooltip"
      style={{
        position: 'fixed',
        top: box?.top ?? 0,
        left: box?.left ?? 0,
        zIndex: 9999,
        visibility: box ? 'visible' : 'hidden',
        display: 'inline-block',
        boxSizing: 'border-box',
        width: 'max-content',
        maxWidth: '18rem',
        padding: '8px 10px',
        borderRadius: 6,
        background: '#000',
        color: '#fff',
        fontSize: 11,
        fontWeight: 400,
        lineHeight: 1.4,
        textAlign: 'left',
        pointerEvents: 'none',
        filter: 'drop-shadow(0 8px 18px rgba(0, 0, 0, 0.45))',
      }}
    >
      {text}
      {box && (
        <span
          aria-hidden
          style={{
            position: 'absolute',
            top: box.caretTop,
            left: box.caretLeft,
            width: 8,
            height: 8,
            background: '#000',
            transform: 'rotate(45deg)',
          }}
        />
      )}
    </div>,
    document.body,
  )
}
