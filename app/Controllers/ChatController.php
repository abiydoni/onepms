<?php

namespace App\Controllers;

class ChatController extends BaseController
{
    private const ALLOWED_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const ALLOWED_FILE_EXT  = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'zip', 'rar'];
    private const MAX_UPLOAD_BYTES  = 15728640; // 15 MB

    private function currentUserId(): int
    {
        return (int) (session('pms_user_id') ?? 0);
    }

    private function touchPresence(int $userId): void
    {
        if ($userId <= 0) {
            return;
        }
        $db = \Config\Database::connect();
        if ($db->fieldExists('last_seen_at', 'pms_users')) {
            $db->table('pms_users')->where('id', $userId)->update(['last_seen_at' => date('Y-m-d H:i:s')]);
        }
    }

    private function isOnline(?string $lastSeenAt): bool
    {
        if (! $lastSeenAt) {
            return false;
        }
        return (time() - strtotime($lastSeenAt)) <= 120;
    }

    private function formatLastSeen(?string $lastSeenAt, bool $isId): string
    {
        if (! $lastSeenAt) {
            return $isId ? 'offline' : 'offline';
        }
        $diff = time() - strtotime($lastSeenAt);
        if ($diff <= 120) {
            return 'online';
        }
        if ($diff < 3600) {
            $m = max(1, (int) floor($diff / 60));
            return $isId ? "terakhir dilihat {$m} mnt lalu" : "last seen {$m}m ago";
        }
        if ($diff < 86400) {
            $h = (int) floor($diff / 3600);
            return $isId ? "terakhir dilihat {$h} jam lalu" : "last seen {$h}h ago";
        }
        return ($isId ? 'terakhir dilihat ' : 'last seen ') . date('d/m H:i', strtotime($lastSeenAt));
    }

    private function userAvatarColor(int $userId): string
    {
        $palette = ['#3390ec', '#e17076', '#7bc862', '#e5a64e', '#a695e7', '#6ec9cb', '#ee7aae', '#65aadd'];
        return $palette[$userId % count($palette)];
    }

    private function ensureParticipant(int $conversationId, int $userId): ?array
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return null;
        }
        return \Config\Database::connect()->table('pms_chat_participants')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->where('deleted_at', null)
            ->get()->getRowArray() ?: null;
    }

    /** GET /chat */
    public function index()
    {
        $uid = $this->currentUserId();
        $this->touchPresence($uid);

        return view('chat/index', array_merge($this->viewData, [
            'title'         => pms_t('Pesan & Chat Tim', 'Team Chat'),
            'currentUserId' => $uid,
            'openConvId'    => (int) ($this->request->getGet('c') ?? 0),
        ]));
    }

    /** GET /chat/users */
    public function users()
    {
        $uid = $this->currentUserId();
        $this->touchPresence($uid);

        $db   = \Config\Database::connect();
        $isId = pms_is_id();

        $rows = $db->table('pms_users u')
            ->select('u.id, u.username, u.full_name, u.email, u.last_seen_at, u.last_login,
                GROUP_CONCAT(DISTINCT r.name ORDER BY r.id SEPARATOR ", ") AS role_names')
            ->join('pms_user_roles ur', 'ur.user_id = u.id', 'left')
            ->join('pms_roles r', 'r.id = ur.role_id AND r.deleted_at IS NULL', 'left')
            ->where('u.deleted_at', null)
            ->where('u.is_active', 1)
            ->where('u.id !=', $uid)
            ->groupBy('u.id, u.username, u.full_name, u.email, u.last_seen_at, u.last_login')
            ->orderBy('u.full_name', 'ASC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $seen = $r['last_seen_at'] ?: $r['last_login'];
            $out[] = [
                'id'           => (int) $r['id'],
                'username'     => (string) $r['username'],
                'full_name'    => (string) ($r['full_name'] ?: $r['username']),
                'role_names'   => (string) ($r['role_names'] ?: 'Staff'),
                'avatar_color' => $this->userAvatarColor((int) $r['id']),
                'is_online'    => $this->isOnline($r['last_seen_at']),
                'last_seen'    => $this->formatLastSeen($seen, $isId),
            ];
        }

        return $this->response->setJSON(['status' => 'success', 'users' => $out]);
    }

    /** GET /chat/conversations */
    public function conversations()
    {
        $uid = $this->currentUserId();
        $this->touchPresence($uid);

        $db   = \Config\Database::connect();
        $isId = pms_is_id();

        $convs = $db->table('pms_chat_conversations c')
            ->select('c.*, cp.last_read_message_id AS my_last_read, cp.role AS my_role, cp.is_muted')
            ->join('pms_chat_participants cp', 'cp.conversation_id = c.id AND cp.user_id = ' . $uid . ' AND cp.deleted_at IS NULL')
            ->where('c.deleted_at', null)
            ->orderBy('COALESCE(c.last_message_at, c.created_at)', 'DESC', false)
            ->get()->getResultArray();

        if (empty($convs)) {
            return $this->response->setJSON(['status' => 'success', 'conversations' => [], 'total_unread' => 0]);
        }

        $convIds = array_map(static fn ($c) => (int) $c['id'], $convs);

        // Fetch all participants for these conversations
        $partRows = $db->table('pms_chat_participants cp')
            ->select('cp.conversation_id, cp.user_id, cp.role, cp.last_read_message_id, u.full_name, u.username, u.last_seen_at, u.last_login')
            ->join('pms_users u', 'u.id = cp.user_id', 'left')
            ->whereIn('cp.conversation_id', $convIds)
            ->where('cp.deleted_at', null)
            ->get()->getResultArray();

        $partsByConv = [];
        foreach ($partRows as $p) {
            $partsByConv[(int) $p['conversation_id']][] = $p;
        }

        // Fetch last message details
        $lastMsgIds = array_values(array_filter(array_map(static fn ($c) => (int) ($c['last_message_id'] ?? 0), $convs)));
        $lastMsgs   = [];
        if (! empty($lastMsgIds)) {
            $mRows = $db->table('pms_chat_messages m')
                ->select('m.*, u.full_name AS sender_name')
                ->join('pms_users u', 'u.id = m.sender_id', 'left')
                ->whereIn('m.id', $lastMsgIds)
                ->get()->getResultArray();
            foreach ($mRows as $mr) {
                $lastMsgs[(int) $mr['id']] = $mr;
            }
        }

        // Compute unread counts in 1 query
        $unreadRows = $db->query("
            SELECT m.conversation_id, COUNT(*) AS cnt
            FROM pms_chat_messages m
            JOIN pms_chat_participants cp
              ON cp.conversation_id = m.conversation_id
             AND cp.user_id = ?
             AND cp.deleted_at IS NULL
            WHERE m.conversation_id IN (" . implode(',', $convIds) . ")
              AND m.deleted_at IS NULL
              AND m.sender_id != ?
              AND m.id > COALESCE(cp.last_read_message_id, 0)
            GROUP BY m.conversation_id
        ", [$uid, $uid])->getResultArray();

        $unreadMap = [];
        foreach ($unreadRows as $ur) {
            $unreadMap[(int) $ur['conversation_id']] = (int) $ur['cnt'];
        }

        $out         = [];
        $totalUnread = 0;

        foreach ($convs as $c) {
            $cid      = (int) $c['id'];
            $parts    = $partsByConv[$cid] ?? [];
            $isGroup  = strtoupper((string) $c['type']) === 'GROUP';
            $unread   = $unreadMap[$cid] ?? 0;
            $totalUnread += $unread;

            $title       = (string) ($c['title'] ?? '');
            $subtitle    = '';
            $avatarColor = (string) ($c['avatar_color'] ?: '#3390ec');
            $isOnline    = false;
            $peerId      = 0;
            $otherReadId = 0;
            $onlineCount = 0;
            $members     = [];

            foreach ($parts as $pt) {
                $pUid = (int) $pt['user_id'];
                $pOn  = $this->isOnline($pt['last_seen_at']);
                if ($pOn) {
                    $onlineCount++;
                }
                $members[] = [
                    'user_id'      => $pUid,
                    'full_name'    => (string) ($pt['full_name'] ?: $pt['username']),
                    'username'     => (string) ($pt['username'] ?? ''),
                    'role'         => (string) ($pt['role'] ?? 'MEMBER'),
                    'is_online'    => $pOn,
                    'avatar_color' => $this->userAvatarColor($pUid),
                ];

                if ($pUid !== $uid) {
                    $otherReadId = max($otherReadId, (int) ($pt['last_read_message_id'] ?? 0));
                    if (! $isGroup && $peerId === 0) {
                        $peerId      = $pUid;
                        $title       = (string) ($pt['full_name'] ?: $pt['username'] ?: 'User #' . $pUid);
                        $avatarColor = $this->userAvatarColor($pUid);
                        $isOnline    = $pOn;
                        $subtitle    = $this->formatLastSeen($pt['last_seen_at'] ?: $pt['last_login'], $isId);
                    }
                }
            }

            if ($isGroup) {
                $mCnt     = count($parts);
                $subtitle = $isId
                    ? "{$mCnt} anggota" . ($onlineCount > 0 ? ", {$onlineCount} online" : '')
                    : "{$mCnt} members" . ($onlineCount > 0 ? ", {$onlineCount} online" : '');
            }

            $lm        = $lastMsgs[(int) ($c['last_message_id'] ?? 0)] ?? null;
            $preview   = '';
            $lmTime    = '';
            $lmSender  = 0;
            $lmId      = 0;
            if ($lm && empty($lm['deleted_at'])) {
                $lmId     = (int) $lm['id'];
                $lmSender = (int) $lm['sender_id'];
                $mType    = strtoupper((string) ($lm['message_type'] ?? 'TEXT'));
                $rawBody  = trim((string) ($lm['body'] ?? ''));
                if ($mType === 'IMAGE') {
                    $preview = '📷 ' . ($rawBody !== '' ? $rawBody : ($isId ? 'Foto' : 'Photo'));
                } elseif ($mType === 'FILE') {
                    $preview = '📄 ' . ($lm['attachment_name'] ?: ($isId ? 'Dokumen' : 'Document'));
                } else {
                    $preview = $rawBody;
                }
                if ($isGroup && $lmSender !== $uid && ! empty($lm['sender_name'])) {
                    $first = explode(' ', trim((string) $lm['sender_name']))[0];
                    $preview = $first . ': ' . $preview;
                }
                $ts     = strtotime((string) $lm['created_at']);
                $lmTime = date('Y-m-d', $ts) === date('Y-m-d') ? date('H:i', $ts) : date('d/m', $ts);
            } elseif ($lm && ! empty($lm['deleted_at'])) {
                $preview = $isId ? 'Pesan dihapus' : 'Message deleted';
                $ts      = strtotime((string) $lm['created_at']);
                $lmTime  = date('Y-m-d', $ts) === date('Y-m-d') ? date('H:i', $ts) : date('d/m', $ts);
            }

            $out[] = [
                'id'               => $cid,
                'type'             => $isGroup ? 'GROUP' : 'DIRECT',
                'title'            => $title ?: ($isId ? 'Percakapan' : 'Conversation'),
                'subtitle'         => $subtitle,
                'avatar_color'     => $avatarColor,
                'is_online'        => $isOnline,
                'peer_id'          => $peerId,
                'my_role'          => (string) ($c['my_role'] ?? 'MEMBER'),
                'member_count'     => count($parts),
                'members'          => $members,
                'unread_count'     => $unread,
                'last_message_id'  => $lmId,
                'last_sender_id'   => $lmSender,
                'last_read_by_all' => $lmId > 0 && $lmSender === $uid && $otherReadId >= $lmId,
                'last_preview'     => $preview,
                'last_time'        => $lmTime,
            ];
        }

        return $this->response->setJSON([
            'status'        => 'success',
            'conversations' => $out,
            'total_unread'  => $totalUnread,
        ]);
    }

    /** POST /chat/direct */
    public function startDirect()
    {
        $uid    = $this->currentUserId();
        $peerId = (int) $this->request->getPost('user_id');
        if ($peerId <= 0 || $peerId === $uid) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'User tidak valid.']);
        }

        $db   = \Config\Database::connect();
        $peer = $db->table('pms_users')->where('id', $peerId)->where('deleted_at', null)->where('is_active', 1)->get()->getRowArray();
        if (! $peer) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'User tidak ditemukan.']);
        }

        $a   = min($uid, $peerId);
        $b   = max($uid, $peerId);
        $key = $a . '_' . $b;
        $now = date('Y-m-d H:i:s');

        $existing = $db->table('pms_chat_conversations')->where('direct_key', $key)->where('deleted_at', null)->get()->getRowArray();
        if ($existing) {
            $convId = (int) $existing['id'];
            // Ensure both are active participants
            foreach ([$uid, $peerId] as $pid) {
                if (! $this->ensureParticipant($convId, $pid)) {
                    $db->table('pms_chat_participants')->insert([
                        'conversation_id' => $convId,
                        'user_id'         => $pid,
                        'role'            => 'MEMBER',
                        'joined_at'       => $now,
                    ]);
                }
            }
            return $this->response->setJSON(['status' => 'success', 'conversation_id' => $convId]);
        }

        $db->transStart();
        $db->table('pms_chat_conversations')->insert([
            'type'         => 'DIRECT',
            'direct_key'   => $key,
            'avatar_color' => $this->userAvatarColor($peerId),
            'created_by'   => $uid,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $convId = (int) $db->insertID();

        $db->table('pms_chat_participants')->insertBatch([
            ['conversation_id' => $convId, 'user_id' => $uid, 'role' => 'MEMBER', 'joined_at' => $now],
            ['conversation_id' => $convId, 'user_id' => $peerId, 'role' => 'MEMBER', 'joined_at' => $now],
        ]);
        $db->transComplete();

        return $this->response->setJSON(['status' => 'success', 'conversation_id' => $convId]);
    }

    /** POST /chat/group */
    public function createGroup()
    {
        $uid       = $this->currentUserId();
        $title     = trim((string) $this->request->getPost('title'));
        $memberIds = array_unique(array_filter(array_map('intval', (array) $this->request->getPost('member_ids'))));

        if ($title === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => pms_is_id() ? 'Nama grup wajib diisi.' : 'Group title is required.']);
        }
        if (empty($memberIds)) {
            return $this->response->setJSON(['status' => 'error', 'message' => pms_is_id() ? 'Pilih minimal 1 anggota grup.' : 'Select at least 1 group member.']);
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $palette = ['#3390ec', '#7bc862', '#a695e7', '#e5a64e', '#6ec9cb', '#e17076'];
        $color   = $palette[random_int(0, count($palette) - 1)];

        $db->transStart();
        $db->table('pms_chat_conversations')->insert([
            'type'         => 'GROUP',
            'title'        => $title,
            'avatar_color' => $color,
            'created_by'   => $uid,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $convId = (int) $db->insertID();

        $batch = [[
            'conversation_id' => $convId,
            'user_id'         => $uid,
            'role'            => 'OWNER',
            'joined_at'       => $now,
        ]];
        foreach ($memberIds as $mid) {
            if ($mid > 0 && $mid !== $uid) {
                $batch[] = [
                    'conversation_id' => $convId,
                    'user_id'         => $mid,
                    'role'            => 'MEMBER',
                    'joined_at'       => $now,
                ];
            }
        }
        $db->table('pms_chat_participants')->insertBatch($batch);
        $db->transComplete();

        return $this->response->setJSON(['status' => 'success', 'conversation_id' => $convId]);
    }

    /** POST /chat/group/{id}/members */
    public function updateGroupMembers(int $conversationId)
    {
        $uid  = $this->currentUserId();
        $part = $this->ensureParticipant($conversationId, $uid);
        $db   = \Config\Database::connect();
        $conv = $db->table('pms_chat_conversations')->where('id', $conversationId)->where('deleted_at', null)->get()->getRowArray();
        if (! $part || ! $conv || strtoupper((string) $conv['type']) !== 'GROUP') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $action   = (string) $this->request->getPost('action'); // 'add' | 'remove' | 'leave'
        $targetId = (int) $this->request->getPost('user_id');
        $now      = date('Y-m-d H:i:s');

        if ($action === 'leave') {
            $db->table('pms_chat_participants')
                ->where('conversation_id', $conversationId)
                ->where('user_id', $uid)
                ->update(['deleted_at' => $now]);
            return $this->response->setJSON(['status' => 'success']);
        }

        if ($action === 'add' && $targetId > 0) {
            if (! $this->ensureParticipant($conversationId, $targetId)) {
                $db->table('pms_chat_participants')->insert([
                    'conversation_id' => $conversationId,
                    'user_id'         => $targetId,
                    'role'            => 'MEMBER',
                    'joined_at'       => $now,
                ]);
            }
            return $this->response->setJSON(['status' => 'success']);
        }

        if ($action === 'remove' && $targetId > 0 && in_array($part['role'], ['OWNER', 'ADMIN'], true) && $targetId !== $uid) {
            $db->table('pms_chat_participants')
                ->where('conversation_id', $conversationId)
                ->where('user_id', $targetId)
                ->update(['deleted_at' => $now]);
            return $this->response->setJSON(['status' => 'success']);
        }

        return $this->response->setJSON(['status' => 'error', 'message' => 'Aksi tidak diizinkan.']);
    }

    /** GET /chat/messages/{conversationId} */
    public function messages(int $conversationId)
    {
        $uid = $this->currentUserId();
        $this->touchPresence($uid);

        if (! $this->ensureParticipant($conversationId, $uid)) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Forbidden']);
        }

        $afterId = (int) ($this->request->getGet('after_id') ?? 0);
        $db      = \Config\Database::connect();

        $qb = $db->table('pms_chat_messages m')
            ->select('m.*, u.full_name AS sender_name, u.username AS sender_username,
                rm.body AS reply_body, rm.message_type AS reply_type, rm.attachment_name AS reply_attachment_name,
                ru.full_name AS reply_sender_name')
            ->join('pms_users u', 'u.id = m.sender_id', 'left')
            ->join('pms_chat_messages rm', 'rm.id = m.reply_to_id', 'left')
            ->join('pms_users ru', 'ru.id = rm.sender_id', 'left')
            ->where('m.conversation_id', $conversationId)
            ->where('m.deleted_at', null);

        if ($afterId > 0) {
            $qb->where('m.id >', $afterId)->orderBy('m.id', 'ASC')->limit(100);
            $rows = $qb->get()->getResultArray();
        } else {
            $rows = $qb->orderBy('m.id', 'DESC')->limit(150)->get()->getResultArray();
            $rows = array_reverse($rows);
        }

        // Load reactions for displayed messages
        $msgIds    = array_map(static fn ($r) => (int) $r['id'], $rows);
        $reactMap  = [];
        if (! empty($msgIds)) {
            $rRows = $db->table('pms_chat_reactions')
                ->whereIn('message_id', $msgIds)
                ->get()->getResultArray();
            $grouped = [];
            foreach ($rRows as $rr) {
                $mid   = (int) $rr['message_id'];
                $emoji = (string) $rr['emoji'];
                if (! isset($grouped[$mid][$emoji])) {
                    $grouped[$mid][$emoji] = ['emoji' => $emoji, 'count' => 0, 'me' => false];
                }
                $grouped[$mid][$emoji]['count']++;
                if ((int) $rr['user_id'] === $uid) {
                    $grouped[$mid][$emoji]['me'] = true;
                }
            }
            foreach ($grouped as $mid => $map) {
                $reactMap[$mid] = array_values($map);
            }
        }

        // Other participants' max read message id for double-check read receipts
        $otherReadRow = $db->table('pms_chat_participants')
            ->selectMax('last_read_message_id', 'max_read')
            ->where('conversation_id', $conversationId)
            ->where('user_id !=', $uid)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        $otherMaxRead = (int) ($otherReadRow['max_read'] ?? 0);

        $out = [];
        foreach ($rows as $r) {
            $mid   = (int) $r['id'];
            $sid   = (int) $r['sender_id'];
            $mType = strtoupper((string) ($r['message_type'] ?? 'TEXT'));

            $reply = null;
            if (! empty($r['reply_to_id'])) {
                $rType = strtoupper((string) ($r['reply_type'] ?? 'TEXT'));
                $rTxt  = trim((string) ($r['reply_body'] ?? ''));
                if ($rType === 'IMAGE' && $rTxt === '') {
                    $rTxt = '📷 Foto';
                } elseif ($rType === 'FILE' && $rTxt === '') {
                    $rTxt = '📄 ' . ($r['reply_attachment_name'] ?? 'Dokumen');
                }
                $reply = [
                    'id'          => (int) $r['reply_to_id'],
                    'sender_name' => (string) ($r['reply_sender_name'] ?: 'User'),
                    'snippet'     => $rTxt,
                ];
            }

            $out[] = [
                'id'              => $mid,
                'conversation_id' => (int) $r['conversation_id'],
                'sender_id'       => $sid,
                'sender_name'     => (string) ($r['sender_name'] ?: $r['sender_username'] ?: 'User'),
                'sender_color'    => $this->userAvatarColor($sid),
                'is_mine'         => $sid === $uid,
                'is_read'         => $sid === $uid && $otherMaxRead >= $mid,
                'message_type'    => $mType,
                'body'            => (string) ($r['body'] ?? ''),
                'attachment_url'  => ! empty($r['attachment_path']) ? base_url('chat/file/' . $mid) : null,
                'attachment_name' => (string) ($r['attachment_name'] ?? ''),
                'attachment_mime' => (string) ($r['attachment_mime'] ?? ''),
                'attachment_size' => (int) ($r['attachment_size'] ?? 0),
                'reply_to'        => $reply,
                'reactions'       => $reactMap[$mid] ?? [],
                'is_edited'       => ! empty($r['is_edited']),
                'time'            => date('H:i', strtotime((string) $r['created_at'])),
                'date_key'        => date('Y-m-d', strtotime((string) $r['created_at'])),
                'created_at'      => (string) $r['created_at'],
            ];
        }

        // Auto-mark latest message as read
        $lastId = ! empty($out) ? (int) end($out)['id'] : 0;
        if ($lastId > 0) {
            $db->table('pms_chat_participants')
                ->where('conversation_id', $conversationId)
                ->where('user_id', $uid)
                ->where('last_read_message_id <', $lastId)
                ->update(['last_read_message_id' => $lastId]);
        }

        return $this->response->setJSON([
            'status'         => 'success',
            'messages'       => $out,
            'other_max_read' => $otherMaxRead,
        ]);
    }

    /** POST /chat/send */
    public function send()
    {
        $uid            = $this->currentUserId();
        $conversationId = (int) $this->request->getPost('conversation_id');
        $body           = trim((string) $this->request->getPost('body'));
        $replyToId      = (int) ($this->request->getPost('reply_to_id') ?: 0) ?: null;

        if (! $this->ensureParticipant($conversationId, $uid)) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak.']);
        }

        $file       = $this->request->getFile('attachment');
        $hasFile    = $file && $file->isValid() && ! $file->hasMoved();
        $msgType    = 'TEXT';
        $relPath    = null;
        $origName   = null;
        $mimeType   = null;
        $fileSize   = 0;

        if ($hasFile) {
            $ext = strtolower((string) $file->getExtension());
            $isImg  = in_array($ext, self::ALLOWED_IMAGE_EXT, true);
            $isDoc  = in_array($ext, self::ALLOWED_FILE_EXT, true);

            if (! $isImg && ! $isDoc) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => pms_is_id()
                        ? "Format file .{$ext} tidak didukung. Gunakan gambar (JPG/PNG/GIF/WEBP) atau dokumen (PDF/Office/TXT/CSV/ZIP)."
                        : "File type .{$ext} is not supported.",
                ]);
            }

            if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
                return $this->response->setJSON([
                    'status'  => 'error',
                    'message' => pms_is_id() ? 'Ukuran file maksimal 15 MB.' : 'Maximum file size is 15 MB.',
                ]);
            }

            $subDir = 'chat/' . date('Ym');
            $absDir = WRITEPATH . 'uploads/' . $subDir;
            if (! is_dir($absDir)) {
                mkdir($absDir, 0775, true);
            }

            $origName = $file->getClientName();
            $mimeType = $file->getClientMimeType();
            $fileSize = (int) $file->getSize();
            $newName  = $file->getRandomName();
            $file->move($absDir, $newName);

            $relPath = $subDir . '/' . $newName;
            $msgType = $isImg ? 'IMAGE' : 'FILE';
        }

        if (! $hasFile && $body === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => pms_is_id() ? 'Pesan tidak boleh kosong.' : 'Message cannot be empty.']);
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $db->table('pms_chat_messages')->insert([
            'conversation_id' => $conversationId,
            'sender_id'       => $uid,
            'reply_to_id'     => $replyToId,
            'message_type'    => $msgType,
            'body'            => $body !== '' ? $body : null,
            'attachment_path' => $relPath,
            'attachment_name' => $origName,
            'attachment_mime' => $mimeType,
            'attachment_size' => $fileSize,
            'created_at'      => $now,
        ]);
        $msgId = (int) $db->insertID();

        $db->table('pms_chat_conversations')->where('id', $conversationId)->update([
            'last_message_id' => $msgId,
            'last_message_at' => $now,
            'updated_at'      => $now,
        ]);

        $db->table('pms_chat_participants')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $uid)
            ->update(['last_read_message_id' => $msgId]);

        $this->touchPresence($uid);

        return $this->response->setJSON(['status' => 'success', 'message_id' => $msgId]);
    }

    /** POST /chat/message/{id}/edit */
    public function editMessage(int $messageId)
    {
        $uid  = $this->currentUserId();
        $body = trim((string) $this->request->getPost('body'));
        if ($body === '') {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Pesan tidak boleh kosong.']);
        }

        $db  = \Config\Database::connect();
        $msg = $db->table('pms_chat_messages')->where('id', $messageId)->where('deleted_at', null)->get()->getRowArray();
        if (! $msg || (int) $msg['sender_id'] !== $uid) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Tidak diizinkan.']);
        }

        $db->table('pms_chat_messages')->where('id', $messageId)->update([
            'body'      => $body,
            'is_edited' => 1,
            'edited_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['status' => 'success']);
    }

    /** POST /chat/message/{id}/delete */
    public function deleteMessage(int $messageId)
    {
        $uid = $this->currentUserId();
        $db  = \Config\Database::connect();
        $msg = $db->table('pms_chat_messages')->where('id', $messageId)->where('deleted_at', null)->get()->getRowArray();
        if (! $msg) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Pesan tidak ditemukan.']);
        }

        $isOwner = (int) $msg['sender_id'] === $uid;
        $isSuper = ! empty($this->viewData['is_superadmin']);
        if (! $isOwner && ! $isSuper) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Tidak diizinkan.']);
        }

        $db->table('pms_chat_messages')->where('id', $messageId)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        return $this->response->setJSON(['status' => 'success']);
    }

    /** POST /chat/message/{id}/react */
    public function toggleReaction(int $messageId)
    {
        $uid   = $this->currentUserId();
        $emoji = trim((string) $this->request->getPost('emoji'));
        if ($emoji === '' || mb_strlen($emoji) > 16) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid emoji.']);
        }

        $db  = \Config\Database::connect();
        $msg = $db->table('pms_chat_messages')->where('id', $messageId)->where('deleted_at', null)->get()->getRowArray();
        if (! $msg || ! $this->ensureParticipant((int) $msg['conversation_id'], $uid)) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Forbidden.']);
        }

        $existing = $db->table('pms_chat_reactions')
            ->where('message_id', $messageId)
            ->where('user_id', $uid)
            ->where('emoji', $emoji)
            ->get()->getRowArray();

        if ($existing) {
            $db->table('pms_chat_reactions')->where('id', (int) $existing['id'])->delete();
        } else {
            $db->table('pms_chat_reactions')->insert([
                'message_id' => $messageId,
                'user_id'    => $uid,
                'emoji'      => $emoji,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->response->setJSON(['status' => 'success']);
    }

    /** POST /chat/read/{conversationId} */
    public function markRead(int $conversationId)
    {
        $uid    = $this->currentUserId();
        $lastId = (int) $this->request->getPost('last_id');
        if (! $this->ensureParticipant($conversationId, $uid) || $lastId <= 0) {
            return $this->response->setJSON(['status' => 'ok']);
        }

        \Config\Database::connect()->table('pms_chat_participants')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $uid)
            ->where('last_read_message_id <', $lastId)
            ->update(['last_read_message_id' => $lastId]);

        return $this->response->setJSON(['status' => 'ok']);
    }

    /** GET /chat/file/{messageId} */
    public function downloadAttachment(int $messageId)
    {
        $uid = $this->currentUserId();
        $db  = \Config\Database::connect();
        $msg = $db->table('pms_chat_messages')->where('id', $messageId)->where('deleted_at', null)->get()->getRowArray();
        if (! $msg || empty($msg['attachment_path']) || ! $this->ensureParticipant((int) $msg['conversation_id'], $uid)) {
            return $this->response->setStatusCode(404)->setBody('File not found');
        }

        $absPath = WRITEPATH . 'uploads/' . ltrim((string) $msg['attachment_path'], '/\\');
        if (! is_file($absPath)) {
            return $this->response->setStatusCode(404)->setBody('File missing');
        }

        $mime     = (string) ($msg['attachment_mime'] ?: 'application/octet-stream');
        $filename = (string) ($msg['attachment_name'] ?: basename($absPath));
        $forceDl  = (string) $this->request->getGet('dl') === '1';
        $isInline = ! $forceDl && (str_starts_with($mime, 'image/') || $mime === 'application/pdf');

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', ($isInline ? 'inline' : 'attachment') . '; filename="' . addslashes($filename) . '"')
            ->setHeader('Cache-Control', 'private, max-age=86400')
            ->setBody((string) file_get_contents($absPath));
    }

    /** GET /chat/unread-total */
    public function unreadTotal()
    {
        $uid = $this->currentUserId();
        if ($uid <= 0) {
            return $this->response->setJSON(['total_unread' => 0]);
        }
        $this->touchPresence($uid);

        $db = \Config\Database::connect();
        if (! $db->tableExists('pms_chat_messages')) {
            return $this->response->setJSON(['total_unread' => 0]);
        }

        $row = $db->query("
            SELECT COUNT(*) AS cnt
            FROM pms_chat_messages m
            JOIN pms_chat_participants cp
              ON cp.conversation_id = m.conversation_id
             AND cp.user_id = ?
             AND cp.deleted_at IS NULL
            WHERE m.deleted_at IS NULL
              AND m.sender_id != ?
              AND m.id > COALESCE(cp.last_read_message_id, 0)
        ", [$uid, $uid])->getRowArray();

        return $this->response->setJSON(['total_unread' => (int) ($row['cnt'] ?? 0)]);
    }
}
