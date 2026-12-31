import React, { useEffect, useMemo, useState } from 'react';
import {
  AlertCircle,
  BarChart3,
  Building2,
  Check,
  Compass,
  LayoutDashboard,
  Lock,
  LogOut,
  RefreshCw,
  Share2,
  UserCircle2,
} from 'lucide-react';
import {
  ExecutiveAlert,
  NavTab,
  OwnerAccount,
  PeriodMode,
  PropertyAsset,
  RecentActivityItem,
  RoomStatusSummary,
  UpcomingBill,
} from './types';
import {
  aggregateSeries,
  computeExecutiveSummary,
  getSelectedProperties,
} from './utils/analytics';
import { formatIDR, formatPercent, localizeLabel } from './utils/format';
import { useLang } from './i18n/LanguageContext';
import { LoginView } from './components/LoginView';
import { OverviewView } from './components/OverviewView';
import { PnLView } from './components/PnLView';
import { ForecastView } from './components/ForecastView';
import { PortfolioView } from './components/PortfolioView';

const TOKEN_KEY = 'onepms_owner_token_v1';

function mapLiveProperty(live: any): PropertyAsset {
  return {
    id: live.id || 'onepms-live',
    name: live.name || 'OnePMS Property',
    location: live.location || 'Indonesia',
    type: live.type || 'Resort & Suites',
    totalUnits: Number(live.totalUnits ?? 0),
    assetValuation: Number(live.assetValuation ?? 0),
    monthlyFixedCost: Number(live.monthlyFixedCost ?? 0),
    directBookingShare: Number(live.directBookingShare ?? 0),
    guestRating: Number(live.guestRating ?? 0),
    cashOnHand: Number(live.cashOnHand ?? 0),
    daily: Array.isArray(live.daily) ? live.daily : [],
    monthly: Array.isArray(live.monthly) ? live.monthly : [],
    yearly: Array.isArray(live.yearly) ? live.yearly : [],
    channels: Array.isArray(live.channels) ? live.channels : [],
  };
}

