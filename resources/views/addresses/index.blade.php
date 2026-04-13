<x-app-layout>
    <div class="max-w-2xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">住所帳</h1>
            <a href="{{ route('addresses.create') }}" class="furima-btn-primary">+ 住所を追加</a>
        </div>

        @if($addresses->isEmpty())
            <div class="bg-white rounded-xl p-12 text-center shadow-sm">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <p class="text-gray-500 mb-4">まだ住所が登録されていません</p>
                <a href="{{ route('addresses.create') }}" class="furima-btn-red">住所を追加する</a>
            </div>
        @else
            <div class="space-y-3">
                @foreach($addresses as $address)
                    <div class="bg-white rounded-xl p-5 shadow-sm border {{ $address->is_default ? 'border-red-400' : 'border-transparent' }}">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1">
                                    <span class="font-semibold text-gray-900">{{ $address->name }}</span>
                                    @if($address->is_default)
                                        <span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded-full font-medium">デフォルト</span>
                                    @endif
                                </div>
                                <p class="text-sm text-gray-600">{{ $address->fullAddress() }}</p>
                                @if($address->phone)
                                    <p class="text-sm text-gray-500 mt-1">{{ $address->phone }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @unless($address->is_default)
                                    <form action="{{ route('addresses.default', $address) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-xs text-gray-500 hover:text-red-500 border border-gray-300 px-3 py-1.5 rounded-lg hover:border-red-400 transition">
                                            デフォルトにする
                                        </button>
                                    </form>
                                @endunless
                                <a href="{{ route('addresses.edit', $address) }}" class="text-xs text-blue-600 hover:text-blue-800 border border-blue-200 px-3 py-1.5 rounded-lg hover:border-blue-400 transition">
                                    編集
                                </a>
                                <form action="{{ route('addresses.destroy', $address) }}" method="POST" onsubmit="return confirm('この住所を削除しますか？')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-500 hover:text-red-700 border border-red-200 px-3 py-1.5 rounded-lg hover:border-red-400 transition">
                                        削除
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
