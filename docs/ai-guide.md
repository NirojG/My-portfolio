# Portfolio AI guide

The assistant uses the configured hosted model with five bounded, read-only tools:

- `search_portfolio`: search the generated public project catalog.
- `read_project`: read documented implementation, contribution, attribution, evidence, and limits.
- `read_background`: read public overview, skills, experience, education, contact, or CV context.
- `find_live_demos`: return links already listed in the catalog.
- `show_portfolio_section`: propose a navigation button to an existing section or project.

The model chooses tools through provider function calling. The server validates tool names and arguments, executes only these local lookups, returns their results to the model, and records the actual calls in `tool_trace`. Navigation and demo links appear as visitor-selected buttons; no automatic external action is performed. The frontend independently checks action targets against existing sections and the public catalog.

The tool loop permits at most four provider calls and six local tool calls within a 29-second budget. The final model call cannot call tools. A stalled or unavailable provider produces an explicit error. No arbitrary filesystem/network tool, account access, message sending, application submission, or deployment action exists.

Only `site/portfolio-context.json` supplies project facts. Update the public project content and rebuild after a portfolio/CV/demo change. The assistant does not inspect GitHub, cPanel, or private folders live and does not guarantee demo uptime. The configured provider receives the visitor's message, bounded conversation history, public overview, and tool results needed to answer. The website does not persist conversations.

Client rendering uses text nodes and a small Markdown subset for strong text, code spans, lists, and HTTPS links. Model HTML is never inserted. Buttons accept only catalogued URLs and known section IDs. Provider errors and credentials are never sent to the browser. Existing same-origin checks, private hourly request counters, input/history limits, and cURL deadlines remain in place.

Run the local black-box checks while the PHP preview is running:

```powershell
node scripts/test-ai.mjs
node scripts/test-ai.mjs --live
```

The optional live check sends one synthetic project question to the existing configured provider. It requires actual project and live-demo tool calls and validates the returned demo URL. It does not claim that every possible question or provider output is correct.

## Verification on 8 December 2026

PHP syntax and JavaScript syntax checks passed. The local HTTP checks passed for an unsupported method, a different origin, malformed JSON, a blank question, an oversized question, a visitor-supplied system history role, and oversized history.

One real configured-provider question requested Unify's project notes, live demo, and portfolio navigation. The returned trace recorded `read_project(unify)`, `show_portfolio_section(unify)`, and `find_live_demos(unify)`. The response included a section button and the exact catalogued `https://unify.nirojgautam.com.np/` URL. This verifies an actual model-tool-model exchange rather than a fixed answer or a simulated trace.

A separate explicit live-demo question for the Niro_OS entry returned HTTP 200 after `read_project(niro-os)` and `find_live_demos(niro-os)`, with its existing subdomain link. Additional catalog entries receive stable lookup IDs. Their navigation buttons point to the matching `project-<id>` catalog entry.

After the final public context update, another combined question read the current CV, summarized cybersecurity background, and looked up Track Expenses. The actual calls were `read_background` and `find_live_demos(expenses)`. The response included the CV section action and `/demos/expenses/` from the updated demo catalog. All seven HTTP validation checks passed again. The backend now merges the dedicated `liveDemos` list with project records, and both server and client accept validated same-site demo paths.

The provider can still produce inaccurate explanations. Tool output does not establish current uptime or new proficiency claims, and personal answers must retain the project records' contribution and status limits. Root UI QA should check the integrated chat controls and responsive layout after importing `chat.js`.

## Production-response corrections

The guide now supports `find_live_demos` with `project_id: "all"`, returning every current live application, interactive demo, preview, and walkthrough with its exact type and URL. The combined background overview includes cybersecurity skills, current project roles, the showcase catalog, and the correct expansion **Model Context Protocol**. It distinguishes MCP integration from the team's trained prediction model. Portfolio questions require an initial lookup; broad questions can retrieve these related facts together rather than make redundant requests.

Final replies are checked against the public catalog's exact links. An invented repository URL is removed. An unexpected pipe table is converted to a list, the observed wrong MCP expansion is corrected, and public labels use “Project notes” rather than “Evidence.” Approved same-site demo links render as links. Prompts also distinguish documented security practice from unlisted professional engagements, research, or certifications.

The portable deterministic regression command is:

```text
php scripts/test-ai-tools.php
```

It loads the actual tool/output functions and current public catalog without credentials or provider requests. It passed checks for the full showcase catalog, Track Expenses' interactive demo status, current CV and cybersecurity skills, combined overview, ML team repository, removal of invented URLs, table cleanup, approved relative links, and MCP terminology. PHP and JavaScript syntax checks also passed.

A provider retest initially returned HTTP 429; this remains a service availability limit, not a successful output check. After a later interval, one combined local question about live projects, cybersecurity, ML and MCP returned HTTP 200. Its actual trace called the full live-demo lookup and background lookup. The answer listed Track Expenses and Fight Hallucination as interactive demos, expanded MCP correctly, preserved the ML team roles, and contained no raw table or invented ML repository link. The final additional wording and same-site angle-link cleanup passed deterministic checks; they were not followed by another provider request. Production verification remains the owner's final deployment check.

Generated HTML, event-handler attributes and interactive control snippets are prohibited in the prompt and removed from model replies. The website supplies action buttons itself. The PHP regression includes the observed generated details/button snippet and preserves its harmless text while removing markup and JavaScript. MCP work is described as agent and MCP tool integration, not authorship of the protocol.

`node scripts/test-chat-renderer.mjs` tests the actual inline renderer with a relative Markdown link whose label contains spaces and a colon. It passed, producing the correct `/demos/expenses/` anchor and label. It also checks that generated HTML and JavaScript-scheme links stay inert and malformed relative URLs do not throw. Browser imports should be versioned when releasing renderer changes so an older cached module cannot mask these fixes. These final cleanup checks make no provider requests.
