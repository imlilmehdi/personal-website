"use strict";

/* =======================================================
   1. FAST LOADER SYSTEM
======================================================= */
function hideLoader() {
    const loader = document.getElementById("loader");
    if (loader && !loader.classList.contains("hidden")) {
        loader.classList.add("hidden");
    }
}

document.addEventListener("DOMContentLoaded", () => {
    setTimeout(hideLoader, 550);
});
window.addEventListener("load", () => {
    setTimeout(hideLoader, 350);
});

/* =======================================================
   2. BILINGUAL SYSTEM (FA / EN)
======================================================= */
const faBtn = document.getElementById("faBtn");
const enBtn = document.getElementById("enBtn");

function changeLanguage(rawLang) {
    const lang = (rawLang === "en") ? "en" : "fa";
    document.documentElement.lang = lang;
    document.documentElement.dir = (lang === "en") ? "ltr" : "rtl";

    /* Text elements (safe HTML only on explicit rich-text blocks) */
    document.querySelectorAll("[data-fa]").forEach(el => {
        const val = el.getAttribute(`data-${lang}`);
        if (val === null) return;
        if (el.id === "aboutMeText" || el.id === "languagesText") {
            el.innerHTML = val;
        } else {
            el.textContent = val;
        }
    });

    /* Placeholders */
    document.querySelectorAll("[data-placeholder-fa]").forEach(el => {
        const ph = el.getAttribute(`data-placeholder-${lang}`);
        if (ph !== null) el.placeholder = ph;
    });

    /* Glitch titles */
    document.querySelectorAll(".glitch").forEach(el => {
        const text = el.getAttribute(`data-text-${lang}`);
        if (text) {
            el.setAttribute("data-text", text);
            el.textContent = text;
        }
    });

    /* Page Title & Description */
    const title = document.getElementById("pageTitle");
    const description = document.getElementById("pageDescription");

    if (title) {
        title.textContent = (lang === "en")
            ? "Mahdi Torkaman Pari | Network Engineer, VoIP & Developer"
            : "مهدی ترکمان پری | مهندس شبکه، VoIP، امنیت و برنامه‌نویس";
    }
    if (description) {
        description.content = (lang === "en")
            ? "Mahdi Torkaman Pari — Network Engineer, VoIP & Linux Specialist, Cybersecurity & Software Developer."
            : "وب‌سایت و رزومه تخصصی مهدی ترکمان پری؛ مهندس شبکه، متخصص VoIP و لینوکس، توسعه‌دهنده وب و علاقه‌مند به امنیت سایبری و هوش مصنوعی.";
    }

    /* Update Astro Chat Modal direction & greeting if empty */
    const chatModal = document.getElementById("astro-chat-modal");
    if (chatModal) {
        chatModal.style.direction = (lang === "en") ? "ltr" : "rtl";
    }

    if (faBtn && enBtn) {
        faBtn.classList.toggle("active", lang === "fa");
        enBtn.classList.toggle("active", lang === "en");
    }

    try {
        localStorage.setItem("mahdi_lang_pref", lang);
    } catch (_) {}
}

if (faBtn && enBtn) {
    faBtn.addEventListener("click", () => changeLanguage("fa"));
    enBtn.addEventListener("click", () => changeLanguage("en"));
}

(function initLanguage() {
    let saved = "fa";
    try {
        const val = localStorage.getItem("mahdi_lang_pref");
        if (val === "en" || val === "fa") saved = val;
    } catch (_) {}
    changeLanguage(saved);
})();

/* =======================================================
   3. OPTIMIZED TURQUOISE MATRIX RAIN (rAF + Visibility Pause)
======================================================= */
const canvas = document.getElementById("matrixCanvas");

