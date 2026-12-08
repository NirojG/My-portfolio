# Niroj Gautam's portfolio

Responsive portfolio for software, ML/AI applications, ICT infrastructure, and cybersecurity. It includes a typing intro, live project explorer, searchable catalog, AI guide, professional history, and an updated two-page CV.

## Local development

Requires Node.js and PHP 8.2 or newer with cURL and mbstring. No npm dependencies or frontend framework are needed.

```powershell
node scripts/build.mjs
node scripts/check.mjs
php -S 127.0.0.1:8768 -t site scripts/preview-router.php
```

Open http://127.0.0.1:8768/. The optional `/original/` route displays the downloaded original HTML for comparison. That route does not expose the original API or other snapshot files.

Configure the AI service privately using `config/ai-config.example.php`. Set `PORTFOLIO_AI_CONFIG` to the absolute configured file path, or use the production location documented below. The preview currently uses the existing provider configuration in ignored `.local/ai-config.php`. No conversations are persisted by the frontend. The configured external provider receives the question, a bounded conversation history, and public portfolio context; its own data policies apply.

## Edit content

- `content/projects.mjs`: curated public project descriptions, contribution attribution, source links, and limitations.
- `src/index.html`: page structure and biography.
- `site/assets/style.css`: responsive layout and visual design.
- `site/assets/app.js`: typed intro, project filters/search, live viewer, menu, CV preview, and contact helper.
- `site/assets/chat.js`: safe chat formatting and project/navigation actions.
- `site/api.php`: validated server-side AI gateway and private rate counters.

Run the build after changing content or the HTML template. It produces `site/index.html` and `site/portfolio-context.json`, keeping the website and assistant on the same project information. The page content and native expandable project notes work without JavaScript; filters and AI chat are progressive enhancements.

Project evidence was reviewed on 8 December 2026 using public repositories. Tests and metrics mentioned inside project studies are attributed repository reports, not a claim that those projects were retested during this redesign. No automatic live GitHub synchronization is enabled.

## Original copy

`nirojgautam.com.np/` contains the exact extracted hosting copy. `backups/` contains its ZIP. Both are ignored because the original PHP file includes provider configuration. Do not upload or commit those folders. The original CV remains in that backup; the updated final CV is `output/pdf/Niroj_Gautam_CV.pdf` and is also copied to `site/NG_CV.pdf`.

## cPanel deployment

1. Keep a recoverable backup of the current website outside the document root.
2. Save the configured AI file as `/home3/origamit/.portfolio-private/config.php`, outside `/home3/origamit/nirojgautam.com.np/`. Retain the current provider key without printing or publishing it. Ensure PHP can write the sibling private `rate/` directory. The configuration supports environment variables as an alternative.
3. Upload only the **contents of `site/`** to the portfolio document root. This includes `.htaccess`, `api.php`, public project context, assets, demos, previews, and the updated CV. Do not upload the workspace itself, preview router, backups, logs, or local configuration.
4. Verify the page, assets, CV, mobile navigation, filters, and one real chat request over HTTPS. If `.htaccess` is restricted by the host, preserve host policy and diagnose the specific directive.
5. To roll back, restore the original public files from the private backup. Keep the private configuration outside the document root.

The original API had wildcard CORS, hardcoded configuration, unbounded conversation input, and raw provider error output. The replacement accepts same-origin JSON POST requests, validates bounded inputs, applies a private hourly rate limit, uses bounded cURL timeouts, escapes model text in the browser, and returns generic provider errors. It requires a working private configuration before publication. This is a practical hardening pass, not an independent security audit.

## Attribution

The biography, contact information, education, experience, and CV come from the user's existing portfolio. Team project roles are explicitly credited. The implementation uses native HTML/CSS/JavaScript and PHP; Google Fonts provides DM Sans and DM Serif Display with system fallbacks. Project artwork is an original schematic illustration of documented workflows, labelled as such. The portfolio was developed with AI assistance.
