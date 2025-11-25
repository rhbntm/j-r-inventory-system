{{-- Only show on desktop (lg and above) --}}
<div class="hidden lg:block">
    <button 
        style="--c-300: var(--gray-300); --c-400: var(--gray-400); --c-500: var(--gray-500); --c-600: var(--gray-600);"
        class="fi-icon-btn relative flex items-center justify-center rounded-lg outline-none transition duration-75 focus-visible:ring-2 -m-1.5 h-9 w-9 text-gray-400 hover:text-gray-500 focus-visible:ring-primary-600 dark:text-gray-500 dark:hover:text-gray-400 dark:focus-visible:ring-primary-500 fi-color-gray"
        title="Toggle sidebar"
        type="button"
        onclick="toggleSidebar()"
        id="desktop-sidebar-toggle"
    >
        <span class="sr-only">Toggle sidebar</span>
        <svg class="fi-icon-btn-icon h-6 w-6 transition-transform duration-200" 
             id="toggle-icon"
             xmlns="http://www.w3.org/2000/svg" 
             fill="none" 
             viewBox="0 0 24 24" 
             stroke-width="1.5" 
             stroke="currentColor" 
             aria-hidden="true"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 4.5l7.5 7.5-7.5 7.5m-6-15l7.5 7.5-7.5 7.5"></path>
        </svg>
    </button>
</div>

<script>
    // Initialize immediately to prevent flash
    (function() {
        const sidebarCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
        
        if (sidebarCollapsed) {
            // Add class immediately before page renders
            const style = document.createElement('style');
            style.id = 'sidebar-preload-style';
            style.textContent = `
                .fi-sidebar { width: 80px !important; min-width: 80px !important; }
                .fi-main { margin-left: 80px !important; }
            `;
            document.head.appendChild(style);
        }
    })();
    
    let sidebarCollapsed = localStorage.getItem('sidebar-collapsed') === 'true';
    
    function toggleSidebar() {
        sidebarCollapsed = !sidebarCollapsed;
        localStorage.setItem('sidebar-collapsed', sidebarCollapsed);
        applySidebarState();
    }
    
    function applySidebarState() {
        const sidebar = document.querySelector('.fi-sidebar');
        const main = document.querySelector('.fi-main');
        const icon = document.getElementById('toggle-icon');
        
        if (!sidebar) return;
        
        // Remove preload style if it exists
        const preloadStyle = document.getElementById('sidebar-preload-style');
        if (preloadStyle) {
            preloadStyle.remove();
        }
        
        if (sidebarCollapsed) {
            // Minimize sidebar - show icons only
            sidebar.classList.add('sidebar-minimized');
            
            // Adjust main content margin for minimized sidebar (80px width)
            if (main) {
                main.style.marginLeft = '80px';
            }
            
            // Rotate icon to point right
            if (icon) {
                icon.style.transform = 'rotate(0deg)';
            }
        } else {
            // Expand sidebar - show full width
            sidebar.classList.remove('sidebar-minimized');
            
            // Reset main content margin
            if (main) {
                main.style.marginLeft = '';
            }
            
            // Rotate icon to point left
            if (icon) {
                icon.style.transform = 'rotate(180deg)';
            }
        }
    }
    
    // Apply state immediately on page load
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', applySidebarState);
    } else {
        applySidebarState();
    }
    
    // Reapply on Livewire navigation
    document.addEventListener('livewire:navigated', applySidebarState);
</script>

<style>
    /* Smooth transitions */
    .fi-sidebar {
        transition: width 0.3s ease-in-out !important;
        overflow: visible !important;
    }
    
    .fi-main {
        transition: margin-left 0.3s ease-in-out !important;
    }
    
    #toggle-icon {
        transition: transform 0.2s ease-in-out;
    }
    
    /* Minimized sidebar styles */
    .fi-sidebar.sidebar-minimized {
        width: 80px !important;
        min-width: 80px !important;
    }
    
    /* Hide text labels when minimized */
    .fi-sidebar.sidebar-minimized .fi-sidebar-item-label,
    .fi-sidebar.sidebar-minimized .fi-sidebar-group-label,
    .fi-sidebar.sidebar-minimized .fi-logo {
        opacity: 0;
        width: 0;
        overflow: hidden;
        transition: opacity 0.2s ease-in-out;
    }
    
    /* Make icons more visible and centered when minimized */
    .fi-sidebar.sidebar-minimized .fi-sidebar-item,
    .fi-sidebar.sidebar-minimized .fi-sidebar-group-items > li > a,
    .fi-sidebar.sidebar-minimized .fi-sidebar-group-items > li > button {
        justify-content: center !important;
        padding-left: 1.25rem !important;
        padding-right: 1.25rem !important;
    }
    
    /* Increase icon size when minimized for better visibility */
    .fi-sidebar.sidebar-minimized .fi-sidebar-item-icon,
    .fi-sidebar.sidebar-minimized svg {
        width: 1.5rem !important;
        height: 1.5rem !important;
        flex-shrink: 0;
    }
    
    /* Show tooltips on hover when minimized */
    .fi-sidebar.sidebar-minimized .fi-sidebar-item {
        position: relative;
    }
    
    .fi-sidebar.sidebar-minimized .fi-sidebar-item:hover::after {
        content: attr(title);
        position: absolute;
        left: 100%;
        top: 50%;
        transform: translateY(-50%);
        margin-left: 0.5rem;
        padding: 0.5rem 0.75rem;
        background: rgb(31 41 55);
        color: white;
        border-radius: 0.375rem;
        white-space: nowrap;
        z-index: 50;
        font-size: 0.875rem;
        box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1);
        pointer-events: none;
    }
    
    /* Dark mode tooltip */
    .dark .fi-sidebar.sidebar-minimized .fi-sidebar-item:hover::after {
        background: rgb(55 65 81);
    }
    
    /* Hide group labels completely when minimized */
    .fi-sidebar.sidebar-minimized .fi-sidebar-group {
        margin-top: 0.5rem;
    }
    
    /* Add separator between groups when minimized */
    .fi-sidebar.sidebar-minimized .fi-sidebar-group:not(:first-child) {
        border-top: 1px solid rgb(229 231 235);
        padding-top: 0.5rem;
    }
    
    .dark .fi-sidebar.sidebar-minimized .fi-sidebar-group:not(:first-child) {
        border-top-color: rgb(55 65 81);
    }
    
    /* Ensure sidebar stays full width on mobile */
    @media (max-width: 1023px) {
        .fi-sidebar.sidebar-minimized {
            width: 100% !important;
            min-width: 100% !important;
        }
        
        .fi-sidebar.sidebar-minimized .fi-sidebar-item-label,
        .fi-sidebar.sidebar-minimized .fi-sidebar-group-label,
        .fi-sidebar.sidebar-minimized .fi-logo {
            opacity: 1 !important;
            width: auto !important;
        }
        
        .fi-main {
            margin-left: 0 !important;
        }
    }
</style>
