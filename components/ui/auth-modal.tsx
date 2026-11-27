'use client'

import React, { useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { X, Lock, Mail, User, Phone, ArrowRight, ShieldCheck, Sparkles, AlertCircle, Loader2 } from 'lucide-react'
import { useAuth } from '@/context/auth-context'

export function AuthModal() {
  const { isAuthModalOpen, closeAuthModal, authMode, openAuthModal, authPromptMessage, login, register } = useAuth()

  const [activeTab, setActiveTab] = useState<'signin' | 'signup'>(authMode)
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [name, setName] = useState('')
  const [phone, setPhone] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [isSubmitting, setIsSubmitting] = useState(false)

  // Sync activeTab when modal opens with specific mode
  React.useEffect(() => {
    setActiveTab(authMode)
    setError(null)
  }, [authMode, isAuthModalOpen])

  if (!isAuthModalOpen) return null

  const handleSignInSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)
    setIsSubmitting(true)

    const res = await login(email, password)
    setIsSubmitting(false)

    if (!res.success) {
      setError(res.error || 'Failed to sign in. Please verify your credentials.')
    }
  }

  const handleSignUpSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setError(null)

    if (!name.trim()) {
      setError('Please provide your full name.')
      return
    }
    if (!email.trim() || !email.includes('@')) {
      setError('Please enter a valid email address.')
      return
    }
    if (password.length < 6) {
      setError('Password must contain at least 6 characters.')
      return
    }

    setIsSubmitting(true)
    const res = await register({ name, email, password, phone })
    setIsSubmitting(false)

    if (!res.success) {
      setError(res.error || 'Registration failed. Please try again.')
    }
  }

  return (
    <AnimatePresence>
      <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
        {/* Backdrop */}
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          transition={{ duration: 0.25 }}
          className="fixed inset-0 bg-black/85 backdrop-blur-md"
          onClick={closeAuthModal}
        />

        {/* Modal Window */}
        <motion.div
          initial={{ opacity: 0, scale: 0.95, y: 16 }}
          animate={{ opacity: 1, scale: 1, y: 0 }}
          exit={{ opacity: 0, scale: 0.95, y: 16 }}
          transition={{ duration: 0.3, ease: [0.16, 1, 0.3, 1] }}
          className="relative w-full max-w-md rounded-3xl bg-gradient-to-b from-[#181216] via-[#120d10] to-[#0c090b] border border-white/15 p-6 sm:p-8 shadow-[0_0_50px_rgba(0,0,0,0.9)] z-10 text-[#f5f2eb] overflow-hidden"
        >
          {/* Ambient Glow */}
          <div className="absolute top-0 left-1/2 -translate-x-1/2 w-48 h-32 bg-[#8A1538]/25 rounded-full blur-3xl pointer-events-none" />

          {/* Close Button */}
          <button
            onClick={closeAuthModal}
            className="absolute top-5 right-5 p-2 rounded-full bg-white/5 hover:bg-white/10 text-white/60 hover:text-white transition-colors"
            aria-label="Close modal"
          >
            <X className="w-4 h-4" />
          </button>

          {/* Header Title */}
          <div className="text-center mb-6">
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/5 border border-white/10 text-[9.5px] font-mono tracking-widest text-[#ff99ac] font-bold uppercase mb-2">
              <Sparkles className="w-3 h-3 text-[#ff99ac]" />
              AUTHENTICATED COLLECTOR ACCESS
            </div>
            <h2 className="text-2xl sm:text-3xl font-extrabold uppercase font-[family-name:var(--font-heading)] text-white tracking-tight">
              {activeTab === 'signin' ? 'Welcome Back' : 'Join The Vault'}
            </h2>
            <p className="text-xs text-white/60 mt-1">
              {activeTab === 'signin'
                ? 'Sign in to access your collection vault and complete purchase.'
                : 'Create your collector profile to allocate serialized 1:64 editions.'}
            </p>
          </div>

          {/* Optional Prompt Message (e.g. required for purchase) */}
          {authPromptMessage && (
            <div className="mb-5 p-3 rounded-xl bg-[#8A1538]/20 border border-[#ff99ac]/30 flex items-start gap-2.5 text-xs text-white/90">
              <Lock className="w-4 h-4 text-[#ff99ac] shrink-0 mt-0.5" />
              <div className="leading-snug">
                <span className="font-bold text-[#ff99ac] block text-[10px] font-mono uppercase tracking-wider">
                  Purchase Authorization Required
                </span>
                <span>{authPromptMessage}</span>
              </div>
            </div>
          )}

          {/* Mode Switch Tabs */}
          <div className="grid grid-cols-2 p-1 rounded-xl bg-black/50 border border-white/10 mb-5">
            <button
              type="button"
              onClick={() => { setActiveTab('signin'); setError(null) }}
              className={`py-2 text-xs font-mono uppercase tracking-wider rounded-lg font-bold transition-all ${
                activeTab === 'signin'
                  ? 'bg-[#8A1538] text-white shadow-md'
                  : 'text-white/50 hover:text-white'
              }`}
            >
              Sign In
            </button>
            <button
              type="button"
              onClick={() => { setActiveTab('signup'); setError(null) }}
              className={`py-2 text-xs font-mono uppercase tracking-wider rounded-lg font-bold transition-all ${
                activeTab === 'signup'
                  ? 'bg-[#8A1538] text-white shadow-md'
                  : 'text-white/50 hover:text-white'
              }`}
            >
              Create Account
            </button>
          </div>

          {/* Error Banner */}
          {error && (
            <div className="mb-4 p-3 rounded-xl bg-red-950/60 border border-red-500/30 flex items-center gap-2 text-xs text-red-200">
              <AlertCircle className="w-4 h-4 text-red-400 shrink-0" />
              <span>{error}</span>
            </div>
          )}

          {/* Form */}
          {activeTab === 'signin' ? (
            <form onSubmit={handleSignInSubmit} className="space-y-4">
              <div>
                <label className="block text-[10px] font-mono uppercase tracking-wider text-white/60 mb-1.5">
                  Collector Email
                </label>
                <div className="relative">
                  <Mail className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-white/40" />
                  <input
                    type="email"
                    required
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="collector@neomotors.com"
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-xs text-white placeholder-white/30 focus:border-[#ff99ac]/60 focus:bg-white/10 outline-none transition-all"
                  />
                </div>
              </div>

              <div>
                <div className="flex justify-between items-center mb-1.5">
                  <label className="text-[10px] font-mono uppercase tracking-wider text-white/60">
                    Vault Password
                  </label>
                </div>
                <div className="relative">
                  <Lock className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-white/40" />
                  <input
                    type="password"
                    required
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="••••••••"
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-xs text-white placeholder-white/30 focus:border-[#ff99ac]/60 focus:bg-white/10 outline-none transition-all"
                  />
                </div>
              </div>

              <button
                type="submit"
                disabled={isSubmitting}
                className="w-full py-3 rounded-full bg-gradient-to-r from-[#8A1538] to-[#aa1c46] hover:from-[#aa1c46] hover:to-[#c42352] text-white font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg transition-all hover:scale-[1.02] active:scale-[0.98] disabled:opacity-50 cursor-pointer mt-2"
              >
                {isSubmitting ? (
                  <>
                    <Loader2 className="w-4 h-4 animate-spin" />
                    <span>Verifying Credentials...</span>
                  </>
                ) : (
                  <>
                    <span>Sign In & Continue</span>
                    <ArrowRight className="w-4 h-4 text-[#ff99ac]" />
                  </>
                )}
              </button>

              <p className="text-center text-[11px] text-white/50 pt-2 font-mono">
                Don&apos;t have a collector account?{' '}
                <button
                  type="button"
                  onClick={() => { setActiveTab('signup'); setError(null) }}
                  className="text-[#ff99ac] hover:underline font-bold"
                >
                  Create one now
                </button>
              </p>
            </form>
          ) : (
            <form onSubmit={handleSignUpSubmit} className="space-y-3.5">
              <div>
                <label className="block text-[10px] font-mono uppercase tracking-wider text-white/60 mb-1">
                  Full Name
                </label>
                <div className="relative">
                  <User className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-white/40" />
                  <input
                    type="text"
                    required
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    placeholder="Bruce Wayne"
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-xs text-white placeholder-white/30 focus:border-[#ff99ac]/60 focus:bg-white/10 outline-none transition-all"
                  />
                </div>
              </div>

              <div>
                <label className="block text-[10px] font-mono uppercase tracking-wider text-white/60 mb-1">
                  Email Address
                </label>
                <div className="relative">
                  <Mail className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-white/40" />
                  <input
                    type="email"
                    required
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="collector@neomotors.com"
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-xs text-white placeholder-white/30 focus:border-[#ff99ac]/60 focus:bg-white/10 outline-none transition-all"
                  />
                </div>
              </div>

              <div>
                <label className="block text-[10px] font-mono uppercase tracking-wider text-white/60 mb-1">
                  Phone (For Insured Dispatch)
                </label>
                <div className="relative">
                  <Phone className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-white/40" />
                  <input
                    type="tel"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    placeholder="+91 98765 43210"
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-xs text-white placeholder-white/30 focus:border-[#ff99ac]/60 focus:bg-white/10 outline-none transition-all"
                  />
                </div>
              </div>

              <div>
                <label className="block text-[10px] font-mono uppercase tracking-wider text-white/60 mb-1">
                  Set Vault Password (min. 6 characters)
                </label>
                <div className="relative">
                  <Lock className="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-white/40" />
                  <input
                    type="password"
                    required
                    minLength={6}
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="••••••••"
                    className="w-full pl-10 pr-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-xs text-white placeholder-white/30 focus:border-[#ff99ac]/60 focus:bg-white/10 outline-none transition-all"
                  />
                </div>
              </div>

              <button
                type="submit"
                disabled={isSubmitting}
                className="w-full py-3 rounded-full bg-gradient-to-r from-[#8A1538] to-[#aa1c46] hover:from-[#aa1c46] hover:to-[#c42352] text-white font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2 shadow-lg transition-all hover:scale-[1.02] active:scale-[0.98] disabled:opacity-50 cursor-pointer mt-2"
              >
                {isSubmitting ? (
                  <>
                    <Loader2 className="w-4 h-4 animate-spin" />
                    <span>Creating Vault Profile...</span>
                  </>
                ) : (
                  <>
                    <span>Create Account & Continue</span>
                    <ArrowRight className="w-4 h-4 text-[#ff99ac]" />
                  </>
                )}
              </button>

              <p className="text-center text-[11px] text-white/50 pt-2 font-mono">
                Already registered?{' '}
                <button
                  type="button"
                  onClick={() => { setActiveTab('signin'); setError(null) }}
                  className="text-[#ff99ac] hover:underline font-bold"
                >
                  Sign in here
                </button>
              </p>
            </form>
          )}

          {/* Footer Security Badges */}
          <div className="mt-5 pt-4 border-t border-white/10 flex items-center justify-center gap-4 text-[10px] font-mono text-white/40">
            <span className="flex items-center gap-1">
              <ShieldCheck className="w-3 h-3 text-[#ff99ac]" /> 256-Bit Encrypted
            </span>
            <span>•</span>
            <span>100% Authenticated</span>
          </div>
        </motion.div>
      </div>
    </AnimatePresence>
  )
}