if (canvas && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    const ctx = canvas.getContext("2d");
    const chars = "0123456789ABCDEFabcdefアイウエオカキクケコサシスセソ<>/{}[]#$%&";
    const fontSize = 16;
    let width = 0;
    let height = 0;
    let columns = 0;
    let drops = [];
    let lastTime = 0;
    let rafId = null;
    let lastWidth = window.innerWidth;

    function resizeCanvas(force = false) {
        if (!force && Math.abs(window.innerWidth - lastWidth) < 25) return;
        lastWidth = window.innerWidth;
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
        columns = Math.max(1, Math.floor(width / fontSize));
        drops = Array.from({ length: columns }, () => Math.floor(Math.random() * -20));
    }

    resizeCanvas(true);

    let resizeTimer = null;
    window.addEventListener("resize", () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => resizeCanvas(false), 180);
    });

    function drawMatrix(ts) {
        rafId = requestAnimationFrame(drawMatrix);
        if (ts - lastTime < 52) return;
        lastTime = ts;

        ctx.fillStyle = "rgba(3, 15, 18, 0.08)";
        ctx.fillRect(0, 0, width, height);

        ctx.font = "15px 'Fira Code', monospace";

        for (let i = 0; i < drops.length; i++) {
            const y = drops[i];
            if (y > 0) {
                const char = chars[Math.floor(Math.random() * chars.length)];
                ctx.fillStyle = (Math.random() > 0.87) ? "#ccfbf1" : "#00d9cc";
                ctx.fillText(char, i * fontSize, y * fontSize);
            }
            if (y * fontSize > height && Math.random() > 0.975) {
                drops[i] = 0;
            }
            drops[i]++;
        }
    }

    function startMatrix() {
        if (!rafId) rafId = requestAnimationFrame(drawMatrix);
    }

    function stopMatrix() {
        if (rafId) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
    }

    startMatrix();
    document.addEventListener("visibilitychange", () => {
        if (document.hidden) stopMatrix();
        else startMatrix();
    });
}

/* =======================================================
   4. VISITOR IP (Local PHP First, External Fallback)
======================================================= */
async function loadFooterIp() {
    const ipEl = document.getElementById("footer-ip");
    if (!ipEl) return;

    try {
        const localResp = await fetch("./api/ip.php", { cache: "no-store" });
        if (localResp.ok) {
            const d = await localResp.json();
            if (d && d.ip) {
                ipEl.textContent = d.ip;
                return;
            }
        }
    } catch (_) {}

    try {
        const extResp = await fetch("https://api.ipify.org?format=json");
        if (extResp.ok) {
            const data = await extResp.json();
            if (data && data.ip) {
                ipEl.textContent = data.ip;
                return;
            }
        }
    } catch (_) {}

    ipEl.textContent = "127.0.0.1 (Protected)";
}
loadFooterIp();

/* =======================================================
   5. INTERACTIVE LINUX & NETWORK TERMINAL CONSOLE
======================================================= */
const terminalScreen = document.getElementById("terminalScreen");
const terminalHistory = document.getElementById("terminalHistory");
const terminalInput = document.getElementById("terminalInput");

const commandHistory = [];
let historyIndex = -1;

const mockFileSystem = {
    "README.md": "# Mahdi Net-Core Infrastructure\nRole: Network Engineer | VoIP | Linux | Security & Dev\nStack: Cisco, MikroTik, FreePBX, Windows Server/AD, Docker, Python, JS\nStatus: 100% Operational",
    "onion_crypto.py": "#!/usr/bin/env python3\n# Layered Hybrid Encryption (.onion) + Steganography CLI\n# Ciphers: RSA-4096 + AES-256-GCM + ChaCha20-Poly1305 + PBKDF2",
    "docker-compose.yml": "services:\n  minimeet:\n    image: mahdi/minimeet:latest\n    ports:\n      - '443:443'\n  freepbx-voip:\n    image: mahdi/voip-core:stable\n    restart: always",
    "network.cfg": "hostname MAHDI-CORE-RTR\ninterface GigabitEthernet0/0\n description WAN-UPLINK\n ip address 10.10.0.1 255.255.255.252\n!\nvlan 10 name MGMT\nvlan 20 name VOIP-SIP\nvlan 30 name SERVERS"
};

function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}

function initTerminal() {
    if (!terminalHistory) return;
    const now = new Date().toUTCString();
    terminalHistory.textContent =
        `Linux mahdi-net 6.8.0-netcore #1 SMP x86_64 GNU/Linux\n` +
        `Boot time: ${now}\n` +
        `Type 'help' for available bash & network commands.\n\n`;
}
initTerminal();

