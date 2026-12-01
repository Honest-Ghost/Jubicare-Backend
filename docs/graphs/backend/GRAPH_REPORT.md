# Graph Report - backend  (2026-12-01)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 771 nodes · 2038 edges · 34 communities (18 shown, 16 thin omitted)
- Extraction: 91% EXTRACTED · 9% INFERRED · 0% AMBIGUOUS · INFERRED: 192 edges (avg confidence: 0.85)
- Token cost: 47,708 input · 484 output

## Community Hubs (Navigation)
- Appointment & Case Endpoints
- Dashboard Data Mapping
- Staff Scope Resolution
- User Authentication Service
- HTTP Middleware & Errors
- Patient & Activity Services
- Auth & Housekeeping Endpoints
- Master Data Management
- Database Filesystem Storage
- File Upload & Download
- Field Operations Endpoints
- Medicine Request Service
- Shared Service Utilities
- Patient Endpoints
- Base Request Validation
- Appointment Service
- Supply & Stock Endpoints
- Dashboard Analytics
- Database Schema Migrations
- Form Request Validation
- Case Submission Service
- Attendance & Vitals Rules
- Appointment Request Validation
- Dispensing & Stock Service
- Staff Scope & Dates
- Check-In Validation

## God Nodes (most connected - your core abstractions)
1. `AuthContext` - 120 edges
2. `Lookups` - 40 edges
3. `PatientService` - 29 edges
4. `ApiException` - 28 edges
5. `Dates` - 26 edges
6. `DatabaseFilesystemAdapter` - 26 edges
7. `Mapper` - 24 edges
8. `ApiRequest` - 24 edges
9. `Listing` - 23 edges
10. `StaffService` - 22 edges

## Surprising Connections (you probably didn't know these)
- `AppointmentController` --references--> `AppointmentService`  [EXTRACTED]
  app/Http/Controllers/AppointmentController.php → app/Services/AppointmentService.php
- `AppointmentController` --references--> `CaseService`  [EXTRACTED]
  app/Http/Controllers/AppointmentController.php → app/Services/CaseService.php
