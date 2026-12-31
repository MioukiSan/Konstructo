# Graph Report - konstrukto  (2026-12-20)

## Corpus Check
- 231 files · ~257,827 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1364 nodes · 2358 edges · 191 communities (146 shown, 45 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 211 edges (avg confidence: 0.8)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ff730c2a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ApplicationDocument
- User
- ActivityLog
- WebPortalController
- GmailService
- UserProfile
- Illuminate\Http\Request
- ApplicationController
- package.json
- Announcement
- ApplicationReviewActivity
- PaymentProof
- scripts
- NotificationService
- Conversation
- HubNotificationService
- SupportAgent
- DashboardController
- Illuminate\Database\Migrations\Migration
- Controller
- Illuminate\Database\Eloquent\Factories\HasFactory
- Closure
- ApplicationController
- .applicationDocuments
- require
- NewMessage
- ApplicationDocumentController
- Illuminate\Database\Seeder
- TreasurerController
- Illuminate\Bus\Queueable
- ApplicationReviewController
- HubKonstruktoAccess
- README.md
- AssessmentFee
- composer.json
- require-dev
- DashboardController
- ClientSatisfactionSurvey
- Illuminate\Notifications\Notification
- HubSsoAuthTest
- .profile
- config
- Illuminate\Contracts\Queue\ShouldQueue
- HubSsoController
- .fetchAllApplicationData
- HubRbacRestrictionTest
- Symfony\Component\HttpFoundation\Response
- OwnershipDocumentRemarkNotification
- NotificationService.php
- AdminNoteNotification.php
- BFPCommentsAddedNotification.php
- CertificateUploadedNotification.php
- NewAnnouncementNotification
- AppServiceProvider
- psr-4
- get-refresh-token.mjs
- ProfileUpdateRequest.php
- CreateBasicRequirementsTable
- RemoveIsOwnerFromBasicRequirementsTable
- AddPdfAnnotationsToApplicationDocuments
- UpdatePositionsInUserProfilesTable
- CreateBfpApplicationDataTable
- AddApprovalStatusToUsersTable
- CreateAssessmentFeesTable
- ExampleTest
- autoload-dev
- extra
- keywords
- AGENTS.md
- rules/graphify.md
- workflows/graphify.md
- NewApplicationNotification.php
- PaymentProofRejectedNotification.php
- PaymentProofUploadedNotification.php
- app.blade.php
- layouts/dashboard.blade.php

## God Nodes (most connected - your core abstractions)
1. `ApplicationDocument` - 230 edges
2. `User` - 170 edges
3. `ApplicationReviewActivity` - 54 edges
4. `ApplicationController` - 50 edges
5. `GmailService` - 47 edges
6. `NotificationService` - 46 edges
7. `ApplicationController` - 40 edges
8. `ActivityLog` - 39 edges
9. `Controller` - 37 edges
10. `PaymentProof` - 31 edges

## Surprising Connections (you probably didn't know these)
- `logActivity()` --calls--> `ActivityLog`  [INFERRED]
  app/Traits/LogActivity.php → app/Models/ActivityLog.php
- `AnnouncementController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Admin/AnnouncementController.php → app/Http/Controllers/Controller.php
- `ApplicationController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Admin/ApplicationController.php → app/Http/Controllers/Controller.php
- `DashboardController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Admin/DashboardController.php → app/Http/Controllers/Controller.php
- `SettingsController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/Admin/SettingsController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (191 total, 45 thin omitted)

### Community 1 - "User"
Cohesion: 0.05
Nodes (4): User, Illuminate\Foundation\Auth\User, Illuminate\Notifications\Notifiable, Laravel\Sanctum\HasApiTokens

### Community 2 - "ActivityLog"
Cohesion: 0.06
Nodes (3): SettingsController, ActivityLog, logActivity()

### Community 3 - "WebPortalController"
Cohesion: 0.16
Nodes (4): WebPortalController, Illuminate\Contracts\View\View, Illuminate\Http\JsonResponse, Illuminate\Http\RedirectResponse

### Community 5 - "UserProfile"
Cohesion: 0.05
Nodes (6): LogViewer, UserProfile, UserSession, UserFactory, Illuminate\Database\Eloquent\Factories\Factory, static

### Community 6 - "Illuminate\Http\Request"
Cohesion: 0.07
Nodes (3): ApplicationController, CPDORating, Illuminate\Http\Request

### Community 8 - "package.json"
Cohesion: 0.04
Nodes (47): alpinejs, autoprefixer, axios, concurrently, dotenv, googleapis, laravel-echo, laravel-vite-plugin (+39 more)

### Community 9 - "Announcement"
Cohesion: 0.19
Nodes (4): AnnouncementController, JsonResponse, Announcement, Illuminate\Database\Eloquent\SoftDeletes

### Community 11 - "PaymentProof"
Cohesion: 0.12
Nodes (3): PaymentProofController, PaymentProofController, PaymentProof

### Community 12 - "scripts"
Cohesion: 0.08
Nodes (26): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+18 more)

