<x-app-layout>
    <div class="max-w-lg mx-auto">
        <h1 class="text-2xl font-bold text-gray-900 mb-2">受取評価（取引完了）</h1>
        @if(in_array($purchase->order_status, ['delivered', 'shipped']))
            <p class="text-sm text-orange-600 bg-orange-50 border border-orange-200 rounded-lg px-4 py-2 mb-6">
                レビューを投稿すると取引が完了し、出品者への売上が確定します。
            </p>
        @else
            <p class="text-sm text-gray-500 mb-6">出品者へのレビューを投稿してください。</p>
        @endif

        <!-- 出品者情報 -->
        <div class="bg-white rounded-xl p-5 shadow-sm mb-6 flex items-center gap-4">
            @if($purchase->item->user->profile_image)
                <img src="{{ asset('storage/' . $purchase->item->user->profile_image) }}" class="w-14 h-14 rounded-full object-cover">
            @else
                <div class="w-14 h-14 rounded-full bg-red-100 text-red-500 font-bold text-xl flex items-center justify-center">
                    {{ mb_substr($purchase->item->user->name, 0, 1) }}
                </div>
            @endif
            <div>
                <p class="font-semibold text-gray-900">{{ $purchase->item->user->name }}</p>
                <p class="text-sm text-gray-500">{{ $purchase->item->name }}</p>
            </div>
        </div>

        <form action="{{ route('reviews.store', $purchase) }}" method="POST" class="bg-white rounded-xl p-6 shadow-sm space-y-5">
            @csrf

            <!-- 星評価 -->
            <div class="furima-form-group" x-data="{ rating: {{ old('rating', 5) }} }">
                <label class="furima-label">評価 <span class="text-red-500">*</span></label>
                <div class="furima-stars">
                    @for($i = 1; $i <= 5; $i++)
                        <button type="button" @click="rating = {{ $i }}" class="text-3xl transition">
                            <span :class="rating >= {{ $i }} ? 'text-yellow-400' : 'text-gray-300'">★</span>
                        </button>
                    @endfor
                </div>
                <p class="text-sm text-gray-500 mt-1" x-text="['', '悪い', '普通', '良い', 'とても良い', '最高！'][rating]"></p>
                <input type="hidden" name="rating" :value="rating">
                @error('rating')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- レビュー本文 -->
            <div class="furima-form-group">
                <label class="furima-label" for="body">レビュー内容（任意）</label>
                <textarea id="body" name="body" class="furima-textarea" placeholder="取引の感想を書きましょう" maxlength="1000">{{ old('body') }}</textarea>
                @error('body')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <div class="flex gap-3">
                <button type="submit" class="furima-btn-red">
                    @if(in_array($purchase->order_status, ['delivered', 'shipped']))
                        レビューを投稿して取引を完了する
                    @else
                        レビューを投稿する
                    @endif
                </button>
                <a href="{{ route('purchases.show', $purchase) }}" class="furima-btn-outline text-center">キャンセル</a>
            </div>
        </form>
    </div>
</x-app-layout>
