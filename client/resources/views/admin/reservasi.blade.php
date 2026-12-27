<x-app-layout>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-[#E8E0D5]">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#C8882A]">Floor & Table Management</span>
            <h1 class="font-serif text-2xl font-black text-[#1A1A1A] mt-0.5">Kelola Reservasi & Meja</h1>
            <p class="text-xs font-body text-[#7A6A58] mt-0.5">Pantau jadwal kedatangan tamu, selesaikan sesi meja, dan atur ketersediaan meja restoran.</p>
        </div>
        <div class="flex items-center space-x-3 text-xs font-semibold bg-white px-4 py-2.5 rounded-xl border border-[#E8E0D5] shadow-sm">
            <span class="text-[#4CAF82]">● Tersedia: {{ $mejas->where('status', 'tersedia')->count() }}</span>
            <span class="text-[#E8E0D5]">|</span>
            <span class="text-[#C8882A]">● Terisi: {{ $mejas->where('status', 'terisi')->count() }}</span>
        </div>
    </div>

    <!-- BAGIAN 1: DENAH / STATUS SEMUA MEJA (KONTROL CEPAT) -->
    <div class="mt-8">
        <h2 class="font-serif text-lg font-bold text-[#1A1A1A] mb-4">Status Meja Saat Ini</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
            @foreach ($mejas as $meja)
                <div class="bg-white p-4 rounded-2xl border {{ $meja->status === 'tersedia' ? 'border-[#E8E0D5]' : ($meja->status === 'terisi' ? 'border-[#C8882A]' : 'border-[#fbd8d8]') }} shadow-sm flex flex-col justify-between space-y-3">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="font-serif font-black text-base text-[#1A1A1A]">Meja #{{ $meja->nomor_meja }}</span>
                            <span class="w-2.5 h-2.5 rounded-full {{ $meja->status === 'tersedia' ? 'bg-[#4CAF82]' : ($meja->status === 'terisi' ? 'bg-[#C8882A]' : 'bg-[#E95252]') }}"></span>
                        </div>
                        <p class="text-[11px] text-[#7A6A58] mt-0.5">{{ ucfirst($meja->area) }} • {{ $meja->kapasitas }} Kursi</p>
                    </div>

                    <form method="POST" action="{{ route('admin.meja.status', $meja->id) }}">
                        @csrf
                        @method('PATCH')
                        <select name="status" onchange="this.form.submit()" class="w-full text-[11px] font-semibold rounded-lg border-[#E8E0D5] bg-[#FAF7F2] text-[#1A1A1A] py-1.5 px-2 focus:ring-[#C8882A] focus:border-[#C8882A]">
                            <option value="tersedia" {{ $meja->status === 'tersedia' ? 'selected' : '' }}>Tersedia</option>
                            <option value="terisi" {{ $meja->status === 'terisi' ? 'selected' : '' }}>Terisi</option>
                            <option value="maintenance" {{ $meja->status === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        </select>
                    </form>
                </div>
            @endforeach
        </div>
    </div>

    <!-- BAGIAN 2: DAFTAR RESERVASI MASUK -->
    <div class="mt-10">
        <h2 class="font-serif text-lg font-bold text-[#1A1A1A] mb-4">Daftar Reservasi Tamu</h2>
        <div class="space-y-4">
            @forelse ($reservasis as $reservasi)
                <x-card class="p-6">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                        
                        <!-- Info Reservasi -->
                        <div class="space-y-2 flex-1">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="font-serif text-lg font-black text-[#1A1A1A]">Reservasi #{{ $reservasi->id }}</span>
                                
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#FAF7F2] text-[#4A3728] border border-[#E8E0D5]">
                                    Meja #{{ $reservasi->meja->nomor_meja ?? '-' }} ({{ ucfirst($reservasi->meja->area ?? '-') }}) • {{ $reservasi->jumlah_tamu }} Tamu
                                </span>

                                @if ($reservasi->status === 'menunggu')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-yellow-100 text-yellow-700">
                                        Menunggu Konfirmasi
                                    </span>
                                @elseif ($reservasi->status === 'dikonfirmasi')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#C8882A]/15 text-[#C8882A]">
                                        Dikonfirmasi (Aktif)
                                    </span>
                                @elseif ($reservasi->status === 'selesai')
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#4CAF82]/15 text-[#4CAF82]">
                                        Selesai
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#FDF1F1] text-[#E95252]">
                                        Dibatalkan
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-[#7A6A58]">
                                Tamu: <strong class="text-[#1A1A1A]">{{ $reservasi->user->nama ?? 'Tamu' }}</strong> ({{ $reservasi->user->no_hp ?? '-' }})
                                • Jadwal: <strong class="text-[#1A1A1A]">{{ $reservasi->tanggal->format('d M Y') }}, {{ substr($reservasi->jam, 0, 5) }} WIB</strong>
                            </p>

                            @if ($reservasi->catatan)
                                <p class="text-xs italic text-[#4A3728] pt-1">Catatan: "{{ $reservasi->catatan }}"</p>
                            @endif
                        </div>

                        <!-- Deposit & Tombol Aksi -->
                        <div class="flex flex-col sm:flex-row lg:flex-col items-start sm:items-center lg:items-end justify-between gap-4 pt-4 lg:pt-0 border-t lg:border-t-0 border-[#F5F1EB]">
                            <div class="text-left lg:text-right">
                                <span class="block text-[10px] uppercase tracking-wider text-[#7A6A58]">Deposit Dibayar</span>
                                <span class="font-mono text-base font-bold text-[#C8882A]">Rp{{ number_format($reservasi->biaya_deposit, 0, ',', '.') }}</span>
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($reservasi->status === 'menunggu')
                                    <form method="POST" action="{{ route('admin.reservasi.status', $reservasi->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="dikonfirmasi">
                                        <button type="submit" class="px-4 py-2 bg-[#C8882A] hover:bg-[#b07520] text-white text-xs font-bold rounded-xl shadow-sm transition-all">
                                            ✓ Konfirmasi Meja
                                        </button>
                                    </form>
                                @endif

                                @if (in_array($reservasi->status, ['menunggu', 'dikonfirmasi']))
                                    <!-- Selesaikan Sesi & Otomatis Kosongkan Meja -->
                                    <form method="POST" action="{{ route('admin.reservasi.status', $reservasi->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="selesai">
                                        <button type="submit" class="px-4 py-2 bg-[#4CAF82] hover:bg-[#3d966d] text-white text-xs font-bold rounded-xl shadow-sm transition-all">
                                            ✓ Selesai & Kosongkan Meja
                                        </button>
                                    </form>

                                    <!-- Batalkan -->
                                    <form method="POST" action="{{ route('admin.reservasi.status', $reservasi->id) }}" onsubmit="return confirm('Batalkan reservasi ini dan kosongkan mejanya?')">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="dibatalkan">
                                        <button type="submit" class="px-3 py-2 bg-white hover:bg-[#FDF1F1] text-[#E95252] border border-[#fbd8d8] text-xs font-semibold rounded-xl transition-all">
                                            Batal
                                        </button>
                                    </form>
                                @elseif ($reservasi->status === 'selesai')
                                    <span class="text-xs font-semibold text-[#4CAF82]">✓ Sesi Selesai</span>
                                @endif
                            </div>
                        </div>

                    </div>
                </x-card>
            @empty
                <x-card class="p-10 text-center">
                    <p class="text-sm text-[#7A6A58]">Belum ada data reservasi meja saat ini.</p>
                </x-card>
            @endforelse
        </div>
    </div>
</x-app-layout>