# InternHub — Cloud-Hosted Internship & Talent Matching Platform

**Course:** Web Engineering (CS-344) — Assignment 2  
**Student:** Ali Murad Jafari   
**Additional Rule / Variant:** Server-side semester & skill prerequisite verification, session-based record ownership enforcement (`owner_id`), and asynchronous CRUD operations via Fetch API.

---

## Overview

InternHub extends the Assignment 1 client-side interface into a full-stack web application backed by **PHP 8.5**, **PDO (MySQL)**, and asynchronous **`fetch()` with `async/await`**. Students can search and filter verified internship listings, verify semester and primary skill prerequisites, and submit applications, while organization owners can create, edit, and delete their own internship postings without full-page reloads.

### Visual Identity
* **Indigo Cobalt (`#2563EB`)** — Primary actions and active tabs
* **Deep Slate Navy (`#0F172A`)** — Header, footer, and primary headings
* **Electric Sky (`#0EA5E9`)** — Accents, card top borders, and badges
* **Cool Alabaster (`#F8FAFC`)** — Page background and form inputs
* **Pure White (`#FFFFFF`)** — Surface cards and containers

---

## Project Structure

```text
internhub-assign2/
├── api/
│   ├── bootstrap.php     # Session setup, CSRF token & validation, PDO MySQL connection, helpers
│   ├── internships.php   # JSON REST endpoint (GET, POST, PUT, DELETE) with owner enforcement
│   └── applications.php  # JSON endpoint for listing & submitting student applications
├── db/
│   ├── schema.sql        # Relational MySQL schema (users, internships, applications)
│   └── seed.php          # Idempotent database creation & seed script
├── index.php             # Semantic HTML5 SPA shell with CSRF meta tag and tab panels
├── style.css             # Responsive layout, palette tokens, and UI state styling
├── app.js                # Vanilla JS async/await Fetch client & non-sensitive localStorage tab pref
└── README.md             # Documentation, setup guide, test cases, and attribution

### Initial PHP & MySQL Setup (Windows / CLI)

1. **Locate PHP and check active configuration:**
   ```bash
   where php
   php --ini

## Live Demo

* **Deployed Application:** [https://internhub.infy.click/](https://internhub.infy.click/)
* **Hosting Environment:** InfinityFree (`htdocs` root with REST/JSON endpoints under `/api/`)