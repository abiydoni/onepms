import React, { useState } from 'react';
import { AlertCircle, Building2, Eye, EyeOff, Globe, Lock, ShieldCheck, User } from 'lucide-react';
import { OwnerAccount } from '../types';
import { useLang } from '../i18n/LanguageContext';

interface LoginViewProps {
  onLoginSuccess: (token: string, owner: OwnerAccount) => void;
}

const DEMO_OWNERS = [
  {
    labelId: 'Owner Grand Hotel',
    labelEn: 'Grand Hotel Owner',
    subId: 'Hanya akses OnePMS Grand Hotel',
    subEn: 'Only accesses OnePMS Grand Hotel',
    email: 'owner.grand@onepms.id',
    pass: 'owner123',
  },
  {
    labelId: 'Owner Villa & Resort',
    labelEn: 'Villa & Resort Owner',
    subId: 'Hanya akses OnePMS Villa & Resort',
    subEn: 'Only accesses OnePMS Villa & Resort',
    email: 'owner.villa@onepms.id',
    pass: 'owner123',
  },
  {
    labelId: 'Owner Boutique Suites',
    labelEn: 'Boutique Suites Owner',
    subId: 'Hanya akses OnePMS Boutique Suites',
    subEn: 'Only accesses OnePMS Boutique Suites',
    email: 'owner.boutique@onepms.id',
    pass: 'owner123',
  },
  {
    labelId: 'Group Owner (3 Aset)',
    labelEn: 'Group Owner (3 Assets)',
    subId: 'Akses 3 properti miliknya',
    subEn: 'Accesses all 3 owned properties',
    email: 'owner.group@onepms.id',
    pass: 'owner123',
  },
];

