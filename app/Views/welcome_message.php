<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= ld('App.login_title') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .glass {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .pms-gradient {
            background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-6 font-sans">
    <div class="max-w-md w-full glass rounded-[2.5rem] shadow-2xl p-10 relative overflow-hidden">
        <!-- Dekorasi Background -->
        <div class="absolute -top-24 -right-24 w-48 h-48 bg-blue-50 rounded-full blur-3xl opacity-50"></div>
        <div class="absolute -bottom-24 -left-24 w-48 h-48 bg-blue-100 rounded-full blur-3xl opacity-50"></div>

        <div class="relative">
            <div class="w-16 h-16 pms-gradient rounded-2xl flex items-center justify-center text-white text-2xl mb-6 mx-auto shadow-xl transform hover:rotate-12 transition-transform">
                <i class="fas fa-hotel"></i>
            </div>

            <!-- Lang Switcher -->
            <?php $activeLang = config('App')->defaultLocale; ?>
            <div class="flex items-center justify-center mb-8">
                <div class="flex items-center bg-slate-50 rounded-full p-1 border border-slate-100 shadow-inner scale-90">
                    <a href="<?= base_url('home/setLang/id') ?>" 
                    class="flex items-center gap-2 px-4 py-1.5 rounded-full text-[9px] font-black tracking-wider transition-all duration-300 <?= $activeLang == 'id' ? 'bg-white text-pms-primary shadow-sm scale-105' : 'text-slate-300 hover:text-slate-500' ?>">
                        <span>🇮🇩</span> ID
                    </a>
                    <a href="<?= base_url('home/setLang/en') ?>" 
                    class="flex items-center gap-2 px-4 py-1.5 rounded-full text-[9px] font-black tracking-wider transition-all duration-300 <?= $activeLang == 'en' ? 'bg-white text-pms-primary shadow-sm scale-105' : 'text-slate-300 hover:text-slate-500' ?>">
                        <span>🇺🇸</span> EN
                    </a>
                </div>
            </div>
            
            <h1 class="text-3xl font-black text-slate-800 mb-1 text-center">Onepms</h1>
            <!-- Debug Session (Hanya untuk kita) -->
            <?php if (ENVIRONMENT === 'development'): ?>
                <p class="text-[8px] text-slate-300 text-center">Session ID: <?= session_id() ?> | User: <?= session('pms_user_id') ?? 'None' ?></p>
            <?php endif; ?>
            <p class="text-slate-400 text-xs font-bold tracking-wide mb-8 text-center"><?= ld('App.enterprise_management') ?></p>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="bg-rose-50 text-rose-600 p-4 rounded-2xl mb-6 text-xs font-bold border border-rose-100 flex items-center gap-3 animate-bounce">
                    <i class="fas fa-circle-exclamation text-lg"></i>
                    <span><?= session()->getFlashdata('error') ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('login/auth') ?>" method="post" class="space-y-4">
                <?= csrf_field() ?>
                
                <div>
                    <label class="block text-[10px] font-black text-slate-400 mb-1.5 ml-1"><?= ld('App.username_email') ?></label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-300"></i>
                        <input type="text" name="username" required placeholder="admin"
                               class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-sm focus:outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400 transition-all">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-400 mb-1.5 ml-1"><?= ld('App.password') ?></label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-slate-300"></i>
                        <input type="password" name="password" required placeholder="••••••••"
                               class="w-full pl-11 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-2xl text-sm focus:outline-none focus:ring-4 focus:ring-blue-100 focus:border-blue-400 transition-all">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" 
                            class="w-full py-4 pms-gradient text-white rounded-2xl font-black text-sm shadow-lg shadow-blue-200 hover:shadow-blue-300 transform active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                        <?= ld('App.signin') ?> <i class="fas fa-arrow-right text-xs"></i>
                    </button>
                </div>
            </form>

            <!-- Info Akun Sampel (Opsional, untuk memudahkan Anda) -->
            <div class="mt-8 pt-6 border-t border-slate-100">
                <p class="text-[10px] text-slate-400 font-bold mb-3 text-center"><?= ld('App.sample_accounts') ?> (Password: password123)</p>
                <div class="flex justify-center gap-2">
                    <span class="px-2 py-1 bg-slate-50 border border-slate-100 rounded-lg text-[9px] font-bold text-slate-500">admin</span>
                    <span class="px-2 py-1 bg-slate-50 border border-slate-100 rounded-lg text-[9px] font-bold text-slate-500">receptionist</span>
                    <span class="px-2 py-1 bg-slate-50 border border-slate-100 rounded-lg text-[9px] font-bold text-slate-500">accountant</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
