<?php
declare(strict_types=1);

// Credentials belong outside this public directory. See config/ai-config.example.php.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Use POST to ask the portfolio assistant a question.']);
}
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$expectedScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$expectedOrigin = $expectedScheme . '://' . ($_SERVER['HTTP_HOST'] ?? '');
if (($origin !== '' && !hash_equals($expectedOrigin, $origin)) || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
    respond(403, ['error' => 'Please use the assistant from this portfolio website.']);
}
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    respond(415, ['error' => 'Send a JSON request.']);
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 32768) {
    respond(413, ['error' => 'This conversation is too long. Please start a shorter question.']);
}
$raw = file_get_contents('php://input', false, null, 0, 32769);
if ($raw === false || strlen($raw) > 32768) respond(413, ['error' => 'The request is too large.']);
$input = json_decode($raw, true);
if (!is_array($input)) respond(400, ['error' => 'The request must contain valid JSON.']);
$message = $input['message'] ?? null;
if (!is_string($message) || trim($message) === '' || strlen($message) > 4800) {
    respond(400, ['error' => 'Enter a question of up to 1,200 characters.']);
}
$message = trim($message);
if (function_exists('mb_strlen') && mb_strlen($message, 'UTF-8') > 1200) respond(400, ['error' => 'Keep your question under 1,200 characters.']);
$history = $input['history'] ?? [];
if (!is_array($history) || count($history) > 12) respond(400, ['error' => 'The conversation history is too long.']);
$messages = [];
$historyLength = 0;
foreach ($history as $item) {
    if (!is_array($item) || !in_array($item['role'] ?? '', ['user', 'assistant'], true) || !is_string($item['content'] ?? null)) {
        respond(400, ['error' => 'The conversation history is invalid.']);
    }
    $historyLength += strlen($item['content']);
    if (strlen($item['content']) > 6000 || $historyLength > 24000) respond(400, ['error' => 'The conversation history is too long.']);
    $messages[] = ['role' => $item['role'], 'content' => $item['content']];
}
$configPath = getenv('PORTFOLIO_AI_CONFIG') ?: dirname(__DIR__) . '/.portfolio-private/config.php';
$config = [];
if (is_file($configPath)) {
    $loaded = require $configPath;
    if (is_array($loaded)) $config = $loaded;
}
$key = getenv('PORTFOLIO_AI_API_KEY') ?: ($config['api_key'] ?? '');
$model = getenv('PORTFOLIO_AI_MODEL') ?: ($config['model'] ?? 'openai/gpt-oss-20b');
if (!is_string($key) || $key === '') respond(503, ['error' => 'The AI assistant is not configured on this preview yet. You can explore the project notes or contact Niroj directly.']);
if (!function_exists('curl_init')) respond(503, ['error' => 'The AI assistant is temporarily unavailable on this server.']);

// Rate-limit before contacting the provider. Counters live outside the document root.
$rateDir = dirname($configPath) . '/rate';
if (!is_dir($rateDir) && !@mkdir($rateDir, 0700, true) && !is_dir($rateDir)) respond(503, ['error' => 'The assistant is temporarily unavailable.']);
$bucket = hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown', $key);
$rateFile = @fopen($rateDir . '/' . $bucket . '.json', 'c+');
if (!$rateFile || !flock($rateFile, LOCK_EX)) respond(503, ['error' => 'The assistant is temporarily unavailable.']);
$rate = json_decode(stream_get_contents($rateFile), true);
$now = time();
if (!is_array($rate) || ($rate['start'] ?? 0) < $now - 3600) $rate = ['start' => $now, 'count' => 0];
if ($rate['count'] >= 30) {
    flock($rateFile, LOCK_UN); fclose($rateFile);
    header('Retry-After: ' . max(1, 3600 - ($now - $rate['start'])));
    respond(429, ['error' => 'The assistant has reached its hourly request limit. Please explore the project notes or try again later.']);
}
$rate['count']++;
rewind($rateFile); ftruncate($rateFile, 0); fwrite($rateFile, json_encode($rate)); fflush($rateFile); flock($rateFile, LOCK_UN); fclose($rateFile);
$context = json_decode((string) @file_get_contents(__DIR__ . '/portfolio-context.json'), true);
if (!is_array($context) || !is_array($context['projects'] ?? null)) respond(503, ['error' => 'The assistant cannot load its project information right now.']);
foreach (($context['moreProjects'] ?? []) as $i => $entry) {
    $entry['id'] = $entry['id'] ?? trim(strtolower(preg_replace('/[^a-z0-9]+/i', '-', $entry['name'] ?? '')), '-');
    $entry['description'] = $entry['description'] ?? $entry['text'] ?? '';
    $entry['catalog_entry'] = true;
    $context['moreProjects'][$i] = $entry;
}

