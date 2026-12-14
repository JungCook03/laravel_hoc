@auth
    <div x-data="{
        open: false,
        input: '',
        loading: false,
        historyLoaded: false,
        startNewConversation: false,
        greeting: { sender: 'bot', text: {{ Js::from('Xin chào '.auth()->user()->name.'! Mình có thể giúp gì cho bạn hôm nay?') }} },
        messages: [],
        init() {
            this.messages = [this.greeting];
            this.$watch('open', (isOpen) => { if (isOpen) this.loadHistory(); });
        },
        async loadHistory() {
            if (this.historyLoaded) return;
            this.historyLoaded = true;

            try {
                const res = await fetch('{{ route('chatbot.history') }}', { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (data.messages?.length) {
                    this.messages = [this.greeting, ...data.messages];
                    this.$nextTick(() => this.scrollToBottom());
                }
            } catch (e) {}
        },
        newConversation() {
            this.messages = [this.greeting];
            this.startNewConversation = true;
        },
        async sendMessage(text = null) {
            const msg = (text ?? this.input).trim();
            if (!msg || this.loading) return;

            this.messages.push({ sender: 'user', text: msg });
            if (!text) this.input = '';
            this.loading = true;
            this.$nextTick(() => this.scrollToBottom());

            try {
                const res = await fetch('{{ route('chatbot.ask') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').getAttribute('content')
                    },
                    body: JSON.stringify({ message: msg, new_conversation: this.startNewConversation })
                });

                if (res.status === 429) {
                    this.messages.push({ sender: 'bot', text: 'Bạn gửi hơi nhanh, chờ khoảng 1 phút rồi hỏi tiếp nhé.' });
                    return;
                }

                const data = await res.json();

                if (res.status === 422) {
                    this.messages.push({ sender: 'bot', text: data.errors?.message?.[0] || 'Tin nhắn không hợp lệ.' });
                    return;
                }

                this.startNewConversation = false;
                this.messages.push({ sender: 'bot', text: data.reply || 'Xin lỗi, mình chưa hiểu ý bạn.' });
            } catch (e) {
                this.messages.push({ sender: 'bot', text: 'Có lỗi kết nối, vui lòng thử lại sau.' });
            } finally {
                this.loading = false;
                this.$nextTick(() => this.scrollToBottom());
            }
        },
        scrollToBottom() {
            const box = this.$refs.chatBody;
            if (box) box.scrollTop = box.scrollHeight;
        }
    }" class="fixed bottom-5 right-5 z-50">

        {{-- Cửa sổ chat --}}
        <div x-show="open" x-transition
            style="display: none;"
            class="mb-3 flex h-[430px] w-[340px] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-900">
            {{-- Header --}}
            <div class="flex items-center justify-between bg-brand-500 px-4 py-3 text-white">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white/20 text-xs font-bold">AI</span>
                    <div>
                        <p class="text-sm font-semibold">Hỗ trợ khách hàng</p>
                        <p class="text-[11px] text-white/80">Trả lời tự động 24/7</p>
                    </div>
                </div>
                <div class="flex items-center gap-1">
                    <button type="button" @click="newConversation()" title="Cuộc trò chuyện mới"
                        class="rounded-lg px-2 py-1 text-xs text-white/80 hover:bg-white/10 hover:text-white">
                        + Mới
                    </button>
                    <button type="button" @click="open = false" class="rounded-lg p-1 text-white/80 hover:bg-white/10 hover:text-white">
                        ✕
                    </button>
                </div>
            </div>

            {{-- Danh sách tin nhắn --}}
            <div x-ref="chatBody" class="flex-1 space-y-3 overflow-y-auto p-4 text-sm">
                <template x-for="(m, idx) in messages" :key="idx">
                    <div :class="m.sender === 'user' ? 'flex justify-end' : 'flex justify-start'">
                        <div :class="m.sender === 'user'
                            ? 'max-w-[80%] rounded-2xl rounded-br-sm bg-brand-500 px-3.5 py-2 text-white whitespace-pre-line'
                            : 'max-w-[85%] rounded-2xl rounded-bl-sm bg-gray-100 px-3.5 py-2 text-gray-800 dark:bg-gray-800 dark:text-gray-200 whitespace-pre-line'"
                            x-text="m.text"></div>
                    </div>
                </template>
                <div x-show="loading" class="text-xs italic text-gray-400">Đang trả lời...</div>
            </div>

            {{-- Gợi ý nhanh --}}
            <div class="flex flex-wrap gap-1.5 border-t border-gray-100 px-3 py-2 dark:border-gray-800">
                <button type="button" @click="sendMessage('Xem sản phẩm')"
                    class="rounded-full border border-gray-200 px-2.5 py-1 text-xs text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                    Xem sản phẩm
                </button>
                <button type="button" @click="sendMessage('Kiểm tra đơn hàng')"
                    class="rounded-full border border-gray-200 px-2.5 py-1 text-xs text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                    Đơn hàng của tôi
                </button>
                <button type="button" @click="sendMessage('Hướng dẫn thanh toán')"
                    class="rounded-full border border-gray-200 px-2.5 py-1 text-xs text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                    Thanh toán
                </button>
            </div>

            {{-- Ô nhập --}}
            <form @submit.prevent="sendMessage()" class="flex items-center gap-2 border-t border-gray-200 p-3 dark:border-gray-800">
                <input type="text" x-model="input" placeholder="Nhập câu hỏi..." maxlength="500"
                    class="h-9 flex-1 rounded-lg border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:outline-hidden dark:border-gray-700 dark:text-white/90" />
                <button type="submit" :disabled="loading"
                    class="bg-brand-500 hover:bg-brand-600 h-9 rounded-lg px-3.5 text-sm font-medium text-white transition disabled:opacity-50">
                    Gửi
                </button>
            </form>
        </div>

        {{-- Nút bật/tắt chat --}}
        <button type="button" @click="open = !open"
            class="bg-brand-500 hover:bg-brand-600 ml-auto flex h-13 w-13 items-center justify-center rounded-full text-white shadow-lg transition">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
            </svg>
        </button>
    </div>
@endauth
