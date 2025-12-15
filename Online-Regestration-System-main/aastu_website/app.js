// This file contains JavaScript code for the AASTU website.//

// Global utility functions
function fetchData(url) {
  showLoading("Loading data...");
  fetch(url)
    .then((response) => response.json())
    .then((data) => {
      hideLoading();
      // Handle data
    })
    .catch((error) => {
      hideLoading();
      // Handle error
    });
}

//=== AASTU Website JavaScript ===//
document.addEventListener("DOMContentLoaded", () => {
  // --- Hamburger Menu ---
  const hamburger = document.querySelector(
    ".header .nav-bar .nav-list .hamburger"
  );
  const mobile_menu = document.querySelector(".header .nav-bar .nav-list ul");
  const menu_items = document.querySelectorAll(
    ".header .nav-bar .nav-list ul li a"
  );
  const header = document.querySelector("#header"); // Target by ID

  if (hamburger && mobile_menu) {
    hamburger.addEventListener("click", () => {
      hamburger.classList.toggle("active");
      mobile_menu.classList.toggle("active");
      // Optional: Prevent body scroll when menu is open
      document.body.style.overflow = mobile_menu.classList.contains("active")
        ? "hidden"
        : "";
    });
  }

  // --- Close Mobile Menu on Item Click ---
  if (menu_items && mobile_menu && hamburger) {
    menu_items.forEach((item) => {
      item.addEventListener("click", () => {
        if (hamburger.classList.contains("active")) {
          hamburger.classList.remove("active");
          mobile_menu.classList.remove("active");
          document.body.style.overflow = "";
        }
      });
    });
  }

  // --- Header Background Change on Scroll ---
  if (header) {
    const scroll_trigger = 80;
    const handleScroll = () => {
      if (window.scrollY > scroll_trigger) {
        header.classList.add("scrolled");
      } else {
        header.classList.remove("scrolled");
      }
    };
    handleScroll(); // Initial check
    document.addEventListener("scroll", handleScroll);
  }

  // --- Active Link Highlighting (Basic) ---
  try {
    // Added try...catch for robustness if pathname is unusual
    const currentPath =
      window.location.pathname.split("/").pop() || "index.php";
    if (menu_items) {
      menu_items.forEach((item) => {
        const itemLink = item.getAttribute("href");
        if (itemLink) {
          // Check if href exists
          const itemPath = itemLink.split("/").pop();
          // Highlight if paths match or if it's index and current is empty/root
          if (
            itemPath === currentPath ||
            (itemPath === "index.php" &&
              (currentPath === "" || currentPath === "/"))
          ) {
            item.classList.add("active");
          } else {
            item.classList.remove("active");
          }
        }
      });
    }
  } catch (e) {
    console.error("Error setting active link:", e);
  }

  // --- Student Registration Form - Parent Address Toggle ---
  // Check if the specific elements for this form exist on the current page
  const regCheckbox = document.getElementById("parent_diff_address_check");
  const regParentSection = document.getElementById("parent_residence_section");

  // Only add listeners and logic if BOTH elements are found
  if (regCheckbox && regParentSection) {
    const regParentInputs = regParentSection.querySelectorAll("input"); // Get inputs inside

    const toggleParentAddress = () => {
      if (regCheckbox.checked) {
        regParentSection.style.display = "block";
        // Make inputs required only if section is visible
        regParentInputs.forEach((input) => (input.required = true));
      } else {
        regParentSection.style.display = "none";
        // Make inputs not required if section is hidden
        regParentInputs.forEach((input) => {
          input.required = false;
          // Optionally clear values when hidden: input.value = '';
        });
      }
    };

    // Add the event listener to the checkbox
    regCheckbox.addEventListener("change", toggleParentAddress);

    // Note: No need for an initial call here if PHP correctly sets
    // the initial display style based on saved data. If you find
    // the section is sometimes incorrectly shown/hidden on load,
    // you might uncomment the line below, but PHP is preferred.
    // toggleParentAddress();
  }
  // --- End Student Registration Form Specific Logic ---
}); // End DOMContentLoaded

