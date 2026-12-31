<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <!-- ========================================== -->
    <!-- BASIC META TAGS                           -->
    <!-- ========================================== -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Konstructo')</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">

    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }

        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
        }
        
        /* Custom scrollbar styling */
        .main-content {
            scrollbar-width: thin;
            scrollbar-color: #40798C #f1f1f1;
        }

        .main-content::-webkit-scrollbar {
            width: 8px;
        }
        
        .main-content::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        .main-content::-webkit-scrollbar-thumb {
            background: #40798C;
            border-radius: 4px;
        }
        
        .main-content::-webkit-scrollbar-thumb:hover {
            background: #1F363D;
        }

        /* Sidebar margin classes for main content */
        .sidebar-margin {
            margin-left: 0; /* No margin on mobile */
        }

        @media (min-width: 768px) {
            .sidebar-margin {
                margin-left: 5rem; /* w-20 = 5rem (80px) on desktop */
            }
        }

        /* Sidebar hover expansion */
        .sidebar-hover {
            transition: width 200ms cubic-bezier(0.23, 1, 0.32, 1);
        }

        /* Sidebar text visibility */
        .sidebar-text {
            opacity: 1; /* default for mobile */
        }

        @media (min-width: 768px) {
            .sidebar-text {
                opacity: 0;
            }
        }

        /* Desktop hover expansion gated behind hover capability */
        @media (min-width: 768px) and (hover: hover) and (pointer: fine) {
            .sidebar-hover:hover {
                width: 16rem; /* w-64 = 16rem (256px) */
            }

            .sidebar-hover:hover .sidebar-text {
                opacity: 1;
            }

            .sidebar-hover:hover ~ #main-content-wrapper {
                margin-left: 16rem; /* w-64 = 16rem (256px) */
            }
        }

        /* Smooth transition for margin */
        #main-content-wrapper {
            transition: margin-left 200ms cubic-bezier(0.23, 1, 0.32, 1);
        }

        @media (prefers-reduced-motion: reduce) {
            .sidebar-hover,
            #main-content-wrapper {
                transition: none;
            }
        }
    </style>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Laravel Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>

<body class="font-sans antialiased bg-gray-50 flex min-h-screen overflow-hidden">
    <!-- Sidebar Component -->
    <x-sidebar />

    <!-- Main Content Area - Flex column with header and scrollable content -->
    <div id="main-content-wrapper" class="flex-1 flex flex-col overflow-hidden sidebar-margin">
        <!-- Welcome Header Component -->
        <x-welcome-header :name="Auth::user()->first_name ?? 'Guest'" :role="Auth::user()->role ?? 'User'" />
        
        <!-- Scrollable Content Area -->
        <main class="flex-1 overflow-y-auto main-content p-6">
            @yield('content')
        </main>
    </div>

    <!-- Initialize Lucide Icons and Storage Management -->
    <script>
        // Clear all application storage
        function clearApplicationStorage() {
            // Session storage items
            sessionStorage.removeItem('konstructo_current_app_number');
            sessionStorage.removeItem('konstructo_just_generated');
            
            // Local storage items
            localStorage.removeItem('konstructo_app_number');
            localStorage.removeItem('konstructo_last_app_number');
            localStorage.removeItem('konstructo_last_app_timestamp');
            
            console.log('Application storage cleared');
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Check for clear_storage flag from server - using Laravel's json directive
            let shouldClearStorage = {{ session('clear_storage') ? 'true' : 'false' }};
            
            if (shouldClearStorage) {
                clearApplicationStorage();
                console.log('Storage cleared on logout (session flash)');
            }
            
            // Check for clear_storage in URL parameter (optional)
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('clear_storage') === 'true') {
                clearApplicationStorage();
                // Remove the parameter from URL without refreshing
                const url = new URL(window.location);
                url.searchParams.delete('clear_storage');
                window.history.replaceState({}, '', url);
            }
        });

        // Listen for storage events to sync logout across tabs
        window.addEventListener('storage', function(e) {
            if (e.key === 'konstructo_logout') {
                clearApplicationStorage();
                window.location.href = '/';
            }
        });

        // Function to handle AJAX logout with storage clearing (alternative method)
        window.handleAjaxLogout = async function() {
            try {
                const response = await fetch('/logout', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (response.ok) {
                    // Clear storage
                    clearApplicationStorage();
                    
                    // Set a flag in localStorage to notify other tabs
                    localStorage.setItem('konstructo_logout', Date.now().toString());
                    
                    // Redirect to Hub logout or home page
                    window.location.href = data.redirect_url || '/';
                } else {
                    console.error('Logout failed');
                }
            } catch (error) {
                console.error('Logout error:', error);
                // Fallback redirect
                window.location.href = '/';
            }
        };
    </script>

    @include('partials.survey-modal')

    <script>
        // Check for pending surveys on page load
        document.addEventListener('DOMContentLoaded', async function() {
            @auth
                @if(auth()->user()->role === 'applicant')
                // Wait for Alpine to be ready
                function checkAlpineAndProceed() {
                    if (window.Alpine && window.showSurveyModal) {
                        proceedWithSurveyCheck();
                    } else {
                        setTimeout(checkAlpineAndProceed, 100);
                    }
                }
                
                async function proceedWithSurveyCheck() {
                    try {
                        const response = await fetch('/applicant/survey/pending', {
                            method: 'GET',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json'
                            }
                        });
                        
                        if (response.ok) {
                            const data = await response.json();
                            if (data.success && data.pending_surveys && data.pending_surveys.length > 0) {
                                // Show survey modal for the first pending application
                                const firstPending = data.pending_surveys[0];
                                if (window.showSurveyModal) {
                                    window.showSurveyModal(firstPending.id, firstPending.service_availed || '');
                                }
                            }
                        }
                    } catch (error) {
                        console.error('Error checking for pending surveys:', error);
                    }
                }
                
                checkAlpineAndProceed();
                @endif
            @endauth
        });
    </script>

    @stack('scripts')
</body>
</html>