if (terminalScreen && terminalInput) {
    terminalScreen.addEventListener("click", () => terminalInput.focus());

    terminalInput.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            const rawCmd = terminalInput.value.trim();
            terminalInput.value = "";

            if (!rawCmd) {
                terminalHistory.innerHTML += `<span style="color:#2ef2e4;font-weight:700;">root@mahdi-net:~#</span> \n`;
                terminalScreen.scrollTop = terminalScreen.scrollHeight;
                return;
            }

            commandHistory.push(rawCmd);
            historyIndex = commandHistory.length;

            terminalHistory.innerHTML += `<span style="color:#2ef2e4;font-weight:700;">root@mahdi-net:~#</span> <span style="color:#ffffff;">${escapeHtml(rawCmd)}</span>\n`;

            const output = executeLinuxCommand(rawCmd);
            if (output !== null) {
                terminalHistory.innerHTML += `${escapeHtml(output)}\n`;
            }

            terminalScreen.scrollTop = terminalScreen.scrollHeight;
        } else if (e.key === "ArrowUp") {
            e.preventDefault();
            if (historyIndex > 0) {
                historyIndex--;
                terminalInput.value = commandHistory[historyIndex];
            }
        } else if (e.key === "ArrowDown") {
            e.preventDefault();
            if (historyIndex < commandHistory.length - 1) {
                historyIndex++;
                terminalInput.value = commandHistory[historyIndex];
            } else {
                historyIndex = commandHistory.length;
                terminalInput.value = "";
            }
        }
    });
}

