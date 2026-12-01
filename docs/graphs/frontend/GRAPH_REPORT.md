# Graph Report - frontend  (2026-12-01)

## Corpus Check
- cluster-only mode — file stats not available

## Summary
- 1500 nodes · 4443 edges · 93 communities (55 shown, 38 thin omitted)
- Extraction: 99% EXTRACTED · 1% INFERRED · 0% AMBIGUOUS · INFERRED: 26 edges (avg confidence: 0.85)
- Token cost: 51,590 input · 1,106 output

## Community Hubs (Navigation)
- Dashboard Panels
- API Error Handling
- Dashboard Date Filters
- Master Options Forms
- App Bootstrap Config
- Domain Enum Constants
- Appointment Search Routing
- Field List Components
- Status Badge Labels
- Patient Report Pages
- Auth API Schema
- Care Cases API
- Activity Appointment Forms
- App Constants Error Codes
- Offline Sync Database
- Medicine Requests API
- Supply Dispensing Schemas
- Speech Input Service
- Appointment Schemas
- Dashboard Field Ops API
- Staff Families API
- Date Formatting Utilities
- Endpoint Schema Registry
- Staff Schemas
- Insights Chart Schemas
- HTTP API Client
- Admin Master Routes
- Photo Capture Compression
- Patient Family Schemas
- Master Data Schemas
- Role Home Dashboards
- Medicine Request Log
- Prescription Case Forms
- Paged Table Export
- Doctor Case Views
- Medicine Requisition Form
- HTTP Interceptors Loading
- Admin Navigation Palette
- Geolocation Attendance
- Field Shell Navigation
- Case Details Form
- Master CRUD Page
- QR Code Scanning
- Reports Catalog Hub
- Staff Table Columns
- Appointment Patient Lookup
- Admin Chart Styling
- Route Guards Roles
- Staff Form Model
- Secure Image Lightbox
- Searchable Select Input
- Attendance Form
- Error Interceptor Dialogs
- Medicine Dispensing
- Auth Session Store
- Patient Summary Dialog
- User Profile Card
- Stock Listing
- Terms Dialog Shell
- Patient Search Service
- Device Logging
- Filter Bar
- Family List
- Online Status Sync
- Login Page
- Activity Form Component
- Admin Shell Layout
- Auth Shell Scene
- Data Table Component
- Brand Logos
- Master Form Dialog
- Staff Form Page
- Camp List
- Monthly Device Status
- Error Pages
- Command Palette
- OPD Card Printing
- Patient Profile Page
- Patient Report Rows
- Case List
- Case Status View
- Doctor Patients List
- Request Detail Dialog
- Stock Management
- Stock Row Editor
- Unique Code Input
- Patient History Items
- Camp Activities Page
- Access Lists
- Age Or DOB Input
- Prescription Lines Component
- Doctor Home

## God Nodes (most connected - your core abstractions)
1. `apiPath()` - 78 edges
2. `toApiError()` - 41 edges
3. `formatDate()` - 37 edges
4. `QueryParams` - 36 edges
5. `PATHS` - 34 edges
6. `AuthStore` - 29 edges
7. `ErrorStateComponent` - 27 edges
8. `SkeletonComponent` - 27 edges
9. `ToastService` - 24 edges
10. `Page` - 24 edges

## Surprising Connections (you probably didn't know these)
- `Level` --references--> `MasterEntity`  [EXTRACTED]
  src/app/shared/forms/cascading-location-select.component.ts → src/contracts/enums.ts
- `MasterDescriptor` --references--> `LocationKey`  [EXTRACTED]
  src/app/features/admin/master/master-descriptors.ts → src/app/shared/forms/cascading-location-select.component.ts
- `MasterDescriptor` --references--> `FilterField`  [EXTRACTED]
  src/app/features/admin/master/master-descriptors.ts → src/app/shared/ui/filter-bar.component.ts
- `MasterDescriptor` --references--> `TableColumn`  [EXTRACTED]
  src/app/features/admin/master/master-descriptors.ts → src/app/shared/ui/table.types.ts
- `PatientHit` --references--> `Gender`  [EXTRACTED]
  src/app/features/counsellor/appointments/patient-search.service.ts → src/contracts/enums.ts

