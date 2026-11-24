console.log("script.js loaded successfully");

// ========================================
// RESPONSIVE MOBILE SIDEBAR
// ========================================

const menuToggle = document.getElementById("menuToggle");
const sidebar = document.getElementById("sidebar");
const sidebarOverlay = document.getElementById("sidebarOverlay");

function openMobileSidebar() {
    sidebar.classList.add("mobile-open");
    sidebarOverlay.classList.remove("hidden");
}

function closeMobileSidebar() {
    sidebar.classList.remove("mobile-open");
    sidebarOverlay.classList.add("hidden");
}

if (menuToggle && sidebar && sidebarOverlay) {
    menuToggle.addEventListener("click", function () {
        if (sidebar.classList.contains("mobile-open")) {
            closeMobileSidebar();
        } else {
            openMobileSidebar();
        }
    });

    sidebarOverlay.addEventListener("click", closeMobileSidebar);

    sidebar.querySelectorAll("a").forEach(link => {
        link.addEventListener("click", closeMobileSidebar);
    });

    window.addEventListener("resize", function () {
        if (window.innerWidth >= 992) {
            closeMobileSidebar();
        }
    });
}

// ========================================
// OPEN ADD STUDENT MODAL
// ========================================

const openAddButton = document.getElementById("openAddModal");
const addModalElement = document.getElementById("addBox");

if (openAddButton && addModalElement) {
    openAddButton.addEventListener("click", function () {
        const modal = bootstrap.Modal.getOrCreateInstance(
            addModalElement,
            {
                backdrop: true,
                keyboard: true,
                focus: true
            }
        );

        modal.show();
    });
}

// ========================================
// STUDENT LIST, SEARCH & PAGINATION
// ========================================

let currentPage = 1;
const studentsPerPage = 10;
let allStudentRows = [];

let refreshTimer = null;
let isLoadingList = false;

function loadList() {
    if (isLoadingList) return;

    const list = document.getElementById("list");
    if (!list) return;

    isLoadingList = true;

    fetch("api/list.php")
        .then(response => {
            if (response.status === 401) {
                window.location.href = "login.php";
                return null;
            }

            if (!response.ok) {
                throw new Error("Unable to load student records.");
            }

            return response.text();
        })
        .then(html => {
            if (html === null) return;

            const temp = document.createElement("tbody");
            temp.innerHTML = html;

            allStudentRows = Array.from(temp.querySelectorAll("tr"))
                .filter(row => !row.querySelector("td[colspan]"));

            filterStudents(false);
        })
        .catch(error => {
            console.error("Student list error:", error);
        })
        .finally(() => {
            isLoadingList = false;
        });
}

// ========================================
// SEARCH STUDENTS
// ========================================

function filterStudents(resetPage = true) {
    const search = document.getElementById("studentSearch");

    const keyword = search
        ? search.value.toLowerCase().trim()
        : "";

    const filteredRows = allStudentRows.filter(row =>
        row.textContent.toLowerCase().includes(keyword)
    );

    if (resetPage) {
        currentPage = 1;
    }

    displayStudents(filteredRows);
}

// ========================================
// DISPLAY STUDENTS
// ========================================

function displayStudents(rows) {
    const list = document.getElementById("list");
    const pageInfo = document.getElementById("pageInfo");
    const prevButton = document.getElementById("prevPage");
    const nextButton = document.getElementById("nextPage");

    if (!list) return;

    const totalStudents = rows.length;

    const totalPages = Math.max(
        1,
        Math.ceil(totalStudents / studentsPerPage)
    );

    if (currentPage > totalPages) {
        currentPage = totalPages;
    }

    const start = (currentPage - 1) * studentsPerPage;
    const end = Math.min(start + studentsPerPage, totalStudents);

    list.innerHTML = "";

    if (totalStudents === 0) {
        list.innerHTML = `
            <tr>
                <td colspan="10" class="text-center py-5 text-gray-500">
                    No students found.
                </td>
            </tr>
        `;
    } else {
        rows.slice(start, end).forEach(row => {
            list.appendChild(row);
        });
    }

    if (pageInfo) {
        pageInfo.textContent = totalStudents === 0
            ? "Showing 0 students"
            : `Showing ${start + 1}–${end} of ${totalStudents} students`;
    }

    if (prevButton) {
        prevButton.disabled = currentPage === 1;
    }

    if (nextButton) {
        nextButton.disabled =
            currentPage === totalPages || totalStudents === 0;
    }
}

// ========================================
// PAGINATION
// ========================================

function showCurrentPage() {
    filterStudents(false);
}

const prevPage = document.getElementById("prevPage");
const nextPage = document.getElementById("nextPage");

if (prevPage) {
    prevPage.addEventListener("click", function () {
        if (currentPage > 1) {
            currentPage--;
            showCurrentPage();
        }
    });
}

