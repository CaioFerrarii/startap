// ======================
// MAIN JAVASCRIPT FILE
// ======================

document.addEventListener('DOMContentLoaded', function() {
    initializeSidebar();
    initializeTooltips();
    initializeModals();
    initializeFormValidation();
    initializeMasks();
    initializeSearch();
    initializeNotifications();
    initializeTheme();
});

// ======================
// SIDEBAR FUNCTIONALITY
// ======================

function initializeSidebar() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const overlay = document.getElementById('overlay');
    const mainContent = document.getElementById('mainContent');

    // Toggle sidebar on desktop
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            
            // Save state
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });
    }

    // Toggle sidebar on mobile
    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
            document.body.style.overflow = sidebar.classList.contains('active') ? 'hidden' : '';
        });
    }

    // Close sidebar when clicking overlay
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }

    // Restore sidebar state
    const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (sidebarCollapsed) {
        sidebar.classList.add('collapsed');
        if (mainContent) mainContent.classList.add('expanded');
    }

    // Close mobile menu on window resize
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('active');
            if (overlay) overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    });
}

// ======================
// TOOLTIP FUNCTIONALITY
// ======================

function initializeTooltips() {
    const tooltipElements = document.querySelectorAll('[title]');
    
    tooltipElements.forEach(element => {
        const title = element.getAttribute('title');
        if (!title) return;

        // Remove default title to prevent browser tooltip
        element.removeAttribute('title');
        element.setAttribute('data-tooltip', title);

        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
        element.addEventListener('focus', showTooltip);
        element.addEventListener('blur', hideTooltip);
    });
}

function showTooltip(event) {
    const element = event.target;
    const tooltipText = element.getAttribute('data-tooltip');
    
    if (!tooltipText) return;

    const tooltip = document.createElement('div');
    tooltip.className = 'custom-tooltip';
    tooltip.textContent = tooltipText;
    tooltip.id = 'custom-tooltip';

    document.body.appendChild(tooltip);

    const rect = element.getBoundingClientRect();
    const tooltipRect = tooltip.getBoundingClientRect();

    tooltip.style.left = rect.left + (rect.width / 2) - (tooltipRect.width / 2) + 'px';
    tooltip.style.top = rect.top - tooltipRect.height - 8 + 'px';

    // Add CSS for tooltip if not exists
    if (!document.getElementById('tooltip-styles')) {
        const style = document.createElement('style');
        style.id = 'tooltip-styles';
        style.textContent = `
            .custom-tooltip {
                position: fixed;
                background: #1f2937;
                color: white;
                padding: 0.5rem 0.75rem;
                border-radius: 6px;
                font-size: 0.85rem;
                z-index: 9999;
                pointer-events: none;
                opacity: 0;
                transition: opacity 0.2s ease;
                white-space: nowrap;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            }
            .custom-tooltip::after {
                content: '';
                position: absolute;
                top: 100%;
                left: 50%;
                transform: translateX(-50%);
                border: 4px solid transparent;
                border-top-color: #1f2937;
            }
        `;
        document.head.appendChild(style);
    }

    setTimeout(() => {
        tooltip.style.opacity = '1';
    }, 10);
}

function hideTooltip() {
    const tooltip = document.getElementById('custom-tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}

// ======================
// MODAL FUNCTIONALITY
// ======================

function initializeModals() {
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
            document.body.style.overflow = '';
        }
    });

    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            const visibleModal = document.querySelector('.modal[style*="block"]');
            if (visibleModal) {
                visibleModal.style.display = 'none';
                document.body.style.overflow = '';
            }
        }
    });

    // Initialize modal triggers
    const modalTriggers = document.querySelectorAll('[data-modal]');
    modalTriggers.forEach(trigger => {
        trigger.addEventListener('click', function(event) {
            event.preventDefault();
            const modalId = this.getAttribute('data-modal');
            const modal = document.getElementById(modalId);
            
            if (modal) {
                modal.style.display = 'block';
                document.body.style.overflow = 'hidden';
                
                // Focus first input
                const firstInput = modal.querySelector('input, textarea, select');
                if (firstInput) {
                    setTimeout(() => firstInput.focus(), 100);
                }
            }
        });
    });

    // Initialize modal close buttons
    const modalCloseButtons = document.querySelectorAll('.modal-close, [data-dismiss="modal"]');
    modalCloseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    });
}

