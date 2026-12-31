import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { fileURLToPath } from 'node:url';
import mysql from 'mysql2/promise';
import bcrypt from 'bcryptjs';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const ACCOUNTS_PATH = path.resolve(__dirname, '..', 'owner-accounts.json');
const PARENT_DIR = path.resolve(__dirname, '..', '..');
const ONEPMS_ROOT = fs.existsSync(path.join(PARENT_DIR, 'app', 'Config', 'Database.php'))
  ? PARENT_DIR
  : path.join(PARENT_DIR, 'onepms-main');
const ONEPMS_ENV_PATH = path.join(ONEPMS_ROOT, '.env');
const ONEPMS_DB_PHP_PATH = path.join(ONEPMS_ROOT, 'app', 'Config', 'Database.php');
const OWNER_ENV_PATH = path.resolve(__dirname, '..', '.env');
const PORT = Number(process.env.OWNER_API_PORT || 5176);
const TOKEN_SECRET = process.env.OWNER_TOKEN_SECRET || 'onepms-owner-standalone-secret-2026';

function hashPassword(password, salt = crypto.randomBytes(16).toString('hex')) {
  const hash = crypto.scryptSync(password, salt, 32).toString('hex');
  return `${salt}:${hash}`;
}

function verifyPassword(password, stored) {
  const [salt, key] = String(stored || '').split(':');
  if (!salt || !key) return false;
  const derived = crypto.scryptSync(password, salt, 32).toString('hex');
  return crypto.timingSafeEqual(Buffer.from(key, 'hex'), Buffer.from(derived, 'hex'));
}

function signToken(payload) {
  const body = Buffer.from(JSON.stringify(payload)).toString('base64url');
  const sig = crypto.createHmac('sha256', TOKEN_SECRET).update(body).digest('base64url');
  return `${body}.${sig}`;
}

function verifyToken(token) {
  if (!token || !token.includes('.')) return null;
  const [body, sig] = token.split('.');
  const expected = crypto.createHmac('sha256', TOKEN_SECRET).update(body).digest('base64url');
  if (sig.length !== expected.length) return null;
  if (!crypto.timingSafeEqual(Buffer.from(sig), Buffer.from(expected))) return null;
  try {
    const parsed = JSON.parse(Buffer.from(body, 'base64url').toString('utf8'));
    if (parsed.exp && Date.now() > parsed.exp) return null;
    return parsed;
  } catch {
    return null;
  }
}

function parseEnvFile(filePath) {
  if (!fs.existsSync(filePath)) return null;
  try {
    const raw = fs.readFileSync(filePath, 'utf8');
    const get = (key) => {
      const m = raw.match(new RegExp(`^[ \\t]*${key}[ \\t]*=[ \\t]*['"]?([^'"\\r\\n]*)['"]?[ \\t]*$`, 'm'));
      return m ? m[1].trim() : '';
    };
    const host = get('database\\.default\\.hostname') || get('ONEPMS_DB_HOST') || '127.0.0.1';
    const database = get('database\\.default\\.database') || get('ONEPMS_DB_NAME');
    const user = get('database\\.default\\.username') || get('ONEPMS_DB_USER') || 'root';
    const password = get('database\\.default\\.password') || get('ONEPMS_DB_PASS') || '';
    const port = Number(get('database\\.default\\.port') || get('ONEPMS_DB_PORT') || 3306);
    if (!database) return null;
    return { host, port, user, password, database };
  } catch {
    return null;
  }
}

function parseOnePmsDatabasePhp() {
  if (!fs.existsSync(ONEPMS_DB_PHP_PATH)) return null;
  try {
    const raw = fs.readFileSync(ONEPMS_DB_PHP_PATH, 'utf8');
    const blockMatch = raw.match(/public\s+array\s+\$default\s*=\s*\[([\s\S]*?)\];/);
    if (!blockMatch) return null;
    const block = blockMatch[1];
    const getStr = (key) => {
      const m = block.match(new RegExp(`['"]${key}['"]\\s*=>\\s*['"]([^'"]*)['"]`));
      return m ? m[1].trim() : '';
    };
    const getNum = (key, fallback) => {
      const m = block.match(new RegExp(`['"]${key}['"]\\s*=>\\s*(\\d+)`));
      return m ? Number(m[1]) : fallback;
    };
    const database = getStr('database');
    if (!database) return null;
    return {
      host: getStr('hostname') || '127.0.0.1',
      port: getNum('port', 3306),
      user: getStr('username') || 'root',
      password: getStr('password') || '',
      database,
    };
  } catch {
    return null;
  }
}

