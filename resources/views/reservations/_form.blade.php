@php
    $reservation = $reservation ?? null;
    $approvedSchedules = $approvedSchedules ?? [];
    $selectedRoomId = (string) old('room_id', $reservation?->room_id ?? '');
    $selectedDate = (string) old('tanggal', $reservation?->tanggal?->toDateString() ?? '');
    $selectedJamMulai = (string) old('jam_mulai', $reservation ? substr($reservation->jam_mulai, 0, 5) : '');
    $selectedJamSelesai = (string) old('jam_selesai', $reservation ? substr($reservation->jam_selesai, 0, 5) : '');
    $selectedPeserta = (string) old('jumlah_peserta', $reservation?->jumlah_peserta ?? '');
    $roomCapacities = $rooms->pluck('kapasitas', 'id');
    $conflictRecommendations = session('conflict_recommendations');
@endphp

<div
    class="space-y-5"
    x-data="{
        roomId: @js($selectedRoomId),
        tanggal: @js($selectedDate),
        jamMulai: @js($selectedJamMulai),
        jamSelesai: @js($selectedJamSelesai),
        jumlahPeserta: @js($selectedPeserta),
        ignoreId: @js($reservation?->id),
        schedules: @js($approvedSchedules),
        capacities: @js($roomCapacities),
        checkUrl: @js(route('reservations.recommendations')),
        serverRecommendations: @js($conflictRecommendations),
        liveCheck: null,
        isChecking: false,
        lastCheckedKey: '',
        debounceTimer: null,
        init() {
            ['roomId', 'tanggal', 'jamMulai', 'jamSelesai', 'jumlahPeserta'].forEach((prop) => {
                this.$watch(prop, () => {
                    this.scheduleCheck();
                });
            });
        },
        get slots() {
            if (!this.roomId || !this.tanggal) return [];
            return this.schedules[this.roomId + '|' + this.tanggal] || [];
        },
        get selectedCapacity() {
            return this.roomId ? (this.capacities[this.roomId] ?? null) : null;
        },
        get activeRecommendations() {
            if (this.liveCheck && this.liveCheck.has_conflict) {
                return this.liveCheck;
            }
            if (this.serverRecommendations) {
                return {
                    has_conflict: true,
                    conflict_range: this.serverRecommendations.conflict_range || null,
                    alternative_slots: this.serverRecommendations.alternative_slots || [],
                    alternative_rooms: this.serverRecommendations.alternative_rooms || [],
                };
            }
            return null;
        },
        scheduleCheck() {
            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(() => this.checkAvailability(), 250);
        },
        async checkAvailability() {
            if (!this.roomId || !this.tanggal || !this.jamMulai || !this.jamSelesai || this.jamSelesai <= this.jamMulai) {
                this.liveCheck = null;
                this.lastCheckedKey = '';
                return;
            }
            const params = new URLSearchParams({
                room_id: this.roomId,
                tanggal: this.tanggal,
                jam_mulai: this.jamMulai,
                jam_selesai: this.jamSelesai,
                jumlah_peserta: this.jumlahPeserta || '1',
            });
            if (this.ignoreId) {
                params.set('ignore_id', String(this.ignoreId));
            }
            const queryKey = params.toString();
            if (queryKey === this.lastCheckedKey) {
                return;
            }
            this.lastCheckedKey = queryKey;
            this.isChecking = true;
            try {
                const res = await fetch(this.checkUrl + '?' + queryKey, {
                    headers: { 'Accept': 'application/json' },
                });
                if (res.ok) {
                    this.liveCheck = await res.json();
                    this.serverRecommendations = null;
                    if (this.liveCheck && !this.liveCheck.has_conflict) {
                        window.dispatchEvent(new CustomEvent('reservation-conflict-resolved'));
                    }
                } else {
                    this.lastCheckedKey = '';
                }
            } catch (e) {
                this.lastCheckedKey = '';
            } finally {
                this.isChecking = false;
            }
        },
        applySlot(slot) {
            clearTimeout(this.debounceTimer);
            this.jamMulai = slot.jam_mulai;
            this.jamSelesai = slot.jam_selesai;
            this.serverRecommendations = null;
            this.checkAvailability();
        },
        applyRoom(newRoomId) {
            clearTimeout(this.debounceTimer);
            this.roomId = String(newRoomId);
            this.serverRecommendations = null;
            this.checkAvailability();
        }
    }"
