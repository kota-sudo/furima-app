<x-app-layout>
    <div class="max-w-2xl mx-auto" x-data="realtimeMessages({{ $purchase->id }}, {{ auth()->id() }})">
        <!-- ヘッダー -->
        <div class="flex items-center gap-4 mb-4">
            <a href="{{ route('purchases.show', $purchase) }}" class="text-gray-400 hover:text-red-500">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex items-center gap-3 flex-1">
                <img src="{{ $purchase->item->mainImageUrl() }}" alt="{{ $purchase->item->name }}" class="w-10 h-10 rounded-lg object-cover">
                <div>
                    <h1 class="font-semibold text-gray-900 text-sm">{{ $purchase->item->name }}</h1>
                    <p class="text-xs text-gray-400">{{ $purchase->item->formattedPrice() }}</p>
                </div>
            </div>
            <!-- ① 接続状態インジケーター -->
            <div class="flex items-center gap-1 text-xs">
                <span :class="connected ? 'bg-green-400' : 'bg-gray-300'" class="w-2 h-2 rounded-full"></span>
                <span :class="connected ? 'text-green-600' : 'text-gray-400'" x-text="connected ? 'オンライン' : '接続中...'"></span>
            </div>
        </div>

        <!-- メッセージエリア -->
        <div class="bg-white rounded-xl shadow-sm mb-4 overflow-hidden">
            <div class="p-4 border-b border-gray-100 bg-gray-50">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">
                        @if($isBuyer)
                            出品者: <span class="font-medium text-gray-700">{{ $purchase->item->user->name }}</span>
                        @else
                            購入者: <span class="font-medium text-gray-700">{{ $purchase->user->name }}</span>
                        @endif
                    </p>
                    @if($isBuyer && !$purchase->review)
                        <a href="{{ route('reviews.create', $purchase) }}" class="text-xs text-yellow-600 border border-yellow-300 px-3 py-1 rounded-full hover:bg-yellow-50 transition">レビューする</a>
                    @endif
                </div>
            </div>

            <div class="p-4 space-y-2 min-h-[300px] max-h-[500px] overflow-y-auto" id="messages-container">
                @forelse($purchase->messages as $message)
                    @if($message->sender_id === auth()->id())
                        <div class="furima-msg-mine">
                            <div>
                                <div class="furima-msg-bubble-mine">{{ $message->body }}</div>
                                <p class="text-xs text-gray-400 text-right mt-0.5">{{ $message->created_at->format('m/d H:i') }}</p>
                            </div>
                        </div>
                    @else
                        <div class="furima-msg-other">
                            <div>
                                <p class="text-xs text-gray-500 mb-0.5">{{ $message->sender->name }}</p>
                                <div class="furima-msg-bubble-other">{{ $message->body }}</div>
                                <p class="text-xs text-gray-400 mt-0.5">{{ $message->created_at->format('m/d H:i') }}</p>
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="flex items-center justify-center py-12 text-gray-400 text-sm" id="empty-msg">
                        まだメッセージはありません。最初のメッセージを送りましょう！
                    </div>
                @endforelse
            </div>
        </div>

        <!-- メッセージ入力（Ajax送信） -->
        <form @submit.prevent="sendMessage" class="flex gap-3">
            @csrf
            <textarea x-model="newMessage" rows="2" placeholder="メッセージを入力..."
                class="furima-textarea flex-1 min-h-[52px] resize-none" required maxlength="1000"
                @keydown.ctrl.enter.prevent="sendMessage"></textarea>
            <button type="submit" :disabled="sending"
                class="bg-red-500 hover:bg-red-600 disabled:opacity-50 text-white px-5 rounded-xl transition flex-shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                </svg>
            </button>
        </form>
        <p class="text-xs text-gray-400 mt-1">Ctrl + Enter でも送信できます</p>
    </div>

    <script>
    function realtimeMessages(purchaseId, myId) {
        return {
            newMessage: '',
            sending: false,
            connected: false,

            init() {
                const container = document.getElementById('messages-container');
                container.scrollTop = container.scrollHeight;

                if (typeof window.Echo === 'undefined') return;

                window.Echo.private(`purchase.${purchaseId}`)
                    .listen('NewMessageSent', (data) => {
                        this.appendMessage(data, false);
                    })
                    .subscribed(() => { this.connected = true; })
                    .error(() => { this.connected = false; });
            },

            async sendMessage() {
                if (!this.newMessage.trim() || this.sending) return;

                this.sending = true;
                const body = this.newMessage;
                this.newMessage = '';

                // 楽観的UI更新（自分のメッセージを即反映）
                this.appendMessage({
                    body,
                    sender_id: myId,
                    sender_name: '',
                    created_at: new Date().toLocaleString('ja-JP', { month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit' }).replace(/\//g, '/'),
                }, true);

                try {
                    await fetch(`/purchases/${purchaseId}/messages`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ body }),
                    });
                } catch(e) {
                    console.error(e);
                } finally {
                    this.sending = false;
                }
            },

            appendMessage(data, isMine) {
                const container = document.getElementById('messages-container');
                const empty = document.getElementById('empty-msg');
                if (empty) empty.remove();

                const html = isMine
                    ? `<div class="furima-msg-mine">
                           <div>
                               <div class="furima-msg-bubble-mine">${this.escHtml(data.body)}</div>
                               <p class="text-xs text-gray-400 text-right mt-0.5">${data.created_at}</p>
                           </div>
                       </div>`
                    : `<div class="furima-msg-other">
                           <div>
                               <p class="text-xs text-gray-500 mb-0.5">${this.escHtml(data.sender_name)}</p>
                               <div class="furima-msg-bubble-other">${this.escHtml(data.body)}</div>
                               <p class="text-xs text-gray-400 mt-0.5">${data.created_at}</p>
                           </div>
                       </div>`;

                container.insertAdjacentHTML('beforeend', html);
                container.scrollTop = container.scrollHeight;
            },

            escHtml(str) {
                return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
            }
        };
    }
    </script>
</x-app-layout>
