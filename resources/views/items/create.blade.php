<x-app-layout>
    <div class="max-w-2xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">商品の出品</h1>
            @if(isset($template))
                <span class="text-sm bg-orange-100 text-orange-600 px-3 py-1 rounded-full">
                    「{{ $template->name }}」をテンプレートとして使用中
                </span>
            @endif
        </div>

        <form action="{{ route('items.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-xl p-6 shadow-sm space-y-5">
            @csrf

            <!-- メイン画像 -->
            <div class="furima-form-group" x-data="imagePreview()">
                <label class="furima-label">商品画像（メイン）</label>
                <div class="furima-upload-area" @click="$refs.mainInput.click()">
                    <template x-if="!preview">
                        <div>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <p class="text-sm text-gray-400">クリックして画像を選択（JPEG・PNG・WEBP / 最大5MB）</p>
                        </div>
                    </template>
                    <template x-if="preview">
                        <img :src="preview" class="max-h-48 mx-auto rounded-lg object-contain">
                    </template>
                </div>
                <input type="file" name="image" x-ref="mainInput" @change="showPreview($event)" class="hidden" accept="image/*">
                @error('image')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- サブ画像 -->
            <div class="furima-form-group" x-data="subImagePreview()">
                <label class="furima-label">サブ画像（最大4枚）</label>
                <div class="flex flex-wrap gap-2 mb-2">
                    <template x-for="(src, i) in previews" :key="i">
                        <div class="relative w-20 h-20 rounded-lg overflow-hidden bg-gray-100">
                            <img :src="src" class="w-full h-full object-cover">
                            <button type="button" @click="removePreview(i)" class="absolute top-0 right-0 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-bl">×</button>
                        </div>
                    </template>
                    <template x-if="previews.length < 4">
                        <button type="button" @click="$refs.subInput.click()" class="w-20 h-20 border-2 border-dashed border-gray-300 rounded-lg flex items-center justify-center text-gray-400 hover:border-red-400 transition text-2xl">+</button>
                    </template>
                </div>
                <input type="file" name="sub_images[]" x-ref="subInput" @change="addPreview($event)" class="hidden" accept="image/*" multiple>
                @error('sub_images.*')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 商品名 -->
            <div class="furima-form-group">
                <label class="furima-label" for="name">商品名 <span class="text-red-500">*</span></label>
                <input type="text" id="name" name="name" value="{{ old('name', $template?->name) }}"
                       class="furima-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
                       placeholder="商品名を入力してください" required maxlength="255">
                @error('name')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 商品の説明 -->
            <div class="furima-form-group" x-data="aiDescription()">
                <div class="flex items-center justify-between mb-1">
                    <label class="furima-label mb-0" for="description">商品の説明 <span class="text-red-500">*</span></label>
                    <button type="button" @click="generate()" :disabled="loading"
                        class="text-xs bg-purple-100 text-purple-700 hover:bg-purple-200 px-3 py-1.5 rounded-full transition flex items-center gap-1 disabled:opacity-50">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span x-text="loading ? 'AI生成中...' : 'AI説明文を生成'"></span>
                    </button>
                </div>
                <textarea id="description" name="description" x-ref="desc"
                          class="furima-textarea {{ $errors->has('description') ? 'is-invalid' : '' }}"
                          placeholder="商品の状態や特徴を詳しく書きましょう" required maxlength="3000">{{ old('description', $template?->description) }}</textarea>
                @error('description')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- タグ -->
            <div class="furima-form-group" x-data="aiCategory()" id="tags-section">
                <div class="flex items-center justify-between mb-1">
                    <label class="furima-label mb-0" for="tags">タグ（カンマ区切り・最大10個）</label>
                    <button type="button" @click="suggest()"
                        :disabled="aiCatLoading"
                        class="text-xs bg-green-100 text-green-700 hover:bg-green-200 px-3 py-1.5 rounded-full transition flex items-center gap-1 disabled:opacity-50">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg>
                        <span x-text="aiCatLoading ? 'AI分析中...' : 'AIでカテゴリ・タグを提案'"></span>
                    </button>
                </div>
                <input type="text" id="tags" name="tags"
                    x-ref="tagsInput"
                    value="{{ old('tags', isset($template) ? $template->tags->pluck('name')->join(', ') : '') }}"
                    class="furima-input" placeholder="例: スニーカー, レア, 未使用" maxlength="500">
                <p class="text-xs text-gray-400 mt-1">タグをつけると検索で見つけられやすくなります</p>
                <!-- AI提案表示 -->
                <div x-show="aiCatResult" x-cloak class="mt-2 p-3 bg-green-50 rounded-lg text-xs space-y-1">
                    <p class="font-medium text-green-700">AI提案</p>
                    <p>カテゴリ: <strong x-text="aiCatResult?.category"></strong>
                        <button type="button" @click="applyCategory()"
                            class="ml-2 text-green-600 underline hover:text-green-800">適用する</button>
                    </p>
                    <p>タグ: <span x-text="aiCatResult?.tags?.join(', ')"></span>
                        <button type="button" @click="applyTags()"
                            class="ml-2 text-green-600 underline hover:text-green-800">適用する</button>
                    </p>
                </div>
            </div>

            <!-- カテゴリ -->
            <div class="furima-form-group">
                <label class="furima-label" for="category_id">カテゴリ <span class="text-red-500">*</span></label>
                <select id="category_id" name="category_id" class="furima-select" required>
                    <option value="">選択してください</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $template?->category_id) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
                @error('category_id')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 商品の状態 -->
            <div class="furima-form-group">
                <label class="furima-label" for="condition">商品の状態 <span class="text-red-500">*</span></label>
                <select id="condition" name="condition" class="furima-select" required>
                    <option value="">選択してください</option>
                    @foreach($conditions as $cond)
                        <option value="{{ $cond }}" {{ old('condition', $template?->condition) === $cond ? 'selected' : '' }}>{{ $cond }}</option>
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
                            <input type="radio" name="shipping_fee_burden" value="{{ $fee }}" {{ old('shipping_fee_burden', $template?->shipping_fee_burden ?? $shippingFees[0]) === $fee ? 'checked' : '' }} class="text-red-500">
                            <span class="text-sm">{{ $fee }}</span>
                        </label>
                    @endforeach
                </div>
                @error('shipping_fee_burden')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 発送までの日数 -->
            <div class="furima-form-group">
                <label class="furima-label" for="shipping_days">発送までの日数</label>
                <select id="shipping_days" name="shipping_days" class="furima-select">
                    <option value="">選択してください</option>
                    @foreach($shippingDays as $days)
                        <option value="{{ $days }}" {{ old('shipping_days') === $days ? 'selected' : '' }}>{{ $days }}</option>
                    @endforeach
                </select>
            </div>

            <!-- 発送元地域 -->
            <div class="furima-form-group">
                <label class="furima-label" for="shipping_area">発送元の地域</label>
                <input type="text" id="shipping_area" name="shipping_area" value="{{ old('shipping_area', '全国') }}" class="furima-input" placeholder="例：東京都">
            </div>

            <!-- 価格 -->
            <div class="furima-form-group" x-data="priceStats()">
                <div class="flex items-center justify-between mb-1">
                    <label class="furima-label mb-0" for="price">販売価格 <span class="text-red-500">*</span></label>
                    <button type="button" @click="suggestAiPrice()"
                        :disabled="aiLoading"
                        class="text-xs bg-blue-100 text-blue-700 hover:bg-blue-200 px-3 py-1.5 rounded-full transition flex items-center gap-1 disabled:opacity-50">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.346.346a.5.5 0 01-.708 0l-2.674-2.673a1 1 0 00-1.414 0l-2.673 2.673a.5.5 0 01-.708 0l-.346-.346z"/></svg>
                        <span x-text="aiLoading ? 'AI分析中...' : 'AI価格提案'"></span>
                    </button>
                </div>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 font-medium">¥</span>
                    <input type="number" id="price" name="price" value="{{ old('price', $template?->price) }}"
                           class="furima-input pl-8 {{ $errors->has('price') ? 'is-invalid' : '' }}"
                           placeholder="300〜9,999,999" required min="1" max="9999999"
                           x-model.number="price" @input.debounce.600ms="fetchStats()">
                </div>
                @error('price')<p class="furima-error">{{ $message }}</p>@enderror
                <!-- AI価格提案表示 -->
                <div x-show="aiSuggestion" x-cloak class="mt-2 p-3 bg-blue-50 rounded-lg text-xs text-gray-600 space-y-1">
                    <p class="font-medium text-blue-600">AI価格提案</p>
                    <p>提案価格: <strong class="text-gray-800" x-text="'¥' + (aiSuggestion?.suggestion ?? 0).toLocaleString()"></strong></p>
                    <p x-text="aiSuggestion?.reason"></p>
                    <button type="button" @click="price = aiSuggestion.suggestion; $el.closest('[x-show]').style.display='none'"
                        class="mt-1 text-blue-600 underline hover:text-blue-800">この価格を使う</button>
                </div>
                <!-- 価格相場表示 -->
                <div x-show="stats" x-cloak class="mt-2 p-3 bg-orange-50 rounded-lg text-xs text-gray-600 space-y-1">
                    <p class="font-medium text-orange-600">このカテゴリの相場情報</p>
                    <div class="flex gap-4">
                        <span>最安 <strong class="text-gray-800" x-text="'¥'+stats?.min?.toLocaleString()"></strong></span>
                        <span>平均 <strong class="text-gray-800" x-text="'¥'+stats?.avg?.toLocaleString()"></strong></span>
                        <span>最高 <strong class="text-gray-800" x-text="'¥'+stats?.max?.toLocaleString()"></strong></span>
                    </div>
                    <div x-show="price > 0 && stats?.avg > 0" class="text-orange-500 font-medium" x-text="priceHint()"></div>
                </div>
            </div>

            <!-- 在庫数 -->
            <div class="furima-form-group">
                <label class="furima-label" for="stock_quantity">在庫数</label>
                <input type="number" id="stock_quantity" name="stock_quantity" value="{{ old('stock_quantity', 1) }}" class="furima-input w-32" min="1" max="999">
                <p class="text-xs text-gray-400 mt-1">複数個ある場合は在庫数を設定してください</p>
                @error('stock_quantity')<p class="furima-error">{{ $message }}</p>@enderror
            </div>

            <!-- 期間限定セール -->
            <div class="furima-form-group" x-data="{ enableSale: false }">
                <label class="furima-label">期間限定セール（任意）</label>
                <label class="flex items-center gap-2 cursor-pointer mb-3">
                    <input type="checkbox" x-model="enableSale" class="rounded text-red-500">
                    <span class="text-sm text-gray-700">セール価格・期間を設定する</span>
                </label>
                <div x-show="enableSale" x-cloak class="grid grid-cols-1 gap-3 p-3 bg-orange-50 rounded-lg">
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">セール価格（¥）</label>
                        <input type="number" name="sale_price" value="{{ old('sale_price') }}"
                            class="furima-input" min="1" max="9999999" placeholder="通常価格より低い金額">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs text-gray-500 mb-1 block">セール開始日時</label>
                            <input type="datetime-local" name="sale_start_at" value="{{ old('sale_start_at') }}" class="furima-input">
                        </div>
                        <div>
                            <label class="text-xs text-gray-500 mb-1 block">セール終了日時</label>
                            <input type="datetime-local" name="sale_end_at" value="{{ old('sale_end_at') }}" class="furima-input">
                        </div>
                    </div>
                </div>
            </div>

            <!-- 自動値下げ設定 -->
            <div class="furima-form-group" x-data="{ enableDiscount: false }">
                <label class="furima-label">自動値下げ設定</label>
                <label class="flex items-center gap-2 cursor-pointer mb-3">
                    <input type="checkbox" x-model="enableDiscount" class="rounded text-red-500">
                    <span class="text-sm text-gray-700">出品後一定期間売れなければ自動で値下げする</span>
                </label>
                <div x-show="enableDiscount" x-cloak class="grid grid-cols-2 gap-3 p-3 bg-gray-50 rounded-lg">
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">値下げ開始（日後）</label>
                        <input type="number" name="auto_discount_days" value="{{ old('auto_discount_days', 7) }}" class="furima-input" min="1" max="90">
                    </div>
                    <div>
                        <label class="text-xs text-gray-500 mb-1 block">値下げ率（%）</label>
                        <input type="number" name="auto_discount_percent" value="{{ old('auto_discount_percent', 10) }}" class="furima-input" min="1" max="50">
                    </div>
                </div>
            </div>

            <!-- ボタン -->
            <div class="flex gap-3 pt-4">
                <button type="submit" name="is_draft" value="0" class="furima-btn-red">出品する</button>
                <button type="submit" name="is_draft" value="1" class="furima-btn-outline">下書き保存</button>
            </div>
        </form>
    </div>

    <script>
    function imagePreview() {
        return {
            preview: null,
            showPreview(event) {
                const file = event.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (e) => this.preview = e.target.result;
                reader.readAsDataURL(file);
            }
        };
    }

    function aiDescription() {
        return {
            loading: false,
            async generate() {
                const name = document.getElementById('name')?.value;
                const category = document.getElementById('category_id')?.options[document.getElementById('category_id').selectedIndex]?.text;
                const condition = document.getElementById('condition')?.value;
                if (!name) { showToast('warning', '先に商品名を入力してください'); return; }
                this.loading = true;
                try {
                    const res = await fetch('{{ route('ai.description') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({ name, category, condition })
                    });
                    const data = await res.json();
                    if (data.description) {
                        this.$refs.desc.value = data.description;
                        showToast('success', 'AI説明文を生成しました');
                    }
                } catch(e) {
                    showToast('error', 'AI生成に失敗しました');
                } finally {
                    this.loading = false;
                }
            }
        };
    }

    function priceStats() {
        return {
            price: {{ old('price', $template?->price ?? 0) }},
            stats: null,
            aiLoading: false,
            aiSuggestion: null,
            async fetchStats() {
                const catId = document.getElementById('category_id')?.value;
                if (!this.price || !catId) return;
                try {
                    const res = await fetch(`/api/price-stats?category_id=${catId}&exclude_id={{ $template?->id ?? '' }}`);
                    if (res.ok) this.stats = await res.json();
                } catch(e) {}
            },
            priceHint() {
                if (!this.stats?.avg || !this.price) return '';
                const diff = ((this.price - this.stats.avg) / this.stats.avg * 100).toFixed(0);
                if (diff > 20) return `相場より${diff}%高めです`;
                if (diff < -20) return `相場より${Math.abs(diff)}%お得です！`;
                return '相場に近い価格です';
            },
            async suggestAiPrice() {
                const catId = document.getElementById('category_id')?.value;
                const condition = document.getElementById('condition')?.value;
                if (!catId) { showToast('warning', 'カテゴリを選択してください'); return; }
                this.aiLoading = true;
                try {
                    const res = await fetch(`{{ route('ai.price') }}?category_id=${catId}&condition=${condition}`);
                    const data = await res.json();
                    if (data.suggestion) {
                        this.aiSuggestion = data;
                        showToast('success', 'AI価格提案を取得しました');
                    } else {
                        showToast('warning', data.reason ?? 'データが不足しています');
                    }
                } catch(e) {
                    showToast('error', '価格提案の取得に失敗しました');
                } finally {
                    this.aiLoading = false;
                }
            }
        };
    }

    function aiCategory() {
        return {
            aiCatLoading: false,
            aiCatResult: null,
            async suggest() {
                const name = document.getElementById('name')?.value?.trim();
                const desc = document.getElementById('description')?.value?.trim();
                if (!name) { showToast('warning', '先に商品名を入力してください'); return; }
                this.aiCatLoading = true;
                try {
                    const res = await fetch('{{ route('ai.category') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ name, description: desc }),
                    });
                    const data = await res.json();
                    this.aiCatResult = data;
                    showToast('success', 'AIが分類を提案しました');
                } catch(e) {
                    showToast('error', 'AI分類の取得に失敗しました');
                } finally {
                    this.aiCatLoading = false;
                }
            },
            applyCategory() {
                if (!this.aiCatResult?.category_id) return;
                const sel = document.getElementById('category_id');
                if (sel) sel.value = this.aiCatResult.category_id;
                showToast('success', 'カテゴリを設定しました');
            },
            applyTags() {
                if (!this.aiCatResult?.tags?.length) return;
                this.$refs.tagsInput.value = this.aiCatResult.tags.join(', ');
                showToast('success', 'タグを設定しました');
            },
        };
    }

    function subImagePreview() {
        return {
            previews: [],
            files: [],
            addPreview(event) {
                const newFiles = Array.from(event.target.files);
                newFiles.forEach(file => {
                    if (this.previews.length >= 4) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.previews.push(e.target.result);
                        this.files.push(file);
                        this.updateInput();
                    };
                    reader.readAsDataURL(file);
                });
            },
            removePreview(index) {
                this.previews.splice(index, 1);
                this.files.splice(index, 1);
                this.updateInput();
            },
            updateInput() {
                const dt = new DataTransfer();
                this.files.forEach(f => dt.items.add(f));
                this.$refs.subInput.files = dt.files;
            }
        };
    }
    </script>
</x-app-layout>
