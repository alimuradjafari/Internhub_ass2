const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";
const PREF_TAB_KEY = "internhub_active_tab"; // Non-sensitive UI preference only

let internshipsCache = [];

// DOM References
const navTabs = document.querySelectorAll(".nav-tab");
const tabPanels = document.querySelectorAll(".tab-panel");
const internshipGrid = document.getElementById("internship-grid");
const listingsStatus = document.getElementById("listings-status");
const noResults = document.getElementById("no-results");
const searchInput = document.getElementById("search-input");
const filterType = document.getElementById("filter-type");

const internshipForm = document.getElementById("internship-form");
const internshipIdInput = document.getElementById("internship-id");
const crudFormHeading = document.getElementById("crud-form-heading");
const cancelEditBtn = document.getElementById("cancel-edit-btn");
const crudFeedback = document.getElementById("crud-feedback");

const selectInternship = document.getElementById("select-internship");
const eligibilityForm = document.getElementById("eligibility-form");
const eligibilityResult = document.getElementById("eligibility-result");

const applicationForm = document.getElementById("application-form");
const applicantPosition = document.getElementById("applicant-position");
const applicantResume = document.getElementById("applicant-resume");
const formFeedback = document.getElementById("form-feedback");
const applicationsList = document.getElementById("applications-list");

function setBanner(el, message, typeClass = "") {
    if (!message) {
        el.textContent = "";
        el.className = "status-banner hidden";
        return;
    }
    el.textContent = message;
    el.className = `status-banner ${typeClass}`;
}

function showResult(el, message, isSuccess) {
    el.classList.remove("hidden");
    el.className = `result-box ${isSuccess ? "success" : "error"}`;
    el.textContent = message;
}

function switchTab(targetId, persistPref = true) {
    const validIds = Array.from(tabPanels).map((p) => p.id);
    const resolvedId = validIds.includes(targetId) ? targetId : "listings";

    navTabs.forEach((tab) => {
        const active = tab.dataset.target === resolvedId;
        tab.classList.toggle("active", active);
        tab.setAttribute("aria-selected", String(active));
    });

    tabPanels.forEach((panel) => {
        panel.classList.toggle("hidden", panel.id !== resolvedId);
    });

    if (persistPref) {
        try {
            localStorage.setItem(PREF_TAB_KEY, resolvedId);
        } catch {
            // Ignore storage errors in restricted environments
        }
    }
}

navTabs.forEach((tab) => {
    tab.addEventListener("click", () => switchTab(tab.dataset.target, true));
});

function syncDropdowns(items) {
    const prevElig = selectInternship.value;
    const prevApply = applicantPosition.value;

    selectInternship.innerHTML = '<option value="">-- Select an Internship --</option>';
    applicantPosition.innerHTML = '<option value="">-- Select Position --</option>';

    items.forEach((item) => {
        const opt1 = document.createElement("option");
        opt1.value = String(item.id);
        opt1.textContent = `${item.title} at ${item.company}`;
        selectInternship.appendChild(opt1);

        const opt2 = document.createElement("option");
        opt2.value = String(item.id);
        opt2.textContent = `${item.title} (${item.company})`;
        applicantPosition.appendChild(opt2);
    });

    if (prevElig) selectInternship.value = prevElig;
    if (prevApply) applicantPosition.value = prevApply;
}

function renderInternships(items) {
    internshipGrid.innerHTML = "";
    if (!items.length) {
        noResults.classList.remove("hidden");
        return;
    }
    noResults.classList.add("hidden");

    items.forEach((item) => {
        const card = document.createElement("article");
        card.className = "internship-card";

        const ownerControls = item.is_owner
            ? `
                <button type="button" class="action-btn edit-btn" data-id="${item.id}">Edit</button>
                <button type="button" class="action-btn danger delete-btn" data-id="${item.id}">Delete</button>
              `
            : "";

        card.innerHTML = `
            <div>
                <h4>${item.title}</h4>
                <p><strong>Company:</strong> ${item.company}</p>
                <p><strong>Requirement:</strong> Sem ${item.min_semester}+ &amp; ${item.required_skill}</p>
                <p><strong>Duration:</strong> ${item.duration}</p>
            </div>
            <div class="card-footer-actions">
                <span class="badge">${item.type}</span>
                <div>
                    ${ownerControls}
                    <button type="button" class="action-btn apply-role-btn" data-id="${item.id}">Apply</button>
                </div>
            </div>
        `;
        internshipGrid.appendChild(card);
    });

    document.querySelectorAll(".edit-btn").forEach((btn) => {
        btn.addEventListener("click", () => startEdit(Number(btn.dataset.id)));
    });

    document.querySelectorAll(".delete-btn").forEach((btn) => {
        btn.addEventListener("click", () => deleteInternship(Number(btn.dataset.id)));
    });

    document.querySelectorAll(".apply-role-btn").forEach((btn) => {
        btn.addEventListener("click", () => {
            applicantPosition.value = btn.dataset.id;
            switchTab("apply-section", true);
        });
    });
}

async function fetchInternships() {
    setBanner(listingsStatus, "Loading internships from server...", "loading");
    noResults.classList.add("hidden");

    try {
        const params = new URLSearchParams({
            q: searchInput.value.trim(),
            type: filterType.value,
        });
        const res = await fetch(`api/internships.php?${params.toString()}`);
        const data = await res.json();

        if (!res.ok) {
            throw new Error(data.error || "Failed to load internships.");
        }

        internshipsCache = data.items || [];
        renderInternships(internshipsCache);
        syncDropdowns(internshipsCache);
        setBanner(listingsStatus, "");
    } catch (err) {
        setBanner(listingsStatus, `Error: ${err.message}`, "error");
    }
}

