<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= $title ?><?= $this->endSection() ?>

<?= $this->section('header') ?>Housekeeping | Room Status<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
    /* Specific styling to match the tight grid from the screenshot */
    .table-hk th, .table-hk td {
        padding: 4px 8px;
        font-size: 11px;
        border: 1px solid #e2e8f0;
    }
    .table-hk th {
        background-color: #f8fafc;
        color: #64748b;
        font-weight: 800;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .status-vd { background-color: #3b82f6; color: white; } /* Blue */
    .status-vc { background-color: #38bdf8; color: white; } /* Sky Blue */
    .status-vr { background-color: #f97316; color: white; } /* Orange */
    .status-od { background-color: #1e3a8a; color: white; } /* Dark Blue */
    .status-oc { background-color: #38bdf8; color: white; } /* Sky Blue */
    .status-or { background-color: #ea580c; color: white; } /* Dark Orange */
    .status-ooo { background-color: #ef4444; color: white; } /* Red */
    .status-ooi { background-color: #64748b; color: white; } /* Slate */
</style>

<div class="flex flex-col h-[calc(100vh-140px)] gap-2">
    <!-- Top Filter Bar -->
    <div class="flex flex-wrap items-center gap-2 bg-slate-50 p-2 border border-slate-200 rounded-lg text-xs font-bold text-slate-600 shadow-sm">
        <div class="px-2">Search...</div>
        <div class="flex gap-1 border-l border-slate-300 pl-2">
            <span class="status-vr px-2 py-0.5 rounded shadow-sm">Vacant</span>
            <span class="status-or px-2 py-0.5 rounded shadow-sm">Occupied</span>
            <span class="status-vc px-2 py-0.5 rounded shadow-sm text-slate-800 bg-orange-100">Ready</span>
            <span class="status-vc px-2 py-0.5 rounded shadow-sm text-slate-800 bg-sky-100">Clean</span>
            <span class="status-vd px-2 py-0.5 rounded shadow-sm text-white">Dirty</span>
            <span class="status-ooo px-2 py-0.5 rounded shadow-sm">Out of Order</span>
            <span class="status-ooi px-2 py-0.5 rounded shadow-sm">Out of Inventory</span>
        </div>
        <div class="flex items-center gap-2 border-l border-slate-300 pl-2 ml-auto">
            <label>Room Type</label>
            <select class="border border-slate-300 rounded px-2 py-0.5 outline-none"><option>All</option></select>
            <label>Section</label>
            <select class="border border-slate-300 rounded px-2 py-0.5 outline-none"><option>All</option></select>
            <button onclick="window.location.reload()" class="bg-amber-100 border border-amber-300 text-amber-800 px-3 py-0.5 rounded hover:bg-amber-200 shadow-sm"><i class="cil-reload"></i> Show Current Status</button>
        </div>
    </div>

    <!-- Main Data Table -->
    <div class="flex-1 bg-white border border-slate-200 shadow-sm overflow-auto rounded-lg">
        <table class="table-hk w-full text-left border-collapse min-w-max">
            <thead class="sticky top-0 z-10 shadow-sm">
                <tr>
                    <th colspan="5" class="text-center bg-blue-50">Room</th>
                    <th colspan="7" class="text-center bg-indigo-50">Guest Details</th>
                    <th colspan="3" class="text-center bg-slate-50">Info</th>
                </tr>
                <tr>
                    <th>Room</th>
                    <th class="w-16 text-center">Status</th>
                    <th class="w-8 text-center">H/K</th>
                    <th>Type</th>
                    <th>Section</th>
                    
                    <th class="w-10 text-center">E/A</th>
                    <th class="w-10 text-center">E/D</th>
                    <th class="w-12 text-center">X-Bed</th>
                    <th class="min-w-[200px]">Guest Name</th>
                    <th class="w-12 text-center">Pax</th>
                    <th class="w-12 text-center">Child</th>
                    <th>Remark</th>
                    
                    <th>Room Info</th>
                    <th>Legend</th>
                    <th class="w-12 text-center">Nights</th>
                </tr>
            </thead>
            <tbody class="text-slate-700 font-medium">
                <?php foreach($rooms as $r): ?>
                <tr class="hover:bg-slate-50">
                    <td class="font-black text-slate-900 text-sm"><?= esc($r['room_number']) ?></td>
                    <td class="p-0 text-center">
                        <button onclick="openStatusModal(<?= $r['id'] ?>, '<?= esc($r['status_code']) ?>', '<?= esc($r['room_number']) ?>')" 
                                class="w-full h-full py-1 font-black tracking-widest status-<?= strtolower($r['status_code']) ?> hover:opacity-80 transition-opacity">
                            <?= esc($r['status_code']) ?>
                        </button>
                    </td>
                    <td class="text-center font-bold text-slate-500"><?= esc($r['hk']) ?></td>
                    <td class="text-slate-600"><?= esc($r['type_name']) ?></td>
                    <td class="text-slate-500"><?= esc($r['floor']) ?></td>
                    
                    <td class="text-center text-rose-600 font-bold bg-rose-50"><?= esc($r['ea']) ?></td>
                    <td class="text-center text-slate-500"><?= esc($r['ed']) ?></td>
                    <td class="text-center"><?= esc($r['xbed']) ?></td>
                    <td class="text-slate-800 italic"><?= esc($r['guest_name']) ?></td>
                    <td class="text-center"><?= esc($r['pax']) ?></td>
                    <td class="text-center"><?= esc($r['child']) ?></td>
                    <td class="text-xs text-rose-600"><?= esc($r['remark']) ?></td>
                    
                    <td class="text-xs text-slate-500"><?= esc($r['room_info']) ?></td>
                    <td><?= esc($r['legend']) ?></td>
                    <td class="text-center"><?= esc($r['nights']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Summary Footer -->
    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-[10px] font-bold text-slate-700 shadow-sm flex flex-col gap-2">
        <div class="flex gap-4 items-center border-b border-slate-200 pb-2">
            <div class="w-16 text-center border border-slate-300 rounded bg-white py-0.5"><?= count($rooms) ?></div>
            <div class="w-16 ml-auto text-center border border-slate-300 rounded bg-white py-0.5">24</div>
            <div class="w-16 text-center border border-slate-300 rounded bg-white py-0.5">1</div>
            <div class="w-16 ml-auto text-center border border-slate-300 rounded bg-white py-0.5">76</div>
        </div>
        
        <div class="grid grid-cols-6 gap-x-8 gap-y-1">
            <div class="flex justify-between"><span>Dirty</span> <span class="font-black"><?= $stats['total_dirty'] ?></span></div>
            <div class="flex justify-between"><span>Vacant Dirty</span> <span class="font-black"><?= $stats['vd'] ?></span></div>
            <div class="flex justify-between"><span>Expected Arrival</span> <span class="font-black"><?= $stats['expected_arrival'] ?></span></div>
            <div class="flex justify-between"><span>In House Pax</span> <span class="font-black"><?= $stats['in_house_pax'] ?></span></div>
            <div class="flex justify-between"><span>Group In House</span> <span class="font-black"><?= $stats['group_in_house'] ?></span></div>
            <div class="flex justify-between"><span>Compliment</span> <span class="font-black">-</span></div>

            <div class="flex justify-between"><span>Clean</span> <span class="font-black"><?= $stats['total_clean'] ?></span></div>
            <div class="flex justify-between"><span>Vacant Clean</span> <span class="font-black"><?= $stats['vc'] ?></span></div>
            <div class="flex justify-between"><span>Expected Departure</span> <span class="font-black"><?= $stats['expected_departure'] ?></span></div>
            <div class="flex justify-between"><span>Check In Pax</span> <span class="font-black"><?= $stats['check_in_pax'] ?></span></div>
            <div class="flex justify-between"><span></span> <span></span></div>
            <div class="flex justify-between"><span>House Use</span> <span class="font-black"><?= $stats['house_use'] ?></span></div>

            <div class="flex justify-between"><span>Clean Ready</span> <span class="font-black"><?= $stats['total_clean_ready'] ?></span></div>
            <div class="flex justify-between"><span>Vacant Ready</span> <span class="font-black"><?= $stats['vr'] ?></span></div>
            <div class="flex justify-between"><span>Extra Bed</span> <span class="font-black"><?= $stats['extra_bed'] ?></span></div>
            <div class="flex justify-between"><span>Check Out Pax</span> <span class="font-black"><?= $stats['check_out_pax'] ?></span></div>
            <div class="flex justify-between"><span>Group Check In</span> <span class="font-black">-</span></div>
            <div class="flex justify-between"><span>Repeater</span> <span class="font-black">-</span></div>

            <div class="flex justify-between mt-2"><span>Occupied</span> <span class="font-black"><?= $stats['total_occupied'] ?></span></div>
            <div class="flex justify-between mt-2"><span>Occupied Dirty</span> <span class="font-black"><?= $stats['od'] ?></span></div>
            <div class="flex justify-between mt-2"><span>Out of Order</span> <span class="font-black"><?= $stats['ooo'] ?></span></div>
            <div class="flex justify-between mt-2"><span></span> <span></span></div>
            <div class="flex justify-between mt-2"><span>Group Check Out</span> <span class="font-black">-</span></div>
            <div class="flex justify-between mt-2"><span>Skipper</span> <span class="font-black">-</span></div>

            <div class="flex justify-between"><span>Vacant</span> <span class="font-black"><?= $stats['total_vacant'] ?></span></div>
            <div class="flex justify-between"><span>Occupied Clean</span> <span class="font-black"><?= $stats['oc'] ?></span></div>
            <div class="flex justify-between"><span>Out of Inventory</span> <span class="font-black"><?= $stats['ooi'] ?></span></div>
            <div class="flex justify-between"><span></span> <span></span></div>
            <div class="flex justify-between"><span></span> <span></span></div>
            <div class="flex justify-between"><span>Sleeper</span> <span class="font-black">-</span></div>

            <div class="flex justify-between"><span></span> <span></span></div>
            <div class="flex justify-between"><span>Occupied Ready</span> <span class="font-black"><?= $stats['or'] ?></span></div>
        </div>
    </div>
</div>

<!-- Modal Change Status -->
<div id="modal-status" class="fixed inset-0 z-[60] hidden">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeStatusModal()"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-sm bg-white rounded-2xl shadow-2xl flex flex-col overflow-hidden">
        
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="font-black text-sm text-slate-800"><i class="cil-color-palette mr-2"></i> Update Room <span id="modal-room-number" class="text-pms-primary"></span></h3>
            <button onclick="closeStatusModal()" class="text-slate-400 hover:text-slate-700 p-2"><i class="cil-x"></i></button>
        </div>

        <div class="p-6">
            <form id="form-status" onsubmit="submitStatusForm(event)" class="space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="room_id" id="modal-room-id">
                
                <div>
                    <label class="label-xs mb-2 block">Select New Status</label>
                    <div class="grid grid-cols-2 gap-2">
                        <?php foreach($statuses as $st): ?>
                            <label class="flex items-center gap-2 p-2 rounded-lg border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors">
                                <input type="radio" name="status_id" value="<?= $st['id'] ?>" class="accent-pms-primary">
                                <span class="inline-block px-2 py-0.5 text-[10px] font-black rounded status-<?= strtolower($st['code']) ?>"><?= esc($st['code']) ?></span>
                                <span class="text-xs font-bold text-slate-600 truncate"><?= esc($st['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="flex gap-3 justify-end pt-4 border-t border-slate-100 mt-6">
                    <button type="button" onclick="closeStatusModal()" class="px-5 py-2 rounded-xl text-xs font-bold bg-slate-200 text-slate-700 hover:bg-slate-300">Cancel</button>
                    <button type="submit" id="btn-save-status" class="pms-gradient px-6 py-2 rounded-xl shadow-lg font-bold text-xs text-white">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function openStatusModal(roomId, currentCode, roomNumber) {
        document.getElementById('modal-room-id').value = roomId;
        document.getElementById('modal-room-number').innerText = roomNumber;
        
        // Check the radio button corresponding to current status
        const radios = document.querySelectorAll('input[name="status_id"]');
        radios.forEach(r => {
            if (r.nextElementSibling.innerText.trim() === currentCode) {
                r.checked = true;
            }
        });

        document.getElementById('modal-status').classList.remove('hidden');
    }

    function closeStatusModal() {
        document.getElementById('modal-status').classList.add('hidden');
    }

    async function submitStatusForm(e) {
        e.preventDefault();
        const form = e.target;
        const btn = document.getElementById('btn-save-status');
        
        btn.disabled = true;
        btn.innerHTML = '<i class="cil-sync animate-spin mr-2"></i> Updating...';
        
        try {
            const response = await fetch('<?= base_url("housekeeping/status/update-ajax") ?>', {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const result = await response.json();
            
            if (result.status === 'success') {
                // Quick hack to reload page to reflect all UI changes and summary recalculation
                // In a heavy SPA, we'd update the DOM elements individually
                window.location.reload();
            } else {
                alert(result.message);
            }
        } catch (error) {
            console.error('Error updating status:', error);
            alert('An unexpected error occurred.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Update';
        }
    }
</script>
<?= $this->endSection() ?>