function executeLinuxCommand(cmdStr) {
    const parts = cmdStr.split(/\s+/);
    const cmd = parts[0].toLowerCase();
    const args = parts.slice(1);

    switch (cmd) {
        case "clear":
            terminalHistory.innerHTML = "";
            return null;

        case "pwd":
            return "/root/mahdi-net";

        case "whoami":
            return "mahdi (Network Engineer & Developer)";

        case "id":
            return "uid=0(root) gid=0(netops) groups=0(root),27(sudo),999(docker)";

        case "uname":
            return (args.includes("-a") || args.includes("-r"))
                ? "Linux mahdi-net 6.8.0-netcore #1 SMP PREEMPT_DYNAMIC x86_64 GNU/Linux"
                : "Linux";

        case "date":
            return new Date().toUTCString();

        case "uptime":
            return "21:45:00 up 92 days, 14:12, 1 user, load average: 0.09, 0.06, 0.04";

        case "ls":
        case "dir":
            if (args.includes("-la") || args.includes("-l")) {
                return (
                    "total 40\n" +
                    "-rw-r--r-- 1 root netops  214 Dec 24 10:15 README.md\n" +
                    "-rw-r--r-- 1 root netops  340 Dec 24 10:20 docker-compose.yml\n" +
                    "-rw-r--r-- 1 root netops  288 Dec 24 10:22 network.cfg\n" +
                    "-rwxr-xr-x 1 root netops  195 Dec 24 10:25 onion_crypto.py\n" +
                    "drwxr-xr-x 2 root netops 4096 Dec 24 10:30 voip-configs\n" +
                    "drwxr-xr-x 2 root netops 4096 Dec 24 10:32 ml-models"
                );
            }
            return "README.md  docker-compose.yml  network.cfg  onion_crypto.py  voip-configs/  ml-models/";

        case "cat":
            if (!args[0]) return "cat: missing file operand";
            return mockFileSystem[args[0]] || `cat: ${args[0]}: No such file or directory`;

        case "ip":
            return (
                "1: lo: <LOOPBACK,UP> mtu 65536\n" +
                "    inet 127.0.0.1/8 scope host lo\n" +
                "2: eth0: <BROADCAST,MULTICAST,UP> mtu 1500\n" +
                "    inet 10.10.20.5/24 brd 10.10.20.255 scope global eth0\n" +
                "3: wg0 (VPN): <POINTOPOINT,UP> mtu 1420\n" +
                "    inet 172.16.99.1/24 scope global wg0"
            );

        case "voip":
            return (
                "[VoIP Core Status]\n" +
                "Engine: Asterisk / FreePBX / Issabel\n" +
                "SIP Trunks: 4 Active | Extensions: Online | Recording: Enabled"
            );

        case "skills":
            return (
                "- Networking: Cisco, MikroTik, VLAN, VPN, Routing & Switching, DNS/DHCP\n" +
                "- VoIP: FreePBX, Issabel, Asterisk, SIP Trunks, Call Centers\n" +
                "- Servers: Linux, Windows Server 2019, Active Directory, VMware, Docker\n" +
                "- Security: Hybrid Cryptography (RSA/AES-GCM/ChaCha20), Steganography, Firewall\n" +
                "- Code & AI: Python, JavaScript, PHP/MySQL, SQL Server, TensorFlow, Scikit-Learn"
            );

        case "projects":
            return (
                "1. MiniMeet — Full-Stack Video Conferencing & Virtual Classroom\n" +
                "2. Onion Crypto CLI — Layered Encryption & Steganography Tool\n" +
                "3. Enterprise Windows Server 2019 & VMware Active Directory Lab\n" +
                "4. Cisco/MikroTik Infrastructure & FreePBX/Issabel VoIP Deployments\n" +
                "5. Neural Networks, SVM & K-Means ML Analysis Pipeline\n" +
                "6. MedicalLabDB — SQL Server Relational Database"
            );

        case "contact":
            return (
                "Email:     hello@example.com\n" +
                "Telegram:  https://t.me/imlilmehdi\n" +
                "Instagram: https://instagram.com/maybelilmehdi\n" +
                "LinkedIn:  https://www.linkedin.com/in/mehdi-torkaman-pari-059478417"
            );

        case "free":
            return (
                "              total        used        free      shared  buff/cache   available\n" +
                "Mem:           16Gi       4.1Gi       8.9Gi       180Mi       3.0Gi        11Gi\n" +
                "Swap:         4.0Gi          0B       4.0Gi"
            );

        case "df":
            return (
                "Filesystem      Size  Used Avail Use% Mounted on\n" +
                "/dev/nvme0n1p2  120G   38G   76G  34% /\n" +
                "tmpfs           8.0G  1.4M  8.0G   1% /dev/shm"
            );

        case "docker":
            if (args[0] === "ps") {
                return (
                    "CONTAINER ID   IMAGE              STATUS        PORTS                    NAMES\n" +
                    "a1f9c2e8b401   mahdi/minimeet     Up 14 days    0.0.0.0:443->443/tcp     minimeet_app\n" +
                    "b7d4e1a3c912   mahdi/voip-core    Up 29 days    0.0.0.0:5060->5060/udp   freepbx_node\n" +
                    "c9e2f8a1d305   mahdi/astro-ai     Up 6 days     127.0.0.1:8080->8080     astro_engine"
                );
            }
            return "Usage: docker ps";

        case "ps":
        case "top":
            return (
                "  PID USER      %CPU  %MEM  COMMAND\n" +
                "    1 root       0.0   0.1  systemd\n" +
                "  412 asterisk   0.8   1.2  asterisk -f\n" +
                "  685 root       1.1   1.6  dockerd\n" +
                "  924 www-data   0.5   0.9  php-fpm"
            );

        case "ping":
            if (!args[0]) return "ping: usage error: Destination address required";
            const target = args[0].slice(0, 64);
            return (
                `PING ${target} (1.1.1.1) 56(84) bytes of data.\n` +
                `64 bytes from 1.1.1.1: icmp_seq=1 ttl=58 time=11.4 ms\n` +
                `64 bytes from 1.1.1.1: icmp_seq=2 ttl=58 time=11.2 ms\n` +
                `64 bytes from 1.1.1.1: icmp_seq=3 ttl=58 time=11.7 ms\n` +
                `--- ${target} ping statistics ---\n` +
                `3 packets transmitted, 3 received, 0% packet loss`
            );

        case "echo":
            return args.join(" ");

        case "history":
            return commandHistory.map((h, i) => `  ${i + 1}  ${h}`).join("\n");

        case "help":
            return (
                "Available commands:\n" +
                "  Portfolio: skills, projects, contact, voip\n" +
                "  System:    ls, cat <file>, ip, ping <host>, docker ps, free, df, ps, uptime, uname -a, whoami, pwd, date, echo, history, clear"
            );

        default:
            return `bash: ${cmd}: command not found (type 'help')`;
    }
}

/* =======================================================
   6. CONTACT FORM HANDLER (PHP /api/contact.php)
======================================================= */
const contactForm = document.getElementById("contactForm");