function toggleRead(e) {
  e.preventDefault();
  const more = document.getElementById("more-text");
  const btn = e.target;

  if (more.style.display === "none" || more.style.display === "") {
    more.style.display = "inline";
    btn.innerText = "Read less";
  } else {
    more.style.display = "none";
    btn.innerText = "Read more";
  }
}

function toggleApplied(e) {
  e.preventDefault();
  const more = document.getElementById("more-applied-text");
  const btn = e.target;

  if (more.style.display === "none" || more.style.display === "") {
    more.style.display = "inline";
    btn.innerText = "Read less";
  } else {
    more.style.display = "none";
    btn.innerText = "Read more";
  }
}

// JS to toggle conditional sections (Withdraw / Transfer)
document.addEventListener("DOMContentLoaded", function () {
  const withdrawCheck = document.getElementById("withdrawn_previously_check");
  const withdrawDetails = document.getElementById("withdraw_details");
  const transferCheck = document.getElementById("transferred_from_other_check");
  const transferDetails = document.getElementById("transfer_details");

  function toggleSectionVisibility(checkbox, section) {
    if (!checkbox || !section) return;
    section.style.display = checkbox.checked ? "block" : "none";
    // Note: We are NOT setting 'required' with JS here as backend needs to handle optional fields
  }

  if (withdrawCheck) {
    withdrawCheck.addEventListener("change", () =>
      toggleSectionVisibility(withdrawCheck, withdrawDetails)
    );
    // Initial check based on PHP pre-fill handled by inline style
  }
  if (transferCheck) {
    transferCheck.addEventListener("change", () =>
      toggleSectionVisibility(transferCheck, transferDetails)
    );
    // Initial check handled by inline style
  }
});

/* JS to handle dynamic addition/removal of rows in the grade entry table
document.addEventListener("DOMContentLoaded", function () {
  const tableBody = document
    .getElementById("grade-entry-table")
    ?.getElementsByTagName("tbody")[0];
  const addRowBtn = document.getElementById("add-grade-row-btn");

  if (!tableBody || !addRowBtn) {
    return;
  }

  const addRemoveListener = (button) => {
    button.addEventListener("click", function () {
      if (tableBody.rows.length > 1) {
        this.closest("tr").remove();
      } else {
        alert("Cannot remove the last row.");
      }
    });
  };

  tableBody.querySelectorAll(".remove-row-btn").forEach(addRemoveListener);

  if (tableBody.rows.length > 0) {
    addRowBtn.addEventListener("click", function () {
      const firstRow = tableBody.rows[0];
      if (!firstRow) return;

      const newRow = firstRow.cloneNode(true);

      newRow.querySelectorAll("input, select").forEach((input) => {
        if (input.type !== "button" && input.type !== "hidden") {
          input.value = "";
        }
        if (input.tagName === "SELECT") {
          input.selectedIndex = 0;
        }
      });

      const newRemoveBtn = newRow.querySelector(".remove-row-btn");
      if (newRemoveBtn) {
        addRemoveListener(newRemoveBtn);
      }

      tableBody.appendChild(newRow);
    });
  } else {
    console.error(
      "Grade entry table body has no initial row to use as a template."
    );
  }
});*/

// Mapping grade letters to grade points
// This is a simplified version. Adjust according to your grading system.
const gradePointsMap = {
  "A+": 4.0,
  A: 4.0,
  "A-": 3.75,
  "B+": 3.5,
  B: 3.0,
  "B-": 2.75,
  "C+": 2.5,
  C: 2.0,
  "C-": 1.75,
  D: 1.0,
  F: 0.0,
  P: 0.0,
  NG: 0.0,
};

document.addEventListener("DOMContentLoaded", function () {
  const gradeLetterSelect = document.querySelector(
    'select[name="grade_letter"]'
  );
  const gradePointsInput = document.querySelector('input[name="grade_points"]');

  if (gradeLetterSelect && gradePointsInput) {
    gradeLetterSelect.addEventListener("change", function () {
      const selected = gradeLetterSelect.value;
      if (gradePointsMap.hasOwnProperty(selected)) {
        gradePointsInput.value = gradePointsMap[selected];
      } else {
        gradePointsInput.value = "";
      }
    });
  }
});

