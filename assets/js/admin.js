// Admin Panel JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-success, .alert-danger');
    if (alerts.length > 0) {
        setTimeout(function() {
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
    }
    
    // Responsive sidebar toggle
    const sidebarToggle = document.createElement('button');
    sidebarToggle.classList.add('sidebar-toggle');
    sidebarToggle.innerHTML = '☰';
    sidebarToggle.style.cssText = `
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 1000;
        background: #2c3e50;
        color: white;
        border: none;
        border-radius: 3px;
        padding: 8px 12px;
        font-size: 20px;
        cursor: pointer;
        display: none;
    `;
    
    document.body.appendChild(sidebarToggle);
    
    const sidebar = document.querySelector('.admin-sidebar');
    const content = document.querySelector('.admin-content');
    
    function toggleSidebar() {
        if (window.innerWidth <= 768) {
            sidebar.classList.toggle('active');
            
            if (sidebar.classList.contains('active')) {
                sidebar.style.left = '0';
                sidebarToggle.innerHTML = '×';
            } else {
                sidebar.style.left = '-250px';
                sidebarToggle.innerHTML = '☰';
            }
        }
    }
    
    sidebarToggle.addEventListener('click', toggleSidebar);
    
    // Handle window resize
    function handleResize() {
        if (window.innerWidth <= 768) {
            sidebar.style.left = '-250px';
            sidebar.style.transition = 'left 0.3s ease';
            content.style.marginLeft = '0';
            sidebarToggle.style.display = 'block';
        } else {
            sidebar.style.left = '0';
            sidebar.style.transition = 'none';
            content.style.marginLeft = '250px';
            sidebarToggle.style.display = 'none';
        }
    }
    
    window.addEventListener('resize', handleResize);
    handleResize(); // Call on initial load
    
    // Form validations
    const forms = document.querySelectorAll('form');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            let isValid = true;
            
            // Validate required fields
            const requiredFields = form.querySelectorAll('[required]');
            requiredFields.forEach(function(field) {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#e74c3c';
                    
                    // Add or show error message
                    let errorMsg = field.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('error-message')) {
                        errorMsg = document.createElement('div');
                        errorMsg.classList.add('error-message');
                        errorMsg.style.color = '#e74c3c';
                        errorMsg.style.fontSize = '12px';
                        errorMsg.style.marginTop = '5px';
                        field.parentNode.insertBefore(errorMsg, field.nextSibling);
                    }
                    errorMsg.textContent = 'This field is required';
                    errorMsg.style.display = 'block';
                } else {
                    field.style.borderColor = '';
                    
                    // Hide error message if exists
                    const errorMsg = field.nextElementSibling;
                    if (errorMsg && errorMsg.classList.contains('error-message')) {
                        errorMsg.style.display = 'none';
                    }
                }
            });
            
            if (!isValid) {
                event.preventDefault();
            }
        });
    });
    
    // Initialize date inputs
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(function(input) {
        if (!input.value) {
            input.valueAsDate = new Date();
        }
    });
    
    // Add event listener to delete confirmations
    const deleteButtons = document.querySelectorAll('.admin-btn-delete');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(event) {
            if (!confirm('Are you sure you want to delete this item? This action cannot be undone.')) {
                event.preventDefault();
            }
        });
    });
    
    // Simple data table search functionality
    const searchInputs = document.querySelectorAll('.table-search');
    searchInputs.forEach(function(input) {
        input.addEventListener('keyup', function() {
            const searchValue = this.value.toLowerCase();
            const table = this.closest('.admin-card').querySelector('.data-table');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(function(row) {
                const text = row.textContent.toLowerCase();
                if (text.indexOf(searchValue) > -1) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
    
    // Simple printable view
    const printButtons = document.querySelectorAll('.print-button');
    printButtons.forEach(function(button) {
        button.addEventListener('click', function() {
            window.print();
        });
    });
});

// Function to preview image before upload
function previewImage(input, previewId) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById(previewId);
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Function to format currency
function formatCurrency(amount) {
    return '$' + parseFloat(amount).toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
}

// Function to create chart using Chart.js (if available)
function createChart(canvasId, type, labels, data, options = {}) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    if (typeof Chart !== 'undefined') {
        new Chart(canvas, {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    label: options.label || '',
                    data: data,
                    backgroundColor: options.backgroundColor || 'rgba(54, 162, 235, 0.2)',
                    borderColor: options.borderColor || 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: options
        });
    }
}