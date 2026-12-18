# HomeFix — Requirements Traceability Matrix

This matrix links each requirement to where it is designed, built and tested:

**requirement → design (SDD) → route → controller@method → service / repository → automated tests → manual test case**

- Requirement numbers follow the SRS. Requirements added in Phase 2 are marked **(new)**.
- Every class and method named here exists in the code. Every test is in `tests/` and runs with `composer test`: 242 tests, all passing.
- Manual test-case IDs (`TC-…`) are defined and run in the Testing Document, `documentation/3-Testing/TESTING.docx`.
- "SDD Fig. n" points to a figure in `documentation/2-SDD/SDD.docx`.

**Status of every requirement below: Implemented.**

---

## 1. Authentication and accounts (FR-1.x)

| FR | Requirement | Design | Route(s) | Controller@method | Service / repository | Automated tests | Manual TC |
|---|---|---|---|---|---|---|---|
| FR-1.1 | Customer sign-up and sign-in | SDD Fig. 2, 8 | `GET/POST /customer/signup`, `GET/POST /customer/login` | `RegisterController@show/store`, `AuthController@showLogin/login` | `UserService::registerCustomer`, `AuthService::attempt`, `CustomerFactory` (Factory Method `UserFactory::make`) | `UserServiceTest::testRegistersCustomerWithNormalisedEmailHashedPasswordAndProfile`, `…testCustomerValidationMessages`, `…testEmailMustBeUniqueAcrossAllRolesForNewAccounts`, `AuthServiceTest::testSuccessfulLoginStoresUserAndRotatesCsrf`, `UserFactoryTest::testEachCreatorBuildsItsOwnProduct`, `…testSharedStepsLiveInTheCreatorAndPhoneIsOverriddenForAdmins` | TC-AUTH-01, TC-AUTH-02, TC-VAL-01, TC-VAL-02, TC-VAL-03, TC-VAL-08 |
| FR-1.2 | Technician sign-up (with specialty) and sign-in | SDD Fig. 3, 8 | `GET/POST /technician/signup`, `GET/POST /technician/login` | `RegisterController@show/store`, `AuthController@login` | `UserService::registerTechnician` (dispatches `TechnicianRegistered`) | `UserServiceTest::testTechnicianNeedsAnActiveCategoryAndValidExperience`, `…testNewTechnicianIsAnnouncedToActiveAdmins`, `…testPhoneIsUniquePerRoleOnly` | TC-AUTH-03 |
| FR-1.3 | Admin sign-in; new admins only created by an admin | SDD Fig. 4 | `GET/POST /admin/login`, `GET /admin/admins`, `GET/POST /admin/admins/new` | `AuthController@login`, `AdminAccountController@index/create/store` | `UserService::createAdmin` | `UserServiceTest::testCreateAdminHasNoPhoneAndIsAudited`, `AuthServiceTest::testAccountOfAnotherRoleCannotLogInThroughThisPortal` | TC-ADM-10, TC-AUTH-04 |
| FR-1.4 | Role-based access on every protected route | SDD §3.5, Fig. 8 | all `/customer/*`, `/technician/*`, `/admin/*` | `AuthMiddleware`, `RoleMiddleware`, `GuestMiddleware` | `AuthService::user` | `AuthMiddlewareTest` (6 tests), `RouterTest::testGroupAppliesMiddlewareOnlyInsideGroup`, `KernelTest::testMiddlewareRunsInDeclaredOrderWithParams` | TC-AUTH-02, TC-AUTH-08, TC-AUTH-10, TC-SEC-02, TC-SEC-03 |
| FR-1.5 | Logout ends the session and expires the cookie | SDD §3.6 | `POST /logout` | `AuthController@logout` | `AuthService::logout`, `Session` | `AuthServiceTest::testUserIsReloadedFromRepositoryAndLogoutClearsIt`, `…testForgetUserKeepsTheSessionForFlashMessages` | TC-AUTH-05 |
| FR-1.6 **(new)** | Login throttling; one generic error message | SDD Fig. 8, D8, D11 | `POST /{role}/login` | `AuthController@login` | `AuthService::attempt/lockoutRemaining`, `LoginAttemptRepository` | `AuthServiceTest::testFiveFailuresLockTheEmailAndIpForFiveMinutes`, `…testFailuresOutsideTheWindowDoNotCount`, `…testWrongPasswordAndUnknownEmailGiveTheSameGenericError`, `…testSuspendedMessageOnlyAfterCorrectPassword`, `RepositoriesTest::testLoginAttemptsWindowAndClear` | TC-AUTH-06, TC-AUTH-09, TC-SEC-07 |
| FR-1.7 **(new)** | View and edit own profile; change password (all roles) | SDD §6.1 | `GET/POST /profile`, `POST /profile/password` | `ProfileController@edit/update/updatePassword` | `UserService::updateProfile/changePassword` | `UserServiceTest::testUpdateProfileAllowsKeepingOwnPhone`, `…testChangePasswordChecksCurrentAndStrength`, `RepositoriesTest::testProfileAndPasswordUpdates` | TC-AUTH-07 |

