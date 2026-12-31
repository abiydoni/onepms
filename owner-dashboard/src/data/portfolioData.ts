import {
  ExecutiveAlert,
  PeriodPoint,
  PropertyAsset,
  UpcomingBill,
} from '../types';

// Deterministic pseudo-random helper so initial demo data is crisp and consistent
function wave(seed: number, index: number, amplitude = 0.12): number {
  return 1 + Math.sin(seed * 1.7 + index * 0.85) * amplitude + Math.cos(seed + index * 0.43) * (amplitude * 0.5);
}

function buildDailySeries(
  seed: number,
  baseRoomRev: number,
  baseOcc: number,
  baseAdr: number,
  expenseRatio: number
): PeriodPoint[] {
  const days: PeriodPoint[] = [];
  const baseDate = new Date(2026, 11, 2); // Dec 2 - Dec 31, 2026 (30 days)
  const dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

  for (let i = 0; i < 30; i++) {
    const d = new Date(baseDate);
    d.setDate(baseDate.getDate() + i);
    const dow = d.getDay();
    const isWeekend = dow === 5 || dow === 6 || dow === 0;
    const holidayBoost = d.getDate() >= 23 ? 1.18 : 1.0;
    const weekendBoost = isWeekend ? 1.16 : 0.94;
    const factor = wave(seed, i, 0.08) * weekendBoost * holidayBoost;

    const rooms = Math.round(baseRoomRev * factor);
    const fnb = Math.round(rooms * (0.24 + (isWeekend ? 0.04 : 0)));
    const spaAndServices = Math.round(rooms * 0.11);
    const events = i % 6 === 0 ? Math.round(rooms * 0.16) : Math.round(rooms * 0.03);

    const totalRev = rooms + fnb + spaAndServices + events;
    const totalExp = Math.round(totalRev * (expenseRatio / (holidayBoost > 1 ? 1.06 : 1)));

    const payroll = Math.round(totalExp * 0.36);
    const utilitiesAndOps = Math.round(totalExp * 0.21);
    const fnbCost = Math.round(fnb * 0.33);
    const maintenance = Math.round(totalExp * 0.13);
    const marketingAndOta = Math.max(0, totalExp - payroll - utilitiesAndOps - fnbCost - maintenance);

    const occupancy = Math.min(99, Math.max(48, Number((baseOcc * factor).toFixed(1))));
    const adr = Math.round(baseAdr * (isWeekend ? 1.08 : 0.98) * holidayBoost);
    const targetProfit = Math.round(baseRoomRev * 1.42 * (1 - expenseRatio));

    days.push({
      id: `d-${i + 1}`,
      label: `${d.getDate()} ${monthNames[d.getMonth()]}`,
      fullLabel: `${dayNames[dow]}, ${d.getDate()} ${monthNames[d.getMonth()]} 2026`,
      revenue: { rooms, fnb, spaAndServices, events },
      expense: { payroll, utilitiesAndOps, fnbCost, maintenance, marketingAndOta },
      occupancy,
      adr,
      targetProfit,
    });
  }
  return days;
}

function buildMonthlySeries(
  seed: number,
  baseMonthlyRoomRev: number,
  baseOcc: number,
  baseAdr: number,
  expenseRatio: number
): PeriodPoint[] {
  const months = [
    { short: 'Jan', full: 'Januari 2026', season: 0.92 },
    { short: 'Feb', full: 'Februari 2026', season: 0.88 },
    { short: 'Mar', full: 'Maret 2026', season: 0.95 },
    { short: 'Apr', full: 'April 2026', season: 1.04 },
    { short: 'Mei', full: 'Mei 2026', season: 1.02 },
    { short: 'Jun', full: 'Juni 2026', season: 1.12 },
    { short: 'Jul', full: 'Juli 2026', season: 1.21 },
    { short: 'Agu', full: 'Agustus 2026', season: 1.24 },
    { short: 'Sep', full: 'September 2026', season: 1.06 },
    { short: 'Okt', full: 'Oktober 2026', season: 1.03 },
    { short: 'Nov', full: 'November 2026', season: 0.97 },
    { short: 'Des', full: 'Desember 2026', season: 1.28 },
  ];

  return months.map((m, i) => {
    const factor = m.season * wave(seed + 4, i, 0.04);
    const rooms = Math.round(baseMonthlyRoomRev * factor);
    const fnb = Math.round(rooms * 0.25);
    const spaAndServices = Math.round(rooms * 0.12);
    const events = Math.round(rooms * (m.season > 1.1 ? 0.11 : 0.06));
    const totalRev = rooms + fnb + spaAndServices + events;

    const effExpenseRatio = expenseRatio - (m.season - 1) * 0.09;
    const totalExp = Math.round(totalRev * effExpenseRatio);

    const payroll = Math.round(totalExp * 0.37);
    const utilitiesAndOps = Math.round(totalExp * 0.20);
    const fnbCost = Math.round(fnb * 0.32);
    const maintenance = Math.round(totalExp * 0.14);
    const marketingAndOta = Math.max(0, totalExp - payroll - utilitiesAndOps - fnbCost - maintenance);

    return {
      id: `m-${i + 1}`,
      label: m.short,
      fullLabel: m.full,
      revenue: { rooms, fnb, spaAndServices, events },
      expense: { payroll, utilitiesAndOps, fnbCost, maintenance, marketingAndOta },
      occupancy: Math.min(97, Math.max(54, Number((baseOcc * m.season).toFixed(1)))),
      adr: Math.round(baseAdr * (0.94 + m.season * 0.08)),
      targetProfit: Math.round(baseMonthlyRoomRev * 1.45 * (1 - expenseRatio) * 1.02),
    };
  });
}