// Function to handle approval or rejection of student registrations
function handleApprovalAction(form, action) {
  if (action === "reject") {
    const reason = prompt(
      "Please enter the reason for rejecting this student's registration:",
      ""
    );
    if (reason === null || reason.trim() === "") {
      // User cancelled or entered nothing
      alert("Rejection reason cannot be empty if you proceed.");
      return false; // Prevent form submission
    }
    // Find the hidden input within this specific form and set its value
    const reasonInput = form.querySelector(".rejection-reason-input");
    if (reasonInput) {
      reasonInput.value = reason;
    } else {
      alert("Error: Could not find reason input field."); // Should not happen
      return false;
    }
  }
  // For 'approve' or if reason provided for 'reject'
  return confirm("Are you sure you want to " + action + " this registration?");
}

const rejectionModal = document.getElementById("rejectionModal");
const closeModalBtns = rejectionModal?.querySelectorAll(".close-modal-btn");
const rejectionReasonForm = document.getElementById("rejectionReasonForm");
const rejectProfileIdInput = document.getElementById("rejectProfileId");
const rejectStudentUserIdInput = document.getElementById("rejectStudentUserId");
const rejectStudentNameSpan = document.getElementById("rejectStudentName");
const rejectionReasonTextarea = document.getElementById(
  "rejection_reason_text"
);

// Function to open the modal
function openRejectionModal(profileId, studentId, studentName) {
  if (
    !rejectionModal ||
    !rejectProfileIdInput ||
    !rejectStudentUserIdInput ||
    !rejectStudentNameSpan ||
    !rejectionReasonTextarea
  ) {
    console.warn("Modal elements not found");
    return;
  }
  rejectProfileIdInput.value = profileId;
  rejectStudentUserIdInput.value = studentId;
  rejectStudentNameSpan.textContent = studentName;
  rejectionReasonTextarea.value = ""; // Clear previous reason
  rejectionModal.style.display = "block";
  rejectionReasonTextarea.focus();
}

// Function to close the modal
function closeRejectionModal() {
  if (rejectionModal) {
    rejectionModal.style.display = "none";
  }
}

// Add event listeners to all "Reject" buttons that open the modal
document.querySelectorAll(".open-rejection-modal-btn").forEach((button) => {
  button.addEventListener("click", function () {
    const profileId = this.dataset.profileid;
    const studentId = this.dataset.studentid;
    const studentName = this.dataset.studentname;
    openRejectionModal(profileId, studentId, studentName);
  });
});

// Add event listeners to close buttons
if (closeModalBtns) {
  closeModalBtns.forEach((btn) => {
    btn.addEventListener("click", closeRejectionModal);
  });
}

// Close modal if user clicks outside of it
window.addEventListener("click", function (event) {
  if (rejectionModal && event.target === rejectionModal) {
    closeRejectionModal();
  }
});

// Handle form submission from the modal
if (rejectionReasonForm && rejectionReasonTextarea) {
  rejectionReasonForm.addEventListener("submit", function (event) {
    if (rejectionReasonTextarea.value.trim() === "") {
      event.preventDefault(); // Prevent submission
      alert("Rejection reason cannot be empty.");
      rejectionReasonTextarea.focus();
    }
  });
}

// JS to handle dynamic addition/removal of rows in the grade entry table
function handleApprovalAction(form, action) {
  const studentName = form
    .closest("tr")
    .querySelector('td[data-label="Name"]').textContent; // Get student name for confirmation

  if (action === "reject") {
    const reason = prompt(
      `Please enter the reason for rejecting ${studentName}'s registration:`,
      ""
    );
    if (reason === null) {
      // User clicked cancel
      return false; // Prevent form submission
    }
    if (reason.trim() === "") {
      // User entered nothing or only whitespace
      alert(
        "Rejection reason cannot be empty. Please provide a reason or cancel."
      );
      return false; // Prevent form submission
    }
    // Find the hidden input within this specific form and set its value
    const reasonInput = form.querySelector(".rejection-reason-input");
    if (reasonInput) {
      reasonInput.value = reason.trim(); // Send trimmed reason
    } else {
      alert("Error: Could not find the hidden reason input field."); // Should not happen
      return false;
    }
    return confirm(
      `Are you sure you want to REJECT ${studentName}'s registration with the reason: "${reason.trim()}"?`
    );
  } else if (action === "approve") {
    return confirm(
      `Are you sure you want to APPROVE ${studentName}'s registration?`
    );
  }
  return false; // Should not reach here for valid actions
}

