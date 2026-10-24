import { createContext, useContext, useState, type ReactNode } from 'react'

interface ActiveEntityContextType {
  selectedId: string
  setSelectedId: (id: string) => void
}

const ActiveEntityContext = createContext<ActiveEntityContextType | null>(null)

export function ActiveEntityProvider({ children }: { children: ReactNode }) {
  const [selectedId, setSelectedId] = useState('')
  
  return (
    <ActiveEntityContext.Provider value={{ selectedId, setSelectedId }}>
      {children}
    </ActiveEntityContext.Provider>
  )
}

export function useActiveEntityContext() {
  const context = useContext(ActiveEntityContext)
  if (!context) {
    throw new Error('useActiveEntityContext must be used within ActiveEntityProvider')
  }
  return context
}
