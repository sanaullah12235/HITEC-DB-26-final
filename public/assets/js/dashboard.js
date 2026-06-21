/**
 * dashboard.js - Dynamic Content Router & UI Logic for HiSUP
 */

// Define loadSection globally so other scripts can access it
window.loadSection = async (section, param = '') => {
    const viewport = document.getElementById('dashboard-viewport');
    const pageTitle = document.getElementById('page-title');
    const pageDesc = document.getElementById('page-desc');
    const menuItems = document.querySelectorAll('.menu-item[data-section]');

    if (!viewport) return;

    // Section Metadata for Titles/Descriptions
    const sectionMeta = {
        overview: { title: 'Academic Dashboard', desc: 'Real-time overview of your academic and financial status' },
        registration: { title: 'Course Registration', desc: 'Select and enroll in available course sections' },
        attendance: { title: 'My Attendance', desc: 'View detailed attendance logs for all enrolled courses' },
        ledger: { title: 'Financial Ledger', desc: 'Detailed breakdown of fee payments and outstanding dues' },
        results: { title: 'Exam Results', desc: 'View your semester-wise academic performance and GPA' },
        students: { title: 'Student Management', desc: 'Manage student records, enrollments, and profiles' },
        faculty: { title: 'Faculty Directory', desc: 'Overview of academic staff and course assignments' },
        departments: { title: 'Academic Departments', desc: 'Configure university departments and programs' },
        courses: { title: 'Course Catalog', desc: 'Manage academic courses and section capacities' },
        bulk: { title: 'Bulk Operations', desc: 'Import student records or grades via CSV' },
        audit: { title: 'Security Audit Logs', desc: 'Track all critical system changes and user actions' },
        mark_attendance: { title: 'Attendance Tracking', desc: 'Record daily student attendance for this section' },
        mark_grades: { title: 'Grade Entry Portal', desc: 'Input and update student academic performance marks' },
        defaulters: { title: 'Fee Defaulters', desc: 'Monitoring students with outstanding balances' }
    };

    // Show loading state
    viewport.style.opacity = '0.5';
    
    try {
        const path = window.location.pathname;
        let router = 'admin_router.php';
        if (path.includes('faculty.php')) router = 'faculty_router.php';
        if (path.includes('finance.php')) router = 'finance_router.php';
        if (path.includes('student.php')) router = 'student_router.php';
        
        let url = `${router}?render=${section}`;
        if (param) url += `&section_id=${param}`;

        const response = await fetch(url);
        const html = await response.text();
        
        // Update the UI
        viewport.innerHTML = html;
        viewport.style.opacity = '1';
        
        // Update Title/Desc
        if (sectionMeta[section]) {
            if (pageTitle) pageTitle.innerText = sectionMeta[section].title;
            if (pageDesc) pageDesc.innerText = sectionMeta[section].desc;
        }

        // Update Active State in Menu
        menuItems.forEach(item => {
            item.classList.toggle('active', item.dataset.section === section);
        });

    } catch (error) {
        console.error('Routing Error:', error);
        viewport.innerHTML = `<div class="card" style="text-align:center; padding: 4rem;">
            <i class="fas fa-exclamation-circle fa-3x" style="color: var(--secondary-maroon); margin-bottom: 1rem;"></i>
            <h2>Failed to load ${section}</h2>
            <p>Connection to server lost or router error.</p>
        </div>`;
        viewport.style.opacity = '1';
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const menuItems = document.querySelectorAll('.menu-item[data-section]');

    // Modal Elements (Safely access)
    const addStudentModal = document.getElementById('addStudentModal');
    const closeModal = document.getElementById('closeModal');
    const addStudentForm = document.getElementById('addStudentForm');
    const programSelect = document.getElementById('programSelect');

    /**
     * Modal Logic
     */
    const openAddStudentModal = async () => {
        if (!addStudentModal) return;
        addStudentModal.style.visibility = 'visible';
        addStudentModal.style.opacity = '1';
        addStudentModal.querySelector('.modal').classList.add('active');

        try {
            const response = await fetch('admin_router.php?render=get_programs');
            const html = await response.text();
            if (programSelect) programSelect.innerHTML = html;
        } catch (error) { console.error('Error fetching programs:', error); }
    };

    if (closeModal) {
        closeModal.addEventListener('click', () => {
            addStudentModal.style.visibility = 'hidden';
            addStudentModal.style.opacity = '0';
            addStudentModal.querySelector('.modal').classList.remove('active');
        });
    }

    /**
     * Global Click Listener
     */
    document.addEventListener('click', async (e) => {
        // Sidebar Links
        const menuItem = e.target.closest('.menu-item[data-section]');
        if (menuItem) {
            e.preventDefault();
            loadSection(menuItem.dataset.section);
            return;
        }

        // Add Student Button
        if (e.target.closest('.btn-primary') && e.target.innerText.includes('Add Student')) {
            openAddStudentModal();
        }

        // Bulk CSV Upload
        if (e.target.id === 'uploadStudentCsv') {
            const fileInput = document.getElementById('studentCsvFile');
            const statusDiv = document.getElementById('importStatus');
            if (!fileInput.files.length) return alert('Select CSV file.');

            const formData = new FormData();
            formData.append('action', 'add_bulk_students');
            formData.append('csv_file', fileInput.files[0]);

            statusDiv.style.display = 'block';
            statusDiv.innerHTML = 'Processing...';
            try {
                const response = await fetch('admin_actions.php', { method: 'POST', body: formData });
                const result = await response.json();
                statusDiv.innerHTML = result.message;
                if (result.success) loadSection('students');
            } catch (err) { statusDiv.innerHTML = 'Upload failed.'; }
        }

        // Attendance/Grades Navigation
        if (e.target.dataset.sectionId) {
            if (e.target.innerText.includes('Attendance')) loadSection('mark_attendance', e.target.dataset.sectionId);
            if (e.target.innerText.includes('Marks') || e.target.innerText.includes('Grade')) loadSection('mark_grades', e.target.dataset.sectionId);
        }

        // Save Attendance
        if (e.target.id === 'saveAttendance') {
            const records = [];
            document.querySelectorAll('.attendance-toggle').forEach(row => {
                records.push({ enrollmentId: row.dataset.enrollmentId, status: row.querySelector('input:checked').value });
            });
            const formData = new FormData();
            formData.append('action', 'save_attendance');
            formData.append('section_id', e.target.dataset.sectionId);
            formData.append('date', document.getElementById('attendanceDate').value);
            formData.append('records', JSON.stringify(records));
            const resp = await fetch('faculty_actions.php', { method: 'POST', body: formData });
            const res = await resp.json(); alert(res.message);
        }
    });

    /**
     * Add Student Form
     */
    if (addStudentForm) {
        addStudentForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const resp = await fetch('admin_actions.php', { method: 'POST', body: new FormData(addStudentForm) });
            const res = await resp.json();
            alert(res.message);
            if (res.success) {
                addStudentModal.style.visibility = 'hidden';
                loadSection('students');
            }
        });
    }

    /**
     * Logout
     */
    const logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', (e) => {
            e.preventDefault();
            window.location.href = '../index.php';
        });
    }
});
