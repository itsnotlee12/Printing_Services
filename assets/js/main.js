// Client-side JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // File upload preview
    const fileInput = document.getElementById('file');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const fileName = this.value.split('\\').pop();
            if (fileName) {
                const previewDiv = document.createElement('div');
                previewDiv.className = 'upload-preview';
                previewDiv.innerHTML = `<strong>Selected file:</strong> ${fileName}`;

                // Insert preview after file input
                const parent = this.parentElement;
                if (parent.nextElementSibling && parent.nextElementSibling.className === 'upload-preview') {
                    parent.parentElement.removeChild(parent.nextElementSibling);
                }
                parent.insertAdjacentElement('afterend', previewDiv);
            }
        });
    }

    // Enhanced search functionality for products page
    const searchInput = document.getElementById('search');
    const categorySelect = document.getElementById('category');
    const filterForm = document.querySelector('.filter-form');
    
    if (searchInput && filterForm) {
        // Allow Enter key to submit search
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                filterForm.submit();
            }
        });
        
        // Auto-submit on category change
        if (categorySelect) {
            categorySelect.addEventListener('change', function() {
                filterForm.submit();
            });
        }
        
        // Clear search button functionality
        const clearButton = document.createElement('button');
        clearButton.type = 'button';
        clearButton.innerHTML = '×';
        clearButton.style.cssText = `
            position: absolute; 
            right: 5px; 
            top: 50%; 
            transform: translateY(-50%); 
            background: none; 
            border: none; 
            font-size: 18px; 
            cursor: pointer; 
            color: #999; 
            width: 20px; 
            height: 20px; 
            display: none;
        `;
        
        // Make search input container relative
        const searchContainer = searchInput.parentElement;
        searchContainer.style.position = 'relative';
        searchContainer.appendChild(clearButton);
        
        // Show/hide clear button based on input content
        function toggleClearButton() {
            if (searchInput.value.trim().length > 0) {
                clearButton.style.display = 'block';
            } else {
                clearButton.style.display = 'none';
            }
        }
        
        searchInput.addEventListener('input', toggleClearButton);
        toggleClearButton(); // Check initial state
        
        // Clear search functionality
        clearButton.addEventListener('click', function() {
            searchInput.value = '';
            clearButton.style.display = 'none';
            searchInput.focus();
        });
        
        // Highlight search terms in results (if search was performed)
        const urlParams = new URLSearchParams(window.location.search);
        const searchTerm = urlParams.get('search');
        if (searchTerm && searchTerm.trim().length > 0) {
            highlightSearchTerms(searchTerm.trim());
        }
    }

    // Quantity increment/decrement buttons on product details page
    const quantityInput = document.getElementById('quantity');
    if (quantityInput) {
        // Create increment/decrement buttons
        const decrementBtn = document.createElement('button');
        decrementBtn.type = 'button';
        decrementBtn.textContent = '-';
        decrementBtn.style.cssText = 'padding: 0 8px; background: #f4f4f4; border: 1px solid #ddd; cursor: pointer;';
        
        const incrementBtn = document.createElement('button');
        incrementBtn.type = 'button';
        incrementBtn.textContent = '+';
        incrementBtn.style.cssText = 'padding: 0 8px; background: #f4f4f4; border: 1px solid #ddd; cursor: pointer;';
        
        // Insert buttons around quantity input
        quantityInput.parentNode.insertBefore(decrementBtn, quantityInput);
        quantityInput.parentNode.insertBefore(incrementBtn, quantityInput.nextSibling);
        
        // Add functionality to buttons
        decrementBtn.addEventListener('click', function() {
            if (quantityInput.value > 1) {
                quantityInput.value = parseInt(quantityInput.value) - 1;
            }
        });
        
        incrementBtn.addEventListener('click', function() {
            quantityInput.value = parseInt(quantityInput.value) + 1;
        });
    }

    // Checkout form enhancements
    const checkoutForm = document.getElementById('checkout-form');
    const pickupDateSelect = document.getElementById('pickup_date');
    const pickupTimeSelect = document.getElementById('pickup_time');
    
    if (checkoutForm) {
        // Form validation
        checkoutForm.addEventListener('submit', function(e) {
            const requiredFields = ['first_name', 'last_name', 'email', 'phone', 'pickup_date', 'pickup_time'];
            let isValid = true;
            
            requiredFields.forEach(function(fieldName) {
                const field = document.getElementById(fieldName);
                if (field && !field.value.trim()) {
                    field.style.borderColor = '#dc3545';
                    field.style.backgroundColor = '#ffe6e6';
                    isValid = false;
                } else if (field) {
                    field.style.borderColor = '#28a745';
                    field.style.backgroundColor = '#e8f5e8';
                }
            });
            
            // Email validation
            const emailField = document.getElementById('email');
            if (emailField && emailField.value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(emailField.value)) {
                    emailField.style.borderColor = '#dc3545';
                    emailField.style.backgroundColor = '#ffe6e6';
                    isValid = false;
                }
            }
            
            // Phone validation (basic)
            const phoneField = document.getElementById('phone');
            if (phoneField && phoneField.value) {
                const phoneRegex = /^[\d\s\-\+\(\)]+$/;
                if (!phoneRegex.test(phoneField.value) || phoneField.value.length < 10) {
                    phoneField.style.borderColor = '#dc3545';
                    phoneField.style.backgroundColor = '#ffe6e6';
                    isValid = false;
                }
            }
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields correctly.');
                // Scroll to first invalid field
                const firstInvalid = document.querySelector('input[style*="border-color: rgb(220, 53, 69)"], select[style*="border-color: rgb(220, 53, 69)"]');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus();
                }
            }
        });
        
        // Reset field styling on input
        const formFields = checkoutForm.querySelectorAll('input, select, textarea');
        formFields.forEach(function(field) {
            field.addEventListener('input', function() {
                this.style.borderColor = '#ced4da';
                this.style.backgroundColor = 'white';
            });
        });
        
        // Pickup date change handler - disable past dates
        if (pickupDateSelect) {
            pickupDateSelect.addEventListener('change', function() {
                const selectedDate = new Date(this.value);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (selectedDate < today) {
                    alert('Please select a future date for pickup.');
                    this.value = '';
                }
            });
        }
        
        // Add loading state to submit button
        const submitBtn = document.querySelector('button[type="submit"][form="checkout-form"]');
        if (submitBtn) {
            checkoutForm.addEventListener('submit', function() {
                submitBtn.innerHTML = 'Processing Order...';
                submitBtn.disabled = true;
                submitBtn.style.opacity = '0.7';
            });
        }
    }

    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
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
});

