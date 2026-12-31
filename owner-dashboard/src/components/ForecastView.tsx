import React, { useMemo, useState } from 'react';
import {
  Area,
  CartesianGrid,
  ComposedChart,
  Line,
  ReferenceLine,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts';
import { RotateCcw, ShieldCheck, Sliders, Sparkles, TrendingUp } from 'lucide-react';
import { PropertyAsset, ScenarioMode } from '../types';
import { ExecutiveSummary, buildForecastSeries } from '../utils/analytics';
import { formatAxisTick, formatIDR, formatPercent, localizeLabel } from '../utils/format';
import { useLang } from '../i18n/LanguageContext';

interface ForecastViewProps {
  properties: PropertyAsset[];
  summary: ExecutiveSummary;
  compactNumbers: boolean;
}

const SCENARIOS: { id: ScenarioMode; label: string; desc: string }[] = [
  { id: 'conservative', label: 'Konservatif', desc: 'Asumsi pasar melambat' },
  { id: 'realistic', label: 'Realistis', desc: 'Sesuai tren berjalan' },
  { id: 'optimistic', label: 'Optimis', desc: 'High season maksimal' },
];

export const ForecastView: React.FC<ForecastViewProps> = ({
  properties,
  summary,
  compactNumbers,
}) => {
  const { lang, t } = useLang();
  const [scenario, setScenario] = useState<ScenarioMode>('realistic');
  const [occDelta, setOccDelta] = useState<number>(0);
  const [adrDelta, setAdrDelta] = useState<number>(0);
  const [costDelta, setCostDelta] = useState<number>(0);

  const scenarios: { id: ScenarioMode; label: string }[] = [
    { id: 'conservative', label: t('Konservatif', 'Conservative') },
    { id: 'realistic', label: t('Realistis', 'Realistic') },
    { id: 'optimistic', label: t('Optimis', 'Optimistic') },
  ];

  const forecast = useMemo(
    () => buildForecastSeries(properties, scenario, occDelta, adrDelta, costDelta),
    [properties, scenario, occDelta, adrDelta, costDelta]
  );

  const isCustomized = occDelta !== 0 || adrDelta !== 0 || costDelta !== 0;
  const safetyBufferPts = Number((summary.current.occupancy - summary.breakEvenOccupancy).toFixed(1));

  const handleReset = () => {
    setScenario('realistic');
    setOccDelta(0);
    setAdrDelta(0);
    setCostDelta(0);
  };

  return (
    <div className="space-y-6">
      {/* Top Scenario Selector & Projected Highlights */}
      <section className="rounded-2xl pms-hero-gradient text-white p-6 sm:p-8 shadow-lg shadow-blue-900/15">
        <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-6 border-b border-white/10">
          <div>
            <span className="text-xs font-bold uppercase tracking-[0.14em] text-blue-200">
              {t('Proyeksi Laba OnePMS', 'OnePMS Profit Projection')}
            </span>
            <h2 className="text-2xl sm:text-3xl font-semibold mt-1">
              {t('Forecast 12 Bulan ke Depan', '12-Month Profit Forecast')}
            </h2>
            <p className="text-xs text-white/65 mt-1">
              {t(
                'Pilih skenario atau geser simulasi di bawah untuk melihat dampak langsung ke laba bersih Anda.',
                'Choose a scenario or adjust sliders below to see immediate impact on your net profit.'
              )}
            </p>
          </div>

          <div className="inline-flex p-1 rounded-2xl bg-white/[0.07] border border-white/10 self-start">
            {scenarios.map((sc) => (
              <button
                key={sc.id}
                onClick={() => setScenario(sc.id)}
                className={`px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer ${
                  scenario === sc.id
                    ? 'bg-amber-400 text-slate-900 shadow-sm'
                    : 'text-white/75 hover:text-white'
                }`}
              >
                {sc.label}
              </button>
            ))}
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6">
          <div className="rounded-2xl bg-white/[0.06] border border-white/10 p-5">
            <div className="text-xs text-white/60">{t('Estimasi Laba 30 Hari', '30-Day Est. Profit')}</div>
            <div className="text-2xl sm:text-3xl font-bold tabular-nums mt-1.5 text-white">
              {formatIDR(forecast.next30DaysProfit, compactNumbers, lang)}
            </div>
            <div className="text-xs text-amber-300 mt-1.5">{t('Bulan depan (proyeksi)', 'Next month (projected)')}</div>
          </div>

          <div className="rounded-2xl bg-white/[0.06] border border-white/10 p-5">
            <div className="text-xs text-white/60">{t('Estimasi Laba 6 Bulan', '6-Month Est. Profit')}</div>
            <div className="text-2xl sm:text-3xl font-bold tabular-nums mt-1.5 text-white">
              {formatIDR(forecast.next6MonthsProfit, compactNumbers, lang)}
            </div>
            <div className="text-xs text-emerald-300 mt-1.5">{t('Semester 1 · 2027', 'H1 · 2027')}</div>
          </div>

          <div className="rounded-2xl bg-gradient-to-br from-amber-400/20 to-white/[0.06] border border-amber-300/35 p-5">
            <div className="text-xs text-amber-200 flex items-center gap-1.5">
              <Sparkles className="w-3.5 h-3.5" />
              {t('Estimasi Laba 12 Bulan', '12-Month Est. Profit')}
            </div>
            <div className="text-2xl sm:text-3xl font-bold tabular-nums mt-1.5 text-white">
              {formatIDR(forecast.next12MonthsProfit, compactNumbers, lang)}
            </div>
            <div className="text-xs text-white/80 mt-1.5 flex items-center justify-between">
              <span>Margin {formatPercent(forecast.projectedMarginPct, false, lang)}</span>
              <span className="text-amber-300 font-semibold">
                ROI {formatPercent(forecast.projectedRoiPct, false, lang)}/{t('thn', 'yr')}
              </span>
            </div>
          </div>
        </div>
      </section>

      {/* Interactive Chart + Simple Executive Sliders */}
      <section className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {/* Forecast Chart */}
        <div className="lg:col-span-2 rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
            <div>
              <h3 className="text-base font-semibold text-[#14171F]">
                {t('Kurva Aktual → Proyeksi Laba Bersih', 'Actual → Projected Net Profit Curve')}
              </h3>
              <p className="text-xs text-[#6B7280]">
                {t(
                  '6 bulan aktual terakhir disambung 12 bulan proyeksi beserta rentang optimis–konservatif.',
                  'Last 6 actual months followed by 12 projected months with conservative–optimistic band.'
                )}
              </p>
            </div>
            <div className="flex items-center gap-3 text-xs">
              <span className="flex items-center gap-1.5 text-[#4B5563]">
                <span className="w-2.5 h-2.5 rounded-full bg-[#14171F]" /> {t('Aktual', 'Actual')}
              </span>
              <span className="flex items-center gap-1.5 text-[#4B5563]">
                <span className="w-2.5 h-2.5 rounded-full bg-[#B89352]" /> {t('Proyeksi', 'Forecast')}
              </span>
            </div>
          </div>

          <div className="h-[310px] w-full">
            <ResponsiveContainer width="100%" height="100%">
              <ComposedChart data={forecast.points} margin={{ top: 10, right: 10, left: 0, bottom: 0 }}>
                <defs>
                  <linearGradient id="optBand" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#C5A059" stopOpacity={0.22} />
                    <stop offset="95%" stopColor="#C5A059" stopOpacity={0.02} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#EFECE4" />
                <XAxis
                  dataKey="label"
                  axisLine={false}
                  tickLine={false}
                  tickFormatter={(v: string) => localizeLabel(v, lang)}
                  tick={{ fill: '#6B7280', fontSize: 11 }}
                  minTickGap={16}
                />
                <YAxis
                  axisLine={false}
                  tickLine={false}
                  tick={{ fill: '#6B7280', fontSize: 11 }}
                  tickFormatter={(v: number) => formatAxisTick(v, lang)}
                  width={60}
                />
                <ReferenceLine
                  x="Des 26"
                  stroke="#9CA3AF"
                  strokeDasharray="4 4"
                  label={{
                    value: t('Hari Ini', 'Today'),
                    position: 'top',
                    fill: '#6B7280',
                    fontSize: 10,
                  }}
                />
                <Tooltip
                  content={({ active, payload }) => {
                    if (!active || !payload?.length) return null;
                    const pt = payload[0].payload;
                    return (
                      <div className="rounded-2xl bg-[#14171F] text-white p-3.5 shadow-xl text-xs space-y-1.5 min-w-[205px]">
                        <div className="flex items-center justify-between border-b border-white/10 pb-1">
                          <span className="font-semibold text-[#E6CA8E]">{localizeLabel(pt.label, lang)}</span>
                          <span className="text-[10px] px-1.5 py-0.5 rounded bg-white/10">
                            {pt.isActual ? t('Aktual', 'Actual') : t('Proyeksi', 'Forecast')}
                          </span>
                        </div>
                        <div className="flex justify-between gap-4">
                          <span className="text-white/70">{t('Laba Bersih', 'Net Profit')}</span>
                          <span className="font-bold tabular-nums text-emerald-300">
                            {formatIDR(pt.projectedProfit, compactNumbers, lang)}
                          </span>
                        </div>
                        <div className="flex justify-between gap-4">
                          <span className="text-white/70">{t('Pendapatan', 'Revenue')}</span>
                          <span className="tabular-nums">
                            {formatIDR(pt.projectedRevenue, compactNumbers, lang)}
                          </span>
                        </div>
                        {!pt.isActual && (
                          <div className="pt-1 border-t border-white/10 text-[11px] text-white/60 flex justify-between">
                            <span>{t('Rentang:', 'Range:')}</span>
                            <span className="tabular-nums">
                              {formatIDR(pt.conservativeProfit, true, lang)} –{' '}
                              {formatIDR(pt.optimisticProfit, true, lang)}
                            </span>
                          </div>
                        )}
                      </div>
                    );
                  }}
                />
                <Area
                  type="monotone"
                  dataKey="optimisticProfit"
                  stroke="none"
                  fill="url(#optBand)"
                />
                <Line
                  type="monotone"
                  dataKey="projectedProfit"
                  stroke="#B89352"
                  strokeWidth={2.5}
                  strokeDasharray="6 4"
                  dot={false}
                />
                <Line
                  type="monotone"
                  dataKey="actualProfit"
                  stroke="#14171F"
                  strokeWidth={3}
                  dot={{ r: 3.5, fill: '#14171F' }}
                />
              </ComposedChart>
            </ResponsiveContainer>
          </div>
        </div>

        {/* Simple Executive Sliders ("Simulasi Cepat") */}
        <div className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs flex flex-col justify-between">
          <div>
            <div className="flex items-center justify-between mb-5">
              <div className="flex items-center gap-2">
                <div className="w-8 h-8 rounded-xl bg-[#FAF6EE] flex items-center justify-center text-[#B89352]">
                  <Sliders className="w-4 h-4" />
                </div>
                <div>
                  <h3 className="text-base font-semibold text-[#14171F]">
                    {t('Simulasi Cepat', 'Quick What-If Simulator')}
                  </h3>
                  <p className="text-[11px] text-[#6B7280]">
                    {t('Geser untuk uji skenario bisnis', 'Slide to test business scenarios')}
                  </p>
                </div>
              </div>
              {isCustomized && (
                <button
                  onClick={handleReset}
                  className="inline-flex items-center gap-1 text-xs font-medium text-[#B89352] hover:underline cursor-pointer"
                >
                  <RotateCcw className="w-3 h-3" /> Reset
                </button>
              )}
            </div>

            <div className="space-y-5">
              {/* Slider 1 */}
              <div>
                <div className="flex justify-between text-xs mb-2">
                  <span className="font-medium text-[#1F2937]">
                    {t('Perubahan Okupansi', 'Occupancy Change')}
                  </span>
                  <span
                    className={`font-bold tabular-nums ${
                      occDelta > 0
                        ? 'text-emerald-700'
                        : occDelta < 0
                        ? 'text-rose-700'
                        : 'text-[#14171F]'
                    }`}
                  >
                    {occDelta > 0 ? `+${occDelta}%` : `${occDelta}%`}
                  </span>
                </div>
                <input
                  type="range"
                  min={-15}
                  max={15}
                  step={1}
                  value={occDelta}
                  onChange={(e) => setOccDelta(Number(e.target.value))}
                  className="w-full pms-slider"
                />
                <div className="flex justify-between text-[10px] text-[#9CA3AF] mt-1">
                  <span>{t('-15% (Sepi)', '-15% (Low)')}</span>
                  <span>Normal</span>
                  <span>{t('+15% (Ramai)', '+15% (Peak)')}</span>
                </div>
              </div>

              {/* Slider 2 */}
              <div>
                <div className="flex justify-between text-xs mb-2">
                  <span className="font-medium text-[#1F2937]">
                    {t('Kenaikan Tarif Kamar (ADR)', 'Room Rate Change (ADR)')}
                  </span>
                  <span
                    className={`font-bold tabular-nums ${
                      adrDelta > 0
                        ? 'text-emerald-700'
                        : adrDelta < 0
                        ? 'text-rose-700'
                        : 'text-[#14171F]'
                    }`}
                  >
                    {adrDelta > 0 ? `+${adrDelta}%` : `${adrDelta}%`}
                  </span>
                </div>
                <input
                  type="range"
                  min={-15}
                  max={20}
                  step={1}
                  value={adrDelta}
                  onChange={(e) => setAdrDelta(Number(e.target.value))}
                  className="w-full pms-slider"
                />
                <div className="flex justify-between text-[10px] text-[#9CA3AF] mt-1">
                  <span>{t('-15% (Diskon)', '-15% (Discount)')}</span>
                  <span>Normal</span>
                  <span>+20% (Premium)</span>
                </div>
              </div>

              {/* Slider 3 */}
              <div>
                <div className="flex justify-between text-xs mb-2">
                  <span className="font-medium text-[#1F2937]">
                    {t('Efisiensi Biaya Operasional', 'Operating Cost Efficiency')}
                  </span>
                  <span
                    className={`font-bold tabular-nums ${
                      costDelta < 0
                        ? 'text-emerald-700'
                        : costDelta > 0
                        ? 'text-rose-700'
                        : 'text-[#14171F]'
                    }`}
                  >
                    {costDelta > 0
                      ? `+${costDelta}% ${t('biaya', 'cost')}`
                      : costDelta < 0
                      ? `${t('Hemat', 'Save')} ${Math.abs(costDelta)}%`
                      : '0%'}
                  </span>
                </div>
                <input
                  type="range"
                  min={-15}
                  max={10}
                  step={1}
                  value={costDelta}
                  onChange={(e) => setCostDelta(Number(e.target.value))}
                  className="w-full pms-slider"
                />
                <div className="flex justify-between text-[10px] text-[#9CA3AF] mt-1">
                  <span>{t('Hemat 15%', 'Save 15%')}</span>
                  <span>Normal</span>
                  <span>{t('Naik 10%', '+10% Cost')}</span>
                </div>
              </div>
            </div>
          </div>

          {/* Break-even safety box */}
          <div className="mt-6 rounded-2xl bg-[#FAF8F3] border border-[#EAE4D6] p-4">
            <div className="flex items-center gap-2 text-xs font-semibold text-[#14171F]">
              <ShieldCheck className="w-4 h-4 text-emerald-700" />
              {t('Titik Impas (Break-Even Point)', 'Break-Even Occupancy')}
            </div>
            <div className="flex items-baseline justify-between mt-2">
              <span className="text-2xl font-bold tabular-nums text-[#14171F]">
                {formatPercent(summary.breakEvenOccupancy, false, lang)}
              </span>
              <span className="text-xs font-medium text-emerald-700 flex items-center gap-1">
                <TrendingUp className="w-3.5 h-3.5" />
                +{safetyBufferPts}% {t('di atas impas', 'above break-even')}
              </span>
            </div>
            <p className="text-[11px] text-[#6B7280] mt-1 leading-relaxed">
              {t('Selama okupansi di atas', 'As long as occupancy stays above')}{' '}
              <strong>{formatPercent(summary.breakEvenOccupancy, false, lang)}</strong>,{' '}
              {t('properti Anda otomatis mencetak laba bersih.', 'your property generates net profit.')}
            </p>
          </div>
        </div>
      </section>
    </div>
  );
};

