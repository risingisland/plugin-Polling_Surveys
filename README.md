# Polling & Questionnaire Surveys for GetSimple CMS CE

A lightweight, secure, and production-ready Polling and Multi-Question Survey plugin built specifically for **GetSimple CMS Community Edition (CE)**. 

Stores all voting activities, surveys, questions, and responses locally using **SQLite 3 (PDO)**—no external cloud forms, third-party database servers, or dependencies required.

---

## Features

- **Polls Engine**:
  - Single-choice (radio) or multiple-choice (checkboxes with custom limit constraints).
  - Configurable option ordering and customizable open/close dates.
  - Live percentage calculation with dynamic SVG/CSS distribution bars.
  - Granular results visibility (always public, visible only after voting, or unlocked only when the poll closes).
- **Questionnaire & Survey Builder**:
  - Supports 12 question types: Single-choice, Multiple-choice, Dropdown Select, Short Text, Paragraph/Textarea, Numeric Range, Email, Yes/No, Rating Scales, Star Ratings, Linear Scales, and Date picker.
  - Reorder, edit, and configure mandatory/optional fields, character limits, and rating labels.
  - Clean client-side interaction with strict server-side validation.
- **Automated Scheduling**:
  - Optional Start Date/Time and End Date/Time (UTC).
  - Real-time server-side state evaluation: `Draft`, `Scheduled`, `Active`, `Closed`, and `Archived`.
  - Manual emergency closing and reopening controls.
- **Security & Abuse Mitigation**:
  - Nonces and CSRF tokens for administrative actions and public submissions.
  - Pseudonymized salted IP hashes for rate limiting (no raw IPs stored).
  - Browser cookie persistence to prevent accidental duplicate voting.
  - CSV Formula Injection protection (auto-sanitizes `=`, `+`, `-`, `@` leading characters).
- **Streaming CSV Export**:
  - Instant UTF-8 CSV download with Excel BOM encoding for responses.
- **Multilingual (I18N)**:
  - English (`en_US`) and Spanish (`es_ES`) translations included out of the box with automatic fallbacks.

---

## Requirements

- **CMS:** GetSimple CMS CE 3.3.x / 3.4.x
- **PHP:** PHP 7.4 through 8.3+
- **Extensions:** `pdo`, `pdo_sqlite`, `mbstring`, `json`, `filter`

---

## Installation

1. Copy the plugin folder and bootstrap file into your GetSimple CMS installation:

```text
   plugins/
   ├── polling-surveys.php
   └── polling-surveys/
       ├── admin/
       ├── assets/
       ├── includes/
       └── lang/
```

2. Log in to your GetSimple CMS Admin panel and navigate to Plugins.

3. Activate Polling & Questionnaire Surveys.

4. The SQLite database will automatically initialize under `data/other/gs_polling_surveys.db`.

---

## How to Embed

1. In Page Content (WYSIWYG or Markdown)

Insert shortcodes directly into your content:

- Poll: {poll:1}

- Survey: {survey:1}

(Replace 1 with the respective Poll or Survey ID visible in the admin list).

2. In Theme Templates (PHP)

Insert helper tags into your active theme templates (e.g. template.php, sidebar, or footer):

```php
<?php if (function_exists('get_poll')): ?>
    <div class="sidebar-poll">
        <?php get_poll(1); ?>
    </div>
<?php endif; ?>

<?php if (function_exists('get_survey')): ?>
    <div class="site-survey">
        <?php get_survey(1); ?>
    </div>
<?php endif; ?>
```

---

## File Structure

```text
plugins/
├── polling-surveys.php           # Plugin registration, hooks, asset buffer
└── polling-surveys/
    ├── admin/
    │   ├── dashboard.php         # Analytics and metrics overview
    │   ├── polls.php             # Polls table and status controls
    │   ├── poll-edit.php         # Poll configuration and options editor
    │   ├── surveys.php           # Surveys list table
    │   ├── survey-edit.php       # Form builder and question manager
    │   ├── results.php           # Results breakdowns and stats
    │   └── settings.php          # Timezone, rate limiting, and embed guide
    ├── assets/
    │   ├── css/
    │   │   ├── admin.css         # Scoped admin stylesheet
    │   │   └── frontend.css      # Responsive public styles
    │   └── js/
    │       ├── admin.js          # Admin question builder and modal engine
    │       └── frontend.js       # Asynchronous submission engine
    ├── includes/
    │   ├── db.php                # PDO SQLite connection and migrations
    │   ├── security.php          # Nonces, voter cookies, and sanitization
    │   ├── polls.php             # Poll logic and vote submission
    │   ├── surveys.php           # Survey logic and response validation
    │   ├── reporting.php         # Statistics aggregation and CSV streaming
    │   └── frontend.php          # Shortcodes and markup rendering
    └── lang/
        ├── en_US.php             # English dictionary
        └── es_ES.php             # Spanish dictionary
```
