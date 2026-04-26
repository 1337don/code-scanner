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
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>.NET / Angular Security Scanner</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .mono { font-family: 'JetBrains Mono', monospace; }
        textarea, .code-block { font-family: 'JetBrains Mono', monospace; }
        .code-block { white-space: pre-wrap; word-break: break-all; }
        .spinner { border: 3px solid rgba(255,255,255,0.1); border-top-color: #3b82f6; border-radius: 50%; width: 28px; height: 28px; animation: spin 0.7s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .fade-in { animation: fadeIn 0.4s ease-out; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }
        .pulse-border { animation: pulseBorder 2s ease-in-out infinite; }
        @keyframes pulseBorder { 0%,100% { border-color: rgba(59,130,246,0.3); } 50% { border-color: rgba(59,130,246,0.7); } }
        textarea:focus { outline: none; box-shadow: 0 0 0 2px rgba(59,130,246,0.5); }
        .sev-critical { background: #991b1b; color: #fca5a5; }
        .sev-high { background: #92400e; color: #fdba74; }
        .sev-medium { background: #854d0e; color: #fde047; }
        .sev-low { background: #1e3a5f; color: #93c5fd; }
    </style>
</head>
<body class="bg-slate-900 text-gray-100 min-h-screen">

    <!-- Header -->
    <header class="border-b border-slate-700/50 bg-slate-900/80 backdrop-blur-sm sticky top-0 z-50">
        <div class="max-w-5xl mx-auto px-6 py-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center font-black text-lg">S</div>
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight">.NET / Angular Security Scanner</h1>
                    <p class="text-sm text-slate-400">OWASP Top 10 Code Analysis</p>
                </div>
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-6 py-10">

        <!-- Input Section -->
        <div id="input-section">
            <div class="mb-6">
                <p class="text-slate-300 text-base leading-relaxed">Paste your <span class="text-blue-400 font-semibold">C#</span>, <span class="text-blue-400 font-semibold">ASP.NET</span>, or <span class="text-blue-400 font-semibold">Angular</span> code. Get instant security findings.</p>
            </div>

            <!-- Language Selector -->
            <div class="mb-4">
                <label class="block text-sm font-medium text-slate-400 mb-2">Language / Framework</label>
                <select id="language" class="w-full sm:w-80 bg-slate-800 border border-slate-600 rounded-lg px-4 py-2.5 text-sm text-gray-200 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                    <option>C# / ASP.NET Core</option>
                    <option>C# / ASP.NET MVC</option>
                    <option>Angular (TypeScript)</option>
                    <option>Angular HTML Template</option>
                    <option>appsettings.json / Web.config</option>
                </select>
            </div>

            <!-- Code Input -->
            <div class="mb-5">
                <label class="block text-sm font-medium text-slate-400 mb-2">Code</label>
                <textarea id="code-input"
                    class="w-full bg-slate-950 border border-slate-700 rounded-xl px-5 py-4 text-sm text-green-300 placeholder-slate-600 resize-none transition pulse-border"
                    style="height: 600px;"
                    placeholder="// Paste your code here...
// Supports: C#, ASP.NET Core/MVC, Angular TypeScript, Angular Templates, appsettings.json, Web.config

[HttpPost]
public IActionResult Login(string username, string password)
{
    var query = $&quot;SELECT * FROM Users WHERE Username='{username}' AND Password='{password}'&quot;;
    // ...
}"
                    spellcheck="false"></textarea>
                <div class="flex justify-between mt-2">
                    <span class="text-xs text-slate-500" id="char-count">0 characters</span>
                    <span class="text-xs text-slate-500">Max 50KB</span>
                </div>
            </div>

            <!-- Scan Button -->
            <button id="scan-btn" onclick="scanCode()"
                class="w-full sm:w-auto px-10 py-3.5 bg-blue-600 hover:bg-blue-500 active:bg-blue-700 text-white font-bold rounded-xl text-base transition-all duration-150 flex items-center justify-center gap-3 disabled:opacity-40 disabled:cursor-not-allowed">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span id="btn-text">Scan Code</span>
                <div id="btn-spinner" class="spinner hidden"></div>
            </button>

            <!-- Error -->
            <div id="error-box" class="hidden mt-4 p-4 bg-red-900/30 border border-red-700/50 rounded-xl text-red-300 text-sm"></div>
        </div>

        <!-- Results Section -->
        <div id="results-section" class="hidden mt-10 fade-in">

            <!-- Overall Risk Banner -->
            <div id="risk-banner" class="rounded-2xl p-6 mb-8 text-center"></div>

            <!-- Summary Stats -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8" id="stats-row"></div>

            <!-- Findings -->
            <div id="findings-list" class="space-y-4 mb-8"></div>

            <!-- Actions -->
            <div class="flex flex-wrap gap-3 pt-6 border-t border-slate-700/50">
                <button onclick="copyMarkdown()" class="px-6 py-2.5 bg-slate-700 hover:bg-slate-600 rounded-lg text-sm font-semibold transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10"/></svg>
                    Copy Report as Markdown
                </button>
                <button onclick="resetForm()" class="px-6 py-2.5 bg-blue-600/20 hover:bg-blue-600/30 text-blue-400 border border-blue-600/30 rounded-lg text-sm font-semibold transition">
                    Scan Another
                </button>
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-800 mt-20 py-6 text-center text-xs text-slate-500">
        Powered by OpenAI GPT-4o-mini &mdash; .NET &amp; Angular Focused
    </footer>

<script>
let lastResult = null;

const codeInput = document.getElementById('code-input');
const charCount = document.getElementById('char-count');
codeInput.addEventListener('input', () => {
    charCount.textContent = codeInput.value.length.toLocaleString() + ' characters';
});

async function scanCode() {
    const code = codeInput.value.trim();
    const language = document.getElementById('language').value;
    const btn = document.getElementById('scan-btn');
    const btnText = document.getElementById('btn-text');
    const spinner = document.getElementById('btn-spinner');
    const errorBox = document.getElementById('error-box');
    const resultsSection = document.getElementById('results-section');

    if (!code) {
        showError('Paste some code first.');
        return;
    }
    if (code.length > 51200) {
        showError('Code too large. Maximum 50KB.');
        return;
    }

    // UI: loading
    btn.disabled = true;
    btnText.textContent = 'Analyzing...';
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

        if (!res.ok) {
            throw new Error(data.error || 'Scan failed');
        }

        lastResult = { ...data, language };
        renderResults(data);

    } catch (err) {
        showError(err.message || 'Something went wrong. Try again.');
    } finally {
        btn.disabled = false;
        btnText.textContent = 'Scan Code';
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

    // Risk Banner
    const risk = (data.overall_risk || 'None').toLowerCase();
    const banner = document.getElementById('risk-banner');
    const bannerConfig = {
        critical: { bg: 'bg-gradient-to-r from-red-900 to-red-800', text: 'text-red-100', icon: '!!', label: 'CRITICAL RISK' },
        high:     { bg: 'bg-gradient-to-r from-orange-900 to-orange-800', text: 'text-orange-100', icon: '!', label: 'HIGH RISK' },
        medium:   { bg: 'bg-gradient-to-r from-yellow-900 to-yellow-800', text: 'text-yellow-100', icon: '~', label: 'MEDIUM RISK' },
        low:      { bg: 'bg-gradient-to-r from-blue-900 to-blue-800', text: 'text-blue-100', icon: 'i', label: 'LOW RISK' },
        none:     { bg: 'bg-gradient-to-r from-green-900 to-green-800', text: 'text-green-100', icon: '✓', label: 'NO VULNERABILITIES FOUND' },
    };
    const bc = bannerConfig[risk] || bannerConfig.none;
    banner.className = `rounded-2xl p-6 text-center ${bc.bg}`;
    banner.innerHTML = `<div class="text-3xl font-black ${bc.text}">${bc.label}</div>
        <div class="text-sm mt-1 opacity-70">${data.summary?.total || 0} finding${(data.summary?.total||0)!==1?'s':''} detected</div>`;

    // Stats
    const stats = document.getElementById('stats-row');
    const s = data.summary || {};
    stats.innerHTML = [
        { label: 'Critical', count: s.critical||0, color: 'red' },
        { label: 'High', count: s.high||0, color: 'orange' },
        { label: 'Medium', count: s.medium||0, color: 'yellow' },
        { label: 'Low', count: s.low||0, color: 'blue' },
    ].map(x => `
        <div class="bg-slate-800/60 border border-slate-700/50 rounded-xl p-4 text-center">
            <div class="text-3xl font-black text-${x.color}-400">${x.count}</div>
            <div class="text-xs text-slate-400 mt-1 font-semibold uppercase tracking-wider">${x.label}</div>
        </div>
    `).join('');

    // Findings
    const list = document.getElementById('findings-list');
    if (!data.findings || data.findings.length === 0) {
        list.innerHTML = `<div class="text-center py-12 text-slate-400">
            <div class="text-5xl mb-4">&#9989;</div>
            <div class="text-lg font-semibold">No vulnerabilities detected</div>
            <div class="text-sm mt-1">The code appears to follow security best practices.</div>
        </div>`;
        return;
    }

    list.innerHTML = data.findings.map((f, i) => {
        const sev = (f.severity || 'low').toLowerCase();
        const sevClass = `sev-${sev}`;
        const snippet = escapeHtml(f.code_snippet || '');
        const cwe = f.cwe ? `<span class="text-xs px-2 py-0.5 rounded bg-slate-700 text-slate-300 mono">${escapeHtml(f.cwe)}</span>` : '';
        const line = f.line ? `<span class="text-xs px-2 py-0.5 rounded bg-slate-700 text-slate-300 mono">Line ${f.line}</span>` : '';

        return `
        <div class="bg-slate-800/60 border border-slate-700/40 rounded-xl p-5 fade-in" style="animation-delay:${i*60}ms">
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <span class="text-xs font-bold px-2.5 py-1 rounded-md uppercase tracking-wider ${sevClass}">${escapeHtml(f.severity)}</span>
                <span class="text-xs px-2.5 py-1 rounded-md bg-slate-700/80 text-slate-300 font-semibold">${escapeHtml(f.category || '')}</span>
                ${line} ${cwe}
            </div>
            <h3 class="text-base font-bold text-gray-100 mb-3">${escapeHtml(f.issue || '')}</h3>
            ${snippet ? `<div class="bg-slate-950 border border-slate-700/50 rounded-lg p-4 mb-3 text-sm text-red-300 code-block overflow-x-auto">${snippet}</div>` : ''}
            ${f.recommendation ? `
            <div class="bg-green-900/15 border border-green-800/30 rounded-lg p-4">
                <div class="text-xs font-bold text-green-400 uppercase tracking-wider mb-1.5">How to fix</div>
                <div class="text-sm text-green-200/90 leading-relaxed">${escapeHtml(f.recommendation)}</div>
            </div>` : ''}
        </div>`;
    }).join('');

    // Scroll to results
    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function copyMarkdown() {
    if (!lastResult) return;
    const r = lastResult;
    let md = `# Security Scan Report\n\n`;
    md += `**Language:** ${r.language || 'Unknown'}\n`;
    md += `**Overall Risk:** ${r.overall_risk || 'None'}\n`;
    md += `**Total Findings:** ${r.summary?.total || 0} (Critical: ${r.summary?.critical||0}, High: ${r.summary?.high||0}, Medium: ${r.summary?.medium||0}, Low: ${r.summary?.low||0})\n\n`;
    md += `---\n\n`;

    (r.findings || []).forEach((f, i) => {
        md += `## ${i+1}. [${f.severity}] ${f.issue}\n\n`;
        md += `- **Category:** ${f.category || 'N/A'}\n`;
        if (f.line) md += `- **Line:** ${f.line}\n`;
        if (f.cwe) md += `- **CWE:** ${f.cwe}\n`;
        if (f.code_snippet) md += `\n\`\`\`\n${f.code_snippet}\n\`\`\`\n`;
        if (f.recommendation) md += `\n**Fix:** ${f.recommendation}\n`;
        md += `\n---\n\n`;
    });

    navigator.clipboard.writeText(md).then(() => {
        const btn = event.target.closest('button');
        const orig = btn.innerHTML;
        btn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg> Copied!';
        btn.classList.add('bg-green-700');
        setTimeout(() => { btn.innerHTML = orig; btn.classList.remove('bg-green-700'); }, 2000);
    });
}

function resetForm() {
    document.getElementById('results-section').classList.add('hidden');
    document.getElementById('code-input').value = '';
    document.getElementById('char-count').textContent = '0 characters';
    document.getElementById('code-input').focus();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>
</body>
</html>
