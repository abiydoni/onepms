<?= $this->extend('layouts/main') ?>

<?php
$isId = pms_is_id();
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?>
<span class="inline-flex items-center gap-2">
    <span class="w-6 h-6 rounded-full bg-[#3390ec] text-white inline-flex items-center justify-center text-xs shadow-sm">
        <i class="fa-solid fa-paper-plane"></i>
    </span>
    <span><?= esc($title) ?></span>
</span>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <button type="button" onclick="tgOpenNewDirectModal()"
            class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold inline-flex items-center gap-1.5">
        <i class="fa-solid fa-user-plus text-[#3390ec]"></i>
        <span><?= esc(pms_t('Chat Baru', 'New Chat')) ?></span>
    </button>
    <button type="button" onclick="tgOpenNewGroupModal()"
            class="px-3 py-1.5 rounded-xl bg-[#3390ec] hover:bg-[#2a7fd4] text-white text-xs font-bold shadow-sm inline-flex items-center gap-1.5">
        <i class="fa-solid fa-users"></i>
        <span><?= esc(pms_t('Buat Grup', 'New Group')) ?></span>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
    .tg-wallpaper {
        background-color: #d6e4d5;
        background-image:
            radial-gradient(circle at 20% 25%, rgba(255,255,255,0.28) 0%, transparent 45%),
            radial-gradient(circle at 80% 75%, rgba(120,175,140,0.22) 0%, transparent 50%),
            url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' stroke='%2393b497' stroke-width='1' stroke-opacity='0.22'%3E%3Cpath d='M12 18c4-4 10-4 14 0M52 20l6 6-6 6M22 58a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM58 54l8-4-3 9z'/%3E%3C/g%3E%3C/svg%3E");
    }
    .tg-scroll::-webkit-scrollbar { width: 6px; }
    .tg-scroll::-webkit-scrollbar-track { background: transparent; }
    .tg-scroll::-webkit-scrollbar-thumb { background: rgba(100,116,139,0.28); border-radius: 999px; }
    .tg-scroll::-webkit-scrollbar-thumb:hover { background: rgba(100,116,139,0.45); }
    .tg-bubble-in { background: #ffffff; border-radius: 14px 14px 14px 4px; box-shadow: 0 1px 2px rgba(15,23,42,0.08); }
    .tg-bubble-out { background: #eeffde; border-radius: 14px 14px 4px 14px; box-shadow: 0 1px 2px rgba(15,23,42,0.08); }
    .tg-msg-row:hover .tg-msg-actions { opacity: 1; pointer-events: auto; }
    .tg-highlight-flash { animation: tgFlash 1.5s ease; }
    @keyframes tgFlash {
        0%, 100% { background-color: transparent; }
        30% { background-color: rgba(51, 144, 236, 0.22); }
    }
</style>

<div id="tg-app" class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden flex w-full text-xs relative" style="height: 460px;">

    <!-- LEFT SIDEBAR: CONVERSATIONS -->
    <aside id="tg-sidebar" class="w-full md:w-80 lg:w-[330px] border-r border-slate-200 flex flex-col bg-white shrink-0">
        <!-- Search & Compose Bar -->
        <div class="p-2.5 border-b border-slate-100 space-y-2">
            <div class="flex items-center gap-2">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[11px]"></i>
                    <input type="text" id="tg-search-conv" oninput="tgRenderConversations()"
                           placeholder="<?= esc(pms_t('Cari chat atau rekan kerja...', 'Search chats or colleagues...')) ?>"
                           class="w-full pl-8 pr-3 py-2 bg-slate-100 focus:bg-white border border-transparent focus:border-[#3390ec] rounded-full text-xs outline-none transition-all">
                </div>
                <button type="button" onclick="tgOpenNewDirectModal()" title="<?= esc(pms_t('Mulai Chat Baru', 'Start New Chat')) ?>"
                        class="w-8 h-8 rounded-full bg-[#3390ec] hover:bg-[#2a7fd4] text-white flex items-center justify-center shrink-0 shadow-sm">
                    <i class="fa-solid fa-pen text-[11px]"></i>
                </button>
            </div>
            <!-- Tabs -->
            <div class="grid grid-cols-3 gap-1 bg-slate-100 p-0.5 rounded-xl text-[11px] font-bold">
                <button type="button" onclick="tgSetFilterTab('ALL', this)" class="tg-tab-btn py-1 rounded-lg bg-white text-[#3390ec] shadow-sm"><?= esc(pms_t('Semua', 'All')) ?></button>
                <button type="button" onclick="tgSetFilterTab('DIRECT', this)" class="tg-tab-btn py-1 rounded-lg text-slate-500 hover:text-slate-800"><?= esc(pms_t('Pribadi', 'Direct')) ?></button>
                <button type="button" onclick="tgSetFilterTab('GROUP', this)" class="tg-tab-btn py-1 rounded-lg text-slate-500 hover:text-slate-800"><?= esc(pms_t('Grup', 'Groups')) ?></button>
            </div>
        </div>

        <!-- Conversation List -->
        <div id="tg-conv-list" class="flex-1 overflow-y-auto tg-scroll divide-y divide-slate-100/70">
            <div class="p-8 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin text-lg mb-1"></i>
                <div><?= esc(pms_t('Memuat percakapan...', 'Loading chats...')) ?></div>
            </div>
        </div>
    </aside>

    <!-- RIGHT PANE: ACTIVE CHAT -->
    <section id="tg-main" class="hidden md:flex flex-1 flex-col min-w-0 relative">

        <!-- Empty State (No Chat Selected) -->
        <div id="tg-empty-state" class="flex-1 tg-wallpaper flex flex-col items-center justify-center p-6 text-center">
            <div class="bg-white/90 backdrop-blur-sm border border-white/80 rounded-2xl shadow-sm px-6 py-5 max-w-sm space-y-2.5">
                <div class="w-12 h-12 rounded-full bg-[#3390ec]/10 text-[#3390ec] mx-auto flex items-center justify-center text-xl">
                    <i class="fa-solid fa-paper-plane"></i>
                </div>
                <h3 class="font-bold text-slate-800 text-sm"><?= esc(pms_t('OnePMS Team Chat', 'OnePMS Team Chat')) ?></h3>
                <p class="text-[11.5px] text-slate-500 leading-relaxed">
                    <?= esc(pms_t('Pilih percakapan di sebelah kiri atau mulai chat baru / buat grup diskusi antar departemen. Mendukung gambar, dokumen, emoji, & balasan cepat.', 'Select a conversation on the left or start a new chat / group. Supports images, documents, emojis, & quick replies.')) ?>
                </p>
                <div class="flex items-center justify-center gap-2 pt-1">
                    <button type="button" onclick="tgOpenNewDirectModal()" class="px-3.5 py-1.5 rounded-xl bg-[#3390ec] text-white font-bold text-xs shadow-sm hover:bg-[#2a7fd4]">
                        <?= esc(pms_t('Chat Baru', 'New Chat')) ?>
                    </button>
                    <button type="button" onclick="tgOpenNewGroupModal()" class="px-3.5 py-1.5 rounded-xl bg-slate-100 text-slate-700 font-bold text-xs hover:bg-slate-200">
                        <?= esc(pms_t('Buat Grup', 'New Group')) ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Active Chat Container -->
        <div id="tg-chat-pane" class="hidden flex-1 flex flex-col min-h-0">
            <!-- Chat Header -->
            <div class="px-4 py-2.5 bg-white border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button" onclick="tgMobileBack()" class="md:hidden w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center text-slate-600">
                        <i class="fa-solid fa-arrow-left"></i>
                    </button>
                    <div id="tg-head-avatar" class="w-9 h-9 rounded-full text-white font-black text-xs flex items-center justify-center shrink-0 relative">
                        <span id="tg-head-initials">U</span>
                        <span id="tg-head-online-dot" class="hidden absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-[#4dcd5e] ring-2 ring-white"></span>
                    </div>
                    <div class="min-w-0">
                        <div id="tg-head-title" class="font-bold text-slate-800 text-[13px] truncate"></div>
                        <div id="tg-head-sub" class="text-[11px] truncate text-slate-400"></div>
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="tgToggleMsgSearch()" title="<?= esc(pms_t('Cari pesan', 'Search messages')) ?>"
                            class="w-8 h-8 rounded-full hover:bg-slate-100 text-slate-500 flex items-center justify-center">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                    <button type="button" id="tg-btn-group-info" onclick="tgOpenGroupInfoModal()" title="<?= esc(pms_t('Info Grup & Anggota', 'Group Info & Members')) ?>"
                            class="hidden w-8 h-8 rounded-full hover:bg-slate-100 text-slate-500 flex items-center justify-center">
                        <i class="fa-solid fa-circle-info"></i>
                    </button>
                </div>
            </div>

            <!-- In-Chat Search Bar -->
            <div id="tg-msg-search-bar" class="hidden px-4 py-2 bg-slate-50 border-b border-slate-200 flex items-center gap-2 shrink-0">
                <i class="fa-solid fa-magnifying-glass text-slate-400"></i>
                <input type="text" id="tg-msg-search-input" oninput="tgRenderMessages(true)"
                       placeholder="<?= esc(pms_t('Cari isi pesan di chat ini...', 'Search messages in this chat...')) ?>"
                       class="flex-1 bg-transparent outline-none text-xs text-slate-700">
                <button type="button" onclick="tgToggleMsgSearch(false)" class="text-slate-400 hover:text-slate-700 text-xs px-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Messages Area (with Drag & Drop overlay) -->
            <div id="tg-drop-zone" class="flex-1 relative min-h-0 flex flex-col">
                <div id="tg-messages" class="flex-1 overflow-y-auto tg-wallpaper tg-scroll px-3 sm:px-6 py-4 space-y-1.5"></div>

                <!-- Drag-over Drop Overlay -->
                <div id="tg-drop-overlay" class="hidden absolute inset-0 bg-[#3390ec]/20 backdrop-blur-[2px] border-2 border-dashed border-[#3390ec] z-20 flex items-center justify-center pointer-events-none">
                    <div class="bg-white rounded-2xl shadow-lg px-6 py-4 text-center">
                        <i class="fa-solid fa-cloud-arrow-up text-3xl text-[#3390ec] mb-1.5"></i>
                        <div class="font-bold text-slate-800 text-sm"><?= esc(pms_t('Lepaskan file untuk mengirim', 'Drop files here to send')) ?></div>
                        <div class="text-[11px] text-slate-500"><?= esc(pms_t('Mendukung Gambar & Dokumen (maks. 15 MB)', 'Supports Images & Documents (max 15 MB)')) ?></div>
                    </div>
                </div>
            </div>

            <!-- Reply / Edit / Attachment Preview Strip -->
            <div id="tg-context-bar" class="hidden px-4 py-2 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0 border-l-2 border-[#3390ec] pl-2.5">
                    <div id="tg-ctx-thumb" class="hidden w-10 h-10 rounded-lg overflow-hidden bg-slate-200 shrink-0"></div>
                    <div class="min-w-0">
                        <div id="tg-ctx-title" class="font-bold text-[#3390ec] text-[11px] truncate"></div>
                        <div id="tg-ctx-sub" class="text-[11px] text-slate-500 truncate"></div>
                    </div>
                </div>
                <button type="button" onclick="tgClearContext()" class="w-6 h-6 rounded-full hover:bg-slate-200 text-slate-500 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Emoji Picker Popover -->
            <div id="tg-emoji-popover" class="hidden absolute bottom-16 left-4 md:left-[345px] w-80 max-w-[calc(100%-2rem)] bg-white rounded-2xl shadow-2xl border border-slate-200 z-30 overflow-hidden">
                <div class="p-2 border-b border-slate-100 bg-slate-50 flex items-center gap-1.5">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] ml-1"></i>
                    <input type="text" id="tg-emoji-search" oninput="tgFilterEmojis()"
                           placeholder="<?= esc(pms_t('Cari emoji...', 'Search emoji...')) ?>"
                           class="flex-1 bg-transparent outline-none text-xs text-slate-700">
                </div>
                <div id="tg-emoji-cats" class="flex items-center justify-between px-2 py-1 border-b border-slate-100 bg-white text-sm"></div>
                <div id="tg-emoji-grid" class="p-2 h-52 overflow-y-auto tg-scroll grid grid-cols-8 gap-1 text-xl"></div>
            </div>

            <!-- Attach Menu Popover -->
            <div id="tg-attach-menu" class="hidden absolute bottom-16 right-16 bg-white rounded-xl shadow-xl border border-slate-200 py-1.5 w-44 z-30 text-xs font-semibold">
                <button type="button" onclick="tgPickFile('image')" class="w-full px-3.5 py-2 text-left hover:bg-slate-50 flex items-center gap-2.5 text-slate-700">
                    <span class="w-6 h-6 rounded-full bg-sky-100 text-sky-600 flex items-center justify-center"><i class="fa-regular fa-image"></i></span>
                    <span><?= esc(pms_t('Foto / Gambar', 'Photo / Image')) ?></span>
                </button>
                <button type="button" onclick="tgPickFile('doc')" class="w-full px-3.5 py-2 text-left hover:bg-slate-50 flex items-center gap-2.5 text-slate-700">
                    <span class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center"><i class="fa-regular fa-file-lines"></i></span>
                    <span><?= esc(pms_t('Dokumen / File', 'Document / File')) ?></span>
                </button>
            </div>

            <!-- Composer Input Bar -->
            <form id="tg-composer" onsubmit="tgSendMessage(event)" class="px-3 py-2 bg-white border-t border-slate-200 flex items-end gap-2 shrink-0">
                <input type="file" id="tg-file-image" accept="image/*" class="hidden" onchange="tgOnFileSelected(this)">
                <input type="file" id="tg-file-doc" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,.rar" class="hidden" onchange="tgOnFileSelected(this)">

                <button type="button" onclick="tgToggleEmojiPicker(event)" title="<?= esc(pms_t('Emoticon & Emoji', 'Emojis')) ?>"
                        class="w-9 h-9 rounded-full hover:bg-slate-100 text-slate-500 hover:text-[#3390ec] flex items-center justify-center text-lg shrink-0">
                    <i class="fa-regular fa-face-smile"></i>
                </button>

                <textarea id="tg-input" rows="1"
                          placeholder="<?= esc(pms_t('Tulis pesan... (Enter untuk kirim)', 'Write a message... (Enter to send)')) ?>"
                          onkeydown="tgOnInputKeydown(event)"
                          oninput="tgAutoResize(this)"
                          class="flex-1 resize-none max-h-28 py-2 px-3 bg-slate-100 focus:bg-white border border-transparent focus:border-slate-200 rounded-2xl text-xs text-slate-800 outline-none leading-relaxed"></textarea>

                <button type="button" onclick="tgToggleAttachMenu(event)" title="<?= esc(pms_t('Lampirkan Gambar / Dokumen', 'Attach Image / Document')) ?>"
                        class="w-9 h-9 rounded-full hover:bg-slate-100 text-slate-500 hover:text-[#3390ec] flex items-center justify-center text-base shrink-0">
                    <i class="fa-solid fa-paperclip"></i>
                </button>

                <button type="submit" id="tg-send-btn"
                        class="w-9 h-9 rounded-full bg-[#3390ec] hover:bg-[#2a7fd4] text-white flex items-center justify-center shadow-sm shrink-0 transition-transform active:scale-95">
                    <i class="fa-solid fa-paper-plane text-xs"></i>
                </button>
            </form>
        </div>
    </section>
</div>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: New Direct Chat -->
<div id="modal-tg-direct" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md max-h-[85vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50 shrink-0">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-user-plus text-[#3390ec]"></i>
                <?= esc(pms_t('Mulai Chat Pribadi Baru', 'Start New Direct Chat')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-tg-direct')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <div class="p-3 border-b border-slate-100">
            <input type="text" id="tg-direct-search" oninput="tgRenderDirectUsers()"
                   placeholder="<?= esc(pms_t('Cari nama atau jabatan user...', 'Search user name or role...')) ?>"
                   class="w-full px-3 py-2 bg-slate-100 rounded-xl text-xs outline-none">
        </div>
        <div id="tg-direct-list" class="flex-1 overflow-y-auto tg-scroll divide-y divide-slate-100 p-2 text-xs"></div>
    </div>
</div>

<!-- Modal: New Group Chat -->
<div id="modal-tg-group" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md max-h-[88vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50 shrink-0">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-users text-[#3390ec]"></i>
                <?= esc(pms_t('Buat Grup Chat Baru', 'Create New Group')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-tg-group')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form onsubmit="tgSubmitNewGroup(event)" class="flex-1 flex flex-col min-h-0 text-xs">
            <div class="p-4 space-y-3 border-b border-slate-100">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(pms_t('Nama Grup', 'Group Name')) ?> *</label>
                    <input type="text" id="tg-group-title" required maxlength="150"
                           placeholder="<?= esc(pms_t('Contoh: Koordinasi Front Office & HK', 'e.g. Front Office & HK Coordination')) ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <input type="text" id="tg-group-user-search" oninput="tgRenderGroupUserPicker()"
                       placeholder="<?= esc(pms_t('Cari anggota untuk ditambahkan...', 'Search members to add...')) ?>"
                       class="w-full px-3 py-1.5 bg-slate-100 rounded-xl outline-none">
                <div class="flex items-center justify-between pt-1">
                    <label class="!mb-0 !normal-case !tracking-normal inline-flex items-center gap-2 cursor-pointer font-bold text-slate-700 select-none">
                        <input type="checkbox" id="tg-group-select-all" onchange="tgToggleAllGroupMembers(this.checked)" class="w-4 h-4 rounded accent-[#3390ec]">
                        <span><?= esc(pms_t('Pilih Semua Anggota', 'Select All Members')) ?></span>
                    </label>
                    <span id="tg-group-selected-count" class="px-2 py-0.5 rounded-full bg-[#3390ec]/10 text-[#3390ec] text-[10.5px] font-bold">0 <?= esc(pms_t('dipilih', 'selected')) ?></span>
                </div>
            </div>
            <div id="tg-group-users" class="flex-1 overflow-y-auto tg-scroll p-2 space-y-1"></div>
            <div class="px-4 py-3 border-t border-slate-100 bg-slate-50 flex justify-end gap-2 shrink-0">
                <button type="button" onclick="pmsCloseModal('modal-tg-group')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= esc(ld('App.cancel')) ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#3390ec] text-white font-bold hover:bg-[#2a7fd4]"><?= esc(pms_t('Buat Grup', 'Create Group')) ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Group Info & Members -->
<div id="modal-tg-group-info" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md max-h-[88vh] flex flex-col overflow-hidden text-xs">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50 shrink-0">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-[#3390ec]"></i>
                <span id="tg-gi-title">Group Info</span>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-tg-group-info')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <div class="p-4 space-y-3 overflow-y-auto tg-scroll flex-1">
            <div class="flex gap-2">
                <select id="tg-gi-add-user" class="flex-1 px-3 py-1.5 border border-slate-200 rounded-xl bg-white text-xs"></select>
                <button type="button" onclick="tgAddGroupMember()" class="px-3.5 py-1.5 rounded-xl bg-[#3390ec] text-white font-bold">
                    + <?= esc(pms_t('Tambah', 'Add')) ?>
                </button>
            </div>
            <div id="tg-gi-members" class="divide-y divide-slate-100"></div>
        </div>
        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50 flex justify-between items-center shrink-0">
            <button type="button" onclick="tgLeaveGroup()" class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold">
                <i class="fa-solid fa-right-from-bracket mr-1"></i><?= esc(pms_t('Keluar Grup', 'Leave Group')) ?>
            </button>
            <button type="button" onclick="pmsCloseModal('modal-tg-group-info')" class="px-4 py-1.5 rounded-xl bg-slate-200 text-slate-700 font-bold">
                <?= esc(pms_t('Tutup', 'Close')) ?>
            </button>
        </div>
    </div>
</div>

<!-- Lightbox: Fullscreen Image Preview (Telegram style) -->
<div id="modal-tg-lightbox" class="pms-modal-backdrop fixed inset-0 z-[1100] hidden items-center justify-center bg-black/90 p-4" onclick="if(event.target===this)pmsCloseModal('modal-tg-lightbox')">
    <div class="relative max-w-4xl max-h-[92vh] flex flex-col items-center">
        <div class="flex items-center justify-between w-full mb-2 text-white text-xs">
            <span id="tg-lb-caption" class="truncate max-w-md font-semibold"></span>
            <div class="flex items-center gap-2">
                <a id="tg-lb-download" href="#" download class="px-3 py-1.5 rounded-lg bg-white/15 hover:bg-white/25 text-white font-bold inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-download"></i> <?= esc(pms_t('Unduh', 'Download')) ?>
                </a>
                <button type="button" onclick="pmsCloseModal('modal-tg-lightbox')" class="w-8 h-8 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
        <img id="tg-lb-img" src="" alt="Preview" class="max-h-[82vh] max-w-full rounded-lg shadow-2xl object-contain">
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    var tgIsId = <?= json_encode($isId) ?>;
    var tgMyId = <?= (int) ($currentUserId ?? 0) ?>;
    var tgInitialOpenId = <?= (int) ($openConvId ?? 0) ?>;

    var tgConvs = [];
    var tgUsers = [];
    var tgActiveConvId = 0;
    var tgMessages = [];
    var tgLastMsgId = 0;
    var tgFilterTab = 'ALL';
    var tgReplyTo = null; // { id, sender_name, snippet }
    var tgEditMsg = null; // { id, body }
    var tgSelectedFile = null;
    var tgPollTimer = null;
    var tgSending = false;

    var EMOJI_CATS = [
        { icon: '😀', label: 'Smileys', items: [
            ['😀','senang smile'],['😃','ceria happy'],['😄','ketawa laugh'],['😁','nyengir grin'],['😆','ngakak xd'],
            ['😅','keringat sweat'],['🤣','rofl ngakak'],['😂','lucu tears'],['🙂','senyum'],['😉','kedip wink'],
            ['😊','malu blush'],['😇','angel'],['🥰','love cinta'],['😍','heart eyes'],['🤩','starstruck'],
            ['😘','kiss cium'],['😋','enak yum'],['😜','melet'],['🤪','kocak'],['😎','keren cool'],
            ['🤓','kacamata'],['🧐','teliti'],['🤔','mikir think'],['🤨','ragu'],['😐','datar'],
            ['🙄','bosan'],['😬','canggung'],['😔','sedih sad'],['😢','nangis cry'],['😭','mewek sob'],
            ['😤','kesal'],['😠','marah angry'],['🤯','kaget mindblown'],['😱','shock'],['😴','ngantuk sleep'],
            ['🤒','sakit sick'],['🥳','pesta party'],['🤝','salim deal'],['🙏','terima kasih please'],['👏','tepuk tangan clap']
        ]},
        { icon: '👍', label: 'Gestures', items: [
            ['👍','oke jempol like'],['👎','tidak dislike'],['👌','sip ok'],['✌️','peace'],['🤞','semoga'],
            ['🤟','love'],['🤙','call'],['👋','halo dadah wave'],['✋','stop'],['🙌','hore'],
            ['💪','semangat strong'],['☝️','atas'],['👇','bawah'],['👉','kanan'],['👈','kiri'],
            ['✍️','tulis write'],['🫶','hati love'],['🫡','siap salute']
        ]},
        { icon: '❤️', label: 'Hearts & Status', items: [
            ['❤️','merah cinta love'],['🧡','oranye'],['💛','kuning'],['💚','hijau'],['💙','biru'],
            ['💜','ungu'],['🖤','hitam'],['💔','patah hati'],['💯','seratus 100'],['✅','centang selesai done'],
            ['❌','silang batal cancel'],['⚠️','peringatan warning'],['❗','penting urgent'],['❓','tanya question'],
            ['🔥','api keren hot'],['⭐','bintang star'],['✨','kilau sparkle'],['🎉','selamat party'],['🏆','juara trophy']
        ]},
        { icon: '🏨', label: 'Hotel & Work', items: [
            ['🏨','hotel'],['🛏️','kamar bed room'],['🛎️','bell resepsionis'],['🔑','kunci key'],['🧹','sapu bersih clean'],
            ['🧺','laundry'],['🍽️','makan resto'],['☕','kopi coffee'],['🥐','sarapan breakfast'],['🍸','bar drink'],
            ['💼','kerja kerjaan'],['📊','laporan report'],['🧾','faktur bill invoice'],['💰','uang bayar cash'],
            ['💳','kartu card'],['📅','tanggal jadwal date'],['⏰','jam waktu time'],['📞','telepon phone'],
            ['💻','komputer laptop'],['🔧','perbaikan engineering'],['🚨','darurat urgent']
        ]}
    ];
    var tgActiveEmojiCat = 0;

    function escH(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function initials(name) {
        var parts = String(name || 'U').trim().split(/\s+/);
        return ((parts[0] ? parts[0][0] : 'U') + (parts[1] ? parts[1][0] : '')).toUpperCase();
    }

    function fmtSize(bytes) {
        bytes = Number(bytes || 0);
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return Math.round(bytes / 1024) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function isEmojiOnly(str) {
        if (!str) return false;
        var clean = str.trim();
        if (!clean || clean.length > 24) return false;
        // Strip standard ASCII / letters / numbers
        if (/[a-zA-Z0-9\s.,!?@#$%^&*()_+\-=\[\]{};':"\\|<>\/]/.test(clean)) return false;
        return clean.length <= 16;
    }

    function formatDateLabel(dateKey) {
        var today = new Date();
        var yest = new Date(today.getTime() - 86400000);
        var tStr = today.toISOString().slice(0, 10);
        var yStr = yest.toISOString().slice(0, 10);
        if (dateKey === tStr) return tgIsId ? 'Hari Ini' : 'Today';
        if (dateKey === yStr) return tgIsId ? 'Kemarin' : 'Yesterday';
        return dateKey;
    }

    // ---- Emoji Picker ----
    function initEmojiPicker() {
        var catsEl = document.getElementById('tg-emoji-cats');
        if (!catsEl) return;
        catsEl.innerHTML = EMOJI_CATS.map(function(c, i) {
            return '<button type="button" onclick="tgSelectEmojiCat(' + i + ')" class="px-2 py-1 rounded-lg ' + (i === tgActiveEmojiCat ? 'bg-[#3390ec]/15' : 'hover:bg-slate-100') + '" title="' + escH(c.label) + '">' + c.icon + '</button>';
        }).join('');
        tgFilterEmojis();
    }

    window.tgSelectEmojiCat = function(idx) {
        tgActiveEmojiCat = idx;
        initEmojiPicker();
    };

    window.tgFilterEmojis = function() {
        var q = (document.getElementById('tg-emoji-search')?.value || '').trim().toLowerCase();
        var grid = document.getElementById('tg-emoji-grid');
        if (!grid) return;
        var list = [];
        if (q) {
            EMOJI_CATS.forEach(function(cat) {
                cat.items.forEach(function(it) {
                    if (it[1].indexOf(q) !== -1 || it[0].indexOf(q) !== -1) list.push(it[0]);
                });
            });
        } else {
            list = (EMOJI_CATS[tgActiveEmojiCat]?.items || []).map(function(it) { return it[0]; });
        }
        grid.innerHTML = list.map(function(em) {
            return '<button type="button" onclick="tgInsertEmoji(\'' + em + '\')" class="w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center transition-transform active:scale-90">' + em + '</button>';
        }).join('');
    };

    window.tgInsertEmoji = function(em) {
        var inp = document.getElementById('tg-input');
        if (!inp) return;
        var start = inp.selectionStart || inp.value.length;
        var end = inp.selectionEnd || inp.value.length;
        inp.value = inp.value.slice(0, start) + em + inp.value.slice(end);
        inp.selectionStart = inp.selectionEnd = start + em.length;
        inp.focus();
        tgAutoResize(inp);
    };

    window.tgToggleEmojiPicker = function(e) {
        if (e) e.stopPropagation();
        document.getElementById('tg-attach-menu')?.classList.add('hidden');
        var pop = document.getElementById('tg-emoji-popover');
        if (!pop) return;
        var opening = pop.classList.contains('hidden');
        pop.classList.toggle('hidden');
        if (opening) initEmojiPicker();
    };

    window.tgToggleAttachMenu = function(e) {
        if (e) e.stopPropagation();
        document.getElementById('tg-emoji-popover')?.classList.add('hidden');
        document.getElementById('tg-attach-menu')?.classList.toggle('hidden');
    };

    window.tgPickFile = function(kind) {
        document.getElementById('tg-attach-menu')?.classList.add('hidden');
        var el = document.getElementById(kind === 'image' ? 'tg-file-image' : 'tg-file-doc');
        if (el) { el.value = ''; el.click(); }
    };

    window.tgOnFileSelected = function(input) {
        if (input.files && input.files[0]) {
            tgSetPendingFile(input.files[0]);
        }
    };

    function tgSetPendingFile(file) {
        if (!file) return;
        if (file.size > 15728640) {
            Swal.fire({ icon: 'warning', title: 'File Terlalu Besar', text: tgIsId ? 'Ukuran maksimal 15 MB.' : 'Max file size is 15 MB.' });
            return;
        }
        tgSelectedFile = file;
        tgEditMsg = null;
        var bar = document.getElementById('tg-context-bar');
        var thumb = document.getElementById('tg-ctx-thumb');
        document.getElementById('tg-ctx-title').textContent = file.name;
        document.getElementById('tg-ctx-sub').textContent = fmtSize(file.size) + (tgIsId ? ' — siap dikirim' : ' — ready to send');
        if (file.type && file.type.indexOf('image/') === 0) {
            var reader = new FileReader();
            reader.onload = function(ev) {
                thumb.innerHTML = '<img src="' + ev.target.result + '" class="w-full h-full object-cover">';
                thumb.classList.remove('hidden');
            };
            reader.readAsDataURL(file);
        } else {
            thumb.innerHTML = '<div class="w-full h-full flex items-center justify-center bg-indigo-100 text-indigo-600"><i class="fa-regular fa-file-lines"></i></div>';
            thumb.classList.remove('hidden');
        }
        bar.classList.remove('hidden');
        document.getElementById('tg-input')?.focus();
    }

    // ---- Conversations ----
    window.tgSetFilterTab = function(tab, btn) {
        tgFilterTab = tab;
        document.querySelectorAll('.tg-tab-btn').forEach(function(b) {
            b.className = 'tg-tab-btn py-1 rounded-lg text-slate-500 hover:text-slate-800';
        });
        if (btn) btn.className = 'tg-tab-btn py-1 rounded-lg bg-white text-[#3390ec] shadow-sm';
        tgRenderConversations();
    };

    async function tgLoadConversations() {
        try {
            var resp = await fetch('<?= base_url('chat/conversations') ?>', { cache: 'no-store' });
            var data = await resp.json();
            if (data.status === 'success') {
                tgConvs = data.conversations || [];
                tgRenderConversations();
                if (typeof window.tgSyncHeaderUnreadBadge === 'function') {
                    window.tgSyncHeaderUnreadBadge(data.total_unread || 0);
                }
                // Update active chat header live (online/members/read receipt)
                if (tgActiveConvId > 0) {
                    var active = tgConvs.find(function(c) { return c.id === tgActiveConvId; });
                    if (active) tgUpdateActiveHeader(active);
                }
            }
        } catch (e) {}
    }

    window.tgRenderConversations = function() {
        var box = document.getElementById('tg-conv-list');
        if (!box) return;
        var q = (document.getElementById('tg-search-conv')?.value || '').trim().toLowerCase();

        var filtered = tgConvs.filter(function(c) {
            if (tgFilterTab !== 'ALL' && c.type !== tgFilterTab) return false;
            if (q && (c.title + ' ' + c.last_preview).toLowerCase().indexOf(q) === -1) return false;
            return true;
        });

        if (filtered.length === 0) {
            box.innerHTML = '<div class="p-8 text-center text-slate-400 text-xs">'
                + '<i class="fa-regular fa-comments text-2xl mb-1.5 block"></i>'
                + (tgIsId ? 'Belum ada percakapan.' : 'No conversations yet.')
                + '</div>';
            return;
        }

        box.innerHTML = filtered.map(function(c) {
            var isActive = c.id === tgActiveConvId;
            var checkHtml = '';
            if (c.last_message_id > 0 && c.last_sender_id === tgMyId) {
                checkHtml = c.last_read_by_all
                    ? '<i class="fa-solid fa-check-double text-[#3390ec] mr-0.5"></i>'
                    : '<i class="fa-solid fa-check text-slate-400 mr-0.5"></i>';
            }
            return '<button type="button" onclick="tgSelectConversation(' + c.id + ')" class="w-full text-left px-3 py-2.5 flex items-center gap-3 transition-colors ' + (isActive ? 'bg-[#3390ec] text-white' : 'hover:bg-slate-50 text-slate-800') + '">'
                + '<div class="w-11 h-11 rounded-full text-white font-black text-xs flex items-center justify-center shrink-0 relative" style="background:' + escH(c.avatar_color) + '">'
                + (c.type === 'GROUP' ? '<i class="fa-solid fa-users"></i>' : escH(initials(c.title)))
                + (c.is_online && c.type === 'DIRECT' ? '<span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-[#4dcd5e] ring-2 ' + (isActive ? 'ring-[#3390ec]' : 'ring-white') + '"></span>' : '')
                + '</div>'
                + '<div class="flex-1 min-w-0">'
                + '<div class="flex items-center justify-between gap-2">'
                + '<span class="font-bold text-[12.5px] truncate">' + escH(c.title) + '</span>'
                + '<span class="text-[10px] shrink-0 ' + (isActive ? 'text-white/80' : 'text-slate-400') + '">' + escH(c.last_time) + '</span>'
                + '</div>'
                + '<div class="flex items-center justify-between gap-2 mt-0.5">'
                + '<span class="text-[11px] truncate ' + (isActive ? 'text-white/90' : 'text-slate-500') + '">' + (isActive ? '' : checkHtml) + escH(c.last_preview || c.subtitle) + '</span>'
                + (c.unread_count > 0 ? '<span class="px-1.5 min-w-[18px] h-[18px] rounded-full text-[10px] font-black inline-flex items-center justify-center shrink-0 ' + (isActive ? 'bg-white text-[#3390ec]' : 'bg-[#3390ec] text-white') + '">' + c.unread_count + '</span>' : '')
                + '</div>'
                + '</div>'
                + '</button>';
        }).join('');
    };

    function tgUpdateActiveHeader(conv) {
        var av = document.getElementById('tg-head-avatar');
        av.style.background = conv.avatar_color || '#3390ec';
        document.getElementById('tg-head-initials').innerHTML = conv.type === 'GROUP' ? '<i class="fa-solid fa-users"></i>' : escH(initials(conv.title));
        document.getElementById('tg-head-online-dot').classList.toggle('hidden', !(conv.type === 'DIRECT' && conv.is_online));
        document.getElementById('tg-head-title').textContent = conv.title;
        var subEl = document.getElementById('tg-head-sub');
        subEl.textContent = conv.subtitle || '';
        subEl.className = 'text-[11px] truncate ' + (conv.is_online ? 'text-[#3390ec] font-semibold' : 'text-slate-400');
        document.getElementById('tg-btn-group-info')?.classList.toggle('hidden', conv.type !== 'GROUP');
    }

    window.tgSelectConversation = async function(convId) {
        tgActiveConvId = convId;
        tgMessages = [];
        tgLastMsgId = 0;
        tgClearContext();
        tgRenderConversations();

        document.getElementById('tg-empty-state')?.classList.add('hidden');
        document.getElementById('tg-chat-pane')?.classList.remove('hidden');

        // Mobile view switch
        if (window.innerWidth < 768) {
            document.getElementById('tg-sidebar')?.classList.add('hidden');
            document.getElementById('tg-main')?.classList.remove('hidden');
            document.getElementById('tg-main')?.classList.add('flex');
        }

        var conv = tgConvs.find(function(c) { return c.id === convId; });
        if (conv) tgUpdateActiveHeader(conv);

        await tgLoadMessages(false);
        tgLoadConversations();
    };

    window.tgMobileBack = function() {
        document.getElementById('tg-main')?.classList.add('hidden');
        document.getElementById('tg-main')?.classList.remove('flex');
        document.getElementById('tg-sidebar')?.classList.remove('hidden');
    };

    // ---- Messages ----
    async function tgLoadMessages(incremental) {
        if (!tgActiveConvId) return;
        try {
            var url = '<?= base_url('chat/messages') ?>/' + tgActiveConvId + (incremental && tgLastMsgId > 0 ? ('?after_id=' + tgLastMsgId) : '');
            var resp = await fetch(url, { cache: 'no-store' });
            var data = await resp.json();
            if (data.status !== 'success') return;

            var incoming = data.messages || [];
            if (!incremental) {
                tgMessages = incoming;
                tgLastMsgId = tgMessages.length ? tgMessages[tgMessages.length - 1].id : 0;
                tgRenderMessages(true);
            } else {
                var changed = false;
                if (incoming.length > 0) {
                    var existingIds = new Set(tgMessages.map(function(m) { return m.id; }));
                    incoming.forEach(function(m) {
                        if (!existingIds.has(m.id)) {
                            tgMessages.push(m);
                            changed = true;
                        }
                    });
                    if (tgMessages.length) tgLastMsgId = tgMessages[tgMessages.length - 1].id;
                }
                // Update read receipts on existing outgoing messages
                var maxRead = Number(data.other_max_read || 0);
                tgMessages.forEach(function(m) {
                    if (m.is_mine && !m.is_read && maxRead >= m.id) {
                        m.is_read = true;
                        changed = true;
                    }
                });
                if (changed) tgRenderMessages(incoming.length > 0);
            }
        } catch (e) {}
    }

    window.tgToggleMsgSearch = function(forceOpen) {
        var bar = document.getElementById('tg-msg-search-bar');
        var inp = document.getElementById('tg-msg-search-input');
        if (!bar) return;
        var open = forceOpen !== undefined ? forceOpen : bar.classList.contains('hidden');
        bar.classList.toggle('hidden', !open);
        if (open && inp) inp.focus();
        if (!open && inp) { inp.value = ''; tgRenderMessages(false); }
    };

    window.tgRenderMessages = function(scrollBottom) {
        var box = document.getElementById('tg-messages');
        if (!box) return;
        var prevScrollBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 90;
        var q = (document.getElementById('tg-msg-search-input')?.value || '').trim().toLowerCase();
        var conv = tgConvs.find(function(c) { return c.id === tgActiveConvId; });
        var isGroup = conv && conv.type === 'GROUP';

        var list = q ? tgMessages.filter(function(m) {
            return (m.body + ' ' + m.attachment_name + ' ' + m.sender_name).toLowerCase().indexOf(q) !== -1;
        }) : tgMessages;

        if (list.length === 0) {
            box.innerHTML = '<div class="h-full flex items-center justify-center">'
                + '<span class="px-4 py-1.5 rounded-full bg-black/25 text-white text-xs font-semibold">'
                + (q ? (tgIsId ? 'Pesan tidak ditemukan' : 'No matching messages') : (tgIsId ? 'Belum ada pesan. Mulailah menyapa 👋' : 'No messages yet. Say hello 👋'))
                + '</span></div>';
            return;
        }

        var html = '';
        var lastDate = '';
        list.forEach(function(m, idx) {
            if (m.date_key !== lastDate) {
                lastDate = m.date_key;
                html += '<div class="flex justify-center my-2.5 sticky top-1 z-10">'
                    + '<span class="px-3 py-0.5 rounded-full bg-black/25 backdrop-blur-sm text-white text-[10.5px] font-bold shadow-sm">'
                    + escH(formatDateLabel(m.date_key))
                    + '</span></div>';
            }

            var prev = idx > 0 ? list[idx - 1] : null;
            var showSender = isGroup && !m.is_mine && (!prev || prev.sender_id !== m.sender_id || prev.date_key !== m.date_key);
            var bigEmoji = m.message_type === 'TEXT' && !m.reply_to && isEmojiOnly(m.body);

            var replyHtml = '';
            if (m.reply_to) {
                replyHtml = '<button type="button" onclick="tgJumpToMsg(' + m.reply_to.id + ')" class="w-full text-left mb-1.5 pl-2 border-l-2 border-[#3390ec] bg-black/[0.04] rounded-r-lg py-1 pr-2">'
                    + '<div class="font-bold text-[#3390ec] text-[10.5px] truncate">' + escH(m.reply_to.sender_name) + '</div>'
                    + '<div class="text-[11px] text-slate-600 truncate">' + escH(m.reply_to.snippet) + '</div>'
                    + '</button>';
            }

            var mediaHtml = '';
            if (m.message_type === 'IMAGE' && m.attachment_url) {
                var safeCap = escH(m.body || m.attachment_name);
                mediaHtml = '<div class="mb-1 overflow-hidden rounded-xl cursor-pointer bg-slate-100" onclick="tgOpenLightbox(\'' + m.attachment_url + '\', \'' + safeCap.replace(/'/g, "\\'") + '\')">'
                    + '<img src="' + m.attachment_url + '" alt="' + escH(m.attachment_name) + '" class="max-w-[260px] max-h-[260px] object-cover rounded-xl hover:opacity-95 transition-opacity">'
                    + '</div>';
            } else if (m.message_type === 'FILE' && m.attachment_url) {
                mediaHtml = '<a href="' + m.attachment_url + '?dl=1" class="mb-1 flex items-center gap-2.5 p-2 rounded-xl bg-black/[0.04] hover:bg-black/[0.08] transition-colors min-w-[200px]">'
                    + '<span class="w-9 h-9 rounded-full bg-[#3390ec] text-white flex items-center justify-center shrink-0"><i class="fa-solid fa-file-arrow-down"></i></span>'
                    + '<div class="min-w-0 flex-1">'
                    + '<div class="font-bold text-slate-800 text-[11.5px] truncate">' + escH(m.attachment_name) + '</div>'
                    + '<div class="text-[10px] text-slate-500">' + fmtSize(m.attachment_size) + ' • ' + (tgIsId ? 'Unduh' : 'Download') + '</div>'
                    + '</div></a>';
            }

            var reactHtml = '';
            if (Array.isArray(m.reactions) && m.reactions.length > 0) {
                reactHtml = '<div class="flex flex-wrap gap-1 mt-1">';
                m.reactions.forEach(function(r) {
                    reactHtml += '<button type="button" onclick="tgReact(' + m.id + ', \'' + r.emoji + '\')" class="px-1.5 py-0.5 rounded-full text-[11px] inline-flex items-center gap-1 border ' + (r.me ? 'bg-[#3390ec]/15 border-[#3390ec]/40 text-[#2a7fd4] font-bold' : 'bg-black/[0.04] border-transparent text-slate-700 hover:bg-black/[0.08]') + '">'
                        + '<span>' + r.emoji + '</span><span class="text-[10px]">' + r.count + '</span></button>';
                });
                reactHtml += '</div>';
            }

            var checkIcon = m.is_mine
                ? (m.is_read ? '<i class="fa-solid fa-check-double text-[#4fae4e] ml-1"></i>' : '<i class="fa-solid fa-check text-slate-400 ml-1"></i>')
                : '';

            var metaLine = '<span class="inline-flex items-center text-[10px] ' + (bigEmoji ? 'bg-black/25 text-white px-1.5 py-0.5 rounded-full' : 'text-slate-400') + ' ml-2 float-right mt-1">'
                + (m.is_edited ? '<span class="mr-1 italic">' + (tgIsId ? 'diedit' : 'edited') + '</span>' : '')
                + escH(m.time) + checkIcon + '</span>';

            var actionToolbar = '<div class="tg-msg-actions opacity-0 pointer-events-none transition-opacity flex items-center gap-0.5 bg-white/95 backdrop-blur-sm border border-slate-200 rounded-full px-1.5 py-0.5 shadow-sm self-center shrink-0">'
                + ['👍','❤️','😂','😮','🙏'].map(function(em) {
                    return '<button type="button" onclick="tgReact(' + m.id + ', \'' + em + '\')" class="w-5 h-5 rounded-full hover:bg-slate-100 text-[11px] flex items-center justify-center">' + em + '</button>';
                }).join('')
                + '<span class="w-px h-3.5 bg-slate-200 mx-0.5"></span>'
                + '<button type="button" onclick="tgStartReply(' + m.id + ')" title="Reply" class="w-5 h-5 rounded-full hover:bg-slate-100 text-slate-500 text-[10px] flex items-center justify-center"><i class="fa-solid fa-reply"></i></button>'
                + (m.is_mine && m.message_type === 'TEXT' ? '<button type="button" onclick="tgStartEdit(' + m.id + ')" title="Edit" class="w-5 h-5 rounded-full hover:bg-slate-100 text-slate-500 text-[10px] flex items-center justify-center"><i class="fa-solid fa-pen"></i></button>' : '')
                + (m.is_mine ? '<button type="button" onclick="tgDeleteMessage(' + m.id + ')" title="Delete" class="w-5 h-5 rounded-full hover:bg-rose-50 text-slate-400 hover:text-rose-600 text-[10px] flex items-center justify-center"><i class="fa-solid fa-trash"></i></button>' : '')
                + '</div>';

            var bubbleClass = bigEmoji ? 'px-1 py-0.5' : ((m.is_mine ? 'tg-bubble-out' : 'tg-bubble-in') + ' px-3 py-2');

            html += '<div id="tg-msg-' + m.id + '" class="tg-msg-row flex items-end gap-1.5 ' + (m.is_mine ? 'justify-end' : 'justify-start') + '">'
                + (m.is_mine ? actionToolbar : '')
                + '<div class="max-w-[78%] sm:max-w-[68%] ' + bubbleClass + '">'
                + (showSender ? '<div class="font-bold text-[11px] mb-0.5" style="color:' + escH(m.sender_color) + '">' + escH(m.sender_name) + '</div>' : '')
                + replyHtml
                + mediaHtml
                + (m.body ? '<div class="' + (bigEmoji ? 'text-4xl leading-tight' : 'text-[12.5px] text-slate-800 whitespace-pre-wrap break-words leading-relaxed') + '">' + escH(m.body) + metaLine + '</div>' : metaLine)
                + reactHtml
                + '<div class="clear-both"></div>'
                + '</div>'
                + (!m.is_mine ? actionToolbar : '')
                + '</div>';
        });

        box.innerHTML = html;
        if (scrollBottom || prevScrollBottom) {
            box.scrollTop = box.scrollHeight;
        }
    };

    window.tgJumpToMsg = function(msgId) {
        var el = document.getElementById('tg-msg-' + msgId);
        if (!el) return;
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        el.classList.add('tg-highlight-flash');
        setTimeout(function() { el.classList.remove('tg-highlight-flash'); }, 1500);
    };

    window.tgStartReply = function(msgId) {
        var m = tgMessages.find(function(x) { return x.id === msgId; });
        if (!m) return;
        tgEditMsg = null;
        tgSelectedFile = null;
        var snip = m.body || (m.message_type === 'IMAGE' ? '📷 Foto' : ('📄 ' + m.attachment_name));
        tgReplyTo = { id: m.id, sender_name: m.sender_name, snippet: snip };
        document.getElementById('tg-ctx-thumb')?.classList.add('hidden');
        document.getElementById('tg-ctx-title').textContent = (tgIsId ? 'Balas ke ' : 'Reply to ') + m.sender_name;
        document.getElementById('tg-ctx-sub').textContent = snip;
        document.getElementById('tg-context-bar')?.classList.remove('hidden');
        document.getElementById('tg-input')?.focus();
    };

    window.tgStartEdit = function(msgId) {
        var m = tgMessages.find(function(x) { return x.id === msgId; });
        if (!m || !m.is_mine) return;
        tgReplyTo = null;
        tgSelectedFile = null;
        tgEditMsg = { id: m.id, body: m.body };
        document.getElementById('tg-ctx-thumb')?.classList.add('hidden');
        document.getElementById('tg-ctx-title').textContent = tgIsId ? 'Edit Pesan' : 'Edit Message';
        document.getElementById('tg-ctx-sub').textContent = m.body;
        document.getElementById('tg-context-bar')?.classList.remove('hidden');
        var inp = document.getElementById('tg-input');
        if (inp) { inp.value = m.body; inp.focus(); tgAutoResize(inp); }
    };

    window.tgClearContext = function() {
        tgReplyTo = null;
        tgEditMsg = null;
        tgSelectedFile = null;
        document.getElementById('tg-context-bar')?.classList.add('hidden');
        document.getElementById('tg-ctx-thumb')?.classList.add('hidden');
    };

    window.tgAutoResize = function(el) {
        el.style.height = 'auto';
        el.style.height = Math.min(el.scrollHeight, 112) + 'px';
    };

    window.tgOnInputKeydown = function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            document.getElementById('tg-composer')?.dispatchEvent(new Event('submit', { cancelable: true }));
        }
    };

    window.tgSendMessage = async function(e) {
        e.preventDefault();
        if (tgSending || !tgActiveConvId) return;
        var inp = document.getElementById('tg-input');
        var text = (inp?.value || '').trim();

        if (tgEditMsg) {
            if (!text) return;
            tgSending = true;
            try {
                var fd = new FormData();
                fd.append('body', text);
                var resp = await fetch('<?= base_url('chat/message') ?>/' + tgEditMsg.id + '/edit', { method: 'POST', body: fd });
                var data = await resp.json();
                if (data.status === 'success') {
                    inp.value = '';
                    tgAutoResize(inp);
                    tgClearContext();
                    await tgLoadMessages(false);
                    tgLoadConversations();
                }
            } finally { tgSending = false; }
            return;
        }

        if (!text && !tgSelectedFile) return;
        tgSending = true;
        var btn = document.getElementById('tg-send-btn');
        if (btn) btn.disabled = true;

        try {
            var fd = new FormData();
            fd.append('conversation_id', String(tgActiveConvId));
            fd.append('body', text);
            if (tgReplyTo) fd.append('reply_to_id', String(tgReplyTo.id));
            if (tgSelectedFile) fd.append('attachment', tgSelectedFile);

            var resp = await fetch('<?= base_url('chat/send') ?>', { method: 'POST', body: fd });
            var data = await resp.json();
            if (data.status === 'success') {
                inp.value = '';
                tgAutoResize(inp);
                tgClearContext();
                await tgLoadMessages(true);
                tgLoadConversations();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Gagal mengirim pesan.' });
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
        } finally {
            tgSending = false;
            if (btn) btn.disabled = false;
        }
    };

    window.tgDeleteMessage = async function(msgId) {
        var resp = await fetch('<?= base_url('chat/message') ?>/' + msgId + '/delete', { method: 'POST' });
        var data = await resp.json();
        if (data.status === 'success') {
            tgMessages = tgMessages.filter(function(m) { return m.id !== msgId; });
            tgRenderMessages(false);
            tgLoadConversations();
        }
    };

    window.tgReact = async function(msgId, emoji) {
        var fd = new FormData();
        fd.append('emoji', emoji);
        var resp = await fetch('<?= base_url('chat/message') ?>/' + msgId + '/react', { method: 'POST', body: fd });
        var data = await resp.json();
        if (data.status === 'success') {
            await tgLoadMessages(false);
        }
    };

    window.tgOpenLightbox = function(url, caption) {
        document.getElementById('tg-lb-img').src = url;
        document.getElementById('tg-lb-caption').textContent = caption || '';
        document.getElementById('tg-lb-download').href = url + '?dl=1';
        pmsOpenModal('modal-tg-lightbox');
    };

    // ---- Users / New Direct / New Group ----
    async function tgEnsureUsers() {
        var resp = await fetch('<?= base_url('chat/users') ?>', { cache: 'no-store' });
        var data = await resp.json();
        if (data.status === 'success') tgUsers = data.users || [];
    }

    window.tgOpenNewDirectModal = async function() {
        await tgEnsureUsers();
        document.getElementById('tg-direct-search').value = '';
        tgRenderDirectUsers();
        pmsOpenModal('modal-tg-direct');
    };

    window.tgRenderDirectUsers = function() {
        var q = (document.getElementById('tg-direct-search')?.value || '').trim().toLowerCase();
        var list = tgUsers.filter(function(u) {
            return !q || (u.full_name + ' ' + u.username + ' ' + u.role_names).toLowerCase().indexOf(q) !== -1;
        });
        var box = document.getElementById('tg-direct-list');
        if (!box) return;
        box.innerHTML = list.map(function(u) {
            return '<button type="button" onclick="tgStartDirect(' + u.id + ')" class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-slate-50 flex items-center gap-3">'
                + '<div class="w-9 h-9 rounded-full text-white font-black text-xs flex items-center justify-center relative shrink-0" style="background:' + escH(u.avatar_color) + '">'
                + escH(initials(u.full_name))
                + (u.is_online ? '<span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-[#4dcd5e] ring-2 ring-white"></span>' : '')
                + '</div>'
                + '<div class="min-w-0 flex-1">'
                + '<div class="font-bold text-slate-800 truncate">' + escH(u.full_name) + '</div>'
                + '<div class="text-[10.5px] text-slate-400 truncate">' + escH(u.role_names) + ' • ' + escH(u.last_seen) + '</div>'
                + '</div></button>';
        }).join('') || '<div class="p-6 text-center text-slate-400">User tidak ditemukan.</div>';
    };

    window.tgStartDirect = async function(userId) {
        var fd = new FormData();
        fd.append('user_id', String(userId));
        var resp = await fetch('<?= base_url('chat/direct') ?>', { method: 'POST', body: fd });
        var data = await resp.json();
        if (data.status === 'success') {
            pmsCloseModal('modal-tg-direct');
            await tgLoadConversations();
            await tgSelectConversation(data.conversation_id);
        }
    };

    var tgSelectedGroupMemberIds = new Set();

    function tgSyncGroupSelectAllUI() {
        var allCbs = Array.from(document.querySelectorAll('.tg-grp-member-cb'));
        var saCb = document.getElementById('tg-group-select-all');
        var cntEl = document.getElementById('tg-group-selected-count');
        if (saCb) {
            saCb.checked = allCbs.length > 0 && allCbs.every(function(c) { return c.checked; });
            saCb.indeterminate = !saCb.checked && allCbs.some(function(c) { return c.checked; });
        }
        if (cntEl) {
            cntEl.textContent = tgSelectedGroupMemberIds.size + ' ' + (tgIsId ? 'dipilih' : 'selected');
        }
    }

    window.tgToggleGroupMember = function(cb) {
        var id = String(cb.value);
        if (cb.checked) tgSelectedGroupMemberIds.add(id);
        else tgSelectedGroupMemberIds.delete(id);
        tgSyncGroupSelectAllUI();
    };

    window.tgToggleAllGroupMembers = function(checked) {
        document.querySelectorAll('.tg-grp-member-cb').forEach(function(cb) {
            cb.checked = !!checked;
            var id = String(cb.value);
            if (checked) tgSelectedGroupMemberIds.add(id);
            else tgSelectedGroupMemberIds.delete(id);
        });
        tgSyncGroupSelectAllUI();
    };

    window.tgOpenNewGroupModal = async function() {
        await tgEnsureUsers();
        tgSelectedGroupMemberIds.clear();
        document.getElementById('tg-group-title').value = '';
        document.getElementById('tg-group-user-search').value = '';
        tgRenderGroupUserPicker();
        pmsOpenModal('modal-tg-group');
    };

    window.tgRenderGroupUserPicker = function() {
        var q = (document.getElementById('tg-group-user-search')?.value || '').trim().toLowerCase();
        var box = document.getElementById('tg-group-users');
        if (!box) return;
        var list = tgUsers.filter(function(u) {
            return !q || (u.full_name + ' ' + u.role_names).toLowerCase().indexOf(q) !== -1;
        });
        box.innerHTML = list.map(function(u) {
            var isChecked = tgSelectedGroupMemberIds.has(String(u.id));
            return '<label class="!mb-0 !normal-case !tracking-normal flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-slate-50 cursor-pointer">'
                + '<input type="checkbox" onchange="tgToggleGroupMember(this)" class="tg-grp-member-cb w-4 h-4 rounded accent-[#3390ec]" value="' + u.id + '" ' + (isChecked ? 'checked' : '') + '>'
                + '<div class="w-8 h-8 rounded-full text-white font-black text-[10px] flex items-center justify-center shrink-0" style="background:' + escH(u.avatar_color) + '">' + escH(initials(u.full_name)) + '</div>'
                + '<div class="min-w-0 flex-1"><div class="font-bold text-slate-800 truncate">' + escH(u.full_name) + '</div>'
                + '<div class="text-[10px] text-slate-400 truncate">' + escH(u.role_names) + '</div></div>'
                + '</label>';
        }).join('');
        tgSyncGroupSelectAllUI();
    };

    window.tgSubmitNewGroup = async function(e) {
        e.preventDefault();
        var title = (document.getElementById('tg-group-title')?.value || '').trim();
        var ids = Array.from(tgSelectedGroupMemberIds);
        if (!title || ids.length === 0) {
            Swal.fire({ icon: 'warning', title: 'Lengkapi Data', text: tgIsId ? 'Isi nama grup dan pilih minimal 1 anggota.' : 'Enter group name and select at least 1 member.' });
            return;
        }
        var fd = new FormData();
        fd.append('title', title);
        ids.forEach(function(id) { fd.append('member_ids[]', id); });
        var resp = await fetch('<?= base_url('chat/group') ?>', { method: 'POST', body: fd });
        var data = await resp.json();
        if (data.status === 'success') {
            pmsCloseModal('modal-tg-group');
            await tgLoadConversations();
            await tgSelectConversation(data.conversation_id);
        }
    };

    window.tgOpenGroupInfoModal = async function() {
        var conv = tgConvs.find(function(c) { return c.id === tgActiveConvId; });
        if (!conv || conv.type !== 'GROUP') return;
        await tgEnsureUsers();
        document.getElementById('tg-gi-title').textContent = conv.title;
        var memberIds = new Set((conv.members || []).map(function(m) { return m.user_id; }));
        var addSel = document.getElementById('tg-gi-add-user');
        addSel.innerHTML = tgUsers.filter(function(u) { return !memberIds.has(u.id); }).map(function(u) {
            return '<option value="' + u.id + '">' + escH(u.full_name) + ' (' + escH(u.role_names) + ')</option>';
        }).join('') || '<option value="">-- Semua user sudah bergabung --</option>';

        var memBox = document.getElementById('tg-gi-members');
        var canKick = (conv.my_role === 'OWNER' || conv.my_role === 'ADMIN');
        memBox.innerHTML = (conv.members || []).map(function(m) {
            return '<div class="py-2 flex items-center justify-between gap-2">'
                + '<div class="flex items-center gap-2.5 min-w-0">'
                + '<div class="w-8 h-8 rounded-full text-white font-black text-[10px] flex items-center justify-center shrink-0" style="background:' + escH(m.avatar_color) + '">' + escH(initials(m.full_name)) + '</div>'
                + '<div class="min-w-0"><div class="font-bold text-slate-800 truncate">' + escH(m.full_name) + '</div>'
                + '<div class="text-[10px] ' + (m.is_online ? 'text-[#3390ec]' : 'text-slate-400') + '">' + (m.is_online ? 'online' : escH(m.role)) + '</div></div>'
                + '</div>'
                + (canKick && m.user_id !== tgMyId ? '<button type="button" onclick="tgRemoveGroupMember(' + m.user_id + ')" class="text-rose-500 hover:text-rose-700 text-[11px] font-bold px-2 py-1">Keluarkan</button>' : '')
                + '</div>';
        }).join('');
        pmsOpenModal('modal-tg-group-info');
    };

    window.tgAddGroupMember = async function() {
        var uid = document.getElementById('tg-gi-add-user')?.value;
        if (!uid || !tgActiveConvId) return;
        var fd = new FormData();
        fd.append('action', 'add');
        fd.append('user_id', uid);
        await fetch('<?= base_url('chat/group') ?>/' + tgActiveConvId + '/members', { method: 'POST', body: fd });
        await tgLoadConversations();
        tgOpenGroupInfoModal();
    };

    window.tgRemoveGroupMember = async function(uid) {
        var fd = new FormData();
        fd.append('action', 'remove');
        fd.append('user_id', String(uid));
        await fetch('<?= base_url('chat/group') ?>/' + tgActiveConvId + '/members', { method: 'POST', body: fd });
        await tgLoadConversations();
        tgOpenGroupInfoModal();
    };

    window.tgLeaveGroup = async function() {
        var fd = new FormData();
        fd.append('action', 'leave');
        await fetch('<?= base_url('chat/group') ?>/' + tgActiveConvId + '/members', { method: 'POST', body: fd });
        pmsCloseModal('modal-tg-group-info');
        tgActiveConvId = 0;
        document.getElementById('tg-chat-pane')?.classList.add('hidden');
        document.getElementById('tg-empty-state')?.classList.remove('hidden');
        await tgLoadConversations();
    };

    // ---- Drag & Drop + Paste Image (Ctrl+V) ----
    var dropZone = document.getElementById('tg-drop-zone');
    var dropOverlay = document.getElementById('tg-drop-overlay');
    if (dropZone && dropOverlay) {
        dropZone.addEventListener('dragover', function(e) { e.preventDefault(); dropOverlay.classList.remove('hidden'); });
        dropZone.addEventListener('dragleave', function(e) { if (e.target === dropZone) dropOverlay.classList.add('hidden'); });
        dropZone.addEventListener('drop', function(e) {
            e.preventDefault();
            dropOverlay.classList.add('hidden');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                tgSetPendingFile(e.dataTransfer.files[0]);
            }
        });
    }

    var msgInp = document.getElementById('tg-input');
    if (msgInp) {
        msgInp.addEventListener('paste', function(e) {
            if (!e.clipboardData || !e.clipboardData.items) return;
            for (var i = 0; i < e.clipboardData.items.length; i++) {
                var item = e.clipboardData.items[i];
                if (item.type && item.type.indexOf('image/') === 0) {
                    var blob = item.getAsFile();
                    if (blob) {
                        var named = new File([blob], 'screenshot-' + Date.now() + '.png', { type: blob.type });
                        tgSetPendingFile(named);
                        e.preventDefault();
                        break;
                    }
                }
            }
        });
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('#tg-emoji-popover') && !e.target.closest('button[onclick*="tgToggleEmojiPicker"]')) {
            document.getElementById('tg-emoji-popover')?.classList.add('hidden');
        }
        if (!e.target.closest('#tg-attach-menu') && !e.target.closest('button[onclick*="tgToggleAttachMenu"]')) {
            document.getElementById('tg-attach-menu')?.classList.add('hidden');
        }
    });

    function tgFitViewport() {
        var app = document.getElementById('tg-app');
        var mainEl = document.getElementById('pms-main');
        if (!app || !mainEl) return;
        var mainRect = mainEl.getBoundingClientRect();
        var appRect = app.getBoundingClientRect();
        var padBottom = parseFloat(window.getComputedStyle(mainEl).paddingBottom || '16') || 16;
        var avail = Math.max(320, Math.floor(mainRect.bottom - appRect.top - padBottom));
        app.style.height = avail + 'px';
        mainEl.scrollTop = 0;
    }

    // ---- Boot & Polling (auto-cleanup on SPA page leave) ----
    async function boot() {
        tgFitViewport();
        window.addEventListener('resize', tgFitViewport);
        await tgLoadConversations();
        if (tgInitialOpenId > 0) {
            tgSelectConversation(tgInitialOpenId);
        } else if (tgConvs.length > 0 && window.innerWidth >= 768) {
            // Optional: keep empty state or open latest; let's open latest unread or first if desired, keep clean Telegram start
        }
        if (window._tgPollInterval) clearInterval(window._tgPollInterval);
        window._tgPollInterval = setInterval(function() {
            if (document.hidden || !document.getElementById('tg-app')) return;
            tgLoadConversations();
            if (tgActiveConvId > 0) tgLoadMessages(true);
        }, 2500);
    }
    boot();
})();
</script>
<?= $this->endSection() ?>