>
    <div>
        <label for="room_id" class="block text-sm font-medium text-gray-700">Ruang</label>
        <select id="room_id" name="room_id" x-model="roomId" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">-- pilih ruang --</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected($selectedRoomId === (string) $room->id)>
                    {{ $room->nama }} (kapasitas {{ $room->kapasitas }} orang)
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('room_id')" class="mt-1" />
    </div>

    <div>
        <label for="tanggal" class="block text-sm font-medium text-gray-700">Tanggal</label>
        <input id="tanggal" name="tanggal" type="date" x-model="tanggal" min="{{ now()->toDateString() }}" value="{{ $selectedDate }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <x-input-error :messages="$errors->get('tanggal')" class="mt-1" />
    </div>

    <div x-show="roomId && tanggal" x-cloak class="rounded-md border border-blue-200 bg-blue-50 p-3 text-xs text-blue-800">
        <p class="font-medium">Jadwal sudah disetujui pada ruang &amp; tanggal terpilih:</p>
        <template x-if="slots.length > 0">
            <div class="mt-1.5 flex flex-wrap gap-1.5">
                <template x-for="slot in slots" :key="slot">
                    <span class="inline-flex items-center rounded bg-white px-2 py-0.5 font-medium text-blue-900 border border-blue-200" x-text="slot"></span>
                </template>
            </div>
        </template>
        <template x-if="slots.length === 0">
            <p class="mt-1 text-blue-700">Belum ada jadwal yang terisi pada tanggal ini.</p>
        </template>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="jam_mulai" class="block text-sm font-medium text-gray-700">Jam Mulai</label>
            <input id="jam_mulai" name="jam_mulai" type="time" min="07:00" max="20:00" x-model="jamMulai" value="{{ $selectedJamMulai }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <p class="mt-1 text-xs text-gray-500">Jam operasional: 07:00 - 20:00 WIB.</p>
            <x-input-error :messages="$errors->get('jam_mulai')" class="mt-1" />
        </div>
        <div>
            <label for="jam_selesai" class="block text-sm font-medium text-gray-700">Jam Selesai</label>
            <input id="jam_selesai" name="jam_selesai" type="time" min="07:00" max="20:00" x-model="jamSelesai" value="{{ $selectedJamSelesai }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <p class="mt-1 text-xs text-gray-500">Durasi maksimal 4 jam.</p>
            <x-input-error :messages="$errors->get('jam_selesai')" class="mt-1" />
        </div>
    </div>

    <div x-show="liveCheck && !liveCheck.has_conflict && !serverRecommendations" x-cloak class="rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
        Slot jadwal tersedia dan tidak bentrok.
    </div>

    <div x-show="activeRecommendations" x-cloak class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <p class="font-semibold text-sm text-amber-950">
                Rekomendasi Otomatis Pengganti Jadwal Bentrok
                <span x-show="activeRecommendations?.conflict_range" x-text="'(' + activeRecommendations?.conflict_range + ')'"></span>
            </p>
            <span x-show="isChecking" class="text-[11px] text-amber-700">Memeriksa...</span>
        </div>

        <div>
            <p class="font-medium text-amber-900">Saran Slot Kosong Terdekat (Ruang Sama):</p>
            <template x-if="(activeRecommendations?.alternative_slots || []).length > 0">
                <div class="mt-1.5 flex flex-wrap gap-2">
                    <template x-for="slot in activeRecommendations.alternative_slots" :key="slot.label">
                        <button
                            type="button"
                            @click="applySlot(slot)"
                            class="inline-flex items-center gap-1.5 rounded-md border border-amber-300 bg-white px-2.5 py-1.5 font-medium text-amber-900 shadow-sm hover:bg-amber-100 transition"
                        >
                            <span x-text="slot.label"></span>
                            <span class="rounded bg-amber-600 px-1.5 py-0.5 text-[10px] font-semibold text-white">Terapkan</span>
                        </button>
                    </template>
                </div>
            </template>
            <template x-if="(activeRecommendations?.alternative_slots || []).length === 0">
                <p class="mt-1 text-amber-800">Tidak ada slot kosong dengan durasi yang sama di ruang ini.</p>
            </template>
        </div>

        <div>
            <p class="font-medium text-amber-900">Rekomendasi Ruang Alternatif (Jam Sama, Kapasitas Sesuai):</p>
            <template x-if="(activeRecommendations?.alternative_rooms || []).length > 0">
                <div class="mt-1.5 grid gap-2 sm:grid-cols-2">
                    <template x-for="altRoom in activeRecommendations.alternative_rooms" :key="altRoom.id">
                        <button
                            type="button"
                            @click="applyRoom(altRoom.id)"
                            class="flex items-center justify-between gap-2 rounded-md border border-amber-300 bg-white px-3 py-2 text-left shadow-sm hover:bg-amber-100 transition"
                        >
                            <div>
                                <div class="font-semibold text-gray-900" x-text="altRoom.nama"></div>
                                <div class="text-[11px] text-gray-600">
                                    <span x-text="altRoom.lokasi"></span> &middot; Kapasitas <span x-text="altRoom.kapasitas"></span> orang
                                </div>
                            </div>
                            <span class="shrink-0 rounded bg-indigo-600 px-2 py-1 text-[10px] font-semibold text-white">Pilih Ruang</span>
                        </button>
                    </template>
                </div>
            </template>
            <template x-if="(activeRecommendations?.alternative_rooms || []).length === 0">
                <p class="mt-1 text-amber-800">Tidak ada ruang alternatif yang tersedia pada jam dan kapasitas tersebut.</p>
            </template>
        </div>
    </div>

    @if ($conflictRecommendations)
        <noscript>
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs text-amber-900 space-y-2">
                <p class="font-semibold">Rekomendasi Otomatis Pengganti Jadwal Bentrok:</p>
                @if (! empty($conflictRecommendations['alternative_slots']))
                    <p>Slot kosong terdekat: {{ collect($conflictRecommendations['alternative_slots'])->pluck('label')->implode(', ') }}</p>
                @endif
                @if (! empty($conflictRecommendations['alternative_rooms']))
                    <p>Ruang alternatif: {{ collect($conflictRecommendations['alternative_rooms'])->pluck('nama')->implode(', ') }}</p>
                @endif
            </div>
        </noscript>
    @endif

    <div>
        <label for="jumlah_peserta" class="block text-sm font-medium text-gray-700">Jumlah Peserta</label>
        <input id="jumlah_peserta" name="jumlah_peserta" type="number" min="1" x-model="jumlahPeserta" x-bind:max="selectedCapacity" value="{{ $selectedPeserta }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <p x-show="selectedCapacity" x-cloak class="mt-1 text-xs text-gray-500">
            Maksimal <span x-text="selectedCapacity"></span> peserta sesuai kapasitas ruang.
        </p>
        <x-input-error :messages="$errors->get('jumlah_peserta')" class="mt-1" />
    </div>

    <div>
        <label for="keperluan" class="block text-sm font-medium text-gray-700">Keperluan</label>
        <input id="keperluan" name="keperluan" type="text" maxlength="255" value="{{ old('keperluan', $reservation?->keperluan) }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <x-input-error :messages="$errors->get('keperluan')" class="mt-1" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-gray-100">
        <a href="{{ $reservation ? route('reservations.show', $reservation) : route('reservations.index') }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
            Batal
        </a>
        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition">
            Simpan
        </button>
    </div>
</div>