document.addEventListener("DOMContentLoaded", function () {
  const roleSelect = document.getElementById("role");
  const departmentGroup = document.getElementById("departmentGroup");
  const departmentSelect = document.getElementById("assigned_department");

  function toggleDepartmentField() {
    if (roleSelect.value === "dept_head") {
      departmentGroup.style.display = "block";
      departmentSelect.required = true; // Make it required if visible
    } else {
      departmentGroup.style.display = "none";
      departmentSelect.required = false; // Not required if hidden
      departmentSelect.value = ""; // Clear selection if role changes
    }
  }

  if (roleSelect) {
    roleSelect.addEventListener("change", toggleDepartmentField);
    // Initial check on page load (in case of form repopulation)
    toggleDepartmentField();
  }
});

/*document.addEventListener("DOMContentLoaded", function () {
  const roleSelectEdit = document.getElementById("role"); // ID from the select tag
  const departmentGroupEdit = document.getElementById("departmentGroupEdit");
  const departmentSelectEdit = document.getElementById(
    "assigned_department_edit"
  );

  function toggleDepartmentFieldEdit() {
    if (!roleSelectEdit || !departmentGroupEdit || !departmentSelectEdit)
      return; // Ensure elements exist

    if (roleSelectEdit.value === "dept_head") {
      departmentGroupEdit.style.display = "block";
      departmentSelectEdit.required = true;
    } else {
      departmentGroupEdit.style.display = "none";
      departmentSelectEdit.required = false;
      // departmentSelectEdit.value = ''; // Optionally clear if role changes away from dept_head
    }
  }

  if (roleSelectEdit) {
    roleSelectEdit.addEventListener("change", toggleDepartmentFieldEdit);
    // Initial state is set by PHP inline style on departmentGroupEdit and pre-filled value
    // Call once to ensure correct state if JS runs after PHP rendered
    toggleDepartmentFieldEdit();
  }
});*/

document.addEventListener("DOMContentLoaded", function () {
  const collegeSelect = document.getElementById("college");
  const deptSelect = document.getElementById("department");

  // Function to populate a select element (can be reused)
  function populateSelect(
    selectElement,
    optionsArray,
    placeholderText,
    preSelectedValue
  ) {
    selectElement.innerHTML = "";
    let placeholderOption = document.createElement("option");
    placeholderOption.value = "";
    placeholderOption.textContent = placeholderText;
    placeholderOption.disabled = true;
    placeholderOption.selected = true;
    selectElement.appendChild(placeholderOption);

    let valueWasPreselected = false;
    if (optionsArray && optionsArray.length > 0) {
      optionsArray.forEach(function (optValue) {
        const opt = document.createElement("option");
        opt.value = optValue;
        opt.textContent = optValue;
        if (preSelectedValue && preSelectedValue === optValue) {
          opt.selected = true;
          placeholderOption.selected = false;
          valueWasPreselected = true;
        }
        selectElement.appendChild(opt);
      });
    }
    if (
      preSelectedValue &&
      !valueWasPreselected &&
      selectElement.options.length > 0
    ) {
      selectElement.selectedIndex = 0;
    }
    if (
      selectElement.value === "" &&
      !placeholderOption.selected &&
      selectElement.options.length > 1
    ) {
      selectElement.selectedIndex = 0;
    }
  }

  function populateDepartments() {
    const selectedCollege = collegeSelect.value;
    const preSelectedDeptByPHP =
      "<?php echo addslashes(getValue('department', $form_data)); ?>";
    const deptsForCollege = departmentsData[selectedCollege] || [];

    if (selectedCollege === "Freshman Program") {
      deptSelect.innerHTML =
        '<option value="N/A" selected>N/A (Freshman)</option>';
      deptSelect.disabled = true;
    } else if (deptsForCollege.length > 0) {
      deptSelect.disabled = false;
      populateSelect(
        deptSelect,
        deptsForCollege,
        "-- Select Department --",
        preSelectedDeptByPHP
      );
    } else {
      deptSelect.innerHTML =
        '<option value="" disabled selected>-- Select College First --</option>';
      deptSelect.disabled = true;
    }
  }

  if (collegeSelect) {
    collegeSelect.addEventListener("change", populateDepartments);
    // Initial population on page load
    populateDepartments(); // Call based on PHP pre-selected college
  }

  // Parent Address Toggle (Keep this if you have it)
  const parentCheckbox = document.getElementById("parent_diff_address_check");
  const parentSection = document.getElementById("parent_residence_section");
  // ... (rest of parent address toggle JS)
});

