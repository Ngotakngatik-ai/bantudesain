# Requirements Document

## Introduction

Bantu Desain is a full-featured design service platform that enables clients to request design work, communicate with designers, manage projects, and receive deliverables entirely through a web-based system. The platform eliminates the need for external communication tools by providing integrated messaging, file sharing, payment processing, and project tracking capabilities. Built on Laravel with MySQL, the system supports multiple design service types including logo design, branding, UI/UX design, and social media design.

## Glossary

- **Platform**: The Bantu Desain web application system
- **Client**: A registered user who requests and pays for design services
- **Designer**: An admin user who manages projects, creates designs, and delivers work
- **Project**: A design work request submitted by a Client with associated brief, files, and deliverables
- **Brief**: A document or description provided by the Client specifying design requirements
- **Quotation**: A price estimate provided by the Designer for a Project
- **Draft**: A work-in-progress design file uploaded by the Designer for Client review
- **Deliverable**: The final design file provided to the Client upon Project completion
- **Revision**: A modification request from the Client on a Draft or Deliverable
- **Payment_Proof**: An uploaded image or document showing bank transfer confirmation
- **Project_Status**: The current state of a Project (pending, quoted, paid, in_progress, review, revision, completed, cancelled)
- **Message**: A text communication between Client and Designer within a Project
- **Service_Type**: A category of design work (logo, branding, ui_ux, social_media, print, illustration)
- **Portfolio_Item**: A showcase design work displayed on the landing page
- **Notification**: An alert sent to users about Project updates or new Messages

## Requirements

### Requirement 1: User Registration and Authentication

**User Story:** As a potential client, I want to register and log in to the platform, so that I can request design services and manage my projects.

#### Acceptance Criteria

1. THE Platform SHALL provide a registration form accepting email, password, full name, and phone number
2. WHEN a user submits valid registration data, THE Platform SHALL create a Client account and send a verification email
3. WHEN a user submits login credentials, THE Platform SHALL authenticate the user and create a session
4. THE Platform SHALL hash all passwords using bcrypt before storage
5. WHEN a user requests password reset, THE Platform SHALL send a password reset link to the registered email
6. THE Platform SHALL maintain separate authentication for Client and Designer roles
7. WHEN a Designer logs in, THE Platform SHALL grant access to admin dashboard features

### Requirement 2: Landing Page and Portfolio Display

**User Story:** As a visitor, I want to view the company's services and portfolio, so that I can decide whether to use their design services.

#### Acceptance Criteria

1. THE Platform SHALL display a landing page with service descriptions for all Service_Types
2. THE Platform SHALL display at least 6 Portfolio_Items with images and descriptions
3. WHEN a visitor clicks a Portfolio_Item, THE Platform SHALL display the full project details in a modal or detail page
4. THE Platform SHALL display client testimonials on the landing page
5. THE Platform SHALL provide a contact section with business information
6. THE Platform SHALL use Tailwind CSS for responsive and modern styling
7. THE Platform SHALL load the landing page within 2 seconds on standard broadband connections

### Requirement 3: Project Request Submission

**User Story:** As a client, I want to submit a design project request with my requirements and reference files, so that designers can understand what I need.

#### Acceptance Criteria

1. WHEN a Client is authenticated, THE Platform SHALL display a project request form
2. THE Platform SHALL require Service_Type, project title, detailed Brief, deadline, and budget range
3. THE Platform SHALL allow Clients to upload up to 10 reference files with maximum 5MB per file
4. THE Platform SHALL accept image files (jpg, png, gif), documents (pdf, docx), and archives (zip)
5. WHEN a Client submits a valid project request, THE Platform SHALL create a Project with status "pending"
6. WHEN a Project is created, THE Platform SHALL send a Notification to all Designers
7. THE Platform SHALL display a confirmation message with the Project reference number

### Requirement 4: Quotation Management

**User Story:** As a designer, I want to provide price quotations for project requests, so that clients know the cost before work begins.

#### Acceptance Criteria