## Import Cycles
- 2-file cycle: `src/contracts/route-table.ts -> src/contracts/routes.ts -> src/contracts/route-table.ts`

## Communities (93 total, 38 thin omitted)

### Community 0 - "Dashboard Panels"
Cohesion: 0.10
Nodes (18): AttentionItem, AttentionPanelComponent, ChartPanelComponent, PatientVisitsComponent, AdminChartComponent, NutritionGrowthComponent, PendingCasesComponent, injectLoadable() (+10 more)

### Community 1 - "API Error Handling"
Cohesion: 0.10
Nodes (24): ApiError, ErrorEnvelopeLike, FRIENDLY, TRUSTED_MESSAGE_CODES, FIELD_MAP, toAttendanceRequest(), DeviceForm, FamilyRegistrationComponent (+16 more)

### Community 2 - "Dashboard Date Filters"
Cohesion: 0.07
Nodes (20): DashboardFiltersComponent, toDate(), DashboardPage, DashboardFilters, day(), percentChange(), previousRange(), rangeLabel() (+12 more)

### Community 3 - "Master Options Forms"
Cohesion: 0.11
Nodes (13): MasterOptionsApi, AppointmentIdentityComponent, FamilyAdvanceFieldsComponent, AdvanceGroup, FamilyForm, AdvanceDetailsFieldsComponent, CascadingLocationSelectComponent, LEVELS (+5 more)

### Community 4 - "App Bootstrap Config"
Cohesion: 0.06
Nodes (19): AppComponent, appConfig, DATE_FORMATS, routes, APP_CONFIG, AppConfig, provideAppConfig(), BleDeviceBridge (+11 more)

### Community 5 - "Domain Enum Constants"
Cohesion: 0.06
Nodes (39): ACTIVITY_STATUSES, ASSIGNMENT_STATUSES, AttendanceState, CALL_OUTCOMES, CallOutcome, CASE_STATUSES, DEVICE_KEYS, DEVICE_STATUSES (+31 more)

### Community 6 - "Appointment Search Routing"
Cohesion: 0.10
Nodes (15): PATHS, AppointmentSearchState, SearchMode, AppointmentStatusComponent, PatientSearchPanelComponent, PatientHit, PatientQuery, COUNSELLOR_ROUTES (+7 more)

### Community 7 - "Field List Components"
Cohesion: 0.17
Nodes (9): FamilySummaryDialogComponent, FabComponent, PersonRowComponent, STOCK_TABS, StockTab, FilterValues, BluetoothStatusComponent, CellDefDirective (+1 more)

### Community 8 - "Status Badge Labels"
Cohesion: 0.07
Nodes (33): LABELS, TONES, AssignmentStatus, CaseStatus, Category, DeliveryStatus, DeviceKey, FeeType (+25 more)

### Community 9 - "Patient Report Pages"
Cohesion: 0.15
Nodes (13): PATIENT_COLUMNS, PregnantWomenPage, StaffListPage, crumbs(), injectPagedList(), ListPageComponent, Crumb, PageHeaderComponent (+5 more)

### Community 10 - "Auth API Schema"
Cohesion: 0.07
Nodes (23): AuthApi, ROLES, AuthUser, AuthUserSchema, CaptchaResponseSchema, LoginRequest, LoginRequestSchema, LoginResponse (+15 more)

### Community 11 - "Care Cases API"
Cohesion: 0.12
Nodes (18): AppointmentsApi, CasesApi, DispensingApi, CASE_STATUS_SCREENS, CaseSource, CaseView, fetchCaseViews(), fromCase() (+10 more)

### Community 12 - "Activity Appointment Forms"
Cohesion: 0.17
Nodes (22): isoDate(), ActivityForm, createActivityForm(), toActivityRequest(), createAppointmentForm(), hasContactOrCode(), newPatientValue(), toAppointmentRequest() (+14 more)

### Community 13 - "App Constants Error Codes"
Cohesion: 0.08
Nodes (26): API_VERSION_PREFIX, DATE_FORMATS, LOGIN_FAILED_MESSAGE, NumericRange, OPTIONS_SEARCH_LIMIT, PATTERNS, SESSION, VITAL_RANGES (+18 more)