- `AuthController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/AuthController.php → app/Http/Controllers/Controller.php
- `FileController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/FileController.php → app/Http/Controllers/Controller.php
- `HousekeepingController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/HousekeepingController.php → app/Http/Controllers/Controller.php

## Import Cycles
- None detected.

## Communities (34 total, 16 thin omitted)

### Community 0 - "Appointment & Case Endpoints"
Cohesion: 0.07
Nodes (8): AppointmentController, Controller, DashboardController, FieldOpsController, MasterController, PatientController, StaffController, SupplyController

### Community 1 - "Dashboard Data Mapping"
Cohesion: 0.07
Nodes (23): {closure#1}(), {closure#1}(), {closure#2}(), {closure#11}(), {closure#5}(), {closure#6}(), {closure#8}(), {closure#1}() (+15 more)

### Community 2 - "Staff Scope Resolution"
Cohesion: 0.06
Nodes (9): ScopeResolver, {closure#9}(), {closure#6}(), StaffInsightsService, {closure#1}(), {closure#3}(), {closure#6}(), {closure#7}() (+1 more)

### Community 3 - "User Authentication Service"
Cohesion: 0.07
Nodes (4): User, AuthService, CaptchaImage, {closure#1}()

### Community 4 - "HTTP Middleware & Errors"
Cohesion: 0.07
Nodes (15): AssignRequestId, EnsureRole, SecurityHeaders, VerifyCookieOrigin, {closure#1}(), {closure#3}(), {closure#5}(), {closure#4}() (+7 more)

### Community 5 - "Patient & Activity Services"
Cohesion: 0.08
Nodes (10): {closure#20}(), {closure#9}(), ActivityService, {closure#2}(), FieldOpsService, {closure#5}(), {closure#6}(), PatientService (+2 more)

### Community 6 - "Auth & Housekeeping Endpoints"
Cohesion: 0.07
Nodes (7): AuthController, HousekeepingController, LoginRequest, ErrorRenderer, {closure#2}(), {closure#4}(), {closure#5}()

### Community 7 - "Master Data Management"
Cohesion: 0.07
Nodes (7): {closure#3}(), MasterRequest, {closure#1}(), {closure#3}(), MasterService, Csv, Listing

### Community 8 - "Database Filesystem Storage"
Cohesion: 0.10
Nodes (3): AppServiceProvider, {closure#1}(), DatabaseFilesystemAdapter

### Community 9 - "File Upload & Download"
Cohesion: 0.10
Nodes (6): FileController, UploadRequest, {closure#1}(), {closure#1}(), UploadService, DatabaseSeeder

### Community 10 - "Field Operations Endpoints"
Cohesion: 0.09
Nodes (3): {closure#1}(), DeviceReportRequest, CheckInService

### Community 13 - "Patient Endpoints"
Cohesion: 0.11
Nodes (3): {closure#1}(), {closure#2}(), {closure#4}()

### Community 14 - "Base Request Validation"
Cohesion: 0.16
Nodes (4): ApiRequest, {closure#1}(), ResetPasswordRequest, StaffRequest

### Community 15 - "Appointment Service"
Cohesion: 0.21
Nodes (4): {closure#2}(), AppointmentService, {closure#3}(), {closure#1}()

### Community 16 - "Supply & Stock Endpoints"
Cohesion: 0.12
Nodes (5): {closure#1}(), {closure#2}(), {closure#9}(), StockRequest, TransitionRequest

### Community 19 - "Form Request Validation"
Cohesion: 0.13
Nodes (4): ActivityRequest, FamilyRequest, MedicineRequestRequest, Options

### Community 20 - "Case Submission Service"
Cohesion: 0.18
Nodes (3): CaseService, {closure#1}(), {closure#3}()

### Community 22 - "Appointment Request Validation"
Cohesion: 0.18
Nodes (5): {closure#1}(), {closure#2}(), AppointmentRequest, AssignDoctorRequest, CaseSubmitRequest

## Knowledge Gaps
- **16 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `AuthContext` connect `Medicine Request Service` to `Appointment & Case Endpoints`, `Dashboard Data Mapping`, `Staff Scope Resolution`, `User Authentication Service`, `HTTP Middleware & Errors`, `Patient & Activity Services`, `Auth & Housekeeping Endpoints`, `Master Data Management`, `File Upload & Download`, `Field Operations Endpoints`, `Shared Service Utilities`, `Appointment Service`, `Dashboard Analytics`, `Case Submission Service`, `Village-Scoped Queries`, `Dispensing & Stock Service`, `Staff Scope & Dates`?**
  _High betweenness centrality (0.259) - this node is a cross-community bridge._
- **Should `Appointment & Case Endpoints` be split into smaller, more focused modules?**
  _Cohesion score 0.07015959048479374 - nodes in this community are weakly interconnected._
- **Why does `Lookups` connect `Dashboard Data Mapping` to `Staff Scope Resolution`, `User Authentication Service`, `Patient & Activity Services`, `Master Data Management`, `Database Filesystem Storage`, `Medicine Request Service`, `Appointment Service`, `Dashboard Analytics`, `Case Submission Service`, `Dispensing & Stock Service`?**
  _High betweenness centrality (0.096) - this node is a cross-community bridge._
- **Should `Dashboard Data Mapping` be split into smaller, more focused modules?**
  _Cohesion score 0.06542443064182195 - nodes in this community are weakly interconnected._
- **Why does `Listing` connect `Master Data Management` to `Appointment & Case Endpoints`, `Staff Scope Resolution`, `HTTP Middleware & Errors`, `Patient & Activity Services`, `Field Operations Endpoints`, `Shared Service Utilities`, `Patient Endpoints`, `Supply & Stock Endpoints`, `Case Submission Service`, `Appointment Request Validation`, `Village-Scoped Queries`, `Dispensing & Stock Service`?**
  _High betweenness centrality (0.090) - this node is a cross-community bridge._
- **Should `Staff Scope Resolution` be split into smaller, more focused modules?**
  _Cohesion score 0.06079664570230608 - nodes in this community are weakly interconnected._
- **Should `User Authentication Service` be split into smaller, more focused modules?**
  _Cohesion score 0.06693877551020408 - nodes in this community are weakly interconnected._