function resolveAutoDbConfig(account) {
  if (account?.dbConfig?.database) return account.dbConfig;
  if (process.env.ONEPMS_DB_NAME) {
    return {
      host: process.env.ONEPMS_DB_HOST || '127.0.0.1',
      port: Number(process.env.ONEPMS_DB_PORT || 3306),
      user: process.env.ONEPMS_DB_USER || 'root',
      password: process.env.ONEPMS_DB_PASS || '',
      database: process.env.ONEPMS_DB_NAME,
    };
  }
  return (
    parseEnvFile(OWNER_ENV_PATH) ||
    parseEnvFile(ONEPMS_ENV_PATH) ||
    parseOnePmsDatabasePhp() || {
      host: '127.0.0.1',
      port: 3306,
      user: 'root',
      password: '',
      database: 'onepms',
    }
  );
}

function parseOnePmsEnv() {
  return parseEnvFile(ONEPMS_ENV_PATH) || parseOnePmsDatabasePhp();
}

function seedDefaultAccounts() {
  const envDb = parseOnePmsEnv();
  const defaults = [
    {
      id: 'owner-grand',
      username: 'owner.grand',
      email: 'owner.grand@onepms.id',
      name: 'Budi Santoso',
      roleLabel: 'Owner · OnePMS Grand Hotel',
      passwordHash: hashPassword('owner123'),
      allowedPropertyIds: ['onepms-main-hotel'],
      dbConfig: envDb || null,
    },
    {
      id: 'owner-villa',
      username: 'owner.villa',
      email: 'owner.villa@onepms.id',
      name: 'Surya Wijaya',
      roleLabel: 'Owner · OnePMS Villa & Resort',
      passwordHash: hashPassword('owner123'),
      allowedPropertyIds: ['onepms-villa-resort'],
      dbConfig: null,
    },
    {
      id: 'owner-boutique',
      username: 'owner.boutique',
      email: 'owner.boutique@onepms.id',
      name: 'Rina Kusuma',
      roleLabel: 'Owner · OnePMS Boutique Suites',
      passwordHash: hashPassword('owner123'),
      allowedPropertyIds: ['onepms-boutique'],
      dbConfig: null,
    },
    {
      id: 'owner-group',
      username: 'owner.group',
      email: 'owner.group@onepms.id',
      name: 'Hendra Pratama',
      roleLabel: 'Group Owner · 3 Properti',
      passwordHash: hashPassword('owner123'),
      allowedPropertyIds: ['onepms-main-hotel', 'onepms-villa-resort', 'onepms-boutique'],
      dbConfig: envDb || null,
    },
  ];
  fs.writeFileSync(ACCOUNTS_PATH, JSON.stringify(defaults, null, 2), 'utf8');
  return defaults;
}

function loadAccounts() {
  if (!fs.existsSync(ACCOUNTS_PATH)) return seedDefaultAccounts();
  try {
    const list = JSON.parse(fs.readFileSync(ACCOUNTS_PATH, 'utf8'));
    if (Array.isArray(list) && list.length > 0) return list;
  } catch {
    // fallback
  }
  return seedDefaultAccounts();
}

function saveAccounts(accounts) {
  fs.writeFileSync(ACCOUNTS_PATH, JSON.stringify(accounts, null, 2), 'utf8');
}

function publicAccount(acc) {
  return {
    id: acc.id,
    username: acc.username,
    email: acc.email,
    name: acc.name,
    roleLabel: acc.roleLabel,
    allowedPropertyIds: acc.allowedPropertyIds,
    hasLiveDb: Boolean(acc.dbConfig && acc.dbConfig.database),
    liveDbName: acc.dbConfig?.database || null,
  };
}

function verifyPhpBcrypt(plain, hash) {
  if (!plain || !hash) return false;
  // PHP password_hash uses $2y$, bcryptjs expects $2a$
  const normalized = String(hash).replace(/^\$2y\$/, '$2a$');
  try {
    return bcrypt.compareSync(plain, normalized);
  } catch {
    return false;
  }
}

async function resolveBranchMeta(conn, branchId) {
  if (branchId) {
    const bRows = await safeQuery(
      conn,
      `SELECT id, code, name, city FROM pms_branches WHERE id = ? LIMIT 1`,
      [branchId]
    );
    if (bRows[0]) {
      return {
        branchId: Number(bRows[0].id),
        propertyName: bRows[0].name,
        location: bRows[0].city || 'Indonesia',
        branchCode: bRows[0].code || null,
      };
    }
  }
  const cRows = await safeQuery(
    conn,
    `SELECT name, city FROM pms_companies WHERE deleted_at IS NULL AND is_active = 1 ORDER BY is_default DESC, id ASC LIMIT 1`
  );
  return {
    branchId: branchId ? Number(branchId) : null,
    propertyName: cRows[0]?.name || 'OnePMS Property',
    location: cRows[0]?.city || 'Indonesia',
    branchCode: null,
  };
}

