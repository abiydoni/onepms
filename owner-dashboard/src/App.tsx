import React, { useEffect, useMemo, useState } from 'react';
import {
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
  INITIAL_ALERTS,
  INITIAL_BILLS,
  INITIAL_PROPERTIES,
} from './data/portfolioData';
import {
  NavTab,
  OwnerAccount,
  PeriodMode,
  PropertyAsset,
  QuickEntryPayload,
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
import { QuickEntryModal } from './components/QuickEntryModal';
import { AddPropertyModal } from './components/AddPropertyModal';

const TOKEN_KEY = 'onepms_owner_token_v1';

function mapLiveProperty(live: any, fallbackProp: PropertyAsset): PropertyAsset {
  return {
    id: live.id || fallbackProp.id,
    name: live.name || fallbackProp.name,
    location: live.location || fallbackProp.location,
    type: fallbackProp.type,
    totalUnits: live.totalUnits || fallbackProp.totalUnits,
    assetValuation: live.assetValuation || fallbackProp.assetValuation,
    monthlyFixedCost: live.monthlyFixedCost || fallbackProp.monthlyFixedCost,
    directBookingShare: live.directBookingShare || fallbackProp.directBookingShare,
    guestRating: live.guestRating || fallbackProp.guestRating,
    cashOnHand: live.cashOnHand ?? fallbackProp.cashOnHand,
    daily: live.daily?.length ? live.daily : fallbackProp.daily,
    monthly: live.monthly?.length ? live.monthly : fallbackProp.monthly,
    yearly: live.yearly?.length ? live.yearly : fallbackProp.yearly,
    channels: fallbackProp.channels,
  };
}

export default function App() {
  const { lang, setLang, t } = useLang();
  const [authToken, setAuthToken] = useState<string | null>(() => localStorage.getItem(TOKEN_KEY));

  const navItems: { id: NavTab; label: string; shortLabel: string; icon: React.ReactNode }[] = [
    { id: 'overview', label: t('Ringkasan', 'Overview'), shortLabel: t('Ringkasan', 'Overview'), icon: <LayoutDashboard className="w-4 h-4" /> },
    { id: 'pnl', label: t('Laba Rugi (P&L)', 'Profit & Loss'), shortLabel: t('Laba Rugi', 'P&L'), icon: <BarChart3 className="w-4 h-4" /> },
    { id: 'forecast', label: 'Forecast', shortLabel: 'Forecast', icon: <Compass className="w-4 h-4" /> },
    { id: 'portfolio', label: t('Properti & Kas', 'Assets & Cash'), shortLabel: t('Aset & Kas', 'Assets'), icon: <Building2 className="w-4 h-4" /> },
  ];

  const periodOptions: { id: PeriodMode; label: string }[] = [
    { id: 'daily', label: t('Harian', 'Daily') },
    { id: 'monthly', label: t('Bulanan', 'Monthly') },
    { id: 'yearly', label: t('Tahunan', 'Yearly') },
  ];
  const [owner, setOwner] = useState<OwnerAccount | null>(null);
  const [authChecking, setAuthChecking] = useState<boolean>(true);

  const [properties, setProperties] = useState<PropertyAsset[]>([]);
  const [bills, setBills] = useState<UpcomingBill[]>([]);
  const [businessDate, setBusinessDate] = useState<string>('31 Des 2026');
  const [syncing, setSyncing] = useState(false);

  const [activeTab, setActiveTab] = useState<NavTab>('overview');
  const [periodMode, setPeriodMode] = useState<PeriodMode>('monthly');
  const [selectedPropertyId, setSelectedPropertyId] = useState<string>('all');
  const [compactNumbers, setCompactNumbers] = useState<boolean>(true);
  const [copiedSummary, setCopiedSummary] = useState<boolean>(false);
  const [isAccountMenuOpen, setIsAccountMenuOpen] = useState<boolean>(false);

  const [isQuickEntryOpen, setIsQuickEntryOpen] = useState<boolean>(false);
  const [isAddPropertyOpen, setIsAddPropertyOpen] = useState<boolean>(false);

  // Scoped fallback data strictly for the logged-in owner
  const loadScopedFallback = (acc: OwnerAccount) => {
    const allowedSet = new Set(acc.allowedPropertyIds);
    const scopedProps = INITIAL_PROPERTIES.filter((p) => allowedSet.has(p.id));
    const finalProps = scopedProps.length > 0 ? scopedProps : [INITIAL_PROPERTIES[0]];
    setProperties(finalProps);
    setSelectedPropertyId(finalProps.length === 1 ? finalProps[0].id : 'all');

    const scopedBills = INITIAL_BILLS.filter(
      (b) => allowedSet.has(b.propertyId) || (b.propertyId === 'all' && finalProps.length > 1)
    );
    setBills(scopedBills);
  };

  const applyLivePayload = (data: any, currentOwner: OwnerAccount) => {
    if (!data?.connected || !data?.property) return;
    if (data.businessDate) setBusinessDate(data.businessDate);
    const fallback =
      INITIAL_PROPERTIES.find((p) => currentOwner.allowedPropertyIds.includes(p.id)) ||
      INITIAL_PROPERTIES[0];
    const mapped = mapLiveProperty(data.property, fallback);
    setProperties([mapped]);
    setSelectedPropertyId(mapped.id);
    if (Array.isArray(data.bills)) {
      setBills(data.bills);
    }
  };

  const hydrateOwnerSession = async (token: string, knownOwner?: OwnerAccount) => {
    setSyncing(true);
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
      loadScopedFallback(activeOwner);

      // Try fetching this owner's live OnePMS DB (strictly isolated on server)
      const dataRes = await fetch('/api/onepms-data', {
        headers: { Authorization: `Bearer ${token}` },
      });
      if (dataRes.ok) {
        const data = await dataRes.json();
        if (data.connected) {
          applyLivePayload(data, activeOwner);
        }
      }
    } catch {
      if (knownOwner) {
        setOwner(knownOwner);
        loadScopedFallback(knownOwner);
      }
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
    () => (activeProperties.length ? computeExecutiveSummary(activeProperties, periodMode) : null),
    [activeProperties, periodMode]
  );

  const scopedAlerts = useMemo(() => {
    if (!owner) return [];
    const allowed = new Set(owner.allowedPropertyIds);
    return INITIAL_ALERTS.filter((a) => allowed.has(a.propertyId));
  }, [owner]);

  const isSinglePropertyOwner = properties.length <= 1;

  const selectedPropertyName =
    selectedPropertyId === 'all'
      ? t(`Semua Properti Anda (${properties.length} Aset)`, `All Your Properties (${properties.length} Assets)`)
      : properties.find((p) => p.id === selectedPropertyId)?.name ?? 'OnePMS';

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
      // ignore clipboard permission errors
    }
  };

  const handleSaveQuickEntry = (payload: QuickEntryPayload) => {
    setProperties((prev) =>
      prev.map((prop) => {
        if (prop.id !== payload.propertyId) return prop;
        const targetSeries = prop[payload.periodMode];
        const last = targetSeries[targetSeries.length - 1];
        const newPoint = {
          id: `custom-${Date.now()}`,
          label: payload.label,
          fullLabel: `${payload.label} (Input Manual)`,
          revenue: {
            rooms: payload.rooms,
            fnb: payload.fnb,
            spaAndServices: payload.spaAndServices,
            events: payload.events,
          },
          expense: {
            payroll: payload.payroll,
            utilitiesAndOps: payload.utilitiesAndOps,
            fnbCost: payload.fnbCost,
            maintenance: payload.maintenance,
            marketingAndOta: payload.marketingAndOta,
          },
          occupancy: payload.occupancy,
          adr: last.adr,
          targetProfit: last.targetProfit,
        };
        return {
          ...prop,
          [payload.periodMode]: [...targetSeries.slice(1), newPoint],
        };
      })
    );
  };

  const handleAddProperty = (newProp: PropertyAsset) => {
    setProperties((prev) => [...prev, newProp]);
    setSelectedPropertyId(newProp.id);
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
          <p className="text-xs font-semibold text-slate-500">Memuat OnePMS Owner Dashboard...</p>
        </div>
      </div>
    );
  }

  if (!authToken || !owner || !summary) {
    return <LoginView onLoginSuccess={handleLoginSuccess} />;
  }

  return (
    <div className="min-h-screen bg-[#f1f5f9] text-[#1e293b] pb-24 md:pb-12">
      {/* ONEPMS HEADER — Interactive on Mobile & PC */}
      <header className="sticky top-0 z-30 bg-white border-t-[3px] border-t-[#3b82f6] border-b border-slate-200 shadow-2xs no-print">
        <div className="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-2">
          {/* OnePMS Brand */}
          <div className="flex items-center gap-2.5 min-w-0">
            <img src="/favicon.svg" alt="OnePMS" className="w-9 h-9 rounded-xl shadow-xs shrink-0" />
            <div className="min-w-0">
              <div className="flex items-center gap-1.5">
                <span className="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">
                  One<span className="text-[#1d4ed8]">PMS</span>
                </span>
                <span className="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-[#1d4ed8]">
                  Owner
                </span>
              </div>
              <p className="text-[11px] text-slate-500 truncate">
                {owner.name} · {businessDate}
              </p>
            </div>
          </div>

          {/* Desktop Navigation */}
          <nav className="hidden md:flex items-center gap-1 bg-slate-100/90 border border-slate-200/80 p-1 rounded-xl">
            {navItems.map((item) => (
              <button
                key={item.id}
                onClick={() => setActiveTab(item.id)}
                className={`inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer ${
                  activeTab === item.id
                    ? 'pms-gradient text-white shadow-xs'
                    : 'text-slate-600 hover:text-slate-900 hover:bg-white'
                }`}
              >
                {item.icon}
                {item.label}
              </button>
            ))}
          </nav>

          {/* Right Action Controls (Mobile + PC) */}
          <div className="flex items-center gap-1.5 sm:gap-2 relative">
            {/* Instant ID / EN Language Switcher */}
            <div className="inline-flex items-center p-0.5 rounded-xl bg-slate-100 border border-slate-200">
              <button
                type="button"
                onClick={() => setLang('id')}
                className={`px-2 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer ${
                  lang === 'id' ? 'bg-white text-[#1d4ed8] shadow-2xs' : 'text-slate-500 hover:text-slate-800'
                }`}
              >
                ID
              </button>
              <button
                type="button"
                onClick={() => setLang('en')}
                className={`px-2 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer ${
                  lang === 'en' ? 'bg-white text-[#1d4ed8] shadow-2xs' : 'text-slate-500 hover:text-slate-800'
                }`}
              >
                EN
              </button>
            </div>

            <button
              onClick={handleCopyWhatsAppBrief}
              title={t('Salin ringkasan eksekutif untuk WhatsApp', 'Copy executive summary for WhatsApp')}
              className={`inline-flex items-center gap-1.5 text-xs font-bold px-2.5 sm:px-3 py-2 rounded-xl border transition active:scale-95 cursor-pointer ${
                copiedSummary
                  ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                  : 'bg-white border-slate-200 text-slate-700 hover:border-blue-400'
              }`}
            >
              {copiedSummary ? <Check className="w-3.5 h-3.5" /> : <Share2 className="w-3.5 h-3.5" />}
              <span className="hidden lg:inline">
                {copiedSummary ? t('Tersalin!', 'Copied!') : t('Ringkasan WA', 'Share Brief')}
              </span>
            </button>

            {/* Owner Account Button (opens interactive menu on mobile & PC) */}
            <button
              onClick={() => setIsAccountMenuOpen((v) => !v)}
              className="inline-flex items-center gap-1.5 pl-2 pr-2.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200/80 border border-slate-200 text-xs font-bold text-slate-800 transition active:scale-95 cursor-pointer"
            >
              <UserCircle2 className="w-5 h-5 text-[#1d4ed8]" />
              <span className="hidden sm:inline max-w-[110px] truncate">{owner.name}</span>
            </button>

            {/* Interactive Account Popover */}
            {isAccountMenuOpen && (
              <>
                <div
                  className="fixed inset-0 z-40"
                  onClick={() => setIsAccountMenuOpen(false)}
                />
                <div className="absolute right-0 top-12 z-50 w-72 bg-white rounded-2xl border border-slate-200 shadow-xl p-4 space-y-3">
                  <div className="pb-3 border-b border-slate-100">
                    <div className="text-sm font-extrabold text-slate-900">{owner.name}</div>
                    <div className="text-xs text-slate-500">{owner.email}</div>
                    <div className="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 text-[#1d4ed8] text-[11px] font-bold">
                      <Lock className="w-3 h-3" />
                      {owner.roleLabel}
                    </div>
                  </div>

                  <div className="space-y-1.5">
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

                    <button
                      onClick={() => {
                        hydrateOwnerSession(authToken, owner);
                        setIsAccountMenuOpen(false);
                      }}
                      className="w-full text-left px-3 py-2 rounded-xl hover:bg-slate-50 text-xs font-semibold text-slate-700 flex items-center gap-2 cursor-pointer"
                    >
                      <RefreshCw className={`w-3.5 h-3.5 text-slate-500 ${syncing ? 'animate-spin' : ''}`} />
                      {t('Segarkan Data', 'Refresh Data')}
                    </button>
                  </div>

                  <div className="pt-2 border-t border-slate-100">
                    <button
                      onClick={handleLogout}
                      className="w-full px-3 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold flex items-center justify-center gap-2 transition cursor-pointer"
                    >
                      <LogOut className="w-3.5 h-3.5" />
                      {t('Keluar / Ganti Akun Owner', 'Sign Out / Switch Owner')}
                    </button>
                  </div>
                </div>
              </>
            )}
          </div>
        </div>
      </header>

      {/* CONTROL BAR — LOCKED PROPERTY BADGE (1 Prop) OR SCOPED SWITCHER (>1 Prop) + PERIOD TABS */}
      <div className="max-w-6xl mx-auto px-4 sm:px-6 pt-4 pb-2 no-print">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          {isSinglePropertyOwner ? (
            <div className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white border border-slate-200 shadow-2xs self-start">
              <Lock className="w-3.5 h-3.5 text-[#1d4ed8]" />
              <span className="text-xs sm:text-sm font-bold text-slate-900">
                {properties[0]?.name}
              </span>
              <span className="text-[11px] text-slate-400">
                · {t('Akses Khusus Owner', 'Owner Exclusive Access')}
              </span>
            </div>
          ) : (
            <div className="flex items-center gap-2">
              <span className="text-xs font-semibold text-slate-500">
                {t('Properti Anda:', 'Your Property:')}
              </span>
              <select
                value={selectedPropertyId}
                onChange={(e) => setSelectedPropertyId(e.target.value)}
                className="text-xs sm:text-sm font-bold bg-white border border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 shadow-2xs focus:outline-none focus:border-blue-500 cursor-pointer"
              >
                <option value="all">
                  {t(`Semua Properti Anda (${properties.length} Aset)`, `All Your Properties (${properties.length} Assets)`)}
                </option>
                {properties.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.name} — {p.location}
                  </option>
                ))}
              </select>
            </div>
          )}

          {(activeTab === 'overview' || activeTab === 'pnl') && (
            <div className="grid grid-cols-3 sm:inline-flex items-center p-1 rounded-xl bg-white border border-slate-200 shadow-2xs w-full sm:w-auto">
              {periodOptions.map((opt) => (
                <button
                  key={opt.id}
                  onClick={() => setPeriodMode(opt.id)}
                  className={`px-4 py-1.5 rounded-lg text-xs font-bold transition active:scale-95 cursor-pointer ${
                    periodMode === opt.id
                      ? 'pms-gradient text-white shadow-xs'
                      : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  {opt.label}
                </button>
              ))}
            </div>
          )}
        </div>
      </div>

      {/* MAIN CONTENT */}
      <main className="max-w-6xl mx-auto px-4 sm:px-6 py-3 sm:py-4">
        {activeTab === 'overview' && (
          <OverviewView
            summary={summary}
            series={series}
            properties={activeProperties}
            allProperties={properties}
            selectedPropertyId={selectedPropertyId}
            onSelectProperty={setSelectedPropertyId}
            periodMode={periodMode}
            alerts={scopedAlerts}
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
            onOpenQuickEntry={() => setIsQuickEntryOpen(true)}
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
            onOpenAddProperty={() => setIsAddPropertyOpen(true)}
            compactNumbers={compactNumbers}
          />
        )}
      </main>

      {/* INTERACTIVE MOBILE BOTTOM TAB BAR */}
      <nav className="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 px-2 pt-2 pb-3 flex items-center justify-around shadow-[0_-4px_20px_rgba(15,23,42,0.06)] no-print">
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

      {/* MODALS */}
      <QuickEntryModal
        isOpen={isQuickEntryOpen}
        onClose={() => setIsQuickEntryOpen(false)}
        properties={properties}
        defaultPropertyId={selectedPropertyId}
        periodMode={periodMode}
        onSave={handleSaveQuickEntry}
      />

      <AddPropertyModal
        isOpen={isAddPropertyOpen}
        onClose={() => setIsAddPropertyOpen(false)}
        templateProperty={properties[0]}
        onAdd={handleAddProperty}
      />
    </div>
  );
}
