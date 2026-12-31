import React, { useState } from 'react';
import { X } from 'lucide-react';
import { PeriodMode, PropertyAsset, QuickEntryPayload } from '../types';
import { useLang } from '../i18n/LanguageContext';

interface QuickEntryModalProps {
  isOpen: boolean;
  onClose: () => void;
  properties: PropertyAsset[];
  defaultPropertyId: string;
  periodMode: PeriodMode;
  onSave: (payload: QuickEntryPayload) => void;
}

export const QuickEntryModal: React.FC<QuickEntryModalProps> = ({
  isOpen,
  onClose,
  properties,
  defaultPropertyId,
  periodMode,
  onSave,
}) => {
  const { t } = useLang();
  const initialPropId =
    defaultPropertyId === 'all' ? properties[0]?.id ?? '' : defaultPropertyId;

  const [propertyId, setPropertyId] = useState(initialPropId);
  const [label, setLabel] = useState(
    periodMode === 'daily'
      ? '1 Jan'
      : periodMode === 'monthly'
      ? 'Jan 27'
      : '2027'
  );
  const [rooms, setRooms] = useState(periodMode === 'daily' ? 65 : periodMode === 'monthly' ? 1850 : 21000);
  const [fnb, setFnb] = useState(periodMode === 'daily' ? 18 : periodMode === 'monthly' ? 480 : 5400);
  const [spaAndServices, setSpa] = useState(periodMode === 'daily' ? 8 : periodMode === 'monthly' ? 210 : 2300);
  const [events, setEvents] = useState(periodMode === 'daily' ? 5 : periodMode === 'monthly' ? 150 : 1600);

  const [payroll, setPayroll] = useState(periodMode === 'daily' ? 18 : periodMode === 'monthly' ? 520 : 6200);
  const [utilitiesAndOps, setOps] = useState(periodMode === 'daily' ? 10 : periodMode === 'monthly' ? 290 : 3400);
  const [fnbCost, setFnbCost] = useState(periodMode === 'daily' ? 6 : periodMode === 'monthly' ? 155 : 1750);
  const [maintenance, setMaintenance] = useState(periodMode === 'daily' ? 6 : periodMode === 'monthly' ? 190 : 2200);
  const [marketingAndOta, setOta] = useState(periodMode === 'daily' ? 7 : periodMode === 'monthly' ? 210 : 2400);
  const [occupancy, setOccupancy] = useState(85);

  if (!isOpen) return null;

  const totalRev = (rooms + fnb + spaAndServices + events) * 1_000_000;
  const totalExp = (payroll + utilitiesAndOps + fnbCost + maintenance + marketingAndOta) * 1_000_000;
  const netProfit = totalRev - totalExp;

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    onSave({
      propertyId: propertyId || properties[0].id,
      periodMode,
      label: label.trim() || 'Baru',
      rooms: rooms * 1_000_000,
      fnb: fnb * 1_000_000,
      spaAndServices: spaAndServices * 1_000_000,
      events: events * 1_000_000,
      payroll: payroll * 1_000_000,
      utilitiesAndOps: utilitiesAndOps * 1_000_000,
      fnbCost: fnbCost * 1_000_000,
      maintenance: maintenance * 1_000_000,
      marketingAndOta: marketingAndOta * 1_000_000,
      occupancy,
    });
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 bg-[#14171F]/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div className="bg-white rounded-3xl max-w-xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-[#E7E4DC]">
        <div className="flex items-center justify-between p-6 border-b border-[#EFECE4]">
          <div>
            <h3 className="text-lg font-bold text-[#14171F]">
              {t('Catat Cepat Laba Rugi', 'Quick P&L Entry')}
            </h3>
            <p className="text-xs text-[#6B7280] mt-0.5">
              {t('Masukkan angka dalam satuan', 'Enter values in')}{' '}
              <strong>{t('Juta Rupiah', 'Million IDR')}</strong>{' '}
              {t('(contoh: 65 = Rp 65 Jt).', '(e.g. 65 = IDR 65M).')}
            </p>
          </div>
          <button
            onClick={onClose}
            className="w-8 h-8 rounded-full bg-[#F6F5F0] flex items-center justify-center text-[#4B5563] hover:text-[#14171F] cursor-pointer"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <form onSubmit={handleSubmit} className="p-6 space-y-5">
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div className="sm:col-span-2">
              <label className="block text-xs font-semibold text-[#374151] mb-1">
                {t('Properti', 'Property')}
              </label>
              <select
                value={propertyId}
                onChange={(e) => setPropertyId(e.target.value)}
                className="w-full text-sm bg-[#F6F5F0] border border-[#E2DFD5] rounded-xl px-3 py-2.5 focus:outline-none focus:border-[#B89352]"
              >
                {properties.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.name}
                  </option>
                ))}
              </select>
            </div>
            <div>
              <label className="block text-xs font-semibold text-[#374151] mb-1">
                {t('Label Periode', 'Period Label')}
              </label>
              <input
                type="text"
                value={label}
                onChange={(e) => setLabel(e.target.value)}
                className="w-full text-sm bg-[#F6F5F0] border border-[#E2DFD5] rounded-xl px-3 py-2.5 focus:outline-none focus:border-[#B89352]"
              />
            </div>
          </div>

          {/* Revenue section */}
          <div>
            <div className="text-xs font-bold uppercase tracking-wider text-emerald-700 mb-2.5">
              {t('Pendapatan (Rp Juta)', 'Revenue (Million IDR)')}
            </div>
            <div className="grid grid-cols-2 gap-3">
              {[
                { label: t('Kamar', 'Rooms'), val: rooms, set: setRooms },
                { label: t('Restoran / F&B', 'Restaurant / F&B'), val: fnb, set: setFnb },
                { label: t('Spa & Layanan', 'Spa & Services'), val: spaAndServices, set: setSpa },
                { label: t('Event / Venue', 'Events / Venue'), val: events, set: setEvents },
              ].map((item) => (
                <div key={item.label}>
                  <label className="block text-xs text-[#6B7280] mb-1">{item.label}</label>
                  <input
                    type="number"
                    min={0}
                    value={item.val}
                    onChange={(e) => item.set(Number(e.target.value))}
                    className="w-full text-sm font-semibold tabular-nums bg-white border border-[#E2DFD5] rounded-xl px-3 py-2 focus:outline-none focus:border-[#B89352]"
                  />
                </div>
              ))}
            </div>
          </div>

          {/* Expense section */}
          <div>
            <div className="text-xs font-bold uppercase tracking-wider text-rose-700 mb-2.5">
              {t('Pengeluaran (Rp Juta)', 'Expenses (Million IDR)')}
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-3 gap-3">
              {[
                { label: t('Gaji & Tim', 'Payroll'), val: payroll, set: setPayroll },
                { label: t('Operasional', 'Operations'), val: utilitiesAndOps, set: setOps },
                { label: t('Bahan F&B', 'F&B Cost'), val: fnbCost, set: setFnbCost },
                { label: t('Maintenance', 'Maintenance'), val: maintenance, set: setMaintenance },
                { label: t('Marketing/OTA', 'Marketing/OTA'), val: marketingAndOta, set: setOta },
                { label: t('Okupansi (%)', 'Occupancy (%)'), val: occupancy, set: setOccupancy },
              ].map((item) => (
                <div key={item.label}>
                  <label className="block text-xs text-[#6B7280] mb-1">{item.label}</label>
                  <input
                    type="number"
                    min={0}
                    max={item.label.includes('%') ? 100 : undefined}
                    value={item.val}
                    onChange={(e) => item.set(Number(e.target.value))}
                    className="w-full text-sm font-semibold tabular-nums bg-white border border-[#E2DFD5] rounded-xl px-3 py-2 focus:outline-none focus:border-[#B89352]"
                  />
                </div>
              ))}
            </div>
          </div>

          {/* Live Preview */}
          <div className="rounded-2xl bg-[#14171F] text-white p-4 flex items-center justify-between">
            <div>
              <div className="text-xs text-white/60">{t('Estimasi Laba Bersih', 'Estimated Net Profit')}</div>
              <div className="text-xl font-bold tabular-nums text-amber-300">
                {t('Rp', 'IDR')} {(netProfit / 1_000_000).toLocaleString('en-US')} {t('Jt', 'M')}
              </div>
            </div>
            <button
              type="submit"
              className="px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-900 text-xs font-bold transition cursor-pointer"
            >
              {t('Simpan ke Laporan', 'Save to Report')}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