export default function App() {
  const { lang, setLang, t } = useLang();
  const [authToken, setAuthToken] = useState<string | null>(() => localStorage.getItem(TOKEN_KEY));
  const [owner, setOwner] = useState<OwnerAccount | null>(null);
  const [authChecking, setAuthChecking] = useState<boolean>(true);
  const [dbError, setDbError] = useState<string | null>(null);

  const [properties, setProperties] = useState<PropertyAsset[]>([]);
  const [bills, setBills] = useState<UpcomingBill[]>([]);
  const [liveAlerts, setLiveAlerts] = useState<ExecutiveAlert[]>([]);
  const [roomStatus, setRoomStatus] = useState<RoomStatusSummary | null>(null);
  const [recentActivity, setRecentActivity] = useState<RecentActivityItem[]>([]);
  const [businessDate, setBusinessDate] = useState<string>('-');
  const [lastSyncedTime, setLastSyncedTime] = useState<string>('');
  const [syncing, setSyncing] = useState(false);

  const [activeTab, setActiveTab] = useState<NavTab>('overview');
  const [periodMode, setPeriodMode] = useState<PeriodMode>('monthly');
  const [selectedPropertyId, setSelectedPropertyId] = useState<string>('all');
  const [compactNumbers, setCompactNumbers] = useState<boolean>(true);
  const [copiedSummary, setCopiedSummary] = useState<boolean>(false);
  const [isAccountMenuOpen, setIsAccountMenuOpen] = useState<boolean>(false);

  const navItems: {
    id: NavTab;
    label: string;
    shortLabel: string;
    subtitle: string;
    icon: React.ReactNode;
  }[] = [
    {
      id: 'overview',
      label: t('Ringkasan', 'Overview'),
      shortLabel: t('Ringkasan', 'Overview'),
      subtitle: t('Pantau laba, okupansi & kondisi properti', 'Monitor profit, occupancy & property health'),
      icon: <LayoutDashboard className="w-4 h-4" />,
    },
    {
      id: 'pnl',
      label: t('Laba Rugi (P&L)', 'Profit & Loss'),
      shortLabel: t('Laba Rugi', 'P&L'),
      subtitle: t('Rincian pendapatan & pengeluaran USALI', 'USALI revenue & expense breakdown'),
      icon: <BarChart3 className="w-4 h-4" />,
    },
    {
      id: 'forecast',
      label: 'Forecast',
      shortLabel: 'Forecast',
      subtitle: t('Proyeksi 12 bulan & simulasi what-if', '12-month projection & what-if simulator'),
      icon: <Compass className="w-4 h-4" />,
    },
    {
      id: 'portfolio',
      label: t('Properti & Kas', 'Assets & Cash'),
      shortLabel: t('Aset & Kas', 'Assets'),
      subtitle: t('Kesehatan aset, channel & tagihan AP', 'Asset health, channels & AP commitments'),
      icon: <Building2 className="w-4 h-4" />,
    },
  ];

  const activeNavMeta = navItems.find((n) => n.id === activeTab) || navItems[0];

  const periodOptions: { id: PeriodMode; label: string }[] = [
    { id: 'daily', label: t('Harian', 'Daily') },
    { id: 'monthly', label: t('Bulanan', 'Monthly') },
    { id: 'yearly', label: t('Tahunan', 'Yearly') },
  ];

  const applyLivePayload = (data: any) => {
    if (!data?.connected || !data?.property) return;
    setDbError(null);
    if (data.businessDate) setBusinessDate(data.businessDate);
    if (data.resolvedRoleLabel) {
      setOwner((prev) => (prev ? { ...prev, roleLabel: data.resolvedRoleLabel } : prev));
    }
    const mapped = mapLiveProperty(data.property);
    setProperties([mapped]);
    setSelectedPropertyId(mapped.id);
    setBills(Array.isArray(data.bills) ? data.bills : []);
    setLiveAlerts(Array.isArray(data.alerts) ? data.alerts : []);
    if (data.roomStatus) setRoomStatus(data.roomStatus);
    setRecentActivity(Array.isArray(data.recentActivity) ? data.recentActivity : []);
    const now = new Date();
    setLastSyncedTime(
      `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
    );
  };

  const hydrateOwnerSession = async (token: string, knownOwner?: OwnerAccount) => {
    setSyncing(true);
    setDbError(null);
    try {
      let activeOwner = knownOwner || null;
      if (!activeOwner) {
        const meRes = await fetch('/api/auth/me', {
          headers: { Authorization: `Bearer ${token}` },
        });
        if (!meRes.ok) {
          localStorage.removeItem(TOKEN_KEY);
          setAuthToken(null);
          setOwner(null);
          return;
        }
        const meJson = await meRes.json();
        activeOwner = meJson.owner;
      }

      if (!activeOwner) return;
      setOwner(activeOwner);

      const dataRes = await fetch('/api/onepms-data', {
        headers: { Authorization: `Bearer ${token}` },
      });
      const data = await dataRes.json();
      if (dataRes.ok && data.connected) {
        applyLivePayload(data);
      } else {
        setDbError(
          data.error ||
            t('Tidak dapat terhubung ke database OnePMS.', 'Unable to connect to OnePMS database.')
        );
      }
    } catch {
      setDbError(
        t(
          'Server API OnePMS (port 5176) tidak merespons.',
          'OnePMS API server (port 5176) is unreachable.'
        )
      );
    } finally {
      setSyncing(false);
      setAuthChecking(false);
    }
  };

  useEffect(() => {
    if (authToken) {
      hydrateOwnerSession(authToken);
    } else {
      setAuthChecking(false);
    }
  }, []);

  useEffect(() => {
    if (!authToken || !owner) return;
    const timer = setInterval(async () => {
      try {
        const res = await fetch('/api/onepms-data', {
          headers: { Authorization: `Bearer ${authToken}` },
        });
        if (res.ok) {
          const data = await res.json();
          if (data.connected) applyLivePayload(data);
        }
      } catch {
        // ignore transient hiccup
      }
    }, 15000);
    return () => clearInterval(timer);
  }, [authToken, owner]);

  const handleLoginSuccess = (token: string, loggedOwner: OwnerAccount) => {
    localStorage.setItem(TOKEN_KEY, token);
    setAuthToken(token);
    setAuthChecking(true);
    hydrateOwnerSession(token, loggedOwner);
  };

  const handleLogout = () => {
    localStorage.removeItem(TOKEN_KEY);
    setAuthToken(null);
    setOwner(null);
    setProperties([]);
    setBills([]);
    setLiveAlerts([]);
    setRoomStatus(null);
    setRecentActivity([]);
    setDbError(null);
    setIsAccountMenuOpen(false);
  };

  const activeProperties = useMemo(
    () => getSelectedProperties(properties, selectedPropertyId),
    [properties, selectedPropertyId]
  );

  const series = useMemo(
    () => aggregateSeries(activeProperties, periodMode),
    [activeProperties, periodMode]
  );

  const summary = useMemo(
    () =>
      activeProperties.length && series.length
        ? computeExecutiveSummary(activeProperties, periodMode)
        : null,
    [activeProperties, periodMode, series.length]
  );

  const selectedPropertyName =
    properties.find((p) => p.id === selectedPropertyId)?.name ?? properties[0]?.name ?? 'OnePMS';

  const handleCopyWhatsAppBrief = async () => {
    if (!summary || !owner) return;
    const periodWord =
      periodMode === 'daily'
        ? t('Harian', 'Daily')
        : periodMode === 'monthly'
        ? t('Bulanan', 'Monthly')
        : t('Tahunan', 'Yearly');
    const text = [
      `*OnePMS Owner Brief (${periodWord})*`,
      `${t('Properti', 'Property')}: ${selectedPropertyName}`,
      `${t('Periode', 'Period')}: ${localizeLabel(summary.current.fullLabel, lang)}`,
      `• ${t('Laba Bersih', 'Net Profit')}: *${formatIDR(summary.current.netProfit, false, lang)}* (Margin ${formatPercent(summary.current.profitMargin, false, lang)})`,
      `• ${t('Pendapatan', 'Revenue')}: ${formatIDR(summary.current.totalRevenue, false, lang)}`,
      `• ${t('Pengeluaran', 'Expenses')}: ${formatIDR(summary.current.totalExpense, false, lang)}`,
      `• ${t('Okupansi', 'Occupancy')}: ${formatPercent(summary.current.occupancy, false, lang)} | ADR: ${formatIDR(summary.current.adr, true, lang)}`,
    ].join('\n');

    try {
      await navigator.clipboard.writeText(text);
      setCopiedSummary(true);
      setTimeout(() => setCopiedSummary(false), 2200);
    } catch {
      // ignore
    }
  };

  const handleToggleBillStatus = (id: string) => {
    setBills((prev) =>
      prev.map((b) =>
        b.id === id ? { ...b, status: b.status === 'Lunas' ? 'Terjadwal' : 'Lunas' } : b
      )
    );
  };

  if (authChecking) {
    return (
      <div className="min-h-screen bg-[#f1f5f9] flex items-center justify-center">
        <div className="flex flex-col items-center gap-3">
          <img src="/favicon.svg" alt="OnePMS" className="w-12 h-12 rounded-2xl animate-pulse" />
          <p className="text-xs font-semibold text-slate-500">
            {t('Memuat data langsung dari OnePMS...', 'Loading live data from OnePMS...')}
          </p>
        </div>
      </div>
    );
  }

  if (!authToken || !owner) {
    return <LoginView onLoginSuccess={handleLoginSuccess} />;
  }

  if (dbError || !summary) {
    return (
      <div className="min-h-screen bg-[#f1f5f9] flex items-center justify-center p-6">
        <div className="max-w-md w-full bg-white rounded-2xl border border-slate-200 p-6 shadow-sm text-center space-y-4">
          <div className="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto">
            <AlertCircle className="w-6 h-6" />
          </div>
          <h2 className="text-base font-bold text-slate-900">
            {t('Database OnePMS Tidak Terhubung', 'OnePMS Database Unavailable')}
          </h2>
          <p className="text-xs text-slate-600 leading-relaxed">{dbError}</p>
          <div className="flex items-center justify-center gap-2 pt-2">
            <button
              onClick={() => hydrateOwnerSession(authToken, owner)}
              className="px-4 py-2.5 rounded-xl pms-gradient text-white text-xs font-bold cursor-pointer"
            >
              {t('Coba Lagi', 'Retry')}
            </button>
            <button
              onClick={handleLogout}
              className="px-4 py-2.5 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold cursor-pointer"
            >
              {t('Keluar', 'Sign Out')}
            </button>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#f1f5f9] text-[#1e293b] flex">
      {/* ================================================================= */}
      {/* DESKTOP PERSISTENT SIDEBAR (lg+)                                  */}
      {/* ================================================================= */}
      <aside className="hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 lg:left-0 bg-white border-r border-slate-200/90 z-30 no-print">
        {/* Top Brand */}
        <div className="h-16 px-5 border-b border-slate-200/80 border-t-[3px] border-t-[#3b82f6] flex items-center gap-3">
          <img src="/favicon.svg" alt="OnePMS" className="w-9 h-9 rounded-xl shadow-xs shrink-0" />
          <div className="min-w-0">
            <div className="flex items-center gap-1.5">
              <span className="text-base font-extrabold tracking-tight text-slate-900">
                One<span className="text-[#1d4ed8]">PMS</span>
              </span>
              <span className="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-blue-50 border border-blue-200 text-[#1d4ed8]">
                Owner
              </span>
            </div>
            <p className="text-[10px] text-slate-500 font-medium truncate">
              Executive Suite
            </p>
          </div>
        </div>

        {/* Navigation Links */}
        <div className="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
          <div className="px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
            {t('Menu Utama', 'Navigation')}
          </div>
          {navItems.map((item) => {
            const isActive = activeTab === item.id;
            return (
              <button
                key={item.id}
                onClick={() => setActiveTab(item.id)}
                className={`w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition cursor-pointer ${
                  isActive
                    ? 'pms-gradient text-white shadow-sm shadow-blue-600/20'
                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80'
                }`}
              >
                <span className={isActive ? 'text-white' : 'text-slate-400'}>{item.icon}</span>
                <span>{item.label}</span>
              </button>
            );
          })}
        </div>

        {/* Bottom Live Property Status + Owner Card */}
        <div className="p-3.5 border-t border-slate-200/80 space-y-3">
          <div className="rounded-xl bg-slate-50 border border-slate-200/80 p-3 space-y-1.5">
            <div className="flex items-center justify-between text-[11px]">
              <span className="inline-flex items-center gap-1.5 font-bold text-emerald-700">
                <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                Live OnePMS
              </span>
              <span className="text-slate-400 font-mono text-[10px]">{businessDate}</span>
            </div>
            <div className="text-xs font-bold text-slate-800 truncate flex items-center gap-1.5">
              <Lock className="w-3 h-3 text-[#1d4ed8] shrink-0" />
              <span className="truncate">{selectedPropertyName}</span>
            </div>
            <div className="text-[10px] text-slate-500">
              {t('Sinkron otomatis tiap 15 dtk', 'Auto-sync every 15s')}
              {lastSyncedTime ? ` · ${lastSyncedTime}` : ''}
            </div>
          </div>

          <div className="flex items-center justify-between gap-2 px-1">
            <div className="min-w-0">
              <div className="text-xs font-bold text-slate-900 truncate">{owner.name}</div>
              <div className="text-[10px] text-slate-500 truncate">{owner.email}</div>
            </div>
            <button
              onClick={handleLogout}
              title={t('Keluar', 'Sign Out')}
              className="w-8 h-8 rounded-lg hover:bg-rose-50 text-slate-400 hover:text-rose-600 flex items-center justify-center transition cursor-pointer shrink-0"
            >
              <LogOut className="w-4 h-4" />
            </button>
          </div>
        </div>
      </aside>

      {/* ================================================================= */}
      {/* MAIN WORKSPACE COLUMN                                             */}
      {/* ================================================================= */}
      <div className="flex-1 lg:pl-64 flex flex-col min-w-0 pb-24 lg:pb-10">
        {/* TOP APP BAR */}
        <header className="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-slate-200/90 border-t-[3px] border-t-[#3b82f6] lg:border-t-0 no-print">
          <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-3">
            {/* Left: Mobile Brand OR Desktop Page Title */}
            <div className="flex items-center gap-2.5 min-w-0">
              <img
                src="/favicon.svg"
                alt="OnePMS"
                className="w-8 h-8 rounded-xl shadow-xs shrink-0 lg:hidden"
              />
              <div className="min-w-0">
                <div className="flex items-center gap-2">
                  <h1 className="text-sm sm:text-base font-extrabold text-slate-900 truncate">
                    <span className="lg:hidden">
                      One<span className="text-[#1d4ed8]">PMS</span>{' '}
                    </span>
                    <span className="hidden lg:inline">{activeNavMeta.label}</span>
                  </h1>
                  <span className="lg:hidden text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-blue-50 border border-blue-200 text-[#1d4ed8]">
                    Owner
                  </span>
                </div>
                <p className="text-[11px] text-slate-500 truncate hidden sm:block">
                  {activeNavMeta.subtitle}
                </p>
              </div>
            </div>

            {/* Right: Period Switcher (Desktop) + Controls */}
            <div className="flex items-center gap-2 relative">
              {(activeTab === 'overview' || activeTab === 'pnl') && (
                <div className="hidden md:inline-flex items-center p-1 rounded-xl bg-slate-100 border border-slate-200/80">
                  {periodOptions.map((opt) => (
                    <button
                      key={opt.id}
                      onClick={() => setPeriodMode(opt.id)}
                      className={`px-3 py-1 rounded-lg text-xs font-bold transition cursor-pointer ${
                        periodMode === opt.id
                          ? 'bg-white text-[#1d4ed8] shadow-2xs'
                          : 'text-slate-600 hover:text-slate-900'
                      }`}
                    >
                      {opt.label}
                    </button>
                  ))}
                </div>
              )}

              {/* Refresh Button */}
              <button
                onClick={() => hydrateOwnerSession(authToken, owner)}
                title={t('Segarkan data dari OnePMS', 'Refresh live OnePMS data')}
                className="w-9 h-9 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-600 hover:text-[#1d4ed8] hover:border-blue-300 transition active:scale-95 cursor-pointer"
              >
                <RefreshCw className={`w-3.5 h-3.5 ${syncing ? 'animate-spin text-[#1d4ed8]' : ''}`} />
              </button>

              {/* ID / EN Switch */}
              <div className="inline-flex items-center p-0.5 rounded-xl bg-slate-100 border border-slate-200">
                <button
                  type="button"
                  onClick={() => setLang('id')}
                  className={`px-2 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer ${
                    lang === 'id'
                      ? 'bg-white text-[#1d4ed8] shadow-2xs'
                      : 'text-slate-500 hover:text-slate-800'
                  }`}
                >
                  ID
                </button>
                <button
                  type="button"
                  onClick={() => setLang('en')}
                  className={`px-2 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer ${
                    lang === 'en'
                      ? 'bg-white text-[#1d4ed8] shadow-2xs'
                      : 'text-slate-500 hover:text-slate-800'
                  }`}
                >
                  EN
                </button>
              </div>

              {/* Share WA Brief */}
              <button
                onClick={handleCopyWhatsAppBrief}
                title={t('Salin ringkasan untuk WhatsApp', 'Copy summary for WhatsApp')}
                className={`inline-flex items-center gap-1.5 text-xs font-bold px-2.5 sm:px-3 py-2 rounded-xl border transition active:scale-95 cursor-pointer ${
                  copiedSummary
                    ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                    : 'bg-white border-slate-200 text-slate-700 hover:border-blue-400'
                }`}
              >
                {copiedSummary ? <Check className="w-3.5 h-3.5" /> : <Share2 className="w-3.5 h-3.5" />}
                <span className="hidden xl:inline">
                  {copiedSummary ? t('Tersalin!', 'Copied!') : t('Ringkasan WA', 'Share Brief')}
                </span>
              </button>

              {/* Account Popover Trigger */}
              <button
                onClick={() => setIsAccountMenuOpen((v) => !v)}
                className="inline-flex items-center gap-1.5 p-1.5 sm:px-2.5 sm:py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 border border-slate-200 text-xs font-bold text-slate-800 transition cursor-pointer"
              >
                <UserCircle2 className="w-5 h-5 text-[#1d4ed8]" />
                <span className="hidden xl:inline max-w-[100px] truncate">{owner.name}</span>
              </button>

              {isAccountMenuOpen && (
                <>
                  <div className="fixed inset-0 z-40" onClick={() => setIsAccountMenuOpen(false)} />
                  <div className="absolute right-0 top-12 z-50 w-72 bg-white rounded-2xl border border-slate-200 shadow-xl p-4 space-y-3">
                    <div className="pb-3 border-b border-slate-100">
                      <div className="text-sm font-extrabold text-slate-900">{owner.name}</div>
                      <div className="text-xs text-slate-500">{owner.email}</div>
                      <div className="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 text-[#1d4ed8] text-[11px] font-bold">
                        <Lock className="w-3 h-3" />
                        {owner.roleLabel}
                      </div>
                    </div>

                    <button
                      onClick={() => {
                        setCompactNumbers((v) => !v);
                        setIsAccountMenuOpen(false);
                      }}
                      className="w-full text-left px-3 py-2 rounded-xl hover:bg-slate-50 text-xs font-semibold text-slate-700 flex items-center justify-between cursor-pointer"
                    >
                      <span>{t('Format Angka', 'Number Format')}</span>
                      <span className="text-[#1d4ed8] font-bold">
                        {compactNumbers ? t('Ringkas (Jt/M)', 'Compact') : t('Angka Penuh', 'Exact')}
                      </span>
                    </button>

                    <div className="pt-2 border-t border-slate-100">
                      <button
                        onClick={handleLogout}
                        className="w-full px-3 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer"
                      >
                        <LogOut className="w-3.5 h-3.5" />
                        {t('Keluar / Ganti Akun', 'Sign Out / Switch Account')}
                      </button>
                    </div>
                  </div>
                </>
              )}
            </div>
          </div>
        </header>

        {/* MOBILE PERIOD SWITCHER + PROPERTY BAR */}
        <div className="md:hidden px-4 pt-3.5 pb-1 space-y-2.5 no-print">
          <div className="flex items-center justify-between text-xs">
            <span className="inline-flex items-center gap-1.5 font-bold text-slate-800">
              <Lock className="w-3.5 h-3.5 text-[#1d4ed8]" />
              {selectedPropertyName}
            </span>
            <span className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700">
              <span className="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse" />
              {businessDate}
            </span>
          </div>
          {(activeTab === 'overview' || activeTab === 'pnl') && (
            <div className="grid grid-cols-3 p-1 rounded-xl bg-white border border-slate-200 shadow-2xs">
              {periodOptions.map((opt) => (
                <button
                  key={opt.id}
                  onClick={() => setPeriodMode(opt.id)}
                  className={`py-1.5 rounded-lg text-xs font-bold transition cursor-pointer ${
                    periodMode === opt.id
                      ? 'pms-gradient text-white shadow-xs'
                      : 'text-slate-600'
                  }`}
                >
                  {opt.label}
                </button>
              ))}
            </div>
          )}
        </div>

        {/* MAIN VIEWPORT */}
        <main className="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-5 flex-1">
          {activeTab === 'overview' && (
            <OverviewView
              summary={summary}
              series={series}
              properties={activeProperties}
              allProperties={properties}
              selectedPropertyId={selectedPropertyId}
              onSelectProperty={setSelectedPropertyId}
              periodMode={periodMode}
              alerts={liveAlerts}
              roomStatus={roomStatus}
              recentActivity={recentActivity}
              compactNumbers={compactNumbers}
              onGoToPnL={() => setActiveTab('pnl')}
              onGoToForecast={() => setActiveTab('forecast')}
            />
          )}

          {activeTab === 'pnl' && (
            <PnLView
              series={series}
              periodMode={periodMode}
              compactNumbers={compactNumbers}
              selectedPropertyName={selectedPropertyName}
            />
          )}

          {activeTab === 'forecast' && (
            <ForecastView
              properties={activeProperties}
              summary={summary}
              compactNumbers={compactNumbers}
            />
          )}

          {activeTab === 'portfolio' && (
            <PortfolioView
              properties={activeProperties}
              allProperties={properties}
              bills={bills}
              onToggleBillStatus={handleToggleBillStatus}
              compactNumbers={compactNumbers}
            />
          )}
        </main>
      </div>

      {/* MOBILE BOTTOM TAB BAR */}
      <nav className="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 px-2 pt-2 pb-3 flex items-center justify-around shadow-[0_-4px_20px_rgba(15,23,42,0.06)] no-print">
        {navItems.map((item) => {
          const isActive = activeTab === item.id;
          return (
            <button
              key={item.id}
              onClick={() => setActiveTab(item.id)}
              className={`flex flex-col items-center gap-1 px-3 py-1.5 rounded-xl text-[11px] font-bold transition active:scale-95 cursor-pointer ${
                isActive ? 'text-[#1d4ed8] bg-blue-50' : 'text-slate-500'
              }`}
            >
              {item.icon}
              <span>{item.shortLabel}</span>
            </button>
          );
        })}
      </nav>
    </div>
  );
}
