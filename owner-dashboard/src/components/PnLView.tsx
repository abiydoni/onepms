import React, { useState } from 'react';
import {
  Bar,
  BarChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import { Download, Plus, Printer, TrendingDown, TrendingUp } from 'lucide-react';
import { PeriodMode } from '../types';
import { AggregatedPoint } from '../utils/analytics';
import { formatAxisTick, formatIDR, formatPercent, localizeLabel } from '../utils/format';
import { useLang } from '../i18n/LanguageContext';

interface PnLViewProps {
  series: AggregatedPoint[];
  periodMode: PeriodMode;
  compactNumbers: boolean;
  onOpenQuickEntry: () => void;
  selectedPropertyName: string;
}

export const PnLView: React.FC<PnLViewProps> = ({
  series,
  periodMode,
  compactNumbers,
  onOpenQuickEntry,
  selectedPropertyName,
}) => {
  const { lang, t } = useLang();
  const [selectedIndex, setSelectedIndex] = useState<number>(series.length - 1);
  const safeIndex = Math.min(selectedIndex, series.length - 1);
  const active = series[safeIndex];
  const prev = series[Math.max(0, safeIndex - 1)];

  const revenueRows = [
    { label: t('Pendapatan Kamar (Room)', 'Room Revenue'), value: active.revenue.rooms, color: '#1d4ed8' },
    { label: t('Restoran & F&B', 'Restaurant & F&B'), value: active.revenue.fnb, color: '#3b82f6' },
    { label: t('Spa, Laundry & Layanan', 'Spa, Laundry & Services'), value: active.revenue.spaAndServices, color: '#059669' },
    { label: t('Event & Sewa Venue', 'Events & Venue Rental'), value: active.revenue.events, color: '#64748b' },
  ];

  const expenseRows = [
    { label: t('Gaji, Tunjangan & Tim', 'Payroll & Staff'), value: active.expense.payroll, color: '#334155' },
    { label: t('Listrik, Air & Operasional', 'Utilities & Operations'), value: active.expense.utilitiesAndOps, color: '#64748b' },
    { label: t('Bahan Baku F&B', 'F&B Cost of Goods'), value: active.expense.fnbCost, color: '#f59e0b' },
    { label: t('Perawatan & Maintenance', 'Maintenance & Repairs'), value: active.expense.maintenance, color: '#94a3b8' },
    { label: t('Marketing & Komisi OTA', 'Marketing & OTA Commissions'), value: active.expense.marketingAndOta, color: '#dc2626' },
  ];

  const profitDelta =
    prev && prev.netProfit !== 0
      ? ((active.netProfit - prev.netProfit) / Math.abs(prev.netProfit)) * 100
      : 0;

  const handleExportCsv = () => {
    const headers = [
      'Periode',
      'Kamar',
      'F&B',
      'Spa & Layanan',
      'Event',
      'Total Pendapatan',
      'Gaji',
      'Operasional',
      'Bahan F&B',
      'Maintenance',
      'Marketing/OTA',
      'Total Pengeluaran',
      'Laba Bersih',
      'Margin (%)',
      'Okupansi (%)',
    ];

    const rows = series.map((pt) => [
      pt.fullLabel,
      pt.revenue.rooms,
      pt.revenue.fnb,
      pt.revenue.spaAndServices,
      pt.revenue.events,
      pt.totalRevenue,
      pt.expense.payroll,
      pt.expense.utilitiesAndOps,
      pt.expense.fnbCost,
      pt.expense.maintenance,
      pt.expense.marketingAndOta,
      pt.totalExpense,
      pt.netProfit,
      pt.profitMargin.toFixed(1),
      pt.occupancy.toFixed(1),
    ]);

    const csv = [headers.join(','), ...rows.map((r) => r.join(','))].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Laporan-Laba-Rugi-${periodMode}-${selectedPropertyName.replace(/\s+/g, '-')}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <div className="space-y-6">
      {/* Header & Period Picker */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white border border-[#E7E4DC] rounded-3xl p-5 shadow-xs">
        <div>
          <h2 className="text-lg font-bold text-[#14171F]">
            {t('Laporan Laba Rugi (Profit & Loss)', 'Profit & Loss Statement (P&L)')}
          </h2>
          <p className="text-xs text-[#6B7280] mt-0.5">
            {selectedPropertyName} ·{' '}
            {t(
              'Pilih periode spesifik untuk memeriksa rincian pemasukan & biaya.',
              'Select a specific period to inspect revenue & expense breakdowns.'
            )}
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2.5 no-print">
          <select
            value={safeIndex}
            onChange={(e) => setSelectedIndex(Number(e.target.value))}
            className="text-xs font-medium bg-[#F6F5F0] border border-[#E2DFD5] rounded-xl px-3.5 py-2.5 text-[#14171F] focus:outline-none focus:border-[#B89352]"
          >
            {series.map((pt, idx) => (
              <option key={pt.id} value={idx}>
                {localizeLabel(pt.fullLabel, lang)}
              </option>
            ))}
          </select>

          <button
            onClick={onOpenQuickEntry}
            className="inline-flex items-center gap-1.5 text-xs font-bold px-3.5 py-2.5 rounded-xl pms-gradient text-white hover:brightness-110 transition cursor-pointer"
          >
            <Plus className="w-3.5 h-3.5" />
            {t('Catat Cepat', 'Quick Entry')}
          </button>

          <button
            onClick={handleExportCsv}
            className="inline-flex items-center gap-1.5 text-xs font-medium px-3.5 py-2.5 rounded-xl bg-white border border-[#E2DFD5] text-[#14171F] hover:bg-[#F6F5F0] transition cursor-pointer"
          >
            <Download className="w-3.5 h-3.5" />
            CSV
          </button>

          <button
            onClick={() => window.print()}
            className="inline-flex items-center gap-1.5 text-xs font-medium px-3.5 py-2.5 rounded-xl bg-white border border-[#E2DFD5] text-[#14171F] hover:bg-[#F6F5F0] transition cursor-pointer"
          >
            <Printer className="w-3.5 h-3.5" />
            {t('Cetak / PDF', 'Print / PDF')}
          </button>
        </div>
      </div>

      {/* 3 Simple Summary Pillars */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div className="rounded-2xl bg-white border border-[#E7E4DC] p-5">
          <div className="text-xs font-medium text-[#6B7280] flex items-center gap-1.5">
            <TrendingUp className="w-3.5 h-3.5 text-emerald-600" />
            {t('Total Pendapatan', 'Total Revenue')} ({localizeLabel(active.label, lang)})
          </div>
          <div className="text-2xl font-bold tabular-nums text-[#14171F] mt-2">
            {formatIDR(active.totalRevenue, compactNumbers, lang)}
          </div>
          <div className="text-xs text-[#6B7280] mt-1">
            {t('Okupansi', 'Occupancy')} {formatPercent(active.occupancy, false, lang)} · ADR {formatIDR(active.adr, true, lang)}
          </div>
        </div>

        <div className="rounded-2xl bg-white border border-[#E7E4DC] p-5">
          <div className="text-xs font-medium text-[#6B7280] flex items-center gap-1.5">
            <TrendingDown className="w-3.5 h-3.5 text-rose-600" />
            {t('Total Pengeluaran', 'Total Expenses')} ({localizeLabel(active.label, lang)})
          </div>
          <div className="text-2xl font-bold tabular-nums text-[#14171F] mt-2">
            {formatIDR(active.totalExpense, compactNumbers, lang)}
          </div>
          <div className="text-xs text-[#6B7280] mt-1">
            {t('Rasio biaya', 'Expense ratio')}{' '}
            {formatPercent(
              active.totalRevenue > 0 ? (active.totalExpense / active.totalRevenue) * 100 : 0,
              false,
              lang
            )}{' '}
            {t('dari pendapatan', 'of revenue')}
          </div>
        </div>

        <div className="rounded-2xl pms-hero-gradient text-white p-5">
          <div className="text-xs font-semibold text-blue-200">
            {t('Laba Bersih', 'Net Profit')} ({localizeLabel(active.fullLabel, lang)})
          </div>
          <div className="text-2xl font-bold tabular-nums mt-2">
            {formatIDR(active.netProfit, compactNumbers, lang)}
          </div>
          <div className="text-xs text-white/70 mt-1 flex items-center justify-between">
            <span>Margin {formatPercent(active.profitMargin, false, lang)}</span>
            <span className={profitDelta >= 0 ? 'text-emerald-300' : 'text-rose-300'}>
              {formatPercent(profitDelta, true, lang)} {t('vs periode sblmnya', 'vs prev period')}
            </span>
          </div>
        </div>
      </div>

      {/* Side-by-side Executive P&L Breakdown */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Revenue Card */}
        <div className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs">
          <div className="flex items-center justify-between pb-4 border-b border-[#EFECE4]">
            <div>
              <h3 className="text-base font-semibold text-[#14171F]">
                {t('Sumber Pendapatan', 'Revenue Breakdown')}
              </h3>
              <p className="text-xs text-[#6B7280]">
                {t('Dari mana uang masuk', 'Where revenue comes from')}
              </p>
            </div>
            <span className="text-base font-bold tabular-nums text-emerald-700">
              {formatIDR(active.totalRevenue, compactNumbers, lang)}
            </span>
          </div>

          <div className="space-y-4 mt-5">
            {revenueRows.map((row) => {
              const share =
                active.totalRevenue > 0 ? (row.value / active.totalRevenue) * 100 : 0;
              return (
                <div key={row.label} className="space-y-1.5">
                  <div className="flex items-center justify-between text-sm">
                    <span className="font-medium text-[#1F2937]">{row.label}</span>
                    <div className="flex items-center gap-3 tabular-nums">
                      <span className="text-xs text-[#6B7280]">{formatPercent(share, false, lang)}</span>
                      <span className="font-semibold text-[#14171F] min-w-[92px] text-right">
                        {formatIDR(row.value, compactNumbers, lang)}
                      </span>
                    </div>
                  </div>
                  <div className="h-2 rounded-full bg-[#F3F1EB] overflow-hidden">
                    <div
                      className="h-full rounded-full transition-all duration-500"
                      style={{ width: `${share}%`, backgroundColor: row.color }}
                    />
                  </div>
                </div>
              );
            })}
          </div>
        </div>

        {/* Expense Card */}
        <div className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs">
          <div className="flex items-center justify-between pb-4 border-b border-[#EFECE4]">
            <div>
              <h3 className="text-base font-semibold text-[#14171F]">
                {t('Pos Pengeluaran', 'Expense Breakdown')}
              </h3>
              <p className="text-xs text-[#6B7280]">
                {t('Ke mana biaya operasional keluar', 'Where operating costs go')}
              </p>
            </div>
            <span className="text-base font-bold tabular-nums text-rose-700">
              -{formatIDR(active.totalExpense, compactNumbers, lang)}
            </span>
          </div>

          <div className="space-y-4 mt-5">
            {expenseRows.map((row) => {
              const share =
                active.totalExpense > 0 ? (row.value / active.totalExpense) * 100 : 0;
              return (
                <div key={row.label} className="space-y-1.5">
                  <div className="flex items-center justify-between text-sm">
                    <span className="font-medium text-[#1F2937]">{row.label}</span>
                    <div className="flex items-center gap-3 tabular-nums">
                      <span className="text-xs text-[#6B7280]">{formatPercent(share, false, lang)}</span>
                      <span className="font-semibold text-[#14171F] min-w-[92px] text-right">
                        {formatIDR(row.value, compactNumbers, lang)}
                      </span>
                    </div>
                  </div>
                  <div className="h-2 rounded-full bg-[#F3F1EB] overflow-hidden">
                    <div
                      className="h-full rounded-full transition-all duration-500"
                      style={{ width: `${share}%`, backgroundColor: row.color }}
                    />
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      </div>

      {/* Bar Comparison Chart across Periods */}
      <div className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
          <div>
            <h3 className="text-base font-semibold text-[#14171F]">
              {t('Perbandingan Pendapatan vs Pengeluaran', 'Revenue vs Expenses Comparison')} (
              {periodMode === 'daily'
                ? t('Harian', 'Daily')
                : periodMode === 'monthly'
                ? t('Bulanan', 'Monthly')
                : t('Tahunan', 'Yearly')}
              )
            </h3>
            <p className="text-xs text-[#6B7280]">
              {t(
                'Klik batang grafik untuk langsung melihat rincian periode tersebut di atas.',
                'Click any bar to inspect that period’s detailed breakdown above.'
              )}
            </p>
          </div>
          <div className="flex items-center gap-4 text-xs">
            <span className="flex items-center gap-1.5 text-[#4B5563]">
              <span className="w-2.5 h-2.5 rounded-sm bg-[#1d4ed8]" /> {t('Pendapatan', 'Revenue')}
            </span>
            <span className="flex items-center gap-1.5 text-[#4B5563]">
              <span className="w-2.5 h-2.5 rounded-sm bg-[#cbd5e1]" /> {t('Pengeluaran', 'Expenses')}
            </span>
            <span className="flex items-center gap-1.5 text-[#4B5563]">
              <span className="w-2.5 h-2.5 rounded-sm bg-[#059669]" /> {t('Laba Bersih', 'Net Profit')}
            </span>
          </div>
        </div>

        <div className="h-[270px] w-full">
          <ResponsiveContainer width="100%" height="100%">
            <BarChart
              data={series}
              margin={{ top: 8, right: 8, left: 0, bottom: 0 }}
              onClick={(state) => {
                if (state && typeof state.activeTooltipIndex === 'number') {
                  setSelectedIndex(state.activeTooltipIndex);
                }
              }}
            >
              <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#EFECE4" />
              <XAxis
                dataKey="label"
                axisLine={false}
                tickLine={false}
                tickFormatter={(v: string) => localizeLabel(v, lang)}
                tick={{ fill: '#6B7280', fontSize: 11 }}
              />
              <YAxis
                axisLine={false}
                tickLine={false}
                tick={{ fill: '#6B7280', fontSize: 11 }}
                tickFormatter={(v: number) => formatAxisTick(v, lang)}
                width={60}
              />
              <Tooltip
                cursor={{ fill: '#F6F5F0' }}
                content={({ active: isActive, payload }) => {
                  if (!isActive || !payload?.length) return null;
                  const pt = payload[0].payload as AggregatedPoint;
                  return (
                    <div className="rounded-2xl bg-[#14171F] text-white p-3.5 shadow-xl text-xs space-y-1.5">
                      <div className="font-medium text-[#E6CA8E]">{localizeLabel(pt.fullLabel, lang)}</div>
                      <div className="flex justify-between gap-4">
                        <span className="text-white/70">{t('Pendapatan', 'Revenue')}</span>
                        <span className="font-semibold tabular-nums">
                          {formatIDR(pt.totalRevenue, compactNumbers, lang)}
                        </span>
                      </div>
                      <div className="flex justify-between gap-4">
                        <span className="text-white/70">{t('Pengeluaran', 'Expenses')}</span>
                        <span className="tabular-nums text-rose-300">
                          {formatIDR(pt.totalExpense, compactNumbers, lang)}
                        </span>
                      </div>
                      <div className="flex justify-between gap-4 pt-1 border-t border-white/10">
                        <span className="font-medium">{t('Laba Bersih', 'Net Profit')}</span>
                        <span className="font-bold tabular-nums text-emerald-300">
                          {formatIDR(pt.netProfit, compactNumbers, lang)} ({formatPercent(pt.profitMargin, false, lang)})
                        </span>
                      </div>
                    </div>
                  );
                }}
              />
              <Bar dataKey="totalRevenue" fill="#1d4ed8" radius={[6, 6, 0, 0]} maxBarSize={24} />
              <Bar dataKey="totalExpense" fill="#cbd5e1" radius={[6, 6, 0, 0]} maxBarSize={24} />
              <Bar dataKey="netProfit" fill="#059669" radius={[6, 6, 0, 0]} maxBarSize={24} />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </div>
    </div>
  );
};