if (contactForm) {
    let isSubmitting = false;

    contactForm.addEventListener("submit", async (e) => {
        e.preventDefault();
        if (isSubmitting) return;

        const submitBtn = contactForm.querySelector('button[type="submit"]');
        const status = document.getElementById("formStatus");
        const isEn = document.documentElement.lang === "en";

        const fullName = (contactForm.full_name?.value || "").trim();
        const phone = (contactForm.phone?.value || "").trim();
        const message = (contactForm.message?.value || "").trim();

        if (fullName.length < 3 || phone.length < 5 || message.length < 3) {
            const warn = isEn ? "Please fill in all required fields." : "لطفاً نام، شماره تماس و شرح درخواست را کامل وارد کنید.";
            if (status) {
                status.textContent = warn;
                status.style.color = "#f87171";
            }
            showToast(warn, true);
            return;
        }

        isSubmitting = true;
        if (submitBtn) submitBtn.disabled = true;

        if (status) {
            status.textContent = isEn ? "[PROCESSING] Sending request..." : "[در حال ارسال] ثبت درخواست...";
            status.style.color = "#2ef2e4";
        }

        try {
            const response = await fetch("./api/contact.php", {
                method: "POST",
                body: new FormData(contactForm)
            });

            const result = await response.json().catch(() => null);

            if (response.ok && result && result.success) {
                const okMsg = isEn ? "✔ Request sent successfully!" : "✔ درخواست شما با موفقیت ثبت و ارسال شد!";
                showToast(okMsg, false);
                if (status) {
                    status.textContent = okMsg;
                    status.style.color = "#2ef2e4";
                }
                contactForm.reset();
            } else {
                const errMsg = (result && result.message)
                    ? result.message
                    : (isEn ? "✖ Could not send request. Please try again." : "✖ خطایی در ارسال درخواست رخ داد. لطفاً مجدداً تلاش کنید.");
                showToast(errMsg, true);
                if (status) {
                    status.textContent = errMsg;
                    status.style.color = "#f87171";
                }
            }
        } catch (_) {
            const netErr = isEn ? "✖ Connection error. Please try again." : "✖ خطا در ارتباط با سرور. لطفاً دوباره امتحان کنید.";
            showToast(netErr, true);
            if (status) {
                status.textContent = netErr;
                status.style.color = "#f87171";
            }
        } finally {
            isSubmitting = false;
            if (submitBtn) submitBtn.disabled = false;
        }
    });
}

function showToast(message, isError = false) {
    const box = document.createElement("div");
    box.textContent = message;

    Object.assign(box.style, {
        position: "fixed",
        top: "24px",
        left: "50%",
        transform: "translateX(-50%)",
        background: "rgba(3, 18, 22, 0.96)",
        border: `1.5px solid ${isError ? "#f87171" : "#00d9cc"}`,
        color: isError ? "#fecaca" : "#2ef2e4",
        padding: "13px 24px",
        borderRadius: "10px",
        fontFamily: "'Vazirmatn', 'Fira Code', monospace",
        fontWeight: "600",
        fontSize: "0.94rem",
        zIndex: "999999",
        boxShadow: isError ? "0 0 20px rgba(248, 113, 113, 0.45)" : "0 0 24px rgba(0, 217, 204, 0.55)",
        maxWidth: "90%",
        textAlign: "center",
        transition: "opacity 0.45s ease"
    });

    document.body.appendChild(box);
    setTimeout(() => { box.style.opacity = "0"; }, 2600);
    setTimeout(() => { box.remove(); }, 3100);
}

/* =======================================================
   7. REAL-TIME CONTENT SYNC (/api/content.php)
======================================================= */
let isSyncing = false;
let syncTimer = null;

function scheduleSync(ms = 12000) {
    clearTimeout(syncTimer);
    syncTimer = setTimeout(syncContent, ms);
}

function setBilingualField(el, faVal, enVal, allowHtml = false) {
    if (!el) return;
    const isEn = document.documentElement.lang === "en";
    if (faVal) el.setAttribute("data-fa", faVal);
    if (enVal) el.setAttribute("data-en", enVal);
    const activeVal = isEn ? (enVal || el.getAttribute("data-en")) : (faVal || el.getAttribute("data-fa"));
    if (!activeVal) return;
    if (allowHtml) {
        if (el.innerHTML !== activeVal) el.innerHTML = activeVal;
    } else {
        if (el.textContent !== activeVal) el.textContent = activeVal;
    }
}