1. WHEN a Designer views a pending Project, THE Platform SHALL display all Brief details and uploaded files
2. THE Platform SHALL provide a quotation form accepting price, estimated delivery date, revision count, and terms
3. WHEN a Designer submits a Quotation, THE Platform SHALL update Project_Status to "quoted"
4. WHEN a Quotation is submitted, THE Platform SHALL send a Notification to the Client
5. THE Platform SHALL display the Quotation details to the Client in their dashboard
6. WHEN a Client views a Quotation, THE Platform SHALL provide accept and reject buttons
7. IF a Client rejects a Quotation, THEN THE Platform SHALL update Project_Status to "pending" and notify the Designer

### Requirement 5: Payment Processing

**User Story:** As a client, I want to pay for accepted quotations by uploading bank transfer proof, so that designers can start working on my project.

#### Acceptance Criteria

1. WHEN a Client accepts a Quotation, THE Platform SHALL display payment instructions with bank account details
2. THE Platform SHALL provide a Payment_Proof upload form accepting image files up to 5MB
3. WHEN a Client uploads Payment_Proof, THE Platform SHALL update Project_Status to "paid"
4. WHEN Payment_Proof is uploaded, THE Platform SHALL send a Notification to the Designer
5. THE Platform SHALL allow Designers to verify Payment_Proof and confirm payment
6. WHEN a Designer confirms payment, THE Platform SHALL update Project_Status to "in_progress"
7. IF Payment_Proof is invalid, THEN THE Platform SHALL allow Designers to reject it and request re-upload

### Requirement 6: Project Dashboard

**User Story:** As a user, I want to view all my projects in a dashboard, so that I can track their status and access project details.

#### Acceptance Criteria

1. WHEN a Client logs in, THE Platform SHALL display all Projects created by that Client
2. WHEN a Designer logs in, THE Platform SHALL display all Projects assigned to them
3. THE Platform SHALL display Project_Status, title, Service_Type, deadline, and last update date for each Project
4. THE Platform SHALL provide filter options for Project_Status
5. THE Platform SHALL provide search functionality by project title or reference number
6. WHEN a user clicks a Project, THE Platform SHALL navigate to the project detail page
7. THE Platform SHALL display unread Message count for each Project

### Requirement 7: Messaging System

**User Story:** As a user, I want to communicate with the other party within the project, so that we can discuss requirements and feedback without external tools.

#### Acceptance Criteria

1. WHEN a user views a Project detail page, THE Platform SHALL display a messaging interface
2. THE Platform SHALL allow users to send text Messages up to 5000 characters
3. THE Platform SHALL allow users to attach files to Messages with maximum 5MB per file
4. WHEN a user sends a Message, THE Platform SHALL store it with timestamp and sender information
5. WHEN a Message is sent, THE Platform SHALL send a Notification to the recipient
6. THE Platform SHALL display Messages in chronological order with sender name and timestamp
7. THE Platform SHALL mark Messages as read when the recipient views them
8. THE Platform SHALL update Message display in real-time using Alpine.js or Livewire

### Requirement 8: Draft Upload and Review

**User Story:** As a designer, I want to upload design drafts for client review, so that I can get feedback before finalizing the work.

#### Acceptance Criteria

1. WHILE Project_Status is "in_progress", THE Platform SHALL allow Designers to upload Draft files
2. THE Platform SHALL accept image files (jpg, png, svg), design files (psd, ai, figma links), and PDFs
3. THE Platform SHALL allow multiple Draft versions with version numbering
4. WHEN a Designer uploads a Draft, THE Platform SHALL update Project_Status to "review"
5. WHEN a Draft is uploaded, THE Platform SHALL send a Notification to the Client
6. THE Platform SHALL display all Draft versions with upload date and version number
7. THE Platform SHALL allow Clients to download Draft files

### Requirement 9: Revision Management

**User Story:** As a client, I want to request revisions on drafts, so that the final design meets my requirements.

#### Acceptance Criteria