// JS to handle department selection for admin_add_user.php
document.addEventListener("DOMContentLoaded", function () {
  // --- Logic for admin_add_user.php ---
  const roleSelectAdd = document.getElementById("role"); // Matches the select ID above
  const departmentGroupAdd = document.getElementById("departmentGroupAdd"); // Matches the div ID above
  const departmentSelectAdd = document.getElementById(
    "assigned_department_add"
  ); // Matches the select ID above

  function toggleDepartmentFieldAdd() {
    // Check if all elements were found
    if (!roleSelectAdd || !departmentGroupAdd || !departmentSelectAdd) {
      // console.error("Add User Form: One or more role/department elements not found.");
      return;
    }

    if (roleSelectAdd.value === "dept_head") {
      departmentGroupAdd.style.display = "block";
      departmentSelectAdd.required = true;
    } else {
      departmentGroupAdd.style.display = "none";
      departmentSelectAdd.required = false;
      departmentSelectAdd.value = ""; // Clear selection if role changes away from dept_head
    }
  }

  if (roleSelectAdd) {
    roleSelectAdd.addEventListener("change", toggleDepartmentFieldAdd);
    // Initial check on page load (important if form is repopulated after error)
    toggleDepartmentFieldAdd();
  } else {
    // console.error("Add User Form: Role select field not found.");
  }
});

// JS to handle department selection for admin_edit_user.php
document.addEventListener("DOMContentLoaded", function () {
  const tableBody = document.querySelector("#grade-entry-table tbody");
  const addRowBtn = document.getElementById("add-grade-row-btn");

  if (addRowBtn) {
    addRowBtn.addEventListener("click", function () {
      const newRow = tableBody.rows[0].cloneNode(true);
      // Clear input values in the new row
      newRow.querySelectorAll("input, select").forEach((input) => {
        if (input.type === "select-one") {
          input.selectedIndex = 0; // Reset select to N/A
        } else {
          input.value = "";
        }
      });
      tableBody.appendChild(newRow);
    });
  }

  // Event delegation for remove buttons
  if (tableBody) {
    tableBody.addEventListener("click", function (e) {
      if (e.target && e.target.classList.contains("remove-row-btn")) {
        const row = e.target.closest("tr");
        // Prevent removing the last row if you want at least one row always present
        if (tableBody.rows.length > 1) {
          row.remove();
        } else {
          alert("At least one grade entry row is required.");
        }
      }
    });
  }
});
// JS to handle credit load calculation for course selection
document.addEventListener("DOMContentLoaded", function () {
  const checkboxes = document.querySelectorAll(".course-checkbox");
  const selectedCreditsSpan = document.getElementById("selectedCreditsTotal");
  const maxCreditLoadElement = document.getElementById("maxCreditLoad");
  const maxCredits = maxCreditLoadElement
    ? parseFloat(maxCreditLoadElement.value)
    : 0;
  let totalCredits = 0;

  function updateTotalCredits() {
    totalCredits = 0;
    checkboxes.forEach(function (cb) {
      if (cb.checked) {
        totalCredits += parseFloat(cb.dataset.credits);
      }
    });
    if (selectedCreditsSpan) {
      selectedCreditsSpan.textContent = totalCredits.toFixed(1);
      if (maxCredits > 0 && totalCredits > maxCredits) {
        selectedCreditsSpan.style.color = "red";
        selectedCreditsSpan.title = "Credit load exceeds maximum allowed!";
      } else {
        selectedCreditsSpan.style.color = "inherit"; // Or your default text color
        selectedCreditsSpan.title = "";
      }
    }
  }

  checkboxes.forEach(function (checkbox) {
    checkbox.addEventListener("change", updateTotalCredits);
  });

  updateTotalCredits(); // Initialize on page load
});
// Clear session storage if 'loggedout' is in the URL
if (window.location.search.includes("loggedout")) {
  sessionStorage.clear();
}
// === Loading State ===
// Example 1: Using loading with form submission
document.addEventListener("DOMContentLoaded", function () {
  // For AJAX form submissions
  const forms = document.querySelectorAll('form[data-ajax="true"]');
  forms.forEach((form) => {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      showLoading("Submitting form...");

      // Your AJAX call here
      fetch(form.action, {
        method: "POST",
        body: new FormData(form),
      })
        .then((response) => response.json())
        .then((data) => {
          hideLoading();
          // Handle success
        })
        .catch((error) => {
          hideLoading();
          // Handle error
        });
    });
  });

  // Example 2: Using loading with button clicks
  const actionButtons = document.querySelectorAll(".action-button");
  actionButtons.forEach((button) => {
    button.addEventListener("click", function () {
      showLoading("Processing your request...");
      // Your action code here
      setTimeout(() => {
        hideLoading();
      }, 2000); // Example timeout
    });
  });

  // Example 3: Using loading with AJAX requests
  function fetchData(url) {
    showLoading("Loading data...");
    fetch(url)
      .then((response) => response.json())
      .then((data) => {
        hideLoading();
        // Handle data
      })
      .catch((error) => {
        hideLoading();
        // Handle error
      });
  }

  // Example 4: Using loading with file uploads
  const fileInputs = document.querySelectorAll('input[type="file"]');
  fileInputs.forEach((input) => {
    input.addEventListener("change", function () {
      if (this.files.length > 0) {
        showLoading("Uploading file...");
        // Your file upload code here
        setTimeout(() => {
          hideLoading();
        }, 2000); // Example timeout
      }
    });
  });

  // Example 5: Using loading with page transitions
  const pageLinks = document.querySelectorAll(".page-link");
  pageLinks.forEach((link) => {
    link.addEventListener("click", function (e) {
      if (!this.classList.contains("no-loading")) {
        showLoading("Loading page...");
      }
    });
  });
});