### Community 14 - "Conversation"
Cohesion: 0.12
Nodes (5): ConversationController, MessageController, Conversation, Message, ConversationSeeder

### Community 15 - "HubNotificationService"
Cohesion: 0.10
Nodes (8): NotificationController, ProfileController, SendHubNotification, HubNotificationService, Illuminate\Contracts\Queue\ShouldQueueAfterCommit, Illuminate\Foundation\Queue\Queueable, Illuminate\Http\Client\PendingRequest, Illuminate\Routing\Controller

### Community 18 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.12
Nodes (5): AddArchiveFieldsToApplicationDocumentsTable, UpdateApplicationDocumentsStatusCheck, AddProjectFieldsToApplicationDocumentsTable, FixUserProfilesPositionCheckConstraint, Illuminate\Database\Migrations\Migration

### Community 20 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.12
Nodes (7): Application, BfpApplicationData, ConversationParticipant, PaymentOrder, Illuminate\Contracts\Auth\Authenticatable, Illuminate\Database\Eloquent\Factories\HasFactory, Illuminate\Database\Eloquent\Model

### Community 21 - "Closure"
Cohesion: 0.14
Nodes (7): CheckRole, LogUserActivity, SecurityHeaders, Chatbot, WelcomeHeader, Closure, Illuminate\View\Component

### Community 24 - "require"
Cohesion: 0.13
Nodes (15): require, doctrine/dbal, google/apiclient, laravel/framework, laravel/octane, laravel/reverb, laravel/sanctum, laravel/tinker (+7 more)

### Community 25 - "NewMessage"
Cohesion: 0.28
Nodes (6): MessageRead, NewMessage, Illuminate\Broadcasting\InteractsWithSockets, Illuminate\Contracts\Broadcasting\ShouldBroadcast, Illuminate\Foundation\Events\Dispatchable, Illuminate\Queue\SerializesModels

### Community 28 - "Illuminate\Database\Seeder"
Cohesion: 0.20
Nodes (6): ApplicationDocumentsTableSeeder, DatabaseSeeder, StaffUserSeeder, UserSeeder, Illuminate\Database\Console\Seeds\WithoutModelEvents, Illuminate\Database\Seeder

### Community 30 - "Illuminate\Bus\Queueable"
Cohesion: 0.20
Nodes (3): ApplicationStatusNotification, NewUserPendingApproval, Illuminate\Bus\Queueable

### Community 33 - "HubKonstruktoAccess"
Cohesion: 0.13
Nodes (3): PositionController, EnsureHubSessionValid, HubKonstruktoAccess

### Community 34 - "README.md"
Cohesion: 0.22
Nodes (8): About Laravel, Code of Conduct, Contributing, Laravel Sponsors, Learning Laravel, License, Premium Partners, Security Vulnerabilities

### Community 36 - "composer.json"
Cohesion: 0.25
Nodes (7): description, license, minimum-stability, name, prefer-stable, $schema, type

### Community 37 - "require-dev"
Cohesion: 0.25
Nodes (8): require-dev, fakerphp/faker, laravel/pail, laravel/pint, laravel/sail, mockery/mockery, nunomaduro/collision, phpunit/phpunit

### Community 40 - "Illuminate\Notifications\Notification"
Cohesion: 0.22
Nodes (3): FSECUploadedNotification, HardCopyReceivedNotification, Illuminate\Notifications\Notification

### Community 42 - "HubSsoAuthTest"
Cohesion: 0.08
Nodes (7): Illuminate\Foundation\Testing\RefreshDatabase, Illuminate\Foundation\Testing\TestCase, HubSsoAuthTest, ExampleTest, HubNotificationServiceTest, ProfileTest, TestCase

