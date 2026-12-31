import { PeriodMode, PeriodPoint, PropertyAsset, ScenarioMode } from '../types';
import { sumExpense, sumRevenue } from './format';

export interface AggregatedPoint extends PeriodPoint {
  totalRevenue: number;
  totalExpense: number;
  netProfit: number;
  profitMargin: number;
  revPar: number;
}

export interface ExecutiveSummary {
  current: AggregatedPoint;
  previous: AggregatedPoint;
  revenueChangePct: number;
  expenseChangePct: number;
  profitChangePct: number;
  occupancyChangePts: number;
  targetAchievementPct: number;
  totalUnits: number;
  occupiedUnits: number;
  totalValuation: number;
  totalCashOnHand: number;
  annualizedProfit: number;
  annualRoiPct: number;
  avgDirectBooking: number;
  avgGuestRating: number;
  breakEvenOccupancy: number;
}

export function getSelectedProperties(
  properties: PropertyAsset[],
  selectedPropertyId: string
): PropertyAsset[] {
  if (selectedPropertyId === 'all') return properties;
  return properties.filter((p) => p.id === selectedPropertyId);
}

export function aggregateSeries(
  properties: PropertyAsset[],
  periodMode: PeriodMode
): AggregatedPoint[] {
  if (properties.length === 0) return [];
  const length = properties[0][periodMode].length;
  const totalUnits = properties.reduce((acc, p) => acc + p.totalUnits, 0) || 1;

  const result: AggregatedPoint[] = [];

  for (let i = 0; i < length; i++) {
    const base = properties[0][periodMode][i];
    const revenue = { rooms: 0, fnb: 0, spaAndServices: 0, events: 0 };
    const expense = {
      payroll: 0,
      utilitiesAndOps: 0,
      fnbCost: 0,
      maintenance: 0,
      marketingAndOta: 0,
    };
    let weightedOcc = 0;
    let weightedAdr = 0;
    let targetProfit = 0;

    for (const prop of properties) {
      const pt = prop[periodMode][i];
      if (!pt) continue;
      revenue.rooms += pt.revenue.rooms;
      revenue.fnb += pt.revenue.fnb;
      revenue.spaAndServices += pt.revenue.spaAndServices;
      revenue.events += pt.revenue.events;

      expense.payroll += pt.expense.payroll;
      expense.utilitiesAndOps += pt.expense.utilitiesAndOps;
      expense.fnbCost += pt.expense.fnbCost;
      expense.maintenance += pt.expense.maintenance;
      expense.marketingAndOta += pt.expense.marketingAndOta;

      weightedOcc += pt.occupancy * prop.totalUnits;
      weightedAdr += pt.adr * prop.totalUnits;
      targetProfit += pt.targetProfit;
    }

    const totalRevenue = sumRevenue(revenue);
    const totalExpense = sumExpense(expense);
    const netProfit = totalRevenue - totalExpense;
    const profitMargin = totalRevenue > 0 ? (netProfit / totalRevenue) * 100 : 0;
    const occupancy = Number((weightedOcc / totalUnits).toFixed(1));
    const adr = Math.round(weightedAdr / totalUnits);
    const revPar = Math.round(adr * (occupancy / 100));

    result.push({
      id: base.id,
      label: base.label,
      fullLabel: base.fullLabel,
      revenue,
      expense,
      occupancy,
      adr,
      targetProfit,
      totalRevenue,
      totalExpense,
      netProfit,
      profitMargin,
      revPar,
    });
  }

  return result;
}

