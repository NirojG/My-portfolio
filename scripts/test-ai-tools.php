<?php
declare(strict_types=1);
// Test the actual read-only tool and output functions without making provider requests.
$root = dirname(__DIR__);
$source = file_get_contents($root . '/site/api.php');
$start = strpos($source, 'function projectById(');
$end = strpos($source, '$index = array_map(', $start);
if ($start === false || $end === false) throw new RuntimeException('Cannot locate tool functions.');
eval(substr($source, $start, $end - $start));
$context = json_decode(file_get_contents($root . '/site/portfolio-context.json'), true);
foreach ($context['moreProjects'] as $i => $entry) {
    $entry['description'] = $entry['text'] ?? '';
    $entry['catalog_entry'] = true;
    $context['moreProjects'][$i] = $entry;
}
function check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$actions = [];
$all = executePortfolioTool('find_live_demos', ['project_id' => 'all'], $context, $actions);
check(count($all['current_entries']) === count($context['liveDemos']), 'All current showcase entries must be returned.');
$expenses = array_values(array_filter($all['current_entries'], fn(array $p): bool => $p['id'] === 'expenses'))[0];
check($expenses['url'] === '/demos/expenses/' && $expenses['type'] === 'Interactive web demo', 'Expense demo must be current and classified correctly.');
$overview = executePortfolioTool('read_background', ['topic' => 'overview'], $context, $actions);
check(strpos($overview['MCP'], 'Model Context Protocol') !== false, 'MCP expansion must be accurate.');
check(isset($overview['skills']['cybersecurity']), 'Cybersecurity skills must be included.');
check(count($overview['showcase_entries']) === count($context['liveDemos']), 'Combined overview must include all current live entries.');
$cv = executePortfolioTool('read_background', ['topic' => 'cv'], $context, $actions);
check($cv['cv'] === $context['cvText'], 'CV tool must use the current public CV text.');
$maintenance = executePortfolioTool('read_project', ['project_id' => 'maintenance'], $context, $actions);
check(count(array_filter($actions, fn(array $a): bool => ($a['type'] ?? '') === 'open' && ($a['url'] ?? '') === 'https://exercise-5-web-ml-ai-niroj-104.2.rahtiapp.fi/')) > 0, 'Reading a project must expose its exact current demo action.');
check(strpos($maintenance['project']['repo'], 'MLnAISWDevelopment-SOF019AS3AE-3001/') !== false, 'Preserve the actual team repository.');
check(!isset($maintenance['project']['evidence']) && isset($maintenance['project']['project_notes']), 'Use natural project-note labels.');
$bad = "Evidence\n| Project | URL |\n|---|---|\n| ML | https://github.com/NirojG/predictive-maintenance |\nMachine-Condition-Prediction (MCP) model. [Fake](https://unknown.example/private) [Track](/demos/expenses/)";
$clean = cleanPortfolioReply($bad, $context);
check(strpos($clean, 'predictive-maintenance') === false && strpos($clean, 'unknown.example') === false, 'Remove invented URLs.');
check(stripos($clean, 'evidence') === false && strpos($clean, '|') === false, 'No evidence headings or raw tables.');
check(strpos($clean, 'Model Context Protocol') !== false, 'Correct the observed wrong MCP expansion.');
check(strpos($clean, '[Track](/demos/expenses/)') !== false, 'Retain the approved relative demo link.');
$markup = '[Track Expenses: Interactive web demo](/demos/expenses/) <details><summary>Show demo button</summary><button onclick="window.open(\'/demos/expenses/\',\'_blank\')">Open Track Expenses Demo</button></details><script>alert("bad")</script> Develops the Model Context Protocol.';
$cleanMarkup = cleanPortfolioReply($markup, $context);
check(strpos($cleanMarkup, '[Track Expenses: Interactive web demo](/demos/expenses/)') !== false, 'Retain relative Markdown labels with spaces and colons.');
check(!preg_match('/<\/?(?:details|summary|button|script)\b|onclick|window\.open|alert\(/i', $cleanMarkup), 'Remove generated markup and control code.');
check(strpos($cleanMarkup, 'Open Track Expenses Demo') !== false, 'Keep harmless explanatory label text.');
check(strpos($cleanMarkup, 'implements agent and MCP tool integration') !== false, 'Describe MCP integration rather than protocol authorship.');
echo 'Passed: full demo catalog, current CV/skills, combined overview, ML team source, exact URLs, table cleanup and MCP terminology.' . PHP_EOL;