if (nextPage) {
    nextPage.addEventListener("click", function () {
        const search = document.getElementById("studentSearch");

        const keyword = search
            ? search.value.toLowerCase().trim()
            : "";

        const filteredCount = allStudentRows.filter(row =>
            row.textContent.toLowerCase().includes(keyword)
        ).length;

        const totalPages = Math.ceil(filteredCount / studentsPerPage);

        if (currentPage < totalPages) {
            currentPage++;
            showCurrentPage();
        }
    });
}

// ========================================
// SEARCH INPUT EVENT
// ========================================

const studentSearch = document.getElementById("studentSearch");

if (studentSearch) {
    studentSearch.addEventListener("input", function () {
        filterStudents(true);
    });
}

// ========================================
// ALERT MESSAGE
// ========================================

function showAlert(text, type) {
    const message = document.getElementById("msg");

    if (!message) return;

    const alert = document.createElement("div");
    alert.className = `alert alert-${type}`;
    alert.textContent = text;

    message.replaceChildren(alert);
}

// ========================================
// SEND FORM / AJAX REQUEST
// ========================================

function sendData(url, formData, onDone) {
    fetch(url, {
        method: "POST",
        body: formData
    })
        .then(response => {
            if (response.status === 401) {
                window.location.href = "login.php";
                return null;
            }

            return response.text();
        })
        .then(text => {
            if (text === null) return;

            try {
                const data = JSON.parse(text);
                onDone(data);
            } catch (error) {
                console.error("RAW RESPONSE from " + url + ":", text);

                showAlert(
                    "An error occurred. Check the browser Console.",
                    "danger"
                );
            }
        })
        .catch(error => {
            console.error("Request error:", error);
            showAlert("Unable to connect to the server.", "danger");
        });
}

// ========================================
// ADD STUDENT
// ========================================

const addF = document.getElementById("addF");

if (addF) {
    addF.addEventListener("submit", function (e) {
        e.preventDefault();

        sendData(
            "actions/add_student.php",
            new FormData(addF),
            function (data) {
                if (data.ok) {
                    addF.reset();

                    const modalElement = document.getElementById("addBox");
                    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);

                    modal.hide();

                    showAlert(
                        "Student added successfully! ID Number: " + data.id,
                        "success"
                    );

                    loadList();
                } else {
                    showAlert(data.msg, "danger");
                }
            }
        );
    });
}

// ========================================
// EDIT STUDENT - OPEN MODAL
// ========================================

function openEdit(btn) {
    document.getElementById("eid").value = btn.dataset.id || "";
    document.getElementById("efirst").value = btn.dataset.first || "";
    document.getElementById("elast").value = btn.dataset.last || "";
    document.getElementById("emid").value = btn.dataset.middle || "";
    document.getElementById("ecourse").value = btn.dataset.course || "";
    document.getElementById("eyear").value = btn.dataset.year || "";
    document.getElementById("esection").value = btn.dataset.section || "";
    document.getElementById("eemail").value = btn.dataset.email || "";

    const modal = bootstrap.Modal.getOrCreateInstance(
        document.getElementById("editBox")
    );

    modal.show();
}

// ========================================
// EDIT STUDENT - SAVE CHANGES
// ========================================

const editF = document.getElementById("editF");

if (editF) {
    editF.addEventListener("submit", function (e) {
        e.preventDefault();

        const formData = new FormData(editF);

        sendData(
            "actions/edit_student.php",
            formData,
            function (data) {
                if (data.ok) {
                    const modalElement = document.getElementById("editBox");
                    const modal = bootstrap.Modal.getInstance(modalElement);

                    if (modal) modal.hide();

                    showAlert(data.msg, "success");

                    loadList();
                } else {
                    showAlert(data.msg, "danger");
                }
            }
        );
    });
}

// ========================================
// DELETE STUDENT
// ========================================

function del(btn) {
    const name = btn.dataset.name || "this student";

    if (!confirm(
        "Are you sure you want to delete " + name +
        "?\nAll attendance records for this student will also be deleted."
    )) {
        return;
    }

    const formData = new FormData();
    formData.append("id", btn.dataset.id);

    sendData(
        "actions/delete.php",
        formData,
        function (data) {
            showAlert(data.msg, data.ok ? "success" : "danger");

            if (data.ok) {
                loadList();
            }
        }
    );
}

// ========================================
// MARK PRESENT / ABSENT
// ========================================

function mark(id, status) {
    const formData = new FormData();

    formData.append("student_id", id);
    formData.append("status", status);

    sendData(
        "actions/mark_action.php",
        formData,
        function (data) {
            showAlert(data.msg, data.ok ? "success" : "danger");

            if (data.ok) {
                loadList();
            }
        }
    );
}

// ========================================
// INITIAL LOAD & AUTOMATIC REFRESH
// ========================================

loadList();

// Refresh student records every 3 seconds
refreshTimer = setInterval(loadList, 3000);