export function computeExecutiveSummary(
  properties: PropertyAsset[],
  periodMode: PeriodMode
): ExecutiveSummary {
  const series = aggregateSeries(properties, periodMode);
  const current = series[series.length - 1];
  const previous = series[Math.max(0, series.length - 2)];

  const pct = (curr: number, prev: number) =>
    prev !== 0 ? ((curr - prev) / Math.abs(prev)) * 100 : 0;

  const totalUnits = properties.reduce((acc, p) => acc + p.totalUnits, 0);
  const occupiedUnits = Math.round((totalUnits * current.occupancy) / 100);
  const totalValuation = properties.reduce((acc, p) => acc + p.assetValuation, 0);
  const totalCashOnHand = properties.reduce((acc, p) => acc + p.cashOnHand, 0);

  // Annualized profit from yearly latest point
  const yearlySeries = aggregateSeries(properties, 'yearly');
  const annualizedProfit = yearlySeries[yearlySeries.length - 1]?.netProfit ?? current.netProfit * 12;
  const annualRoiPct = totalValuation > 0 ? (annualizedProfit / totalValuation) * 100 : 0;

  const avgDirectBooking =
    properties.reduce((acc, p) => acc + p.directBookingShare * p.totalUnits, 0) / (totalUnits || 1);
  const avgGuestRating =
    properties.reduce((acc, p) => acc + p.guestRating * p.totalUnits, 0) / (totalUnits || 1);

  // Break-even occupancy estimate: fixed cost / contribution margin per occupied room-month
  const monthlySeries = aggregateSeries(properties, 'monthly');
  const avgMonthlyRev =
    monthlySeries.reduce((acc, m) => acc + m.totalRevenue, 0) / (monthlySeries.length || 1);
  const avgMonthlyExp =
    monthlySeries.reduce((acc, m) => acc + m.totalExpense, 0) / (monthlySeries.length || 1);
  const avgMonthlyOcc =
    monthlySeries.reduce((acc, m) => acc + m.occupancy, 0) / (monthlySeries.length || 1);

  const totalFixed = properties.reduce((acc, p) => acc + p.monthlyFixedCost, 0);
  const variableExp = Math.max(0, avgMonthlyExp - totalFixed);
  const contributionMarginRatio = avgMonthlyRev > 0 ? 1 - variableExp / avgMonthlyRev : 0.65;
  const breakEvenRev = contributionMarginRatio > 0 ? totalFixed / contributionMarginRatio : totalFixed;
  const breakEvenOccupancy =
    avgMonthlyRev > 0 && totalFixed > 0
      ? Math.min(88, Math.max(25, Number(((breakEvenRev / avgMonthlyRev) * avgMonthlyOcc).toFixed(1))))
      : 0;

  return {
    current,
    previous,
    revenueChangePct: pct(current.totalRevenue, previous.totalRevenue),
    expenseChangePct: pct(current.totalExpense, previous.totalExpense),
    profitChangePct: pct(current.netProfit, previous.netProfit),
    occupancyChangePts: Number((current.occupancy - previous.occupancy).toFixed(1)),
    targetAchievementPct:
      current.targetProfit > 0 ? (current.netProfit / current.targetProfit) * 100 : 100,
    totalUnits,
    occupiedUnits,
    totalValuation,
    totalCashOnHand,
    annualizedProfit,
    annualRoiPct,
    avgDirectBooking: Number(avgDirectBooking.toFixed(1)),
    avgGuestRating: Number(avgGuestRating.toFixed(2)),
    breakEvenOccupancy,
  };
}

export interface ForecastPoint {
  label: string;
  isActual: boolean;
  actualProfit?: number;
  projectedRevenue: number;
  projectedExpense: number;
  projectedProfit: number;
  conservativeProfit: number;
  optimisticProfit: number;
}

