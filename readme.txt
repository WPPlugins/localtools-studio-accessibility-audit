=== LocalTools Studio Accessibility Audit ===
Contributors: localtoolsstudio
Tags: accessibility, wcag, eaa, ada, a11y
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, overlay-free WordPress accessibility auditor, markup fixer, and European Accessibility Act (EAA) statement generator.

== Description ==

**ClearA11y** helps WordPress site owners and agencies identify and fix real HTML accessibility issues aligned with **WCAG 2.1/2.2 Level AA** and the **European Accessibility Act (EAA / EN 301 549)** — without bloated frontend overlay widgets or third-party tracking scripts.

= Key Features =

* **Local Content Accessibility Audit:** Scans published posts and pages directly inside WordPress Admin for missing image `alt` attributes, skipped heading levels (`H2` to `H4`), empty or generic links (`click here`), unlabeled form controls, and data tables missing `<th>` headers.
* **Lightweight Markup Fixes (Zero Overlays):**
  * Keyboard-accessible Skip-to-Content link (WCAG 2.4.1)
  * High-contrast `:focus-visible` keyboard focus outline guard (WCAG 2.4.7)
  * Screen-reader context `(opens in a new tab)` for `target="_blank"` links
* **EAA Accessibility Statement Generator:** One-click generator creates a structured Accessibility Statement draft page ready to review and publish.
* **100% Local & GDPR-Friendly:** Runs strictly on your own WordPress installation with zero external API calls, zero cookies, and zero tracking.

== Installation ==

1. Upload the `localtools-studio-accessibility-audit` folder to `/wp-content/plugins/` or upload `localtools-studio-accessibility-audit.zip` via **Plugins > Add New > Upload Plugin**.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Tools > ClearA11y Audit** to run your first site audit, toggle markup fixes, or generate your EAA Accessibility Statement.

== Frequently Asked Questions ==

= Does this plugin add a floating overlay widget to my site? =

No. ClearA11y fixes underlying semantic markup and audits your actual content without adding heavy JavaScript overlay toolbars.

= Does ClearA11y send my website data to any external server? =

No. All audits, markup enhancements, and statement generation run 100% locally inside your WordPress installation.

== Changelog ==

= 1.0.0 =
* Initial release with local WCAG/EAA site audit, lightweight markup fixes, and EAA Accessibility Statement draft generator.