### Community 14 - "Offline Sync Database"
Cohesion: 0.10
Nodes (9): MetaEntry, OfflineDb, OfflineSyncService, SyncProgress, PatientListPage, AppointmentListComponent, AppointmentRow, MasterBundle (+1 more)

### Community 15 - "Medicine Requests API"
Cohesion: 0.16
Nodes (9): Download, Page, QueryParams, MedicineRequestsApi, PatientsApi, PagedListOptions, apiPath(), MedicineRequestCreate (+1 more)

### Community 16 - "Supply Dispensing Schemas"
Cohesion: 0.07
Nodes (28): DELIVERY_STATUSES, DISPENSING_FILTERS, PageMetaSchema, CaseIdParamsSchema, DeliverResultSchema, DispensingListQuery, DispensingListQuerySchema, DispensingRowSchema (+20 more)

### Community 17 - "Speech Input Service"
Cohesion: 0.11
Nodes (10): collect(), SpeechInputError, SpeechInputService, SpeechLang, webError(), WebRecognition, WebRecognitionCtor, webRecognitionCtor() (+2 more)

### Community 18 - "Appointment Schemas"
Cohesion: 0.08
Nodes (25): AppointmentCreate, AppointmentCreated, AppointmentCreatedSchema, AppointmentCreateSchema, AppointmentListQuery, AppointmentListQuerySchema, AppointmentRowSchema, AppointmentStatusSummarySchema (+17 more)

### Community 19 - "Dashboard Field Ops API"
Cohesion: 0.12
Nodes (11): DashboardApi, FieldOpsApi, ActivityCreate, ActivityRow, ActivityUpdate, AttendanceLog, AttendanceUpsert, CheckInCreate (+3 more)

### Community 20 - "Staff Families API"
Cohesion: 0.14
Nodes (14): FamiliesApi, StaffApi, ResetPasswordData, ResetPasswordDialog, StaffRoleConfig, StaffRoleSlug, FamilyCreate, FamilyCreated (+6 more)

### Community 21 - "Date Formatting Utilities"
Cohesion: 0.11
Nodes (12): DateInput, formatDate(), formatDateTime(), relativeDayLabel(), todayIso(), toZoned(), CaseRecapComponent, CaseRecapDialogComponent (+4 more)

### Community 22 - "Endpoint Schema Registry"
Cohesion: 0.14
Nodes (20): empty, ENDPOINT_SCHEMAS, EndpointSchemas, A, ALL, C, D, FIELD (+12 more)

### Community 23 - "Staff Schemas"
Cohesion: 0.08
Nodes (24): APPLICABLE_VALUES, FIELD_ROLES, STAFF_ROLE_SLUGS, IsoDateSchema, MobileSchema, QueryBooleanSchema, CredentialsShape, DoctorOptionSchema (+16 more)

### Community 24 - "Insights Chart Schemas"
Cohesion: 0.08
Nodes (25): ATTACHMENT_KINDS, ATTENDANCE_STATES, CHART_KEYS, IdSchema, IsoDateTimeSchema, AttachmentKindSchema, ChartDataSchema, ChartKeyParamsSchema (+17 more)

### Community 25 - "HTTP API Client"
Cohesion: 0.14
Nodes (10): ApiClient, Envelope, filenameFrom(), toHttpParams(), QueryValue, HomeApi, AttachmentKind, PageMeta (+2 more)

### Community 26 - "Admin Master Routes"
Cohesion: 0.12
Nodes (16): ADMIN_ROUTES, masterPage(), staffRoutes(), blockCol, districtCol, id(), MASTER_DESCRIPTORS, MASTER_ROUTE_ENTITIES (+8 more)

### Community 27 - "Photo Capture Compression"
Cohesion: 0.12
Nodes (8): compressPhoto(), isAllowedImage(), AppointmentForm, AppointmentOtherFieldsComponent, PhotoCaptureComponent, Preview, UPLOADS, DoctorOption

### Community 28 - "Patient Family Schemas"
Cohesion: 0.09
Nodes (21): CATEGORIES, AdvanceDetailsShape, FamilyCreatedSchema, FamilyCreateSchema, FamilyRowSchema, LatestCase, LatestCaseSchema, MedicineLine (+13 more)