// Function to highlight search terms in product results
function highlightSearchTerms(searchTerm) {
    const productCards = document.querySelectorAll('.product-card');
    const searchWords = searchTerm.toLowerCase().split(' ').filter(word => word.length > 0);
    
    productCards.forEach(card => {
        const title = card.querySelector('h3');
        const description = card.querySelector('p:not(.price)');
        
        if (title) highlightInElement(title, searchWords);
        if (description) highlightInElement(description, searchWords);
    });
}

function highlightInElement(element, searchWords) {
    let html = element.innerHTML;
    
    searchWords.forEach(word => {
        const regex = new RegExp(`(${escapeRegExp(word)})`, 'gi');
        html = html.replace(regex, '<mark style="background-color: yellow; padding: 1px 2px;">$1</mark>');
    });
    
    element.innerHTML = html;
}

function escapeRegExp(string) {
    return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

// Enhanced pickup date and time validation
if (pickupDateSelect && pickupTimeSelect) {
    function validatePickupDateTime() {
        const selectedDate = pickupDateSelect.value;
        const selectedTime = pickupTimeSelect.value;
        
        if (selectedDate && selectedTime) {
            const pickupDateTime = new Date(selectedDate + 'T' + selectedTime);
            const now = new Date();
            const minPickupTime = new Date(now.getTime() + (2 * 60 * 60 * 1000)); // 2 hours from now
            
            if (pickupDateTime <= minPickupTime) {
                alert('Please select a pickup time at least 2 hours from now.');
                pickupTimeSelect.value = '';
                return false;
            }
            
            // Check if it's within business hours (9 AM - 6 PM)
            const hour = pickupDateTime.getHours();
            if (hour < 9 || hour >= 18) {
                alert('Pickup time must be between 9:00 AM and 6:00 PM.');
                pickupTimeSelect.value = '';
                return false;
            }
        }
        return true;
    }
    
    pickupDateSelect.addEventListener('change', validatePickupDateTime);
    pickupTimeSelect.addEventListener('change', validatePickupDateTime);
    
    // Add visual feedback for selected date
    pickupDateSelect.addEventListener('change', function() {
        if (this.value) {
            const selectedDate = new Date(this.value);
            const today = new Date();
            const diffTime = selectedDate - today;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            
            let feedback = '';
            if (diffDays === 1) {
                feedback = ' (Tomorrow)';
            } else if (diffDays <= 7) {
                feedback = ` (In ${diffDays} days)`;
            }
            
            // Update the label or add feedback
            const label = document.querySelector('label[for="pickup_date"]');
            if (label) {
                label.innerHTML = 'Pickup Date *' + (feedback ? `<span style="color: #28a745; font-weight: normal;">${feedback}</span>` : '');
            }
        }
    });
}