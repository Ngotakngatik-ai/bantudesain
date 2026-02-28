# Technical Design Document: Bantu Desain Platform

## Overview

The Bantu Desain platform is a comprehensive design service marketplace built on Laravel 10.x with MySQL 8.0, Tailwind CSS 3.x, and Alpine.js/Livewire for reactive components. The system facilitates the complete design project lifecycle from initial client request through quotation, payment, design iteration, and final delivery—all within a single integrated platform.

### Core Objectives

- Eliminate dependency on external communication tools by providing integrated messaging
- Streamline project workflow from request to delivery with clear status tracking
- Support multiple design service types with flexible quotation and revision management
- Provide secure file storage and transfer for design assets
- Enable real-time notifications and updates for both clients and designers
- Maintain responsive design for mobile and desktop access

### Technology Stack

- **Backend Framework**: Laravel 10.x (PHP 8.1+)
- **Database**: MySQL 8.0
- **Frontend**: Tailwind CSS 3.x, Alpine.js 3.x, Livewire 3.x
- **File Storage**: Laravel Storage with local disk driver (shared hosting compatible)
- **Authentication**: Laravel Breeze/Sanctum
- **Email**: Laravel Mail with SMTP
- **Deployment**: Shared hosting (cPanel) with PHP 8.1+ support

### Key Features

1. Dual-role authentication (Client and Designer/Admin)
2. Public landing page with portfolio showcase
3. Project request submission with file uploads
4. Quotation management and approval workflow
5. Payment proof upload and verification
6. Integrated messaging system with file attachments
7. Draft upload and revision management
8. Final deliverable distribution
9. Real-time notification system
10. Admin analytics dashboard

## Architecture

### System Architecture

The platform follows Laravel's MVC architecture with additional service layer for business logic:

```
┌─────────────────────────────────────────────────────────────┐
│                        Presentation Layer                    │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │ Blade Views  │  │  Livewire    │  │  Alpine.js   │      │
│  │  Templates   │  │  Components  │  │  Interactions│      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────────┐
│                      Application Layer                       │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │ Controllers  │  │  Middleware  │  │   Requests   │      │
│  │              │  │              │  │  Validation  │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────────┐
│                       Business Layer                         │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Services   │  │    Events    │  │   Listeners  │      │
│  │              │  │              │  │              │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────────┐
│                        Data Layer                            │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │   Models     │  │  Eloquent    │  │  Migrations  │      │
│  │              │  │  Relations   │  │              │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────────┐
│                      Infrastructure Layer                    │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐      │
│  │    MySQL     │  │ File Storage │  │  Mail Queue  │      │
│  │   Database   │  │              │  │              │      │
│  └──────────────┘  └──────────────┘  └──────────────┘      │
└─────────────────────────────────────────────────────────────┘
```

### Request Flow

```mermaid
sequenceDiagram
    participant Client
    participant Route
    participant Middleware
    participant Controller
    participant Service
    participant Model
    participant Database

    Client->>Route: HTTP Request
    Route->>Middleware: Authenticate/Authorize
    Middleware->>Controller: Validated Request
    Controller->>Service: Business Logic
    Service->>Model: Data Operations
    Model->>Database: Query
    Database-->>Model: Result
    Model-->>Service: Data
    Service-->>Controller: Response Data
    Controller-->>Client: View/JSON Response
```

### Authentication Flow

The platform implements role-based authentication with two distinct user types:

1. **Clients**: Regular users who request design services
2. **Designers**: Admin users who manage projects and deliver work

```mermaid
graph TD
    A[User Login] --> B{Check Credentials}
    B -->|Valid| C{Check Role}
    B -->|Invalid| D[Return Error]
    C -->|Client| E[Client Dashboard]
    C -->|Designer| F[Admin Dashboard]
    E --> G[View Own Projects]
    F --> H[View All Projects]
    F --> I[Manage Portfolio]
    F --> J[Analytics]
```

## Components and Interfaces

### Core Models

#### User Model
```php
class User extends Authenticatable
{
    protected $fillable = [
        'name', 'email', 'password', 'phone', 
        'role', 'company_name', 'address', 'profile_picture'
    ];
    
    // Relationships
    public function projects(): HasMany;
    public function messages(): HasMany;
    public function notifications(): HasMany;
    
    // Scopes
    public function scopeClients($query);
    public function scopeDesigners($query);
    
    // Accessors
    public function isClient(): bool;
    public function isDesigner(): bool;
}
```

#### Project Model
```php
class Project extends Model
{
    protected $fillable = [
        'user_id', 'service_type_id', 'reference_number',
        'title', 'brief', 'deadline', 'budget_min', 'budget_max',
        'status', 'completed_at'
    ];
    
    protected $casts = [
        'deadline' => 'date',
        'completed_at' => 'datetime',
        'budget_min' => 'decimal:2',
        'budget_max' => 'decimal:2'
    ];
    
    // Relationships
    public function user(): BelongsTo;
    public function serviceType(): BelongsTo;
    public function quotation(): HasOne;
    public function files(): HasMany;
    public function messages(): HasMany;
    public function drafts(): HasMany;
    public function deliverables(): HasMany;
    public function statusHistory(): HasMany;
    
    // Scopes
    public function scopeByStatus($query, string $status);
    public function scopeOverdue($query);
    public function scopeDueSoon($query);
    
    // Accessors
    public function getDaysUntilDeadlineAttribute(): int;
    public function isOverdue(): bool;
    public function getUnreadMessageCountAttribute(): int;
}
```

#### ServiceType Model
```php
class ServiceType extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'icon',
        'base_price_min', 'base_price_max', 'is_active'
    ];
    
    protected $casts = [
        'is_active' => 'boolean',
        'base_price_min' => 'decimal:2',
        'base_price_max' => 'decimal:2'
    ];
    
    // Relationships
    public function projects(): HasMany;
    public function portfolioItems(): HasMany;
    
    // Scopes
    public function scopeActive($query);
}
```

#### Quotation Model
```php
class Quotation extends Model
{
    protected $fillable = [
        'project_id', 'price', 'estimated_delivery_date',
        'revision_count', 'terms', 'status'
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'estimated_delivery_date' => 'date'
    ];
    
    // Relationships
    public function project(): BelongsTo;
    
    // Accessors
    public function isAccepted(): bool;
    public function isRejected(): bool;
}
```