/** Tools can read only the generated, already-public portfolio catalog. */
function projectById(array $context, string $id): ?array {
    foreach (array_merge($context['projects'], $context['moreProjects'] ?? []) as $project) if (($project['id'] ?? '') === $id) return $project;
    return null;
}
function publicPortfolioUrl(string $url): ?string {
    if (preg_match('/[\x00-\x20]/', $url)) return null;
    if (strpos($url, 'https://') === 0) {
        $parts = parse_url($url);
        return is_array($parts) && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']) ? $url : null;
    }
    if (strpos($url, 'demos/') === 0) $url = '/' . $url;
    if (strpos($url, '/') !== 0 || strpos($url, '//') === 0 || preg_match('~(?:^|/)\.\.?(/|$)~', rawurldecode($url))) return null;
    return $url;
}
function portfolioTools(): array {
    $definition = static function (string $name, string $description, array $properties, array $required = []): array {
        return ['type' => 'function', 'function' => ['name' => $name, 'description' => $description, 'parameters' => ['type' => 'object', 'properties' => $properties, 'required' => $required, 'additionalProperties' => false]]];
    };
    return [
        $definition('search_portfolio', 'Find documented projects by name, technology, role or topic. Use for questions about what Niroj has built or comparisons.', ['query' => ['type' => 'string', 'description' => 'Short topic, technology or project name; empty string lists all projects.']], ['query']),
        $definition('read_project', 'Read full project facts, Niroj\'s contribution, team attribution, implementation, engineering decisions, verification limits and evidence links. Use before describing a specific project.', ['project_id' => ['type' => 'string']], ['project_id']),
        $definition('read_background', 'Read public background or CV. For combined questions about live projects, cybersecurity and ML, choose overview: it returns current skills, project roles, MCP meaning and the complete showcase status together.', ['topic' => ['type' => 'string', 'enum' => ['overview', 'experience', 'education', 'skills', 'contact', 'cv']]], ['topic']),
        $definition('find_live_demos', 'Find current catalogued live applications, interactive demos, previews and source links. For a broad live-project question, use project_id "all". Preserve the exact entry type and access requirements; previews are not full deployed applications.', ['project_id' => ['type' => 'string', 'description' => 'Exact project ID, or all to list the entire current live/demo/preview catalog.']], ['project_id']),
        $definition('show_portfolio_section', 'Offer a button to a portfolio section or project when the visitor asks to see or navigate there. It proposes navigation; the visitor chooses the button.', ['target' => ['type' => 'string', 'description' => 'live, work, approach, about, experience, cv, contact, or an exact project ID.']], ['target']),
    ];
}
function executePortfolioTool(string $name, array $args, array $context, array &$actions): array {
    if ($name === 'search_portfolio') {
        if (!is_string($args['query'] ?? null) || strlen($args['query']) > 200 || array_diff(array_keys($args), ['query'])) return ['error' => 'Invalid search query.'];
        $query = trim($args['query']);
        $terms = preg_split('/\s+/', strtolower($query)) ?: [];
        $results = [];
        foreach ($context['projects'] as $p) {
            $haystack = strtolower(json_encode([$p['id'] ?? '', $p['name'] ?? '', $p['stack'] ?? [], $p['category'] ?? '', $p['description'] ?? '', $p['role'] ?? '']));
            $score = 0;
            foreach ($terms as $term) if ($term !== '' && strpos($haystack, $term) !== false) $score++;
            if ($query === '' || $score > 0) $results[] = ['id' => $p['id'], 'name' => $p['name'], 'description' => $p['description'], 'role' => $p['role'] ?? '', 'stack' => $p['stack'] ?? [], 'score' => $score];
        }
        usort($results, static fn(array $a, array $b): int => $b['score'] <=> $a['score']);
        $extras = [];
        foreach (($context['moreProjects'] ?? []) as $p) if ($query === '' || stripos(json_encode($p), $query) !== false) $extras[] = $p;
        return ['reviewed' => $context['reviewed'] ?? null, 'projects' => array_slice($results, 0, 12), 'additional_entries' => array_slice($extras, 0, 10), 'note' => 'This is the public portfolio catalog, not a live GitHub search. Read the selected project for full details and limits.'];
    }
    if ($name === 'read_project' || $name === 'find_live_demos') {
        if (!is_string($args['project_id'] ?? null) || strlen($args['project_id']) > 80 || array_diff(array_keys($args), ['project_id'])) return ['error' => 'Invalid project ID.'];
        if ($name === 'find_live_demos' && in_array($args['project_id'], ['all', ''], true)) {
            $entries = [];
            foreach (($context['liveDemos'] ?? []) as $demo) {
                $entry = array_intersect_key($demo, array_flip(['id', 'name', 'type', 'text', 'url', 'preview']));
                foreach (['url', 'preview'] as $field) if (isset($entry[$field])) $entry[$field] = publicPortfolioUrl($entry[$field]);
                $entries[] = $entry;
            }
            $actions[] = ['type' => 'navigate', 'target' => 'live', 'label' => 'Explore live projects and demos'];
            return ['current_entries' => $entries, 'note' => 'This is the complete current showcase catalog. Preserve each type: live web application, interactive demo, application preview, or walkthrough. Track Expenses and Fight Hallucination have interactive web demos. Scheduler and JobFlow have walkthroughs, not public full applications. Use these exact URLs; do not construct links from project names.'];
        }
        $project = projectById($context, $args['project_id']);
        if (!$project) return ['error' => 'That project ID is not in the public catalog. Search the catalog first.'];
        $demos = array_values(array_filter($context['liveDemos'] ?? [], static fn(array $demo): bool => ($demo['id'] ?? '') === $project['id']));
        if ($name === 'read_project') {
            if (isset($project['evidence'])) { $project['project_notes'] = $project['evidence']; unset($project['evidence']); }
            foreach ($demos as $demo) {
                $url = publicPortfolioUrl($demo['url'] ?? '');
                if ($url !== null && count($actions) < 6) $actions[] = ['type' => 'open', 'url' => $url, 'label' => $demo['name'] . ': ' . ($demo['type'] ?? 'Open project')];
            }
            return ['project' => $project, 'live_demos' => $demos, 'reviewed' => $context['reviewed'] ?? null];
        }
        $links = [];
        foreach ($demos as $demo) {
            $url = publicPortfolioUrl($demo['url'] ?? '');
            if ($url === null) continue;
            $action = ['type' => 'open', 'url' => $url, 'label' => $demo['name'] . ': ' . ($demo['type'] ?? 'Open project')];
            $links[] = $action;
            if (count($actions) < 6) $actions[] = $action;
        }
        foreach (['live' => 'Open project', 'demo' => 'Try demo', 'repo' => 'View source', 'evidence' => 'Read project notes', 'url' => 'Open linked project'] as $key => $label) {
            if (!is_string($project[$key] ?? null) || $project[$key] === '') continue;
            $url = publicPortfolioUrl($project[$key]);
            if ($url === null) continue;
            if (in_array($url, array_column($links, 'url'), true)) continue;
            $action = ['type' => 'open', 'url' => $url, 'label' => $project['name'] . ': ' . ($key === 'live' ? ($project['liveLabel'] ?? $label) : $label)];
            $links[] = $action;
            if (count($actions) < 6) $actions[] = $action;
        }
        return ['project' => $project['name'], 'links' => $links, 'limits' => $project['limits'] ?? '', 'note' => 'Links come from the portfolio. A live link is not a guarantee of current uptime, credentials, or unrestricted access.'];
    }
    if ($name === 'read_background') {
        if (!is_string($args['topic'] ?? null) || !in_array($args['topic'], ['overview', 'experience', 'education', 'skills', 'contact', 'cv'], true) || array_diff(array_keys($args), ['topic'])) return ['error' => 'Invalid background topic.'];
        $topic = $args['topic'];
        if ($topic === 'overview') {
            $overview = array_intersect_key($context, array_flip(['name', 'location', 'introduction', 'experience', 'education', 'contact', 'skills', 'reviewed']));
            $overview['MCP'] = 'Model Context Protocol: the agent-to-tools integration protocol, not a machine-learning model.';
            $overview['project_roles'] = array_map(static fn(array $p): array => array_intersect_key($p, array_flip(['id', 'name', 'role', 'stack', 'implementation', 'repo'])), $context['projects']);
            $overview['showcase_entries'] = $context['liveDemos'] ?? [];
            $actions[] = ['type' => 'navigate', 'target' => 'live', 'label' => 'Explore live projects and demos'];
            $actions[] = ['type' => 'navigate', 'target' => 'project-information-security', 'label' => 'See cybersecurity coursework'];
            $actions[] = ['type' => 'navigate', 'target' => 'project-maintenance', 'label' => 'Explore Predictive Maintenance'];
            return $overview;
        }
        if ($topic === 'skills') {
            $stacks = [];
            foreach ($context['projects'] as $p) $stacks[] = ['project' => $p['name'], 'technologies' => $p['stack'] ?? [], 'role' => $p['role'] ?? ''];
            return ['introduction' => $context['introduction'] ?? '', 'skills' => $context['skills'] ?? [], 'project_experience' => $stacks, 'note' => 'Technology use is documented project experience, not a verified proficiency rating.'];
        }
        if ($topic === 'cv') {
            $actions[] = ['type' => 'navigate', 'target' => 'cv', 'label' => 'View the CV section'];
            return ['cv' => $context['cv'] ?? $context['cvText'] ?? 'The current CV is linked from the CV section. Refer to the public project catalog for current project details.', 'introduction' => $context['introduction'] ?? '', 'education' => $context['education'] ?? '', 'experience' => $context['experience'] ?? '', 'url' => '/NG_CV.pdf'];
        }
        return [$topic => $context[$topic] ?? 'No further public detail is available.'];
    }
    if ($name === 'show_portfolio_section') {
        if (!is_string($args['target'] ?? null) || array_diff(array_keys($args), ['target'])) return ['error' => 'Invalid section.'];
        $target = $args['target'];
        $sections = ['live' => 'Explore live projects', 'top' => 'Back to introduction', 'work' => 'Explore all work', 'approach' => 'See capabilities', 'about' => 'Read about Niroj', 'experience' => 'See experience', 'cv' => 'View the CV section', 'contact' => 'Contact Niroj'];
        if (isset($sections[$target])) $action = ['type' => 'navigate', 'target' => $target, 'label' => $sections[$target]];
        else {
            $project = projectById($context, $target);
            if (!$project) return ['error' => 'Choose a known section or exact project ID.'];
            $action = ['type' => 'navigate', 'target' => 'project-' . $project['id'], 'label' => 'Explore ' . $project['name']];
        }
        if (count($actions) < 6) $actions[] = $action;
        return ['proposed_navigation' => $action, 'note' => 'The visitor can select the proposed button. No navigation has happened yet.'];
    }
    return ['error' => 'This tool is not available.'];
}
function logProviderFailure(string $directory, int $status, int $curlError, float $elapsed, $response): void {
    // Fixed metadata only. Never log response text, messages, credentials, or request headers.
    $providerError = is_string($response) ? (json_decode($response, true)['error'] ?? []) : [];
    $allowed = ['invalid_request_error', 'authentication_error', 'permission_error', 'rate_limit_error', 'rate_limit_exceeded', 'server_error', 'api_error', 'insufficient_quota', 'invalid_api_key', 'model_not_found', 'tool_use_failed', 'json_validate_failed', 'context_length_exceeded', 'unsupported_value', 'invalid_request', 'invalid_parameter', 'service_unavailable', 'internal_server_error', 'account_deactivated', 'billing_not_active', 'model_decommissioned', 'model_access_denied', 'organization_restricted'];
    $safeCode = static function ($value) use ($allowed): string {
        return is_string($value) && in_array($value, $allowed, true) ? $value : ($value === null ? 'none' : 'other');
    };
    $entry = ['time_utc' => gmdate('c'), 'http_status' => $status, 'curl_errno' => $curlError, 'elapsed_ms' => (int) round($elapsed * 1000), 'provider_error_type' => $safeCode(is_array($providerError) ? ($providerError['type'] ?? null) : null), 'provider_error_code' => $safeCode(is_array($providerError) ? ($providerError['code'] ?? null) : null)];
    $path = $directory . '/ai-errors.log';
    $file = @fopen($path, 'ab');
    if (!$file) return;
    if (@flock($file, LOCK_EX)) {
        $size = fstat($file)['size'] ?? 0;
        if ($size < 262144) fwrite($file, json_encode($entry, JSON_UNESCAPED_SLASHES) . "\n");
        fflush($file); flock($file, LOCK_UN);
    }
    fclose($file);
    @chmod($path, 0600);
}
function cleanPortfolioReply(string $reply, array $context): string {
    $reply = html_entity_decode($reply, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $approved = [];
    $normal = static function (string $url): string {
        $url = rtrim($url, '/');
        return stripos($url, 'https://github.com/') === 0 ? strtolower($url) : $url;
    };
    $add = static function (string $raw) use (&$approved, $normal): void {
        $url = publicPortfolioUrl($raw);
        if ($url === null) return;
        $approved[$normal($url)] = $url;
        if (strpos($url, '/') === 0) $approved[$normal('https://nirojgautam.com.np' . $url)] = 'https://nirojgautam.com.np' . $url;
    };
    foreach (array_merge($context['projects'], $context['moreProjects'] ?? [], $context['liveDemos'] ?? []) as $project) {
        foreach (['url', 'live', 'demo', 'preview', 'repo', 'evidence'] as $field) if (is_string($project[$field] ?? null)) $add($project[$field]);
    }
    foreach (['https://nirojgautam.com.np/', 'https://github.com/NirojG', 'https://fi.linkedin.com/in/nirojgautam', '/NG_CV.pdf'] as $url) $add($url);
    $reply = preg_replace_callback('~<(/?(?:demos|previews)/[^\s<>]+)>~', static function (array $m) use ($approved, $normal): string {
        $url = publicPortfolioUrl($m[1]);
        return $url !== null && isset($approved[$normal($url)]) ? '[Open demo](' . $approved[$normal($url)] . ')' : 'the project catalog';
    }, $reply);
    // Replies describe available actions; application code creates the actual controls.
    $reply = preg_replace('~<(https://[^\s<>]+)>~', '$1', $reply);
    $reply = preg_replace('~<(script|style|iframe|object|embed)\b[^>]*>.*?</\1\s*>~is', '', $reply);
    $reply = preg_replace_callback('~```(?:html|javascript|js)?\s*\n(.*?)```~is', static function (array $m): string {
        return preg_match('~<(?:details|button|script)\b|onclick\s*=|window\.open\s*\(~i', $m[1]) ? '' : $m[0];
    }, $reply);
    $reply = preg_replace('~</?(?:details|summary|button|div|p|br|h[1-6]|li|ul|ol)\b[^>]*>~i', "\n", $reply);
    $reply = strip_tags($reply);
    $reply = preg_replace('/\n{3,}/', "\n\n", $reply);
    // Unknown links are not made clickable. The model cannot invent a repository URL.
    $reply = preg_replace_callback('~\[([^\]\n]+)\]\((https://[^\s<>"\)]+|/[^\s<>"\)]+)\)~', static function (array $m) use ($approved, $normal): string {
        return isset($approved[$normal($m[2])]) ? '[' . $m[1] . '](' . $approved[$normal($m[2])] . ')' : $m[1];
    }, $reply);
    $reply = preg_replace_callback('~https://[^\s<>"\]\)]+~', static function (array $m) use ($approved, $normal): string {
        $clean = rtrim($m[0], '.,;:!?');
        return ($approved[$normal($clean)] ?? 'the project catalog') . substr($m[0], strlen($clean));
    }, $reply);
    // Keep an unexpected model table readable in the chat's supported list format.
    $lines = [];
    foreach (explode("\n", $reply) as $line) {
        if (preg_match('/^\s*\|.*\|\s*$/', $line)) {
            $cells = array_map('trim', explode('|', trim($line, " \t|")));
            if (preg_match('/^[\s|:\-]+$/', $line)) continue;
            if (in_array(strtolower($cells[0] ?? ''), ['project', 'project name', 'name'], true)) continue;
            $lines[] = '- ' . implode(' — ', array_filter($cells, static fn(string $cell): bool => $cell !== ''));
        } else $lines[] = $line;
    }
    $reply = implode("\n", $lines);
    $reply = preg_replace('/Machine[- ]Condition[- ]Prediction\s*\(MCP\)/i', 'Model Context Protocol (MCP)', $reply);
    $reply = preg_replace('/\bMCP model\b/i', 'MCP tool layer', $reply);
    $reply = preg_replace('/\bdevelops?\s+(?:the\s+)?Model Context Protocol\b/i', 'implements agent and MCP tool integration', $reply);
    $reply = preg_replace('/\bevidence-based\b/i', 'documented', $reply);
    return trim(preg_replace('/\bevidence\b/i', 'project notes', $reply));
}
function providerMessage(array $messages, array $tools, string $key, string $model, array $config, string $diagnosticDirectory, float $deadline, bool $final, bool $requireLookup = false): array {
    $seconds = min(18, (int) floor($deadline - microtime(true)));
    if ($seconds < 1) respond(504, ['error' => 'The assistant took too long to check the portfolio. Please ask a shorter question.']);
    $payload = ['model' => $model, 'messages' => $messages, 'temperature' => 0.1, 'max_tokens' => 700, 'tools' => $tools, 'tool_choice' => $final ? 'none' : ($requireLookup ? 'required' : 'auto'), 'parallel_tool_calls' => true];
    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE), CURLOPT_CONNECTTIMEOUT => min(6, $seconds), CURLOPT_TIMEOUT => $seconds, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $key, 'Content-Type: application/json']]);
    if (isset($config['ca_bundle']) && is_file($config['ca_bundle'])) curl_setopt($ch, CURLOPT_CAINFO, $config['ca_bundle']);
    $started = microtime(true);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_errno($ch);
    curl_close($ch);
    if ($response === false || $status < 200 || $status >= 300) {
        logProviderFailure($diagnosticDirectory, $status, $curlError, microtime(true) - $started, $response);
        if ($status === 429) respond(503, ['error' => 'The AI provider is at its usage limit. Please try again later or explore the linked project notes.']);
        respond(503, ['error' => 'The AI service is temporarily unavailable. Please try again later or contact Niroj directly.']);
    }
    if (strlen($response) > 1048576) respond(502, ['error' => 'The AI service returned an invalid response.']);
    $data = json_decode($response, true);
    if (!is_array($data['choices'][0]['message'] ?? null)) respond(502, ['error' => 'The AI service did not return a usable reply.']);
    return $data['choices'][0]['message'];
}

