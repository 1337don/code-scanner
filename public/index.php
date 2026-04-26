<?php
// Route /scan to the scan handler
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($uri === '/scan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/../src/scan.php';
    exit;
}
if ($uri === '/scan' && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    require __DIR__ . '/../src/scan.php';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vulnrz3</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700;800&display=swap');
        * { font-family: 'JetBrains Mono', monospace; }
        .spinner { border: 2px solid rgba(255,255,255,0.06); border-top-color: #e2e8f0; border-radius: 50%; width: 20px; height: 20px; animation: spin 0.6s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .fade-in { animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:translateY(0); } }
        textarea:focus { outline: none; border-color: #334155; }
        .sev-critical { background: #7f1d1d; color: #fca5a5; }
        .sev-high { background: #78350f; color: #fdba74; }
        .sev-medium { background: #713f12; color: #fde047; }
        .sev-low { background: #1e3a5f; color: #93c5fd; }
        ::selection { background: #1e293b; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #0a0a0a; }
        ::-webkit-scrollbar-thumb { background: #1e293b; border-radius: 3px; }
    </style>
</head>
<body class="bg-black text-neutral-300 min-h-screen">

    <!-- Header -->
    <header class="border-b border-neutral-900 sticky top-0 z-50 bg-black/90 backdrop-blur-sm">
        <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
            <div>
                <h1 class="text-lg font-bold text-white tracking-tight">Vulnrz3</h1>
                <p class="text-[11px] text-neutral-600">.NET / Angular / OWASP Top 10</p>
            </div>
            <div class="text-[10px] text-neutral-700 text-right leading-relaxed">
                The ghost in the machine
            </div>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 py-8">

        <!-- Input -->
        <div id="input-section">
            <div class="mb-5">
                <select id="language" class="bg-neutral-950 border border-neutral-800 rounded px-3 py-2 text-xs text-neutral-400 focus:border-neutral-700 transition w-full sm:w-72">
                    <option>C# / ASP.NET Core</option>
                    <option>C# / ASP.NET MVC</option>
                    <option>Angular (TypeScript)</option>
                    <option>Angular HTML Template</option>
                    <option>appsettings.json / Web.config</option>
                </select>
            </div>

            <div class="mb-4">
                <textarea id="code-input"
                    class="w-full bg-neutral-950 border border-neutral-800 rounded-lg px-4 py-3 text-[13px] text-emerald-400/80 placeholder-neutral-700 resize-none transition"
                    style="height: 600px;"
                    placeholder="// paste code here"
                    spellcheck="false"></textarea>
                <div class="flex justify-between mt-1.5">
                    <span class="text-[10px] text-neutral-700" id="char-count">0</span>
                    <span class="text-[10px] text-neutral-700">50KB max</span>
                </div>
            </div>

            <button id="scan-btn" onclick="scanCode()"
                class="px-8 py-2.5 bg-white text-black font-bold rounded text-xs hover:bg-neutral-200 active:bg-neutral-300 transition disabled:opacity-20 disabled:cursor-not-allowed flex items-center gap-2">
                <span id="btn-text">SCAN</span>
                <div id="btn-spinner" class="spinner hidden"></div>
            </button>

            <div id="error-box" class="hidden mt-3 p-3 border border-red-900/50 rounded text-red-400 text-xs bg-red-950/20"></div>
        </div>

        <!-- Results -->
        <div id="results-section" class="hidden mt-8 fade-in">

            <div id="risk-banner" class="rounded-lg p-5 mb-6 text-center border"></div>

            <div class="grid grid-cols-4 gap-3 mb-6" id="stats-row"></div>

            <div id="findings-list" class="space-y-3 mb-6"></div>

            <div class="flex gap-2 pt-5 border-t border-neutral-900">
                <button onclick="copyMarkdown()" class="px-5 py-2 bg-neutral-900 hover:bg-neutral-800 rounded text-[11px] font-semibold transition text-neutral-400">
                    Copy Markdown
                </button>
                <button onclick="resetForm()" class="px-5 py-2 border border-neutral-800 hover:border-neutral-700 rounded text-[11px] font-semibold transition text-neutral-500">
                    Reset
                </button>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="border-t border-neutral-900 mt-16 py-8">
        <div class="max-w-4xl mx-auto px-6 text-center">
            <div class="text-[11px] text-neutral-600 italic mb-2">The ghost in the machine</div>
            <div class="text-[12px] text-neutral-500 font-bold">H.AlMuhannadi</div>
            <a href="https://github.com/1337don" target="_blank" class="text-[10px] text-neutral-700 hover:text-neutral-500 transition">github.com/1337don</a>
        </div>
    </footer>

<script>
let lastResult = null;

const codeInput = document.getElementById('code-input');
const charCount = document.getElementById('char-count');
codeInput.addEventListener('input', () => {
    charCount.textContent = codeInput.value.length.toLocaleString();
});

async function scanCode() {
    const code = codeInput.value.trim();
    const language = document.getElementById('language').value;
    const btn = document.getElementById('scan-btn');
    const btnText = document.getElementById('btn-text');
    const spinner = document.getElementById('btn-spinner');
    const errorBox = document.getElementById('error-box');
    const resultsSection = document.getElementById('results-section');

    if (!code) { showError('Paste code first.'); return; }
    if (code.length > 51200) { showError('Too large. 50KB max.'); return; }

    btn.disabled = true;
    btnText.textContent = 'SCANNING';
    spinner.classList.remove('hidden');
    errorBox.classList.add('hidden');
    resultsSection.classList.add('hidden');

    try {
        const res = await fetch('/scan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ code, language }),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Scan failed');
        lastResult = { ...data, language };
        renderResults(data);
    } catch (err) {
        showError(err.message);
    } finally {
        btn.disabled = false;
        btnText.textContent = 'SCAN';
        spinner.classList.add('hidden');
    }
}

function showError(msg) {
    const box = document.getElementById('error-box');
    box.textContent = msg;
    box.classList.remove('hidden');
}

function renderResults(data) {
    const section = document.getElementById('results-section');
    section.classList.remove('hidden');
    section.classList.add('fade-in');

    const risk = (data.overall_risk || 'None').toLowerCase();
    const banner = document.getElementById('risk-banner');
    const bc = {
        critical: { border: 'border-red-900/60', bg: 'bg-red-950/30', text: 'text-red-400', label: 'CRITICAL' },
        high:     { border: 'border-orange-900/60', bg: 'bg-orange-950/20', text: 'text-orange-400', label: 'HIGH' },
        medium:   { border: 'border-yellow-900/60', bg: 'bg-yellow-950/20', text: 'text-yellow-400', label: 'MEDIUM' },
        low:      { border: 'border-blue-900/60', bg: 'bg-blue-950/20', text: 'text-blue-400', label: 'LOW' },
        none:     { border: 'border-green-900/60', bg: 'bg-green-950/20', text: 'text-green-400', label: 'CLEAN' },
    }[risk] || { border: 'border-green-900/60', bg: 'bg-green-950/20', text: 'text-green-400', label: 'CLEAN' };
    banner.className = `rounded-lg p-5 text-center ${bc.border} ${bc.bg}`;
    banner.innerHTML = `<div class="text-2xl font-black ${bc.text}">${bc.label}</div>
        <div class="text-[11px] mt-1 text-neutral-500">${data.summary?.total || 0} findings</div>`;

    const stats = document.getElementById('stats-row');
    const s = data.summary || {};
    stats.innerHTML = [
        { l: 'CRIT', c: s.critical||0, color: 'red' },
        { l: 'HIGH', c: s.high||0, color: 'orange' },
        { l: 'MED', c: s.medium||0, color: 'yellow' },
        { l: 'LOW', c: s.low||0, color: 'blue' },
    ].map(x => `
        <div class="bg-neutral-950 border border-neutral-900 rounded p-3 text-center">
            <div class="text-xl font-black text-${x.color}-400">${x.c}</div>
            <div class="text-[9px] text-neutral-600 mt-0.5 tracking-widest">${x.l}</div>
        </div>
    `).join('');

    const list = document.getElementById('findings-list');
    if (!data.findings || data.findings.length === 0) {
        list.innerHTML = `<div class="text-center py-10 text-neutral-600 text-sm">No vulnerabilities.</div>`;
        return;
    }

    list.innerHTML = data.findings.map((f, i) => {
        const sev = (f.severity || 'low').toLowerCase();
        const snippet = esc(f.code_snippet || '');
        const cwe = f.cwe ? `<span class="text-[10px] px-1.5 py-0.5 rounded bg-neutral-900 text-neutral-500">${esc(f.cwe)}</span>` : '';
        const line = f.line ? `<span class="text-[10px] px-1.5 py-0.5 rounded bg-neutral-900 text-neutral-500">:${f.line}</span>` : '';

        return `
        <div class="bg-neutral-950 border border-neutral-900 rounded-lg p-4 fade-in" style="animation-delay:${i*40}ms">
            <div class="flex flex-wrap items-center gap-1.5 mb-2">
                <span class="text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider sev-${sev}">${esc(f.severity)}</span>
                <span class="text-[10px] px-2 py-0.5 rounded bg-neutral-900 text-neutral-400">${esc(f.category || '')}</span>
                ${line} ${cwe}
            </div>
            <div class="text-[13px] font-bold text-neutral-200 mb-2">${esc(f.issue || '')}</div>
            ${snippet ? `<div class="bg-black border border-neutral-900 rounded p-3 mb-2 text-[12px] text-red-400/80 overflow-x-auto whitespace-pre-wrap break-all">${snippet}</div>` : ''}
            ${f.recommendation ? `
            <div class="border-l-2 border-emerald-900 pl-3 mt-2">
                <div class="text-[10px] font-bold text-emerald-600 uppercase tracking-wider mb-1">FIX</div>
                <div class="text-[12px] text-neutral-400 leading-relaxed">${esc(f.recommendation)}</div>
            </div>` : ''}
        </div>`;
    }).join('');

    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function esc(s) {
    if (!s) return '';
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function copyMarkdown() {
    if (!lastResult) return;
    const r = lastResult;
    let md = `# Vulnrz3 Scan Report\n\n`;
    md += `**Language:** ${r.language || '?'}\n`;
    md += `**Risk:** ${r.overall_risk || 'None'}\n`;
    md += `**Findings:** ${r.summary?.total || 0}\n\n---\n\n`;
    (r.findings || []).forEach((f, i) => {
        md += `## ${i+1}. [${f.severity}] ${f.issue}\n\n`;
        md += `- **Category:** ${f.category || 'N/A'}\n`;
        if (f.line) md += `- **Line:** ${f.line}\n`;
        if (f.cwe) md += `- **CWE:** ${f.cwe}\n`;
        if (f.code_snippet) md += `\n\`\`\`\n${f.code_snippet}\n\`\`\`\n`;
        if (f.recommendation) md += `\n**Fix:** ${f.recommendation}\n`;
        md += `\n---\n\n`;
    });
    md += `\n---\n*Vulnrz3 — H.AlMuhannadi*\n`;
    navigator.clipboard.writeText(md).then(() => {
        const btn = event.target.closest('button');
        const orig = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(() => { btn.textContent = orig; }, 1500);
    });
}

function resetForm() {
    document.getElementById('results-section').classList.add('hidden');
    document.getElementById('code-input').value = '';
    document.getElementById('char-count').textContent = '0';
    document.getElementById('code-input').focus();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
</body>
</html>