async function syncContent() {
    if (isSyncing || document.hidden) {
        scheduleSync(12000);
        return;
    }
    isSyncing = true;
    try {
        const resp = await fetch("./api/content.php?t=" + Date.now(), { cache: "no-store" });
        if (!resp.ok) return;
        const data = await resp.json();
        if (!data || typeof data !== "object") return;

        const isEn = document.documentElement.lang === "en";

        if (data.hero_title) {
            const h1 = document.querySelector(".hero-content .glitch");
            if (h1) {
                h1.setAttribute("data-text-fa", data.hero_title);
                if (data.hero_title_en) h1.setAttribute("data-text-en", data.hero_title_en);
                const t = isEn ? (data.hero_title_en || h1.getAttribute("data-text-en")) : data.hero_title;
                if (t && h1.textContent !== t) {
                    h1.setAttribute("data-text", t);
                    h1.textContent = t;
                }
            }
        }

        setBilingualField(document.getElementById("heroSubtitle"), data.hero_subtitle, data.hero_subtitle_en);
        setBilingualField(document.getElementById("heroBadgeRole"), data.hero_badge_role, data.hero_badge_role_en);
        setBilingualField(document.getElementById("heroBadgeLocation"), data.hero_badge_location, data.hero_badge_location_en);
        setBilingualField(document.getElementById("aboutMeText"), data.about_me, data.about_me_en, true);
        setBilingualField(document.getElementById("educationFullText"), data.education_full, null);
        setBilingualField(document.getElementById("researchFocusText"), data.research_focus, null);
        setBilingualField(document.getElementById("languagesText"), data.languages, null, true);
        setBilingualField(document.getElementById("interestsText"), data.interests, null);

        if (data.contact) {
            if (data.contact.email) {
                const he = document.getElementById("heroEmail");
                if (he && he.textContent !== data.contact.email) he.textContent = data.contact.email;
                const le = document.getElementById("linkEmail");
                if (le) le.href = "mailto:" + data.contact.email;
            }
            if (data.contact.telegram) {
                const lt = document.getElementById("linkTelegram");
                if (lt) lt.href = data.contact.telegram;
            }
            if (data.contact.instagram) {
                const li = document.getElementById("linkInstagram");
                if (li) li.href = data.contact.instagram;
            }
            if (data.contact.linkedin) {
                const ll = document.getElementById("linkLinkedin");
                if (ll) ll.href = data.contact.linkedin;
            }
        }

        if (data.metrics) {
            const metricMap = {
                network_voip: ["metricNetVal", "metricNetDesc"],
                security_crypto: ["metricSecVal", "metricSecDesc"],
                servers_vm: ["metricSrvVal", "metricSrvDesc"],
                dev_ai: ["metricDevVal", "metricDevDesc"]
            };
            for (const [k, [valId, descId]] of Object.entries(metricMap)) {
                const item = data.metrics[k];
                if (!item) continue;
                const valEl = document.getElementById(valId);
                if (valEl && item.value && valEl.textContent !== item.value) valEl.textContent = item.value;
                setBilingualField(document.getElementById(descId), item.desc, null);
            }
        }

        if (data.projects) {
            const projMap = {
                minimeet: "projDescMinimeet",
                onion_crypto: "projDescOnion",
                winserver_lab: "projDescWinserver",
                network_voip: "projDescVoip",
                ai_ml: "projDescAi",
                medicallab_db: "projDescDb"
            };
            for (const [k, id] of Object.entries(projMap)) {
                if (data.projects[k]) {
                    setBilingualField(document.getElementById(id), data.projects[k], null);
                }
            }
        }
    } catch (_) {
    } finally {
        isSyncing = false;
        scheduleSync(12000);
    }
}

syncContent();
document.addEventListener("visibilitychange", () => {
    if (!document.hidden) scheduleSync(600);
});