#### Payment Model
```php
class Payment extends Model
{
    protected $fillable = [
        'project_id', 'amount', 'payment_proof_path',
        'status', 'verified_at', 'verified_by'
    ];
    
    protected $casts = [
        'amount' => 'decimal:2',
        'verified_at' => 'datetime'
    ];
    
    // Relationships
    public function project(): BelongsTo;
    public function verifiedBy(): BelongsTo;
    
    // Accessors
    public function isVerified(): bool;
}
```

#### Message Model
```php
class Message extends Model
{
    protected $fillable = [
        'project_id', 'user_id', 'content',
        'is_read', 'read_at'
    ];
    
    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime'
    ];
    
    // Relationships
    public function project(): BelongsTo;
    public function user(): BelongsTo;
    public function attachments(): HasMany;
}
```

#### ProjectFile Model
```php
class ProjectFile extends Model
{
    protected $fillable = [
        'project_id', 'message_id', 'file_type',
        'original_name', 'stored_name', 'file_path',
        'file_size', 'mime_type'
    ];
    
    // Relationships
    public function project(): BelongsTo;
    public function message(): BelongsTo;
    
    // Accessors
    public function getFileSizeHumanAttribute(): string;
    public function getDownloadUrlAttribute(): string;
}
```

#### Draft Model
```php
class Draft extends Model
{
    protected $fillable = [
        'project_id', 'version', 'notes', 'status'
    ];
    
    // Relationships
    public function project(): BelongsTo;
    public function files(): HasMany;
    
    // Accessors
    public function isApproved(): bool;
}
```

#### Revision Model
```php
class Revision extends Model
{
    protected $fillable = [
        'project_id', 'draft_id', 'notes', 'status'
    ];
    
    // Relationships
    public function project(): BelongsTo;
    public function draft(): BelongsTo;
}
```

#### Notification Model
```php
class Notification extends Model
{
    protected $fillable = [
        'user_id', 'type', 'title', 'message',
        'data', 'is_read', 'read_at'
    ];
    
    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime'
    ];
    
    // Relationships
    public function user(): BelongsTo;
    
    // Scopes
    public function scopeUnread($query);
}
```

#### PortfolioItem Model
```php
class PortfolioItem extends Model
{
    protected $fillable = [
        'service_type_id', 'title', 'description',
        'client_name', 'display_order', 'is_published'
    ];
    
    protected $casts = [
        'is_published' => 'boolean'
    ];
    
    // Relationships
    public function serviceType(): BelongsTo;
    public function images(): HasMany;
    
    // Scopes
    public function scopePublished($query);
    public function scopeOrdered($query);
}
```

### Service Classes

#### ProjectService
```php
class ProjectService
{
    public function createProject(array $data, User $user): Project;
    public function updateStatus(Project $project, string $status): void;
    public function calculateDaysRemaining(Project $project): int;
    public function getProjectsByStatus(User $user, string $status): Collection;
    public function searchProjects(User $user, array $filters): Collection;
}
```

#### QuotationService
```php
class QuotationService
{
    public function createQuotation(Project $project, array $data): Quotation;
    public function acceptQuotation(Quotation $quotation): void;
    public function rejectQuotation(Quotation $quotation): void;
}
```

#### PaymentService
```php
class PaymentService
{
    public function uploadPaymentProof(Project $project, UploadedFile $file): Payment;
    public function verifyPayment(Payment $payment, User $designer): void;
    public function rejectPayment(Payment $payment, string $reason): void;
}
```

#### FileService
```php
class FileService
{
    public function uploadFile(UploadedFile $file, string $type, int $projectId): ProjectFile;
    public function validateFile(UploadedFile $file, array $rules): bool;
    public function deleteFile(ProjectFile $file): void;
    public function getSecureDownloadUrl(ProjectFile $file): string;
    public function scanForMalware(UploadedFile $file): bool;
}
```

#### MessageService
```php
class MessageService
{
    public function sendMessage(Project $project, User $user, string $content, array $attachments = []): Message;
    public function markAsRead(Message $message): void;
    public function getUnreadCount(Project $project, User $user): int;
}
```

#### NotificationService
```php
class NotificationService
{
    public function createNotification(User $user, string $type, array $data): Notification;
    public function sendEmailNotification(User $user, string $type, array $data): void;
    public function markAsRead(Notification $notification): void;
    public function getUnreadCount(User $user): int;
}
```

### Controllers

#### Public Controllers
- `LandingController`: Display landing page, portfolio, services
- `AuthController`: Registration, login, password reset

#### Client Controllers
- `ClientDashboardController`: Client project overview
- `ProjectRequestController`: Create and submit project requests
- `QuotationController`: View and respond to quotations
- `PaymentController`: Upload payment proof
- `ProjectDetailController`: View project details and timeline

#### Designer/Admin Controllers
- `AdminDashboardController`: Analytics and overview
- `AdminProjectController`: Manage all projects
- `QuotationManagementController`: Create and manage quotations
- `PaymentVerificationController`: Verify payment proofs
- `DraftController`: Upload and manage drafts
- `DeliverableController`: Upload final deliverables
- `ServiceTypeController`: CRUD for service types
- `PortfolioController`: CRUD for portfolio items

#### Shared Controllers
- `MessageController`: Send and receive messages
- `FileDownloadController`: Secure file downloads
- `NotificationController`: View and manage notifications
- `ProfileController`: Update user profile

### Middleware

- `Authenticate`: Verify user is logged in
- `EnsureUserIsClient`: Restrict access to client-only routes
- `EnsureUserIsDesigner`: Restrict access to designer-only routes
- `CheckProjectAccess`: Verify user has permission to access specific project
- `ValidateFileUpload`: Pre-validate file uploads
- `RateLimitAuth`: Prevent brute force attacks

### Events and Listeners

#### Events
- `ProjectCreated`: Fired when a new project is submitted
- `QuotationSubmitted`: Fired when designer submits quotation
- `QuotationAccepted`: Fired when client accepts quotation
- `PaymentProofUploaded`: Fired when client uploads payment proof
- `PaymentVerified`: Fired when designer verifies payment
- `MessageSent`: Fired when a message is sent
- `DraftUploaded`: Fired when designer uploads draft
- `RevisionRequested`: Fired when client requests revision
- `DraftApproved`: Fired when client approves draft
- `DeliverableUploaded`: Fired when designer uploads deliverable
- `ProjectCompleted`: Fired when project is marked complete

#### Listeners
- `SendProjectNotification`: Create in-app notification
- `SendEmailNotification`: Send email notification
- `UpdateProjectStatus`: Update project status based on event
- `LogStatusChange`: Record status change in history

## Data Models

### Database Schema

