<x-app-layout>
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-[#E8E0D5]">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#C8882A]">Kitchen & Service Panel</span>
            <h1 class="font-serif text-2xl font-black text-[#1A1A1A] mt-0.5">Kelola Pesanan Masuk</h1>
            <p class="text-xs font-body text-[#7A6A58] mt-0.5">Pantau antrean dapur, sajikan hidangan ke meja, dan selesaikan transaksi pelanggan.</p>
        </div>
        <div class="flex items-center space-x-2 text-xs font-semibold bg-white px-4 py-2.5 rounded-xl border border-[#E8E0D5] shadow-sm">
            <span class="w-2.5 h-2.5 rounded-full bg-[#4CAF82] animate-pulse"></span>
            <span class="text-[#1A1A1A]">Total Pesanan: {{ $pesanans->count() }}</span>
        </div>
    </div>

    <!-- Daftar Pesanan -->
    <div class="mt-8 space-y-4">
        @forelse ($pesanans as $pesanan)
            <x-card class="p-6">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                    
                    <!-- Info Utama & Pelanggan -->
                    <div class="space-y-2 flex-1">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-serif text-lg font-black text-[#1A1A1A]">Pesanan #{{ $pesanan->id }}</span>
                            
                            <!-- Badge Tipe -->
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#FAF7F2] text-[#4A3728] border border-[#E8E0D5]">
                                {{ $pesanan->tipe === 'dine_in' ? 'Dine In' : 'Delivery' }} • {{ strtoupper($pesanan->metode_pembayaran) }}
                            </span>

                            <!-- Badge Status -->
                            @if ($pesanan->status === 'diproses')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#C8882A]/15 text-[#C8882A]">
                                    1. Sedang Diproses Dapur
                                </span>
                            @elseif ($pesanan->status === 'dikirim')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-blue-100 text-blue-700">
                                    2. {{ $pesanan->tipe === 'delivery' ? 'Sedang Dikirim' : 'Disajikan ke Meja' }}
                                </span>
                            @elseif ($pesanan->status === 'selesai')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#4CAF82]/15 text-[#4CAF82]">
                                    3. Selesai
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#FDF1F1] text-[#E95252]">
                                    Dibatalkan
                                </span>
                            @endif
                        </div>

                        <p class="text-xs text-[#7A6A58]">
                            Pemesan: <strong class="text-[#1A1A1A]">{{ $pesanan->user->nama ?? 'Tamu' }}</strong> 
                            ({{ $pesanan->created_at->format('d M Y, H:i') }})
                        </p>

                        <!-- Rincian Menu yang Dipesan -->
                        <div class="pt-2 flex flex-wrap gap-2">
                            @foreach ($pesanan->pesananItems as $item)
                                <span class="text-xs bg-[#FAF7F2] border border-[#E8E0D5] px-3 py-1 rounded-lg text-[#1A1A1A]">
                                    <strong>{{ $item->jumlah }}x</strong> {{ $item->menu->nama_menu }}
                                </span>
                            @endforeach
                        </div>

                        @if ($pesanan->catatan)
                            <p class="text-xs italic text-[#4A3728] pt-1">Catatan: "{{ $pesanan->catatan }}"</p>
                        @endif
                    </div>

                    <!-- Total & Tombol Aksi -->
                    <div class="flex flex-col sm:flex-row lg:flex-col items-start sm:items-center lg:items-end justify-between gap-4 pt-4 lg:pt-0 border-t lg:border-t-0 border-[#F5F1EB]">
                        <div class="text-left lg:text-right">
                            <span class="block text-[10px] uppercase tracking-wider text-[#7A6A58]">Total Pembayaran</span>
                            <span class="font-mono text-lg font-bold text-[#C8882A]">Rp{{ number_format($pesanan->total_harga, 0, ',', '.') }}</span>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($pesanan->status === 'diproses')
                                <!-- Tombol ke Tahap 2 (Disajikan / Dikirim) -->
                                <form method="POST" action="{{ route('admin.pesanan.status', $pesanan->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="dikirim">
                                    <button type="submit" class="px-4 py-2 bg-[#C8882A] hover:bg-[#b07520] text-white text-xs font-bold rounded-xl shadow-sm transition-all">
                                        {{ $pesanan->tipe === 'delivery' ? 'Kirim Pesanan →' : 'Sajikan ke Meja →' }}
                                    </button>
                                </form>

                                <!-- Tombol Batalkan -->
                                <form method="POST" action="{{ route('admin.pesanan.status', $pesanan->id) }}" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="dibatalkan">
                                    <button type="submit" class="px-3 py-2 bg-white hover:bg-[#FDF1F1] text-[#E95252] border border-[#fbd8d8] text-xs font-semibold rounded-xl transition-all">
                                        Batal
                                    </button>
                                </form>

                            @elseif ($pesanan->status === 'dikirim')
                                <!-- Tombol ke Tahap 3 (Selesai) -->
                                <form method="POST" action="{{ route('admin.pesanan.status', $pesanan->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="selesai">
                                    <button type="submit" class="px-4 py-2 bg-[#4CAF82] hover:bg-[#3d966d] text-white text-xs font-bold rounded-xl shadow-sm transition-all">
                                        ✓ Tandai Selesai
                                    </button>
                                </form>

                            @elseif ($pesanan->status === 'selesai')
                                <span class="text-xs font-semibold text-[#4CAF82] flex items-center gap-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Transaksi Tuntas
                                </span>
                            @endif
                        </div>
                    </div>

                </div>
            </x-card>
        @empty
            <x-card class="p-10 text-center">
                <p class="text-sm text-[#7A6A58]">Belum ada pesanan makanan yang masuk saat ini.</p>
            </x-card>
        @endforelse
    </div>
</x-app-layout>