/* =======================================================
   8. ASTRO AI ASSISTANT WIDGET
======================================================= */
(function initAstroBot() {
    const bot = document.getElementById("astro-bot");
    const container = document.getElementById("astro-widget-container");
    const chatModal = document.getElementById("astro-chat-modal");
    const closeBtn = document.getElementById("astro-close-btn");
    const sendBtn = document.getElementById("astro-send-btn");
    const userInput = document.getElementById("astro-user-input");
    const messagesBox = document.getElementById("astro-messages");
    const chipsBox = document.getElementById("astroQuickChips");

    if (!bot || !container || !chatModal || !messagesBox) return;

    let chatHistory = [];
    let currentPos = "left";
    const runDuration = 4000;
    const waitDuration = 18000;
    let isGenerating = false;

    function getGreeting() {
        return (document.documentElement.lang === "en")
            ? "Hi! I'm Astro, Mahdi's AI assistant 🩵 Ask me about his networking, VoIP, security, or dev projects!"
            : "سلام! من استرو، دستیار هوشمند سایت مهدی هستم 🩵 هر سوالی درباره شبکه، پروژه‌ها یا همکاری داری بپرس!";
    }

    function resetChatMemory() {
        chatHistory = [];
        messagesBox.innerHTML = "";
        const initDiv = document.createElement("div");
        initDiv.className = "astro-msg bot";
        initDiv.textContent = getGreeting();
        messagesBox.appendChild(initDiv);
    }

    function updateBotPosition(target) {
        const maxRight = Math.max(0, container.clientWidth - bot.clientWidth);
        bot.style.left = (target === "right") ? `${maxRight}px` : "0px";
    }

    function startMovementCycle() {
        bot.classList.remove("breathing", "face-left");
        bot.classList.add("running");
        currentPos = "right";
        updateBotPosition("right");

        setTimeout(() => {
            bot.classList.remove("running");
            bot.classList.add("breathing");

            setTimeout(() => {
                bot.classList.remove("breathing");
                bot.classList.add("running", "face-left");
                currentPos = "left";
                updateBotPosition("left");

                setTimeout(() => {
                    bot.classList.remove("running", "face-left");
                    bot.classList.add("breathing");
                    setTimeout(startMovementCycle, waitDuration);
                }, runDuration);
            }, waitDuration);
        }, runDuration);
    }

    window.addEventListener("resize", () => {
        if (!bot.classList.contains("running")) {
            bot.style.transition = "none";
            updateBotPosition(currentPos);
            setTimeout(() => {
                bot.style.transition = `left ${runDuration / 1000}s linear, transform 0.25s ease`;
            }, 50);
        }
    });

    setTimeout(startMovementCycle, 1200);

    function toggleModal() {
        chatModal.classList.toggle("open");
        if (chatModal.classList.contains("open")) {
            chatModal.style.direction = (document.documentElement.lang === "en") ? "ltr" : "rtl";
            if (chatHistory.length === 0) resetChatMemory();
            userInput?.focus();
        } else {
            resetChatMemory();
        }
    }

    bot.addEventListener("click", toggleModal);
    bot.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
            e.preventDefault();
            toggleModal();
        }
    });

    closeBtn?.addEventListener("click", () => {
        chatModal.classList.remove("open");
        resetChatMemory();
    });

    function appendMessage(text, sender) {
        const msgDiv = document.createElement("div");
        msgDiv.className = `astro-msg ${sender}`;
        msgDiv.textContent = text;
        messagesBox.appendChild(msgDiv);
        messagesBox.scrollTop = messagesBox.scrollHeight;
        return msgDiv;
    }

    async function sendMessage(presetText = null) {
        if (isGenerating) return;
        const text = (presetText !== null ? presetText : userInput.value).trim();
        if (!text) return;

        const isEn = document.documentElement.lang === "en";
        isGenerating = true;
        userInput.disabled = true;
        sendBtn.disabled = true;
        userInput.value = "";

        appendMessage(text, "user");
        const loadingMsg = appendMessage(isEn ? "Thinking..." : "در حال فکر کردن...", "bot");

        chatHistory.push({ role: "user", content: text });
        if (chatHistory.length > 20) chatHistory = chatHistory.slice(-20);

        try {
            const resp = await fetch("./api/astro.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    lang: isEn ? "en" : "fa",
                    messages: chatHistory
                })
            });

            const data = await resp.json().catch(() => null);
            const reply = data?.choices?.[0]?.message?.content;

            if (reply) {
                loadingMsg.textContent = reply;
                chatHistory.push({ role: "assistant", content: reply });
                if (chatHistory.length > 20) chatHistory = chatHistory.slice(-20);
            } else {
                loadingMsg.textContent = isEn
                    ? "Could not reach Astro right now. Please try again."
                    : "متأسفانه پاسخی دریافت نشد. لطفاً دوباره امتحان کن.";
            }
        } catch (_) {
            loadingMsg.textContent = isEn
                ? "Connection error. Please try again."
                : "خطا در ارتباط با سرور. لطفاً مجدداً تلاش کن.";
        } finally {
            isGenerating = false;
            userInput.disabled = false;
            sendBtn.disabled = false;
            userInput.focus();
        }
    }

    sendBtn?.addEventListener("click", () => sendMessage());
    userInput?.addEventListener("keydown", (e) => {
        if (e.key === "Enter") {
            e.preventDefault();
            sendMessage();
        }
    });

    chipsBox?.addEventListener("click", (e) => {
        const chip = e.target.closest(".astro-chip");
        if (!chip) return;
        sendMessage(chip.textContent.trim());
    });
})();
