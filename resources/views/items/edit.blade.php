<x-app-layout>
    <div class="max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">商品の編集</h1>

        <form action="{{ route('items.update', $item) }}" method="POST" enctype="multipart/form-data"
              class="bg-white rounded-xl p-6 shadow-sm space-y-5" id="edit-form">
            @csrf
            @method('PATCH')

            <!-- メイン画像 -->
            <div class="furima-form-group" x-data="{ preview: '{{ $item->image_path ? asset('storage/' . $item->image_path) : '' }}' }">
                <label class="furima-label">商品画像（メイン）</label>
                <div class="furima-upload-area" @click="$refs.mainInput.click()">
                    <template x-if="!preview">
                        <div>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <p class="text-sm text-gray-400">クリックして画像を選択</p>
                        </div>
                    </template>
                    <template x-if="preview">
                        <img :src="preview" class="max-h-48 mx-auto rounded-lg object-contain">
                    </template>
                </div>
                <input type="file" name="image" x-ref="mainInput"
                    @change="preview = URL.createObjectURL($event.target.files[0])" class="hidden" accept="image/*">
                @error('image')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- サブ画像（drag&drop並び替え + 削除） -->
            @if($item->images->count() > 0)
                <div class="furima-form-group">
                    <label class="furima-label">サブ画像（ドラッグで並び替え）</label>
                    <div id="sortable-images" class="flex flex-wrap gap-2">
                        @foreach($item->images as $img)
                            <div class="sortable-item relative w-20 h-20 cursor-grab active:cursor-grabbing"
                                 data-id="{{ $img->id }}">
                                <img src="{{ $img->url() }}" class="w-full h-full object-cover rounded-lg">
                                <button type="button"
                                    class="delete-image absolute -top-1.5 -right-1.5 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full hover:bg-red-600 transition"
                                    data-image-id="{{ $img->id }}"
                                    onclick="deleteImage({{ $img->id }}, this.closest('.sortable-item'))">
                                    ×
                                </button>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-400 mt-1">ドラッグで順番を変更できます</p>
                </div>
            @endif

            <!-- サブ画像追加 -->
            <div class="furima-form-group" x-data="subImagePreview()">
                <label class="furima-label">サブ画像を追加（最大{{ $item->images->count() >= 4 ? 0 : 4 - $item->images->count() }}枚）</label>
                <div class="flex flex-wrap gap-2 mb-2">
                    <template x-for="(src, i) in previews" :key="i">
                        <div class="relative w-20 h-20 rounded-lg overflow-hidden bg-gray-100">
                            <img :src="src" class="w-full h-full object-cover">
                            <button type="button" @click="removePreview(i)"
                                class="absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full">×</button>
                        </div>
                    </template>
                    <template x-if="previews.length < maxAdd">
                        <button type="button" @click="$refs.subInput.click()"
                            class="w-20 h-20 border-2 border-dashed border-gray-300 rounded-lg flex items-center justify-center text-gray-400 hover:border-red-400 transition text-2xl">+</button>
                    </template>
                </div>
                <input type="file" name="sub_images[]" x-ref="subInput" @change="addPreview($event)"
                    class="hidden" accept="image/*" multiple>
                @error('sub_images.*')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 商品名 -->
            <div class="furima-form-group">
                <label class="furima-label" for="name">商品名 <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $item->name) }}"
                    class="furima-input" required maxlength="255">
                @error('name')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 商品の説明 -->
            <div class="furima-form-group">
                <label class="furima-label" for="description">商品の説明 <span class="text-red-500">*</span></label>
                <textarea id="description" name="description" class="furima-textarea" required maxlength="3000">{{ old('description', $item->description) }}</textarea>
                @error('description')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- タグ -->
            <div class="furima-form-group" x-data="tagInputEdit('{{ $item->tags->pluck('name')->implode(', ') }}')">
                <label class="furima-label">タグ（カンマ区切り・最大10個）</label>
                <input type="text" name="tags" :value="tagsValue"
                    @input="tagsValue = $event.target.value"
                    class="furima-input" placeholder="例: スニーカー, レア, 未使用" maxlength="500">
                <div class="flex flex-wrap gap-1.5 mt-2" x-show="tagList.length > 0">
                    <template x-for="tag in tagList" :key="tag">
                        <span class="inline-flex items-center gap-1 text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">
                            # <span x-text="tag"></span>
                            <button type="button" @click="removeTag(tag)" class="text-gray-400 hover:text-red-500">×</button>
                        </span>
                    </template>
                </div>
                <p class="text-xs text-gray-400 mt-1">タグはスペースやカンマで区切ってください</p>
            </div>

            <!-- カテゴリ -->
            <div class="furima-form-group">
                <label class="furima-label" for="category_id">カテゴリ <span class="text-red-500">*</span></label>
                <select id="category_id" name="category_id" class="furima-select" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $item->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 商品の状態 -->
            <div class="furima-form-group">
                <label class="furima-label" for="condition">商品の状態 <span class="text-red-500">*</span></label>
                <select id="condition" name="condition" class="furima-select" required>
                    @foreach($conditions as $cond)
                        <option value="{{ $cond }}" {{ old('condition', $item->condition) === $cond ? 'selected' : '' }}>{{ $cond }}</option>
                    @endforeach
                </select>
                @error('condition')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 送料の負担 -->
            <div class="furima-form-group">
                <label class="furima-label">送料の負担 <span class="text-red-500">*</span></label>
                <div class="flex gap-4">
                    @foreach($shippingFees as $fee)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="shipping_fee_burden" value="{{ $fee }}"
                                {{ old('shipping_fee_burden', $item->shipping_fee_burden) === $fee ? 'checked' : '' }} class="text-red-500">
                            <span class="text-sm">{{ $fee }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <!-- 発送までの日数 -->
            <div class="furima-form-group">
                <label class="furima-label" for="shipping_days">発送までの日数</label>
                <select id="shipping_days" name="shipping_days" class="furima-select">
                    <option value="">選択してください</option>
                    @foreach($shippingDays as $days)
                        <option value="{{ $days }}" {{ old('shipping_days', $item->shipping_days) === $days ? 'selected' : '' }}>{{ $days }}</option>
                    @endforeach
                </select>
            </div>

            <!-- 発送元地域 -->
            <div class="furima-form-group">
                <label class="furima-label" for="shipping_area">発送元の地域</label>
                <input type="text" id="shipping_area" name="shipping_area"
                    value="{{ old('shipping_area', $item->shipping_area) }}" class="furima-input">
            </div>

            <!-- 価格 -->
            <div class="furima-form-group">
                <label class="furima-label" for="price">販売価格 <span class="text-red-500">*</span></label>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 font-medium">¥</span>
                    <input type="number" id="price" name="price" value="{{ old('price', $item->price) }}"
                        class="furima-input pl-8" required min="1" max="9999999">
                </div>
                @error('price')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 在庫数 -->
            <div class="furima-form-group">
                <label class="furima-label" for="stock_quantity">在庫数</label>
                <input type="number" id="stock_quantity" name="stock_quantity"
                    value="{{ old('stock_quantity', $item->stock_quantity ?? 1) }}"
                    class="furima-input w-32" min="1" max="999">
                @if(($item->sold_quantity ?? 0) > 0)
                    <p class="text-xs text-gray-400 mt-1">販売済み: {{ $item->sold_quantity }}個</p>
                @endif
            </div>

            <!-- 期間限定セール -->
            <div class="furima-form-group" x-data="{ enableSale: {{ ($item->sale_price !== null) ? 'true' : 'false' }} }">
                <label class="furima-label">期間限定セール</label>
                <label class="flex items-center gap-2 cursor-pointer mb-3">
                    <input type="checkbox" x-model="enableSale" class="rounded text-red-500">
                    <span class="text-sm text-gray-700">セール価格・期間を設定する</span>
                </label>
                <div x-show="enableSale" x-cloak class="grid grid-cols-1 gap-3 p-3 bg-orange-50 rounded-lg">
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">セール価格（¥）</label>
                        <input type="number" name="sale_price" value="{{ old('sale_price', $item->sale_price) }}"
                            class="furima-input" min="1" max="9999999" placeholder="通常価格より低い金額">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs text-gray-500 mb-1 block">セール開始日時</label>
                            <input type="datetime-local" name="sale_start_at"
                                value="{{ old('sale_start_at', $item->sale_start_at?->format('Y-m-d\TH:i')) }}"
                                class="furima-input">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500 mb-1 block">セール終了日時</label>
                            <input type="datetime-local" name="sale_end_at"
                                value="{{ old('sale_end_at', $item->sale_end_at?->format('Y-m-d\TH:i')) }}"
                                class="furima-input">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 自動値下げ設定 -->
            <div class="furima-form-group" x-data="{ enableDiscount: {{ ($item->auto_discount_days !== null) ? 'true' : 'false' }} }">
                <label class="furima-label">自動値下げ設定</label>
                <label class="flex items-center gap-2 cursor-pointer mb-3">
                    <input type="checkbox" x-model="enableDiscount" class="rounded text-red-500">
                    <span class="text-sm text-gray-700">出品後一定期間売れなければ自動で値下げする</span>
                </label>
                <div x-show="enableDiscount" x-cloak class="grid grid-cols-2 gap-3 p-3 bg-gray-50 rounded-lg">
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">値下げ開始（日後）</label>
                        <input type="number" name="auto_discount_days" value="{{ old('auto_discount_days', $item->auto_discount_days ?? 7) }}" class="furima-input" min="1" max="90">
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">値下げ率（%）</label>
                        <input type="number" name="auto_discount_percent" value="{{ old('auto_discount_percent', $item->auto_discount_percent ?? 10) }}" class="furima-input" min="1" max="50">
                    </div>
                </div>
                @if($item->auto_discounted)
                    <p class="text-xs text-orange-500 mt-1">※ この商品は既に自動値下げ済みです</p>
                @endif
            </div>

            <!-- ボタン -->
            <div class="flex gap-3 pt-4">
                <button type="submit" class="furima-btn-red">更新する</button>
                <button type="submit" name="is_draft" value="1" class="furima-btn-outline">
                    {{ $item->is_draft ? '下書きを維持' : '下書きに戻す' }}
                </button>
                <a href="{{ route('items.show', $item) }}" class="text-gray-500 hover:text-gray-700 py-3 px-4 text-sm">キャンセル</a>
            </div>
        </form>
    </div>

    <!-- SortableJS CDN -->
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.3/Sortable.min.js"></script>
    <script>
    // 画像削除
    async function deleteImage(imageId, el) {
        if (!confirm('この画像を削除しますか？')) return;
        const res = await fetch(`/item-images/${imageId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            }
        });
        if (res.ok) el.remove();
        else alert('削除に失敗しました');
    }

    // drag&drop並び替え
    const sortableEl = document.getElementById('sortable-images');
    if (sortableEl) {
        Sortable.create(sortableEl, {
            animation: 150,
            ghostClass: 'opacity-30',
            onEnd() {
                const orders = [...sortableEl.querySelectorAll('.sortable-item')].map((el, i) => ({
                    id: parseInt(el.dataset.id),
                    order: i,
                }));
                fetch('/item-images/reorder', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ orders }),
                });
            }
        });
    }

    function subImagePreview() {
        return {
            previews: [],
            files: [],
            maxAdd: {{ max(0, 4 - $item->images->count()) }},
            addPreview(event) {
                Array.from(event.target.files).forEach(file => {
                    if (this.previews.length >= this.maxAdd) return;
                    const reader = new FileReader();
                    reader.onload = e => { this.previews.push(e.target.result); this.files.push(file); this.updateInput(); };
                    reader.readAsDataURL(file);
                });
            },
            removePreview(i) {
                this.previews.splice(i, 1); this.files.splice(i, 1); this.updateInput();
            },
            updateInput() {
                const dt = new DataTransfer();
                this.files.forEach(f => dt.items.add(f));
                this.$refs.subInput.files = dt.files;
            }
        };
    }

    function tagInputEdit(initial) {
        return {
            tagsValue: initial,
            get tagList() {
                return this.tagsValue.split(',').map(t => t.trim()).filter(t => t.length > 0);
            },
            removeTag(tag) {
                this.tagsValue = this.tagList.filter(t => t !== tag).join(', ');
            }
        };
    }
    </script>
</x-app-layout>