// ======================
// FORM VALIDATION
// ======================

function initializeFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!validateForm(this)) {
                event.preventDefault();
                showToast('Por favor, corrija os erros no formulário.', 'error');
            }
        });
    });

    // Real-time validation
    const inputs = document.querySelectorAll('input, textarea, select');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            validateField(this);
        });

        input.addEventListener('input', function() {
            if (this.classList.contains('is-invalid')) {
                validateField(this);
            }
        });
    });
}

function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    
    inputs.forEach(input => {
        if (!validateField(input)) {
            isValid = false;
        }
    });
    
    return isValid;
}

function validateField(field) {
    const value = field.value.trim();
    const fieldType = field.type;
    const fieldName = field.name;
    
    // Remove previous validation
    field.classList.remove('is-invalid', 'is-valid');
    removeFieldError(field);
    
    let isValid = true;
    let errorMessage = '';
    
    // Required validation
    if (field.hasAttribute('required') && !value) {
        isValid = false;
        errorMessage = 'Este campo é obrigatório.';
    }
    
    // Email validation
    if (fieldType === 'email' && value) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(value)) {
            isValid = false;
            errorMessage = 'Digite um email válido.';
        }
    }
    
    // CPF validation
    if (fieldName === 'cpf' && value) {
        if (!validarCPF(value.replace(/\D/g, ''))) {
            isValid = false;
            errorMessage = 'CPF inválido.';
        }
    }
    
    // Phone validation
    if ((fieldName === 'telefone' || fieldName === 'celular') && value) {
        const phoneRegex = /^\(\d{2}\)\s\d{4,5}-\d{4}$/;
        if (!phoneRegex.test(value)) {
            isValid = false;
            errorMessage = 'Formato de telefone inválido.';
        }
    }
    
    // CEP validation
    if (fieldName === 'cep' && value) {
        const cepRegex = /^\d{5}-\d{3}$/;
        if (!cepRegex.test(value)) {
            isValid = false;
            errorMessage = 'CEP inválido.';
        }
    }
    
    // Password strength (if applicable)
    if (fieldType === 'password' && fieldName === 'senha' && value) {
        if (value.length < 6) {
            isValid = false;
            errorMessage = 'A senha deve ter pelo menos 6 caracteres.';
        }
    }
    
    // Confirm password
    if (fieldName === 'confirmar_senha' && value) {
        const passwordField = document.querySelector('input[name="senha"]');
        if (passwordField && value !== passwordField.value) {
            isValid = false;
            errorMessage = 'As senhas não coincidem.';
        }
    }
    
    // Apply validation result
    if (isValid) {
        field.classList.add('is-valid');
    } else {
        field.classList.add('is-invalid');
        showFieldError(field, errorMessage);
    }
    
    return isValid;
}

function showFieldError(field, message) {
    const errorElement = document.createElement('div');
    errorElement.className = 'invalid-feedback';
    errorElement.textContent = message;
    
    const fieldGroup = field.closest('.form-group') || field.closest('.input-group') || field.parentNode;
    fieldGroup.appendChild(errorElement);
    
    // Add CSS for validation if not exists
    if (!document.getElementById('validation-styles')) {
        const style = document.createElement('style');
        style.id = 'validation-styles';
        style.textContent = `
            .is-invalid {
                border-color: #ef4444 !important;
                box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
            }
            .is-valid {
                border-color: #10b981 !important;
                box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1) !important;
            }
            .invalid-feedback {
                color: #ef4444;
                font-size: 0.85rem;
                margin-top: 0.25rem;
                display: block;
            }
        `;
        document.head.appendChild(style);
    }
}

function removeFieldError(field) {
    const fieldGroup = field.closest('.form-group') || field.closest('.input-group') || field.parentNode;
    const errorElement = fieldGroup.querySelector('.invalid-feedback');
    if (errorElement) {
        errorElement.remove();
    }
}