## 2. Customer (FR-2.x)

| FR | Requirement | Design | Route(s) | Controller@method | Service / repository | Automated tests | Manual TC |
|---|---|---|---|---|---|---|---|
| FR-2.1 | Create a request with up to 3 photos; edit while pending | SDD Fig. 9, 15 | `GET /customer/requests/new`, `POST /customer/requests`, `GET/POST /customer/requests/{id}/edit` | `CustomerRequestController@create/store/edit/update` | `RequestService::create/update`, `ServiceRequestBuilder` (Builder), `UploadService::store/delete`, `Validator` | `CustomerModuleTest::testCreatesPendingRequestWithStoredPhotos`, `ServiceRequestBuilderTest::testBuildsAPendingRequestFromOnlyTheStepsCalled`, `…testRejectsEmptyDistrictLocationDetailsAndPreferredTime`, `…testValidationMessages`, `…testRejectsMoreThanThreePhotosAndNonImages`, `…testEditWhilePendingCanRemoveAndAddPhotosWithinTheLimit`, `…testCannotEditOnceAssignedOrSomeoneElsesRequest`, `ValidatorTest::testImageRulesCheckRealMimeTypeAndSize`, `…testImageHeaderDimensionsAndUploadErrors`, `RepositoriesTest::testRequestCreateEditAttachmentsAndJoinedFields` | TC-CUS-01, TC-CUS-02, TC-CUS-08, TC-VAL-04, TC-VAL-05, TC-VAL-10 |
| FR-2.2 | Request history with status badges and dashboard stats | SDD §6.1 | `GET /customer/dashboard`, `GET /customer/requests`, `GET /customer/requests/{id}` | `DashboardController@customer`, `CustomerRequestController@index/show` | `RequestService::history/findOwned`, `StatsRepository` | `CustomerModuleTest::testHistoryShowsOnlyOwnRequestsNewestFirst`, `RepositoriesTest::testDashboardCounters`, `ContainerViewHelpersTest::testStatusLabelsAndBadgeClassesMatchPhase1Mapping` | TC-CUS-03 |
| FR-2.3 | Compare offers (sort by price, rating, ETA); accept one in a single transaction | SDD Fig. 7, 11 | `GET /customer/requests/{id}?sort=`, `POST /customer/requests/{id}/offers/{offer}/accept` | `CustomerRequestController@show/acceptOffer` | `OfferService::forRequest/accept`, `OfferSorter` + strategies, `OfferRepository::accept`, `Database::transaction` | `OfferSorterTest` (5 tests), `CustomerModuleTest::testOffersAreSortedWithTheChosenStrategy`, `…testAcceptAssignsTechnicianRejectsOthersAndNotifies`, `…testAcceptGuards`, `RepositoriesTest::testAcceptOfferIsOneTransaction`, `…testAcceptRefusesUnverifiedTechnicianAndChangesNothing` | TC-CUS-04, TC-CUS-05 |
| FR-2.4 | Review a completed job once, then edit it; rating recalculated | SDD Fig. 12 | `POST /customer/requests/{id}/review` | `CustomerRequestController@review` | `ReviewService::submit`, `ReviewRepository::refreshRating` | `CustomerModuleTest::testReviewOnlyForCompletedJobsThenEditable`, `…testCannotReviewSomeoneElsesJob`, `RepositoriesTest::testReviewsRecalculateTechnicianRating`, `UserFactoryTest::testRatingLabelShowsNewWithoutReviews` | TC-CUS-06, TC-VAL-07 |
| FR-2.5 **(new)** | Cancel own request while pending or accepted | SDD Fig. 15 | `POST /customer/requests/{id}/cancel` | `CustomerRequestController@cancel` | `RequestService::cancel`, `RequestStatus::isCancellable` | `CustomerModuleTest::testCancelWhilePendingClosesOffersAndNotifiesTechnicians`, `…testCancelAfterAcceptNotifiesAssignedTechnicianButNotOnceWorkStarted`, `RequestStatusTest::testCustomerRules`, `RepositoriesTest::testCancelRejectsPendingOffers` | TC-CUS-07, TC-CUS-08 |

