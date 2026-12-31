import React from 'react';
import {
  Building2,
  CalendarClock,
  CheckCircle2,
  Globe,
  MapPin,
  Star,
  Wallet,
} from 'lucide-react';
import { PropertyAsset, UpcomingBill } from '../types';
import { aggregateSeries } from '../utils/analytics';
import { formatIDR, formatPercent } from '../utils/format';
import { useLang } from '../i18n/LanguageContext';

interface PortfolioViewProps {
  properties: PropertyAsset[];
  allProperties: PropertyAsset[];
  bills: UpcomingBill[];
  onToggleBillStatus: (id: string) => void;
  compactNumbers: boolean;
}

export const PortfolioView: React.FC<PortfolioViewProps> = ({
  properties,
  bills,
  onToggleBillStatus,
  compactNumbers,
}) => {
  const { lang, t } = useLang();
  const totalValuation = properties.reduce((acc, p) => acc + p.assetValuation, 0);

  const billCategoryLabel = (cat: UpcomingBill['category']) => {
    if (lang !== 'en') return cat;
    const map: Record<UpcomingBill['category'], string> = {
      Gaji: 'Payroll',
      Pajak: 'Tax',
      Cicilan: 'Loan',
      Vendor: 'Vendor',
      Perawatan: 'Maintenance',
    };
    return map[cat] || cat;
  };
  const totalUnits = properties.reduce((acc, p) => acc + p.totalUnits, 0);
  const totalCash = properties.reduce((acc, p) => acc + p.cashOnHand, 0);

  // Aggregate booking channels
  const channelMap = new Map<string, { share: number; color: string; commissionRate: number }>();
  for (const prop of properties) {
    const weight = prop.totalUnits / (totalUnits || 1);
    for (const ch of prop.channels) {
      const existing = channelMap.get(ch.name);
      if (existing) {
        existing.share += ch.share * weight;
      } else {
        channelMap.set(ch.name, {
          share: ch.share * weight,
          color: ch.color,
          commissionRate: ch.commissionRate,
        });
      }
    }
  }
  const channels = Array.from(channelMap.entries()).map(([name, val]) => ({
    name,
    share: Number(val.share.toFixed(1)),
    color: val.color,
    commissionRate: val.commissionRate,
  }));

  const relevantBills = bills.filter(
    (b) => b.propertyId === 'all' || properties.some((p) => p.id === b.propertyId)
  );
  const pendingBillsTotal = relevantBills
    .filter((b) => b.status !== 'Lunas')
    .reduce((acc, b) => acc + b.amount, 0);

  return (
    <div className="space-y-6">
      {/* Portfolio Asset Header */}
      <section className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <span className="text-xs font-semibold uppercase tracking-[0.14em] text-[#1d4ed8]">
            {t('Portofolio & Kesehatan Aset', 'Portfolio & Asset Health')}
          </span>
          <h2 className="text-xl font-bold text-[#14171F] mt-1">
            {t('Total Valuasi Aset:', 'Total Asset Valuation:')}{' '}
            {formatIDR(totalValuation, compactNumbers, lang)}
          </h2>
          <p className="text-xs text-[#6B7280] mt-0.5">
            {properties.length} {t('properti aktif', 'active properties')} · {totalUnits}{' '}
            {t('total unit kamar/villa', 'total units')} · {t('Kas siap pakai', 'Available cash')}{' '}
            <strong className="text-[#14171F]">{formatIDR(totalCash, compactNumbers, lang)}</strong>
          </p>
        </div>
      </section>

      {/* Per-Property Executive Cards */}
      <section className="grid grid-cols-1 lg:grid-cols-3 gap-5">
        {properties.map((prop) => {
          const monthly = aggregateSeries([prop], 'monthly');
          const yearly = aggregateSeries([prop], 'yearly');
          const latestMonth = monthly[monthly.length - 1];
          const latestYear = yearly[yearly.length - 1];
          const roi =
            prop.assetValuation > 0 ? (latestYear.netProfit / prop.assetValuation) * 100 : 0;

          return (
            <div
              key={prop.id}
              className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs flex flex-col justify-between"
            >
              <div>
                <div className="flex items-start justify-between gap-2">
                  <div>
                    <span className="inline-flex items-center gap-1 text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-[#FAF6EE] text-[#8C6B2F]">
                      <Building2 className="w-3 h-3" />
                      {prop.type}
                    </span>
                    <h3 className="text-base font-bold text-[#14171F] mt-2">{prop.name}</h3>
                    <div className="flex items-center gap-1 text-xs text-[#6B7280] mt-0.5">
                      <MapPin className="w-3 h-3" />
                      {prop.location} · {prop.totalUnits} unit
                    </div>
                  </div>
                  <div className="inline-flex items-center gap-1 px-2 py-1 rounded-xl bg-[#F6F5F0] text-xs font-semibold text-[#14171F]">
                    <Star className="w-3.5 h-3.5 fill-[#C5A059] text-[#C5A059]" />
                    {prop.guestRating.toFixed(1)}
                  </div>
                </div>

                <div className="grid grid-cols-2 gap-3 mt-5 pt-4 border-t border-[#F0EDE6]">
                  <div>
                    <div className="text-[11px] text-[#6B7280]">{t('Laba Bulan Ini', 'Monthly Profit')}</div>
                    <div className="text-base font-bold tabular-nums text-[#14171F] mt-0.5">
                      {formatIDR(latestMonth.netProfit, compactNumbers, lang)}
                    </div>
                  </div>
                  <div>
                    <div className="text-[11px] text-[#6B7280]">{t('Laba Tahun Ini', 'Annual Profit')}</div>
                    <div className="text-base font-bold tabular-nums text-emerald-700 mt-0.5">
                      {formatIDR(latestYear.netProfit, compactNumbers, lang)}
                    </div>
                  </div>
                  <div>
                    <div className="text-[11px] text-[#6B7280]">{t('Okupansi · ADR', 'Occupancy · ADR')}</div>
                    <div className="text-sm font-semibold tabular-nums text-[#14171F] mt-0.5">
                      {formatPercent(latestMonth.occupancy, false, lang)} · {formatIDR(latestMonth.adr, true, lang)}
                    </div>
                  </div>
                  <div>
                    <div className="text-[11px] text-[#6B7280]">Annual Yield (ROI)</div>
                    <div className="text-sm font-bold tabular-nums text-[#1d4ed8] mt-0.5">
                      {formatPercent(roi, false, lang)} / {t('thn', 'yr')}
                    </div>
                  </div>
                </div>
              </div>

              <div className="mt-5 pt-4 border-t border-[#F0EDE6] flex items-center justify-between text-xs">
                <span className="text-[#6B7280]">
                  {t('Valuasi', 'Valuation')} {formatIDR(prop.assetValuation, true, lang)}
                </span>
                <span className="inline-flex items-center gap-1 font-medium text-[#14171F]">
                  <Wallet className="w-3.5 h-3.5 text-emerald-700" />
                  {t('Kas', 'Cash')} {formatIDR(prop.cashOnHand, true, lang)}
                </span>
              </div>
            </div>
          );
        })}
      </section>

      {/* Channel Mix + Upcoming Cash Commitments */}
      <section className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {/* Booking Channel Mix */}
        <div className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs">
          <div className="flex items-center justify-between mb-5">
            <div>
              <h3 className="text-base font-semibold text-[#14171F] flex items-center gap-2">
                <Globe className="w-4 h-4 text-[#1d4ed8]" />
                {t('Sumber Tamu (Direct vs OTA)', 'Booking Channels (Direct vs OTA)')}
              </h3>
              <p className="text-xs text-[#6B7280] mt-0.5">
                {t(
                  'Semakin tinggi Direct Booking, semakin besar laba bersih tanpa potongan komisi.',
                  'Higher Direct Booking means higher net profit with zero OTA commission.'
                )}
              </p>
            </div>
          </div>

          {channels.length === 0 ? (
            <div className="rounded-xl bg-slate-50 border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
              {t(
                'Belum ada data reservasi per channel di OnePMS.',
                'No channel booking data recorded in OnePMS yet.'
              )}
            </div>
          ) : (
            <>
              <div className="h-3.5 w-full rounded-full overflow-hidden flex bg-[#F3F1EB] mb-5">
                {channels.map((ch) => (
                  <div
                    key={ch.name}
                    style={{ width: `${ch.share}%`, backgroundColor: ch.color }}
                    title={`${ch.name}: ${ch.share}%`}
                  />
                ))}
              </div>

              <div className="space-y-3">
                {channels.map((ch) => (
                  <div
                    key={ch.name}
                    className="flex items-center justify-between text-sm py-2 border-b border-[#F4F1EA] last:border-0"
                  >
                    <div className="flex items-center gap-2.5">
                      <span
                        className="w-3 h-3 rounded-full shrink-0"
                        style={{ backgroundColor: ch.color }}
                      />
                      <span className="font-medium text-[#1F2937]">{ch.name}</span>
                    </div>
                    <div className="flex items-center gap-4 tabular-nums text-xs">
                      <span className="text-[#6B7280]">
                        {ch.commissionRate === 0
                          ? t('0% Komisi', '0% Commission')
                          : `${t('Komisi', 'Commission')} ~${ch.commissionRate}%`}
                      </span>
                      <span className="font-bold text-[#14171F] min-w-[44px] text-right">
                        {formatPercent(ch.share, false, lang)}
                      </span>
                    </div>
                  </div>
                ))}
              </div>
            </>
          )}
        </div>

        {/* Upcoming Cash Commitments */}
        <div className="rounded-3xl bg-white border border-[#E7E4DC] p-6 shadow-xs">
          <div className="flex items-center justify-between mb-5">
            <div>
              <h3 className="text-base font-semibold text-[#14171F] flex items-center gap-2">
                <CalendarClock className="w-4 h-4 text-[#1d4ed8]" />
                {t('Kewajiban Kas Mendatang', 'Upcoming Cash Commitments')}
              </h3>
              <p className="text-xs text-[#6B7280] mt-0.5">
                {t('Total belum lunas:', 'Total unpaid:')}{' '}
                <strong className="text-[#14171F]">
                  {formatIDR(pendingBillsTotal, compactNumbers, lang)}
                </strong>
              </p>
            </div>
          </div>

          {relevantBills.length === 0 ? (
            <div className="rounded-xl bg-emerald-50/60 border border-dashed border-emerald-200 p-6 text-center text-xs text-emerald-800 font-medium">
              {t(
                'Tidak ada tagihan AP (hutang vendor) yang belum lunas.',
                'No unpaid Accounts Payable (vendor) bills.'
              )}
            </div>
          ) : (
            <div className="space-y-3">
              {relevantBills.map((bill) => {
              const isPaid = bill.status === 'Lunas';
              return (
                <div
                  key={bill.id}
                  className={`flex items-center justify-between gap-3 p-3.5 rounded-2xl border transition ${
                    isPaid
                      ? 'bg-[#F9FAF9] border-emerald-200/70 opacity-75'
                      : 'bg-[#FAF9F5] border-[#EAE6DC]'
                  }`}
                >
                  <div className="min-w-0">
                    <div className="flex items-center gap-2">
                      <span className="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-md bg-white border border-[#E7E4DC] text-[#4B5563]">
                        {billCategoryLabel(bill.category)}
                      </span>
                      <span className="text-[11px] text-[#6B7280]">
                        {t('Jatuh tempo', 'Due')} {bill.dueDate}
                      </span>
                    </div>
                    <div
                      className={`text-sm font-semibold mt-1 truncate ${
                        isPaid ? 'line-through text-[#6B7280]' : 'text-[#14171F]'
                      }`}
                    >
                      {lang === 'en' && bill.titleEn ? bill.titleEn : bill.title}
                    </div>
                  </div>

                  <div className="flex items-center gap-3 shrink-0">
                    <span className="text-sm font-bold tabular-nums text-[#14171F]">
                      {formatIDR(bill.amount, compactNumbers, lang)}
                    </span>
                    <button
                      onClick={() => onToggleBillStatus(bill.id)}
                      className={`text-xs font-medium px-2.5 py-1.5 rounded-xl border transition cursor-pointer ${
                        isPaid
                          ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                          : 'bg-white border-[#E2DFD5] text-[#14171F] hover:border-[#14171F]'
                      }`}
                    >
                      {isPaid ? (
                        <span className="inline-flex items-center gap-1">
                          <CheckCircle2 className="w-3.5 h-3.5" /> {t('Lunas', 'Paid')}
                        </span>
                      ) : (
                        t('Tandai Lunas', 'Mark Paid')
                      )}
                    </button>
                  </div>
                </div>
              );
            })}
            </div>
          )}
        </div>
      </section>
    </div>
  );
};