#### users table
```sql
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    email_verified_at TIMESTAMP NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('client', 'designer') DEFAULT 'client',
    company_name VARCHAR(255) NULL,
    address TEXT NULL,
    profile_picture VARCHAR(255) NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### service_types table
```sql
CREATE TABLE service_types (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) UNIQUE NOT NULL,
    description TEXT,
    icon VARCHAR(255),
    base_price_min DECIMAL(10, 2),
    base_price_max DECIMAL(10, 2),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### projects table
```sql
CREATE TABLE projects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    service_type_id BIGINT UNSIGNED NOT NULL,
    reference_number VARCHAR(50) UNIQUE NOT NULL,
    title VARCHAR(255) NOT NULL,
    brief TEXT NOT NULL,
    deadline DATE NOT NULL,
    budget_min DECIMAL(10, 2),
    budget_max DECIMAL(10, 2),
    status ENUM('pending', 'quoted', 'paid', 'in_progress', 'review', 'revision', 'completed', 'cancelled') DEFAULT 'pending',
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_type_id) REFERENCES service_types(id) ON DELETE RESTRICT,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_reference (reference_number),
    INDEX idx_deadline (deadline)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### quotations table
```sql
CREATE TABLE quotations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    estimated_delivery_date DATE NOT NULL,
    revision_count INT UNSIGNED DEFAULT 2,
    terms TEXT,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### payments table