## 3. Technician (FR-3.x)

| FR | Requirement | Design | Route(s) | Controller@method | Service / repository | Automated tests | Manual TC |
|---|---|---|---|---|---|---|---|
| FR-3.1 | Feed of open requests in own specialty, `?area=` filter; other specialties read only | SDD §6.1 | `GET /technician/requests`, `GET /technician/requests/other` | `TechnicianController@feed/other` | `TechnicianService::feed/otherSpecialties`, `ServiceRequestRepository::openForTechnician/openOutsideCategory` | `TechnicianServiceTest::testFeedShowsOpenRequestsInOwnSpecialtyWithAreaFilter`, `RepositoriesTest::testTechnicianFeedOfferLifecycleAndJobProgress` | TC-TEC-01 |
| FR-3.2 | Send, edit or withdraw an offer; "accept customer budget"; only verified, active technicians | SDD Fig. 10, 16 | `POST /technician/requests/{id}/offers`, `POST /technician/offers/{id}`, `POST /technician/offers/{id}/withdraw`, `GET /technician/offers` | `TechnicianController@submitOffer/updateOffer/withdrawOffer/offers` | `TechnicianService::submitOffer/updateOffer/withdrawOffer/myOffers` | `TechnicianServiceTest::testSubmitOfferNotifiesCustomerAndShowsInFeed`, `…testAcceptBudgetUsesThePostedBudgetNotTheSubmittedPrice`, `…testServerSideGuardsOnSubmit`, `…testSuspendedTechnicianIsBlocked`, `…testOfferValidationMessages`, `…testEditWithdrawAndResubmit`, `…testCannotTouchOtherTechniciansOffersOrClosedOnes` | TC-SEC-08, TC-TEC-02, TC-TEC-03, TC-TEC-04, TC-TEC-07, TC-TEC-08, TC-VAL-06 |
| FR-3.3 | Start job and mark completed (assigned technician only); customer contact after assignment | SDD Fig. 12, 15 | `GET /technician/jobs`, `POST /technician/jobs/{id}/start`, `POST /technician/jobs/{id}/complete` | `TechnicianController@jobs/startJob/completeJob` | `TechnicianService::activeJobs/startJob/completeJob`, `ServiceRequestRepository::startJob/completeJob` | `TechnicianServiceTest::testStartThenCompleteByAssignedTechnicianOnly`, `…testJobListsSplitActiveAndCompleted`, `RequestStatusTest::testLifecycleTransitions` | TC-TEC-05, TC-TEC-09 |
| FR-3.4 | Verification badge, rating, completed jobs, received reviews (hidden excluded) | SDD §6.1 | `GET /technician/dashboard`, `GET /technician/reviews` | `DashboardController@technician`, `TechnicianController@reviews` | `TechnicianService::profile/completedJobs` | `RepositoriesTest::testCompletedJobsCarryTheReviewIncludingHiddenFlag`, `UserFactoryTest::testUserModelHelpers` | TC-ADM-06, TC-TEC-06 |

## 4. Administrator (FR-4.x)

