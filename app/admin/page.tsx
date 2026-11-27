'use client'

import React, { useState, useEffect } from 'react'
import Link from 'next/link'
import { Navbar } from '@/components/ui/navbar'
import { CinematicFooter } from '@/components/ui/motion-footer'
import { 
  FolderPlus, 
  Layers, 
  Car, 
  Tag, 
  ExternalLink, 
  RefreshCw, 
  CheckCircle2, 
  AlertCircle,
  Plus
} from 'lucide-react'

export default function AdminPortalPage() {
  const [stats, setStats] = useState<any>(null)
  const [categories, setCategories] = useState<any[]>([])
  const [isLoading, setIsLoading] = useState(true)
  const [backendOnline, setBackendOnline] = useState(false)
  const [showCategoryModal, setShowCategoryModal] = useState(false)
  const [submitting, setSubmitting] = useState(false)
  const [feedback, setFeedback] = useState<{ message: string; type: 'success' | 'error' } | null>(null)

  // Form State
  const [categoryForm, setCategoryForm] = useState({
    title: '',
    tag: 'TRACK WEAPONS',
    number: '',
    marques: 'Bugatti • Pagani • Koenigsegg',
    copy: 'Peak hypercar performance and precision scale tooling.',
    lead: 'Homologation hypercars and prototype endurance racers.',
    color: '#8A1538',
    badge: '6 ARCHIVE SPECIMENS',
    image: 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1200&q=85'
  })

  const loadData = async () => {
    setIsLoading(true)
    try {
      const statsRes = await fetch('http://localhost:8000/backend/api/stats.php')
      if (statsRes.ok) {
        const statsJson = await statsRes.json()
        if (statsJson.success) {
          setStats(statsJson.data)
          setBackendOnline(true)
        }
      }

      const catRes = await fetch('http://localhost:8000/backend/api/collections.php')
      if (catRes.ok) {
        const catJson = await catRes.json()
        if (catJson.success) {
          setCategories(catJson.data)
        }
      }
    } catch (e) {
      setBackendOnline(false)
    } finally {
      setIsLoading(false)
    }
  }

  useEffect(() => {
    loadData()
  }, [])

  const handleCreateCategory = async (e: React.FormEvent) => {
    e.preventDefault()
    setSubmitting(true)
    setFeedback(null)

    try {
      const res = await fetch('http://localhost:8000/backend/api/collections.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(categoryForm)
      })
      const result = await res.json()

      if (result.success) {
        setFeedback({ message: `Category "${categoryForm.title}" added to MySQL vault!`, type: 'success' })
        setShowCategoryModal(false)
        setCategoryForm({
          title: '',
          tag: 'TRACK WEAPONS',
          number: '',
          marques: 'Bugatti • Pagani • Koenigsegg',
          copy: 'Peak hypercar performance and precision scale tooling.',
          lead: 'Homologation hypercars and prototype endurance racers.',
          color: '#8A1538',
          badge: '6 ARCHIVE SPECIMENS',
          image: 'https://images.unsplash.com/photo-1544829099-b9a0c07fad1a?auto=format&fit=crop&w=1200&q=85'
        })
        loadData()
      } else {
        setFeedback({ message: result.error || 'Failed to create category', type: 'error' })
      }
    } catch (err: any) {
      setFeedback({ message: 'PHP Backend not running on localhost:8000. Start it with: php -S localhost:8000', type: 'error' })
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="min-h-screen bg-[#0c090b] text-[#f5f2eb] font-sans selection:bg-[#ff99ac] selection:text-black">
      <Navbar />

      <main className="max-w-7xl mx-auto px-4 sm:px-6 md:px-8 py-10 md:py-16">
        {/* Header Title */}
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10 pb-8 border-b border-white/10">
          <div>
            <div className="flex items-center gap-2 mb-2">
              <span className={`w-2.5 h-2.5 rounded-full ${backendOnline ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400'}`} />
              <span className="text-xs font-mono uppercase tracking-widest text-[#ff99ac] font-bold">
                {backendOnline ? 'PHP MYSQL BACKEND ONLINE' : 'STANDBY MODE'}
              </span>
            </div>
            <h1 className="text-3xl sm:text-4xl md:text-5xl font-extrabold text-white tracking-tight font-[family-name:var(--font-heading)] uppercase">
              Vault Curator Portal
            </h1>
            <p className="text-sm font-mono text-white/50 mt-2 max-w-xl">
              Connected with PHP 8.2 &amp; MySQL. Real-time category creation and catalogue management engine.
            </p>
          </div>

          {/* Controls */}
          <div className="flex flex-wrap items-center gap-3">
            <button
              onClick={() => setShowCategoryModal(true)}
              className="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-gradient-to-r from-[#8A1538] to-[#5C1422] hover:brightness-110 text-white font-mono text-xs font-bold uppercase tracking-wider shadow-xl transition-all"
            >
              <Plus className="w-4 h-4 text-[#ff99ac]" />
              <span>Add Category</span>
            </button>

            <a
              href="http://localhost:8000/admin/index.php"
              target="_blank"
              rel="noreferrer"
              className="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-white/10 hover:bg-white/15 border border-white/15 text-white font-mono text-xs font-bold uppercase tracking-wider transition-all"
            >
              <span>Full PHP Admin UI</span>
              <ExternalLink className="w-3.5 h-3.5 text-[#ff99ac]" />
            </a>

            <button
              onClick={loadData}
              className="p-3 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white/80 hover:text-white"
              title="Refresh Live Data"
            >
              <RefreshCw className={`w-4 h-4 ${isLoading ? 'animate-spin' : ''}`} />
            </button>
          </div>
        </div>

        {/* Feedback Alert */}
        {feedback && (
          <div className={`p-4 rounded-2xl mb-8 border flex items-center gap-3 font-mono text-xs ${feedback.type === 'success' ? 'bg-emerald-950/40 border-emerald-500/40 text-emerald-300' : 'bg-red-950/40 border-red-500/40 text-red-300'}`}>
            {feedback.type === 'success' ? <CheckCircle2 className="w-4 h-4 shrink-0" /> : <AlertCircle className="w-4 h-4 shrink-0" />}
            <span>{feedback.message}</span>
          </div>
        )}

        {/* Status Callout if Backend Offline */}
        {!backendOnline && (
          <div className="p-6 rounded-2xl bg-[#1a1216] border border-[#ff99ac]/30 mb-10 text-xs font-mono space-y-2">
            <div className="flex items-center gap-2 text-[#ff99ac] font-bold text-sm">
              <AlertCircle className="w-4 h-4" />
              <span>PHP Local Server Quickstart</span>
            </div>
            <p className="text-white/70">
              To connect this Next.js app to the PHP MySQL backend and standalone admin panel, run this command in your terminal:
            </p>
            <div className="p-3 rounded-xl bg-black/60 border border-white/10 text-white select-all font-mono font-bold">
              php -S localhost:8000
            </div>
            <p className="text-white/50 text-[11px]">
              Once running, visit <a href="http://localhost:8000/admin" target="_blank" className="text-[#ff99ac] underline">http://localhost:8000/admin</a> for the ultra-fast dedicated PHP Curator Console!
            </p>
          </div>
        )}

        {/* Live Metrics */}
        <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-12">
          <div className="p-5 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl">
            <div className="flex items-center justify-between text-white/50 text-xs font-mono mb-2">
              <span>Categories</span>
              <Layers className="w-4 h-4 text-[#ff99ac]" />
            </div>
            <span className="text-3xl font-extrabold text-white font-mono block">
              {stats?.total_categories ?? categories.length}
            </span>
            <span className="text-[11px] font-mono text-[#ff99ac]">Live Curated Chapters</span>
          </div>

          <div className="p-5 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl">
            <div className="flex items-center justify-between text-white/50 text-xs font-mono mb-2">
              <span>Specimens</span>
              <Car className="w-4 h-4 text-[#ff99ac]" />
            </div>
            <span className="text-3xl font-extrabold text-white font-mono block">
              {stats?.total_specimens ?? 8}
            </span>
            <span className="text-[11px] font-mono text-white/50">1:64 Scale Models</span>
          </div>

          <div className="p-5 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl">
            <div className="flex items-center justify-between text-white/50 text-xs font-mono mb-2">
              <span>Brands</span>
              <Tag className="w-4 h-4 text-[#ff99ac]" />
            </div>
            <span className="text-3xl font-extrabold text-white font-mono block">
              {stats?.total_brands ?? 6}
            </span>
            <span className="text-[11px] font-mono text-white/50">Tooling Manufacturers</span>
          </div>

          <div className="p-5 rounded-2xl bg-[#140f13] border border-white/10 shadow-xl">
            <div className="flex items-center justify-between text-white/50 text-xs font-mono mb-2">
              <span>Vault Value</span>
              <span className="w-2 h-2 rounded-full bg-emerald-400" />
            </div>
            <span className="text-2xl font-extrabold text-white font-mono block">
              {stats?.inventory_value_formatted ?? '₹64,289'}
            </span>
            <span className="text-[11px] font-mono text-emerald-400 font-semibold">Total Stock Valued</span>
          </div>
        </div>

        {/* Categories Section */}
        <div className="space-y-6">
          <div className="flex items-center justify-between border-b border-white/10 pb-4">
            <div>
              <h2 className="text-xl font-extrabold text-white font-mono uppercase tracking-wider">
                Vault Categories ({categories.length})
              </h2>
              <p className="text-xs font-mono text-white/40">
                Categories currently registered in MySQL and rendered on the frontend.
              </p>
            </div>
            <button
              onClick={() => setShowCategoryModal(true)}
              className="px-4 py-2 rounded-full bg-[#8A1538]/30 hover:bg-[#8A1538]/50 border border-[#ff99ac]/40 text-[#ff99ac] text-xs font-mono font-bold tracking-wider"
            >
              + Add Category
            </button>
          </div>

          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {categories.map((c) => (
              <div key={c.id} className="rounded-2xl border border-white/10 bg-[#140f13] overflow-hidden shadow-xl flex flex-col justify-between">
                <div className="h-40 relative bg-black/40">
                  <img src={c.image} alt={c.title} className="w-full h-full object-cover" />
                  <div className="absolute inset-0 bg-gradient-to-t from-[#140f13] via-transparent to-black/30" />
                  <div className="absolute top-3 left-3 flex items-center gap-2">
                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-black/80 text-white border border-white/20">
                      #{c.number}
                    </span>
                    <span className="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-[#8A1538] text-white">
                      {c.tag}
                    </span>
                  </div>
                  <div className="absolute bottom-3 left-4 right-4">
                    <h3 className="text-xl font-extrabold text-white font-mono uppercase drop-shadow">
                      {c.title}
                    </h3>
                  </div>
                </div>

                <div className="p-5 space-y-3 flex-1 flex flex-col justify-between">
                  <div>
                    <p className="text-xs font-mono text-[#ff99ac] font-semibold mb-1">
                      {c.marques}
                    </p>
                    <p className="text-xs text-white/60 line-clamp-2">
                      {c.lead || c.copy}
                    </p>
                  </div>

                  <div className="pt-3 border-t border-white/10 flex items-center justify-between text-xs font-mono">
                    <Link href={`/collections`} className="text-[#ff99ac] hover:underline font-bold">
                      View On Site →
                    </Link>
                    <a
                      href={`http://localhost:8000/admin/categories.php?edit=${encodeURIComponent(c.id)}`}
                      target="_blank"
                      rel="noreferrer"
                      className="text-white/60 hover:text-white"
                    >
                      Edit in PHP Admin ↗
                    </a>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </main>

      {/* Modal: Add Category */}
      {showCategoryModal && (
        <div className="fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
          <div className="bg-[#140f13] border border-white/15 rounded-3xl max-w-xl w-full max-h-[90vh] overflow-y-auto p-6 sm:p-8 space-y-6 shadow-2xl">
            <div className="flex items-center justify-between border-b border-white/10 pb-4">
              <div>
                <span className="text-[10px] font-mono uppercase tracking-widest text-[#ff99ac] font-bold">MYSQL REPOSITORY</span>
                <h3 className="text-xl font-extrabold text-white font-mono uppercase">Add New Category</h3>
              </div>
              <button
                onClick={() => setShowCategoryModal(false)}
                className="w-8 h-8 rounded-full bg-white/5 hover:bg-white/10 text-white/70 hover:text-white flex items-center justify-center font-mono"
              >
                ✕
              </button>
            </div>

            <form onSubmit={handleCreateCategory} className="space-y-4 font-mono text-xs">
              <div>
                <label className="block text-white/70 uppercase mb-1.5 font-bold">Category Title *</label>
                <input
                  type="text"
                  required
                  placeholder="e.g. Hypercar Prototypes"
                  value={categoryForm.title}
                  onChange={(e) => setCategoryForm({ ...categoryForm, title: e.target.value })}
                  className="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"
                />
              </div>

              <div className="grid grid-cols-2 gap-4">
                <div>
                  <label className="block text-white/70 uppercase mb-1.5 font-bold">Number Badge</label>
                  <input
                    type="text"
                    placeholder="04"
                    value={categoryForm.number}
                    onChange={(e) => setCategoryForm({ ...categoryForm, number: e.target.value })}
                    className="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"
                  />
                </div>
                <div>
                  <label className="block text-white/70 uppercase mb-1.5 font-bold">Provenance Tag</label>
                  <input
                    type="text"
                    placeholder="TRACK WEAPONS"
                    value={categoryForm.tag}
                    onChange={(e) => setCategoryForm({ ...categoryForm, tag: e.target.value })}
                    className="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"
                  />
                </div>
              </div>

              <div>
                <label className="block text-white/70 uppercase mb-1.5 font-bold">Key Marques</label>
                <input
                  type="text"
                  placeholder="Bugatti • Pagani • Koenigsegg"
                  value={categoryForm.marques}
                  onChange={(e) => setCategoryForm({ ...categoryForm, marques: e.target.value })}
                  className="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"
                />
              </div>

              <div>
                <label className="block text-white/70 uppercase mb-1.5 font-bold">Short Copy</label>
                <textarea
                  rows={2}
                  placeholder="Editorial copy for cards"
                  value={categoryForm.copy}
                  onChange={(e) => setCategoryForm({ ...categoryForm, copy: e.target.value })}
                  className="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"
                />
              </div>

              <div>
                <label className="block text-white/70 uppercase mb-1.5 font-bold">Cover Image URL</label>
                <input
                  type="url"
                  value={categoryForm.image}
                  onChange={(e) => setCategoryForm({ ...categoryForm, image: e.target.value })}
                  className="w-full px-4 py-2.5 rounded-xl bg-white/5 border border-white/10 text-white text-sm focus:border-[#ff99ac] focus:outline-none"
                />
              </div>

              <div className="pt-4 flex items-center justify-end gap-3 border-t border-white/10">
                <button
                  type="button"
                  onClick={() => setShowCategoryModal(false)}
                  className="px-5 py-2.5 rounded-xl bg-white/5 hover:bg-white/10 text-white/70 uppercase"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={submitting}
                  className="px-6 py-2.5 rounded-xl bg-[#8A1538] hover:bg-[#a31b44] text-white font-bold uppercase tracking-wider shadow-lg disabled:opacity-50"
                >
                  {submitting ? 'Creating...' : 'Create Category'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      <CinematicFooter />
    </div>
  )
}

