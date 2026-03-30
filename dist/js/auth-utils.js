/**
 * Determine which dashboard to redirect to based on user role
 * @param {string} role - User role (Admin, DirectEmployee, etc.)
 * @returns {string} Dashboard URL path
 */
function determineDashboard(role) {
    switch(role) {
        case 'Admin': return 'admin/dashboard.php';
        case 'DirectEmployee': return 'employee/dashboard.php';
        case 'SubEmployee': return 'subemployee/dashboard.php';
        case 'Subcontractor': return 'subcontractor/dashboard.php';
        case 'Accountant': return 'accountant/dashboard.php';
        case 'Manager': return 'manager/dashboard.php';
        case 'LabourEmployee': return 'labouremployee/dashboard.php';
        default: return 'index.php';
    }
}
