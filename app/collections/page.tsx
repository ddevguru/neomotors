'use client'

import React, { useState, useEffect, useRef } from 'react'
import Link from 'next/link'
import { motion, useMotionValue, useSpring, useTransform } from 'framer-motion'
import { ArrowRight, Layers, Sparkles } from 'lucide-react'
import { Navbar } from '@/components/ui/navbar'
import { CinematicFooter } from '@/components/ui/motion-footer'
import { COLLECTIONS, PRODUCTS, Collection, Product } from '@/lib/data'
import { getProducts } from '@/lib/api'

interface Category3DCardProps {
  cat: Collection
  liveCount: number
  index: number
}

function Category3DCard({ cat, liveCount, index }: Category3DCardProps) {
  const cardRef = useRef<HTMLDivElement>(null)

  const mouseX = useMotionValue(0.5)
  const mouseY = useMotionValue(0.5)

  const springConfig = { stiffness: 260, damping: 22, mass: 0.6 }
  const rotateX = useSpring(useTransform(mouseY, [0, 1], [11, -11]), springConfig)
  const rotateY = useSpring(useTransform(mouseX, [0, 1], [-11, 11]), springConfig)
  const glareX = useSpring(useTransform(mouseX, [0, 1], [0, 100]), springConfig)
  const glareY = useSpring(useTransform(mouseY, [0, 1], [0, 100]), springConfig)

  const glareBackground = useTransform(
    [glareX, glareY],
    ([x, y]) =>
      `radial-gradient(circle at ${x}% ${y}%, rgba(255, 153, 172, 0.22) 0%, rgba(138, 21, 56, 0.1) 35%, transparent 70%)`
  )

  const imgSrc = cat.image || cat.heroBanner
  const isLocalCard = typeof imgSrc === 'string' && imgSrc.startsWith('/images/products/')

  const handleMouseMove = (e: React.MouseEvent<HTMLDivElement>) => {
    const rect = cardRef.current?.getBoundingClientRect()
    if (!rect) return
    const x = (e.clientX - rect.left) / rect.width
    const y = (e.clientY - rect.top) / rect.height
    mouseX.set(x)
    mouseY.set(y)
  }

  const handleMouseLeave = () => {
    mouseX.set(0.5)
    mouseY.set(0.5)
  }

  return (
    <motion.div
      initial={{ opacity: 0, y: 28, scale: 0.96 }}
      animate={{ opacity: 1, y: 0, scale: 1 }}
      transition={{ duration: 0.55, delay: Math.min(index * 0.045, 0.4), ease: [0.16, 1, 0.3, 1] }}
      style={{ perspective: 1100 }}
      className="h-full"
    >
      <motion.div
        ref={cardRef}
        onMouseMove={handleMouseMove}
        onMouseLeave={handleMouseLeave}
        style={{
          rotateX,
          rotateY,
          transformStyle: 'preserve-3d',
        }}
        whileHover={{ scale: 1.025 }}
        transition={{ duration: 0.2 }}
        className="group relative h-full rounded-2xl border border-white/10 hover:border-[#ff99ac]/60 bg-gradient-to-br from-[#191317] via-[#120d10] to-[#0b080a] shadow-[0_20px_50px_rgba(0,0,0,0.65)] hover:shadow-[0_25px_60px_rgba(138,21,56,0.32)] flex flex-col justify-between overflow-hidden cursor-pointer"
      >
        {/* Cursor-tracking 3D Holographic Glare */}
        <motion.div
          style={{ background: glareBackground }}
          className="absolute inset-0 pointer-events-none z-20 opacity-0 group-hover:opacity-100 transition-opacity duration-300"
        />

        {/* Subtle Top Edge Highlight */}
        <div className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#ff99ac]/50 to-transparent opacity-40 group-hover:opacity-100 transition-opacity pointer-events-none z-20" />

        <Link href={`/catalog?collection=${cat.id}`} className="flex flex-col flex-1 justify-between">
          <div>
            {/* 3D Floating Image Stage */}
            <div
              style={{ transform: 'translateZ(26px)', transformStyle: 'preserve-3d' }}
              className="relative aspect-[16/10] w-full overflow-hidden bg-[#090708] border-b border-white/10"
            >
              <img
                src={imgSrc}
                alt={cat.title}
                className={`w-full h-full transition-transform duration-500 group-hover:scale-110 ${
                  isLocalCard ? 'object-contain p-2.5 drop-shadow-[0_14px_22px_rgba(0,0,0,0.85)]' : 'object-cover object-center brightness-90'
                }`}
              />
              <div className="absolute inset-0 bg-gradient-to-t from-[#120d10] via-transparent to-black/30 pointer-events-none" />

              {/* Floating 3D Badges */}
              <div
                style={{ transform: 'translateZ(36px)' }}
                className="absolute top-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2 pointer-events-none"
              >
                <span className="px-2.5 py-0.5 rounded-full bg-black/80 border border-white/15 text-[9px] font-mono tracking-widest uppercase text-[#ff99ac] font-bold backdrop-blur-md">
                  {cat.tag}
                </span>
                <span className="px-2 py-0.5 rounded-full bg-[#8A1538]/80 border border-[#ff99ac]/30 text-[9px] font-mono tracking-wider uppercase text-white font-bold backdrop-blur-md">
                  {cat.number}
                </span>
              </div>
            </div>

            {/* 3D Layered Text Info */}
            <div style={{ transform: 'translateZ(18px)' }} className="p-4 sm:p-5">
              <div className="flex items-center justify-between gap-2 mb-1.5">
                <span className="text-[9px] font-mono uppercase tracking-widest text-white/45 truncate">
                  {cat.badge}
                </span>
                <span className="inline-flex items-center gap-1 text-[10px] font-mono font-bold text-[#ff99ac] shrink-0">
                  <Layers className="w-3 h-3" />
                  {liveCount} {liveCount === 1 ? 'Model' : 'Models'}
                </span>
              </div>

              <h2 className="text-lg sm:text-xl font-extrabold text-white uppercase font-[family-name:var(--font-heading)] group-hover:text-[#ff99ac] transition-colors leading-tight">
                {cat.title}
              </h2>

              <p className="text-[11px] font-mono text-white/50 mt-1 line-clamp-1">
                {cat.marques}
              </p>

              <p className="text-xs text-white/70 leading-relaxed mt-2 line-clamp-2">
                {cat.copy}
              </p>
            </div>
          </div>

          {/* 3D Action Footer */}
          <div style={{ transform: 'translateZ(24px)' }} className="px-4 sm:px-5 pb-4 pt-1">
            <div className="w-full py-2.5 rounded-xl bg-white/[0.04] group-hover:bg-gradient-to-r group-hover:from-[#8A1538] group-hover:to-[#5C1422] border border-white/10 group-hover:border-[#ff99ac]/50 text-white font-bold text-[11px] uppercase tracking-wider transition-all flex items-center justify-center gap-2 shadow-inner">
              <span>Explore {cat.title}</span>
              <ArrowRight className="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform" />
            </div>
          </div>
        </Link>
      </motion.div>
    </motion.div>
  )
}