// ======================
// INPUT MASKS
// ======================

function initializeMasks() {
    // CPF mask
    const cpfInputs = document.querySelectorAll('input[name="cpf"]');
    cpfInputs.forEach(input => {
        input.addEventListener('input', function() {
            this.value = maskCPF(this.value);
        });
    });
    
    // Phone masks
    const phoneInputs = document.querySelectorAll('input[name="telefone"], input[name="celular"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', function() {
            this.value = maskPhone(this.value);
        });
    });
    
    // CEP mask
    const cepInputs = document.querySelectorAll('input[name="cep"]');
    cepInputs.forEach(input => {
        input.addEventListener('input', function() {
            this.value = maskCEP(this.value);
        });
        
        // Auto-complete address
        input.addEventListener('blur', function() {
            if (this.value.replace(/\D/g, '').length === 8) {
                buscarCEP(this.value);
            }
        });
    });
    
    // Money mask
    const moneyInputs = document.querySelectorAll('input[name="renda_mensal"], .money');
    moneyInputs.forEach(input => {
        input.addEventListener('input', function() {
            this.value = maskMoney(this.value);
        });
    });
}

function maskCPF(value) {
    value = value.replace(/\D/g, '');
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d)/, '$1.$2');
    value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    return value;
}

function maskPhone(value) {
    value = value.replace(/\D/g, '');
    if (value.length <= 10) {
        value = value.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
    } else {
        value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
    }
    return value;
}

function maskCEP(value) {
    value = value.replace(/\D/g, '');
    value = value.replace(/(\d{5})(\d{3})/, '$1-$2');
    return value;
}

function maskMoney(value) {
    value = value.replace(/\D/g, '');
    value = (value / 100).toLocaleString('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    });
    return value;
}

// ======================
// CPF VALIDATION
// ======================

function validarCPF(cpf) {
    if (typeof cpf !== 'string') return false;
    cpf = cpf.replace(/\D/g, '');
    
    if (cpf.length !== 11) return false;
    if (/^(\d)\1+$/.test(cpf)) return false;
    
    let sum = 0;
    for (let i = 0; i < 9; i++) {
        sum += parseInt(cpf.charAt(i)) * (10 - i);
    }
    let remainder = (sum * 10) % 11;
    if (remainder === 10 || remainder === 11) remainder = 0;
    if (remainder !== parseInt(cpf.charAt(9))) return false;
    
    sum = 0;
    for (let i = 0; i < 10; i++) {
        sum += parseInt(cpf.charAt(i)) * (11 - i);
    }
    remainder = (sum * 10) % 11;
    if (remainder === 10 || remainder === 11) remainder = 0;
    if (remainder !== parseInt(cpf.charAt(10))) return false;
    
    return true;
}

// ======================
// CEP LOOKUP
// ======================

function buscarCEP(cep) {
    const cleanCEP = cep.replace(/\D/g, '');
    
    if (cleanCEP.length !== 8) return;
    
    const loading = showLoading('Buscando endereço...');
    
    fetch(`https://viacep.com.br/ws/${cleanCEP}/json/`)
        .then(response => response.json())
        .then(data => {
            hideLoading(loading);
            
            if (data.erro) {
                showToast('CEP não encontrado.', 'warning');
                return;
            }
            
            // Fill address fields
            const enderecoInput = document.querySelector('input[name="endereco"]');
            const bairroInput = document.querySelector('input[name="bairro"]');
            const cidadeInput = document.querySelector('input[name="cidade"]');
            const estadoInput = document.querySelector('select[name="estado"]');
            
            if (enderecoInput && data.logradouro) {
                enderecoInput.value = data.logradouro;
                enderecoInput.focus();
            }
            if (bairroInput && data.bairro) {
                bairroInput.value = data.bairro;
            }
            if (cidadeInput && data.localidade) {
                cidadeInput.value = data.localidade;
            }
            if (estadoInput && data.uf) {
                estadoInput.value = data.uf;
            }
            
            showToast('Endereço preenchido automaticamente!', 'success');
        })
        .catch(error => {
            hideLoading(loading);
            showToast('Erro ao buscar CEP.', 'error');
            console.error('Erro na busca do CEP:', error);
        });
}

// ======================
// SEARCH FUNCTIONALITY
// ======================

function initializeSearch() {
    const searchInputs = document.querySelectorAll('.search-input, input[name="busca"]');
    
    searchInputs.forEach(input => {
        let timeout;
        
        input.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                performSearch(searchTerm);
            }, 300);
        });
    });
}

