/**
 * University Student Management System (USMS)
 * Client-Side JavaScript Utilities
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Sidebar Toggle
    const toggleBtn = document.querySelector('.btn-toggle-sidebar');
    const sidebar = document.querySelector('.app-sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
    }

    // 2. Alert Dismissal
    document.querySelectorAll('.btn-close').forEach(btn => {
        btn.addEventListener('click', function () {
            const alert = this.closest('.alert');
            if (alert) {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 200);
            }
        });
    });

    // 3. Auto-dismiss alerts after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // 4. Live Table Search
    const searchInputs = document.querySelectorAll('[data-table-search]');
    searchInputs.forEach(input => {
        const targetTable = document.querySelector(input.dataset.tableSearch);
        if (!targetTable) return;

        input.addEventListener('input', function () {
            const term = this.value.toLowerCase().trim();
            const rows = targetTable.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    });

    // 5. Attendance Batch Marking Shortcuts
    const markAllPresentBtn = document.getElementById('markAllPresent');
    const markAllAbsentBtn = document.getElementById('markAllAbsent');

    if (markAllPresentBtn) {
        markAllPresentBtn.addEventListener('click', () => {
            document.querySelectorAll('input[type="radio"][value="Present"]').forEach(r => r.checked = true);
        });
    }
    if (markAllAbsentBtn) {
        markAllAbsentBtn.addEventListener('click', () => {
            document.querySelectorAll('input[type="radio"][value="Absent"]').forEach(r => r.checked = true);
        });
    }

    // 6. Live Result Grade & GPA Calculator
    const marksInputs = document.querySelectorAll('.marks-input');
    marksInputs.forEach(input => {
        input.addEventListener('input', function () {
            const total = parseFloat(this.dataset.totalMarks || 100);
            const obtained = parseFloat(this.value);
            const row = this.closest('tr');
            if (!row) return;

            const percentageCell = row.querySelector('.calc-percentage');
            const gradeCell = row.querySelector('.calc-grade');
            const gpaCell = row.querySelector('.calc-gpa');

            if (isNaN(obtained) || obtained < 0) {
                if (percentageCell) percentageCell.innerText = '-';
                if (gradeCell) gradeCell.innerText = '-';
                if (gpaCell) gpaCell.innerText = '-';
                return;
            }

            const pct = Math.min(100, Math.max(0, (obtained / total) * 100));
            const gradeInfo = calculateClientGrade(pct);

            if (percentageCell) percentageCell.innerText = pct.toFixed(2) + '%';
            if (gradeCell) {
                gradeCell.innerHTML = `<span class="status-badge ${gradeInfo.badge}">${gradeInfo.grade}</span>`;
            }
            if (gpaCell) gpaCell.innerText = gradeInfo.gpa.toFixed(2);
        });
    });
});

/**
 * JS Mirror of PHP calculate_grade()
 */
function calculateClientGrade(percentage) {
    const p = parseFloat(percentage);
    if (p >= 85) return { grade: 'A', gpa: 4.00, badge: 'badge-present' };
    if (p >= 80) return { grade: 'A-', gpa: 3.70, badge: 'badge-present' };
    if (p >= 75) return { grade: 'B+', gpa: 3.30, badge: 'badge-info' };
    if (p >= 70) return { grade: 'B', gpa: 3.00, badge: 'badge-info' };
    if (p >= 65) return { grade: 'B-', gpa: 2.70, badge: 'badge-info' };
    if (p >= 61) return { grade: 'C+', gpa: 2.30, badge: 'badge-warning' };
    if (p >= 58) return { grade: 'C', gpa: 2.00, badge: 'badge-warning' };
    if (p >= 55) return { grade: 'C-', gpa: 1.70, badge: 'badge-warning' };
    if (p >= 50) return { grade: 'D', gpa: 1.00, badge: 'badge-secondary' };
    return { grade: 'F', gpa: 0.00, badge: 'badge-danger' };
}
