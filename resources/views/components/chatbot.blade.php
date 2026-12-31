<div x-data="chatbot()" x-init="init()" @keydown.escape.window="open = false" class="fixed bottom-6 right-6 z-50">

    <!-- Floating Button -->
    <button @click="open = !open"
        aria-label="Toggle support chat"
        class="w-14 h-14 bg-white border border-gray-200 rounded-full flex items-center justify-center shadow-lg hover:shadow-xl hover:bg-gray-50 active:scale-[0.97] transition-[transform,box-shadow,background-color] duration-150 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#155386]/40">

        <!-- Konstructo Chat Icon -->
        <svg xmlns="http://www.w3.org/2000/svg"
            class="w-6 h-6 text-[#155386]"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor">

            <path stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.9 9.9 0 01-4-.8L3 20l1.2-3.2A7.7 7.7 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
        </svg>

    </button>

    <!-- Chat Window -->
    <div x-show="open"
        x-cloak
        style="display: none;"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-out duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-1"
        class="origin-bottom-right absolute bottom-16 right-0 w-[calc(100vw-3rem)] sm:w-96 max-h-[calc(100vh-7rem)] flex flex-col bg-white rounded-2xl shadow-lg border border-gray-200/80 overflow-hidden">
        
        <!-- Header -->
        <div class="flex items-center justify-between px-4 py-3 border-b border-[#155386]/20 bg-[#155386] shrink-0">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 bg-emerald-400 rounded-full"></span>
                <h3 class="font-semibold text-white text-sm">
                    Konstructo Support
                </h3>
            </div>
            <button @click="open = false"
                aria-label="Close support chat"
                class="text-white/80 hover:text-white active:scale-[0.97] transition-[color,transform] duration-150 ease-out rounded-lg p-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/40">
                <svg xmlns="http://www.w3.org/2000/svg"
                    class="w-5 h-5"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor">
                    <path stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Chat Messages Area -->
        <div class="flex-1 min-h-0 h-80 max-h-96 overflow-y-auto p-4 space-y-3" x-ref="messagesContainer">
            <template x-for="(message, index) in messages" :key="index">
                <div class="flex" :class="{'justify-end': message.role === 'user', 'justify-start': message.role === 'assistant'}">
                    <div 
                        class="max-w-xs px-4 py-2 rounded-xl shadow-sm"
                        :class="{
                            'bg-[#155386] text-white rounded-br-none': message.role === 'user',
                            'bg-gray-100 text-gray-800 rounded-bl-none': message.role === 'assistant'
                        }"
                    >
                        <div class="text-sm whitespace-pre-wrap break-words" x-html="formatMessage(message.content)"></div>
                        <span class="text-xs opacity-70 mt-1 block tabular-nums" x-text="formatTime(message.timestamp)"></span>
                    </div>
                </div>
            </template>
            
            <!-- Typing Indicator -->
            <div x-show="isTyping" x-cloak style="display: none;" class="flex justify-start">
                <div class="bg-gray-100 text-gray-800 px-4 py-3 rounded-xl rounded-bl-none">
                    <div class="flex space-x-1">
                        <div class="w-2 h-2 bg-gray-500 rounded-full animate-bounce" style="animation-delay: 0s"></div>
                        <div class="w-2 h-2 bg-gray-500 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
                        <div class="w-2 h-2 bg-gray-500 rounded-full animate-bounce" style="animation-delay: 0.4s"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Suggested Questions (shown before user sends first message) -->
        <div x-show="messages.filter(m => m.role === 'user').length === 0" class="px-4 pb-4 shrink-0">
            <p class="text-xs text-gray-500 mb-2">Suggested questions:</p>
            <div class="space-y-2">
                <template x-for="question in suggestedQuestions" :key="question">
                    <button
                        type="button"
                        @click="useSuggestedQuestion(question)"
                        class="w-full text-left border border-gray-200 rounded-lg px-3 py-2 text-sm text-gray-700 hover:border-[#155386]/40 hover:bg-gray-50 active:scale-[0.98] transition-colors duration-150 flex justify-between items-center group">
                        <span x-text="question"></span>
                        <span class="opacity-0 group-hover:opacity-100 transition-opacity duration-150 text-[#155386]">↑</span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Chat Input -->
        <div class="border-t border-gray-100 p-3 shrink-0">
            <form @submit.prevent="sendMessage()" class="flex gap-2">
                <input
                    type="text"
                    x-model="newMessage"
                    placeholder="Type your message"
                    class="flex-1 px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#155386]/40 focus:border-[#155386]"
                    :disabled="isTyping"
                >
                <button
                    type="submit"
                    aria-label="Send message"
                    class="bg-[#155386] hover:bg-[#1F363D] active:scale-[0.97] text-white px-4 py-2 rounded-lg transition-[background-color,transform,opacity] duration-150 ease-out disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled="!newMessage.trim() || isTyping"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function chatbot() {
    return {
        open: false,
        messages: [],
        newMessage: '',
        isTyping: false,
        conversationId: null,
        suggestedQuestions: [
            'What are the requirements for building permit?',
            'Where to secure building permit?',
            'How much are the fees?',
            'What is the registration process?',
            'What documents do I need to submit?'
        ],

        init() {
            // Clear chat on every page load/refresh
            this.clearChat();
        },

        clearChat() {
            // Clear all messages
            this.messages = [];
            this.conversationId = null;
            
            // Remove from localStorage
            localStorage.removeItem('chat_conversation');
            
            // Add welcome message
            this.addWelcomeMessage();
            
            console.log('Chat cleared');
        },

        addWelcomeMessage() {
            this.messages.push({
                role: 'assistant',
                content: 'Hi there. How can I help with your building permit today?',
                timestamp: new Date().toISOString()
            });
        },

        formatTime(timestamp) {
            const date = new Date(timestamp);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        },

        formatMessage(content) {
            if (!content) return '';
            
            // First, escape HTML to prevent XSS
            let formatted = this.escapeHtml(content);
            
            // Convert line breaks to <br> tags
            formatted = formatted.replace(/\n/g, '<br>');
            
            // Convert numbered lists (1., 2., 3., etc.)
            formatted = formatted.replace(/(\d+\.\s+)([^<]+)/g, '<span class="font-bold text-blue-600">$1</span>$2');
            
            // Convert bullet points (lines starting with - or •)
            formatted = formatted.replace(/^[-•]\s+(.*?)(?=<br>|$)/gm, '• $1');
            
            // Bold text between ** **
            formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
            
            // Add some styling for sections (all caps followed by colon)
            formatted = formatted.replace(/([A-Z\s]+:)/g, '<span class="font-bold text-blue-700">$1</span>');
            
            return formatted;
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        useSuggestedQuestion(question) {
            this.newMessage = question;
            this.sendMessage();
        },

        async sendMessage() {
            if (!this.newMessage.trim() || this.isTyping) return;

            // Add user message
            const userMessage = {
                role: 'user',
                content: this.newMessage,
                timestamp: new Date().toISOString()
            };
            
            this.messages.push(userMessage);
            const messageText = this.newMessage;
            this.newMessage = '';
            this.isTyping = true;

            // Scroll to bottom
            this.$nextTick(() => {
                const container = this.$refs.messagesContainer;
                container.scrollTop = container.scrollHeight;
            });

            try {
                // Get CSRF token
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                
                if (!token) {
                    console.error('CSRF token not found');
                    throw new Error('CSRF token not found');
                }

                // Send to server
                const response = await fetch('/api/chat/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        message: messageText,
                        conversation_id: this.conversationId
                    })
                });

                if (!response.ok) {
                    const errorData = await response.json().catch(() => ({}));
                    console.error('Server error:', {
                        status: response.status,
                        statusText: response.statusText,
                        data: errorData
                    });
                    throw new Error(`Server error: ${response.status}`);
                }

                const data = await response.json();
                
                if (data.success) {
                    // Save conversation ID
                    if (data.conversation_id) {
                        this.conversationId = data.conversation_id;
                    }

                    // Add assistant message
                    this.messages.push({
                        role: 'assistant',
                        content: data.response || 'I received your message but could not generate a response.',
                        timestamp: new Date().toISOString()
                    });

                    // Don't save to localStorage anymore since we clear on refresh
                } else {
                    throw new Error(data.error || 'Unknown error occurred');
                }

            } catch (error) {
                console.error('Fetch error:', error);
                
                // Add error message
                this.messages.push({
                    role: 'assistant',
                    content: 'I apologize, but I\'m having trouble connecting right now. Please try again later or contact our support team at konstructo@gmail.com.',
                    timestamp: new Date().toISOString()
                });
            } finally {
                this.isTyping = false;
                
                // Scroll to bottom
                this.$nextTick(() => {
                    const container = this.$refs.messagesContainer;
                    container.scrollTop = container.scrollHeight;
                });
            }
        }
    }
}
</script>
@endpush