| FR | Requirement | Design | Route(s) | Controller@method | Service / repository | Automated tests | Manual TC |
|---|---|---|---|---|---|---|---|
| FR-4.1 | Platform KPIs from the database | SDD §6.1 | `GET /admin/dashboard` | `DashboardController@admin` | `StatsRepository` | `RepositoriesTest::testDashboardCounters` | TC-ADM-01 |
| FR-4.2 | Verify or revoke a technician (records who and when; notifies; audits) | SDD Fig. 13 | `GET /admin/technicians`, `POST /admin/technicians/{id}/verify`, `…/revoke` | `UserModerationController@technicians/verify/revoke` | `ModerationService::verifyTechnician/revokeTechnician`, `UserRepository::setVerified` | `ModerationServiceTest::testVerifyRecordsTheAdminNotifiesAndAudits`, `…testRevokeKeepsTheReasonInTheNotificationAndAudit`, `…testVerificationTargetsTechniciansOnly`, `RepositoriesTest::testTechnicianDirectoryListsPendingFirstAndVerificationIsRecorded` | TC-ADM-02 |
| FR-4.3 | Suspend or reactivate customers and technicians; a signed-in user is signed out on the next request | SDD §3.5 | `GET /admin/customers`, `POST /admin/users/{id}/suspend`, `…/reactivate` | `UserModerationController@customers/suspend/reactivate` | `ModerationService::suspendUser/reactivateUser`, `AuthMiddleware` | `ModerationServiceTest::testSuspendAndReactivateToggleStatusWithGuards`, `…testAdminAccountsCannotBeSuspendedHere`, `AuthMiddlewareTest::testUserSuspendedMidSessionIsSignedOut` | TC-ADM-03, TC-AUTH-09 |
| FR-4.4 | Categories: create, list with counts, rename, enable/disable, delete only when unused | SDD §5.3, D20 | `GET/POST /admin/categories`, `POST /admin/categories/{id}/update`, `…/toggle`, `…/delete` | `CategoryController@index/store/update/toggle/destroy` | `CategoryService` | `CategoryServiceTest` (7 tests), `RepositoriesTest::testCategoryCrudRefusesToDeleteACategoryInUse` | TC-ADM-04, TC-VAL-09 |
| FR-4.5 | Cancel any request with a required reason; hide or restore reviews | SDD Fig. 15, D19 | `GET /admin/requests`, `POST /admin/requests/{id}/cancel`, `GET /admin/reviews`, `POST /admin/reviews/{id}/hide`, `…/restore` | `MarketplaceController@requests/cancelRequest/reviews/hideReview/restoreReview` | `ModerationService::cancelRequest/hideReview/restoreReview` | `ModerationServiceTest::testCancelRequiresAReason`, `…testCancelNotifiesCustomerAndOfferingTechniciansAndAudits`, `…testAdminCanStopAJobInProgressButNotAFinishedOne`, `…testHideAndRestoreReviewWithAudit`, `RequestStatusTest::testOnlyAnAdminCanStopAJobInProgress`, `RepositoriesTest::testAdminCancelStopsAJobInProgressAndTheAuditLogNamesIt`, `…testHidingAReviewKeepsTheRatingAggregate` | TC-ADM-05, TC-ADM-06 |
| FR-4.6 **(new)** | Menu Manager: CRUD on the self-referencing menu, choose parent, reorder, no cycles | SDD Fig. 14, §5.5, D21 | `GET/POST /admin/menu`, `POST /admin/menu/{id}/update`, `…/toggle`, `…/move`, `…/delete` | `MenuController@index/store/update/toggle/move/destroy` | `MenuManagerService`, `MenuService::buildTree/wouldCreateCycle/markActive` | `MenuManagerServiceTest` (12 tests), `MenuServiceTest` (7 tests), `MigratorTest::testMenuTreeIsSelfReferencingAndTwoLevelsDeep`, `RepositoriesTest::testMenuFromDatabaseBuildsTheSeededTree`, `…testMenuCrudKeepsAnItemThatStillHasChildren` | TC-ADM-07 |
| FR-4.7 **(new)** | Audit log of admin actions | SDD Fig. 13 | `GET /admin/audit-log` | `AuditLogController@index` | `AuditService`, `WriteAuditLogListener` | `AuditServiceTest` (3 tests), `EventDispatcherTest::testAuditListenerRecordsAdminEventsOnly` | TC-ADM-08 |

## 5. Notifications (FR-5.x)

| FR | Requirement | Design | Route(s) | Controller@method | Service / repository | Automated tests | Manual TC |
|---|---|---|---|---|---|---|---|
| FR-5.1 **(new)** | Bell dropdown and notification page with real data; open marks read; mark all read; unread count refreshed every 60 s | SDD Fig. 7, 11, D22, D23 | `GET /notifications`, `GET /notifications/unread-count`, `POST /notifications/{id}/open`, `POST /notifications/{id}/read`, `POST /notifications/read-all` | `NotificationController@index/unreadCount/open/read/readAll` | `NotificationService`, `EventDispatcher`, `NotifyPartiesListener` | `NotificationServiceTest` (7 tests), `EventDispatcherTest` (7 tests), `RepositoriesTest::testNotificationsBelongToTheirOwner`, `…testNotificationHistoryPagesAndFindIsOwnerOnly` | TC-NOT-01, TC-NOT-02, TC-SEC-09 |

## 6. Public pages

| Req | Requirement | Route(s) | Controller@method | Automated tests | Manual TC |
|---|---|---|---|---|---|
| Landing | Categories, verified-technician count and average rating come from the database; search filters the cards | `GET /` | `HomeController@index` | `RepositoriesTest::testPublicLandingFiguresMatchTheData` | TC-PUB-01, TC-PUB-02 |
| Portal choice | Choose a portal | `GET /select-role` | `HomeController@selectRole` | — | TC-PUB-01, TC-PUB-02 |

---

## 7. Non-functional requirements

