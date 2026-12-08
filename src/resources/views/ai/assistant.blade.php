<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('AI Assistant') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    {{ __('Chat with your accounting data using a local Ollama model.') }}
                </p>
            </div>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-200">
                    {{ __('Model:') }}&nbsp;<span class="font-mono">{{ $model }}</span>
                </span>
                <form method="POST" action="{{ route('ai.assistant.clear') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                        {{ __('New chat') }}
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="w-full px-3 sm:px-5 lg:px-6">
            <div class="flex h-[calc(100vh-9.5rem)] min-h-[32rem] flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
                <!-- Chat messages -->
                <div id="chat-messages" class="flex-1 overflow-y-auto px-4 py-6 sm:px-6">
                    <div id="chat-empty" class="mx-auto flex h-full max-w-3xl flex-col items-center justify-center text-center {{ count($messages) === 0 ? '' : 'hidden' }}">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-indigo-100 text-indigo-600 ring-8 ring-indigo-50">
                            <svg class="block h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                            </svg>
                        </div>
                        <h3 class="mt-4 text-lg font-semibold text-gray-900">{{ __('How can I help with your books?') }}</h3>
                        <p class="mt-2 text-sm text-gray-500">
                            {{ __('I can answer questions using a live snapshot of your accounting data (revenue, expenses, profit, cash, invoices, journals).') }}
                        </p>

                        <div class="mt-6 grid w-full gap-3 sm:grid-cols-2">
                            @foreach ([
                                'What is my net profit this month?',
                                'How many invoices are outstanding?',
                                'Summarize my cash position.',
                                'Give me a quick overview of my books.',
                            ] as $suggestion)
                                <button type="button" data-suggestion="{{ $suggestion }}" class="suggestion-btn w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-left text-sm text-gray-700 hover:bg-gray-100 hover:border-gray-300">
                                    {{ __($suggestion) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div id="chat-thread" class="w-full space-y-6 {{ count($messages) === 0 ? 'hidden' : '' }}">
                        @foreach ($messages as $message)
                            @if (($message['role'] ?? '') === 'user')
                                <div class="flex justify-end">
                                    <div class="max-w-[85%] rounded-2xl rounded-br-md bg-indigo-600 px-4 py-3 text-sm leading-6 text-white shadow-sm">
                                        <div class="whitespace-pre-wrap">{{ $message['content'] ?? '' }}</div>
                                    </div>
                                </div>
                            @else
                                <div class="flex items-start gap-3">
                                    <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600 ring-1 ring-gray-200">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                        </svg>
                                    </div>
                                    <div class="max-w-[85%]">
                                        <div class="rounded-2xl rounded-tl-md px-4 py-3 text-sm leading-6 shadow-sm ring-1 {{ !empty($message['error']) ? 'bg-red-50 text-red-800 ring-red-200' : 'bg-gray-50 text-gray-800 ring-gray-200' }}">
                                            <div class="whitespace-pre-wrap">{{ $message['content'] ?? '' }}</div>
                                        </div>
                                        <p class="mt-1 px-1 text-[11px] text-gray-400">
                                            {{ !empty($message['error']) ? __('Error') : __('Local AI') }}
                                            @if (!empty($message['model']))
                                                &middot; <span class="font-mono">{{ $message['model'] }}</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>

                <!-- Composer -->
                <div class="border-t border-gray-200 bg-white px-4 py-4 sm:px-6">
                    <form method="POST" action="{{ route('ai.assistant.ask') }}" id="ai-chat-form">
                        @csrf
                        <div class="flex items-end gap-3">
                            <div class="min-w-0 flex-1">
                                <label for="question" class="sr-only">{{ __('Message') }}</label>
                                <textarea
                                    id="question"
                                    name="question"
                                    rows="1"
                                    maxlength="1000"
                                    required
                                    class="block w-full resize-none rounded-xl border-gray-300 px-4 py-3 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    placeholder="{{ __('Ask about your invoices, profit, cash, expenses...') }}"
                                >{{ old('question') }}</textarea>
                                <x-input-error :messages="$errors->get('question')" class="mt-2" />
                            </div>
                            <button type="submit" id="ai-send-btn" class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-full bg-indigo-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50" aria-label="{{ __('Send message') }}" title="{{ __('Send (Enter)') }}">
                                <svg id="ai-send-icon" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                                </svg>
                                <svg id="ai-loading-icon" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <span id="ai-send-label">{{ __('Send') }}</span>
                            </button>
                        </div>
                        <p class="mt-2 text-center text-[11px] text-gray-400">
                            {{ __('Local AI (:model). Answers are based on your accounting snapshot — verify important numbers in Reports.', ['model' => $model]) }}
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const messages = document.getElementById('chat-messages');
            const thread = document.getElementById('chat-thread');
            const empty = document.getElementById('chat-empty');
            const form = document.getElementById('ai-chat-form');
            const input = document.getElementById('question');
            const button = document.getElementById('ai-send-btn');
            const sendIcon = document.getElementById('ai-send-icon');
            const loadingIcon = document.getElementById('ai-loading-icon');
            const sendLabel = document.getElementById('ai-send-label');

            function scrollToBottom() {
                if (messages) messages.scrollTop = messages.scrollHeight;
            }

            function escapeHtml(text) {
                return String(text)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function showThread() {
                if (empty) empty.classList.add('hidden');
                if (thread) thread.classList.remove('hidden');
            }

            function appendUserMessage(text) {
                showThread();
                const wrap = document.createElement('div');
                wrap.className = 'flex justify-end';
                wrap.innerHTML = '<div class="max-w-[85%] rounded-2xl rounded-br-md bg-indigo-600 px-4 py-3 text-sm leading-6 text-white shadow-sm"><div class="whitespace-pre-wrap"></div></div>';
                wrap.querySelector('.whitespace-pre-wrap').textContent = text;
                thread.appendChild(wrap);
                scrollToBottom();
            }

            function appendAssistantMessage(text, isError, model) {
                showThread();
                const wrap = document.createElement('div');
                wrap.className = 'flex items-start gap-3';
                const bubbleClass = isError
                    ? 'bg-red-50 text-red-800 ring-red-200'
                    : 'bg-gray-50 text-gray-800 ring-gray-200';
                const meta = isError ? 'Error' : ('Local AI' + (model ? ' · ' + model : ''));
                wrap.innerHTML = ''
                    + '<div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600 ring-1 ring-gray-200">'
                    + '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" /></svg>'
                    + '</div>'
                    + '<div class="max-w-[85%]">'
                    + '<div class="rounded-2xl rounded-tl-md px-4 py-3 text-sm leading-6 shadow-sm ring-1 ' + bubbleClass + '"><div class="whitespace-pre-wrap"></div></div>'
                    + '<p class="mt-1 px-1 text-[11px] text-gray-400"></p>'
                    + '</div>';
                wrap.querySelector('.whitespace-pre-wrap').textContent = text;
                wrap.querySelector('p').textContent = meta;
                thread.appendChild(wrap);
                scrollToBottom();
                return wrap;
            }

            function appendThinking() {
                showThread();
                const wrap = document.createElement('div');
                wrap.id = 'ai-thinking';
                wrap.className = 'flex items-start gap-3';
                wrap.innerHTML = ''
                    + '<div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600 ring-1 ring-gray-200">'
                    + '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" /></svg>'
                    + '</div>'
                    + '<div class="max-w-[85%]">'
                    + '<div class="rounded-2xl rounded-tl-md bg-gray-50 px-4 py-3 text-sm leading-6 text-gray-500 shadow-sm ring-1 ring-gray-200">'
                    + '<span class="inline-flex items-center gap-1"><span class="animate-pulse">Thinking</span><span class="animate-bounce">.</span><span class="animate-bounce [animation-delay:150ms]">.</span><span class="animate-bounce [animation-delay:300ms]">.</span></span>'
                    + '</div></div>';
                thread.appendChild(wrap);
                scrollToBottom();
                return wrap;
            }

            function setLoading(loading) {
                if (button) button.disabled = loading;
                if (input) input.disabled = loading;
                if (sendIcon) sendIcon.classList.toggle('hidden', loading);
                if (loadingIcon) loadingIcon.classList.toggle('hidden', !loading);
                if (sendLabel) sendLabel.textContent = loading ? '{{ __('Thinking...') }}' : '{{ __('Send') }}';
            }

            async function sendQuestion(question) {
                const text = question.trim();
                if (!text || !form) return;

                appendUserMessage(text);
                input.value = '';
                input.style.height = 'auto';
                setLoading(true);
                const thinking = appendThinking();

                try {
                    const formData = new FormData(form);
                    formData.set('question', text);
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });

                    const data = await response.json().catch(() => null);
                    thinking.remove();

                    if (data && data.message) {
                        appendAssistantMessage(data.message.content || 'No response.', !!data.message.error, data.message.model || null);
                    } else if (!response.ok) {
                        appendAssistantMessage('The AI request failed. Please try again.', true, null);
                    } else {
                        appendAssistantMessage('Unexpected response from the server.', true, null);
                    }
                } catch (e) {
                    thinking.remove();
                    appendAssistantMessage('Could not reach the server. Please try again.', true, null);
                } finally {
                    setLoading(false);
                    input.focus();
                    scrollToBottom();
                }
            }

            if (form && input && button) {
                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    sendQuestion(input.value);
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        sendQuestion(input.value);
                    }
                });

                input.addEventListener('input', function () {
                    this.style.height = 'auto';
                    this.style.height = Math.min(this.scrollHeight, 160) + 'px';
                });
            }

            document.querySelectorAll('.suggestion-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    sendQuestion(btn.getAttribute('data-suggestion') || '');
                });
            });

            scrollToBottom();
        })();
    </script>
    @endpush
</x-app-layout>