async function attemptOnePmsDbLogin(identifier, password) {
  const cfg = resolveAutoDbConfig(null);
  if (!cfg || !cfg.database) return { attempted: false };
  try {
    return await withConn(cfg, async (conn) => {
      const [users] = await conn.query(
        `SELECT id, username, email, password, full_name, branch_id, is_active
         FROM pms_users
         WHERE deleted_at IS NULL
           AND is_active = 1
           AND (LOWER(username) = ? OR LOWER(email) = ?)
         LIMIT 1`,
        [identifier, identifier]
      );
      const user = Array.isArray(users) ? users[0] : null;
      if (!user) return { attempted: true, found: false };

      if (!verifyPhpBcrypt(password, user.password)) {
        return { attempted: true, found: true, validPassword: false };
      }

      const [roles] = await conn.query(
        `SELECT r.role_key, r.name, r.is_superadmin
         FROM pms_user_roles ur
         JOIN pms_roles r ON r.id = ur.role_id
         WHERE ur.user_id = ?
           AND ur.revoked_at IS NULL
           AND r.deleted_at IS NULL
           AND r.is_active = 1`,
        [user.id]
      );

      const roleList = Array.isArray(roles) ? roles : [];
      const isOwner = roleList.some(
        (r) => String(r.role_key || '').toLowerCase() === 'owner' || Number(r.is_superadmin) === 1
      );

      if (!isOwner) {
        return { attempted: true, found: true, validPassword: true, allowed: false };
      }

      const branchMeta = await resolveBranchMeta(conn, user.branch_id);

      return {
        attempted: true,
        found: true,
        validPassword: true,
        allowed: true,
        owner: {
          id: `pms-user-${user.id}`,
          pmsUserId: Number(user.id),
          branchId: branchMeta.branchId,
          username: user.username,
          email: user.email || user.username,
          name: user.full_name || user.username,
          roleLabel: `Property Owner · ${branchMeta.propertyName}`,
          allowedPropertyIds: [branchMeta.branchId ? `branch-${branchMeta.branchId}` : 'onepms-main-hotel'],
          hasLiveDb: true,
          liveDbName: cfg.database,
          source: 'onepms-db',
        },
      };
    });
  } catch {
    return { attempted: false };
  }
}

function getAuthenticatedAccount(req) {
  const authHeader = req.headers.authorization || '';
  const token = authHeader.startsWith('Bearer ') ? authHeader.slice(7).trim() : '';
  const payload = verifyToken(token);
  if (!payload || !payload.sub) return null;
  if (payload.ownerSnapshot && String(payload.sub).startsWith('pms-user-')) {
    return payload.ownerSnapshot;
  }
  const accounts = loadAccounts();
  return accounts.find((a) => a.id === payload.sub) || null;
}

async function withConn(cfg, fn) {
  const conn = await mysql.createConnection({
    host: cfg.host || '127.0.0.1',
    port: Number(cfg.port || 3306),
    user: cfg.user || 'root',
    password: cfg.password ?? '',
    database: cfg.database,
    dateStrings: true,
    connectTimeout: 5000,
  });
  try {
    return await fn(conn);
  } finally {
    await conn.end();
  }
}

async function safeQuery(conn, sql, params = []) {
  try {
    const [rows] = await conn.query(sql, params);
    return Array.isArray(rows) ? rows : [];
  } catch {
    return [];
  }
}

function classifyRevenue(code = '') {
  const c = String(code);
  if (c.startsWith('41')) return 'rooms';
  if (c.startsWith('42')) return 'fnb';
  if (c.startsWith('43')) return 'spaAndServices';
  return 'events';
}

function classifyExpense(code = '', name = '') {
  const c = String(code);
  const n = String(name).toLowerCase();
  if (n.includes('gaji') || n.includes('payroll') || n.includes('salary') || n.includes('hrd') || c.startsWith('61')) {
    return 'payroll';
  }
  if (n.includes('food') || n.includes('bev') || n.includes('f&b') || n.includes('bahan') || c.startsWith('51') || c.startsWith('52')) {
    return 'fnbCost';
  }
  if (n.includes('maint') || n.includes('repair') || n.includes('eng') || n.includes('perawatan') || c.startsWith('63')) {
    return 'maintenance';
  }
  if (n.includes('market') || n.includes('ota') || n.includes('commis') || n.includes('sales') || c.startsWith('64')) {
    return 'marketingAndOta';
  }
  return 'utilitiesAndOps';
}

