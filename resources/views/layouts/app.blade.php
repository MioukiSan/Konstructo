<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <!-- ========================================== -->
    <!-- BASIC META TAGS                           -->
    <!-- ========================================== -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Konstructo — Ligao City Engineering Office online building permit application and tracking portal.')">
    <title>@yield('title', 'Konstructo')</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">

        <style>
        /* Apply Poppins globally */
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        /* Or more specifically */
        body {
            font-family: 'Poppins', sans-serif;
        }
    </style>
    
    <!-- ========================================== -->
    <!-- GOOGLE FONTS - Poppins                     -->
    <!-- ========================================== -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- ========================================== -->
    <!-- VITE - For Laravel Vite                     -->
    <!-- ========================================== -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    @stack('styles')
</head>
<body class="font-sans antialiased bg-gray-50">
    <!-- Main Content -->
    <main>
        @yield('content')
    </main>
    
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

        // Check for pending surveys (only for applicants)
        @auth
            @if(auth()->user()->role === 'applicant')
                setTimeout(checkPendingSurveys, 3000); // Delay to ensure everything is loaded
            @endif
        @endauth

        // Function to check for pending surveys
        async function checkPendingSurveys() {
            try {
                const response = await fetch('/applicant/survey/pending', {
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (response.ok) {
                    const data = await response.json();
                    if (data.success && data.pending_surveys && data.pending_surveys.length > 0) {
                        // Show survey modal for the first pending survey
                        const firstSurvey = data.pending_surveys[0];
                        if (window.showSurveyModal) {
                            window.showSurveyModal(firstSurvey.id, firstSurvey.service_availed);
                        }
                    }
                }
            } catch (error) {
                console.error('Error checking pending surveys:', error);
            }
        }

        // Listen for logout events from AJAX requests
        window.addEventListener('user-logout', function() {
            clearApplicationStorage();
        });

        // Optional: Listen for storage events to sync logout across tabs
        window.addEventListener('storage', function(e) {
            if (e.key === 'konstructo_logout') {
                clearApplicationStorage();
                window.location.href = '/';
            }
        });

        // Function to handle logout with storage clearing (for AJAX logout)
        window.handleLogout = async function() {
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
                    
                    // Dispatch custom event for other listeners
                    window.dispatchEvent(new Event('user-logout'));
                    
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
    
    @stack('scripts')
</body>
</html>