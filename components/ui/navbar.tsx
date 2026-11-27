'use client'

import React, { useState } from 'react'
import Link from 'next/link'
import { usePathname } from 'next/navigation'
import { Search, Heart, ShoppingBag, Menu, X, ArrowRight, UserRound, LogOut } from 'lucide-react'
import { motion, AnimatePresence } from 'framer-motion'
import { useStore } from '@/context/store-context'
import { useAuth } from '@/context/auth-context'

interface NavbarProps {
  isHero?: boolean
}

export function Navbar({ isHero = false }: NavbarProps) {
  const pathname = usePathname()
  const { cartCount, wishlist, setIsCartOpen, setIsSearchOpen } = useStore()
  const { user, isAuthenticated, openAuthModal, logout } = useAuth()
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false)
  const [userDropdownOpen, setUserDropdownOpen] = useState(false)

  const navLinks = [
    { label: 'Home', href: '/' },
    { label: 'Vault', href: '/#vault' },
    { label: 'Categories', href: '/categories' },
    { label: 'Catalog', href: '/catalog' },
    { label: 'Brands', href: '/brands' },
    { label: 'Philosophy', href: '/philosophy' },
    { label: 'Admin', href: '/admin' },
  ]

  const isActive = (href: string) => {
    if (href === '/') return pathname === '/'
    if (href.startsWith('/#')) return pathname === '/'
    return pathname.startsWith(href)
  }

  return (
    <>
      <header
        className={`w-full z-50 transition-colors ${
          isHero && !mobileMenuOpen
            ? 'absolute top-0 left-0'
            : isHero && mobileMenuOpen
            ? 'absolute top-0 left-0 bg-[#0c090b]/95 backdrop-blur-2xl border-b border-white/10 shadow-2xl'
            : 'sticky top-0 bg-[#0c090b]/90 backdrop-blur-xl border-b border-white/10 shadow-lg'
        }`}
      >
        <div className="max-w-[1400px] mx-auto px-3 sm:px-6 md:px-10 h-16 sm:h-20 flex items-center justify-between gap-2">
          {/* Brand Logo - Guaranteed crisp white with neon accent */}
          <Link href="/" className="flex items-center tracking-tighter select-none shrink-0 text-white hover:opacity-90 transition-opacity">
            <span className="font-extrabold text-base sm:text-xl md:text-2xl text-white tracking-wider sm:tracking-widest font-[family-name:var(--font-heading)]">
              NEO<span className="text-[#ff99ac] px-0.5">/</span>MOTORS
            </span>
          </Link>

          {/* Desktop Nav Links */}
          <nav className="hidden lg:flex items-center gap-8 font-mono text-xs uppercase tracking-[0.16em]">
            {navLinks.map((link) => {
              const active = isActive(link.href)
              return (
                <Link
                  key={link.label}
                  href={link.href}
                  className={`relative py-1 transition-colors ${
                    active ? 'text-[#ff99ac] font-bold' : 'text-white/70 hover:text-white'
                  }`}
                >
                  {link.label}
                  {active && (
                    <motion.div
                      layoutId="activeNavIndicator"
                      className="absolute -bottom-1 left-0 right-0 h-[2px] bg-[#ff99ac] rounded-full"
                    />
                  )}
                </Link>
              )
            })}
          </nav>

          {/* Action Icons - Responsive and never pushed off mobile screen */}
          <div className="flex items-center gap-1.5 sm:gap-2.5 md:gap-3 shrink-0">
            {/* Search */}
            <button
              onClick={() => setIsSearchOpen(true)}
              aria-label="Search archive"
              className="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 flex items-center justify-center text-white/80 hover:text-white transition-all shrink-0"
            >
              <Search className="w-3.5 h-3.5 sm:w-4 sm:h-4" />
            </button>

            {/* Wishlist */}
            <Link
              href="/wishlist"
              aria-label={`Wishlist (${wishlist.length} saved)`}
              className="relative w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 flex items-center justify-center text-white/80 hover:text-white transition-all shrink-0"
            >
              <Heart className={`w-3.5 h-3.5 sm:w-4 sm:h-4 ${wishlist.length > 0 ? 'text-[#ff99ac] fill-[#ff99ac]' : ''}`} />
              {wishlist.length > 0 && (
                <span className="absolute -top-1 -right-1 w-3.5 h-3.5 sm:w-4 sm:h-4 rounded-full bg-[#8A1538] text-[8px] sm:text-[9px] font-mono font-bold text-white flex items-center justify-center border border-[#161214]">
                  {wishlist.length}
                </span>
              )}
            </Link>

            {/* Cart Button */}
            <button
              onClick={() => setIsCartOpen(true)}
              aria-label={`Cart with ${cartCount} items`}
              className="flex items-center gap-1 sm:gap-2 px-2 sm:px-3.5 h-8 sm:h-10 rounded-full bg-[#8A1538]/30 hover:bg-[#8A1538]/50 border border-[#ff99ac]/40 text-white transition-all shadow-[0_4px_16px_rgba(138,21,56,0.25)] shrink-0 cursor-pointer"
            >
              <ShoppingBag className="w-3.5 h-3.5 sm:w-4 sm:h-4 text-[#ff99ac]" />
              <span className="font-mono text-[11px] sm:text-xs font-bold tracking-wider">
                {String(cartCount).padStart(2, '0')}
              </span>
            </button>

            {/* User Profile / Sign In */}
            <div className="relative">
              {isAuthenticated && user ? (
                <div>
                  <button
                    onClick={() => setUserDropdownOpen(!userDropdownOpen)}
                    className="flex items-center gap-1.5 px-2.5 sm:px-3.5 h-8 sm:h-10 rounded-full bg-white/5 hover:bg-white/10 border border-[#ff99ac]/30 text-white transition-all text-xs font-mono cursor-pointer"
                    title={`Signed in as ${user.name}`}
                  >
                    <UserRound className="w-3.5 h-3.5 text-[#ff99ac]" />
                    <span className="hidden sm:inline font-bold truncate max-w-[90px]">
                      {user.name.split(' ')[0]}
                    </span>
                  </button>

                  <AnimatePresence>
                    {userDropdownOpen && (
                      <motion.div
                        initial={{ opacity: 0, y: 10, scale: 0.95 }}
                        animate={{ opacity: 1, y: 0, scale: 1 }}
                        exit={{ opacity: 0, y: 10, scale: 0.95 }}
                        transition={{ duration: 0.15 }}
                        className="absolute right-0 mt-2 w-56 rounded-2xl bg-[#141013] border border-white/15 p-2 shadow-2xl z-50 text-left font-mono"
                      >
                        <div className="px-3 py-2 border-b border-white/10 mb-1">
                          <p className="text-xs font-bold text-white truncate">{user.name}</p>
                          <p className="text-[10px] text-white/50 truncate">{user.email}</p>
                          <span className="inline-block mt-1 px-2 py-0.5 rounded-full bg-[#8A1538]/40 border border-[#ff99ac]/30 text-[9px] text-[#ff99ac] font-bold">
                            {user.vip_tier || 'Vault Member'}
                          </span>
                        </div>
                        <Link
                          href="/cart"
                          onClick={() => setUserDropdownOpen(false)}
                          className="flex items-center justify-between px-3 py-2 rounded-xl text-xs text-white/80 hover:text-white hover:bg-white/5 transition-colors"
                        >
                          <span>My Allocations</span>
                          <span className="text-[10px] text-[#ff99ac]">Cart ({cartCount})</span>
                        </Link>
                        <button
                          onClick={() => {
                            logout()
                            setUserDropdownOpen(false)
                          }}
                          className="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-xs text-red-400 hover:bg-red-950/40 transition-colors text-left cursor-pointer"
                        >
                          <LogOut className="w-3.5 h-3.5" />
                          <span>Sign Out</span>
                        </button>
                      </motion.div>
                    )}
                  </AnimatePresence>
                </div>
              ) : (
                <button
                  onClick={() => openAuthModal('signin')}
                  className="flex items-center gap-1.5 px-2.5 sm:px-3.5 h-8 sm:h-10 rounded-full bg-white/5 hover:bg-white/15 border border-white/10 text-white transition-all text-xs font-mono cursor-pointer"
                  title="Sign In to Neo / Motors"
                >
                  <UserRound className="w-3.5 h-3.5 text-white/60" />
                  <span className="hidden sm:inline font-bold text-[11px] uppercase tracking-wider text-white/90">
                    Sign In
                  </span>
                </button>
              )}
            </div>

            {/* Mobile Menu Trigger - High contrast & always visible on mobile */}
            <button
              onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
              className="lg:hidden w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-gradient-to-r from-[#8A1538] to-[#5C1422] hover:brightness-110 border border-[#ff99ac]/60 flex items-center justify-center text-white shrink-0 transition-all shadow-[0_0_12px_rgba(255,153,172,0.3)]"
              aria-label="Toggle mobile menu"
            >
              {mobileMenuOpen ? <X className="w-4 h-4 sm:w-5 sm:h-5 text-[#ff99ac]" /> : <Menu className="w-4 h-4 sm:w-5 sm:h-5 text-white" />}
            </button>
          </div>
        </div>

        {/* Mobile Dropdown Menu with Quick Actions */}
        <AnimatePresence>
          {mobileMenuOpen && (
            <motion.div
              initial={{ opacity: 0, height: 0 }}
              animate={{ opacity: 1, height: 'auto' }}
              exit={{ opacity: 0, height: 0 }}
              transition={{ duration: 0.25, ease: 'easeInOut' }}
              className="lg:hidden bg-[#0c090b]/98 backdrop-blur-2xl border-b border-white/15 px-4 sm:px-6 py-5 space-y-4 max-h-[calc(100vh-4rem)] overflow-y-auto shadow-2xl"
            >
              {/* User Account Bar in Mobile Menu */}
              <div className="p-3 rounded-2xl bg-white/[0.04] border border-white/10 flex items-center justify-between">
                {isAuthenticated && user ? (
                  <div className="flex items-center justify-between w-full">
                    <div className="flex items-center gap-2.5">
                      <div className="w-8 h-8 rounded-full bg-[#8A1538]/40 border border-[#ff99ac]/40 flex items-center justify-center text-[#ff99ac]">
                        <UserRound className="w-4 h-4" />
                      </div>
                      <div className="text-left font-mono">
                        <p className="text-xs font-bold text-white">{user.name}</p>
                        <p className="text-[10px] text-white/50">{user.email}</p>
                      </div>
                    </div>
                    <button
                      onClick={() => {
                        logout()
                        setMobileMenuOpen(false)
                      }}
                      className="px-3 py-1.5 rounded-lg bg-red-950/40 border border-red-500/30 text-red-300 text-[11px] font-mono flex items-center gap-1"
                    >
                      <LogOut className="w-3 h-3" /> Sign Out
                    </button>
                  </div>
                ) : (
                  <button
                    onClick={() => {
                      setMobileMenuOpen(false)
                      openAuthModal('signin')
                    }}
                    className="w-full py-2.5 rounded-xl bg-gradient-to-r from-[#8A1538] to-[#aa1c46] text-white font-mono font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2"
                  >
                    <UserRound className="w-4 h-4" />
                    <span>Sign In / Create Account</span>
                  </button>
                )}
              </div>

              {/* Quick Action Pills inside Mobile Menu */}
              <div className="grid grid-cols-2 gap-2 pb-2 border-b border-white/10">
                <button
                  onClick={() => {
                    setMobileMenuOpen(false)
                    setIsSearchOpen(true)
                  }}
                  className="flex items-center justify-center gap-2 py-2 px-3 rounded-xl bg-white/5 border border-white/10 text-xs font-mono text-white/90 hover:bg-white/10 transition-colors"
                >
                  <Search className="w-3.5 h-3.5 text-[#ff99ac]" />
                  <span>Search</span>
                </button>
                <Link
                  href="/wishlist"
                  onClick={() => setMobileMenuOpen(false)}
                  className="flex items-center justify-center gap-2 py-2 px-3 rounded-xl bg-white/5 border border-white/10 text-xs font-mono text-white/90 hover:bg-white/10 transition-colors"
                >
                  <Heart className={`w-3.5 h-3.5 ${wishlist.length > 0 ? 'text-[#ff99ac] fill-[#ff99ac]' : 'text-[#ff99ac]'}`} />
                  <span>Wishlist ({wishlist.length})</span>
                </Link>
              </div>

              {/* Navigation Links */}
              <div className="flex flex-col space-y-1.5 font-mono text-xs uppercase tracking-widest">
                {navLinks.map((link) => {
                  const active = isActive(link.href)
                  return (
                    <Link
                      key={link.label}
                      href={link.href}
                      onClick={() => setMobileMenuOpen(false)}
                      className={`flex items-center justify-between py-3 px-4 rounded-xl transition-all ${
                        active
                          ? 'bg-[#8A1538]/30 text-[#ff99ac] font-bold border border-[#ff99ac]/40 shadow-sm'
                          : 'text-white/80 hover:text-white hover:bg-white/5'
                      }`}
                    >
                      <span className="font-semibold text-sm tracking-wide">{link.label}</span>
                      <ArrowRight className="w-3.5 h-3.5 text-white/40" />
                    </Link>
                  )
                })}
              </div>

              {/* Mobile Quick Stats / Actions */}
              <div className="pt-3 border-t border-white/10 flex items-center justify-between text-[11px] font-mono text-white/50 px-1">
                <span>AUTHENTICATED 1:64</span>
                <span className="text-[#ff99ac] font-bold">GLOBAL VAULT</span>
              </div>
            </motion.div>
          )}
        </AnimatePresence>
      </header>
    </>
  )
}
