<?php
declare(strict_types=1);
require_once __DIR__ . '/api/bootstrap.php';

$user = currentUser();
$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= encodeHtml($csrf) ?>">
    <title>InternHub | Platform</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-flex">
            <h1 class="logo">Intern<span>Hub</span></h1>
            <nav class="main-nav" role="tablist" aria-label="Main Navigation">
                <button type="button" class="nav-tab active" role="tab" aria-selected="true" data-target="listings">
                    Browse &amp; Manage
                </button>
                <button type="button" class="nav-tab" role="tab" aria-selected="false" data-target="eligibility-checker">
                    Eligibility Checker
                </button>
                <button type="button" class="nav-tab" role="tab" aria-selected="false" data-target="apply-section">
                    Student Application
                </button>
            </nav>
            <div class="session-pill" aria-label="Active Session User">
                Session: <strong><?= encodeHtml($user['name']) ?></strong> (ID: <?= (int) $user['id'] ?>)
                <a href="?as_user=1">User 1</a> | <a href="?as_user=2">User 2</a>
            </div>
        </div>
    </header>

    <main class="container">
        <section class="hero">
            <h2>Find and Secure Your Next Tech Internship</h2>
            <p>Filter verified listings, check semester &amp; skill prerequisites, create or edit postings, and apply asynchronously.</p>
        </section>

        <!-- TAB 1: Browse & CRUD Management -->
        <section id="listings" class="card section-block tab-panel" role="tabpanel">
            <h3>Explore &amp; Manage Internships</h3>
            <p>Search open roles, create new postings, or update/delete listings you own.</p>

            <div class="filter-controls">
                <div class="form-group">
                    <label for="search-input">Search Title, Company, or Skill:</label>
                    <input type="text" id="search-input" placeholder="e.g., Cloud, Docker, Python...">
                </div>
                <div class="form-group">
                    <label for="filter-type">Compensation Type:</label>
                    <select id="filter-type">
                        <option value="all">All Types</option>
                        <option value="Paid">Paid</option>
                        <option value="Unpaid">Unpaid</option>
                    </select>
                </div>
            </div>

            <div id="listings-status" class="status-banner hidden" aria-live="polite"></div>
            <div id="internship-grid" class="grid-container"></div>
            <p id="no-results" class="hidden error-msg">No internships match your current filter criteria.</p>

            <hr class="divider">

            <h4 id="crud-form-heading">Post a New Internship</h4>
            <form id="internship-form" novalidate>
                <input type="hidden" id="internship-id" name="id">
                <div class="form-row">
                    <div class="form-group">
                        <label for="post-title">Role Title:</label>
                        <input type="text" id="post-title" name="title" required placeholder="e.g., Kubernetes Platform Intern">
                    </div>
                    <div class="form-group">
                        <label for="post-company">Company:</label>
                        <input type="text" id="post-company" name="company" required placeholder="e.g., CloudScale Labs">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="post-type">Type:</label>
                        <select id="post-type" name="type" required>
                            <option value="Paid">Paid</option>
                            <option value="Unpaid">Unpaid</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="post-semester">Min Semester (1–8):</label>
                        <input type="number" id="post-semester" name="min_semester" min="1" max="8" required placeholder="5">
                    </div>
                    <div class="form-group">
                        <label for="post-skill">Required Skill:</label>
                        <input type="text" id="post-skill" name="required_skill" required placeholder="e.g., Docker">
                    </div>
                    <div class="form-group">
                        <label for="post-duration">Duration:</label>
                        <input type="text" id="post-duration" name="duration" required placeholder="e.g., 3 Months">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" id="save-internship-btn" class="btn">Save Internship</button>
                    <button type="button" id="cancel-edit-btn" class="btn btn-secondary hidden">Cancel Edit</button>
                </div>
            </form>
            <div id="crud-feedback" class="result-box hidden" aria-live="polite"></div>
        </section>

        <!-- TAB 2: Eligibility Checker -->
        <section id="eligibility-checker" class="card section-block tab-panel hidden" role="tabpanel">
            <h3>Instant Eligibility Checker</h3>
            <p>Select an internship and test if you meet the semester and skill prerequisites.</p>
            <form id="eligibility-form" novalidate>
                <div class="form-group">
                    <label for="select-internship">Choose Internship:</label>
                    <select id="select-internship" required>
                        <option value="">-- Select an Internship --</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="student-semester">Your Current Semester (1–8):</label>
                    <input type="number" id="student-semester" min="1" max="8" required placeholder="e.g., 5">
                </div>
                <div class="form-group">
                    <label for="student-skill">Your Primary Skill:</label>
                    <input type="text" id="student-skill" required placeholder="e.g., Python, React, Docker">
                </div>
                <button type="submit" class="btn">Check Eligibility</button>
            </form>
            <div id="eligibility-result" class="result-box hidden" aria-live="polite"></div>
        </section>

        <!-- TAB 3: Student Application Portal -->
        <section id="apply-section" class="card section-block tab-panel hidden" role="tabpanel">
            <h3>Student Application Portal</h3>
            <p>Submit an application persisted in SQLite via Fetch and view your submitted applications.</p>
            <form id="application-form" novalidate>
                <div class="form-group">
                    <label for="applicant-name">Full Name:</label>
                    <input type="text" id="applicant-name" required placeholder="Ali Murad Jafari">
                </div>
                <div class="form-group">
                    <label for="applicant-email">Email Address:</label>
                    <input type="email" id="applicant-email" required placeholder="student@nust.edu.pk">
                </div>
                <div class="form-group">
                    <label for="applicant-position">Applying For:</label>
                    <select id="applicant-position" required>
                        <option value="">-- Select Position --</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="applicant-resume">CV File (PDF/DOC/DOCX):</label>
                    <input type="file" id="applicant-resume" accept=".pdf,.doc,.docx" required>
                </div>
                <button type="submit" class="btn">Submit Application</button>
            </form>
            <div id="form-feedback" class="hidden" aria-live="polite"></div>

            <hr class="divider">
            <h4>Submitted Applications (Current Session User)</h4>
            <div id="applications-list" class="app-list"></div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; 2026 InternHub Platform.</p>
        </div>
    </footer>

    <script src="app.js"></script>
</body>
</html>