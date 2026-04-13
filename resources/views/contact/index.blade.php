@section('title', 'お問い合わせ')

<x-app-layout>
<div class="max-w-2xl mx-auto py-4">

    {{-- ページタイトル --}}
    <div class="mb-6">
        <h1 class="text-xl font-bold text-gray-900">お問い合わせ</h1>
        <p class="text-sm text-gray-500 mt-1">ご不明な点やお困りのことがあればお気軽にご連絡ください。</p>
    </div>

    {{-- よくある質問ショートカット --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 mb-6">
        @foreach([
            ['icon'=>'🛒','label'=>'購入について'],
            ['icon'=>'📦','label'=>'出品について'],
            ['icon'=>'🚚','label'=>'配送について'],
            ['icon'=>'💳','label'=>'支払いについて'],
            ['icon'=>'👤','label'=>'アカウント'],
            ['icon'=>'⚠️','label'=>'トラブル対応'],
        ] as $faq)
            <div class="bg-white border border-gray-200 rounded-xl px-3 py-3 text-center text-sm text-gray-600 hover:border-red-300 hover:text-red-500 transition cursor-default">
                <span class="text-lg block mb-0.5">{{ $faq['icon'] }}</span>
                {{ $faq['label'] }}
            </div>
        @endforeach
    </div>

    {{-- フォームカード --}}
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-6">
        <h2 class="text-base font-bold text-gray-800 mb-4 pb-3 border-b border-gray-100">
            フォームから送る
        </h2>

        <form method="POST" action="{{ route('contact.store') }}" class="space-y-4">
            @csrf

            {{-- お名前 --}}
            <div>
                <label class="furima-label" for="name">
                    お名前 <span class="text-red-500 text-xs">*</span>
                </label>
                <input type="text" id="name" name="name"
                       value="{{ old('name', Auth::user()?->name) }}"
                       placeholder="山田 太郎"
                       class="furima-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
                       maxlength="100" required>
                @error('name')
                    <p class="furima-error">{{ $message }}</p>
                @enderror
            </div>

            {{-- メールアドレス --}}
            <div>
                <label class="furima-label" for="email">
                    メールアドレス <span class="text-red-500 text-xs">*</span>
                </label>
                <input type="email" id="email" name="email"
                       value="{{ old('email', Auth::user()?->email) }}"
                       placeholder="example@email.com"
                       class="furima-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
                       maxlength="255" required>
                @error('email')
                    <p class="furima-error">{{ $message }}</p>
                @enderror
            </div>

            {{-- お問い合わせ種別 --}}
            <div>
                <label class="furima-label" for="category">
                    お問い合わせ種別 <span class="text-red-500 text-xs">*</span>
                </label>
                <select id="category" name="category"
                        class="furima-select {{ $errors->has('category') ? 'is-invalid' : '' }}"
                        required>
                    <option value="">選択してください</option>
                    @foreach(\App\Models\Contact::$categories as $key => $label)
                        <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('category')
                    <p class="furima-error">{{ $message }}</p>
                @enderror
            </div>

            {{-- お問い合わせ内容 --}}
            <div>
                <label class="furima-label" for="message">
                    お問い合わせ内容 <span class="text-red-500 text-xs">*</span>
                </label>
                <textarea id="message" name="message"
                          class="furima-textarea {{ $errors->has('message') ? 'is-invalid' : '' }}"
                          placeholder="詳しい状況や質問内容をご記入ください（10〜2000文字）"
                          rows="6" maxlength="2000" required>{{ old('message') }}</textarea>
                @error('message')
                    <p class="furima-error">{{ $message }}</p>
                @enderror
                <p class="text-xs text-gray-400 mt-1">10文字以上2000文字以内</p>
            </div>

            {{-- 送信ボタン --}}
            <div class="pt-2">
                <button type="submit"
                        class="w-full bg-red-500 hover:bg-red-600 text-white font-bold py-3 rounded-xl transition text-sm">
                    送信する
                </button>
            </div>
        </form>
    </div>

    {{-- 補足情報 --}}
    <div class="mt-6 bg-gray-50 rounded-xl p-4 text-sm text-gray-500 space-y-1">
        <p class="font-medium text-gray-600">ご回答について</p>
        <p>・受付後、<span class="font-medium text-gray-700">3営業日以内</span>にご登録のメールアドレスへご返信します。</p>
        <p>・内容によってはお時間をいただく場合があります。</p>
        <p>・営業時間：平日 10:00〜18:00（土日祝休み）</p>
    </div>

</div>
</x-app-layout>