function buildYearlySeries(
  seed: number,
  baseYearlyRoomRev: number,
  baseOcc: number,
  baseAdr: number,
  expenseRatio: number
): PeriodPoint[] {
  const years = [
    { year: '2022', growth: 0.72, occDelta: -11, expDelta: 0.06 },
    { year: '2023', growth: 0.85, occDelta: -5, expDelta: 0.03 },
    { year: '2024', growth: 0.94, occDelta: -2, expDelta: 0.015 },
    { year: '2025', growth: 1.02, occDelta: 0, expDelta: 0.005 },
    { year: '2026', growth: 1.14, occDelta: 3.2, expDelta: -0.015 },
  ];

  return years.map((y, i) => {
    const factor = y.growth * wave(seed + 9, i, 0.02);
    const rooms = Math.round(baseYearlyRoomRev * factor);
    const fnb = Math.round(rooms * 0.25);
    const spaAndServices = Math.round(rooms * 0.12);
    const events = Math.round(rooms * 0.08);
    const totalRev = rooms + fnb + spaAndServices + events;

    const totalExp = Math.round(totalRev * (expenseRatio + y.expDelta));
    const payroll = Math.round(totalExp * 0.37);
    const utilitiesAndOps = Math.round(totalExp * 0.20);
    const fnbCost = Math.round(fnb * 0.32);
    const maintenance = Math.round(totalExp * 0.14);
    const marketingAndOta = Math.max(0, totalExp - payroll - utilitiesAndOps - fnbCost - maintenance);

    return {
      id: `y-${y.year}`,
      label: y.year,
      fullLabel: `Tahun Buku ${y.year}`,
      revenue: { rooms, fnb, spaAndServices, events },
      expense: { payroll, utilitiesAndOps, fnbCost, maintenance, marketingAndOta },
      occupancy: Math.min(94, Math.max(55, Number((baseOcc + y.occDelta).toFixed(1)))),
      adr: Math.round(baseAdr * (0.82 + i * 0.055)),
      targetProfit: Math.round(baseYearlyRoomRev * 1.45 * (1 - expenseRatio) * y.growth * 0.96),
    };
  });
}

export const INITIAL_PROPERTIES: PropertyAsset[] = [
  {
    id: 'onepms-main-hotel',
    name: 'OnePMS Grand Hotel',
    location: 'Properti Utama',
    type: 'Resort & Suites',
    totalUnits: 18,
    assetValuation: 68_000_000_000,
    monthlyFixedCost: 420_000_000,
    directBookingShare: 44,
    guestRating: 4.9,
    cashOnHand: 2_850_000_000,
    daily: buildDailySeries(1, 52_000_000, 81, 3_650_000, 0.51),
    monthly: buildMonthlySeries(1, 1_560_000_000, 81, 3_650_000, 0.51),
    yearly: buildYearlySeries(1, 17_800_000_000, 81, 3_650_000, 0.51),
    channels: [
      { name: 'Direct Website & WA', share: 44, commissionRate: 0, color: '#14171F' },
      { name: 'Booking.com', share: 24, commissionRate: 15, color: '#B89352' },
      { name: 'Airbnb Luxe', share: 19, commissionRate: 14, color: '#2F6F5E' },
      { name: 'Agoda & Traveloka', share: 13, commissionRate: 17, color: '#94A3B8' },
    ],
  },
  {
    id: 'onepms-villa-resort',
    name: 'OnePMS Villa & Resort',
    location: 'Cabang 2',
    type: 'Luxury Villa',
    totalUnits: 36,
    assetValuation: 112_000_000_000,
    monthlyFixedCost: 790_000_000,
    directBookingShare: 36,
    guestRating: 4.8,
    cashOnHand: 4_120_000_000,
    daily: buildDailySeries(3, 84_000_000, 84, 2_850_000, 0.56),
    monthly: buildMonthlySeries(3, 2_520_000_000, 84, 2_850_000, 0.56),
    yearly: buildYearlySeries(3, 28_600_000_000, 84, 2_850_000, 0.56),
    channels: [
      { name: 'Direct Website & WA', share: 36, commissionRate: 0, color: '#14171F' },
      { name: 'Booking.com', share: 29, commissionRate: 15, color: '#B89352' },
      { name: 'Traveloka & Tiket', share: 21, commissionRate: 16, color: '#2F6F5E' },
      { name: 'Agoda & Expedia', share: 14, commissionRate: 18, color: '#94A3B8' },
    ],
  },
  {
    id: 'onepms-boutique',
    name: 'OnePMS Boutique Suites',
    location: 'Cabang 3',
    type: 'Boutique Hotel',
    totalUnits: 24,
    assetValuation: 54_000_000_000,
    monthlyFixedCost: 350_000_000,
    directBookingShare: 51,
    guestRating: 4.85,
    cashOnHand: 1_940_000_000,
    daily: buildDailySeries(7, 41_000_000, 79, 2_250_000, 0.49),
    monthly: buildMonthlySeries(7, 1_230_000_000, 79, 2_250_000, 0.49),
    yearly: buildYearlySeries(7, 14_100_000_000, 79, 2_250_000, 0.49),
    channels: [
      { name: 'Direct Website & WA', share: 51, commissionRate: 0, color: '#14171F' },
      { name: 'Airbnb', share: 22, commissionRate: 14, color: '#B89352' },
      { name: 'Booking.com', share: 17, commissionRate: 15, color: '#2F6F5E' },
      { name: 'Traveloka', share: 10, commissionRate: 16, color: '#94A3B8' },
    ],
  },
];