function performSearch(searchTerm) {
    const searchableItems = document.querySelectorAll('.client-card, .searchable-item');
    let visibleCount = 0;
    
    searchableItems.forEach(item => {
        const text = item.textContent.toLowerCase();
        const isVisible = !searchTerm || text.includes(searchTerm);
        
        item.style.display = isVisible ? '' : 'none';
        if (isVisible) visibleCount++;
    });
    
    // Update results count
    const resultsCounter = document.querySelector('.search-results-count');
    if (resultsCounter) {
        resultsCounter.textContent = `${visibleCount} resultado(s) encontrado(s)`;
    }
    
    // Show no results message
    const noResults = document.querySelector('.no-results');
    if (noResults) {
        noResults.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

// ======================
// NOTIFICATIONS
// ======================

function initializeNotifications() {
    // Mark notifications as read
    const notificationItems = document.querySelectorAll('.notification-item');
    notificationItems.forEach(item => {
        item.addEventListener('click', function() {
            this.classList.add('read');
            updateNotificationBadge();
        });
    });
    
    // Auto-hide alerts
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            hideElement(alert);
        }, 5000);
    });
}

function updateNotificationBadge() {
    const unreadCount = document.querySelectorAll('.notification-item:not(.read)').length;
    const badge = document.querySelector('.notification-badge');
    
    if (badge) {
        if (unreadCount > 0) {
            badge.textContent = unreadCount;
            badge.style.display = '';
        } else {
            badge.style.display = 'none';
        }
    }
}

// ======================
// THEME FUNCTIONALITY
// ======================

function initializeTheme() {
    // Load saved theme
    const savedTheme = localStorage.getItem('theme') || 'light';
    applyTheme(savedTheme);
    
    // Theme toggle
    const themeToggle = document.querySelector('.theme-toggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            applyTheme(newTheme);
            localStorage.setItem('theme', newTheme);
        });
    }
}

function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    
    // Update theme toggle icon
    const themeToggle = document.querySelector('.theme-toggle i');
    if (themeToggle) {
        themeToggle.className = theme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
    }
}

// ======================
// UTILITY FUNCTIONS
// ======================

function showToast(message, type = 'info', duration = 3000) {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <i class="fas fa-${getToastIcon(type)}"></i>
        <span>${message}</span>
        <button type="button" onclick="this.parentElement.remove()">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    
    container.appendChild(toast);
    
    // Auto remove
    setTimeout(() => {
        hideElement(toast, () => toast.remove());
    }, duration);
}

function getToastIcon(type) {
    switch (type) {
        case 'success': return 'check-circle';
        case 'error': return 'exclamation-circle';
        case 'warning': return 'exclamation-triangle';
        case 'info': return 'info-circle';
        default: return 'info-circle';
    }
}

