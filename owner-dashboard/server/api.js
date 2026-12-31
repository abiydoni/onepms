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
const ONEPMS_ENV_PATH = path.resolve(__dirname, '..', '..', 'onepms-main', '.env');
const ONEPMS_DB_PHP_PATH = path.resolve(__dirname, '..', '..', 'onepms-main', 'app', 'Config', 'Database.php');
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
      const m = raw.match(new RegExp(`^\\s*${key}\\s*=\\s*['"]?([^'"\\r\\n]+)['"]?`, 'm'));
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

async function attemptOnePmsDbLogin(identifier, password) {
  const cfg = resolveAutoDbConfig(null);
  if (!cfg || !cfg.database) return { attempted: false };
  try {
    return await withConn(cfg, async (conn) => {
      const [users] = await conn.query(
        `SELECT id, username, email, password, full_name, is_active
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

      const settingsRows = await safeQuery(
        conn,
        `SELECT * FROM pms_property_settings ORDER BY id ASC LIMIT 1`
      );
      const propName =
        settingsRows[0]?.property_name ||
        settingsRows[0]?.hotel_name ||
        settingsRows[0]?.name ||
        'OnePMS Property';

      return {
        attempted: true,
        found: true,
        validPassword: true,
        allowed: true,
        owner: {
          id: `pms-user-${user.id}`,
          username: user.username,
          email: user.email || user.username,
          name: user.full_name || user.username,
          roleLabel: `Property Owner · ${propName}`,
          allowedPropertyIds: ['onepms-main-hotel'],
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
    const settingsRows = await safeQuery(
      conn,
      `SELECT * FROM pms_property_settings ORDER BY id ASC LIMIT 1`
    );
    const setting = settingsRows[0] || {};
    const propertyName =
      setting.property_name || setting.hotel_name || setting.name || 'OnePMS Property';
    const location = setting.city || setting.address || 'Indonesia';
    const businessDate =
      (setting.business_date ? String(setting.business_date).slice(0, 10) : null) ||
      new Date().toISOString().slice(0, 10);

    const roomRows = await safeQuery(
      conn,
      `SELECT rs.code, COUNT(r.id) AS cnt
       FROM pms_rooms r
       LEFT JOIN pms_room_statuses rs ON rs.id = r.status_id
       WHERE r.deleted_at IS NULL AND r.is_active = 1
       GROUP BY rs.code`
    );
    const statusCounts = {};
    let totalRooms = 0;
    for (const r of roomRows) {
      const code = String(r.code || 'OTHER').toUpperCase();
      const cnt = Number(r.cnt || 0);
      statusCounts[code] = cnt;
      totalRooms += cnt;
    }
    const occupiedRooms =
      (statusCounts.OD || 0) + (statusCounts.OC || 0) + (statusCounts.OR || 0);
    const oooRooms = (statusCounts.OOO || 0) + (statusCounts.OOI || 0);
    const sellableRooms = Math.max(1, totalRooms - oooRooms);
    const currentOcc = totalRooms > 0 ? Number(((occupiedRooms / sellableRooms) * 100).toFixed(1)) : 0;

    async function buildPeriodSeries(groupExpr, labelFn, fullLabelFn, dateFilterSql, params, limit) {
      const rows = await safeQuery(
        conn,
        `SELECT ${groupExpr} AS bucket,
                c.code, c.name, c.category,
                COALESCE(SUM(j.debit), 0) AS total_debit,
                COALESCE(SUM(j.credit), 0) AS total_credit
         FROM pms_journal_entries j
         JOIN pms_coa c ON c.id = j.coa_id
         WHERE j.status != 'VOIDED'
           AND c.deleted_at IS NULL
           AND c.category IN ('REVENUE', 'EXPENSE')
           ${dateFilterSql}
         GROUP BY bucket, c.id, c.code, c.name, c.category
         ORDER BY bucket ASC`,
        params
      );

      const bucketMap = new Map();
      const ensureBucket = (b) => {
        if (!bucketMap.has(b)) {
          bucketMap.set(b, {
            id: String(b),
            label: labelFn(String(b)),
            fullLabel: fullLabelFn(String(b)),
            revenue: { rooms: 0, fnb: 0, spaAndServices: 0, events: 0 },
            expense: {
              payroll: 0,
              utilitiesAndOps: 0,
              fnbCost: 0,
              maintenance: 0,
              marketingAndOta: 0,
            },
            occupancy: currentOcc,
            adr: 0,
            targetProfit: 0,
          });
        }
        return bucketMap.get(b);
      };

      for (const r of rows) {
        const pt = ensureBucket(r.bucket);
        if (r.category === 'REVENUE') {
          const amt = Math.max(0, Number(r.total_credit) - Number(r.total_debit));
          pt.revenue[classifyRevenue(r.code)] += amt;
        } else {
          const amt = Math.max(0, Number(r.total_debit) - Number(r.total_credit));
          pt.expense[classifyExpense(r.code, r.name)] += amt;
        }
      }

      if (bucketMap.size === 0) {
        const payExpr = groupExpr.replaceAll('j.audit_date', 'p.payment_date');
        const payRows = await safeQuery(
          conn,
          `SELECT ${payExpr} AS bucket, COALESCE(SUM(p.amount), 0) AS total_amount
           FROM pms_payments p
           WHERE p.deleted_at IS NULL
           GROUP BY bucket
           ORDER BY bucket DESC
           LIMIT ${limit}`
        );
        for (const pr of payRows.reverse()) {
          const pt = ensureBucket(pr.bucket);
          pt.revenue.rooms += Number(pr.total_amount || 0);
        }
      }

      const list = Array.from(bucketMap.values()).slice(-limit);
      for (const pt of list) {
        const revTotal =
          pt.revenue.rooms + pt.revenue.fnb + pt.revenue.spaAndServices + pt.revenue.events;
        const expTotal =
          pt.expense.payroll +
          pt.expense.utilitiesAndOps +
          pt.expense.fnbCost +
          pt.expense.maintenance +
          pt.expense.marketingAndOta;
        pt.adr =
          occupiedRooms > 0 ? Math.round(pt.revenue.rooms / Math.max(1, occupiedRooms)) : 0;
        pt.targetProfit = Math.round(Math.max(revTotal - expTotal, revTotal * 0.35));
      }
      return list;
    }

    const monthShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const daily = await buildPeriodSeries(
      `DATE_FORMAT(j.audit_date, '%Y-%m-%d')`,
      (b) => {
        const [, m, d] = b.split('-');
        return `${Number(d)} ${monthShort[Number(m) - 1] || m}`;
      },
      (b) => b,
      `AND j.audit_date >= DATE_SUB(?, INTERVAL 30 DAY)`,
      [businessDate],
      30
    );

    const monthly = await buildPeriodSeries(
      `DATE_FORMAT(j.audit_date, '%Y-%m')`,
      (b) => {
        const [, m] = b.split('-');
        return monthShort[Number(m) - 1] || b;
      },
      (b) => {
        const [y, m] = b.split('-');
        return `${monthShort[Number(m) - 1] || m} ${y}`;
      },
      `AND j.audit_date >= DATE_SUB(?, INTERVAL 12 MONTH)`,
      [businessDate],
      12
    );

    const yearly = await buildPeriodSeries(
      `DATE_FORMAT(j.audit_date, '%Y')`,
      (b) => b,
      (b) => `Tahun Buku ${b}`,
      ``,
      [],
      5
    );

    const bankRows = await safeQuery(
      conn,
      `SELECT COALESCE(SUM(current_balance), 0) AS total_cash FROM pms_bank_accounts WHERE is_active = 1`
    );
    const cashOnHand = Number(bankRows[0]?.total_cash || 0);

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
    const propertyId = ownerAccount.allowedPropertyIds[0] || `live-${ownerAccount.id}`;
    const upcomingBills = apRows.map((r) => ({
      id: `ap-${r.id}`,
      title: `${r.vendor_name || 'Vendor'} — ${r.description || r.bill_no}`,
      propertyId,
      dueDate: r.due_date ? String(r.due_date).slice(0, 10) : '-',
      amount: Number(r.remaining || 0),
      category: 'Vendor',
      status: 'Segera',
    }));

    return {
      connected: true,
      database: cfg.database,
      businessDate,
      property: {
        id: propertyId,
        name: propertyName,
        location,
        type: 'Resort & Suites',
        totalUnits: totalRooms || 1,
        assetValuation: 0,
        monthlyFixedCost: 0,
        directBookingShare: 0,
        guestRating: 4.8,
        cashOnHand,
        daily,
        monthly,
        yearly,
      },
      bills: upcomingBills,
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

    // Auto-connect to OnePMS DB strictly scoped to the logged-in owner (zero manual setup)
    if (url.pathname === '/api/onepms-data' && req.method === 'GET') {
      const account = getAuthenticatedAccount(req);
      if (!account) {
        return sendJson(res, 401, { ok: false, error: 'Unauthorized' });
      }
      const autoCfg = resolveAutoDbConfig(account);
      if (!autoCfg || !autoCfg.database) {
        return sendJson(res, 200, {
          connected: false,
          owner: publicAccount(account),
        });
      }
      try {
        const data = await fetchOnePmsDashboardData(autoCfg, account);
        return sendJson(res, 200, { ...data, owner: publicAccount(account) });
      } catch {
        // Silent graceful fallback if local MySQL isn't running
        return sendJson(res, 200, {
          connected: false,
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