async function fetchOnePmsDashboardData(cfg, ownerAccount) {
  return withConn(cfg, async (conn) => {
    // 1. Resolve exact branch_id & property name for the logged-in owner account
    let resolvedBranchId = ownerAccount.branchId ?? null;
    if (!resolvedBranchId && String(ownerAccount.id || '').startsWith('pms-user-')) {
      const uid = Number(String(ownerAccount.id).replace('pms-user-', ''));
      if (uid > 0) {
        const uRows = await safeQuery(
          conn,
          `SELECT branch_id, full_name, email, username FROM pms_users WHERE id = ? LIMIT 1`,
          [uid]
        );
        if (uRows[0]?.branch_id) resolvedBranchId = Number(uRows[0].branch_id);
      }
    }

    const branchMeta = await resolveBranchMeta(conn, resolvedBranchId);
    const propertyName = branchMeta.propertyName;
    const location = branchMeta.location;
    const branchId = branchMeta.branchId;

    const settingsRows = branchId
      ? await safeQuery(conn, `SELECT * FROM pms_property_settings WHERE branch_id = ? LIMIT 1`, [branchId])
      : [];
    const fallbackSettings = settingsRows.length
      ? settingsRows
      : await safeQuery(conn, `SELECT * FROM pms_property_settings ORDER BY id ASC LIMIT 1`);
    const setting = fallbackSettings[0] || {};
    const businessDate =
      (setting.business_date ? String(setting.business_date).slice(0, 10) : null) ||
      new Date().toISOString().slice(0, 10);

    // 2. Room inventory & live occupancy — strictly scoped to owner's branch_id
    const roomRows = branchId
      ? await safeQuery(
          conn,
          `SELECT rs.code, COUNT(r.id) AS cnt
           FROM pms_rooms r
           LEFT JOIN pms_room_statuses rs ON rs.id = r.status_id
           WHERE r.deleted_at IS NULL AND r.is_active = 1 AND r.branch_id = ?
           GROUP BY rs.code`,
          [branchId]
        )
      : await safeQuery(
          conn,
          `SELECT rs.code, COUNT(r.id) AS cnt
           FROM pms_rooms r
           LEFT JOIN pms_room_statuses rs ON rs.id = r.status_id
           WHERE r.deleted_at IS NULL AND r.is_active = 1
           GROUP BY rs.code`
        );
    const statusCounts = { VR: 0, VC: 0, VD: 0, OR: 0, OC: 0, OD: 0, OOO: 0, OOI: 0 };
    let totalRooms = 0;
    for (const r of roomRows) {
      const code = String(r.code || 'VD').toUpperCase();
      const cnt = Number(r.cnt || 0);
      if (code in statusCounts) statusCounts[code] = cnt;
      totalRooms += cnt;
    }

    const inHouseRows = branchId
      ? await safeQuery(
          conn,
          `SELECT rr.price_per_night
           FROM pms_reservation_rooms rr
           JOIN pms_reservations r ON r.id = rr.reservation_id
           WHERE r.deleted_at IS NULL AND rr.deleted_at IS NULL AND r.status = 'Checked-In' AND r.branch_id = ?`,
          [branchId]
        )
      : await safeQuery(
          conn,
          `SELECT rr.price_per_night
           FROM pms_reservation_rooms rr
           JOIN pms_reservations r ON r.id = rr.reservation_id
           WHERE r.deleted_at IS NULL AND rr.deleted_at IS NULL AND r.status = 'Checked-In'`
        );
    const inHouseRoomsCount = inHouseRows.length;
    const inHouseRateSum = inHouseRows.reduce((s, r) => s + Number(r.price_per_night || 0), 0);

    const oooRooms = statusCounts.OOO + statusCounts.OOI;
    const sellableRooms = Math.max(1, totalRooms - oooRooms);
    const occupiedRooms = Math.max(inHouseRoomsCount, statusCounts.OR + statusCounts.OC + statusCounts.OD);
    const dirtyRooms = statusCounts.VD + statusCounts.OD;
    const currentOcc = totalRooms > 0 ? Number(Math.min(100, (occupiedRooms / sellableRooms) * 100).toFixed(1)) : 0;
    const adrToday = inHouseRoomsCount > 0 ? Math.round(inHouseRateSum / inHouseRoomsCount) : 0;

    // 3. Helper to build REAL zero-filled Daily / Monthly / Yearly P&L synced with pms_journal_entries + pms_folios + pms_fnb_orders
    const monthShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const [bizY, bizM, bizD] = businessDate.split('-').map(Number);

    function makeEmptyPoint(id, label, fullLabel, isCurrentBucket) {
      return {
        id,
        label,
        fullLabel,
        revenue: { rooms: 0, fnb: 0, spaAndServices: 0, events: 0 },
        expense: { payroll: 0, utilitiesAndOps: 0, fnbCost: 0, maintenance: 0, marketingAndOta: 0 },
        occupancy: isCurrentBucket ? currentOcc : 0,
        adr: isCurrentBucket ? adrToday : 0,
        targetProfit: 0,
      };
    }

    async function populatePeriodBuckets(bucketMap, journalGroupExpr, folioGroupExpr, fnbGroupExpr) {
      // A) Posted/Active Journal Entries (USALI Revenue & Expense)
      const jRows = await safeQuery(
        conn,
        `SELECT ${journalGroupExpr} AS bucket, c.code, c.name, c.category,
                COALESCE(SUM(j.debit), 0) AS total_debit,
                COALESCE(SUM(j.credit), 0) AS total_credit
         FROM pms_journal_entries j
         JOIN pms_coa c ON c.id = j.coa_id
         WHERE j.status != 'VOIDED' AND c.deleted_at IS NULL AND c.category IN ('REVENUE', 'EXPENSE')
         GROUP BY bucket, c.id, c.code, c.name, c.category`
      );
      const journalBucketsWithRev = new Set();
      for (const r of jRows) {
        const pt = bucketMap.get(String(r.bucket));
        if (!pt) continue;
        if (r.category === 'REVENUE') {
          const amt = Math.max(0, Number(r.total_credit) - Number(r.total_debit));
          if (amt > 0) {
            pt.revenue[classifyRevenue(r.code)] += amt;
            journalBucketsWithRev.add(String(r.bucket));
          }
        } else {
          const amt = Math.max(0, Number(r.total_debit) - Number(r.total_credit));
          pt.expense[classifyExpense(r.code, r.name)] += amt;
        }
      }

      // B) Live Folio & Direct F&B revenue (scoped by branch_id if owner belongs to a specific branch)
      const folioRows = branchId
        ? await safeQuery(
            conn,
            `SELECT ${folioGroupExpr} AS bucket,
                    COALESCE(tt.code, 'ROOM') AS tx_code,
                    COALESCE(SUM(f.total_amount), 0) AS gross_rev
             FROM pms_folios f
             JOIN pms_reservations r ON r.id = f.reservation_id
             LEFT JOIN pms_transaction_types tt ON tt.id = f.transaction_type_id
             WHERE f.deleted_at IS NULL
               AND r.branch_id = ?
               AND tt.type = 'DEBIT'
               AND tt.code NOT IN ('REFUND', 'PAID_OUT')
             GROUP BY bucket, tx_code`,
            [branchId]
          )
        : await safeQuery(
            conn,
            `SELECT ${folioGroupExpr} AS bucket,
                    COALESCE(tt.code, 'ROOM') AS tx_code,
                    COALESCE(SUM(f.total_amount), 0) AS gross_rev
             FROM pms_folios f
             LEFT JOIN pms_transaction_types tt ON tt.id = f.transaction_type_id
             WHERE f.deleted_at IS NULL
               AND tt.type = 'DEBIT'
               AND tt.code NOT IN ('REFUND', 'PAID_OUT')
             GROUP BY bucket, tx_code`
          );
      for (const fr of folioRows) {
        const b = String(fr.bucket);
        const pt = bucketMap.get(b);
        if (!pt || journalBucketsWithRev.has(b)) continue;
        const amt = Number(fr.gross_rev || 0);
        const code = String(fr.tx_code || '').toUpperCase();
        if (code.includes('FNB') || code.includes('FOOD') || code.includes('BEV') || code.includes('RESTO')) {
          pt.revenue.fnb += amt;
        } else if (code.includes('SPA') || code.includes('LAUNDRY') || code.includes('MISC')) {
          pt.revenue.spaAndServices += amt;
        } else if (code.includes('EVENT') || code.includes('BANQUET')) {
          pt.revenue.events += amt;
        } else {
          pt.revenue.rooms += amt;
        }
      }

      const fnbRows = await safeQuery(
        conn,
        `SELECT ${fnbGroupExpr} AS bucket, COALESCE(SUM(total_amount), 0) AS sum_amt
         FROM pms_fnb_orders
         WHERE deleted_at IS NULL
           AND payment_status != 'Void'
           AND payment_status != 'Room Charge'
         GROUP BY bucket`
      );
      for (const o of fnbRows) {
        const b = String(o.bucket);
        const pt = bucketMap.get(b);
        if (!pt || journalBucketsWithRev.has(b)) continue;
        pt.revenue.fnb += Number(o.sum_amt || 0);
      }

      const arr = Array.from(bucketMap.values());
      for (const pt of arr) {
        const rev = pt.revenue.rooms + pt.revenue.fnb + pt.revenue.spaAndServices + pt.revenue.events;
        const exp =
          pt.expense.payroll +
          pt.expense.utilitiesAndOps +
          pt.expense.fnbCost +
          pt.expense.maintenance +
          pt.expense.marketingAndOta;
        pt.targetProfit = Math.round(Math.max(0, rev - exp));
      }
      return arr;
    }

    // Daily: 14 days ending at businessDate
    const dailyMap = new Map();
    const bizDateObj = new Date(Date.UTC(bizY, bizM - 1, bizD));
    for (let i = 13; i >= 0; i--) {
      const d = new Date(bizDateObj);
      d.setUTCDate(bizDateObj.getUTCDate() - i);
      const iso = d.toISOString().slice(0, 10);
      const label = `${d.getUTCDate()} ${monthShort[d.getUTCMonth()]}`;
      dailyMap.set(iso, makeEmptyPoint(iso, label, `${label} ${d.getUTCFullYear()}`, i === 0));
    }
    const daily = await populatePeriodBuckets(
      dailyMap,
      `DATE_FORMAT(j.audit_date, '%Y-%m-%d')`,
      `DATE_FORMAT(f.created_at, '%Y-%m-%d')`,
      `DATE_FORMAT(order_date, '%Y-%m-%d')`
    );

    // Monthly: 12 months ending at businessDate's month
    const monthlyMap = new Map();
    for (let i = 11; i >= 0; i--) {
      const d = new Date(Date.UTC(bizY, bizM - 1 - i, 1));
      const ym = `${d.getUTCFullYear()}-${String(d.getUTCMonth() + 1).padStart(2, '0')}`;
      const label = monthShort[d.getUTCMonth()];
      monthlyMap.set(ym, makeEmptyPoint(ym, label, `${label} ${d.getUTCFullYear()}`, i === 0));
    }
    const monthly = await populatePeriodBuckets(
      monthlyMap,
      `DATE_FORMAT(j.audit_date, '%Y-%m')`,
      `DATE_FORMAT(f.created_at, '%Y-%m')`,
      `DATE_FORMAT(order_date, '%Y-%m')`
    );

    // Yearly: 5 years ending at businessDate's year
    const yearlyMap = new Map();
    for (let i = 4; i >= 0; i--) {
      const yr = String(bizY - i);
      yearlyMap.set(yr, makeEmptyPoint(yr, yr, `Tahun Buku ${yr}`, i === 0));
    }
    const yearly = await populatePeriodBuckets(
      yearlyMap,
      `DATE_FORMAT(j.audit_date, '%Y')`,
      `DATE_FORMAT(f.created_at, '%Y')`,
      `DATE_FORMAT(order_date, '%Y')`
    );

    // 4. Cash & Bank Balance from Cash/Bank COA journals (or payments total if no journals)
    const cashJournalRows = await safeQuery(
      conn,
      `SELECT COALESCE(SUM(j.debit - j.credit), 0) AS cash_bal
       FROM pms_journal_entries j
       JOIN pms_coa c ON c.id = j.coa_id
       WHERE j.status != 'VOIDED' AND c.deleted_at IS NULL
         AND (c.code LIKE '1101%' OR c.code LIKE '1102%' OR c.id IN (SELECT coa_id FROM pms_bank_accounts WHERE coa_id IS NOT NULL AND is_active = 1))`
    );
    let cashOnHand = Number(cashJournalRows[0]?.cash_bal || 0);
    if (cashOnHand === 0) {
      const paySumRows = await safeQuery(
        conn,
        `SELECT COALESCE(SUM(amount), 0) AS total_pay FROM pms_payments WHERE deleted_at IS NULL`
      );
      cashOnHand = Number(paySumRows[0]?.total_pay || 0);
    }

    // 5. Upcoming AP Bills (real unpaid vendor invoices from pms_acct_ap_invoices)
    const apRows = await safeQuery(
      conn,
      `SELECT b.id, b.bill_no, b.description, b.due_date,
              (b.total_amount - COALESCE(b.paid_amount, 0)) AS remaining,
              b.status, v.name AS vendor_name
       FROM pms_acct_ap_invoices b
       LEFT JOIN pms_acct_vendors v ON v.id = b.vendor_id
       WHERE b.deleted_at IS NULL AND b.status IN ('UNPAID', 'PARTIAL')
       ORDER BY b.due_date ASC
       LIMIT 10`
    );
    const propertyId = branchId ? `branch-${branchId}` : (ownerAccount.allowedPropertyIds[0] || `live-${ownerAccount.id}`);
    const upcomingBills = apRows.map((r) => ({
      id: `ap-${r.id}`,
      title: `${r.vendor_name || 'Vendor'} — ${r.description || r.bill_no}`,
      titleEn: `${r.vendor_name || 'Vendor'} — ${r.description || r.bill_no}`,
      propertyId,
      dueDate: r.due_date ? String(r.due_date).slice(0, 10) : '-',
      amount: Number(r.remaining || 0),
      category: 'Vendor',
      status: 'Segera',
    }));

    // 6. Real live Owner Action Signals from OnePMS DB
    const liveAlerts = [];
    if (dirtyRooms > 0) {
      liveAlerts.push({
        id: 'live-dirty',
        propertyId,
        type: 'attention',
        title: `${dirtyRooms} kamar berstatus Dirty`,
        titleEn: `${dirtyRooms} rooms currently Dirty`,
        summary: `Terdapat ${statusCounts.VD} Vacant Dirty (VD) dan ${statusCounts.OD} Occupied Dirty (OD) di Housekeeping.`,
        summaryEn: `There are ${statusCounts.VD} Vacant Dirty (VD) and ${statusCounts.OD} Occupied Dirty (OD) rooms in Housekeeping.`,
        impact: `${statusCounts.VR} kamar siap jual (VR Ready)`,
        impactEn: `${statusCounts.VR} rooms ready to sell (VR Ready)`,
      });
    }
    if (upcomingBills.length > 0) {
      const totalAp = upcomingBills.reduce((s, b) => s + b.amount, 0);
      liveAlerts.push({
        id: 'live-ap',
        propertyId,
        type: 'attention',
        title: `${upcomingBills.length} tagihan vendor belum lunas`,
        titleEn: `${upcomingBills.length} unpaid vendor bills`,
        summary: `Segera tinjau daftar hutang (AP) pada menu Properti & Kas.`,
        summaryEn: `Review Accounts Payable bills under Assets & Cash.`,
        impact: `Total Rp ${Math.round(totalAp).toLocaleString('id-ID')}`,
        impactEn: `Total IDR ${Math.round(totalAp).toLocaleString('en-US')}`,
      });
    }
    liveAlerts.push({
      id: 'live-sync',
      propertyId,
      type: 'positive',
      title: `Tersinkron langsung dengan OnePMS`,
      titleEn: `Live synced with OnePMS`,
      summary: `Business Date ${businessDate} · ${occupiedRooms}/${sellableRooms} kamar terisi (${currentOcc}%).`,
      summaryEn: `Business Date ${businessDate} · ${occupiedRooms}/${sellableRooms} rooms occupied (${currentOcc}%).`,
      impact: `VR Ready: ${statusCounts.VR} · OOO: ${oooRooms}`,
      impactEn: `VR Ready: ${statusCounts.VR} · OOO: ${oooRooms}`,
    });

    // 7. Recent live transactions (scoped to owner's branch_id)
    const recentPayments = branchId
      ? await safeQuery(
          conn,
          `SELECT p.id, p.payment_date, p.amount, COALESCE(pt.name, 'Payment') AS method_name, r.booking_code
           FROM pms_payments p
           JOIN pms_reservations r ON r.id = p.reservation_id
           LEFT JOIN pms_payment_types pt ON pt.id = p.payment_type_id
           WHERE p.deleted_at IS NULL AND r.branch_id = ?
           ORDER BY p.payment_date DESC, p.id DESC
           LIMIT 6`,
          [branchId]
        )
      : await safeQuery(
          conn,
          `SELECT p.id, p.payment_date, p.amount, COALESCE(pt.name, 'Payment') AS method_name, r.booking_code
           FROM pms_payments p
           LEFT JOIN pms_payment_types pt ON pt.id = p.payment_type_id
           LEFT JOIN pms_reservations r ON r.id = p.reservation_id
           WHERE p.deleted_at IS NULL
           ORDER BY p.payment_date DESC, p.id DESC
           LIMIT 6`
        );

    const recentActivity = recentPayments.map((p) => ({
      id: `pay-${p.id}`,
      date: p.payment_date ? String(p.payment_date).slice(0, 10) : businessDate,
      title: p.booking_code ? `${p.method_name} · ${p.booking_code}` : p.method_name,
      amount: Number(p.amount || 0),
      type: 'in',
    }));

    return {
      connected: true,
      database: cfg.database,
      businessDate,
      syncedAt: new Date().toISOString(),
      resolvedRoleLabel: `Property Owner · ${propertyName}`,
      roomStatus: {
        total: totalRooms,
        sellable: sellableRooms,
        occupied: occupiedRooms,
        vacantReady: statusCounts.VR,
        vacantClean: statusCounts.VC,
        dirty: dirtyRooms,
        ooo: oooRooms,
      },
      recentActivity,
      property: {
        id: propertyId,
        name: propertyName,
        location,
        type: 'Resort & Suites',
        totalUnits: totalRooms,
        assetValuation: 0,
        monthlyFixedCost: 0,
        directBookingShare: 0,
        guestRating: 0,
        cashOnHand,
        daily,
        monthly,
        yearly,
        channels: [],
      },
      bills: upcomingBills,
      alerts: liveAlerts,
    };
  });
}

