'use client'

import React, { createContext, useContext, useState, useEffect, ReactNode, useCallback } from 'react'

export interface User {
  id: number
  name: string
  email: string
  phone?: string
  address?: string
  city?: string
  pincode?: string
  status?: string
  vip_tier?: string
  total_orders?: number
  total_spent?: string
  created_at?: string
}

interface AuthContextType {
  user: User | null
  token: string | null
  isAuthenticated: boolean
  isLoading: boolean
  isAuthModalOpen: boolean
  authMode: 'signin' | 'signup'
  authPromptMessage: string
  openAuthModal: (mode?: 'signin' | 'signup', onSuccess?: () => void, promptMessage?: string) => void
  closeAuthModal: () => void
  login: (email: string, password: string) => Promise<{ success: boolean; error?: string }>
  register: (data: { name: string; email: string; password: string; phone?: string; address?: string }) => Promise<{ success: boolean; error?: string }>
  logout: () => void
  requireAuth: (callback: () => void, promptMessage?: string) => boolean
}

const AuthContext = createContext<AuthContextType | undefined>(undefined)

const STORAGE_KEY_USER = 'neomotors-auth-user'
const STORAGE_KEY_TOKEN = 'neomotors-auth-token'

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [token, setToken] = useState<string | null>(null)
  const [isLoading, setIsLoading] = useState(true)
  const [isAuthModalOpen, setIsAuthModalOpen] = useState(false)
  const [authMode, setAuthMode] = useState<'signin' | 'signup'>('signin')
  const [authPromptMessage, setAuthPromptMessage] = useState('')
  const [pendingCallback, setPendingCallback] = useState<(() => void) | null>(null)

  // Initialize auth state from localStorage on mount
  useEffect(() => {
    try {
      const storedUser = localStorage.getItem(STORAGE_KEY_USER)
      const storedToken = localStorage.getItem(STORAGE_KEY_TOKEN)
      if (storedUser && storedToken) {
        setUser(JSON.parse(storedUser))
        setToken(storedToken)
      }
    } catch (e) {
      console.warn('Failed to parse saved auth state')
    } finally {
      setIsLoading(false)
    }
  }, [])

  const openAuthModal = useCallback((mode: 'signin' | 'signup' = 'signin', onSuccess?: () => void, promptMessage = '') => {
    setAuthMode(mode)
    setAuthPromptMessage(promptMessage)
    if (onSuccess) {
      setPendingCallback(() => onSuccess)
    } else {
      setPendingCallback(null)
    }
    setIsAuthModalOpen(true)
  }, [])

  const closeAuthModal = useCallback(() => {
    setIsAuthModalOpen(false)
    setPendingCallback(null)
    setAuthPromptMessage('')
  }, [])

  const executePending = useCallback(() => {
    if (pendingCallback) {
      const cb = pendingCallback
      setPendingCallback(null)
      cb()
    }
  }, [pendingCallback])

  const login = async (email: string, password: string): Promise<{ success: boolean; error?: string }> => {
    try {
      const res = await fetch('/api/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email, password }),
      })
      const result = await res.json()

      if (result.success && result.data?.user) {
        const loggedUser = result.data.user
        const authToken = result.data.token || ''

        setUser(loggedUser)
        setToken(authToken)
        localStorage.setItem(STORAGE_KEY_USER, JSON.stringify(loggedUser))
        localStorage.setItem(STORAGE_KEY_TOKEN, authToken)

        closeAuthModal()
        executePending()

        return { success: true }
      }
      return { success: false, error: result.error || 'Invalid credentials' }
    } catch (err: any) {
      return { success: false, error: err?.message || 'Network error occurred. Please try again.' }
    }
  }

  const register = async (data: { name: string; email: string; password: string; phone?: string; address?: string }): Promise<{ success: boolean; error?: string }> => {
    try {
      const res = await fetch('/api/auth/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
      })
      const result = await res.json()

      if (result.success && result.data?.user) {
        const loggedUser = result.data.user
        const authToken = result.data.token || ''

        setUser(loggedUser)
        setToken(authToken)
        localStorage.setItem(STORAGE_KEY_USER, JSON.stringify(loggedUser))
        localStorage.setItem(STORAGE_KEY_TOKEN, authToken)

        closeAuthModal()
        executePending()

        return { success: true }
      }
      return { success: false, error: result.error || 'Registration failed' }
    } catch (err: any) {
      return { success: false, error: err?.message || 'Network error occurred. Please try again.' }
    }
  }

  const logout = useCallback(() => {
    setUser(null)
    setToken(null)
    try {
      localStorage.removeItem(STORAGE_KEY_USER)
      localStorage.removeItem(STORAGE_KEY_TOKEN)
    } catch {}
  }, [])

  /**
   * Helper to gate actions that require sign-in:
   * Returns true if user is logged in.
   * If not, opens Auth Modal and executes callback upon successful login!
   */
  const requireAuth = useCallback((callback: () => void, promptMessage = 'Please sign in or create an account to allocate this specimen and complete purchase.'): boolean => {
    if (user && token) {
      return true
    }
    openAuthModal('signin', callback, promptMessage)
    return false
  }, [user, token, openAuthModal])

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        isAuthenticated: Boolean(user && token),
        isLoading,
        isAuthModalOpen,
        authMode,
        authPromptMessage,
        openAuthModal,
        closeAuthModal,
        login,
        register,
        logout,
        requireAuth,
      }}
    >
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth() {
  const context = useContext(AuthContext)
  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider')
  }
  return context
}