export const INITIAL_ALERTS: ExecutiveAlert[] = [
  {
    id: 'al-1',
    propertyId: 'onepms-main-hotel',
    type: 'opportunity',
    title: 'Okupansi akhir pekan sudah 96%',
    titleEn: 'Weekend occupancy already at 96%',
    summary: 'OnePMS Grand Hotel hampir penuh untuk 7 hari ke depan. Peluang menaikkan tarif BAR sebesar 10–12%.',
    summaryEn: 'OnePMS Grand Hotel is nearly sold out for the next 7 days. Opportunity to raise BAR rates by 10–12%.',
    impact: '+Rp 42 Jt potensi tambahan laba',
    impactEn: '+IDR 42M potential extra profit',
  },
  {
    id: 'al-2',
    propertyId: 'onepms-villa-resort',
    type: 'attention',
    title: 'Biaya bahan baku F&B naik 3,8%',
    titleEn: 'F&B food cost rose by 3.8%',
    summary: 'Food cost menyentuh 34,8% bulan ini (target ideal USALI < 31%).',
    summaryEn: 'Food cost reached 34.8% this month (USALI target < 31%).',
    impact: 'Potensi hemat ~Rp 38 Jt / bulan',
    impactEn: 'Potential savings ~IDR 38M / month',
  },
  {
    id: 'al-3',
    propertyId: 'onepms-boutique',
    type: 'positive',
    title: 'Direct Booking tembus 51%',
    titleEn: 'Direct Bookings reached 51%',
    summary: 'Ketergantungan OTA berhasil ditekan sehingga komisi channel berkurang signifikan.',
    summaryEn: 'OTA reliance dropped significantly, cutting third-party channel commissions.',
    impact: 'Hemat komisi Rp 94 Jt bulan ini',
    impactEn: 'Saved IDR 94M in commissions this month',
  },
];

export const INITIAL_BILLS: UpcomingBill[] = [
  {
    id: 'bill-1',
    title: 'Payroll & Service Charge Karyawan (Desember)',
    titleEn: 'Staff Payroll & Service Charge (December)',
    propertyId: 'all',
    dueDate: '2 Jan 2027',
    amount: 1_140_000_000,
    category: 'Gaji',
    status: 'Segera',
  },
  {
    id: 'bill-2',
    title: 'Pajak Hotel & Restoran (PB1) — 3 Properti',
    titleEn: 'Hotel & Restaurant Tax (PB1) — 3 Properties',
    propertyId: 'all',
    dueDate: '10 Jan 2027',
    amount: 585_000_000,
    category: 'Pajak',
    status: 'Terjadwal',
  },
  {
    id: 'bill-3',
    title: 'Angsuran Fasilitas Kredit Properti',
    titleEn: 'Property Credit Facility Installment',
    propertyId: 'onepms-villa-resort',
    dueDate: '15 Jan 2027',
    amount: 460_000_000,
    category: 'Cicilan',
    status: 'Terjadwal',
  },
  {
    id: 'bill-4',
    title: 'Perawatan & Engineering Preventif',
    titleEn: 'Preventive Engineering & Maintenance',
    propertyId: 'onepms-main-hotel',
    dueDate: '20 Jan 2027',
    amount: 175_000_000,
    category: 'Perawatan',
    status: 'Terjadwal',
  },
];