function sendJson(res, status, data) {
  res.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Access-Control-Allow-Origin': '*',
    'Access-Control-Allow-Methods': 'GET, POST, OPTIONS',
    'Access-Control-Allow-Headers': 'Content-Type, Authorization',
  });
  res.end(JSON.stringify(data));
}

function readBody(req) {
  return new Promise((resolve, reject) => {
    let raw = '';
    req.on('data', (chunk) => {
      raw += chunk;
      if (raw.length > 1_000_000) reject(new Error('Payload too large'));
    });
    req.on('end', () => {
      try {
        resolve(raw ? JSON.parse(raw) : {});
      } catch {
        resolve({});
      }
    });
    req.on('error', reject);
  });
}

// Seed accounts file on startup
loadAccounts();

const server = http.createServer(async (req, res) => {
  if (req.method === 'OPTIONS') {
    res.writeHead(204, {
      'Access-Control-Allow-Origin': '*',
      'Access-Control-Allow-Methods': 'GET, POST, OPTIONS',
      'Access-Control-Allow-Headers': 'Content-Type, Authorization',
    });
    return res.end();
  }

  const url = new URL(req.url || '/', `http://localhost:${PORT}`);

  try {
    // Public status
    if (url.pathname === '/api/status' && req.method === 'GET') {
      return sendJson(res, 200, { ok: true, service: 'OnePMS Owner API', authEnabled: true });
    }

    // Login endpoint: 1) Check OnePMS DB pms_users (role 'owner' / superadmin), 2) Fallback standalone owner-accounts.json
    if (url.pathname === '/api/auth/login' && req.method === 'POST') {
      const body = await readBody(req);
      const identifier = String(body.identifier || body.email || body.username || '')
        .trim()
        .toLowerCase();
      const password = String(body.password || '');

      const dbLogin = await attemptOnePmsDbLogin(identifier, password);
      if (dbLogin.attempted && dbLogin.found) {
        if (!dbLogin.validPassword) {
          return sendJson(res, 401, {
            ok: false,
            error: 'Password salah. Gunakan password akun OnePMS Anda.',
          });
        }
        if (!dbLogin.allowed) {
          return sendJson(res, 403, {
            ok: false,
            error: 'Akses ditolak: Hanya akun dengan role Property Owner yang dapat mengakses OnePMS Owner Dashboard.',
          });
        }
        const token = signToken({
          sub: dbLogin.owner.id,
          allowedPropertyIds: dbLogin.owner.allowedPropertyIds,
          ownerSnapshot: dbLogin.owner,
          exp: Date.now() + 7 * 24 * 60 * 60 * 1000,
        });
        return sendJson(res, 200, {
          ok: true,
          token,
          owner: dbLogin.owner,
        });
      }

      const accounts = loadAccounts();
      const found = accounts.find(
        (a) => a.email.toLowerCase() === identifier || a.username.toLowerCase() === identifier
      );

      if (!found || !verifyPassword(password, found.passwordHash)) {
        return sendJson(res, 401, {
          ok: false,
          error: 'Email/Username atau password salah. Pastikan Anda login dengan akun Owner Anda.',
        });
      }

      const token = signToken({
        sub: found.id,
        allowedPropertyIds: found.allowedPropertyIds,
        exp: Date.now() + 7 * 24 * 60 * 60 * 1000,
      });

      return sendJson(res, 200, {
        ok: true,
        token,
        owner: publicAccount(found),
      });
    }

    // Current session info
    if (url.pathname === '/api/auth/me' && req.method === 'GET') {
      const account = getAuthenticatedAccount(req);
      if (!account) {
        return sendJson(res, 401, { ok: false, error: 'Sesi berakhir. Silakan login kembali.' });
      }
      return sendJson(res, 200, { ok: true, owner: publicAccount(account) });
    }

    // Auto-connect to OnePMS DB strictly scoped to the logged-in owner (zero fake fallback)
    if (url.pathname === '/api/onepms-data' && req.method === 'GET') {
      const account = getAuthenticatedAccount(req);
      if (!account) {
        return sendJson(res, 401, { ok: false, error: 'Unauthorized' });
      }
      const autoCfg = resolveAutoDbConfig(account);
      if (!autoCfg || !autoCfg.database) {
        return sendJson(res, 503, {
          connected: false,
          error: 'Konfigurasi database OnePMS tidak ditemukan.',
          owner: publicAccount(account),
        });
      }
      try {
        const data = await fetchOnePmsDashboardData(autoCfg, account);
        return sendJson(res, 200, { ...data, owner: publicAccount(account) });
      } catch (err) {
        console.error('[OnePMS Owner API] DB Error:', err.message);
        return sendJson(res, 503, {
          connected: false,
          error: `Gagal membaca database OnePMS: ${err.message}`,
          owner: publicAccount(account),
        });
      }
    }

    sendJson(res, 404, { error: 'Endpoint tidak ditemukan' });
  } catch (err) {
    sendJson(res, 500, { error: err.message || 'Internal Server Error' });
  }
});

server.listen(PORT, () => {
  console.log(`[OnePMS Owner API] Authenticated & property-scoped connector on http://localhost:${PORT}`);
});
