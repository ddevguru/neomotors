import { NextRequest, NextResponse } from 'next/server'
import { fetchFromPhpBackend } from '@/lib/server-db'
import { PRODUCTS, COLLECTIONS, BRANDS } from '@/lib/data'

export async function GET(request: NextRequest) {
  // Fetch live stats from MySQL database
  const result = await fetchFromPhpBackend('stats.php')

  if (result && result.success && result.data) {
    return NextResponse.json(result)
  }

  // Fallback stats
  const totalStock = PRODUCTS.reduce((sum, p) => sum + p.stockLeft, 0)
  const totalValuation = PRODUCTS.reduce((sum, p) => sum + (p.price * p.stockLeft), 0)

  return NextResponse.json({
    success: true,
    data: {
      categories_count: COLLECTIONS.length,
      brands_count: BRANDS.length,
      products_count: PRODUCTS.length,
      total_stock: totalStock,
      total_valuation: totalValuation,
      total_valuation_formatted: `₹${totalValuation.toLocaleString('en-IN')}`,
      total_orders: 14,
      total_revenue: 38450.00,
      total_revenue_formatted: '₹38,450',
      total_customers: 28,
      recent_orders: [],
      recent_products: PRODUCTS.slice(0, 5)
    }
  })
}

