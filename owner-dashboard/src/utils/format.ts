import { Lang } from '../i18n/LanguageContext';

export function formatIDR(amount: number, compact = true, lang: Lang = 'id'): string {
  const isNegative = amount < 0;
  const abs = Math.abs(amount);
  const sign = isNegative ? '-' : '';
  const isEn = lang === 'en';
  const prefix = isEn ? 'IDR ' : 'Rp ';
  const locale = isEn ? 'en-US' : 'id-ID';
  const fmtDec = (n: number, d: number) =>
    isEn ? n.toFixed(d) : n.toFixed(d).replace('.', ',');

  if (!compact) {
    return `${sign}${prefix}${Math.round(abs).toLocaleString(locale)}`;
  }

  if (abs >= 1_000_000_000_000) {
    return `${sign}${prefix}${fmtDec(abs / 1_000_000_000_000, 2)}${isEn ? 'T' : ' T'}`;
  }
  if (abs >= 1_000_000_000) {
    return `${sign}${prefix}${fmtDec(abs / 1_000_000_000, 2)}${isEn ? 'B' : ' M'}`;
  }
  if (abs >= 1_000_000) {
    const val = abs / 1_000_000;
    const decimals = val >= 100 ? 0 : 1;
    return `${sign}${prefix}${fmtDec(val, decimals)}${isEn ? 'M' : ' Jt'}`;
  }
  if (abs >= 1_000) {
    return `${sign}${prefix}${Math.round(abs / 1_000).toLocaleString(locale)}${isEn ? 'K' : ' Rb'}`;
  }
  return `${sign}${prefix}${Math.round(abs).toLocaleString(locale)}`;
}

export function formatAxisTick(amount: number, lang: Lang = 'id'): string {
  return formatIDR(amount, true, lang).replace(/^(Rp |IDR )/, '');
}

export function formatPercent(value: number, withSign = false, lang: Lang = 'id'): string {
  const sign = withSign && value > 0 ? '+' : '';
  const formatted = lang === 'en' ? value.toFixed(1) : value.toFixed(1).replace('.', ',');
  return `${sign}${formatted}%`;
}

export function localizeLabel(text: string, lang: Lang): string {
  if (lang !== 'en') return text;
  return text
    .replace(/\bJanuari\b/g, 'January')
    .replace(/\bFebruari\b/g, 'February')
    .replace(/\bMaret\b/g, 'March')
    .replace(/\bMei\b/g, 'May')
    .replace(/\bJuni\b/g, 'June')
    .replace(/\bJuli\b/g, 'July')
    .replace(/\bAgustus\b/g, 'August')
    .replace(/\bOktober\b/g, 'October')
    .replace(/\bDesember\b/g, 'December')
    .replace(/\bAgu\b/g, 'Aug')
    .replace(/\bOkt\b/g, 'Oct')
    .replace(/\bDes\b/g, 'Dec')
    .replace(/\bMin,/g, 'Sun,')
    .replace(/\bSen,/g, 'Mon,')
    .replace(/\bSel,/g, 'Tue,')
    .replace(/\bRab,/g, 'Wed,')
    .replace(/\bKam,/g, 'Thu,')
    .replace(/\bJum,/g, 'Fri,')
    .replace(/\bSab,/g, 'Sat,')
    .replace(/Tahun Buku/g, 'Fiscal Year')
    .replace(/\(Input Manual\)/g, '(Manual Entry)');
}

export function sumRevenue(r: { rooms: number; fnb: number; spaAndServices: number; events: number }): number {
  return r.rooms + r.fnb + r.spaAndServices + r.events;
}

export function sumExpense(e: {
  payroll: number;
  utilitiesAndOps: number;
  fnbCost: number;
  maintenance: number;
  marketingAndOta: number;
}): number {
  return e.payroll + e.utilitiesAndOps + e.fnbCost + e.maintenance + e.marketingAndOta;
}
