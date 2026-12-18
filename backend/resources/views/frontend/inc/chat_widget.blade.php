@if ((int) get_setting('ai_chatbot_activation', 1) === 1)
@php
    $chatbot_status = get_setting('chatbot_status');
    $chatbot_messenger_link = get_setting('chatbot_messenger_link');
    $chatbot_whatsapp_number = get_setting('chatbot_whatsapp_number') ?: get_setting('whatsapp_link') ?: get_setting('contact_phone');
    $chatbot_whatsapp_clean = null;
    if ($chatbot_whatsapp_number != null && trim((string) $chatbot_whatsapp_number) !== '') {
        $waRaw = trim((string) $chatbot_whatsapp_number);
        if (\Illuminate\Support\Str::startsWith($waRaw, ['http://', 'https://'])) {
            $chatbot_whatsapp_clean = $waRaw;
        } else {
            $waDigits = preg_replace('/[^0-9]/', '', $waRaw);
            if ($waDigits !== '') {
                $chatbot_whatsapp_clean = 'https://wa.me/' . (\Illuminate\Support\Str::startsWith($waDigits, '0') ? '88' . $waDigits : $waDigits);
            }
        }
    }
    $has_messenger = ($chatbot_messenger_link != null && trim((string) $chatbot_messenger_link) !== '');
    $has_whatsapp = ($chatbot_whatsapp_clean != null);
@endphp

@if (($chatbot_status == 1 || $has_whatsapp || $has_messenger) && ($has_messenger || $has_whatsapp))
    <div class="chatbot-widget chatbot-fab-stack" id="chatbotWidget">
        @if ($has_messenger)
            <a href="{{ $chatbot_messenger_link }}" target="_blank" rel="noopener" class="chatbot-fab chatbot-fab-messenger" aria-label="{{ translate('Chat on Messenger') }}" title="{{ translate('Messenger') }}">
                <svg viewBox="0 0 48 48" width="52" height="52" aria-hidden="true">
                    <circle cx="24" cy="24" r="24" fill="#0084FF"/>
                    <path d="M24 10C15.716 10 9 16.21 9 23.868c0 4.365 2.18 8.257 5.588 10.802V40l5.098-2.8c1.36.377 2.804.58 4.314.58 8.284 0 15-6.21 15-13.868C39 16.21 32.284 10 24 10z" fill="#0084FF"/>
                    <path d="M24 9.5c-8.56 0-15.5 6.423-15.5 14.345 0 4.513 2.253 8.537 5.775 11.167V40.5l5.268-2.893c1.406.39 2.9.6 4.457.6 8.56 0 15.5-6.422 15.5-14.344C39.5 15.923 32.56 9.5 24 9.5z" fill="#0084FF"/>
                    <path d="M15.1 28.1l5.68-8.98a1.4 1.4 0 0 1 2.02-.37l3.94 2.96a1 1 0 0 0 1.2 0l5.3-4.02c.7-.53 1.62.29 1.15 1.03l-5.68 8.98a1.4 1.4 0 0 1-2.02.37l-3.94-2.96a1 1 0 0 0-1.2 0l-5.3 4.02c-.7.53-1.62-.29-1.15-1.03z" fill="#ffffff"/>
                </svg>
            </a>
        @endif

        @if ($has_whatsapp)
            <a href="{{ $chatbot_whatsapp_clean }}" target="_blank" rel="noopener" class="chatbot-fab chatbot-fab-whatsapp" aria-label="{{ translate('Chat on WhatsApp') }}" title="{{ translate('WhatsApp') }}">
                <svg viewBox="0 0 48 48" width="52" height="52" aria-hidden="true">
                    <defs>
                        <linearGradient id="waBizGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stop-color="#38ec6f"/>
                            <stop offset="100%" stop-color="#17c34b"/>
                        </linearGradient>
                    </defs>
                    <circle cx="24" cy="24" r="24" fill="url(#waBizGrad)"/>
                    <path d="M24.2 10.2c-7.5 0-13.6 6.08-13.6 13.55 0 2.68.78 5.18 2.13 7.29L11.2 37.5l6.65-1.74a13.56 13.56 0 0 0 6.35 1.58c7.5 0 13.6-6.08 13.6-13.55 0-7.48-6.1-13.59-13.6-13.59zm0 24.4c-2.1 0-4.05-.6-5.71-1.63l-.41-.25-3.95 1.03 1.05-3.84-.27-.42a10.77 10.77 0 0 1-1.66-5.74c0-5.98 4.91-10.85 10.95-10.85s10.95 4.87 10.95 10.85c0 5.99-4.91 10.85-10.95 10.85z" fill="#ffffff"/>
                    <path d="M20.3 17.5h4.35c2.28 0 3.72 1.08 3.72 2.9 0 1.28-.68 2.2-1.82 2.58 1.38.35 2.24 1.36 2.24 2.86 0 2.02-1.56 3.26-4.04 3.26H20.3V17.5zm2.5 4.65h1.68c.96 0 1.52-.46 1.52-1.24 0-.77-.56-1.21-1.52-1.21H22.8v2.45zm0 4.75h1.84c1.08 0 1.72-.48 1.72-1.34 0-.86-.64-1.35-1.72-1.35H22.8v2.69z" fill="#ffffff"/>
                </svg>
            </a>
        @endif
    </div>
@endif

{{-- Tawk.to AI Chatbot Integration --}}
@if (get_setting('tawk_status') == 1)
    @php
        $tawk_property_id = trim((string) get_setting('tawk_property_id'));
        $tawk_widget_id = trim((string) get_setting('tawk_widget_id')) ?: 'default';
        $tawk_embed_code = get_setting('tawk_embed_code');
    @endphp

    @if (!empty($tawk_embed_code))
        {!! $tawk_embed_code !!}
    @elseif (!empty($tawk_property_id))
        <!-- Start of Tawk.to Live / AI Chatbot Script -->
        <script type="text/javascript">
            var Tawk_API = Tawk_API || {}, Tawk_LoadStart = new Date();
            (function(){
                var s1 = document.createElement("script"), s0 = document.getElementsByTagName("script")[0];
                s1.async = true;
                s1.src = 'https://embed.tawk.to/{{ $tawk_property_id }}/{{ $tawk_widget_id }}';
                s1.charset = 'UTF-8';
                s1.setAttribute('crossorigin', '*');
                s0.parentNode.insertBefore(s1, s0);
            })();
        </script>
        <!-- End of Tawk.to Live / AI Chatbot Script -->
    @endif
@endif
@endif
