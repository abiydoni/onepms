import React from 'react';
import {
  Area,
  AreaChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import {
  ArrowDownRight,
  ArrowUpRight,
  BedDouble,
  Building2,
  CheckCircle2,
  Sparkles,
  TrendingUp,
  Wallet,
  AlertTriangle,
  ChevronRight,
} from 'lucide-react';
import {
  ExecutiveAlert,
  PeriodMode,
  PropertyAsset,
  RecentActivityItem,
  RoomStatusSummary,
} from '../types';
import { AggregatedPoint, ExecutiveSummary, aggregateSeries } from '../utils/analytics';
import { formatAxisTick, formatIDR, formatPercent, localizeLabel } from '../utils/format';
import { useLang } from '../i18n/LanguageContext';

interface OverviewViewProps {
  summary: ExecutiveSummary;
  series: AggregatedPoint[];
  properties: PropertyAsset[];
  allProperties: PropertyAsset[];
  selectedPropertyId: string;
  onSelectProperty: (id: string) => void;
  periodMode: PeriodMode;
  alerts: ExecutiveAlert[];
  roomStatus: RoomStatusSummary | null;
  recentActivity: RecentActivityItem[];
  compactNumbers: boolean;
  onGoToPnL: () => void;
  onGoToForecast: () => void;
}

const PERIOD_LABELS: Record<PeriodMode, { title: string; vsLabel: string }> = {
  daily: { title: 'Hari Ini', vsLabel: 'vs kemarin' },
  monthly: { title: 'Bulan Ini', vsLabel: 'vs bulan lalu' },
  yearly: { title: 'Tahun Ini', vsLabel: 'vs tahun lalu' },
};

export const OverviewView: React.FC<OverviewViewProps> = ({
  summary,
  series,
  allProperties,
  selectedPropertyId,
  onSelectProperty,
  periodMode,
  alerts,
  roomStatus,
  recentActivity,
  compactNumbers,
  onGoToPnL,
  onGoToForecast,
}) => {
  const { lang, t } = useLang();
  const { current } = summary;
  const hasTransactions = current.totalRevenue > 0 || current.totalExpense > 0;
  const periodMeta =
    periodMode === 'daily'
      ? { title: t('Hari Ini', 'Today'), vsLabel: t('vs kemarin', 'vs yesterday') }
      : periodMode === 'monthly'
      ? { title: t('Bulan Ini', 'This Month'), vsLabel: t('vs bulan lalu', 'vs last month') }
      : { title: t('Tahun Ini', 'This Year'), vsLabel: t('vs tahun lalu', 'vs last year') };
  const isProfitPositive = current.netProfit >= 0;
  const isOnTarget = summary.targetAchievementPct >= 98;

  const filteredAlerts =
    selectedPropertyId === 'all'
      ? alerts
      : alerts.filter((a) => a.propertyId === selectedPropertyId);

  const chartData = series.map((pt) => ({
    label: localizeLabel(pt.label, lang),
    fullLabel: localizeLabel(pt.fullLabel, lang),
    Pendapatan: pt.totalRevenue,
    Pengeluaran: pt.totalExpense,
    LabaBersih: pt.netProfit,
  }));

  return (
    <div className="space-y-6">
      {/* HERO EXECUTIVE CARD — ONE-GLANCE PROFIT & LOSS */}
      <section className="rounded-2xl pms-hero-gradient text-white p-6 sm:p-8 shadow-lg shadow-blue-900/15 relative overflow-hidden">
        <div className="absolute -right-24 -top-24 w-72 h-72 rounded-full bg-blue-400/20 blur-3xl pointer-events-none" />
        <div className="relative z-10 flex flex-col lg:flex-row lg:items-end justify-between gap-6">
          <div className="space-y-3">
            <div className="flex flex-wrap items-center gap-2.5">
              <span className="text-xs font-bold uppercase tracking-[0.14em] text-blue-200">
                {t('Laba Bersih', 'Net Profit')} · {periodMeta.title}
              </span>
              <span
                className={`inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium ${
                  !hasTransactions
                    ? 'bg-white/10 text-blue-100 border border-white/15'
                    : isOnTarget
                    ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-400/20'
                    : 'bg-amber-500/15 text-amber-300 border border-amber-400/20'
                }`}
              >
                <span
                  className={`w-1.5 h-1.5 rounded-full ${
                    !hasTransactions ? 'bg-blue-300' : isOnTarget ? 'bg-emerald-400' : 'bg-amber-400'
                  }`}
                />
                {!hasTransactions
                  ? t('Belum Ada Transaksi', 'No Transactions Yet')
                  : isOnTarget
                  ? t('Sehat & Sesuai Target', 'Healthy & On Target')
                  : t('Sedikit Di Bawah Target', 'Slightly Below Target')}
              </span>
            </div>

            <div className="flex flex-wrap items-baseline gap-4">
              <h2 className="text-4xl sm:text-5xl font-semibold tracking-tight tabular-nums">
                {formatIDR(current.netProfit, compactNumbers, lang)}
              </h2>
              <div
                className={`inline-flex items-center gap-1 text-sm font-medium px-2.5 py-1 rounded-full ${
                  summary.profitChangePct >= 0
                    ? 'bg-emerald-500/15 text-emerald-300'
                    : 'bg-rose-500/15 text-rose-300'
                }`}
              >
                {summary.profitChangePct >= 0 ? (
                  <ArrowUpRight className="w-4 h-4" />
                ) : (
                  <ArrowDownRight className="w-4 h-4" />
                )}
                <span>{formatPercent(summary.profitChangePct, true, lang)}</span>
                <span className="text-white/60 font-normal ml-0.5">{periodMeta.vsLabel}</span>
              </div>
            </div>

            <p className="text-sm text-white/65 max-w-xl">
              {localizeLabel(current.fullLabel, lang)} · {t('Margin bersih', 'Net margin')}{' '}
              <strong className="text-white font-semibold">
                {formatPercent(current.profitMargin, false, lang)}
              </strong>{' '}
              {t('dengan pencapaian', 'achieving')}{' '}
              <strong className="text-amber-300 font-semibold">
                {formatPercent(summary.targetAchievementPct, false, lang)}
              </strong>{' '}
              {t('dari target laba.', 'of profit target.')}
            </p>
          </div>

          {/* Revenue vs Expense quick duo */}
          <div className="grid grid-cols-2 gap-3 sm:gap-4 w-full lg:w-auto lg:min-w-[360px]">
            <div className="rounded-2xl bg-white/[0.06] border border-white/10 p-4">
              <div className="text-xs text-white/60 mb-1">{t('Total Pendapatan', 'Total Revenue')}</div>
              <div className="text-xl sm:text-2xl font-semibold tabular-nums">
                {formatIDR(current.totalRevenue, compactNumbers, lang)}
              </div>
              <div
                className={`text-xs mt-1.5 flex items-center gap-1 ${
                  summary.revenueChangePct >= 0 ? 'text-emerald-300' : 'text-rose-300'
                }`}
              >
                {summary.revenueChangePct >= 0 ? '▲' : '▼'}{' '}
                {formatPercent(Math.abs(summary.revenueChangePct), false, lang)} {periodMeta.vsLabel}
              </div>
            </div>

            <div className="rounded-2xl bg-white/[0.06] border border-white/10 p-4">
              <div className="text-xs text-white/60 mb-1">{t('Total Pengeluaran', 'Total Expenses')}</div>
              <div className="text-xl sm:text-2xl font-semibold tabular-nums">
                {formatIDR(current.totalExpense, compactNumbers, lang)}
              </div>
              <div
                className={`text-xs mt-1.5 flex items-center gap-1 ${
                  summary.expenseChangePct <= 0 ? 'text-emerald-300' : 'text-amber-300'
                }`}
              >
                {summary.expenseChangePct >= 0 ? '▲' : '▼'}{' '}
                {formatPercent(Math.abs(summary.expenseChangePct), false, lang)} {periodMeta.vsLabel}
              </div>
            </div>
          </div>
        </div>

        {/* Target progress hairline */}
        <div className="relative z-10 mt-6 pt-5 border-t border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="flex items-center gap-3 flex-1 max-w-md">
            <span className="text-xs text-white/60 whitespace-nowrap">{t('Target Laba', 'Profit Target')}</span>
            <div className="h-2 flex-1 rounded-full bg-white/10 overflow-hidden">
              <div
                className={`h-full rounded-full transition-all duration-500 ${
                  isProfitPositive ? 'bg-gradient-to-r from-amber-300 to-amber-400' : 'bg-rose-500'
                }`}
                style={{ width: `${Math.min(100, Math.max(0, summary.targetAchievementPct))}%` }}
              />
            </div>
            <span className="text-xs font-bold tabular-nums text-amber-300">
              {formatPercent(summary.targetAchievementPct, false, lang)}
            </span>
          </div>
          <div className="flex items-center gap-2">
            <button
              onClick={onGoToPnL}
              className="text-xs font-semibold px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/15 transition text-white cursor-pointer"
            >
              {t('Lihat Rincian Laba Rugi', 'View P&L Details')}
            </button>
            <button
              onClick={onGoToForecast}
              className="text-xs font-bold px-3.5 py-2 rounded-xl bg-amber-400 hover:bg-amber-300 transition text-slate-900 cursor-pointer"
            >
              {t('Simulasi Forecast →', 'Forecast Simulator →')}
            </button>
          </div>
        </div>
      </section>

      {/* 4 ESSENTIAL OWNER KPIs — Swipeable on Mobile, 4-Col Grid on PC */}
      <section className="flex sm:grid sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4 overflow-x-auto snap-x snap-mandatory pb-1 -mx-4 px-4 sm:mx-0 sm:px-0">
        <div className="min-w-[240px] sm:min-w-0 snap-start rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-medium text-[#6B7280]">{t('Tingkat Okupansi', 'Occupancy Rate')}</span>
            <div className="w-8 h-8 rounded-xl bg-[#F6F5F0] flex items-center justify-center text-[#14171F]">
              <BedDouble className="w-4 h-4" />
            </div>
          </div>
          <div className="text-2xl font-bold tabular-nums text-[#14171F]">
            {formatPercent(current.occupancy, false, lang)}
          </div>
          <div className="mt-1.5 flex items-center justify-between text-xs">
            <span className="text-[#6B7280]">
              {summary.occupiedUnits} {t('dari', 'of')} {summary.totalUnits} {t('unit terisi', 'units occupied')}
            </span>
            <span
              className={`font-medium ${
                summary.occupancyChangePts >= 0 ? 'text-emerald-700' : 'text-rose-700'
              }`}
            >
              {summary.occupancyChangePts >= 0 ? '+' : ''}
              {summary.occupancyChangePts}%
            </span>
          </div>
        </div>

        <div className="min-w-[240px] sm:min-w-0 snap-start rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-medium text-[#6B7280]">{t('Rata-rata Tarif (ADR)', 'Average Daily Rate (ADR)')}</span>
            <div className="w-8 h-8 rounded-xl bg-[#F6F5F0] flex items-center justify-center text-[#B89352]">
              <Sparkles className="w-4 h-4" />
            </div>
          </div>
          <div className="text-2xl font-bold tabular-nums text-[#14171F]">
            {formatIDR(current.adr, compactNumbers, lang)}
          </div>
          <div className="mt-1.5 flex items-center justify-between text-xs">
            <span className="text-[#6B7280]">{t('Per malam terjual', 'Per sold night')}</span>
            <span className="text-[#14171F] font-medium">
              RevPAR {formatIDR(current.revPar, true, lang)}
            </span>
          </div>
        </div>

        <div className="min-w-[240px] sm:min-w-0 snap-start rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-medium text-[#6B7280]">{t('Saldo Kas Siap Pakai', 'Available Cash Balance')}</span>
            <div className="w-8 h-8 rounded-xl bg-[#F6F5F0] flex items-center justify-center text-emerald-700">
              <Wallet className="w-4 h-4" />
            </div>
          </div>
          <div className="text-2xl font-bold tabular-nums text-[#14171F]">
            {formatIDR(summary.totalCashOnHand, compactNumbers, lang)}
          </div>
          <div className="mt-1.5 flex items-center justify-between text-xs">
            <span className="text-[#6B7280]">{t('Likuiditas sangat aman', 'Strong liquidity')}</span>
            <span className="text-emerald-700 font-medium">Direct {summary.avgDirectBooking}%</span>
          </div>
        </div>

        <div className="min-w-[240px] sm:min-w-0 snap-start rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs">
          <div className="flex items-center justify-between mb-3">
            <span className="text-xs font-medium text-[#6B7280]">{t('Estimasi Yield / ROI Tahunan', 'Estimated Annual Yield / ROI')}</span>
            <div className="w-8 h-8 rounded-xl bg-[#F6F5F0] flex items-center justify-center text-[#14171F]">
              <TrendingUp className="w-4 h-4" />
            </div>
          </div>
          <div className="text-2xl font-bold tabular-nums text-[#14171F]">
            {formatPercent(summary.annualRoiPct, false, lang)}
          </div>
          <div className="mt-1.5 flex items-center justify-between text-xs">
            <span className="text-[#6B7280]">
              {t('Aset', 'Assets')} {formatIDR(summary.totalValuation, true, lang)}
            </span>
            <span className="text-[#1d4ed8] font-medium">
              {t('Target > 10%', 'Target > 10%')}
            </span>
          </div>
        </div>
      </section>

      {/* CHART + OWNER'S ATTENTION */}
      <section className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Trend Chart */}
        <div className="lg:col-span-2 rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
            <div>
              <h3 className="text-base font-semibold text-[#14171F]">
                {t('Tren Pendapatan & Laba Bersih', 'Revenue & Net Profit Trend')}
              </h3>
              <p className="text-xs text-[#6B7280] mt-0.5">
                {periodMode === 'daily'
                  ? t('30 hari terakhir — lihat pola akhir pekan & puncak liburan', 'Last 30 days — track weekend & peak holiday patterns')
                  : periodMode === 'monthly'
                  ? t('12 bulan terakhir — perbandingan musim ramai & sepi', 'Last 12 months — high season vs low season comparison')
                  : t('5 tahun terakhir — pertumbuhan jangka panjang aset', 'Last 5 years — long-term asset growth')}
              </p>
            </div>
            <div className="flex items-center gap-4 text-xs">
              <span className="flex items-center gap-1.5 text-[#4B5563]">
                <span className="w-2.5 h-2.5 rounded-full bg-[#1d4ed8]" />
                {t('Pendapatan', 'Revenue')}
              </span>
              <span className="flex items-center gap-1.5 text-[#4B5563]">
                <span className="w-2.5 h-2.5 rounded-full bg-[#059669]" />
                {t('Laba Bersih', 'Net Profit')}
              </span>
            </div>
          </div>

          <div className="h-[290px] w-full">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={chartData} margin={{ top: 8, right: 8, left: 0, bottom: 0 }}>
                <defs>
                  <linearGradient id="revGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#1d4ed8" stopOpacity={0.18} />
                    <stop offset="95%" stopColor="#1d4ed8" stopOpacity={0} />
                  </linearGradient>
                  <linearGradient id="profitGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#10b981" stopOpacity={0.28} />
                    <stop offset="95%" stopColor="#10b981" stopOpacity={0.02} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#EFECE4" />
                <XAxis
                  dataKey="label"
                  axisLine={false}
                  tickLine={false}
                  tick={{ fill: '#6B7280', fontSize: 11 }}
                  minTickGap={16}
                />
                <YAxis
                  axisLine={false}
                  tickLine={false}
                  tick={{ fill: '#6B7280', fontSize: 11 }}
                  tickFormatter={(val: number) => formatAxisTick(val, lang)}
                  width={60}
                />
                <Tooltip
                  content={({ active, payload }) => {
                    if (!active || !payload?.length) return null;
                    const d = payload[0].payload as (typeof chartData)[0];
                    return (
                      <div className="rounded-2xl bg-[#14171F] text-white p-3.5 shadow-xl text-xs space-y-1.5 min-w-[190px]">
                        <div className="font-medium text-[#E6CA8E] pb-1 border-b border-white/10">
                          {d.fullLabel}
                        </div>
                        <div className="flex justify-between gap-4">
                          <span className="text-white/70">{t('Pendapatan', 'Revenue')}</span>
                          <span className="font-semibold tabular-nums">
                            {formatIDR(d.Pendapatan, compactNumbers, lang)}
                          </span>
                        </div>
                        <div className="flex justify-between gap-4">
                          <span className="text-white/70">{t('Pengeluaran', 'Expenses')}</span>
                          <span className="font-medium tabular-nums text-rose-300">
                            {formatIDR(d.Pengeluaran, compactNumbers, lang)}
                          </span>
                        </div>
                        <div className="flex justify-between gap-4 pt-1 border-t border-white/10">
                          <span className="text-white font-medium">{t('Laba Bersih', 'Net Profit')}</span>
                          <span className="font-bold tabular-nums text-emerald-300">
                            {formatIDR(d.LabaBersih, compactNumbers, lang)}
                          </span>
                        </div>
                      </div>
                    );
                  }}
                />
                <Area
                  type="monotone"
                  dataKey="Pendapatan"
                  stroke="#1d4ed8"
                  strokeWidth={2.2}
                  fill="url(#revGrad)"
                />
                <Area
                  type="monotone"
                  dataKey="LabaBersih"
                  stroke="#059669"
                  strokeWidth={2.5}
                  fill="url(#profitGrad)"
                />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </div>

        {/* Owner's Attention — 3 Simple Actionable Signals */}
        <div className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs flex flex-col">
          <div className="mb-4">
            <h3 className="text-base font-semibold text-[#14171F]">
              {t('Perlu Perhatian Owner', 'Owner Action Signals')}
            </h3>
            <p className="text-xs text-[#6B7280] mt-0.5">
              {t(
                'Ringkasan cepat hal penting tanpa perlu buka laporan panjang.',
                'Concise highlights without digging through long reports.'
              )}
            </p>
          </div>

          <div className="space-y-3 flex-1">
            {filteredAlerts.map((alert) => {
              const style =
                alert.type === 'opportunity'
                  ? {
                      bg: 'bg-[#FAF6EE] border-[#EAD9B7]',
                      icon: <Sparkles className="w-4 h-4 text-[#B89352]" />,
                      badge: 'text-[#8C6B2F]',
                    }
                  : alert.type === 'attention'
                  ? {
                      bg: 'bg-rose-50/70 border-rose-200/80',
                      icon: <AlertTriangle className="w-4 h-4 text-rose-600" />,
                      badge: 'text-rose-700',
                    }
                  : {
                      bg: 'bg-emerald-50/70 border-emerald-200/80',
                      icon: <CheckCircle2 className="w-4 h-4 text-emerald-700" />,
                      badge: 'text-emerald-700',
                    };

              return (
                <div key={alert.id} className={`rounded-2xl border p-4 ${style.bg}`}>
                  <div className="flex items-start gap-3">
                    <div className="mt-0.5 shrink-0">{style.icon}</div>
                    <div className="space-y-1">
                      <div className="text-sm font-semibold text-[#14171F] leading-snug">
                        {lang === 'en' && alert.titleEn ? alert.titleEn : alert.title}
                      </div>
                      <p className="text-xs text-[#4B5563] leading-relaxed">
                        {lang === 'en' && alert.summaryEn ? alert.summaryEn : alert.summary}
                      </p>
                      <div className={`text-xs font-semibold pt-0.5 ${style.badge}`}>
                        {lang === 'en' && alert.impactEn ? alert.impactEn : alert.impact}
                      </div>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </section>

      {/* LIVE ROOM INVENTORY + RECENT PAYMENTS */}
      <section className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Live Room Status */}
        <div className="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs">
          <div className="flex items-center justify-between mb-4">
            <div>
              <h3 className="text-base font-semibold text-slate-900">
                {t('Status Kamar Live (OnePMS)', 'Live Room Inventory (OnePMS)')}
              </h3>
              <p className="text-xs text-slate-500 mt-0.5">
                {t('Tersinkron langsung dari Front Office & Housekeeping', 'Synced live from Front Office & Housekeeping')}
              </p>
            </div>
            <span className="text-xs font-bold px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 tabular-nums">
              {roomStatus?.total ?? summary.totalUnits} {t('Kamar', 'Rooms')}
            </span>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div className="rounded-xl bg-emerald-50/70 border border-emerald-200/70 p-3.5">
              <div className="text-[11px] font-semibold text-emerald-700">VR Ready</div>
              <div className="text-2xl font-extrabold text-emerald-800 tabular-nums mt-1">
                {roomStatus?.vacantReady ?? 0}
              </div>
            </div>
            <div className="rounded-xl bg-blue-50/70 border border-blue-200/70 p-3.5">
              <div className="text-[11px] font-semibold text-[#1d4ed8]">
                {t('Terisi', 'Occupied')}
              </div>
              <div className="text-2xl font-extrabold text-slate-900 tabular-nums mt-1">
                {roomStatus?.occupied ?? 0}
              </div>
            </div>
            <div className="rounded-xl bg-amber-50/70 border border-amber-200/70 p-3.5">
              <div className="text-[11px] font-semibold text-amber-700">Dirty</div>
              <div className="text-2xl font-extrabold text-amber-800 tabular-nums mt-1">
                {roomStatus?.dirty ?? 0}
              </div>
            </div>
            <div className="rounded-xl bg-slate-100/90 border border-slate-200 p-3.5">
              <div className="text-[11px] font-semibold text-slate-600">OOO / OOI</div>
              <div className="text-2xl font-extrabold text-slate-700 tabular-nums mt-1">
                {roomStatus?.ooo ?? 0}
              </div>
            </div>
          </div>
        </div>

        {/* Recent Payments */}
        <div className="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs">
          <div className="flex items-center justify-between mb-4">
            <div>
              <h3 className="text-base font-semibold text-slate-900">
                {t('Penerimaan Pembayaran Terbaru', 'Recent Payments')}
              </h3>
              <p className="text-xs text-slate-500 mt-0.5">
                {t('Transaksi terbaru dari kasir & reservasi OnePMS', 'Latest transactions from OnePMS cashier & reservations')}
              </p>
            </div>
          </div>

          {recentActivity.length === 0 ? (
            <div className="rounded-xl bg-slate-50 border border-dashed border-slate-200 p-6 text-center">
              <p className="text-xs font-semibold text-slate-600">
                {t('Belum ada transaksi pembayaran tercatat.', 'No payment transactions recorded yet.')}
              </p>
              <p className="text-[11px] text-slate-400 mt-1">
                {t(
                  'Pembayaran yang masuk di OnePMS akan otomatis tampil di sini.',
                  'Incoming payments posted in OnePMS will appear here automatically.'
                )}
              </p>
            </div>
          ) : (
            <div className="space-y-2.5">
              {recentActivity.map((item) => (
                <div
                  key={item.id}
                  className="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200/70 text-xs"
                >
                  <div className="min-w-0">
                    <div className="font-semibold text-slate-800 truncate">{item.title}</div>
                    <div className="text-[11px] text-slate-500 font-mono">{item.date}</div>
                  </div>
                  <span className="font-bold tabular-nums text-emerald-700 shrink-0">
                    +{formatIDR(item.amount, compactNumbers, lang)}
                  </span>
                </div>
              ))}
            </div>
          )}
        </div>
      </section>

      {/* PORTFOLIO QUICK COMPARISON — Only shown for Multi-Property Owners */}
      {allProperties.length > 1 && (
      <section className="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs">
        <div className="flex items-center justify-between mb-4">
          <div>
            <h3 className="text-base font-semibold text-[#14171F]">
              {t('Performa per Properti', 'Performance by Property')}
            </h3>
            <p className="text-xs text-[#6B7280] mt-0.5">
              {t(
                'Klik salah satu properti untuk fokus melihat laporan properti tersebut.',
                'Click any property to focus exclusively on its performance.'
              )}
            </p>
          </div>
          {selectedPropertyId !== 'all' && (
            <button
              onClick={() => onSelectProperty('all')}
              className="text-xs font-medium text-[#1d4ed8] hover:underline cursor-pointer"
            >
              {t('Tampilkan Semua Properti', 'Show All Properties')}
            </button>
          )}
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          {allProperties.map((prop) => {
            const propSeries = aggregateSeries([prop], periodMode);
            const latest = propSeries[propSeries.length - 1];
            const isSelected = selectedPropertyId === prop.id;

            return (
              <button
                key={prop.id}
                onClick={() => onSelectProperty(isSelected ? 'all' : prop.id)}
                className={`text-left rounded-2xl p-5 border transition-all cursor-pointer ${
                  isSelected
                    ? 'border-[#14171F] bg-[#FAF9F5] ring-1 ring-[#14171F]'
                    : 'border-[#E7E4DC] hover:border-[#C5A059] bg-white'
                }`}
              >
                <div className="flex items-start justify-between gap-2 mb-3">
                  <div>
                    <div className="flex items-center gap-1.5">
                      <Building2 className="w-3.5 h-3.5 text-[#B89352]" />
                      <span className="text-[11px] font-medium uppercase tracking-wider text-[#6B7280]">
                        {prop.location}
                      </span>
                    </div>
                    <h4 className="text-sm font-bold text-[#14171F] mt-0.5">{prop.name}</h4>
                  </div>
                  <ChevronRight className="w-4 h-4 text-[#9CA3AF]" />
                </div>

                <div className="flex items-baseline justify-between mb-2">
                  <span className="text-xs text-[#6B7280]">{t('Laba Bersih', 'Net Profit')}</span>
                  <span className="text-lg font-bold tabular-nums text-[#14171F]">
                    {formatIDR(latest.netProfit, compactNumbers, lang)}
                  </span>
                </div>

                <div className="grid grid-cols-3 gap-2 pt-3 border-t border-[#F0EDE6] text-xs">
                  <div>
                    <div className="text-[#6B7280]">Margin</div>
                    <div className="font-semibold text-emerald-700 tabular-nums">
                      {formatPercent(latest.profitMargin, false, lang)}
                    </div>
                  </div>
                  <div>
                    <div className="text-[#6B7280]">{t('Okupansi', 'Occupancy')}</div>
                    <div className="font-semibold text-[#14171F] tabular-nums">
                      {formatPercent(latest.occupancy, false, lang)}
                    </div>
                  </div>
                  <div>
                    <div className="text-[#6B7280]">{t('Unit', 'Units')}</div>
                    <div className="font-semibold text-[#14171F] tabular-nums">
                      {prop.totalUnits} {t('kmr', 'rms')}
                    </div>
                  </div>
                </div>
              </button>
            );
          })}
        </div>
      </section>
      )}
    </div>
  );
};

