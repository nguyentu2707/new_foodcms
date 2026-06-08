@extends('layouts.app')

@section('title', 'Ví của tôi - Foodball')
@section('header_title', 'Ví của tôi')

@section('content')
<div class="flex-1 w-full max-w-7xl mx-auto p-6 space-y-8 bg-white shadow-sm border border-gray-100 rounded-2xl my-6 mx-auto relative">
    
    <!-- Thông báo kết quả -->
    @if(session('success'))
        <div class="p-4 text-sm text-green-800 rounded-2xl bg-green-50 border border-green-200" role="alert">
            <span class="font-bold">Thành công!</span> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 text-sm text-red-800 rounded-2xl bg-red-50 border border-red-200" role="alert">
            <span class="font-bold">Lỗi!</span> {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 text-sm text-red-800 rounded-2xl bg-red-50 border border-red-200" role="alert">
            <span class="font-bold">Lỗi!</span> {{ $errors->first() }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Cột 1: Thẻ số dư & Nạp tiền (Chiếm 1/3) -->
        <div class="space-y-6">
            <!-- Thẻ số dư phong cách Premium -->
            <div class="bg-gradient-to-br from-orange-500 via-amber-500 to-yellow-500 text-white rounded-3xl p-6 shadow-xl shadow-orange-500/20 relative overflow-hidden h-52 flex flex-col justify-between">
                <!-- Họa tiết trang trí nền -->
                <div class="absolute -right-6 -top-6 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>
                <div class="absolute -left-10 -bottom-10 w-40 h-40 bg-white/10 rounded-full blur-2xl"></div>
                
                <div class="flex justify-between items-start z-10">
                    <span class="text-xs font-black tracking-widest uppercase opacity-80">Foodball Member Card</span>
                    <span class="text-xl">👑</span>
                </div>
                
                <div class="z-10">
                    <span class="text-xs opacity-75 font-semibold">Số dư khả dụng</span>
                    <h2 class="text-3xl font-black mt-1 font-mono tracking-tight">{{ number_format($user->balance, 0, ',', '.') }} đ</h2>
                </div>
                
                <div class="flex justify-between items-end z-10">
                    <div>
                        <span class="text-[10px] opacity-75 uppercase block leading-none">Chủ ví</span>
                        <span class="text-sm font-bold tracking-wide">{{ $user->name }}</span>
                    </div>
                    <div class="w-10 h-6 bg-white/20 rounded-md backdrop-blur-sm flex items-center justify-center text-[10px] font-black uppercase">
                        VND
                    </div>
                </div>
            </div>

            <!-- Widget Nạp tiền ảo -->
            <div class="bg-gray-50 border border-gray-200 rounded-3xl p-6 space-y-4" x-data="{ amount: 100000 }">
                <div>
                    <h3 class="font-bold text-gray-900 text-base">Nạp tiền vào ví (Thử nghiệm)</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Mô phỏng nạp tiền ảo để kiểm tra chức năng mua công thức nấu ăn.</p>
                </div>

                <form action="{{ route('wallet.deposit') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <!-- Nhập số tiền -->
                    <div class="space-y-2">
                        <label for="custom_amount" class="text-xs font-bold text-gray-500">Số tiền nạp (VND)</label>
                        <div class="relative flex items-center">
                            <input type="number" name="amount" id="custom_amount" x-model.number="amount" min="10000" max="10000000" step="10000" 
                                class="w-full border border-gray-300 rounded-xl px-4 py-3 outline-none focus:border-orange-500 font-bold text-gray-900 pr-12 text-sm" required>
                            <span class="absolute right-4 font-bold text-xs text-gray-400">VND</span>
                        </div>
                    </div>

                    <!-- Các mốc nạp nhanh -->
                    <div class="grid grid-cols-2 gap-2 text-xs font-bold">
                        <button type="button" @click="amount = 50000" class="border border-gray-300 hover:border-orange-500 hover:bg-orange-50 text-gray-700 hover:text-orange-600 py-2.5 rounded-xl transition">
                            + 50.000 đ
                        </button>
                        <button type="button" @click="amount = 100000" class="border border-gray-300 hover:border-orange-500 hover:bg-orange-50 text-gray-700 hover:text-orange-600 py-2.5 rounded-xl transition">
                            + 100.000 đ
                        </button>
                        <button type="button" @click="amount = 200000" class="border border-gray-300 hover:border-orange-500 hover:bg-orange-50 text-gray-700 hover:text-orange-600 py-2.5 rounded-xl transition">
                            + 200.000 đ
                        </button>
                        <button type="button" @click="amount = 500000" class="border border-gray-300 hover:border-orange-500 hover:bg-orange-50 text-gray-700 hover:text-orange-600 py-2.5 rounded-xl transition">
                            + 500.000 đ
                        </button>
                    </div>

                    <button type="submit" class="w-full bg-black hover:bg-gray-800 text-white font-bold py-3 rounded-xl transition shadow-lg shadow-black/10 text-sm">
                        Xác nhận nạp tiền
                    </button>
                </form>
            </div>
        </div>

        <!-- Cột 2 & 3: Lịch sử giao dịch (Chiếm 2/3) -->
        <div class="lg:col-span-2 space-y-6" x-data="{ tab: 'purchases' }">
            <!-- Tabs Menu -->
            <div class="flex border-b border-gray-200">
                <button @click="tab = 'purchases'" :class="tab === 'purchases' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="flex-1 text-center py-4 border-b-2 font-bold text-sm transition">
                    🛍️ Lịch sử mua hàng ({{ $purchases->count() }})
                </button>
                <button @click="tab = 'earnings'" :class="tab === 'earnings' ? 'border-orange-500 text-orange-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="flex-1 text-center py-4 border-b-2 font-bold text-sm transition">
                    📈 Lịch sử thu nhập ({{ $earnings->count() }})
                </button>
            </div>

            <!-- Tab Content 1: Lịch sử mua hàng -->
            <div x-show="tab === 'purchases'" class="space-y-4" x-transition>
                <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-xs font-bold text-gray-500 uppercase tracking-wider">
                                <th class="px-6 py-4">Tên công thức</th>
                                <th class="px-6 py-4">Tác giả</th>
                                <th class="px-6 py-4 text-right">Chi phí</th>
                                <th class="px-6 py-4 text-right">Ngày mua / Hạn mở</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150 text-sm text-gray-600">
                            @forelse($purchases as $item)
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="px-6 py-4 font-bold text-gray-800">
                                        <div class="flex flex-col">
                                            <a href="{{ route('recipe.detail', $item->slug) }}" class="hover:text-orange-500 transition">
                                                {{ $item->title }}
                                            </a>
                                            @if($item->pivot->price == 0)
                                                @if(\Carbon\Carbon::parse($item->pivot->created_at)->addHours(24)->isPast())
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-gray-400 bg-gray-100 px-2 py-0.5 rounded-md mt-1 w-max">
                                                        ⏳ Đã hết hạn (24h)
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md mt-1 w-max border border-emerald-250/50">
                                                        ⚡ Đang mở khóa (Ad)
                                                    </span>
                                                @endif
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-md mt-1 w-max border border-amber-250/50">
                                                    👑 Đã mua vĩnh viễn
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-semibold text-gray-500">
                                        {{ $item->user->name ?? 'Không rõ' }}
                                    </td>
                                    <td class="px-6 py-4 font-bold text-right text-red-500 font-mono">
                                        @if($item->pivot->price > 0)
                                            -{{ number_format($item->pivot->price, 0, ',', '.') }} đ
                                        @else
                                            <span class="text-gray-450 font-bold text-xs">Mở bằng Ad 📺</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right text-xs font-medium">
                                        @if($item->pivot->price > 0)
                                            <span class="text-amber-500 font-bold">♾️ Vĩnh viễn</span>
                                        @else
                                            <span class="text-gray-400">
                                                Hết hạn: {{ \Carbon\Carbon::parse($item->pivot->created_at)->addHours(24)->format('H:i d/m/Y') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-gray-400 italic">
                                        Bạn chưa mua công thức nấu ăn nào.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content 2: Lịch sử thu nhập -->
            <div x-show="tab === 'earnings'" class="space-y-4" x-transition style="display: none;">
                <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200 text-xs font-bold text-gray-500 uppercase tracking-wider">
                                <th class="px-6 py-4">Tên công thức</th>
                                <th class="px-6 py-4">Người mua</th>
                                <th class="px-6 py-4 text-right">Doanh thu</th>
                                <th class="px-6 py-4 text-right">Thời gian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150 text-sm text-gray-600">
                            @forelse($earnings as $item)
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="px-6 py-4 font-bold text-gray-800">
                                        <a href="{{ route('recipe.detail', $item->recipe_slug) }}" class="hover:text-orange-500 transition">
                                            {{ $item->recipe_title }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-semibold text-gray-500">
                                        {{ $item->buyer_name }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        @php
                                            $taxRate = $user->is_premium ? 0.01 : 0.05;
                                            $taxAmount = $item->price * $taxRate;
                                            $netEarnings = $item->price - $taxAmount;
                                        @endphp
                                        <div class="flex flex-col items-end">
                                            <span class="font-bold text-emerald-600 font-mono">
                                                +{{ number_format($netEarnings, 0, ',', '.') }} đ
                                            </span>
                                            <span class="text-[10px] text-gray-400 font-semibold mt-0.5">
                                                (Đã trừ {{ $taxRate * 100 }}% thuế: {{ number_format($taxAmount, 0, ',', '.') }} đ)
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right text-xs text-gray-400 font-medium">
                                        {{ \Carbon\Carbon::parse($item->created_at)->format('H:i d/m/Y') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center text-gray-400 italic">
                                        Chưa có thành viên nào mua công thức nấu ăn của bạn.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
