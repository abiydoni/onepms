import React, { useState } from 'react';
import { X } from 'lucide-react';
import { PropertyAsset } from '../types';
import { useLang } from '../i18n/LanguageContext';

interface AddPropertyModalProps {
  isOpen: boolean;
  onClose: () => void;
  templateProperty: PropertyAsset;
  onAdd: (newProp: PropertyAsset) => void;
}

export const AddPropertyModal: React.FC<AddPropertyModalProps> = ({
  isOpen,
  onClose,
  templateProperty,
  onAdd,
}) => {
  const { t } = useLang();
  const [name, setName] = useState('');
  const [location, setLocation] = useState('Uluwatu, Bali');
  const [type, setType] = useState<PropertyAsset['type']>('Luxury Villa');
  const [totalUnits, setTotalUnits] = useState(12);
  const [valuationBillion, setValuationBillion] = useState(42);
  const [avgAdrMillion, setAvgAdrMillion] = useState(3.2);

  if (!isOpen) return null;

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!name.trim()) return;

    const scale =
      (totalUnits * avgAdrMillion) /
      (templateProperty.totalUnits * (templateProperty.monthly[0].adr / 1_000_000));

    const scaleSeries = (series: PropertyAsset['daily']) =>
      series.map((pt) => ({
        ...pt,
        revenue: {
          rooms: Math.round(pt.revenue.rooms * scale),
          fnb: Math.round(pt.revenue.fnb * scale),
          spaAndServices: Math.round(pt.revenue.spaAndServices * scale),
          events: Math.round(pt.revenue.events * scale),
        },
        expense: {
          payroll: Math.round(pt.expense.payroll * scale),
          utilitiesAndOps: Math.round(pt.expense.utilitiesAndOps * scale),
          fnbCost: Math.round(pt.expense.fnbCost * scale),
          maintenance: Math.round(pt.expense.maintenance * scale),
          marketingAndOta: Math.round(pt.expense.marketingAndOta * scale),
        },
        adr: Math.round(avgAdrMillion * 1_000_000),
        targetProfit: Math.round(pt.targetProfit * scale),
      }));

    const newProp: PropertyAsset = {
      id: `prop-${Date.now()}`,
      name: name.trim(),
      location: location.trim() || 'Indonesia',
      type,
      totalUnits,
      assetValuation: valuationBillion * 1_000_000_000,
      monthlyFixedCost: Math.round(templateProperty.monthlyFixedCost * scale),
      directBookingShare: 42,
      guestRating: 4.8,
      cashOnHand: Math.round(valuationBillion * 35_000_000),
      daily: scaleSeries(templateProperty.daily),
      monthly: scaleSeries(templateProperty.monthly),
      yearly: scaleSeries(templateProperty.yearly),
      channels: templateProperty.channels,
    };

    onAdd(newProp);
    setName('');
    onClose();
  };

  return (
    <div className="fixed inset-0 z-50 bg-[#14171F]/60 backdrop-blur-xs flex items-center justify-center p-4">
      <div className="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-[#E7E4DC] overflow-hidden">
        <div className="flex items-center justify-between p-6 border-b border-[#EFECE4]">
          <div>
            <h3 className="text-lg font-bold text-[#14171F]">
              {t('Tambah Properti ke Portofolio', 'Add Property to Portfolio')}
            </h3>
            <p className="text-xs text-[#6B7280] mt-0.5">
              {t(
                'Otomatis dihitung dalam total laba, forecast, dan ROI Anda.',
                'Automatically included in your total profit, forecast, and ROI.'
              )}
            </p>
          </div>
          <button
            onClick={onClose}
            className="w-8 h-8 rounded-full bg-[#F6F5F0] flex items-center justify-center text-[#4B5563] hover:text-[#14171F] cursor-pointer"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <form onSubmit={handleSubmit} className="p-6 space-y-4">
          <div>
            <label className="block text-xs font-semibold text-[#374151] mb-1">
              {t('Nama Properti', 'Property Name')}
            </label>
            <input
              type="text"
              required
              placeholder={t('Contoh: OnePMS Cliff Villas', 'e.g. OnePMS Cliff Villas')}
              value={name}
              onChange={(e) => setName(e.target.value)}
              className="w-full text-sm bg-[#F6F5F0] border border-[#E2DFD5] rounded-xl px-3.5 py-2.5 focus:outline-none focus:border-[#B89352]"
            />
          </div>

          <div className="grid grid-cols-2 gap-3">
            <div>
              <label className="block text-xs font-semibold text-[#374151] mb-1">
                {t('Lokasi', 'Location')}
              </label>
              <input
                type="text"
                value={location}
                onChange={(e) => setLocation(e.target.value)}
                className="w-full text-sm bg-[#F6F5F0] border border-[#E2DFD5] rounded-xl px-3.5 py-2.5 focus:outline-none focus:border-[#B89352]"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-[#374151] mb-1">
                {t('Tipe', 'Type')}
              </label>
              <select
                value={type}
                onChange={(e) => setType(e.target.value as PropertyAsset['type'])}
                className="w-full text-sm bg-[#F6F5F0] border border-[#E2DFD5] rounded-xl px-3 py-2.5 focus:outline-none focus:border-[#B89352]"
              >
                <option value="Luxury Villa">Luxury Villa</option>
                <option value="Boutique Hotel">Boutique Hotel</option>
                <option value="Resort & Suites">Resort &amp; Suites</option>
              </select>
            </div>
          </div>

          <div className="grid grid-cols-3 gap-3">
            <div>
              <label className="block text-xs font-semibold text-[#374151] mb-1">
                {t('Jumlah Unit', 'Total Units')}
              </label>
              <input
                type="number"
                min={1}
                value={totalUnits}
                onChange={(e) => setTotalUnits(Number(e.target.value))}
                className="w-full text-sm font-semibold bg-white border border-[#E2DFD5] rounded-xl px-3 py-2 focus:outline-none focus:border-[#B89352]"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-[#374151] mb-1">
                {t('Valuasi (M Rp)', 'Valuation (B IDR)')}
              </label>
              <input
                type="number"
                min={1}
                value={valuationBillion}
                onChange={(e) => setValuationBillion(Number(e.target.value))}
                className="w-full text-sm font-semibold bg-white border border-[#E2DFD5] rounded-xl px-3 py-2 focus:outline-none focus:border-[#B89352]"
              />
            </div>
            <div>
              <label className="block text-xs font-semibold text-[#374151] mb-1">
                {t('Tarif/Mlm (Jt)', 'ADR (M IDR)')}
              </label>
              <input
                type="number"
                step="0.1"
                min={0.3}
                value={avgAdrMillion}
                onChange={(e) => setAvgAdrMillion(Number(e.target.value))}
                className="w-full text-sm font-semibold bg-white border border-[#E2DFD5] rounded-xl px-3 py-2 focus:outline-none focus:border-[#B89352]"
              />
            </div>
          </div>

          <button
            type="submit"
            className="w-full mt-2 py-3 rounded-xl pms-gradient hover:brightness-110 text-white text-xs font-bold transition cursor-pointer"
          >
            {t('Tambahkan ke Dashboard', 'Add to Dashboard')}
          </button>
        </form>
      </div>
    </div>
  );
};