1. WHEN a Client views a Draft, THE Platform SHALL provide approve and request revision buttons
2. WHEN a Client requests a Revision, THE Platform SHALL require revision notes up to 2000 characters
3. WHEN a Revision is requested, THE Platform SHALL update Project_Status to "revision"
4. WHEN a Revision is requested, THE Platform SHALL send a Notification to the Designer with revision notes
5. THE Platform SHALL track the number of Revisions used against the Quotation limit
6. WHEN Revision count exceeds the Quotation limit, THE Platform SHALL notify both parties
7. WHEN a Client approves a Draft, THE Platform SHALL allow the Designer to upload final Deliverables

### Requirement 10: Final Deliverable Management

**User Story:** As a designer, I want to upload final deliverables when the client approves the work, so that the project can be completed.

#### Acceptance Criteria

1. WHEN a Client approves a Draft, THE Platform SHALL allow Designers to upload Deliverable files
2. THE Platform SHALL accept all file types for Deliverables with maximum 50MB per file
3. THE Platform SHALL allow multiple Deliverable files per Project
4. WHEN a Designer uploads Deliverables, THE Platform SHALL send a Notification to the Client
5. THE Platform SHALL provide a download button for each Deliverable file
6. THE Platform SHALL allow Designers to mark the Project as completed after uploading Deliverables
7. WHEN a Project is marked completed, THE Platform SHALL update Project_Status to "completed"

### Requirement 11: Notification System

**User Story:** As a user, I want to receive notifications about project updates, so that I stay informed without constantly checking the platform.

#### Acceptance Criteria

1. WHEN a Project event occurs, THE Platform SHALL create a Notification for the relevant user
2. THE Platform SHALL display unread Notification count in the navigation bar
3. WHEN a user clicks the notification icon, THE Platform SHALL display a dropdown with recent Notifications
4. THE Platform SHALL mark Notifications as read when the user views them
5. THE Platform SHALL store Notifications for at least 30 days
6. THE Platform SHALL send email notifications for critical events (new Project, payment received, Deliverable uploaded)
7. THE Platform SHALL allow users to configure email notification preferences

### Requirement 12: File Storage and Management

**User Story:** As a user, I want all project files to be securely stored and easily accessible, so that I can reference them throughout the project lifecycle.

#### Acceptance Criteria

1. THE Platform SHALL store all uploaded files in a secure directory outside the web root
2. THE Platform SHALL generate unique filenames to prevent overwrites and conflicts
3. THE Platform SHALL validate file types and sizes before accepting uploads
4. THE Platform SHALL scan uploaded files for malware before storage
5. WHEN a user requests a file download, THE Platform SHALL verify the user has permission to access that file
6. THE Platform SHALL serve files through a secure download controller rather than direct URLs
7. THE Platform SHALL maintain file associations with Projects in the database

### Requirement 13: Service Type Management

**User Story:** As a designer, I want to manage available service types and their descriptions, so that clients understand what services we offer.

#### Acceptance Criteria

1. THE Platform SHALL provide an admin interface for managing Service_Types
2. THE Platform SHALL allow Designers to create Service_Types with name, description, and icon
3. THE Platform SHALL allow Designers to set base price ranges for each Service_Type
4. THE Platform SHALL display active Service_Types on the landing page
5. THE Platform SHALL allow Designers to deactivate Service_Types without deleting them
6. WHEN a Service_Type is deactivated, THE Platform SHALL hide it from the public landing page
7. THE Platform SHALL maintain Service_Type associations with existing Projects

### Requirement 14: Portfolio Management

**User Story:** As a designer, I want to manage portfolio items displayed on the landing page, so that potential clients can see our best work.

#### Acceptance Criteria

1. THE Platform SHALL provide an admin interface for managing Portfolio_Items
2. THE Platform SHALL allow Designers to create Portfolio_Items with title, description, Service_Type, and images
3. THE Platform SHALL allow up to 5 images per Portfolio_Item
4. THE Platform SHALL allow Designers to set display order for Portfolio_Items
5. THE Platform SHALL allow Designers to publish or unpublish Portfolio_Items
6. WHEN a Portfolio_Item is unpublished, THE Platform SHALL hide it from the landing page
7. THE Platform SHALL optimize Portfolio_Item images for web display

