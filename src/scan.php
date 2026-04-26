<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Load .env
$envPath = __DIR__ . '/..';
if (file_exists($envPath . '/.env')) {
    $dotenv = Dotenv::createImmutable($envPath);
    $dotenv->load();
}

$apiKey = $_ENV['OPENAI_API_KEY'] ?? getenv('OPENAI_API_KEY') ?: '';
if (!$apiKey) {
    http_response_code(500);
    echo json_encode(['error' => 'OpenAI API key not configured']);
    exit;
}

// Parse input
$input = json_decode(file_get_contents('php://input'), true);
$code = trim($input['code'] ?? '');
$language = trim($input['language'] ?? '');

if (!$code) {
    http_response_code(400);
    echo json_encode(['error' => 'No code provided']);
    exit;
}

if (strlen($code) > 51200) {
    http_response_code(400);
    echo json_encode(['error' => 'Code too large. Maximum 50KB allowed.']);
    exit;
}

$validLanguages = [
    'C# / ASP.NET Core',
    'C# / ASP.NET MVC',
    'Angular (TypeScript)',
    'Angular HTML Template',
    'appsettings.json / Web.config',
];

if (!in_array($language, $validLanguages)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid language selection']);
    exit;
}

// Build the prompt
$prompt = <<<PROMPT
You are a senior security engineer specialized in .NET and Angular applications. Analyze the following {$language} code against the OWASP Top 10 (2021).

Focus on these framework-specific vulnerabilities:

FOR C# / ASP.NET CODE:
- Missing [Authorize] attributes on controllers/actions
- Missing [ValidateAntiForgeryToken] on POST endpoints
- SQL injection via raw SQL or string concatenation in EF Core
- Hardcoded connection strings, API keys, or secrets
- Insecure deserialization (BinaryFormatter, JavaScriptSerializer)
- Weak password hashing (MD5, SHA1, plain text)
- Missing HTTPS enforcement (UseHttpsRedirection)
- CORS misconfiguration (AllowAnyOrigin with credentials)
- Mass assignment vulnerabilities (binding sensitive fields)
- Path traversal in file operations
- Open redirects via Redirect(url) with user input
- Missing rate limiting
- Verbose error messages exposing stack traces
- Missing input validation
- ABP-specific: missing permission checks on AppServices
- LDAP/Command injection
- XXE in XML parsing

FOR ANGULAR / TYPESCRIPT CODE:
- bypassSecurityTrustHtml/Script/Url misuse
- innerHTML binding with unsanitized data
- eval() or Function() with user input
- API keys/secrets in environment.ts or hardcoded
- Missing CSRF token handling in HttpClient
- Insecure direct object references in routes
- Missing route guards (CanActivate)
- localStorage/sessionStorage storing sensitive data (tokens, PII)
- XSS via [innerHTML] or DomSanitizer bypass
- Open redirects in router.navigate
- Exposed debug/console.log with sensitive data
- Insecure http:// API calls
- Missing Content Security Policy
- JWT stored insecurely

FOR appsettings.json / Web.config:
- Hardcoded production secrets
- Connection strings with embedded passwords
- Debug mode enabled in production
- Detailed errors exposed
- Missing HSTS configuration

Be precise — only report real issues, not theoretical ones. Skip findings that are clearly safe.

Return ONLY valid JSON in this exact format:

{
  "findings": [
    {
      "severity": "Critical|High|Medium|Low",
      "category": "A01-Broken Access Control",
      "line": 12,
      "issue": "Short description (max 15 words)",
      "recommendation": "Specific fix with code example if helpful",
      "code_snippet": "The exact vulnerable line(s)",
      "cwe": "CWE-XXX (if applicable)"
    }
  ],
  "summary": {
    "total": 0,
    "critical": 0,
    "high": 0,
    "medium": 0,
    "low": 0
  },
  "overall_risk": "Critical|High|Medium|Low|None"
}

If no vulnerabilities found, return findings: [] and overall_risk: "None".

CODE TO ANALYZE ({$language}):
{$code}
PROMPT;

// Call OpenAI
$payload = json_encode([
    'model' => 'gpt-4o-mini',
    'temperature' => 0.2,
    'max_tokens' => 4000,
    'response_format' => ['type' => 'json_object'],
    'messages' => [
        [
            'role' => 'system',
            'content' => 'You are a security code analyzer. Always respond with valid JSON only.',
        ],
        [
            'role' => 'user',
            'content' => $prompt,
        ],
    ],
]);

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
    ],
    CURLOPT_TIMEOUT => 60,
    CURLOPT_CONNECTTIMEOUT => 10,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    http_response_code(502);
    echo json_encode(['error' => 'Failed to connect to AI service: ' . $curlError]);
    exit;
}

if ($httpCode !== 200) {
    $errorData = json_decode($response, true);
    $errorMsg = $errorData['error']['message'] ?? 'AI service returned HTTP ' . $httpCode;
    http_response_code(502);
    echo json_encode(['error' => $errorMsg]);
    exit;
}

$data = json_decode($response, true);
$content = $data['choices'][0]['message']['content'] ?? '';

if (!$content) {
    http_response_code(502);
    echo json_encode(['error' => 'Empty response from AI service']);
    exit;
}

// Parse and validate the JSON response
$result = json_decode($content, true);
if (!$result || !isset($result['findings'])) {
    // Try to extract JSON from the response if wrapped in markdown
    if (preg_match('/\{[\s\S]*\}/m', $content, $matches)) {
        $result = json_decode($matches[0], true);
    }
    if (!$result || !isset($result['findings'])) {
        http_response_code(502);
        echo json_encode(['error' => 'Invalid response format from AI']);
        exit;
    }
}

echo json_encode($result);