export function buildForecastSeries(
  properties: PropertyAsset[],
  scenario: ScenarioMode,
  occupancyDeltaPct: number, // e.g., -15 to +15
  adrDeltaPct: number, // e.g., -15 to +20
  costEfficiencyPct: number // e.g., -15 (cut cost) to +10 (cost increase)
): {
  points: ForecastPoint[];
  next30DaysProfit: number;
  next6MonthsProfit: number;
  next12MonthsProfit: number;
  next12MonthsRevenue: number;
  projectedRoiPct: number;
  projectedMarginPct: number;
} {
  const monthly = aggregateSeries(properties, 'monthly');
  const recent6 = monthly.slice(-6);
  const avgRev = monthly.reduce((acc, m) => acc + m.totalRevenue, 0) / (monthly.length || 1);
  const avgExp = monthly.reduce((acc, m) => acc + m.totalExpense, 0) / (monthly.length || 1);
  const totalValuation = properties.reduce((acc, p) => acc + p.assetValuation, 0);

  const scenarioMult: Record<ScenarioMode, { rev: number; exp: number }> = {
    conservative: { rev: 0.91, exp: 1.03 },
    realistic: { rev: 1.04, exp: 1.0 },
    optimistic: { rev: 1.16, exp: 0.97 },
  };

  const futureMonths = [
    { label: 'Jan 27', season: 0.95 },
    { label: 'Feb 27', season: 0.91 },
    { label: 'Mar 27', season: 0.98 },
    { label: 'Apr 27', season: 1.06 },
    { label: 'Mei 27', season: 1.04 },
    { label: 'Jun 27', season: 1.15 },
    { label: 'Jul 27', season: 1.24 },
    { label: 'Agu 27', season: 1.27 },
    { label: 'Sep 27', season: 1.08 },
    { label: 'Okt 27', season: 1.05 },
    { label: 'Nov 27', season: 0.99 },
    { label: 'Des 27', season: 1.31 },
  ];

  const revLever = (1 + occupancyDeltaPct / 100) * (1 + adrDeltaPct / 100);
  const expLever = 1 + costEfficiencyPct / 100 + (occupancyDeltaPct * 0.35) / 100;

  const actualPoints: ForecastPoint[] = recent6.map((m) => ({
    label: `${m.label} 26`,
    isActual: true,
    actualProfit: m.netProfit,
    projectedRevenue: m.totalRevenue,
    projectedExpense: m.totalExpense,
    projectedProfit: m.netProfit,
    conservativeProfit: m.netProfit,
    optimisticProfit: m.netProfit,
  }));

  const futurePoints: ForecastPoint[] = futureMonths.map((fm) => {
    const baseRev = avgRev * fm.season * revLever;
    const baseExp = avgExp * (0.72 + fm.season * 0.28) * expLever;

    const selRev = Math.round(baseRev * scenarioMult[scenario].rev);
    const selExp = Math.round(baseExp * scenarioMult[scenario].exp);
    const selProfit = selRev - selExp;

    const consProfit = Math.round(baseRev * 0.91 - baseExp * 1.03);
    const optProfit = Math.round(baseRev * 1.16 - baseExp * 0.97);

    return {
      label: fm.label,
      isActual: false,
      projectedRevenue: selRev,
      projectedExpense: selExp,
      projectedProfit: selProfit,
      conservativeProfit: consProfit,
      optimisticProfit: optProfit,
    };
  });

  const next30DaysProfit = futurePoints[0]?.projectedProfit ?? 0;
  const next6MonthsProfit = futurePoints.slice(0, 6).reduce((a, b) => a + b.projectedProfit, 0);
  const next12MonthsProfit = futurePoints.reduce((a, b) => a + b.projectedProfit, 0);
  const next12MonthsRevenue = futurePoints.reduce((a, b) => a + b.projectedRevenue, 0);
  const projectedRoiPct = totalValuation > 0 ? (next12MonthsProfit / totalValuation) * 100 : 0;
  const projectedMarginPct =
    next12MonthsRevenue > 0 ? (next12MonthsProfit / next12MonthsRevenue) * 100 : 0;

  return {
    points: [...actualPoints, ...futurePoints],
    next30DaysProfit,
    next6MonthsProfit,
    next12MonthsProfit,
    next12MonthsRevenue,
    projectedRoiPct,
    projectedMarginPct,
  };
}