### Community 29 - "Master Data Schemas"
Cohesion: 0.10
Nodes (18): MASTER_ENTITIES, ListQueryShape, OptionSchema, MASTER_OPTIONS_LIMIT, MasterBundleSchema, MasterCreateSchema, MasterEntityIdParamsSchema, MasterEntityParamsSchema (+10 more)

### Community 30 - "Role Home Dashboards"
Cohesion: 0.23
Nodes (10): CounsellorHomeComponent, PharmacistHomeComponent, injectHomeQueue(), injectHomeSummary(), HomeCounter, HomeCountersComponent, HomeQueueComponent, HomeQueueRow (+2 more)

### Community 31 - "Medicine Request Log"
Cohesion: 0.14
Nodes (7): MedicineRequestMeta, Filters, MedicineLogPage, RequestDetailDialog, MedicineRequestsComponent, MedicineRequestStatus, MedicineRequestRow

### Community 32 - "Prescription Case Forms"
Cohesion: 0.17
Nodes (15): patientSummaryText(), whatsAppLink(), caseSubmitValue(), createCaseForm(), prescriptionRequired(), createPrescriptionArray(), noDuplicateMedicines(), PrescriptionArray (+7 more)

### Community 33 - "Paged Table Export"
Cohesion: 0.17
Nodes (4): saveBlob(), TableSectionComponent, PagedList, PAGINATION

### Community 34 - "Doctor Case Views"
Cohesion: 0.18
Nodes (9): CasePatientInfoComponent, DOCTOR_ROUTES, CaseRowComponent, DeliveryRowComponent, DateChipComponent, GenderAvatarComponent, OnlineStatusDotComponent, SectionPanelComponent (+1 more)

### Community 35 - "Medicine Requisition Form"
Cohesion: 0.16
Nodes (12): RequestFormComponent, createRequisitionArray(), createRequisitionLine(), lineKey(), noDuplicateLines(), RequisitionArray, RequisitionLineGroup, requisitionValue() (+4 more)

### Community 36 - "HTTP Interceptors Loading"
Cohesion: 0.15
Nodes (5): AUTH_PUBLIC_PATHS, authInterceptor(), LoadingService, TERMS, CaptchaResponse

### Community 37 - "Admin Navigation Palette"
Cohesion: 0.19
Nodes (10): ADMIN_CREATE, ADMIN_DESTINATIONS, ADMIN_NAV, NavGroup, NavLink, CREATE, PAGES, PaletteItem (+2 more)

### Community 38 - "Geolocation Attendance"
Cohesion: 0.14
Nodes (5): GeoFix, GeoResult, getCurrentFix(), MyAttendanceComponent, CheckIn

### Community 39 - "Field Shell Navigation"
Cohesion: 0.16
Nodes (10): ATTEND_TAB, COMMON_BOTTOM, COMMON_TOP, DrawerItem, FIELD_NAV, FIELD_TABS, HOME_TAB, ShellData (+2 more)

### Community 40 - "Case Details Form"
Cohesion: 0.17
Nodes (4): CaseDetailsComponent, CaseForm, CaseDetail, CaseSubmit

### Community 41 - "Master CRUD Page"
Cohesion: 0.25
Nodes (7): MasterApi, MasterCrudPage, MasterDescriptor, MasterFormData, Level, MasterEntity, MasterRow

### Community 42 - "QR Code Scanning"
Cohesion: 0.18
Nodes (6): DEFAULTS, FORM_FIELD_DEFAULTS, DetectorCtor, DetectorLike, QrScanButtonComponent, QrScanDialogComponent

### Community 43 - "Reports Catalog Hub"
Cohesion: 0.21
Nodes (11): ChartSpec, ANALYTICS_REPORTS, AnalyticsReport, findReport(), OPERATIONAL_REPORTS, OperationalReport, reportLink(), REPORTS_BASE (+3 more)

### Community 44 - "Staff Table Columns"
Cohesion: 0.14
Nodes (12): address, contact, district, location, name, pCode, pContact, pName (+4 more)

### Community 45 - "Appointment Patient Lookup"
Cohesion: 0.21
Nodes (6): prefillPatient(), syncPregnancyValidators(), unlockIdentity(), FillAppointmentComponent, PatientCandidate, PatientDetail

