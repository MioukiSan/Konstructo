# Graph Report - konstrukto  (2026-12-04)

## Corpus Check
- 225 files · ~254,613 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 1435 nodes · 2322 edges · 254 communities (142 shown, 112 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 200 edges (avg confidence: 0.8)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ff730c2a`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- ApplicationDocument
- User
- ActivityLog
- Closure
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
- HubSsoAuthTest
- SupportAgent
- DashboardController
- Illuminate\Database\Migrations\Migration
- Controller
- Illuminate\Database\Eloquent\Factories\HasFactory
- dependencies
- ApplicationController
- .applicationDocuments
- require
- NewMessage
- AddArchiveFieldsToApplicationDocumentsTable
- ApplicationDocumentController
- Illuminate\Database\Seeder
- TreasurerController
- NewUserPendingApproval
- ApplicationReviewController
- Illuminate\Notifications\Notification
- Illuminate\Contracts\Queue\ShouldQueue
- README.md
- .fetchAllApplicationData
- composer.json
- require-dev
- DashboardController
- ClientSatisfactionSurvey
- NotificationController
- ProfileController.php
- .profile
- config
- AssessmentFee
- Illuminate\Bus\Queueable
- FSECUploadedNotification.php
- OwnershipDocumentRemarkNotification
- PositionController
- AdminNoteNotification.php
- CertificateUploadedNotification.php
- NewApplicationNotification.php
- PaymentProofRejectedNotification.php
- PaymentProofUploadedNotification.php
- NotificationService.php
- AppServiceProvider
- psr-4
- get-refresh-token.mjs
- ProfileUpdateRequest.php
- CreateBasicRequirementsTable
- RemoveIsOwnerFromBasicRequirementsTable
- AddProjectFieldsToApplicationDocumentsTable
- UpdatePositionsInUserProfilesTable
- CreateBfpApplicationDataTable
- FixUserProfilesPositionCheckConstraint
- ExampleTest
- autoload-dev
- extra
- keywords
- AGENTS.md
- rules/graphify.md
- workflows/graphify.md
- ansi-regex
- ansi-styles
- asynckit
- baseline-browser-mapping
- call-bind-apply-helpers
- caniuse-lite
- chalk
- cliui
- color-convert
- color-name
- combined-stream
- detect-libc
- dunder-proto
- electron-to-chromium
- emoji-regex
- enhanced-resolve
- es-define-property
- es-object-atoms
- es-set-tostringtag
- esbuild
- escalade
- fdir
- follow-redirects
- form-data
- fraction.js
- function-bind
- get-intrinsic
- get-proto
- googleapis
- gopd
- graceful-fs
- has-flag
- has-symbols
- has-tostringtag
- hasown
- is-fullwidth-code-point
- jiti
- laravel-echo
- lightningcss
- magic-string
- math-intrinsics
- mime-db
- mime-types
- mini-svg-data-uri
- nanoid
- node-releases
- pdf-lib
- pdfjs-dist
- picocolors
- picomatch
- proxy-from-env
- pusher-js
- readline
- require-directory
- rollup
- rxjs
- shell-quote
- strip-ansi
- supports-color
- tapable
- tinyglobby
- tslib
- update-browserslist-db
- vite-plugin-full-reload
- wrap-ansi
- y18n
- yargs
- yargs-parser
- app.blade.php
- layouts/dashboard.blade.php

## God Nodes (most connected - your core abstractions)
1. `ApplicationDocument` - 225 edges
2. `User` - 161 edges
3. `ApplicationReviewActivity` - 54 edges
4. `ApplicationController` - 50 edges
5. `GmailService` - 47 edges
6. `NotificationService` - 44 edges
7. `ApplicationController` - 40 edges
8. `ActivityLog` - 39 edges
9. `Controller` - 36 edges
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

## Communities (254 total, 112 thin omitted)

### Community 1 - "User"
Cohesion: 0.05
Nodes (4): User, Illuminate\Foundation\Auth\User, Illuminate\Notifications\Notifiable, Laravel\Sanctum\HasApiTokens

### Community 2 - "ActivityLog"
Cohesion: 0.06
Nodes (3): SettingsController, ActivityLog, logActivity()

### Community 3 - "Closure"
Cohesion: 0.08
Nodes (13): HubSsoController, CheckRole, EnsureHubSessionValid, LogUserActivity, RateLimit, SecurityHeaders, Chatbot, WelcomeHeader (+5 more)

### Community 5 - "UserProfile"
Cohesion: 0.05
Nodes (6): LogViewer, UserProfile, UserSession, UserFactory, Illuminate\Database\Eloquent\Factories\Factory, static

### Community 6 - "Illuminate\Http\Request"
Cohesion: 0.08
Nodes (3): ApplicationController, CPDORating, Illuminate\Http\Request

### Community 8 - "package.json"
Cohesion: 0.05
Nodes (36): alpinejs, autoprefixer, axios, concurrently, laravel-vite-plugin, author, description, devDependencies (+28 more)

### Community 9 - "Announcement"
Cohesion: 0.13
Nodes (5): AnnouncementController, Announcement, Illuminate\Database\Eloquent\Relations\BelongsTo, Illuminate\Database\Eloquent\SoftDeletes, JsonResponse

### Community 11 - "PaymentProof"
Cohesion: 0.10
Nodes (3): PaymentProofController, PaymentProofController, PaymentProof

### Community 12 - "scripts"
Cohesion: 0.08
Nodes (26): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+18 more)

### Community 14 - "Conversation"
Cohesion: 0.15
Nodes (4): ConversationController, MessageController, Conversation, Message

### Community 15 - "HubSsoAuthTest"
Cohesion: 0.10
Nodes (6): Illuminate\Foundation\Testing\RefreshDatabase, Illuminate\Foundation\Testing\TestCase, HubSsoAuthTest, ExampleTest, ProfileTest, TestCase

### Community 18 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.12
Nodes (5): AddApprovalStatusToUsersTable, AddPdfAnnotationsToApplicationDocuments, CreateAssessmentFeesTable, UpdateApplicationDocumentsStatusCheck, Illuminate\Database\Migrations\Migration

### Community 20 - "Illuminate\Database\Eloquent\Factories\HasFactory"
Cohesion: 0.12
Nodes (6): Application, ConversationParticipant, OwnershipVerification, PaymentOrder, Illuminate\Database\Eloquent\Factories\HasFactory, Illuminate\Database\Eloquent\Model

### Community 21 - "dependencies"
Cohesion: 0.11
Nodes (19): browserslist, delayed-stream, dotenv, es-errors, get-caller-file, dependencies, browserslist, delayed-stream (+11 more)

### Community 24 - "require"
Cohesion: 0.14
Nodes (14): require, doctrine/dbal, google/apiclient, laravel/framework, laravel/octane, laravel/reverb, laravel/sanctum, laravel/tinker (+6 more)

### Community 25 - "NewMessage"
Cohesion: 0.32
Nodes (6): MessageRead, NewMessage, Illuminate\Broadcasting\InteractsWithSockets, Illuminate\Contracts\Broadcasting\ShouldBroadcast, Illuminate\Foundation\Events\Dispatchable, Illuminate\Queue\SerializesModels

### Community 28 - "Illuminate\Database\Seeder"
Cohesion: 0.17
Nodes (7): ApplicationDocumentsTableSeeder, ConversationSeeder, DatabaseSeeder, StaffUserSeeder, UserSeeder, Illuminate\Database\Console\Seeds\WithoutModelEvents, Illuminate\Database\Seeder

### Community 32 - "Illuminate\Notifications\Notification"
Cohesion: 0.22
Nodes (3): ApplicationStatusNotification, BFPCommentsAddedNotification, Illuminate\Notifications\Notification

### Community 33 - "Illuminate\Contracts\Queue\ShouldQueue"
Cohesion: 0.21
Nodes (3): NewAnnouncementNotification, PaymentOrderCreatedNotification, Illuminate\Contracts\Queue\ShouldQueue

### Community 34 - "README.md"
Cohesion: 0.22
Nodes (8): About Laravel, Code of Conduct, Contributing, Laravel Sponsors, Learning Laravel, License, Premium Partners, Security Vulnerabilities

### Community 36 - "composer.json"
Cohesion: 0.25
Nodes (7): description, license, minimum-stability, name, prefer-stable, $schema, type

### Community 37 - "require-dev"
Cohesion: 0.25
Nodes (8): require-dev, fakerphp/faker, laravel/pail, laravel/pint, laravel/sail, mockery/mockery, nunomaduro/collision, phpunit/phpunit

### Community 41 - "ProfileController.php"
Cohesion: 0.24
Nodes (3): ProfileController, Illuminate\Contracts\Auth\Authenticatable, Illuminate\Routing\Controller

### Community 44 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 46 - "Illuminate\Bus\Queueable"
Cohesion: 0.22
Nodes (3): HardCopyReceivedNotification, StaffApplicationStatusChangeNotification, Illuminate\Bus\Queueable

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
- **171 isolated node(s):** `$schema`, `name`, `type`, `description`, `laravel` (+166 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **112 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `ApplicationDocument` connect `ApplicationDocument` to `ActivityLog`, `Illuminate\Http\Request`, `ApplicationController`, `ApplicationReviewActivity`, `PaymentProof`, `NotificationService`, `DashboardController`, `Controller`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `ApplicationController`, `ApplicationDocumentController`, `Illuminate\Database\Seeder`, `TreasurerController`, `ApplicationReviewController`, `Illuminate\Notifications\Notification`, `.fetchAllApplicationData`, `DashboardController`, `ClientSatisfactionSurvey`, `.show`, `AssessmentFee`, `Illuminate\Bus\Queueable`, `FSECUploadedNotification.php`, `OwnershipDocumentRemarkNotification`, `AdminNoteNotification.php`, `CertificateUploadedNotification.php`, `NewApplicationNotification.php`, `PaymentProofRejectedNotification.php`, `PaymentProofUploadedNotification.php`, `NotificationService.php`?**
  _High betweenness centrality (0.128) - this node is a cross-community bridge._
- **Why does `User` connect `User` to `ActivityLog`, `Closure`, `UserProfile`, `ApplicationController`, `Announcement`, `ApplicationReviewActivity`, `PaymentProof`, `NotificationService`, `Conversation`, `HubSsoAuthTest`, `DashboardController`, `Controller`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `.applicationDocuments`, `Illuminate\Database\Seeder`, `TreasurerController`, `NewUserPendingApproval`, `Illuminate\Notifications\Notification`, `Illuminate\Contracts\Queue\ShouldQueue`, `.fetchAllApplicationData`, `DashboardController`, `.show`, `.profile`, `AssessmentFee`, `FSECUploadedNotification.php`, `OwnershipDocumentRemarkNotification`, `AdminNoteNotification.php`, `CertificateUploadedNotification.php`, `NewApplicationNotification.php`, `PaymentProofRejectedNotification.php`, `PaymentProofUploadedNotification.php`, `NotificationService.php`?**
  _High betweenness centrality (0.109) - this node is a cross-community bridge._
- **Why does `ApplicationReviewActivity` connect `ApplicationReviewActivity` to `ActivityLog`, `.fetchAllApplicationData`, `DashboardController`, `Illuminate\Http\Request`, `ApplicationController`, `ClientSatisfactionSurvey`, `DashboardController`, `Controller`, `Illuminate\Database\Eloquent\Factories\HasFactory`, `ApplicationDocumentController`?**
  _High betweenness centrality (0.047) - this node is a cross-community bridge._
- **Are the 104 inferred relationships involving `ApplicationDocument` (e.g. with `.export()` and `.exportArchived()`) actually correct?**
  _`ApplicationDocument` has 104 INFERRED edges - model-reasoned connections that need verification._
- **Are the 30 inferred relationships involving `User` (e.g. with `.sendAnnouncementNotifications()` and `.exportDashboard()`) actually correct?**
  _`User` has 30 INFERRED edges - model-reasoned connections that need verification._
- **What connects `$schema`, `name`, `type` to the rest of the system?**
  _171 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `ApplicationDocument` be split into smaller, more focused modules?**
  _Cohesion score 0.032167832167832165 - nodes in this community are weakly interconnected._