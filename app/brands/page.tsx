'use client'

import React, { useState, useEffect } from 'react'
import Link from 'next/link'
import { ArrowRight, Sparkles } from 'lucide-react'
import { Navbar } from '@/components/ui/navbar'
import { CinematicFooter } from '@/components/ui/motion-footer'
import { Tilt3DCard } from '@/components/ui/tilt-3d-card'
import { BRANDS, PRODUCTS, Brand, Product } from '@/lib/data'
import { getProducts } from '@/lib/api'

export default function BrandsPage() {
  const [brandsList, setBrandsList] = useState<Brand[]>(BRANDS)
  const [productsList, setProductsList] = useState<Product[]>(PRODUCTS)

  useEffect(() => {
    fetch('/api/brands')
      .then((res) => res.json())
      .then((json) => {
        if (json?.success && Array.isArray(json.data) && json.data.length > 0) {
          setBrandsList(json.data)
        }
      })
      .catch(() => {})

    getProducts().then((data) => {
      if (data && data.length > 0) setProductsList(data)
    })
  }, [])

  return (
    <div className="min-h-screen bg-[#0c090b] text-[#f5f2eb] font-sans selection:bg-[#ff99ac] selection:text-black relative overflow-x-hidden">
      <Navbar />

      {/* Subtle Ambient Background Glow */}
      <div className="pointer-events-none fixed inset-0 overflow-hidden">
        <div className="absolute -top-40 left-1/2 -translate-x-1/2 w-[780px] h-[340px] bg-[#8A1538]/20 blur-[130px] rounded-full" />
      </div>

      {/* Compact Header for all screen sizes */}
      <section className="relative z-10 pt-6 pb-5 sm:pt-8 sm:pb-6 px-4 sm:px-6 md:px-10 max-w-7xl mx-auto border-b border-white/10">
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-4">
          <div>
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/5 border border-white/10 text-[10px] font-mono uppercase tracking-[0.2em] text-[#ff99ac] mb-2.5">
              <Sparkles className="w-3 h-3" />
              <span>{brandsList.length} Category Marques</span>
            </div>
            <h1 className="text-2xl sm:text-4xl font-extrabold uppercase tracking-tight font-[family-name:var(--font-heading)] text-white">
              Official <span className="font-[family-name:var(--font-accent)] italic font-normal text-[#ff99ac] lowercase">brands.</span>
            </h1>
            <p className="text-xs sm:text-sm text-white/60 mt-1 max-w-xl">
              Trusted diecast houses powering our vault — Hot Wheels, Matchbox &amp; Mini GT.
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3 text-[11px] font-mono text-white/60">
            <span><strong className="text-white">{brandsList.length}</strong> HOUSES</span>
            <span className="text-white/20">•</span>
            <span><strong className="text-white">1:64</strong> SCALE</span>
            <span className="text-white/20">•</span>
            <span><strong className="text-white">100%</strong> AUTHENTIC</span>
          </div>
        </div>
      </section>

      {/* 3D Brands Directory Grid */}
      <main className="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 md:px-10 py-6 sm:py-10">
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
          {brandsList.map((brand, idx) => {
            const brandModels = productsList.filter(
              (p) => p.brand.toLowerCase() === brand.name.toLowerCase()
            )
            const liveCount = brandModels.length > 0 ? brandModels.length : brand.modelsCount

            return (
              <Tilt3DCard key={brand.slug} index={idx} className="p-5 sm:p-6 md:p-7 flex flex-col justify-between">
                <div style={{ transform: 'translateZ(20px)' }}>
                  {/* Card Header */}
                  <div className="flex items-center justify-between pb-3.5 border-b border-white/10">
                    <span className="text-[10px] font-mono uppercase tracking-widest text-white/50">
                      {brand.origin}
                    </span>
                    <span className="text-[10px] font-mono uppercase text-[#ff99ac] font-bold">
                      {brand.founded}
                    </span>
                  </div>

                  {/* Brand Name */}
                  <h2 className="text-xl sm:text-2xl font-extrabold text-white uppercase font-[family-name:var(--font-heading)] mt-4 group-hover:text-[#ff99ac] transition-colors">
                    {brand.name}
                  </h2>
                  <span className="text-xs font-mono text-white/60 italic block mt-0.5">
                    &ldquo;{brand.tagline}&rdquo;
                  </span>

                  <p className="text-xs text-white/70 leading-relaxed mt-3 line-clamp-3">
                    {brand.longDesc}
                  </p>

                  <div className="mt-5 pt-3.5 border-t border-white/5 space-y-2 text-[11px] font-mono">
                    <div className="flex justify-between gap-2 text-white/60">
                      <span>SPECIALTY</span>
                      <span className="text-white font-semibold text-right truncate max-w-[180px]">{brand.specialty}</span>
                    </div>
                    <div className="flex justify-between text-white/60">
                      <span>ALLOCATION</span>
                      <span className="text-[#ff99ac] font-bold">{liveCount} {liveCount === 1 ? 'Model' : 'Models'}</span>
                    </div>
                  </div>
                </div>

                <div style={{ transform: 'translateZ(24px)' }} className="pt-6">
                  <Link
                    href={`/catalog?brand=${encodeURIComponent(brand.name)}`}
                    className="w-full py-2.5 sm:py-3 rounded-xl bg-white/5 group-hover:bg-gradient-to-r group-hover:from-[#8A1538] group-hover:to-[#5C1422] border border-white/10 group-hover:border-[#ff99ac]/40 text-white font-bold text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-2"
                  >
                    Explore {brand.name} <ArrowRight className="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform" />
                  </Link>
                </div>
              </Tilt3DCard>
            )
          })}
        </div>
      </main>

      <CinematicFooter />
    </div>
  )
}