export default function CategoriesPage() {
  const [categoriesList, setCategoriesList] = useState<Collection[]>(COLLECTIONS)
  const [productsList, setProductsList] = useState<Product[]>(PRODUCTS)
  const [activeBrandFilter, setActiveBrandFilter] = useState<string>('all')

  useEffect(() => {
    fetch('/api/collections')
      .then((res) => res.json())
      .then((json) => {
        if (json?.success && Array.isArray(json.data) && json.data.length > 0) {
          setCategoriesList(json.data)
        }
      })
      .catch(() => {})

    getProducts().then((data) => {
      if (data && data.length > 0) setProductsList(data)
    })
  }, [])

  const filteredCategories = categoriesList.filter((cat) => {
    if (activeBrandFilter === 'all') return true
    if (activeBrandFilter === 'hot-wheels') {
      return cat.tag.toUpperCase().includes('HOT WHEELS') && cat.id !== 'matchbox'
    }
    if (activeBrandFilter === 'matchbox') {
      return cat.id === 'matchbox' || cat.tag.toUpperCase().includes('MATCHBOX')
    }
    if (activeBrandFilter === 'mini-gt') {
      return cat.tag.toUpperCase().includes('MINI GT')
    }
    return true
  })

  return (
    <div className="min-h-screen bg-[#0c090b] text-[#f5f2eb] font-sans selection:bg-[#ff99ac] selection:text-black relative overflow-x-hidden">
      <Navbar />

      {/* Subtle Ambient Background Glow */}
      <div className="pointer-events-none fixed inset-0 overflow-hidden">
        <div className="absolute -top-40 left-1/2 -translate-x-1/2 w-[780px] h-[340px] bg-[#8A1538]/20 blur-[130px] rounded-full" />
      </div>

      {/* Compact Header so 3D Category Cards appear immediately above the fold */}
      <section className="relative z-10 pt-8 pb-6 sm:pt-10 sm:pb-8 px-4 sm:px-6 md:px-10 max-w-7xl mx-auto border-b border-white/10">
        <div className="flex flex-col lg:flex-row lg:items-end justify-between gap-5">
          <div>
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/5 border border-white/10 text-[10px] font-mono uppercase tracking-[0.2em] text-[#ff99ac] mb-3">
              <Sparkles className="w-3 h-3" />
              <span>Diecast Vault Categories</span>
            </div>
            <h1 className="text-2xl sm:text-4xl font-extrabold uppercase tracking-tight font-[family-name:var(--font-heading)] text-white">
              Browse <span className="font-[family-name:var(--font-accent)] italic font-normal text-[#ff99ac] lowercase">categories.</span>
            </h1>
            <p className="text-xs sm:text-sm text-white/60 mt-1.5 max-w-xl">
              Hot Wheels, Matchbox &amp; Mini GT editions — hover any card for interactive 3D showcase.
            </p>
          </div>

          {/* Compact Brand Filter Tabs */}
          <div className="flex flex-wrap items-center gap-2">
            {[
              { id: 'all', label: `All (${categoriesList.length})` },
              { id: 'hot-wheels', label: 'Hot Wheels' },
              { id: 'matchbox', label: 'Matchbox' },
              { id: 'mini-gt', label: 'Mini GT' },
            ].map((tab) => (
              <button
                key={tab.id}
                onClick={() => setActiveBrandFilter(tab.id)}
                className={`px-4 py-2 rounded-full font-mono text-[11px] uppercase tracking-wider transition-all ${
                  activeBrandFilter === tab.id
                    ? 'btn-primary-burgundy font-bold'
                    : 'btn-secondary-dark'
                }`}
              >
                {tab.label}
              </button>
            ))}
          </div>
        </div>
      </section>

      {/* 3D Interactive Categories Grid */}
      <section className="relative z-10 py-8 sm:py-10 px-4 sm:px-6 md:px-10 max-w-7xl mx-auto">
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 sm:gap-6">
          {filteredCategories.map((cat, idx) => {
            const catProducts = productsList.filter((p) => p.collectionId === cat.id)
            const liveCount = catProducts.length > 0 ? catProducts.length : cat.specimenCount
            return (
              <Category3DCard
                key={cat.id}
                cat={cat}
                liveCount={liveCount}
                index={idx}
              />
            )
          })}
        </div>
      </section>

      {/* Compact Bottom CTA to Catalog */}
      <section className="relative z-10 py-12 px-6 text-center border-t border-white/10 bg-[#080608]">
        <div className="max-w-xl mx-auto space-y-4">
          <span className="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">
            COMPLETE DIECAST CATALOG
          </span>
          <h3 className="text-xl sm:text-2xl font-extrabold uppercase font-[family-name:var(--font-heading)] text-white">
            View all models in one place.
          </h3>
          <div>
            <Link
              href="/catalog"
              className="inline-flex items-center gap-2 px-7 py-3 rounded-full bg-gradient-to-r from-[#8A1538] to-[#5C1422] text-white font-bold text-xs uppercase tracking-wider hover:brightness-110 transition-all shadow-xl"
            >
              Browse Full Catalog <ArrowRight className="w-4 h-4" />
            </Link>
          </div>
        </div>
      </section>

      <CinematicFooter />
    </div>
  )
}