// Example 6: Custom loading message
function processWithCustomMessage() {
  showLoading("Please wait while we process your request...");
  // Your processing code here
  setTimeout(() => {
    hideLoading();
  }, 2000);
}

// Example 7: Loading with progress
function processWithProgress() {
  showLoading("Starting process...");
  let progress = 0;
  const interval = setInterval(() => {
    progress += 20;
    if (progress <= 100) {
      showLoading(`Processing... ${progress}%`);
    } else {
      clearInterval(interval);
      hideLoading();
    }
  }, 500);
}

// Example 8: Loading with error handling
function processWithErrorHandling() {
  showLoading("Processing...");
  try {
    // Your code here
    setTimeout(() => {
      hideLoading();
    }, 2000);
  } catch (error) {
    hideLoading();
    // Show error message
    console.error("Error:", error);
  }
}

// Example 9: Loading with multiple steps
function processMultipleSteps() {
  const steps = [
    "Initializing...",
    "Loading data...",
    "Processing information...",
    "Finalizing...",
  ];

  let currentStep = 0;
  showLoading(steps[currentStep]);

  const interval = setInterval(() => {
    currentStep++;
    if (currentStep < steps.length) {
      showLoading(steps[currentStep]);
    } else {
      clearInterval(interval);
      hideLoading();
    }
  }, 1000);
}

// Example 10: Loading with timeout
function processWithTimeout() {
  showLoading("Processing...");
  const timeout = setTimeout(() => {
    hideLoading();
    // Handle timeout
  }, 5000); // 5 seconds timeout

  // Your code here
  // If successful, clear timeout and hide loading
  // clearTimeout(timeout);
  // hideLoading();
}

// Remove all example calls and loading state examples
// These were causing 404 errors because they were using placeholder URLs
// fetchData("your-api-endpoint");
// showLoading("Your custom message here");
// hideLoading();
// showLoading("Loading...");
// fetch("your-url")...
// showLoading("Starting...");
// showLoading("50% complete...");
// hideLoading();