function startEdit(id) {
    const target = internshipsCache.find((item) => item.id === id);
    if (!target) return;

    internshipIdInput.value = String(target.id);
    document.getElementById("post-title").value = target.title;
    document.getElementById("post-company").value = target.company;
    document.getElementById("post-type").value = target.type;
    document.getElementById("post-semester").value = String(target.min_semester);
    document.getElementById("post-skill").value = target.required_skill;
    document.getElementById("post-duration").value = target.duration;

    crudFormHeading.textContent = `Edit Internship #${target.id}`;
    cancelEditBtn.classList.remove("hidden");
    internshipForm.scrollIntoView({ behavior: "smooth" });
}

function resetInternshipForm() {
    internshipIdInput.value = "";
    internshipForm.reset();
    crudFormHeading.textContent = "Post a New Internship";
    cancelEditBtn.classList.add("hidden");
}

cancelEditBtn.addEventListener("click", resetInternshipForm);

internshipForm.addEventListener("submit", async (e) => {
    e.preventDefault();

    const idVal = internshipIdInput.value.trim();
    const isUpdate = idVal !== "";
    const payload = {
        csrf_token: csrfToken,
        title: document.getElementById("post-title").value.trim(),
        company: document.getElementById("post-company").value.trim(),
        type: document.getElementById("post-type").value,
        min_semester: Number(document.getElementById("post-semester").value),
        required_skill: document.getElementById("post-skill").value.trim(),
        duration: document.getElementById("post-duration").value.trim(),
    };
    if (isUpdate) {
        payload.id = Number(idVal);
    }

    try {
        const res = await fetch("api/internships.php", {
            method: isUpdate ? "PUT" : "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken,
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();

        if (!res.ok) {
            const fieldDetails = data.fields ? Object.values(data.fields).join(" ") : "";
            throw new Error(`${data.error || "Request failed."} ${fieldDetails}`.trim());
        }

        showResult(crudFeedback, data.message || "Saved successfully.", true);
        resetInternshipForm();
        await fetchInternships();
    } catch (err) {
        showResult(crudFeedback, err.message, false);
    }
});

async function deleteInternship(id) {
    try {
        const res = await fetch("api/internships.php", {
            method: "DELETE",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken,
            },
            body: JSON.stringify({ id, csrf_token: csrfToken }),
        });
        const data = await res.json();

        if (!res.ok) {
            throw new Error(data.error || "Unable to delete internship.");
        }

        showResult(crudFeedback, data.message || "Deleted successfully.", true);
        await fetchInternships();
    } catch (err) {
        showResult(crudFeedback, err.message, false);
    }
}

eligibilityForm.addEventListener("submit", (e) => {
    e.preventDefault();
    const selectedId = Number(selectInternship.value);
    const semester = Number(document.getElementById("student-semester").value);
    const skill = document.getElementById("student-skill").value.trim().toLowerCase();

    const item = internshipsCache.find((i) => i.id === selectedId);
    if (!item || !semester || !skill) {
        showResult(eligibilityResult, "Please choose an internship, valid semester (1-8), and primary skill.", false);
        return;
    }

    const semOk = semester >= item.min_semester;
    const skillOk = skill.includes(String(item.required_skill).toLowerCase());

    if (semOk && skillOk) {
        showResult(eligibilityResult, `Eligible for ${item.title} at ${item.company}.`, true);
    } else {
        const reasons = [];
        if (!semOk) reasons.push(`requires Semester ${item.min_semester}+`);
        if (!skillOk) reasons.push(`requires skill "${item.required_skill}"`);
        showResult(eligibilityResult, `Not eligible: Position ${reasons.join(" and ")}.`, false);
    }
});

async function loadApplications() {
    try {
        const res = await fetch("api/applications.php");
        const data = await res.json();
        if (!res.ok) return;

        const apps = data.applications || [];
        if (!apps.length) {
            applicationsList.innerHTML = '<p class="error-msg">No applications submitted yet for this session user.</p>';
            return;
        }

        applicationsList.innerHTML = apps
            .map(
                (a) => `
                <div class="app-item">
                    <strong>${a.applicant_name}</strong> (${a.applicant_email}) applied for
                    <strong>${a.internship_title}</strong> at ${a.company} — CV: <code>${a.cv_filename}</code>
                    <span class="badge">${a.status}</span>
                </div>
            `
            )
            .join("");
    } catch {
        // Keep UI resilient
    }
}

applicationForm.addEventListener("submit", async (e) => {
    e.preventDefault();
    const name = document.getElementById("applicant-name").value.trim();
    const email = document.getElementById("applicant-email").value.trim();
    const internshipId = Number(applicantPosition.value);
    const file = applicantResume.files?.[0];
    const cvFilename = file ? file.name : "";

    try {
        const res = await fetch("api/applications.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-Token": csrfToken,
            },
            body: JSON.stringify({
                csrf_token: csrfToken,
                applicant_name: name,
                applicant_email: email,
                internship_id: internshipId,
                cv_filename: cvFilename,
            }),
        });
        const data = await res.json();

        if (!res.ok) {
            const fieldDetails = data.fields ? Object.values(data.fields).join(" ") : "";
            throw new Error(`${data.error || "Application failed."} ${fieldDetails}`.trim());
        }

        showResult(formFeedback, data.message, true);
        applicationForm.reset();
        await loadApplications();
    } catch (err) {
        showResult(formFeedback, err.message, false);
    }
});

searchInput.addEventListener("input", fetchInternships);
filterType.addEventListener("change", fetchInternships);

// Restore non-sensitive active tab preference
let savedTab = "listings";
try {
    savedTab = localStorage.getItem(PREF_TAB_KEY) || "listings";
} catch {
    savedTab = "listings";
}
switchTab(savedTab, false);

fetchInternships();
loadApplications();