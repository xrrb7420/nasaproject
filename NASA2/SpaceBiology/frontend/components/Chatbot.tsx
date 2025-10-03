import React from 'react';

type Message = { role: 'user' | 'assistant'; content: string };

type Props = {
    messages: Message[];
    isTyping?: boolean;
    onAsk: (q: string) => void;
};

const AssistantAvatar = () => (
    <div className="h-8 w-8 rounded-full bg-neutral-100 flex items-center justify-center shadow-sm">
        <span role="img" aria-label="astronaut">🤖</span>
    </div>
);

const UserAvatar = () => (
    <div className="h-8 w-8 rounded-full bg-primary text-white flex items-center justify-center shadow-sm">
        <span>👤</span>
    </div>
);

export const Chatbot: React.FC<Props> = ({ messages, isTyping, onAsk }) => {
    const [open, setOpen] = React.useState(true);
    const [q, setQ] = React.useState('');

    const listRef = React.useRef<HTMLDivElement>(null);
    React.useEffect(() => {
        listRef.current?.scrollTo({ top: listRef.current.scrollHeight });
    }, [messages, isTyping]);

    return (
        <>
            <button
                className="fixed bottom-6 right-6 rounded-full h-14 w-14 bg-primary text-white shadow-lg"
                aria-label="Toggle chatbot"
                onClick={() => setOpen(v => !v)}
            >
                💬
            </button>
            {open && (
                <section className="fixed bottom-6 right-6 w-[420px] max-w-[95vw]">
                    <div className="bg-white/90 backdrop-blur-md rounded-2xl shadow-md border overflow-hidden">
                        <div className="p-4 pb-2 font-medium text-neutral-800">Hello, How can I help you?</div>
                        <div ref={listRef} className="px-4 pt-2 h-80 overflow-auto space-y-4" aria-live="polite">
                            {messages.map((m, i) => (
                                <div key={i} className={`flex items-start gap-2 ${m.role === 'user' ? 'justify-end' : ''}`}>
                                    {m.role === 'assistant' && <AssistantAvatar />}
                                    <div className={`${m.role === 'user' ? 'bg-primary text-white rounded-2xl rounded-br-sm' : 'bg-neutral-100 text-neutral-900 rounded-2xl rounded-bl-sm'} px-3 py-2 max-w-[75%] shadow-sm`}>{m.content}</div>
                                    {m.role === 'user' && <UserAvatar />}
                                </div>
                            ))}
                            {isTyping && (
                                <div className="flex items-start gap-2">
                                    <AssistantAvatar />
                                    <div className="bg-neutral-100 text-neutral-900 rounded-2xl rounded-bl-sm px-3 py-2 shadow-sm">
                                        <span className="inline-flex gap-1">●<span className="opacity-60">●</span><span className="opacity-40">●</span></span>
                                    </div>
                                </div>
                            )}
                        </div>
                        <form className="p-3 flex items-center gap-2" onSubmit={(e) => { e.preventDefault(); if (!q.trim()) return; onAsk(q); setQ(''); }}>
                            <div className="flex-1 bg-neutral-900 text-neutral-100 rounded-full px-4 py-2">
                                <input
                                    className="bg-transparent w-full outline-none placeholder:text-neutral-400"
                                    placeholder="Type your message..."
                                    value={q}
                                    onChange={(e) => setQ(e.currentTarget.value)}
                                    aria-label="Message input"
                                />
                            </div>
                            <button type="submit" className="h-10 w-10 rounded-full bg-primary text-white flex items-center justify-center shadow-md" aria-label="Send message">
                                ➤
                            </button>
                            <button type="button" className="h-10 w-10 rounded-full bg-primary text-white/90 flex items-center justify-center shadow-md" aria-label="Voice input">
                                🎤
                            </button>
                        </form>
                    </div>
                </section>
            )}
        </>
    );
};

export default Chatbot;


