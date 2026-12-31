@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('content')

<!-- Main Container -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

   <!-- Limit Reached Warning -->
<div id="limit-warning" class="mb-8 hidden">
    <div class="bg-gradient-to-r from-red-500 to-orange-500 text-white p-6 rounded-2xl shadow-lg">
        <div class="flex items-start gap-4">
            <div class="w-12 h-12 bg-white/20 rounded-xl backdrop-blur-sm flex items-center justify-center flex-shrink-0">
                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="flex-1">
                <p class="font-bold text-lg">Daily Application Limit Reached</p>
                <p class="text-white/90 text-sm mb-4">You have reached the maximum limit of 3 applications per day. Your limit will reset at midnight (12:00 AM).</p>
                <a href="/applicant/applications" class="inline-flex items-center px-4 py-2 bg-white text-red-600 rounded-xl hover:bg-white/90 transition font-medium text-sm">
                    Manage Applications
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>
    </div>
</div>

    <!-- Section Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Dashboard</h1>
            <p class="text-gray-500 mt-1">Track your building permit applications and city announcements</p>
        </div>
        <div class="hidden sm:block">
            <span class="text-sm text-gray-400">24/7 Online Services</span>
        </div>
    </div>

    <!-- Application Summary Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="bg-white rounded-2xl shadow-sm p-5 border-l-4 border-[#155386]">
            <p class="text-xs font-medium text-gray-500">Total Applications</p>
            <p class="text-2xl font-bold text-gray-800 mt-1" id="applicant-stat-total">0</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm p-5 border-l-4 border-yellow-500">
            <p class="text-xs font-medium text-gray-500">In Review / Pending</p>
            <p class="text-2xl font-bold text-yellow-600 mt-1" id="applicant-stat-pending">0</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm p-5 border-l-4 border-green-500">
            <p class="text-xs font-medium text-gray-500">Approved / Released</p>
            <p class="text-2xl font-bold text-green-600 mt-1" id="applicant-stat-approved">0</p>
        </div>
        <div class="bg-white rounded-2xl shadow-sm p-5 border-l-4 border-gray-400">
            <p class="text-xs font-medium text-gray-500">Drafts</p>
            <p class="text-2xl font-bold text-gray-700 mt-1" id="applicant-stat-draft">0</p>
        </div>
    </div>

    <!-- Services + Recent Applications & Announcements -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
    <div class="lg:col-span-1">

        <!-- Building Permit Card -->
        <div class="group relative" id="building-permit-card">
            <!-- Limit Badge -->
            <div id="limit-badge" class="absolute -top-3 -right-3 z-10 hidden">
                <span class="bg-red-500 text-white text-xs px-3 py-1.5 rounded-full shadow-lg">Limit Reached</span>
            </div>

            <!-- Card -->
            <div class="bg-white rounded-3xl shadow-lg hover:shadow-2xl transition-all duration-300 overflow-hidden">
                <!-- Top Accent -->
                <div class="h-2 bg-gradient-to-r from-[#155386] to-[#40798C]"></div>
                
                <!-- Card Content -->
                <div class="p-8">
                    <!-- Icon Circle -->
                    <div class="mb-6">
                        <div class="w-20 h-20 bg-gradient-to-br from-[#155386] to-[#40798C] rounded-2xl flex items-center justify-center shadow-lg transform group-hover:rotate-6 transition-transform duration-300">
                            <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                    </div>

                    <!-- Title & Description -->
                    <h3 class="text-2xl font-bold text-gray-800 mb-2">Building Permit</h3>
                    <p class="text-gray-500 text-sm leading-relaxed mb-6">
                        Apply for new building permits, renovations, and construction projects. Fast-track processing available.
                    </p>

                    <!-- Features List -->
                    <ul class="space-y-2 mb-6">
                        <li class="flex items-center gap-2 text-sm text-gray-600">
                            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Online application</span>
                        </li>
                        <li class="flex items-center gap-2 text-sm text-gray-600">
                            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Track progress in real-time</span>
                        </li>
                        <li class="flex items-center gap-2 text-sm text-gray-600">
                            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Digital copy of permit</span>
                        </li>
                    </ul>
                    <!-- Apply Button Container -->
                    <div id="apply-button-container" class="mt-4">
                        <a href="{{ route('applicant.building-permit.preview') }}" id="apply-button">
                            <button class="w-full bg-gray-50 text-[#155386] py-3 rounded-xl hover:bg-[#155386] hover:text-white transition-all duration-300 font-medium border-2 border-[#155386]/20 hover:border-transparent group-hover:shadow-lg">
                                Start Application
                                <svg class="w-4 h-4 inline ml-2 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </a>
                    </div>
                    <!-- Disabled State -->
                    <div id="disabled-apply-message" class="mt-4 hidden">
                        <div class="bg-red-50 rounded-xl p-4 text-center">
                            <p class="text-sm font-medium text-red-800 mb-2">Application limit reached</p>
                            <a href="/applicant/applications" class="inline-block text-sm text-[#155386] hover:underline font-medium">
                                Manage applications →
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Recent Applications + Announcements -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Recent Applications -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-gray-800">Recent Applications</h2>
                <a href="/applicant/applications" class="text-sm text-[#155386] hover:underline font-medium">View All →</a>
            </div>
            <div id="applicant-recent-apps" class="space-y-3">
                <p class="text-sm text-gray-400 text-center py-6">Loading applications...</p>
            </div>
        </div>

        <!-- Announcements -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold text-gray-800">Announcements</h2>
                <span class="text-xs bg-blue-50 text-[#155386] px-2.5 py-1 rounded-full font-medium">City Updates</span>
            </div>
            <div id="applicant-announcements" class="space-y-3">
                <p class="text-sm text-gray-400 text-center py-6">Loading announcements...</p>
            </div>
        </div>
    </div>
    </div>