```sql
CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    payment_proof_path VARCHAR(255) NOT NULL,
    status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
    verified_at TIMESTAMP NULL,
    verified_by BIGINT UNSIGNED NULL,
    rejection_reason TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_project_id (project_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### messages table
```sql
CREATE TABLE messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id),
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### project_files table
```sql
CREATE TABLE project_files (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    message_id BIGINT UNSIGNED NULL,
    file_type ENUM('reference', 'draft', 'deliverable', 'message_attachment', 'payment_proof') NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (message_id) REFERENCES messages(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id),
    INDEX idx_file_type (file_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### drafts table
```sql
CREATE TABLE drafts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    version INT UNSIGNED NOT NULL,
    notes TEXT,
    status ENUM('pending_review', 'approved', 'revision_requested') DEFAULT 'pending_review',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id),
    UNIQUE KEY unique_project_version (project_id, version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### revisions table
```sql
CREATE TABLE revisions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    draft_id BIGINT UNSIGNED NOT NULL,
    notes TEXT NOT NULL,
    status ENUM('pending', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (draft_id) REFERENCES drafts(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id),
    INDEX idx_draft_id (draft_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### notifications table
```sql
CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(100) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    data JSON NULL,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### project_status_history table
```sql
CREATE TABLE project_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    changed_by BIGINT UNSIGNED NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_project_id (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### portfolio_items table
```sql
CREATE TABLE portfolio_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_type_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    client_name VARCHAR(255),
    display_order INT UNSIGNED DEFAULT 0,
    is_published BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (service_type_id) REFERENCES service_types(id) ON DELETE RESTRICT,
    INDEX idx_service_type_id (service_type_id),
    INDEX idx_display_order (display_order),
    INDEX idx_published (is_published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### portfolio_images table
```sql
CREATE TABLE portfolio_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    portfolio_item_id BIGINT UNSIGNED NOT NULL,
    image_path VARCHAR(500) NOT NULL,
    display_order INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (portfolio_item_id) REFERENCES portfolio_items(id) ON DELETE CASCADE,
    INDEX idx_portfolio_item_id (portfolio_item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Entity Relationships

```mermaid
erDiagram
    users ||--o{ projects : "creates"
    users ||--o{ messages : "sends"
    users ||--o{ notifications : "receives"
    service_types ||--o{ projects : "categorizes"
    service_types ||--o{ portfolio_items : "categorizes"
    projects ||--|| quotations : "has"
    projects ||--o{ payments : "has"
    projects ||--o{ messages : "contains"
    projects ||--o{ project_files : "stores"
    projects ||--o{ drafts : "has"
    projects ||--o{ revisions : "tracks"
    projects ||--o{ project_status_history : "logs"
    drafts ||--o{ revisions : "receives"
    messages ||--o{ project_files : "attaches"
    portfolio_items ||--o{ portfolio_images : "displays"
```

### Data Validation Rules

#### Project Creation
- title: required, string, max:255
- brief: required, string, min:50
- service_type_id: required, exists:service_types,id
- deadline: required, date, after:today
- budget_min: nullable, numeric, min:0
- budget_max: nullable, numeric, gte:budget_min
- reference_files: array, max:10
- reference_files.*: file, max:5120, mimes:jpg,png,gif,pdf,docx,zip

#### Quotation Creation
- price: required, numeric, min:0
- estimated_delivery_date: required, date, after:today
- revision_count: required, integer, min:0, max:10
- terms: nullable, string, max:2000

#### Payment Proof Upload
- payment_proof: required, file, max:5120, mimes:jpg,png,pdf
- amount: required, numeric, min:0

#### Message Creation
- content: required, string, max:5000
- attachments: array, max:5
- attachments.*: file, max:5120

#### Draft Upload
- version: required, integer, min:1
- notes: nullable, string, max:2000
- files: required, array, min:1
- files.*: file, max:10240, mimes:jpg,png,svg,pdf,psd,ai,zip

#### Revision Request
- notes: required, string, min:10, max:2000

#### Deliverable Upload
- files: required, array, min:1
- files.*: file, max:51200


## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system—essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

### Property Reflection

After analyzing all acceptance criteria, I identified the following redundancies to eliminate:

**Redundancy Analysis:**
- Properties 9.7 and 10.1 are identical (both about draft approval enabling deliverable uploads) - will combine into single property
- Multiple notification properties (3.6, 4.4, 5.4, 7.5, 8.5, 9.4, 10.4) follow same pattern - will create one general notification property
- Multiple status transition properties (4.3, 5.3, 5.6, 8.4, 9.3, 10.7) - will create one general status transition property
- File validation properties (3.3, 3.4, 5.2, 7.3, 8.2, 10.2, 12.3, 20.5) share validation logic - will group by file type context
- Display properties (4.1, 4.5, 6.3, 8.6) about showing data - will focus on data completeness rather than UI display
- Download properties (8.7, 10.5) - will combine into single file access property

This reflection reduces ~80 testable criteria to ~45 unique properties, eliminating logical redundancy while maintaining comprehensive coverage.

### Authentication and Authorization Properties

#### Property 1: User Registration Creates Client Account
*For any* valid registration data (email, password, name, phone), submitting the registration form should create a new user account with role "client" and queue a verification email.

**Validates: Requirements 1.2**

#### Property 2: Valid Credentials Authenticate Users
*For any* registered user with valid credentials, submitting login credentials should create an authenticated session for that user.

**Validates: Requirements 1.3**

#### Property 3: Password Hashing
*For any* password provided during registration or password change, the stored password in the database should be a bcrypt hash, not the plaintext password.

**Validates: Requirements 1.4**

#### Property 4: Password Reset Email Delivery
*For any* registered email address, requesting a password reset should queue a password reset email to that address.

**Validates: Requirements 1.5**

#### Property 5: Role-Based Dashboard Access
*For any* authenticated user, designers should be able to access admin dashboard routes while clients should be denied access to those routes.

**Validates: Requirements 1.7**

### Project Management Properties

#### Property 6: Project Creation Validation
*For any* project submission, if required fields (service_type, title, brief, deadline) are missing, the submission should be rejected with validation errors.

**Validates: Requirements 3.2**

#### Property 7: Reference File Upload Limits
*For any* project submission, uploading 10 or fewer files under 5MB each should succeed, while uploading 11 files or any file over 5MB should be rejected.

**Validates: Requirements 3.3**

#### Property 8: Reference File Type Validation
*For any* file upload during project creation, files with MIME types matching jpg, png, gif, pdf, docx, or zip should be accepted, while other file types should be rejected.

**Validates: Requirements 3.4**

#### Property 9: Project Creation Status and Notifications
*For any* valid project submission by a client, the system should create a project with status "pending", generate a unique reference number, and create notifications for all designer users.

**Validates: Requirements 3.5, 3.6, 3.7**

#### Property 10: Project Data Completeness
*For any* project, when displayed to users, the system should include all core fields: status, title, service_type, deadline, last update date, and unread message count.

**Validates: Requirements 6.3, 6.7**

#### Property 11: Client Project Filtering
*For any* client user, the dashboard should display only projects created by that client, not projects from other clients.

**Validates: Requirements 6.1**

#### Property 12: Designer Project Access
*For any* designer user, the dashboard should display all projects in the system regardless of which client created them.

**Validates: Requirements 6.2**

#### Property 13: Project Search Functionality
*For any* search query containing a project title substring or exact reference number, the search results should return all projects matching that criteria for the authenticated user.

**Validates: Requirements 6.5**

#### Property 14: Status Transition Integrity
*For any* project, status transitions should follow the valid workflow: pending → quoted → paid → in_progress → review → revision → completed, and status changes should be recorded in the status history with timestamp and user.

**Validates: Requirements 4.3, 5.3, 5.6, 8.4, 9.3, 10.7, 15.1, 15.2**

#### Property 15: Deadline Calculations
*For any* project with a deadline, the system should correctly calculate days remaining as (deadline - current_date), and flag projects as "due soon" when within 3 days or "overdue" when deadline has passed.

**Validates: Requirements 15.5, 15.6, 15.7**

### Quotation Properties

#### Property 16: Quotation Acceptance Workflow
*For any* quotation, when a client accepts it, the project status should update to "quoted" and payment instructions should be displayed to the client.

**Validates: Requirements 4.3, 5.1**

#### Property 17: Quotation Rejection Workflow
*For any* quotation, when a client rejects it, the project status should revert to "pending" and a notification should be sent to the designer.

**Validates: Requirements 4.7**

### Payment Properties

#### Property 18: Payment Proof File Validation
*For any* payment proof upload, image files under 5MB should be accepted, while non-image files or files over 5MB should be rejected.

**Validates: Requirements 5.2**

#### Property 19: Payment Verification Workflow
*For any* payment proof, when a designer verifies it, the project status should update to "in_progress" and a notification should be sent to the client.

**Validates: Requirements 5.6**

#### Property 20: Payment Rejection Workflow
*For any* payment proof, when a designer rejects it, the client should be able to re-upload a new payment proof and receive a notification about the rejection.

**Validates: Requirements 5.7**

### Messaging Properties

#### Property 21: Message Length Validation
*For any* message submission, messages with content up to 5000 characters should be accepted, while messages exceeding 5000 characters should be rejected.

**Validates: Requirements 7.2**

#### Property 22: Message Attachment Validation
*For any* message with file attachments, files under 5MB should be accepted, while files over 5MB should be rejected.

**Validates: Requirements 7.3**

#### Property 23: Message Persistence
*For any* message sent within a project, the message should be stored in the database with the sender's user_id, timestamp, and content, and should be retrievable when viewing the project.

**Validates: Requirements 7.4**

#### Property 24: Message Chronological Ordering
*For any* project with multiple messages, when displaying messages, they should be ordered by created_at timestamp in ascending order (oldest first).

**Validates: Requirements 7.6**

#### Property 25: Message Read Status
*For any* message, when the recipient views the message, the is_read flag should be set to true and read_at timestamp should be recorded.

**Validates: Requirements 7.7**

### Draft and Revision Properties

#### Property 26: Draft Upload Authorization
*For any* project, designers should be able to upload drafts only when project status is "in_progress", and uploads should be rejected for projects in other statuses.

**Validates: Requirements 8.1**

#### Property 27: Draft File Type Validation
*For any* draft file upload, files with extensions jpg, png, svg, pdf, psd, ai, or zip should be accepted, while other file types should be rejected.

**Validates: Requirements 8.2**

#### Property 28: Draft Version Numbering
*For any* project, when multiple drafts are uploaded, each draft should receive a sequential version number starting from 1, and all versions should be retrievable.

**Validates: Requirements 8.3**

#### Property 29: Draft File Download Access
*For any* draft file, clients associated with the project should be able to download the file, while users not associated with the project should be denied access.

**Validates: Requirements 8.7, 12.5**

#### Property 30: Revision Request Validation
*For any* revision request, the request should require notes between 10 and 2000 characters, and requests without notes or with notes outside this range should be rejected.

**Validates: Requirements 9.2**

#### Property 31: Revision Count Tracking
*For any* project, the system should accurately count the number of revisions requested and compare it against the quotation's revision_count limit.

**Validates: Requirements 9.5**

#### Property 32: Revision Limit Notification
*For any* project, when the number of revisions requested exceeds the quotation's revision_count limit, notifications should be sent to both the client and designer.

**Validates: Requirements 9.6**

#### Property 33: Draft Approval Enables Deliverables
*For any* draft, when a client approves it, the system should allow the designer to upload deliverable files for that project.

**Validates: Requirements 9.7, 10.1**

### Deliverable Properties

#### Property 34: Deliverable File Size Validation
*For any* deliverable file upload, files up to 50MB should be accepted, while files over 50MB should be rejected.

**Validates: Requirements 10.2**

#### Property 35: Multiple Deliverables Support
*For any* project, the system should allow uploading multiple deliverable files, and all uploaded deliverables should be associated with the project and downloadable.

**Validates: Requirements 10.3, 10.5**

#### Property 36: Project Completion Workflow
*For any* project with uploaded deliverables, when a designer marks the project as completed, the project status should update to "completed" and completed_at timestamp should be recorded.

**Validates: Requirements 10.6, 10.7**

### Notification Properties

#### Property 37: Event-Driven Notifications
*For any* project event (creation, quotation submission, payment upload, message sent, draft upload, revision request, deliverable upload), a notification should be created for the relevant recipient user(s).

**Validates: Requirements 3.6, 4.4, 5.4, 7.5, 8.5, 9.4, 10.4, 11.1**

#### Property 38: Unread Notification Count
*For any* user, the unread notification count displayed should equal the number of notifications where is_read = false for that user.

**Validates: Requirements 11.2**

#### Property 39: Notification Read Status Update
*For any* notification, when a user views it, the is_read flag should be set to true and read_at timestamp should be recorded.

**Validates: Requirements 11.4**

#### Property 40: Notification Retention
*For any* notification, it should remain in the database and be accessible for at least 30 days after creation.

**Validates: Requirements 11.5**

#### Property 41: Critical Event Email Notifications
*For any* critical event (new project creation, payment verification, deliverable upload), an email notification should be queued to the relevant user's email address.

**Validates: Requirements 11.6**

#### Property 42: Email Notification Preferences
*For any* user with email notifications disabled in preferences, non-critical email notifications should not be sent, while critical notifications should still be sent.

**Validates: Requirements 11.7**

### File Management Properties

#### Property 43: Unique Filename Generation
*For any* file upload, the system should generate a unique stored filename that differs from the original filename, preventing filename collisions across multiple uploads.

**Validates: Requirements 12.2**

#### Property 44: File-Project Association
*For any* uploaded file, the file record should maintain a foreign key reference to its associated project, and querying files by project_id should return all files for that project.

**Validates: Requirements 12.7**

### Service Type Management Properties

#### Property 45: Service Type CRUD Operations
*For any* designer user, they should be able to create service types with name, description, icon, and price ranges, and retrieve those service types with all fields intact.

**Validates: Requirements 13.2, 13.3**

#### Property 46: Active Service Type Display
*For any* service type, only those with is_active = true should appear on the public landing page, while inactive service types should be hidden.

**Validates: Requirements 13.4, 13.6**

#### Property 47: Service Type Soft Delete
*For any* service type, when deactivated (is_active set to false), the service type record should remain in the database and existing project associations should be preserved.

**Validates: Requirements 13.5, 13.7**

### Portfolio Management Properties

#### Property 48: Portfolio Item Creation
*For any* designer user, they should be able to create portfolio items with title, description, service_type_id, and images, and retrieve those items with all fields intact.

**Validates: Requirements 14.2**

#### Property 49: Portfolio Image Limit
*For any* portfolio item, uploading up to 5 images should succeed, while attempting to upload a 6th image should be rejected.

**Validates: Requirements 14.3**

#### Property 50: Portfolio Display Order
*For any* set of portfolio items, when displayed on the landing page, items should be ordered by the display_order field in ascending order.

**Validates: Requirements 14.4**

#### Property 51: Portfolio Publication Status
*For any* portfolio item, only those with is_published = true should appear on the public landing page, while unpublished items should be hidden.

**Validates: Requirements 14.5, 14.6**

### Search and Filter Properties

#### Property 52: Date Range Filtering
*For any* date range filter (start_date, end_date), the results should include only projects where created_at falls within the specified range (inclusive).

**Validates: Requirements 17.4**

#### Property 53: Combined Filter Logic
*For any* combination of filters (status, service_type, date range, search term), the results should satisfy all filter conditions simultaneously (AND logic).

**Validates: Requirements 17.5**

#### Property 54: Filter Result Count Accuracy
*For any* applied filters, the displayed result count should equal the actual number of projects returned by the filtered query.

**Validates: Requirements 17.6**

#### Property 55: Filter Reset Functionality
*For any* active filters, when the clear filters action is triggered, all filter parameters should be reset and the full unfiltered project list should be displayed.

**Validates: Requirements 17.7**

### Profile Management Properties

#### Property 56: Profile Update Operations
*For any* user, they should be able to update their name, phone, and profile_picture fields, and the updated values should be persisted and retrievable.

**Validates: Requirements 16.2**

#### Property 57: Email Change Authorization
*For any* email change request, the system should require the user's current password, and reject email changes without valid password verification.

**Validates: Requirements 16.3**

#### Property 58: Password Change Authorization
*For any* password change request, the system should require the user's current password, and reject password changes without valid current password verification.

**Validates: Requirements 16.4**

#### Property 59: Profile Validation
*For any* profile update, invalid data (e.g., malformed email, phone with non-numeric characters) should be rejected with validation errors.

**Validates: Requirements 16.5**

#### Property 60: Profile Completion Calculation
*For any* user, the profile completion percentage should be calculated as (filled_fields / total_fields) * 100, where filled_fields counts non-null optional fields.

**Validates: Requirements 16.6**

#### Property 61: Client Invoicing Fields
*For any* client user, they should be able to set and update company_name and address fields, and these values should be persisted and retrievable.

**Validates: Requirements 16.7**

### Analytics Properties

#### Property 62: Project Count by Status
*For any* set of projects, the analytics should accurately count projects grouped by status, where the sum of all status counts equals the total project count.

**Validates: Requirements 19.1**

#### Property 63: Revenue Calculation
*For any* set of completed projects, the total revenue should equal the sum of all quotation prices for projects with status = "completed".

**Validates: Requirements 19.2**

#### Property 64: Monthly Revenue Aggregation
*For any* year, monthly revenue should be calculated by summing quotation prices for projects completed in each month, with months having no completions showing zero revenue.

**Validates: Requirements 19.3**

#### Property 65: Service Type Ranking
*For any* set of projects, service types should be ranked by the count of projects associated with each service type, with the most requested service type appearing first.

**Validates: Requirements 19.4**

#### Property 66: Average Completion Time
*For any* set of completed projects, the average completion time should be calculated as the mean of (completed_at - created_at) for all completed projects.

**Validates: Requirements 19.5**

#### Property 67: Client Registration Tracking
*For any* time period, the count of new client registrations should equal the number of users with role = "client" created within that period.

**Validates: Requirements 19.6**

#### Property 68: Analytics Date Range Filtering
*For any* date range applied to analytics, all calculations should include only projects where the relevant date field (created_at or completed_at) falls within the specified range.

**Validates: Requirements 19.7**

### Security Properties

#### Property 69: Server-Side Input Validation
*For any* form submission, invalid data should be rejected by server-side validation regardless of client-side validation state.

**Validates: Requirements 20.1**

#### Property 70: SQL Injection Prevention
*For any* user input used in database queries, the input should be parameterized or escaped to prevent SQL injection attacks, with no raw user input directly concatenated into SQL strings.

**Validates: Requirements 20.2**

#### Property 71: XSS Prevention
*For any* user-generated content displayed in views, the content should be HTML-escaped to prevent XSS attacks, with special characters converted to HTML entities.

**Validates: Requirements 20.3**

#### Property 72: CSRF Protection
*For any* state-changing form submission (POST, PUT, DELETE), requests without valid CSRF tokens should be rejected with 419 status code.

**Validates: Requirements 20.4**

#### Property 73: File MIME Type Validation
*For any* file upload, the system should validate both file extension and MIME type, rejecting files where the MIME type doesn't match the expected type for the extension.

**Validates: Requirements 20.5**

#### Property 74: Authentication Rate Limiting
*For any* IP address or user account, after a configured number of failed login attempts (e.g., 5) within a time window (e.g., 15 minutes), subsequent authentication attempts should be blocked temporarily.

**Validates: Requirements 20.6**

#### Property 75: Authentication Failure Logging
*For any* failed login attempt, the system should log the event with timestamp, attempted email/username, IP address, and failure reason.

**Validates: Requirements 20.7**


## Error Handling

### Error Handling Strategy

The platform implements a layered error handling approach:

1. **Validation Layer**: Form Request validation catches invalid input before processing
2. **Business Logic Layer**: Service classes throw domain-specific exceptions
3. **Infrastructure Layer**: Database and file system errors are caught and logged
4. **Presentation Layer**: User-friendly error messages displayed in UI

### Exception Hierarchy

```php
// Base exception
App\Exceptions\BantuDesainException extends Exception

// Domain exceptions
App\Exceptions\ProjectException extends BantuDesainException
App\Exceptions\QuotationException extends BantuDesainException
App\Exceptions\PaymentException extends BantuDesainException
App\Exceptions\FileUploadException extends BantuDesainException
App\Exceptions\AuthorizationException extends BantuDesainException

// Specific exceptions
ProjectNotFoundException extends ProjectException
InvalidProjectStatusException extends ProjectException
QuotationAlreadyExistsException extends QuotationException
PaymentVerificationException extends PaymentException
FileSizeLimitException extends FileUploadException
FileTypeNotAllowedException extends FileUploadException
UnauthorizedProjectAccessException extends AuthorizationException
```

### Error Response Format

#### API/AJAX Responses
```json
{
  "success": false,
  "message": "User-friendly error message",
  "errors": {
    "field_name": ["Validation error message"]
  },
  "code": "ERROR_CODE"
}
```

#### Validation Errors
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "title": ["The title field is required."],
    "deadline": ["The deadline must be a date after today."]
  }
}
```

### Error Handling by Component

#### File Upload Errors
- **File too large**: Return 413 status with message indicating size limit
- **Invalid file type**: Return 422 status with list of allowed types
- **Storage failure**: Log error, return 500 status with generic message
- **Malware detected**: Return 422 status, log security event

#### Authentication Errors
- **Invalid credentials**: Return 401 status with generic message (avoid revealing which field is wrong)
- **Account locked**: Return 429 status with lockout duration
- **Email not verified**: Return 403 status with verification reminder
- **Session expired**: Redirect to login with flash message

#### Authorization Errors
- **Insufficient permissions**: Return 403 status with access denied message
- **Project access denied**: Return 404 status (don't reveal project exists)
- **File access denied**: Return 404 status (don't reveal file exists)

#### Business Logic Errors
- **Invalid status transition**: Return 422 status with current status and allowed transitions
- **Revision limit exceeded**: Return 422 status with current count and limit
- **Quotation already exists**: Return 422 status with existing quotation info
- **Payment already verified**: Return 422 status with verification details

#### Database Errors
- **Connection failure**: Log error, return 503 status with maintenance message
- **Constraint violation**: Log error, return 422 status with user-friendly message
- **Deadlock**: Retry operation up to 3 times, then return 500 status

#### External Service Errors
- **Email sending failure**: Log error, queue for retry, show success to user (don't block workflow)
- **File storage failure**: Log error, rollback transaction, return 500 status

### Logging Strategy

#### Log Levels
- **Emergency**: System is unusable (database down)
- **Alert**: Immediate action required (disk full)
- **Critical**: Critical conditions (payment verification failed)
- **Error**: Runtime errors (file upload failed)
- **Warning**: Warning messages (revision limit approaching)
- **Notice**: Normal but significant (new user registration)
- **Info**: Informational messages (project created)
- **Debug**: Debug-level messages (query execution time)

#### What to Log
- All authentication attempts (success and failure)
- All authorization failures
- All file uploads and downloads
- All payment-related actions
- All project status changes
- All exceptions and errors
- Performance metrics for slow queries (>1s)

#### What NOT to Log
- Passwords (even hashed)
- CSRF tokens
- Session IDs
- Full credit card numbers (if added in future)
- Personal identification numbers

### User-Facing Error Messages

#### Validation Errors
- Clear, specific messages indicating what's wrong and how to fix it
- Example: "The deadline must be at least 1 day from today. Please select a later date."

#### System Errors
- Generic messages that don't reveal system internals
- Example: "We're experiencing technical difficulties. Please try again later."
- Log detailed error for debugging

#### Authorization Errors
- Don't reveal whether resources exist
- Example: "Project not found" (even if it exists but user lacks access)

### Error Recovery

#### Automatic Recovery
- **Database deadlocks**: Retry up to 3 times with exponential backoff
- **Email failures**: Queue for retry with exponential backoff (1min, 5min, 15min, 1hr)
- **File storage failures**: Retry once immediately, then fail

#### Manual Recovery
- **Failed payments**: Allow client to re-upload payment proof
- **Rejected quotations**: Allow designer to submit new quotation
- **Invalid files**: Show validation errors and allow re-upload

#### Data Integrity
- Use database transactions for multi-step operations
- Rollback on any failure within transaction
- Log all rollbacks for audit trail

## Testing Strategy

### Testing Approach

The Bantu Desain platform employs a comprehensive dual testing strategy combining traditional unit/integration tests with property-based testing to ensure correctness across all inputs.

### Testing Pyramid

```
                    ┌─────────────┐
                    │   E2E Tests │  (10%)
                    │  (Browser)  │
                    └─────────────┘
                  ┌───────────────────┐
                  │ Integration Tests │  (20%)
                  │  (Feature Tests)  │
                  └───────────────────┘
              ┌─────────────────────────────┐
              │      Unit Tests             │  (40%)
              │  (Models, Services, etc)    │
              └─────────────────────────────┘
          ┌───────────────────────────────────────┐
          │      Property-Based Tests             │  (30%)
          │  (Universal Properties Validation)    │
          └───────────────────────────────────────┘
```

### Property-Based Testing

#### Framework Selection
- **PHP**: Use `eris/eris` or `giorgiosironi/eris` for property-based testing
- Minimum 100 iterations per property test
- Each test references its design document property

#### Property Test Structure
```php
use Eris\Generator;
use Eris\TestTrait;

class ProjectPropertyTest extends TestCase
{
    use TestTrait;
    
    /**
     * Feature: bantu-desain-platform, Property 9: Project Creation Status and Notifications
     * For any valid project submission by a client, the system should create a project 
     * with status "pending", generate a unique reference number, and create notifications 
     * for all designer users.
     */
    public function testProjectCreationCreatesNotificationsForDesigners()
    {
        $this->forAll(
            Generator\associative([
                'title' => Generator\string(),
                'brief' => Generator\string()->withMinSize(50),
                'deadline' => Generator\date()->withMinDate('+1 day'),
                'service_type_id' => Generator\choose(1, 10)
            ])
        )->then(function ($projectData) {
            $client = User::factory()->client()->create();
            $designers = User::factory()->designer()->count(3)->create();
            
            $project = $this->projectService->createProject($projectData, $client);
            
            $this->assertEquals('pending', $project->status);
            $this->assertNotNull($project->reference_number);
            
            foreach ($designers as $designer) {
                $this->assertTrue(
                    Notification::where('user_id', $designer->id)
                        ->where('type', 'project_created')
                        ->exists()
                );
            }
        });
    }
}
```

#### Property Test Coverage
- All 75 correctness properties must have corresponding property tests
- Each test must run minimum 100 iterations
- Tests must use generators for all variable inputs
- Tests must verify universal properties, not specific examples

### Unit Testing

#### Unit Test Focus
- Specific examples demonstrating correct behavior
- Edge cases (empty inputs, boundary values, null handling)
- Error conditions and exception handling
- Individual method behavior in isolation

#### Unit Test Examples
```php
class ProjectTest extends TestCase
{
    public function testProjectReferenceNumberIsUnique()
    {
        $project1 = Project::factory()->create();
        $project2 = Project::factory()->create();
        
        $this->assertNotEquals($project1->reference_number, $project2->reference_number);
    }
    
    public function testProjectIsOverdueWhenDeadlinePassed()
    {
        $project = Project::factory()->create([
            'deadline' => Carbon::yesterday()
        ]);
        
        $this->assertTrue($project->isOverdue());
    }
    
    public function testProjectIsNotOverdueWhenDeadlineInFuture()
    {
        $project = Project::factory()->create([
            'deadline' => Carbon::tomorrow()
        ]);
        
        $this->assertFalse($project->isOverdue());
    }
}
```

#### Coverage Targets
- Models: 90% code coverage
- Services: 85% code coverage
- Controllers: 75% code coverage
- Overall: 80% code coverage

### Integration Testing

#### Feature Tests
Test complete user workflows through HTTP requests:

```php
class ProjectSubmissionTest extends TestCase
{
    public function testClientCanSubmitProjectRequest()
    {
        $client = User::factory()->client()->create();
        $serviceType = ServiceType::factory()->create();
        
        $response = $this->actingAs($client)->post('/projects', [
            'service_type_id' => $serviceType->id,
            'title' => 'Logo Design for Startup',
            'brief' => str_repeat('Detailed brief content. ', 10),
            'deadline' => Carbon::now()->addDays(7)->format('Y-m-d'),
            'budget_min' => 500000,
            'budget_max' => 1000000
        ]);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('projects', [
            'user_id' => $client->id,
            'title' => 'Logo Design for Startup',
            'status' => 'pending'
        ]);
    }
}
```

#### Integration Test Coverage
- Complete user workflows (registration → project → quotation → payment → delivery)
- Authentication and authorization flows
- File upload and download flows
- Notification delivery
- Email sending
- Database transactions and rollbacks

### End-to-End Testing

#### Browser Testing
Use Laravel Dusk for critical user journeys:

```php
class ProjectWorkflowTest extends DuskTestCase
{
    public function testCompleteProjectWorkflow()
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs(User::factory()->client()->create())
                    ->visit('/projects/create')
                    ->type('title', 'Logo Design')
                    ->type('brief', 'I need a modern logo...')
                    ->attach('files[]', storage_path('test-files/reference.jpg'))
                    ->press('Submit Project')
                    ->assertSee('Project submitted successfully');
        });
    }
}
```

#### E2E Test Coverage
- User registration and login
- Project submission with file uploads
- Quotation acceptance and payment
- Messaging with attachments
- Draft review and revision requests
- Final deliverable download

### Test Data Management

#### Factories
Use Laravel factories for generating test data:

```php
class ProjectFactory extends Factory
{
    public function definition()
    {
        return [
            'user_id' => User::factory()->client(),
            'service_type_id' => ServiceType::factory(),
            'reference_number' => 'PRJ-' . $this->faker->unique()->numerify('######'),
            'title' => $this->faker->sentence(),
            'brief' => $this->faker->paragraphs(3, true),
            'deadline' => $this->faker->dateTimeBetween('+1 week', '+3 months'),
            'budget_min' => $this->faker->numberBetween(500000, 2000000),
            'budget_max' => $this->faker->numberBetween(2000000, 5000000),
            'status' => 'pending'
        ];
    }
    
    public function quoted()
    {
        return $this->state(fn () => ['status' => 'quoted']);
    }
    
    public function inProgress()
    {
        return $this->state(fn () => ['status' => 'in_progress']);
    }
}
```

#### Seeders
Use seeders for consistent test environments:

```php
class TestDatabaseSeeder extends Seeder
{
    public function run()
    {
        // Create admin/designer user
        User::factory()->designer()->create([
            'email' => 'designer@test.com',
            'password' => bcrypt('password')
        ]);
        
        // Create test clients
        User::factory()->client()->count(5)->create();
        
        // Create service types
        ServiceType::factory()->count(6)->create();
        
        // Create sample projects in various states
        Project::factory()->pending()->count(3)->create();
        Project::factory()->quoted()->count(2)->create();
        Project::factory()->inProgress()->count(2)->create();
    }
}
```

### Continuous Integration

#### CI Pipeline
```yaml
# .github/workflows/tests.yml
name: Tests

on: [push, pull_request]

jobs:
  tests:
    runs-on: ubuntu-latest
    
    steps:
      - uses: actions/checkout@v2
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.1
          extensions: mbstring, pdo_mysql
          
      - name: Install Dependencies
        run: composer install --prefer-dist --no-progress
        
      - name: Copy Environment
        run: cp .env.testing .env
        
      - name: Generate Key
        run: php artisan key:generate
        
      - name: Run Migrations
        run: php artisan migrate --force
        
      - name: Run Unit Tests
        run: php artisan test --testsuite=Unit
        
      - name: Run Property Tests
        run: php artisan test --testsuite=Property
        
      - name: Run Feature Tests
        run: php artisan test --testsuite=Feature
        
      - name: Generate Coverage Report
        run: php artisan test --coverage --min=80
```

### Test Organization

#### Directory Structure
```
tests/
├── Unit/
│   ├── Models/
│   │   ├── UserTest.php
│   │   ├── ProjectTest.php
│   │   └── QuotationTest.php
│   ├── Services/
│   │   ├── ProjectServiceTest.php
│   │   ├── PaymentServiceTest.php
│   │   └── FileServiceTest.php
│   └── Helpers/
│       └── DateHelperTest.php
├── Property/
│   ├── AuthenticationPropertyTest.php
│   ├── ProjectPropertyTest.php
│   ├── QuotationPropertyTest.php
│   ├── PaymentPropertyTest.php
│   ├── MessagingPropertyTest.php
│   ├── FilePropertyTest.php
│   └── SecurityPropertyTest.php
├── Feature/
│   ├── Auth/
│   │   ├── RegistrationTest.php
│   │   └── LoginTest.php
│   ├── Projects/
│   │   ├── ProjectCreationTest.php
│   │   ├── ProjectListingTest.php
│   │   └── ProjectSearchTest.php
│   ├── Quotations/
│   │   └── QuotationWorkflowTest.php
│   └── Payments/
│       └── PaymentWorkflowTest.php
└── Browser/
    ├── ProjectWorkflowTest.php
    ├── MessagingTest.php
    └── FileUploadTest.php
```

### Testing Best Practices

#### Do's
- Write tests before or alongside implementation (TDD)
- Use descriptive test names that explain what is being tested
- Keep tests independent and isolated
- Use factories and seeders for test data
- Mock external dependencies (email, file storage)
- Test both happy paths and error cases
- Run tests before committing code

#### Don'ts
- Don't test framework functionality (Laravel's built-in features)
- Don't write tests that depend on execution order
- Don't use production database for testing
- Don't commit commented-out tests
- Don't skip tests without good reason
- Don't test implementation details, test behavior

### Performance Testing

#### Load Testing
- Use Apache JMeter or Laravel Telescope for performance profiling
- Test with realistic data volumes (1000+ projects, 10000+ messages)
- Identify and optimize slow queries (>100ms)
- Test file upload/download performance with various file sizes

#### Benchmarks
- Landing page load: <2 seconds
- Dashboard load: <1 second
- Project creation: <500ms
- File upload (5MB): <3 seconds
- Search results: <300ms
- Message send: <200ms

### Security Testing

#### Security Test Cases
- SQL injection attempts in all input fields
- XSS attempts in text fields and file uploads
- CSRF token validation on all state-changing requests
- Authentication bypass attempts
- Authorization bypass attempts (accessing other users' projects)
- File upload attacks (executable files, oversized files, malicious content)
- Rate limiting on authentication endpoints
- Session fixation and hijacking attempts

#### Security Tools
- Laravel's built-in security features (CSRF, XSS protection)
- Static analysis with PHPStan or Psalm
- Dependency vulnerability scanning with Composer audit
- Manual penetration testing before production deployment

---

## Implementation Notes

### Development Workflow

1. **Setup**: Install Laravel, configure database, install dependencies
2. **Database**: Create migrations, run migrations, create seeders
3. **Models**: Create models with relationships and scopes
4. **Services**: Implement business logic in service classes
5. **Controllers**: Create controllers for handling HTTP requests
6. **Views**: Build Blade templates with Tailwind CSS
7. **Livewire**: Add reactive components for real-time features
8. **Testing**: Write and run tests for each component
9. **Deployment**: Configure shared hosting, deploy application

### Deployment Considerations

#### Shared Hosting Requirements
- PHP 8.1 or higher
- MySQL 8.0 or higher
- Composer installed
- SSH access for deployment
- Sufficient disk space for file uploads (recommend 10GB+)
- SSL certificate for HTTPS

#### Deployment Steps
1. Upload files via FTP/SFTP or Git
2. Run `composer install --optimize-autoloader --no-dev`
3. Copy `.env.example` to `.env` and configure
4. Run `php artisan key:generate`
5. Run `php artisan migrate --force`
6. Run `php artisan storage:link`
7. Set proper file permissions (755 for directories, 644 for files)
8. Configure web server to point to `public` directory
9. Set up cron job for `php artisan schedule:run`
10. Configure email settings in `.env`

#### Performance Optimization
- Enable OPcache in PHP configuration
- Use Laravel's route caching: `php artisan route:cache`
- Use config caching: `php artisan config:cache`
- Use view caching: `php artisan view:cache`
- Optimize Composer autoloader: `composer dump-autoload --optimize`
- Enable database query caching where appropriate
- Use CDN for static assets if available
- Implement lazy loading for images

### Maintenance

#### Regular Tasks
- Monitor disk space for uploaded files
- Review and archive old notifications (>90 days)
- Backup database daily
- Backup uploaded files weekly
- Review error logs weekly
- Update dependencies monthly
- Review and optimize slow queries

#### Monitoring
- Set up Laravel Telescope for local debugging
- Use Laravel Horizon if using queues
- Monitor application logs for errors
- Track key metrics (project count, revenue, user registrations)
- Set up uptime monitoring
- Monitor database performance

---

**Document Version**: 1.0  
**Last Updated**: 2024  
**Status**: Ready for Implementation