export const LoginView: React.FC<LoginViewProps> = ({ onLoginSuccess }) => {
  const { lang, setLang, t } = useLang();
  const [identifier, setIdentifier] = useState('owner.grand@onepms.id');
  const [password, setPassword] = useState('owner123');
  const [showPass, setShowPass] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const performLogin = async (idVal: string, passVal: string) => {
    setLoading(true);
    setError(null);
    try {
      const res = await fetch('/api/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ identifier: idVal, password: passVal }),
      });
      const json = await res.json();
      if (!res.ok || !json.ok) {
        setError(
          t(
            'Email/Username atau password salah. Pastikan Anda login dengan akun Owner Anda.',
            'Invalid email/username or password. Please sign in with your Owner account.'
          )
        );
      } else {
        onLoginSuccess(json.token, json.owner);
      }
    } catch {
      setError(
        t(
          'Server autentikasi OnePMS (port 5176) belum aktif.',
          'OnePMS authentication server (port 5176) is not running.'
        )
      );
    } finally {
      setLoading(false);
    }
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    performLogin(identifier, password);
  };

  return (
    <div className="min-h-screen bg-[#f1f5f9] flex flex-col lg:flex-row">
      {/* Left Brand Panel */}
      <div className="pms-hero-gradient text-white p-6 sm:p-10 lg:w-[44%] lg:min-h-screen flex flex-col justify-between relative overflow-hidden">
        <div className="absolute -right-24 -bottom-24 w-80 h-80 rounded-full bg-blue-400/20 blur-3xl pointer-events-none" />

        <div className="relative z-10 flex items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <img src="/favicon.svg" alt="OnePMS" className="w-10 h-10 rounded-xl shadow-md" />
            <div>
              <div className="flex items-center gap-2">
                <span className="text-xl font-extrabold tracking-tight">OnePMS</span>
                <span className="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-white/15 text-blue-100">
                  Owner Portal
                </span>
              </div>
              <p className="text-xs text-blue-200">Executive Profit, Loss &amp; Forecast</p>
            </div>
          </div>

          {/* Language Switcher on Login */}
          <div className="inline-flex items-center p-0.5 rounded-xl bg-white/10 border border-white/15">
            <button
              type="button"
              onClick={() => setLang('id')}
              className={`px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer ${
                lang === 'id' ? 'bg-white text-[#1d4ed8]' : 'text-white/80 hover:text-white'
              }`}
            >
              ID
            </button>
            <button
              type="button"
              onClick={() => setLang('en')}
              className={`px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer ${
                lang === 'en' ? 'bg-white text-[#1d4ed8]' : 'text-white/80 hover:text-white'
              }`}
            >
              EN
            </button>
          </div>
        </div>

        <div className="relative z-10 my-8 lg:my-0 space-y-4">
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-xs font-medium text-blue-100">
            <ShieldCheck className="w-4 h-4 text-emerald-300" />
            {t('Akses Terisolasi Per Properti', 'Strict Per-Property Access Isolation')}
          </div>
          <h1 className="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
            {t(
              'Pantau Laba Properti Anda dalam 5 Detik.',
              'Monitor Your Property Profit in 5 Seconds.'
            )}
          </h1>
          <p className="text-sm text-blue-100/80 max-w-md leading-relaxed">
            {t(
              'Setiap akun Owner hanya dapat melihat laporan Profit & Loss, Okupansi, Kas, dan Forecast untuk properti miliknya sendiri — aman di HP maupun PC.',
              'Each Owner account can only view Profit & Loss, Occupancy, Cash, and Forecast for their own property — seamless on mobile and PC.'
            )}
          </p>
        </div>

        <div className="relative z-10 hidden lg:flex items-center gap-6 text-xs text-blue-200/80 pt-6 border-t border-white/10">
          <span>✓ {t('Harian · Bulanan · Tahunan', 'Daily · Monthly · Yearly')}</span>
          <span>✓ {t('Simulasi Forecast', 'Forecast Simulator')}</span>
          <span className="inline-flex items-center gap-1">
            <Globe className="w-3.5 h-3.5" /> ID / EN
          </span>
        </div>
      </div>

      {/* Right Login Card */}
      <div className="flex-1 flex items-center justify-center p-5 sm:p-8 lg:p-12">
        <div className="w-full max-w-md space-y-6">
          <div className="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 sm:p-8">
            <div className="mb-6">
              <h2 className="text-xl font-extrabold text-slate-900">
                {t('Masuk Akun Owner', 'Owner Sign In')}
              </h2>
              <p className="text-xs text-slate-500 mt-1">
                {t(
                  'Gunakan akun OnePMS Owner Anda untuk membuka laporan properti Anda.',
                  'Sign in with your OnePMS Owner account to view your property dashboard.'
                )}
              </p>
            </div>

            {error && (
              <div className="mb-4 rounded-xl bg-rose-50 border border-rose-200 p-3 flex items-start gap-2 text-xs text-rose-700">
                <AlertCircle className="w-4 h-4 shrink-0 mt-0.5" />
                <span>{error}</span>
              </div>
            )}

            <form onSubmit={handleSubmit} className="space-y-4">
              <div>
                <label className="block text-xs font-bold text-slate-700 mb-1.5">
                  {t('Email atau Username', 'Email or Username')}
                </label>
                <div className="relative">
                  <User className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    required
                    value={identifier}
                    onChange={(e) => setIdentifier(e.target.value)}
                    placeholder="owner.grand@onepms.id"
                    className="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-3.5 py-2.5 focus:outline-none focus:bg-white focus:border-blue-500 transition"
                  />
                </div>
              </div>

              <div>
                <label className="block text-xs font-bold text-slate-700 mb-1.5">Password</label>
                <div className="relative">
                  <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type={showPass ? 'text' : 'password'}
                    required
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="••••••••"
                    className="w-full text-sm bg-slate-50 border border-slate-200 rounded-xl pl-10 pr-10 py-2.5 focus:outline-none focus:bg-white focus:border-blue-500 transition"
                  />
                  <button
                    type="button"
                    onClick={() => setShowPass((v) => !v)}
                    className="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 cursor-pointer"
                  >
                    {showPass ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                  </button>
                </div>
              </div>

              <button
                type="submit"
                disabled={loading}
                className="w-full py-3 rounded-xl pms-gradient text-white text-sm font-bold shadow-sm hover:brightness-110 active:scale-[0.99] transition disabled:opacity-60 cursor-pointer"
              >
                {loading
                  ? t('Memverifikasi Akun...', 'Verifying Account...')
                  : t('Masuk ke Dashboard', 'Sign In to Dashboard')}
              </button>
            </form>
          </div>

          {/* Quick Demo Account Switcher */}
          <div className="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-2xs">
            <div className="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-3">
              {t('Uji Isolasi Akun (Klik 1x untuk Masuk)', 'Test Account Isolation (1-Click Sign In)')}
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
              {DEMO_OWNERS.map((acc) => (
                <button
                  key={acc.email}
                  type="button"
                  disabled={loading}
                  onClick={() => {
                    setIdentifier(acc.email);
                    setPassword(acc.pass);
                    performLogin(acc.email, acc.pass);
                  }}
                  className="text-left p-3 rounded-xl border border-slate-200 hover:border-blue-400 hover:bg-blue-50/50 active:scale-[0.98] transition cursor-pointer"
                >
                  <div className="flex items-center gap-1.5 text-xs font-bold text-slate-800">
                    <Building2 className="w-3.5 h-3.5 text-[#1d4ed8] shrink-0" />
                    <span className="truncate">{t(acc.labelId, acc.labelEn)}</span>
                  </div>
                  <div className="text-[11px] text-slate-500 mt-0.5 truncate">
                    {t(acc.subId, acc.subEn)}
                  </div>
                </button>
              ))}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};
