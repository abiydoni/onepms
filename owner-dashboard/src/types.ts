export type PeriodMode = 'daily' | 'monthly' | 'yearly';

export type NavTab = 'overview' | 'pnl' | 'forecast' | 'portfolio';

export type ScenarioMode = 'conservative' | 'realistic' | 'optimistic';

export interface OwnerAccount {
  id: string;
  username: string;
  email: string;
  name: string;
  roleLabel: string;
  allowedPropertyIds: string[];
  hasLiveDb?: boolean;
  liveDbName?: string | null;
}

export interface RevenueBreakdown {
  rooms: number;
  fnb: number;
  spaAndServices: number;
  events: number;
}

export interface ExpenseBreakdown {
  payroll: number;
  utilitiesAndOps: number;
  fnbCost: number;
  maintenance: number;
  marketingAndOta: number;
}

export interface PeriodPoint {
  id: string;
  label: string;
  fullLabel: string;
  revenue: RevenueBreakdown;
  expense: ExpenseBreakdown;
  occupancy: number; // 0 - 100
  adr: number; // IDR
  targetProfit: number;
}

export interface ChannelShare {
  name: string;
  share: number; // percentage
  commissionRate: number; // percentage
  color: string;
}

export interface UpcomingBill {
  id: string;
  title: string;
  titleEn?: string;
  propertyId: string;
  dueDate: string;
  amount: number;
  category: 'Gaji' | 'Pajak' | 'Cicilan' | 'Vendor' | 'Perawatan';
  status: 'Segera' | 'Terjadwal' | 'Lunas';
}

export interface ExecutiveAlert {
  id: string;
  propertyId: string;
  type: 'opportunity' | 'attention' | 'positive';
  title: string;
  titleEn?: string;
  summary: string;
  summaryEn?: string;
  impact: string;
  impactEn?: string;
}

export interface PropertyAsset {
  id: string;
  name: string;
  location: string;
  type: 'Luxury Villa' | 'Boutique Hotel' | 'Resort & Suites';
  totalUnits: number;
  assetValuation: number; // IDR
  monthlyFixedCost: number; // IDR
  directBookingShare: number; // %
  guestRating: number; // 1 - 5
  cashOnHand: number; // IDR
  daily: PeriodPoint[];
  monthly: PeriodPoint[];
  yearly: PeriodPoint[];
  channels: ChannelShare[];
}

export interface RoomStatusSummary {
  total: number;
  sellable: number;
  occupied: number;
  vacantReady: number;
  vacantClean: number;
  dirty: number;
  ooo: number;
}

export interface RecentActivityItem {
  id: string;
  date: string;
  title: string;
  amount: number;
  type: 'in' | 'out';
}

export interface QuickEntryPayload {
  propertyId: string;
  periodMode: PeriodMode;
  label: string;
  rooms: number;
  fnb: number;
  spaAndServices: number;
  events: number;
  payroll: number;
  utilitiesAndOps: number;
  fnbCost: number;
  maintenance: number;
  marketingAndOta: number;
  occupancy: number;
}