</div>

<!-- Chatbot -->
<x-chatbot />

<!-- JavaScript -->
<script>
     const MAX_APPLICATIONS_PER_DAY = 3;

    document.addEventListener('DOMContentLoaded', async function() {
        await Promise.all([
            checkDailyApplicationLimit(),
            loadApplicantSummary(),
            loadApplicantRecentApplications(),
            loadApplicantAnnouncements()
        ]);
    });

    async function checkDailyApplicationLimit() {
        try {
            const response = await fetch('/applicant/application/limit-info', {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                const canSubmitToday = data.data.can_submit_today;
                const todaySubmitted = data.data.today_submitted;
                const remaining = data.data.remaining;
                const nextReset = data.data.next_reset;
                
                // Update badge text
                const limitBadge = document.getElementById('limit-badge');
                const limitWarning = document.getElementById('limit-warning');
                const applyBtnContainer = document.getElementById('apply-button-container');
                const disabledMessage = document.getElementById('disabled-apply-message');
                const applyButton = document.getElementById('apply-button');
                
                if (!canSubmitToday) {
                    // Show limit reached UI
                    if (limitBadge) limitBadge.classList.remove('hidden');
                    if (limitWarning) limitWarning.classList.remove('hidden');
                    if (applyBtnContainer) applyBtnContainer.classList.add('hidden');
                    if (disabledMessage) disabledMessage.classList.remove('hidden');
                    
                    // Update warning message
                    const warningMessage = document.querySelector('#limit-warning .text-sm');
                    if (warningMessage) {
                        warningMessage.innerHTML = `You have reached the limit of ${MAX_APPLICATIONS_PER_DAY} application(s) per day. Today's usage: ${todaySubmitted}/${MAX_APPLICATIONS_PER_DAY}. Your limit will reset at midnight (12:00 AM).`;
                    }
                } else {
                    // Show normal UI
                    if (limitBadge) limitBadge.classList.add('hidden');
                    if (limitWarning) limitWarning.classList.add('hidden');
                    if (applyBtnContainer) applyBtnContainer.classList.remove('hidden');
                    if (disabledMessage) disabledMessage.classList.add('hidden');
                    
                    // Optional: Show remaining slots info
                    if (remaining <= 2) {
                        const buttonText = applyButton?.querySelector('button');
                        if (buttonText) {
                            buttonText.innerHTML = `Start Application (${remaining}/${MAX_APPLICATIONS_PER_DAY} left today)`;
                        }
                    }
                }
            }
        } catch (error) {
            console.error('Error checking daily application limit:', error);
        }
    }

    async function loadApplicantSummary() {
        try {
            const response = await fetch('/applicant/applications/stats', {
                headers: { 'Accept': 'application/json' }
            });
            const stats = await response.json();
            const inProgress = (stats.pending || 0) + (stats.under_review || 0) + (stats.document_verification || 0);
            const completed = (stats.approved || 0) + (stats.for_release || 0) + (stats.verified || 0);
            document.getElementById('applicant-stat-total').textContent = stats.total || 0;
            document.getElementById('applicant-stat-pending').textContent = inProgress;
            document.getElementById('applicant-stat-approved').textContent = completed;
            document.getElementById('applicant-stat-draft').textContent = stats.draft || 0;
        } catch (error) {
            console.error('Error loading application stats:', error);
        }
    }

    async function loadApplicantRecentApplications() {
        const container = document.getElementById('applicant-recent-apps');
        if (!container) return;
        try {
            const response = await fetch('/applicant/applications/data', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await response.json();
            const apps = data.applications || [];
            if (apps.length === 0) {
                container.innerHTML = '<p class="text-sm text-gray-500 text-center py-6">No applications yet. Click Start Application to begin.</p>';
                return;
            }
            const statusClasses = {
                'draft': 'bg-gray-100 text-gray-600',
                'pending': 'bg-yellow-100 text-yellow-700',
                'under-review': 'bg-blue-100 text-blue-700',
                'document-verification': 'bg-indigo-100 text-indigo-700',
                'approved': 'bg-green-100 text-green-700',
                'for-release': 'bg-purple-100 text-purple-700',
                'verified': 'bg-emerald-100 text-emerald-700',
                'rejected': 'bg-red-100 text-red-700'
            };
            container.innerHTML = apps.slice(0, 3).map(app => `
                <a href="/applicant/application-details/${app.id}" class="flex items-center justify-between p-3.5 rounded-xl border border-gray-100 hover:bg-gray-50 transition">
                    <div>
                        <p class="text-sm font-semibold text-gray-800">${app.project_title || 'Untitled Project'}</p>
                        <p class="text-xs text-gray-400 font-mono mt-0.5">${app.application_number || 'Pending'}</p>
                    </div>
                    <span class="text-xs px-2.5 py-1 rounded-full font-medium ${statusClasses[app.status] || 'bg-gray-100 text-gray-600'}">
                        ${app.status_display || app.status}
                    </span>
                </a>
            `).join('');
        } catch (error) {
            container.innerHTML = '<p class="text-sm text-red-500 text-center py-6">Failed to load applications.</p>';
        }
    }

    async function loadApplicantAnnouncements() {
        const container = document.getElementById('applicant-announcements');
        if (!container) return;
        try {
            const response = await fetch('/announcements/feed?limit=5', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await response.json();
            if (data.success && data.announcements && data.announcements.length > 0) {
                container.innerHTML = data.announcements.map(ann => {
                    const cls = (ann.color_class || 'bg-blue-50 border-blue-200 text-blue-600').split(' ');
                    return `
                        <div class="p-4 ${cls[0]} rounded-xl border ${cls[1]}">
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 ${cls[0]} rounded-full flex items-center justify-center flex-shrink-0">
                                    <svg class="w-4 h-4 ${cls[2]}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="${ann.icon}" />
                                    </svg>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-gray-800">${ann.title}</p>
                                        <span class="text-xs text-gray-400">${ann.time_ago}</span>
                                    </div>
                                    <p class="text-sm text-gray-600 mt-1">${ann.content}</p>
                                    <p class="text-xs text-gray-400 mt-1.5">Posted by ${ann.created_by}</p>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                container.innerHTML = '<p class="text-sm text-gray-500 text-center py-6">No active announcements.</p>';
            }
        } catch (error) {
            container.innerHTML = '<p class="text-sm text-red-500 text-center py-6">Failed to load announcements.</p>';
        }
    }
</script>

<style>
    /* Smooth transitions */
    .transition-all {
        transition-property: all;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        transition-duration: 300ms;
    }

    /* Card hover effects */
    .group:hover .group-hover\:shadow-2xl {
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }

    .group:hover .group-hover\:rotate-6 {
        transform: rotate(6deg);
    }

    .group:hover .group-hover\:translate-x-1 {
        transform: translateX(0.25rem);
    }

    /* Pulse animation for coming soon */
    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.5;
        }
    }

    .animate-pulse {
        animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }

    /* Limit badge animation */
    #limit-badge {
        animation: slideIn 0.3s ease-out;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>
@endsection