### Community 46 - "Admin Chart Styling"
Cohesion: 0.17
Nodes (7): FONT, LEGEND_LABELS, PALETTE, reducedMotion(), SERIES_COLORS, TICKS, TOOLTIP

### Community 47 - "Route Guards Roles"
Cohesion: 0.29
Nodes (7): FIELD_ROLES, authGuard(), guestGuard(), roleGuard(), roleMatch(), ROLE_HOME, Role

### Community 48 - "Staff Form Model"
Cohesion: 0.23
Nodes (9): createStaffForm(), orNull(), patchStaffForm(), staffCreateBody(), StaffForm, staffUpdateBody(), text(), Applicable (+1 more)

### Community 49 - "Secure Image Lightbox"
Cohesion: 0.20
Nodes (4): LightboxComponent, LightboxData, LightboxService, SecureImageComponent

### Community 51 - "Attendance Form"
Cohesion: 0.22
Nodes (6): AttendanceComponent, ATTENDANCE_RULES, AttendanceForm, createAttendanceForm(), patchFromLog(), totalRun()

### Community 52 - "Error Interceptor Dialogs"
Cohesion: 0.22
Nodes (4): toApiError(), errorInterceptor(), AssignDoctorDialogComponent, MasterSyncComponent

### Community 56 - "User Profile Card"
Cohesion: 0.32
Nodes (4): ProfileComponent, ProfileCardComponent, ProfileLine, ROLE_LABELS

### Community 65 - "Activity Form Component"
Cohesion: 0.33
Nodes (3): ActivityFormComponent, patchFromActivity(), ActivityStatus

### Community 74 - "Error Pages"
Cohesion: 0.60
Nodes (3): ErrorPageComponent, ForbiddenPageComponent, NotFoundPageComponent

## Knowledge Gaps
- **38 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `apiPath()` connect `Medicine Requests API` to `Master Options Forms`, `HTTP Interceptors Loading`, `Case Details Form`, `Master CRUD Page`, `Auth API Schema`, `Care Cases API`, `Offline Sync Database`, `Appointment Schemas`, `Dashboard Field Ops API`, `Staff Families API`, `Medicine Dispensing`, `Patient History Items`, `Endpoint Schema Registry`, `HTTP API Client`, `Photo Capture Compression`, `Family List`, `Stock Listing`?**
  _High betweenness centrality (0.048) - this node is a cross-community bridge._
- **Should `Dashboard Panels` be split into smaller, more focused modules?**
  _Cohesion score 0.10202655485674354 - nodes in this community are weakly interconnected._
- **Why does `formatDate()` connect `Date Formatting Utilities` to `Dashboard Panels`, `Prescription Case Forms`, `API Error Handling`, `Geolocation Attendance`, `Field List Components`, `Camp List`, `Patient Report Pages`, `Monthly Device Status`, `Care Cases API`, `Staff Table Columns`, `Offline Sync Database`, `Case List`, `Medicine Dispensing`, `Patient Summary Dialog`, `Device Logging`, `Medicine Request Log`?**
  _High betweenness centrality (0.026) - this node is a cross-community bridge._
- **Should `API Error Handling` be split into smaller, more focused modules?**
  _Cohesion score 0.10030165912518854 - nodes in this community are weakly interconnected._
- **Why does `LIMITS` connect `Activity Appointment Forms` to `Prescription Case Forms`, `Medicine Requisition Form`, `Master Options Forms`, `Domain Enum Constants`, `App Constants Error Codes`, `Staff Form Model`, `Supply Dispensing Schemas`, `Appointment Schemas`, `Attendance Form`, `Staff Families API`, `Staff Schemas`, `Photo Capture Compression`, `Patient Family Schemas`?**
  _High betweenness centrality (0.025) - this node is a cross-community bridge._
- **Should `Dashboard Date Filters` be split into smaller, more focused modules?**
  _Cohesion score 0.0743321718931475 - nodes in this community are weakly interconnected._
- **Should `Master Options Forms` be split into smaller, more focused modules?**
  _Cohesion score 0.11097560975609756 - nodes in this community are weakly interconnected._