### Community 44 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 45 - "Illuminate\Contracts\Queue\ShouldQueue"
Cohesion: 0.22
Nodes (3): PaymentOrderCreatedNotification, StaffApplicationStatusChangeNotification, Illuminate\Contracts\Queue\ShouldQueue

### Community 57 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 58 - "get-refresh-token.mjs"
Cohesion: 0.40
Nodes (4): authUrl, oauth2Client, rl, SCOPES

### Community 69 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 70 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 71 - "keywords"
Cohesion: 0.67
Nodes (3): keywords, framework, laravel

## Knowledge Gaps
- **100 isolated node(s):** `$schema`, `name`, `type`, `description`, `laravel` (+95 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **45 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `User` connect `User` to `ActivityLog`, `WebPortalController`, `NewApplicationNotification.php`, `UserProfile`, `Illuminate\Http\Request`, `ApplicationController`, `PaymentProofRejectedNotification.php`, `Announcement`, `ApplicationReviewActivity`, `PaymentProofUploadedNotification.php`, `PaymentProof`, `NotificationService`, `Conversation`, `HubNotificationService`, `DashboardController`, `Controller`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `.applicationDocuments`, `HubSsoController.php`, `Illuminate\Database\Seeder`, `TreasurerController`, `Illuminate\Bus\Queueable`, `HubKonstruktoAccess`, `AssessmentFee`, `DashboardController`, `Illuminate\Notifications\Notification`, `.isStaff`, `HubSsoAuthTest`, `.profile`, `HubSsoController`, `.fetchAllApplicationData`, `HubRbacRestrictionTest`, `OwnershipDocumentRemarkNotification`, `NotificationService.php`, `AdminNoteNotification.php`, `BFPCommentsAddedNotification.php`, `CertificateUploadedNotification.php`, `NewAnnouncementNotification`?**
  _High betweenness centrality (0.189) - this node is a cross-community bridge._
- **Why does `ApplicationDocument` connect `ApplicationDocument` to `ActivityLog`, `WebPortalController`, `NewApplicationNotification.php`, `PaymentProofRejectedNotification.php`, `Illuminate\Http\Request`, `ApplicationController`, `PaymentProofUploadedNotification.php`, `ApplicationReviewActivity`, `PaymentProof`, `NotificationService`, `DashboardController`, `Controller`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `ApplicationController`, `ApplicationDocumentController`, `Illuminate\Database\Seeder`, `TreasurerController`, `Illuminate\Bus\Queueable`, `ApplicationReviewController`, `DashboardController`, `ClientSatisfactionSurvey`, `Illuminate\Notifications\Notification`, `Illuminate\Contracts\Queue\ShouldQueue`, `.fetchAllApplicationData`, `OwnershipDocumentRemarkNotification`, `NotificationService.php`, `AdminNoteNotification.php`, `BFPCommentsAddedNotification.php`, `CertificateUploadedNotification.php`?**
  _High betweenness centrality (0.158) - this node is a cross-community bridge._
- **Why does `ApplicationReviewActivity` connect `ApplicationReviewActivity` to `ActivityLog`, `Illuminate\Http\Request`, `DashboardController`, `ApplicationController`, `.getStatusClass`, `.fetchAllApplicationData`, `DashboardController`, `Controller`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `ApplicationDocumentController`?**
  _High betweenness centrality (0.067) - this node is a cross-community bridge._
- **Are the 109 inferred relationships involving `ApplicationDocument` (e.g. with `.export()` and `.exportArchived()`) actually correct?**
  _`ApplicationDocument` has 109 INFERRED edges - model-reasoned connections that need verification._
- **Are the 32 inferred relationships involving `User` (e.g. with `.sendAnnouncementNotifications()` and `.exportDashboard()`) actually correct?**
  _`User` has 32 INFERRED edges - model-reasoned connections that need verification._
- **Are the 18 inferred relationships involving `ApplicationReviewActivity` (e.g. with `.exportDashboard()` and `.getApplicationLogsForExport()`) actually correct?**
  _`ApplicationReviewActivity` has 18 INFERRED edges - model-reasoned connections that need verification._
- **What connects `$schema`, `name`, `type` to the rest of the system?**
  _100 weakly-connected nodes found - possible documentation gaps or missing edges._