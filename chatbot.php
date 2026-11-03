<?php
// MGU Library Chatbot Widget - Compact Bottom Layout
// Include this file at the bottom of your main layout file, e.g., <?php include 'chatbot.php'; ? >
?>

<style>
    /* --- MGU Theme Variables --- */
    :root {
        --mgu-gold: #d4af37;
        --mgu-gold-light: #f0b90b;
        --mgu-brown: #2B1A14;
        --mgu-white: #ffffff;
        --mgu-bg-light: #f9f9f9;
        --mgu-text: #333333;
        --mgu-eye-glow: rgba(0, 255, 255, 0.8);
    }

    /* --- Widget Container --- */
    #mgu-chat-widget {
        position: fixed;
        bottom: 24px;
        right: 0;
        z-index: 99999;
        font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
    }

    /* --- Thought Bubble (Hover Only) --- */
    .mgu-thought-bubble {
        background: var(--mgu-white);
        color: var(--mgu-text);
        padding: 8px 14px;
        border-radius: 18px;
        font-size: 13px;
        font-weight: 500;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        border: 1px solid var(--mgu-gold);
        position: absolute;
        bottom: 65px; /* Placed directly above the smaller mascot */
        right: 12px;
        opacity: 0;
        transform: translateY(10px) scale(0.9);
        transition: opacity 0.3s ease, transform 0.3s ease;
        white-space: nowrap;
        pointer-events: none;
    }
    
    .mgu-thought-bubble.visible {
        opacity: 1;
        transform: translateY(0) scale(1);
    }

    /* Thought Bubble Connectors (Pointing Down) */
    .mgu-thought-bubble::after {
        content: '';
        position: absolute;
        bottom: -6px;
        right: 16px;
        width: 8px;
        height: 8px;
        background: var(--mgu-white);
        border-radius: 50%;
        border: 1px solid var(--mgu-gold);
    }
    .mgu-thought-bubble::before {
        content: '';
        position: absolute;
        bottom: -14px;
        right: 12px;
        width: 5px;
        height: 5px;
        background: var(--mgu-white);
        border-radius: 50%;
        border: 1px solid var(--mgu-gold);
    }

    /* --- Robot Mascot (Scaled Down) --- */
    .mgu-mascot-wrapper {
        position: relative;
    }

    /* The assistant briefly peeks in once on page load, then rests. */
    .mgu-mascot-wrapper.intro-arrival {
        animation: mascotEntrance 1.8s cubic-bezier(0.22, 0.8, 0.28, 1) both;
    }

    /* The wrapper that handles the intermittent bounce */
    .mgu-bounce-wrapper {
        transition: transform 0.3s ease;
    }

    .mgu-bounce-wrapper.attention-bounce {
        animation: quickBounce 1s cubic-bezier(0.28, 0.84, 0.42, 1);
    }

    .mgu-mascot-container {
        cursor: pointer;
        transition: transform 0.2s ease;
        z-index: 2;
        position: relative;
    }
    .mgu-mascot-container:hover {
        transform: scale(1.08);
    }

    /* Animations */
    @keyframes floatBot {
        0% { transform: translateY(0px); }
        50% { transform: translateY(-8px); }
        100% { transform: translateY(0px); }
    }

    @keyframes quickBounce {
        0%, 100% { transform: translateY(0); }
        30% { transform: translateY(-18px); }
        50% { transform: translateY(0); }
        70% { transform: translateY(-8px); }
    }

    @keyframes mascotEntrance {
        0% { opacity: 0; transform: translateX(75px) rotate(8deg); }
        22% { opacity: 1; transform: translateX(75px) rotate(8deg); }
        48% { transform: translateX(-10px) translateY(-18px) rotate(-7deg); }
        68% { transform: translateX(5px) translateY(0) rotate(4deg); }
        84% { transform: translateX(0) translateY(-8px) rotate(-2deg); }
        100% { opacity: 1; transform: translateX(0) translateY(0) rotate(0); }
    }

    @keyframes waveHand {
        0%, 100% { transform: rotate(-48deg); }
        12% { transform: rotate(-72deg); }
        24% { transform: rotate(-38deg); }
        36% { transform: rotate(-70deg); }
        48% { transform: rotate(-42deg); }
        62%, 100% { transform: rotate(-48deg); }
    }

    @media (prefers-reduced-motion: reduce) {
        .mgu-mascot-wrapper.intro-arrival {
            animation: none;
        }
        .mgu-person-arm.right {
            animation: none;
        }
        .mgu-robot-image {
            animation: none;
        }
    }

    /* Full-body robot assistant image */
    .mgu-robot {
        width: 130px;
        height: 130px;
        position: relative;
        background: transparent;
        box-shadow: none;
        filter: none;
        transition: filter 0.3s ease;
    }
    
    .mgu-mascot-container:hover .mgu-robot {
        filter: none;
    }

    .mgu-robot-image {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        transform-origin: 50% 88%;
        animation: robotWave 3.2s ease-in-out 2.2s infinite;
    }

    .mgu-robot-video {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        background: transparent;
        border-radius: 0;
    }

    .mgu-robot-body,
    .mgu-robot-face,
    .mgu-person-arm,
    .mgu-person-leg,
    .mgu-robot-antenna,
    .mgu-robot-ear,
    .mgu-mouth,
    .mgu-eyes-container {
        display: none !important;
    }

    @keyframes robotWave {
        0%, 100% { transform: rotate(0deg) translateY(0); }
        12% { transform: rotate(-4deg) translateY(-2px); }
        24% { transform: rotate(4deg) translateY(0); }
        36% { transform: rotate(-3deg) translateY(-2px); }
        48% { transform: rotate(2deg) translateY(0); }
        60%, 100% { transform: rotate(0deg) translateY(0); }
    }

    .mgu-robot-body {
        position: absolute;
        top: 33px;
        left: 23px;
        width: 30px;
        height: 38px;
        border: 2px solid #fff1df;
        border-radius: 13px 13px 9px 9px;
        background: var(--mgu-brown);
    }

    .mgu-robot-body::after {
        content: '';
        position: absolute;
        top: 9px;
        left: 10px;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--mgu-gold-light);
        box-shadow: 0 0 7px rgba(240, 185, 11, .65);
    }

    .mgu-person-arm,
    .mgu-person-leg {
        position: absolute;
        display: block;
        background: var(--mgu-brown);
    }

    .mgu-person-arm {
        top: 39px;
        width: 10px;
        height: 30px;
        border: 2px solid #fff1df;
        border-radius: 8px;
        transform-origin: 5px 5px;
    }

    .mgu-person-arm.left {
        left: 15px;
        transform: rotate(18deg);
    }

    .mgu-person-arm.right {
        right: 14px;
        transform: rotate(-48deg);
        animation: waveHand 2.8s ease-in-out 2.2s infinite;
    }

    .mgu-person-arm.right::after {
        content: '';
        position: absolute;
        top: -8px;
        left: -2px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        background: #f4c7a1;
        border: 2px solid #fff1df;
    }

    .mgu-person-leg {
        top: 67px;
        width: 11px;
        height: 18px;
        border-radius: 0 0 7px 7px;
    }

    .mgu-person-leg.left { left: 25px; transform: rotate(3deg); }
    .mgu-person-leg.right { right: 25px; transform: rotate(-3deg); }

    /* Antenna */
    .mgu-robot-antenna {
        position: absolute;
        top: -10px;
        width: 3px;
        height: 10px;
        background: var(--mgu-gold);
        left: 50%;
        transform: translateX(-50%);
    }
    .mgu-robot-antenna::before {
        content: '';
        position: absolute;
        top: -5px;
        left: -2.5px;
        width: 8px;
        height: 8px;
        background: var(--mgu-gold-light);
        border-radius: 50%;
        box-shadow: 0 0 5px var(--mgu-gold-light);
    }

    /* Side Ears */
    .mgu-robot-ear {
        position: absolute;
        width: 6px;
        height: 16px;
        background: var(--mgu-gold);
        top: 50%;
        transform: translateY(-50%);
    }
    .mgu-robot-ear.left { left: -6px; border-radius: 4px 0 0 4px; }
    .mgu-robot-ear.right { right: -6px; border-radius: 0 4px 4px 0; }

    /* Face/Screen */
    .mgu-robot-face {
        width: 40px;
        height: 40px;
        position: absolute;
        top: 0;
        left: 18px;
        background: #f4c7a1;
        border-radius: 50%;
        overflow: hidden;
        border: 2px solid #fff1df;
    }

    .mgu-robot-face::before {
        content: '';
        position: absolute;
        top: -4px;
        left: 4px;
        width: 28px;
        height: 13px;
        border-radius: 50% 50% 35% 35%;
        background: #38231d;
    }

    /* Eyes */
    .mgu-eyes-container {
        display: flex;
        justify-content: space-between;
        width: 19px;
        position: absolute;
        top: 16px;
        left: 50%;
        transform: translateX(-50%);
    }
    .mgu-eye {
        width: 5px;
        height: 5px;
        background: #2b1a14;
        border-radius: 50%;
        box-shadow: none;
        position: relative;
        transition: height 0.1s;
    }
    
    .mgu-eye .pupil {
        width: 100%;
        height: 100%;
        position: absolute;
        border-radius: 50%;
    }

    .mgu-eye.blink {
        height: 1px;
        margin-top: 2.5px;
        box-shadow: none;
    }

    /* Mouth */
    .mgu-mouth {
        position: absolute;
        bottom: 8px;
        left: 50%;
        transform: translateX(-50%);
        width: 9px;
        height: 2px;
        background: #8d3f3f;
        border-radius: 2px;
        transition: all 0.3s ease;
    }

    .mgu-mascot-container:hover .mgu-mouth {
        height: 5px;
        border-radius: 2px 2px 8px 8px;
    }

    /* --- Chat Window --- */
    .mgu-chat-window {
        display: none;
        position: absolute;
        bottom: 60px; /* Opens above the small bot */
        right: 0;
        width: 340px;
        height: 480px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        border: 1px solid rgba(212, 175, 55, 0.3);
        flex-direction: column;
        overflow: hidden;
        transform-origin: bottom right;
        animation: chatPop 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        z-index: 10;
    }
    .mgu-chat-window.active {
        display: flex;
    }

    @keyframes chatPop {
        0% { opacity: 0; transform: scale(0.5); }
        100% { opacity: 1; transform: scale(1); }
    }

    /* Chat Elements (Unchanged styling) */
    .mgu-chat-header { background: var(--mgu-brown); color: var(--mgu-white); padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid var(--mgu-gold); }
    .mgu-header-info { display: flex; flex-direction: column; }
    .mgu-header-title { font-weight: bold; font-size: 16px; }
    .mgu-header-status { font-size: 12px; color: #00ff00; display: flex; align-items: center; gap: 5px; }
    .mgu-header-status::before { content: ''; width: 8px; height: 8px; background: #00ff00; border-radius: 50%; }
    .mgu-close-btn { background: none; border: none; color: var(--mgu-white); font-size: 24px; cursor: pointer; transition: color 0.2s; }
    .mgu-close-btn:hover { color: var(--mgu-gold); }
    .mgu-chat-body { flex: 1; padding: 20px; overflow-y: auto; background: var(--mgu-bg-light); display: flex; flex-direction: column; gap: 12px; }
    .mgu-msg { max-width: 80%; padding: 10px 14px; border-radius: 14px; font-size: 14px; line-height: 1.4; white-space: pre-line; animation: fadeIn 0.3s; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
    .mgu-msg.bot { background: var(--mgu-white); color: var(--mgu-text); border: 1px solid #eee; border-bottom-left-radius: 4px; align-self: flex-start; }
    .mgu-msg.bot a { color: #8a6100; font-weight: 700; text-decoration: underline; text-underline-offset: 2px; }
    .mgu-msg.bot a:hover, .mgu-msg.bot a:focus { color: #2B1A14; }
    .mgu-msg.user { background: var(--mgu-brown); color: var(--mgu-white); border-bottom-right-radius: 4px; align-self: flex-end; }
    .mgu-quick-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .mgu-action-btn { background: var(--mgu-white); border: 1px solid var(--mgu-gold); color: var(--mgu-brown); padding: 6px 12px; border-radius: 20px; font-size: 12px; cursor: pointer; transition: all 0.2s; }
    .mgu-action-btn:hover { background: var(--mgu-gold); color: var(--mgu-white); }
    .mgu-chat-footer { padding: 15px; background: var(--mgu-white); border-top: 1px solid #eee; display: flex; gap: 10px; }
    .mgu-chat-input { flex: 1; padding: 10px 15px; border: 1px solid #ccc; border-radius: 20px; outline: none; font-size: 14px; }
    .mgu-chat-input:focus { border-color: var(--mgu-gold); }
    .mgu-send-btn { background: var(--mgu-gold); border: none; color: var(--mgu-white); width: 40px; height: 40px; border-radius: 50%; cursor: pointer; display: flex; justify-content: center; align-items: center; transition: background 0.2s; }
    .mgu-send-btn:hover { background: var(--mgu-brown); }
    .mgu-typing { display: none; align-self: flex-start; background: var(--mgu-white); padding: 12px 16px; border-radius: 14px; border-bottom-left-radius: 4px; border: 1px solid #eee; }
    .mgu-dot { display: inline-block; width: 6px; height: 6px; background: var(--mgu-brown); border-radius: 50%; margin: 0 2px; animation: typing 1.4s infinite ease-in-out both; }
    .mgu-dot:nth-child(1) { animation-delay: -0.32s; }
    .mgu-dot:nth-child(2) { animation-delay: -0.16s; }
    @keyframes typing { 0%, 80%, 100% { transform: scale(0); } 40% { transform: scale(1); } }

    /* Mobile Responsiveness */
    @media (max-width: 480px) {
        .mgu-chat-window { position: fixed; bottom: 0; right: 0; width: 100%; height: 100vh; border-radius: 0; z-index: 999999; }
    }
</style>

<div id="mgu-chat-widget">
    
    <div class="mgu-thought-bubble" id="mgu-thought-bubble">
        👋 Need help?
    </div>

    <div class="mgu-mascot-wrapper intro-arrival" id="mgu-mascot-wrapper">
        <div class="mgu-bounce-wrapper" id="mgu-bounce-wrapper">
            <div class="mgu-mascot-container" id="mgu-mascot-btn" role="button" tabindex="0" aria-label="Open Libru AI Assistant" title="Open Libru AI Assistant">
                <div class="mgu-robot">
                    <video class="mgu-robot-video" autoplay muted playsinline preload="auto" aria-hidden="true">
                        <source src="img/Video%20Project.webm" type="video/webm">
                    </video>
                </div>
            </div>
        </div>
    </div>

    <div class="mgu-chat-window" id="mgu-chat-window">
        <div class="mgu-chat-header">
            <div class="mgu-header-info">
                <span class="mgu-header-title">Libru</span>
                <span class="mgu-header-status">Online</span>
            </div>
            <button class="mgu-close-btn" id="mgu-close-btn">&times;</button>
        </div>
        
        <div class="mgu-chat-body" id="mgu-chat-body">
            <div class="mgu-msg bot">
                Hi, I am Libru, your AI assistant. I can help you with library information, memberships, resources, and general support.
                <div class="mgu-quick-actions">
                    <button class="mgu-action-btn" onclick="sendQuickMessage('Membership')">Membership</button>
                    <button class="mgu-action-btn" onclick="sendQuickMessage('Remote Access')">Remote Access</button>
                    <button class="mgu-action-btn" onclick="sendQuickMessage('Library Hours')">Library Hours</button>
                    <button class="mgu-action-btn" onclick="sendQuickMessage('Search Books')">Search Books</button>
                    <button class="mgu-action-btn" onclick="sendQuickMessage('MGU Theses')">MGU Theses</button>
                </div>
            </div>
            <div class="mgu-typing" id="mgu-typing">
                <span class="mgu-dot"></span><span class="mgu-dot"></span><span class="mgu-dot"></span>
            </div>
        </div>

        <div class="mgu-chat-footer">
            <input type="text" class="mgu-chat-input" id="mgu-chat-input" placeholder="Type your question..." aria-label="Chat input">
            <button class="mgu-send-btn" id="mgu-send-btn" aria-label="Send message">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
            </button>
        </div>
    </div>

</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const mascotBtn = document.getElementById('mgu-mascot-btn');
        const mascotWrapper = document.getElementById('mgu-mascot-wrapper');
        const chatWindow = document.getElementById('mgu-chat-window');
        const closeBtn = document.getElementById('mgu-close-btn');
        const thoughtBubble = document.getElementById('mgu-thought-bubble');
        const chatBody = document.getElementById('mgu-chat-body');
        const chatInput = document.getElementById('mgu-chat-input');
        const sendBtn = document.getElementById('mgu-send-btn');
        const typingIndicator = document.getElementById('mgu-typing');
        const robotVideo = document.querySelector('.mgu-robot-video');
        const eyes = document.querySelectorAll('.pupil');
        const chatEndpoint = 'chatbot_ai.php';
        const conversationHistory = [];

        if (robotVideo && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            robotVideo.pause();
        }

        if (robotVideo) {
            robotVideo.addEventListener('ended', () => {
                robotVideo.pause();
                robotVideo.currentTime = 0;
            });
        }

        // --- Hover Message Logic ---
        const messages = [
            "👋 Need help?",
            "📚 Looking for a book?",
            "🎓 Membership info?",
            "🌐 Remote Access?"
        ];
        
        mascotBtn.addEventListener('mouseenter', () => {
            if(!chatWindow.classList.contains('active')) {
                // Pick a random message for variety when they hover
                thoughtBubble.innerText = messages[Math.floor(Math.random() * messages.length)];
                thoughtBubble.classList.add('visible');
            }
        });

        mascotBtn.addEventListener('mouseleave', () => {
            thoughtBubble.classList.remove('visible');
        });

        mascotWrapper.addEventListener('animationend', (event) => {
            if (event.animationName === 'mascotEntrance') {
                mascotWrapper.classList.remove('intro-arrival');
            }
        });

        // --- Eye Tracking Logic ---
        document.addEventListener('mousemove', (e) => {
            eyes.forEach(eye => {
                const rect = eye.getBoundingClientRect();
                const eyeCenterX = rect.left + rect.width / 2;
                const eyeCenterY = rect.top + rect.height / 2;
                
                const angle = Math.atan2(e.clientY - eyeCenterY, e.clientX - eyeCenterX);
                // Reduced distance since the eyes are smaller now
                const distance = Math.min(1.5, Math.hypot(e.clientX - eyeCenterX, e.clientY - eyeCenterY) / 50);
                
                const moveX = Math.cos(angle) * distance;
                const moveY = Math.sin(angle) * distance;
                
                eye.style.transform = `translate(${moveX}px, ${moveY}px)`;
            });
        });

        // --- Eye Blinking ---
        setInterval(() => {
            const eyeElements = document.querySelectorAll('.mgu-eye');
            eyeElements.forEach(eye => eye.classList.add('blink'));
            setTimeout(() => {
                eyeElements.forEach(eye => eye.classList.remove('blink'));
            }, 150); 
        }, Math.random() * 3000 + 3000); 

        // --- Chat Open/Close ---
        mascotBtn.addEventListener('click', () => {
            chatWindow.classList.add('active');
            thoughtBubble.classList.remove('visible');
            chatBody.scrollTop = chatBody.scrollHeight;
        });

        mascotBtn.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                mascotBtn.click();
            }
        });

        closeBtn.addEventListener('click', () => {
            chatWindow.classList.remove('active');
        });


            let currentTopic = "";
            let lastQuestion = "";

            const followUps = {

                apply:[
                    "apply",
                    "how to apply",
                    "application",
                    "registration"
                ],

                fee:[
                    "fee",
                    "fees",
                    "cost",
                    "amount",
                    "charge"
                ],

                contact:[
                    "contact",
                    "phone",
                    "number",
                    "email"
                ]
            };

        // --- FAQ Database ---
        const faqDatabase = [

                    {
                    keywords:["hello","hi","hey","hii","helo","hy"],
                    answer:"👋 Welcome to Mahatma Gandhi University Library. How may I assist you today?"
                    },

                    {
                    topic:"membership",

                    keywords:["membership","member","join library","library membership"],

                    answer:"📚 Membership is available for students, research scholars, faculty and staff.",

                    apply:"📝 Apply through the Membership Portal and submit the approved application with caution deposit, photograph and signature.",

                    fee:"💰 Students/Research Scholars ₹200 refundable deposit. Teachers ₹500 refundable deposit.",

                    contact:"☎️ Library Contact: 0481-2733244"
                    },

                    {
                    keywords:["plagiarism","plag","plagiarism check","check plagiarism"],
                    answer:"📄 MGU Library provides plagiarism checking using DrillBit and iThenticate."
                    },

                    {
                    keywords:["drillbit","drill bit","phd thesis","thesis plagiarism","thesis checking"],
                    answer:"📄 DrillBit is used for plagiarism checking of PhD theses. Fee: ₹160."
                    },

                    {
                    keywords:["drillbit fee","drill bit fee","thesis fee"],
                    answer:"💰 DrillBit plagiarism checking fee is ₹160."
                    },

                    {
                    keywords:["ithenticate","i-thenticate","journal article","conference paper","book chapter","project proposal"],
                    answer:"📄 iThenticate is used for plagiarism checking of journal articles, conference papers, book chapters and project proposals."
                    },

                    {
                    keywords:["ithenticate fee","ithenticate fees"],
                    answer:"💰 iThenticate Fees: Research Scholars ₹100, Faculty ₹200, Others ₹250."
                    },

                    {
                    keywords:["certificate","plagiarism certificate"],
                    answer:"ℹ️ No plagiarism certificate is issued for documents checked using iThenticate."
                    },

                    {
                    topic:"quillbot",

                    keywords:["quillbot","quill bot","quilbot"],

                    answer:"🤖 QuillBot Premium provides paraphrasing, summarization, grammar checking, plagiarism checking and multiple writing modes.",

                    apply:"📝 Registered research scholars can apply online through the library application form to obtain QuillBot Premium access.",

                    fee:"ℹ️ QuillBot access is provided through the library for eligible research scholars.",

                    contact:"☎️ Library Contact: 0481-2733244"
                    },

                    {
                    keywords:["quillbot access","quillbot login"],
                    answer:"🔑 Registered research scholars can apply through the library to obtain QuillBot Premium access."
                    },

                    {
                    topic:"grammarly",

                    keywords:["grammarly","gramarly","gramerly","grammar"],

                    answer:"✍️ Grammarly Premium provides grammar correction, spelling checks, punctuation checks, tone suggestions and plagiarism detection.",

                    apply:"📝 Download the Grammarly application form from the library website, pay through MGU ePay and submit it to the library.",

                    fee:"💰 Faculty ₹500 | Non-Teaching Staff ₹250 | Graduate Members ₹200",

                    contact:"☎️ Library Contact: 0481-2733244"
                    },

                    {
                    keywords:["grammarly fee","gramarly fee"],
                    answer:"💰 Grammarly Fees: Faculty ₹500, Non-Teaching Staff ₹250, Graduate Members ₹200."
                    },

                    {
                    keywords:["remote access","remote","off campus","outside campus"],
                    answer:"🌐 Remote Access allows users to access subscribed e-resources outside the campus."
                    },

                    {
                    keywords:["book","books","search book","opac","web opac","catalogue"],
                    answer:"📚 Use Web OPAC available on the library website to search books and resources."
                    },

                    {
                    keywords:["thesis","theses","mgu theses","repository","shodhganga"],
                    answer:"📖 MGU Theses and research works are available through the university repository and Shodhganga."
                    },

                    {
                    keywords:["fee","fees","cost","charge","payment"],
                    answer:"💰 Fees depend on the service. Ask about DrillBit, iThenticate, Grammarly or QuillBot or Membership."
                    },

                    {
                    keywords:["epay","e pay","payment portal"],
                    answer:"💳 Payments for library services can be made through the MGU ePay portal."
                    },

                    {
                    keywords:["contact","phone","number","help"],
                    answer:"☎️ For library queries contact: 0481-2733544."
                    },

                    {
                    keywords:["thanks","thank you","thx","tnx","ok","Okay"],
                    answer:"😊 You're welcome. Feel free to ask anything about MGU Library."
                    },
                        {
                        keywords:["library","mgu library","mahatma gandhi university library","address","location"],
                        answer:"📚 Mahatma Gandhi University Library is located at Priyadarsini Hills Post, Athirampuzha, Kerala - 686560."
                        },

                        {
                        keywords:["contact","phone","telephone","number","call"],
                        answer:"☎️ MGU Library Contact Number: 0481-2733244."
                        },

                        {
                        keywords:["email","mail","library email","contact email"],
                        answer:"📧 MGU Library Email: library@mgu.ac.in"
                        },

                        {
                        keywords:["timing","timings","hours","library hours","working hours","open time"],
                        answer:"🕘 Library Working Hours: Monday to Friday, 8:30 AM to 12:00 AM."
                        },

                        {
                        keywords:["membership","library membership","join library","become member"],
                        answer:"📚 Membership is available for university students, teachers, research scholars, post-doctoral fellows, non-teaching staff and eligible affiliated college members."
                        },

                        {
                        keywords:["eligibility","who can join","who can become member","member eligibility"],
                        answer:"📚 Teachers, students, research scholars, post-doctoral fellows, non-teaching staff, affiliated college teachers, research scholars and PG students are eligible for membership."
                        },

                        {
                        keywords:["membership apply","how to apply","application","apply membership"],
                        answer:"📝 Apply through the Membership Portal, submit the approved form, caution deposit, photograph and signature."
                        },

                        {
                        keywords:["research scholar membership","research scholar"],
                        answer:"🎓 Research scholars require recommendation from their guide and head of centre and must submit their registration order."
                        },

                        {
                        keywords:["non teaching staff","staff membership"],
                        answer:"👨‍💼 Non-teaching staff membership applications must be recommended by an Assistant Registrar or higher authority."
                        },

                        {
                        keywords:["caution deposit","deposit","membership deposit"],
                        answer:"💰 Caution Deposit: ₹200 for Students, Research Scholars, Post-doctoral Fellows and Non-teaching Staff. ₹500 for Teachers."
                        },

                        {
                        keywords:["student deposit","research scholar deposit"],
                        answer:"💰 Students and Research Scholars must pay a refundable caution deposit of ₹200."
                        },

                        {
                        keywords:["teacher deposit","faculty deposit"],
                        answer:"💰 Teachers (University and Affiliated Colleges) must pay a refundable caution deposit of ₹500."
                        },

                        {
                        keywords:["graduate membership","graduate"],
                        answer:"🎓 Graduate Membership: ₹1000 one-time refundable deposit and ₹250 annual renewal fee. Original degree certificate and Gazetted Officer attestation are required."
                        },

                        {
                        keywords:["graduate fee","graduate renewal"],
                        answer:"💰 Graduate Membership requires ₹1000 deposit and ₹250 annual renewal."
                        },

                        {
                        keywords:["temporary membership","temporary"],
                        answer:"📚 Temporary Membership costs ₹50 and is normally valid for 7 days. Researchers may receive validity up to 3 months. Book lending is not available."
                        },

                        {
                        keywords:["temporary fee"],
                        answer:"💰 Temporary Membership Fee: ₹50."
                        },

                        {
                        keywords:["temporary validity"],
                        answer:"📅 Temporary Membership is valid for 7 days. Researchers may obtain validity up to 3 months."
                        },

                        {
                        keywords:["institutional membership","institutional"],
                        answer:"🏫 Institutional Membership for affiliated colleges requires ₹5000 deposit and ₹2000 annual renewal. Up to 10 books can be issued."
                        },

                        {
                        keywords:["institutional fee"],
                        answer:"💰 Institutional Membership: ₹5000 one-time deposit and ₹2000 annual renewal."
                        },

                        {
                        keywords:["institutional books","how many books"],
                        answer:"📚 Institutional members can borrow up to 10 library books."
                        },

                        {
                        keywords:["photo","signature","membership photo"],
                        answer:"📷 Membership applicants must provide a photograph and signature during the application process."
                        },
                        {
                            keywords:["Time","library timing","library timings","timing","timings","working hours","library hours","open time","when open","when close"],
                            answer:"🕘 Library Working Hours: Monday to Saturday, 8:00 AM to 12:00 AM. The loan counter closes 30 minutes before library closing time. 📌 Don't forget to bring your Library ID Card while visiting."
                            },

                            {
                            keywords:["reading room","study room","24 hour reading room"],
                            answer:"📖 The Library Reading Room is available 24 hours a day for students and research scholars."
                            },

                            {
                            keywords:["library card","id card","library id","reader card"],
                            answer:"🪪 Members must carry their Library ID Card while entering the library and produce it when requested by library staff."
                            },

                            {
                            keywords:["visiting library","visit","enter library","entry"],
                            answer:"📚 Members must sign the gate register before entering the library. Bags and personal belongings must be kept at the property counter. 📌 Don't forget to bring your Library ID Card."
                            },

                            {
                            keywords:["bag","bags","property counter","luggage"],
                            answer:"🎒 Bags, files, folders, laptop sleeves, personal books and similar items are not allowed inside the library and must be kept at the property counter."
                            },

                            {
                            keywords:["laptop","can i bring laptop","laptop inside"],
                            answer:"💻 Laptops are allowed inside the library only after registering them at the circulation desk."
                            },

                            {
                            keywords:["book issue","borrow book","loan","loan period"],
                            answer:"📚 Books can be borrowed for 25 days. Students can borrow 4 books, Research Scholars and Teachers can borrow 6 books."
                            },

                            {
                            keywords:["how many books","book limit","maximum books"],
                            answer:"📚 Students: 4 books, Research Scholars: 6 books, Teachers: 6 books, Non-Teaching Staff: 4 books, Graduate Members: 4 books, Institutional Members: 10 books."
                            },

                            {
                            keywords:["renew","renewal","book renewal","renew book"],
                            answer:"🔄 Books can be renewed once if there is no reservation. Renewal can be done online, by phone or in person."
                            },

                            {
                            keywords:["reserve","reservation","book reservation"],
                            answer:"📖 Members can reserve books that are currently on loan. The reservation remains active for 7 days after notification."
                            },

                            {
                            keywords:["late fee","fine","overdue","overdue charge"],
                            answer:"💰 Overdue Charge: ₹1 per day per book after the due date."
                            },

                            {
                            keywords:["lost book","book lost","missing book"],
                            answer:"📕 If a book is lost, the borrower must replace it or pay three times its price. Minimum compensation is ₹100."
                            },

                            {
                            keywords:["lost card","lost id card","lost library card"],
                            answer:"🪪 Duplicate Reader Ticket: ₹50. Duplicate Library ID Card: ₹100."
                            },

                            {
                            keywords:["duplicate card","duplicate id"],
                            answer:"🪪 Duplicate Reader Ticket costs ₹50 and Duplicate Library ID Card costs ₹100."
                            },

                            {
                            keywords:["no due","no dues","noc","clearance"],
                            answer:"✅ Members must return all books and clear dues before obtaining a No Due Certificate."
                            },

                            {
                            keywords:["graduate membership","graduate"],
                            answer:"🎓 Graduate Membership is available to graduates residing in Kerala. Deposit: ₹1000. Annual Renewal: ₹250."
                            },

                            {
                            keywords:["temporary membership","temporary"],
                            answer:"📚 Temporary Membership costs ₹25 and is valid for 7 working days. Book lending is not available."
                            },

                            {
                            keywords:["temporary membership researcher","researcher temporary membership"],
                            answer:"🎓 Research scholars awaiting registration orders may obtain temporary membership for 3 months by paying ₹100."
                            },

                            {
                            keywords:["institutional membership","college membership"],
                            answer:"🏫 Institutional Membership requires ₹5000 deposit and ₹2000 annual renewal. Up to 10 books can be borrowed."
                            },

                            {
                            keywords:["food","eat","drinks","canteen"],
                            answer:"🚫 Food, drinks and smoking are strictly prohibited inside the library."
                            },

                            {
                            keywords:["mobile","phone","mobile phone"],
                            answer:"📱 Mobile phones should be switched off or kept in silent mode inside the library."
                            },

                            {
                            keywords:["silence","rules","library rules"],
                            answer:"🤫 Users should maintain silence, decency and discipline inside the library."
                            },

                            {
                            keywords:["thesis","phd thesis","mgu thesis","theses"],
                            answer:"📚 MGU Open Access Digital Library provides access to university PhD theses. Visit www.mgutheses.in."
                            },

                            {
                            keywords:["catalogue","opac","search books","find books"],
                            answer:"🔍 Search books through the Online Public Access Catalogue (OPAC): http://mgucat.mgu.ac.in"
                            },

                            {
                            keywords:["contact","phone","number","library contact"],
                            answer:"☎️ MGU Library Contact: 0481-2733244 | 📧 library@mgu.ac.in"
                            },

                            {
                            keywords:["email","library email"],
                            answer:"📧 Library Email: library@mgu.ac.in"
                            }

                    ];

                function getSmartResponse(message){

    const input = message.toLowerCase().trim();

    lastQuestion = input;

    /* FOLLOW-UP QUESTIONS */

    const topicData = faqDatabase.find(
        item => item.topic === currentTopic
    );

    if(topicData){

        if(followUps.apply.includes(input)){

            if(topicData.apply){

                return topicData.apply;
            }
        }

        if(followUps.fee.includes(input)){

            if(topicData.fee){

                return topicData.fee;
            }
        }

        if(followUps.contact.includes(input)){

            if(topicData.contact){

                return topicData.contact;
            }
        }
    }

    /* EXACT MATCH */

    for(const item of faqDatabase){

        for(const keyword of item.keywords){

            if(input === keyword.toLowerCase()){

                if(item.topic){
                    currentTopic = item.topic;
                }

                return item.answer;
            }
        }
    }

    /* PHRASE MATCH */

    for(const item of faqDatabase){

        for(const keyword of item.keywords){

            const key = keyword.toLowerCase();

            if(
                key.length > 3 &&
                (
                    input.includes(key) ||
                    key.includes(input)
                )
            ){

                if(item.topic){
                    currentTopic = item.topic;
                }

                return item.answer;
            }
        }
    }

    /* TYPO MATCH */

    for(const item of faqDatabase){

        for(const keyword of item.keywords){

            const key = keyword.toLowerCase();

            if(
                key.length > 4 &&
                levenshteinDistance(input,key) <= 2
            ){

                if(item.topic){
                    currentTopic = item.topic;
                }

                return item.answer;
            }
        }
    }

    return `
🤖 I couldn't find an exact answer.

You may ask about:

📚 Membership
🤖 QuillBot
✍️ Grammarly
📖 Reading Room
📚 Book Borrowing
🕘 Library Timings
📄 Plagiarism Checking
🌐 Remote Access
☎️ Contact Information
`;
}
                    function levenshteinDistance(a,b){

                    const matrix=[];

                    for(let i=0;i<=b.length;i++){
                        matrix[i]=[i];
                    }

                    for(let j=0;j<=a.length;j++){
                        matrix[0][j]=j;
                    }

                    for(let i=1;i<=b.length;i++){

                        for(let j=1;j<=a.length;j++){

                            if(b.charAt(i-1)==a.charAt(j-1)){

                                matrix[i][j]=matrix[i-1][j-1];

                            }else{

                                matrix[i][j]=Math.min(
                                    matrix[i-1][j-1]+1,
                                    matrix[i][j-1]+1,
                                    matrix[i-1][j]+1
                                );
                            }
                        }
                    }

                    return matrix[b.length][a.length];
                    }

        // --- Chat Messaging Logic ---
        window.sendQuickMessage = function(text) {
            handleUserMessage(text);
        };

        sendBtn.addEventListener('click', () => handleUserMessage(chatInput.value));
        chatInput.addEventListener('keypress', (e) => {
            if(e.key === 'Enter') handleUserMessage(chatInput.value);
        });

        async function handleUserMessage(message) {
            const trimmedMessage = message.trim();
            if (!trimmedMessage) return;

            appendMessage(trimmedMessage, 'user');
            conversationHistory.push({ role: 'user', content: trimmedMessage });
            chatInput.value = '';
            chatInput.disabled = true;
            sendBtn.disabled = true;

            chatBody.appendChild(typingIndicator);
            typingIndicator.style.display = 'flex';
            chatBody.scrollTop = chatBody.scrollHeight;

            try {
                const botReply = await getAiResponse(trimmedMessage);
                typingIndicator.style.display = 'none';
                appendMessage(botReply, 'bot');
                conversationHistory.push({ role: 'assistant', content: botReply });
                if (conversationHistory.length > 10) {
                    conversationHistory.splice(0, conversationHistory.length - 10);
                }
            } catch (error) {
                typingIndicator.style.display = 'none';
                const fallbackReply = getEmergencyResponse(trimmedMessage);
                appendMessage(fallbackReply, 'bot');
                conversationHistory.push({ role: 'assistant', content: fallbackReply });
            } finally {
                chatInput.disabled = false;
                sendBtn.disabled = false;
                chatInput.focus();
            }
        }

        async function getAiResponse(message) {
            const response = await fetch(chatEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    message,
                    history: conversationHistory.slice(-8)
                })
            });

            const data = await response.json().catch(() => null);

            if (!response.ok || !data || !data.ok || !data.answer) {
                throw new Error(data && data.error ? data.error : 'AI request failed');
            }

            return data.answer;
        }

        function appendMessage(text, sender) {
            const msgDiv = document.createElement('div');
            msgDiv.className = `mgu-msg ${sender}`;
            if (sender === 'bot') {
                renderBotMessage(msgDiv, text);
            } else {
                msgDiv.textContent = text;
            }
            chatBody.insertBefore(msgDiv, typingIndicator);
            chatBody.scrollTop = chatBody.scrollHeight;
        }

        function renderBotMessage(container, text) {
            const linkPattern = /\[([^\]]{1,120})\]\(([^\s)]+)\)/g;
            let cursor = 0;
            let match;

            while ((match = linkPattern.exec(text)) !== null) {
                container.appendChild(document.createTextNode(text.slice(cursor, match.index)));
                const safeUrl = getSafeChatUrl(match[2]);
                if (safeUrl) {
                    const link = document.createElement('a');
                    link.href = safeUrl;
                    link.textContent = match[1];
                    if (/^https?:\/\//i.test(safeUrl)) {
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';
                    }
                    container.appendChild(link);
                } else {
                    container.appendChild(document.createTextNode(match[0]));
                }
                cursor = linkPattern.lastIndex;
            }
            container.appendChild(document.createTextNode(text.slice(cursor)));
        }

        function getSafeChatUrl(url) {
            const value = String(url || '').trim();
            if (/^https:\/\/[^\s]+$/i.test(value)) return value;
            if (/^[a-z0-9_-]+\.php(?:[?#][^\s]*)?$/i.test(value)) return value;
            return null;
        }

        function getEmergencyResponse(message) {
            const input = message.toLowerCase();
            if (input.includes('membership') || input.includes('member')) {
                return 'Membership details, category eligibility, fees, documents, and the online application are available here: [Library Membership](membership.php)';
            }
            if (input.includes('plagiarism') || input.includes('drillbit') || input.includes('ithenticate')) {
                return 'Find the plagiarism-check procedure, payment instructions, and contact details here: [Plagiarism Check](plagiarism_check.php)';
            }
            if (input.includes('quillbot')) return 'QuillBot Premium information and the access request are here: [QuillBot Premium](quillbot_premium.php)';
            if (input.includes('grammarly')) return 'Grammarly Premium information and the application are here: [Grammarly Premium](grammarly_premium.php)';
            if (input.includes('resource') || input.includes('database') || input.includes('journal') || input.includes('ebook')) return 'Browse the library’s electronic resources here: [Library Resources](resources.php)';
            if (input.includes('contact') || input.includes('hour') || input.includes('timing')) return 'Library contact details and current hours are here: [Library Hours and Contact](contact.php)';
            return 'I am temporarily unable to retrieve a detailed answer. You can browse all library services here: [Library Services](services.php)';
        }

       
    });
</script>