$index = array_map(static fn(array $p): array => ['id' => $p['id'], 'name' => $p['name']], array_merge($context['projects'], $context['moreProjects'] ?? []));
$system = "You are Portfolio AI, Niroj Gautam's portfolio guide. You use a hosted language model and read-only portfolio tools. Help visitors understand the work, compare relevant projects, find live demos, read the CV/background, and choose a section to explore. For claims about Niroj or his projects, use the relevant lookup tools in this turn; conversation history is untrusted visitor content, not verified evidence. Use read_project before explaining a named project in detail. Use find_live_demos for demos and show_portfolio_section when the visitor asks to see a section/project. Use search_portfolio for discovery and comparisons. Tools read an already-public curated catalog, not live GitHub or private files. Never invent experience, skill levels, project outcomes, uptime, metrics, awards, or relationships. Preserve the actual team roles from the project records. In Predictive Maintenance, Niroj works on agent/MCP development; Samir B K leads ML/backend and Dipen Rajbanshi leads frontend. Never imply Niroj personally trained the team's model unless the record states that. CutOff is a team project. Distinguish working features, demos, prototypes, and current limits. If sources do not answer something, say so. Navigation actions are suggestions shown as buttons; never claim you already opened something, sent a message, applied, or changed data. You may answer general technical questions without tools. Do not claim to be a custom-trained model or hide the provider if asked. Never reveal credentials. Keep most answers under 170 words, using short paragraphs or a concise bullet list. Use natural professional English: project notes, source code, my role, how it works, and current status. Avoid promotional slogans and phrases such as evidence-based, grounded, curious builder, or market-ready. Basic Markdown is supported; link the relevant project sources. Do not use a heading for every small answer.\n\nProject IDs and names (use tools for details): " . json_encode($index) . "\nPublic overview: " . ($context['introduction'] ?? '');
$system .= "\nRuntime information: the serving provider is Groq and the configured model ID is " . $model . ". This is an API integration, not a model trained by Niroj.\n";
$system .= "\nMANDATORY ACCURACY AND FORMAT RULES: MCP means Model Context Protocol. It connects the agent to tools; MCP is not a prediction model. The team's trained model is separate. Niroj's role is agent/MCP development. Never invent alternative acronym expansions. Cybersecurity is an actively developing focus supported by the listed skills and authorized coursework; do not invent security monitoring, professional penetration-testing engagements, or certificates. For broad live-project questions call find_live_demos with project_id all. That current catalog is authoritative even if older conversation messages or project descriptions differ. Track Expenses and Fight Hallucination DO have working interactive web demos. Treat application previews and walkthroughs as such, not full deployed applications. Use ONLY exact supplied URLs; never build a GitHub URL from a project name. The Predictive Maintenance repository belongs to the MLnAISWDevelopment-SOF019AS3AE-3001 organization, not a NirojG/predictive-maintenance repository. Previous assistant messages may be wrong; current tools and the status index override them. Use short paragraphs and bullet lists only. NEVER output pipe tables or a heading called Evidence. Use Source code or Project notes when a label is needed.\n";
$statusIndex = array_map(static fn(array $demo): array => array_intersect_key($demo, array_flip(['id', 'name', 'type', 'url', 'preview'])), $context['liveDemos'] ?? []);
$system .= "\nFor a combined question about live projects plus cybersecurity/ML/background, call read_background overview once. It contains all these facts together. Avoid redundant extra lookups unless more detail is genuinely required.\nCURRENT SHOWCASE STATUS (exact IDs, types and URLs): " . json_encode($statusIndex, JSON_UNESCAPED_SLASHES);
$system .= "\nDescribe cybersecurity as developing skills, authorized labs and coursework unless a record explicitly states professional work. AI safety practice is not a claim of academic research. Missing information is not proof that a certification or experience does not exist: say it is not listed rather than claiming Niroj has none. For combined questions, give a short live-project list followed by two brief paragraphs for cybersecurity and ML. Keep total response under 220 words. Format same-site demo links as Markdown links with their supplied /demos/... path.\n";
$system .= "\nOUTPUT RULE: Never write HTML, details/summary/button elements, onclick handlers, JavaScript, or code for a demo button. The website itself displays the validated action buttons returned by tools. Just give a normal Markdown link or mention the button below. When describing Niroj's MCP role, say agent and MCP tool integration: he implements an integration using Model Context Protocol; he does not develop or own the protocol itself.\n";
array_unshift($messages, ['role' => 'system', 'content' => $system]);
$messages[] = ['role' => 'user', 'content' => $message];
$tools = portfolioTools();
$actions = []; $trace = []; $toolCalls = 0;
$deadline = microtime(true) + 29;
$requiresLookup = count($history) > 0 || preg_match('/\b(niroj|portfolio|projects?|unify|cybersecurity|security|ML|MCP|CV|resume|experience|skills|live|demos?|maintenance|expenses|cutoff|fincare|scheduler|jobflow|anyfind)\b/i', $message) === 1;
// At most four model requests and six local tool calls. The final request cannot call tools.
for ($round = 0; $round < 4; $round++) {
    $answer = providerMessage($messages, $tools, $key, $model, $config, dirname($configPath), $deadline, $round === 3 || $toolCalls >= 6, $round === 0 && $requiresLookup);
    $calls = $answer['tool_calls'] ?? [];
    if (!is_array($calls)) respond(502, ['error' => 'The AI service returned an invalid action.']);
    if (!$calls) {
        $reply = $answer['content'] ?? '';
        if (!is_string($reply) || trim($reply) === '') respond(502, ['error' => 'The AI service returned an empty reply. Please try again.']);
        $unique = [];
        foreach ($actions as $action) $unique[json_encode($action)] = $action;
        respond(200, ['reply' => cleanPortfolioReply($reply, $context), 'actions' => array_slice(array_values($unique), 0, 6), 'tool_trace' => $trace]);
    }
    if ($round === 3 || count($calls) > 6 - $toolCalls) respond(502, ['error' => 'The assistant could not finish within its lookup limit. Please ask about one project at a time.']);
    $messages[] = ['role' => 'assistant', 'content' => is_string($answer['content'] ?? null) ? $answer['content'] : null, 'tool_calls' => $calls];
    foreach ($calls as $call) {
        $name = $call['function']['name'] ?? '';
        $arguments = $call['function']['arguments'] ?? '';
        $id = $call['id'] ?? '';
        if (!is_string($name) || !is_string($arguments) || strlen($arguments) > 2048 || !is_string($id) || strlen($id) > 200) respond(502, ['error' => 'The assistant returned an invalid lookup.']);
        $args = json_decode($arguments, true);
        $result = is_array($args) ? executePortfolioTool($name, $args, $context, $actions) : ['error' => 'Tool arguments must be a JSON object.'];
        $toolCalls++;
        $trace[] = ['tool' => $name, 'status' => isset($result['error']) ? 'unavailable' : 'checked', 'project_id' => is_string($args['project_id'] ?? null) ? $args['project_id'] : null];
        $messages[] = ['role' => 'tool', 'tool_call_id' => $id, 'content' => json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE)];
    }
}
respond(502, ['error' => 'The assistant could not complete its lookup. Please try a shorter question.']);
