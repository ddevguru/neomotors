'use client'

import React, { useRef } from 'react'
import { motion, useMotionValue, useSpring, useTransform } from 'framer-motion'

interface Tilt3DCardProps {
  children: React.ReactNode
  index?: number
  className?: string
}

export function Tilt3DCard({ children, index = 0, className = '' }: Tilt3DCardProps) {
  const cardRef = useRef<HTMLDivElement>(null)

  const mouseX = useMotionValue(0.5)
  const mouseY = useMotionValue(0.5)

  const springConfig = { stiffness: 260, damping: 22, mass: 0.6 }
  const rotateX = useSpring(useTransform(mouseY, [0, 1], [10, -10]), springConfig)
  const rotateY = useSpring(useTransform(mouseX, [0, 1], [-10, 10]), springConfig)
  const glareX = useSpring(useTransform(mouseX, [0, 1], [0, 100]), springConfig)
  const glareY = useSpring(useTransform(mouseY, [0, 1], [0, 100]), springConfig)

  const glareBackground = useTransform(
    [glareX, glareY],
    ([x, y]) =>
      `radial-gradient(circle at ${x}% ${y}%, rgba(255, 153, 172, 0.22) 0%, rgba(138, 21, 56, 0.1) 35%, transparent 70%)`
  )

  const handleMouseMove = (e: React.MouseEvent<HTMLDivElement>) => {
    const rect = cardRef.current?.getBoundingClientRect()
    if (!rect) return
    mouseX.set((e.clientX - rect.left) / rect.width)
    mouseY.set((e.clientY - rect.top) / rect.height)
  }

  const handleMouseLeave = () => {
    mouseX.set(0.5)
    mouseY.set(0.5)
  }

  return (
    <motion.div
      initial={{ opacity: 0, y: 24, scale: 0.96 }}
      animate={{ opacity: 1, y: 0, scale: 1 }}
      transition={{ duration: 0.5, delay: Math.min(index * 0.04, 0.35), ease: [0.16, 1, 0.3, 1] }}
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
        whileHover={{ scale: 1.02 }}
        whileTap={{ scale: 0.985 }}
        transition={{ duration: 0.2 }}
        className={`group relative h-full rounded-2xl border border-white/10 hover:border-[#ff99ac]/60 bg-gradient-to-br from-[#191317] via-[#120d10] to-[#0b080a] shadow-[0_18px_45px_rgba(0,0,0,0.6)] hover:shadow-[0_24px_55px_rgba(138,21,56,0.3)] overflow-hidden transition-colors ${className}`}
      >
        {/* Cursor-tracking 3D Holographic Glare */}
        <motion.div
          style={{ background: glareBackground }}
          className="absolute inset-0 pointer-events-none z-20 opacity-0 group-hover:opacity-100 transition-opacity duration-300"
        />

        {/* Subtle Top Edge Highlight */}
        <div className="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-[#ff99ac]/50 to-transparent opacity-40 group-hover:opacity-100 transition-opacity pointer-events-none z-20" />

        {children}
      </motion.div>
    </motion.div>
  )
}