| NFR | Requirement | How it is met | Evidence |
|---|---|---|---|
| NFR-1.1 | Passwords stored as hashes | bcrypt via `password_hash`; Phase 1 hashes migrated unchanged | `UserServiceTest::testRegistersCustomer…HashedPassword…`, `MigratorTest::testCopiesPhase1AccountsAndIsRerunnable` |
| NFR-1.2 | CSRF protection on every POST | `CsrfMiddleware` (global) | `KernelTest::testPostWithoutCsrfTokenIsRejectedWith403`, `SessionCsrfTest` (6 tests), `CsrfMiddlewareTest`, `tools/security-smoke.php`; TC-SEC-01 |
| NFR-1.3 | No SQL injection | PDO prepared statements only | `tools/security-smoke.php` (SQL-injection logins), code review in Checkpoint 8; TC-SEC-05 |
| NFR-1.4 | No XSS | `e()` on every output, CSP `script-src 'self'`, no inline JS | `ContainerViewHelpersTest::testViewRendersTemplateInsideLayoutAndEscapesOutput`, `…testEscapingAndMoneyFormatting`, `tools/security-smoke.php`; TC-SEC-04 |
| — | No IDOR | Owner-scoped lookups return 404 | `CustomerModuleTest::testCannotEditOnceAssignedOrSomeoneElsesRequest`, `NotificationServiceTest::testCannotOpenOrMarkSomeoneElsesNotification`, `tools/security-smoke.php`; TC-SEC-02, TC-SEC-08, TC-SEC-09 |
| NFR-1.5 **(new)** | No open redirect | Internal paths only | `KernelTest::testForeignRefererIsIgnoredToPreventOpenRedirect`, `NotificationServiceTest::testOpenRefusesExternalLinks`; TC-SEC-10 |
| NFR-1.6 **(new)** | Uploaded files are never run and never trusted | Real type check (finfo + getimagesize), random file names, `uploads/requests/.htaccess` serves only `<32 hex>.jpg/png/webp` names and turns the PHP engine off | `ValidatorTest::testImageRulesCheckRealMimeTypeAndSize`, `…testImageHeaderDimensionsAndUploadErrors`, `tools/security-smoke.php`; TC-VAL-04, TC-SEC-11 |
| NFR-2.1 | Phase 1 look kept | CSS changes additive only (D13) | Checkpoint 8 side-by-side comparison with tag `phase1-final` |
| NFR-2.2 | Hover and transition feedback | Phase 1 CSS transitions kept unchanged | Checkpoint 8 comparison with `phase1-final` |
| NFR-2.3 | Responsive on desktop, tablet, phone | Phase 1 breakpoints + additive fixes | Checkpoint 8: every page measured at 375 px and 768 px; SDD §6.6; `tools/browser-check.mjs` (TESTING.md §7) |
| NFR-2.4 | No broken states: real data, no warnings, no placeholder text | Data from the database only; `E_ALL` with an error handler that throws | `tools/crawl.php` (96 requests, 5 roles, logs unchanged), `KernelTest::testUnexpectedExceptionRendersGeneric500WithoutLeakingDetails` |
| NFR-3.1 | Fast interactions | Server-rendered pages; list filters run in the browser (`js/app.js`); indexes on every foreign key and status column | `database/schema.sql` indexes; response times in TESTING.md §7.4 (35–59 ms average) |
| NFR-3.2 | Runs locally without cloud services | XAMPP only; runtime needs no Composer (D10) | `database/install.php`, README |
| — | Maintainable code | PSR-4, PSR-12, `strict_types`, layered design | `composer style`: 0 errors |
| — | Data integrity | Foreign keys, CHECK constraints, transactions | `MigratorTest::testForeignKeysRejectOrphansAndChecksRejectBadValues`, `…testRatingCheckConstraint`, `RepositoriesTest::testCreateWritesUserAndProfileAtomically` |

---

## 8. Coverage summary

| Area | Requirements | Implemented | With automated tests | With manual test case |
|---|---|---|---|---|
| Authentication (FR-1) | 7 | 7 | 7 | 7 |
| Customer (FR-2) | 5 | 5 | 5 | 5 |
| Technician (FR-3) | 4 | 4 | 4 | 4 |
| Administrator (FR-4) | 7 | 7 | 7 | 7 |
| Notifications (FR-5) | 1 | 1 | 1 | 1 |
| **Total** | **24** | **24** | **24** | **24** |

Infrastructure tests that are not tied to one requirement: `RouterTest`, `RequestTest`, `SqlScriptTest`, `ContainerViewHelpersTest` (container), `KernelTest` (dispatch).