### Requirement 15: Project Status Tracking

**User Story:** As a user, I want to see the current status and history of my projects, so that I understand where we are in the process.

#### Acceptance Criteria

1. THE Platform SHALL maintain Project_Status for each Project
2. THE Platform SHALL record status change history with timestamp and user who made the change
3. THE Platform SHALL display a status timeline on the Project detail page
4. THE Platform SHALL use distinct colors for each Project_Status in the UI
5. THE Platform SHALL calculate and display days remaining until deadline
6. WHEN a deadline is within 3 days, THE Platform SHALL highlight the Project with a warning indicator
7. WHEN a deadline is passed, THE Platform SHALL highlight the Project with an overdue indicator

### Requirement 16: User Profile Management

**User Story:** As a user, I want to manage my profile information, so that my contact details and preferences are up to date.

#### Acceptance Criteria

1. THE Platform SHALL provide a profile page for editing user information
2. THE Platform SHALL allow users to update full name, phone number, and profile picture
3. THE Platform SHALL require current password verification before allowing email changes
4. THE Platform SHALL allow users to change their password by providing current and new passwords
5. WHEN a user updates their profile, THE Platform SHALL validate all input data
6. THE Platform SHALL display profile completion percentage to encourage complete profiles
7. THE Platform SHALL allow Clients to add company name and address for invoicing purposes

### Requirement 17: Search and Filter Functionality

**User Story:** As a user with many projects, I want to search and filter my projects, so that I can quickly find specific projects.

#### Acceptance Criteria

1. THE Platform SHALL provide a search input on the dashboard accepting project title or reference number
2. THE Platform SHALL provide filter dropdowns for Project_Status and Service_Type
3. WHEN a user enters search criteria, THE Platform SHALL update the project list within 500ms
4. THE Platform SHALL provide a date range filter for project creation date
5. THE Platform SHALL allow combining multiple filters simultaneously
6. THE Platform SHALL display the count of filtered results
7. THE Platform SHALL provide a clear filters button to reset all search criteria

### Requirement 18: Responsive Design

**User Story:** As a user on mobile devices, I want the platform to work well on my device, so that I can manage projects on the go.

#### Acceptance Criteria

1. THE Platform SHALL use Tailwind CSS responsive utilities for all layouts
2. THE Platform SHALL display properly on screen widths from 320px to 2560px
3. THE Platform SHALL provide a mobile-friendly navigation menu using hamburger icon on small screens
4. THE Platform SHALL optimize touch targets to be at least 44x44 pixels on mobile devices
5. THE Platform SHALL use responsive images that scale appropriately for different screen sizes
6. THE Platform SHALL maintain functionality on iOS Safari, Android Chrome, and desktop browsers
7. THE Platform SHALL test layouts on mobile, tablet, and desktop viewport sizes

### Requirement 19: Admin Dashboard Analytics

**User Story:** As a designer, I want to see analytics about projects and revenue, so that I can understand business performance.

#### Acceptance Criteria

1. THE Platform SHALL display total Projects count grouped by Project_Status
2. THE Platform SHALL calculate and display total revenue from completed Projects
3. THE Platform SHALL display revenue trends by month for the current year
4. THE Platform SHALL show the most requested Service_Types
5. THE Platform SHALL display average project completion time
6. THE Platform SHALL show Client count and new Client registrations per month
7. THE Platform SHALL provide date range selection for analytics data

### Requirement 20: Data Validation and Security

**User Story:** As a platform owner, I want all user inputs to be validated and secured, so that the system is protected from malicious attacks.

#### Acceptance Criteria

1. THE Platform SHALL validate all form inputs on both client-side and server-side
2. THE Platform SHALL sanitize all user inputs before database storage to prevent SQL injection
3. THE Platform SHALL escape all output data to prevent XSS attacks
4. THE Platform SHALL implement CSRF protection on all forms
5. THE Platform SHALL enforce file upload restrictions by validating MIME types and file extensions
6. THE Platform SHALL rate-limit authentication attempts to prevent brute force attacks
7. THE Platform SHALL log all authentication failures and suspicious activities