function showLoading(message = 'Carregando...') {
    const loading = document.createElement('div');
    loading.className = 'loading-overlay';
    loading.innerHTML = `
        <div class="loading-content">
            <i class="fas fa-spinner fa-spin"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(loading);
    
    // Add CSS if not exists
    if (!document.getElementById('loading-styles')) {
        const style = document.createElement('style');
        style.id = 'loading-styles';
        style.textContent = `
            .loading-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.5);
                z-index: 9999;
                display: flex;
                align-items: center;
                justify-content: center;
                animation: fadeIn 0.2s ease;
            }
            .loading-content {
                background: white;
                padding: 2rem;
                border-radius: 10px;
                text-align: center;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            }
            .loading-content i {
                font-size: 2rem;
                color: #4f46e5;
                margin-bottom: 1rem;
            }
            .loading-content span {
                color: #374151;
                font-weight: 500;
            }
        `;
        document.head.appendChild(style);
    }
    
    return loading;
}

function hideLoading(loading) {
    if (loading) {
        hideElement(loading, () => loading.remove());
    }
}

function hideElement(element, callback) {
    element.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
    element.style.opacity = '0';
    element.style.transform = 'translateY(-10px)';
    
    setTimeout(() => {
        if (callback) callback();
    }, 300);
}

function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('Copiado para a área de transferência!', 'success');
        }).catch(() => {
            fallbackCopyText(text);
        });
    } else {
        fallbackCopyText(text);
    }
}

function fallbackCopyText(text) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.position = 'fixed';
    textArea.style.left = '-999999px';
    textArea.style.top = '-999999px';
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        document.execCommand('copy');
        showToast('Copiado para a área de transferência!', 'success');
    } catch (err) {
        showToast('Erro ao copiar texto.', 'error');
    }
    
    document.body.removeChild(textArea);
}

function debounce(func, wait, immediate) {
    let timeout;
    return function executedFunction() {
        const context = this;
        const args = arguments;
        const later = function() {
            timeout = null;
            if (!immediate) func.apply(context, args);
        };
        const callNow = immediate && !timeout;
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
        if (callNow) func.apply(context, args);
    };
}

function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    };
}

function formatCurrency(value) {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value);
}

function formatDate(date, options = {}) {
    const defaultOptions = {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    };
    
    return new Intl.DateTimeFormat('pt-BR', { ...defaultOptions, ...options }).format(new Date(date));
}

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function isValidPhone(phone) {
    const re = /^\(\d{2}\)\s\d{4,5}-\d{4}$/;
    return re.test(phone);
}

// ======================
// KEYBOARD SHORTCUTS
// ======================

document.addEventListener('keydown', function(event) {
    // Ctrl/Cmd + S to save forms
    if ((event.ctrlKey || event.metaKey) && event.key === 's') {
        event.preventDefault();
        const submitBtn = document.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.click();
            showToast('Formulário salvo!', 'success');
        }
    }
    
    // Ctrl/Cmd + K to focus search
    if ((event.ctrlKey || event.metaKey) && event.key === 'k') {
        event.preventDefault();
        const searchInput = document.querySelector('input[name="busca"], .search-input');
        if (searchInput) {
            searchInput.focus();
        }
    }
    
    // Escape to close modals/overlays
    if (event.key === 'Escape') {
        const modal = document.querySelector('.modal[style*="block"]');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
        
        const overlay = document.querySelector('.overlay.active');
        if (overlay) {
            overlay.click();
        }
    }
});

// ======================
// PERFORMANCE OPTIMIZATION
// ======================

// Lazy load images
function initializeLazyLoading() {
    const images = document.querySelectorAll('img[data-src]');
    
    if ('IntersectionObserver' in window) {
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    observer.unobserve(img);
                }
            });
        });
        
        images.forEach(img => imageObserver.observe(img));
    } else {
        // Fallback for older browsers
        images.forEach(img => {
            img.src = img.dataset.src;
            img.classList.remove('lazy');
        });
    }
}

// Initialize lazy loading when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeLazyLoading);
} else {
    initializeLazyLoading();
}

// ======================
// ERROR HANDLING
// ======================

window.addEventListener('error', function(event) {
    console.error('JavaScript Error:', event.error);
    
    // Don't show toast for every error in production
    if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
        showToast('Erro JavaScript detectado. Verifique o console.', 'error');
    }
});

window.addEventListener('unhandledrejection', function(event) {
    console.error('Promise rejection:', event.reason);
    
    if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
        showToast('Erro de Promise detectado. Verifique o console.', 'error');
    }
});

// ======================
// EXPORT FUNCTIONS FOR GLOBAL USE
// ======================

window.AppUtils = {
    showToast,
    showLoading,
    hideLoading,
    copyToClipboard,
    validateField,
    formatCurrency,
    formatDate,
    isValidEmail,
    isValidPhone,
    validarCPF,
    debounce,
    throttle
};

// ======================
// INITIALIZATION COMPLETE
// ======================

console.log('🚀 StartUp CRM JavaScript initialized successfully!');


/* End of script.js */