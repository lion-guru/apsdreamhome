import 'package:flutter/material.dart';

import 'locale_controller.dart';

/// Hand-written en/hi strings for the first localization phase.
///
/// Phase 1 covers app-shell chrome only (bottom navigation, notification
/// tooltip, language screen). Every other screen still renders its own
/// English copy until it is migrated, and the language screen says so
/// explicitly - a half-translated UI is never presented as complete.
class AppLocalizations {
  final Locale locale;
  const AppLocalizations(this.locale);

  static const List<Locale> supportedLocales = [
    Locale('en'),
    Locale('hi'),
  ];

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations) ??
        const AppLocalizations(Locale('en'));
  }

  /// Current localization without a BuildContext - for helpers that only
  /// receive a ref or plain data. Falls back to English before the
  /// controller has loaded.
  static AppLocalizations get current =>
      AppLocalizations(LocaleController.instance.value);

  String get languageCode => locale.languageCode;

  String _t(String key) =>
      _values[languageCode]?[key] ?? _values['en']![key] ?? key;

  // App shell
  String get navHome => _t('navHome');
  String get navColonies => _t('navColonies');
  String get navPlots => _t('navPlots');
  String get navProperties => _t('navProperties');
  String get navProfile => _t('navProfile');
  String get notifications => _t('notifications');

  // Language screen
  String get languageTitle => _t('languageTitle');
  String get phaseOneNote => _t('phaseOneNote');

  // Notifications screens
  String get notificationsTitle => _t('notificationsTitle');
  String get markAllRead => _t('markAllRead');
  String get readAll => _t('readAll');
  String get allMarkedRead => _t('allMarkedRead');
  String get filterAll => _t('filterAll');
  String get filterUnread => _t('filterUnread');
  String get filterRead => _t('filterRead');
  String get filterBookings => _t('filterBookings');
  String get filterPayments => _t('filterPayments');
  String get filterSystem => _t('filterSystem');
  String get allCaughtUp => _t('allCaughtUp');
  String get noNotifications => _t('noNotifications');
  String get allReadHint => _t('allReadHint');
  String get notificationsHint => _t('notificationsHint');
  String get somethingWentWrong => _t('somethingWentWrong');
  String get couldNotLoadNotifications => _t('couldNotLoadNotifications');
  String get couldNotLoadTryAgain => _t('couldNotLoadTryAgain');
  String get retry => _t('retry');

  String failedToRemoveItem(String err) =>
      _t('failedToRemoveItem').replaceFirst('{error}', err);
  String networkErrorWithDetails(String err) =>
      _t('networkErrorWithDetails').replaceFirst('{error}', err);
  String genericErrorWithDetails(String err) =>
      _t('genericErrorWithDetails').replaceFirst('{error}', err);
  String get couldNotLoadAttendanceHistory =>
      _t('couldNotLoadAttendanceHistory');

  // Self-service common / small screens
  String get confirmAction => _t('confirmAction');
  String get saveDeclaration => _t('saveDeclaration');
  String get saveTaxRegime => _t('saveTaxRegime');
  String get pinnedLabel => _t('pinnedLabel');
  String get markAsRead => _t('markAsRead');
  String get holidayCalendar => _t('holidayCalendar');
  String get halfDay => _t('halfDay');

  // Property pages
  String get previousLabel => _t('previousLabel');
  String get nextLabel => _t('nextLabel');
  String get compareProperties => _t('compareProperties');
  String get addProperty => _t('addProperty');
  String get postProperty => _t('postProperty');
  String get earnMoreByPostingProperties => _t('earnMoreByPostingProperties');
  String priceWithValue(String v) => _t('priceWithValue').replaceFirst('{value}', v);
  String statusWithValue(String v) => _t('statusWithValue').replaceFirst('{value}', v);
  String get resetAllFilters => _t('resetAllFilters');
  String get searchPropertiesHint => _t('searchPropertiesHint');
  String get maxThreePropertiesCompare => _t('maxThreePropertiesCompare');
  String get noAppToOpenFile => _t('noAppToOpenFile');
  String couldNotLoadPassbookWithError(String err) => _t('couldNotLoadPassbookWithError').replaceFirst('{error}', err);
  String get noInstallmentsRecordedYet => _t('noInstallmentsRecordedYet');

  // Self-service actions
  String couldNotReportIssue(String err) => _t('couldNotReportIssue').replaceFirst('{error}', err);
  String couldNotOpenFilePicker(String err) => _t('couldNotOpenFilePicker').replaceFirst('{error}', err);
  String errorWithValue(String err) => _t('errorWithValue').replaceFirst('{error}', err);
  String get documentCannotBeOpenedYet => _t('documentCannotBeOpenedYet');
  String get noAppAvailableToOpenFile => _t('noAppAvailableToOpenFile');
  String couldNotDownloadDocument(String err) => _t('couldNotDownloadDocument').replaceFirst('{error}', err);
  String get noFileAvailableForDocument => _t('noFileAvailableForDocument');
  String get couldNotOpenDocument => _t('couldNotOpenDocument');
  String get noReceiptDataAvailable => _t('noReceiptDataAvailable');
  String get receiptTitle => _t('receiptTitle');
  String get generatingReceipt => _t('generatingReceipt');
  String get failedToGenerateReceipt => _t('failedToGenerateReceipt');
  String get sharePdf => _t('sharePdf');
  String get driveUploadNotSetUpUseSharePdf => _t('driveUploadNotSetUpUseSharePdf');
  String get saveToDrive => _t('saveToDrive');
  String get yourApsDreamHomeReceipt => _t('yourApsDreamHomeReceipt');
  String get commissionsTitle => _t('commissionsTitle');
  String get monthProjectionEstimate => _t('monthProjectionEstimate');
  String get noApprovedCommissionThisMonthProjection => _t('noApprovedCommissionThisMonthProjection');
  String monthProjectionSummary(String earned, String count, String avg, String estimate) =>
      _t('monthProjectionSummary')
          .replaceFirst('{earned}', earned)
          .replaceFirst('{count}', count)
          .replaceFirst('{avg}', avg)
          .replaceFirst('{estimate}', estimate);
  String get projectionDisclaimer => _t('projectionDisclaimer');
  String get myCommissionLedger => _t('myCommissionLedger');
  String get noCommissionEntryYet => _t('noCommissionEntryYet');
  String get leadToCashTitle => _t('leadToCashTitle');
  String get myPipelineFunnel => _t('myPipelineFunnel');
  String get leadsLabel => _t('leadsLabel');
  String get siteVisitLabel => _t('siteVisitLabel');
  String get convertedLabel => _t('convertedLabel');
  String get timingLabel => _t('timingLabel');
  String get leadToSiteVisit => _t('leadToSiteVisit');
  String get leadToConversion => _t('leadToConversion');
  String get visitToConvertRate => _t('visitToConvertRate');
  String get visitsAmongLeadsNote => _t('visitsAmongLeadsNote');
  String stuckLeadsUntouchedCount(String count) => _t('stuckLeadsUntouchedCount').replaceFirst('{count}', count);
  String get noStuckLead => _t('noStuckLead');
  String daysShort(String value) => _t('daysShort').replaceFirst('{value}', value);
  String daysWithSamples(String days, String samples) => _t('daysWithSamples').replaceFirst('{days}', days).replaceFirst('{samples}', samples);
  String get leadFallback => _t('leadFallback');
  String get paymentTitle => _t('paymentTitle');
  String get useUpiInstead => _t('useUpiInstead');
  String get useUpiInsteadBody => _t('useUpiInsteadBody');
  String get okUseUpi => _t('okUseUpi');
  String get cashPaymentTitle => _t('cashPaymentTitle');
  String get visitOfficeToCompletePayment => _t('visitOfficeToCompletePayment');
  String get cashReceiptSubmitNote => _t('cashReceiptSubmitNote');
  String get noPaymentRecordedYetCashOffice => _t('noPaymentRecordedYetCashOffice');
  String get understood => _t('understood');
  String get paymentSuccessfulTitle => _t('paymentSuccessfulTitle');
  String get paymentProcessedSuccessfully => _t('paymentProcessedSuccessfully');
  String transactionIdValue(String id) => _t('transactionIdValue').replaceFirst('{id}', id);
  String get viewConfirmation => _t('viewConfirmation');
  String get viewBookings => _t('viewBookings');
  String get payAtOffice => _t('payAtOffice');
  String get propertiesTitle => _t('propertiesTitle');
  String get searchProperties => _t('searchProperties');
  String get discoverModeSwipe => _t('discoverModeSwipe');
  String get filterTooltip => _t('filterTooltip');
  String get clearSearch => _t('clearSearch');
  String get errorLoadingProperties => _t('errorLoadingProperties');
  String get filterAndSort => _t('filterAndSort');
  String get sortBy => _t('sortBy');
  String get allLabel => _t('allLabel');
  String get availableStatus => _t('availableStatus');
  String get bookedStatus => _t('bookedStatus');
  String get soldStatus => _t('soldStatus');
  String get holdStatus => _t('holdStatus');
  String get titleSortLabel => _t('titleSortLabel');
  String get applyLabel => _t('applyLabel');
  String get propertyStatusUpdated => _t('propertyStatusUpdated');
  String get statusUpdateFailed => _t('statusUpdateFailed');
  String get mlmDashboardTitle => _t('mlmDashboardTitle');
  String get viewTeamGenealogy => _t('viewTeamGenealogy');
  String get monthlyRewardsDashboard => _t('monthlyRewardsDashboard');
  String get digitalDocumentLocker => _t('digitalDocumentLocker');
  String get gpsSiteVisitTracker => _t('gpsSiteVisitTracker');
  String get autoPayoutPanel => _t('autoPayoutPanel');
  String get requestPayout => _t('requestPayout');
  String get recentCommissions => _t('recentCommissions');
  String get noCommissionsYet => _t('noCommissionsYet');
  String get startMakingSalesToEarn => _t('startMakingSalesToEarn');
  String get targetProgress => _t('targetProgress');
  String get commissionOverview => _t('commissionOverview');
  String get pendingLabel => _t('pendingLabel');
  String get mlmBusinessRules => _t('mlmBusinessRules');
  String get differentialCommissionSystem => _t('differentialCommissionSystem');
  String get yourCommissionFormula => _t('yourCommissionFormula');
  String targetWithValue(String value) => _t('targetWithValue').replaceFirst('{value}', value);
  String get autoDialerTitle => _t('autoDialerTitle');
  String failedToLoadDataWithError(String err) => _t('failedToLoadDataWithError').replaceFirst('{error}', err);
  String callingName(String name) => _t('callingName').replaceFirst('{name}', name);
  String get cannotOpenPhoneDialer => _t('cannotOpenPhoneDialer');
  String get whatsappNotInstalled => _t('whatsappNotInstalled');
  String openingSmsFor(String name) => _t('openingSmsFor').replaceFirst('{name}', name);
  String get callCancelled => _t('callCancelled');
  String failedToCancelWithError(String err) => _t('failedToCancelWithError').replaceFirst('{error}', err);
  String get templatesLabel => _t('templatesLabel');
  String get bulkOperations => _t('bulkOperations');
  String get voiceAiAgent => _t('voiceAiAgent');
  String get processQueue => _t('processQueue');
  String get refreshLabel => _t('refreshLabel');
  String get scheduledLabel => _t('scheduledLabel');
  String get completedLabel => _t('completedLabel');
  String get failedLabel => _t('failedLabel');
  String get connectedLabel => _t('connectedLabel');
  String get callAnalytics30d => _t('callAnalytics30d');
  String get voiceAi => _t('voiceAi');
  String get totalLabel => _t('totalLabel');
  String get noScheduledCalls => _t('noScheduledCalls');
  String get noCallHistory => _t('noCallHistory');

  String get aiSchedulingDone => _t('aiSchedulingDone');
  String get aiAgentTitle => _t('aiAgentTitle');
  String get aiAgentsTitle => _t('aiAgentsTitle');
  String get customerSupportLabel => _t('customerSupportLabel');
  String get handleInquiriesComplaints => _t('handleInquiriesComplaints');
  String get leadsTitle => _t('leadsTitle');
  String get voiceToLeadTooltip => _t('voiceToLeadTooltip');
  String get searchLeadsHint => _t('searchLeadsHint');
  String get noLeadsFound => _t('noLeadsFound');
  String get tryAdjustingFiltersOrSearch => _t('tryAdjustingFiltersOrSearch');
  String get addYourFirstLeadToGetStarted => _t('addYourFirstLeadToGetStarted');
  String get errorLoadingLeads => _t('errorLoadingLeads');
  String get leadStatusUpdated => _t('leadStatusUpdated');
  String get processingLeadData => _t('processingLeadData');
  String get markAsNew => _t('markAsNew');
  String get markAsContacted => _t('markAsContacted');
  String get markAsInterested => _t('markAsInterested');
  String get markAsNotInterested => _t('markAsNotInterested');
  String get markAsConverted => _t('markAsConverted');
  String get noActiveVisitToConfirm => _t('noActiveVisitToConfirm');
  String get confirmVisitTitle => _t('confirmVisitTitle');
  String get feedbackLabel => _t('feedbackLabel');
  String get observationsFromVisitHint => _t('observationsFromVisitHint');
  String get submitWithPhotos => _t('submitWithPhotos');
  String visitConfirmedWithPhotosCount(String count) => _t('visitConfirmedWithPhotosCount').replaceFirst('{count}', count);
  String get visitCompletedWithPhotos => _t('visitCompletedWithPhotos');
  String get visitConfirmationFailed => _t('visitConfirmationFailed');
  String get gpsSiteTracking => _t('gpsSiteTracking');
  String get liveLabel => _t('liveLabel');
  String get startTracking => _t('startTracking');
  String get confirmWithAiPhotos => _t('confirmWithAiPhotos');
  String get currentLocation => _t('currentLocation');
  String get distanceToSite => _t('distanceToSite');
  String get shareOnWhatsApp => _t('shareOnWhatsApp');
  String get viewPackages => _t('viewPackages');
  String get yourNameRequiredHint => _t('yourNameRequiredHint');
  String get phoneNumberRequiredHint => _t('phoneNumberRequiredHint');
  String get messageOptionalHint => _t('messageOptionalHint');
  String get nameAndPhoneRequired => _t('nameAndPhoneRequired');
  String get inquirySentSuccessfully => _t('inquirySentSuccessfully');
  String failedToSendWithError(String err) => _t('failedToSendWithError').replaceFirst('{error}', err);
  String get propertyDetailsTitle => _t('propertyDetailsTitle');
  String noPropertyOrPlotFound(String id) => _t('noPropertyOrPlotFound').replaceFirst('{id}', id);
  String get viewFullGallery => _t('viewFullGallery');
  String get addNewLead => _t('addNewLead');
  String get addLead => _t('addLead');
  String get enterLeadName => _t('enterLeadName');
  String get enterPhoneNumber => _t('enterPhoneNumber');
  String get enterEmailAddress => _t('enterEmailAddress');
  String get propertyInterestHintExample => _t('propertyInterestHintExample');
  String get enterBudgetAmount => _t('enterBudgetAmount');
  String get additionalNotesAboutLead => _t('additionalNotesAboutLead');
  String get pleaseEnterLeadName => _t('pleaseEnterLeadName');
  String get pleaseEnterValid10DigitPhoneNumber => _t('pleaseEnterValid10DigitPhoneNumber');
  String get pleaseEnterValidBudgetAmount => _t('pleaseEnterValidBudgetAmount');
  String get timelineLabel => _t('timelineLabel');
  String get lastUpdatedLabel => _t('lastUpdatedLabel');
  String get crmPipeline => _t('crmPipeline');
  String get leadManagementFollowUps => _t('leadManagementFollowUps');
  String get newLead => _t('newLead');
  String get noPipelineStagesConfigured => _t('noPipelineStagesConfigured');
  String noLeadsInStage(String stage) => _t('noLeadsInStage').replaceFirst('{stage}', stage);
  String get searchLeads => _t('searchLeads');
  String get clearAll => _t('clearAll');
  String get sourceWebsite => _t('sourceWebsite');
  String get sourceWhatsApp => _t('sourceWhatsApp');
  String get sourceWalkIn => _t('sourceWalkIn');
  String get priorityHigh => _t('priorityHigh');
  String get priorityMedium => _t('priorityMedium');
  String get hotLeads => _t('hotLeads');
  String get warmLeads => _t('warmLeads');
  String get coldLeads => _t('coldLeads');
  String get noPendingTasks => _t('noPendingTasks');
  String get createFollowUpsFromLeadDetail => _t('createFollowUpsFromLeadDetail');
  String get taskCompleted => _t('taskCompleted');
  String get bySource => _t('bySource');
  String get byPriority => _t('byPriority');
  String get pipelineOverview => _t('pipelineOverview');
  String get leadUpdated => _t('leadUpdated');
  String get failedToUpdateLeadTryAgain => _t('failedToUpdateLeadTryAgain');
  String get sourceLabel => _t('sourceLabel');
  String get budgetRangeExample => _t('budgetRangeExample');
  String get locationPreferenceLabel => _t('locationPreferenceLabel');
  String leadCreatedMessage(String name) => _t('leadCreatedMessage').replaceFirst('{name}', name);
  String get createLead => _t('createLead');
  String get leadAssignTitle => _t('leadAssignTitle');
  String get noEmployeeFound => _t('noEmployeeFound');
  String get noInteractionsYet => _t('noInteractionsYet');
  String addInteractionType(String type) => _t('addInteractionType').replaceFirst('{type}', type);
  String get outboundLabel => _t('outboundLabel');
  String get inboundLabel => _t('inboundLabel');
  String get interactionAdded => _t('interactionAdded');
  String get saveLabel => _t('saveLabel');
  String get markLeadAsLostTitle => _t('markLeadAsLostTitle');
  String markLeadAsLostBody(String name) => _t('markLeadAsLostBody').replaceFirst('{name}', name);
  String get markLostAction => _t('markLostAction');
  String get couldNotMoveLeadRetry => _t('couldNotMoveLeadRetry');
  String leadMovedToStage(String stage) => _t('leadMovedToStage').replaceFirst('{stage}', stage);
  String get cancelLabel => _t('cancelLabel');
  String get retryLabel => _t('retryLabel');
  String get budgetRangeLabel => _t('budgetRangeLabel');
  String get selectStage => _t('selectStage');
  String get mobileAppLabel => _t('mobileAppLabel');
  String get websiteLabel => _t('websiteLabel');
  String get walkInLabel => _t('walkInLabel');
  String get referenceLabel => _t('referenceLabel');
  String get nameRequiredShort => _t('nameRequiredShort');
  String get candidateSearchHint => _t('candidateSearchHint');
  String get jobApplicationsDetailHint => _t('jobApplicationsDetailHint');
  String get scheduleInterview => _t('scheduleInterview');
  String get roundNumber => _t('roundNumber');
  String get roundType => _t('roundType');
  String get interviewerLabel => _t('interviewerLabel');
  String get interviewType => _t('interviewType');
  String get scheduledAtLabel => _t('scheduledAtLabel');
  String get durationMinutes => _t('durationMinutes');
  String get meetingLinkLabel => _t('meetingLinkLabel');
  String get interviewerRequired => _t('interviewerRequired');
  String get scheduledAtRequired => _t('scheduledAtRequired');
  String get interviewFeedback => _t('interviewFeedback');
  String get ratingLabel => _t('ratingLabel');
  String get strongHire => _t('strongHire');
  String get hireLabel => _t('hireLabel');
  String get noHire => _t('noHire');
  String get submitFeedback => _t('submitFeedback');
  String get createOfferDraft => _t('createOfferDraft');
  String get createDraftOffer => _t('createDraftOffer');
  String get requiredFieldsFill => _t('requiredFieldsFill');
  String get noInterviewsScheduled => _t('noInterviewsScheduled');
  String get coverLetterLabel => _t('coverLetterLabel');
  String get interviewsLabel => _t('interviewsLabel');
  String get scheduleLabel => _t('scheduleLabel');
  String get sendOffer => _t('sendOffer');
  String get acceptOffer => _t('acceptOffer');
  String get offerAccepted => _t('offerAccepted');
  String get createOffer => _t('createOffer');
  String get offerLetterLabel => _t('offerLetterLabel');
  String get updateStatus => _t('updateStatus');
  String get newDisbursementRequest => _t('newDisbursementRequest');
  String get approvedRaBill => _t('approvedRaBill');
  String get milestoneEvidencePhoto => _t('milestoneEvidencePhoto');
  String get billAndEvidenceRequired => _t('billAndEvidenceRequired');
  String get submitLabel => _t('submitLabel');
  String submitNotDoneWithError(String error) => _t('submitNotDoneWithError').replaceFirst('{error}', error);
  String get detailAndActionsHint => _t('detailAndActionsHint');
  String get newSubmissionLabel => _t('newSubmissionLabel');
  String get verifyRequestTitle => _t('verifyRequestTitle');
  String get gpsLatitude => _t('gpsLatitude');
  String get gpsLongitude => _t('gpsLongitude');
  String get accuracyMeters => _t('accuracyMeters');
  String get geoNote => _t('geoNote');
  String get verifyLabel => _t('verifyLabel');
  String get recordApprovalQuestion => _t('recordApprovalQuestion');
  String get approvalNoteOptional => _t('approvalNoteOptional');
  String get approveLabel => _t('approveLabel');
  String get reasonRequired => _t('reasonRequired');
  String get recordBankRelease => _t('recordBankRelease');
  String get bankUtrReference => _t('bankUtrReference');
  String get bankUtrReferenceRequired => _t('bankUtrReferenceRequired');
  String get recordRelease => _t('recordRelease');
  String get actionsLabel => _t('actionsLabel');
  String get returnLabel => _t('returnLabel');
  String get rejectLabel => _t('rejectLabel');
  String get transitionsLabel => _t('transitionsLabel');
  String get noTransitionsYet => _t('noTransitionsYet');
  String get noDocumentsInLocker => _t('noDocumentsInLocker');
  String get digitalRegistryLocker => _t('digitalRegistryLocker');
  String get captureDocumentUsingCamera => _t('captureDocumentUsingCamera');
  String get chooseFromGallery => _t('chooseFromGallery');
  String get selectExistingDocumentImage => _t('selectExistingDocumentImage');
  String get documentTypeInfo => _t('documentTypeInfo');
  String get uploadingDocument => _t('uploadingDocument');
  String get documentUploadedSuccessfully => _t('documentUploadedSuccessfully');
  String uploadFailedWithError(String error) => _t('uploadFailedWithError').replaceFirst('{error}', error);
  String get documentTypeLabel => _t('documentTypeLabel');
  String get paymentReceiptLabel => _t('paymentReceiptLabel');
  String get idProofLabel => _t('idProofLabel');
  String get otherLabel => _t('otherLabel');
  String get uploadRegistryOrReceiptsHint => _t('uploadRegistryOrReceiptsHint');
  String get closeLabel => _t('closeLabel');
  String couldNotOpenFile(String url) => _t('couldNotOpenFile').replaceFirst('{url}', url);
  String get newDepartmentRequest => _t('newDepartmentRequest');
  String get departmentRequired => _t('departmentRequired');
  String get titleRequiredLabel => _t('titleRequiredLabel');
  String get priorityLabelSimple => _t('priorityLabelSimple');
  String get departmentRequiredMsg => _t('departmentRequiredMsg');
  String get titleRequiredMsg => _t('titleRequiredMsg');
  String requestSaveFailedWithError(String error) => _t('requestSaveFailedWithError').replaceFirst('{error}', error);
  String get detailCommentsActionsHint => _t('detailCommentsActionsHint');
  String get newRequestLabel => _t('newRequestLabel');
  String get descriptionHeading => _t('descriptionHeading');
  String get updateStatusHeading => _t('updateStatusHeading');
  String get commentOptional => _t('commentOptional');
  String get assignLabel => _t('assignLabel');
  String get commentsAndActivity => _t('commentsAndActivity');
  String get noCommentsYet => _t('noCommentsYet');
  String get internalLabel => _t('internalLabel');
  String get addCommentHint => _t('addCommentHint');
  String get internalCommentNote => _t('internalCommentNote');
  String get assignRequestTitle => _t('assignRequestTitle');
  String get searchNamePhoneEmail => _t('searchNamePhoneEmail');
  String get noUserFound => _t('noUserFound');
  String get titleLabel => _t('titleLabel');
  String get draftContent => _t('draftContent');
  String get reasonOptional => _t('reasonOptional');
  String get actionSaveFailed => _t('actionSaveFailed');
  String actionSaveFailedWithError(String error) => _t('actionSaveFailedWithError').replaceFirst('{error}', error);
  String get newLegalDraft => _t('newLegalDraft');
  String get targetLivePageRequired => _t('targetLivePageRequired');
  String get titleBlankPageTitle => _t('titleBlankPageTitle');
  String get draftContentRequired => _t('draftContentRequired');
  String get reviewNote => _t('reviewNote');
  String get targetPageRequired => _t('targetPageRequired');
  String get draftContentRequiredMsg => _t('draftContentRequiredMsg');
  String get saveDraft => _t('saveDraft');
  String draftSaveFailedWithError(String error) => _t('draftSaveFailedWithError').replaceFirst('{error}', error);
  String get grievanceOfficerAdminDraft => _t('grievanceOfficerAdminDraft');
  String saveFailedWithError(String error) => _t('saveFailedWithError').replaceFirst('{error}', error);
  String get draftText => _t('draftText');
  String get deleteLabel => _t('deleteLabel');
  String get approveAndPublish => _t('approveAndPublish');
  String get publishedKeptAsHistory => _t('publishedKeptAsHistory');
  String get grievanceOfficerLabel => _t('grievanceOfficerLabel');
  String get adminDraftNotPublic => _t('adminDraftNotPublic');
  String get editOfficerDraft => _t('editOfficerDraft');
  String get newDraft => _t('newDraft');
  String get updatePropertyStatus => _t('updatePropertyStatus');
  String get bulkUpdateProperties => _t('bulkUpdateProperties');
  String get addNewProperty => _t('addNewProperty');
  String get addNewPropertyDesc => _t('addNewPropertyDesc');
  String get deleteProperty => _t('deleteProperty');
  String get forceSyncStarted => _t('forceSyncStarted');
  String syncFailedWithError(String error) => _t('syncFailedWithError').replaceFirst('{error}', error);
  String clearSyncQueueFailedWithError(String error) => _t('clearSyncQueueFailedWithError').replaceFirst('{error}', error);
  String exportFailedWithError(String error) => _t('exportFailedWithError').replaceFirst('{error}', error);
  String refreshFailedWithError(String error) => _t('refreshFailedWithError').replaceFirst('{error}', error);
  String get materialInventoryTitle => _t('materialInventoryTitle');
  String materialsLowOutOfStock(int count) => _t('materialsLowOutOfStock').replaceFirst('{count}', '$count');
  String materialsCount(int count) => _t('materialsCount').replaceFirst('{count}', '$count');
  String recentUsageCount(int count) => _t('recentUsageCount').replaceFirst('{count}', '$count');
  String get logUsageLabel => _t('logUsageLabel');
  String get logMaterialUsageTitle => _t('logMaterialUsageTitle');
  String get materialIdRequired => _t('materialIdRequired');
  String get quantityRequired => _t('quantityRequired');
  String get usageLogged => _t('usageLogged');
  String logFailedWithError(String error) => _t('logFailedWithError').replaceFirst('{error}', error);
  String get failedToLoadPendingVisits => _t('failedToLoadPendingVisits');
  String failedToLoadPendingVisitsWithError(String error) => _t('failedToLoadPendingVisitsWithError').replaceFirst('{error}', error);
  String get assignExecutiveTitle => _t('assignExecutiveTitle');
  String get executivesCouldNotBeLoaded => _t('executivesCouldNotBeLoaded');
  String get noActiveExecutivesAvailable => _t('noActiveExecutivesAvailable');
  String get executiveLabel => _t('executiveLabel');
  String get cabDetailsOptional => _t('cabDetailsOptional');
  String get pickupTimeOptional => _t('pickupTimeOptional');
  String get pickupTimeHintExample => _t('pickupTimeHintExample');
  String get executiveAssignedSuccess => _t('executiveAssignedSuccess');
  String get assignmentFailed => _t('assignmentFailed');
  String assignmentFailedWithError(String error) => _t('assignmentFailedWithError').replaceFirst('{error}', error);
  String get assignVisit => _t('assignVisit');
  String get siteVisitDispatchTitle => _t('siteVisitDispatchTitle');
  String get pendingDispatchTitle => _t('pendingDispatchTitle');
  String get pendingDispatchHint => _t('pendingDispatchHint');
  String get noPendingVisits => _t('noPendingVisits');
  String get noPendingVisitsHint => _t('noPendingVisitsHint');
  String get visitorFallback => _t('visitorFallback');
  String plotPrefix(String plot) => _t('plotPrefix').replaceFirst('{plot}', plot);
  String get assignmentApprovalsLoadFailed => _t('assignmentApprovalsLoadFailed');
  String get assignmentApprovalsTitle => _t('assignmentApprovalsTitle');
  String get assignmentApprovalsHint => _t('assignmentApprovalsHint');
  String get noAssignmentApprovalRequests => _t('noAssignmentApprovalRequests');
  String assignmentActionQuestion(String action) => _t('assignmentActionQuestion').replaceFirst('{action}', action);
  String assignmentApproveBody(String name) => _t('assignmentApproveBody').replaceFirst('{name}', name);
  String assignmentRejectBody(String name) => _t('assignmentRejectBody').replaceFirst('{name}', name);
  String get currentAssigneeLabel => _t('currentAssigneeLabel');
  String get requestedAssigneeLabel => _t('requestedAssigneeLabel');
  String get requestedByLabel => _t('requestedByLabel');
  String get requestedDateLabel => _t('requestedDateLabel');
  String get decidedByLabel => _t('decidedByLabel');
  String get dateLabel => _t('dateLabel');
  String get commissionRecalculationsLoadFailed => _t('commissionRecalculationsLoadFailed');
  String get commissionRecalculationsTitle => _t('commissionRecalculationsTitle');
  String get commissionRecalculationsHint => _t('commissionRecalculationsHint');
  String get recalcApproveQuestion => _t('recalcApproveQuestion');
  String get recalcRejectQuestion => _t('recalcRejectQuestion');
  String recalcApproveMoneyBody(String newAmount, String originalAmount) =>
      _t('recalcApproveMoneyBody')
          .replaceFirst('{newAmount}', newAmount)
          .replaceFirst('{originalAmount}', originalAmount);
  String get recalcRejectBody => _t('recalcRejectBody');
  String get adminNotesOptional => _t('adminNotesOptional');
  String get approveAndApplyLabel => _t('approveAndApplyLabel');
  String get actionFailedGeneric => _t('actionFailedGeneric');
  String actionFailedWithError(String error) => _t('actionFailedWithError').replaceFirst('{error}', error);
  String recalcLedgerLabel(String recalcId, String ledgerId) =>
      _t('recalcLedgerLabel').replaceFirst('{recalcId}', recalcId).replaceFirst('{ledgerId}', ledgerId);
  String get noPendingRecalculation => _t('noPendingRecalculation');
  String get noRecalculationInFilter => _t('noRecalculationInFilter');
  String get approvedLabel => _t('approvedLabel');
  String get rejectedLabel => _t('rejectedLabel');
  String get kycRequestsLoadFailed => _t('kycRequestsLoadFailed');
  String get kycRequestsTitle => _t('kycRequestsTitle');
  String get kycRequestsHint => _t('kycRequestsHint');
  String get kycApproveQuestion => _t('kycApproveQuestion');
  String get kycRejectQuestion => _t('kycRejectQuestion');
  String kycActionBody(String name, String legal, String action) =>
      _t('kycActionBody').replaceFirst('{name}', name).replaceFirst('{legal}', legal).replaceFirst('{action}', action);
  String get rejectionReasonRequiredLabel => _t('rejectionReasonRequiredLabel');
  String get rejectionReasonRequiredMsg => _t('rejectionReasonRequiredMsg');
  String get kycApprovedMsg => _t('kycApprovedMsg');
  String get kycRejectedMsg => _t('kycRejectedMsg');
  String get noPendingKycRequest => _t('noPendingKycRequest');
  String get noKycRequestInFilter => _t('noKycRequestInFilter');
  String get legalNameLabel => _t('legalNameLabel');
  String get panLabel => _t('panLabel');
  String get aadhaarLabel => _t('aadhaarLabel');
  String get dobLabel => _t('dobLabel');
  String get documentsLabel => _t('documentsLabel');
  String documentsCountWebDesk(int count) => _t('documentsCountWebDesk').replaceFirst('{count}', '$count');
  String decidedByWithDate(String name, String date) => _t('decidedByWithDate').replaceFirst('{name}', name).replaceFirst('{date}', date);
  String get legalEnquiriesLoadFailed => _t('legalEnquiriesLoadFailed');
  String get legalEnquiriesTitle => _t('legalEnquiriesTitle');
  String get legalEnquiriesHint => _t('legalEnquiriesHint');
  String get enquiryUpdateTitle => _t('enquiryUpdateTitle');
  String get enquiryClosedNoTransition => _t('enquiryClosedNoTransition');
  String get noLegalEnquiryInFilter => _t('noLegalEnquiryInFilter');
  String get preferredDateLabel => _t('preferredDateLabel');
  String updateWithStatuses(String statuses) => _t('updateWithStatuses').replaceFirst('{statuses}', statuses);
  String get inReviewStatus => _t('inReviewStatus');
  String get respondedStatus => _t('respondedStatus');
  String get closedStatus => _t('closedStatus');
  String get serviceEnquiriesLoadFailed => _t('serviceEnquiriesLoadFailed');
  String get serviceEnquiriesTitle => _t('serviceEnquiriesTitle');
  String get serviceEnquiriesHint => _t('serviceEnquiriesHint');
  String get noServiceEnquiryInFilter => _t('noServiceEnquiryInFilter');
  String get updateStatusNotes => _t('updateStatusNotes');
  String get contactedStatus => _t('contactedStatus');
  String get completedStatus => _t('completedStatus');
  String get cancelledStatus => _t('cancelledStatus');
  String get leaveRequestsLoadFailed => _t('leaveRequestsLoadFailed');
  String get leaveManagementTitle => _t('leaveManagementTitle');
  String get leaveManagementHint => _t('leaveManagementHint');
  String get leaveApproveQuestion => _t('leaveApproveQuestion');
  String get leaveRejectQuestion => _t('leaveRejectQuestion');
  String leaveActionBody(String name, String action) => _t('leaveActionBody').replaceFirst('{name}', name).replaceFirst('{action}', action);
  String get noLeaveApplication => _t('noLeaveApplication');
  String get noLeaveInFilter => _t('noLeaveInFilter');
  String get datesLabel => _t('datesLabel');
  String get coverageLabel => _t('coverageLabel');
  String get attachmentLabel => _t('attachmentLabel');
  String get appliedOnLabel => _t('appliedOnLabel');
  String daysCount(Object count) { final v = '$count'; return _t('daysCount').replaceFirst('{count}', v).replaceFirst('{n}', v); }
  String get overtimeRequestsLoadFailed => _t('overtimeRequestsLoadFailed');
  String get overtimeRequestsTitle => _t('overtimeRequestsTitle');
  String get overtimeRequestsHint => _t('overtimeRequestsHint');
  String get overtimeApproveQuestion => _t('overtimeApproveQuestion');
  String get overtimeRejectQuestion => _t('overtimeRejectQuestion');
  String overtimeActionBody(String name, String hours, String amount, String action) =>
      _t('overtimeActionBody').replaceFirst('{name}', name).replaceFirst('{hours}', hours).replaceFirst('{amount}', amount).replaceFirst('{action}', action);
  String get remarksOptionalLabel => _t('remarksOptionalLabel');
  String get remarksLabel => _t('remarksLabel');
  String get noPendingOvertimeRequest => _t('noPendingOvertimeRequest');
  String get noOvertimeRequestInFilter => _t('noOvertimeRequestInFilter');
  String decidedByName(String name) => _t('decidedByName').replaceFirst('{name}', name);
  String get colonyProgressTitle => _t('colonyProgressTitle');
  String get noColonies => _t('noColonies');
  String get viewMilestones => _t('viewMilestones');
  String noMilestonesFor(String name) => _t('noMilestonesFor').replaceFirst('{name}', name);
  String milestoneSummary(String total, String done, String status) => _t('milestoneSummary').replaceFirst('{total}', total).replaceFirst('{done}', done).replaceFirst('{status}', status);
  String statusPercent(String status, String percent) => _t('statusPercent').replaceFirst('{status}', status).replaceFirst('{percent}', percent);
  String batchTitle(String id) => _t('batchTitle').replaceFirst('{id}', id);
  String get exportCsv => _t('exportCsv');
  String get exportBankCsv => _t('exportBankCsv');
  String netAmountLine(String amount, String status) => _t('netAmountLine').replaceFirst('{amount}', amount).replaceFirst('{status}', status);
  String openLinkUrl(String url) => _t('openLinkUrl').replaceFirst('{url}', url);
  String get payoutBatchesTitle => _t('payoutBatchesTitle');
  String get noPayoutBatches => _t('noPayoutBatches');
  String payoutBatchMeta(String id, String entries, String dateSuffix) => _t('payoutBatchMeta').replaceFirst('{id}', id).replaceFirst('{entries}', entries).replaceFirst('{dateSuffix}', dateSuffix);
  String get payoutRequestsLoadFailed => _t('payoutRequestsLoadFailed');
  String get payoutRequestsTitle => _t('payoutRequestsTitle');
  String get payoutRequestsSubtitle => _t('payoutRequestsSubtitle');
  String get noPendingPayoutRequest => _t('noPendingPayoutRequest');
  String get noPayoutRequestForFilter => _t('noPayoutRequestForFilter');
  String payoutActionConfirmTitle(String action) => _t('payoutActionConfirmTitle').replaceFirst('{action}', action);
  String payoutActionConfirmBody(String member, String amount, String action) => _t('payoutActionConfirmBody').replaceFirst('{member}', member).replaceFirst('{amount}', amount).replaceFirst('{action}', action);
  String get noteOptionalLabel => _t('noteOptionalLabel');
  String get payoutActionSaved => _t('payoutActionSaved');
  String get payoutActionSaveFailed => _t('payoutActionSaveFailed');
  String payoutActionSaveFailedWithError(String error) => _t('payoutActionSaveFailedWithError').replaceFirst('{error}', error);
  String payoutMemberFallback(String id) => _t('payoutMemberFallback').replaceFirst('{id}', id);
  String payoutRequestedMeta(String date, String suffix) => _t('payoutRequestedMeta').replaceFirst('{date}', date).replaceFirst('{suffix}', suffix);
  String get payoutLastActionLabel => _t('payoutLastActionLabel');
  String lastActionBy(String name, String date) => _t('lastActionBy').replaceFirst('{name}', name).replaceFirst('{date}', date);
  String get errorLabel => _t('errorLabel');
  String get memberLabel => _t('memberLabel');
  String get statusPending => _t('statusPending');
  String get statusApproved => _t('statusApproved');
  String get statusProcessing => _t('statusProcessing');
  String get statusRejected => _t('statusRejected');
  String get statusAll => _t('statusAll');
  String get completeLabel => _t('completeLabel');
  String get userManagementTitle => _t('userManagementTitle');
  String get userManagementSubtitle => _t('userManagementSubtitle');
  String get searchUsersHint => _t('searchUsersHint');
  String get noUsersFound => _t('noUsersFound');
  String get tryAdjustingFilters => _t('tryAdjustingFilters');
  String get customersLabel => _t('customersLabel');
  String get agentsLabel => _t('agentsLabel');
  String get staffLabel => _t('staffLabel');
  String get plotInventoryTitle => _t('plotInventoryTitle');
  String get plotInventorySubtitle => _t('plotInventorySubtitle');
  String get allColoniesLabel => _t('allColoniesLabel');
  String get noPlotsFound => _t('noPlotsFound');
  String get reportsAndAnalyticsTitle => _t('reportsAndAnalyticsTitle');
  String get reportsSubtitle => _t('reportsSubtitle');
  String get dateFilterThisMonth => _t('dateFilterThisMonth');
  String get thisMonthLabel => _t('thisMonthLabel');
  String get exportReportViaWebAdminPanel => _t('exportReportViaWebAdminPanel');
  String get exportLabel => _t('exportLabel');
  String reportDetailsOnWeb(String title) => _t('reportDetailsOnWeb').replaceFirst('{title}', title);
  String get contentModerationLoadFailed => _t('contentModerationLoadFailed');
  String get publishConfirmTitle => _t('publishConfirmTitle');
  String get archiveConfirmTitle => _t('archiveConfirmTitle');
  String get publishConfirmBody => _t('publishConfirmBody');
  String get archiveConfirmBody => _t('archiveConfirmBody');
  String get publishActionLabel => _t('publishActionLabel');
  String get archiveActionLabel => _t('archiveActionLabel');
  String get contentActionFailed => _t('contentActionFailed');
  String contentActionFailedWithError(String error) => _t('contentActionFailedWithError').replaceFirst('{error}', error);
  String get contentModerationTitle => _t('contentModerationTitle');
  String get contentModerationSubtitle => _t('contentModerationSubtitle');
  String get noPendingDrafts => _t('noPendingDrafts');
  String contentModerationCounts(String newsDraft, String newsPublished, String blogDraft, String blogPublished) => _t('contentModerationCounts').replaceFirst('{newsDraft}', newsDraft).replaceFirst('{newsPublished}', newsPublished).replaceFirst('{blogDraft}', blogDraft).replaceFirst('{blogPublished}', blogPublished);
  String get openOnWebsiteLabel => _t('openOnWebsiteLabel');
  String get failedToLoadAnalytics => _t('failedToLoadAnalytics');
  String get timeRangeToday => _t('timeRangeToday');
  String get timeRangeWeek => _t('timeRangeWeek');
  String get timeRangeMonth => _t('timeRangeMonth');
  String get timeRangeYear => _t('timeRangeYear');
  String get totalUsersLabel => _t('totalUsersLabel');
  String get revenueLabel => _t('revenueLabel');
  String get totalLeadsLabel => _t('totalLeadsLabel');
  String get pendingCommissionsLabel => _t('pendingCommissionsLabel');
  String hotLeadsCount(String count) => _t('hotLeadsCount').replaceFirst('{count}', count);
  String bookingsTodayCount(String count) => _t('bookingsTodayCount').replaceFirst('{count}', count);
  String get awaitingApprovalLabel => _t('awaitingApprovalLabel');
  String get accessDeniedAdminOnly => _t('accessDeniedAdminOnly');
  String get adminPanelLabel => _t('adminPanelLabel');
  String get searchMenuHint => _t('searchMenuHint');
  String get moduleDirectoryLabel => _t('moduleDirectoryLabel');
  String get globalSearchLabel => _t('globalSearchLabel');
  String get searchEllipsis => _t('searchEllipsis');
  String get profileLabel => _t('profileLabel');
  String get settingsLabel => _t('settingsLabel');
  String get dashboardLabel => _t('dashboardLabel');
  String get bookingsLabel => _t('bookingsLabel');
  String get reportsLabel => _t('reportsLabel');
  String get coloniesLabel => _t('coloniesLabel');
  String get plotsLabel => _t('plotsLabel');
  String get employeesLabel => _t('employeesLabel');
  String get gpsZonesLabel => _t('gpsZonesLabel');
  String get commissionsLabel => _t('commissionsLabel');
  String get payoutsLabel => _t('payoutsLabel');
  String get accountsLabel => _t('accountsLabel');
  String get siteVisitsLabel => _t('siteVisitsLabel');
  String get accountsAndFinanceTitle => _t('accountsAndFinanceTitle');
  String get accountsAndFinanceSubtitle => _t('accountsAndFinanceSubtitle');
  String get todaysCollectionLabel => _t('todaysCollectionLabel');
  String get pendingEmiLabel => _t('pendingEmiLabel');
  String get thisMonthLabelShort => _t('thisMonthLabelShort');
  String collectionsTabCount(String count) => _t('collectionsTabCount').replaceFirst('{count}', count);
  String emiScheduleTabCount(String count) => _t('emiScheduleTabCount').replaceFirst('{count}', count);
  String get overviewTabLabel => _t('overviewTabLabel');
  String get noCollectionsRecordedToday => _t('noCollectionsRecordedToday');
  String installmentWithBooking(String installment, String booking) => _t('installmentWithBooking').replaceFirst('{installment}', installment).replaceFirst('{booking}', booking);
  String installmentWithCustomer(String installment, String customer) => _t('installmentWithCustomer').replaceFirst('{installment}', installment).replaceFirst('{customer}', customer);
  String ofAmount(String amount) => _t('ofAmount').replaceFirst('{amount}', amount);
  String get noPendingEmis => _t('noPendingEmis');
  String dueOnLabel(String booking, String date) => _t('dueOnLabel').replaceFirst('{booking}', booking).replaceFirst('{date}', date);
  String get overdueLabel => _t('overdueLabel');
  String inDaysLabel(String days) => _t('inDaysLabel').replaceFirst('{days}', days);
  String get financialSummaryTitle => _t('financialSummaryTitle');
  String get totalBookingsValueLabel => _t('totalBookingsValueLabel');
  String get collectedThisMonthLabel => _t('collectedThisMonthLabel');
  String get pendingEmiAmountLabel => _t('pendingEmiAmountLabel');
  String get totalOutstandingLabel => _t('totalOutstandingLabel');
  String get activeEmisLabel => _t('activeEmisLabel');
  String get overdueEmisLabel => _t('overdueEmisLabel');
  String get totalVendorsLabel => _t('totalVendorsLabel');
  String get customerHomeLabel => _t('customerHomeLabel');
  String get recentActivityTitle => _t('recentActivityTitle');
  String get unknownLeadLabel => _t('unknownLeadLabel');
  String get justNowLabel => _t('justNowLabel');
  String get recordNotFoundTitle => _t('recordNotFoundTitle');
  String get recordNotFoundMessage => _t('recordNotFoundMessage');
  String adminActionConfirmBody(String id, String value) => _t('adminActionConfirmBody').replaceFirst('{id}', id).replaceFirst('{value}', value);
  String get confirmLabel => _t('confirmLabel');
  String get actionDoneLabel => _t('actionDoneLabel');
  String get salesReportTitle => _t('salesReportTitle');
  String get salesReportSubtitle => _t('salesReportSubtitle');
  String get bookingReportTitle => _t('bookingReportTitle');
  String get bookingReportSubtitle => _t('bookingReportSubtitle');
  String get collectionReportTitle => _t('collectionReportTitle');
  String get collectionReportSubtitle => _t('collectionReportSubtitle');
  String get agentPerformanceReportTitle => _t('agentPerformanceReportTitle');
  String get agentPerformanceReportSubtitle => _t('agentPerformanceReportSubtitle');
  String get colonyProgressReportTitle => _t('colonyProgressReportTitle');
  String get colonyProgressReportSubtitle => _t('colonyProgressReportSubtitle');
  String get emiStatusReportTitle => _t('emiStatusReportTitle');
  String get emiStatusReportSubtitle => _t('emiStatusReportSubtitle');
  String plotStatusLabel(String status) {
    final v = _t('plotStatus_$status');
    if (v != 'plotStatus_$status') return v;
    if (status.isEmpty) return status;
    return status[0].toUpperCase() + status.substring(1);
  }
  String roleLabel(String role) {
    final v = _t('role_$role');
    if (v != 'role_$role') return v;
    if (role.isEmpty) return role;
    return role[0].toUpperCase() + role.substring(1);
  }
  String get exportPartialTitle => _t('exportPartialTitle');
  String get exportPartialBody => _t('exportPartialBody');
  String get sharePartialLabel => _t('sharePartialLabel');
  String shareAppNotFoundCsvSaved(String path) => _t('shareAppNotFoundCsvSaved').replaceFirst('{path}', path);
  String get exportCsvTooltip => _t('exportCsvTooltip');
  String get openFullWorkflowOnWebsite => _t('openFullWorkflowOnWebsite');
  String allFilterLabel(String label) => _t('allFilterLabel').replaceFirst('{label}', label);
  String recordPageSummary(String total, String page, String pages) =>
      _t('recordPageSummary').replaceFirst('{total}', total).replaceFirst('{page}', page).replaceFirst('{pages}', pages);
  String get systemHealth => _t('systemHealth');
  String get gotItLabel => _t('gotItLabel');
  String get addChecklistItem => _t('addChecklistItem');
  String get itemNameRequired => _t('itemNameRequired');
  String get addLabel => _t('addLabel');
  String get reportDefect => _t('reportDefect');
  String get defectTypeExample => _t('defectTypeExample');
  String get descriptionRequired => _t('descriptionRequired');
  String get reportLabel => _t('reportLabel');
  String get assignVendor => _t('assignVendor');
  String get resolveDefect => _t('resolveDefect');
  String get resolutionNotesRequired => _t('resolutionNotesRequired');
  String get resolveLabel => _t('resolveLabel');
  String get noChecklistItems => _t('noChecklistItems');
  String get noDefectsReported => _t('noDefectsReported');
  String get reviewNoteOptional => _t('reviewNoteOptional');
  String decisionSaveFailedWithError(String error) => _t('decisionSaveFailedWithError').replaceFirst('{error}', error);
  String get adminTransferWithoutRequest => _t('adminTransferWithoutRequest');
  String adminNotePrefix(String note) => _t('adminNotePrefix').replaceFirst('{note}', note);
  String get codeChecking => _t('codeChecking');
  String get codeNotFoundCheck => _t('codeNotFoundCheck');
  String get adminTransfer => _t('adminTransfer');
  String get memberCodeRequired => _t('memberCodeRequired');
  String get memberOwnReferralCodeHint => _t('memberOwnReferralCodeHint');
  String get newSponsorCodeRequired => _t('newSponsorCodeRequired');
  String get auditNoteOptional => _t('auditNoteOptional');
  String get roleRequiredLabel => _t('roleRequiredLabel');
  String get fullNameRequiredLabel => _t('fullNameRequiredLabel');
  String get passwordRequiredLabel => _t('passwordRequiredLabel');
  String get cityLabel => _t('cityLabel');
  String get createUser => _t('createUser');
  String get gpsWorkZones => _t('gpsWorkZones');
  String get addZone => _t('addZone');
  String get noZonesConfiguredHint => _t('noZonesConfiguredHint');
  String get editLabel => _t('editLabel');
  String get nameLabel => _t('nameLabel');
  String get latitudeLabel => _t('latitudeLabel');
  String get longitudeLabel => _t('longitudeLabel');
  String get radiusMetres => _t('radiusMetres');
  String get zoneType => _t('zoneType');
  String get officeLabel => _t('officeLabel');
  String get fieldSite => _t('fieldSite');
  String get clientSite => _t('clientSite');
  String get selfieRequired => _t('selfieRequired');
  String get agreementUpdate => _t('agreementUpdate');
  String get stampDutyRupees => _t('stampDutyRupees');
  String get regFeeRupees => _t('regFeeRupees');
  String get notesInternal => _t('notesInternal');
  String get searchAgreementHint => _t('searchAgreementHint');
  String get noAgreementInFilter => _t('noAgreementInFilter');
  String get newCampaign => _t('newCampaign');
  String get draftLabel => _t('draftLabel');
  String get createNewCampaign => _t('createNewCampaign');
  String get campaignNameLabel => _t('campaignNameLabel');
  String get campaignNameHint => _t('campaignNameHint');
  String get campaignTypeLabel => _t('campaignTypeLabel');
  String get smsBlast => _t('smsBlast');
  String get emailBlast => _t('emailBlast');
  String get referralLabel => _t('referralLabel');
  String get organicLabel => _t('organicLabel');
  String get eventLabel => _t('eventLabel');
  String get budgetRupees => _t('budgetRupees');
  String get pleaseEnterCampaignName => _t('pleaseEnterCampaignName');
  String get createLabel => _t('createLabel');
  String get campaignCreatedSuccessfully => _t('campaignCreatedSuccessfully');
  String failedToCreateCampaignWithError(String error) => _t('failedToCreateCampaignWithError').replaceFirst('{error}', error);
  String get tapToViewItemsWorkflowActions => _t('tapToViewItemsWorkflowActions');
  String get searchClaimNumberOrDescription => _t('searchClaimNumberOrDescription');
  String get markClaimPaidQuestion => _t('markClaimPaidQuestion');
  String get paymentReferenceRequired => _t('paymentReferenceRequired');
  String get paymentMode => _t('paymentMode');
  String get paymentReferenceRequiredMsg => _t('paymentReferenceRequiredMsg');
  String get markPaid => _t('markPaid');
  String get itemsLabel => _t('itemsLabel');
  String get noLineItems => _t('noLineItems');
  String get approvalWorkflow => _t('approvalWorkflow');
  String get noWorkflowLevels => _t('noWorkflowLevels');
  String get searchEmployeesHint => _t('searchEmployeesHint');
  String get allRoles => _t('allRoles');
  String get employeeRoleLabel => _t('employeeRoleLabel');
  String get agentRoleLabel => _t('agentRoleLabel');
  String get associateRoleLabel => _t('associateRoleLabel');
  String get allStatus => _t('allStatus');
  String get inactiveLabel => _t('inactiveLabel');
  String errorLoadingEmployeesWithError(String error) => _t('errorLoadingEmployeesWithError').replaceFirst('{error}', error);
  String get employeeColumn => _t('employeeColumn');
  String get roleColumn => _t('roleColumn');
  String get departmentColumn => _t('departmentColumn');
  String get contactColumn => _t('contactColumn');
  String get joinedColumn => _t('joinedColumn');
  String get campaignNameRequired => _t('campaignNameRequired');
  String get draftCampaignSaved => _t('draftCampaignSaved');
  String couldNotSaveDraftWithError(String error) => _t('couldNotSaveDraftWithError').replaceFirst('{error}', error);
  String get templateOptional => _t('templateOptional');
  String get writeMessageManually => _t('writeMessageManually');
  String get leadStatusLabel => _t('leadStatusLabel');
  String get allStatuses => _t('allStatuses');
  String get leadSourceLabel => _t('leadSourceLabel');
  String get allSources => _t('allSources');
  String get socialLabel => _t('socialLabel');
  String get campaignLabel => _t('campaignLabel');
  String get recountLabel => _t('recountLabel');
  String get noCampaignsYetDrafts => _t('noCampaignsYetDrafts');
  String get bestPractices => _t('bestPractices');
  String get newLabel => _t('newLabel');
  String get contactedLabel => _t('contactedLabel');
  String get addColony => _t('addColony');
  String get allStates => _t('allStates');
  String get launchingLabel => _t('launchingLabel');
  String get upcomingLabel => _t('upcomingLabel');
  String get soldOutLabel => _t('soldOutLabel');
  String get addNewColony => _t('addNewColony');
  String get colonyAddFormWillOpenHere => _t('colonyAddFormWillOpenHere');
  String editOnWebAdminPanel(String name) => _t('editOnWebAdminPanel').replaceFirst('{name}', name);
  String get noGrievanceInFilter => _t('noGrievanceInFilter');
  String get statusUpdateTitle => _t('statusUpdateTitle');
  String get chooseAssigneeTitle => _t('chooseAssigneeTitle');
  String get commentsLabel => _t('commentsLabel');
  String assignedToLabel(String assignee) => _t('assignedToLabel').replaceFirst('{assignee}', assignee);
  String get rejectionReasonRequired => _t('rejectionReasonRequired');
  String registryStatusQuestion(String status) => _t('registryStatusQuestion').replaceFirst('{status}', status);
  String get registrationNumberLabel => _t('registrationNumberLabel');
  String get reprocessLabel => _t('reprocessLabel');
  String get noNocRequest => _t('noNocRequest');
  String get noRegistryFound => _t('noRegistryFound');
  String regNoPrefix(String regNo) => _t('regNoPrefix').replaceFirst('{regNo}', regNo);
  String rejectedPrefix(String reason) => _t('rejectedPrefix').replaceFirst('{reason}', reason);
  String get slaOverdue => _t('slaOverdue');
  String get searchSubjectOrTicketNumber => _t('searchSubjectOrTicketNumber');
  String showingCountOfTotal(int shown, int total) => _t('showingCountOfTotal').replaceFirst('{shown}', '$shown').replaceFirst('{total}', '$total');
  String get assignTicketTitle => _t('assignTicketTitle');
  String get unassignLabel => _t('unassignLabel');
  String get messageLabelSimple => _t('messageLabelSimple');
  String get threadLabel => _t('threadLabel');
  String get staffReplyHint => _t('staffReplyHint');
  String get changeStatus => _t('changeStatus');
  String get approveCreatesLegalTitleVerification => _t('approveCreatesLegalTitleVerification');
  String submittedLabel(String date) => _t('submittedLabel').replaceFirst('{date}', date);
  String notesPrefix(String notes) => _t('notesPrefix').replaceFirst('{notes}', notes);
  String get markSold => _t('markSold');
  String get searchNamePhoneEmailAddress => _t('searchNamePhoneEmailAddress');
  String get noListingInFilter => _t('noListingInFilter');
  String get statusChangeQuestion => _t('statusChangeQuestion');
  String get followUpLabel => _t('followUpLabel');
  String get updateRequest => _t('updateRequest');
  String currentStatus(String status) => _t('currentStatus').replaceFirst('{status}', status);
  String get noVendor => _t('noVendor');
  String get adminNotesInternal => _t('adminNotesInternal');
  String vendorPrefix(String vendor) => _t('vendorPrefix').replaceFirst('{vendor}', vendor);
  String createdPrefix(String date) => _t('createdPrefix').replaceFirst('{date}', date);
  String get legalDisputesAdminTitle => _t('legalDisputesAdminTitle');
  String get legalDisputesLoadFailed => _t('legalDisputesLoadFailed');
  String get legalDisputeDetailLoadFailed => _t('legalDisputeDetailLoadFailed');
  String get disputeBoardHint => _t('disputeBoardHint');
  String totalOpenResolvedSummary(String total, String open, String resolved) =>
      _t('totalOpenResolvedSummary')
          .replaceFirst('{total}', total)
          .replaceFirst('{open}', open)
          .replaceFirst('{resolved}', resolved);
  String get noDisputeInFilter => _t('noDisputeInFilter');
  String get assignedToFieldLabel => _t('assignedToFieldLabel');
  String get unassignedLabel => _t('unassignedLabel');
  String disputePriorityLabel(String priority) => _t('disputePriorityLabel').replaceFirst('{priority}', priority);
  String get actionTakenLabel => _t('actionTakenLabel');
  String get resolvedAtLabel => _t('resolvedAtLabel');
  String get saveUpdateLabel => _t('saveUpdateLabel');
  String get updatedSuccess => _t('updatedSuccess');
  String get updateFailedGeneric => _t('updateFailedGeneric');
  String updateFailedWithError(String error) => _t('updateFailedWithError').replaceFirst('{error}', error);
  String errorPrefix(String error) => _t('errorPrefix').replaceFirst('{error}', error);
  String get disputeOpenStatus => _t('disputeOpenStatus');
  String get disputeInProgressStatus => _t('disputeInProgressStatus');
  String get disputeResolvedStatus => _t('disputeResolvedStatus');
  String get disputeClosedStatus => _t('disputeClosedStatus');
  String get onlineLabel => _t('onlineLabel');
  String get aiChatsLabel => _t('aiChatsLabel');
  String get leadsScoredLabel => _t('leadsScoredLabel');
  String get callsHandledLabel => _t('callsHandledLabel');
  String get interactionsLabel => _t('interactionsLabel');
  String get confidenceLabel => _t('confidenceLabel');
  String get satisfactionLabel => _t('satisfactionLabel');
  String get chatWithAi => _t('chatWithAi');
  String get scoreLeadAction => _t('scoreLeadAction');
  String get analyzePropertyAction => _t('analyzePropertyAction');
  String get noAnalyticsDataYet => _t('noAnalyticsDataYet');
  String get topIntents => _t('topIntents');
  String get noActivityYet => _t('noActivityYet');
  String get startConversationWithAiAgent => _t('startConversationWithAiAgent');
  String get scoreLeadWithAi => _t('scoreLeadWithAi');
  String get leadNameLabel => _t('leadNameLabel');
  String get phoneLabel => _t('phoneLabel');
  String get budgetRupeesLabel => _t('budgetRupeesLabel');
  String get scoreAction => _t('scoreAction');
  String get leadScoreTitle => _t('leadScoreTitle');
  String get scoreLabel => _t('scoreLabel');
  String get nextActionLabel => _t('nextActionLabel');
  String scoringFailedWithError(String err) => _t('scoringFailedWithError').replaceFirst('{error}', err);
  String get analyzePropertyTitle => _t('analyzePropertyTitle');
  String get priceRupeesLabel => _t('priceRupeesLabel');
  String get areaSqftLabel => _t('areaSqftLabel');
  String get analyzeAction => _t('analyzeAction');
  String get propertyAnalysisTitle => _t('propertyAnalysisTitle');
  String get estimatedValueLabel => _t('estimatedValueLabel');
  String get marketTrendLabel => _t('marketTrendLabel');
  String get investmentPotentialLabel => _t('investmentPotentialLabel');
  String get pricePerSqftLabel => _t('pricePerSqftLabel');
  String get expectedAppreciationLabel => _t('expectedAppreciationLabel');
  String get recommendationLabel => _t('recommendationLabel');
  String analysisFailedWithError(String err) => _t('analysisFailedWithError').replaceFirst('{error}', err);
  String get leadScorerRole => _t('leadScorerRole');
  String get salesAssistantRole => _t('salesAssistantRole');
  String get propertyExpertRole => _t('propertyExpertRole');
  String get investmentAdvisorRole => _t('investmentAdvisorRole');
  String get leadScorerDesc => _t('leadScorerDesc');
  String get salesAssistantDesc => _t('salesAssistantDesc');
  String get propertyExpertDesc => _t('propertyExpertDesc');
  String get investmentAdvisorDesc => _t('investmentAdvisorDesc');
  String failedToUpdateAlertsWithError(String err) => _t('failedToUpdateAlertsWithError').replaceFirst('{error}', err);
  String failedToDeleteWithError(String err) => _t('failedToDeleteWithError').replaceFirst('{error}', err);
  String get searchSaved => _t('searchSaved');
  String get deleteSearchTitle => _t('deleteSearchTitle');
  String deleteSearchConfirm(String name) => _t('deleteSearchConfirm').replaceFirst('{name}', name);
  String get deleteAction => _t('deleteAction');
  String get tapToSaveFirstSearch => _t('tapToSaveFirstSearch');
  String get currentHighestBid => _t('currentHighestBid');
  String get minNextBid => _t('minNextBid');
  String get yourBidAmountInr => _t('yourBidAmountInr');
  String get enterAmount => _t('enterAmount');
  String minimumBidRequired(String amount) => _t('minimumBidRequired').replaceFirst('{amount}', amount);
  String get confirmAndPlaceBid => _t('confirmAndPlaceBid');
  String get bidPlaced => _t('bidPlaced');
  String get livePropertyAuctions => _t('livePropertyAuctions');
  String get liveNow => _t('liveNow');
  String get upcomingTab => _t('upcomingTab');
  String get pastAuctions => _t('pastAuctions');
  String get noLiveAuctionsRightNow => _t('noLiveAuctionsRightNow');
  String get noUpcomingAuctionsScheduled => _t('noUpcomingAuctionsScheduled');
  String get noPastAuctionsRecorded => _t('noPastAuctionsRecorded');
  String get liveBidding => _t('liveBidding');
  String get highestBid => _t('highestBid');
  String get placeBid => _t('placeBid');
  String abovePrice(String price) => _t('abovePrice').replaceFirst('{price}', price);
  String belowPrice(String price) => _t('belowPrice').replaceFirst('{price}', price);
  String get allProperties => _t('allProperties');
  String get reportIssue => _t('reportIssue');
  String get newExpenseClaim => _t('newExpenseClaim');
  String get addItem => _t('addItem');
  String get submitClaim => _t('submitClaim');
  String get myGoals => _t('myGoals');
  String get updateLabel => _t('updateLabel');
  String get saveProgress => _t('saveProgress');

  // Self-service requests
  String get advanceRequestSubmitted => _t('advanceRequestSubmitted');
  String get salaryAdvance => _t('salaryAdvance');
  String get loanEmi => _t('loanEmi');
  String get submitRequest => _t('submitRequest');
  String get applyForAdvanceLoan => _t('applyForAdvanceLoan');
  String get encashmentRequestSubmitted => _t('encashmentRequestSubmitted');
  String get submitEncashment => _t('submitEncashment');
  String get encashLeave => _t('encashLeave');
  String get overtimeRequestSubmitted => _t('overtimeRequestSubmitted');
  String get requestOvertime => _t('requestOvertime');
  String couldNotEnroll(String err) => _t('couldNotEnroll').replaceFirst('{error}', err);
  String couldNotMarkModuleComplete(String err) => _t('couldNotMarkModuleComplete').replaceFirst('{error}', err);
  String get enrollInThisCourse => _t('enrollInThisCourse');
  String get completeAction => _t('completeAction');

  // Form 16 / downloads
  String get linkCopied => _t('linkCopied');
  String get couldNotOpenTheLink => _t('couldNotOpenTheLink');
  String get openLabel => _t('openLabel');
  String yearValue(String y) => _t('yearValue').replaceFirst('{year}', y);
  String get generateLabel => _t('generateLabel');
  String couldNotGetDownloadLink(String err) => _t('couldNotGetDownloadLink').replaceFirst('{error}', err);
  String get downloadLinkNotAvailable => _t('downloadLinkNotAvailable');
  String get form16DownloadLinkLabel => _t('form16DownloadLinkLabel');
  String get form16LinkPortalNote => _t('form16LinkPortalNote');
  String form16Title(String y) => _t('form16Title').replaceFirst('{year}', y);

  // Shift swaps
  String get rejectAction => _t('rejectAction');
  String get acceptAction => _t('acceptAction');
  String get acceptSwapTitle => _t('acceptSwapTitle');
  String get rejectSwapTitle => _t('rejectSwapTitle');
  String get acceptSwapMessage => _t('acceptSwapMessage');
  String get rejectSwapMessage => _t('rejectSwapMessage');
  String get responseRecorded => _t('responseRecorded');
  String couldNotRespond(String err) => _t('couldNotRespond').replaceFirst('{error}', err);
  String get shiftSwapRequested => _t('shiftSwapRequested');
  String couldNotRequestSwap(String err) => _t('couldNotRequestSwap').replaceFirst('{error}', err);
  String get couldNotRequestSwapFallback => _t('couldNotRequestSwapFallback');
  String get requestShiftSwap => _t('requestShiftSwap');
  String get colleagueEmployeeIdLabel => _t('colleagueEmployeeIdLabel');
  String get enterValidEmployeeId => _t('enterValidEmployeeId');
  String get shiftSwapHint => _t('shiftSwapHint');
  String get swapDateLabel => _t('swapDateLabel');
  String get reasonLabel => _t('reasonLabel');
  String get sendRequestLabel => _t('sendRequestLabel');

  // Grievances / helpdesk
  String get commentAdded => _t('commentAdded');
  String couldNotAddComment(String err) => _t('couldNotAddComment').replaceFirst('{error}', err);
  String get grievanceClosed => _t('grievanceClosed');
  String couldNotCloseGrievance(String err) => _t('couldNotCloseGrievance').replaceFirst('{error}', err);
  String get closeAndRate => _t('closeAndRate');
  String get addComment => _t('addComment');
  String get closeGrievanceTitle => _t('closeGrievanceTitle');
  String get closeGrievanceAction => _t('closeGrievanceAction');
  String couldNotSubmitGrievance(String err) => _t('couldNotSubmitGrievance').replaceFirst('{error}', err);
  String get submitGrievance => _t('submitGrievance');
  String get raiseGrievance => _t('raiseGrievance');
  String get replySent => _t('replySent');
  String couldNotSendReply(String err) => _t('couldNotSendReply').replaceFirst('{error}', err);
  String get ticketClosed => _t('ticketClosed');
  String couldNotCloseTicket(String err) => _t('couldNotCloseTicket').replaceFirst('{error}', err);
  String get closeTicket => _t('closeTicket');
  String get sendReply => _t('sendReply');
  String couldNotCreateTicket(String err) => _t('couldNotCreateTicket').replaceFirst('{error}', err);
  String get createTicket => _t('createTicket');
  String get closeTicketTitle => _t('closeTicketTitle');
  String get closeTicketMessage => _t('closeTicketMessage');
  String get supportTicketCreatedSuccessfully => _t('supportTicketCreatedSuccessfully');
  String failedToCreateTicket(String err) => _t('failedToCreateTicket').replaceFirst('{error}', err);
  String get offlineReplySavedWillSend => _t('offlineReplySavedWillSend');
  String couldNotSendReplyWithError(String err) => _t('couldNotSendReplyWithError').replaceFirst('{error}', err);
  String get smartLeadRouting => _t('smartLeadRouting');
  String get noAssociatesAvailable => _t('noAssociatesAvailable');
  String get routeLead => _t('routeLead');
  String get leadRoutedSuccessfully => _t('leadRoutedSuccessfully');
  String get noLeadsAvailableForTask => _t('noLeadsAvailableForTask');
  String get aiEmployeeWorking => _t('aiEmployeeWorking');
  String get reviewAction => _t('reviewAction');
  String get pleaseEnterPlotArea => _t('pleaseEnterPlotArea');
  String get aiPropertyValuationTitle => _t('aiPropertyValuationTitle');
  String get additionalFeatures => _t('additionalFeatures');
  String get calculateValuation => _t('calculateValuation');
  String get boostYourListing => _t('boostYourListing');
  String get youAreAlreadyOnFreePlan => _t('youAreAlreadyOnFreePlan');
  String upgradeFailed(String err) => _t('upgradeFailed').replaceFirst('{error}', err);
  String paymentFailedWithError(String err) => _t('paymentFailedWithError').replaceFirst('{error}', err);
  String get paymentCancelled => _t('paymentCancelled');
  String get autoPayoutCenter => _t('autoPayoutCenter');
  String get totalPendingPayout => _t('totalPendingPayout');
  String get processingPayouts => _t('processingPayouts');
  String get processAllPayoutsNow => _t('processAllPayoutsNow');
  String failedToProcessPayouts(String err) => _t('failedToProcessPayouts').replaceFirst('{error}', err);
  String get pleaseFillNameAndPhone => _t('pleaseFillNameAndPhone');
  String couldNotCreateLead(String err) => _t('couldNotCreateLead').replaceFirst('{error}', err);
  String get leadCreatedSuccessfully => _t('leadCreatedSuccessfully');
  String get voiceToLeadTitle => _t('voiceToLeadTitle');
  String get createLeadAction => _t('createLeadAction');
  String get documentScannerTitle => _t('documentScannerTitle');
  String get noDocumentSelected => _t('noDocumentSelected');
  String get galleryLabel => _t('galleryLabel');
  String get scanWithAi => _t('scanWithAi');
  String get noPaymentReceiptsYet => _t('noPaymentReceiptsYet');
  String totalCollectedReceipts(String count) => _t('totalCollectedReceipts').replaceFirst('{count}', count);
  String get pleaseEnterPhoneNumber => _t('pleaseEnterPhoneNumber');
  String get callEnded => _t('callEnded');
  String get aiVoiceCallTitle => _t('aiVoiceCallTitle');
  String get startCall => _t('startCall');
  String get endCallAction => _t('endCallAction');
  String get congratulationsTitle => _t('congratulationsTitle');
  String get openAssociateDashboard => _t('openAssociateDashboard');
  String get becomeAssociatePartnerTitle => _t('becomeAssociatePartnerTitle');
  String get apsDreamHomeAssociatePartner => _t('apsDreamHomeAssociatePartner');
  String get youAreNowAssociatePartner => _t('youAreNowAssociatePartner');
  String get upgradeCustomerToAssociateBody => _t('upgradeCustomerToAssociateBody');
  String get emiCollectionTitle => _t('emiCollectionTitle');
  String get lateFeesLabel => _t('lateFeesLabel');
  String get startNavigation => _t('startNavigation');
  String get noLocationDataForCustomer => _t('noLocationDataForCustomer');
  String get messageTemplates => _t('messageTemplates');
  String get performanceRewards => _t('performanceRewards');
  String targetValue(String v) => _t('targetValue').replaceFirst('{value}', v);
  String get markAsAvailable => _t('markAsAvailable');
  String get markAsSold => _t('markAsSold');
  String get putOnHold => _t('putOnHold');
  String get markAsPending => _t('markAsPending');
  String get loginWithMobileToChatSeller => _t('loginWithMobileToChatSeller');
  String get couldNotReachSellerNow => _t('couldNotReachSellerNow');
  String get sellerNotifiedTapChat => _t('sellerNotifiedTapChat');
  String sellerLabel(String name) => _t('sellerLabel').replaceFirst('{name}', name);
  String get restartDiscovery => _t('restartDiscovery');
  String get bookPriorityNriCall => _t('bookPriorityNriCall');
  String get nriFaqHeading => _t('nriFaqHeading');
  String get pleaseEnterEmailAddress => _t('pleaseEnterEmailAddress');
  String get emailClassificationTitle => _t('emailClassificationTitle');
  String get classifyEmail => _t('classifyEmail');
  String get myColonyHeatmap => _t('myColonyHeatmap');
  String get noLeadsAssignedToColonyYet => _t('noLeadsAssignedToColonyYet');
  String get noUnreadNotifications => _t('noUnreadNotifications');
  String get noReadNotifications => _t('noReadNotifications');
  String get readWillAppearHere => _t('readWillAppearHere');
  String get justNow => _t('justNow');
  String get yesterday => _t('yesterday');

  String selectedCount(int count) =>
      _t('selectedCount').replaceFirst('{n}', '$count');
  String minutesAgo(int minutes) =>
      _t('minutesAgo').replaceFirst('{n}', '$minutes');
  String hoursAgo(int hours) => _t('hoursAgo').replaceFirst('{n}', '$hours');

  // Customer home screen
  String get searchHint => _t('searchHint');
  String get actionColonies => _t('actionColonies');
  String get actionPlots => _t('actionPlots');
  String get actionProperties => _t('actionProperties');
  String get actionEmiCalc => _t('actionEmiCalc');
  String get actionPost => _t('actionPost');
  String get seeAll => _t('seeAll');
  String get freeSiteVisit => _t('freeSiteVisit');
  String get bookFreeVisitTitle => _t('bookFreeVisitTitle');
  String get bookFreeVisitSubtitle => _t('bookFreeVisitSubtitle');
  String get bookFreeVisitCta => _t('bookFreeVisitCta');
  String get maintenance => _t('maintenance');
  String get toolsQuickServices => _t('toolsQuickServices');
  String get featuredColonies => _t('featuredColonies');
  String get explorePremium => _t('explorePremium');
  String get support => _t('support');

  // Sync status
  String get online => _t('online');
  String get offline => _t('offline');
  String get sync => _t('sync');
  String get syncNow => _t('syncNow');
  String get syncing => _t('syncing');
  String get synced => _t('synced');
  String get syncFailed => _t('syncFailed');
  String get pendingStatus => _t('pendingStatus');
  String get idleStatus => _t('idleStatus');
  String get failedShort => _t('failedShort');
  String get retrySync => _t('retrySync');
  String get pendingSync => _t('pendingSync');
  String get syncNowLabel => _t('syncNowLabel');
  String get showingCachedData => _t('showingCachedData');
  String get failedUploadsTapRetry => _t('failedUploadsTapRetry');
  String get noFailedUploads => _t('noFailedUploads');
  String retryingUploads(int count) =>
      _t('retryingUploads').replaceFirst('{n}', '$count');

  // Meeting scheduler
  String get execConsultationScheduler => _t('execConsultationScheduler');
  String get vipExecutiveSession => _t('vipExecutiveSession');
  String get vipExecutiveSessionHint => _t('vipExecutiveSessionHint');
  String get meetingNotesHint => _t('meetingNotesHint');
  String get confirmExecAppointment => _t('confirmExecAppointment');
  String get yourScheduledConsultations => _t('yourScheduledConsultations');
  String get selectTypeAndSlot => _t('selectTypeAndSlot');
  String get appointmentBooked => _t('appointmentBooked');

  // NRI desk
  String get nriDeskTitle => _t('nriDeskTitle');
  String get investAnywhere => _t('investAnywhere');
  String get femaNote => _t('femaNote');
  String get chatWithNriDesk => _t('chatWithNriDesk');
  String get remoteRegistryPoa => _t('remoteRegistryPoa');
  String get requestPriorityConsult => _t('requestPriorityConsult');
  String get requestPriorityConsultHint => _t('requestPriorityConsultHint');
  String get countryOfResidence => _t('countryOfResidence');
  String get passportOci => _t('passportOci');
  String get nriInquiryRegistered => _t('nriInquiryRegistered');
  String get nriInquiryNotSaved => _t('nriInquiryNotSaved');
  String get indicativeExchangeRates => _t('indicativeExchangeRates');
  String get ratesSnapshotHint => _t('ratesSnapshotHint');

  // Farmer / land partner desk
  String get farmerDeskTitle => _t('farmerDeskTitle');
  String get offerLandParcel => _t('offerLandParcel');
  String get directSettlementHint => _t('directSettlementHint');
  String get khasraLabel => _t('khasraLabel');
  String get khasraHint => _t('khasraHint');
  String get landAreaLabel => _t('landAreaLabel');
  String get landAreaHint => _t('landAreaHint');
  String get villageTehsilLabel => _t('villageTehsilLabel');
  String get villageTehsilHint => _t('villageTehsilHint');
  String get expectedPriceLabel => _t('expectedPriceLabel');
  String get expectedPriceHint => _t('expectedPriceHint');
  String get remarksRoadLabel => _t('remarksRoadLabel');
  String get remarksRoadHint => _t('remarksRoadHint');
  String get enterKhasraArea => _t('enterKhasraArea');
  String get submitLandInspection => _t('submitLandInspection');
  String get submitted => _t('submitted');
  String get totalLandPartnered => _t('totalLandPartnered');
  String get offerLandCta => _t('offerLandCta');
  String get compensationReceived => _t('compensationReceived');
  String get pendingDisbursal => _t('pendingDisbursal');
  String get landownerGuarantees => _t('landownerGuarantees');
  String get registeredLandHoldings => _t('registeredLandHoldings');

  // Passbook
  String get digitalPassbook => _t('digitalPassbook');
  String get couldNotLoadPassbook => _t('couldNotLoadPassbook');
  String get plotPassbookSummary => _t('plotPassbookSummary');
  String get verificationOnRequest => _t('verificationOnRequest');
  String get totalPlotValue => _t('totalPlotValue');
  String get totalPaidLabel => _t('totalPaidLabel');
  String get balanceDues => _t('balanceDues');
  String get prepaymentSimulator => _t('prepaymentSimulator');
  String get prepaymentSimulatorHint => _t('prepaymentSimulatorHint');
  String get prepayExtraAmount => _t('prepayExtraAmount');
  String get calculateSavings => _t('calculateSavings');
  String get officialPassbook => _t('officialPassbook');
  String get caBankVerified => _t('caBankVerified');
  String get statementUnavailable => _t('statementUnavailable');
  String tenureSaved(int months) =>
      _t('tenureSaved').replaceFirst('{n}', '$months');
  String interestSaved(String amount) =>
      _t('interestSaved').replaceFirst('{x}', amount);

  // Allotment acceptance
  String get digitalAllotmentDesk => _t('digitalAllotmentDesk');
  String get officialAllotmentLetter => _t('officialAllotmentLetter');
  String get allotmentLetterHint => _t('allotmentLetterHint');
  String get myAllotmentCertificates => _t('myAllotmentCertificates');
  String get allottedSigned => _t('allottedSigned');
  String get pendingAcceptance => _t('pendingAcceptance');
  String get plotArea => _t('plotArea');
  String get totalValue => _t('totalValue');
  String get downloadSignedLetter => _t('downloadSignedLetter');
  String get downloading => _t('downloading');
  String get authenticateAcceptAllotment => _t('authenticateAcceptAllotment');
  String get otpDialogHint => _t('otpDialogHint');
  String get invalidOtp => _t('invalidOtp');
  String get authenticateSign => _t('authenticateSign');
  String get allotmentAccepted => _t('allotmentAccepted');
  String get allotmentDownloadError => _t('allotmentDownloadError');
  String acceptAllotmentTitle(String plot) =>
      _t('acceptAllotmentTitle').replaceFirst('{plot}', plot);

  // Profile screen
  String get statProperties => _t('statProperties');
  String get statBookings => _t('statBookings');
  String get statSaved => _t('statSaved');
  String get kycVerification => _t('kycVerification');
  String get kycVerified => _t('kycVerified');
  String get kycUnderReview => _t('kycUnderReview');
  String get kycNotStarted => _t('kycNotStarted');
  String get kycVerifiedHint => _t('kycVerifiedHint');
  String get kycUnderReviewHint => _t('kycUnderReviewHint');
  String get kycNotStartedHint => _t('kycNotStartedHint');
  String get logout => _t('logout');
  String get logoutConfirm => _t('logoutConfirm');
  String get cancel => _t('cancel');

  // Profile detail sections
  String get personalInformation => _t('personalInformation');
  String get fieldFullName => _t('fieldFullName');
  String get fieldEmail => _t('fieldEmail');
  String get fieldPhone => _t('fieldPhone');
  String get saveChanges => _t('saveChanges');
  String get labelName => _t('labelName');
  String get notSet => _t('notSet');
  String get notProvided => _t('notProvided');
  String get bankDetails => _t('bankDetails');
  String get editAction => _t('editAction');
  String get addAction => _t('addAction');
  String get bankName => _t('bankName');
  String get accountLast4 => _t('accountLast4');
  String get ifscCode => _t('ifscCode');
  String get upiId => _t('upiId');
  String get newAccountBlankKeep => _t('newAccountBlankKeep');
  String get accountNumber => _t('accountNumber');
  String get upiOptional => _t('upiOptional');
  String get saveBankDetails => _t('saveBankDetails');
  String get noBankDetails => _t('noBankDetails');
  String get addBankDetailsHint => _t('addBankDetailsHint');
  String get addressTitle => _t('addressTitle');
  String get addressLine => _t('addressLine');
  String get city => _t('city');
  String get state => _t('state');
  String get pincode => _t('pincode');
  String get saveAddress => _t('saveAddress');
  String get noAddressAdded => _t('noAddressAdded');
  String get cityState => _t('cityState');

  // Notification preferences
  String get notificationPreferencesTitle => _t('notificationPreferencesTitle');
  String get multiChannelAlertCenter => _t('multiChannelAlertCenter');
  String get notificationPreferencesHint => _t('notificationPreferencesHint');
  String get saveAllPreferences => _t('saveAllPreferences');
  String get saving => _t('saving');
  String get confirmRoleTitle => _t('confirmRoleTitle');
  String confirmRoleBody(String role) =>
      _t('confirmRoleBody').replaceFirst('{role}', role);
  String get sponsorCodeRequired => _t('sponsorCodeRequired');

  // My site visits
  String get mySiteVisits => _t('mySiteVisits');
  String get statusScheduled => _t('statusScheduled');
  String get statusConfirmed => _t('statusConfirmed');
  String get statusCompleted => _t('statusCompleted');
  String get statusCancelled => _t('statusCancelled');
  String get pendingSyncLabel => _t('pendingSyncLabel');
  String get completeVisit => _t('completeVisit');
  String get checkIn => _t('checkIn');
  String get reschedule => _t('reschedule');
  String get rateVisit => _t('rateVisit');
  String get noSiteVisits => _t('noSiteVisits');
  String get bookSiteVisit => _t('bookSiteVisit');

  // Support tickets
  String get supportTickets => _t('supportTickets');
  String get newTicket => _t('newTicket');
  String get statTotal => _t('statTotal');
  String get statOpen => _t('statOpen');
  String get statInProgress => _t('statInProgress');
  String get categoryLabel => _t('categoryLabel');
  String get priorityLabel => _t('priorityLabel');
  String get subjectLabel => _t('subjectLabel');
  String get messageLabel => _t('messageLabel');
  String get noSupportTickets => _t('noSupportTickets');
  String get statusOpen => _t('statusOpen');
  String get statusInProgress => _t('statusInProgress');
  String get statusResolved => _t('statusResolved');
  String get statusClosed => _t('statusClosed');

  // Favorites screen
  String get myFavorites => _t('myFavorites');
  String get signInToViewFavorites => _t('signInToViewFavorites');
  String get favoritesSignInHint => _t('favoritesSignInHint');
  String get signIn => _t('signIn');
  String get noFavoritesYet => _t('noFavoritesYet');
  String get favoritesEmptyHint => _t('favoritesEmptyHint');
  String get browseProperties => _t('browseProperties');
  String get removedFromFavorites => _t('removedFromFavorites');
  String get untitledProperty => _t('untitledProperty');
  String noFavoritesIn(String filter) =>
      _t('noFavoritesIn').replaceFirst('{f}', filter);

  // Abandoned payment
  String get paymentNotCompletedTitle => _t('paymentNotCompletedTitle');
  String get paymentNotCompletedBody => _t('paymentNotCompletedBody');
  String get releasePlotAction => _t('releasePlotAction');
  String get resumePaymentAction => _t('resumePaymentAction');
  String get plotReleased => _t('plotReleased');
  String get plotReleaseFailed => _t('plotReleaseFailed');

  // Saved searches
  String get savedSearches => _t('savedSearches');
  String get saveSearch => _t('saveSearch');
  String get searchNameLabel => _t('searchNameLabel');
  String get searchGardensLabel => _t('searchGardensLabel');
  String get keywordLabel => _t('keywordLabel');
  String get keywordHint => _t('keywordHint');
  String get locationColonyLabel => _t('locationColonyLabel');
  String get maxPriceLabel => _t('maxPriceLabel');
  String get emailAlerts => _t('emailAlerts');
  String get searchDeleted => _t('searchDeleted');
  String get searchNameRequired => _t('searchNameRequired');
  String get couldNotSaveSearch => _t('couldNotSaveSearch');
  String get noSavedSearches => _t('noSavedSearches');

  // Offers
  String get festiveOffers => _t('festiveOffers');
  String get noLiveOffers => _t('noLiveOffers');
  String get festivalSpecialDeals => _t('festivalSpecialDeals');
  String get shareCodeHint => _t('shareCodeHint');
  String get noExpiryDate => _t('noExpiryDate');
  String get expired => _t('expired');
  String get endsToday => _t('endsToday');
  String get endsTomorrow => _t('endsTomorrow');
  String promoCodeCopied(String code) =>
      _t('promoCodeCopied').replaceFirst('{code}', code);
  String validTill(String date) =>
      _t('validTill').replaceFirst('{d}', date);
  String endsInDays(int days) =>
      _t('endsInDays').replaceFirst('{n}', '$days');

  // Site-visit booking
  String get bookVisitTitle => _t('bookVisitTitle');
  String get myVisits => _t('myVisits');
  String get freeGuidedVisit => _t('freeGuidedVisit');
  String get freeGuidedVisitHint => _t('freeGuidedVisitHint');
  String get sectionSelectTownship => _t('sectionSelectTownship');
  String get coloniesLoading => _t('coloniesLoading');
  String get sectionDateTime => _t('sectionDateTime');
  String get sectionPickup => _t('sectionPickup');
  String get pickupQuestion => _t('pickupQuestion');
  String get pickupHint => _t('pickupHint');
  String get pickupAddressHint => _t('pickupAddressHint');
  String get sectionVisitorDetails => _t('sectionVisitorDetails');
  String get fullNameLabel => _t('fullNameLabel');
  String get mobileWhatsappLabel => _t('mobileWhatsappLabel');
  String get confirmFreeVisit => _t('confirmFreeVisit');
  String get namePhoneRequired => _t('namePhoneRequired');
  String get visitScheduled => _t('visitScheduled');
  String get ok => _t('ok');
  String visitDateLine(String date, String slot) =>
      _t('visitDateLine').replaceFirst('{date}', date).replaceFirst('{slot}', slot);
  String pickupLine(String location) =>
      _t('pickupLine').replaceFirst('{where}', location);

  // Documents screen
  String get myDocuments => _t('myDocuments');
  String get uploadDocument => _t('uploadDocument');
  String get takePhoto => _t('takePhoto');
  String get takePhotoHint => _t('takePhotoHint');
  String get chooseGallery => _t('chooseGallery');
  String get chooseGalleryHint => _t('chooseGalleryHint');
  String get chooseFile => _t('chooseFile');
  String get chooseFileHint => _t('chooseFileHint');
  String get documentType => _t('documentType');
  String get docTypeIdentity => _t('docTypeIdentity');
  String get docTypeAgreement => _t('docTypeAgreement');
  String get docTypeReceipt => _t('docTypeReceipt');
  String get docTypeOther => _t('docTypeOther');
  String get documentUploaded => _t('documentUploaded');
  String get noDocumentsYet => _t('noDocumentsYet');
  String get noDocumentsHint => _t('noDocumentsHint');

  // Payment history
  String get paymentHistoryTitle => _t('paymentHistoryTitle');
  String get couldNotLoadPaymentHistory => _t('couldNotLoadPaymentHistory');
  String get noPaymentsYet => _t('noPaymentsYet');
  String get totalPaid => _t('totalPaid');
  String get paymentTransactions => _t('paymentTransactions');
  String entriesCount(Object count) => _t('entriesCount').replaceAll('{n}', '$count').replaceAll('{count}', '$count');
  String get noEntriesInBatch => _t('noEntriesInBatch');
  String beneficiaryLabel(String id) => _t('beneficiaryLabel').replaceFirst('{id}', id);
  String get labelBooking => _t('labelBooking');
  String get labelMethod => _t('labelMethod');
  String get labelTxnId => _t('labelTxnId');
  String get receiptLabel => _t('receiptLabel');
  String get labelDate => _t('labelDate');

  // My bookings
  String get myBookingsTitle => _t('myBookingsTitle');
  String get activeLabel => _t('activeLabel');
  String get failedToLoadBookings => _t('failedToLoadBookings');
  String get noBookingsFound => _t('noBookingsFound');
  String get bookPlotToStart => _t('bookPlotToStart');
  String get browseColonies => _t('browseColonies');
  String get noActiveBookings => _t('noActiveBookings');
  String get noCompletedBookings => _t('noCompletedBookings');
  String get noBookingsAll => _t('noBookingsAll');
  String get noActiveBookingsHint => _t('noActiveBookingsHint');
  String get completedBookingsHint => _t('completedBookingsHint');
  String get holdExpired => _t('holdExpired');
  String holdExpiresIn(int h, int m) => _t('holdExpiresIn')
      .replaceFirst('{h}', '$h')
      .replaceFirst('{m}', '$m');
  String get cancelBookingTitle => _t('cancelBookingTitle');
  String cancelBookingBody(String number) =>
      _t('cancelBookingBody').replaceFirst('{n}', number);
  String get noShort => _t('noShort');
  String get cancelBookingAction => _t('cancelBookingAction');
  String get bookingCancelled => _t('bookingCancelled');
  String get cancelNotDone => _t('cancelNotDone');
  String cancelFailed(String e) => _t('cancelFailed').replaceFirst('{e}', e);
  String bookedOn(String d) => _t('bookedOn').replaceFirst('{d}', d);
  String get amountLabel => _t('amountLabel');
  String get registryLabel => _t('registryLabel');
  String get payNow => _t('payNow');
  String get receiptAfterPayment => _t('receiptAfterPayment');
  String get plotBookingFallback => _t('plotBookingFallback');

  // Inquiry threads
  String get messagesTitle => _t('messagesTitle');
  String get refresh => _t('refresh');
  String get couldNotLoadMessages => _t('couldNotLoadMessages');
  String get couldNotLoadMessagesPull => _t('couldNotLoadMessagesPull');
  String get noMessageThreads => _t('noMessageThreads');
  String get noMessageThreadsHint => _t('noMessageThreadsHint');
  String get propertyEnquiry => _t('propertyEnquiry');
  String get noMessagesYet => _t('noMessagesYet');
  String get otherPartyNoAccount => _t('otherPartyNoAccount');
  String get couldNotSendMessage => _t('couldNotSendMessage');
  String couldNotSend(String e) => _t('couldNotSend').replaceFirst('{e}', e);
  String get noMessagesSayHello => _t('noMessagesSayHello');
  String get you => _t('you');
  String get otherParty => _t('otherParty');
  String get typeMessageHint => _t('typeMessageHint');
  String get send => _t('send');

  // Wallet activation
  String get walletFeatEmi => _t('walletFeatEmi');
  String get walletFeatReferral => _t('walletFeatReferral');
  String get walletFeatWithdrawal => _t('walletFeatWithdrawal');
  String get walletFeatBooking => _t('walletFeatBooking');
  String get walletFeatSupport => _t('walletFeatSupport');
  String get walletFeatAutoEmi => _t('walletFeatAutoEmi');
  String get walletFeatAnalytics => _t('walletFeatAnalytics');
  String get walletFeatManager => _t('walletFeatManager');
  String get walletFeatVip => _t('walletFeatVip');
  String get walletFeatZeroFee => _t('walletFeatZeroFee');
  String get failedToStartPayment => _t('failedToStartPayment');
  String get paymentOrderIncomplete => _t('paymentOrderIncomplete');
  String paymentFailedToStart(String e) =>
      _t('paymentFailedToStart').replaceFirst('{e}', e);
  String get walletActivated => _t('walletActivated');
  String activationFailed(String m) =>
      _t('activationFailed').replaceFirst('{m}', m);
  String get unknownError => _t('unknownError');
  String verificationFailed(String e) =>
      _t('verificationFailed').replaceFirst('{e}', e);
  String paymentFailed(String m, String c) => _t('paymentFailed')
      .replaceFirst('{m}', m)
      .replaceFirst('{c}', c);
  String get cancelledLabel => _t('cancelledLabel');
  String externalWalletSelected(String w) =>
      _t('externalWalletSelected').replaceFirst('{w}', w);
  String get activateWallet => _t('activateWallet');
  String get back => _t('back');
  String get unlockYourWallet => _t('unlockYourWallet');
  String get unlockWalletHint => _t('unlockWalletHint');
  String activePlan(String name) =>
      _t('activePlan').replaceFirst('{name}', name);
  String get walletFallback => _t('walletFallback');
  String activatedOn(String d) => _t('activatedOn').replaceFirst('{d}', d);
  String get packageLabel => _t('packageLabel');
  String pricePerYear(String p) => _t('pricePerYear').replaceFirst('{p}', p);
  String get mostPopular => _t('mostPopular');
  String referralReward(String amt, String p, String l2) => _t('referralReward')
      .replaceFirst('{amt}', amt)
      .replaceFirst('{p}', p)
      .replaceFirst('{l2}', l2);
  String referralRewardL2(String p) =>
      _t('referralRewardL2').replaceFirst('{p}', p);
  String get alreadyActive => _t('alreadyActive');
  String get processing => _t('processing');
  String activateFor(String amt) => _t('activateFor').replaceFirst('{amt}', amt);
  String get walletActivationNote => _t('walletActivationNote');

  // Referral earnings
  String get referralEarningsTitle => _t('referralEarningsTitle');
  String shareMessage(String c) => _t('shareMessage').replaceFirst('{c}', c);
  String shareMessageWithLink(String c, String url) => _t('shareMessageWithLink')
      .replaceFirst('{c}', c)
      .replaceFirst('{url}', url);
  String get referralLinkCopied => _t('referralLinkCopied');
  String get yourReferralCode => _t('yourReferralCode');
  String get share => _t('share');
  String get copyLink => _t('copyLink');
  String get totalReferrals => _t('totalReferrals');
  String get activeBooked => _t('activeBooked');
  String get totalEarned => _t('totalEarned');
  String get thisMonth => _t('thisMonth');
  String get withdrawEarnings => _t('withdrawEarnings');
  String get withdrawTitle => _t('withdrawTitle');
  String totalEarnedSoFar(String amt) =>
      _t('totalEarnedSoFar').replaceFirst('{amt}', amt);
  String get withdrawHint => _t('withdrawHint');
  String get amountRupeesLabel => _t('amountRupeesLabel');
  String get requestWithdrawal => _t('requestWithdrawal');
  String get minWithdrawal => _t('minWithdrawal');
  String get withdrawalSubmitted => _t('withdrawalSubmitted');
  String get couldNotSubmitRequest => _t('couldNotSubmitRequest');
  String couldNotSubmit(String e) => _t('couldNotSubmit').replaceFirst('{e}', e);
  String get earningsBySource => _t('earningsBySource');
  String get noReferralEarnings => _t('noReferralEarnings');
  String earningsCount(int n) => _t(
    n == 1 ? 'earningsCountOne' : 'earningsCountMany',
  ).replaceFirst('{n}', '$n');
  String get recentActivity => _t('recentActivity');
  String get noRecentActivity => _t('noRecentActivity');
  String get leaderboard => _t('leaderboard');
  String myRank(int n) => _t('myRank').replaceFirst('{n}', '$n');
  String get noRankings => _t('noRankings');
  String get userLabel => _t('userLabel');

  // Booking confirmation
  String get couldNotLoadBookingPull => _t('couldNotLoadBookingPull');
  String get bookingConfirmationTitle => _t('bookingConfirmationTitle');
  String get bookingNotFound => _t('bookingNotFound');
  String get bookingNotFoundHint => _t('bookingNotFoundHint');
  String get viewMyBookings => _t('viewMyBookings');
  String get bookingNumberLabel => _t('bookingNumberLabel');
  String get bookingIdLabel => _t('bookingIdLabel');
  String get statusLabel => _t('statusLabel');
  String get paymentStatusLabel => _t('paymentStatusLabel');
  String get propertyLabel => _t('propertyLabel');
  String get bookedByLabel => _t('bookedByLabel');
  String get bookingDateLabel => _t('bookingDateLabel');
  String get totalAmountLabel => _t('totalAmountLabel');
  String get paidSoFarLabel => _t('paidSoFarLabel');
  String get balanceDueLabel => _t('balanceDueLabel');
  String get nothingDue => _t('nothingDue');
  String get bookingCancelledTitle => _t('bookingCancelledTitle');
  String get bookingReceived => _t('bookingReceived');
  String get bookingConfirmed => _t('bookingConfirmed');
  String get bookingPendingHint => _t('bookingPendingHint');
  String get bookingSummaryHint => _t('bookingSummaryHint');
  String payAmount(String amount) =>
      _t('payAmount').replaceFirst('{amt}', amount);
  String get trackViaInquiries => _t('trackViaInquiries');
  String bookingTokenBalance(String ref) =>
      _t('bookingTokenBalance').replaceFirst('{ref}', ref);

  // KYC status
  String get kycStatusTitle => _t('kycStatusTitle');
  String get refreshStatus => _t('refreshStatus');
  String get noKycData => _t('noKycData');
  String get startKycHint => _t('startKycHint');
  String get startKyc => _t('startKyc');
  String get kycCompletedTitle => _t('kycCompletedTitle');
  String get kycRejectedTitle => _t('kycRejectedTitle');
  String get kycInProgressTitle => _t('kycInProgressTitle');
  String get kycPendingTitle => _t('kycPendingTitle');
  String statusLine(String status) =>
      _t('statusLine').replaceFirst('{s}', status);
  String verifiedOn(String date) =>
      _t('verifiedOn').replaceFirst('{d}', date);
  String get verificationSteps => _t('verificationSteps');
  String get stepPanVerification => _t('stepPanVerification');
  String get stepAadhaarVerification => _t('stepAadhaarVerification');
  String get stepDocumentUpload => _t('stepDocumentUpload');
  String get stepFaceMatching => _t('stepFaceMatching');
  String get stepVideoKyc => _t('stepVideoKyc');
  String get doneLabel => _t('doneLabel');
  String get kycDetailsTitle => _t('kycDetailsTitle');
  String get kycIdLabel => _t('kycIdLabel');
  String get createdAtLabel => _t('createdAtLabel');
  String get verifiedAtLabel => _t('verifiedAtLabel');
  String get panNumberLabel => _t('panNumberLabel');
  String get aadhaarNumberLabel => _t('aadhaarNumberLabel');
  String get activityTimeline => _t('activityTimeline');
  String get timelineKycInitiated => _t('timelineKycInitiated');
  String get timelineKycInitiatedDesc => _t('timelineKycInitiatedDesc');
  String get timelinePanVerified => _t('timelinePanVerified');
  String get timelinePanVerifiedDesc => _t('timelinePanVerifiedDesc');
  String get timelineAadhaarVerified => _t('timelineAadhaarVerified');
  String get timelineAadhaarVerifiedDesc => _t('timelineAadhaarVerifiedDesc');
  String get timelineDocumentsUploaded => _t('timelineDocumentsUploaded');
  String get timelineDocumentsUploadedDesc =>
      _t('timelineDocumentsUploadedDesc');
  String get timelineKycCompletedDesc => _t('timelineKycCompletedDesc');
  String get verifiedShort => _t('verifiedShort');
  String get uploadedShort => _t('uploadedShort');
  String get continueKyc => _t('continueKyc');
  String get downloadKycCertificate => _t('downloadKycCertificate');
  String get shareKycStatus => _t('shareKycStatus');

  // Plot booking form
  String get bookPlotTitle => _t('bookPlotTitle');
  String get plotNotFound => _t('plotNotFound');
  String get customerDetails => _t('customerDetails');
  String get pleaseEnterName => _t('pleaseEnterName');
  String get phoneNumberRequired => _t('phoneNumberRequired');
  String get pleaseEnterPhone => _t('pleaseEnterPhone');
  String get pleaseEnter10Digit => _t('pleaseEnter10Digit');
  String get emailAddressLabel => _t('emailAddressLabel');
  String get paymentPlan => _t('paymentPlan');
  String get tokenAmount => _t('tokenAmount');
  String get tokenSubtitle => _t('tokenSubtitle');
  String get fullPayment => _t('fullPayment');
  String get fullPaymentSubtitle => _t('fullPaymentSubtitle');
  String get agreeTerms => _t('agreeTerms');
  String get agreeTermsHint => _t('agreeTermsHint');
  String get enterPromoCode => _t('enterPromoCode');
  String get promoApplied => _t('promoApplied');
  String get invalidPromoCode => _t('invalidPromoCode');
  String get couldNotVerifyPromo => _t('couldNotVerifyPromo');
  String get festivalPromoCode => _t('festivalPromoCode');
  String get appliedLabel => _t('appliedLabel');
  String get promoCodeHint => _t('promoCodeHint');
  String get applyAction => _t('applyAction');
  String youSave(String amount) =>
      _t('youSave').replaceFirst('{amt}', amount);
  String agreementValue(String total, String discount, String net) =>
      _t('agreementValue')
          .replaceFirst('{a}', total)
          .replaceFirst('{b}', discount)
          .replaceFirst('{c}', net);
  String get areaLabel => _t('areaLabel');
  String get facingLabel => _t('facingLabel');
  String get priceLabel => _t('priceLabel');
  String plotWithNumber(String number) =>
      _t('plotWithNumber').replaceFirst('{n}', number);
  String afterPromoOff(String amount) =>
      _t('afterPromoOff').replaceFirst('{amt}', amount);
  String get pleaseAgreeTerms => _t('pleaseAgreeTerms');
  String get plotNoLongerAvailable => _t('plotNoLongerAvailable');
  String get couldNotCreateBooking => _t('couldNotCreateBooking');
  String bookingFailed(String error) =>
      _t('bookingFailed').replaceFirst('{e}', error);
  String plotBookingDesc(String plot) =>
      _t('plotBookingDesc').replaceFirst('{p}', plot);
  String get promoAppliedSuffix => _t('promoAppliedSuffix');

  // Customer dashboard
  String get unknownErrorLabel => _t('unknownErrorLabel');
  String get sessionExpiredRelogin => _t('sessionExpiredRelogin');
  String get customerFallback => _t('customerFallback');
  String get welcomeBack => _t('welcomeBack');
  String get agreementSignPending => _t('agreementSignPending');
  String agreementSignBody(String plot, String colony) =>
      _t('agreementSignBody')
          .replaceFirst('{plot}', plot)
          .replaceFirst('{colony}', colony);
  String get signNow => _t('signNow');
  String get emiOverdue => _t('emiOverdue');
  String emiOverdueBody(String amount, String date) => _t('emiOverdueBody')
      .replaceFirst('{amt}', amount)
      .replaceFirst('{d}', date);
  String get payNowCta => _t('payNowCta');
  String get emiDueSoon => _t('emiDueSoon');
  String emiDueSoonBody(String amount, String date) => _t('emiDueSoonBody')
      .replaceFirst('{amt}', amount)
      .replaceFirst('{d}', date);
  String get viewSchedule => _t('viewSchedule');
  String get emiBalanceDue => _t('emiBalanceDue');
  String emiBalanceBody(String amount) =>
      _t('emiBalanceBody').replaceFirst('{amt}', amount);
  String get activeBookingsStat => _t('activeBookingsStat');
  String get pendingEmisStat => _t('pendingEmisStat');
  String get totalPaidStat => _t('totalPaidStat');
  String emisDueNext(int count, String date) => _t('emisDueNext')
      .replaceFirst('{n}', '$count')
      .replaceFirst('{d}', date);
  String installmentsDue(int count) =>
      _t('installmentsDue').replaceFirst('{n}', '$count');
  String get balanceDueShort => _t('balanceDueShort');
  String ofAmountBooked(String amount) =>
      _t('ofAmountBooked').replaceFirst('{amt}', amount);
  String get allBookedAmountPaid => _t('allBookedAmountPaid');
  String get yourBookings => _t('yourBookings');
  String get viewAll => _t('viewAll');
  String get noActiveBookingsYet => _t('noActiveBookingsYet');
  String get explorePlotsHint => _t('explorePlotsHint');
  String get needHelp => _t('needHelp');
  String get supportReplyHint => _t('supportReplyHint');
  String callPhone(String phone) =>
      _t('callPhone').replaceFirst('{p}', phone);
  String get whatsappUs => _t('whatsappUs');
  String get whatsappHelpMessage => _t('whatsappHelpMessage');
  String get whatsappInterestMessage => _t('whatsappInterestMessage');

  // Colony detail
  String get colonyNotFound => _t('colonyNotFound');
  String get colonyNotFoundHint => _t('colonyNotFoundHint');
  String get askAiAboutColony => _t('askAiAboutColony');
  String get shareColony => _t('shareColony');
  String get locationLabel => _t('locationLabel');
  String get blockWisePricing => _t('blockWisePricing');
  String blockPriceLine(String block, String price) => _t('blockPriceLine')
      .replaceFirst('{b}', block)
      .replaceFirst('{p}', price);
  String get premiumCornerNote => _t('premiumCornerNote');
  String get aboutThisColony => _t('aboutThisColony');
  String get noDescriptionAvailable => _t('noDescriptionAvailable');
  String get plotAvailability => _t('plotAvailability');
  String get amenitiesLabel => _t('amenitiesLabel');
  String get masterPlanLayout => _t('masterPlanLayout');
  String get masterPlan => _t('masterPlan');
  String get viewPlotGrid => _t('viewPlotGrid');
  String get videoTour => _t('videoTour');
  String get watchVideoTour => _t('watchVideoTour');
  String get exploreVirtualTour => _t('exploreVirtualTour');
  String get downloadBrochure => _t('downloadBrochure');
  String get getDirections => _t('getDirections');
  String get nearbyPlaces => _t('nearbyPlaces');
  String get teamAvailable247 => _t('teamAvailable247');
  String get callLabel => _t('callLabel');
  String get startingFrom => _t('startingFrom');
  String get rateFrom => _t('rateFrom');
  String viewPlots(int count) =>
      _t('viewPlots').replaceFirst('{n}', '$count');
  String get soldOut => _t('soldOut');
  String get availableLabel => _t('availableLabel');
  String get holdLabel => _t('holdLabel');
  String get bookedLabel => _t('bookedLabel');
  String get soldLabel => _t('soldLabel');
  String shareColonyIntro(String colony) =>
      _t('shareColonyIntro').replaceFirst('{c}', colony);
  String sharePriceFrom(String price) =>
      _t('sharePriceFrom').replaceFirst('{p}', price);
  String sharePlotsLine(int available, int total) => _t('sharePlotsLine')
      .replaceFirst('{a}', '$available')
      .replaceFirst('{t}', '$total');
  String shareViewDetails(String url) =>
      _t('shareViewDetails').replaceFirst('{url}', url);

  // Agreement detail
  String get agreementLoadError => _t('agreementLoadError');
  String agreementLoadErrorDetail(String e) =>
      _t('agreementLoadErrorDetail').replaceFirst('{e}', e);
  String get agreementSignTitle => _t('agreementSignTitle');
  String get agreementSignConfirmBody => _t('agreementSignConfirmBody');
  String get agreementSignedSuccess => _t('agreementSignedSuccess');
  String get signingFailed => _t('signingFailed');
  String signingFailedDetail(String e) =>
      _t('signingFailedDetail').replaceFirst('{e}', e);
  String agreementHash(String id) =>
      _t('agreementHash').replaceFirst('{id}', id);
  String get plotLabel => _t('plotLabel');
  String get colonyLabel => _t('colonyLabel');
  String get agreementTotalValue => _t('agreementTotalValue');
  String get stampDutyLabel => _t('stampDutyLabel');
  String get registrationFeeLabel => _t('registrationFeeLabel');
  String get agreementDateLabel => _t('agreementDateLabel');
  String get signedAtLabel => _t('signedAtLabel');
  String get viewAgreementDocument => _t('viewAgreementDocument');
  String get agreementSignedNote => _t('agreementSignedNote');
  String get agreementLegalDeskNote => _t('agreementLegalDeskNote');

  // Customer bookings list
  String get bookingsEmptyHint => _t('bookingsEmptyHint');
  String bookingHash(String n) => _t('bookingHash').replaceFirst('{n}', n);
  String get propertyNameFallback => _t('propertyNameFallback');
  String get bookingAmountTitle => _t('bookingAmountTitle');
  String get viewEmis => _t('viewEmis');
  String errorWith(String e) => _t('errorWith').replaceFirst('{e}', e);

  // Customer booking detail
  String get bookingLoadFailed => _t('bookingLoadFailed');
  String get moneyLabel => _t('moneyLabel');
  String get registryPossession => _t('registryPossession');
  String get customerLabel => _t('customerLabel');
  String get labelBookingDate => _t('labelBookingDate');
  String get labelBookingAmount => _t('labelBookingAmount');
  String get labelTotalAmount => _t('labelTotalAmount');
  String get labelPaidSoFar => _t('labelPaidSoFar');
  String get labelPaymentStatus => _t('labelPaymentStatus');
  String get registryStatusLabel => _t('registryStatusLabel');
  String get registryDateLabel => _t('registryDateLabel');
  String get possessionLabel => _t('possessionLabel');
  String get emiSchedulePayLink => _t('emiSchedulePayLink');
  String get registryTimelineLink => _t('registryTimelineLink');
  String get passbookLink => _t('passbookLink');
  String get receiptsDocumentsLink => _t('receiptsDocumentsLink');
  String get constructionProgressLink => _t('constructionProgressLink');
  String get reportDefectLink => _t('reportDefectLink');
  String get nomineeSheetLink => _t('nomineeSheetLink');
  String get insuranceClaimsLink => _t('insuranceClaimsLink');

  // Nominee sheet
  String get nomineeSheetTitle => _t('nomineeSheetTitle');
  String get nomineeLoadFailed => _t('nomineeLoadFailed');
  String get noNomineeRows => _t('noNomineeRows');
  String get nomineeChangeNote => _t('nomineeChangeNote');
  String get relationLabel => _t('relationLabel');
  String get dateOfBirthLabel => _t('dateOfBirthLabel');
  String get guardianLabel => _t('guardianLabel');
  String get noNomineeRegistered => _t('noNomineeRegistered');

  // Insurance claims
  String get insuranceClaimsTitle => _t('insuranceClaimsTitle');
  String get insuranceLoadFailed => _t('insuranceLoadFailed');
  String get claimValidation => _t('claimValidation');
  String get claimFiled => _t('claimFiled');
  String get myPolicies => _t('myPolicies');
  String get noInsurancePolicies => _t('noInsurancePolicies');
  String get myClaims => _t('myClaims');
  String get noClaims => _t('noClaims');
  String get policyLabel => _t('policyLabel');
  String sumInsured(String amt) =>
      _t('sumInsured').replaceFirst('{amt}', amt);
  String get fileAClaim => _t('fileAClaim');
  String get claimTypeLabel => _t('claimTypeLabel');
  String get incidentDateLabel => _t('incidentDateLabel');
  String get pickDateHint => _t('pickDateHint');
  String get estimatedLossLabel => _t('estimatedLossLabel');
  String get whatHappenedHint => _t('whatHappenedHint');
  String get fileClaimAction => _t('fileClaimAction');
  String get claimFallback => _t('claimFallback');
  String get claimTypeDamage => _t('claimTypeDamage');
  String get claimTypeTheft => _t('claimTypeTheft');
  String get claimTypeFire => _t('claimTypeFire');
  String get claimTypeWater => _t('claimTypeWater');
  String get claimTypeOther => _t('claimTypeOther');
  String incidentLine(String d) => _t('incidentLine').replaceFirst('{d}', d);
  String lossLine(String amt) => _t('lossLine').replaceFirst('{amt}', amt);
  String payoutLine(String amt) => _t('payoutLine').replaceFirst('{amt}', amt);

  // Customer investments
  String get myInvestments => _t('myInvestments');
  String get newInvestment => _t('newInvestment');
  String get noInvestmentsYet => _t('noInvestmentsYet');
  String get startInvestmentJourney => _t('startInvestmentJourney');
  String get investedLabel => _t('investedLabel');
  String get currentLabel => _t('currentLabel');
  String get returnsLabel => _t('returnsLabel');
  String get investmentFallback => _t('investmentFallback');
  String get cancelInvestment => _t('cancelInvestment');
  String get cancelInvestmentBody => _t('cancelInvestmentBody');
  String get keepIt => _t('keepIt');
  String get yesCancel => _t('yesCancel');
  String get investmentCancelled => _t('investmentCancelled');
  String get cancellationFailed => _t('cancellationFailed');
  String investmentRef(String ref) =>
      _t('investmentRef').replaceFirst('{ref}', ref);

  // Customer milestone journey
  String get milestoneJourneyTitle => _t('milestoneJourneyTitle');
  String get milestoneJourneyLoadFailed => _t('milestoneJourneyLoadFailed');
  String get journeySubtitle => _t('journeySubtitle');
  String get stageProgressMilestones => _t('stageProgressMilestones');
  String get viewStageDocument => _t('viewStageDocument');
  String plotColonyLine(String plot, String colony) => _t('plotColonyLine')
      .replaceFirst('{plot}', plot)
      .replaceFirst('{colony}', colony);
  String percentDone(String pct) =>
      _t('percentDone').replaceFirst('{n}', pct);
  String dateWithValue(String d) =>
      _t('dateWithValue').replaceFirst('{d}', d);

  // Marketplace transactions
  String get myTransactions => _t('myTransactions');
  String get roleBuyer => _t('roleBuyer');
  String get roleSeller => _t('roleSeller');
  String get roleReferrer => _t('roleReferrer');
  String get transactionsLoadFailed => _t('transactionsLoadFailed');
  String get noTransactions => _t('noTransactions');
  String transactionHash(String n) =>
      _t('transactionHash').replaceFirst('{n}', n);

  // Demand letters
  String get demandLettersTitle => _t('demandLettersTitle');
  String get noDemandLetters => _t('noDemandLetters');
  String get viewPdf => _t('viewPdf');
  String get downloadingShort => _t('downloadingShort');
  String get dueToday => _t('dueToday');
  String get dueDateLabel => _t('dueDateLabel');
  String get overdueShort => _t('overdueShort');
  String get letterDetailsLoadFailed => _t('letterDetailsLoadFailed');
  String get pdfDownloadFailed => _t('pdfDownloadFailed');
  String get invalidPdfFile => _t('invalidPdfFile');
  String overdueDays(String d) =>
      _t('overdueDays').replaceFirst('{d}', d);

  String dueWithDate(String d) => _t('dueWithDate').replaceFirst('{d}', d);
  String demandLetterShareText(String letter) =>
      _t('demandLetterShareText').replaceFirst('{l}', letter);

  // EMI schedule
  String get emiScheduleTitle => _t('emiScheduleTitle');
  String get noEmiScheduleFound => _t('noEmiScheduleFound');
  String get paidShort => _t('paidShort');
  String get noUpiAppFound => _t('noUpiAppFound');
  String get payViaAnyUpiApp => _t('payViaAnyUpiApp');
  String get alreadyPaidSubmitReference => _t('alreadyPaidSubmitReference');
  String get upiReferenceLabel => _t('upiReferenceLabel');
  String get upiReferenceHint => _t('upiReferenceHint');
  String get bankTransferNeft => _t('bankTransferNeft');
  String get transactionUtrLabel => _t('transactionUtrLabel');
  String get bankReferenceHint => _t('bankReferenceHint');
  String get cashOffice => _t('cashOffice');
  String get officeReceiptLabel => _t('officeReceiptLabel');
  String get cashReceiptHint => _t('cashReceiptHint');
  String get utrDialogNote => _t('utrDialogNote');
  String get fieldBank => _t('fieldBank');
  String get fieldAccountName => _t('fieldAccountName');
  String get fieldAccountNo => _t('fieldAccountNo');
  String get fieldIfsc => _t('fieldIfsc');
  String get fieldBranch => _t('fieldBranch');
  String get invalidTransactionReference => _t('invalidTransactionReference');
  String get paymentReferenceSubmitted => _t('paymentReferenceSubmitted');
  String get submissionRejected => _t('submissionRejected');
  String get submitReferenceFailed => _t('submitReferenceFailed');
  String get submitReference => _t('submitReference');
  String emiScheduleBookingTitle(String n) =>
      _t('emiScheduleBookingTitle').replaceFirst('{n}', n);
  String emisPaidProgress(String paid, String total) => _t('emisPaidProgress')
      .replaceFirst('{p}', paid)
      .replaceFirst('{t}', total);
  String payEmiNumber(String n) =>
      _t('payEmiNumber').replaceFirst('{n}', n);
  String dueDateValue(String d) =>
      _t('dueDateValue').replaceFirst('{d}', d);
  String upiIdCopied(String vpa) =>
      _t('upiIdCopied').replaceFirst('{v}', vpa);
  String copyUpiId(String vpa) =>
      _t('copyUpiId').replaceFirst('{v}', vpa);
  String submitPaymentReferenceTitle(String n) =>
      _t('submitPaymentReferenceTitle').replaceFirst('{n}', n);
  String amountWithValue(String amt) =>
      _t('amountWithValue').replaceFirst('{a}', amt);
  String payToUpi(String vpa, String name) =>
      _t('payToUpi').replaceFirst('{v}', vpa).replaceFirst('{n}', name);

  // Follow-ups
  String get myFollowups => _t('myFollowups');
  String get followupsLoadFailed => _t('followupsLoadFailed');
  String get followupCompleteFailed => _t('followupCompleteFailed');
  String get noPendingFollowups => _t('noPendingFollowups');
  String get todayLabel => _t('todayLabel');
  String get followupCompletedSnack => _t('followupCompletedSnack');
  String get outcomeFieldLabel => _t('outcomeFieldLabel');
  String get outcomeHint => _t('outcomeHint');
  String get notesOptional => _t('notesOptional');
  String get outcomeRequired => _t('outcomeRequired');
  String followupDialogTitle(String title) =>
      _t('followupDialogTitle').replaceFirst('{t}', title);
  String followupHash(String id) => _t('followupHash').replaceFirst('{n}', id);

  /// Chip label for a follow-up outcome code. The code itself stays English
  /// because it is submitted to the API - only the label is translated.
  String outcomeLabel(String value) {
    switch (value) {
      case 'interested':
        return _t('outcomeInterested');
      case 'not interested':
        return _t('outcomeNotInterested');
      case 'callback':
        return _t('outcomeCallback');
      case 'visited':
        return _t('outcomeVisited');
      default:
        return value;
    }
  }

  // Snagging (defect reports)
  String get snaggingLoadFailed => _t('snaggingLoadFailed');
  String get snaggingFieldsRequired => _t('snaggingFieldsRequired');
  String get snaggingSubmitted => _t('snaggingSubmitted');
  String get reportDefectTitle => _t('reportDefectTitle');
  String get noBookingForDefect => _t('noBookingForDefect');
  String get defectTypeLabel => _t('defectTypeLabel');
  String get descriptionLabel => _t('descriptionLabel');
  String get severityLabel => _t('severityLabel');
  String get sevLow => _t('sevLow');
  String get sevMedium => _t('sevMedium');
  String get sevHigh => _t('sevHigh');
  String get sevCritical => _t('sevCritical');
  String get photoAttachWebHint => _t('photoAttachWebHint');
  String get submitDefectReport => _t('submitDefectReport');
  String get myReports => _t('myReports');
  String get noDefectReports => _t('noDefectReports');
  String get defectFallback => _t('defectFallback');

  // Construction tracking
  String get constructionLoadFailed => _t('constructionLoadFailed');
  String get constructionProgressTitle => _t('constructionProgressTitle');
  String get noConstructionBookings => _t('noConstructionBookings');
  String get noConstructionStages => _t('noConstructionStages');
  String get stageFallback => _t('stageFallback');
  String expectedDate(String date) =>
      _t('expectedDate').replaceFirst('{d}', date);

  // KYC verification
  String get enterPanNumber => _t('enterPanNumber');
  String get panVerifiedSuccess => _t('panVerifiedSuccess');
  String panVerificationFailed(String e) =>
      _t('panVerificationFailed').replaceFirst('{e}', e);
  String get enterAadhaarNumber => _t('enterAadhaarNumber');
  String get aadhaarVerifiedSuccess => _t('aadhaarVerifiedSuccess');
  String aadhaarVerificationFailed(String e) =>
      _t('aadhaarVerificationFailed').replaceFirst('{e}', e);
  String get captureSelfieFirst => _t('captureSelfieFirst');
  String get faceMatchingSuccess => _t('faceMatchingSuccess');
  String faceMatchingFailed(String e) =>
      _t('faceMatchingFailed').replaceFirst('{e}', e);
  String get recordVideoFirst => _t('recordVideoFirst');
  String get videoKycSuccess => _t('videoKycSuccess');
  String videoKycFailed(String e) =>
      _t('videoKycFailed').replaceFirst('{e}', e);
  String get faceVideoTab => _t('faceVideoTab');
  String get completeAllStepsKyc => _t('completeAllStepsKyc');
  String get verifyPanAction => _t('verifyPanAction');
  String get verifyAadhaarAction => _t('verifyAadhaarAction');
  String get matchFaceAction => _t('matchFaceAction');
  String get submitVideoKycAction => _t('submitVideoKycAction');
  String get kycStatusDone => _t('kycStatusDone');
  String get kycStatusInProgressValue => _t('kycStatusInProgressValue');
  String get nameAsOnPan => _t('nameAsOnPan');
  String get aadhaarOtpNote => _t('aadhaarOtpNote');
  String uploadDocumentFor(String type) =>
      _t('uploadDocumentFor').replaceFirst('{t}', type);
  String tapToUploadCard(String type) =>
      _t('tapToUploadCard').replaceFirst('{t}', type);
  String get changeAction => _t('changeAction');
  String get removeAction => _t('removeAction');
  String get selfieCaptureTitle => _t('selfieCaptureTitle');
  String get initializingCamera => _t('initializingCamera');
  String get cameraOff => _t('cameraOff');
  String get enableCamera => _t('enableCamera');
  String get retakeAction => _t('retakeAction');
  String get captureSelfieAction => _t('captureSelfieAction');
  String get videoKycInstruction => _t('videoKycInstruction');
  String recordingSeconds(int seconds) =>
      _t('recordingSeconds').replaceFirst('{n}', '$seconds');
  String get stopRecording => _t('stopRecording');
  String get tapToStartRecording => _t('tapToStartRecording');
  String get startRecording => _t('startRecording');
  String get videoRecordedSuccess => _t('videoRecordedSuccess');
  String get recordAgain => _t('recordAgain');
  String get verificationSuccessfulTitle => _t('verificationSuccessfulTitle');
  String get verificationFailedTitle => _t('verificationFailedTitle');
  String detailsWith(String details) =>
      _t('detailsWith').replaceFirst('{d}', details);

  // Plot transfers
  String get noEligiblePlotsForTransfer => _t('noEligiblePlotsForTransfer');
  String get applyPlotTransferTitle => _t('applyPlotTransferTitle');
  String get selectPlotForTransfer => _t('selectPlotForTransfer');
  String plotDashColony(String plot, String colony) => _t('plotDashColony')
      .replaceFirst('{p}', plot)
      .replaceFirst('{c}', colony);
  String get newBuyerNameLabel => _t('newBuyerNameLabel');
  String get newBuyerPhoneLabel => _t('newBuyerPhoneLabel');
  String get aadhaarDigitsLabel => _t('aadhaarDigitsLabel');
  String get panCardLabel => _t('panCardLabel');
  String get agreedResaleValueLabel => _t('agreedResaleValueLabel');
  String get transferReasonLabel => _t('transferReasonLabel');
  String get transferFeeNote => _t('transferFeeNote');
  String get fillRequiredFields => _t('fillRequiredFields');
  String get transferSubmitted => _t('transferSubmitted');
  String get plotTransferDeskTitle => _t('plotTransferDeskTitle');
  String get newTransfer => _t('newTransfer');
  String get officialOwnershipTransfer => _t('officialOwnershipTransfer');
  String get myTransferRequests => _t('myTransferRequests');
  String get noTransferApplications => _t('noTransferApplications');
  String get transferIntroHint => _t('transferIntroHint');
  String get applyForTransfer => _t('applyForTransfer');
  String get submitTransferRequest => _t('submitTransferRequest');
  String newTransfereeLine(String name, String phone) => _t('newTransfereeLine')
      .replaceFirst('{n}', name)
      .replaceFirst('{p}', phone);
  String reasonLine(String reason) =>
      _t('reasonLine').replaceFirst('{r}', reason);
  String feeLine(String fee) => _t('feeLine').replaceFirst('{f}', fee);
  String nocLine(String noc) => _t('nocLine').replaceFirst('{n}', noc);
  String get legalVerificationUnderway => _t('legalVerificationUnderway');

  // Home loan apply
  String get homeLoanApplyTitle => _t('homeLoanApplyTitle');
  String get homeLoanIntro => _t('homeLoanIntro');
  String get loanApplicationSubmitted => _t('loanApplicationSubmitted');
  String get couldNotSubmitApplication => _t('couldNotSubmitApplication');
  String get loanStatusSubmitted => _t('loanStatusSubmitted');
  String get loanStatusUnderReview => _t('loanStatusUnderReview');
  String get loanStatusApproved => _t('loanStatusApproved');
  String get loanStatusRejected => _t('loanStatusRejected');
  String get loanAmountLabel => _t('loanAmountLabel');
  String get enterValidLoanAmount => _t('enterValidLoanAmount');
  String get monthlyIncomeLabel => _t('monthlyIncomeLabel');
  String get tenureYearsLabel => _t('tenureYearsLabel');
  String yearsCount(int n) => _t('yearsCount').replaceFirst('{n}', '$n');
  String get preferredBankOptional => _t('preferredBankOptional');
  String get forWhichPlotOptional => _t('forWhichPlotOptional');
  String get plotRefHint => _t('plotRefHint');
  String contactNumberLine(String phone) =>
      _t('contactNumberLine').replaceFirst('{p}', phone);
  String get takenFromProfile => _t('takenFromProfile');
  String get submitApplication => _t('submitApplication');
  String get myApplicationsTitle => _t('myApplicationsTitle');
  String get noApplicationsYet => _t('noApplicationsYet');

  // Investment form & plans
  String get investTitle => _t('investTitle');
  String get planNotFound => _t('planNotFound');
  String get goBack => _t('goBack');
  String get enterValidAmount => _t('enterValidAmount');
  String minInvestmentAmount(String amount) =>
      _t('minInvestmentAmount').replaceFirst('{amt}', amount);
  String get investmentSuccessful => _t('investmentSuccessful');
  String get investmentFailed => _t('investmentFailed');
  String get investmentPlanFallback => _t('investmentPlanFallback');
  String get expectedReturn => _t('expectedReturn');
  String percentPerAnnum(String pct) =>
      _t('percentPerAnnum').replaceFirst('{n}', pct);
  String get tenureLabel => _t('tenureLabel');
  String monthsCount(String n) => _t('monthsCount').replaceFirst('{n}', n);
  String get investmentAmountLabel => _t('investmentAmountLabel');
  String get enterAmountHint => _t('enterAmountHint');
  String get paymentModeLabel => _t('paymentModeLabel');
  String get paymentModeWallet => _t('paymentModeWallet');
  String get paymentModeRazorpay => _t('paymentModeRazorpay');
  String get paymentModeBankTransfer => _t('paymentModeBankTransfer');
  String get confirmInvestment => _t('confirmInvestment');
  String get investmentPlansTitle => _t('investmentPlansTitle');
  String get noInvestmentPlans => _t('noInvestmentPlans');
  String get featuredBadge => _t('featuredBadge');
  String minAmountSuffix(String amount) =>
      _t('minAmountSuffix').replaceFirst('{amt}', amount);
  String monthsShort(String n) => _t('monthsShort').replaceFirst('{n}', n);
  String get viewAndInvest => _t('viewAndInvest');

  // Colony drone timelapse
  String get colonyTimelapseTitle => _t('colonyTimelapseTitle');
  String couldNotLoadColonies(String e) =>
      _t('couldNotLoadColonies').replaceFirst('{e}', e);
  String get noColoniesYet => _t('noColoniesYet');
  String get progressUpdatesBySiteTeam => _t('progressUpdatesBySiteTeam');
  String get constructionMilestoneStages => _t('constructionMilestoneStages');
  String get noConstructionMilestones => _t('noConstructionMilestones');
  String targetDate(String d) => _t('targetDate').replaceFirst('{d}', d);
  String get inProgressLower => _t('inProgressLower');
  String get droneClip => _t('droneClip');

  // Colony plot grid
  String get couldNotLoadPlots => _t('couldNotLoadPlots');
  String plotsSummary(String total, String available) => _t('plotsSummary')
      .replaceFirst('{t}', total)
      .replaceFirst('{a}', available);
  String priceFromSqft(String price) =>
      _t('priceFromSqft').replaceFirst('{p}', price);
  String get searchPlotNumber => _t('searchPlotNumber');
  String blockHeader(String block) =>
      _t('blockHeader').replaceFirst('{b}', block);
  String nearDuplicateWarning(String count) =>
      _t('nearDuplicateWarning').replaceFirst('{n}', count);
  String noPlotsMatching(String query) =>
      _t('noPlotsMatching').replaceFirst('{q}', query);
  String get noPlotsInView => _t('noPlotsInView');
  String sqftValue(String value) =>
      _t('sqftValue').replaceFirst('{v}', value);
  String get onHoldStatus => _t('onHoldStatus');
  String get dimensionsLabel => _t('dimensionsLabel');
  String get shapeLabel => _t('shapeLabel');
  String get basePriceLabel => _t('basePriceLabel');
  String get finalPriceLabel => _t('finalPriceLabel');
  String get bookedOnLabel => _t('bookedOnLabel');
  String get holdUntilLabel => _t('holdUntilLabel');
  String get whatsappDeal => _t('whatsappDeal');
  String get downloadCostSheet => _t('downloadCostSheet');
  String get viewFullSpecsEmi => _t('viewFullSpecsEmi');
  String get askAiAboutPlot => _t('askAiAboutPlot');
  String get enquireWaitingList => _t('enquireWaitingList');
  String get cornerPlotBadge => _t('cornerPlotBadge');
  String get parkFacingBadge => _t('parkFacingBadge');
  String get mainRoadBadge => _t('mainRoadBadge');
  String dimensionsValue(String width, String depth) => _t('dimensionsValue')
      .replaceFirst('{w}', width)
      .replaceFirst('{d}', depth);
  String whatsappDealMessage(String plot, String colony, String price) =>
      _t('whatsappDealMessage')
          .replaceFirst('{n}', plot)
          .replaceFirst('{c}', colony)
          .replaceFirst('{price}', price);
  String whatsappWaitingMessage(String plot, String colony) =>
      _t('whatsappWaitingMessage')
          .replaceFirst('{n}', plot)
          .replaceFirst('{c}', colony);

  // Customer agreements page
  String get myAgreements => _t('myAgreements');
  String get myAgreementsSubtitle => _t('myAgreementsSubtitle');
  String get agreementsLoading => _t('agreementsLoading');
  String get agreementsLoadFailed => _t('agreementsLoadFailed');
  String agreementsLoadError(String e) =>
      _t('agreementsLoadError').replaceFirst('{e}', e);
  String get noAgreementsYet => _t('noAgreementsYet');
  String get noAgreementsHint => _t('noAgreementsHint');
  String get agreementSigned => _t('agreementSigned');
  String get agreementPendingSignature => _t('agreementPendingSignature');
  String agreementBookingLine(String n) =>
      _t('agreementBookingLine').replaceFirst('{n}', n);
  String agreementPlotLine(String p, String c) => _t('agreementPlotLine')
      .replaceFirst('{p}', p)
      .replaceFirst('{c}', c);
  String agreementValueLine(String v) =>
      _t('agreementValueLine').replaceFirst('{v}', v);
  String agreementCreatedLine(String d) =>
      _t('agreementCreatedLine').replaceFirst('{d}', d);
  String get viewAction => _t('viewAction');
  String get signAction => _t('signAction');
  String get downloadAction => _t('downloadAction');
  String get agreementPdfUnavailable => _t('agreementPdfUnavailable');

  // Bank details page
  String get bankAccountInformation => _t('bankAccountInformation');
  String get accountHolderNameRequired => _t('accountHolderNameRequired');
  String get accountNumberRequired => _t('accountNumberRequired');
  String get ifscCodeRequired => _t('ifscCodeRequired');
  String get ifscMustBe11 => _t('ifscMustBe11');
  String get bankNameRequired => _t('bankNameRequired');
  String get requiredField => _t('requiredField');
  String get editBankDetails => _t('editBankDetails');
  String get secureEncrypted => _t('secureEncrypted');
  String get bankDetailsPrivacy => _t('bankDetailsPrivacy');
  String get bankDetailsSaved => _t('bankDetailsSaved');
  String get bankDetailsRejected => _t('bankDetailsRejected');
  String failedToSave(String e) =>
      _t('failedToSave').replaceFirst('{e}', e);

  // My contacts page
  String get myContactsTitle => _t('myContactsTitle');
  String get stageNew => _t('stageNew');
  String get stageContacted => _t('stageContacted');
  String get stageClosed => _t('stageClosed');
  String get contactsLoadFailed => _t('contactsLoadFailed');
  String get contactsLoadFailedPull => _t('contactsLoadFailedPull');
  String get addContact => _t('addContact');
  String get contactNameRequired => _t('contactNameRequired');
  String get mobile10Required => _t('mobile10Required');
  String get emailOptional => _t('emailOptional');
  String get propertyRefOptional => _t('propertyRefOptional');
  String get propertyRefHint => _t('propertyRefHint');
  String get saveAction => _t('saveAction');
  String get nameAndMobileRequired => _t('nameAndMobileRequired');
  String get contactSaved => _t('contactSaved');
  String get contactSaveFailed => _t('contactSaveFailed');
  String couldNotSaveWithError(String e) =>
      _t('couldNotSaveWithError').replaceFirst('{e}', e);
  String get stageUpdateFailed => _t('stageUpdateFailed');
  String couldNotUpdateWithError(String e) =>
      _t('couldNotUpdateWithError').replaceFirst('{e}', e);
  String get contactFallback => _t('contactFallback');
  String get noContactsYet => _t('noContactsYet');
  String noStageContacts(String s) =>
      _t('noStageContacts').replaceFirst('{s}', s);
  String get noContactsHint => _t('noContactsHint');
  String get tryAnotherStageFilter => _t('tryAnotherStageFilter');
  String nextFollowupLine(String d) =>
      _t('nextFollowupLine').replaceFirst('{d}', d);
  String get moveStage => _t('moveStage');
  String moveToStage(String s) => _t('moveToStage').replaceFirst('{s}', s);

  // Registry desk page
  String get registryDeskTitle => _t('registryDeskTitle');
  String get bookSroSlot => _t('bookSroSlot');
  String get bookSroSlotHint => _t('bookSroSlotHint');
  String get subRegistrarOffice => _t('subRegistrarOffice');
  String get witness1Details => _t('witness1Details');
  String get witness2Details => _t('witness2Details');
  String get mobileNoHint => _t('mobileNoHint');
  String get witness1Required => _t('witness1Required');
  String get slotRequested => _t('slotRequested');
  String get confirmSroSlot => _t('confirmSroSlot');
  String get officialSroRegistryDesk => _t('officialSroRegistryDesk');
  String get upRegisteredSaleDeed => _t('upRegisteredSaleDeed');
  String get stampDutyRate => _t('stampDutyRate');
  String get stampDutyFallback => _t('stampDutyFallback');
  String get bookSlot => _t('bookSlot');
  String get myRegistryAppointments => _t('myRegistryAppointments');
  String get noPendingSroAppointment => _t('noPendingSroAppointment');
  String officeLine(String o) => _t('officeLine').replaceFirst('{o}', o);
  String preferredDateLine(String d) =>
      _t('preferredDateLine').replaceFirst('{d}', d);
  String get requiredDocsGuidelines => _t('requiredDocsGuidelines');

  // Registry timeline page
  String get registryJourney => _t('registryJourney');
  String plotWithColony(String p, String c) => _t('plotWithColony')
      .replaceFirst('{p}', p)
      .replaceFirst('{c}', c);
  String bookingNumberLine(String n) =>
      _t('bookingNumberLine').replaceFirst('{n}', n);
  String stagesCompletedLine(String d, String t, String p) =>
      _t('stagesCompletedLine')
          .replaceFirst('{d}', d)
          .replaceFirst('{t}', t)
          .replaceFirst('{p}', p);
  String get subRegistrarAppointment => _t('subRegistrarAppointment');
  String whenLine(String d) => _t('whenLine').replaceFirst('{d}', d);
  String venueLine(String v) => _t('venueLine').replaceFirst('{v}', v);
  String get documentsToCarry => _t('documentsToCarry');
  String get docCarryAllotment => _t('docCarryAllotment');
  String get docCarryAgreement => _t('docCarryAgreement');
  String get docCarryAadhaarPan => _t('docCarryAadhaarPan');
  String get docCarryPhotos => _t('docCarryPhotos');
  String get docCarryNoc => _t('docCarryNoc');
  String get docCarryStampDuty => _t('docCarryStampDuty');
  String get liveProgress => _t('liveProgress');
  String stageNumber(int n) => _t('stageNumber').replaceFirst('{n}', '$n');
  String onDateLine(String d) => _t('onDateLine').replaceFirst('{d}', d);
  String get possessionCertificate => _t('possessionCertificate');
  String get handoverCompleteDownload => _t('handoverCompleteDownload');
  String get certificateUnlocksAfterStage7 =>
      _t('certificateUnlocksAfterStage7');
  String get downloadPossessionCertificate =>
      _t('downloadPossessionCertificate');
  String get lockedUntilHandover => _t('lockedUntilHandover');
  String openUrl(String u) => _t('openUrl').replaceFirst('{u}', u);
  String downloadFailed(String e) =>
      _t('downloadFailed').replaceFirst('{e}', e);

  // Colonies list page
  String get searchColoniesHint => _t('searchColoniesHint');
  String get couldNotLoadColoniesHint => _t('couldNotLoadColoniesHint');
  String get noColoniesFound => _t('noColoniesFound');
  String get clearFilters => _t('clearFilters');
  String availableCount(int count) =>
      _t('availableCount').replaceFirst('{n}', '$count');
  String get reraVerificationOnRequest => _t('reraVerificationOnRequest');
  String get perSqftLabel => _t('perSqftLabel');
  String get perBlockSqftLabel => _t('perBlockSqftLabel');
  String soldOfTotal(int sold, int total) => _t('soldOfTotal')
      .replaceFirst('{s}', '$sold')
      .replaceFirst('{t}', '$total');
  String get viewDetails => _t('viewDetails');

  // Plots list page
  String get noColoniesAtMoment => _t('noColoniesAtMoment');
  String get errorLoadingColonies => _t('errorLoadingColonies');

  // Plot detail page
  String get plotDetailsTitle => _t('plotDetailsTitle');
  String get costSheetPdf => _t('costSheetPdf');
  String get failedToLoadPlotDetails => _t('failedToLoadPlotDetails');
  String get totalDealPrice => _t('totalDealPrice');
  String get enquire => _t('enquire');
  String get plotMayNotExist => _t('plotMayNotExist');
  String get premiumLocation => _t('premiumLocation');
  String get plotNoLabel => _t('plotNoLabel');
  String get specificationsLabel => _t('specificationsLabel');
  String get frontWidthLabel => _t('frontWidthLabel');
  String get depthLabel => _t('depthLabel');
  String get featuresLabel => _t('featuresLabel');
  String get mainRoadFacingFeature => _t('mainRoadFacingFeature');
  String get priceBreakdownLabel => _t('priceBreakdownLabel');
  String get cornerPremium => _t('cornerPremium');
  String get parkFacingPremium => _t('parkFacingPremium');
  String get roadFacingPremium => _t('roadFacingPremium');
  String get totalPriceLabel => _t('totalPriceLabel');
  String get smartEmiPlan => _t('smartEmiPlan');
  String get indicativeEstimateNote => _t('indicativeEstimateNote');
  String get estMonthlyEmi => _t('estMonthlyEmi');
  String monthlyEmiValue(String amount) =>
      _t('monthlyEmiValue').replaceFirst('{amt}', amount);
  String get for36Months => _t('for36Months');
  String get minDownPayment => _t('minDownPayment');
  String get indicativeConfirmAtBooking => _t('indicativeConfirmAtBooking');
  String get aiPropertyAdvisor => _t('aiPropertyAdvisor');
  String aiAdvisorQuestions(String plot) =>
      _t('aiAdvisorQuestions').replaceFirst('{n}', plot);
  String get consultAiAssistant => _t('consultAiAssistant');
  String get bookThisPlot => _t('bookThisPlot');
  String get plotIsBooked => _t('plotIsBooked');
  String bookedByLine(String name) =>
      _t('bookedByLine').replaceFirst('{n}', name);

  // Loan foreclosure page
  String get loanForeclosureTitle => _t('loanForeclosureTitle');
  String get earlyForeclosureOffer => _t('earlyForeclosureOffer');
  String savePercent(String pct) =>
      _t('savePercent').replaceFirst('{n}', pct);
  String get settlementOffer => _t('settlementOffer');
  String get foreclosureBannerNote => _t('foreclosureBannerNote');
  String get outstandingLabel => _t('outstandingLabel');
  String get instantDiscount => _t('instantDiscount');
  String get netSettlement => _t('netSettlement');
  String get settlementBreakdown => _t('settlementBreakdown');
  String get originalPlotValue => _t('originalPlotValue');
  String get totalPaidSoFar => _t('totalPaidSoFar');
  String get remainingPrincipal => _t('remainingPrincipal');
  String get foreclosureRebate => _t('foreclosureRebate');
  String foreclosureRebatePct(String pct) =>
      _t('foreclosureRebatePct').replaceFirst('{p}', pct);
  String get netPayableFullSettlement => _t('netPayableFullSettlement');
  String get instantSettlementUpi => _t('instantSettlementUpi');
  String get launchUpiAppsHint => _t('launchUpiAppsHint');
  String get paySettlementViaUpi => _t('paySettlementViaUpi');
  String get submitPaymentRefUtr => _t('submitPaymentRefUtr');
  String get utrExplainHint => _t('utrExplainHint');
  String get bankRefUtrLabel => _t('bankRefUtrLabel');
  String get utrExampleHint => _t('utrExampleHint');
  String get confirmSettlementRequest => _t('confirmSettlementRequest');
  String get settlementTerms => _t('settlementTerms');
  String get couldNotLaunchUpiUseImps => _t('couldNotLaunchUpiUseImps');
  String get enterUtrReference => _t('enterUtrReference');
  String get settlementRequestSubmitted => _t('settlementRequestSubmitted');
  String get settlementRequestFailed => _t('settlementRequestFailed');
  String get couldNotLoadSettlementQuote => _t('couldNotLoadSettlementQuote');

  // Maintenance dues page
  String get societyMaintenanceDues => _t('societyMaintenanceDues');
  String get couldNotLaunchUpiUseNetbanking =>
      _t('couldNotLaunchUpiUseNetbanking');
  String get paymentDoneQuestion => _t('paymentDoneQuestion');
  String get paymentDoneDialogHint => _t('paymentDoneDialogHint');
  String get utrTransactionRefLabel => _t('utrTransactionRefLabel');
  String get notYet => _t('notYet');
  String get recordPayment => _t('recordPayment');
  String get invalidDueRecord => _t('invalidDueRecord');
  String paymentRecordedReceipt(String receipt) =>
      _t('paymentRecordedReceipt').replaceFirst('{r}', receipt);
  String get paymentRecordedSuccess => _t('paymentRecordedSuccess');
  String get couldNotRecordPaymentRetry => _t('couldNotRecordPaymentRetry');
  String couldNotRecordPayment(String e) =>
      _t('couldNotRecordPayment').replaceFirst('{e}', e);
  String get totalPending => _t('totalPending');
  String get summaryUnavailable => _t('summaryUnavailable');
  String get dueForPayment => _t('dueForPayment');
  String get allDuesClear => _t('allDuesClear');
  String get lifetimePaidDues => _t('lifetimePaidDues');
  String get maintenanceInvoices => _t('maintenanceInvoices');
  String recordsCount(int count) =>
      _t('recordsCount').replaceFirst('{n}', '$count');
  String get noOutstandingDues => _t('noOutstandingDues');
  String get noOutstandingDuesHint => _t('noOutstandingDuesHint');
  String periodLine(String month) =>
      _t('periodLine').replaceFirst('{m}', month);
  String colonyPlotLine(String colony, String plot) => _t('colonyPlotLine')
      .replaceFirst('{c}', colony)
      .replaceFirst('{p}', plot);
  String get townshipFallback => _t('townshipFallback');
  String get paidBadge => _t('paidBadge');
  String get pendingBadge => _t('pendingBadge');
  String get payViaUpi => _t('payViaUpi');
  String get receiptInPaymentHistory => _t('receiptInPaymentHistory');

  // PMAY subsidy checker
  String get pmayTitle => _t('pmayTitle');
  String get pmayIntro => _t('pmayIntro');
  String get pmayIncomeLabel => _t('pmayIncomeLabel');
  String get pmayOwnPuccaQuestion => _t('pmayOwnPuccaQuestion');
  String get yesLabel => _t('yesLabel');
  String get noLabel => _t('noLabel');
  String get pmayCheckBand => _t('pmayCheckBand');
  String get pmayIndicativeCategory => _t('pmayIndicativeCategory');
  String get pmayDocumentsNeeded => _t('pmayDocumentsNeeded');
  String get pmayFillBoth => _t('pmayFillBoth');
  String get pmayBandEws => _t('pmayBandEws');
  String get pmayBandLig => _t('pmayBandLig');
  String get pmayBandMig => _t('pmayBandMig');
  String get pmayBandAbove => _t('pmayBandAbove');
  String get pmayDocAadhaar => _t('pmayDocAadhaar');
  String get pmayDocPan => _t('pmayDocPan');
  String get pmayDocIncome => _t('pmayDocIncome');
  String get pmayDocBank => _t('pmayDocBank');
  String get pmayDocProperty => _t('pmayDocProperty');
  String get pmayDocCaste => _t('pmayDocCaste');

  // Prepayment savings calculator
  String get prepayTitle => _t('prepayTitle');
  String get prepayIntro => _t('prepayIntro');
  String get prepayBalanceLabel => _t('prepayBalanceLabel');
  String get prepayEmiLabel => _t('prepayEmiLabel');
  String get prepayRateLabel => _t('prepayRateLabel');
  String get prepayAmountLabel => _t('prepayAmountLabel');
  String get prepayCalculate => _t('prepayCalculate');
  String get prepayEnterAllNumbers => _t('prepayEnterAllNumbers');
  String get prepayCalcFailedNoMsg => _t('prepayCalcFailedNoMsg');
  String get prepayEstimateReady => _t('prepayEstimateReady');
  String get prepayInterestSaved => _t('prepayInterestSaved');
  String get prepayMonthsSaved => _t('prepayMonthsSaved');
  String get prepayNewBalance => _t('prepayNewBalance');
  String get prepayOldTenure => _t('prepayOldTenure');
  String get prepayNewTenure => _t('prepayNewTenure');
  String get prepayNote => _t('prepayNote');
  String get prepayOpenPassbook => _t('prepayOpenPassbook');
  String prepayCalcFailed(String e) =>
      _t('prepayCalcFailed').replaceFirst('{e}', e);

  // Property alerts
  String get propertyAlertsTitle => _t('propertyAlertsTitle');
  String get alertsSubtitle => _t('alertsSubtitle');
  String get alertsSaved => _t('alertsSaved');
  String get savePreferences => _t('savePreferences');
  String get alertTypesTitle => _t('alertTypesTitle');
  String get alertNewListings => _t('alertNewListings');
  String get alertNewListingsHint => _t('alertNewListingsHint');
  String get alertPriceDrops => _t('alertPriceDrops');
  String get alertPriceDropsHint => _t('alertPriceDropsHint');
  String get alertStatusChanges => _t('alertStatusChanges');
  String get alertStatusChangesHint => _t('alertStatusChangesHint');
  String get alertWeeklyDigest => _t('alertWeeklyDigest');
  String get alertWeeklyDigestHint => _t('alertWeeklyDigestHint');
  String get notificationChannelsTitle => _t('notificationChannelsTitle');
  String get pushNotifications => _t('pushNotifications');
  String get pushNotificationsHint => _t('pushNotificationsHint');
  String get emailChannelHint => _t('emailChannelHint');
  String get smsLabel => _t('smsLabel');
  String get smsChannelHint => _t('smsChannelHint');
  String get alertFrequencyTitle => _t('alertFrequencyTitle');
  String get freqInstant => _t('freqInstant');
  String get freqDaily => _t('freqDaily');
  String get freqWeekly => _t('freqWeekly');
  String get locationPreferencesTitle => _t('locationPreferencesTitle');
  String get addLocationHint => _t('addLocationHint');
  String get noLocationsAdded => _t('noLocationsAdded');
  String get priceRangeTitle => _t('priceRangeTitle');
  String get anyLabel => _t('anyLabel');
  String get fiftyCr => _t('fiftyCr');
  String get propertyTypesTitle => _t('propertyTypesTitle');
  String get typeHouse => _t('typeHouse');
  String get typeFlat => _t('typeFlat');
  String get typeShop => _t('typeShop');
  String alertsSaveFailed(String e) =>
      _t('alertsSaveFailed').replaceFirst('{e}', e);

  // Referral program
  String get refTitle => _t('refTitle');
  String get refShareCode => _t('refShareCode');
  String get refMyQr => _t('refMyQr');
  String get refSignups => _t('refSignups');
  String get refEarnings => _t('refEarnings');
  String get whatsappLabel => _t('whatsappLabel');
  String get refMore => _t('refMore');
  String get refHowItWorks => _t('refHowItWorks');
  String get refStep1Title => _t('refStep1Title');
  String get refStep1Sub => _t('refStep1Sub');
  String get refStep2Title => _t('refStep2Title');
  String get refStep2Sub => _t('refStep2Sub');
  String get refStep3Title => _t('refStep3Title');
  String get refStep3Sub => _t('refStep3Sub');
  String get refHistoryTitle => _t('refHistoryTitle');
  String get refNoReferralsYet => _t('refNoReferralsYet');
  String get refShareToEarn => _t('refShareToEarn');
  String get refUnknownUser => _t('refUnknownUser');
  String get refTermsTitle => _t('refTermsTitle');
  String get refTerm1 => _t('refTerm1');
  String get refTerm2 => _t('refTerm2');
  String get refTerm3 => _t('refTerm3');
  String get refTerm4 => _t('refTerm4');
  String get refTerm5 => _t('refTerm5');
  String get refLoadFailed => _t('refLoadFailed');
  String get refQrTitle => _t('refQrTitle');
  String get closeAction => _t('closeAction');
  String get refQrHint => _t('refQrHint');
  String get refLinkCopiedShort => _t('refLinkCopiedShort');
  String refShareMessageWithLink(String code, String url) =>
      _t('refShareMessageWithLink')
          .replaceFirst('{c}', code)
          .replaceFirst('{url}', url);

  // Solar subsidy
  String get solarTitle => _t('solarTitle');
  String get solarCalculatorTitle => _t('solarCalculatorTitle');
  String get solarSubsidyLine => _t('solarSubsidyLine');
  String get solarRooftopLabel => _t('solarRooftopLabel');
  String get solarBillLabel => _t('solarBillLabel');
  String get solarCustomCapacityLabel => _t('solarCustomCapacityLabel');
  String get solarLeaveBlankAuto => _t('solarLeaveBlankAuto');
  String get solarApplyTitle => _t('solarApplyTitle');
  String get solarApplyNeedsInputs => _t('solarApplyNeedsInputs');
  String get solarConsumerNumberLabel => _t('solarConsumerNumberLabel');
  String get solarDiscomLabel => _t('solarDiscomLabel');
  String get solarDeskNote => _t('solarDeskNote');
  String get solarSubmitApplication => _t('solarSubmitApplication');
  String get solarCouldNotSubmitApp => _t('solarCouldNotSubmitApp');
  String get solarMyRequests => _t('solarMyRequests');
  String get solarProjectCost => _t('solarProjectCost');
  String get solarCentralSubsidy => _t('solarCentralSubsidy');
  String get solarStateSubsidy => _t('solarStateSubsidy');
  String get solarTotalSubsidy => _t('solarTotalSubsidy');
  String get solarNetPayable => _t('solarNetPayable');
  String get solarMonthlyGeneration => _t('solarMonthlyGeneration');
  String get solarMonthlySavings => _t('solarMonthlySavings');
  String get solarAnnualSavings => _t('solarAnnualSavings');
  String get solarPaybackPeriod => _t('solarPaybackPeriod');
  String get solar25YearSavings => _t('solar25YearSavings');
  String get solarNoApplicationsYet => _t('solarNoApplicationsYet');
  String get solarNoApplicationsHint => _t('solarNoApplicationsHint');
  String solarSummaryLine(
    String capacity,
    String project,
    String subsidy,
    String pay,
  ) =>
      _t('solarSummaryLine')
          .replaceFirst('{capacity}', capacity)
          .replaceFirst('{project}', project)
          .replaceFirst('{subsidy}', subsidy)
          .replaceFirst('{pay}', pay);
  String solarApplicationSubmitted(String token) =>
      _t('solarApplicationSubmitted').replaceFirst('{token}', token);
  String solarRecommended(String capacity) =>
      _t('solarRecommended').replaceFirst('{capacity}', capacity);
  String solarRooftopWarning(String available, String required) =>
      _t('solarRooftopWarning')
          .replaceFirst('{a}', available)
          .replaceFirst('{r}', required);
  String unitsPerMonth(String n) =>
      _t('unitsPerMonth').replaceFirst('{n}', n);
  String yearsValue(String n) => _t('yearsValue').replaceFirst('{n}', n);

  // Registry appointments, registry slip, township grievances & utility desks
  String get networkErrorPullRetry => _t('networkErrorPullRetry');
  String get networkErrorTryAgain => _t('networkErrorTryAgain');

  // Registry appointments page
  String get regApptLoadFailed => _t('regApptLoadFailed');
  String get regApptInvalidBookingId => _t('regApptInvalidBookingId');
  String get regApptRequestFailed => _t('regApptRequestFailed');
  String get regApptTitle => _t('regApptTitle');
  String get regApptBookSlotTitle => _t('regApptBookSlotTitle');
  String get regApptBookingIdHint => _t('regApptBookingIdHint');
  String get regApptSroOffice => _t('regApptSroOffice');
  String get regApptPreferredDate1Label => _t('regApptPreferredDate1Label');
  String get regApptPreferredDate2Label => _t('regApptPreferredDate2Label');
  String get regApptDateExampleHint => _t('regApptDateExampleHint');
  String get regApptOptional => _t('regApptOptional');
  String get regApptWitness1Name => _t('regApptWitness1Name');
  String get regApptWitness1Phone => _t('regApptWitness1Phone');
  String get regApptWitness1Aadhaar => _t('regApptWitness1Aadhaar');
  String get regApptWitness2Name => _t('regApptWitness2Name');
  String get regApptWitness2Phone => _t('regApptWitness2Phone');
  String get regApptWitness2Aadhaar => _t('regApptWitness2Aadhaar');
  String get regApptNotes => _t('regApptNotes');
  String get regApptSubmit => _t('regApptSubmit');
  String get regApptStampDutyNote => _t('regApptStampDutyNote');
  String get regApptMyAppointments => _t('regApptMyAppointments');
  String get regApptEmptyTitle => _t('regApptEmptyTitle');
  String get regApptEmptyHint => _t('regApptEmptyHint');
  String get regApptCreated => _t('regApptCreated');
  String get regApptConfirmed => _t('regApptConfirmed');
  String get regApptStampDuty => _t('regApptStampDuty');
  String get regApptRegFee => _t('regApptRegFee');
  String get regApptViewSlip => _t('regApptViewSlip');
  String regApptRequested(String token) =>
      _t('regApptRequested').replaceFirst('{token}', token);
  String regApptColonyPlot(String colony, String plot) =>
      _t('regApptColonyPlot')
          .replaceFirst('{c}', colony)
          .replaceFirst('{p}', plot);

  // Registry appointment slip page
  String get regSlipLoadFailed => _t('regSlipLoadFailed');
  String get regSlipTitle => _t('regSlipTitle');
  String get regSlipHeading => _t('regSlipHeading');
  String get regSlipSubtitle => _t('regSlipSubtitle');
  String get regSlipAppointmentToken => _t('regSlipAppointmentToken');
  String get regSlipBookingDetails => _t('regSlipBookingDetails');
  String get regSlipPlotNumber => _t('regSlipPlotNumber');
  String get regSlipCustomerName => _t('regSlipCustomerName');
  String get regSlipCustomerPhone => _t('regSlipCustomerPhone');
  String get regSlipAppointmentDetails => _t('regSlipAppointmentDetails');
  String get regSlipPreferredDate1 => _t('regSlipPreferredDate1');
  String get regSlipPreferredDate2 => _t('regSlipPreferredDate2');
  String get regSlipConfirmedDate => _t('regSlipConfirmedDate');
  String get regSlipAssignedExecutive => _t('regSlipAssignedExecutive');
  String get regSlipExecutivePhone => _t('regSlipExecutivePhone');
  String get regSlipDeedNumber => _t('regSlipDeedNumber');
  String get regSlipFees => _t('regSlipFees');
  String get regSlipRegistrationFee => _t('regSlipRegistrationFee');
  String get regSlipTotalPayable => _t('regSlipTotalPayable');
  String get regSlipPrint => _t('regSlipPrint');
  String get regSlipShareWhatsapp => _t('regSlipShareWhatsapp');
  String regSlipPdfError(String e) =>
      _t('regSlipPdfError').replaceFirst('{e}', e);

  // Township grievances page
  String get townGrievCatWater => _t('townGrievCatWater');
  String get townGrievCatLighting => _t('townGrievCatLighting');
  String get townGrievCatDrainage => _t('townGrievCatDrainage');
  String get townGrievCatSecurity => _t('townGrievCatSecurity');
  String get townGrievCatRoads => _t('townGrievCatRoads');
  String get townGrievCatParks => _t('townGrievCatParks');
  String get townGrievCatOther => _t('townGrievCatOther');
  String get townGrievLodgeTitle => _t('townGrievLodgeTitle');
  String get townGriev48hNote => _t('townGriev48hNote');
  String get townGrievPriorityLow => _t('townGrievPriorityLow');
  String get townGrievPriorityMedium => _t('townGrievPriorityMedium');
  String get townGrievPriorityHigh => _t('townGrievPriorityHigh');
  String get townGrievPriorityEmergency => _t('townGrievPriorityEmergency');
  String get townGrievComplaintTitle => _t('townGrievComplaintTitle');
  String get townGrievTitleHint => _t('townGrievTitleHint');
  String get townGrievDescription => _t('townGrievDescription');
  String get townGrievDescriptionHint => _t('townGrievDescriptionHint');
  String get townGrievSubmit => _t('townGrievSubmit');
  String get townGrievFillBoth => _t('townGrievFillBoth');
  String get townGrievHelpdeskTitle => _t('townGrievHelpdeskTitle');
  String get townGrievLodgeComplaint => _t('townGrievLodgeComplaint');
  String get townGrievEmptyTitle => _t('townGrievEmptyTitle');
  String get townGrievEmptyHint => _t('townGrievEmptyHint');
  String get townGrievLodgeFirst => _t('townGrievLodgeFirst');
  String get townGrievFallbackTitle => _t('townGrievFallbackTitle');
  String get townGrievTarget48h => _t('townGrievTarget48h');
  String townGrievSubmitted(String token) =>
      _t('townGrievSubmitted').replaceFirst('{t}', token);
  String townGrievSubmitFailed(String e) =>
      _t('townGrievSubmitFailed').replaceFirst('{e}', e);

  // Township operations page
  String get townOpsLoadFailed => _t('townOpsLoadFailed');
  String get townOpsStaffOnly => _t('townOpsStaffOnly');
  String get townOpsTitle => _t('townOpsTitle');
  String get townOpsNoDesks => _t('townOpsNoDesks');
  String get townOpsDesksTitle => _t('townOpsDesksTitle');
  String get townOpsNoDataYet => _t('townOpsNoDataYet');
  String get townOpsDeskFallback => _t('townOpsDeskFallback');
  String townOpsSummary(String live, String total, String records) =>
      _t('townOpsSummary')
          .replaceFirst('{live}', live)
          .replaceFirst('{total}', total)
          .replaceFirst('{records}', records);

  // Township utility detail page
  String get townUtilLoadFailed => _t('townUtilLoadFailed');
  String get townUtilStaffOnly => _t('townUtilStaffOnly');
  String get townUtilDeskFallback => _t('townUtilDeskFallback');
  String get townUtilRecords => _t('townUtilRecords');
  String get townUtilColoniesCovered => _t('townUtilColoniesCovered');
  String get townUtilLatestLog => _t('townUtilLatestLog');
  String get townUtilEmptyTitle => _t('townUtilEmptyTitle');
  String get townUtilEmptyHint => _t('townUtilEmptyHint');

  // Shared labels (owner listing, post property, AI suggestions)
  String get bedroomLabel => _t('bedroomLabel');
  String get bathroomLabel => _t('bathroomLabel');
  String get furnishedLabel => _t('furnishedLabel');
  String get furnishingUnfurnished => _t('furnishingUnfurnished');
  String get furnishingSemi => _t('furnishingSemi');
  String get furnishingFully => _t('furnishingFully');
  String exampleValue(String value) =>
      _t('exampleValue').replaceFirst('{v}', value);
  String daysAgoShort(Object days) =>
      _t('daysAgoShort').replaceAll('{n}', '$days').replaceAll('{count}', '$days');
  String hoursAgoShort(Object hours) =>
      _t('hoursAgoShort').replaceAll('{n}', '$hours').replaceAll('{count}', '$hours');
  String minutesAgoShort(Object minutes) =>
      _t('minutesAgoShort').replaceAll('{n}', '$minutes').replaceAll('{count}', '$minutes');
  String weeksAgoShort(int weeks) =>
      _t('weeksAgoShort').replaceFirst('{n}', '$weeks');

  // Owner property detail page
  String get ownerPropTitle => _t('ownerPropTitle');
  String get ownerPropAskAi => _t('ownerPropAskAi');
  String ownerPropListingHash(String id) =>
      _t('ownerPropListingHash').replaceFirst('{n}', id);
  String ownerPropInquiryPrefill(String title) =>
      _t('ownerPropInquiryPrefill').replaceFirst('{t}', title);
  String get ownerPropDefaultBuyerName => _t('ownerPropDefaultBuyerName');
  String get ownerPropInquirySent => _t('ownerPropInquirySent');
  String get ownerPropCouldNotSendInquiry =>
      _t('ownerPropCouldNotSendInquiry');
  String get ownerPropInquiryFailed => _t('ownerPropInquiryFailed');
  String get ownerPropNotFoundTitle => _t('ownerPropNotFoundTitle');
  String get ownerPropNotFoundHint => _t('ownerPropNotFoundHint');
  String get ownerPropBackToListings => _t('ownerPropBackToListings');
  String get ownerPropUrgentBadge => _t('ownerPropUrgentBadge');
  String get ownerPropFeaturedBadge => _t('ownerPropFeaturedBadge');
  String get ownerPropOwnerPrice => _t('ownerPropOwnerPrice');
  String get ownerPropDirectFromOwner => _t('ownerPropDirectFromOwner');
  String ownerPropSellerPhone(String phone) =>
      _t('ownerPropSellerPhone').replaceFirst('{p}', phone);
  String get ownerPropContactUnlocked => _t('ownerPropContactUnlocked');
  String get ownerPropSendInquiryTitle => _t('ownerPropSendInquiryTitle');
  String get ownerPropSendInquiryHint => _t('ownerPropSendInquiryHint');
  String get ownerPropYourPhone => _t('ownerPropYourPhone');
  String get ownerPropValidPhone => _t('ownerPropValidPhone');
  String get ownerPropYourMessage => _t('ownerPropYourMessage');
  String get ownerPropShortMessage => _t('ownerPropShortMessage');
  String get ownerPropSending => _t('ownerPropSending');
  String get ownerPropSendInquiry => _t('ownerPropSendInquiry');
  String get ownerPropAboutProperty => _t('ownerPropAboutProperty');
  String get ownerPropCityFallback => _t('ownerPropCityFallback');

  // Post property page
  String get postPropertyTitle => _t('postPropertyTitle');
  String get postPropertyEditTitle => _t('postPropertyEditTitle');
  String get postPropSectionDetails => _t('postPropSectionDetails');
  String get postPropSectionTypePrice => _t('postPropSectionTypePrice');
  String get postPropSectionLocationSize =>
      _t('postPropSectionLocationSize');
  String get postPropSectionPhotos => _t('postPropSectionPhotos');
  String get postPropTitleLabel => _t('postPropTitleLabel');
  String get postPropTitleHint => _t('postPropTitleHint');
  String get postPropTitleRequired => _t('postPropTitleRequired');
  String get postPropDescHint => _t('postPropDescHint');
  String get postPropDescRequired => _t('postPropDescRequired');
  String get postPropPropertyType => _t('postPropPropertyType');
  String get postPropListingLabel => _t('postPropListingLabel');
  String get postPropPriceLabel => _t('postPropPriceLabel');
  String get postPropPriceRequired => _t('postPropPriceRequired');
  String get postPropValidPrice => _t('postPropValidPrice');
  String get postPropLocationHint => _t('postPropLocationHint');
  String get postPropLocationRequired => _t('postPropLocationRequired');
  String get postPropAreaSqft => _t('postPropAreaSqft');
  String get postPropFurnishing => _t('postPropFurnishing');
  String postPropPhotosSelected(int count) =>
      _t('postPropPhotosSelected').replaceFirst('{n}', '$count');
  String get postPropAddPhotos => _t('postPropAddPhotos');
  String get postPropAddMorePhotos => _t('postPropAddMorePhotos');
  String get postPropSaveChanges => _t('postPropSaveChanges');
  String get postPropSubmit => _t('postPropSubmit');
  String get postPropSubmitted => _t('postPropSubmitted');
  String get postPropSubmitFailed => _t('postPropSubmitFailed');
  String postPropErrorWith(String error) =>
      _t('postPropErrorWith').replaceFirst('{e}', error);
  String get postPropTypeFarmhouse => _t('postPropTypeFarmhouse');
  String get postPropTypeCommercial => _t('postPropTypeCommercial');
  String get postPropSell => _t('postPropSell');
  String get postPropRent => _t('postPropRent');

  // User AI suggestions page
  String get aiSugTitle => _t('aiSugTitle');
  String get aiSugEmptyTitle => _t('aiSugEmptyTitle');
  String get aiSugEmptyHint => _t('aiSugEmptyHint');
  String get aiSugDetailsUnavailable => _t('aiSugDetailsUnavailable');

  // User inquiries page
  String get inqTitle => _t('inqTitle');
  String get inqMarkAllRead => _t('inqMarkAllRead');
  String get inqBuyerSellerMessages => _t('inqBuyerSellerMessages');
  String inqLoadFailed(String error) =>
      _t('inqLoadFailed').replaceFirst('{e}', error);
  String get inqNewBadge => _t('inqNewBadge');
  String get inqEmptyTitle => _t('inqEmptyTitle');
  String get inqEmptyHint => _t('inqEmptyHint');

  // User network page
  String get netTitle => _t('netTitle');
  String get netOverview => _t('netOverview');
  String get netDirectReferrals => _t('netDirectReferrals');
  String get netYourReferralCode => _t('netYourReferralCode');
  String get netReferralCodeHint => _t('netReferralCodeHint');
  String get netCopyCode => _t('netCopyCode');
  String get netReferralCodeCopied => _t('netReferralCodeCopied');
  String get netShareOnWhatsapp => _t('netShareOnWhatsapp');
  String netShareMessage(String code) => _t('netShareMessage')
      .replaceFirst('{c}', code)
      .replaceFirst('{c}', code);
  String get netNoCodeYet => _t('netNoCodeYet');
  String netCodeReady(String code) =>
      _t('netCodeReady').replaceFirst('{c}', code);
  String get netCreateCodeFailed => _t('netCreateCodeFailed');
  String netCreateCodeError(String error) =>
      _t('netCreateCodeError').replaceFirst('{e}', error);
  String get netCreating => _t('netCreating');
  String get netCreateMyCode => _t('netCreateMyCode');
  String get netAskOnWhatsapp => _t('netAskOnWhatsapp');
  String get netWhatsappQuestion => _t('netWhatsappQuestion');
  String get netCurrentRank => _t('netCurrentRank');
  String netNextRank(String rank) =>
      _t('netNextRank').replaceFirst('{r}', rank);
  String netProgressToRank(String rank) =>
      _t('netProgressToRank').replaceFirst('{r}', rank);
  String netPercentComplete(String pct) =>
      _t('netPercentComplete').replaceFirst('{n}', pct);
  String get netTotalTeam => _t('netTotalTeam');
  String get netActiveMembers => _t('netActiveMembers');
  String get netTeamBusiness => _t('netTeamBusiness');
  String get netTeamBusinessVolume => _t('netTeamBusinessVolume');
  String get netDownlineHint => _t('netDownlineHint');
  String netDirectReferralsCount(int count) =>
      _t('netDirectReferralsCount').replaceFirst('{n}', '$count');
  String netActiveCount(int count) =>
      _t('netActiveCount').replaceFirst('{n}', '$count');
  String get netNoReferralsYet => _t('netNoReferralsYet');
  String get netShareCodeToBuild => _t('netShareCodeToBuild');
  String netJoined(String date) =>
      _t('netJoined').replaceFirst('{d}', date);

  // Auth screens (login / register / forgot password) + splash
  String get splashTagline => _t('splashTagline');

  String get loginBiometricReason => _t('loginBiometricReason');
  String get authBrandReraLine => _t('authBrandReraLine');
  String get enterYourEmail => _t('enterYourEmail');
  String get pleaseEnterEmail => _t('pleaseEnterEmail');
  String get pleaseEnterValidEmail => _t('pleaseEnterValidEmail');
  String get passwordLabel => _t('passwordLabel');
  String get enterYourPassword => _t('enterYourPassword');
  String get pleaseEnterPassword => _t('pleaseEnterPassword');
  String passwordMinChars(int n) =>
      _t('passwordMinChars').replaceFirst('{n}', '$n');
  String get rememberMe => _t('rememberMe');
  String get signingIn => _t('signingIn');
  String unlockWith(String name) =>
      _t('unlockWith').replaceFirst('{name}', name);
  String get phoneNumberLabel => _t('phoneNumberLabel');
  String get loginPhoneHint => _t('loginPhoneHint');
  String get loginPhoneRequired => _t('loginPhoneRequired');
  String get loginPhoneInvalid => _t('loginPhoneInvalid');
  String get enterOtpTitle => _t('enterOtpTitle');
  String otpSentToPhone(String phone) =>
      _t('otpSentToPhone').replaceFirst('{phone}', phone);
  String get sendOtp => _t('sendOtp');
  String get phoneOtpNote => _t('phoneOtpNote');
  String get orContinueWith => _t('orContinueWith');
  String get googleSignInCancelled => _t('googleSignInCancelled');
  String googleSignInFailed(String e) =>
      _t('googleSignInFailed').replaceFirst('{e}', e);
  String get forgotPasswordQuestion => _t('forgotPasswordQuestion');
  String get dontHaveAccount => _t('dontHaveAccount');
  String get registerNow => _t('registerNow');
  String get exploreAsGuest => _t('exploreAsGuest');
  String get whatsappSupport => _t('whatsappSupport');
  String get loginErrorInvalidCredentials =>
      _t('loginErrorInvalidCredentials');
  String get loginErrorTooManyAttempts => _t('loginErrorTooManyAttempts');
  String get loginErrorNoInternet => _t('loginErrorNoInternet');
  String get loginFailedTryAgain => _t('loginFailedTryAgain');
  String get genericErrorTryAgain => _t('genericErrorTryAgain');

  String get sponsorChecking => _t('sponsorChecking');
  String sponsorLine(String name, String? meta) => _t('sponsorLine')
      .replaceFirst('{name}', name)
      .replaceFirst('{meta}', meta == null ? '' : ' ($meta)');
  String get sponsorCodeInvalid => _t('sponsorCodeInvalid');
  String get createAccount => _t('createAccount');
  String get registerSubtitle => _t('registerSubtitle');
  String get joinAsLabel => _t('joinAsLabel');
  String get roleCustomer => _t('roleCustomer');
  String get roleCustomerSubtitle => _t('roleCustomerSubtitle');
  String get roleAssociate => _t('roleAssociate');
  String get roleAssociateSubtitle => _t('roleAssociateSubtitle');
  String get registerFullNameHint => _t('registerFullNameHint');
  String get registerNameMin3 => _t('registerNameMin3');
  String get registerEmailHint => _t('registerEmailHint');
  String get registerPhoneHint => _t('registerPhoneHint');
  String get registerPhoneInvalid10 => _t('registerPhoneInvalid10');
  String get registerPasswordHint => _t('registerPasswordHint');
  String get registerPasswordRequired => _t('registerPasswordRequired');
  String get confirmPasswordLabel => _t('confirmPasswordLabel');
  String get registerConfirmPasswordHint => _t('registerConfirmPasswordHint');
  String get registerConfirmPasswordRequired =>
      _t('registerConfirmPasswordRequired');
  String get passwordsDoNotMatch => _t('passwordsDoNotMatch');
  String get sponsorReferralCodeLabel => _t('sponsorReferralCodeLabel');
  String get referralCodeOptionalLabel => _t('referralCodeOptionalLabel');
  String get sponsorCodeHintAssociate => _t('sponsorCodeHintAssociate');
  String get referralCodeHint => _t('referralCodeHint');
  String get associateSponsorInfo => _t('associateSponsorInfo');
  String get customerReferralInfo => _t('customerReferralInfo');
  String get creatingAccount => _t('creatingAccount');
  String get alreadyHaveAccount => _t('alreadyHaveAccount');
  String get termsConsentText => _t('termsConsentText');
  String get termsOfService => _t('termsOfService');
  String get privacyPolicy => _t('privacyPolicy');
  String get registrationSuccessWelcome => _t('registrationSuccessWelcome');
  String joinedViaReferral(String code) =>
      _t('joinedViaReferral').replaceFirst('{code}', code);
  String get registrationPendingApproval => _t('registrationPendingApproval');

  String get forgotPasswordTitle => _t('forgotPasswordTitle');
  String get stepOtp => _t('stepOtp');
  String get enterValidEmailAddress => _t('enterValidEmailAddress');
  String get failedToSendOtp => _t('failedToSendOtp');
  String get complete6DigitOtp => _t('complete6DigitOtp');
  String get invalidOtpCode => _t('invalidOtpCode');
  String get failedToResetPassword => _t('failedToResetPassword');
  String get otpResentSuccess => _t('otpResentSuccess');
  String get failedToResendOtp => _t('failedToResendOtp');
  String get resetYourPassword => _t('resetYourPassword');
  String get resetPasswordIntro => _t('resetPasswordIntro');
  String get emailExampleHint => _t('emailExampleHint');
  String get backToLogin => _t('backToLogin');
  String get enterVerificationCode => _t('enterVerificationCode');
  String otpSentToEmail(String email) =>
      _t('otpSentToEmail').replaceFirst('{email}', email);
  String get verifyOtp => _t('verifyOtp');
  String get changeEmail => _t('changeEmail');
  String get didntReceiveCode => _t('didntReceiveCode');
  String get resendOtp => _t('resendOtp');
  String resendInSeconds(int s) =>
      _t('resendInSeconds').replaceFirst('{s}', '$s');
  String get setNewPassword => _t('setNewPassword');
  String get createStrongPasswordForAccount =>
      _t('createStrongPasswordForAccount');
  String get newPasswordLabel => _t('newPasswordLabel');
  String get resetPasswordAction => _t('resetPasswordAction');
  String get hintMin6Chars => _t('hintMin6Chars');
  String get hintContainsNumber => _t('hintContainsNumber');
  String get hintPasswordsMatch => _t('hintPasswordsMatch');
  String get passwordResetTitle => _t('passwordResetTitle');
  String get passwordResetSuccessBody => _t('passwordResetSuccessBody');
  String get loginAction => _t('loginAction');

  // Associate portal - shared
  String get assocStartMakingSales => _t('assocStartMakingSales');
  String get assocChangeSponsor => _t('assocChangeSponsor');
  String get timeTodayLower => _t('timeTodayLower');
  String get timeYesterdayLower => _t('timeYesterdayLower');
  String get timeRecently => _t('timeRecently');
  String timeDaysAgo(int days) =>
      _t('timeDaysAgo').replaceFirst('{n}', '$days');
  String timeWeeksAgo(int weeks) =>
      _t('timeWeeksAgo').replaceFirst('{n}', '$weeks');
  String timeMonthsAgo(int months) =>
      _t('timeMonthsAgo').replaceFirst('{n}', '$months');

  // Associate portal - commission page
  String get assocCommTitle => _t('assocCommTitle');
  String get assocCommNoCommissionsYet => _t('assocCommNoCommissionsYet');
  String get assocCommNotes => _t('assocCommNotes');

  // Associate portal - payout page
  String get assocPayTitle => _t('assocPayTitle');
  String get assocPayRequestPayout => _t('assocPayRequestPayout');
  String assocPayEarningsLoadFailed(String e) =>
      _t('assocPayEarningsLoadFailed').replaceFirst('{e}', e);
  String get assocPayEarningsOverview => _t('assocPayEarningsOverview');
  String get assocPayPendingPayout => _t('assocPayPendingPayout');
  String get assocPayPaidOut => _t('assocPayPaidOut');
  String get assocPayProcessingFilter => _t('assocPayProcessingFilter');
  String get assocPayNoEarningsYet => _t('assocPayNoEarningsYet');
  String assocPayNoFilteredPayouts(String filter) =>
      _t('assocPayNoFilteredPayouts').replaceFirst('{f}', filter);
  String get assocPayTypeDirectSale => _t('assocPayTypeDirectSale');
  String get assocPayTypeTeamBonus => _t('assocPayTypeTeamBonus');
  String get assocPayTypePerformanceBonus =>
      _t('assocPayTypePerformanceBonus');
  String get assocPayTypeMilestone => _t('assocPayTypeMilestone');
  String get assocPayTypeClawback => _t('assocPayTypeClawback');
  String assocPayRefLine(String ref) =>
      _t('assocPayRefLine').replaceFirst('{r}', ref);

  // Associate portal - my team page
  String get assocTeamTitle => _t('assocTeamTitle');
  String get assocTeamYourSponsor => _t('assocTeamYourSponsor');
  String get assocTeamCompanyBadge => _t('assocTeamCompanyBadge');
  String get assocTeamInactiveBadge => _t('assocTeamInactiveBadge');
  String get assocTeamTotalTeam => _t('assocTeamTotalTeam');
  String get assocTeamTotalSales => _t('assocTeamTotalSales');
  String get assocTeamSearchHint => _t('assocTeamSearchHint');
  String get assocTeamUnknownMember => _t('assocTeamUnknownMember');
  String get assocTeamInactiveStatus => _t('assocTeamInactiveStatus');
  String get assocTeamDownline => _t('assocTeamDownline');
  String assocTeamMembersCount(int n) =>
      _t('assocTeamMembersCount').replaceFirst('{n}', '$n');
  String get assocTeamJoined => _t('assocTeamJoined');
  String get assocTeamNotAvailable => _t('assocTeamNotAvailable');
  String get assocTeamCallMember => _t('assocTeamCallMember');
  String get assocTeamNoMatchingMembers => _t('assocTeamNoMatchingMembers');
  String get assocTeamNoMembersYet => _t('assocTeamNoMembersYet');
  String get assocTeamTryDifferentSearch => _t('assocTeamTryDifferentSearch');
  String get assocTeamStartReferring => _t('assocTeamStartReferring');

  // Associate portal - leads page
  String get assocLeadTitle => _t('assocLeadTitle');
  String get assocLeadSearchHint => _t('assocLeadSearchHint');
  String get assocLeadImportTooltip => _t('assocLeadImportTooltip');
  String get assocLeadExportTooltip => _t('assocLeadExportTooltip');
  String get assocLeadNew => _t('assocLeadNew');
  String get assocLeadContacted => _t('assocLeadContacted');
  String get assocLeadInterested => _t('assocLeadInterested');
  String get assocLeadVisited => _t('assocLeadVisited');
  String get assocLeadClosed => _t('assocLeadClosed');
  String get assocLeadLost => _t('assocLeadLost');
  String get assocLeadNoLeadsYet => _t('assocLeadNoLeadsYet');
  String assocLeadNoStatusLeads(String status) =>
      _t('assocLeadNoStatusLeads').replaceFirst('{s}', status);
  String get assocLeadNewAppearHere => _t('assocLeadNewAppearHere');
  String get assocLeadTryAdjustFilters => _t('assocLeadTryAdjustFilters');
  String assocLeadInterestedIn(String value) =>
      _t('assocLeadInterestedIn').replaceFirst('{v}', value);
  String get assocLeadBudget => _t('assocLeadBudget');
  String get assocLeadNotSpecified => _t('assocLeadNotSpecified');
  String assocLeadCreated(String date) =>
      _t('assocLeadCreated').replaceFirst('{d}', date);
  String get assocLeadEditTooltip => _t('assocLeadEditTooltip');
  String get assocLeadFilterTitle => _t('assocLeadFilterTitle');
  String get assocLeadSource => _t('assocLeadSource');
  String get assocLeadApplyFilters => _t('assocLeadApplyFilters');
  String get assocLeadImportTitle => _t('assocLeadImportTitle');
  String get assocLeadImportHint => _t('assocLeadImportHint');
  String get assocLeadImportAction => _t('assocLeadImportAction');
  String assocLeadImportedSummary(int ok, int skipped) => _t(
    'assocLeadImportedSummary',
  ).replaceFirst('{ok}', '$ok').replaceFirst('{skip}', '$skipped');
  String get assocLeadNoLeadsToExport => _t('assocLeadNoLeadsToExport');
  String assocLeadExportSubject(int n) =>
      _t('assocLeadExportSubject').replaceFirst('{n}', '$n');
  String get assocLeadNoPhone => _t('assocLeadNoPhone');
  String get assocLeadNoEmail => _t('assocLeadNoEmail');
  String get assocLeadMailSubject => _t('assocLeadMailSubject');
  String get assocLeadEditTitle => _t('assocLeadEditTitle');
  String get assocLeadNameRequired => _t('assocLeadNameRequired');
  String get assocLeadPhoneRequired => _t('assocLeadPhoneRequired');
  String get assocLeadPropertyInterest => _t('assocLeadPropertyInterest');
  String get assocLeadPreferredLocation => _t('assocLeadPreferredLocation');
  String get assocLeadBudgetMin => _t('assocLeadBudgetMin');
  String get assocLeadBudgetMax => _t('assocLeadBudgetMax');
  String get assocLeadNameRequiredMsg => _t('assocLeadNameRequiredMsg');
  String get assocLeadValidPhoneMsg => _t('assocLeadValidPhoneMsg');
  String get assocLeadValidEmailMsg => _t('assocLeadValidEmailMsg');
  String get assocLeadSaving => _t('assocLeadSaving');
  String get assocLeadSaveChanges => _t('assocLeadSaveChanges');
  String get assocLeadUpdated => _t('assocLeadUpdated');
  String get assocLeadSavedOffline => _t('assocLeadSavedOffline');
  String assocLeadCouldNotSave(String e) =>
      _t('assocLeadCouldNotSave').replaceFirst('{e}', e);
  String get assocPriorityHigh => _t('assocPriorityHigh');
  String get assocPriorityMedium => _t('assocPriorityMedium');
  String get assocPriorityLow => _t('assocPriorityLow');
  String get assocSourceWebsite => _t('assocSourceWebsite');
  String get assocSourcePhone => _t('assocSourcePhone');
  String get assocSourceEmail => _t('assocSourceEmail');
  String get assocSourceReferral => _t('assocSourceReferral');
  String get assocSourceSocial => _t('assocSourceSocial');
  String get assocSourceCampaign => _t('assocSourceCampaign');

  // Associate portal - dashboard
  String get assocDashUserNotFound => _t('assocDashUserNotFound');
  String get assocDashConsentLoadFailed => _t('assocDashConsentLoadFailed');
  String get assocDashRecentCommissions => _t('assocDashRecentCommissions');
  String get assocDashNoCommissionsYet => _t('assocDashNoCommissionsYet');
  String get assocDashCommissionsLoadFailed =>
      _t('assocDashCommissionsLoadFailed');
  String get assocDashYourReferralCode => _t('assocDashYourReferralCode');
  String get assocDashNotIssuedYet => _t('assocDashNotIssuedYet');
  String get assocDashReferralNotIssuedMsg =>
      _t('assocDashReferralNotIssuedMsg');
  String get assocDashReferralCopied => _t('assocDashReferralCopied');
  String get assocDashCopy => _t('assocDashCopy');
  String get assocDashTotalEarnings => _t('assocDashTotalEarnings');
  String get assocDashPendingBalance => _t('assocDashPendingBalance');
  String get assocDashTotalReferrals => _t('assocDashTotalReferrals');
  String get assocDashQuickActions => _t('assocDashQuickActions');
  String get assocDashCommissionFallback =>
      _t('assocDashCommissionFallback');
  String assocDashRankLine(String rank) =>
      _t('assocDashRankLine').replaceFirst('{r}', rank);
  String get assocDashMlmInactive => _t('assocDashMlmInactive');
  String get assocDashCongratulations => _t('assocDashCongratulations');
  String assocDashHighestRank(String rank) =>
      _t('assocDashHighestRank').replaceFirst('{r}', rank);
  String assocDashRankSummary(
    String commission,
    String directs,
    String sales,
    String nextRank,
  ) => _t('assocDashRankSummary')
      .replaceFirst('{c}', commission)
      .replaceFirst('{d}', directs)
      .replaceFirst('{s}', sales)
      .replaceFirst('{next}', nextRank);
  String get assocDashLoadRankData => _t('assocDashLoadRankData');
  String get assocDashGenealogy => _t('assocDashGenealogy');
  String get assocDashCommissions => _t('assocDashCommissions');
  String get assocDashPayouts => _t('assocDashPayouts');
  String get assocDashMyWallet => _t('assocDashMyWallet');
  String get assocDashFollowups => _t('assocDashFollowups');
  String get assocDashLeaderboard => _t('assocDashLeaderboard');
  String get assocDashRankProgress => _t('assocDashRankProgress');
  String get assocDashSalary => _t('assocDashSalary');
  String get assocDashCollections => _t('assocDashCollections');
  String get assocDashProperties => _t('assocDashProperties');
  String get assocDashMyCustomers => _t('assocDashMyCustomers');
  String get assocDashRewards => _t('assocDashRewards');
  String get assocDashDisputes => _t('assocDashDisputes');
  String get assocDashAllowances => _t('assocDashAllowances');
  String get assocDashRecordings => _t('assocDashRecordings');
  String get assocDashWorkflows => _t('assocDashWorkflows');
  String get assocDashMyBookings => _t('assocDashMyBookings');
  String get assocDashEmiTracker => _t('assocDashEmiTracker');
  String get assocDashMarketingFlyers => _t('assocDashMarketingFlyers');
  String get assocDashOffers => _t('assocDashOffers');
  String get assocDashAiDashboard => _t('assocDashAiDashboard');
  String get assocDashQuickSend => _t('assocDashQuickSend');
  String get assocDashSiteVisits => _t('assocDashSiteVisits');
  String get assocDashCustomerDocs => _t('assocDashCustomerDocs');
  String get assocDashComplaints => _t('assocDashComplaints');
  String get assocDashIdCard => _t('assocDashIdCard');
  String get assocDashPosters => _t('assocDashPosters');
  String get assocDashBonanza => _t('assocDashBonanza');
  String get assocDashTdsDesk => _t('assocDashTdsDesk');
  String get assocDashAdvances => _t('assocDashAdvances');
  String get assocDashDocuments => _t('assocDashDocuments');

  // Associate portal - Code of Conduct consent dialog
  String get assocConsentTitle => _t('assocConsentTitle');
  String get assocConsentFirstTimeNotice =>
      _t('assocConsentFirstTimeNotice');
  String get assocConsentParties => _t('assocConsentParties');
  String get assocConsentObligations => _t('assocConsentObligations');
  String get assocConsentOb1 => _t('assocConsentOb1');
  String get assocConsentOb2 => _t('assocConsentOb2');
  String get assocConsentOb3 => _t('assocConsentOb3');
  String get assocConsentOb4 => _t('assocConsentOb4');
  String get assocConsentOb5 => _t('assocConsentOb5');
  String get assocConsentOb6 => _t('assocConsentOb6');
  String get assocConsentOb7 => _t('assocConsentOb7');
  String get assocConsentOb8 => _t('assocConsentOb8');
  String get assocConsentOb9 => _t('assocConsentOb9');
  String get assocConsentOb10 => _t('assocConsentOb10');
  String get assocConsentBreach => _t('assocConsentBreach');
  String get assocConsentBreach1 => _t('assocConsentBreach1');
  String get assocConsentBreach2 => _t('assocConsentBreach2');
  String get assocConsentBreach3 => _t('assocConsentBreach3');
  String get assocConsentBreach4 => _t('assocConsentBreach4');
  String get assocConsentAgreeText => _t('assocConsentAgreeText');
  String get assocConsentDecline => _t('assocConsentDecline');
  String get assocConsentAccept => _t('assocConsentAccept');
  String get assocConsentCheckRequired => _t('assocConsentCheckRequired');
  String get assocConsentRecordFailed => _t('assocConsentRecordFailed');

  // Associate portal - EMI tracker
  String get assocEmiUserNotFound => _t('assocEmiUserNotFound');
  String get assocEmiOfflineTitle => _t('assocEmiOfflineTitle');
  String assocEmiOfflineCached(int count) =>
      _t('assocEmiOfflineCached').replaceFirst('{n}', '$count');
  String get assocEmiOfflineNoCache => _t('assocEmiOfflineNoCache');
  String get assocEmiUnknownTime => _t('assocEmiUnknownTime');
  String assocEmiStaleBanner(String time) =>
      _t('assocEmiStaleBanner').replaceFirst('{t}', time);
  String get assocEmiCachedShort => _t('assocEmiCachedShort');
  String assocEmiLoadedFromCache(String time, {bool stale = false}) =>
      _t(stale
              ? 'assocEmiLoadedFromCacheStale'
              : 'assocEmiLoadedFromCache')
          .replaceFirst('{t}', time);
  String get assocEmiSubtitle => _t('assocEmiSubtitle');
  String get assocEmiUpcoming => _t('assocEmiUpcoming');
  String get assocEmiOverdueBadge => _t('assocEmiOverdueBadge');
  String assocEmiPlotLine(String plot, String booking) => _t(
        booking.isEmpty ? 'assocEmiPlotLine' : 'assocEmiPlotBooking',
      ).replaceFirst('{p}', plot).replaceFirst('{b}', booking);
  String assocEmiDueLine(String date) =>
      _t('assocEmiDueLine').replaceFirst('{d}', date);
  String get assocEmiAllClear => _t('assocEmiAllClear');
  String get assocEmiEmptyHint => _t('assocEmiEmptyHint');
  String get lakhShort => _t('lakhShort');
  String get croreShort => _t('croreShort');

  // Associate portal - commission advances & loans
  String get assocAdvTitle => _t('assocAdvTitle');
  String get assocAdvRequestTitle => _t('assocAdvRequestTitle');
  String get assocAdvRequestSubtitle => _t('assocAdvRequestSubtitle');
  String get assocAdvAmountLabel => _t('assocAdvAmountLabel');
  String get assocAdvTenureLabel => _t('assocAdvTenureLabel');
  String assocAdvMonths(int n) =>
      _t('assocAdvMonths').replaceFirst('{n}', '$n');
  String get assocAdvPurposeLabel => _t('assocAdvPurposeLabel');
  String get assocAdvInvalidAmount => _t('assocAdvInvalidAmount');
  String get assocAdvSubmittedFallback => _t('assocAdvSubmittedFallback');
  String get assocAdvRejectedFallback => _t('assocAdvRejectedFallback');
  String get assocAdvSubmitAction => _t('assocAdvSubmitAction');
  String get assocAdvEmergencyTitle => _t('assocAdvEmergencyTitle');
  String get assocAdvInterestFree => _t('assocAdvInterestFree');
  String get assocAdvMaxLimit => _t('assocAdvMaxLimit');
  String get assocAdvAsPerReview => _t('assocAdvAsPerReview');
  String get assocAdvTotalRecovered => _t('assocAdvTotalRecovered');
  String get assocAdvActiveTracker => _t('assocAdvActiveTracker');
  String assocAdvDisbursed(String amt) =>
      _t('assocAdvDisbursed').replaceFirst('{amt}', amt);
  String assocAdvTenureShort(String n) =>
      _t('assocAdvTenureShort').replaceFirst('{n}', n);
  String assocAdvRecoveredLine(String a, String b) =>
      _t('assocAdvRecoveredLine')
          .replaceFirst('{a}', a)
          .replaceFirst('{b}', b);
  String get assocAdvHistory => _t('assocAdvHistory');
  String get assocAdvNoApplications => _t('assocAdvNoApplications');
  String get assocAdvFallbackPurpose => _t('assocAdvFallbackPurpose');
  String assocAdvHistoryTitle(String amt, String purpose) =>
      _t('assocAdvHistoryTitle')
          .replaceFirst('{amt}', amt)
          .replaceFirst('{p}', purpose);
  String assocAdvStatusLine(String s) =>
      _t('assocAdvStatusLine').replaceFirst('{s}', s);
  String get assocAdvPolicy => _t('assocAdvPolicy');

  // Associate portal - allowances
  String get assocAllowLoadFailedFallback =>
      _t('assocAllowLoadFailedFallback');
  String assocAllowOfficeSupport(String label) =>
      _t('assocAllowOfficeSupport').replaceFirst('{label}', label);
  String get assocAllowLeadershipFallback =>
      _t('assocAllowLeadershipFallback');
  String assocAllowRankLine(String rank, String period) =>
      _t('assocAllowRankLine')
          .replaceFirst('{r}', rank)
          .replaceFirst('{m}', period);
  String assocAllowVolumeLine(
    String achieved,
    String target,
    String status,
  ) =>
      _t('assocAllowVolumeLine')
          .replaceFirst('{a}', achieved)
          .replaceFirst('{t}', target)
          .replaceFirst('{s}', status);
  String get assocAllowQualified => _t('assocAllowQualified');
  String get assocAllowNotQualified => _t('assocAllowNotQualified');
  String get assocAllowSiteVisits => _t('assocAllowSiteVisits');
  String assocAllowVisitLine(String date, String status, String claimed) =>
      _t('assocAllowVisitLine')
          .replaceFirst('{d}', date)
          .replaceFirst('{s}', status)
          .replaceFirst('{c}', claimed);
  String get assocAllowClaimedTag => _t('assocAllowClaimedTag');
  String get assocAllowPastClaims => _t('assocAllowPastClaims');
  String assocAllowClaimLine(String date, String amount, String status) =>
      _t('assocAllowClaimLine')
          .replaceFirst('{d}', date)
          .replaceFirst('{amt}', amount)
          .replaceFirst('{s}', status);
  String get assocAllowClaimsNote => _t('assocAllowClaimsNote');
  String get assocAllowEmptyRows => _t('assocAllowEmptyRows');

  // Associate portal - TDS desk
  String get assocTdsLoadFailed => _t('assocTdsLoadFailed');
  String get assocTdsTitle => _t('assocTdsTitle');
  String get assocTdsSummary => _t('assocTdsSummary');
  String get assocTdsGrossPayout => _t('assocTdsGrossPayout');
  String get assocTdsDeducted => _t('assocTdsDeducted');
  String assocTdsDeductedRate(String pct) =>
      _t('assocTdsDeductedRate').replaceFirst('{n}', pct);
  String get assocTdsNetReceived => _t('assocTdsNetReceived');
  String assocTdsDeductorTan(String tan) =>
      _t('assocTdsDeductorTan').replaceFirst('{tan}', tan);
  String get assocTdsNotConfigured => _t('assocTdsNotConfigured');
  String assocTdsSection(String s) =>
      _t('assocTdsSection').replaceFirst('{s}', s);
  String get assocTdsForm16aTitle => _t('assocTdsForm16aTitle');
  String get assocTdsForm16aSubtitle => _t('assocTdsForm16aSubtitle');
  String get assocTdsForm16aNote => _t('assocTdsForm16aNote');
  String get assocTdsCouldNotOpenLink => _t('assocTdsCouldNotOpenLink');
  String get assocTdsQuarterly => _t('assocTdsQuarterly');
  String get assocTdsDeposited => _t('assocTdsDeposited');
  String get assocTdsInProgress => _t('assocTdsInProgress');
  String assocTdsCommission(String amt) =>
      _t('assocTdsCommission').replaceFirst('{amt}', amt);
  String assocTdsTds(String amt) =>
      _t('assocTdsTds').replaceFirst('{amt}', amt);
  String assocTdsChallanRef(String ref) =>
      _t('assocTdsChallanRef').replaceFirst('{ref}', ref);

  // Associate portal - ID card
  String get assocIdLoadFailed => _t('assocIdLoadFailed');
  String assocIdCodeReady(String code) =>
      _t('assocIdCodeReady').replaceFirst('{code}', code);
  String get assocIdCreateCodeFallback => _t('assocIdCreateCodeFallback');
  String assocIdCreateCodeFailed(String e) =>
      _t('assocIdCreateCodeFailed').replaceFirst('{e}', e);
  String get assocIdTitle => _t('assocIdTitle');
  String get assocIdFlipTooltip => _t('assocIdFlipTooltip');
  String get assocIdTapFront => _t('assocIdTapFront');
  String get assocIdTapBack => _t('assocIdTapBack');
  String assocIdShareMessage(
    String name,
    String code,
    String rank,
    String phone,
    String url,
  ) =>
      _t('assocIdShareMessage')
          .replaceFirst('{name}', name)
          .replaceFirst('{code}', code)
          .replaceFirst('{rank}', rank)
          .replaceFirst('{phone}', phone)
          .replaceFirst('{url}', url);
  String get assocIdActivating => _t('assocIdActivating');
  String get assocIdActivateAction => _t('assocIdActivateAction');
  String get assocIdCertificateTitle => _t('assocIdCertificateTitle');
  String assocIdCertificateBody(String name, String code) =>
      _t('assocIdCertificateBody')
          .replaceFirst('{name}', name)
          .replaceFirst('{code}', code);
  String get assocIdCertificateBodyPending =>
      _t('assocIdCertificateBodyPending');
  String get assocIdOfficialBadge => _t('assocIdOfficialBadge');
  String get assocIdAssociateCodeLabel => _t('assocIdAssociateCodeLabel');
  String get assocIdNotIssuedYet => _t('assocIdNotIssuedYet');
  String get assocIdMobileLabel => _t('assocIdMobileLabel');
  String get assocIdValidTillLabel => _t('assocIdValidTillLabel');
  String get assocIdSponsorLabel => _t('assocIdSponsorLabel');
  String get assocIdVerificationQr => _t('assocIdVerificationQr');
  String get assocIdScanToVerify => _t('assocIdScanToVerify');
  String get assocIdQrPending => _t('assocIdQrPending');
  String assocIdCodeLine(String code) =>
      _t('assocIdCodeLine').replaceFirst('{code}', code);
  String get assocIdNonTransferable => _t('assocIdNonTransferable');

  // Associate portal - bonanza contests
  String get assocBonLoadFailed => _t('assocBonLoadFailed');
  String get assocBonTitle => _t('assocBonTitle');
  String get assocBonActiveRaces => _t('assocBonActiveRaces');
  String get assocBonHeaderHint => _t('assocBonHeaderHint');
  String get assocBonMyProgress => _t('assocBonMyProgress');
  String get assocBonNoRaces => _t('assocBonNoRaces');
  String get assocBonRaceFallback => _t('assocBonRaceFallback');
  String assocBonDaysLeft(String n) =>
      _t('assocBonDaysLeft').replaceFirst('{n}', n);
  String assocBonPrize(String p) => _t('assocBonPrize').replaceFirst('{p}', p);
  String assocBonAchievedPlots(String c, String t) => _t('assocBonAchievedPlots')
      .replaceFirst('{c}', c)
      .replaceFirst('{t}', t);
  String assocBonPercentCompleted(String n) =>
      _t('assocBonPercentCompleted').replaceFirst('{n}', n);
  String get assocBonLeaderboard => _t('assocBonLeaderboard');
  String get assocBonNoLeaderboardData => _t('assocBonNoLeaderboardData');
  String assocBonCity(String c) => _t('assocBonCity').replaceFirst('{c}', c);
  String assocBonPlots(String n) => _t('assocBonPlots').replaceFirst('{n}', n);
  String assocBonEarned(String amt) =>
      _t('assocBonEarned').replaceFirst('{amt}', amt);

  // Associate portal - company offers page
  String get assocOffersTitle => _t('assocOffersTitle');
  String get assocOffersNoLive => _t('assocOffersNoLive');
  String get assocAchievedLabel => _t('assocAchievedLabel');
  String assocOffersReward(String r) =>
      _t('assocOffersReward').replaceFirst('{r}', r);
  String assocOffersCommissionBoost(String v) =>
      _t('assocOffersCommissionBoost').replaceFirst('{v}', v);
  String assocOffersGift(String v) =>
      _t('assocOffersGift').replaceFirst('{v}', v);
  String assocOffersBonus(String amt) =>
      _t('assocOffersBonus').replaceFirst('{amt}', amt);
  String assocOffersValid(String s, String e) =>
      _t('assocOffersValid').replaceFirst('{s}', s).replaceFirst('{e}', e);
  String get assocOffersYourProgress => _t('assocOffersYourProgress');
  String assocOffersBookingsProgress(String v, String t) =>
      _t('assocOffersBookingsProgress')
          .replaceFirst('{v}', v)
          .replaceFirst('{t}', t);
  String assocOffersAmountProgress(String v, String t) =>
      _t('assocOffersAmountProgress')
          .replaceFirst('{v}', v)
          .replaceFirst('{t}', t);
  String get assocOffersPromoHeading => _t('assocOffersPromoHeading');
  String get assocOffersFestivalFallback =>
      _t('assocOffersFestivalFallback');
  String assocOffersCodeCopied(String c) =>
      _t('assocOffersCodeCopied').replaceFirst('{c}', c);
  String assocOffersShareText(
    String festival,
    String code,
    String discount,
    String minimum,
  ) =>
      _t('assocOffersShareText')
          .replaceFirst('{f}', festival)
          .replaceFirst('{c}', code)
          .replaceFirst('{d}', discount)
          .replaceFirst('{min}', minimum);
  String assocOffersMinBooking(String amt) =>
      _t('assocOffersMinBooking').replaceFirst('{amt}', amt);
  String assocOffersDiscFlat(String v) =>
      _t('assocOffersDiscFlat').replaceFirst('{v}', v);
  String assocOffersDiscPerSqft(String v) =>
      _t('assocOffersDiscPerSqft').replaceFirst('{v}', v);
  String assocOffersDiscCashback(String v) =>
      _t('assocOffersDiscCashback').replaceFirst('{v}', v);
  String get assocOffersDiscGift => _t('assocOffersDiscGift');
  String assocOffersDiscPercent(String v) =>
      _t('assocOffersDiscPercent').replaceFirst('{v}', v);

  // Associate portal - career rewards page
  String get assocRewardsLoadFailedFallback =>
      _t('assocRewardsLoadFailedFallback');
  String get assocRewardsRewardFallback => _t('assocRewardsRewardFallback');
  String get assocRewardsClaimSubmitted => _t('assocRewardsClaimSubmitted');
  String get assocRewardsClaimFailed => _t('assocRewardsClaimFailed');
  String get assocRewardsTitle => _t('assocRewardsTitle');
  String get assocRewardsEmpty => _t('assocRewardsEmpty');
  String get assocRewardsMilestones => _t('assocRewardsMilestones');
  String get assocRewardsOverview => _t('assocRewardsOverview');
  String get assocRewardsClaimed => _t('assocRewardsClaimed');
  String get assocRewardsDelivered => _t('assocRewardsDelivered');
  String assocRewardsNext(String r) =>
      _t('assocRewardsNext').replaceFirst('{r}', r);
  String get assocRewardsClaimAction => _t('assocRewardsClaimAction');
  String assocRewardsValueTarget(String amt, String n) =>
      _t('assocRewardsValueTarget')
          .replaceFirst('{amt}', amt)
          .replaceFirst('{n}', n);
  String assocRewardsClaimTitle(String n) =>
      _t('assocRewardsClaimTitle').replaceFirst('{n}', n);
  String get assocRewardsDeliveryLabel => _t('assocRewardsDeliveryLabel');
  String get assocRewardsDeliveryOffice => _t('assocRewardsDeliveryOffice');
  String get assocRewardsDeliveryCourier => _t('assocRewardsDeliveryCourier');
  String get assocRewardsContactPhone => _t('assocRewardsContactPhone');
  String get assocRewardsShippingAddress => _t('assocRewardsShippingAddress');
  String get assocRewardsCourierAddressRequired =>
      _t('assocRewardsCourierAddressRequired');
  String get assocRewardsSubmitClaim => _t('assocRewardsSubmitClaim');

  // Associate portal - genealogy page
  String assocGenInviteMessage(String c) =>
      _t('assocGenInviteMessage').replaceAll('{c}', c);
  String get assocGenInviteTooltip => _t('assocGenInviteTooltip');
  String get assocGenShowAllLevels => _t('assocGenShowAllLevels');
  String assocGenShowLevels(int n) =>
      _t('assocGenShowLevels').replaceFirst('{n}', '$n');
  String get assocGenStartNetwork => _t('assocGenStartNetwork');
  String get assocGenPreparingInvite => _t('assocGenPreparingInvite');
  String get assocGenInviteMembers => _t('assocGenInviteMembers');
  String get assocGenDirectMembers => _t('assocGenDirectMembers');
  String get assocGenTotalCommission => _t('assocGenTotalCommission');
  String assocGenJoinedOn(String d) =>
      _t('assocGenJoinedOn').replaceFirst('{d}', d);

  // Associate portal - change sponsor page
  String get assocSponsorLoadFailedFallback =>
      _t('assocSponsorLoadFailedFallback');
  String get assocSponsorCatWrongCode => _t('assocSponsorCatWrongCode');
  String get assocSponsorCatMentorLeft => _t('assocSponsorCatMentorLeft');
  String get assocSponsorCatMentorInactive =>
      _t('assocSponsorCatMentorInactive');
  String get assocSponsorCatMentorUnavailable =>
      _t('assocSponsorCatMentorUnavailable');
  String get assocSponsorCatCityChange => _t('assocSponsorCatCityChange');
  String get assocSponsorCatReassignment =>
      _t('assocSponsorCatReassignment');
  String get assocSponsorCatOther => _t('assocSponsorCatOther');
  String get assocSponsorChecking => _t('assocSponsorChecking');
  String assocSponsorCodeOwner(String name, String? meta) =>
      _t('assocSponsorCodeOwner')
          .replaceFirst('{name}', name)
          .replaceFirst('{meta}', meta == null ? '' : ' ($meta)');
  String get assocSponsorCodeInvalid => _t('assocSponsorCodeInvalid');
  String get assocSponsorEnterCode => _t('assocSponsorEnterCode');
  String get assocSponsorSelectCategory => _t('assocSponsorSelectCategory');
  String assocSponsorReasonMin(int n) =>
      _t('assocSponsorReasonMin').replaceFirst('{n}', '$n');
  String get assocSponsorRequestSubmitted =>
      _t('assocSponsorRequestSubmitted');
  String get assocSponsorRequestFailed => _t('assocSponsorRequestFailed');
  String assocSponsorRequestFailedWith(String e) =>
      _t('assocSponsorRequestFailedWith').replaceFirst('{e}', e);
  String get assocSponsorCancelled => _t('assocSponsorCancelled');
  String get assocSponsorCancelFailed => _t('assocSponsorCancelFailed');
  String assocSponsorCancelFailedWith(String e) =>
      _t('assocSponsorCancelFailedWith').replaceFirst('{e}', e);
  String get assocSponsorInfo => _t('assocSponsorInfo');
  String get assocSponsorEarningsRule => _t('assocSponsorEarningsRule');
  String get assocSponsorRequestHistory => _t('assocSponsorRequestHistory');
  String get assocSponsorNoRequests => _t('assocSponsorNoRequests');
  String get assocSponsorNoneAssigned => _t('assocSponsorNoneAssigned');
  String get assocSponsorCompanyBadge => _t('assocSponsorCompanyBadge');
  String get assocSponsorInactiveWarning =>
      _t('assocSponsorInactiveWarning');
  String get assocSponsorPendingTitle => _t('assocSponsorPendingTitle');
  String assocSponsorPendingCode(String c) =>
      _t('assocSponsorPendingCode').replaceFirst('{c}', c);
  String assocSponsorPendingCategory(String c) =>
      _t('assocSponsorPendingCategory').replaceFirst('{c}', c);
  String assocSponsorPendingReason(String r) =>
      _t('assocSponsorPendingReason').replaceFirst('{r}', r);
  String assocSponsorPendingSubmitted(String d) =>
      _t('assocSponsorPendingSubmitted').replaceFirst('{d}', d);
  String get assocSponsorCancelling => _t('assocSponsorCancelling');
  String get assocSponsorCancelRequest => _t('assocSponsorCancelRequest');
  String get assocSponsorNewRequest => _t('assocSponsorNewRequest');
  String get assocSponsorCodeLabel => _t('assocSponsorCodeLabel');
  String get assocSponsorCodeHint => _t('assocSponsorCodeHint');
  String get assocSponsorCategoryLabel => _t('assocSponsorCategoryLabel');
  String get assocSponsorReasonLabel => _t('assocSponsorReasonLabel');
  String assocSponsorReasonHint(int n) =>
      _t('assocSponsorReasonHint').replaceFirst('{n}', '$n');
  String assocSponsorReasonHelperShort(String len, String min) =>
      _t('assocSponsorReasonHelperShort')
          .replaceFirst('{len}', len)
          .replaceFirst('{min}', min);
  String assocSponsorReasonHelperOk(String len) =>
      _t('assocSponsorReasonHelperOk').replaceFirst('{len}', len);
  String get assocSponsorSending => _t('assocSponsorSending');
  String get assocSponsorSubmit => _t('assocSponsorSubmit');
  String assocSponsorAdminNote(String n) =>
      _t('assocSponsorAdminNote').replaceFirst('{n}', n);

  // Associate portal - call recordings page
  String get assocRecTitle => _t('assocRecTitle');
  String get assocRecLoadFallback => _t('assocRecLoadFallback');
  String get assocRecNoteSaved => _t('assocRecNoteSaved');
  String get assocRecEmpty => _t('assocRecEmpty');
  String get assocRecRecordingFallback => _t('assocRecRecordingFallback');
  String get assocRecNoteAction => _t('assocRecNoteAction');
  String get assocRecNoteDialogTitle => _t('assocRecNoteDialogTitle');
  String get assocRecNoteLabel => _t('assocRecNoteLabel');
  String assocRecDuration(String m, String s) => _t('assocRecDuration')
      .replaceFirst('{m}', m)
      .replaceFirst('{s}', s);

  // Associate portal - commission disputes page
  String get assocDispTitle => _t('assocDispTitle');
  String get assocDispRaiseAction => _t('assocDispRaiseAction');
  String get assocDispLoadFallback => _t('assocDispLoadFallback');
  String get assocDispRaised => _t('assocDispRaised');
  String get assocDispRaiseFailed => _t('assocDispRaiseFailed');
  String get assocDispEmpty => _t('assocDispEmpty');
  String get assocDispFallbackTitle => _t('assocDispFallbackTitle');
  String assocDispClaimed(String amount) =>
      _t('assocDispClaimed').replaceFirst('{a}', amount);
  String assocDispResolution(String resolution) =>
      _t('assocDispResolution').replaceFirst('{r}', resolution);
  String get assocDispSheetTitle => _t('assocDispSheetTitle');
  String get assocDispTitleLabel => _t('assocDispTitleLabel');
  String get assocDispDescLabel => _t('assocDispDescLabel');
  String get assocDispAmountLabel => _t('assocDispAmountLabel');
  String get assocDispRequired => _t('assocDispRequired');
  String get assocDispSubmit => _t('assocDispSubmit');

  // Associate portal - complaints page
  String get assocCompTitle => _t('assocCompTitle');
  String get assocCompLoadFailed => _t('assocCompLoadFailed');
  String get assocCompTicketFallback => _t('assocCompTicketFallback');
  String assocCompBookingId(String id) =>
      _t('assocCompBookingId').replaceFirst('{id}', id);
  String assocCompSlaDeadline(String d) =>
      _t('assocCompSlaDeadline').replaceFirst('{d}', d);
  String get assocCompSlaBreached => _t('assocCompSlaBreached');
  String assocCompCallCustomer(String phone) =>
      _t('assocCompCallCustomer').replaceFirst('{p}', phone);
  String get assocCompReadOnlyNote => _t('assocCompReadOnlyNote');
  String get assocCompEmptyTitle => _t('assocCompEmptyTitle');
  String get assocCompEmptyHint => _t('assocCompEmptyHint');

  // Associate portal - customer documents page
  String get assocCustDocTitle => _t('assocCustDocTitle');
  String get assocCustDocLoadFailed => _t('assocCustDocLoadFailed');
  String get assocCustDocCannotOpen => _t('assocCustDocCannotOpen');
  String get assocCustDocEmptyFile => _t('assocCustDocEmptyFile');
  String assocCustDocDownloadFailed(String e) =>
      _t('assocCustDocDownloadFailed').replaceFirst('{e}', e);
  String get assocCustDocNoApp => _t('assocCustDocNoApp');
  String assocCustDocShareFailed(String e) =>
      _t('assocCustDocShareFailed').replaceFirst('{e}', e);
  String get assocCustDocFallback => _t('assocCustDocFallback');
  String get assocCustDocShareSave => _t('assocCustDocShareSave');
  String get assocCustDocEmptyTitle => _t('assocCustDocEmptyTitle');
  String get assocCustDocEmptyHint => _t('assocCustDocEmptyHint');
  String get assocDocPending => _t('assocDocPending');

  // Associate portal - official document vault page
  String get assocVaultTitle => _t('assocVaultTitle');
  String get assocVaultDossierTitle => _t('assocVaultDossierTitle');
  String get assocVaultDossierSubtitle => _t('assocVaultDossierSubtitle');
  String get assocVaultVerifiedCredentials =>
      _t('assocVaultVerifiedCredentials');
  String get assocVaultEmpty => _t('assocVaultEmpty');
  String get assocVaultOpenTooltip => _t('assocVaultOpenTooltip');
  String get assocVaultNoFile => _t('assocVaultNoFile');
  String assocVaultCouldNotOpen(String p) =>
      _t('assocVaultCouldNotOpen').replaceFirst('{p}', p);

  // Shared small labels (offline booking / posters / deal pipeline)
  String get unknownLabel => _t('unknownLabel');
  String get valueLabel => _t('valueLabel');
  String get probabilityLabel => _t('probabilityLabel');
  String get notesLabel => _t('notesLabel');
  String get nameRequiredLabel => _t('nameRequiredLabel');
  String get leadNameHint => _t('leadNameHint');
  String get emailLabel => _t('emailLabel');
  String get emailAddressHint => _t('emailAddressHint');
  String get propertyInterestLabel => _t('propertyInterestLabel');
  String get propertyInterestHint => _t('propertyInterestHint');
  String get budgetLabel => _t('budgetLabel');
  String get budgetAmountHint => _t('budgetAmountHint');
  String get additionalNotesHint => _t('additionalNotesHint');
  String get endCallShort => _t('endCallShort');
  String targetBusinessValue(String value) => _t('targetBusinessValue').replaceFirst('{value}', value);

  // Associate workflows page
  String get assocWorkflowsTitle => _t('assocWorkflowsTitle');
  String get assocWorkflowsLoadFallback => _t('assocWorkflowsLoadFallback');
  String get assocWorkflowsEmpty => _t('assocWorkflowsEmpty');
  String assocWorkflowsNumber(String id) =>
      _t('assocWorkflowsNumber').replaceFirst('{id}', id);
  String get assocWorkflowsActive => _t('assocWorkflowsActive');
  String get assocWorkflowsPaused => _t('assocWorkflowsPaused');

  // Associate marketing hub page
  String get assocMarketingTitle => _t('assocMarketingTitle');
  String get assocMarketingWhatsAppFail => _t('assocMarketingWhatsAppFail');
  String get assocMarketingBanner => _t('assocMarketingBanner');
  String get assocMarketingEmptyCategory => _t('assocMarketingEmptyCategory');
  String get assocMarketingFallbackTitle => _t('assocMarketingFallbackTitle');
  String get assocMarketingFallbackBadge => _t('assocMarketingFallbackBadge');
  String get assocMarketingShareWhatsApp => _t('assocMarketingShareWhatsApp');
  String get assocMarketingCopyText => _t('assocMarketingCopyText');
  String get assocMarketingCopied => _t('assocMarketingCopied');

  // Associate offline booking page
  String get assocOfflineTitle => _t('assocOfflineTitle');
  String get assocOfflineSelectColonyPlot => _t('assocOfflineSelectColonyPlot');
  String get assocOfflineBookingSubmitted =>
      _t('assocOfflineBookingSubmitted');
  String get assocOfflineSavedNotConfirmed =>
      _t('assocOfflineSavedNotConfirmed');
  String get assocOfflineSavedOffline => _t('assocOfflineSavedOffline');
  String assocOfflinePendingSync(int n) =>
      _t('assocOfflinePendingSync').replaceFirst('{n}', '$n');
  String get assocOfflineAutoSyncing => _t('assocOfflineAutoSyncing');
  String get assocOfflineSyncNowCta => _t('assocOfflineSyncNowCta');
  String get assocOfflineSelectColonyPlotTitle =>
      _t('assocOfflineSelectColonyPlotTitle');
  String get assocOfflineSelectColonyHint =>
      _t('assocOfflineSelectColonyHint');
  String get assocOfflineColonyLabel => _t('assocOfflineColonyLabel');
  String get assocOfflineSelectPlotHint => _t('assocOfflineSelectPlotHint');
  String get assocOfflinePlotLabel => _t('assocOfflinePlotLabel');
  String assocOfflinePlotNumber(String n) =>
      _t('assocOfflinePlotNumber').replaceFirst('{n}', n);
  String get assocOfflineClientDetails => _t('assocOfflineClientDetails');
  String get assocOfflineClientName => _t('assocOfflineClientName');
  String get assocOfflineTokenAmount => _t('assocOfflineTokenAmount');
  String get assocOfflineSubmitBooking => _t('assocOfflineSubmitBooking');
  String get assocOfflineSaveOffline => _t('assocOfflineSaveOffline');
  String assocOfflineRecentBookings(int n) =>
      _t('assocOfflineRecentBookings').replaceFirst('{n}', '$n');
  String assocOfflinePlotTokenLine(String id, String amount) =>
      _t('assocOfflinePlotTokenLine')
          .replaceFirst('{id}', id)
          .replaceFirst('{amount}', amount);
  String get assocOfflineSynced => _t('assocOfflineSynced');

  // Associate posters page
  String get assocPostersTitle => _t('assocPostersTitle');
  String get assocPostersLoadFailed => _t('assocPostersLoadFailed');
  String assocPostersContactLine(String name, String phone) =>
      _t('assocPostersContactLine')
          .replaceFirst('{name}', name)
          .replaceFirst('{phone}', phone);
  String get assocPostersShareOnWhatsApp => _t('assocPostersShareOnWhatsApp');

  // Agent deal pipeline page
  String get agentDealPipelineTitle => _t('agentDealPipelineTitle');
  String dealStageLabel(String key) {
    switch (key) {
      case 'all':
        return _t('agentDealStageAll');
      case 'lead':
        return _t('agentDealStageLead');
      case 'qualification':
        return _t('agentDealStageQualified');
      case 'proposal':
        return _t('agentDealStageProposal');
      case 'negotiation':
        return _t('agentDealStageNegotiation');
      case 'closed_won':
        return _t('agentDealStageWon');
      case 'closed_lost':
        return _t('agentDealStageLost');
      default:
        return key;
    }
  }

  String get agentDealEmptyTitle => _t('agentDealEmptyTitle');
  String get agentDealEmptyHint => _t('agentDealEmptyHint');
  String get agentDealFallbackName => _t('agentDealFallbackName');

  // Agent portal - shared
  String get agentUserNotFound => _t('agentUserNotFound');

  // Agent portal - dashboard
  String get agentDashRecentLeads => _t('agentDashRecentLeads');
  String get agentDashRecentLeadsSubtitle =>
      _t('agentDashRecentLeadsSubtitle');
  String get agentDashAgentStatus => _t('agentDashAgentStatus');
  String get agentDashActiveHandling => _t('agentDashActiveHandling');
  String get agentDashTotalEarnings => _t('agentDashTotalEarnings');
  String get agentDashPendingPayout => _t('agentDashPendingPayout');
  String get agentDashThisMonth => _t('agentDashThisMonth');
  String get agentDashActiveReferrals => _t('agentDashActiveReferrals');
  String get agentDashLeadBoard => _t('agentDashLeadBoard');
  String get agentDashPipeline => _t('agentDashPipeline');
  String get agentDashEarnings => _t('agentDashEarnings');
  String get agentDashAddLead => _t('agentDashAddLead');
  String get agentDashLeaderboard => _t('agentDashLeaderboard');
  String get agentDashWallet => _t('agentDashWallet');
  String get agentDashRank => _t('agentDashRank');
  String get agentDashAnalytics => _t('agentDashAnalytics');
  String get agentDashBookings => _t('agentDashBookings');
  String get agentDashDocuments => _t('agentDashDocuments');
  String get agentDashFollowUps => _t('agentDashFollowUps');
  String get agentDashQuickSend => _t('agentDashQuickSend');
  String get agentDashProperties => _t('agentDashProperties');
  String get agentDashSiteVisits => _t('agentDashSiteVisits');
  String get agentDashMyTeam => _t('agentDashMyTeam');
  String get agentDashOffers => _t('agentDashOffers');
  String get agentDashSalary => _t('agentDashSalary');
  String get agentDashCollections => _t('agentDashCollections');
  String get agentDashEmiCollect => _t('agentDashEmiCollect');
  String get agentDashCrm => _t('agentDashCrm');
  String get agentDashIdCard => _t('agentDashIdCard');
  String get agentDashCustomerDocs => _t('agentDashCustomerDocs');
  String get agentDashComplaints => _t('agentDashComplaints');
  String get agentDashChangeSponsor => _t('agentDashChangeSponsor');
  String get agentDashBonanza => _t('agentDashBonanza');
  String get agentDashPosters => _t('agentDashPosters');
  String get agentDashTdsDesk => _t('agentDashTdsDesk');
  String get agentDashQuickActions => _t('agentDashQuickActions');
  String get agentDashCouldNotLoadLeads => _t('agentDashCouldNotLoadLeads');
  String get agentDashPullToRefresh => _t('agentDashPullToRefresh');
  String get agentDashNoLeadsYet => _t('agentDashNoLeadsYet');
  String get agentDashStartAddingLead => _t('agentDashStartAddingLead');

  // Agent portal - CRM page
  String get agentCrmTitle => _t('agentCrmTitle');
  String get agentCrmSubtitle => _t('agentCrmSubtitle');
  String get agentCrmNewLead => _t('agentCrmNewLead');
  String get agentCrmTotalLeads => _t('agentCrmTotalLeads');
  String get agentCrmHotLeads => _t('agentCrmHotLeads');
  String get agentCrmFollowUps => _t('agentCrmFollowUps');
  String get agentCrmSearchHint => _t('agentCrmSearchHint');
  String agentCrmAllLoaded(int n) =>
      _t('agentCrmAllLoaded').replaceFirst('{n}', '$n');
  String get agentCrmEmptyTitle => _t('agentCrmEmptyTitle');
  String get agentCrmEmptyHint => _t('agentCrmEmptyHint');
  String get agentCrmNoActivity => _t('agentCrmNoActivity');
  String agentCrmAddInteractionTitle(String type) {
    final label = type == 'follow_up' ? agentCrmFollowUpUpper : agentCrmNoteUpper;
    return _t('agentCrmAddInteractionTitle').replaceFirst('{t}', label);
  }

  String get agentCrmNoteUpper => _t('agentCrmNoteUpper');
  String get agentCrmFollowUpUpper => _t('agentCrmFollowUpUpper');
  String agentCrmLeadLine(String name) =>
      _t('agentCrmLeadLine').replaceFirst('{n}', name);
  String get agentCrmOutbound => _t('agentCrmOutbound');
  String get agentCrmInbound => _t('agentCrmInbound');
  String get agentCrmSubjectOrNotes => _t('agentCrmSubjectOrNotes');
  String get agentCrmInteractionAdded => _t('agentCrmInteractionAdded');
  String get agentCrmAddNewLead => _t('agentCrmAddNewLead');
  String get agentCrmNameRequired => _t('agentCrmNameRequired');
  String get agentCrmPhoneRequired => _t('agentCrmPhoneRequired');
  String get agentCrmPropertyInterest => _t('agentCrmPropertyInterest');
  String get agentCrmPropertyHint => _t('agentCrmPropertyHint');
  String get agentCrmBudgetRange => _t('agentCrmBudgetRange');
  String get agentCrmBudgetHint => _t('agentCrmBudgetHint');
  String get agentCrmSource => _t('agentCrmSource');
  String get agentCrmInitialNotes => _t('agentCrmInitialNotes');
  String get agentCrmNamePhoneRequired => _t('agentCrmNamePhoneRequired');
  String get agentCrmCreateLead => _t('agentCrmCreateLead');
  String agentCrmLeadCreated(String name) =>
      _t('agentCrmLeadCreated').replaceFirst('{name}', name);
  String agentCrmLeadMoved(String stage) =>
      _t('agentCrmLeadMoved').replaceFirst('{stage}', stage);
  String get agentCrmNoteAction => _t('agentCrmNoteAction');
  String get agentCrmFollowUpAction => _t('agentCrmFollowUpAction');
  String get agentCrmTimeline => _t('agentCrmTimeline');
  String get agentCrmNoInteractions => _t('agentCrmNoInteractions');
  String get agentCrmNow => _t('agentCrmNow');

  /// Localized chip caption for a CRM lead category. The API value stays
  /// English; only the caption is translated.
  String agentLeadCategoryLabel(String category) {
    switch (category) {
      case 'all':
        return _t('filterAll');
      case 'hot':
        return _t('agentChipHot');
      case 'warm':
        return _t('agentChipWarm');
      case 'lukewarm':
        return _t('agentChipLukewarm');
      case 'cold':
        return _t('agentChipCold');
      case 'new':
        return _t('agentChipNew');
      default:
        return category;
    }
  }

  String get agentChipHot => _t('agentChipHot');
  String get agentChipCold => _t('agentChipCold');

  // Agent portal - bookings page
  String get agentBookSubtitle => _t('agentBookSubtitle');
  String get agentBookNoInStatus => _t('agentBookNoInStatus');
  String get agentBookFilterPaid => _t('agentBookFilterPaid');
  String get agentBookEmptyTitle => _t('agentBookEmptyTitle');
  String get agentBookEmptyHint => _t('agentBookEmptyHint');
  String get agentBookPropertyFallback => _t('agentBookPropertyFallback');
  String agentBookPlotLine(String plot) =>
      _t('agentBookPlotLine').replaceFirst('{n}', plot);
  String agentBookDue(String amount) =>
      _t('agentBookDue').replaceFirst('{x}', amount);
  String agentBookOverdue(int count) =>
      _t('agentBookOverdue').replaceFirst('{n}', '$count');
  String agentBookNextDue(String date) =>
      _t('agentBookNextDue').replaceFirst('{d}', date);
  String get agentBookConfirm => _t('agentBookConfirm');
  String get agentBookConfirmNote => _t('agentBookConfirmNote');

  String agentBookEsignStatus(String status) =>
      _t('agentBookEsignStatus').replaceFirst('{status}', status);
  String agentBookEsignSignedAt(String date) =>
      _t('agentBookEsignSignedAt').replaceFirst('{date}', date);
  String agentBookNominee(String name, String relation) {
    final rel = relation.trim();
    return _t('agentBookNominee')
        .replaceFirst('{name}', name)
        .replaceFirst('{relation}', rel.isEmpty ? '' : ' ($rel)');
  }

  String get agentBookLoadFailed => _t('agentBookLoadFailed');

  // Associate - My Customers page
  String get assocCustomersTitle => _t('assocCustomersTitle');
  String get assocCustomersSearchHint => _t('assocCustomersSearchHint');
  String get assocCustomersEmpty => _t('assocCustomersEmpty');
  String get assocCustomersNoMatch => _t('assocCustomersNoMatch');
  String get assocCustomersLoadError => _t('assocCustomersLoadError');
  String get assocCustomersDetailLoadError => _t('assocCustomersDetailLoadError');
  String get assocCustomersNoBookings => _t('assocCustomersNoBookings');
  String get assocCustomersViewBookings => _t('assocCustomersViewBookings');
  String assocCustomersBookingsCount(int n) =>
      _t('assocCustomersBookingsCount').replaceFirst('{n}', '$n');
  String assocCustomersError(Object e) =>
      _t('assocCustomersError').replaceFirst('{e}', '$e');

  // Agent portal - documents page
  String get agentDocsSubtitle => _t('agentDocsSubtitle');
  String get agentDocsUploadTooltip => _t('agentDocsUploadTooltip');
  String get agentDocsEmptyTitle => _t('agentDocsEmptyTitle');
  String get agentDocsEmptyHint => _t('agentDocsEmptyHint');
  String get agentDocsUploaded => _t('agentDocsUploaded');
  String get agentDocsUploadFailed => _t('agentDocsUploadFailed');
  String agentDocsUploadFailedWith(String error) =>
      _t('agentDocsUploadFailedWith').replaceFirst('{e}', error);
  String get agentDocsStatusVerified => _t('agentDocsStatusVerified');
  String get agentDocsStatusRejected => _t('agentDocsStatusRejected');
  String get agentDocsStatusDraft => _t('agentDocsStatusDraft');
  String get agentDocsUntitled => _t('agentDocsUntitled');
  String get agentDocsTypeFallback => _t('agentDocsTypeFallback');
  String agentDocsCreated(String date) =>
      _t('agentDocsCreated').replaceFirst('{d}', date);
  String agentDocsSize(String size) =>
      _t('agentDocsSize').replaceFirst('{s}', size);
  String get agentDocsCannotOpen => _t('agentDocsCannotOpen');
  String get agentDocsNoApp => _t('agentDocsNoApp');
  String agentDocsDownloadFailed(String error) =>
      _t('agentDocsDownloadFailed').replaceFirst('{e}', error);
  String agentDocsSaveFailed(String error) =>
      _t('agentDocsSaveFailed').replaceFirst('{e}', error);
  String agentDocsShareFailed(String error) =>
      _t('agentDocsShareFailed').replaceFirst('{e}', error);
  String get agentDocsEmptyFile => _t('agentDocsEmptyFile');
  String agentDocsShareType(String type) =>
      _t('agentDocsShareType').replaceFirst('{t}', type);
  String get agentDocsTypePaymentReceipt =>
      _t('agentDocsTypePaymentReceipt');
  String get agentDocsTypeIdProof => _t('agentDocsTypeIdProof');
  String get agentDocsTypeGeneral => _t('agentDocsTypeGeneral');

  // Agent portal - site visits page
  String get agentVisitTitle => _t('agentVisitTitle');
  String get agentVisitSubtitle => _t('agentVisitSubtitle');
  String get agentVisitAppBarSubtitle => _t('agentVisitAppBarSubtitle');
  String get agentVisitUpcoming => _t('agentVisitUpcoming');
  String get agentVisitPast => _t('agentVisitPast');
  String get agentVisitEmptyTitle => _t('agentVisitEmptyTitle');
  String get agentVisitEmptyHint => _t('agentVisitEmptyHint');
  String get agentVisitUnknownLead => _t('agentVisitUnknownLead');
  String agentVisitWhen(String date) =>
      _t('agentVisitWhen').replaceFirst('{d}', date);
  String get agentVisitSendPin => _t('agentVisitSendPin');
  String get agentVisitOutcome => _t('agentVisitOutcome');
  String get agentVisitStart => _t('agentVisitStart');
  String get agentVisitDetails => _t('agentVisitDetails');
  String get agentVisitOutcomeTitle => _t('agentVisitOutcomeTitle');
  String get agentVisitSaveOutcome => _t('agentVisitSaveOutcome');
  String get agentVisitOutcomeSaved => _t('agentVisitOutcomeSaved');
  String agentVisitFailed(String error) =>
      _t('agentVisitFailed').replaceFirst('{e}', error);
  String agentVisitPinReady(String url) =>
      _t('agentVisitPinReady').replaceFirst('{url}', url);
  String get agentVisitPinSent => _t('agentVisitPinSent');
  String agentVisitSendPinFailed(String error) =>
      _t('agentVisitSendPinFailed').replaceFirst('{e}', error);
  String get agentVisitLoadFailed => _t('agentVisitLoadFailed');
  String get agentVisitFallbackName => _t('agentVisitFallbackName');

  // Agent portal - field collections page
  String get agentCollLoadFailed => _t('agentCollLoadFailed');
  String get agentCollTitle => _t('agentCollTitle');
  String get agentCollNew => _t('agentCollNew');
  String get agentCollRecordTitle => _t('agentCollRecordTitle');
  String get agentCollCustomerName => _t('agentCollCustomerName');
  String get agentCollCustomerPhone => _t('agentCollCustomerPhone');
  String get agentCollAmount => _t('agentCollAmount');
  String get agentCollModeCash => _t('agentCollModeCash');
  String get agentCollModeCheque => _t('agentCollModeCheque');
  String get agentCollModeDd => _t('agentCollModeDd');
  String get agentCollChequeNumber => _t('agentCollChequeNumber');
  String get agentCollRemarks => _t('agentCollRemarks');
  String get agentCollNameAmountRequired => _t('agentCollNameAmountRequired');
  String get agentCollLogged => _t('agentCollLogged');
  String get agentCollRejected => _t('agentCollRejected');
  String get agentCollLogAction => _t('agentCollLogAction');
  String get agentCollToday => _t('agentCollToday');
  String get agentCollPendingAudit => _t('agentCollPendingAudit');
  String get agentCollRecent => _t('agentCollRecent');
  String get agentCollEmptyTitle => _t('agentCollEmptyTitle');
  String get agentCollEmptyHint => _t('agentCollEmptyHint');
  String agentCollPhone(String phone) =>
      _t('agentCollPhone').replaceFirst('{p}', phone);
  String agentCollReceipt(String receipt) =>
      _t('agentCollReceipt').replaceFirst('{r}', receipt);

  // Agent portal - follow-ups page
  String get agentFuSubtitle => _t('agentFuSubtitle');
  String get agentFuAppBarSubtitle => _t('agentFuAppBarSubtitle');
  String get agentFuDueToday => _t('agentFuDueToday');
  String get agentFuEmptyTitle => _t('agentFuEmptyTitle');
  String get agentFuEmptyHint => _t('agentFuEmptyHint');
  String get agentFuLeadFallback => _t('agentFuLeadFallback');
  String agentFuScheduled(String date) =>
      _t('agentFuScheduled').replaceFirst('{d}', date);
  String get agentFuViewLead => _t('agentFuViewLead');
  String get agentFuMarkDone => _t('agentFuMarkDone');
  String get agentFuInvalidId => _t('agentFuInvalidId');
  String agentFuMarkedDone(String name) =>
      _t('agentFuMarkedDone').replaceFirst('{n}', name);
  String agentFuMarkDoneFailed(String error) =>
      _t('agentFuMarkDoneFailed').replaceFirst('{e}', error);
  String get agentFuRescheduleHelp => _t('agentFuRescheduleHelp');
  String get agentFuTimeHelp => _t('agentFuTimeHelp');
  String agentFuRescheduled(String when) =>
      _t('agentFuRescheduled').replaceFirst('{d}', when);
  String agentFuRescheduleFailed(String error) =>
      _t('agentFuRescheduleFailed').replaceFirst('{e}', error);

  // Agent portal - lead detail page
  String get agentLeadDetailTitle => _t('agentLeadDetailTitle');
  String agentLeadLoadFailedWith(String error) =>
      _t('agentLeadLoadFailedWith').replaceFirst('{e}', error);
  String get agentLeadNotFound => _t('agentLeadNotFound');
  String get agentLeadLocationInterest => _t('agentLeadLocationInterest');
  String get agentLeadPropertyInterest => _t('agentLeadPropertyInterest');
  String get agentLeadScore => _t('agentLeadScore');
  String get agentLeadAssignedTo => _t('agentLeadAssignedTo');
  String get agentLeadNextFollowUp => _t('agentLeadNextFollowUp');
  String get agentLeadCreated => _t('agentLeadCreated');

  // Agent portal - my team page
  String get agentTeamMembersTitle => _t('agentTeamMembersTitle');
  String get agentTeamMembersSubtitle => _t('agentTeamMembersSubtitle');
  String get agentTeamAppBarSubtitle => _t('agentTeamAppBarSubtitle');
  String get agentTeamEmptyTitle => _t('agentTeamEmptyTitle');
  String get agentTeamEmptyHint => _t('agentTeamEmptyHint');

  // Agent portal - properties page
  String get agentPropTitle => _t('agentPropTitle');
  String get agentPropListings => _t('agentPropListings');
  String get agentPropSubtitle => _t('agentPropSubtitle');
  String get agentPropEmptyTitle => _t('agentPropEmptyTitle');
  String get agentPropEmptyHint => _t('agentPropEmptyHint');
  String get agentPropNoDetailsPage => _t('agentPropNoDetailsPage');
  String get agentPropEditViaWeb => _t('agentPropEditViaWeb');

  // Agent portal - analytics page
  String get agentAnalyticsSubtitle => _t('agentAnalyticsSubtitle');
  String get agentAnalyticsFunnelTitle => _t('agentAnalyticsFunnelTitle');
  String get agentAnalyticsFunnelSubtitle =>
      _t('agentAnalyticsFunnelSubtitle');
  String get agentAnalyticsSourceTitle => _t('agentAnalyticsSourceTitle');
  String get agentAnalyticsSourceSubtitle =>
      _t('agentAnalyticsSourceSubtitle');
  String get agentAnalyticsMonthlyTitle => _t('agentAnalyticsMonthlyTitle');
  String get agentAnalyticsMonthlySubtitle =>
      _t('agentAnalyticsMonthlySubtitle');
  String get agentAnalyticsConverted => _t('agentAnalyticsConverted');
  String get agentAnalyticsConvRate => _t('agentAnalyticsConvRate');
  String get agentAnalyticsAvgDeal => _t('agentAnalyticsAvgDeal');
  String get agentAnalyticsStageNew => _t('agentAnalyticsStageNew');
  String get agentAnalyticsStageContacted =>
      _t('agentAnalyticsStageContacted');
  String get agentAnalyticsStageQualified =>
      _t('agentAnalyticsStageQualified');
  String get agentAnalyticsStageProposal => _t('agentAnalyticsStageProposal');
  String get agentAnalyticsStageWon => _t('agentAnalyticsStageWon');
  String get agentAnalyticsSourceWebsite =>
      _t('agentAnalyticsSourceWebsite');
  String get agentAnalyticsSourceReferral =>
      _t('agentAnalyticsSourceReferral');
  String get agentAnalyticsSourceSocial => _t('agentAnalyticsSourceSocial');
  String get agentAnalyticsSourceWalkIn =>
      _t('agentAnalyticsSourceWalkIn');
  String get agentAnalyticsSourceColdCall =>
      _t('agentAnalyticsSourceColdCall');
  String get agentAnalyticsSourceEvent => _t('agentAnalyticsSourceEvent');
  String get agentAnalyticsTrendTitle => _t('agentAnalyticsTrendTitle');
  String agentAnalyticsLeadsCount(int n) =>
      _t('agentAnalyticsLeadsCount').replaceFirst('{n}', '$n');
  String get agentAnalyticsLoadFailed => _t('agentAnalyticsLoadFailed');

  // Agent portal - rank progress page
  String get agentRankLadderTitle => _t('agentRankLadderTitle');
  String get agentRankLadderSubtitle => _t('agentRankLadderSubtitle');
  String get agentRankSubtitle => _t('agentRankSubtitle');
  String get agentRankMoreGbv => _t('agentRankMoreGbv');
  String get agentRankViewTeam => _t('agentRankViewTeam');
  String get agentRankGrowNetwork => _t('agentRankGrowNetwork');
  String agentRankEarned(String amt) =>
      _t('agentRankEarned').replaceFirst('{amt}', amt);
  String agentRankTarget(String amt) =>
      _t('agentRankTarget').replaceFirst('{amt}', amt);

  // Agent portal - salary page
  String get agentSalaryTitle => _t('agentSalaryTitle');
  String get agentSalaryCommissionOnly => _t('agentSalaryCommissionOnly');
  String get agentSalaryActiveStructure => _t('agentSalaryActiveStructure');
  String get agentSalaryBasic => _t('agentSalaryBasic');
  String get agentSalaryHra => _t('agentSalaryHra');
  String get agentSalaryTaDa => _t('agentSalaryTaDa');
  String get agentSalaryOtherAllowance => _t('agentSalaryOtherAllowance');
  String get agentSalaryIncentive => _t('agentSalaryIncentive');
  String get agentSalaryEffectiveFrom => _t('agentSalaryEffectiveFrom');
  String get agentSalaryThisMonthPayroll =>
      _t('agentSalaryThisMonthPayroll');
  String get agentSalaryFixedGross => _t('agentSalaryFixedGross');
  String get agentSalaryPlotsSold => _t('agentSalaryPlotsSold');
  String get agentSalarySaleIncentive => _t('agentSalarySaleIncentive');
  String get agentSalaryTdsDeducted => _t('agentSalaryTdsDeducted');
  String get agentSalaryNetPayable => _t('agentSalaryNetPayable');

  // Agent portal - lead kanban page
  /// Localized kanban stage caption. The API stage value stays English.
  String kanbanStageLabel(String key) {
    switch (key) {
      case 'new':
        return _t('kanbanStageNew');
      case 'contacted':
        return _t('kanbanStageContacted');
      case 'qualified':
        return _t('kanbanStageQualified');
      case 'viewing':
        return _t('kanbanStageViewing');
      case 'negotiation':
        return _t('kanbanStageNegotiation');
      case 'converted':
        return _t('kanbanStageWon');
      default:
        return key;
    }
  }

  String kanbanLeadCount(int n) => _t(
    n == 1 ? 'kanbanLeadCountOne' : 'kanbanLeadCountMany',
  ).replaceFirst('{n}', '$n');
  String get kanbanEmptyTitle => _t('kanbanEmptyTitle');
  String get kanbanEmptyHint => _t('kanbanEmptyHint');
  String get kanbanDragToReorder => _t('kanbanDragToReorder');
  String get kanbanEditLead => _t('kanbanEditLead');
  String get kanbanCallLead => _t('kanbanCallLead');
  String get kanbanSendMessage => _t('kanbanSendMessage');
  String get kanbanAdvanceStage => _t('kanbanAdvanceStage');
  String get kanbanMarkAsLost => _t('kanbanMarkAsLost');
  String get kanbanAlreadyFinalStage => _t('kanbanAlreadyFinalStage');
  String get kanbanAdvanceTitle => _t('kanbanAdvanceTitle');
  String kanbanMoveConfirm(String name, String from, String to) =>
      _t('kanbanMoveConfirm')
          .replaceFirst('{name}', name)
          .replaceFirst('{from}', from)
          .replaceFirst('{to}', to);
  String get kanbanAdvance => _t('kanbanAdvance');
  String kanbanAdvancedTo(String stage) =>
      _t('kanbanAdvancedTo').replaceFirst('{stage}', stage);
  String get kanbanNoPhone => _t('kanbanNoPhone');
  String get kanbanMarkLostTitle => _t('kanbanMarkLostTitle');
  String kanbanMarkLostBody(String name) =>
      _t('kanbanMarkLostBody').replaceFirst('{name}', name);
  String get kanbanMarkLost => _t('kanbanMarkLost');
  String get kanbanLeadMarkedLost => _t('kanbanLeadMarkedLost');
  String kanbanFailed(String e) =>
      _t('kanbanFailed').replaceFirst('{e}', e);
  String get kanbanFieldName => _t('kanbanFieldName');
  String get kanbanFieldPhone => _t('kanbanFieldPhone');
  String get kanbanFieldEmail => _t('kanbanFieldEmail');
  String get kanbanFieldSource => _t('kanbanFieldSource');
  String get kanbanFieldInterest => _t('kanbanFieldInterest');
  String get kanbanFieldLocation => _t('kanbanFieldLocation');
  String get kanbanFieldAddress => _t('kanbanFieldAddress');
  String get kanbanFieldBudgetMin => _t('kanbanFieldBudgetMin');
  String get kanbanFieldBudgetMax => _t('kanbanFieldBudgetMax');
  String get kanbanNameRequired => _t('kanbanNameRequired');
  String get kanbanValidPhone => _t('kanbanValidPhone');
  String get kanbanValidEmail => _t('kanbanValidEmail');
  String get kanbanSaving => _t('kanbanSaving');
  String get kanbanSaveChanges => _t('kanbanSaveChanges');
  String get kanbanLeadUpdated => _t('kanbanLeadUpdated');
  String get kanbanSavedOnDevice => _t('kanbanSavedOnDevice');
  String kanbanCouldNotSave(String e) =>
      _t('kanbanCouldNotSave').replaceFirst('{e}', e);
  String kanbanUpTo(String amount) =>
      _t('kanbanUpTo').replaceFirst('{amount}', amount);

  // Cash drawer & safe closing
  String get cashDrawerTitle => _t('cashDrawerTitle');
  String get cashDrawerSystemExpected => _t('cashDrawerSystemExpected');
  String get cashDrawerRegisterClosed => _t('cashDrawerRegisterClosed');
  String get cashDrawerRegisterOpen => _t('cashDrawerRegisterOpen');
  String cashDrawerOpeningCash(String amount) =>
      _t('cashDrawerOpeningCash').replaceFirst('{amount}', amount);
  String cashDrawerTodayReceipts(String amount) =>
      _t('cashDrawerTodayReceipts').replaceFirst('{amount}', amount);
  String get cashDrawerPhysicalCount => _t('cashDrawerPhysicalCount');
  String get cashDrawerCoinsTotal => _t('cashDrawerCoinsTotal');
  String cashDrawerDenomLabel(String denom) =>
      _t('cashDrawerDenomLabel').replaceFirst('{d}', denom);
  String get cashDrawerCountedCash => _t('cashDrawerCountedCash');
  String get cashDrawerDiscrepancy => _t('cashDrawerDiscrepancy');
  String get cashDrawerBankDeposit => _t('cashDrawerBankDeposit');
  String get cashDrawerClosingNotes => _t('cashDrawerClosingNotes');
  String get cashDrawerFreezing => _t('cashDrawerFreezing');
  String get cashDrawerFreezeClose => _t('cashDrawerFreezeClose');
  String get cashDrawerClosingRecorded => _t('cashDrawerClosingRecorded');
  String get cashDrawerClosingRejected => _t('cashDrawerClosingRejected');

  // Commission approvals (agent earnings)
  String get commissionTitle => _t('commissionTitle');
  String get commissionTabIncentives => _t('commissionTabIncentives');
  String get commissionReferrals => _t('commissionReferrals');
  String get commissionEarningsBreakdown => _t('commissionEarningsBreakdown');
  String get commissionPendingBalance => _t('commissionPendingBalance');
  String get commissionActivity => _t('commissionActivity');
  String get commissionNoCommissionsHint => _t('commissionNoCommissionsHint');
  String get commissionNoPayoutsYet => _t('commissionNoPayoutsYet');
  String get commissionPayoutHistoryHint => _t('commissionPayoutHistoryHint');
  String commissionPayoutHash(String id) =>
      _t('commissionPayoutHash').replaceFirst('{id}', id);
  String commissionRequested(String date) =>
      _t('commissionRequested').replaceFirst('{date}', date);
  String get commissionNoIncentivesYet => _t('commissionNoIncentivesYet');
  String get commissionIncentivesHint => _t('commissionIncentivesHint');

  // Lead create
  String get leadCreateNameLabel => _t('leadCreateNameLabel');
  String get leadCreateNameHint => _t('leadCreateNameHint');
  String get leadCreatePhoneHint => _t('leadCreatePhoneHint');
  String get leadCreatePhoneRequired => _t('leadCreatePhoneRequired');
  String get leadCreatePhoneInvalid => _t('leadCreatePhoneInvalid');
  String get leadCreateEmailOptional => _t('leadCreateEmailOptional');
  String get leadCreateFromPhotoTooltip => _t('leadCreateFromPhotoTooltip');
  String get leadCreateHeader => _t('leadCreateHeader');
  String get leadCreateSourceLabel => _t('leadCreateSourceLabel');
  String get leadCreateInterestedIn => _t('leadCreateInterestedIn');
  String get leadCreateNotesOptional => _t('leadCreateNotesOptional');
  String get leadCreateNotesHint => _t('leadCreateNotesHint');
  String leadCreateSuccess(String n) =>
      _t('leadCreateSuccess').replaceFirst('{n}', n);
  String get leadCreateFailed => _t('leadCreateFailed');
  String leadCreateFromPhotoSuccess(String id) =>
      _t('leadCreateFromPhotoSuccess').replaceFirst('{id}', id);
  String get leadCreateFromPhotoFailed => _t('leadCreateFromPhotoFailed');
  String leadCreateFromPhotoError(String e) =>
      _t('leadCreateFromPhotoError').replaceFirst('{e}', e);

  // Employee dashboard
  String get greetingMorning => _t('greetingMorning');
  String get greetingAfternoon => _t('greetingAfternoon');
  String get greetingEvening => _t('greetingEvening');
  String get employeeLabel => _t('employeeLabel');
  String get employeeDashLoadFailed => _t('employeeDashLoadFailed');
  String get employeeDashCheckedInToday => _t('employeeDashCheckedInToday');
  String employeeDashCheckedInWithHours(String h) =>
      _t('employeeDashCheckedInWithHours').replaceFirst('{h}', h);
  String get employeeDashNotCheckedInYet => _t('employeeDashNotCheckedInYet');
  String get checkInLabel => _t('checkInLabel');
  String get checkOutLabel => _t('checkOutLabel');
  String get employeeDashTasksPending => _t('employeeDashTasksPending');
  String get employeeDashOverdue => _t('employeeDashOverdue');
  String get employeeDashStatusIn => _t('employeeDashStatusIn');
  String get employeeDashStatusOut => _t('employeeDashStatusOut');
  String get employeeDashHours => _t('employeeDashHours');
  String get employeeDashAttendance => _t('employeeDashAttendance');
  String get employeeDashAnnouncements => _t('employeeDashAnnouncements');
  String get employeeDashYourWork => _t('employeeDashYourWork');
  String get employeeDashDayComplete => _t('employeeDashDayComplete');
  String get employeeDashClockedIn => _t('employeeDashClockedIn');
  String get employeeDashNotCheckedIn => _t('employeeDashNotCheckedIn');
  String employeeDashPunchIn(String t) =>
      _t('employeeDashPunchIn').replaceFirst('{t}', t);
  String employeeDashPunchOut(String t) =>
      _t('employeeDashPunchOut').replaceFirst('{t}', t);
  String employeeDashHoursWorked(String h) =>
      _t('employeeDashHoursWorked').replaceFirst('{h}', h);
  String get employeeDashMyTasks => _t('employeeDashMyTasks');
  String get employeeDashQuickSend => _t('employeeDashQuickSend');
  String get employeeDashAlerts => _t('employeeDashAlerts');
  String get employeeDashSelfService => _t('employeeDashSelfService');
  String get employeeDashSelfServiceSubtitle =>
      _t('employeeDashSelfServiceSubtitle');
  String get employeeDashNoRecentAnnouncements =>
      _t('employeeDashNoRecentAnnouncements');
  String get loadingEllipsis => _t('loadingEllipsis');

  // Employee tasks
  String get employeeTasksLoadFailed => _t('employeeTasksLoadFailed');
  String employeeTasksLoadFailedWith(String e) =>
      _t('employeeTasksLoadFailedWith').replaceFirst('{e}', e);
  String employeeTasksMarked(String status) =>
      _t('employeeTasksMarked').replaceFirst('{status}', status);
  String get employeeTasksUpdateFailed => _t('employeeTasksUpdateFailed');
  String employeeTasksUpdateFailedWith(String e) =>
      _t('employeeTasksUpdateFailedWith').replaceFirst('{e}', e);
  String get employeeTasksNoTasksAssigned =>
      _t('employeeTasksNoTasksAssigned');
  String get employeeTasksNonePending => _t('employeeTasksNonePending');
  String get employeeTasksNoneCompleted => _t('employeeTasksNoneCompleted');
  String get employeeTasksUntitled => _t('employeeTasksUntitled');

  // Employee CRM page
  String get crmTitle => _t('crmTitle');
  String get crmSubtitle => _t('crmSubtitle');
  String get crmTotalAssigned => _t('crmTotalAssigned');
  String get crmCompletedToday => _t('crmCompletedToday');
  String crmLeadsTab(int n) => _t('crmLeadsTab').replaceFirst('{n}', '$n');
  String crmTasksTab(int n) => _t('crmTasksTab').replaceFirst('{n}', '$n');
  String get crmSearchLeadsHint => _t('crmSearchLeadsHint');
  String get noLeadsAssigned => _t('noLeadsAssigned');
  String get crmLeadsWillAppear => _t('crmLeadsWillAppear');
  String crmFollowupDate(String d) =>
      _t('crmFollowupDate').replaceFirst('{d}', d);
  String get crmTasksAllDone => _t('crmTasksAllDone');
  String get crmCreateFollowupsHint => _t('crmCreateFollowupsHint');
  String get crmMarkComplete => _t('crmMarkComplete');
  String get crmOverdueTag => _t('crmOverdueTag');
  String get crmTaskMarkedComplete => _t('crmTaskMarkedComplete');
  String get crmAddNote => _t('crmAddNote');
  String leadLine(String name) => _t('leadLine').replaceFirst('{name}', name);
  String get crmPleaseEnterNote => _t('crmPleaseEnterNote');
  String get crmNoteAdded => _t('crmNoteAdded');
  String get crmSaveNote => _t('crmSaveNote');
  String get crmTypeLabel => _t('crmTypeLabel');
  String get crmDueLabel => _t('crmDueLabel');
  String get crmCompletionNotes => _t('crmCompletionNotes');
  String get crmAddNotesOptional => _t('crmAddNotesOptional');
  String get crmMarkAsComplete => _t('crmMarkAsComplete');
  String get crmTaskCompleted => _t('crmTaskCompleted');
  String get crmNoInteractions => _t('crmNoInteractions');
  String get crmTomorrow => _t('crmTomorrow');
  String crmMinutesAgo(int n) => _t('crmMinutesAgo').replaceFirst('{n}', '$n');
  String crmHoursAgo(int n) => _t('crmHoursAgo').replaceFirst('{n}', '$n');
  String crmDaysAgo(int n) => _t('crmDaysAgo').replaceFirst('{n}', '$n');
  String get crmSmsAction => _t('crmSmsAction');
  String get crmNoteAction => _t('crmNoteAction');

  // Employee profile page
  String get empProfileEditProfile => _t('empProfileEditProfile');
  String get empProfileAttendanceHistory => _t('empProfileAttendanceHistory');
  String get empProfilePayslips => _t('empProfilePayslips');
  String get empProfileHelpSupport => _t('empProfileHelpSupport');

  // Team attendance page
  String get teamAttLoadError => _t('teamAttLoadError');
  String get teamAttPreviousDay => _t('teamAttPreviousDay');
  String get teamAttNextDay => _t('teamAttNextDay');
  String get teamAttPresent => _t('teamAttPresent');
  String get teamAttAbsent => _t('teamAttAbsent');
  String get teamAttNoMembers => _t('teamAttNoMembers');
  String teamAttInOut(String inAt, String outAt) => _t('teamAttInOut')
      .replaceFirst('{in}', inAt)
      .replaceFirst('{out}', outAt);
  String get teamAttNotCheckedIn => _t('teamAttNotCheckedIn');

  // Telecaller dashboard page
  String get teleDashboardTitle => _t('teleDashboardTitle');
  String get teleAutoDialer => _t('teleAutoDialer');
  String get teleNavReport => _t('teleNavReport');
  String get teleSiteVisitsTitle => _t('teleSiteVisitsTitle');
  String get teleSiteVisitsSubtitle => _t('teleSiteVisitsSubtitle');
  String get teleWelcomeBack => _t('teleWelcomeBack');
  String get teleRoleLabel => _t('teleRoleLabel');
  String get teleTodaysProgress => _t('teleTodaysProgress');
  String teleCallsCompleted(int done, int target) => _t('teleCallsCompleted')
      .replaceFirst('{done}', '$done')
      .replaceFirst('{target}', '$target');
  String get teleConnected => _t('teleConnected');
  String get teleValidLeads => _t('teleValidLeads');
  String get telePriorityLeads => _t('telePriorityLeads');
  String get teleNoPriorityLeads => _t('teleNoPriorityLeads');
  String get teleClaimablePool => _t('teleClaimablePool');
  String get telePoolHint => _t('telePoolHint');
  String get telePoolUnavailable => _t('telePoolUnavailable');
  String get teleNoUnassignedLeads => _t('teleNoUnassignedLeads');
  String get teleClaimAction => _t('teleClaimAction');
  String get teleLeadClaimed => _t('teleLeadClaimed');
  String get teleClaimFailed => _t('teleClaimFailed');
  String teleClaimFailedWith(String e) =>
      _t('teleClaimFailedWith').replaceFirst('{e}', e);
  String get teleReleaseLeadTitle => _t('teleReleaseLeadTitle');
  String teleReleaseConfirm(String name) =>
      _t('teleReleaseConfirm').replaceFirst('{name}', name);
  String get teleThisLead => _t('teleThisLead');
  String get teleReleaseAction => _t('teleReleaseAction');
  String get teleLeadReleased => _t('teleLeadReleased');
  String get teleReleaseFailed => _t('teleReleaseFailed');
  String teleReleaseFailedWith(String e) =>
      _t('teleReleaseFailedWith').replaceFirst('{e}', e);
  String get teleCallLeadTooltip => _t('teleCallLeadTooltip');
  String get teleReleaseToPoolTooltip => _t('teleReleaseToPoolTooltip');
  String get teleStopCalling => _t('teleStopCalling');
  String get teleStartCalling => _t('teleStartCalling');
  String get teleSubmitReport => _t('teleSubmitReport');
  String get teleDailyReport => _t('teleDailyReport');
  String get teleTotalCallsMade => _t('teleTotalCallsMade');
  String get teleConnectedCalls => _t('teleConnectedCalls');
  String get teleValidLeadsGenerated => _t('teleValidLeadsGenerated');
  String get teleSiteVisitsScheduled => _t('teleSiteVisitsScheduled');
  String get teleMonthlyTotalCalls => _t('teleMonthlyTotalCalls');
  String get teleReportSubmitted => _t('teleReportSubmitted');
  String get teleReportNotSaved => _t('teleReportNotSaved');
  String teleReportSubmitFailed(String e) =>
      _t('teleReportSubmitFailed').replaceFirst('{e}', e);
  String get teleThisMonthEarnings => _t('teleThisMonthEarnings');
  String get teleEarningsSummary => _t('teleEarningsSummary');
  String get teleTotalEarned => _t('teleTotalEarned');
  String get telePendingPayout => _t('telePendingPayout');
  String get teleNoPhone => _t('teleNoPhone');
  String get teleCannotOpenDialer => _t('teleCannotOpenDialer');
  String get teleWhatsAppNotInstalled => _t('teleWhatsAppNotInstalled');
  String teleWhatsAppGreeting(String name) =>
      _t('teleWhatsAppGreeting').replaceFirst('{name}', name);
  String get teleWhatsAppGreetingNoName => _t('teleWhatsAppGreetingNoName');
  String get teleWhatsAppInterestMessage => _t('teleWhatsAppInterestMessage');
  String get teleCallOutcomeTitle => _t('teleCallOutcomeTitle');
  String get teleOutcomeInterested => _t('teleOutcomeInterested');
  String get teleOutcomeNotInterested => _t('teleOutcomeNotInterested');
  String get teleOutcomeNotAnswered => _t('teleOutcomeNotAnswered');
  String get teleOutcomeBusy => _t('teleOutcomeBusy');
  String get teleOutcomeCallLater => _t('teleOutcomeCallLater');
  String get teleOutcomeWrongNumber => _t('teleOutcomeWrongNumber');
  String get teleOutcomeSwitchedOff => _t('teleOutcomeSwitchedOff');
  String teleCallLogged(String label) =>
      _t('teleCallLogged').replaceFirst('{label}', label);
  String get teleFailedToLogCall => _t('teleFailedToLogCall');
  String teleFailedToLogCallWith(String e) =>
      _t('teleFailedToLogCallWith').replaceFirst('{e}', e);
  String get teleTransferAction => _t('teleTransferAction');
  String get teleTransferSent => _t('teleTransferSent');
  String get teleTransferFailed => _t('teleTransferFailed');
  String teleTransferFailedWith(String e) =>
      _t('teleTransferFailedWith').replaceFirst('{e}', e);
  String get teleCallingSessionEnded => _t('teleCallingSessionEnded');
  String get teleNoLeadsToCall => _t('teleNoLeadsToCall');
  String teleCallingSessionStarted(int n) =>
      _t('teleCallingSessionStarted').replaceFirst('{n}', '$n');

  // Voice call page
  String get voiceTitle => _t('voiceTitle');
  String get voiceReplay => _t('voiceReplay');
  String get voiceStopListening => _t('voiceStopListening');
  String get voiceStartVoiceInput => _t('voiceStartVoiceInput');

  // Employee leave page
  String get empLeaveLoadError => _t('empLeaveLoadError');
  String get empLeaveSelectType => _t('empLeaveSelectType');
  String get empLeaveSubmitted => _t('empLeaveSubmitted');
  String get empLeaveSubmitFailed => _t('empLeaveSubmitFailed');
  String get empLeaveApply => _t('empLeaveApply');
  String get empLeaveTypeLabel => _t('empLeaveTypeLabel');
  String empLeaveTypeOption(String name, String days) =>
      _t('empLeaveTypeOption')
          .replaceFirst('{name}', name)
          .replaceFirst('{days}', days);
  String get empLeaveFromDate => _t('empLeaveFromDate');
  String get empLeaveToDate => _t('empLeaveToDate');
  String get empLeaveReasonRequired => _t('empLeaveReasonRequired');
  String get empLeaveEmergencyContact => _t('empLeaveEmergencyContact');
  String get empLeaveBalances => _t('empLeaveBalances');
  String get empLeaveNoBalances => _t('empLeaveNoBalances');
  String empLeaveDaysCount(String n) =>
      _t('empLeaveDaysCount').replaceFirst('{n}', n);
  String empLeaveOfAllocated(String n) =>
      _t('empLeaveOfAllocated').replaceFirst('{n}', n);
  String get empLeaveHistoryTitle => _t('empLeaveHistoryTitle');
  String get empLeaveNoHistory => _t('empLeaveNoHistory');
  String get empLeaveTypeFallback => _t('empLeaveTypeFallback');

  // Employee payslips page
  String get empPayslipLoadError => _t('empPayslipLoadError');
  String get empPayslipFallback => _t('empPayslipFallback');
  String empPayslipShareSubject(String month) =>
      _t('empPayslipShareSubject').replaceFirst('{month}', month);
  String empPayslipShareText(String month) =>
      _t('empPayslipShareText').replaceFirst('{month}', month);
  String get empPayslipDownloadFailed => _t('empPayslipDownloadFailed');
  String get empPayslipEmptyTitle => _t('empPayslipEmptyTitle');
  String get empPayslipEmptyHint => _t('empPayslipEmptyHint');
  String empPayslipNet(String amount) =>
      _t('empPayslipNet').replaceFirst('{amount}', amount);
  String empPayslipPaid(String date) =>
      _t('empPayslipPaid').replaceFirst('{date}', date);
  String get empPayslipDownloadPdf => _t('empPayslipDownloadPdf');

  // Employee reimbursements page
  String get empReimbLoadError => _t('empReimbLoadError');
  String get empReimbSubmitted => _t('empReimbSubmitted');
  String get empReimbSubmitFailed => _t('empReimbSubmitFailed');
  String get empReimbNewClaim => _t('empReimbNewClaim');
  String get empReimbClaimType => _t('empReimbClaimType');
  String get empReimbAmount => _t('empReimbAmount');
  String get empReimbExpenseDate => _t('empReimbExpenseDate');
  String get empReimbAttachReceipt => _t('empReimbAttachReceipt');
  String get empReimbReceiptAttached => _t('empReimbReceiptAttached');
  String get empReimbSubmitClaim => _t('empReimbSubmitClaim');
  String get empReimbEmpty => _t('empReimbEmpty');
  String get empReimbClaimFallback => _t('empReimbClaimFallback');
  String get empReimbTypeMedical => _t('empReimbTypeMedical');
  String get empReimbTypeLta => _t('empReimbTypeLta');
  String get empReimbTypeFuel => _t('empReimbTypeFuel');
  String get empReimbTypePhone => _t('empReimbTypePhone');
  String get empReimbTypeInternet => _t('empReimbTypeInternet');
  String get empReimbTypeBooks => _t('empReimbTypeBooks');
  String get empReimbTypeTraining => _t('empReimbTypeTraining');

  // Employee site visits page
  String get empVisitLoadFailed => _t('empVisitLoadFailed');
  String empVisitLoadFailedWith(String e) =>
      _t('empVisitLoadFailedWith').replaceFirst('{e}', e);
  String get empVisitDateNotSet => _t('empVisitDateNotSet');
  String empVisitCannotCall(String phone) =>
      _t('empVisitCannotCall').replaceFirst('{phone}', phone);
  String get empVisitValuedVisitor => _t('empVisitValuedVisitor');
  String empVisitPlot(String p) =>
      _t('empVisitPlot').replaceFirst('{p}', p);
  String get empVisitTokenBooked => _t('empVisitTokenBooked');
  String get empVisitNotInterested => _t('empVisitNotInterested');
  String get empVisitRescheduled => _t('empVisitRescheduled');
  String get empVisitSubtitle => _t('empVisitSubtitle');
  String get empVisitEmptyTitle => _t('empVisitEmptyTitle');
  String get empVisitEmptyHint => _t('empVisitEmptyHint');

  // Bulk operations page
  String get bulkOpsTitle => _t('bulkOpsTitle');
  String get bulkOpsSelectAll => _t('bulkOpsSelectAll');
  String get bulkOpsDeselectAll => _t('bulkOpsDeselectAll');
  String get bulkOpsSearchHint => _t('bulkOpsSearchHint');
  String get bulkOpsTemplateHint => _t('bulkOpsTemplateHint');
  String get bulkOpsTemplateNone => _t('bulkOpsTemplateNone');
  String get bulkOpsSmsHint => _t('bulkOpsSmsHint');
  String get bulkOpsWhatsAppHint => _t('bulkOpsWhatsAppHint');
  String bulkOpsLeadsSelected(String n) =>
      _t('bulkOpsLeadsSelected').replaceFirst('{n}', n);
  String get bulkOpsClear => _t('bulkOpsClear');
  String get bulkOpsNoLeads => _t('bulkOpsNoLeads');
  String get bulkOpsUnknownLead => _t('bulkOpsUnknownLead');
  String get bulkOpsSelectLeadsFirst => _t('bulkOpsSelectLeadsFirst');
  String bulkOpsCallCount(String n) =>
      _t('bulkOpsCallCount').replaceFirst('{n}', n);
  String bulkOpsSendSmsCount(String n) =>
      _t('bulkOpsSendSmsCount').replaceFirst('{n}', n);
  String bulkOpsSendWhatsAppCount(String n) =>
      _t('bulkOpsSendWhatsAppCount').replaceFirst('{n}', n);
  String get bulkOpsSelectAtLeastOne => _t('bulkOpsSelectAtLeastOne');
  String get bulkOpsEnterMessage => _t('bulkOpsEnterMessage');
  String bulkOpsError(String e) =>
      _t('bulkOpsError').replaceFirst('{e}', e);
  String bulkOpsLeadsDialing(String n) =>
      _t('bulkOpsLeadsDialing').replaceFirst('{n}', n);
  String bulkOpsLeadsSmsSent(String n) =>
      _t('bulkOpsLeadsSmsSent').replaceFirst('{n}', n);
  String bulkOpsLeadsWhatsAppSent(String n) =>
      _t('bulkOpsLeadsWhatsAppSent').replaceFirst('{n}', n);

  // Common info pages: about / blog / careers / projects / team
  String get aboutUsTitle => _t('aboutUsTitle');
  String get aboutTaglineFallback => _t('aboutTaglineFallback');
  String get familiesLabel => _t('familiesLabel');
  String get projectsLink => _t('projectsLink');
  String get careersTitle => _t('careersTitle');
  String get contactLink => _t('contactLink');
  String get reviewsLink => _t('reviewsLink');
  String get ourMission => _t('ourMission');
  String get aboutMissionFallback => _t('aboutMissionFallback');
  String get ourTeam => _t('ourTeam');
  String get ourValues => _t('ourValues');
  String get valueTrustTitle => _t('valueTrustTitle');
  String get valueTrustDesc => _t('valueTrustDesc');
  String get valueQualityTitle => _t('valueQualityTitle');
  String get valueQualityDesc => _t('valueQualityDesc');
  String get valueTimelyTitle => _t('valueTimelyTitle');
  String get valueTimelyDesc => _t('valueTimelyDesc');
  String get valueCustomerTitle => _t('valueCustomerTitle');
  String get valueCustomerDesc => _t('valueCustomerDesc');

  String get blogTitle => _t('blogTitle');
  String get blogEmptyTitle => _t('blogEmptyTitle');
  String get blogWriteCta => _t('blogWriteCta');
  String get blogDialogTitle => _t('blogDialogTitle');
  String get blogDialogHint => _t('blogDialogHint');
  String get blogTitleField => _t('blogTitleField');
  String get blogExcerptField => _t('blogExcerptField');
  String get blogContentField => _t('blogContentField');
  String get blogCategoryField => _t('blogCategoryField');
  String get blogMissingFields => _t('blogMissingFields');
  String get blogSubmitReview => _t('blogSubmitReview');
  String get blogSubmitSuccess => _t('blogSubmitSuccess');
  String get blogSubmitFailed => _t('blogSubmitFailed');
  String blogSubmitFailedWith(String e) =>
      _t('blogSubmitFailedWith').replaceFirst('{e}', e);
  String blogMinRead(String minutes) =>
      _t('blogMinRead').replaceFirst('{n}', minutes);
  String get noImage => _t('noImage');

  String get careersNoOpenings => _t('careersNoOpenings');
  String get careersJoinTeam => _t('careersJoinTeam');
  String get careersJoinTeamSubtitle => _t('careersJoinTeamSubtitle');
  String careersOpenPositions(int n) =>
      _t('careersOpenPositions').replaceFirst('{n}', '$n');
  String careersOpeningsChip(String n) =>
      _t('careersOpeningsChip').replaceFirst('{n}', n);
  String careersPostedOn(String d) =>
      _t('careersPostedOn').replaceFirst('{d}', d);

  String get projectsTitle => _t('projectsTitle');
  String get projectsSubtitle => _t('projectsSubtitle');
  String get projectsEmptyAll => _t('projectsEmptyAll');
  String projectsEmptyFiltered(String filter) =>
      _t('projectsEmptyFiltered').replaceFirst('{f}', filter);
  String get projectsViewPlots => _t('projectsViewPlots');
  String get projectsPartnerTitle => _t('projectsPartnerTitle');
  String get projectsPartnerSubtitle => _t('projectsPartnerSubtitle');
  String get projectsPartnerSnack => _t('projectsPartnerSnack');
  String get projectsSubmitProposal => _t('projectsSubmitProposal');
  String get projectsDetailsUnavailable => _t('projectsDetailsUnavailable');
  String get projectsPlotsUnavailable => _t('projectsPlotsUnavailable');
  String projectsSoldPercent(String pct) =>
      _t('projectsSoldPercent').replaceFirst('{n}', pct);
  String get residentialPlotsType => _t('residentialPlotsType');
  String get contactForPrice => _t('contactForPrice');
  String get comingSoonStatus => _t('comingSoonStatus');
  String get featuredLabel => _t('featuredLabel');
  String projectsPlotsFeature(String n) =>
      _t('projectsPlotsFeature').replaceFirst('{n}', n);
  String projectsAvailableFeature(String n) =>
      _t('projectsAvailableFeature').replaceFirst('{n}', n);

  String get teamTitle => _t('teamTitle');
  String get teamSubtitle => _t('teamSubtitle');
  String teamCoreMembers(int n) =>
      _t('teamCoreMembers').replaceFirst('{n}', '$n');
  String get teamEmptyHint => _t('teamEmptyHint');
  String get teamTapDetails => _t('teamTapDetails');
  String get teamJoinTitle => _t('teamJoinTitle');
  String get teamJoinSubtitle => _t('teamJoinSubtitle');
  String get teamViewPositions => _t('teamViewPositions');
  String get aboutSectionTitle => _t('aboutSectionTitle');
  String get teamSendEmail => _t('teamSendEmail');
  String get teamExpertise => _t('teamExpertise');

  // Inbox / chat
  String get chatInboxRefreshTooltip => _t('chatInboxRefreshTooltip');
  String get chatInboxStartHint => _t('chatInboxStartHint');
  String get chatUserFallback => _t('chatUserFallback');
  String get chatTimeNow => _t('chatTimeNow');
  String chatMinutesShort(int n) =>
      _t('chatMinutesShort').replaceFirst('{n}', '$n');
  String chatHoursShort(int n) =>
      _t('chatHoursShort').replaceFirst('{n}', '$n');
  String chatDaysShort(int n) =>
      _t('chatDaysShort').replaceFirst('{n}', '$n');
  String get chatYouLabel => _t('chatYouLabel');
  String chatSendFailed(String e) =>
      _t('chatSendFailed').replaceFirst('{e}', e);
  String get chatMessageHint => _t('chatMessageHint');
  String get chatSendSemantics => _t('chatSendSemantics');

  // Legal documents / e-sign
  String get legalDocsTitle => _t('legalDocsTitle');
  String get legalDocsLoadFailed => _t('legalDocsLoadFailed');
  String get legalDocsEmptyTitle => _t('legalDocsEmptyTitle');
  String get legalDocsEmptyHint => _t('legalDocsEmptyHint');
  String get legalDocsKycVerified => _t('legalDocsKycVerified');
  String get docStatusDraft => _t('docStatusDraft');
  String get docStatusFinal => _t('docStatusFinal');
  String get docStatusSigned => _t('docStatusSigned');
  String get docStatusExpired => _t('docStatusExpired');
  String get docStatusArchived => _t('docStatusArchived');
  String get eSignLoadHint => _t('eSignLoadHint');
  String get eSignUntitled => _t('eSignUntitled');
  String eSignTypeLine(String type) =>
      _t('eSignTypeLine').replaceFirst('{t}', type);
  String eSignCreatedLine(String date) =>
      _t('eSignCreatedLine').replaceFirst('{d}', date);
  String get eSignNowAction => _t('eSignNowAction');
  String get eSignDocumentFallback => _t('eSignDocumentFallback');
  String get eSignEmptyTitle => _t('eSignEmptyTitle');
  String get eSignEmptyHint => _t('eSignEmptyHint');
  String get eSignSearchHint => _t('eSignSearchHint');

  // Common document pages (gallery, document gallery, e-sign, legal previews)
  String get galleryTitle => _t('galleryTitle');
  String get galleryEmpty => _t('galleryEmpty');
  String plotsCount(String count) =>
      _t('plotsCount').replaceFirst('{n}', count);
  String colonyNumberFallback(String n) =>
      _t('colonyNumberFallback').replaceFirst('{n}', n);

  String get docGalleryTitle => _t('docGalleryTitle');
  String get docGallerySubtitle => _t('docGallerySubtitle');
  String issuedLabel(String d) => _t('issuedLabel').replaceFirst('{d}', d);
  String expiresLabel(String d) => _t('expiresLabel').replaceFirst('{d}', d);
  String get viewDocumentTooltip => _t('viewDocumentTooltip');
  String get noDocumentsAvailable => _t('noDocumentsAvailable');
  String get docFiltersAdjustHint => _t('docFiltersAdjustHint');
  String get docGalleryEmptyHint => _t('docGalleryEmptyHint');

  /// Chip caption for a document verification status. The API value is never
  /// rewritten; only the known captions are translated.
  String documentStatusLabel(String status) {
    switch (status) {
      case 'verified':
        return _t('verifiedShort');
      case 'pending':
        return _t('agreementsPageStatusPending');
      case 'rejected':
        return _t('agentDocsStatusRejected');
      case 'expired':
        return _t('docStatusExpired');
      default:
        return status.isEmpty
            ? status
            : status[0].toUpperCase() + status.substring(1);
    }
  }

  String documentWithId(String id) =>
      _t('documentWithId').replaceFirst('{id}', id);
  String get esignLoadFailed => _t('esignLoadFailed');
  String get esignContentUnavailable => _t('esignContentUnavailable');
  String get esignEnterNameToSign => _t('esignEnterNameToSign');
  String get esignSignedSuccess => _t('esignSignedSuccess');
  String documentIdLine(String id) =>
      _t('documentIdLine').replaceFirst('{id}', id);
  String get documentContentTitle => _t('documentContentTitle');
  String get signatureCaptureTitle => _t('signatureCaptureTitle');
  String get signatureInstruction => _t('signatureInstruction');
  String get enterYourSignature => _t('enterYourSignature');
  String get signatureHint => _t('signatureHint');
  String get signingInProgress => _t('signingInProgress');
  String get signDocumentAction => _t('signDocumentAction');
  String previousSignatureLine(String s) =>
      _t('previousSignatureLine').replaceFirst('{s}', s);
  String get clearAction => _t('clearAction');
  String get preparingAction => _t('preparingAction');
  String get anErrorOccurred => _t('anErrorOccurred');
  String couldNotPreparePdf(String e) =>
      _t('couldNotPreparePdf').replaceFirst('{e}', e);

  // Legal document detail / preview pages
  String get legalDocDetailsTitle => _t('legalDocDetailsTitle');
  String get docStatusCancelled => _t('docStatusCancelled');
  String get legalDocLoadError => _t('legalDocLoadError');
  String get documentNotFound => _t('documentNotFound');
  String get entityTypeLabel => _t('entityTypeLabel');
  String get entityLabel => _t('entityLabel');
  String get createdLabel => _t('createdLabel');
  String get detailsLabel => _t('detailsLabel');
  String get previewFullAction => _t('previewFullAction');
  String get contentPreviewTitle => _t('contentPreviewTitle');
  String get uploadsTitle => _t('uploadsTitle');
  String get uploadFallback => _t('uploadFallback');
  String get legalPreviewTitle => _t('legalPreviewTitle');
  String get previewUnavailable => _t('previewUnavailable');

  // Testimonials
  String get testimonialTitle => _t('testimonialTitle');
  String get testimonialLoadError => _t('testimonialLoadError');
  String get testimonialHeaderTitle => _t('testimonialHeaderTitle');
  String testimonialHappyCustomers(int n) =>
      _t('testimonialHappyCustomers').replaceFirst('{n}', '$n');
  String get testimonialPostReview => _t('testimonialPostReview');
  String get testimonialDataLoadFailed => _t('testimonialDataLoadFailed');
  String get testimonialBuyersOnlyTitle => _t('testimonialBuyersOnlyTitle');
  String get testimonialBuyersOnlyBody => _t('testimonialBuyersOnlyBody');
  String get testimonialNoActiveProperty =>
      _t('testimonialNoActiveProperty');
  String get testimonialWriteTitle => _t('testimonialWriteTitle');
  String testimonialAlreadySubmitted(int n, String status) =>
      _t('testimonialAlreadySubmitted')
          .replaceFirst('{n}', '$n')
          .replaceFirst('{s}', status);
  String get testimonialPropertyLabel => _t('testimonialPropertyLabel');
  String get testimonialReviewLabel => _t('testimonialReviewLabel');
  String get testimonialAddPhoto => _t('testimonialAddPhoto');
  String testimonialPhotoName(String name) =>
      _t('testimonialPhotoName').replaceFirst('{name}', name);
  String get testimonialAnonymous => _t('testimonialAnonymous');
  String get testimonialModerationNote => _t('testimonialModerationNote');
  String get testimonialRequiredFields => _t('testimonialRequiredFields');
  String get testimonialSubmit => _t('testimonialSubmit');
  String get testimonialSubmitted => _t('testimonialSubmitted');
  String get testimonialSubmitFailed => _t('testimonialSubmitFailed');
  String testimonialSubmitFailedWith(String e) =>
      _t('testimonialSubmitFailedWith').replaceFirst('{e}', e);
  String testimonialStarFilter(int n) =>
      _t('testimonialStarFilter').replaceFirst('{n}', '$n');
  String get testimonialTotalReviews => _t('testimonialTotalReviews');
  String get testimonialAvgRating => _t('testimonialAvgRating');
  String get testimonialEmptyTitle => _t('testimonialEmptyTitle');
  String get testimonialEmptyHint => _t('testimonialEmptyHint');
  String get testimonialAnonymousName => _t('testimonialAnonymousName');
  String testimonialShareStars(int n) =>
      _t('testimonialShareStars').replaceFirst('{n}', '$n');

  // Agreements & e-sign page (common/agreement_page.dart)
  String get agreementsPageTitle => _t('agreementsPageTitle');
  String get agreementsPageSubtitle => _t('agreementsPageSubtitle');
  String get agreementsPageYourAgreements =>
      _t('agreementsPageYourAgreements');
  String get agreementsPageEmpty => _t('agreementsPageEmpty');
  String get agreementsPageHowESignWorks => _t('agreementsPageHowESignWorks');
  String get agreementsPageStatusDraft => _t('agreementsPageStatusDraft');
  String get agreementsPageStatusPending => _t('agreementsPageStatusPending');
  String get agreementsPageESignUnavailable =>
      _t('agreementsPageESignUnavailable');
  String get agreementsPageESignNow => _t('agreementsPageESignNow');
  String get agreementsPageViewDocumentHint =>
      _t('agreementsPageViewDocumentHint');
  String get agreementsPageOpenLegalDocs => _t('agreementsPageOpenLegalDocs');
  String get agreementsPageSignDocumentsOnline =>
      _t('agreementsPageSignDocumentsOnline');
  String get agreementsPageFaqTitle => _t('agreementsPageFaqTitle');
  String get agreementsPageStep1 => _t('agreementsPageStep1');
  String get agreementsPageStep2 => _t('agreementsPageStep2');
  String get agreementsPageStep3 => _t('agreementsPageStep3');
  String get agreementsPageStep4 => _t('agreementsPageStep4');
  String get agreementsPageFaq1Q => _t('agreementsPageFaq1Q');
  String get agreementsPageFaq1A => _t('agreementsPageFaq1A');
  String get agreementsPageFaq2Q => _t('agreementsPageFaq2Q');
  String get agreementsPageFaq2A => _t('agreementsPageFaq2A');
  String get agreementsPageFaq3Q => _t('agreementsPageFaq3Q');
  String get agreementsPageFaq3A => _t('agreementsPageFaq3A');
  String get agreementsPageFaq4Q => _t('agreementsPageFaq4Q');
  String get agreementsPageFaq4A => _t('agreementsPageFaq4A');

  // Bank accounts page (common/bank_accounts_page.dart)
  String get bankAccountsTitle => _t('bankAccountsTitle');
  String get bankAccountsAddAccount => _t('bankAccountsAddAccount');
  String get bankAccountsLoadError => _t('bankAccountsLoadError');
  String get bankAccountsSaved => _t('bankAccountsSaved');
  String get bankAccountsSaveFailed => _t('bankAccountsSaveFailed');
  String get bankAccountsDeleteTitle => _t('bankAccountsDeleteTitle');
  String bankAccountsDeleteBody(String bank, String masked) =>
      _t('bankAccountsDeleteBody')
          .replaceFirst('{bank}', bank)
          .replaceFirst('{masked}', masked);
  String get nahiLabel => _t('nahiLabel');
  String get bankAccountsDeleteAction => _t('bankAccountsDeleteAction');
  String get bankAccountsDeleteFailed => _t('bankAccountsDeleteFailed');
  String get bankAccountsEmpty => _t('bankAccountsEmpty');
  String get bankAccountsPayoutNote => _t('bankAccountsPayoutNote');
  String get bankAccountsFallbackName => _t('bankAccountsFallbackName');
  String get bankAccountsDefaultBadge => _t('bankAccountsDefaultBadge');
  String get bankAccountsDeleteTooltip => _t('bankAccountsDeleteTooltip');
  String get bankAccountsNewSheetTitle => _t('bankAccountsNewSheetTitle');
  String get bankAccountsHolderLabel => _t('bankAccountsHolderLabel');
  String get bankAccountsNumberLabel => _t('bankAccountsNumberLabel');
  String get bankAccountsDigitsRange => _t('bankAccountsDigitsRange');
  String get bankAccountsIfscLabel => _t('bankAccountsIfscLabel');
  String get bankAccountsIfscInvalid => _t('bankAccountsIfscInvalid');
  String get bankAccountsBankNameOptional =>
      _t('bankAccountsBankNameOptional');
  String get bankAccountsSaveAction => _t('bankAccountsSaveAction');

  // Insurance page (common/insurance_page.dart)
  String get insurancePageTitle => _t('insurancePageTitle');
  String get insurancePageSubtitle => _t('insurancePageSubtitle');
  String get insurancePagePlansTitle => _t('insurancePagePlansTitle');
  String get insurancePagePlanShieldName => _t('insurancePagePlanShieldName');
  String get insurancePagePlanShieldDesc => _t('insurancePagePlanShieldDesc');
  String get insurancePagePlanConstructionName =>
      _t('insurancePagePlanConstructionName');
  String get insurancePagePlanConstructionDesc =>
      _t('insurancePagePlanConstructionDesc');
  String get insurancePagePlanTitleName =>
      _t('insurancePagePlanTitleName');
  String get insurancePagePlanTitleDesc =>
      _t('insurancePagePlanTitleDesc');
  String get insurancePagePlanEarthquakeName =>
      _t('insurancePagePlanEarthquakeName');
  String get insurancePagePlanEarthquakeDesc =>
      _t('insurancePagePlanEarthquakeDesc');
  String get insurancePageQuoteOnRequest => _t('insurancePageQuoteOnRequest');
  String get insurancePageBenefitsTitle => _t('insurancePageBenefitsTitle');
  String get insurancePageBenefit1 => _t('insurancePageBenefit1');
  String get insurancePageBenefit2 => _t('insurancePageBenefit2');
  String get insurancePageBenefit3 => _t('insurancePageBenefit3');
  String get insurancePageBenefit4 => _t('insurancePageBenefit4');
  String get insurancePageBenefit5 => _t('insurancePageBenefit5');
  String get insurancePageNeedHelp => _t('insurancePageNeedHelp');
  String get insurancePageAdvisorHint => _t('insurancePageAdvisorHint');
  String get insurancePageContactAdvisor =>
      _t('insurancePageContactAdvisor');

  // NACH / e-mandate page (common/nach_mandate_page.dart)
  String get nachTitle => _t('nachTitle');
  String get nachSubtitle => _t('nachSubtitle');
  String get nachSetupProcess => _t('nachSetupProcess');
  String get nachMajorBanks => _t('nachMajorBanks');
  String get nachYourMandates => _t('nachYourMandates');
  String get nachStep1Title => _t('nachStep1Title');
  String get nachStep1Desc => _t('nachStep1Desc');
  String get nachStep2Title => _t('nachStep2Title');
  String get nachStep2Desc => _t('nachStep2Desc');
  String get nachStep3Title => _t('nachStep3Title');
  String get nachStep3Desc => _t('nachStep3Desc');
  String get nachStep4Desc => _t('nachStep4Desc');
  String get nachLoadError => _t('nachLoadError');
  String get nachLoadErrorRetry => _t('nachLoadErrorRetry');
  String get nachBookingsLoadError => _t('nachBookingsLoadError');
  String get nachNoEligibleBooking => _t('nachNoEligibleBooking');
  String get nachCallAction => _t('nachCallAction');
  String get nachRegisterTitle => _t('nachRegisterTitle');
  String get nachBookingLabel => _t('nachBookingLabel');
  String nachBookingFallback(String id) =>
      _t('nachBookingFallback').replaceFirst('{n}', id);
  String get nachBankNameRequired => _t('nachBankNameRequired');
  String get nachAccountNumberRequired => _t('nachAccountNumberRequired');
  String get nachIfscRequired => _t('nachIfscRequired');
  String get nachHolderRequired => _t('nachHolderRequired');
  String get nachAmountRequired => _t('nachAmountRequired');
  String get nachActivationNote => _t('nachActivationNote');
  String get nachFieldsRequired => _t('nachFieldsRequired');
  String get nachRegisterFailed => _t('nachRegisterFailed');
  String nachRegisterError(String e) =>
      _t('nachRegisterError').replaceFirst('{e}', e);
  String get nachRegisterAction => _t('nachRegisterAction');
  String get nachRegisteredSnack => _t('nachRegisteredSnack');
  String get nachNoMandatesYet => _t('nachNoMandatesYet');
  String get nachRegisterAnother => _t('nachRegisterAnother');
  String get nachAutoEmiHint => _t('nachAutoEmiHint');
  String get nachSetUpAutoPay => _t('nachSetUpAutoPay');
  String get nachStatusActive => _t('nachStatusActive');
  String get nachStatusCancelled => _t('nachStatusCancelled');
  String get nachStatusCompleted => _t('nachStatusCompleted');
  String get nachStatusPendingBank => _t('nachStatusPendingBank');
  String get nachCardActivationNote => _t('nachCardActivationNote');
  String get nachMonthlyFallback => _t('nachMonthlyFallback');
  String get nachRegulatedTitle => _t('nachRegulatedTitle');
  String get nachRegulatedBody => _t('nachRegulatedBody');

  // Two-factor authentication page (common/two_factor_page.dart)
  String get twoFactorTitle => _t('twoFactorTitle');
  String get twoFactorEnter6Digit => _t('twoFactorEnter6Digit');
  String get twoFactorDisableTitle => _t('twoFactorDisableTitle');
  String get twoFactorDisableBody => _t('twoFactorDisableBody');
  String get twoFactorDisableAction => _t('twoFactorDisableAction');
  String get twoFactorDisabledSnack => _t('twoFactorDisabledSnack');
  String get twoFactorNoBackupCodes => _t('twoFactorNoBackupCodes');
  String get twoFactorBackupCodesTitle => _t('twoFactorBackupCodesTitle');
  String get twoFactorBackupCodesNote => _t('twoFactorBackupCodesNote');
  String get twoFactorOnBanner => _t('twoFactorOnBanner');
  String get twoFactorOffBanner => _t('twoFactorOffBanner');
  String get twoFactorSetup => _t('twoFactorSetup');
  String get twoFactorSetupHint => _t('twoFactorSetupHint');
  String get twoFactorSecretKey => _t('twoFactorSecretKey');
  String get twoFactorOtpAuthCopied => _t('twoFactorOtpAuthCopied');
  String get twoFactorCopyOtpAuth => _t('twoFactorCopyOtpAuth');
  String get twoFactorCodeDisableLabel => _t('twoFactorCodeDisableLabel');
  String get twoFactorCodeLabel => _t('twoFactorCodeLabel');
  String get twoFactorEnableAction => _t('twoFactorEnableAction');
  String get twoFactorViewBackupCodes => _t('twoFactorViewBackupCodes');
  String get twoFactorDisableButton => _t('twoFactorDisableButton');

  // Blog detail page
  String get blogDetailTitle => _t('blogDetailTitle');
  String get blogPostNotFound => _t('blogPostNotFound');
  String get blogNoContent => _t('blogNoContent');

  // Career detail page
  String get careerDetailsFallback => _t('careerDetailsFallback');
  String get careerJobNotFound => _t('careerJobNotFound');
  String get requirementsLabel => _t('requirementsLabel');
  String get careerApplyNow => _t('careerApplyNow');
  String get careerApplyForPosition => _t('careerApplyForPosition');
  String get emailRequiredLabel => _t('emailRequiredLabel');
  String get phoneRequiredLabel => _t('phoneRequiredLabel');
  String get careerCurrentCompany => _t('careerCurrentCompany');
  String get careerYearsExperience => _t('careerYearsExperience');
  String get careerCoverLetterOptional => _t('careerCoverLetterOptional');
  String get careerSubmitApplication => _t('careerSubmitApplication');
  String get careerApplicationSubmittedTitle =>
      _t('careerApplicationSubmittedTitle');
  String get careerApplicationReviewNote => _t('careerApplicationReviewNote');
  String get careerValidationRequired => _t('careerValidationRequired');
  String get careerSubmitSuccess => _t('careerSubmitSuccess');
  String get careerSubmitFailed => _t('careerSubmitFailed');
  String careerVacancies(String n) =>
      _t('careerVacancies').replaceFirst('{n}', n);

  // Colony health page
  String get colonyHealthTitle => _t('colonyHealthTitle');
  String get colonyHealthRefresh => _t('colonyHealthRefresh');
  String get colonyHealthNoData => _t('colonyHealthNoData');
  String get colonyHealthLoadFailed => _t('colonyHealthLoadFailed');
  String get colonyHealthAllColonies => _t('colonyHealthAllColonies');
  String get colonyHealthPortfolioHealth => _t('colonyHealthPortfolioHealth');
  String colonyHealthTrackedCount(int count) =>
      _t('colonyHealthTrackedCount').replaceFirst('{n}', '$count');
  String colonyHealthRiskLine(int count, String topRisk) => _t(
    count > 1 ? 'colonyHealthRiskLineMany' : 'colonyHealthRiskLineOne',
  ).replaceFirst('{n}', '$count').replaceFirst('{r}', topRisk);
  String get colonyHealthNoRisks => _t('colonyHealthNoRisks');

  // Interior design page
  String get interiorHeroTitle => _t('interiorHeroTitle');
  String get interiorHeroSubtitle => _t('interiorHeroSubtitle');
  String get interiorStatDesigners => _t('interiorStatDesigners');
  String get interiorStatSatisfaction => _t('interiorStatSatisfaction');
  String get interiorDesignServices => _t('interiorDesignServices');
  String get interiorDesignServicesHint => _t('interiorDesignServicesHint');
  String get interiorDesignServiceFallback =>
      _t('interiorDesignServiceFallback');
  String get interiorEnquireNow => _t('interiorEnquireNow');
  String get interiorFreeTools => _t('interiorFreeTools');
  String get interiorFreeToolsHint => _t('interiorFreeToolsHint');
  String get interiorToolCostEstimator => _t('interiorToolCostEstimator');
  String get interiorToolCostEstimatorDesc =>
      _t('interiorToolCostEstimatorDesc');
  String get interiorToolRoomPlanner => _t('interiorToolRoomPlanner');
  String get interiorToolRoomPlannerDesc => _t('interiorToolRoomPlannerDesc');
  String get interiorToolBudgetPlanner => _t('interiorToolBudgetPlanner');
  String get interiorToolBudgetPlannerDesc =>
      _t('interiorToolBudgetPlannerDesc');
  String get interiorToolColorPalette => _t('interiorToolColorPalette');
  String get interiorToolColorPaletteDesc =>
      _t('interiorToolColorPaletteDesc');
  String get interiorToolFurnitureLayout => _t('interiorToolFurnitureLayout');
  String get interiorToolFurnitureLayoutDesc =>
      _t('interiorToolFurnitureLayoutDesc');
  String get interiorToolMaterialSelector =>
      _t('interiorToolMaterialSelector');
  String get interiorToolMaterialSelectorDesc =>
      _t('interiorToolMaterialSelectorDesc');
  String get interiorPortfolioTitle => _t('interiorPortfolioTitle');
  String get interiorPortfolioSubtitle => _t('interiorPortfolioSubtitle');
  String get interiorDesignProjectFallback =>
      _t('interiorDesignProjectFallback');
  String get interiorTestimonialsTitle => _t('interiorTestimonialsTitle');
  String get interiorTestimonialsSubtitle =>
      _t('interiorTestimonialsSubtitle');
  String get interiorClientFallback => _t('interiorClientFallback');
  String get interiorConsultationTitle => _t('interiorConsultationTitle');
  String get interiorConsultationSubtitle =>
      _t('interiorConsultationSubtitle');
  String get interiorPropertyTypeLabel => _t('interiorPropertyTypeLabel');
  String get interiorAreaSqftLabel => _t('interiorAreaSqftLabel');
  String get interiorBudgetRangeLabel => _t('interiorBudgetRangeLabel');
  String get interiorBookConsultation => _t('interiorBookConsultation');
  String get typeApartment => _t('typeApartment');
  String get typeVilla => _t('typeVilla');
  String get typeOffice => _t('typeOffice');
  String get budgetUnder50k => _t('budgetUnder50k');
  String get budget50kTo1L => _t('budget50kTo1L');
  String get budget1LTo2L => _t('budget1LTo2L');
  String get budget2LTo5L => _t('budget2LTo5L');
  String get budgetAbove5L => _t('budgetAbove5L');
  String get interiorCallUs => _t('interiorCallUs');
  String get interiorVisitUs => _t('interiorVisitUs');
  String get interiorCallNow => _t('interiorCallNow');
  String get interiorProjectDetails => _t('interiorProjectDetails');
  String get interiorConsultationSubmitted =>
      _t('interiorConsultationSubmitted');
  String interiorSubmitFailedCall(String phone) =>
      _t('interiorSubmitFailedCall').replaceFirst('{p}', phone);

  // Leaderboard page
  String get leaderboardMetricSales => _t('leaderboardMetricSales');
  String get leaderboardMetricTeam => _t('leaderboardMetricTeam');
  String get leaderboardEmpty => _t('leaderboardEmpty');
  String get leaderboardMemberFallback => _t('leaderboardMemberFallback');
  String leaderboardTeamSize(String n) =>
      _t('leaderboardTeamSize').replaceFirst('{n}', n);
  String leaderboardSales(String amount) =>
      _t('leaderboardSales').replaceFirst('{amt}', amount);
  String get leaderboardLoadFailed => _t('leaderboardLoadFailed');

  // Tools hub page
  String get toolsHubSubtitle => _t('toolsHubSubtitle');
  String get toolsHubSearchHint => _t('toolsHubSearchHint');
  String toolsCount(int count) =>
      _t('toolsCount').replaceFirst('{n}', '$count');

  /// Translates a tool description by its English source text.
  /// Unknown descriptions fall back to the English text - never a raw key.
  String toolDescription(String english) =>
      _toolDescriptions[languageCode]?[english] ?? english;

  // Contact page
  String get contactUsTitle => _t('contactUsTitle');
  String get contactUsSubtitle => _t('contactUsSubtitle');
  String get getInTouch => _t('getInTouch');
  String get callUs => _t('callUs');
  String get emailUs => _t('emailUs');
  String get visitOffice => _t('visitOffice');
  String get officeHours => _t('officeHours');
  String get responseTime24h => _t('responseTime24h');
  String get contactGetDirections => _t('contactGetDirections');
  String get instantChatSupport => _t('instantChatSupport');
  String get sendUsMessage => _t('sendUsMessage');
  String get sendingEllipsis => _t('sendingEllipsis');
  String get sendMessage => _t('sendMessage');
  String get ourOffices => _t('ourOffices');
  String get headOffice => _t('headOffice');
  String get siteOfficeSuryoday => _t('siteOfficeSuryoday');
  String get siteOfficeBrajRadha => _t('siteOfficeBrajRadha');
  String get siteOfficeRaghunath => _t('siteOfficeRaghunath');
  String get enterName => _t('enterName');
  String get enterValidEmail => _t('enterValidEmail');
  String get enterPhone => _t('enterPhone');
  String get writeMessage => _t('writeMessage');
  String get messageSentSuccess => _t('messageSentSuccess');
  String get couldNotSendMessageTryAgain => _t('couldNotSendMessageTryAgain');
  String couldNotSendMessageWithError(String error) =>
      _t('couldNotSendMessageWithError').replaceFirst('{e}', error);

  // FAQ page
  String get helpCenter => _t('helpCenter');
  String get faqsLoadError => _t('faqsLoadError');
  String get searchQuestions => _t('searchQuestions');
  String get noQuestionsFound => _t('noQuestionsFound');
  String get noFaqsAvailable => _t('noFaqsAvailable');
  String get faqHelpTeamNote => _t('faqHelpTeamNote');
  String get tryDifferentSearch => _t('tryDifferentSearch');
  String get couldNotFindAnswer => _t('couldNotFindAnswer');
  String get emailSupport => _t('emailSupport');

  // How it works page
  String get hiwSubtitle => _t('hiwSubtitle');
  String get hiwJourneyTitle => _t('hiwJourneyTitle');
  String get hiwUsefulTools => _t('hiwUsefulTools');
  String get hiwWhoCanUse => _t('hiwWhoCanUse');
  String get hiwStep1Desc => _t('hiwStep1Desc');
  String get hiwStep2Title => _t('hiwStep2Title');
  String get hiwStep2Desc => _t('hiwStep2Desc');
  String get hiwStep3Title => _t('hiwStep3Title');
  String get hiwStep3Desc => _t('hiwStep3Desc');
  String get hiwStep4Title => _t('hiwStep4Title');
  String get hiwStep4Desc => _t('hiwStep4Desc');
  String get hiwStep5Title => _t('hiwStep5Title');
  String get hiwStep5Desc => _t('hiwStep5Desc');
  String get hiwStep6Desc => _t('hiwStep6Desc');
  String get hiwToolPlanFinances => _t('hiwToolPlanFinances');
  String get hiwToolEstimateCosts => _t('hiwToolEstimateCosts');
  String get hiwToolKnowWorth => _t('hiwToolKnowWorth');
  String get hiwToolConvertUnits => _t('hiwToolConvertUnits');
  String get hiwForBuyers => _t('hiwForBuyers');
  String get hiwForBuyersDesc => _t('hiwForBuyersDesc');
  String get hiwForAssociates => _t('hiwForAssociates');
  String get hiwForAssociatesDesc => _t('hiwForAssociatesDesc');
  String get hiwForAgents => _t('hiwForAgents');
  String get hiwForAgentsDesc => _t('hiwForAgentsDesc');
  String get hiwForEmployees => _t('hiwForEmployees');
  String get hiwForEmployeesDesc => _t('hiwForEmployeesDesc');
  String get hiwCtaTitle => _t('hiwCtaTitle');
  String get hiwCtaSubtitle => _t('hiwCtaSubtitle');

  // Welcome screen
  String welcomeUser(String name) =>
      _t('welcomeUser').replaceFirst('{name}', name);
  String get accountAllSet => _t('accountAllSet');
  String get welcomeExploreTitle => _t('welcomeExploreTitle');
  String get welcomeExploreDesc => _t('welcomeExploreDesc');
  String get welcomeTrackTitle => _t('welcomeTrackTitle');
  String get welcomeTrackDesc => _t('welcomeTrackDesc');
  String get welcomeNetworkTitle => _t('welcomeNetworkTitle');
  String get welcomeNetworkDesc => _t('welcomeNetworkDesc');
  String get welcomeStayUpdatedTitle => _t('welcomeStayUpdatedTitle');
  String get welcomeStayUpdatedDesc => _t('welcomeStayUpdatedDesc');
  String get pushLabel => _t('pushLabel');
  String get pushTapToEnable => _t('pushTapToEnable');
  String get skip => _t('skip');
  String get next => _t('next');
  String get getStarted => _t('getStarted');

  // Privacy policy page
  String get privacyHeaderSubtitle => _t('privacyHeaderSubtitle');
  String get privacyInfoCollectTitle => _t('privacyInfoCollectTitle');
  String get privacyInfoCollectBody => _t('privacyInfoCollectBody');
  String get privacyHowUseTitle => _t('privacyHowUseTitle');
  String get privacyHowUseBody => _t('privacyHowUseBody');
  String get privacySharingTitle => _t('privacySharingTitle');
  String get privacySharingBody => _t('privacySharingBody');
  String get privacySecurityTitle => _t('privacySecurityTitle');
  String get privacySecurityBody => _t('privacySecurityBody');
  String get privacyRightsTitle => _t('privacyRightsTitle');
  String get privacyRightsBody => _t('privacyRightsBody');
  String get privacyCookiesTitle => _t('privacyCookiesTitle');
  String get privacyCookiesBody => _t('privacyCookiesBody');
  String get privacyThirdPartyTitle => _t('privacyThirdPartyTitle');
  String get privacyThirdPartyBody => _t('privacyThirdPartyBody');
  String get privacyChildrenTitle => _t('privacyChildrenTitle');
  String get privacyChildrenBody => _t('privacyChildrenBody');
  String get privacyChangesTitle => _t('privacyChangesTitle');
  String get privacyChangesBody => _t('privacyChangesBody');
  String get privacyContactBody => _t('privacyContactBody');

  // Terms & conditions page
  String get termsHeaderSubtitle => _t('termsHeaderSubtitle');
  String get termsAcceptanceTitle => _t('termsAcceptanceTitle');
  String get termsAcceptanceBody => _t('termsAcceptanceBody');
  String get termsServicesTitle => _t('termsServicesTitle');
  String get termsServicesBody => _t('termsServicesBody');
  String get termsAccountsTitle => _t('termsAccountsTitle');
  String get termsAccountsBody => _t('termsAccountsBody');
  String get termsListingsTitle => _t('termsListingsTitle');
  String get termsListingsBody => _t('termsListingsBody');
  String get termsPaymentsTitle => _t('termsPaymentsTitle');
  String get termsPaymentsBody => _t('termsPaymentsBody');
  String get termsIpTitle => _t('termsIpTitle');
  String get termsIpBody => _t('termsIpBody');
  String get termsConductTitle => _t('termsConductTitle');
  String get termsConductBody => _t('termsConductBody');
  String get termsPrivacyTitle => _t('termsPrivacyTitle');
  String get termsPrivacyBody => _t('termsPrivacyBody');
  String get termsWarrantyTitle => _t('termsWarrantyTitle');
  String get termsWarrantyBody => _t('termsWarrantyBody');
  String get termsLimitationTitle => _t('termsLimitationTitle');
  String get termsLimitationBody => _t('termsLimitationBody');
  String get termsIndemnificationTitle => _t('termsIndemnificationTitle');
  String get termsIndemnificationBody => _t('termsIndemnificationBody');
  String get termsGoverningTitle => _t('termsGoverningTitle');
  String get termsGoverningBody => _t('termsGoverningBody');
  String get termsChangesTitle => _t('termsChangesTitle');
  String get termsChangesBody => _t('termsChangesBody');
  String get termsContactTitle => _t('termsContactTitle');
  String get termsContactBody => _t('termsContactBody');

  // Disclaimer page
  String get disclaimerTitle => _t('disclaimerTitle');
  String get disclaimerHeaderSubtitle => _t('disclaimerHeaderSubtitle');
  String get disclaimerGeneralTitle => _t('disclaimerGeneralTitle');
  String get disclaimerGeneralBody => _t('disclaimerGeneralBody');
  String get disclaimerPropertyTitle => _t('disclaimerPropertyTitle');
  String get disclaimerPropertyBody => _t('disclaimerPropertyBody');
  String get disclaimerCalculatorsTitle => _t('disclaimerCalculatorsTitle');
  String get disclaimerCalculatorsBody => _t('disclaimerCalculatorsBody');
  String get disclaimerLegalTitle => _t('disclaimerLegalTitle');
  String get disclaimerLegalBody => _t('disclaimerLegalBody');
  String get disclaimerThirdPartyTitle => _t('disclaimerThirdPartyTitle');
  String get disclaimerThirdPartyBody => _t('disclaimerThirdPartyBody');
  String get disclaimerNoAdviceTitle => _t('disclaimerNoAdviceTitle');
  String get disclaimerNoAdviceBody => _t('disclaimerNoAdviceBody');
  String get disclaimerLiabilityBody => _t('disclaimerLiabilityBody');
  String get disclaimerChangesTitle => _t('disclaimerChangesTitle');
  String get disclaimerChangesBody => _t('disclaimerChangesBody');
  String get disclaimerContactBody => _t('disclaimerContactBody');

  // Cancellation policy page
  String get cancellationTitle => _t('cancellationTitle');
  String get cancellationHeaderSubtitle => _t('cancellationHeaderSubtitle');
  String get cancellationPolicyTitle => _t('cancellationPolicyTitle');
  String get cancellationPolicyBody => _t('cancellationPolicyBody');
  String get cancellationCustomerTitle => _t('cancellationCustomerTitle');
  String get cancellationCustomerBody => _t('cancellationCustomerBody');
  String get cancellationCompanyTitle => _t('cancellationCompanyTitle');
  String get cancellationCompanyBody => _t('cancellationCompanyBody');
  String get cancellationRefundTitle => _t('cancellationRefundTitle');
  String get cancellationRefundBody => _t('cancellationRefundBody');
  String get cancellationReraTitle => _t('cancellationReraTitle');
  String get cancellationReraBody => _t('cancellationReraBody');
  String get cancellationNonRefundableTitle => _t('cancellationNonRefundableTitle');
  String get cancellationNonRefundableBody => _t('cancellationNonRefundableBody');
  String get cancellationProcessTitle => _t('cancellationProcessTitle');
  String get cancellationProcessBody => _t('cancellationProcessBody');
  String get cancellationDisputeTitle => _t('cancellationDisputeTitle');
  String get cancellationDisputeBody => _t('cancellationDisputeBody');
  String get cancellationContactTitle => _t('cancellationContactTitle');
  String get cancellationContactBody => _t('cancellationContactBody');

  // Vastu page
  String get vastuHeroTitle => _t('vastuHeroTitle');
  String get vastuHeroSubtitle => _t('vastuHeroSubtitle');
  String get vastuConsultExpert => _t('vastuConsultExpert');
  String get vastuViewColonies => _t('vastuViewColonies');
  String get vastuWhyMatters => _t('vastuWhyMatters');
  String get vastuIntroBody => _t('vastuIntroBody');
  String get vastuPositiveEnergyTitle => _t('vastuPositiveEnergyTitle');
  String get vastuPositiveEnergyDesc => _t('vastuPositiveEnergyDesc');
  String get vastuElementBalanceTitle => _t('vastuElementBalanceTitle');
  String get vastuElementBalanceDesc => _t('vastuElementBalanceDesc');
  String get vastuProsperityTitle => _t('vastuProsperityTitle');
  String get vastuProsperityDesc => _t('vastuProsperityDesc');
  String get vastuWellBeingTitle => _t('vastuWellBeingTitle');
  String get vastuWellBeingDesc => _t('vastuWellBeingDesc');
  String get vastuCorePrinciples => _t('vastuCorePrinciples');
  String get vastuCorePrinciplesSubtitle => _t('vastuCorePrinciplesSubtitle');
  String get vastuPrincipleDirectionTitle => _t('vastuPrincipleDirectionTitle');
  String get vastuPrincipleDirectionDesc => _t('vastuPrincipleDirectionDesc');
  String get vastuPrincipleShapeTitle => _t('vastuPrincipleShapeTitle');
  String get vastuPrincipleShapeDesc => _t('vastuPrincipleShapeDesc');
  String get vastuPrincipleElementsTitle => _t('vastuPrincipleElementsTitle');
  String get vastuPrincipleElementsDesc => _t('vastuPrincipleElementsDesc');
  String get vastuPrincipleKitchenTitle => _t('vastuPrincipleKitchenTitle');
  String get vastuPrincipleKitchenDesc => _t('vastuPrincipleKitchenDesc');
  String get vastuPrincipleBedroomTitle => _t('vastuPrincipleBedroomTitle');
  String get vastuPrincipleBedroomDesc => _t('vastuPrincipleBedroomDesc');
  String get vastuPrincipleWaterTitle => _t('vastuPrincipleWaterTitle');
  String get vastuPrincipleWaterDesc => _t('vastuPrincipleWaterDesc');
  String get vastuPrincipleToiletsTitle => _t('vastuPrincipleToiletsTitle');
  String get vastuPrincipleToiletsDesc => _t('vastuPrincipleToiletsDesc');
  String get vastuPrincipleOpenSpaceTitle => _t('vastuPrincipleOpenSpaceTitle');
  String get vastuPrincipleOpenSpaceDesc => _t('vastuPrincipleOpenSpaceDesc');
  String get vastuColoniesTitle => _t('vastuColoniesTitle');
  String get vastuColoniesEmptyBody => _t('vastuColoniesEmptyBody');
  String get vastuViewAllColonies => _t('vastuViewAllColonies');
  String get vastuCompliantColonies => _t('vastuCompliantColonies');
  String get vastuCompliantNote => _t('vastuCompliantNote');
  String get vastuVerified => _t('vastuVerified');
  String get vastuColonyFallback => _t('vastuColonyFallback');
  String get vastuConsultationTitle => _t('vastuConsultationTitle');
  String get vastuConsultationBody => _t('vastuConsultationBody');

  /// Generic "Call Now" CTA - reuses the interior-design key (same text).
  String get callNow => _t('interiorCallNow');
  String get vastuFaqsTitle => _t('vastuFaqsTitle');
  String get vastuFaqsSubtitle => _t('vastuFaqsSubtitle');
  String get vastuFaqNecessaryQ => _t('vastuFaqNecessaryQ');
  String get vastuFaqNecessaryA => _t('vastuFaqNecessaryA');
  String get vastuFaqModifyQ => _t('vastuFaqModifyQ');
  String get vastuFaqModifyA => _t('vastuFaqModifyA');
  String get vastuFaqEntranceQ => _t('vastuFaqEntranceQ');
  String get vastuFaqEntranceA => _t('vastuFaqEntranceA');
  String get vastuFaqShapeQ => _t('vastuFaqShapeQ');
  String get vastuFaqShapeA => _t('vastuFaqShapeA');
  String get vastuFaqColoniesQ => _t('vastuFaqColoniesQ');
  String get vastuFaqColoniesA => _t('vastuFaqColoniesA');

  // Buy page
  String get buyPropertyTitle => _t('buyPropertyTitle');
  String get buyHeroTitle => _t('buyHeroTitle');
  String get buyHeroSubtitle => _t('buyHeroSubtitle');
  String get buyStepSearch => _t('buyStepSearch');
  String get buyStepSearchDesc => _t('buyStepSearchDesc');
  String get buyStepVisit => _t('buyStepVisit');
  String get buyStepVisitDesc => _t('buyStepVisitDesc');
  String get buyStepSelect => _t('buyStepSelect');
  String get buyStepSelectDesc => _t('buyStepSelectDesc');
  String get buyStepOwn => _t('buyStepOwn');
  String get buyStepOwnDesc => _t('buyStepOwnDesc');
  String get buyWhyUsTitle => _t('buyWhyUsTitle');
  String get buyFeatureDocsTitle => _t('buyFeatureDocsTitle');
  String get buyFeatureDocsDesc => _t('buyFeatureDocsDesc');
  String get buyFeaturePricingTitle => _t('buyFeaturePricingTitle');
  String get buyFeaturePricingDesc => _t('buyFeaturePricingDesc');
  String get buyFeatureLegalTitle => _t('buyFeatureLegalTitle');
  String get buyFeatureLegalDesc => _t('buyFeatureLegalDesc');
  String get buyFeatureLoanTitle => _t('buyFeatureLoanTitle');
  String get buyFeatureLoanDesc => _t('buyFeatureLoanDesc');
  String get buyStartSearch => _t('buyStartSearch');

  // Sell page
  String get sellPropertyTitle => _t('sellPropertyTitle');
  String get sellHeroTitle => _t('sellHeroTitle');
  String get sellHeroSubtitle => _t('sellHeroSubtitle');
  String get sellListProperty => _t('sellListProperty');
  String get sellWhyUsTitle => _t('sellWhyUsTitle');
  String get sellBenefitFreeTitle => _t('sellBenefitFreeTitle');
  String get sellBenefitFreeDesc => _t('sellBenefitFreeDesc');
  String get sellBenefitReachTitle => _t('sellBenefitReachTitle');
  String get sellBenefitReachDesc => _t('sellBenefitReachDesc');
  String get sellBenefitSupportTitle => _t('sellBenefitSupportTitle');
  String get sellBenefitSupportDesc => _t('sellBenefitSupportDesc');
  String get sellBenefitQuickTitle => _t('sellBenefitQuickTitle');
  String get sellBenefitQuickDesc => _t('sellBenefitQuickDesc');
  String get sellProcessTitle => _t('sellProcessTitle');
  String get sellStepListTitle => _t('sellStepListTitle');
  String get sellStepListDesc => _t('sellStepListDesc');
  String get sellStepVerifyTitle => _t('sellStepVerifyTitle');
  String get sellStepVerifyDesc => _t('sellStepVerifyDesc');
  String get sellStepBuyersTitle => _t('sellStepBuyersTitle');
  String get sellStepBuyersDesc => _t('sellStepBuyersDesc');
  String get sellStepCloseTitle => _t('sellStepCloseTitle');
  String get sellStepCloseDesc => _t('sellStepCloseDesc');
  String get sellStartSelling => _t('sellStartSelling');

  // Rent page
  String get rentTitle => _t('rentTitle');
  String get rentRefreshListings => _t('rentRefreshListings');
  String get rentPostCta => _t('rentPostCta');
  String get rentHeaderTitle => _t('rentHeaderTitle');
  String get rentZeroBrokerage => _t('rentZeroBrokerage');
  String get rentSearchHint => _t('rentSearchHint');
  String get rentVoiceTooltip => _t('rentVoiceTooltip');
  String get rentEmptyTitle => _t('rentEmptyTitle');
  String get rentEmptyHint => _t('rentEmptyHint');
  String get rentPostHome => _t('rentPostHome');
  String rentPerMonth(String rent) =>
      _t('rentPerMonth').replaceFirst('{r}', rent);
  String get rentStandardArea => _t('rentStandardArea');
  String get rentPropertyFallback => _t('rentPropertyFallback');
  String get rentLocationFallback => _t('rentLocationFallback');
  String get rentCallOwner => _t('rentCallOwner');
  String get rentPostSheetTitle => _t('rentPostSheetTitle');
  String get rentPostSheetSubtitle => _t('rentPostSheetSubtitle');
  String get rentFieldTitleLabel => _t('rentFieldTitleLabel');
  String get rentFieldTitleHint => _t('rentFieldTitleHint');
  String get rentFieldPhoneLabel => _t('rentFieldPhoneLabel');
  String get rentFieldPhoneHint => _t('rentFieldPhoneHint');
  String get rentFieldRentLabel => _t('rentFieldRentLabel');
  String get rentFieldLocationLabel => _t('rentFieldLocationLabel');
  String get rentFieldLocationHint => _t('rentFieldLocationHint');
  String get rentFieldTypeLabel => _t('rentFieldTypeLabel');
  String get rentFieldFeaturesLabel => _t('rentFieldFeaturesLabel');
  String get rentFieldFeaturesHint => _t('rentFieldFeaturesHint');
  String get rentPublishCta => _t('rentPublishCta');
  String get rentValidationFields => _t('rentValidationFields');
  String get rentValidationRent => _t('rentValidationRent');
  String get rentSubmitted => _t('rentSubmitted');
  String get rentNotSaved => _t('rentNotSaved');
  String rentPublishFailed(String e) =>
      _t('rentPublishFailed').replaceFirst('{e}', e);

  // Resell properties page
  String get resellTitle => _t('resellTitle');
  String get resellRefreshTooltip => _t('resellRefreshTooltip');
  String get resellLoadFailed => _t('resellLoadFailed');
  String resellLoadError(String e) =>
      _t('resellLoadError').replaceFirst('{e}', e);
  String get resellEmptyTitle => _t('resellEmptyTitle');
  String get resellEmptyHint => _t('resellEmptyHint');
  String get resellFeaturedBadge => _t('resellFeaturedBadge');
  String areaSqft(String area) =>
      _t('areaSqft').replaceFirst('{a}', area);

  // Services directory page
  String get svcSubtitle => _t('svcSubtitle');
  String get svcSearchHint => _t('svcSearchHint');
  String svcCategoriesTitle(int count) =>
      _t('svcCategoriesTitle').replaceFirst('{n}', '$count');
  String get svcFeaturedProviders => _t('svcFeaturedProviders');
  String get svcJobsTitle => _t('svcJobsTitle');
  String get svcNoCategories => _t('svcNoCategories');
  String svcProvidersCount(String count) => count == '1'
      ? _t('svcProviderSingular')
      : _t('svcProvidersCount').replaceFirst('{n}', count);
  String get svcNoReviewsYet => _t('svcNoReviewsYet');
  String get svcNoFeatured => _t('svcNoFeatured');
  String svcReviewCount(String rating, String count) => _t('svcReviewCount')
      .replaceFirst('{r}', rating)
      .replaceFirst('{n}', count);
  String get svcNoJobs => _t('svcNoJobs');
  String get svcViewAllJobsSnack => _t('svcViewAllJobsSnack');
  String get svcViewAllJobs => _t('svcViewAllJobs');
  String get svcListServiceTitle => _t('svcListServiceTitle');
  String get svcListServiceSubtitle => _t('svcListServiceSubtitle');
  String get svcListNow => _t('svcListNow');
  String get svcListBusinessSnack => _t('svcListBusinessSnack');
  String get svcNegotiable => _t('svcNegotiable');
  String svcUpToSalary(String value) =>
      _t('svcUpToSalary').replaceFirst('{v}', value);

  // Public document verification
  String get pubVerifyTitle => _t('pubVerifyTitle');
  String pubVerifyServiceError(String code) =>
      _t('pubVerifyServiceError').replaceFirst('{code}', code);
  String get pubVerifyUnreachable => _t('pubVerifyUnreachable');
  String get pubVerifyReference => _t('pubVerifyReference');
  String get pubVerifyDocumentVerified => _t('pubVerifyDocumentVerified');
  String pubVerifyTypeVerified(String label) =>
      _t('pubVerifyTypeVerified').replaceFirst('{label}', label);
  String get pubVerifyAuthentic => _t('pubVerifyAuthentic');
  String pubVerifyReferenceId(String ref) =>
      _t('pubVerifyReferenceId').replaceFirst('{ref}', ref);
  String get pubVerifyNotVerified => _t('pubVerifyNotVerified');
  String get pubVerifyNotFound => _t('pubVerifyNotFound');
  String pubVerifyRef(String ref) =>
      _t('pubVerifyRef').replaceFirst('{ref}', ref);
  String get pubVerifyGenuineHint => _t('pubVerifyGenuineHint');
  String get pubVerifyServiceUnavailable => _t('pubVerifyServiceUnavailable');
  // QR scanner
  String get qrScanTitle => _t('qrScanTitle');
  String get qrTorch => _t('qrTorch');
  String get qrSwitchCamera => _t('qrSwitchCamera');
  String get qrPointCamera => _t('qrPointCamera');
  String get qrCameraPermission => _t('qrCameraPermission');
  String qrCameraStartError(String error) =>
      _t('qrCameraStartError').replaceFirst('{error}', error);
  String get qrTryAgain => _t('qrTryAgain');
  String get qrReferralTitle => _t('qrReferralTitle');
  String get qrReferralBody => _t('qrReferralBody');
  String get qrCopyCode => _t('qrCopyCode');
  String get qrOpenRegistration => _t('qrOpenRegistration');
  String get qrScannedCode => _t('qrScannedCode');
  String get qrExternalLink => _t('qrExternalLink');
  String get qrOpenAsProperty => _t('qrOpenAsProperty');
  // WhatsApp templates
  String get waTemplatesTitle => _t('waTemplatesTitle');
  String get waTemplatesSubtitle => _t('waTemplatesSubtitle');
  String get waTemplateFallback => _t('waTemplateFallback');
  String waUsesCount(String n) => _t('waUsesCount').replaceFirst('{n}', n);
  String get waPreview => _t('waPreview');
  String get waNoTemplates => _t('waNoTemplates');
  String get waApprovedWillAppear => _t('waApprovedWillAppear');
  String get waApprovedBadge => _t('waApprovedBadge');
  String get waVariablesUsed => _t('waVariablesUsed');
  String get waNoBodyToCopy => _t('waNoBodyToCopy');
  String get waTemplateCopied => _t('waTemplateCopied');
  // Legal services
  String get legalServicesTitle => _t('legalServicesTitle');
  String get legalServicesSubtitle => _t('legalServicesSubtitle');
  String get legalDueDiligenceTitle => _t('legalDueDiligenceTitle');
  String get legalDueDiligenceDesc => _t('legalDueDiligenceDesc');
  String get legalSaleDeedTitle => _t('legalSaleDeedTitle');
  String get legalSaleDeedDesc => _t('legalSaleDeedDesc');
  String get legalReraComplianceTitle => _t('legalReraComplianceTitle');
  String get legalReraComplianceDesc => _t('legalReraComplianceDesc');
  String get legalMutationTitle => _t('legalMutationTitle');
  String get legalMutationDesc => _t('legalMutationDesc');
  String get legalLeaseTitle => _t('legalLeaseTitle');
  String get legalLeaseDesc => _t('legalLeaseDesc');
  String get legalHomeLoanTitle => _t('legalHomeLoanTitle');
  String get legalHomeLoanDesc => _t('legalHomeLoanDesc');
  String get legalDisputeTitle => _t('legalDisputeTitle');
  String get legalDisputeDesc => _t('legalDisputeDesc');
  String get legalBuilderBuyerTitle => _t('legalBuilderBuyerTitle');
  String get legalBuilderBuyerDesc => _t('legalBuilderBuyerDesc');
  String get legalEStampingTitle => _t('legalEStampingTitle');
  String get legalEStampingDesc => _t('legalEStampingDesc');
  String get legalNoticesTitle => _t('legalNoticesTitle');
  String get legalNoticesDesc => _t('legalNoticesDesc');
  // Settings page
  String get settingsTitle => _t('settingsTitle');
  String get settingsGuest => _t('settingsGuest');
  String get settingsAccount => _t('settingsAccount');
  String get settingsChangePassword => _t('settingsChangePassword');
  String get settingsChangePasswordHint => _t('settingsChangePasswordHint');
  String get settingsPushHint => _t('settingsPushHint');
  String get settingsEmailNotifications => _t('settingsEmailNotifications');
  String get settingsEmailHint => _t('settingsEmailHint');
  String get settingsSmsNotifications => _t('settingsSmsNotifications');
  String get settingsSmsHint => _t('settingsSmsHint');
  String get settingsPerType => _t('settingsPerType');
  String get settingsPerTypeHint => _t('settingsPerTypeHint');
  String get settingsAppearance => _t('settingsAppearance');
  String get settingsLanguage => _t('settingsLanguage');
  String settingsLanguageSubtitle(String lang) =>
      _t('settingsLanguageSubtitle').replaceFirst('{lang}', lang);
  String get settingsDarkMode => _t('settingsDarkMode');
  String get settingsDarkModeHint => _t('settingsDarkModeHint');
  String get settingsLanguageNotTranslated => _t('settingsLanguageNotTranslated');
  String settingsLabelSoon(String label) =>
      _t('settingsLabelSoon').replaceFirst('{label}', label);
  String get settingsPrivacySecurity => _t('settingsPrivacySecurity');
  String get settingsTwoFactorSubtitle => _t('settingsTwoFactorSubtitle');
  String get settingsTwoFactorSnack => _t('settingsTwoFactorSnack');
  String get settingsBiometricLogin => _t('settingsBiometricLogin');
  String get settingsBiometricHint => _t('settingsBiometricHint');
  String get settingsBiometricRememberFirst => _t('settingsBiometricRememberFirst');
  String get settingsAppLock => _t('settingsAppLock');
  String get settingsAppLockHint => _t('settingsAppLockHint');
  String get settingsNoBiometricPin => _t('settingsNoBiometricPin');
  String get settingsClearCache => _t('settingsClearCache');
  String get settingsClearCacheHint => _t('settingsClearCacheHint');
  String get settingsClearCacheConfirm => _t('settingsClearCacheConfirm');
  String get settingsCacheCleared => _t('settingsCacheCleared');
  String get settingsClearNotifHistory => _t('settingsClearNotifHistory');
  String get settingsClearNotifHint => _t('settingsClearNotifHint');
  String get settingsClearNotifConfirm => _t('settingsClearNotifConfirm');
  String get settingsNotifHistoryCleared => _t('settingsNotifHistoryCleared');
  String get settingsRetryUploads => _t('settingsRetryUploads');
  String get settingsRetryUploadsHint => _t('settingsRetryUploadsHint');
  String settingsRetryUploadsResult(String n, String msg) => _t('settingsRetryUploadsResult')
      .replaceFirst('{n}', n)
      .replaceFirst('{msg}', msg);
  String get settingsPrivacyConsent => _t('settingsPrivacyConsent');
  String get settingsMarketingMessages => _t('settingsMarketingMessages');
  String get settingsMarketingHint => _t('settingsMarketingHint');
  String get settingsMarketingGranted => _t('settingsMarketingGranted');
  String get settingsMarketingWithdrawn => _t('settingsMarketingWithdrawn');
  String get settingsConsentSaveFailed => _t('settingsConsentSaveFailed');
  String get settingsDownloadData => _t('settingsDownloadData');
  String get settingsDownloadDataHint => _t('settingsDownloadDataHint');
  String get settingsExportSubject => _t('settingsExportSubject');
  String get settingsExportFailed => _t('settingsExportFailed');
  String get settingsRequestDeletion => _t('settingsRequestDeletion');
  String get settingsRequestDeletionConfirm => _t('settingsRequestDeletionConfirm');
  String get settingsRequestAction => _t('settingsRequestAction');
  String get settingsRequestRecorded => _t('settingsRequestRecorded');
  String get settingsRequestFailed => _t('settingsRequestFailed');
  String get settingsCancelDeletionFailed => _t('settingsCancelDeletionFailed');
  String get settingsDeletionGrace => _t('settingsDeletionGrace');
  String get settingsCancelDeletion => _t('settingsCancelDeletion');
  String settingsDeletionScheduledFor(String d) =>
      _t('settingsDeletionScheduledFor').replaceFirst('{d}', d);
  String get settingsDeletionUnderReview => _t('settingsDeletionUnderReview');
  String get settingsDeleteAccount => _t('settingsDeleteAccount');
  String get settingsDeleteAccountHint => _t('settingsDeleteAccountHint');
  String get settingsDeleteAccountExplain => _t('settingsDeleteAccountExplain');
  String get settingsCurrentPassword => _t('settingsCurrentPassword');
  String get settingsTypeDeleteConfirm => _t('settingsTypeDeleteConfirm');
  String get settingsPasswordRequired => _t('settingsPasswordRequired');
  String get settingsDeleteFailed => _t('settingsDeleteFailed');
  String settingsContactUsAt(String p) =>
      _t('settingsContactUsAt').replaceFirst('{p}', p);
  String get settingsReportBug => _t('settingsReportBug');
  String get settingsReportBugHint => _t('settingsReportBugHint');
  String get settingsAppVersion => _t('settingsAppVersion');
  String get settingsCompanyTagline => _t('settingsCompanyTagline');
  String get settingsHeadOfficeCity => _t('settingsHeadOfficeCity');
  String get settingsDangerZone => _t('settingsDangerZone');
  String get settingsSaveNotifServerFailed => _t('settingsSaveNotifServerFailed');
  String get settingsSaveNotifLocalOnly => _t('settingsSaveNotifLocalOnly');
  String get settingsBugReportSubject => _t('settingsBugReportSubject');

  // Tools - shared
  String get propertyDetailsLabel => _t('propertyDetailsLabel');

  // Tools - Capital Gains calculator
  String get cgTitle => _t('cgTitle');
  String get cgHeaderTitle => _t('cgHeaderTitle');
  String get cgHeaderSubtitle => _t('cgHeaderSubtitle');
  String get cgEnterPrices => _t('cgEnterPrices');
  String get cgHoldingPeriod => _t('cgHoldingPeriod');
  String get cgShortTerm => _t('cgShortTerm');
  String get cgLongTerm => _t('cgLongTerm');
  String get cgShortTermHint => _t('cgShortTermHint');
  String get cgLongTermHint => _t('cgLongTermHint');
  String get cgIndexation => _t('cgIndexation');
  String get cgWithIndexation => _t('cgWithIndexation');
  String get cgWithoutIndexation => _t('cgWithoutIndexation');
  String get cgWithShort => _t('cgWithShort');
  String get cgWithoutShort => _t('cgWithoutShort');
  String get cgIndexationHint => _t('cgIndexationHint');
  String get cgSalePriceLabel => _t('cgSalePriceLabel');
  String get cgPurchasePriceLabel => _t('cgPurchasePriceLabel');
  String get cgImprovementCostLabel => _t('cgImprovementCostLabel');
  String get cgPurchaseYear => _t('cgPurchaseYear');
  String get cgSaleYear => _t('cgSaleYear');
  String get cgCalculateTax => _t('cgCalculateTax');
  String get cgTaxSummary => _t('cgTaxSummary');
  String get cgCapitalGain => _t('cgCapitalGain');
  String get cgTaxLiability => _t('cgTaxLiability');
  String get cgEffectiveRate => _t('cgEffectiveRate');
  String get cgNetProceeds => _t('cgNetProceeds');
  String cgShareText(String holding, String gain, String tax, String net) =>
      _t('cgShareText')
          .replaceFirst('{hp}', holding)
          .replaceFirst('{gain}', gain)
          .replaceFirst('{tax}', tax)
          .replaceFirst('{net}', net);

  // Tools - EMI calculator
  String get emiCalcTitle => _t('emiCalcTitle');
  String get emiCalcHeaderTitle => _t('emiCalcHeaderTitle');
  String get emiCalcHeaderSubtitle => _t('emiCalcHeaderSubtitle');
  String get emiCalcSelectBank => _t('emiCalcSelectBank');
  String get emiCalcCustom => _t('emiCalcCustom');
  String get emiCalcRatesDisclaimer => _t('emiCalcRatesDisclaimer');
  String emiCalcPlotPrice(String symbol) =>
      _t('emiCalcPlotPrice').replaceFirst('{s}', symbol);
  String emiCalcDownPayment(String symbol) =>
      _t('emiCalcDownPayment').replaceFirst('{s}', symbol);
  String get emiCalcMinDownPayment => _t('emiCalcMinDownPayment');
  String get emiCalcInterestRate => _t('emiCalcInterestRate');
  String get emiCalcLoanAmount => _t('emiCalcLoanAmount');
  String get emiCalcLoanTenure => _t('emiCalcLoanTenure');
  String emiCalcTenureYears(int n) =>
      _t('emiCalcTenureYears').replaceFirst('{n}', '$n');
  String get emiCalcMonthlyEmi => _t('emiCalcMonthlyEmi');
  String get emiCalcPerMonth => _t('emiCalcPerMonth');
  String get emiCalcPrincipal => _t('emiCalcPrincipal');
  String get emiCalcInterest => _t('emiCalcInterest');
  String get emiCalcTotalPayment => _t('emiCalcTotalPayment');
  String get emiCalcViewAmortization => _t('emiCalcViewAmortization');
  String get emiCalcCompareBanks => _t('emiCalcCompareBanks');
  String emiCalcPerAnnum(String rate) =>
      _t('emiCalcPerAnnum').replaceFirst('{r}', rate);
  String emiCalcPerMonthAmount(String amount) =>
      _t('emiCalcPerMonthAmount').replaceFirst('{amt}', amount);
  String get emiCalcApplyHomeLoan => _t('emiCalcApplyHomeLoan');
  String emiCalcBankLine(String bank) =>
      _t('emiCalcBankLine').replaceFirst('{bank}', bank);
  String emiCalcLoanAmountLine(String amount) =>
      _t('emiCalcLoanAmountLine').replaceFirst('{amt}', amount);
  String emiCalcEmiLine(String amount) =>
      _t('emiCalcEmiLine').replaceFirst('{amt}', amount);
  String emiCalcTenureLine(int n) =>
      _t('emiCalcTenureLine').replaceFirst('{n}', '$n');
  String get emiCalcDocumentsNeeded => _t('emiCalcDocumentsNeeded');
  String get emiCalcSubmitApplication => _t('emiCalcSubmitApplication');
  String get emiCalcApplicationSubmitted => _t('emiCalcApplicationSubmitted');
  String get emiCalcAmortizationTitle => _t('emiCalcAmortizationTitle');
  String get emiCalcMonth => _t('emiCalcMonth');
  String get emiCalcEmi => _t('emiCalcEmi');
  String get emiCalcBalance => _t('emiCalcBalance');

  // Tools - GST calculator
  String get gstCalcTitle => _t('gstCalcTitle');
  String get gstCalcHeaderSubtitle => _t('gstCalcHeaderSubtitle');
  String get gstCalcEnterValue => _t('gstCalcEnterValue');
  String get gstCalcPropertyValue => _t('gstCalcPropertyValue');
  String get gstCalcPropertyValueLabel => _t('gstCalcPropertyValueLabel');
  String get gstCalcPropertyType => _t('gstCalcPropertyType');
  String get gstCalcAffordable => _t('gstCalcAffordable');
  String get gstCalcUnderConstruction => _t('gstCalcUnderConstruction');
  String get gstCalcCommercial => _t('gstCalcCommercial');
  String get gstCalcReadyToMove => _t('gstCalcReadyToMove');
  String get gstCalcItcOption => _t('gstCalcItcOption');
  String get gstCalcWithItc => _t('gstCalcWithItc');
  String get gstCalcWithoutItc => _t('gstCalcWithoutItc');
  String get gstCalcAffordableInfo => _t('gstCalcAffordableInfo');
  String get gstCalcUnderConstructionInfo =>
      _t('gstCalcUnderConstructionInfo');
  String get gstCalcCommercialInfo => _t('gstCalcCommercialInfo');
  String get gstCalcReadyToMoveInfo => _t('gstCalcReadyToMoveInfo');
  String get gstCalcCalculate => _t('gstCalcCalculate');
  String get gstCalcAmount => _t('gstCalcAmount');
  String get gstCalcBaseValue => _t('gstCalcBaseValue');
  String get gstCalcTotalWithGst => _t('gstCalcTotalWithGst');
  String gstCalcShareText(
    String type,
    String rate,
    String amount,
    String total,
  ) =>
      _t('gstCalcShareText')
          .replaceFirst('{type}', type)
          .replaceFirst('{rate}', rate)
          .replaceFirst('{amount}', amount)
          .replaceFirst('{total}', total);

  // Tools - Plot converter
  String get plotConvTitle => _t('plotConvTitle');
  String get plotConvSubtitle => _t('plotConvSubtitle');
  String get plotConvFrom => _t('plotConvFrom');
  String get plotConvTo => _t('plotConvTo');
  String get plotConvSwap => _t('plotConvSwap');
  String get plotConvEnterValue => _t('plotConvEnterValue');
  String get plotConvRegion => _t('plotConvRegion');
  String get plotConvRegionHint => _t('plotConvRegionHint');
  String get plotConvQuickReference => _t('plotConvQuickReference');
  String get plotUnitSquareFeet => _t('plotUnitSquareFeet');
  String get plotUnitSquareMeter => _t('plotUnitSquareMeter');
  String get plotUnitSquareYard => _t('plotUnitSquareYard');
  String get plotUnitBigha => _t('plotUnitBigha');
  String get plotUnitKatha => _t('plotUnitKatha');
  String get plotUnitDhur => _t('plotUnitDhur');
  String get plotUnitDecimal => _t('plotUnitDecimal');
  String get plotUnitMarla => _t('plotUnitMarla');
  String get plotUnitAcre => _t('plotUnitAcre');
  String get plotUnitHectare => _t('plotUnitHectare');
  String get plotRegionUp => _t('plotRegionUp');
  String get plotRegionBihar => _t('plotRegionBihar');
  String get plotRegionBengal => _t('plotRegionBengal');
  String get plotRefBighaUpLabel => _t('plotRefBighaUpLabel');
  String get plotRefBighaUpValue => _t('plotRefBighaUpValue');
  String get plotRefKathaUpLabel => _t('plotRefKathaUpLabel');
  String get plotRefKathaUpValue => _t('plotRefKathaUpValue');
  String get plotRefDhurLabel => _t('plotRefDhurLabel');
  String get plotRefDhurValue => _t('plotRefDhurValue');
  String get plotRefDecimalLabel => _t('plotRefDecimalLabel');
  String get plotRefDecimalValue => _t('plotRefDecimalValue');
  String get plotRefGajLabel => _t('plotRefGajLabel');
  String get plotRefGajValue => _t('plotRefGajValue');
  String get plotRefBighaLabel => _t('plotRefBighaLabel');
  String get plotRefBighaValue => _t('plotRefBighaValue');
  String get plotRefAcreLabel => _t('plotRefAcreLabel');
  String get plotRefAcreValue => _t('plotRefAcreValue');
  String get plotRefHectareLabel => _t('plotRefHectareLabel');
  String get plotRefHectareValue => _t('plotRefHectareValue');
  String get plotRefMarlaLabel => _t('plotRefMarlaLabel');
  String get plotRefMarlaValue => _t('plotRefMarlaValue');

  // Tools - Rental yield calculator
  String get rentalYieldTitle => _t('rentalYieldTitle');
  String get rentalYieldHeader => _t('rentalYieldHeader');
  String get rentalYieldSubtitle => _t('rentalYieldSubtitle');
  String get rentalYieldEnterValues => _t('rentalYieldEnterValues');
  String get rentalYieldPropertyValue => _t('rentalYieldPropertyValue');
  String get rentalYieldMonthlyRent => _t('rentalYieldMonthlyRent');
  String get rentalYieldExpenses => _t('rentalYieldExpenses');
  String get rentalYieldAnnualMaintenance =>
      _t('rentalYieldAnnualMaintenance');
  String get rentalYieldCalculate => _t('rentalYieldCalculate');
  String get rentalYieldAnalysis => _t('rentalYieldAnalysis');
  String get rentalYieldAnnualRent => _t('rentalYieldAnnualRent');
  String get rentalYieldAnnualExpenses => _t('rentalYieldAnnualExpenses');
  String get rentalYieldNetIncome => _t('rentalYieldNetIncome');
  String get rentalYieldGross => _t('rentalYieldGross');
  String get rentalYieldNet => _t('rentalYieldNet');
  String get rentalYieldRating => _t('rentalYieldRating');
  String get rentalYieldExcellent => _t('rentalYieldExcellent');
  String get rentalYieldGood => _t('rentalYieldGood');
  String get rentalYieldBelowAverage => _t('rentalYieldBelowAverage');
  String rentalYieldShareText(String value, String gross, String net) =>
      _t('rentalYieldShareText')
          .replaceFirst('{pv}', value)
          .replaceFirst('{gross}', gross)
          .replaceFirst('{net}', net);

  // Tools - Home loan eligibility
  String get hleAppBarTitle => _t('hleAppBarTitle');
  String get hleTitle => _t('hleTitle');
  String get hleSubtitle => _t('hleSubtitle');
  String get hleCheckEligibility => _t('hleCheckEligibility');
  String get hleSelectBank => _t('hleSelectBank');
  String get hleCustom => _t('hleCustom');
  String get hleMonthlyIncome => _t('hleMonthlyIncome');
  String get hlePerMonth => _t('hlePerMonth');
  String get hleExistingEmi => _t('hleExistingEmi');
  String get hleInterestRate => _t('hleInterestRate');
  String get hleLoanTenure => _t('hleLoanTenure');
  String hleYearsShort(int n) => _t('hleYearsShort').replaceFirst('{n}', '$n');
  String get hleMaxEligibility => _t('hleMaxEligibility');
  String get hleMaxEmi => _t('hleMaxEmi');
  String get hleRate => _t('hleRate');
  String hleIncludesExistingEmi(String amt) =>
      _t('hleIncludesExistingEmi').replaceFirst('{amt}', amt);
  String get hleSuggestedLoan => _t('hleSuggestedLoan');
  String hleSuggestedEmi(String amt) =>
      _t('hleSuggestedEmi').replaceFirst('{amt}', amt);
  String get hleAffordabilityTitle => _t('hleAffordabilityTitle');
  String hleIncomeTowardEmi(String pct) =>
      _t('hleIncomeTowardEmi').replaceFirst('{n}', pct);
  String get hleAdviceHigh => _t('hleAdviceHigh');
  String get hleAdviceModerate => _t('hleAdviceModerate');
  String get hleAdviceHealthy => _t('hleAdviceHealthy');

  // Tools - Investment calculator
  String get invCalcTitle => _t('invCalcTitle');
  String get invCalcHeader => _t('invCalcHeader');
  String get invCalcSubtitle => _t('invCalcSubtitle');
  String get invCalcPropertyPrice => _t('invCalcPropertyPrice');
  String get invCalcDownPayment => _t('invCalcDownPayment');
  String get invCalcLoanTerm => _t('invCalcLoanTerm');
  String get invCalcYearsSuffix => _t('invCalcYearsSuffix');
  String get invCalcInterestRate => _t('invCalcInterestRate');
  String get invCalcPerAnnumSuffix => _t('invCalcPerAnnumSuffix');
  String get invCalcExpectedRent => _t('invCalcExpectedRent');
  String get invCalcAppreciationRate => _t('invCalcAppreciationRate');
  String get invCalcSummary => _t('invCalcSummary');
  String get invCalcMonthlyEmi => _t('invCalcMonthlyEmi');
  String get invCalcDownPaymentLabel => _t('invCalcDownPaymentLabel');
  String get invCalcLoanAmount => _t('invCalcLoanAmount');
  String get invCalcTotalInterest => _t('invCalcTotalInterest');
  String get invCalcTotalCost => _t('invCalcTotalCost');
  String get invCalcRoiAnalysis => _t('invCalcRoiAnalysis');
  String get invCalc5YearRoi => _t('invCalc5YearRoi');
  String get invCalc10YearRoi => _t('invCalc10YearRoi');
  String get invCalcGrossYield => _t('invCalcGrossYield');
  String get invCalcNetYield => _t('invCalcNetYield');
  String get invCalcPropertyValue10Yr => _t('invCalcPropertyValue10Yr');
  String get invCalcAnnualRentIncome => _t('invCalcAnnualRentIncome');
  String get invCalcBreakEven => _t('invCalcBreakEven');
  String invCalcBreakEvenYears(int n) =>
      _t('invCalcBreakEvenYears').replaceFirst('{n}', '$n');
  String get invCalcBreakEvenHint => _t('invCalcBreakEvenHint');
  String get invCalcAddRentHint => _t('invCalcAddRentHint');
  String get invCalcNan => _t('invCalcNan');
  String get invCalcMonthlyRent => _t('invCalcMonthlyRent');
  String get invCalcAnnualRent => _t('invCalcAnnualRent');

  // Tools - Property appreciation
  String get propApprTitle => _t('propApprTitle');
  String get propApprHeading => _t('propApprHeading');
  String get propApprSubtitle => _t('propApprSubtitle');
  String get propApprCurrentValue => _t('propApprCurrentValue');
  String get propApprRate => _t('propApprRate');
  String get propApprYears => _t('propApprYears');
  String propApprYearsValue(int n) =>
      _t('propApprYearsValue').replaceFirst('{n}', '$n');
  String get propApprRentYield => _t('propApprRentYield');
  String get propApprFutureValue => _t('propApprFutureValue');
  String get propApprTotalGain => _t('propApprTotalGain');
  String get propApprRentIncomeTotal => _t('propApprRentIncomeTotal');
  String propApprRentSummary(String years, String rate) =>
      _t('propApprRentSummary').replaceFirst('{years}', years).replaceFirst('{rate}', rate);
  String get propApprDisclaimer => _t('propApprDisclaimer');

  // Tools - Property tax
  String get propTaxTitle => _t('propTaxTitle');
  String get propTaxHeader => _t('propTaxHeader');
  String get propTaxSubtitle => _t('propTaxSubtitle');
  String get propTaxPropertyValue => _t('propTaxPropertyValue');
  String get propTaxPropertyValueLabel => _t('propTaxPropertyValueLabel');
  String get propTaxBuiltUpArea => _t('propTaxBuiltUpArea');
  String get propTaxAreaLabel => _t('propTaxAreaLabel');
  String get propTaxAreaHint => _t('propTaxAreaHint');
  String get propTaxState => _t('propTaxState');
  String get propTaxPropertyType => _t('propTaxPropertyType');
  String get propTaxCity => _t('propTaxCity');
  String get propTaxZone => _t('propTaxZone');
  String get propTaxCalculateTax => _t('propTaxCalculateTax');
  String get propTaxAnnualPropertyTax => _t('propTaxAnnualPropertyTax');
  String propTaxRate(String rate) =>
      _t('propTaxRate').replaceFirst('{rate}', rate);
  String propTaxRebate(String amt) =>
      _t('propTaxRebate').replaceFirst('{amt}', amt);
  String propTaxPenalty(String amt) =>
      _t('propTaxPenalty').replaceFirst('{amt}', amt);
  String get propTaxEnterValue => _t('propTaxEnterValue');
  String get propTaxEnterArea => _t('propTaxEnterArea');
  String get propTaxCalcFailed => _t('propTaxCalcFailed');
  String get propTaxConnectionError => _t('propTaxConnectionError');

  // Tools - Stamp duty
  String get sdTitle => _t('sdTitle');
  String get sdHeader => _t('sdHeader');
  String get sdSubtitle => _t('sdSubtitle');
  String get sdPropertyValue => _t('sdPropertyValue');
  String get sdState => _t('sdState');
  String get sdPropertyType => _t('sdPropertyType');
  String get sdBuyerType => _t('sdBuyerType');
  String get sdCalculate => _t('sdCalculate');
  String get sdBreakdown => _t('sdBreakdown');
  String sdPropertyValueLine(String amt) =>
      _t('sdPropertyValueLine').replaceFirst('{amt}', amt);
  String sdStampDutyLine(String rate) =>
      _t('sdStampDutyLine').replaceFirst('{rate}', rate);
  String sdRegistrationFeeLine(String rate) =>
      _t('sdRegistrationFeeLine').replaceFirst('{rate}', rate);
  String get sdSurcharge => _t('sdSurcharge');
  String get sdCess => _t('sdCess');
  String get sdTotalCost => _t('sdTotalCost');
  String get sdShare => _t('sdShare');
  String get sdEnterValidValue => _t('sdEnterValidValue');
  String get sdCalcError => _t('sdCalcError');

  // Tools - Rent vs Buy
  String get rvbTitle => _t('rvbTitle');
  String get rvbHeader => _t('rvbHeader');
  String get rvbSubtitle => _t('rvbSubtitle');
  String get rvbFinancialDetails => _t('rvbFinancialDetails');
  String get rvbPropertyPrice => _t('rvbPropertyPrice');
  String get rvbMonthlyRent => _t('rvbMonthlyRent');
  String get rvbDownPayment => _t('rvbDownPayment');
  String get rvbLoanInterestRate => _t('rvbLoanInterestRate');
  String get rvbMonthlyMaintenance => _t('rvbMonthlyMaintenance');
  String get rvbTenureYears => _t('rvbTenureYears');
  String get rvbRentGrowth => _t('rvbRentGrowth');
  String get rvbPropertyAppreciation => _t('rvbPropertyAppreciation');
  String get rvbCompare => _t('rvbCompare');
  String get rvbBuyingBetter => _t('rvbBuyingBetter');
  String get rvbRentingBetter => _t('rvbRentingBetter');
  String rvbBuyingBetterDesc(int n) => _t('rvbBuyingBetterDesc').replaceFirst('{n}', '$n');
  String rvbRentingBetterDesc(int n) => _t('rvbRentingBetterDesc').replaceFirst('{n}', '$n');
  String get rvbTotalRentPaid => _t('rvbTotalRentPaid');
  String get rvbFuturePropertyValue => _t('rvbFuturePropertyValue');
  String get rvbTotalBuyingCost => _t('rvbTotalBuyingCost');
  String get rvbNetWealthRent => _t('rvbNetWealthRent');
  String get rvbNetWealthBuy => _t('rvbNetWealthBuy');
  String get rvbEnterPriceRent => _t('rvbEnterPriceRent');
  String rvbShareText(int years, String rent, String future, String buy, String rentWealth) =>
      _t('rvbShareText')
          .replaceFirst('{years}', '$years')
          .replaceFirst('{rent}', rent)
          .replaceFirst('{future}', future)
          .replaceFirst('{buy}', buy)
          .replaceFirst('{rentWealth}', rentWealth);

  // Tools - SIP vs Real Estate
  String get sipReTitle => _t('sipReTitle');
  String get sipReHeader => _t('sipReHeader');
  String get sipReSubtitle => _t('sipReSubtitle');
  String get sipReInvestmentDetails => _t('sipReInvestmentDetails');
  String get sipReMonthlySip => _t('sipReMonthlySip');
  String get sipReLumpsum => _t('sipReLumpsum');
  String get sipReTenureYears => _t('sipReTenureYears');
  String get sipReSipReturn => _t('sipReSipReturn');
  String get sipRePropertyAppreciation => _t('sipRePropertyAppreciation');
  String get sipReCompareReturns => _t('sipReCompareReturns');
  String get sipReSipWins => _t('sipReSipWins');
  String get sipReRealEstateWins => _t('sipReRealEstateWins');
  String sipReSipWinsDesc(int n) => _t('sipReSipWinsDesc').replaceFirst('{n}', '$n');
  String sipReRealEstateWinsDesc(int n) => _t('sipReRealEstateWinsDesc').replaceFirst('{n}', '$n');
  String get sipReSipInvestment => _t('sipReSipInvestment');
  String get sipReRealEstateInvestment => _t('sipReRealEstateInvestment');
  String get sipReTotalInvested => _t('sipReTotalInvested');
  String get sipReFinalValue => _t('sipReFinalValue');
  String get sipReTotalGain => _t('sipReTotalGain');
  String get sipReInitialInvestment => _t('sipReInitialInvestment');
  String get sipReEnterAmount => _t('sipReEnterAmount');
  String sipReShareText(int years, String sip, String property) =>
      _t('sipReShareText')
          .replaceFirst('{years}', '$years')
          .replaceFirst('{sip}', sip)
          .replaceFirst('{property}', property);

  // Tools - Construction cost
  String get ccTitle => _t('ccTitle');
  String get ccHeader => _t('ccHeader');
  String get ccSubtitle => _t('ccSubtitle');
  String get ccBuildingDetails => _t('ccBuildingDetails');
  String get ccBuiltUpArea => _t('ccBuiltUpArea');
  String get ccFloors => _t('ccFloors');
  String get ccFinishLevel => _t('ccFinishLevel');
  String get ccLocation => _t('ccLocation');
  String get ccEstimateCost => _t('ccEstimateCost');
  String get ccCostBreakdown => _t('ccCostBreakdown');
  String get ccTotalCost => _t('ccTotalCost');
  String get ccPerSqft => _t('ccPerSqft');
  String get ccMaterial => _t('ccMaterial');
  String get ccLabor => _t('ccLabor');
  String get ccMisc => _t('ccMisc');
  String get ccEnterValidArea => _t('ccEnterValidArea');
  String get ccDisclaimer => _t('ccDisclaimer');
  String ccShareText(String area, String finish, String total, String perSqft) =>
      _t('ccShareText')
          .replaceFirst('{area}', area)
          .replaceFirst('{finish}', finish)
          .replaceFirst('{total}', total)
          .replaceFirst('{perSqft}', perSqft);
  String ccFinishLabel(String key) => _t('ccFinish_$key');
  String ccLocationLabel(String key) => _t('ccLocation_$key');

  // Tools - Title protection
  String get tpTitle => _t('tpTitle');
  String get tpHeader => _t('tpHeader');
  String get tpSubtitle => _t('tpSubtitle');
  String get tpWhatIs => _t('tpWhatIs');
  String get tpWhatIsBody => _t('tpWhatIsBody');
  String get tpNote => _t('tpNote');
  String get tpCoversTitle => _t('tpCoversTitle');
  String get tpCover1 => _t('tpCover1');
  String get tpCover2 => _t('tpCover2');
  String get tpCover3 => _t('tpCover3');
  String get tpCover4 => _t('tpCover4');
  String get tpCover5 => _t('tpCover5');
  String get tpCover6 => _t('tpCover6');
  String get tpNotCovered => _t('tpNotCovered');
  String get tpNot1 => _t('tpNot1');
  String get tpNot2 => _t('tpNot2');
  String get tpNot3 => _t('tpNot3');
  String get tpNot4 => _t('tpNot4');
  String get tpPlansTitle => _t('tpPlansTitle');
  String get tpPlansBody => _t('tpPlansBody');
  String get tpPlanBasic => _t('tpPlanBasic');
  String get tpPlanBasicSub => _t('tpPlanBasicSub');
  String get tpPlanBasicF1 => _t('tpPlanBasicF1');
  String get tpPlanBasicF2 => _t('tpPlanBasicF2');
  String get tpPlanLegal => _t('tpPlanLegal');
  String get tpPlanLegalSub => _t('tpPlanLegalSub');
  String get tpPlanLegalF1 => _t('tpPlanLegalF1');
  String get tpPlanLegalF2 => _t('tpPlanLegalF2');
  String get tpPlanLegalF3 => _t('tpPlanLegalF3');
  String get tpPlanFull => _t('tpPlanFull');
  String get tpPlanFullSub => _t('tpPlanFullSub');
  String get tpPlanFullF1 => _t('tpPlanFullF1');
  String get tpPlanFullF2 => _t('tpPlanFullF2');
  String get tpPlanFullF3 => _t('tpPlanFullF3');
  String get tpFaqTitle => _t('tpFaqTitle');
  String get tpFaq1Q => _t('tpFaq1Q');
  String get tpFaq1A => _t('tpFaq1A');
  String get tpFaq2Q => _t('tpFaq2Q');
  String get tpFaq2A => _t('tpFaq2A');
  String get tpFaq3Q => _t('tpFaq3Q');
  String get tpFaq3A => _t('tpFaq3A');
  String get tpFaq4Q => _t('tpFaq4Q');
  String get tpFaq4A => _t('tpFaq4A');

  // Tools - Property verification
  String get pvTitle => _t('pvTitle');
  String get pvHeader => _t('pvHeader');
  String get pvSubtitle => _t('pvSubtitle');
  String get pvHowItWorks => _t('pvHowItWorks');
  String get pvStep1Title => _t('pvStep1Title');
  String get pvStep1Desc => _t('pvStep1Desc');
  String get pvStep2Title => _t('pvStep2Title');
  String get pvStep2Desc => _t('pvStep2Desc');
  String get pvStep3Title => _t('pvStep3Title');
  String get pvStep3Desc => _t('pvStep3Desc');
  String get pvStep4Title => _t('pvStep4Title');
  String get pvStep4Desc => _t('pvStep4Desc');
  String get pvLevelsTitle => _t('pvLevelsTitle');
  String get pvLevelsNote => _t('pvLevelsNote');
  String get pvBasicTitle => _t('pvBasicTitle');
  String get pvBasicSub => _t('pvBasicSub');
  String get pvBasicF1 => _t('pvBasicF1');
  String get pvBasicF2 => _t('pvBasicF2');
  String get pvBasicF3 => _t('pvBasicF3');
  String get pvBasicPrice => _t('pvBasicPrice');
  String get pvPremiumTitle => _t('pvPremiumTitle');
  String get pvPremiumSub => _t('pvPremiumSub');
  String get pvPremiumF1 => _t('pvPremiumF1');
  String get pvPremiumF2 => _t('pvPremiumF2');
  String get pvPremiumF3 => _t('pvPremiumF3');
  String get pvPremiumF4 => _t('pvPremiumF4');
  String get pvGoldTitle => _t('pvGoldTitle');
  String get pvGoldSub => _t('pvGoldSub');
  String get pvGoldF1 => _t('pvGoldF1');
  String get pvGoldF2 => _t('pvGoldF2');
  String get pvGoldF3 => _t('pvGoldF3');
  String get pvGoldF4 => _t('pvGoldF4');
  String get pvGoldF5 => _t('pvGoldF5');
  String get pvPlatinumTitle => _t('pvPlatinumTitle');
  String get pvPlatinumSub => _t('pvPlatinumSub');
  String get pvPlatinumF1 => _t('pvPlatinumF1');
  String get pvPlatinumF2 => _t('pvPlatinumF2');
  String get pvPlatinumF3 => _t('pvPlatinumF3');
  String get pvPlatinumF4 => _t('pvPlatinumF4');
  String get pvOnRequest => _t('pvOnRequest');
  String get pvBenefitsTitle => _t('pvBenefitsTitle');
  String get pvBenefit1Title => _t('pvBenefit1Title');
  String get pvBenefit1Sub => _t('pvBenefit1Sub');
  String get pvBenefit2Title => _t('pvBenefit2Title');
  String get pvBenefit2Sub => _t('pvBenefit2Sub');
  String get pvBenefit3Title => _t('pvBenefit3Title');
  String get pvBenefit3Sub => _t('pvBenefit3Sub');
  String get pvBenefit4Title => _t('pvBenefit4Title');
  String get pvBenefit4Sub => _t('pvBenefit4Sub');
  String get pvFaqTitle => _t('pvFaqTitle');
  String get pvFaq1Q => _t('pvFaq1Q');
  String get pvFaq1A => _t('pvFaq1A');
  String get pvFaq2Q => _t('pvFaq2Q');
  String get pvFaq2A => _t('pvFaq2A');
  String get pvFaq3Q => _t('pvFaq3Q');
  String get pvFaq3A => _t('pvFaq3A');
  String get pvFaq4Q => _t('pvFaq4Q');
  String get pvFaq4A => _t('pvFaq4A');

  // Tools - Quick send
  String get qsTitle => _t('qsTitle');
  String get qsDisclaimer => _t('qsDisclaimer');
  String get qsPhoneLabel => _t('qsPhoneLabel');
  String get qsMessageLabel => _t('qsMessageLabel');
  String get qsTemplates => _t('qsTemplates');
  String get qsOpenSms => _t('qsOpenSms');
  String get qsOpenWhatsApp => _t('qsOpenWhatsApp');
  String get qsCopyMessage => _t('qsCopyMessage');
  String get qsCopied => _t('qsCopied');
  String get qsInvalidPhone => _t('qsInvalidPhone');
  String get qsNoSmsApp => _t('qsNoSmsApp');
  String get qsNoWhatsApp => _t('qsNoWhatsApp');
  String qsSmsError(String e) => _t('qsSmsError').replaceFirst('{e}', e);
  String qsWhatsAppError(String e) => _t('qsWhatsAppError').replaceFirst('{e}', e);
  String get qsTemplateEmi => _t('qsTemplateEmi');
  String get qsTemplateSiteVisit => _t('qsTemplateSiteVisit');
  String get qsTemplateFollowUp => _t('qsTemplateFollowUp');
  String get qsTemplatePayment => _t('qsTemplatePayment');
  String get qsTplEmiBody => _t('qsTplEmiBody');
  String get qsTplSiteVisitBody => _t('qsTplSiteVisitBody');
  String get qsTplFollowUpBody => _t('qsTplFollowUpBody');
  String get qsTplPaymentBody => _t('qsTplPaymentBody');

  // Tools - RERA lookup
  String get reraTitle => _t('reraTitle');
  String get reraHeader => _t('reraHeader');
  String get reraSubtitle => _t('reraSubtitle');
  String get reraEnterNumber => _t('reraEnterNumber');
  String get reraHint => _t('reraHint');
  String get reraSearchLabel => _t('reraSearchLabel');
  String get reraNoRecord => _t('reraNoRecord');
  String reraNoRecordFor(String q) => _t('reraNoRecordFor').replaceFirst('{q}', q);
  String get reraStatus => _t('reraStatus');
  String get reraBuilder => _t('reraBuilder');
  String get reraApproved => _t('reraApproved');
  String get reraValidTill => _t('reraValidTill');
  String get reraTotalArea => _t('reraTotalArea');
  String get reraTotalUnits => _t('reraTotalUnits');
  String get reraAddress => _t('reraAddress');
  String get reraOurProjects => _t('reraOurProjects');
  String get reraEnterPrompt => _t('reraEnterPrompt');
  String reraShareText(String project, String rera, String status, String builder) =>
      _t('reraShareText')
          .replaceFirst('{project}', project)
          .replaceFirst('{rera}', rera)
          .replaceFirst('{status}', status)
          .replaceFirst('{builder}', builder);

  // Tools - Neighborhood
  String get nhDefaultTitle => _t('nhDefaultTitle');
  String get nhHeader => _t('nhHeader');
  String nhAround(String name) => _t('nhAround').replaceFirst('{name}', name);
  String get nhWalkScore => _t('nhWalkScore');
  String get nhTransitScore => _t('nhTransitScore');
  String get nhLifestyle => _t('nhLifestyle');
  String get nhFailedLoad => _t('nhFailedLoad');
  String get nhRetry => _t('nhRetry');
  String get nhNearby => _t('nhNearby');
  String get nhUnknown => _t('nhUnknown');
  String get nhEducation => _t('nhEducation');
  String get nhHealthcare => _t('nhHealthcare');
  String get nhShoppingDining => _t('nhShoppingDining');
  String get nhTransport => _t('nhTransport');
  String get nhBanking => _t('nhBanking');
  String get nhRecreation => _t('nhRecreation');
  String get nhSafety => _t('nhSafety');
  String get nhServices => _t('nhServices');

  // Tools - News
  String get newsTitle => _t('newsTitle');
  String get newsSubmitTooltip => _t('newsSubmitTooltip');
  String get newsPostFab => _t('newsPostFab');
  String get newsSearchHint => _t('newsSearchHint');
  String get newsClearSearch => _t('newsClearSearch');
  String get newsNoSearchResults => _t('newsNoSearchResults');
  String get newsNoNewsFound => _t('newsNoNewsFound');
  String get newsReadMore => _t('newsReadMore');
  String newsViewsCount(int count) => _t('newsViewsCount').replaceFirst('{count}', '$count');
  String newsSourceLabel(String name) => _t('newsSourceLabel').replaceFirst('{name}', name);
  String get newsOriginalArticle => _t('newsOriginalArticle');
  String get newsSubmitTitle => _t('newsSubmitTitle');
  String get newsSubmitIntro => _t('newsSubmitIntro');
  String get newsTitleFieldLabel => _t('newsTitleFieldLabel');
  String get newsCategoryFieldLabel => _t('newsCategoryFieldLabel');
  String get newsSummaryFieldLabel => _t('newsSummaryFieldLabel');
  String get newsContentFieldLabel => _t('newsContentFieldLabel');
  String get newsCancel => _t('newsCancel');
  String get newsSubmitForReview => _t('newsSubmitForReview');
  String get newsTitleContentRequired => _t('newsTitleContentRequired');
  String get newsSubmitted => _t('newsSubmitted');
  String get newsSubmitFailed => _t('newsSubmitFailed');
  String newsSubmitFailedWithError(String err) => _t('newsSubmitFailedWithError').replaceFirst('{err}', err);
  String get newsTabNews => _t('newsTabNews');
  String get newsTabCompany => _t('newsTabCompany');
  String get newsTabRegulatory => _t('newsTabRegulatory');
  String get newsDefaultCategory => _t('newsDefaultCategory');
  String get newsCategoryMarketTrends => _t('newsCategoryMarketTrends');
  String get newsCategoryCompany => _t('newsCategoryCompany');
  String get newsCategoryRegulatory => _t('newsCategoryRegulatory');
  String get newsCategoryBuyerGuide => _t('newsCategoryBuyerGuide');
  String get newsCategoryLegal => _t('newsCategoryLegal');
  String get newsCategoryProject => _t('newsCategoryProject');
  String get newsCategoryPolicy => _t('newsCategoryPolicy');
  String newsMonthShort(int month) {
    const keys = ['newsMonthJan','newsMonthFeb','newsMonthMar','newsMonthApr','newsMonthMay','newsMonthJun','newsMonthJul','newsMonthAug','newsMonthSep','newsMonthOct','newsMonthNov','newsMonthDec'];
    if (month < 1 || month > 12) return '';
    return _t(keys[month - 1]);
  }

  // Tools - Colony Map
  String get mapTitle => _t('mapTitle');
  String get mapShowMapView => _t('mapShowMapView');
  String get mapShowListView => _t('mapShowListView');
  String get mapFilter => _t('mapFilter');
  String get mapColonyLocations => _t('mapColonyLocations');
  String get mapNoCoordinates => _t('mapNoCoordinates');
  String mapColoniesOnMap(int shown, int total) => _t('mapColoniesOnMap').replaceFirst('{shown}', '$shown').replaceFirst('{total}', '$total');
  String get mapViewDetails => _t('mapViewDetails');
  String get mapDirections => _t('mapDirections');
  String mapPlotsCount(int count) => _t('mapPlotsCount').replaceFirst('{count}', '$count');
  String get mapFilterColonies => _t('mapFilterColonies');
  String get mapAllColonies => _t('mapAllColonies');
  String get mapActiveProjects => _t('mapActiveProjects');
  String get mapUpcomingProjects => _t('mapUpcomingProjects');
  String get mapContactPrice => _t('mapContactPrice');

  // Tools - Site Visit Scheduler
  String get svTitle => _t('svTitle');
  String get svMyVisits => _t('svMyVisits');
  String get svConfirmingVisit => _t('svConfirmingVisit');
  String get svFreeSiteVisit => _t('svFreeSiteVisit');
  String get svExpertAgentSub => _t('svExpertAgentSub');
  String get svFreePickup => _t('svFreePickup');
  String get svExpertAgent => _t('svExpertAgent');
  String get svFlexibleTiming => _t('svFlexibleTiming');
  String get svYourDetails => _t('svYourDetails');
  String get svFullName => _t('svFullName');
  String get svPhoneNumber => _t('svPhoneNumber');
  String get svEmailOptional => _t('svEmailOptional');
  String get svNumGuests => _t('svNumGuests');
  String get svDecreaseGuests => _t('svDecreaseGuests');
  String get svIncreaseGuests => _t('svIncreaseGuests');
  String get svSelectColony => _t('svSelectColony');
  String get svNoColonies => _t('svNoColonies');
  String get svSelectDateTime => _t('svSelectDateTime');
  String get svVisitDate => _t('svVisitDate');
  String get svSelectDate => _t('svSelectDate');
  String get svAvailableSlots => _t('svAvailableSlots');
  String get svNoSlots => _t('svNoSlots');
  String svSlotsLeft(int n) => _t('svSlotsLeft').replaceFirst('{n}', '$n');
  String get svNeedPickup => _t('svNeedPickup');
  String get svFreePickupNote => _t('svFreePickupNote');
  String get svPickupAddress => _t('svPickupAddress');
  String get svAdditionalNotes => _t('svAdditionalNotes');
  String get svNotesHint => _t('svNotesHint');
  String get svVisitSummary => _t('svVisitSummary');
  String get svColony => _t('svColony');
  String get svDate => _t('svDate');
  String get svTime => _t('svTime');
  String get svGuests => _t('svGuests');
  String svPersonCount(int n) => _t(n == 1 ? 'svPersonOne' : 'svPersonMany').replaceFirst('{n}', '$n');
  String get svPickup => _t('svPickup');
  String get svYes => _t('svYes');
  String get svConfirmVisit => _t('svConfirmVisit');
  String get svBookingConfirmed => _t('svBookingConfirmed');
  String svBookingScheduled(String date, String time) => _t('svBookingScheduled').replaceFirst('{date}', date).replaceFirst('{time}', time);
  String svVisitId(String id) => _t('svVisitId').replaceFirst('{id}', id);
  String get svDone => _t('svDone');
  String get svViewMyVisits => _t('svViewMyVisits');
  String get svFailedLoadColonies => _t('svFailedLoadColonies');
  String get svEnterName => _t('svEnterName');
  String get svEnterValidPhone => _t('svEnterValidPhone');
  String get svSelectColonyError => _t('svSelectColonyError');
  String get svSelectDateError => _t('svSelectDateError');
  String get svSelectTimeError => _t('svSelectTimeError');
  String get svEnterPickupAddress => _t('svEnterPickupAddress');
  String get svBookingFailed => _t('svBookingFailed');
  String svBookingFailedWithError(String err) => _t('svBookingFailedWithError').replaceFirst('{err}', err);

  // Tools - Virtual Tour
  String get vtTitle => _t('vtTitle');
  String get vtLoading => _t('vtLoading');
  String get vtWalkthroughs => _t('vtWalkthroughs');
  String get vtHeaderHasTours => _t('vtHeaderHasTours');
  String get vtHeaderNoTours => _t('vtHeaderNoTours');
  String get vtAllTours => _t('vtAllTours');
  String get vtNoWalkthroughs => _t('vtNoWalkthroughs');
  String get vtFeaturedTour => _t('vtFeaturedTour');
  String get vtFeaturedColony => _t('vtFeaturedColony');
  String get vtWatchTour => _t('vtWatchTour');
  String get vtPlanVisit => _t('vtPlanVisit');
  String get vtViews => _t('vtViews');
  String get vtPlots => _t('vtPlots');
  String vtViewsCount(int n) => _t('vtViewsCount').replaceFirst('{n}', '$n');
  String vtPlotsCount(int n) => _t('vtPlotsCount').replaceFirst('{n}', '$n');
  String vtPlotsAvailable(int n) => _t('vtPlotsAvailable').replaceFirst('{n}', '$n');
  String get vtCouldNotOpen => _t('vtCouldNotOpen');
  String get vtOpenVirtualTour => _t('vtOpenVirtualTour');
  String get vtOrBookVisit => _t('vtOrBookVisit');
  String get vtBookVisit => _t('vtBookVisit');
  String vtWalkthroughTitle(String name) => _t('vtWalkthroughTitle').replaceFirst('{name}', name);
  String vtTourDesc(String name, String district) => _t('vtTourDesc').replaceFirst('{name}', name).replaceFirst('{district}', district);
  String vtTourDescNoDistrict(String name) => _t('vtTourDescNoDistrict').replaceFirst('{name}', name);
  String vtExploreDesc(String name, String district) => _t('vtExploreDesc').replaceFirst('{name}', name).replaceFirst('{district}', district);
  String vtExploreDescNoDistrict(String name) => _t('vtExploreDescNoDistrict').replaceFirst('{name}', name);

  // Tools - Property Valuation AI
  String get pvaTitle => _t('pvaTitle');
  String get pvaAnalyzing => _t('pvaAnalyzing');
  String pvaComparingSales(int n) => _t('pvaComparingSales').replaceFirst('{n}', '$n');
  String get pvaAiValuation => _t('pvaAiValuation');
  String get pvaAiSubtitle => _t('pvaAiSubtitle');
  String get pvaAccuracy => _t('pvaAccuracy');
  String get pvaRealTime => _t('pvaRealTime');
  String get pvaData => _t('pvaData');
  String get pvaLocal => _t('pvaLocal');
  String get pvaMarket => _t('pvaMarket');
  String get pvaPropertyDetails => _t('pvaPropertyDetails');
  String get pvaLoadingRates => _t('pvaLoadingRates');
  String get pvaCity => _t('pvaCity');
  String get pvaPropertyType => _t('pvaPropertyType');
  String get pvaPlotArea => _t('pvaPlotArea');
  String get pvaAreaHint => _t('pvaAreaHint');
  String get pvaLocationType => _t('pvaLocationType');
  String get pvaFrontRoadWidth => _t('pvaFrontRoadWidth');
  String pvaFeet(int n) => _t('pvaFeet').replaceFirst('{n}', '$n');
  String get pvaAddressLabel => _t('pvaAddressLabel');
  String get pvaAddressHint => _t('pvaAddressHint');
  String get pvaPlotFeatures => _t('pvaPlotFeatures');
  String get pvaCornerPlot => _t('pvaCornerPlot');
  String get pvaCornerValue => _t('pvaCornerValue');
  String get pvaParkFacing => _t('pvaParkFacing');
  String get pvaParkValue => _t('pvaParkValue');
  String get pvaCalculate => _t('pvaCalculate');
  String get pvaEstimatedValue => _t('pvaEstimatedValue');
  String pvaConfidence(int pct) => _t('pvaConfidence').replaceFirst('{pct}', '$pct');
  String get pvaEstimatedMarketValue => _t('pvaEstimatedMarketValue');
  String pvaExpectedRange(String min, String max) => _t('pvaExpectedRange').replaceFirst('{min}', min).replaceFirst('{max}', max);
  String get pvaPricePerSqft => _t('pvaPricePerSqft');
  String get pvaArea => _t('pvaArea');
  String get pvaTrend => _t('pvaTrend');
  String pvaTrendUp(String pct) => _t('pvaTrendUp').replaceFirst('{pct}', pct);
  String pvaTrendDown(String pct) => _t('pvaTrendDown').replaceFirst('{pct}', pct);
  String get pvaRecentSalesNearby => _t('pvaRecentSalesNearby');
  String get pvaViewAll => _t('pvaViewAll');
  String get pvaViewAllWeb => _t('pvaViewAllWeb');
  String get pvaValuationTips => _t('pvaValuationTips');
  String get pvaEnterArea => _t('pvaEnterArea');
  String get pvaTypePlot => _t('pvaTypePlot');
  String get pvaTypeHouse => _t('pvaTypeHouse');
  String get pvaTypeFlat => _t('pvaTypeFlat');
  String get pvaTypeShop => _t('pvaTypeShop');
  String get pvaTypeFarmhouse => _t('pvaTypeFarmhouse');
  String get pvaLocUrban => _t('pvaLocUrban');
  String get pvaLocSemiUrban => _t('pvaLocSemiUrban');
  String get pvaLocRural => _t('pvaLocRural');

  // Tools - Live Chat
  String get lcTitle => _t('lcTitle');
  String get lcSupportTeam => _t('lcSupportTeam');
  String get lcOffline => _t('lcOffline');
  String get lcTyping => _t('lcTyping');
  String get lcOnline => _t('lcOnline');
  String get lcChatEnded => _t('lcChatEnded');
  String get lcCouldNotStart => _t('lcCouldNotStart');
  String get lcConnectionFailed => _t('lcConnectionFailed');
  String get lcStartConversation => _t('lcStartConversation');
  String get lcTypeToStart => _t('lcTypeToStart');
  String get lcContinuePrevious => _t('lcContinuePrevious');
  String get lcChatWithSupport => _t('lcChatWithSupport');
  String get lcAvailability => _t('lcAvailability');
  String get lcStartNewChat => _t('lcStartNewChat');
  String get lcCallInstead => _t('lcCallInstead');
  String get lcWhatsApp => _t('lcWhatsApp');
  String get lcFeatureInstant => _t('lcFeatureInstant');
  String get lcFeaturePrivate => _t('lcFeaturePrivate');
  String get lcFeatureExpert => _t('lcFeatureExpert');
  String get lcYou => _t('lcYou');
  String get lcBotName => _t('lcBotName');
  String get lcAttachNotSupported => _t('lcAttachNotSupported');
  String get lcTypeMessage => _t('lcTypeMessage');
  String get lcChatEndedHint => _t('lcChatEndedHint');

  // Common - Wallet Hub
  String get whTitle => _t('whTitle');
  String get whRecentTransactions => _t('whRecentTransactions');
  String get whNoTransactions => _t('whNoTransactions');
  String whError(String err) => _t('whError').replaceFirst('{err}', err);
  String get whRetry => _t('whRetry');
  String get whAvailableBalance => _t('whAvailableBalance');
  String get whTransaction => _t('whTransaction');
  String get whLoadFailed => _t('whLoadFailed');

  // Common - Invest
  String get invTitle => _t('invTitle');
  String get invGrowTitle => _t('invGrowTitle');
  String get invGrowDesc => _t('invGrowDesc');
  String get invStatEmi => _t('invStatEmi');
  String get invStatEmiLabel => _t('invStatEmiLabel');
  String get invStatTitle => _t('invStatTitle');
  String get invStatTitleLabel => _t('invStatTitleLabel');
  String get invStatTransparent => _t('invStatTransparent');
  String get invStatTransparentLabel => _t('invStatTransparentLabel');
  String get invOptionsTitle => _t('invOptionsTitle');
  String get invOptPlotTitle => _t('invOptPlotTitle');
  String get invOptPlotDesc => _t('invOptPlotDesc');
  String get invOptConstructionTitle => _t('invOptConstructionTitle');
  String get invOptConstructionDesc => _t('invOptConstructionDesc');
  String get invOptRentalTitle => _t('invOptRentalTitle');
  String get invOptRentalDesc => _t('invOptRentalDesc');
  String get invOptCommercialTitle => _t('invOptCommercialTitle');
  String get invOptCommercialDesc => _t('invOptCommercialDesc');
  String get invDisclaimer => _t('invDisclaimer');
  String get invWhyTitle => _t('invWhyTitle');
  String get invBullet1 => _t('invBullet1');
  String get invBullet2 => _t('invBullet2');
  String get invBullet3 => _t('invBullet3');
  String get invBullet4 => _t('invBullet4');
  String get invBullet5 => _t('invBullet5');
  String get invBullet6 => _t('invBullet6');
  String get invViewPlans => _t('invViewPlans');
  String get invTalkAdvisor => _t('invTalkAdvisor');

  // Common - Privacy & Data
  String get pdTitle => _t('pdTitle');
  String get pdRetry => _t('pdRetry');
  String get pdMarketingConsent => _t('pdMarketingConsent');
  String get pdNotSetYet => _t('pdNotSetYet');
  String get pdGranted => _t('pdGranted');
  String get pdWithdrawn => _t('pdWithdrawn');
  String get pdMarketingSaved => _t('pdMarketingSaved');
  String get pdMarketingWithdrawn => _t('pdMarketingWithdrawn');
  String get pdCouldNotSave => _t('pdCouldNotSave');
  String pdFailed(String err) => _t('pdFailed').replaceFirst('{err}', err);
  String get pdExportTitle => _t('pdExportTitle');
  String get pdCopy => _t('pdCopy');
  String get pdShare => _t('pdShare');
  String get pdExportCopied => _t('pdExportCopied');
  String get pdExportShareSubject => _t('pdExportShareSubject');
  String pdExportFailed(String err) => _t('pdExportFailed').replaceFirst('{err}', err);
  String get pdExportMyData => _t('pdExportMyData');
  String get pdExportSubtitle => _t('pdExportSubtitle');
  String get pdDeleteTitle => _t('pdDeleteTitle');
  String get pdDeleteRequestTitle => _t('pdDeleteRequestTitle');
  String get pdDeleteRequestBody => _t('pdDeleteRequestBody');
  String get pdNotNow => _t('pdNotNow');
  String get pdRequestDeletion => _t('pdRequestDeletion');
  String get pdRequestRecorded => _t('pdRequestRecorded');
  String get pdRequestFailed => _t('pdRequestFailed');
  String get pdCancelDeletionTitle => _t('pdCancelDeletionTitle');
  String get pdCancelDeletionBody => _t('pdCancelDeletionBody');
  String get pdKeepRequest => _t('pdKeepRequest');
  String get pdCancelRequest => _t('pdCancelRequest');
  String get pdDeletionCancelled => _t('pdDeletionCancelled');
  String get pdAccountDeletion => _t('pdAccountDeletion');
  String pdDeletionActive(String scheduled) => _t('pdDeletionActive').replaceFirst('{scheduled}', scheduled);
  String get pdDeletionActiveNoDate => _t('pdDeletionActiveNoDate');
  String get pdDeletionInfo => _t('pdDeletionInfo');
  String get pdCancelDeletionRequest => _t('pdCancelDeletionRequest');
  String get pdRequestAccountDeletion => _t('pdRequestAccountDeletion');
  String get pdConsentHistory => _t('pdConsentHistory');
  String pdConsentRecords(int n) => _t('pdConsentRecords').replaceFirst('{n}', '$n');
  String get pdNoConsentHistory => _t('pdNoConsentHistory');
  String get pdOpenPrivacyPolicy => _t('pdOpenPrivacyPolicy');

  // Common - small UI fixes
  String get appBrandName => _t('appBrandName');
  String get profileRegistryPayouts => _t('profileRegistryPayouts');
  String get profileSecuritySection => _t('profileSecuritySection');

  // Profile - Registry & Security section
  String get profileMyBookingsRegistry => _t('profileMyBookingsRegistry');
  String get profileTrackAllotment => _t('profileTrackAllotment');
  String get profileDemandLetters => _t('profileDemandLetters');
  String get profileDemandLettersSub => _t('profileDemandLettersSub');
  String get profileEmiSchedule => _t('profileEmiSchedule');
  String get profileEmiScheduleSub => _t('profileEmiScheduleSub');
  String get profilePayoutBatches => _t('profilePayoutBatches');
  String get profilePayoutBatchesSub => _t('profilePayoutBatchesSub');
  String get profileSiteWorkProgress => _t('profileSiteWorkProgress');
  String get profileSiteWorkProgressSub => _t('profileSiteWorkProgressSub');
  String get profileMaterialStock => _t('profileMaterialStock');
  String get profileMaterialStockSub => _t('profileMaterialStockSub');
  String get profileSiteVisits => _t('profileSiteVisits');
  String get profileSiteVisitsSub => _t('profileSiteVisitsSub');
  String get profileTwoFactor => _t('profileTwoFactor');
  String get profileTwoFactorSub => _t('profileTwoFactorSub');
  String get profilePrivacyData => _t('profilePrivacyData');
  String get profilePrivacyDataSub => _t('profilePrivacyDataSub');
  String get profileBecomeAssociate => _t('profileBecomeAssociate');
  String get profileBecomeAssociateSub => _t('profileBecomeAssociateSub');

  // Small leftovers
  String get offersBookNow => _t('offersBookNow');
  String get teamLinkedIn => _t('teamLinkedIn');
  String get teamTwitterX => _t('teamTwitterX');
  String get ragAiAssistantTitle => _t('ragAiAssistantTitle');
  String get ragTyping => _t('ragTyping');
  String get ragAskHint => _t('ragAskHint');
  String get arPlotPreviewTitle => _t('arPlotPreviewTitle');
  String get arBrowseColonies => _t('arBrowseColonies');

  // RAG chat
  String get ragGreeting => _t('ragGreeting');
  String get ragGreetingShort => _t('ragGreetingShort');
  String get ragClearChat => _t('ragClearChat');
  String get ragNoResponse => _t('ragNoResponse');
  String get ragUnknownError => _t('ragUnknownError');
  String ragError(String err) => _t('ragError').replaceFirst('{err}', err);

  /// Translates a home-screen tool label by its English source text.
  /// Unknown labels fall back to the English text - never a raw key.
  String toolLabel(String english) =>
      _toolLabels[languageCode]?[english] ?? english;

  /// Profile feature labels share the tool-label dictionary (same English
  /// source strings); unknown labels fall back to English.
  String featureLabel(String english) => toolLabel(english);

  static const Map<String, Map<String, String>> _toolLabels = {
    'hi': {
      'Discover': 'डिस्कवर',
      'Site Visit': 'साइट विज़िट',
      'Maintenance': 'मेंटेनेंस',
      'Helpdesk': 'हेल्पडेस्क',
      'Township Ops': 'टाउनशिप Ops',
      'Solar Subsidy': 'सोलर सब्सिडी',
      'Registry Appt': 'रजिस्ट्री अपॉइंटमेंट',
      'Stamp Duty': 'स्टांप ड्यूटी',
      'Plot Convert': 'प्लॉट कन्वर्ट',
      'FAQs': 'सामान्य सवाल',
      'Reviews': 'रिव्यू',
      'Saved Search': 'सेव्ड सर्च',
      'Compare': 'तुलना',
      'Insurance': 'बीमा',
      'E-Mandate': 'ई-मैंडेट',
      'Agreements': 'एग्रीमेंट',
      'About': 'हमारे बारे में',
      'Blog': 'ब्लॉग',
      'Careers': 'करियर',
      'How It Works': 'कैसे काम करता है',
      'Services': 'सेवाएँ',
      'Tools Hub': 'टूल्स हब',
      'Projects': 'प्रोजेक्ट्स',
      'Buy': 'खरीदें',
      'Sell': 'बेचें',
      'Rent': 'किराए पर',
      'Invest': 'निवेश',
      'Referral Earnings': 'रेफरल कमाई',
      'Offers': 'ऑफर',
      'Activate Wallet': 'वॉलेट चालू करें',
      'Gallery': 'गैलरी',
      'Contact': 'संपर्क',
      'Team': 'टीम',
      'Privacy': 'प्राइवेसी',
      'Neighborhood': 'आस-पास',
      'Virtual Tour': 'वर्चुअल टूर',
      'News': 'न्यूज़',
      'Messages': 'मैसेज',
      'Registry': 'रजिस्ट्री',
      'Demand': 'डिमांड',
      'Houses': 'मकान',
      'Flats': 'फ्लैट',
      'Shops': 'दुकान',
      'Payment History': 'भुगतान इतिहास',
      'Property Alerts': 'प्रॉपर्टी अलर्ट',
      'Compare Properties': 'प्रॉपर्टी तुलना',
      'Testimonials': 'ग्राहक राय',
      'Language': 'भाषा',
      'Property Insurance': 'प्रॉपर्टी बीमा',
      'NACH / e-Mandate': 'NACH / ई-मैंडेट',
      'Agreements & E-Sign': 'एग्रीमेंट और ई-साइन',
      'Stamp Duty Calculator': 'स्टांप ड्यूटी कैल्कुलेटर',
      'Plot Converter': 'प्लॉट कन्वर्टर',
      'About Us': 'हमारे बारे में',
      'Services Directory': 'सेवा डायरेक्टरी',
      'Our Projects': 'हमारे प्रोजेक्ट्स',
      'More Features': 'और सुविधाएँ',
      'Quick Actions': 'त्वरित काम',
      'Share Referral Code': 'रेफरल कोड शेयर करें',
      'Help & Support': 'मदद और सहायता',
      'Get assistance with your account': 'अपने खाते के लिए सहायता पाएँ',
      'Rate This App': 'ऐप को रेट करें',
      'Share your feedback on the store': 'स्टोर पर अपनी राय दें',
      'Registry & Payouts': 'रजिस्ट्री और भुगतान',
      'My Bookings & Registry': 'मेरी बुकिंग और रजिस्ट्री',
      'Demand Letters': 'डिमांड लेटर',
      'EMI Schedule': 'EMI शेड्यूल',
      'Payout Batches': 'पेआउट बैच',
      'Site Work Progress': 'साइट काम की प्रगति',
      'Material Stock': 'मटेरियल स्टॉक',
      'Staff Portal': 'स्टाफ पोर्टल',
      'Associate Portal': 'एसोसिएट पोर्टल',
      'Admin Panel': 'एडमिन पैनल',
      'My Tasks': 'मेरे टास्क',
      'Attendance': 'अटेंडेंस',
      'Quick Send': 'क्विक सेंड',
      'Support Tickets': 'सपोर्ट टिकट',
      'View Status': 'स्थिति देखें',
      'Start KYC Verification': 'KYC वेरिफिकेशन शुरू करें',
      // Customer dashboard quick-action tiles (exact English source text,
      // newlines included, so they resolve through toolLabel()).
      'Discover\nHomes': 'डिस्कवर\nहोम',
      'Verified\nPlots': 'वेरिफाइड\nप्लॉट',
      'Browse\nTownships': 'टाउनशिप\nदेखें',
      'Book\nSite Visit': 'साइट विज़िट\nबुक करें',
      'Festive\nOffers': 'त्योहार\nऑफर',
      'Live Plot\nAuctions': 'लाइव प्लॉट\nनीलामी',
      'AI\nAssistant': 'AI\nअसिस्टेंट',
      'For You': 'आपके लिए',
      'My\nContacts': 'मेरे\nसंपर्क',
      'Buyer\nMessages': 'खरीदार\nमैसेज',
      'Home\nLoan': 'होम\nलोन',
      'My\nListings': 'मेरी\nलिस्टिंग',
      'My\nInvestments': 'मेरे\nनिवेश',
      'My\nBookings': 'मेरी\nबुकिंग',
      'Pay\nEMI': 'EMI\nभरें',
      'My\nWallet': 'मेरा\nवॉलेट',
      'Follow-\nups': 'फॉलो-\nअप',
      'Digital\nPassbook': 'डिजिटल\nपासबुक',
      'Milestone\nJourney': 'माइलस्टोन\nयात्रा',
      'Registry\nAppointment': 'रजिस्ट्री\nअपॉइंटमेंट',
      'SRO Registry\nDesk': 'SRO रजिस्ट्री\nडेस्क',
      'Site\nTimelapse': 'साइट\nटाइमलैप्स',
      'Digital\nAllotment': 'डिजिटल\nअलॉटमेंट',
      'Maintenance\nDues': 'मेंटेनेंस\nबकाया',
      'Resident\nHelpdesk': 'रेसिडेंट\nहेल्पडेस्क',
      'Plot\nTransfer': 'प्लॉट\nट्रांसफर',
      'Solar\nSubsidy': 'सोलर\nसब्सिडी',
      'Loan\nClose 5%': 'लोन\nक्लोज़ 5%',
      'NRI Global\nDesk': 'NRI ग्लोबल\nडेस्क',
      'Alert\nPreferences': 'अलर्ट\nसेटिंग्स',
      // Tools hub categories
      'Outreach': 'आउटरीच',
      'Financial Calculators': 'फाइनेंशियल कैल्कुलेटर',
      'Property Tools': 'प्रॉपर्टी टूल्स',
      'Documentation': 'डॉक्युमेंटेशन',
      'Insurance & Protection': 'बीमा और सुरक्षा',
      // Tools hub / How it works tool names
      'EMI Calculator': 'EMI कैल्कुलेटर',
      'Home Loan Eligibility': 'होम लोन पात्रता',
      'Property Tax Calculator': 'प्रॉपर्टी टैक्स कैल्कुलेटर',
      'Rental Yield Calculator': 'रेंटल यील्ड कैल्कुलेटर',
      'Capital Gains Calculator': 'कैपिटल गेन्स कैल्कुलेटर',
      'Property Appreciation': 'प्रॉपर्टी मूल्य वृद्धि',
      'GST Calculator': 'GST कैल्कुलेटर',
      'SIP vs Real Estate': 'SIP बनाम रियल एस्टेट',
      'PMAY Subsidy Checker': 'PMAY सब्सिडी चेकर',
      'Property Valuation': 'प्रॉपर्टी वैल्यूएशन',
      'Construction Cost Estimator': 'कंस्ट्रक्शन कॉस्ट एस्टिमेटर',
      'Rent vs Buy Calculator': 'किराया बनाम खरीद कैल्कुलेटर',
      'RERA Lookup': 'RERA लुकअप',
      'Neighborhood Analysis': 'आस-पास का विश्लेषण',
      'Scan QR Code': 'QR कोड स्कैन करें',
      'Document Gallery': 'डॉक्युमेंट गैलरी',
      'Agreement Generator': 'एग्रीमेंट जेनरेटर',
      'Document E-Sign': 'डॉक्युमेंट ई-साइन',
      'NACH Mandate Setup': 'NACH मैंडेट सेटअप',
      'Terms & Conditions': 'नियम और शर्तें',
      'Legal Services': 'कानूनी सेवाएँ',
      'Disclaimer': 'डिस्क्लेमर',
      'Cancellation Policy': 'कैंसलेशन पॉलिसी',
      'Title Protection': 'टाइटल प्रोटेक्शन',
      'Area Converter': 'एरिया कन्वर्टर',
    },
  };

  /// English tool description -> Hindi. Only the strings the Tools Hub
  /// actually shows are listed; anything else falls back to English.
  static const Map<String, Map<String, String>> _toolDescriptions = {
    'hi': {
      'SMS / WhatsApp from your own phone (one tap)':
          'अपने फोन से SMS / WhatsApp (एक टैप)',
      'Calculate monthly loan payments': 'मासिक लोन भुगतान की गणना करें',
      'Check how much you can borrow': 'देखें आप कितना लोन ले सकते हैं',
      'Estimate registration costs': 'रजिस्ट्री खर्च का अनुमान लगाएँ',
      'Calculate annual property tax': 'सालाना प्रॉपर्टी टैक्स की गणना करें',
      'ROI on rental property': 'किराए की प्रॉपर्टी पर ROI',
      'Tax on property sale profit': 'प्रॉपर्टी बेचने के मुनाफ़े पर टैक्स',
      'Future value with appreciation + rent':
          'मूल्यवृद्धि + किराए के साथ भविष्य की कीमत',
      'GST on property transactions': 'प्रॉपर्टी लेन-देन पर GST',
      'Compare investment returns': 'निवेश रिटर्न की तुलना करें',
      'Indicative income band + documents': 'अनुमानित आय वर्ग + दस्तावेज़',
      'AI-powered price estimation': 'AI से कीमत का अनुमान',
      'Convert area units instantly': 'एरिया यूनिट तुरंत बदलें',
      'Estimate building costs': 'निर्माण खर्च का अनुमान लगाएँ',
      'Which is better for you?': 'आपके लिए कौन बेहतर है?',
      'Verify project registration': 'प्रोजेक्ट रजिस्ट्रेशन जाँचें',
      'Schools, hospitals & more': 'स्कूल, अस्पताल और बहुत कुछ',
      '360° property walkthrough': '360° प्रॉपर्टी वॉकथ्रू',
      'Open property or referral links from a QR':
          'QR से प्रॉपर्टी या रेफरल लिंक खोलें',
      'Sample agreements & forms': 'सैंपल एग्रीमेंट और फॉर्म',
      'Create legal documents': 'कानूनी दस्तावेज़ बनाएँ',
      'Sign documents digitally': 'दस्तावेज़ डिजिटल रूप से साइन करें',
      'Auto EMI payments': 'ऑटो EMI भुगतान',
      'Read our terms of use': 'हमारे उपयोग की शर्तें पढ़ें',
      'Property legal assistance': 'प्रॉपर्टी कानूनी सहायता',
      'Read our disclaimer': 'हमारा डिस्क्लेमर पढ़ें',
      'Booking cancellation rules': 'बुकिंग कैंसलेशन के नियम',
      'Compare & buy insurance': 'बीमा तुलना करें और खरीदें',
      'Legal title insurance': 'लीगल टाइटल बीमा',
    },
  };

  static const Map<String, Map<String, String>> _values = {
    'en': {
      'navHome': 'Home',
      'navColonies': 'Colonies',
      'navPlots': 'Plots',
      'navProperties': 'Properties',
      'navProfile': 'Profile',
      'notifications': 'Notifications',
      'languageTitle': 'Language Settings',
      'phaseOneNote':
          'Hindi currently covers the app shell (navigation and this screen). '
              'Other screens are being translated in phases, so some screens '
              'still appear in English.',
      'notificationsTitle': 'Notifications',
      'markAllRead': 'Mark All Read',
      'readAll': 'Read All',
      'allMarkedRead': 'All notifications marked as read',
      'filterAll': 'All',
      'filterUnread': 'Unread',
      'filterRead': 'Read',
      'filterBookings': 'Bookings',
      'filterPayments': 'Payments',
      'filterSystem': 'System',
      'allCaughtUp': "You're all caught up!",
      'noNotifications': 'No notifications yet',
      'allReadHint': 'All notifications have been read',
      'notificationsHint':
          'Notifications about your bookings, payments, and updates will appear here.',
      'somethingWentWrong': 'Something went wrong',
      'couldNotLoadNotifications':
          'Could not load notifications. Please check your connection and try again.',
      'couldNotLoadTryAgain': 'Could not load notifications. Please try again.',
      'retry': 'Retry',
      'failedToRemoveItem': 'Failed to remove: {error}',
      'networkErrorWithDetails': 'Network error: {error}',
      'genericErrorWithDetails': 'Error: {error}',
      'couldNotLoadAttendanceHistory': 'Could not load attendance history. Please retry.',
      'confirmAction': 'Confirm',
      'saveDeclaration': 'Save Declaration',
      'saveTaxRegime': 'Save Tax Regime',
      'pinnedLabel': 'Pinned',
      'markAsRead': 'Mark as read',
      'holidayCalendar': 'Holiday Calendar',
      'halfDay': 'HALF DAY',
      'previousLabel': 'Previous',
      'nextLabel': 'Next',
      'compareProperties': 'Compare Properties',
      'addProperty': 'Add Property',
      'postProperty': 'Post Property',
      'earnMoreByPostingProperties': 'Earn more by posting properties!',
      'priceWithValue': 'Price: {value}',
      'statusWithValue': 'Status: {value}',
      'resetAllFilters': 'Reset All',
      'searchPropertiesHint': 'Search properties...',
      'maxThreePropertiesCompare': 'Max 3 properties for comparison',
      'noAppToOpenFile': 'No app available to open this file',
      'couldNotLoadPassbookWithError': 'Could not load passbook.\n{error}',
      'noInstallmentsRecordedYet': 'No installments recorded yet',
      'couldNotReportIssue': 'Could not report issue. {error}',
      'couldNotOpenFilePicker': 'Could not open the file picker: {error}',
      'errorWithValue': 'Error: {error}',
      'documentCannotBeOpenedYet': 'This document cannot be opened from the app yet',
      'noAppAvailableToOpenFile': 'No app available to open this file',
      'couldNotDownloadDocument': 'Could not download document: {error}',
      'noFileAvailableForDocument': 'No file available for this document yet',
      'couldNotOpenDocument': 'Could not open this document',
      'noReceiptDataAvailable': 'No receipt data available',
      'receiptTitle': 'Receipt',
      'generatingReceipt': 'Generating receipt...',
      'failedToGenerateReceipt': 'Failed to generate receipt',
      'sharePdf': 'Share PDF',
      'driveUploadNotSetUpUseSharePdf': 'Direct Drive upload is not set up yet. Use Share PDF above and choose Drive to save this receipt there.',
      'saveToDrive': 'Save to Drive',
      'yourApsDreamHomeReceipt': 'Your APS Dream Home receipt',
      'commissionsTitle': 'Commissions',
      'monthProjectionEstimate': 'Month Projection (ESTIMATE)',
      'noApprovedCommissionThisMonthProjection': 'No approved commission this month yet - projection not available.',
      'monthProjectionSummary': 'This month {earned} ({count} rows) • avg {avg} per row • 2 more similar rows = {estimate}',
      'projectionDisclaimer': 'This is only an average of your own approved ledger rows - not guaranteed.',
      'myCommissionLedger': 'My Commission Ledger',
      'noCommissionEntryYet': 'No commission entry yet.',
      'leadToCashTitle': 'Lead-to-Cash',
      'myPipelineFunnel': 'My Pipeline Funnel',
      'leadsLabel': 'Leads',
      'siteVisitLabel': 'Site visit',
      'convertedLabel': 'Converted',
      'timingLabel': 'Timing',
      'leadToSiteVisit': 'Lead → site visit',
      'leadToConversion': 'Lead → conversion',
      'visitToConvertRate': 'Visit → convert rate',
      'visitsAmongLeadsNote': 'among leads with visits',
      'stuckLeadsUntouchedCount': 'Stuck leads (untouched 30+ days) • {count}',
      'noStuckLead': 'No stuck leads.',
      'daysShort': '{value} days',
      'daysWithSamples': '{days} days (n={samples})',
      'leadFallback': 'Lead',
      'paymentTitle': 'Payment',
      'useUpiInstead': 'Use UPI Instead',
      'useUpiInsteadBody': 'Card and Net Banking will be available soon. Please use one of the UPI options (GPay, PhonePe, Paytm) above to complete your payment instantly.',
      'okUseUpi': 'OK, Use UPI',
      'cashPaymentTitle': 'Cash Payment',
      'visitOfficeToCompletePayment': 'Please visit our office to complete the payment:',
      'cashReceiptSubmitNote': 'Submit the receipt number you received after paying cash on your EMI Schedule page. The payment will be cleared only after verification by the accounts team.',
      'noPaymentRecordedYetCashOffice': 'No payment has been recorded yet. Please complete the cash payment at our office - your booking status updates after verification.',
      'understood': 'Understood',
      'paymentSuccessfulTitle': 'Payment Successful!',
      'paymentProcessedSuccessfully': 'Your payment has been processed successfully.',
      'transactionIdValue': 'Transaction ID: {id}',
      'viewConfirmation': 'View Confirmation',
      'viewBookings': 'View Bookings',
      'payAtOffice': 'Pay at office',
      'propertiesTitle': 'Properties',
      'searchProperties': 'Search properties...',
      'discoverModeSwipe': 'Discover Mode (Swipe)',
      'filterTooltip': 'Filter',
      'clearSearch': 'Clear search',
      'errorLoadingProperties': 'Error Loading Properties',
      'filterAndSort': 'Filter & Sort',
      'sortBy': 'Sort By',
      'allLabel': 'All',
      'availableStatus': 'Available',
      'bookedStatus': 'Booked',
      'soldStatus': 'Sold',
      'holdStatus': 'Hold',
      'titleSortLabel': 'Title',
      'applyLabel': 'Apply',
      'propertyStatusUpdated': 'Property status updated',
      'statusUpdateFailed': 'Status update failed',
      'mlmDashboardTitle': 'MLM Dashboard',
      'viewTeamGenealogy': 'View Team Genealogy',
      'monthlyRewardsDashboard': 'Monthly Rewards Dashboard',
      'digitalDocumentLocker': 'Digital Document Locker',
      'gpsSiteVisitTracker': 'GPS Site Visit Tracker',
      'autoPayoutPanel': 'Auto Payout Panel',
      'requestPayout': 'Request Payout',
      'recentCommissions': 'Recent Commissions',
      'noCommissionsYet': 'No Commissions Yet',
      'startMakingSalesToEarn': 'Start making sales to earn commissions',
      'targetProgress': 'Target Progress',
      'commissionOverview': 'Commission Overview',
      'pendingLabel': 'Pending',
      'mlmBusinessRules': 'MLM Business Rules',
      'differentialCommissionSystem': 'Differential Commission System',
      'yourCommissionFormula': 'Your commission = (Your Rank %) - (Downline Rank %)',
      'targetWithValue': 'Target: {value}',
      'autoDialerTitle': 'Auto-Dialer',
      'failedToLoadDataWithError': 'Failed to load data: {error}',
      'callingName': 'Calling {name}...',
      'cannotOpenPhoneDialer': 'Cannot open phone dialer',
      'whatsappNotInstalled': 'WhatsApp not installed',
      'openingSmsFor': 'Opening SMS for {name}...',
      'callCancelled': 'Call cancelled',
      'failedToCancelWithError': 'Failed to cancel: {error}',
      'templatesLabel': 'Templates',
      'bulkOperations': 'Bulk Operations',
      'voiceAiAgent': 'Voice AI Agent',
      'processQueue': 'Process Queue',
      'refreshLabel': 'Refresh',
      'scheduledLabel': 'Scheduled',
      'completedLabel': 'Completed',
      'failedLabel': 'Failed',
      'connectedLabel': 'Connected',
      'callAnalytics30d': 'Call Analytics (30d)',
      'voiceAi': 'Voice AI',
      'totalLabel': 'Total',
      'noScheduledCalls': 'No scheduled calls',
      'noCallHistory': 'No call history',
      'aiSchedulingDone': 'AI scheduling done',
      'aiAgentTitle': 'AI Agent',
      'aiAgentsTitle': 'AI Agents',
      'customerSupportLabel': 'Customer Support',
      'handleInquiriesComplaints': 'Handle inquiries & complaints',
      'leadsTitle': 'Leads',
      'voiceToLeadTooltip': 'Voice-to-Lead',
      'searchLeadsHint': 'Search leads...',
      'noLeadsFound': 'No Leads Found',
      'tryAdjustingFiltersOrSearch': 'Try adjusting your filters or search terms',
      'addYourFirstLeadToGetStarted': 'Add your first lead to get started',
      'errorLoadingLeads': 'Error Loading Leads',
      'leadStatusUpdated': 'Lead status updated',
      'processingLeadData': 'Processing lead data...',
      'markAsNew': 'Mark as New',
      'markAsContacted': 'Mark as Contacted',
      'markAsInterested': 'Mark as Interested',
      'markAsNotInterested': 'Mark as Not Interested',
      'markAsConverted': 'Mark as Converted',
      'noActiveVisitToConfirm': 'No active visit to confirm',
      'confirmVisitTitle': 'Confirm Visit',
      'feedbackLabel': 'Feedback',
      'observationsFromVisitHint': 'Observations from the visit...',
      'submitWithPhotos': 'Submit with Photos',
      'visitConfirmedWithPhotosCount': 'Visit confirmed with {count} photo(s)',
      'visitCompletedWithPhotos': 'Visit completed with photos',
      'visitConfirmationFailed': 'Visit confirmation failed',
      'gpsSiteTracking': 'GPS Site Tracking',
      'liveLabel': 'LIVE',
      'startTracking': 'Start Tracking',
      'confirmWithAiPhotos': 'Confirm with AI Photos',
      'currentLocation': 'Current Location',
      'distanceToSite': 'Distance to Site',
      'shareOnWhatsApp': 'Share on WhatsApp',
      'viewPackages': 'View Packages',
      'yourNameRequiredHint': 'Your Name *',
      'phoneNumberRequiredHint': 'Phone Number *',
      'messageOptionalHint': 'Message (optional)',
      'nameAndPhoneRequired': 'Name and phone are required',
      'inquirySentSuccessfully': 'Inquiry sent successfully!',
      'failedToSendWithError': 'Failed to send: {error}',
      'propertyDetailsTitle': 'Property Details',
      'noPropertyOrPlotFound': 'No property or plot with ID {id} exists. The listing may have been removed or the link is old.',
      'viewFullGallery': 'View Full Gallery',
      'addNewLead': 'Add New Lead',
      'addLead': 'Add Lead',
      'enterLeadName': 'Enter lead name',
      'enterPhoneNumber': 'Enter phone number',
      'enterEmailAddress': 'Enter email address',
      'propertyInterestHintExample': 'e.g., 3 BHK Apartment, Residential Plot',
      'enterBudgetAmount': 'Enter budget amount',
      'additionalNotesAboutLead': 'Additional notes about the lead',
      'pleaseEnterLeadName': 'Please enter lead name',
      'pleaseEnterValid10DigitPhoneNumber': 'Please enter a valid 10-digit phone number',
      'pleaseEnterValidBudgetAmount': 'Please enter a valid budget amount',
      'timelineLabel': 'Timeline',
      'lastUpdatedLabel': 'Last Updated',
      'crmPipeline': 'CRM Pipeline',
      'leadManagementFollowUps': 'Lead management & follow-ups',
      'newLead': 'New Lead',
      'noPipelineStagesConfigured': 'No pipeline stages configured',
      'noLeadsInStage': 'No leads in {stage}',
      'searchLeads': 'Search leads...',
      'clearAll': 'Clear all',
      'sourceWebsite': 'Source: Website',
      'sourceWhatsApp': 'Source: WhatsApp',
      'sourceWalkIn': 'Source: Walk-in',
      'priorityHigh': 'Priority: High',
      'priorityMedium': 'Priority: Medium',
      'hotLeads': 'Hot Leads',
      'warmLeads': 'Warm Leads',
      'coldLeads': 'Cold Leads',
      'noPendingTasks': 'No pending tasks',
      'createFollowUpsFromLeadDetail': 'Create follow-ups from lead detail',
      'taskCompleted': 'Task completed',
      'bySource': 'By Source',
      'byPriority': 'By Priority',
      'pipelineOverview': 'Pipeline Overview',
      'leadUpdated': 'Lead updated',
      'failedToUpdateLeadTryAgain': 'Failed to update lead. Please try again.',
      'sourceLabel': 'Source',
      'budgetRangeExample': 'Budget Range (e.g. 10-25L)',
      'locationPreferenceLabel': 'Location Preference',
      'leadCreatedMessage': 'Lead created: {name}',
      'createLead': 'Create Lead',
      'leadAssignTitle': 'Assign Lead',
      'noEmployeeFound': 'No employee found',
      'noInteractionsYet': 'No interactions yet',
      'addInteractionType': 'Add {type}',
      'outboundLabel': 'Outbound',
      'inboundLabel': 'Inbound',
      'interactionAdded': 'Interaction added',
      'saveLabel': 'Save',
      'markLeadAsLostTitle': 'Mark lead as lost?',
      'markLeadAsLostBody': '{name} will move to the Lost stage. You can move it back any time with the stage swipe or edit form.',
      'markLostAction': 'Mark Lost',
      'couldNotMoveLeadRetry': 'Could not move this lead. Please retry.',
      'leadMovedToStage': 'Lead moved to {stage}',
      'cancelLabel': 'Cancel',
      'retryLabel': 'Retry',
      'budgetRangeLabel': 'Budget Range',
      'selectStage': 'Select Stage',
      'mobileAppLabel': 'Mobile app',
      'websiteLabel': 'Website',
      'walkInLabel': 'Walk-in',
      'referenceLabel': 'Reference',
      'nameRequiredShort': 'Name is required',
      'candidateSearchHint': 'Search candidate name, email or application no.',
      'jobApplicationsDetailHint': 'Tap to view details, interviews and offers',
      'scheduleInterview': 'Schedule Interview',
      'roundNumber': 'Round Number *',
      'roundType': 'Round Type *',
      'interviewerLabel': 'Interviewer *',
      'interviewType': 'Interview Type *',
      'scheduledAtLabel': 'Scheduled At *',
      'durationMinutes': 'Duration (minutes)',
      'meetingLinkLabel': 'Meeting Link',
      'interviewerRequired': 'Interviewer is required',
      'scheduledAtRequired': 'Scheduled At is required',
      'interviewFeedback': 'Interview Feedback',
      'ratingLabel': 'Rating',
      'strongHire': 'Strong Hire',
      'hireLabel': 'Hire',
      'noHire': 'No Hire',
      'submitFeedback': 'Submit Feedback',
      'createOfferDraft': 'Create Offer (Draft)',
      'createDraftOffer': 'Create Draft Offer',
      'requiredFieldsFill': 'Please fill required fields',
      'noInterviewsScheduled': 'No interviews scheduled',
      'coverLetterLabel': 'Cover Letter',
      'interviewsLabel': 'Interviews',
      'scheduleLabel': 'Schedule',
      'sendOffer': 'Send Offer',
      'acceptOffer': 'Accept Offer',
      'offerAccepted': 'Offer Accepted',
      'createOffer': 'Create Offer',
      'offerLetterLabel': 'Offer Letter',
      'updateStatus': 'Update Status',
      'newDisbursementRequest': 'New disbursement request',
      'approvedRaBill': 'Approved RA bill *',
      'milestoneEvidencePhoto': 'Milestone evidence (photo) *',
      'billAndEvidenceRequired': 'Bill and evidence progress are both required',
      'submitLabel': 'Submit',
      'submitNotDoneWithError': 'Could not submit: {error}',
      'detailAndActionsHint': 'Tap to view details and actions',
      'newSubmissionLabel': 'New Submission',
      'verifyRequestTitle': 'Verify request',
      'gpsLatitude': 'GPS Latitude',
      'gpsLongitude': 'GPS Longitude',
      'accuracyMeters': 'Accuracy (m)',
      'geoNote': 'Geo note',
      'verifyLabel': 'Verify',
      'recordApprovalQuestion': 'Record approval?',
      'approvalNoteOptional': 'Approval note (optional)',
      'approveLabel': 'Approve',
      'reasonRequired': 'Reason is required',
      'recordBankRelease': 'Record bank release',
      'bankUtrReference': 'Bank UTR / reference *',
      'bankUtrReferenceRequired': 'Bank UTR/reference is required',
      'recordRelease': 'Record Release',
      'actionsLabel': 'Actions',
      'returnLabel': 'Return',
      'rejectLabel': 'Reject',
      'transitionsLabel': 'Transitions',
      'noTransitionsYet': 'No transitions yet',
      'noDocumentsInLocker': 'No documents in locker',
      'digitalRegistryLocker': 'Digital Registry Locker',
      'captureDocumentUsingCamera': 'Capture document using camera',
      'chooseFromGallery': 'Choose from Gallery',
      'selectExistingDocumentImage': 'Select existing document image',
      'documentTypeInfo': 'Document Type Info',
      'uploadingDocument': 'Uploading document...',
      'documentUploadedSuccessfully': 'Document uploaded successfully!',
      'uploadFailedWithError': 'Upload failed: {error}',
      'documentTypeLabel': 'Document Type',
      'paymentReceiptLabel': 'Payment Receipt',
      'idProofLabel': 'ID Proof',
      'otherLabel': 'Other',
      'uploadRegistryOrReceiptsHint': 'Upload your registry or receipts to keep them safe.',
      'closeLabel': 'Close',
      'couldNotOpenFile': 'Could not open: {url}',
      'newDepartmentRequest': 'New department request',
      'departmentRequired': 'Department *',
      'titleRequiredLabel': 'Title *',
      'priorityLabelSimple': 'Priority',
      'departmentRequiredMsg': 'Department is required',
      'titleRequiredMsg': 'Title is required',
      'requestSaveFailedWithError': 'Could not save request: {error}',
      'detailCommentsActionsHint': 'Tap to view details, comments and actions',
      'newRequestLabel': 'New Request',
      'descriptionHeading': 'Description',
      'updateStatusHeading': 'Update Status',
      'commentOptional': 'Comment (optional)',
      'assignLabel': 'Assign',
      'commentsAndActivity': 'Comments & Activity',
      'noCommentsYet': 'No comments yet',
      'internalLabel': 'INTERNAL',
      'addCommentHint': 'Add a comment...',
      'internalCommentNote': 'Internal comment (not visible to requester)',
      'assignRequestTitle': 'Assign Request',
      'searchNamePhoneEmail': 'Search by name, phone or email',
      'noUserFound': 'No user found',
      'titleLabel': 'Title',
      'draftContent': 'Draft content',
      'reasonOptional': 'Reason (optional)',
      'actionSaveFailed': 'Could not save action',
      'actionSaveFailedWithError': 'Could not save action: {error}',
      'newLegalDraft': 'New legal draft',
      'targetLivePageRequired': 'Target live page *',
      'titleBlankPageTitle': 'Title (blank = page title)',
      'draftContentRequired': 'Draft content *',
      'reviewNote': 'Review note',
      'targetPageRequired': 'Target page is required',
      'draftContentRequiredMsg': 'Draft content is required',
      'saveDraft': 'Save draft',
      'draftSaveFailedWithError': 'Could not save draft: {error}',
      'grievanceOfficerAdminDraft': 'Grievance Officer (admin draft)',
      'saveFailedWithError': 'Could not save: {error}',
      'draftText': 'Draft text',
      'deleteLabel': 'Delete',
      'approveAndPublish': 'Approve & publish',
      'publishedKeptAsHistory': 'Published - kept as history',
      'grievanceOfficerLabel': 'Grievance Officer',
      'adminDraftNotPublic': 'ADMIN DRAFT - NOT PUBLIC',
      'editOfficerDraft': 'Edit officer draft',
      'newDraft': 'New Draft',
      'updatePropertyStatus': 'Update Property Status',
      'bulkUpdateProperties': 'Bulk Update Properties',
      'addNewProperty': 'Add New Property',
      'addNewPropertyDesc': 'Add a new property to the system',
      'deleteProperty': 'Delete Property',
      'forceSyncStarted': 'Force sync started.',
      'syncFailedWithError': 'Sync failed: {error}',
      'clearSyncQueueFailedWithError': 'Clear sync queue failed: {error}',
      'exportFailedWithError': 'Export failed: {error}',
      'refreshFailedWithError': 'Refresh failed: {error}',
      'materialInventoryTitle': 'Material Inventory',
      'materialsLowOutOfStock': '{count} material(s) low / out of stock - restock needed',
      'materialsCount': 'Materials ({count})',
      'recentUsageCount': 'Recent Usage ({count})',
      'logUsageLabel': 'Log Usage',
      'logMaterialUsageTitle': 'Log Material Usage',
      'materialIdRequired': 'Material ID *',
      'quantityRequired': 'Quantity *',
      'usageLogged': 'Usage logged',
      'logFailedWithError': 'Failed: {error}',
      'failedToLoadPendingVisits': 'Failed to load pending visits',
      'failedToLoadPendingVisitsWithError': 'Failed to load pending visits: {error}',
      'assignExecutiveTitle': 'Assign Executive',
      'executivesCouldNotBeLoaded': 'Executives could not be loaded. Pull to retry.',
      'noActiveExecutivesAvailable': 'No active executives available right now.',
      'executiveLabel': 'Executive',
      'cabDetailsOptional': 'Cab details (optional)',
      'pickupTimeOptional': 'Pickup time (optional)',
      'pickupTimeHintExample': 'e.g. 10:30 AM',
      'executiveAssignedSuccess': 'Executive assigned',
      'assignmentFailed': 'Assignment failed',
      'assignmentFailedWithError': 'Assignment failed: {error}',
      'assignVisit': 'Assign Visit',
      'siteVisitDispatchTitle': 'Site Visit Dispatch',
      'pendingDispatchTitle': 'Pending Dispatch',
      'pendingDispatchHint': 'Upcoming visits without an executive - assign to coordinate pickup.',
      'noPendingVisits': 'No pending visits',
      'noPendingVisitsHint': 'Every upcoming visit has an executive assigned.',
      'visitorFallback': 'Visitor',
      'plotPrefix': 'Plot {plot}',
      'assignmentApprovalsLoadFailed': 'Assignment approvals could not be loaded',
      'assignmentApprovalsTitle': 'Assignment Approvals',
      'assignmentApprovalsHint': 'Lead reassignments pending approval. Approve executes the assignment; reject records the rejection.',
      'noAssignmentApprovalRequests': 'No assignment approval requests.',
      'assignmentActionQuestion': 'Assignment {action}?',
      'assignmentApproveBody': '{name} assignment request will be approved. The lead will be assigned to the requested assignee.',
      'assignmentRejectBody': '{name} assignment request will be rejected. Reason is required.',
      'currentAssigneeLabel': 'Current Assignee',
      'requestedAssigneeLabel': 'Requested Assignee',
      'requestedByLabel': 'Requested By',
      'requestedDateLabel': 'Requested',
      'decidedByLabel': 'Decided By',
      'dateLabel': 'Date',
      'commissionRecalculationsLoadFailed': 'Commission recalculations could not be loaded',
      'commissionRecalculationsTitle': 'Commission Recalculations',
      'commissionRecalculationsHint': 'Retroactive commission requests. Approve is a money write (new ledger entry + original superseded) - verify the amount in the confirmation dialog.',
      'recalcApproveQuestion': 'Approve recalculation?',
      'recalcRejectQuestion': 'Reject recalculation?',
      'recalcApproveMoneyBody': 'This is a MONEY action: a new pending ledger entry will be created ({newAmount}), the original ({originalAmount}) will be superseded, and the request will be marked applied. This happens in one transaction.',
      'recalcRejectBody': 'The request will be rejected. No ledger change will be made.',
      'adminNotesOptional': 'Admin notes (optional)',
      'approveAndApplyLabel': 'Approve & Apply',
      'actionFailedGeneric': 'Action failed',
      'actionFailedWithError': 'Action failed: {error}',
      'recalcLedgerLabel': 'Recalc #{recalcId} • Ledger #{ledgerId}',
      'noPendingRecalculation': 'No pending recalculation.',
      'noRecalculationInFilter': 'No recalculation in this filter.',
      'approvedLabel': 'Approved',
      'rejectedLabel': 'Rejected',
      'kycRequestsLoadFailed': 'KYC requests could not be loaded',
      'kycRequestsTitle': 'KYC Requests',
      'kycRequestsHint': 'PAN/Aadhaar are shown masked (last 4 digits). Full document images open only on the web desk - approve/reject only here.',
      'kycApproveQuestion': 'Approve KYC?',
      'kycRejectQuestion': 'Reject KYC?',
      'kycActionBody': '{name} ({legal}) KYC will be {action}. Member will be notified.',
      'rejectionReasonRequiredLabel': 'Rejection reason *',
      'rejectionReasonRequiredMsg': 'Rejection reason is required',
      'kycApprovedMsg': 'KYC approved',
      'kycRejectedMsg': 'KYC rejected',
      'noPendingKycRequest': 'No pending KYC request.',
      'noKycRequestInFilter': 'No request in this filter.',
      'documentsCountWebDesk': '{count} file(s) attached (view on web desk)',
      'decidedByWithDate': '{name} ({date})',
      'legalEnquiriesLoadFailed': 'Legal enquiries could not be loaded',
      'legalEnquiriesTitle': 'Legal Enquiries',
      'legalEnquiriesHint': 'Enquiry tracking desk: status and internal notes are recorded. The system does not generate legal advice.',
      'enquiryUpdateTitle': 'Update enquiry',
      'enquiryClosedNoTransition': 'This enquiry is closed - no transition available.',
      'noLegalEnquiryInFilter': 'No legal enquiry in this filter.',
      'preferredDateLabel': 'Preferred',
      'updateWithStatuses': 'Update ({statuses})',
      'inReviewStatus': 'In Review',
      'respondedStatus': 'Responded',
      'closedStatus': 'Closed',
      'serviceEnquiriesLoadFailed': 'Service enquiries could not be loaded',
      'serviceEnquiriesTitle': 'Service Enquiries',
      'serviceEnquiriesHint': 'Customer service interests (home loan, legal, registry, interior, tax...). Manage status and notes here.',
      'noServiceEnquiryInFilter': 'No service enquiry in this filter.',
      'updateStatusNotes': 'Update Status / Notes',
      'contactedStatus': 'Contacted',
      'completedStatus': 'Completed',
      'cancelledStatus': 'Cancelled',
      'leaveRequestsLoadFailed': 'Leave requests could not be loaded',
      'leaveManagementTitle': 'Leave Management',
      'leaveManagementHint': 'Approve or reject employee leave applications. Reason is required on reject.',
      'leaveApproveQuestion': 'Approve leave?',
      'leaveRejectQuestion': 'Reject leave?',
      'leaveActionBody': '{name} leave will be {action}.',
      'noLeaveApplication': 'No leave application found.',
      'noLeaveInFilter': 'No leave in this filter.',
      'datesLabel': 'Dates',
      'coverageLabel': 'Coverage',
      'attachmentLabel': 'Attachment',
      'appliedOnLabel': 'Applied',
      'daysCount': '{count} day(s)',
      'overtimeRequestsLoadFailed': 'Overtime requests could not be loaded',
      'overtimeRequestsTitle': 'Overtime Requests',
      'overtimeRequestsHint': 'Approve or reject employee overtime. Actions apply only to pending requests.',
      'overtimeApproveQuestion': 'Approve overtime?',
      'overtimeRejectQuestion': 'Reject overtime?',
      'overtimeActionBody': '{name} overtime ({hours} hrs, {amount}) will be {action}.',
      'remarksOptionalLabel': 'Remarks (optional)',
      'remarksLabel': 'Remarks',
      'noPendingOvertimeRequest': 'No pending overtime request.',
      'noOvertimeRequestInFilter': 'No overtime request in this filter.',
      'decidedByName': 'Decided by {name}',
      'colonyProgressTitle': 'Colony Progress',
      'noColonies': 'No colonies',
      'viewMilestones': 'View Milestones',
      'noMilestonesFor': 'No milestones for {name}',
      'milestoneSummary': '{total} milestones • {done} done{status}',
      'statusPercent': 'Status: {status} • {percent}',
      'batchTitle': 'Batch {id}',
      'exportCsv': 'Export CSV',
      'exportBankCsv': 'Export Bank CSV',
      'netAmountLine': 'Net {amount} • {status}',
      'openLinkUrl': 'Open: {url}',
      'payoutBatchesTitle': 'Payout Batches',
      'noPayoutBatches': 'No payout batches',
      'payoutBatchMeta': 'ID {id} • {entries}{dateSuffix}',
      'payoutRequestsLoadFailed': 'Could not load payout requests',
      'payoutRequestsTitle': 'Payout Requests',
      'payoutRequestsSubtitle': 'Member referral withdrawal requests. Keep order Approve → Processing → Complete; complete only after money is sent.',
      'noPendingPayoutRequest': 'No pending payout request.',
      'noPayoutRequestForFilter': 'No request in this filter.',
      'payoutActionConfirmTitle': 'Payout {action}?',
      'payoutActionConfirmBody': '{member} withdrawal request of {amount} will be {action}. Member will get a notification.',
      'noteOptionalLabel': 'Note (optional)',
      'payoutActionSaved': 'Done',
      'payoutActionSaveFailed': 'Action could not be saved',
      'payoutActionSaveFailedWithError': 'Action could not be saved: {error}',
      'payoutMemberFallback': 'Member #{id}',
      'payoutRequestedMeta': 'Requested: {date}{suffix}',
      'payoutLastActionLabel': ' • Last action: {name} ({date})',
      'lastActionBy': 'Last action: {name} ({date})',
      'errorLabel': 'Error',
      'memberLabel': 'Member',
      'statusPending': 'Pending',
      'statusApproved': 'Approved',
      'statusProcessing': 'Processing',
      'statusRejected': 'Rejected',
      'statusAll': 'All',
      'completeLabel': 'Complete',
      'userManagementTitle': 'User Management',
      'userManagementSubtitle': 'View and manage all platform users',
      'searchUsersHint': 'Search by name, email, or phone...',
      'noUsersFound': 'No users found',
      'customersLabel': 'Customers',
      'agentsLabel': 'Agents',
      'staffLabel': 'Staff',
      'plotInventoryTitle': 'Plot Inventory',
      'plotInventorySubtitle': 'Manage plot inventory across all colonies',
      'allColoniesLabel': 'All Colonies',
      'noPlotsFound': 'No plots found',
      'reportsAndAnalyticsTitle': 'Reports & Analytics',
      'reportsSubtitle': 'Business insights and performance metrics',
      'dateFilterThisMonth': 'Date filter: This Month',
      'thisMonthLabel': 'This Month',
      'exportReportViaWebAdminPanel': 'Export report via web admin panel',
      'exportLabel': 'Export',
      'reportDetailsOnWeb': '{title} — Details available on web admin panel',
      'contentModerationLoadFailed': 'Could not load moderation data',
      'publishConfirmTitle': 'Publish this item?',
      'archiveConfirmTitle': 'Archive this item?',
      'publishConfirmBody': 'The item will go to the public feed (news will get a published_at stamp).',
      'archiveConfirmBody': 'The item will be archived and removed from the public feed.',
      'publishActionLabel': 'Publish',
      'archiveActionLabel': 'Archive',
      'contentActionFailed': 'Action failed',
      'contentActionFailedWithError': 'Action failed: {error}',
      'contentModerationTitle': 'Content Moderation',
      'contentModerationSubtitle': 'User-submitted news and blog drafts: publish to make them public, archive to hide them.',
      'noPendingDrafts': 'No pending drafts.',
      'contentModerationCounts': 'News: {newsDraft} draft • {newsPublished} published • Blog: {blogDraft} draft • {blogPublished} published',
      'openOnWebsiteLabel': 'Open on website',
      'failedToLoadAnalytics': 'Failed to load analytics',
      'timeRangeToday': 'Today',
      'timeRangeWeek': 'Week',
      'timeRangeMonth': 'Month',
      'timeRangeYear': 'Year',
      'totalUsersLabel': 'Total Users',
      'revenueLabel': 'Revenue',
      'totalLeadsLabel': 'Total Leads',
      'pendingCommissionsLabel': 'Pending Commissions',
      'hotLeadsCount': '{count} hot leads',
      'bookingsTodayCount': '{count} bookings today',
      'awaitingApprovalLabel': 'awaiting approval',
      'accessDeniedAdminOnly': 'Access Denied - Admin Only',
      'adminPanelLabel': 'Admin Panel',
      'searchMenuHint': 'Search menu...',
      'moduleDirectoryLabel': 'Module Directory',
      'globalSearchLabel': 'Global search',
      'profileLabel': 'Profile',
      'settingsLabel': 'Settings',
      'dashboardLabel': 'Dashboard',
      'bookingsLabel': 'Bookings',
      'reportsLabel': 'Reports',
      'coloniesLabel': 'Colonies',
      'employeesLabel': 'Employees',
      'gpsZonesLabel': 'GPS Zones',
      'commissionsLabel': 'Commissions',
      'payoutsLabel': 'Payouts',
      'accountsLabel': 'Accounts',
      'siteVisitsLabel': 'Site Visits',
      'accountsAndFinanceTitle': 'Accounts & Finance',
      'accountsAndFinanceSubtitle': 'Manage payments, invoices, and financial records',
      'todaysCollectionLabel': "Today's Collection",
      'pendingEmiLabel': 'Pending EMI',
      'thisMonthLabelShort': 'This Month',
      'collectionsTabCount': 'Collections ({count})',
      'emiScheduleTabCount': 'EMI Schedule ({count})',
      'overviewTabLabel': 'Overview',
      'noCollectionsRecordedToday': 'No collections recorded today',
      'installmentWithBooking': 'Installment #{installment} • {booking}',
      'installmentWithCustomer': 'Installment #{installment} • {customer}',
      'ofAmount': 'of {amount}',
      'noPendingEmis': 'No pending EMIs',
      'dueOnLabel': '{booking} • Due: {date}',
      'overdueLabel': 'OVERDUE',
      'inDaysLabel': 'in {days} days',
      'financialSummaryTitle': 'Financial Summary',
      'totalBookingsValueLabel': 'Total Bookings Value',
      'collectedThisMonthLabel': 'Collected This Month',
      'pendingEmiAmountLabel': 'Pending EMI Amount',
      'totalOutstandingLabel': 'Total Outstanding',
      'activeEmisLabel': 'Active EMIs',
      'overdueEmisLabel': 'Overdue EMIs',
      'totalVendorsLabel': 'Total Vendors',
      'customerHomeLabel': 'Customer Home',
      'recentActivityTitle': 'Recent Activity',
      'unknownLeadLabel': 'Unknown',
      'justNowLabel': 'Just now',
      'recordNotFoundTitle': 'Record not found',
      'recordNotFoundMessage': 'The record may have been deleted or you may not have permission to view it.',
      'adminActionConfirmBody': 'This action will apply to record #{id}: {value}.',
      'confirmLabel': 'Confirm',
      'actionDoneLabel': 'Action completed',
      'salesReportTitle': 'Sales Report',
      'salesReportSubtitle': 'Monthly sales performance',
      'bookingReportTitle': 'Booking Report',
      'bookingReportSubtitle': 'Plot booking status',
      'collectionReportTitle': 'Collection Report',
      'collectionReportSubtitle': 'Payment collections',
      'agentPerformanceReportTitle': 'Agent Performance',
      'agentPerformanceReportSubtitle': 'Top performing agents',
      'colonyProgressReportTitle': 'Colony Progress',
      'colonyProgressReportSubtitle': 'Development status',
      'emiStatusReportTitle': 'EMI Status',
      'emiStatusReportSubtitle': 'Pending collections',
      'plotStatus_all': 'All',
      'plotStatus_available': 'Available',
      'plotStatus_booked': 'Booked',
      'plotStatus_sold': 'Sold',
      'plotStatus_hold': 'Hold',
      'plotStatus_blocked': 'Blocked',
      'role_all': 'All',
      'role_customer': 'Customer',
      'role_associate': 'Associate',
      'role_agent': 'Agent',
      'role_employee': 'Employee',
      'role_admin': 'Admin',
      'exportPartialTitle': 'Export is partial',
      'exportPartialBody': 'There are more than 5000 rows - the CSV contains only the first 5000 rows. Narrow filters or share the partial file.',
      'sharePartialLabel': 'Share partial',
      'shareAppNotFoundCsvSaved': 'No app found to share. CSV saved: {path}',
      'exportCsvTooltip': 'Export CSV',
      'openFullWorkflowOnWebsite': 'Open full workflow on website',
      'searchEllipsis': 'Search...',
      'allFilterLabel': 'All {label}',
      'recordPageSummary': '{total} record(s) • page {page}/{pages}',
      'systemHealth': 'System Health',
      'gotItLabel': 'Got it',
      'addChecklistItem': 'Add checklist item',
      'itemNameRequired': 'Item name *',
      'addLabel': 'Add',
      'reportDefect': 'Report defect',
      'defectTypeExample': 'Defect type (e.g. plumbing)',
      'descriptionRequired': 'Description *',
      'reportLabel': 'Report',
      'assignVendor': 'Assign vendor',
      'resolveDefect': 'Resolve defect',
      'resolutionNotesRequired': 'Resolution notes *',
      'resolveLabel': 'Resolve',
      'noChecklistItems': 'No checklist items',
      'noDefectsReported': 'No defects reported',
      'reviewNoteOptional': 'Review note (optional)',
      'decisionSaveFailedWithError': 'Could not save decision: {error}',
      'adminTransferWithoutRequest': 'Admin Transfer (Without Request)',
      'adminNotePrefix': 'Admin note: {note}',
      'codeChecking': 'Checking code...',
      'codeNotFoundCheck': 'Code not found - please check the code.',
      'adminTransfer': 'Admin Transfer',
      'memberCodeRequired': 'Member Code *',
      'memberOwnReferralCodeHint': "Member's own referral code",
      'newSponsorCodeRequired': 'New Sponsor Code *',
      'auditNoteOptional': 'Note (optional, will go to audit)',
      'roleRequiredLabel': 'Role *',
      'fullNameRequiredLabel': 'Full name *',
      'passwordRequiredLabel': 'Password *',
      'cityLabel': 'City',
      'createUser': 'Create user',
      'gpsWorkZones': 'GPS Work Zones',
      'addZone': 'Add Zone',
      'noZonesConfiguredHint': 'No zones configured.\nAdd the office zone to enable geofenced attendance.',
      'editLabel': 'Edit',
      'nameLabel': 'Name',
      'latitudeLabel': 'Latitude',
      'longitudeLabel': 'Longitude',
      'radiusMetres': 'Radius (metres)',
      'zoneType': 'Zone Type',
      'officeLabel': 'Office',
      'fieldSite': 'Field Site',
      'clientSite': 'Client Site',
      'selfieRequired': 'Selfie required',
      'agreementUpdate': 'Agreement update',
      'stampDutyRupees': 'Stamp duty (₹)',
      'regFeeRupees': 'Reg. fee (₹)',
      'notesInternal': 'Notes (internal)',
      'searchAgreementHint': 'Search agreement no, party or plot',
      'noAgreementInFilter': 'No agreement in this filter.',
      'newCampaign': 'New Campaign',
      'draftLabel': 'Draft',
      'createNewCampaign': 'Create New Campaign',
      'campaignNameLabel': 'Campaign Name',
      'campaignNameHint': 'e.g., Summer Offer 2026',
      'campaignTypeLabel': 'Campaign Type',
      'smsBlast': 'SMS Blast',
      'emailBlast': 'Email Blast',
      'referralLabel': 'Referral',
      'organicLabel': 'Organic',
      'eventLabel': 'Event',
      'budgetRupees': 'Budget (₹)',
      'pleaseEnterCampaignName': 'Please enter a campaign name',
      'createLabel': 'Create',
      'campaignCreatedSuccessfully': 'Campaign created successfully',
      'failedToCreateCampaignWithError': 'Failed to create campaign: {error}',
      'tapToViewItemsWorkflowActions': 'Tap to view items, workflow and actions',
      'searchClaimNumberOrDescription': 'Search claim number or description',
      'markClaimPaidQuestion': 'Mark claim as paid?',
      'paymentReferenceRequired': 'Payment reference *',
      'paymentMode': 'Payment mode',
      'paymentReferenceRequiredMsg': 'Payment reference is required',
      'markPaid': 'Mark Paid',
      'itemsLabel': 'Items',
      'noLineItems': 'No line items',
      'approvalWorkflow': 'Approval Workflow',
      'noWorkflowLevels': 'No workflow levels',
      'searchEmployeesHint': 'Search employees...',
      'allRoles': 'All Roles',
      'employeeRoleLabel': 'Employee',
      'agentRoleLabel': 'Agent',
      'associateRoleLabel': 'Associate',
      'allStatus': 'All Status',
      'inactiveLabel': 'Inactive',
      'errorLoadingEmployeesWithError': 'Error loading employees: {error}',
      'employeeColumn': 'Employee',
      'roleColumn': 'Role',
      'departmentColumn': 'Department',
      'contactColumn': 'Contact',
      'joinedColumn': 'Joined',
      'campaignNameRequired': 'Campaign name is required',
      'draftCampaignSaved': 'Draft campaign saved. Nothing has been sent to any customer.',
      'couldNotSaveDraftWithError': 'Could not save draft: {error}',
      'templateOptional': 'Template (optional)',
      'writeMessageManually': 'Write message manually',
      'leadStatusLabel': 'Lead status',
      'allStatuses': 'All statuses',
      'leadSourceLabel': 'Lead source',
      'allSources': 'All sources',
      'socialLabel': 'Social',
      'campaignLabel': 'Campaign',
      'recountLabel': 'Recount',
      'noCampaignsYetDrafts': 'No campaigns yet. Saved drafts will appear here.',
      'bestPractices': 'Best Practices',
      'newLabel': 'New',
      'contactedLabel': 'Contacted',
      'addColony': 'Add Colony',
      'allStates': 'All States',
      'launchingLabel': 'Launching',
      'upcomingLabel': 'Upcoming',
      'soldOutLabel': 'Sold Out',
      'plotsLabel': 'Plots',
      'addNewColony': 'Add New Colony',
      'colonyAddFormWillOpenHere': 'Colony add form will open here',
      'editOnWebAdminPanel': 'Edit "{name}" on web admin panel',
      'noGrievanceInFilter': 'No grievance in this filter.',
      'statusUpdateTitle': 'Status update',
      'chooseAssigneeTitle': 'Choose assignee',
      'commentsLabel': 'Comments',
      'assignedToLabel': 'Assigned: {assignee}',
      'rejectionReasonRequired': 'Rejection reason *',
      'registryStatusQuestion': 'Registry status: {status}?',
      'registrationNumberLabel': 'Registration number',
      'reprocessLabel': 'Reprocess',
      'noNocRequest': 'No NOC request found.',
      'noRegistryFound': 'No registry found.',
      'regNoPrefix': 'Reg No: {regNo}',
      'rejectedPrefix': 'Rejected: {reason}',
      'slaOverdue': 'SLA OVERDUE',
      'searchSubjectOrTicketNumber': 'Search subject or ticket number',
      'showingCountOfTotal': 'Showing {shown} of {total}',
      'assignTicketTitle': 'Assign ticket',
      'unassignLabel': 'Unassign',
      'messageLabelSimple': 'Message',
      'threadLabel': 'Thread',
      'staffReplyHint': 'Staff reply...',
      'changeStatus': 'Change Status',
      'approveCreatesLegalTitleVerification': 'Approving will also create a LEGAL title-verification request (same as web).',
      'submittedLabel': 'Submitted: {date}',
      'notesPrefix': 'Notes: {notes}',
      'markSold': 'Mark Sold',
      'searchNamePhoneEmailAddress': 'Search name, phone, email or address',
      'noListingInFilter': 'No listing in this filter.',
      'statusChangeQuestion': 'Change status?',
      'followUpLabel': 'Follow-up',
      'updateRequest': 'Update request',
      'currentStatus': 'Current: {status}',
      'noVendor': 'No vendor',
      'adminNotesInternal': 'Admin notes (internal)',
      'vendorPrefix': 'Vendor: {vendor}',
      'createdPrefix': 'Created: {date}',
      'legalDisputesAdminTitle': 'Legal Disputes',
      'legalDisputesLoadFailed': 'Legal disputes could not be loaded',
      'legalDisputeDetailLoadFailed': 'Dispute detail could not be loaded',
      'disputeBoardHint': 'Dispute board. Tap a card to update status, assignee and notes.',
      'totalOpenResolvedSummary': 'Total: {total} • Open: {open} • Resolved: {resolved}',
      'noDisputeInFilter': 'No dispute in this filter.',
      'assignedToFieldLabel': 'Assigned to',
      'unassignedLabel': 'Unassigned',
      'disputePriorityLabel': '{priority} priority',
      'actionTakenLabel': 'Action Taken',
      'resolvedAtLabel': 'Resolved',
      'saveUpdateLabel': 'Save Update',
      'updatedSuccess': 'Updated',
      'updateFailedGeneric': 'Update failed',
      'updateFailedWithError': 'Update failed: {error}',
      'errorPrefix': 'Error: {error}',
      'disputeOpenStatus': 'Open',
      'disputeInProgressStatus': 'In Progress',
      'disputeResolvedStatus': 'Resolved',
      'disputeClosedStatus': 'Closed',
      'onlineLabel': 'ONLINE',
      'aiChatsLabel': 'AI Chats',
      'leadsScoredLabel': 'Leads Scored',
      'callsHandledLabel': 'Calls Handled',
      'interactionsLabel': 'Interactions',
      'confidenceLabel': 'Confidence',
      'satisfactionLabel': 'Satisfaction',
      'chatWithAi': 'Chat with AI',
      'scoreLeadAction': 'Score Lead',
      'analyzePropertyAction': 'Analyze Property',
      'noAnalyticsDataYet': 'No analytics data yet',
      'topIntents': 'Top Intents',
      'noActivityYet': 'No activity yet',
      'startConversationWithAiAgent': 'Start a conversation with AI Agent',
      'scoreLeadWithAi': 'Score Lead with AI',
      'leadNameLabel': 'Lead Name',
      'phoneLabel': 'Phone',
      'budgetRupeesLabel': 'Budget (₹)',
      'scoreAction': 'Score',
      'leadScoreTitle': 'Lead Score',
      'scoreLabel': 'Score',
      'nextActionLabel': 'Next Action',
      'scoringFailedWithError': 'Scoring failed: {error}',
      'analyzePropertyTitle': 'Analyze Property',
      'priceRupeesLabel': 'Price (₹)',
      'areaSqftLabel': 'Area (sqft)',
      'analyzeAction': 'Analyze',
      'propertyAnalysisTitle': 'Property Analysis',
      'estimatedValueLabel': 'Estimated Value',
      'marketTrendLabel': 'Market Trend',
      'investmentPotentialLabel': 'Investment Potential',
      'pricePerSqftLabel': 'Price/sqft',
      'expectedAppreciationLabel': 'Expected Appreciation',
      'recommendationLabel': 'Recommendation',
      'analysisFailedWithError': 'Analysis failed: {error}',
      'leadScorerRole': 'Lead Scorer',
      'salesAssistantRole': 'Sales Assistant',
      'propertyExpertRole': 'Property Expert',
      'investmentAdvisorRole': 'Investment Advisor',
      'leadScorerDesc': 'Automatically scores and prioritizes leads',
      'salesAssistantDesc': 'Convert leads & close deals',
      'propertyExpertDesc': 'Property analysis & valuation',
      'investmentAdvisorDesc': 'ROI & investment insights',
      'failedToUpdateAlertsWithError': 'Failed to update alerts: {error}',
      'failedToDeleteWithError': 'Failed to delete: {error}',
      'searchSaved': 'Search saved',
      'deleteSearchTitle': 'Delete Search',
      'deleteSearchConfirm': 'Delete "{name}"?',
      'deleteAction': 'Delete',
      'tapToSaveFirstSearch': 'Tap + to save your first search, with optional keyword, location and max price.',
      'currentHighestBid': 'Current Highest Bid',
      'minNextBid': 'Min Next Bid',
      'yourBidAmountInr': 'Your Bid Amount (₹ INR)',
      'enterAmount': 'Enter amount',
      'minimumBidRequired': 'Minimum bid required is {amount}',
      'confirmAndPlaceBid': 'Confirm & Place Bid',
      'bidPlaced': 'Bid placed!',
      'livePropertyAuctions': 'Live Property Auctions',
      'liveNow': 'LIVE NOW',
      'upcomingTab': 'UPCOMING',
      'pastAuctions': 'PAST AUCTIONS',
      'noLiveAuctionsRightNow': 'No live auctions right now',
      'noUpcomingAuctionsScheduled': 'No upcoming auctions scheduled',
      'noPastAuctionsRecorded': 'No past auctions recorded',
      'liveBidding': 'LIVE BIDDING',
      'highestBid': 'Highest Bid',
      'placeBid': 'Place Bid',
      'abovePrice': 'Above {price}',
      'belowPrice': 'Below {price}',
      'allProperties': 'All properties',
      'reportIssue': 'Report Issue',
      'newExpenseClaim': 'New Expense Claim',
      'addItem': 'Add item',
      'submitClaim': 'Submit Claim',
      'myGoals': 'My Goals',
      'updateLabel': 'Update',
      'saveProgress': 'Save progress',
      'advanceRequestSubmitted': 'Advance request submitted',
      'salaryAdvance': 'Salary advance',
      'loanEmi': 'Loan (EMI)',
      'submitRequest': 'Submit Request',
      'applyForAdvanceLoan': 'Apply for Advance / Loan',
      'encashmentRequestSubmitted': 'Encashment request submitted',
      'submitEncashment': 'Submit Encashment',
      'encashLeave': 'Encash Leave',
      'overtimeRequestSubmitted': 'Overtime request submitted',
      'requestOvertime': 'Request Overtime',
      'couldNotEnroll': 'Could not enroll. {error}',
      'couldNotMarkModuleComplete': 'Could not mark module complete. {error}',
      'enrollInThisCourse': 'Enroll in this course',
      'completeAction': 'Complete',
      'linkCopied': 'Link copied',
      'couldNotOpenTheLink': 'Could not open the link',
      'openLabel': 'Open',
      'yearValue': 'Year {year}',
      'generateLabel': 'Generate',
      'couldNotGetDownloadLink': 'Could not get the download link. {error}',
      'downloadLinkNotAvailable': 'Download link not available.',
      'form16DownloadLinkLabel': 'Your Form 16 download link:',
      'form16LinkPortalNote': 'The link opens the company web portal and may ask you to sign in there.',
      'form16Title': 'Form 16 - {year}',
      'rejectAction': 'Reject',
      'acceptAction': 'Accept',
      'acceptSwapTitle': 'Accept swap?',
      'rejectSwapTitle': 'Reject swap?',
      'acceptSwapMessage': 'Your shift will be swapped with the requester.',
      'rejectSwapMessage': 'The requester will be told you declined.',
      'responseRecorded': 'Response recorded',
      'couldNotRespond': 'Could not respond. {error}',
      'shiftSwapRequested': 'Shift swap requested',
      'couldNotRequestSwap': 'Could not request swap. {error}',
      'couldNotRequestSwapFallback': 'Could not request swap.',
      'requestShiftSwap': 'Request Shift Swap',
      'colleagueEmployeeIdLabel': 'Colleague employee ID *',
      'enterValidEmployeeId': 'Enter a valid employee ID',
      'shiftSwapHint': 'Ask your colleague for their employee ID. They will get the request to accept or reject.',
      'swapDateLabel': 'Swap date',
      'reasonLabel': 'Reason',
      'sendRequestLabel': 'Send Request',
      'commentAdded': 'Comment added',
      'couldNotAddComment': 'Could not add comment. {error}',
      'grievanceClosed': 'Grievance closed',
      'couldNotCloseGrievance': 'Could not close grievance. {error}',
      'closeAndRate': 'Close & Rate',
      'addComment': 'Add Comment',
      'closeGrievanceTitle': 'Close grievance',
      'closeGrievanceAction': 'Close grievance',
      'couldNotSubmitGrievance': 'Could not submit grievance. {error}',
      'submitGrievance': 'Submit Grievance',
      'raiseGrievance': 'Raise a Grievance',
      'replySent': 'Reply sent',
      'couldNotSendReply': 'Could not send reply. {error}',
      'ticketClosed': 'Ticket closed',
      'couldNotCloseTicket': 'Could not close ticket. {error}',
      'closeTicket': 'Close Ticket',
      'sendReply': 'Send Reply',
      'couldNotCreateTicket': 'Could not create ticket. {error}',
      'createTicket': 'Create Ticket',
      'closeTicketTitle': 'Close ticket?',
      'closeTicketMessage': 'You will not be able to reopen it from the app.',
      'supportTicketCreatedSuccessfully': 'Support ticket created successfully',
      'failedToCreateTicket': 'Failed to create ticket: {error}',
      'offlineReplySavedWillSend': 'Offline - reply saved and will be sent automatically.',
      'couldNotSendReplyWithError': 'Could not send reply: {error}',
      'smartLeadRouting': 'Smart Lead Routing',
      'noAssociatesAvailable': 'No associates available',
      'routeLead': 'Route Lead',
      'leadRoutedSuccessfully': 'Lead routed successfully',
      'noLeadsAvailableForTask': 'No leads available for this task right now',
      'aiEmployeeWorking': 'AI Employee working...',
      'reviewAction': 'Review',
      'pleaseEnterPlotArea': 'Please enter plot area',
      'aiPropertyValuationTitle': 'AI Property Valuation',
      'additionalFeatures': 'Additional Features',
      'calculateValuation': 'Calculate Valuation',
      'boostYourListing': 'Boost Your Listing',
      'youAreAlreadyOnFreePlan': 'You are already on the Free plan',
      'upgradeFailed': 'Upgrade failed: {error}',
      'paymentFailedWithError': 'Payment failed: {error}',
      'paymentCancelled': 'Payment cancelled',
      'autoPayoutCenter': 'Auto Payout Center',
      'totalPendingPayout': 'Total Pending Payout',
      'processingPayouts': 'Processing payouts...',
      'processAllPayoutsNow': 'Process All Payouts Now',
      'failedToProcessPayouts': 'Failed to process payouts: {error}',
      'pleaseFillNameAndPhone': 'Please fill in name and phone number',
      'couldNotCreateLead': 'Could not create lead: {error}',
      'leadCreatedSuccessfully': 'Lead created successfully!',
      'voiceToLeadTitle': 'Voice to Lead',
      'createLeadAction': 'Create Lead',
      'documentScannerTitle': 'Document Scanner',
      'noDocumentSelected': 'No document selected',
      'galleryLabel': 'Gallery',
      'scanWithAi': 'Scan with AI',
      'noPaymentReceiptsYet': 'No payment receipts yet.',
      'totalCollectedReceipts': 'Total Collected - {count} receipt(s)',
      'pleaseEnterPhoneNumber': 'Please enter phone number',
      'callEnded': 'Call ended',
      'aiVoiceCallTitle': 'AI Voice Call',
      'startCall': 'Start Call',
      'endCallAction': 'End',
      'congratulationsTitle': 'Congratulations!',
      'openAssociateDashboard': 'Open associate dashboard',
      'becomeAssociatePartnerTitle': 'Become Associate Partner',
      'apsDreamHomeAssociatePartner': 'APS Dream Home Associate Partner',
      'youAreNowAssociatePartner': 'You are now an Associate Partner.',
      'upgradeCustomerToAssociateBody': 'Upgrade your customer account to an associate partner - one account, full network.',
      'emiCollectionTitle': 'EMI Collection',
      'lateFeesLabel': 'Late Fees',
      'startNavigation': 'Start Navigation',
      'noLocationDataForCustomer': 'No location data available for this customer',
      'messageTemplates': 'Message Templates',
      'performanceRewards': 'Performance Rewards',
      'targetValue': 'Target: {value}',
      'markAsAvailable': 'Mark as Available',
      'markAsSold': 'Mark as Sold',
      'putOnHold': 'Put on Hold',
      'markAsPending': 'Mark as Pending',
      'loginWithMobileToChatSeller': 'Please login with your mobile number to chat with the seller.',
      'couldNotReachSellerNow': 'Could not reach the seller right now.',
      'sellerNotifiedTapChat': 'Seller notified. Tap Chat on the listing to continue the conversation.',
      'sellerLabel': 'Seller: {name}',
      'restartDiscovery': 'Restart Discovery',
      'bookPriorityNriCall': 'Book Priority NRI Call',
      'nriFaqHeading': 'Frequently Asked Questions (FEMA & Tax)',
      'pleaseEnterEmailAddress': 'Please enter email address',
      'emailClassificationTitle': 'Email Classification',
      'classifyEmail': 'Classify Email',
      'myColonyHeatmap': 'My Colony Heatmap',
      'noLeadsAssignedToColonyYet': 'No leads assigned to any colony yet.',
      'noUnreadNotifications': 'No unread notifications',
      'noReadNotifications': 'No read notifications',
      'readWillAppearHere': 'Notifications you have read will appear here',
      'selectedCount': '{n} selected',
      'justNow': 'Just now',
      'yesterday': 'Yesterday',
      'minutesAgo': '{n} min ago',
      'hoursAgo': '{n} h ago',
      'searchHint': 'Search colonies, plots, locations...',
      'actionColonies': 'Colonies',
      'actionPlots': 'Plots',
      'actionProperties': 'Properties',
      'actionEmiCalc': 'EMI Calc',
      'actionPost': 'Post',
      'seeAll': 'See All',
      'freeSiteVisit': 'FREE SITE VISIT',
      'bookFreeVisitTitle': 'Book a Free Site Visit',
      'bookFreeVisitSubtitle':
          'Pick a colony and a time that works for you — our team confirms your visit. Experience your future plot in person.',
      'bookFreeVisitCta': 'Book Free Visit',
      'maintenance': 'Maintenance',
      'toolsQuickServices': 'Tools & Quick Services',
      'featuredColonies': 'Featured Colonies',
      'explorePremium': 'Explore our premium developments',
      'support': 'Support',
      'online': 'Online',
      'offline': 'Offline',
      'sync': 'Sync',
      'syncNow': 'Sync now',
      'syncing': 'Syncing...',
      'synced': 'Synced',
      'syncFailed': 'Sync failed',
      'pendingStatus': 'Pending',
      'idleStatus': 'Idle',
      'failedShort': 'Failed',
      'retrySync': 'Retry Sync',
      'pendingSync': 'Pending Sync',
      'syncNowLabel': 'Sync Now',
      'showingCachedData': 'Showing cached data. Pull to refresh when online.',
      'failedUploadsTapRetry': 'Failed uploads - tap to retry',
      'noFailedUploads': 'No failed uploads to retry',
      'retryingUploads': 'Retrying {n} failed upload(s)...',
      'execConsultationScheduler': 'Executive Consultation Scheduler',
      'vipExecutiveSession': 'VIP Executive Session',
      'vipExecutiveSessionHint':
          'Meet Senior Legal Counsel & Directors at APS Corporate Headquarters.',
      'meetingNotesHint':
          'e.g. Inquiring regarding registry procedure for Corner Plot 14',
      'confirmExecAppointment': 'Confirm Executive Appointment',
      'yourScheduledConsultations': 'Your Scheduled Consultations',
      'selectTypeAndSlot': 'Please select consultation type and time slot',
      'appointmentBooked': 'Appointment booked!',
      'nriDeskTitle': 'NRI Global Investor Desk',
      'investAnywhere': 'Invest from Anywhere in the World',
      'femaNote':
          'FEMA guidelines permit NRIs/OCIs to buy residential property in India. Our legal desk assists with POA, remittance and registry paperwork.',
      'chatWithNriDesk': 'Chat with our NRI Desk',
      'remoteRegistryPoa': 'Remote Registry via Power of Attorney (POA)',
      'requestPriorityConsult': 'Request Priority NRI Video Consultation',
      'requestPriorityConsultHint':
          'Schedule a 1-on-1 video call with our NRI desk team.',
      'countryOfResidence': 'Country of Residence',
      'passportOci': 'Passport / OCI Number (Optional)',
      'nriInquiryRegistered':
          'Inquiry registered! Our NRI desk will reach out.',
      'nriInquiryNotSaved': 'Inquiry was not saved. Please try again.',
      'indicativeExchangeRates': 'Indicative Exchange Rates',
      'ratesSnapshotHint':
          'Snapshot rates for guidance - the rate confirmed by your bank at remittance applies.',
      'farmerDeskTitle': 'Farmer & Land Partner Desk',
      'offerLandParcel': 'Offer Land Parcel for Acquisition',
      'directSettlementHint':
          'Direct settlement with APS Dream Home at maximum market value.',
      'khasraLabel': 'Khasra / Gata Number *',
      'khasraHint': 'e.g. 524/1 & 524/2',
      'landAreaLabel': 'Land Area *',
      'landAreaHint': 'e.g. 4.5',
      'villageTehsilLabel': 'Village & Tehsil *',
      'villageTehsilHint': 'e.g. Mohaddipur, Tehsil Sadar',
      'expectedPriceLabel': 'Expected Price (₹ Total / Acre)',
      'expectedPriceHint': 'e.g. 3500000',
      'remarksRoadLabel': 'Remarks / Road Width',
      'remarksRoadHint': 'e.g. 40-ft pitch road facing, single owner',
      'enterKhasraArea': 'Please enter Khasra number and area',
      'submitLandInspection': 'Submit Land for Inspection',
      'submitted': 'Submitted!',
      'totalLandPartnered': 'Total Land Partnered',
      'offerLandCta': 'Offer Land',
      'compensationReceived': 'Compensation Received',
      'pendingDisbursal': 'Pending Disbursal',
      'landownerGuarantees': 'Landowner Guarantees',
      'registeredLandHoldings': 'Registered Land Holdings',
      'digitalPassbook': 'Digital Passbook & Prepay',
      'couldNotLoadPassbook': 'Could not load passbook.',
      'plotPassbookSummary': 'Plot Passbook Summary',
      'verificationOnRequest': 'Verification On Request',
      'totalPlotValue': 'Total Plot Value',
      'totalPaidLabel': 'Total Paid',
      'balanceDues': 'Balance Dues',
      'prepaymentSimulator': 'Prepayment Savings Simulator',
      'prepaymentSimulatorHint':
          'Slide to simulate how much interest & tenure you save by prepaying:',
      'prepayExtraAmount': 'Prepay Extra Amount:',
      'calculateSavings': 'Calculate Savings',
      'officialPassbook': 'Official Passbook Statement',
      'caBankVerified': 'CA & Bank Verified Ledger with Barcode',
      'statementUnavailable': 'Statement is not available for this booking yet.',
      'tenureSaved': 'Tenure Saved: {n} Months',
      'interestSaved': 'Interest Saved: ₹{x}',
      'digitalAllotmentDesk': 'Digital Allotment Desk',
      'officialAllotmentLetter': 'Official Plot Allotment Letter',
      'allotmentLetterHint':
          'Review plot dimensions and authenticate via OTP to lock your allotment deed.',
      'myAllotmentCertificates': 'My Allotment Certificates',
      'allottedSigned': 'ALLOTTED & SIGNED',
      'pendingAcceptance': 'PENDING ACCEPTANCE',
      'plotArea': 'Plot Area',
      'totalValue': 'Total Value',
      'downloadSignedLetter': 'Download Signed Allotment Letter (PDF)',
      'downloading': 'Downloading...',
      'authenticateAcceptAllotment': 'Authenticate & Accept Allotment',
      'otpDialogHint':
          'Enter the 6-digit authentication OTP shared with you to confirm acceptance of this allotment.',
      'invalidOtp': 'Please enter valid OTP',
      'authenticateSign': 'Authenticate & Sign',
      'allotmentAccepted': 'Allotment accepted successfully!',
      'allotmentDownloadError':
          'Could not download allotment letter. Please try again.',
      'acceptAllotmentTitle': 'Accept Allotment: {plot}',
      'statProperties': 'Properties',
      'statBookings': 'Bookings',
      'statSaved': 'Saved',
      'kycVerification': 'KYC Verification',
      'kycVerified': 'KYC Verified',
      'kycUnderReview': 'KYC Under Review',
      'kycNotStarted': 'KYC Not Started',
      'kycVerifiedHint': 'Your identity has been verified',
      'kycUnderReviewHint': 'Documents are being reviewed',
      'kycNotStartedHint': 'Complete KYC to unlock all features',
      'logout': 'Logout',
      'logoutConfirm': 'Are you sure you want to logout?',
      'cancel': 'Cancel',
      'personalInformation': 'Personal Information',
      'fieldFullName': 'Full Name',
      'fieldEmail': 'Email',
      'fieldPhone': 'Phone',
      'saveChanges': 'Save Changes',
      'labelName': 'Name',
      'notSet': 'Not set',
      'notProvided': 'Not provided',
      'bankDetails': 'Bank Details',
      'editAction': 'Edit',
      'addAction': 'Add',
      'bankName': 'Bank Name',
      'accountLast4': 'Account (Last 4)',
      'ifscCode': 'IFSC Code',
      'upiId': 'UPI ID',
      'newAccountBlankKeep': 'New Account (blank to keep)',
      'accountNumber': 'Account Number',
      'upiOptional': 'UPI ID (optional)',
      'saveBankDetails': 'Save Bank Details',
      'noBankDetails': 'No bank details added',
      'addBankDetailsHint': 'Add bank details for easier payouts',
      'addressTitle': 'Address',
      'addressLine': 'Address Line',
      'city': 'City',
      'state': 'State',
      'pincode': 'Pincode',
      'saveAddress': 'Save Address',
      'noAddressAdded': 'No address added',
      'cityState': 'City / State',
      'notificationPreferencesTitle': 'Notification Preferences',
      'multiChannelAlertCenter': 'Multi-Channel Alert Center',
      'notificationPreferencesHint':
          'Choose which channel delivers your plot bookings, receipts and registry updates.',
      'saveAllPreferences': 'Save All Preferences',
      'saving': 'Saving...',
      'confirmRoleTitle': 'Confirm your role',
      'confirmRoleBody':
          'You are registering as {role}. If this is wrong, go back and pick the right card.',
      'sponsorCodeRequired':
          'Sponsor / referral code is required for associates',
      'mySiteVisits': 'My Site Visits',
      'statusScheduled': 'Scheduled',
      'statusConfirmed': 'Confirmed',
      'statusCompleted': 'Completed',
      'statusCancelled': 'Cancelled',
      'pendingSyncLabel': 'Pending sync',
      'completeVisit': 'Complete',
      'checkIn': 'Check in',
      'reschedule': 'Reschedule',
      'rateVisit': 'Rate Visit',
      'noSiteVisits': 'No site visits',
      'bookSiteVisit': 'Book a Site Visit',
      'supportTickets': 'Support Tickets',
      'newTicket': 'New Ticket',
      'statTotal': 'Total',
      'statOpen': 'Open',
      'statInProgress': 'In Progress',
      'categoryLabel': 'Category',
      'priorityLabel': 'Priority',
      'subjectLabel': 'Subject',
      'messageLabel': 'Message',
      'noSupportTickets': 'No support tickets',
      'statusOpen': 'Open',
      'statusInProgress': 'In Progress',
      'statusResolved': 'Resolved',
      'statusClosed': 'Closed',
      'myFavorites': 'My Favorites',
      'signInToViewFavorites': 'Sign in to view favorites',
      'favoritesSignInHint':
          'Save your favorite properties and access them from any device',
      'signIn': 'Sign In',
      'noFavoritesYet': 'No favorites yet',
      'favoritesEmptyHint':
          'Tap the heart icon on any property\nto save it here for quick access',
      'browseProperties': 'Browse Properties',
      'removedFromFavorites': 'Removed from favorites',
      'untitledProperty': 'Untitled Property',
      'noFavoritesIn': 'No {f} in favorites',
      'paymentNotCompletedTitle': 'Payment not completed',
      'paymentNotCompletedBody':
          'Your plot is still on hold. You can resume the payment or release the plot for others.',
      'releasePlotAction': 'Release Plot',
      'resumePaymentAction': 'Resume Payment',
      'plotReleased': 'Plot released - it is available for booking again',
      'plotReleaseFailed':
          'Could not release the plot hold. It will expire automatically.',
      'savedSearches': 'Saved Searches',
      'saveSearch': 'Save a Search',
      'searchNameLabel': 'Search name *',
      'searchGardensLabel': 'Search gardens / properties',
      'keywordLabel': 'Keyword (optional)',
      'keywordHint': 'e.g. corner, near airport',
      'locationColonyLabel': 'Location / colony (optional)',
      'maxPriceLabel': 'Max price ₹ (optional)',
      'emailAlerts': 'Email alerts',
      'searchDeleted': 'Search deleted',
      'searchNameRequired': 'Search name is required',
      'couldNotSaveSearch': 'Could not save search',
      'noSavedSearches': 'No saved searches yet',
      'festiveOffers': 'Festive Offers',
      'noLiveOffers': 'No live festive offers right now -\ncheck back soon.',
      'festivalSpecialDeals': 'Festival Special Deals',
      'shareCodeHint':
          'Share the code with family - concessions apply automatically at booking time',
      'noExpiryDate': 'No expiry date',
      'validTill': 'Valid till {d}',
      'expired': 'Expired',
      'endsToday': 'Ends today!',
      'endsTomorrow': 'Ends tomorrow',
      'endsInDays': 'Ends in {n} days',
      'promoCodeCopied': 'Promo code "{code}" copied - use it at booking!',
      'bookVisitTitle': 'Book Free Site Visit',
      'myVisits': 'My Visits',
      'freeGuidedVisit': 'Free Guided Site Visit',
      'freeGuidedVisitHint':
          'An executive will call to coordinate your visit and pickup. Free guided township walkthrough with plot advisor.',
      'sectionSelectTownship': '1. Select Township / Colony',
      'coloniesLoading': 'Loading colonies...',
      'sectionDateTime': '2. Preferred Date & Time Slot',
      'sectionPickup': '3. Pickup Assistance',
      'pickupQuestion': 'Need pickup assistance?',
      'pickupHint':
          'Our executive will call to coordinate pickup & drop for you and family',
      'pickupAddressHint':
          'Enter your pickup house / landmark address in Gorakhpur',
      'sectionVisitorDetails': '4. Visitor Contact Details',
      'fullNameLabel': 'Full Name *',
      'mobileWhatsappLabel': 'Mobile Number (WhatsApp) *',
      'confirmFreeVisit': 'Confirm Free Site Visit',
      'namePhoneRequired': 'Please enter your Name and Mobile Number',
      'visitScheduled': 'Visit Scheduled!',
      'ok': 'OK',
      'visitDateLine': '📅 Date: {date} at {slot}',
      'pickupLine': '🚗 Pickup: {where}',
      'myDocuments': 'My Documents',
      'uploadDocument': 'Upload Document',
      'takePhoto': 'Take Photo',
      'takePhotoHint': 'Capture document using camera',
      'chooseGallery': 'Choose from Gallery',
      'chooseGalleryHint': 'Select an existing document image',
      'chooseFile': 'Choose File',
      'chooseFileHint': 'PDF, DOC or image from your files',
      'documentType': 'Document Type',
      'docTypeIdentity': 'Identity (PAN/Aadhaar)',
      'docTypeAgreement': 'Agreement',
      'docTypeReceipt': 'Receipt',
      'docTypeOther': 'Other',
      'documentUploaded': 'Document uploaded — pending verification',
      'noDocumentsYet': 'No documents yet',
      'noDocumentsHint': 'Upload your KYC and booking documents here.',
      'paymentHistoryTitle': 'Payment History',
      'couldNotLoadPaymentHistory':
          'Could not load payment history. Pull to retry.',
      'noPaymentsYet': 'No payments yet',
      'totalPaid': 'Total Paid',
      'paymentTransactions': 'Payment Transactions',
      'entriesCount': '{n} entries',
      'noEntriesInBatch': 'No entries in this batch.',
      'beneficiaryLabel': 'Beneficiary {id}',
      'labelBooking': 'Booking',
      'labelMethod': 'Method',
      'labelTxnId': 'Txn ID',
      'receiptLabel': 'Receipt',
      'labelDate': 'Date',
      'myBookingsTitle': 'My Bookings',
      'activeLabel': 'Active',
      'failedToLoadBookings': 'Failed to load bookings',
      'noBookingsFound': 'No bookings found',
      'bookPlotToStart': 'Book a plot to get started',
      'browseColonies': 'Browse Colonies',
      'noActiveBookings': 'No Active Bookings',
      'noCompletedBookings': 'No Completed Bookings',
      'noBookingsAll': 'No Bookings',
      'noActiveBookingsHint': "You don't have any active bookings",
      'completedBookingsHint': 'Completed bookings will appear here',
      'holdExpired': 'Plot hold expired — payment karein to re-block karein',
      'holdExpiresIn':
          'Plot hold expires in {h}h {m}m — token pay karke pakka karein',
      'cancelBookingTitle': 'Booking cancel karein?',
      'cancelBookingBody':
          'Booking #{n} cancel ho jayegi. Ye action wapas nahi hota. Refund process web desk par hota hai.',
      'noShort': 'Nahi',
      'cancelBookingAction': 'Cancel booking',
      'bookingCancelled': 'Booking cancelled',
      'cancelNotDone': 'Cancel nahi hua',
      'cancelFailed': 'Cancel failed: {e}',
      'bookedOn': 'Booked on: {d}',
      'amountLabel': 'Amount',
      'registryLabel': 'Registry',
      'payNow': 'Pay Now',
      'receiptAfterPayment':
          'Receipt will be available after final payment confirmation',
      'plotBookingFallback': 'Plot Booking',
      'messagesTitle': 'Messages',
      'refresh': 'Refresh',
      'couldNotLoadMessages': 'Could not load messages',
      'couldNotLoadMessagesPull': 'Could not load messages. Pull to retry.',
      'noMessageThreads': 'No message threads yet',
      'noMessageThreadsHint':
          'Inquiries on your listed properties — and replies to properties you enquired about — will appear here.',
      'propertyEnquiry': 'Property enquiry',
      'noMessagesYet': 'No messages yet',
      'otherPartyNoAccount':
          'The other party has no account yet — they will be notified by SMS/WhatsApp.',
      'couldNotSendMessage': 'Could not send message',
      'couldNotSend': 'Could not send: {e}',
      'noMessagesSayHello': 'No messages yet. Say hello below.',
      'you': 'You',
      'otherParty': 'Other party',
      'typeMessageHint': 'Type a message…',
      'send': 'Send',
      'walletFeatEmi': 'Pay EMI from Wallet',
      'walletFeatReferral': 'View Referral Earnings',
      'walletFeatWithdrawal': 'Request Bank Withdrawal',
      'walletFeatBooking': 'Apply Wallet to New Booking',
      'walletFeatSupport': 'Priority Customer Support',
      'walletFeatAutoEmi': 'Auto EMI Deduction',
      'walletFeatAnalytics': 'Detailed Earnings Analytics',
      'walletFeatManager': 'Dedicated Relationship Manager',
      'walletFeatVip': 'Exclusive VIP Offers',
      'walletFeatZeroFee': 'Zero Withdrawal Fees',
      'failedToStartPayment': 'Failed to start payment',
      'paymentOrderIncomplete': 'Payment order incomplete. Please try again.',
      'paymentFailedToStart': 'Payment failed to start: {e}',
      'walletActivated': 'Wallet activated successfully!',
      'activationFailed': 'Activation failed: {m}',
      'unknownError': 'unknown error',
      'verificationFailed': 'Verification failed: {e}',
      'paymentFailed': 'Payment failed: {m} (code {c})',
      'cancelledLabel': 'cancelled',
      'externalWalletSelected': 'External wallet selected: {w}',
      'activateWallet': 'Activate Wallet',
      'back': 'Back',
      'unlockYourWallet': 'Unlock Your Wallet',
      'unlockWalletHint':
          'Pay EMI from wallet, withdraw to bank, adjust on new bookings and track every referral rupee.',
      'activePlan': 'Active: {name}',
      'walletFallback': 'Wallet',
      'activatedOn': 'Activated {d}',
      'packageLabel': 'Package',
      'pricePerYear': '₹{p} / year',
      'mostPopular': 'MOST POPULAR',
      'referralReward':
          'Refer a friend — earn ₹{amt} ({p}%{l2}) when they activate',
      'referralRewardL2': ' + {p}% L2',
      'alreadyActive': 'Already Active',
      'processing': 'Processing...',
      'activateFor': 'Activate for ₹{amt}',
      'walletActivationNote':
          'Wallet activation unlocks EMI payments, withdrawals and referral tracking. Your referrer earns a reward when you activate.',
      'referralEarningsTitle': 'Referral Earnings',
      'shareMessage': 'Join APS Dream Home using my referral code {c}!',
      'shareMessageWithLink':
          'Join APS Dream Home using my referral code {c}!\n{url}',
      'referralLinkCopied': 'Referral link copied to clipboard',
      'yourReferralCode': 'YOUR REFERRAL CODE',
      'share': 'Share',
      'copyLink': 'Copy Link',
      'totalReferrals': 'Total Referrals',
      'activeBooked': 'Active (Booked)',
      'totalEarned': 'Total Earned',
      'thisMonth': 'This Month',
      'withdrawEarnings': 'Withdraw Earnings',
      'withdrawTitle': 'Withdraw referral earnings',
      'totalEarnedSoFar': 'Total earned so far: ₹{amt}',
      'withdrawHint':
          'Minimum ₹100. Approved earnings se utna hi nikal sakta hai jitna available hai — server balance verify karega.',
      'amountRupeesLabel': 'Amount (₹)',
      'requestWithdrawal': 'Request Withdrawal',
      'minWithdrawal': 'Minimum withdrawal is ₹100',
      'withdrawalSubmitted':
          'Withdrawal request submitted. Finance will process it to your bank account.',
      'couldNotSubmitRequest': 'Could not submit request',
      'couldNotSubmit': 'Could not submit: {e}',
      'earningsBySource': 'Earnings by Source',
      'noReferralEarnings': 'No referral earnings yet.\nStart sharing your code!',
      'earningsCountOne': '{n} earning',
      'earningsCountMany': '{n} earnings',
      'recentActivity': 'Recent Activity',
      'noRecentActivity': 'No recent referral activity',
      'leaderboard': 'Leaderboard',
      'myRank': 'My Rank #{n}',
      'noRankings': 'No rankings yet — refer friends to appear here.',
      'userLabel': 'User',
      // Booking confirmation
      'couldNotLoadBookingPull': 'Could not load booking. Pull to retry.',
      'bookingConfirmationTitle': 'Booking Confirmation',
      'bookingNotFound': 'Booking not found',
      'bookingNotFoundHint':
          'This booking does not exist or is not linked to your account.',
      'viewMyBookings': 'View My Bookings',
      'bookingNumberLabel': 'Booking Number',
      'bookingIdLabel': 'Booking ID',
      'statusLabel': 'Status',
      'paymentStatusLabel': 'Payment Status',
      'propertyLabel': 'Property',
      'bookedByLabel': 'Booked By',
      'bookingDateLabel': 'Booking Date',
      'totalAmountLabel': 'Total Amount',
      'paidSoFarLabel': 'Paid So Far',
      'balanceDueLabel': 'Balance Due',
      'nothingDue': 'Nothing due',
      'bookingCancelledTitle': 'Booking Cancelled',
      'bookingReceived': 'Booking Received',
      'bookingConfirmed': 'Booking Confirmed',
      'bookingPendingHint':
          'Our team will verify your booking and payment, then confirm it.',
      'bookingSummaryHint':
          'This is your booking summary. Keep it for reference.',
      'payAmount': 'Pay {amt}',
      'trackViaInquiries': 'Track via My Inquiries',
      'bookingTokenBalance': 'Booking token/balance — {ref}',
      // KYC status
      'kycStatusTitle': 'KYC Status',
      'refreshStatus': 'Refresh Status',
      'noKycData': 'No KYC Data Found',
      'startKycHint': 'Start your KYC verification process',
      'startKyc': 'Start KYC',
      'kycCompletedTitle': 'KYC Completed',
      'kycRejectedTitle': 'KYC Rejected',
      'kycInProgressTitle': 'KYC In Progress',
      'kycPendingTitle': 'KYC Pending',
      'statusLine': 'Status: {s}',
      'verifiedOn': 'Verified: {d}',
      'verificationSteps': 'Verification Steps',
      'stepPanVerification': 'PAN Verification',
      'stepAadhaarVerification': 'Aadhaar Verification',
      'stepDocumentUpload': 'Document Upload',
      'stepFaceMatching': 'Face Matching',
      'stepVideoKyc': 'Video KYC',
      'doneLabel': 'Done',
      'kycDetailsTitle': 'KYC Details',
      'kycIdLabel': 'KYC ID',
      'createdAtLabel': 'Created At',
      'verifiedAtLabel': 'Verified At',
      'panNumberLabel': 'PAN Number',
      'aadhaarNumberLabel': 'Aadhaar Number',
      'activityTimeline': 'Activity Timeline',
      'timelineKycInitiated': 'KYC Initiated',
      'timelineKycInitiatedDesc': 'KYC verification process started',
      'timelinePanVerified': 'PAN Verified',
      'timelinePanVerifiedDesc': 'PAN card verified successfully',
      'timelineAadhaarVerified': 'Aadhaar Verified',
      'timelineAadhaarVerifiedDesc': 'Aadhaar verified with OTP',
      'timelineDocumentsUploaded': 'Documents Uploaded',
      'timelineDocumentsUploadedDesc': 'All documents uploaded successfully',
      'timelineKycCompletedDesc': 'All verification steps completed',
      'verifiedShort': 'Verified',
      'uploadedShort': 'Uploaded',
      'continueKyc': 'Continue KYC',
      'downloadKycCertificate': 'Download KYC Certificate',
      'shareKycStatus': 'Share KYC Status',
      // Plot booking form
      'bookPlotTitle': 'Book Plot',
      'plotNotFound': 'Plot not found',
      'customerDetails': 'Customer Details',
      'pleaseEnterName': 'Please enter your name',
      'phoneNumberRequired': 'Phone Number *',
      'pleaseEnterPhone': 'Please enter phone number',
      'pleaseEnter10Digit': 'Please enter valid 10-digit number',
      'emailAddressLabel': 'Email Address',
      'paymentPlan': 'Payment Plan',
      'tokenAmount': 'Token Amount',
      'tokenSubtitle': 'Pay 10% to block the plot',
      'fullPayment': 'Full Payment',
      'fullPaymentSubtitle': 'Pay 100% and get extra benefits',
      'agreeTerms': 'I agree to the terms and conditions',
      'agreeTermsHint':
          'By booking, you agree to our booking policy and cancellation terms.',
      'enterPromoCode': 'Please enter a promo code',
      'promoApplied': 'Promo code applied!',
      'invalidPromoCode': 'Invalid promo code',
      'couldNotVerifyPromo':
          'Could not verify promo code. Check connection and retry.',
      'festivalPromoCode': 'Festival Promo Code',
      'appliedLabel': 'APPLIED',
      'promoCodeHint': 'e.g. FESTIVE21',
      'applyAction': 'Apply',
      'youSave': 'You save ₹{amt} on this booking!',
      'agreementValue': 'Agreement value: ₹{a} - ₹{b} = ₹{c}',
      'areaLabel': 'Area',
      'facingLabel': 'Facing',
      'priceLabel': 'Price',
      'plotWithNumber': 'Plot {n}',
      'afterPromoOff': 'After promo ₹{amt} OFF',
      'pleaseAgreeTerms': 'Please agree to terms',
      'plotNoLongerAvailable': 'Plot is no longer available',
      'couldNotCreateBooking': 'Could not create booking',
      'bookingFailed': 'Booking failed: {e}',
      'plotBookingDesc': 'Plot Booking - {p}',
      'promoAppliedSuffix': ' (Promo applied)',
      // Customer dashboard
      'unknownErrorLabel': 'Unknown error',
      'sessionExpiredRelogin': 'Session expire - dobara login karein',
      'customerFallback': 'Customer',
      'welcomeBack': 'Welcome back,',
      'agreementSignPending': 'Agreement sign pending hai',
      'agreementSignBody':
          'Plot {plot} {colony} ke agreement par aapke sign bache hain.',
      'signNow': 'Sign karein',
      'emiOverdue': 'EMI overdue hai',
      'emiOverdueBody': '₹{amt} ki EMI {d} ko due thi.',
      'payNowCta': 'Abhi bharein',
      'emiDueSoon': 'EMI jald due hai',
      'emiDueSoonBody': '₹{amt} ki EMI {d} ko due hai.',
      'viewSchedule': 'Schedule dekhein',
      'emiBalanceDue': 'EMI balance due hai',
      'emiBalanceBody': 'Kul ₹{amt} ki EMIs pending hain.',
      'activeBookingsStat': 'Active\nBookings',
      'pendingEmisStat': 'Pending\nEMIs',
      'totalPaidStat': 'Total\nPaid',
      'emisDueNext': '{n} due · next {d}',
      'installmentsDue': '{n} installments due',
      'balanceDueShort': 'Balance due',
      'ofAmountBooked': 'of ₹{amt} booked',
      'allBookedAmountPaid': 'All booked amount paid',
      'yourBookings': 'Your Bookings',
      'viewAll': 'View All',
      'noActiveBookingsYet': 'No active bookings yet',
      'explorePlotsHint': 'Explore available plots and book your dream home',
      'needHelp': 'Need Help?',
      'supportReplyHint':
          'Call or WhatsApp our team — we usually reply within working hours.',
      'callPhone': 'Call +91 {p}',
      'whatsappUs': 'WhatsApp Us',
      'whatsappHelpMessage': 'Hi, I need help with my booking',
      'whatsappInterestMessage': 'Hi, I\'m interested in your colonies',
      // Colony detail
      'colonyNotFound': 'Colony Not Found',
      'colonyNotFoundHint': 'The requested colony does not exist',
      'askAiAboutColony': 'Ask AI about this colony',
      'shareColony': 'Share Colony',
      'locationLabel': 'Location',
      'blockWisePricing': 'Block-wise pricing (per sqft, starting from)',
      'blockPriceLine': 'Block {b} · ₹{p}',
      'premiumCornerNote':
          'Premium corner / commercial plots within a block are priced higher — exact price is shown on each plot.',
      'aboutThisColony': 'About This Colony',
      'noDescriptionAvailable': 'No description available',
      'plotAvailability': 'Plot Availability',
      'amenitiesLabel': 'Amenities',
      'masterPlanLayout': 'Master Plan / Layout',
      'masterPlan': 'Master Plan',
      'viewPlotGrid': 'View Plot Grid',
      'videoTour': 'Video Tour',
      'watchVideoTour': 'Watch Video Tour',
      'exploreVirtualTour': 'Explore Virtual Tour',
      'documentsLabel': 'Documents',
      'downloadBrochure': 'Download Brochure',
      'getDirections': 'Get Directions on Google Maps',
      'nearbyPlaces': 'Nearby Places',
      'teamAvailable247':
          'Our team is available 24/7 to help you with plot selection and booking.',
      'callLabel': 'Call',
      'startingFrom': 'Starting from',
      'rateFrom': 'Rate from',
      'viewPlots': 'View {n} Plots',
      'soldOut': 'Sold Out',
      'availableLabel': 'Available',
      'holdLabel': 'Hold',
      'bookedLabel': 'Booked',
      'soldLabel': 'Sold',
      'shareColonyIntro': 'Check out {c} by APS Dream Home!',
      'sharePriceFrom': 'Price from ₹{p}/sqft',
      'sharePlotsLine': 'Plots: {a} available out of {t}',
      'shareViewDetails': 'View details: {url}',
      // Agreement detail
      'agreementLoadError': 'Could not load this agreement',
      'agreementLoadErrorDetail': 'Could not load this agreement: {e}',
      'agreementSignTitle': 'Sign Agreement',
      'agreementSignConfirmBody':
          'By signing, you confirm you have read and agree to this '
              'agreement. Your signature, time and IP are recorded.',
      'agreementSignedSuccess': 'Agreement signed successfully',
      'signingFailed': 'Signing failed',
      'signingFailedDetail': 'Signing failed: {e}',
      'agreementHash': 'Agreement #{id}',
      'plotLabel': 'Plot',
      'colonyLabel': 'Colony',
      'agreementTotalValue': 'Total value',
      'stampDutyLabel': 'Stamp duty',
      'registrationFeeLabel': 'Registration fee',
      'agreementDateLabel': 'Agreement date',
      'signedAtLabel': 'Signed at',
      'viewAgreementDocument': 'View Agreement Document',
      'agreementSignedNote': 'This agreement is signed.',
      'agreementLegalDeskNote':
          'Need the signed copy? Contact the legal desk on +91 70074 44842',
      // Customer bookings list
      'bookingsEmptyHint': 'Your property bookings will appear here.',
      'bookingHash': 'Booking #{n}',
      'propertyNameFallback': 'Property Name',
      'bookingAmountTitle': 'Booking Amount',
      'viewEmis': 'View EMIs',
      'errorWith': 'Error: {e}',
      // Customer booking detail
      'bookingLoadFailed': 'Booking load nahi hui',
      'moneyLabel': 'Money',
      'registryPossession': 'Registry & possession',
      'customerLabel': 'Customer',
      'labelBookingDate': 'Booking date',
      'labelBookingAmount': 'Booking amount',
      'labelTotalAmount': 'Total amount',
      'labelPaidSoFar': 'Paid so far',
      'labelPaymentStatus': 'Payment status',
      'registryStatusLabel': 'Registry status',
      'registryDateLabel': 'Registry date',
      'possessionLabel': 'Possession',
      'emiSchedulePayLink': 'EMI schedule / Pay',
      'registryTimelineLink': 'Registry timeline',
      'passbookLink': 'Passbook',
      'receiptsDocumentsLink': 'Receipts / Documents',
      'constructionProgressLink': 'Construction progress',
      'reportDefectLink': 'Report a defect (snagging)',
      'nomineeSheetLink': 'Nominee sheet',
      'insuranceClaimsLink': 'Insurance claims',
      // Nominee sheet
      'nomineeSheetTitle': 'Nominee Sheet',
      'nomineeLoadFailed': 'Nominee sheet load nahi hui',
      'noNomineeRows': 'Koi plot booking nahi mili.',
      'nomineeChangeNote':
          'Nominee change karne ke liye legal desk se sampark karein - documents (ID proof, relation proof) wahan verify hote hain.',
      'relationLabel': 'Relation',
      'dateOfBirthLabel': 'Date of birth',
      'aadhaarLabel': 'Aadhaar',
      'guardianLabel': 'Guardian',
      'noNomineeRegistered':
          'Nominee darj nahi hai - legal desk se update karwayein.',
      // Insurance claims
      'insuranceClaimsTitle': 'Insurance Claims',
      'insuranceLoadFailed': 'Insurance data load nahi hua',
      'claimValidation': 'Policy, incident date aur description zaroori hain',
      'claimFiled': 'Claim filed',
      'myPolicies': 'My Policies',
      'noInsurancePolicies': 'Koi insurance policy nahi hai.',
      'myClaims': 'My Claims',
      'noClaims': 'Koi claim nahi hai.',
      'policyLabel': 'Policy',
      'sumInsured': 'Sum insured: {amt}',
      'fileAClaim': 'File a Claim',
      'claimTypeLabel': 'Claim type',
      'incidentDateLabel': 'Incident date',
      'pickDateHint': 'Date chunein',
      'estimatedLossLabel': 'Estimated loss (₹, optional)',
      'whatHappenedHint': 'What happened?',
      'fileClaimAction': 'File claim',
      'claimFallback': 'Claim',
      'claimTypeDamage': 'Damage',
      'claimTypeTheft': 'Theft',
      'claimTypeFire': 'Fire',
      'claimTypeWater': 'Water',
      'claimTypeOther': 'Other',
      'incidentLine': 'Incident: {d}',
      'lossLine': 'Loss: {amt}',
      'payoutLine': 'Payout: {amt}',
      // Customer investments
      'myInvestments': 'My Investments',
      'newInvestment': 'New Investment',
      'noInvestmentsYet': 'No investments yet',
      'startInvestmentJourney': 'Start your investment journey today!',
      'investedLabel': 'Invested',
      'currentLabel': 'Current',
      'returnsLabel': 'Returns',
      'investmentFallback': 'Investment',
      'cancelInvestment': 'Cancel Investment',
      'cancelInvestmentBody':
          'Are you sure? Early cancellation may incur charges as per plan terms.',
      'keepIt': 'Keep it',
      'yesCancel': 'Yes, Cancel',
      'investmentCancelled': 'Investment cancelled',
      'cancellationFailed': 'Cancellation failed',
      'investmentRef': 'Ref: {ref}',
      // Customer milestone journey
      'milestoneJourneyTitle': 'Customer Milestone Journey',
      'milestoneJourneyLoadFailed':
          'Could not load your milestone journey. Please try again.',
      'journeySubtitle':
          'From token booking to official possession & dakhil kharij mutation.',
      'stageProgressMilestones': '6-Stage Progress Milestones',
      'viewStageDocument': 'View Stage Document',
      'plotColonyLine': 'Plot #{plot} ({colony})',
      'percentDone': '{n}% Done',
      'dateWithValue': 'Date: {d}',
      // Marketplace transactions
      'myTransactions': 'My Transactions',
      'roleBuyer': 'Buyer',
      'roleSeller': 'Seller',
      'roleReferrer': 'Referrer',
      'transactionsLoadFailed': 'Transactions load nahi hui',
      'noTransactions': 'Koi transaction nahi hai.',
      'transactionHash': 'Transaction #{n}',
      // Demand letters
      'demandLettersTitle': 'Demand Letters',
      'noDemandLetters': 'No demand letters',
      'viewPdf': 'View PDF',
      'downloadingShort': 'Downloading…',
      'dueToday': 'Due today',
      'dueDateLabel': 'Due date',
      'overdueShort': 'Overdue',
      'letterDetailsLoadFailed':
          'Could not load letter details. Please try again.',
      'pdfDownloadFailed': 'PDF download failed. Please try again.',
      'invalidPdfFile': 'Invalid PDF file',
      'overdueDays': '{d} d overdue',
      'dueWithDate': 'Due: {d}',
      'demandLetterShareText': 'Demand letter {l}',
      // EMI schedule
      'emiScheduleTitle': 'EMI Schedule',
      'emiScheduleBookingTitle': 'EMI Schedule - Booking #{n}',
      'noEmiScheduleFound': 'No EMI schedule found for this booking.',
      'emisPaidProgress': '{p} of {t} EMIs paid',
      'paidShort': 'Paid',
      'payEmiNumber': 'Pay EMI #{n}',
      'dueDateValue': 'Due Date: {d}',
      'noUpiAppFound':
          'No supported UPI app found. Please copy UPI ID below.',
      'payViaAnyUpiApp': 'Pay via Any UPI App (GPay / PhonePe / Paytm)',
      'upiIdCopied': 'UPI ID ({v}) copied to clipboard!',
      'copyUpiId': 'Copy UPI ID: {v}',
      'alreadyPaidSubmitReference':
          'Already Paid? Submit Transaction Reference',
      'upiReferenceLabel': 'UPI Reference / UTR No.',
      'upiReferenceHint': 'e.g. 432156789012',
      'bankTransferNeft': 'Bank Transfer / NEFT',
      'transactionUtrLabel': 'Transaction / UTR No.',
      'bankReferenceHint': 'Bank se mila reference number',
      'cashOffice': 'Cash (Office)',
      'officeReceiptLabel': 'Office Receipt No.',
      'cashReceiptHint': 'Cash jama karne par mili receipt ka number',
      'submitPaymentReferenceTitle': 'Submit Payment Reference for EMI #{n}',
      'amountWithValue': 'Amount: {a}',
      'utrDialogNote':
          'Paisa jama karne ke baad yahan uska reference dein. Accounts team bank statement se verify karke EMI clear karegi — tab tak EMI pending rahegi.',
      'payToUpi': 'Pay to UPI: {v} ({n})',
      'fieldBank': 'Bank',
      'fieldAccountName': 'Account Name',
      'fieldAccountNo': 'Account No',
      'fieldIfsc': 'IFSC',
      'fieldBranch': 'Branch',
      'invalidTransactionReference':
          'Please enter a valid transaction reference (at least 6 characters)',
      'paymentReferenceSubmitted':
          'Payment reference submitted! Our accounts team will verify shortly.',
      'submissionRejected': 'Submission was rejected by the server',
      'submitReferenceFailed': 'Could not submit reference. Please try again.',
      'submitReference': 'Submit Reference',
      // Follow-ups
      'myFollowups': 'My Follow-ups',
      'followupsLoadFailed': 'Follow-ups load nahi hue',
      'followupCompleteFailed': 'Follow-up complete nahi hua',
      'noPendingFollowups': 'Koi pending follow-up nahi hai.',
      'todayLabel': 'Today',
      'followupCompletedSnack': 'Follow-up complete ho gaya',
      'outcomeFieldLabel': 'Outcome *',
      'outcomeHint': 'e.g. interested, callback',
      'notesOptional': 'Notes (optional)',
      'outcomeRequired': 'Outcome zaroori hai',
      'followupDialogTitle': 'Follow-up: {t}',
      'followupHash': 'Follow-up #{n}',
      'outcomeInterested': 'interested',
      'outcomeNotInterested': 'not interested',
      'outcomeCallback': 'callback',
      'outcomeVisited': 'visited',
      // Snagging (defect reports)
      'snaggingLoadFailed': 'Snagging load nahi hua',
      'snaggingFieldsRequired':
          'Booking, defect type aur description zaroori hain',
      'snaggingSubmitted': 'Report submit ho gaya',
      'reportDefectTitle': 'Report a Defect',
      'noBookingForDefect':
          'Defect report karne ke liye koi booking nahi mili.',
      'defectTypeLabel': 'Defect type (e.g. leakage, crack)',
      'descriptionLabel': 'Description',
      'severityLabel': 'Severity',
      'sevLow': 'Low',
      'sevMedium': 'Medium',
      'sevHigh': 'High',
      'sevCritical': 'Critical',
      'photoAttachWebHint': 'Photo attach karna ho to web desk par karein.',
      'submitDefectReport': 'Submit defect report',
      'myReports': 'My Reports',
      'noDefectReports': 'Koi defect report nahi hai.',
      'defectFallback': 'Defect',
      // Construction tracking
      'constructionLoadFailed': 'Construction data load nahi hua',
      'constructionProgressTitle': 'Construction Progress',
      'noConstructionBookings':
          'Aapki koi plot booking nahi hai.\nBooking ke baad construction progress yahan dikhega.',
      'noConstructionStages':
          'Is plot ki construction stages abhi darj nahi hui hain.',
      'stageFallback': 'Stage',
      'expectedDate': 'Expected: {d}',
      // KYC verification
      'enterPanNumber': 'Please enter PAN number',
      'panVerifiedSuccess': 'PAN verified successfully!',
      'panVerificationFailed': 'PAN verification failed: {e}',
      'enterAadhaarNumber': 'Please enter Aadhaar number',
      'aadhaarVerifiedSuccess': 'Aadhaar verified successfully!',
      'aadhaarVerificationFailed': 'Aadhaar verification failed: {e}',
      'captureSelfieFirst': 'Please capture your selfie first',
      'faceMatchingSuccess': 'Face matching completed successfully!',
      'faceMatchingFailed': 'Face matching failed: {e}',
      'recordVideoFirst': 'Please record your video first',
      'videoKycSuccess': 'Video KYC submitted successfully!',
      'videoKycFailed': 'Video KYC submission failed: {e}',
      'faceVideoTab': 'Face/Video',
      'completeAllStepsKyc': 'Complete all verification steps to finish KYC',
      'verifyPanAction': 'Verify PAN',
      'verifyAadhaarAction': 'Verify Aadhaar',
      'matchFaceAction': 'Match Face',
      'submitVideoKycAction': 'Submit Video KYC',
      'kycStatusDone': 'Completed',
      'kycStatusInProgressValue': 'In Progress',
      'nameAsOnPan': 'Name (as on PAN)',
      'aadhaarOtpNote':
          'Note: You will receive an OTP on your registered mobile number',
      'uploadDocumentFor': 'Upload {t} Document',
      'tapToUploadCard': 'Tap to upload {t} card',
      'changeAction': 'Change',
      'removeAction': 'Remove',
      'selfieCaptureTitle': 'Selfie Capture',
      'initializingCamera': 'Initializing camera...',
      'cameraOff': 'Camera is off',
      'enableCamera': 'Enable Camera',
      'retakeAction': 'Retake',
      'captureSelfieAction': 'Capture Selfie',
      'videoKycInstruction':
          'Record a 30-second video saying your name and address',
      'recordingSeconds': 'Recording... {n}/30s',
      'stopRecording': 'Stop Recording',
      'tapToStartRecording': 'Tap to start recording',
      'startRecording': 'Start Recording',
      'videoRecordedSuccess': 'Video recorded successfully',
      'recordAgain': 'Record Again',
      'verificationSuccessfulTitle': 'Verification Successful',
      'verificationFailedTitle': 'Verification Failed',
      'detailsWith': 'Details: {d}',
      // Plot transfers
      'noEligiblePlotsForTransfer':
          'No eligible active plots found for ownership transfer.',
      'applyPlotTransferTitle': 'Apply for Plot Transfer (NOC)',
      'selectPlotForTransfer': 'Select Plot for Transfer:',
      'plotDashColony': 'Plot #{p} — {c}',
      'newBuyerNameLabel': 'New Buyer Full Name *',
      'newBuyerPhoneLabel': 'New Buyer Mobile Number *',
      'aadhaarDigitsLabel': 'Aadhaar (12 digits)',
      'panCardLabel': 'PAN Card',
      'agreedResaleValueLabel': 'Agreed Resale Value (₹)',
      'transferReasonLabel': 'Reason for Transfer',
      'transferFeeNote':
          'ℹ️ Applicable transfer fee: ₹25,000 + 18% GST. Upon legal verification, the Transfer NOC will be generated.',
      'fillRequiredFields': 'Please fill required fields',
      'transferSubmitted': 'Transfer application submitted!',
      'plotTransferDeskTitle': 'Plot Transfer & NOC Desk',
      'newTransfer': 'New Transfer',
      'officialOwnershipTransfer': 'Official Ownership Transfer & NOC',
      'myTransferRequests': 'My Transfer Requests',
      'noTransferApplications': 'No plot transfer applications yet.',
      'transferIntroHint':
          'You can transfer ownership of your verified plots to another buyer or family member.',
      'applyForTransfer': 'Apply for Transfer',
      'submitTransferRequest': 'Submit Transfer Request',
      'newTransfereeLine': 'New Transferee: {n} ({p})',
      'reasonLine': 'Reason: {r}',
      'feeLine': 'Fee: ₹{f}',
      'nocLine': 'NOC: {n}',
      'legalVerificationUnderway': 'Legal Verification Underway',
      // Home loan apply
      'homeLoanApplyTitle': 'Home Loan Apply',
      'homeLoanIntro':
          'Apne dream plot ke liye home loan apply karein. Hamari team verification karke bank process aage badhayegi.',
      'loanApplicationSubmitted':
          'Application submitted. Our team will call you.',
      'couldNotSubmitApplication': 'Could not submit application',
      'loanStatusSubmitted': 'Submitted — team review karegi',
      'loanStatusUnderReview': 'Under review',
      'loanStatusApproved': 'Approved',
      'loanStatusRejected': 'Rejected',
      'loanAmountLabel': 'Kitna loan chahiye? (₹) *',
      'enterValidLoanAmount': 'Valid loan amount daalein',
      'monthlyIncomeLabel': 'Monthly income (₹)',
      'tenureYearsLabel': 'Tenure (years)',
      'yearsCount': '{n} years',
      'preferredBankOptional': 'Preferred bank (optional)',
      'forWhichPlotOptional': 'Kis plot ke liye? (optional)',
      'plotRefHint': 'e.g. Braj Radha Nagri, Plot B-12',
      'contactNumberLine': 'Contact number: {p} — team isi par call karegi.',
      'takenFromProfile': 'profile se liya jayega',
      'submitApplication': 'Submit Application',
      'myApplicationsTitle': 'Meri Applications',
      'noApplicationsYet': 'Abhi koi application nahi hai.',
      // Investment form & plans
      'investTitle': 'Invest',
      'planNotFound': 'Plan not found',
      'goBack': 'Go Back',
      'enterValidAmount': 'Enter a valid amount',
      'minInvestmentAmount': 'Minimum investment is ₹{amt}',
      'investmentSuccessful': 'Investment successful!',
      'investmentFailed': 'Investment failed',
      'investmentPlanFallback': 'Investment Plan',
      'expectedReturn': 'Expected Return',
      'percentPerAnnum': '{n}% p.a.',
      'tenureLabel': 'Tenure',
      'monthsCount': '{n} months',
      'investmentAmountLabel': 'Investment Amount (₹)',
      'enterAmountHint': 'Enter amount',
      'paymentModeLabel': 'Payment Mode',
      'paymentModeWallet': 'Wallet Balance',
      'paymentModeRazorpay': 'Razorpay (UPI/Card)',
      'paymentModeBankTransfer': 'Bank Transfer',
      'confirmInvestment': 'Confirm Investment',
      'investmentPlansTitle': 'Investment Plans',
      'noInvestmentPlans': 'No investment plans available',
      'featuredBadge': 'FEATURED',
      'minAmountSuffix': '₹{amt} min',
      'monthsShort': '{n} mo',
      'viewAndInvest': 'View & Invest',
      // Colony drone timelapse
      'colonyTimelapseTitle': 'Colony Drone & Site Timelapse',
      'couldNotLoadColonies': 'Could not load colonies: {e}',
      'noColoniesYet': 'No colonies available yet.',
      'progressUpdatesBySiteTeam':
          'Progress updates published by the site team',
      'constructionMilestoneStages': 'Construction Milestone Stages',
      'noConstructionMilestones':
          'No construction milestones published for this colony yet.',
      'targetDate': 'Target: {d}',
      'inProgressLower': 'In progress',
      'droneClip': 'Drone Clip',
      // Colony plot grid
      'couldNotLoadPlots': 'Could not load plots.\nPlease try again.',
      'plotsSummary': '{t} plots · {a} available',
      'priceFromSqft': '₹{p}/sq.ft onwards',
      'searchPlotNumber': 'Search plot number…',
      'blockHeader': 'Block {b}',
      'nearDuplicateWarning':
          '{n} near-duplicate plot number group(s) in this block (e.g. A-1 vs A-001) — admin desk se clean karna hoga',
      'noPlotsMatching': 'No plots matching "{q}"',
      'noPlotsInView': 'No plots in this view',
      'sqftValue': '{v} sq.ft',
      'onHoldStatus': 'On Hold',
      'dimensionsLabel': 'Dimensions',
      'shapeLabel': 'Shape',
      'basePriceLabel': 'Base Price',
      'finalPriceLabel': 'Final Price',
      'bookedOnLabel': 'Booked On',
      'holdUntilLabel': 'Hold Until',
      'whatsappDeal': 'WhatsApp Deal',
      'downloadCostSheet': 'Download Cost Sheet (PDF)',
      'viewFullSpecsEmi': 'View Full Specifications & EMI Plan',
      'askAiAboutPlot': 'Ask AI about this plot',
      'enquireWaitingList': 'Enquire for Waiting List / Similar Plots',
      'cornerPlotBadge': 'Corner Plot',
      'parkFacingBadge': 'Park Facing',
      'mainRoadBadge': 'Main Road',
      'dimensionsValue': '{w} x {d} ft',
      'whatsappDealMessage':
          'Namaste APS Dream Home! I am interested in Plot #{n} in {c} ({price}). Please share deal details.',
      'whatsappWaitingMessage':
          'Hi APS Dream Home! Is Plot #{n} in {c} opening for re-booking or transfer?',
      // Customer agreements page
      'myAgreements': 'My Agreements',
      'myAgreementsSubtitle': 'View and manage your property agreements',
      'agreementsLoading': 'Loading your agreements...',
      'agreementsLoadFailed': 'Failed to load agreements',
      'agreementsLoadError': 'Error loading agreements: {e}',
      'noAgreementsYet': 'No Agreements Yet',
      'noAgreementsHint':
          'Your property agreements will appear here once you book a property.',
      'agreementSigned': 'Signed',
      'agreementPendingSignature': 'Pending Signature',
      'agreementBookingLine': 'Booking: {n}',
      'agreementPlotLine': 'Plot {p}, {c}',
      'agreementValueLine': 'Value: ₹{v}',
      'agreementCreatedLine': 'Created: {d}',
      'viewAction': 'View',
      'signAction': 'Sign',
      'downloadAction': 'Download',
      'agreementPdfUnavailable':
          'Agreement PDF is not available in the app yet. Use View to read it here, or contact the legal desk at +91 70074 44842 for the signed copy.',
      // Bank details page
      'bankAccountInformation': 'Bank Account Information',
      'accountHolderNameRequired': 'Account Holder Name *',
      'accountNumberRequired': 'Account Number *',
      'ifscCodeRequired': 'IFSC Code *',
      'ifscMustBe11': 'IFSC must be 11 characters',
      'bankNameRequired': 'Bank Name *',
      'requiredField': 'Required',
      'editBankDetails': 'Edit Bank Details',
      'secureEncrypted': 'Secure & Encrypted',
      'bankDetailsPrivacy':
          'Your bank details are encrypted and never shared with third parties.',
      'bankDetailsSaved': 'Bank details saved successfully!',
      'bankDetailsRejected': 'Bank details were rejected by the server',
      'failedToSave': 'Failed to save: {e}',
      // My contacts page
      'myContactsTitle': 'My Contacts',
      'stageNew': 'New',
      'stageContacted': 'Contacted',
      'stageClosed': 'Closed',
      'contactsLoadFailed': 'Could not load contacts',
      'contactsLoadFailedPull': 'Could not load contacts. Pull to retry.',
      'addContact': 'Add Contact',
      'contactNameRequired': 'Name *',
      'mobile10Required': 'Mobile (10-digit) *',
      'emailOptional': 'Email (optional)',
      'propertyRefOptional': 'Property reference (optional)',
      'propertyRefHint': 'e.g. Braj Radha Nagri, Plot B-12',
      'saveAction': 'Save',
      'nameAndMobileRequired': 'Name and mobile are required',
      'contactSaved': 'Contact saved',
      'contactSaveFailed': 'Could not save contact',
      'couldNotSaveWithError': 'Could not save: {e}',
      'stageUpdateFailed': 'Could not update stage',
      'couldNotUpdateWithError': 'Could not update: {e}',
      'contactFallback': 'Contact',
      'noContactsYet': 'No contacts yet',
      'noStageContacts': 'No {s} contacts',
      'noContactsHint':
          'Add buyers, renters and people who enquired about your property. Tap + to add your first contact.',
      'tryAnotherStageFilter': 'Try another stage filter.',
      'nextFollowupLine': 'Next follow-up: {d}',
      'moveStage': 'Move stage',
      'moveToStage': 'Move to {s}',
      // Registry desk page
      'registryDeskTitle': 'Registry & Deed Execution Desk',
      'bookSroSlot': 'Book Sub-Registrar Slot',
      'bookSroSlotHint':
          'Select your Gorakhpur SRO office and provide witness details.',
      'subRegistrarOffice': 'Sub-Registrar Office',
      'witness1Details': 'Witness 1 Details',
      'witness2Details': 'Witness 2 Details',
      'mobileNoHint': 'Mobile No.',
      'witness1Required': 'Please enter Witness 1 Name and Mobile Number',
      'slotRequested': 'Appointment slot requested!',
      'confirmSroSlot': 'Confirm SRO Appointment Slot',
      'officialSroRegistryDesk': 'Official SRO Registry Desk',
      'upRegisteredSaleDeed':
          'Government of Uttar Pradesh Registered Sale Deed',
      'stampDutyRate': 'Stamp Duty Rate',
      'stampDutyFallback': '7% Male, 6% Female',
      'bookSlot': 'Book Slot',
      'myRegistryAppointments': 'My Registry Appointments',
      'noPendingSroAppointment':
          'No pending SRO appointment. Tap "Book Slot" to schedule your registry appointment.',
      'officeLine': 'Office: {o}',
      'preferredDateLine': 'Preferred Date: {d}',
      'requiredDocsGuidelines': 'Required Documentation & Guidelines',
      // Registry timeline page
      'registryJourney': 'Registry Journey',
      'plotWithColony': 'Plot {p} • {c}',
      'bookingNumberLine': 'Booking {n}',
      'stagesCompletedLine': '{d} of {t} stages completed ({p}%)',
      'subRegistrarAppointment': 'Sub-Registrar Appointment',
      'whenLine': 'When: {d}',
      'venueLine': 'Venue: {v}',
      'documentsToCarry': 'Documents to carry:',
      'docCarryAllotment': 'Original allotment letter + receipts',
      'docCarryAgreement': 'Agreement for Sale (signed)',
      'docCarryAadhaarPan': 'Aadhaar + PAN (buyer + co-buyer)',
      'docCarryPhotos': 'Passport photos (4 each)',
      'docCarryNoc': 'NOC copy (if applicable)',
      'docCarryStampDuty': 'Stamp duty challan / receipt',
      'liveProgress': 'Live Progress',
      'stageNumber': 'Stage {n}',
      'onDateLine': 'On: {d}',
      'possessionCertificate': 'Possession Certificate',
      'handoverCompleteDownload':
          'Your handover is complete. Download the official certificate.',
      'certificateUnlocksAfterStage7':
          'Unlocks after Stage 7 (Mutation & Possession) is completed.',
      'downloadPossessionCertificate': 'Download Possession Certificate',
      'lockedUntilHandover': 'Locked until handover',
      'openUrl': 'Open: {u}',
      'downloadFailed': 'Download failed: {e}',
      // Colonies list page
      'searchColoniesHint': 'Search colonies...',
      'couldNotLoadColoniesHint':
          'Unable to load colonies. Please check your internet connection.',
      'noColoniesFound': 'No Colonies Found',
      'tryAdjustingFilters': 'Try adjusting your filters or search query',
      'clearFilters': 'Clear Filters',
      'availableCount': '{n} Available',
      'reraVerificationOnRequest': 'RERA & 143 VERIFICATION ON REQUEST',
      'perSqftLabel': 'per sqft',
      'perBlockSqftLabel': 'per block /sqft',
      'soldOfTotal': 'Sold: {s}/{t}',
      'viewDetails': 'View Details',
      // Plots list page
      'noColoniesAtMoment': 'No colonies available at the moment',
      'errorLoadingColonies': 'Error loading colonies',
      // Plot detail page
      'plotDetailsTitle': 'Plot Details',
      'costSheetPdf': 'Cost Sheet (PDF)',
      'failedToLoadPlotDetails': 'Failed to load plot details',
      'totalDealPrice': 'Total Deal Price',
      'enquire': 'Enquire',
      'plotMayNotExist': 'This plot may no longer exist.',
      'premiumLocation': 'Premium Location',
      'plotNoLabel': 'Plot No.',
      'specificationsLabel': 'Specifications',
      'frontWidthLabel': 'Front Width',
      'depthLabel': 'Depth',
      'featuresLabel': 'Features',
      'mainRoadFacingFeature': 'Main Road Facing',
      'priceBreakdownLabel': 'Price Breakdown',
      'cornerPremium': 'Corner Premium',
      'parkFacingPremium': 'Park Facing Premium',
      'roadFacingPremium': 'Road Facing Premium',
      'totalPriceLabel': 'Total Price',
      'smartEmiPlan': 'Smart EMI & Payment Plan',
      'indicativeEstimateNote':
          'Indicative estimate only — your exact installment schedule is generated after booking.',
      'estMonthlyEmi': 'Est. Monthly EMI',
      'monthlyEmiValue': '₹{amt} / mo',
      'for36Months': '(for 36 months)',
      'minDownPayment': 'Min. Down Payment',
      'indicativeConfirmAtBooking': '(indicative — confirm at booking)',
      'aiPropertyAdvisor': 'APS AI Property Advisor',
      'aiAdvisorQuestions':
          'Have questions about Plot #{n} legal 143 mutation status, road connectivity, or price negotiation?',
      'consultAiAssistant': 'Consult AI Assistant Now',
      'bookThisPlot': 'Book This Plot',
      'plotIsBooked': 'Plot is Booked',
      'bookedByLine': 'Booked by: {n}',
      // Loan foreclosure page
      'loanForeclosureTitle': 'Loan Foreclosure & Settlement',
      'earlyForeclosureOffer': 'Early Foreclosure Offer',
      'savePercent': 'SAVE {n}%',
      'settlementOffer': 'SETTLEMENT OFFER',
      'foreclosureBannerNote':
          'Close your plot loan today in 1-step and get an instant waiver on outstanding balance.',
      'outstandingLabel': 'Outstanding',
      'instantDiscount': 'Instant Discount',
      'netSettlement': 'Net Settlement',
      'settlementBreakdown': 'Settlement Breakdown',
      'originalPlotValue': 'Original Plot Value',
      'totalPaidSoFar': 'Total Paid So Far',
      'remainingPrincipal': 'Remaining Principal',
      'foreclosureRebate': 'Foreclosure Rebate',
      'foreclosureRebatePct': 'Foreclosure Rebate ({p}%)',
      'netPayableFullSettlement': 'Net Payable for Full Settlement',
      'instantSettlementUpi': '1. Instant Settlement via UPI',
      'launchUpiAppsHint':
          'Launch GPay, PhonePe, or Paytm with pre-filled amount and settlement note.',
      'paySettlementViaUpi': 'Pay Settlement via UPI App',
      'submitPaymentRefUtr': '2. Submit Payment Reference (UTR)',
      'utrExplainHint':
          'Paid via NetBanking/IMPS/UPI? Enter the 12-digit transaction UTR to issue your Zero-Dues Certificate.',
      'bankRefUtrLabel': 'Bank Reference / UTR Number *',
      'utrExampleHint': 'e.g. 612093847291',
      'confirmSettlementRequest': 'Confirm Settlement Request',
      'settlementTerms': 'Settlement Terms & Guarantees',
      'couldNotLaunchUpiUseImps':
          'Could not launch UPI app. Please use IMPS/NEFT or QR.',
      'enterUtrReference': 'Please enter UPI/Bank UTR reference number.',
      'settlementRequestSubmitted': 'Settlement request submitted!',
      'settlementRequestFailed': 'Settlement request failed',
      'couldNotLoadSettlementQuote': 'Could not load your settlement quote.',
      // Maintenance dues page
      'societyMaintenanceDues': 'Society Maintenance Dues',
      'couldNotLaunchUpiUseNetbanking':
          'Could not launch UPI app. Please use NetBanking or QR code.',
      'paymentDoneQuestion': 'Payment done?',
      'paymentDoneDialogHint':
          'After completing the UPI payment, enter its UTR / transaction reference to record it against this due.',
      'utrTransactionRefLabel': 'UTR / transaction reference',
      'notYet': 'Not yet',
      'recordPayment': 'Record payment',
      'invalidDueRecord': 'Invalid due record. Please refresh and try again.',
      'paymentRecordedReceipt': 'Payment recorded. Receipt {r}',
      'paymentRecordedSuccess': 'Payment recorded successfully!',
      'couldNotRecordPaymentRetry':
          'Could not record the payment. Please try again.',
      'couldNotRecordPayment': 'Could not record payment: {e}',
      'totalPending': 'Total Pending',
      'summaryUnavailable': 'Summary unavailable',
      'dueForPayment': 'Due for payment',
      'allDuesClear': 'All dues clear',
      'lifetimePaidDues': 'Lifetime paid dues',
      'maintenanceInvoices': 'Maintenance Invoices',
      'recordsCount': '{n} records',
      'noOutstandingDues': 'No Outstanding Maintenance Dues',
      'noOutstandingDuesHint':
          'All your township maintenance, street lighting, and security service dues are fully paid and up to date.',
      'periodLine': 'Period: {m}',
      'colonyPlotLine': '{c} • Plot {p}',
      'townshipFallback': 'Township',
      'paidBadge': 'PAID',
      'pendingBadge': 'PENDING',
      'payViaUpi': 'Pay via UPI',
      'receiptInPaymentHistory':
          'Your payment receipt is available in Payment History after verification by our accounts team.',
      // PMAY subsidy checker
      'pmayTitle': 'PMAY Subsidy Checker',
      'pmayIntro':
          'Pradhan Mantri Awas Yojana (Urban) ka indicative band aur required documents. Final eligibility bank aur official PMAY guidelines se confirm hoti hai.',
      'pmayIncomeLabel': 'Annual household income (₹)',
      'pmayOwnPuccaQuestion': 'Do you own a pucca house?',
      'yesLabel': 'Yes',
      'noLabel': 'No',
      'pmayCheckBand': 'Check indicative band',
      'pmayIndicativeCategory': 'Indicative category',
      'pmayDocumentsNeeded': 'Documents usually needed',
      'pmayFillBoth': 'Income aur "pucca house" dono bharein',
      'pmayBandEws': 'EWS (indicative)',
      'pmayBandLig': 'LIG (indicative)',
      'pmayBandMig': 'MIG (indicative)',
      'pmayBandAbove':
          'Above the commonly published PMAY-Urban income bands (indicative)',
      'pmayDocAadhaar': 'Aadhaar cards of household members',
      'pmayDocPan': 'PAN card (if available)',
      'pmayDocIncome': 'Income proof / salary slips or income certificate',
      'pmayDocBank': 'Bank passbook or cancelled cheque',
      'pmayDocProperty':
          'Property documents (agreement / registry / allotment letter, as applicable)',
      'pmayDocCaste':
          'Caste/category certificate (only where a category benefit is claimed)',
      // Prepayment savings calculator
      'prepayTitle': 'Prepayment Savings',
      'prepayIntro':
          'Apni EMI schedule se numbers bharein - estimate dikhega ki extra payment se kitna interest bachega aur loan kitni jaldi band hoga.',
      'prepayBalanceLabel': 'Outstanding balance (₹)',
      'prepayEmiLabel': 'Monthly EMI (₹)',
      'prepayRateLabel': 'Annual interest rate (%)',
      'prepayAmountLabel': 'Prepayment amount (₹)',
      'prepayCalculate': 'Calculate savings',
      'prepayEnterAllNumbers': 'Sabhi numbers bharein (valid)',
      'prepayCalcFailedNoMsg': 'Calculation nahi hui',
      'prepayCalcFailed': 'Calculation failed: {e}',
      'prepayEstimateReady': 'Estimate ready',
      'prepayInterestSaved': 'Interest saved',
      'prepayMonthsSaved': 'Months saved',
      'prepayNewBalance': 'New balance',
      'prepayOldTenure': 'Old tenure',
      'prepayNewTenure': 'New tenure',
      'prepayNote':
          'Ye sirf estimate hai - actual prepayment, charges aur settlement bank/desk confirm karte hain.',
      'prepayOpenPassbook': 'Passbook kholein',
      // Property alerts
      'propertyAlertsTitle': 'Property Alerts',
      'alertsSubtitle':
          'Get notified about properties that match your preferences',
      'alertsSaved': 'Alert preferences saved',
      'alertsSaveFailed': 'Failed to save: {e}',
      'savePreferences': 'Save Preferences',
      'alertTypesTitle': 'Alert Types',
      'alertNewListings': 'New listings',
      'alertNewListingsHint': 'When new properties match your criteria',
      'alertPriceDrops': 'Price drops',
      'alertPriceDropsHint': 'When a property price is reduced',
      'alertStatusChanges': 'Status changes',
      'alertStatusChangesHint': 'When availability status changes',
      'alertWeeklyDigest': 'Weekly digest',
      'alertWeeklyDigestHint': 'Summary of matching properties',
      'notificationChannelsTitle': 'Notification Channels',
      'pushNotifications': 'Push Notifications',
      'pushNotificationsHint': 'Instant alerts on your device',
      'emailChannelHint': 'Send alerts to your email',
      'smsLabel': 'SMS',
      'smsChannelHint': 'Text message alerts',
      'alertFrequencyTitle': 'Alert Frequency',
      'freqInstant': 'Instant',
      'freqDaily': 'Daily',
      'freqWeekly': 'Weekly',
      'locationPreferencesTitle': 'Location Preferences',
      'addLocationHint': 'Add a location',
      'noLocationsAdded':
          'No locations added. Add locations to monitor specific areas.',
      'priceRangeTitle': 'Price Range',
      'anyLabel': 'Any',
      'fiftyCr': '50 Cr',
      'propertyTypesTitle': 'Property Types',
      'typeHouse': 'House',
      'typeFlat': 'Flat',
      'typeShop': 'Shop',
      // Referral program
      'refTitle': 'Refer & Earn',
      'refShareCode': 'Share Code',
      'refMyQr': 'My Referral QR',
      'refSignups': 'Signups',
      'refEarnings': 'Earnings',
      'whatsappLabel': 'WhatsApp',
      'refMore': 'More',
      'refHowItWorks': 'How It Works',
      'refStep1Title': 'Share Your Code',
      'refStep1Sub': 'Send your referral code to friends and family',
      'refStep2Title': 'Friend Registers',
      'refStep2Sub': 'They sign up using your referral code',
      'refStep3Title': 'You Earn Rewards',
      'refStep3Sub': 'Get rewards when they complete their first transaction',
      'refHistoryTitle': 'Referral History',
      'refNoReferralsYet': 'No referrals yet',
      'refShareToEarn': 'Share your code to start earning rewards',
      'refUnknownUser': 'Unknown',
      'refTermsTitle': 'Terms & Conditions',
      'refTerm1':
          'Referral rewards are credited after the referred user completes their first booking.',
      'refTerm2':
          'The referred user must register with a valid phone number and email.',
      'refTerm3':
          'Rewards are non-transferable and subject to applicable taxes.',
      'refTerm4':
          'APS Dream Home reserves the right to modify the referral program at any time.',
      'refTerm5': 'Self-referrals are not permitted.',
      'refLoadFailed':
          'Could not load referral data.\nPlease check your connection and try again.',
      'refQrTitle': 'Referral QR Code',
      'closeAction': 'Close',
      'refQrHint':
          'Let friends & clients scan with their camera to join with your referral.',
      'refLinkCopiedShort': 'Referral link copied!',
      'refShareMessageWithLink':
          'Join APS Dream Home using my referral code {c} and get exclusive benefits!\n{url}',
      // Solar subsidy
      'solarTitle': 'PM Surya Ghar Solar',
      'solarCalculatorTitle': 'Solar Subsidy Calculator',
      'solarSubsidyLine':
          'Central subsidy up to ₹78,000 + UP state subsidy up to ₹30,000',
      'solarRooftopLabel': 'Rooftop / plot area (sq.ft)',
      'solarBillLabel': 'Current monthly electricity bill (₹)',
      'solarCustomCapacityLabel': 'Custom capacity (kW) — optional',
      'solarLeaveBlankAuto': 'Leave blank for auto',
      'solarApplyTitle': 'Apply for Solar Subsidy',
      'solarApplyNeedsInputs':
          'Enter plot area and monthly bill first, then tap Calculate.',
      'solarConsumerNumberLabel': 'Electricity consumer number (optional)',
      'solarDiscomLabel': 'DISCOM provider',
      'solarDeskNote':
          'Our solar desk will verify feasibility and call you. Submission does not guarantee subsidy approval.',
      'solarSubmitApplication': 'Submit Application',
      'solarSummaryLine':
          '{capacity} kW system · Project est. {project} · Subsidy {subsidy} · You pay {pay}',
      'solarApplicationSubmitted':
          'Application {token} submitted. Our solar desk will contact you.',
      'solarCouldNotSubmitApp': 'Could not submit application',
      'solarMyRequests': 'My Solar Requests',
      'solarRecommended': '{capacity} kW system recommended',
      'solarRooftopWarning':
          'Estimated rooftop ({a} sq.ft) is below the {r} sq.ft this capacity needs. Consider a smaller system.',
      'solarProjectCost': 'Project cost',
      'solarCentralSubsidy': 'Central subsidy (PM Surya Ghar)',
      'solarStateSubsidy': 'UP state subsidy',
      'solarTotalSubsidy': 'Total subsidy',
      'solarNetPayable': 'Net payable',
      'solarMonthlyGeneration': 'Est. monthly generation',
      'solarMonthlySavings': 'Est. monthly savings',
      'solarAnnualSavings': 'Est. annual savings',
      'solarPaybackPeriod': 'Payback period',
      'solar25YearSavings': '25-year net savings',
      'unitsPerMonth': '{n} units / month',
      'yearsValue': '{n} years',
      'solarNoApplicationsYet': 'No solar subsidy applications yet',
      'solarNoApplicationsHint':
          'Calculate your savings above, then apply from the web portal or ask your executive to raise a request.',
      // Registry appointments, registry slip, township grievances & utility
      // desks
      'networkErrorPullRetry': 'Network error. Please pull down to retry.',
      'networkErrorTryAgain': 'Network error. Please try again.',
      // Registry appointments page
      'regApptLoadFailed': 'Could not load appointments.',
      'regApptInvalidBookingId': 'Please enter a valid Booking ID.',
      'regApptRequestFailed': 'Appointment request failed.',
      'regApptTitle': 'Registry Appointment',
      'regApptBookSlotTitle': 'Book SRO Registry Slot',
      'regApptBookingIdHint': 'Enter your plot booking ID',
      'regApptSroOffice': 'SRO Office',
      'regApptPreferredDate1Label': 'Preferred Date 1 (YYYY-MM-DD)',
      'regApptPreferredDate2Label': 'Preferred Date 2 (YYYY-MM-DD)',
      'regApptDateExampleHint': 'e.g. 2026-10-25',
      'regApptOptional': 'optional',
      'regApptWitness1Name': 'Witness 1 Name',
      'regApptWitness1Phone': 'Witness 1 Phone',
      'regApptWitness1Aadhaar': 'Witness 1 Aadhaar',
      'regApptWitness2Name': 'Witness 2 Name',
      'regApptWitness2Phone': 'Witness 2 Phone',
      'regApptWitness2Aadhaar': 'Witness 2 Aadhaar',
      'regApptNotes': 'Notes',
      'regApptSubmit': 'Request Registry Appointment',
      'regApptStampDutyNote':
          'Stamp duty & registration fee are calculated automatically from your booking value. You will receive an appointment token once the request is accepted.',
      'regApptMyAppointments': 'My Appointments',
      'regApptEmptyTitle': 'No registry appointments yet',
      'regApptEmptyHint':
          'Book your first SRO registry slot above. You will need your plot Booking ID.',
      'regApptCreated': 'Created',
      'regApptConfirmed': 'Confirmed',
      'regApptStampDuty': 'Stamp Duty',
      'regApptRegFee': 'Reg Fee',
      'regApptViewSlip': 'View Slip',
      'regApptRequested': 'Appointment requested: {token}',
      'regApptColonyPlot': '{c} • Plot {p}',
      // Registry appointment slip page
      'regSlipLoadFailed': 'Could not load slip.',
      'regSlipTitle': 'Registry Slip',
      'regSlipHeading': 'Registry Appointment Slip',
      'regSlipSubtitle': 'APS Dream Home • Sub-Registrar Office',
      'regSlipAppointmentToken': 'Appointment Token',
      'regSlipBookingDetails': 'Booking Details',
      'regSlipPlotNumber': 'Plot Number',
      'regSlipCustomerName': 'Customer Name',
      'regSlipCustomerPhone': 'Customer Phone',
      'regSlipAppointmentDetails': 'Appointment Details',
      'regSlipPreferredDate1': 'Preferred Date 1',
      'regSlipPreferredDate2': 'Preferred Date 2',
      'regSlipConfirmedDate': 'Confirmed Date',
      'regSlipAssignedExecutive': 'Assigned Executive',
      'regSlipExecutivePhone': 'Executive Phone',
      'regSlipDeedNumber': 'Deed Registration Number',
      'regSlipFees': 'Fees',
      'regSlipRegistrationFee': 'Registration Fee',
      'regSlipTotalPayable': 'Total Payable',
      'regSlipPrint': 'Print Slip',
      'regSlipShareWhatsapp': 'Share via WhatsApp',
      'regSlipPdfError': 'Could not generate slip PDF: {e}',
      // Township grievances page
      'townGrievCatWater': 'Water Supply & STP',
      'townGrievCatLighting': 'Street Lighting & Power',
      'townGrievCatDrainage': 'Drainage & Waste Collection',
      'townGrievCatSecurity': 'Security & Boom Barrier',
      'townGrievCatRoads': 'Roads & Civil Maintenance',
      'townGrievCatParks': 'Parks & Greenery',
      'townGrievCatOther': 'Other Township Matter',
      'townGrievLodgeTitle': 'Lodge Township Grievance',
      'townGriev48hNote':
          '48-hour target — APS Field Engineers respond within 48 hours',
      'townGrievPriorityLow': 'LOW',
      'townGrievPriorityMedium': 'MEDIUM',
      'townGrievPriorityHigh': 'HIGH',
      'townGrievPriorityEmergency': 'EMERGENCY',
      'townGrievComplaintTitle': 'Complaint Title',
      'townGrievTitleHint': 'e.g. Street lamp not working near Plot 42',
      'townGrievDescription': 'Detailed Description',
      'townGrievDescriptionHint':
          'Please provide exact location, landmark, and problem details...',
      'townGrievSubmit': 'Submit Grievance',
      'townGrievFillBoth': 'Please fill in both title and description',
      'townGrievHelpdeskTitle': 'Township Resident Helpdesk',
      'townGrievLodgeComplaint': 'Lodge Complaint',
      'townGrievEmptyTitle': 'No Complaints Lodged',
      'townGrievEmptyHint':
          'Everything in your township is running smoothly! If you ever face any issues with water, electricity, security, or roads, tap below to lodge a complaint.',
      'townGrievLodgeFirst': 'Lodge First Grievance',
      'townGrievFallbackTitle': 'Grievance',
      'townGrievTarget48h': 'Target: 48h',
      'townGrievSubmitted': 'Grievance submitted successfully! Token: {t}',
      'townGrievSubmitFailed': 'Submission failed: {e}',
      // Township operations page
      'townOpsLoadFailed': 'Could not load township operations.',
      'townOpsStaffOnly':
          'Ye township operations staff desk hai — ye sirf staff/admin accounts se khulta hai. Customer ke liye apni site visits "My Site Visits" mein milengi.',
      'townOpsTitle': 'Township Operations',
      'townOpsNoDesks': 'No utility desks are configured yet.',
      'townOpsDesksTitle': 'Utility Desks',
      'townOpsSummary': '{live} of {total} desks reporting · {records} records',
      'townOpsNoDataYet': 'No data yet',
      'townOpsDeskFallback': 'Utility',
      // Township utility detail page
      'townUtilLoadFailed': 'Could not load this desk.',
      'townUtilStaffOnly':
          'Ye utility desk staff-only hai — sirf staff/admin accounts se khulta hai.',
      'townUtilDeskFallback': 'Utility Desk',
      'townUtilRecords': 'Records',
      'townUtilColoniesCovered': 'Colonies covered',
      'townUtilLatestLog': 'Latest log',
      'townUtilEmptyTitle': 'No readings logged yet',
      'townUtilEmptyHint':
          'Logs are entered from the web admin desk. They will appear here automatically.',
      // Shared labels (owner listing, post property, AI suggestions)
      'bedroomLabel': 'Bedrooms',
      'bathroomLabel': 'Bathrooms',
      'furnishedLabel': 'Furnished',
      'furnishingUnfurnished': 'Unfurnished',
      'furnishingSemi': 'Semi-Furnished',
      'furnishingFully': 'Fully-Furnished',
      'exampleValue': 'e.g. {v}',
      'daysAgoShort': '{n}d ago',
      'hoursAgoShort': '{n}h ago',
      'minutesAgoShort': '{n}m ago',
      'weeksAgoShort': '{n}w ago',
      // Owner property detail page
      'ownerPropTitle': 'Owner Listing',
      'ownerPropAskAi': 'Ask AI about this listing',
      'ownerPropListingHash': 'Listing #{n}',
      'ownerPropInquiryPrefill':
          'Namaste! I am interested in your listing "{t}". Please share full details.',
      'ownerPropDefaultBuyerName': 'Interested Buyer',
      'ownerPropInquirySent':
          'Inquiry sent! The seller will get in touch with you soon.',
      'ownerPropCouldNotSendInquiry': 'Could not send inquiry',
      'ownerPropInquiryFailed': 'Inquiry failed. Please try again.',
      'ownerPropNotFoundTitle': 'Listing not available',
      'ownerPropNotFoundHint':
          'It may be pending verification or already sold.',
      'ownerPropBackToListings': 'Back to listings',
      'ownerPropUrgentBadge': 'URGENT',
      'ownerPropFeaturedBadge': 'FEATURED',
      'ownerPropOwnerPrice': 'Owner price',
      'ownerPropDirectFromOwner': 'Direct from owner',
      'ownerPropSellerPhone':
          'Seller phone: {p}. Contact unlocked after inquiry.',
      'ownerPropContactUnlocked': 'Contact unlocked after inquiry.',
      'ownerPropSendInquiryTitle': 'Send Inquiry to Seller',
      'ownerPropSendInquiryHint':
          'The seller gets a push notification and will reach out to you.',
      'ownerPropYourPhone': 'Your phone',
      'ownerPropValidPhone': 'Enter a valid phone number',
      'ownerPropYourMessage': 'Your message',
      'ownerPropShortMessage': 'Write a short message',
      'ownerPropSending': 'Sending...',
      'ownerPropSendInquiry': 'Send Inquiry',
      'ownerPropAboutProperty': 'About this property',
      'ownerPropCityFallback': 'Gorakhpur',
      // Post property page
      'postPropertyTitle': 'Post Property',
      'postPropertyEditTitle': 'Edit Listing',
      'postPropSectionDetails': 'Property Details',
      'postPropSectionTypePrice': 'Type & Price',
      'postPropSectionLocationSize': 'Location & Size',
      'postPropSectionPhotos': 'Photos',
      'postPropTitleLabel': 'Property Title',
      'postPropTitleHint': 'e.g. 3 BHK House in Suryoday Heights',
      'postPropTitleRequired': 'Title is required',
      'postPropDescHint': 'Describe your property...',
      'postPropDescRequired': 'Description is required',
      'postPropPropertyType': 'Property Type',
      'postPropListingLabel': 'Listing',
      'postPropPriceLabel': 'Price (₹)',
      'postPropPriceRequired': 'Price is required',
      'postPropValidPrice': 'Enter valid price',
      'postPropLocationHint': 'e.g. Suryoday Heights, Gorakhpur',
      'postPropLocationRequired': 'Location is required',
      'postPropAreaSqft': 'Area (sqft)',
      'postPropFurnishing': 'Furnishing',
      'postPropPhotosSelected': '{n}/10 photos selected',
      'postPropAddPhotos': 'Add Photos',
      'postPropAddMorePhotos': 'Add More Photos',
      'postPropSaveChanges': 'Save Changes',
      'postPropSubmit': 'Submit Property',
      'postPropSubmitted': 'Property submitted successfully!',
      'postPropSubmitFailed': 'Submission failed. Please try again.',
      'postPropErrorWith': 'Error: {e}',
      'postPropTypeFarmhouse': 'Farmhouse',
      'postPropTypeCommercial': 'Commercial',
      'postPropSell': 'Sell',
      'postPropRent': 'Rent',
      // User AI suggestions page
      'aiSugTitle': 'AI Suggestions',
      'aiSugEmptyTitle': 'No AI Suggestions Yet',
      'aiSugEmptyHint':
          'As you browse properties, our AI will generate personalized suggestions for you.',
      'aiSugDetailsUnavailable': 'Details are unavailable for this suggestion',
      // User inquiries page
      'inqTitle': 'My Inquiries',
      'inqMarkAllRead': 'Mark all read',
      'inqBuyerSellerMessages': 'Buyer-seller messages',
      'inqLoadFailed': 'Failed to load inquiries: {e}',
      'inqNewBadge': 'NEW',
      'inqEmptyTitle': 'No Inquiries Yet',
      'inqEmptyHint': 'Your property inquiries will appear here',
      // User network page
      'netTitle': 'My Network',
      'netOverview': 'Overview',
      'netDirectReferrals': 'Direct Referrals',
      'netYourReferralCode': 'Your Referral Code',
      'netReferralCodeHint':
          'Friends joining with your code credit you as referrer',
      'netCopyCode': 'Copy code',
      'netReferralCodeCopied': 'Referral code copied',
      'netShareOnWhatsapp': 'Share on WhatsApp',
      'netShareMessage':
          'Namaste! Join APS Dream Home with my referral code {c} and explore Gorakhpur plots. Code: {c}',
      'netNoCodeYet':
          'No referral code yet. Create yours instantly below — you can start sharing right away.',
      'netCodeReady': 'Your referral code is ready: {c}',
      'netCreateCodeFailed': 'Could not create code. Try again.',
      'netCreateCodeError': 'Could not create code: {e}',
      'netCreating': 'Creating…',
      'netCreateMyCode': 'Create my code',
      'netAskOnWhatsapp': 'Ya WhatsApp par poochho',
      'netWhatsappQuestion': 'Hi, I have a question about my referral code.',
      'netCurrentRank': 'Current Rank',
      'netNextRank': 'Next: {r}',
      'netProgressToRank': 'Progress to {r}',
      'netPercentComplete': '{n}% Complete',
      'netTotalTeam': 'Total Team',
      'netActiveMembers': 'Active Members',
      'netTeamBusiness': 'Team Business',
      'netTeamBusinessVolume': 'Team Business Volume',
      'netDownlineHint': 'Total business generated by your downline',
      'netDirectReferralsCount': 'Direct Referrals ({n})',
      'netActiveCount': '{n} Active',
      'netNoReferralsYet': 'No Direct Referrals Yet',
      'netShareCodeToBuild': 'Share your referral code to build your team',
      'netJoined': 'Joined: {d}',
      // Auth screens (login / register / forgot password) + splash
      'splashTagline': 'Your Dream Home Awaits',
      'loginBiometricReason': 'Unlock APS Dream Home with biometrics',
      'authBrandReraLine':
          'GORAKHPUR TOWNSHIPS • ASK US FOR RERA STATUS',
      'enterYourEmail': 'Enter your email',
      'pleaseEnterEmail': 'Please enter your email',
      'pleaseEnterValidEmail': 'Please enter a valid email',
      'passwordLabel': 'Password',
      'enterYourPassword': 'Enter your password',
      'pleaseEnterPassword': 'Please enter your password',
      'passwordMinChars': 'Password must be at least {n} characters',
      'rememberMe': 'Remember me',
      'signingIn': 'Signing in...',
      'unlockWith': 'Unlock with {name}',
      'phoneNumberLabel': 'Phone Number',
      'loginPhoneHint': '+91 98765 43210',
      'loginPhoneRequired': 'Please enter your phone number',
      'loginPhoneInvalid': 'Please enter a valid phone number',
      'enterOtpTitle': 'Enter OTP',
      'otpSentToPhone': 'OTP sent to {phone}',
      'sendOtp': 'Send OTP',
      'phoneOtpNote': 'We will send a verification code to your phone',
      'orContinueWith': 'or continue with',
      'googleSignInCancelled':
          'Google Sign-In was cancelled. Please try again.',
      'googleSignInFailed': 'Google Sign-In failed: {e}',
      'forgotPasswordQuestion': 'Forgot Password?',
      'dontHaveAccount': "Don't have an account? ",
      'registerNow': 'Register Now',
      'exploreAsGuest':
          'Explore Townships as Guest • बिना लॉगिन देखे',
      'whatsappSupport': 'WhatsApp Support: +91 9277121112',
      'loginErrorInvalidCredentials':
          'Email or password is incorrect. Please check and try again.',
      'loginErrorTooManyAttempts':
          'Too many attempts. Please wait a minute and try again.',
      'loginErrorNoInternet':
          'No internet connection. Please check your network and try again.',
      'loginFailedTryAgain': 'Login failed. Please try again.',
      'genericErrorTryAgain': 'Something went wrong. Please try again.',
      'sponsorChecking': 'Sponsor code check ho raha hai...',
      'sponsorLine':
          'Sponsor: {name}{meta} — naam sahi hai to hi aage badhein.',
      'sponsorCodeInvalid':
          'Ye code kisi active sponsor ka nahi mila. Galat code se registration ruk jayega — code check karein, ya khaali chhod dein (company sponsor APS0001).',
      'createAccount': 'Create Account',
      'registerSubtitle':
          'Join APS Dream Home & explore verified townships',
      'joinAsLabel': 'I want to join as:',
      'roleCustomer': 'Customer',
      'roleCustomerSubtitle': 'Buy Plots',
      'roleAssociate': 'Associate',
      'roleAssociateSubtitle': 'Sell & Earn',
      'registerFullNameHint': 'Enter your full name',
      'registerNameMin3': 'Name must be at least 3 characters',
      'registerEmailHint': 'Enter your email address',
      'registerPhoneHint': 'Enter 10 digit phone number',
      'registerPhoneInvalid10': 'Please enter a valid 10 digit number',
      'registerPasswordHint': 'Create a strong password',
      'registerPasswordRequired': 'Please enter a password',
      'confirmPasswordLabel': 'Confirm Password',
      'registerConfirmPasswordHint': 'Re-enter your password',
      'registerConfirmPasswordRequired': 'Please confirm your password',
      'passwordsDoNotMatch': 'Passwords do not match',
      'sponsorReferralCodeLabel': 'Sponsor / Referral Code *',
      'referralCodeOptionalLabel': 'Referral Code (Optional)',
      'sponsorCodeHintAssociate':
          'Apna sponsor code daalein — nahi hai to company sponsor ke under activate hoga',
      'referralCodeHint':
          'Enter referral code (defaults to APS0001 if empty)',
      'associateSponsorInfo':
          'Sponsor code MLM ke liye jaruri hai. Agar aapke paas code nahi hai (direct/walk-in), account company sponsor (APS0001) ke under turant activate hoga. Baad me reason ke saath sponsor change request kar sakte hain.',
      'customerReferralInfo':
          'Have a referral code? Enter it to join under an associate (or leave blank to default to APS Dream Home).',
      'creatingAccount': 'Creating Account...',
      'alreadyHaveAccount': 'Already have an account? ',
      'termsConsentText':
          'I agree to the Terms of Service and Privacy Policy, and consent to '
              'my personal data being processed for registration and services.',
      'termsOfService': 'Terms of Service',
      'privacyPolicy': 'Privacy Policy',
      'registrationSuccessWelcome':
          'Registration successful! Welcome to APS Dream Home.',
      'joinedViaReferral':
          'Joined via referral: {code}. Check your profile for your own code!',
      'registrationPendingApproval':
          'Registration successful! Admin approval pending hai — approve hone par login hoga.',
      'forgotPasswordTitle': 'Forgot Password',
      'stepOtp': 'OTP',
      'enterValidEmailAddress': 'Please enter a valid email address',
      'failedToSendOtp': 'Failed to send OTP',
      'complete6DigitOtp': 'Please enter the complete 6-digit OTP',
      'invalidOtpCode': 'Invalid OTP',
      'failedToResetPassword': 'Failed to reset password',
      'otpResentSuccess': 'OTP resent successfully',
      'failedToResendOtp': 'Failed to resend OTP',
      'resetYourPassword': 'Reset your password',
      'resetPasswordIntro':
          'Enter the email address associated with your account and we\'ll send you a 6-digit verification code.',
      'emailExampleHint': 'you@example.com',
      'backToLogin': 'Back to Login',
      'enterVerificationCode': 'Enter verification code',
      'otpSentToEmail': 'We sent a 6-digit code to\n{email}',
      'verifyOtp': 'Verify OTP',
      'changeEmail': 'Change Email',
      'didntReceiveCode': "Didn't receive the code? ",
      'resendOtp': 'Resend OTP',
      'resendInSeconds': 'Resend in {s}s',
      'setNewPassword': 'Set new password',
      'createStrongPasswordForAccount':
          'Create a strong password for your account.',
      'newPasswordLabel': 'New Password',
      'resetPasswordAction': 'Reset Password',
      'hintMin6Chars': 'At least 6 characters',
      'hintContainsNumber': 'Contains a number',
      'hintPasswordsMatch': 'Passwords match',
      'passwordResetTitle': 'Password Reset',
      'passwordResetSuccessBody':
          'Your password has been successfully reset.\nYou can now login with your new password.',
      'loginAction': 'Login',
      // Associate portal
      'assocStartMakingSales': 'Start making sales to earn commissions',
      'assocChangeSponsor': 'Change Sponsor',
      'timeTodayLower': 'today',
      'timeYesterdayLower': 'yesterday',
      'timeRecently': 'recently',
      'timeDaysAgo': '{n} days ago',
      'timeWeeksAgo': '{n} weeks ago',
      'timeMonthsAgo': '{n} months ago',
      'assocCommTitle': 'My Commission',
      'assocCommNoCommissionsYet': 'No commissions yet',
      'assocCommNotes': 'Notes',
      'assocPayTitle': 'My Earnings',
      'assocPayRequestPayout': 'Request Payout',
      'assocPayEarningsLoadFailed': 'Failed to load earnings: {e}',
      'assocPayEarningsOverview': 'Earnings Overview',
      'assocPayPendingPayout': 'Pending Payout',
      'assocPayPaidOut': 'Paid Out',
      'assocPayProcessingFilter': 'Processing',
      'assocPayNoEarningsYet': 'No earnings yet',
      'assocPayNoFilteredPayouts': 'No {f} payouts found',
      'assocPayTypeDirectSale': 'Direct Sale Commission',
      'assocPayTypeTeamBonus': 'Team Bonus',
      'assocPayTypePerformanceBonus': 'Performance Bonus',
      'assocPayTypeMilestone': 'Milestone Reward',
      'assocPayTypeClawback': 'Clawback',
      'assocPayRefLine': 'Ref: {r}',
      'assocTeamTitle': 'My Team',
      'assocTeamYourSponsor': 'TUMHARA SPONSOR',
      'assocTeamCompanyBadge': 'COMPANY',
      'assocTeamInactiveBadge': 'INACTIVE',
      'assocTeamTotalTeam': 'Total Team',
      'assocTeamTotalSales': 'Total Sales',
      'assocTeamSearchHint': 'Search team members...',
      'assocTeamUnknownMember': 'Unknown',
      'assocTeamInactiveStatus': 'Inactive',
      'assocTeamDownline': 'Downline',
      'assocTeamMembersCount': '{n} members',
      'assocTeamJoined': 'Joined',
      'assocTeamNotAvailable': 'Not available',
      'assocTeamCallMember': 'Call Member',
      'assocTeamNoMatchingMembers': 'No matching members',
      'assocTeamNoMembersYet': 'No team members yet',
      'assocTeamTryDifferentSearch': 'Try a different search term',
      'assocTeamStartReferring':
          'Start referring people to build your team',
      'assocLeadTitle': 'My Leads',
      'assocLeadSearchHint': 'Search leads...',
      'assocLeadImportTooltip': 'Import leads (CSV)',
      'assocLeadExportTooltip': 'Export leads (CSV)',
      'assocLeadNew': 'New',
      'assocLeadContacted': 'Contacted',
      'assocLeadInterested': 'Interested',
      'assocLeadVisited': 'Visited',
      'assocLeadClosed': 'Closed',
      'assocLeadLost': 'Lost',
      'assocLeadNoLeadsYet': 'No leads yet',
      'assocLeadNoStatusLeads': 'No {s} leads',
      'assocLeadNewAppearHere': 'New leads will appear here',
      'assocLeadTryAdjustFilters': 'Try adjusting your filters',
      'assocLeadInterestedIn': 'Interested in: {v}',
      'assocLeadBudget': 'Budget',
      'assocLeadNotSpecified': 'Not specified',
      'assocLeadCreated': 'Created {d}',
      'assocLeadEditTooltip': 'Edit lead',
      'assocLeadFilterTitle': 'Filter Leads',
      'assocLeadSource': 'Source',
      'assocLeadApplyFilters': 'Apply Filters',
      'assocLeadImportTitle': 'Import Leads',
      'assocLeadImportHint':
          'Paste CSV lines:\nName, Phone, Email\nRajesh, 9876543210, r@mail.com',
      'assocLeadImportAction': 'Import',
      'assocLeadImportedSummary': 'Imported {ok} lead(s), skipped {skip}',
      'assocLeadNoLeadsToExport': 'No leads to export',
      'assocLeadExportSubject': 'Leads export ({n})',
      'assocLeadNoPhone': 'No phone number on this lead',
      'assocLeadNoEmail': 'No email on this lead',
      'assocLeadMailSubject': 'APS Dream Home — regarding your enquiry',
      'assocLeadEditTitle': 'Edit Lead',
      'assocLeadNameRequired': 'Name *',
      'assocLeadPhoneRequired': 'Phone *',
      'assocLeadPropertyInterest': 'Property interest',
      'assocLeadPreferredLocation': 'Preferred location',
      'assocLeadBudgetMin': 'Budget min (₹)',
      'assocLeadBudgetMax': 'Budget max (₹)',
      'assocLeadNameRequiredMsg': 'Name is required',
      'assocLeadValidPhoneMsg': 'Enter a valid phone number',
      'assocLeadValidEmailMsg': 'Enter a valid email',
      'assocLeadSaving': 'Saving…',
      'assocLeadSaveChanges': 'Save changes',
      'assocLeadUpdated': 'Lead updated',
      'assocLeadSavedOffline':
          'Saved on this device — will sync when you are back online',
      'assocLeadCouldNotSave': 'Could not save: {e}',
      'assocPriorityHigh': 'High',
      'assocPriorityMedium': 'Medium',
      'assocPriorityLow': 'Low',
      'assocSourceWebsite': 'Website',
      'assocSourcePhone': 'Phone',
      'assocSourceEmail': 'Email',
      'assocSourceReferral': 'Referral',
      'assocSourceSocial': 'Social',
      'assocSourceCampaign': 'Campaign',
      'assocDashUserNotFound': 'User not found',
      'assocDashConsentLoadFailed': 'Could not load consent status.',
      'assocDashRecentCommissions': 'Recent Commissions',
      'assocDashNoCommissionsYet': 'No Commissions Yet',
      'assocDashCommissionsLoadFailed': 'Failed to load commissions',
      'assocDashYourReferralCode': 'Your Referral Code',
      'assocDashNotIssuedYet': 'Not issued yet',
      'assocDashReferralNotIssuedMsg':
          'Your referral code has not been issued yet. Please ask your admin to enable referrals for your account.',
      'assocDashReferralCopied': 'Referral code copied!',
      'assocDashCopy': 'Copy',
      'assocDashTotalEarnings': 'Total Earnings',
      'assocDashPendingBalance': 'Pending (Balance)',
      'assocDashTotalReferrals': 'Total Referrals',
      'assocDashQuickActions': 'Quick Actions',
      'assocDashCommissionFallback': 'Commission',
      'assocDashRankLine': 'Rank: {r}',
      'assocDashMlmInactive':
          'MLM program profile is not activated yet — referrals and commissions start once your profile is created by the team.',
      'assocDashCongratulations': 'Congratulations!',
      'assocDashHighestRank': 'You have reached the highest rank - {r}!',
      'assocDashRankSummary':
          '₹{c} commission earned • {d} directs • ₹{s} sales to reach {next}',
      'assocDashLoadRankData': 'Load your rank data to see progress',
      'assocDashGenealogy': 'Genealogy',
      'assocDashCommissions': 'Commissions',
      'assocDashPayouts': 'Payouts',
      'assocDashMyWallet': 'My Wallet',
      'assocDashFollowups': 'Follow-ups',
      'assocDashLeaderboard': 'Leaderboard',
      'assocDashRankProgress': 'Rank Progress',
      'assocDashSalary': 'Salary',
      'assocDashCollections': 'Collections',
      'assocDashProperties': 'Properties',
      'assocDashMyCustomers': 'My Customers',
      'assocDashRewards': 'Rewards',
      'assocDashDisputes': 'Disputes',
      'assocDashAllowances': 'Allowances',
      'assocDashRecordings': 'Recordings',
      'assocDashWorkflows': 'Workflows',
      'assocDashMyBookings': 'My Bookings',
      'assocDashEmiTracker': 'EMI Tracker',
      'assocDashMarketingFlyers': 'Marketing Flyers',
      'assocDashOffers': 'Offers',
      'assocDashAiDashboard': 'AI Dashboard',
      'assocDashQuickSend': 'Quick Send',
      'assocDashSiteVisits': 'Site Visits',
      'assocDashCustomerDocs': 'Customer Docs',
      'assocDashComplaints': 'Complaints',
      'assocDashIdCard': 'ID Card',
      'assocDashPosters': 'Posters',
      'assocDashBonanza': 'Bonanza',
      'assocDashTdsDesk': 'TDS Desk',
      'assocDashAdvances': 'Advances',
      'assocDashDocuments': 'Documents',
      'assocConsentTitle': 'Associate Code of Conduct',
      'assocConsentFirstTimeNotice':
          'First-Time Login Required: You must read and accept this Code of Conduct before accessing the Associate Portal. This constitutes a legally binding digital agreement under the Indian Information Technology Act, 2000.',
      'assocConsentParties':
          'Parties: APS Dream Home (Company) aur aap (Associate).',
      'assocConsentObligations': 'Associate Obligations',
      'assocConsentOb1':
          'Professional Conduct: saare dealings professional, ethical aur lawful tareeke se karein.',
      'assocConsentOb2':
          'Fiduciary Duty: company aur client dono ke best interest me kaam karein; har material fact disclose karein.',
      'assocConsentOb3':
          'Anti-Bribery: koi bribe, kickback ya improper inducement na dein, na lein.',
      'assocConsentOb4':
          'Confidentiality: company ki proprietary information, client data aur pricing strategies confidential rakhein.',
      'assocConsentOb5':
          'Data Protection: client personal data DPDP Act, 2023 ke hisaab se handle karein; bina permission kisi third party ko share na karein.',
      'assocConsentOb6':
          'Marketing Compliance: saara marketing RERA ke hisaab se karein; koi misleading ya false claim nahi.',
      'assocConsentOb7':
          'Commission Structure: Tripartite Master Deed ke hisaab se; deviation sirf company ki written approval se.',
      'assocConsentOb8':
          'Compliance with Laws: RERA, Indian Contract Act 1872, Transfer of Property Act 1882 aur Stamp Act 1899 follow karein.',
      'assocConsentOb9':
          'No Unauthorized Representations: company ki taraf se bina prior written approval koi commitment na karein.',
      'assocConsentOb10':
          'Termination: dono taraf se 30 din written notice; outstanding commissions settlement policy ke hisaab se settle honge.',
      'assocConsentBreach': 'Breach Consequences',
      'assocConsentBreach1': 'Account turant suspend ho sakta hai',
      'assocConsentBreach2': 'Pending commissions forfeit ho sakte hain',
      'assocConsentBreach3': 'Association terminate ho sakti hai',
      'assocConsentBreach4':
          'Losses ki recovery ke liye legal action ho sakta hai',
      'assocConsentAgreeText':
          'I, the Associate, have carefully read, understood, and agree to be legally bound by all terms and conditions of this Associate Code of Conduct, the Tripartite Master Deed, and all Company policies referenced herein.',
      'assocConsentDecline': 'I Decline',
      'assocConsentAccept': 'I Accept the Code of Conduct',
      'assocConsentCheckRequired':
          'You must check this box to confirm acceptance of the Code of Conduct.',
      'assocConsentRecordFailed':
          'Failed to record acceptance. Please try again.',
      // EMI tracker
      'assocEmiUserNotFound': 'User not found',
      'assocEmiOfflineTitle': "You're offline",
      'assocEmiOfflineCached':
          'Showing {n} cached EMI records. Will sync when online.',
      'assocEmiOfflineNoCache':
          'No cached data available. Connect to internet to load.',
      'assocEmiUnknownTime': 'unknown time',
      'assocEmiStaleBanner': 'Showing cached data from {t}. Pull to refresh.',
      'assocEmiCachedShort': 'cached',
      'assocEmiLoadedFromCache': 'Loaded from cache at {t}',
      'assocEmiLoadedFromCacheStale': 'Loaded from cache at {t} (stale)',
      'assocEmiSubtitle': 'Customer EMIs — upcoming & overdue',
      'assocEmiUpcoming': 'Upcoming',
      'assocEmiOverdueBadge': 'OVERDUE',
      'assocEmiPlotLine': 'Plot: {p}',
      'assocEmiPlotBooking': 'Plot: {p}  •  {b}',
      'assocEmiDueLine': 'Due: {d}',
      'assocEmiAllClear': 'All Clear!',
      'assocEmiEmptyHint': 'No upcoming or overdue EMIs for your customers',
      'lakhShort': 'L',
      'croreShort': 'Cr',
      // Commission advances & loans
      'assocAdvTitle': 'Commission Advances & Loans',
      'assocAdvRequestTitle': 'Request Commission Advance',
      'assocAdvRequestSubtitle':
          '0% interest emergency fund recovered automatically from future commission payouts.',
      'assocAdvAmountLabel': 'Advance Amount (₹)',
      'assocAdvTenureLabel': 'Repayment Tenure',
      'assocAdvMonths': '{n} Months',
      'assocAdvPurposeLabel': 'Purpose',
      'assocAdvInvalidAmount': 'Please enter a valid amount',
      'assocAdvSubmittedFallback': 'Advance request submitted!',
      'assocAdvRejectedFallback':
          'Advance request was rejected by the server',
      'assocAdvSubmitAction': 'Submit Advance Application',
      'assocAdvEmergencyTitle': 'Emergency Welfare Advance',
      'assocAdvInterestFree': 'Interest-Free (0% APR) for Associates',
      'assocAdvMaxLimit': 'Max Eligible Limit',
      'assocAdvAsPerReview': 'As per review',
      'assocAdvTotalRecovered': 'Total Recovered',
      'assocAdvActiveTracker': 'Active Repayment Tracker',
      'assocAdvDisbursed': 'Disbursed: ₹{amt}',
      'assocAdvTenureShort': 'Tenure: {n} Mo',
      'assocAdvRecoveredLine': 'Recovered: ₹{a} / ₹{b}',
      'assocAdvHistory': 'Advance History',
      'assocAdvNoApplications': 'No advance applications submitted yet.',
      'assocAdvFallbackPurpose': 'Advance',
      'assocAdvHistoryTitle': '₹{amt} - {p}',
      'assocAdvStatusLine': 'Status: {s}',
      'assocAdvPolicy': 'Advance Policy Guidelines',
      // Allowances
      'assocAllowLoadFailedFallback': 'Allowances load nahi hue',
      'assocAllowOfficeSupport': 'Office Support · {label}',
      'assocAllowLeadershipFallback': 'Leadership',
      'assocAllowRankLine': 'Rank {r} · {m}',
      'assocAllowVolumeLine': '{a} / {t} volume · {s}',
      'assocAllowQualified': 'Qualified',
      'assocAllowNotQualified': 'Not qualified yet',
      'assocAllowSiteVisits': 'Site Visits (fuel claim eligible)',
      'assocAllowVisitLine': '{d} · {s} {c}',
      'assocAllowClaimedTag': '· claimed',
      'assocAllowPastClaims': 'Past Claims',
      'assocAllowClaimLine': '{d} · {amt} · {s}',
      'assocAllowClaimsNote':
          'Naye office/fuel allowance claims web desk se submit hote hain - approval ke baad payout hota hai.',
      'assocAllowEmptyRows': 'Kuch nahi hai.',
      // TDS desk
      'assocTdsLoadFailed': 'Could not load TDS details.',
      'assocTdsTitle': 'TDS Certificates & Tax Desk',
      'assocTdsSummary': 'Annual TDS Summary',
      'assocTdsGrossPayout': 'Gross Payout',
      'assocTdsDeducted': 'TDS Deducted',
      'assocTdsDeductedRate': 'TDS Deducted ({n}%)',
      'assocTdsNetReceived': 'Net Received',
      'assocTdsDeductorTan': 'Deductor TAN: {tan}',
      'assocTdsNotConfigured': 'Not configured yet',
      'assocTdsSection': 'Section: {s}',
      'assocTdsForm16aTitle': 'TRACES Form 16A Certificate',
      'assocTdsForm16aSubtitle':
          'Quarterly Income Tax filing statement with digital signature',
      'assocTdsForm16aNote':
          'Form 16A PDF finance desk se email par bheja jayega. Your TDS summary is shown above.',
      'assocTdsCouldNotOpenLink': 'Could not open the certificate link.',
      'assocTdsQuarterly': 'Quarterly TDS Deposit Breakdown',
      'assocTdsDeposited': 'DEPOSITED',
      'assocTdsInProgress': 'IN PROGRESS',
      'assocTdsCommission': 'Commission: ₹{amt}',
      'assocTdsTds': 'TDS: ₹{amt}',
      'assocTdsChallanRef': 'Challan Ref: {ref}',
      // ID card
      'assocIdLoadFailed': 'Could not load ID card. Please retry.',
      'assocIdCodeReady': 'Your referral code is ready: {code}',
      'assocIdCreateCodeFallback': 'Could not create code. Try again.',
      'assocIdCreateCodeFailed': 'Could not create code: {e}',
      'assocIdTitle': 'Official Associate ID Card',
      'assocIdFlipTooltip': 'Flip Card',
      'assocIdTapFront': 'Tap to view Front side',
      'assocIdTapBack': 'Tap card to flip to QR / Back side',
      'assocIdShareMessage':
          '👋 Hello! I am *{name}*, authorized real estate channel partner at *APS Dream Home Developers Gorakhpur*.\n\n🆔 Associate Code: *{code}*\n🌟 Rank: *{rank}*\n📞 Call/WhatsApp: {phone}\n\nExplore APS Dream Home townships: {url}',
      'assocIdActivating': 'Code activate ho raha hai…',
      'assocIdActivateAction': 'Activate My Referral Code',
      'assocIdCertificateTitle': 'Authorized Representation Certificate',
      'assocIdCertificateBody':
          'This digital identity card confirms that {name} ({code}) is an authorized representative of APS Dream Home Developers Pvt. Ltd. Clients can verify authenticity by scanning the QR code on the reverse.',
      'assocIdCertificateBodyPending':
          'Ye card referral code activate hone ke baad official verification ke liye valid hoga. Upar "Activate My Referral Code" dabayein.',
      'assocIdOfficialBadge': 'OFFICIAL ID',
      'assocIdAssociateCodeLabel': 'Associate Code:',
      'assocIdNotIssuedYet': 'Not issued yet',
      'assocIdMobileLabel': 'Mobile:',
      'assocIdValidTillLabel': 'Valid Till:',
      'assocIdSponsorLabel': 'Sponsor:',
      'assocIdVerificationQr': 'OFFICIAL VERIFICATION QR',
      'assocIdScanToVerify': 'Scan to verify authorization & view inventory',
      'assocIdQrPending': 'Referral code activate hone par QR milega',
      'assocIdCodeLine': 'Code: {code}',
      'assocIdNonTransferable':
          'Strictly non-transferable. Misuse is a punishable legal offense.',
      // Bonanza contests
      'assocBonLoadFailed': 'Could not load bonanza races.',
      'assocBonTitle': 'Bonanza Contests & Leaderboard',
      'assocBonActiveRaces': 'Active Bonanza Races 2026',
      'assocBonHeaderHint':
          'Your progress toward active bonanza targets, based on your actual bookings.',
      'assocBonMyProgress': 'My Bonanza Target Progress',
      'assocBonNoRaces':
          'Abhi koi active bonanza race nahi hai. Nayi race announce hote hi yahan dikhegi.',
      'assocBonRaceFallback': 'Bonanza Contest',
      'assocBonDaysLeft': '{n} Days Left',
      'assocBonPrize': '🎁 Prize: {p}',
      'assocBonAchievedPlots': 'Achieved: {c} / {t} Plots',
      'assocBonPercentCompleted': '{n}% Completed',
      'assocBonLeaderboard': '🏆 Top 5 Associate Sales Leaderboard',
      'assocBonNoLeaderboardData':
          'Abhi leaderboard ke liye koi booking data nahi hai.',
      'assocBonCity': 'City: {c}',
      'assocBonPlots': '{n} Plots',
      'assocBonEarned': '₹{amt} earned',
      // Company offers page
      'assocOffersTitle': 'Company Offers',
      'assocOffersNoLive': 'No live offers right now ΓÇö check back soon.',
      'assocAchievedLabel': 'Achieved',
      'assocOffersReward': 'Reward: {r}',
      'assocOffersCommissionBoost': '+{v} % commission',
      'assocOffersGift': 'Gift: {v}',
      'assocOffersBonus': 'Γé╣{amt} bonus',
      'assocOffersValid': 'Valid {s} ΓåÆ {e}',
      'assocOffersYourProgress': 'Your progress',
      'assocOffersBookingsProgress': '{v} / {t} bookings',
      'assocOffersAmountProgress': 'Γé╣{v} / Γé╣{t}',
      'assocOffersPromoHeading': 'CUSTOMER PROMO CODES - Share & Earn',
      'assocOffersFestivalFallback': 'Festival Special',
      'assocOffersCodeCopied': 'Code {c} copied',
      'assocOffersShareText':
          '🎁 APS Dream Homes - {f}\n\nUse code {c} to save ({d}) on your plot booking at any APS township.\n{min}Offers: https://apsdreamhome.com/offers',
      'assocOffersMinBooking': 'Min booking ₹{amt}. ',
      'assocOffersDiscFlat': '₹{v} OFF',
      'assocOffersDiscPerSqft': '₹{v}/sqft',
      'assocOffersDiscCashback': '₹{v} cashback',
      'assocOffersDiscGift': 'Gift with booking',
      'assocOffersDiscPercent': '{v}% OFF',
      // Career rewards page
      'assocRewardsLoadFailedFallback': 'Rewards load nahi hue',
      'assocRewardsRewardFallback': 'Reward',
      'assocRewardsClaimSubmitted': 'Claim submit ho gaya',
      'assocRewardsClaimFailed': 'Claim nahi hua',
      'assocRewardsTitle': 'Career Rewards',
      'assocRewardsEmpty':
          'Abhi koi reward milestone nahi hai.\nRank badhne par rewards unlock honge.',
      'assocRewardsMilestones': 'Reward Milestones',
      'assocRewardsOverview': 'Rewards Overview',
      'assocRewardsClaimed': 'Claimed',
      'assocRewardsDelivered': 'Delivered',
      'assocRewardsNext': 'Next: {r}',
      'assocRewardsClaimAction': 'Claim',
      'assocRewardsValueTarget': '₹{amt} value · volume target {n}',
      'assocRewardsClaimTitle': 'Claim: {n}',
      'assocRewardsDeliveryLabel': 'Delivery',
      'assocRewardsDeliveryOffice': 'Office handover',
      'assocRewardsDeliveryCourier': 'Courier',
      'assocRewardsContactPhone': 'Contact phone',
      'assocRewardsShippingAddress': 'Shipping address *',
      'assocRewardsCourierAddressRequired':
          'Courier ke liye address zaroori hai',
      'assocRewardsSubmitClaim': 'Submit claim',
      // Genealogy page
      'assocGenInviteMessage':
          'Join APS Dream Home using my referral code {c} and become part of my team!\nhttps://apsdreamhome.com/ref/{c}\nRegister with code: {c}',
      'assocGenInviteTooltip': 'Invite members',
      'assocGenShowAllLevels': 'Show All Levels',
      'assocGenShowLevels': 'Show {n} Levels',
      'assocGenStartNetwork': 'Start building your network',
      'assocGenPreparingInvite': 'Preparing invite…',
      'assocGenInviteMembers': 'Invite Members',
      'assocGenDirectMembers': 'Direct Members',
      'assocGenTotalCommission': 'Total Commission',
      'assocGenJoinedOn': 'Joined {d}',
      // Change sponsor page
      'assocSponsorLoadFailedFallback': 'Sponsor details load nahi hui.',
      'assocSponsorCatWrongCode':
          'Galat code lag gaya tha (registration correction)',
      'assocSponsorCatMentorLeft': 'Sponsor company chhod chuka hai',
      'assocSponsorCatMentorInactive':
          'Sponsor inactive hai / support nahi milta',
      'assocSponsorCatMentorUnavailable':
          'Sponsor lambe samay se unavailable hai',
      'assocSponsorCatCityChange': 'Kaam ka project / sheher badal gaya',
      'assocSponsorCatReassignment': 'Company / admin ne reassignment kiya',
      'assocSponsorCatOther': 'Other (reason me detail likhein)',
      'assocSponsorChecking': 'Sponsor code check ho raha hai...',
      'assocSponsorCodeOwner': 'Ye code inka hai: {name}{meta}',
      'assocSponsorCodeInvalid':
          'Ye code kisi active sponsor ka nahi mila — code check karke sahi code daalein.',
      'assocSponsorEnterCode': 'Naya sponsor code daalein',
      'assocSponsorSelectCategory': 'Category select karein',
      'assocSponsorReasonMin':
          'Reason kam se kam {n} characters likhein',
      'assocSponsorRequestSubmitted':
          'Request submit ho gayi — admin approval ke baad hi sponsor badlega',
      'assocSponsorRequestFailed': 'Request submit nahi hui',
      'assocSponsorRequestFailedWith': 'Request submit nahi hui: {e}',
      'assocSponsorCancelled': 'Request cancel ho gayi',
      'assocSponsorCancelFailed': 'Cancel nahi hua',
      'assocSponsorCancelFailedWith': 'Cancel nahi hua: {e}',
      'assocSponsorInfo':
          'Sponsor khud se nahi badalta. Reason ke saath request bhejo — admin approve karega tabhi change hoga, aur tumhari poori team saath move hogi. Dusro ki team todne ke liye ye rasta band hai.',
      'assocSponsorEarningsRule':
          'Kamayi ka rule: transfer approve hone ke baad tumhari team ke future commissions naye sponsor ke under calculate honge. Pehle ke earned commissions aur calculations waise hi rahenge — history kabhi nahi badalta.',
      'assocSponsorRequestHistory': 'Request History',
      'assocSponsorNoRequests':
          'Abhi tak koi sponsor change request nahi hai.',
      'assocSponsorNoneAssigned': 'Abhi koi sponsor assign nahi hai.',
      'assocSponsorCompanyBadge': 'COMPANY SPONSOR',
      'assocSponsorInactiveWarning':
          'Aapke sponsor ka account ab active nahi hai. Neeche naye sponsor ka code daal kar transfer request bhejein — admin approve karega to aap naye sponsor ke under aa jayenge.',
      'assocSponsorPendingTitle': 'Request pending hai',
      'assocSponsorPendingCode': 'Naya sponsor code: {c}',
      'assocSponsorPendingCategory': 'Category: {c}',
      'assocSponsorPendingReason': 'Reason: {r}',
      'assocSponsorPendingSubmitted': 'Submitted: {d}',
      'assocSponsorCancelling': 'Cancel ho raha hai...',
      'assocSponsorCancelRequest': 'Request Cancel Karein',
      'assocSponsorNewRequest': 'Nayi Request',
      'assocSponsorCodeLabel': 'Naya Sponsor Code *',
      'assocSponsorCodeHint': 'Jis sponsor ke under jana hai uska code',
      'assocSponsorCategoryLabel': 'Category *',
      'assocSponsorReasonLabel': 'Reason *',
      'assocSponsorReasonHint':
          'Saaf likhein sponsor kyun badalna hai (kam se kam {n} characters)',
      'assocSponsorReasonHelperShort':
          '{len} / {min} characters — aur {min} - {len} characters aur likhein',
      'assocSponsorReasonHelperOk': '{len} characters — theek hai',
      'assocSponsorSending': 'Bhej raha hai...',
      'assocSponsorSubmit': 'Change Request Bhejein',
      'assocSponsorAdminNote': 'Admin note: {n}',
      // Call recordings page
      'assocRecTitle': 'Call Recordings',
      'assocRecLoadFallback': 'Recordings load nahi hui',
      'assocRecNoteSaved': 'Note saved',
      'assocRecEmpty': 'Koi call recording nahi hai.',
      'assocRecRecordingFallback': 'Recording',
      'assocRecNoteAction': 'Note',
      'assocRecNoteDialogTitle': 'Recording note',
      'assocRecNoteLabel': 'Note',
      'assocRecDuration': '{m}m {s}s',
      // Commission disputes page
      'assocDispTitle': 'Commission Disputes',
      'assocDispRaiseAction': 'Raise dispute',
      'assocDispLoadFallback': 'Disputes load nahi hue',
      'assocDispRaised': 'Dispute raise ho gaya',
      'assocDispRaiseFailed': 'Raise nahi hua',
      'assocDispEmpty':
          'Koi commission dispute nahi hai.\nAgar commission galat lage to "Raise dispute" karein.',
      'assocDispFallbackTitle': 'Dispute',
      'assocDispClaimed': '₹{a} claimed',
      'assocDispResolution': 'Resolution: {r}',
      'assocDispSheetTitle': 'Raise Commission Dispute',
      'assocDispTitleLabel': 'Title *',
      'assocDispDescLabel': 'Description *',
      'assocDispAmountLabel': 'Amount claimed (₹, optional)',
      'assocDispRequired': 'Title aur description zaroori hain',
      'assocDispSubmit': 'Submit dispute',
      // Complaints page
      'assocCompTitle': 'Assigned Complaints',
      'assocCompLoadFailed': 'Could not load complaints.',
      'assocCompTicketFallback': 'Ticket',
      'assocCompBookingId': 'Booking ID: {id}',
      'assocCompSlaDeadline': 'SLA deadline: {d}',
      'assocCompSlaBreached': '(breached)',
      'assocCompCallCustomer': 'Call customer: {p}',
      'assocCompReadOnlyNote':
          'Reply aur status update admin ticket desk se hota hai — ye screen aapko assigned tickets dikhati hai.',
      'assocCompEmptyTitle': 'Abhi koi complaint assign nahi hui hai',
      'assocCompEmptyHint':
          'Admin jab koi support ticket aapko assign karega, woh yahan dikhega.',
      // Customer documents page
      'assocCustDocTitle': 'My Customers Documents',
      'assocCustDocLoadFailed': 'Could not load customer documents.',
      'assocCustDocCannotOpen':
          'This document cannot be opened from the app yet',
      'assocCustDocEmptyFile': 'Empty document file',
      'assocCustDocDownloadFailed': 'Could not download document: {e}',
      'assocCustDocNoApp': 'No app available to open this file',
      'assocCustDocShareFailed': 'Could not share document: {e}',
      'assocCustDocFallback': 'Document',
      'assocCustDocShareSave': 'Share / Save',
      'assocCustDocEmptyTitle': 'Abhi koi customer document nahi hai',
      'assocCustDocEmptyHint':
          'Jab aapke through booking karne wala customer apne locker me document upload karega, woh yahan dikhega.',
      'assocDocPending': 'Pending',
      // Official document vault page
      'assocVaultTitle': 'Official Document Vault',
      'assocVaultDossierTitle': 'Authorized Associate Dossier',
      'assocVaultDossierSubtitle':
          'Encrypted digital copies of your empanelment and legal accreditation certificates.',
      'assocVaultVerifiedCredentials': 'Verified Credentials',
      'assocVaultEmpty':
          'No documents issued yet. Your empanelment letter and certificates will appear here once the company issues them.',
      'assocVaultOpenTooltip': 'Open document',
      'assocVaultNoFile': 'No file available for this document yet',
      'assocVaultCouldNotOpen': 'Could not open {p}',
      // Shared small labels (offline booking / posters / deal pipeline)
      'unknownLabel': 'Unknown',
      'valueLabel': 'Value',
      'probabilityLabel': 'Probability',
      'notesLabel': 'Notes',
      'nameRequiredLabel': 'Name *',
      'leadNameHint': 'Lead name',
      'emailLabel': 'Email',
      'emailAddressHint': 'Email address',
      'propertyInterestLabel': 'Property Interest',
      'propertyInterestHint': 'e.g., 3 BHK Apartment',
      'budgetLabel': 'Budget',
      'budgetAmountHint': 'Budget amount',
      'additionalNotesHint': 'Additional notes',
      'endCallShort': 'End',
      'targetBusinessValue': 'Target: {value}',
      // Associate workflows page
      'assocWorkflowsTitle': 'Workflow Automation',
      'assocWorkflowsLoadFallback': 'Workflows load nahi hue',
      'assocWorkflowsEmpty':
          'Koi automation rule nahi hai.\nNaye rules web builder se banayein.',
      'assocWorkflowsNumber': 'Workflow #{id}',
      'assocWorkflowsActive': 'ACTIVE',
      'assocWorkflowsPaused': 'PAUSED',
      // Associate marketing hub page
      'assocMarketingTitle': 'WhatsApp Marketing Flyers',
      'assocMarketingWhatsAppFail':
          'WhatsApp खोलने में समस्या। टेक्स्ट क्लिपबोर्ड पर कॉपी हो गया!',
      'assocMarketingBanner':
          '⚡ 1-क्लिक में अपने नाम व नंबर के साथ प्रचार पोस्टर WhatsApp स्टेटस व ग्रुप्स में भेजें और रोज़ाना ग्राहक पाएँ!',
      'assocMarketingEmptyCategory': 'इस श्रेणी में कोई पोस्टर नहीं मिला',
      'assocMarketingFallbackTitle': 'Township',
      'assocMarketingFallbackBadge': 'New',
      'assocMarketingShareWhatsApp': 'Share WhatsApp',
      'assocMarketingCopyText': 'Copy Text',
      'assocMarketingCopied': 'पोस्टर टेक्स्ट कॉपी हो गया!',
      // Associate offline booking page
      'assocOfflineTitle': 'Offline Booking',
      'assocOfflineSelectColonyPlot': 'Please select colony and plot',
      'assocOfflineBookingSubmitted':
          'Booking submitted to server successfully.',
      'assocOfflineSavedNotConfirmed':
          'Saved on this device — server did not confirm yet, will retry when online.',
      'assocOfflineSavedOffline':
          'Booking saved offline. Will sync when online.',
      'assocOfflinePendingSync': '{n} booking(s) pending sync',
      'assocOfflineAutoSyncing': 'Auto-syncing now...',
      'assocOfflineSyncNowCta': 'Sync Now',
      'assocOfflineSelectColonyPlotTitle': 'Select Colony & Plot',
      'assocOfflineSelectColonyHint': 'Select colony',
      'assocOfflineColonyLabel': 'Colony',
      'assocOfflineSelectPlotHint': 'Select plot',
      'assocOfflinePlotLabel': 'Plot',
      'assocOfflinePlotNumber': 'Plot {n}',
      'assocOfflineClientDetails': 'Client Details',
      'assocOfflineClientName': 'Client Name',
      'assocOfflineTokenAmount': 'Token Amount',
      'assocOfflineSubmitBooking': 'Submit Booking',
      'assocOfflineSaveOffline': 'Save Offline',
      'assocOfflineRecentBookings': 'Recent Bookings ({n})',
      'assocOfflinePlotTokenLine': 'Plot: {id} - ₹{amount}',
      'assocOfflineSynced': 'Synced',
      // Associate posters page
      'assocPostersTitle': 'Auto-Branded WhatsApp Posters',
      'assocPostersLoadFailed': 'Could not load posters. Please retry.',
      'assocPostersContactLine': 'Contact: {name} • {phone}',
      'assocPostersShareOnWhatsApp': 'Share on WhatsApp with Client',
      // Agent deal pipeline page
      'agentDealPipelineTitle': 'Deal Pipeline',
      'agentDealStageAll': 'All Deals',
      'agentDealStageLead': 'Lead',
      'agentDealStageQualified': 'Qualified',
      'agentDealStageProposal': 'Proposal',
      'agentDealStageNegotiation': 'Negotiation',
      'agentDealStageWon': 'Won',
      'agentDealStageLost': 'Lost',
      'agentDealEmptyTitle': 'No deals found',
      'agentDealEmptyHint': 'Deals will appear here as you create them',
      'agentDealFallbackName': 'Deal',
      'agentUserNotFound': 'User not found',
      'agentDashRecentLeads': 'Recent Leads',
      'agentDashRecentLeadsSubtitle': 'Your latest assigned leads',
      'agentDashAgentStatus': 'Agent Status',
      'agentDashActiveHandling': 'Active • Handling leads professionally',
      'agentDashTotalEarnings': 'Total Earnings',
      'agentDashPendingPayout': 'Pending Payout',
      'agentDashThisMonth': 'This Month',
      'agentDashActiveReferrals': 'Active Referrals',
      'agentDashLeadBoard': 'Lead Board',
      'agentDashPipeline': 'Pipeline',
      'agentDashEarnings': 'Earnings',
      'agentDashAddLead': 'Add Lead',
      'agentDashLeaderboard': 'Leaderboard',
      'agentDashWallet': 'Wallet',
      'agentDashRank': 'Rank',
      'agentDashAnalytics': 'Analytics',
      'agentDashBookings': 'Bookings',
      'agentDashDocuments': 'Documents',
      'agentDashFollowUps': 'Follow-ups',
      'agentDashQuickSend': 'Quick Send',
      'agentDashProperties': 'Properties',
      'agentDashSiteVisits': 'Site Visits',
      'agentDashMyTeam': 'My Team',
      'agentDashOffers': 'Offers',
      'agentDashSalary': 'Salary',
      'agentDashCollections': 'Collections',
      'agentDashEmiCollect': 'EMI Collect',
      'agentDashCrm': 'CRM',
      'agentDashIdCard': 'ID Card',
      'agentDashCustomerDocs': 'Customer Docs',
      'agentDashComplaints': 'Complaints',
      'agentDashChangeSponsor': 'Change Sponsor',
      'agentDashBonanza': 'Bonanza',
      'agentDashPosters': 'Posters',
      'agentDashTdsDesk': 'TDS Desk',
      'agentDashQuickActions': 'Quick Actions',
      'agentDashCouldNotLoadLeads': 'Could not load leads',
      'agentDashPullToRefresh': 'Pull to refresh or try again later',
      'agentDashNoLeadsYet': 'No leads yet',
      'agentDashStartAddingLead':
          'Start by adding your first lead or check back later',
      'agentCrmTitle': 'My Leads',
      'agentCrmSubtitle': 'Your assigned leads & follow-ups',
      'agentCrmNewLead': 'New Lead',
      'agentCrmTotalLeads': 'Total Leads',
      'agentCrmHotLeads': 'Hot Leads',
      'agentCrmFollowUps': 'Follow-ups',
      'agentCrmSearchHint': 'Search leads by name, phone...',
      'agentCrmAllLoaded': 'All leads loaded ({n})',
      'agentCrmEmptyTitle': 'No leads assigned yet',
      'agentCrmEmptyHint':
          'New leads will appear here once they are assigned to you by your manager.',
      'agentCrmNoActivity': 'No activity',
      'agentCrmAddInteractionTitle': 'Add {t}',
      'agentCrmNoteUpper': 'NOTE',
      'agentCrmFollowUpUpper': 'FOLLOW UP',
      'agentCrmLeadLine': 'Lead: {n}',
      'agentCrmOutbound': 'Outbound',
      'agentCrmInbound': 'Inbound',
      'agentCrmSubjectOrNotes': 'Please add a subject or notes',
      'agentCrmInteractionAdded': 'Interaction added',
      'agentCrmAddNewLead': 'Add New Lead',
      'agentCrmNameRequired': 'Name *',
      'agentCrmPhoneRequired': 'Phone *',
      'agentCrmPropertyInterest': 'Property Interest',
      'agentCrmPropertyHint': 'e.g. 2BHK Flat in Gorakhpur',
      'agentCrmBudgetRange': 'Budget Range',
      'agentCrmBudgetHint': 'e.g. 25-35 Lakh',
      'agentCrmSource': 'Source',
      'agentCrmInitialNotes': 'Initial Notes',
      'agentCrmNamePhoneRequired': 'Name and Phone are required',
      'agentCrmCreateLead': 'Create Lead',
      'agentCrmLeadCreated': 'Lead created: {name}',
      'agentCrmLeadMoved': 'Lead moved to {stage}',
      'agentCrmNoteAction': 'Note',
      'agentCrmFollowUpAction': 'Follow-up',
      'agentCrmTimeline': 'Timeline',
      'agentCrmNoInteractions': 'No interactions yet',
      'agentCrmNow': 'Now',
      'agentChipHot': 'Hot',
      'agentChipWarm': 'Warm',
      'agentChipLukewarm': 'Lukewarm',
      'agentChipCold': 'Cold',
      'agentChipNew': 'New',
      'agentBookSubtitle': 'Manage your property bookings',
      'agentBookNoInStatus': 'No bookings in this status',
      'agentBookFilterPaid': 'Paid',
      'agentBookEmptyTitle': 'No Bookings Yet',
      'agentBookEmptyHint': 'Start booking properties for your clients',
      'agentBookPropertyFallback': 'Property Booking',
      'agentBookPlotLine': 'Plot: {n}',
      'agentBookDue': 'Due ₹{x}',
      'agentBookOverdue': '{n} overdue',
      'agentBookNextDue': 'Next: {d}',
      'agentBookConfirm': 'Confirm',
      'agentBookEsignStatus': 'E-sign: {status}',
      'agentBookEsignSignedAt': 'Signed {date}',
      'agentBookNominee': 'Nominee: {name}{relation}',
      'assocCustomersTitle': 'My Customers',
      'assocCustomersSearchHint': 'Name, phone or email...',
      'assocCustomersEmpty': 'No customer is linked to your code yet.',
      'assocCustomersNoMatch': 'No customer matched this search.',
      'assocCustomersLoadError': 'Could not load customers. Please try again.',
      'assocCustomersDetailLoadError': 'Could not load customer bookings. Check your connection and retry.',
      'assocCustomersNoBookings': 'No booking for this customer is recorded under your name.',
      'assocCustomersViewBookings': 'View bookings',
      'assocCustomersBookingsCount': '{n} bookings',
      'assocCustomersError': 'Error: {e}',
      'agentBookConfirmNote':
          'Approval happens after token-payment verification by the admin. The updated status will appear here automatically.',
      'agentBookLoadFailed': 'Could not load bookings',
      'agentDocsSubtitle': 'View and manage your property documents',
      'agentDocsUploadTooltip': 'Upload document',
      'agentDocsEmptyTitle': 'No Documents Yet',
      'agentDocsEmptyHint': 'Your property documents will appear here',
      'agentDocsUploaded':
          'Document uploaded — it will appear here after verification',
      'agentDocsUploadFailed': 'Upload failed',
      'agentDocsUploadFailedWith': 'Upload failed: {e}',
      'agentDocsStatusVerified': 'Verified',
      'agentDocsStatusRejected': 'Rejected',
      'agentDocsStatusDraft': 'Draft',
      'agentDocsUntitled': 'Untitled Document',
      'agentDocsTypeFallback': 'Document',
      'agentDocsCreated': 'Created: {d}',
      'agentDocsSize': 'Size: {s}',
      'agentDocsCannotOpen':
          'This document cannot be opened from the app yet',
      'agentDocsNoApp': 'No app available to open this file',
      'agentDocsDownloadFailed': 'Could not download document: {e}',
      'agentDocsSaveFailed': 'Could not save document: {e}',
      'agentDocsShareFailed': 'Could not open share sheet: {e}',
      'agentDocsEmptyFile': 'Empty document file',
      'agentDocsShareType': 'Type: {t}',
      'agentDocsTypePaymentReceipt': 'Payment Receipt',
      'agentDocsTypeIdProof': 'ID Proof',
      'agentDocsTypeGeneral': 'General',
      'agentVisitTitle': 'Site Visits',
      'agentVisitSubtitle': 'Manage scheduled site visits',
      'agentVisitAppBarSubtitle': 'Scheduled property site visits',
      'agentVisitUpcoming': 'Upcoming',
      'agentVisitPast': 'Past',
      'agentVisitEmptyTitle': 'No Site Visits Yet',
      'agentVisitEmptyHint': 'Your scheduled site visits will appear here',
      'agentVisitUnknownLead': 'Unknown Lead',
      'agentVisitWhen': 'When: {d}',
      'agentVisitSendPin': 'Send Pin',
      'agentVisitOutcome': 'Outcome',
      'agentVisitStart': 'Start Visit',
      'agentVisitDetails': 'Details',
      'agentVisitOutcomeTitle': 'Visit Outcome',
      'agentVisitSaveOutcome': 'Save Outcome',
      'agentVisitOutcomeSaved': 'Outcome saved',
      'agentVisitFailed': 'Failed: {e}',
      'agentVisitPinReady': 'Pin ready: {url}',
      'agentVisitPinSent': 'Pin sent',
      'agentVisitSendPinFailed': 'Send pin failed: {e}',
      'agentVisitLoadFailed': 'Failed to load site visits',
      'agentVisitFallbackName': 'Site Visit',
      // Agent portal - field collections page
      'agentCollLoadFailed': 'Could not load collections.',
      'agentCollTitle': 'Field Collections Desk',
      'agentCollNew': 'New Collection',
      'agentCollRecordTitle': 'Record Field Collection',
      'agentCollCustomerName': 'Customer Full Name *',
      'agentCollCustomerPhone': 'Customer Mobile Number *',
      'agentCollAmount': 'Collection Amount (₹) *',
      'agentCollModeCash': 'Cash in Hand',
      'agentCollModeCheque': 'Bank Cheque',
      'agentCollModeDd': 'Demand Draft (DD)',
      'agentCollChequeNumber': 'Cheque / DD Number *',
      'agentCollRemarks': 'Plot / Colony / Remarks',
      'agentCollNameAmountRequired':
          'Please enter valid customer name and amount',
      'agentCollLogged': 'Collection logged successfully!',
      'agentCollRejected': 'Collection was rejected by the server',
      'agentCollLogAction': 'Log Collection',
      'agentCollToday': "Today's Field Collection",
      'agentCollPendingAudit': 'Pending H.O. Audit',
      'agentCollRecent': 'Recent Collections History',
      'agentCollEmptyTitle': 'No collections recorded today',
      'agentCollEmptyHint':
          'Record cash or cheque collections from customers to generate official receipts.',
      'agentCollPhone': 'Phone: {p}',
      'agentCollReceipt': 'Receipt: {r}',
      // Agent portal - follow-ups page
      'agentFuSubtitle': 'Manage your lead follow-ups',
      'agentFuAppBarSubtitle': 'Track and manage your follow-ups',
      'agentFuDueToday': 'Due Today',
      'agentFuEmptyTitle': 'No Follow-ups Yet',
      'agentFuEmptyHint': 'Your follow-ups will appear here',
      'agentFuLeadFallback': 'lead',
      'agentFuScheduled': 'Scheduled: {d}',
      'agentFuViewLead': 'View Lead',
      'agentFuMarkDone': 'Mark Done',
      'agentFuInvalidId': 'Invalid follow-up id',
      'agentFuMarkedDone': 'Follow-up marked done for {n}',
      'agentFuMarkDoneFailed': 'Mark done failed: {e}',
      'agentFuRescheduleHelp': 'Reschedule follow-up',
      'agentFuTimeHelp': 'Follow-up time',
      'agentFuRescheduled': 'Follow-up rescheduled to {d}',
      'agentFuRescheduleFailed': 'Reschedule failed: {e}',
      // Agent portal - lead detail page
      'agentLeadDetailTitle': 'Lead Details',
      'agentLeadLoadFailedWith': 'Could not load this lead. {e}',
      'agentLeadNotFound': 'Lead not found or no longer accessible.',
      'agentLeadLocationInterest': 'Location interest',
      'agentLeadPropertyInterest': 'Property interest',
      'agentLeadScore': 'Lead score',
      'agentLeadAssignedTo': 'Assigned to',
      'agentLeadNextFollowUp': 'Next follow-up',
      'agentLeadCreated': 'Created',
      // Agent portal - my team page
      'agentTeamMembersTitle': 'Team Members',
      'agentTeamMembersSubtitle': 'Your direct downline network',
      'agentTeamAppBarSubtitle': 'Your downline network members',
      'agentTeamEmptyTitle': 'No Team Members Yet',
      'agentTeamEmptyHint':
          'Members who join with your referral will appear here',
      // Agent portal - properties page
      'agentPropTitle': 'My Properties',
      'agentPropListings': 'My Listings',
      'agentPropSubtitle': 'Manage your property listings',
      'agentPropEmptyTitle': 'No Properties Yet',
      'agentPropEmptyHint': 'Your property listings will appear here',
      'agentPropNoDetailsPage': 'This listing has no details page yet',
      'agentPropEditViaWeb':
          'Editing listings is available in the web admin panel',
      // Agent portal - analytics page
      'agentAnalyticsSubtitle': 'Track your performance metrics',
      'agentAnalyticsFunnelTitle': 'Conversion Funnel',
      'agentAnalyticsFunnelSubtitle': 'Lead to sale conversion pipeline',
      'agentAnalyticsSourceTitle': 'Lead Source Performance',
      'agentAnalyticsSourceSubtitle': 'Performance by lead source',
      'agentAnalyticsMonthlyTitle': 'Monthly Performance',
      'agentAnalyticsMonthlySubtitle': '6-month trend',
      'agentAnalyticsConverted': 'Converted',
      'agentAnalyticsConvRate': 'Conv. Rate',
      'agentAnalyticsAvgDeal': 'Avg. Deal',
      'agentAnalyticsStageNew': 'New Leads',
      'agentAnalyticsStageContacted': 'Contacted',
      'agentAnalyticsStageQualified': 'Qualified',
      'agentAnalyticsStageProposal': 'Proposal',
      'agentAnalyticsStageWon': 'Closed Won',
      'agentAnalyticsSourceWebsite': 'Website',
      'agentAnalyticsSourceReferral': 'Referral',
      'agentAnalyticsSourceSocial': 'Social Media',
      'agentAnalyticsSourceWalkIn': 'Walk-in',
      'agentAnalyticsSourceColdCall': 'Cold Call',
      'agentAnalyticsSourceEvent': 'Event',
      'agentAnalyticsTrendTitle': '6-Month Trend',
      'agentAnalyticsLeadsCount': '{n} leads',
      'agentAnalyticsLoadFailed': 'Could not load analytics',
      // Agent portal - rank progress page
      'agentRankLadderTitle': 'Rank Ladder',
      'agentRankLadderSubtitle': 'All commission ranks and requirements',
      'agentRankSubtitle': 'Track your journey to the top',
      'agentRankMoreGbv': ' more GBV to reach the next rank',
      'agentRankViewTeam': 'View Team',
      'agentRankGrowNetwork': 'Grow Network',
      'agentRankEarned': '₹{amt} earned',
      'agentRankTarget': '₹{amt} target',
      // Agent portal - salary page
      'agentSalaryTitle': 'My Salary',
      'agentSalaryCommissionOnly':
          'You are on a commission-only plan. Your fixed salary will appear here if HR moves you to salary.',
      'agentSalaryActiveStructure': 'Active Structure',
      'agentSalaryBasic': 'Basic salary',
      'agentSalaryHra': 'HRA',
      'agentSalaryTaDa': 'TA/DA',
      'agentSalaryOtherAllowance': 'Other allowance',
      'agentSalaryIncentive': 'Incentive',
      'agentSalaryEffectiveFrom': 'Effective from',
      'agentSalaryThisMonthPayroll': "This Month's Payroll",
      'agentSalaryFixedGross': 'Fixed gross',
      'agentSalaryPlotsSold': 'Plots sold',
      'agentSalarySaleIncentive': 'Sale incentive',
      'agentSalaryTdsDeducted': 'TDS deducted',
      'agentSalaryNetPayable': 'Net payable',
      // Agent portal - lead kanban page
      'kanbanStageNew': 'New',
      'kanbanStageContacted': 'Contacted',
      'kanbanStageQualified': 'Qualified',
      'kanbanStageViewing': 'Viewing',
      'kanbanStageNegotiation': 'Negotiation',
      'kanbanStageWon': 'Won',
      'kanbanEmptyTitle': 'No leads in this stage',
      'kanbanEmptyHint': 'Leads will appear here as they progress',
      'kanbanDragToReorder': 'Drag to reorder',
      'kanbanLeadCountOne': '{n} lead',
      'kanbanLeadCountMany': '{n} leads',
      'kanbanEditLead': 'Edit Lead',
      'kanbanCallLead': 'Call Lead',
      'kanbanSendMessage': 'Send Message',
      'kanbanAdvanceStage': 'Advance Stage',
      'kanbanMarkAsLost': 'Mark as Lost',
      'kanbanAlreadyFinalStage': 'Lead is already at final stage',
      'kanbanAdvanceTitle': 'Advance Lead Stage',
      'kanbanMoveConfirm': 'Move "{name}" from "{from}" to "{to}"?',
      'kanbanAdvance': 'Advance',
      'kanbanAdvancedTo': 'Lead advanced to {stage}',
      'kanbanNoPhone': 'No phone number on this lead',
      'kanbanMarkLostTitle': 'Mark lead as lost?',
      'kanbanMarkLostBody':
          '"{name}" will move out of the active pipeline. This can be undone by advancing/editing the lead later.',
      'kanbanMarkLost': 'Mark Lost',
      'kanbanLeadMarkedLost': 'Lead marked as lost',
      'kanbanFailed': 'Failed: {e}',
      'kanbanFieldName': 'Name *',
      'kanbanFieldPhone': 'Phone *',
      'kanbanFieldEmail': 'Email',
      'kanbanFieldSource': 'Source',
      'kanbanFieldInterest': 'Property interest',
      'kanbanFieldLocation': 'Preferred location',
      'kanbanFieldAddress': 'Address',
      'kanbanFieldBudgetMin': 'Budget min (₹)',
      'kanbanFieldBudgetMax': 'Budget max (₹)',
      'kanbanNameRequired': 'Name is required',
      'kanbanValidPhone': 'Enter a valid phone number',
      'kanbanValidEmail': 'Enter a valid email',
      'kanbanSaving': 'Saving…',
      'kanbanSaveChanges': 'Save changes',
      'kanbanLeadUpdated': 'Lead updated',
      'kanbanSavedOnDevice':
          'Saved on this device — will sync when you are back online',
      'kanbanCouldNotSave': 'Could not save: {e}',
      'kanbanUpTo': 'Up to {amount}',
      'cashDrawerTitle': 'Cash Drawer & Safe Closing',
      'cashDrawerSystemExpected': 'System Expected Cash',
      'cashDrawerRegisterClosed': 'REGISTER CLOSED',
      'cashDrawerRegisterOpen': 'REGISTER OPEN',
      'cashDrawerOpeningCash': 'Opening Cash: ₹{amount}',
      'cashDrawerTodayReceipts': "Today's Receipts: ₹{amount}",
      'cashDrawerPhysicalCount': 'Physical Currency Count',
      'cashDrawerCoinsTotal': 'Coins Total (₹)',
      'cashDrawerDenomLabel': '₹{d} Notes ×',
      'cashDrawerCountedCash': 'Counted Physical Cash:',
      'cashDrawerDiscrepancy': 'Discrepancy:',
      'cashDrawerBankDeposit': 'Bank Deposit Amount (₹)',
      'cashDrawerClosingNotes': 'Closing Remarks / Vault Notes',
      'cashDrawerFreezing': 'Freezing...',
      'cashDrawerFreezeClose': 'Freeze Day Closing & Lock Drawer',
      'cashDrawerClosingRecorded': 'Day closing recorded!',
      'cashDrawerClosingRejected': 'Day closing was rejected by the server',
      'commissionTitle': 'My Earnings',
      'commissionTabIncentives': 'Incentives',
      'commissionReferrals': 'Referrals',
      'commissionEarningsBreakdown': 'Earnings Breakdown',
      'commissionPendingBalance': 'Pending Balance',
      'commissionActivity': 'Activity',
      'commissionNoCommissionsHint':
          'Commissions will appear here when you make sales',
      'commissionNoPayoutsYet': 'No payouts yet',
      'commissionPayoutHistoryHint': 'Payout history will appear here',
      'commissionPayoutHash': 'Payout #{id}',
      'commissionRequested': 'Requested: {date}',
      'commissionNoIncentivesYet': 'No incentives yet',
      'commissionIncentivesHint':
          'Special incentives and bonuses appear here',
      'leadCreateNameLabel': 'Lead Name *',
      'leadCreateNameHint': 'Enter full name',
      'leadCreatePhoneHint': '10-digit mobile number',
      'leadCreatePhoneRequired': 'Phone is required',
      'leadCreatePhoneInvalid': 'Enter 10-digit number',
      'leadCreateEmailOptional': 'Email (Optional)',
      'leadCreateFromPhotoTooltip': 'Create Lead from Photo (AI)',
      'leadCreateHeader':
          'Add a new lead to track and follow up. Fill in what you know — phone and name are required.',
      'leadCreateSourceLabel': 'Lead Source',
      'leadCreateInterestedIn': 'Interested In',
      'leadCreateNotesOptional': 'Notes (Optional)',
      'leadCreateNotesHint': 'Any additional details about this lead...',
      'leadCreateSuccess': 'Lead created! #{n}',
      'leadCreateFailed': 'Failed to create lead. Please try again.',
      'leadCreateFromPhotoSuccess': 'Lead created from photo! ID: {id}',
      'leadCreateFromPhotoFailed': 'Failed to create lead from photo',
      'leadCreateFromPhotoError': 'Photo lead creation failed: {e}',
      'greetingMorning': 'Good Morning',
      'greetingAfternoon': 'Good Afternoon',
      'greetingEvening': 'Good Evening',
      'employeeLabel': 'Employee',
      'employeeDashLoadFailed': 'Could not load dashboard. Please retry.',
      'employeeDashCheckedInToday': 'Checked in today',
      'employeeDashCheckedInWithHours': 'Checked in today — {h}h worked',
      'employeeDashNotCheckedInYet': 'Not checked in yet',
      'checkInLabel': 'Check In',
      'checkOutLabel': 'Check Out',
      'employeeDashTasksPending': 'Tasks Pending',
      'employeeDashOverdue': 'Overdue',
      'employeeDashStatusIn': 'In',
      'employeeDashStatusOut': 'Out',
      'employeeDashHours': 'Hours',
      'employeeDashAttendance': 'Attendance',
      'employeeDashAnnouncements': 'Announcements',
      'employeeDashYourWork': 'Your Work',
      'employeeDashDayComplete': 'Day Complete',
      'employeeDashClockedIn': 'Clocked In',
      'employeeDashNotCheckedIn': 'Not Checked In',
      'employeeDashPunchIn': 'In: {t}',
      'employeeDashPunchOut': 'Out: {t}',
      'employeeDashHoursWorked': '{h}h worked',
      'employeeDashMyTasks': 'My Tasks',
      'employeeDashQuickSend': 'Quick Send',
      'employeeDashAlerts': 'Alerts',
      'employeeDashSelfService': 'Self Service',
      'employeeDashSelfServiceSubtitle':
          'Advances · Helpdesk · Tax · Training · Assets',
      'employeeDashNoRecentAnnouncements': 'No recent announcements',
      'loadingEllipsis': 'Loading...',
      'employeeTasksLoadFailed': 'Failed to load tasks',
      'employeeTasksLoadFailedWith': 'Failed to load tasks: {e}',
      'employeeTasksMarked': 'Task marked {status}',
      'employeeTasksUpdateFailed': 'Update failed',
      'employeeTasksUpdateFailedWith': 'Failed to update: {e}',
      'employeeTasksNoTasksAssigned': 'No tasks assigned',
      'employeeTasksNonePending': 'No pending tasks',
      'employeeTasksNoneCompleted': 'No completed tasks',
      'employeeTasksUntitled': 'Untitled Task',
      // Employee CRM page
      'crmTitle': 'Employee CRM',
      'crmSubtitle': 'Your assigned leads & tasks',
      'crmTotalAssigned': 'Total Assigned',
      'crmCompletedToday': 'Completed Today',
      'crmLeadsTab': 'Leads ({n})',
      'crmTasksTab': 'Tasks ({n})',
      'crmSearchLeadsHint': 'Search leads...',
      'noLeadsAssigned': 'No leads assigned',
      'crmLeadsWillAppear': 'Leads assigned to you will appear here',
      'crmFollowupDate': 'Follow-up: {d}',
      'crmTasksAllDone': 'All tasks completed!',
      'crmCreateFollowupsHint': 'Create follow-ups from lead details',
      'crmMarkComplete': 'Mark Complete',
      'crmOverdueTag': 'OVERDUE',
      'crmTaskMarkedComplete': 'Task marked as complete',
      'crmAddNote': 'Add Note',
      'leadLine': 'Lead: {name}',
      'crmPleaseEnterNote': 'Please enter a note',
      'crmNoteAdded': 'Note added',
      'crmSaveNote': 'Save Note',
      'crmTypeLabel': 'Type',
      'crmDueLabel': 'Due',
      'crmCompletionNotes': 'Completion Notes',
      'crmAddNotesOptional': 'Add notes (optional)',
      'crmMarkAsComplete': 'Mark as Complete',
      'crmTaskCompleted': 'Task completed',
      'crmNoInteractions': 'No interactions yet',
      'crmTomorrow': 'Tomorrow',
      'crmMinutesAgo': '{n}m ago',
      'crmHoursAgo': '{n}h ago',
      'crmDaysAgo': '{n}d ago',
      'crmSmsAction': 'SMS',
      'crmNoteAction': 'Note',
      // Employee profile page
      'empProfileEditProfile': 'Edit Profile',
      'empProfileAttendanceHistory': 'Attendance History',
      'empProfilePayslips': 'Payslips',
      'empProfileHelpSupport': 'Help & Support',
      // Team attendance page
      'teamAttLoadError':
          'Could not load team attendance. This view is available to HR and manager roles.',
      'teamAttPreviousDay': 'Previous day',
      'teamAttNextDay': 'Next day',
      'teamAttPresent': 'Present',
      'teamAttAbsent': 'Absent',
      'teamAttNoMembers': 'No team members found.',
      'teamAttInOut': 'In {in} · Out {out}',
      'teamAttNotCheckedIn': 'Not checked in',
      // Telecaller dashboard page
      'teleDashboardTitle': 'Telecaller Dashboard',
      'teleAutoDialer': 'Auto-Dialer',
      'teleNavReport': 'Report',
      'teleSiteVisitsTitle': 'Site Visits Assigned to Me',
      'teleSiteVisitsSubtitle':
          'Aapko assign ki gayi visits dekhein, pin bhejein, outcome bharein',
      'teleWelcomeBack': 'Welcome Back!',
      'teleRoleLabel': 'Telecaller',
      'teleTodaysProgress': "Today's Progress",
      'teleCallsCompleted': '{done} / {target} calls completed',
      'teleConnected': 'Connected',
      'teleValidLeads': 'Valid Leads',
      'telePriorityLeads': 'Priority Leads',
      'teleNoPriorityLeads': 'No priority leads assigned',
      'teleClaimablePool': 'Claimable Pool',
      'telePoolHint': 'Unassigned leads — claim one to start calling it',
      'telePoolUnavailable': 'Pool unavailable right now — pull to refresh.',
      'teleNoUnassignedLeads': 'No unassigned leads right now',
      'teleClaimAction': 'Claim',
      'teleLeadClaimed': 'Lead claimed',
      'teleClaimFailed': 'Claim failed',
      'teleClaimFailedWith': 'Claim failed: {e}',
      'teleReleaseLeadTitle': 'Release lead?',
      'teleReleaseConfirm': 'Release {name} back to the claimable pool?',
      'teleThisLead': 'this lead',
      'teleReleaseAction': 'Release',
      'teleLeadReleased': 'Lead released',
      'teleReleaseFailed': 'Release failed',
      'teleReleaseFailedWith': 'Release failed: {e}',
      'teleCallLeadTooltip': 'Call lead',
      'teleReleaseToPoolTooltip': 'Release to pool',
      'teleStopCalling': 'Stop Calling',
      'teleStartCalling': 'Start Calling',
      'teleSubmitReport': 'Submit Report',
      'teleDailyReport': 'Daily Report',
      'teleTotalCallsMade': 'Total Calls Made',
      'teleConnectedCalls': 'Connected Calls',
      'teleValidLeadsGenerated': 'Valid Leads Generated',
      'teleSiteVisitsScheduled': 'Site Visits Scheduled',
      'teleMonthlyTotalCalls': 'Monthly Total Calls',
      'teleReportSubmitted': 'Report submitted successfully',
      'teleReportNotSaved':
          'Report was not saved by the server. Please try again.',
      'teleReportSubmitFailed': 'Failed to submit report: {e}',
      'teleThisMonthEarnings': 'This Month Earnings',
      'teleEarningsSummary': 'Earnings Summary',
      'teleTotalEarned': 'Total Earned',
      'telePendingPayout': 'Pending Payout',
      'teleNoPhone': 'No phone number available',
      'teleCannotOpenDialer': 'Cannot open phone dialer',
      'teleWhatsAppNotInstalled':
          'WhatsApp not installed. Please install WhatsApp.',
      'teleWhatsAppGreeting': 'Hello {name}, this is APS Dream Home. ',
      'teleWhatsAppGreetingNoName': 'Hello, this is APS Dream Home. ',
      'teleWhatsAppInterestMessage':
          'Thank you for your interest in our properties. How can we help you today?',
      'teleCallOutcomeTitle': 'Call Outcome',
      'teleOutcomeInterested': 'Connected - Interested',
      'teleOutcomeNotInterested': 'Connected - Not Interested',
      'teleOutcomeNotAnswered': 'Not Answered',
      'teleOutcomeBusy': 'Busy',
      'teleOutcomeCallLater': 'Call Later',
      'teleOutcomeWrongNumber': 'Wrong Number',
      'teleOutcomeSwitchedOff': 'Switched Off',
      'teleCallLogged': 'Call logged: {label}',
      'teleFailedToLogCall': 'Failed to log call',
      'teleFailedToLogCallWith': 'Failed to log call: {e}',
      'teleTransferAction': 'Transfer',
      'teleTransferSent': 'Lead transfer request sent to manager',
      'teleTransferFailed': 'Transfer failed. Please try again.',
      'teleTransferFailedWith': 'Transfer failed: {e}',
      'teleCallingSessionEnded': 'Calling session ended',
      'teleNoLeadsToCall': 'No leads available to call',
      'teleCallingSessionStarted':
          'Calling session started! {n} leads to call',
      // Voice call page
      'voiceTitle': 'AI Voice Agent',
      'voiceReplay': 'Replay',
      'voiceStopListening': 'Stop listening',
      'voiceStartVoiceInput': 'Start voice input',
      // Employee leave page
      'empLeaveLoadError': 'Could not load leave details. Please retry.',
      'empLeaveSelectType': 'Please select a leave type',
      'empLeaveSubmitted': 'Leave application submitted',
      'empLeaveSubmitFailed': 'Failed to submit leave. Please try again.',
      'empLeaveApply': 'Apply for Leave',
      'empLeaveTypeLabel': 'Leave Type',
      'empLeaveTypeOption': '{name} ({days} days/yr)',
      'empLeaveFromDate': 'From Date',
      'empLeaveToDate': 'To Date',
      'empLeaveReasonRequired': 'Reason is required',
      'empLeaveEmergencyContact': 'Emergency Contact (optional)',
      'empLeaveBalances': 'Leave Balances',
      'empLeaveNoBalances':
          'No leave balances configured for this year yet.',
      'empLeaveDaysCount': '{n} days',
      'empLeaveOfAllocated': 'of {n} allocated',
      'empLeaveHistoryTitle': 'My Leave History',
      'empLeaveNoHistory': 'No leave applications yet.',
      'empLeaveTypeFallback': 'Leave',
      // Employee payslips page
      'empPayslipLoadError': 'Could not load payslips. Please retry.',
      'empPayslipFallback': 'Payslip',
      'empPayslipShareSubject': 'Payslip {month}',
      'empPayslipShareText': 'My payslip — {month}',
      'empPayslipDownloadFailed':
          'Payslip download failed. Please try again.',
      'empPayslipEmptyTitle': 'No payslips yet',
      'empPayslipEmptyHint':
          'Your salary slips will appear here after payroll is processed.',
      'empPayslipNet': 'Net {amount}',
      'empPayslipPaid': 'Paid {date}',
      'empPayslipDownloadPdf': 'Download PDF',
      // Employee reimbursements page
      'empReimbLoadError': 'Could not load reimbursements. Please retry.',
      'empReimbSubmitted': 'Reimbursement claim submitted',
      'empReimbSubmitFailed': 'Failed to submit claim. Please try again.',
      'empReimbNewClaim': 'New Reimbursement Claim',
      'empReimbClaimType': 'Claim Type',
      'empReimbAmount': 'Amount (₹) *',
      'empReimbExpenseDate': 'Expense Date',
      'empReimbAttachReceipt': 'Attach Receipt Photo (optional)',
      'empReimbReceiptAttached': 'Receipt Attached — Change',
      'empReimbSubmitClaim': 'Submit Claim',
      'empReimbEmpty':
          'No reimbursement claims yet. Tap “New Reimbursement Claim” to '
              'submit your first expense.',
      'empReimbClaimFallback': 'Claim',
      'empReimbTypeMedical': 'Medical Reimbursement',
      'empReimbTypeLta': 'Leave Travel Allowance (LTA)',
      'empReimbTypeFuel': 'Fuel / Conveyance',
      'empReimbTypePhone': 'Phone / Mobile',
      'empReimbTypeInternet': 'Internet / Broadband',
      'empReimbTypeBooks': 'Books & Periodicals',
      'empReimbTypeTraining': 'Training & Development',
      // Employee site visits page
      'empVisitLoadFailed': 'Failed to load site visits',
      'empVisitLoadFailedWith': 'Failed to load site visits: {e}',
      'empVisitDateNotSet': 'Date not set',
      'empVisitCannotCall': 'Cannot call {phone} from this device',
      'empVisitValuedVisitor': 'Valued Visitor',
      'empVisitPlot': 'Plot {p}',
      'empVisitTokenBooked': 'Token Booked',
      'empVisitNotInterested': 'Not Interested',
      'empVisitRescheduled': 'Rescheduled',
      'empVisitSubtitle': 'Visits assigned to you, by day',
      'empVisitEmptyTitle': 'No site visits assigned',
      'empVisitEmptyHint':
          'Visits assigned to you will appear here, grouped by day.',
      // Bulk operations page
      'bulkOpsTitle': 'Bulk Operations',
      'bulkOpsSelectAll': 'Select All',
      'bulkOpsDeselectAll': 'Deselect All',
      'bulkOpsSearchHint': 'Search leads by name or phone...',
      'bulkOpsTemplateHint': 'Use saved template (optional)',
      'bulkOpsTemplateNone': 'None (write custom)',
      'bulkOpsSmsHint':
          'Type SMS message... Use {{name}} for personalization',
      'bulkOpsWhatsAppHint':
          'Type WhatsApp message... Use {{name}} for personalization',
      'bulkOpsLeadsSelected': '{n} leads selected',
      'bulkOpsClear': 'Clear',
      'bulkOpsNoLeads': 'No leads found',
      'bulkOpsUnknownLead': 'Unknown',
      'bulkOpsSelectLeadsFirst': 'Select leads first',
      'bulkOpsCallCount': 'Call ({n})',
      'bulkOpsSendSmsCount': 'Send SMS ({n})',
      'bulkOpsSendWhatsAppCount': 'Send WhatsApp ({n})',
      'bulkOpsSelectAtLeastOne': 'Select at least one lead',
      'bulkOpsEnterMessage': 'Enter a message',
      'bulkOpsError': 'Error: {e}',
      'bulkOpsLeadsDialing': '{n} leads dialing',
      'bulkOpsLeadsSmsSent': '{n} leads SMS sent',
      'bulkOpsLeadsWhatsAppSent': '{n} leads WhatsApp sent',
      // Common info pages: about / blog / careers / projects / team
      'aboutUsTitle': 'About Us',
      'aboutTaglineFallback': 'Building Dreams, Creating Communities',
      'familiesLabel': 'Families',
      'projectsLink': 'Projects',
      'careersTitle': 'Careers',
      'contactLink': 'Contact',
      'reviewsLink': 'Reviews',
      'ourMission': 'Our Mission',
      'aboutMissionFallback':
          'APS Dream Home is a premier real estate development company based in Gorakhpur, committed to delivering exceptional residential and commercial properties. With a focus on quality, transparency, and customer satisfaction, we have been transforming landscapes and building communities that stand the test of time.',
      'ourTeam': 'Our Team',
      'ourValues': 'Our Values',
      'valueTrustTitle': 'Trust & Transparency',
      'valueTrustDesc': 'Clear communication and honest dealings',
      'valueQualityTitle': 'Quality First',
      'valueQualityDesc': 'Premium construction and materials',
      'valueTimelyTitle': 'Timely Delivery',
      'valueTimelyDesc': 'Milestones documented and tracked progress',
      'valueCustomerTitle': 'Customer Focus',
      'valueCustomerDesc': 'Your satisfaction is our priority',
      'blogTitle': 'Blog & News',
      'blogEmptyTitle': 'No blog posts yet',
      'blogWriteCta': 'Write Blog',
      'blogDialogTitle': 'Blog likhein',
      'blogDialogHint':
          'Aapka blog admin review ke baad publish hoga (abhi draft me jayega).',
      'blogTitleField': 'Title *',
      'blogExcerptField': 'Short excerpt (optional)',
      'blogContentField': 'Blog content *',
      'blogCategoryField': 'Category (optional)',
      'blogMissingFields': 'Title aur content zaroori hai',
      'blogSubmitReview': 'Submit for review',
      'blogSubmitSuccess': 'Submitted',
      'blogSubmitFailed': 'Submit nahi hua',
      'blogSubmitFailedWith': 'Submit nahi hua: {e}',
      'blogMinRead': '{n} min read',
      'noImage': 'No Image',
      'careersNoOpenings': 'No open positions',
      'careersJoinTeam': 'Join Our Team',
      'careersJoinTeamSubtitle':
          'Be part of India\'s growing real estate success story. We\'re looking for talented individuals.',
      'careersOpenPositions': '{n} Open Positions',
      'careersOpeningsChip': '{n} openings',
      'careersPostedOn': 'Posted {d}',
      'projectsTitle': 'Our Projects',
      'projectsSubtitle':
          'Explore our premium residential and commercial developments',
      'projectsEmptyAll': 'No colonies available right now. Pull to refresh.',
      'projectsEmptyFiltered': 'No colonies match “{f}”.',
      'projectsViewPlots': 'View Plots',
      'projectsPartnerTitle': 'Want to Partner with Us?',
      'projectsPartnerSubtitle':
          'We are always looking for quality land parcels and development partners.',
      'projectsPartnerSnack':
          'Contact our team at 9277121112 or visit the office to submit a land proposal',
      'projectsSubmitProposal': 'Submit Land Proposal',
      'projectsDetailsUnavailable':
          'Colony details are unavailable right now. Pull to refresh.',
      'projectsPlotsUnavailable':
          'Colony plots are unavailable right now. Pull to refresh.',
      'projectsSoldPercent': '{n}% Sold',
      'residentialPlotsType': 'Residential Plots',
      'contactForPrice': 'Contact for Price',
      'comingSoonStatus': 'Coming Soon',
      'featuredLabel': 'Featured',
      'projectsPlotsFeature': '{n} Plots',
      'projectsAvailableFeature': '{n} Available',
      'teamTitle': 'Our Leadership',
      'teamSubtitle':
          'Meet the passionate professionals driving APS Dream Home forward',
      'teamCoreMembers': '{n} Core Team Members',
      'teamEmptyHint': 'Team profiles will appear here once published.',
      'teamTapDetails': 'Tap to view details →',
      'teamJoinTitle': 'Want to Join Our Team?',
      'teamJoinSubtitle':
          'We are always looking for passionate professionals to join our mission.',
      'teamViewPositions': 'View Open Positions',
      'aboutSectionTitle': 'About',
      'teamSendEmail': 'Send Email',
      'teamExpertise': 'Areas of Expertise',
      // Inbox / chat
      'chatInboxRefreshTooltip': 'Refresh messages',
      'chatInboxStartHint': 'Start a conversation with an agent or associate',
      'chatUserFallback': 'User',
      'chatTimeNow': 'now',
      'chatMinutesShort': '{n}m',
      'chatHoursShort': '{n}h',
      'chatDaysShort': '{n}d',
      'chatYouLabel': 'You',
      'chatSendFailed': 'Failed to send: {e}',
      'chatMessageHint': 'Type a message...',
      'chatSendSemantics': 'Send message',
      // Legal documents / e-sign
      'legalDocsTitle': 'Legal Documents',
      'legalDocsLoadFailed': 'Could not load documents',
      'legalDocsEmptyTitle': 'No legal documents yet',
      'legalDocsEmptyHint': 'Documents will appear here once generated',
      'legalDocsKycVerified': 'KYC Verified',
      'docStatusDraft': 'Draft',
      'docStatusFinal': 'Final',
      'docStatusSigned': 'Signed',
      'docStatusExpired': 'Expired',
      'docStatusArchived': 'Archived',
      'eSignLoadHint':
          'No documents loaded. You can sign documents from other pages.',
      'eSignUntitled': 'Untitled',
      'eSignTypeLine': 'Type: {t}',
      'eSignCreatedLine': 'Created: {d}',
      'eSignNowAction': 'E-Sign Now',
      'eSignDocumentFallback': 'Document',
      'eSignEmptyTitle': 'No documents found',
      'eSignEmptyHint': 'Documents will appear here after creation',
      'eSignSearchHint': 'Search documents...',
      // Common document pages (gallery / e-sign / legal previews)
      'galleryTitle': 'Photo Gallery',
      'galleryEmpty': 'Abhi koi colony photo upload nahi hui hai.',
      'plotsCount': '{n} plots',
      'colonyNumberFallback': 'Colony {n}',
      'docGalleryTitle': 'Document Gallery',
      'docGallerySubtitle': 'Browse and download verified documents',
      'issuedLabel': 'Issued: {d}',
      'expiresLabel': 'Expires: {d}',
      'viewDocumentTooltip': 'View Document',
      'noDocumentsAvailable': 'No documents available',
      'docFiltersAdjustHint': 'Try adjusting your search or filters',
      'docGalleryEmptyHint': 'Documents will appear here when available',
      'documentWithId': 'Document {id}',
      'esignLoadFailed': 'Failed to load document details',
      'esignContentUnavailable':
          'Unable to load document content. Please try again later.',
      'esignEnterNameToSign': 'Please enter your name to sign',
      'esignSignedSuccess': 'Document signed successfully',
      'documentIdLine': 'Document ID: {id}',
      'documentContentTitle': 'Document Content',
      'signatureCaptureTitle': 'Signature Capture',
      'signatureInstruction':
          'Use your finger or stylus to sign the document above.',
      'enterYourSignature': 'Enter Your Signature',
      'signatureHint': 'Type your name as your signature',
      'signingInProgress': 'Signing...',
      'signDocumentAction': 'Sign Document',
      'previousSignatureLine': 'Previous signature: {s}',
      'clearAction': 'Clear',
      'preparingAction': 'Preparing...',
      'anErrorOccurred': 'An error occurred',
      'couldNotPreparePdf': 'Could not prepare the PDF: {e}',
      'legalDocDetailsTitle': 'Document Details',
      'docStatusCancelled': 'Cancelled',
      'legalDocLoadError': 'Error loading document',
      'documentNotFound': 'Document not found',
      'entityTypeLabel': 'Entity Type',
      'entityLabel': 'Entity',
      'createdLabel': 'Created',
      'detailsLabel': 'Details',
      'previewFullAction': 'Preview Full',
      'contentPreviewTitle': 'Content Preview',
      'uploadsTitle': 'Uploads',
      'uploadFallback': 'Upload',
      'legalPreviewTitle': 'Document Preview',
      'previewUnavailable': 'Preview unavailable',
      // Testimonials
      'testimonialTitle': 'Testimonials',
      'testimonialLoadError':
          'Could not load testimonials right now. Please retry.',
      'testimonialHeaderTitle': 'What Our Customers Say',
      'testimonialHappyCustomers': '{n} happy customers',
      'testimonialPostReview': 'Post Review',
      'testimonialDataLoadFailed':
          'Review data load nahi hua - login karke retry karein',
      'testimonialBuyersOnlyTitle': 'Review sirf buyers ke liye',
      'testimonialBuyersOnlyBody':
          'Aapke account par koi property booking nahi mili. Property buy karne ke baad hi review post kar sakte hain.',
      'testimonialNoActiveProperty': 'Abhi koi active property listing nahi hai',
      'testimonialWriteTitle': 'Apna review likhein',
      'testimonialAlreadySubmitted':
          'Aapke {n} review already submit hain (status: {s}).',
      'testimonialPropertyLabel': 'Property / Colony *',
      'testimonialReviewLabel': 'Aapka review *',
      'testimonialAddPhoto': 'Photo add karein',
      'testimonialPhotoName': 'Photo: {name}',
      'testimonialAnonymous': 'Anonymous post karein',
      'testimonialModerationNote':
          'Review admin moderation ke baad public hogi.',
      'testimonialRequiredFields': 'Property aur review text zaroori hai',
      'testimonialSubmit': 'Submit for review',
      'testimonialSubmitted': 'Submitted',
      'testimonialSubmitFailed': 'Submit nahi hua',
      'testimonialSubmitFailedWith': 'Submit nahi hua: {e}',
      'testimonialStarFilter': '{n} Star',
      'testimonialTotalReviews': 'Total Reviews',
      'testimonialAvgRating': 'Avg Rating',
      'testimonialEmptyTitle': 'No reviews found',
      'testimonialEmptyHint': 'Try a different filter',
      'testimonialAnonymousName': 'Anonymous',
      'testimonialShareStars': '{n}/5 stars',
      // Agreements & e-sign page
      'agreementsPageTitle': 'Agreements & E-Sign',
      'agreementsPageSubtitle':
          'View, sign, and manage all your property agreements digitally',
      'agreementsPageYourAgreements': 'Your Agreements',
      'agreementsPageEmpty':
          'No agreements issued yet. Documents issued to you will appear here.',
      'agreementsPageHowESignWorks': 'How E-Sign Works',
      'agreementsPageStatusDraft': 'Draft',
      'agreementsPageStatusPending': 'Pending',
      'agreementsPageESignUnavailable':
          'E-sign is available for issued documents',
      'agreementsPageESignNow': 'E-Sign Now',
      'agreementsPageViewDocumentHint':
          'View the full document in the Legal Documents section.',
      'agreementsPageOpenLegalDocs': 'Open Legal Documents',
      'agreementsPageSignDocumentsOnline': 'Sign Documents Online →',
      'agreementsPageFaqTitle': 'Frequently Asked Questions',
      'agreementsPageStep1': 'Review the agreement document carefully',
      'agreementsPageStep2': 'Authenticate via Aadhaar OTP or mobile OTP',
      'agreementsPageStep3': 'Apply your digital signature',
      'agreementsPageStep4':
          'Receive signed copy via email & document locker',
      'agreementsPageFaq1Q': 'What is E-Sign?',
      'agreementsPageFaq1A':
          'E-Sign is a legally valid digital signature under the IT Act, 2000. It uses Aadhaar-based authentication to sign documents electronically.',
      'agreementsPageFaq2Q': 'Is E-Sign legally binding?',
      'agreementsPageFaq2A':
          'Yes, E-Sign documents are legally valid and enforceable in Indian courts under the Information Technology Act.',
      'agreementsPageFaq3Q': 'How long does it take?',
      'agreementsPageFaq3A':
          'The entire E-Sign process takes less than 5 minutes once you review the document.',
      'agreementsPageFaq4Q': 'Can I download signed agreements?',
      'agreementsPageFaq4A':
          'Yes, all signed agreements are available for download from the document locker section.',
      // Bank accounts page
      'bankAccountsTitle': 'Bank Accounts',
      'bankAccountsAddAccount': 'Add account',
      'bankAccountsLoadError': 'Bank accounts load nahi hue',
      'bankAccountsSaved': 'Bank account saved',
      'bankAccountsSaveFailed': 'Save nahi hua',
      'bankAccountsDeleteTitle': 'Bank account hatayein?',
      'bankAccountsDeleteBody': '{bank} {masked} delete ho jayega.',
      'nahiLabel': 'Nahi',
      'bankAccountsDeleteAction': 'Delete',
      'bankAccountsDeleteFailed': 'Delete nahi hua',
      'bankAccountsEmpty':
          'Koi bank account nahi hai.\nPayout ke liye ek account add karein.',
      'bankAccountsPayoutNote':
          'Payout ke liye use hone wale accounts (account number masked).',
      'bankAccountsFallbackName': 'Bank account',
      'bankAccountsDefaultBadge': 'DEFAULT',
      'bankAccountsDeleteTooltip': 'Delete account',
      'bankAccountsNewSheetTitle': 'Naya Bank Account',
      'bankAccountsHolderLabel': 'Account holder name',
      'bankAccountsNumberLabel': 'Account number',
      'bankAccountsDigitsRange': '6-50 digits',
      'bankAccountsIfscLabel': 'IFSC code',
      'bankAccountsIfscInvalid': 'Valid IFSC (e.g. SBIN0001234)',
      'bankAccountsBankNameOptional': 'Bank name (optional)',
      'bankAccountsSaveAction': 'Save account',
      // Insurance page
      'insurancePageTitle': 'Property Insurance',
      'insurancePageSubtitle':
          'Protect your property investment with comprehensive insurance plans',
      'insurancePagePlansTitle': 'Insurance Plans',
      'insurancePagePlanShieldName': 'Property Shield',
      'insurancePagePlanShieldDesc':
          'Comprehensive coverage for your property against fire, theft, and natural disasters.',
      'insurancePagePlanConstructionName': 'Construction Guard',
      'insurancePagePlanConstructionDesc':
          'Coverage during construction phase including material theft and structural damage.',
      'insurancePagePlanTitleName': 'Title Protect',
      'insurancePagePlanTitleDesc':
          'Legal title insurance protecting your ownership rights against disputes.',
      'insurancePagePlanEarthquakeName': 'Earthquake Cover',
      'insurancePagePlanEarthquakeDesc':
          'Specialized coverage for earthquake and seismic event damage.',
      'insurancePageQuoteOnRequest': 'Quote on request',
      'insurancePageBenefitsTitle': 'Benefits',
      'insurancePageBenefit1':
          'Coverage options for structural damage — limits vary by insurer policy',
      'insurancePageBenefit2':
          'Claim assistance from our team during office hours',
      'insurancePageBenefit3':
          'Add-on covers may be available — terms confirmed at quote',
      'insurancePageBenefit4': 'Transfer terms depend on insurer policy',
      'insurancePageBenefit5': 'Add-on covers for natural disasters',
      'insurancePageNeedHelp': 'Need Help Choosing?',
      'insurancePageAdvisorHint':
          'Our insurance advisors can help you pick the right plan.',
      'insurancePageContactAdvisor': 'Contact Advisor',
      // NACH / e-mandate page
      'nachTitle': 'NACH / e-Mandate',
      'nachSubtitle':
          'Set up automatic EMI payments directly from your bank account',
      'nachSetupProcess': 'Setup Process',
      'nachMajorBanks': 'Major Banks',
      'nachYourMandates': 'Your Mandates',
      'nachStep1Title': 'Select Bank',
      'nachStep1Desc': 'Pick your bank below, or type it in the form.',
      'nachStep2Title': 'Fill Details',
      'nachStep2Desc':
          'Provide your account number, IFSC and monthly amount.',
      'nachStep3Title': 'Verify & Submit',
      'nachStep3Desc':
          'We verify your details; your bank may ask for e-sign / Aadhaar OTP.',
      'nachStep4Desc':
          'Your mandate becomes active after bank approval, usually within 2-3 working days.',
      'nachLoadError': 'Could not load mandates',
      'nachLoadErrorRetry':
          'Could not load mandates. Pull the page down / reopen to retry.',
      'nachBookingsLoadError': 'Could not load your bookings',
      'nachNoEligibleBooking':
          'No eligible booking found. NACH can be set up once you have a booking with us — call us to start.',
      'nachCallAction': 'CALL',
      'nachRegisterTitle': 'Register NACH Mandate',
      'nachBookingLabel': 'Booking',
      'nachBookingFallback': 'Booking #{n}',
      'nachBankNameRequired': 'Bank name *',
      'nachAccountNumberRequired': 'Account number * (9-18 digits)',
      'nachIfscRequired': 'IFSC code *',
      'nachHolderRequired': 'Account holder name *',
      'nachAmountRequired': 'Monthly mandate amount (₹) *',
      'nachActivationNote':
          'Your mandate activates after bank confirmation (usually 2-3 working days). No debit happens before that.',
      'nachFieldsRequired': 'Booking, bank, holder and amount are required',
      'nachRegisterFailed': 'Could not register mandate',
      'nachRegisterError': 'Could not register: {e}',
      'nachRegisterAction': 'Register',
      'nachRegisteredSnack':
          'Mandate registered. It will be activated after your bank confirms (usually 2-3 working days).',
      'nachNoMandatesYet': 'No Mandates Yet',
      'nachRegisterAnother': 'Register Another Mandate',
      'nachAutoEmiHint': 'Automatic EMI collection from your bank account',
      'nachSetUpAutoPay': 'Set Up Auto-Pay',
      'nachStatusActive': 'ACTIVE',
      'nachStatusCancelled': 'CANCELLED',
      'nachStatusCompleted': 'COMPLETED',
      'nachStatusPendingBank': 'PENDING BANK CONFIRMATION',
      'nachCardActivationNote':
          'Registered — activates after bank confirmation (usually 2-3 working days). No debit before that.',
      'nachMonthlyFallback': 'monthly',
      'nachRegulatedTitle': 'Regulated System',
      'nachRegulatedBody':
          'NACH is operated by NPCI under RBI oversight. Setup is completed with our team.',
      // Two-factor authentication page
      'twoFactorTitle': 'Two-Factor Authentication',
      'twoFactorEnter6Digit': '6-digit code daalein',
      'twoFactorDisableTitle': '2FA disable karein?',
      'twoFactorDisableBody': 'Account ki extra security hat jayegi.',
      'twoFactorDisableAction': 'Disable',
      'twoFactorDisabledSnack': '2FA disabled',
      'twoFactorNoBackupCodes': 'Koi backup code nahi mila',
      'twoFactorBackupCodesTitle': 'Backup codes',
      'twoFactorBackupCodesNote':
          'Inhe safe jagah save karein - authenticator kho jaye to yehi kaam aayenge. Har code ek hi baar chalta hai.',
      'twoFactorOnBanner':
          '2FA ON hai - login par authenticator code lagega.',
      'twoFactorOffBanner':
          '2FA OFF hai - account sirf password se protected hai.',
      'twoFactorSetup': 'Setup',
      'twoFactorSetupHint':
          'Apne authenticator app (Google Authenticator, Authy...) me ye key add karein (ya otpauth link paste karein), phir app ka 6-digit code daalein.',
      'twoFactorSecretKey': 'Secret key',
      'twoFactorOtpAuthCopied': 'otpauth link copy ho gaya',
      'twoFactorCopyOtpAuth': 'Copy otpauth link',
      'twoFactorCodeDisableLabel': 'Authenticator code (disable ke liye)',
      'twoFactorCodeLabel': 'Authenticator code (6 digits)',
      'twoFactorEnableAction': 'Enable 2FA',
      'twoFactorViewBackupCodes': 'Backup codes dekhein',
      'twoFactorDisableButton': 'Disable 2FA',
      // Blog detail page
      'blogDetailTitle': 'Blog',
      'blogPostNotFound': 'Blog post not found',
      'blogNoContent': 'No content available',
      // Career detail page
      'careerDetailsFallback': 'Job Details',
      'careerJobNotFound': 'Job not found',
      'requirementsLabel': 'Requirements',
      'careerApplyNow': 'Apply Now',
      'careerApplyForPosition': 'Apply for this Position',
      'emailRequiredLabel': 'Email *',
      'phoneRequiredLabel': 'Phone *',
      'careerCurrentCompany': 'Current Company',
      'careerYearsExperience': 'Years of Experience',
      'careerCoverLetterOptional': 'Cover Letter (optional)',
      'careerSubmitApplication': 'Submit Application',
      'careerApplicationSubmittedTitle': 'Application Submitted!',
      'careerApplicationReviewNote':
          'We will review your application and get back to you.',
      'careerValidationRequired': 'Name, email and phone are required',
      'careerSubmitSuccess': 'Application submitted successfully!',
      'careerSubmitFailed': 'Failed to submit application',
      'careerVacancies': '{n} Vacancies',
      // Colony health page
      'colonyHealthTitle': 'Colony Health',
      'colonyHealthRefresh': 'Refresh colony health',
      'colonyHealthNoData': 'No colony data available',
      'colonyHealthLoadFailed': 'Failed to load health data',
      'colonyHealthAllColonies': 'All Colonies',
      'colonyHealthPortfolioHealth': 'Portfolio Health',
      'colonyHealthTrackedCount': '{n} colonies tracked',
      'colonyHealthRiskLineOne': '{n} risk — {r}',
      'colonyHealthRiskLineMany': '{n} risks — {r}',
      'colonyHealthNoRisks': 'No risks detected',
      // Interior design page
      'interiorHeroTitle': 'Interior Design Services',
      'interiorHeroSubtitle':
          'Transform your space with award-winning designers — 200+ projects completed',
      'interiorStatDesigners': 'Designers',
      'interiorStatSatisfaction': 'Satisfaction',
      'interiorDesignServices': 'Design Services',
      'interiorDesignServicesHint':
          'Comprehensive interior design solutions for every space',
      'interiorDesignServiceFallback': 'Design Service',
      'interiorEnquireNow': 'Enquire Now →',
      'interiorFreeTools': 'Free Design Tools',
      'interiorFreeToolsHint':
          'Plan your space with our interactive calculators',
      'interiorToolCostEstimator': 'Cost Estimator',
      'interiorToolCostEstimatorDesc':
          'Estimate interior design costs instantly',
      'interiorToolRoomPlanner': 'Room Planner',
      'interiorToolRoomPlannerDesc': 'Plan room layouts with dimensions',
      'interiorToolBudgetPlanner': 'Budget Planner',
      'interiorToolBudgetPlannerDesc':
          'Allocate budget across design categories',
      'interiorToolColorPalette': 'Color Palette',
      'interiorToolColorPaletteDesc':
          'Generate color schemes by room & style',
      'interiorToolFurnitureLayout': 'Furniture Layout',
      'interiorToolFurnitureLayoutDesc':
          'Plan furniture placement for any room',
      'interiorToolMaterialSelector': 'Material Selector',
      'interiorToolMaterialSelectorDesc': 'Compare materials & finishes',
      'interiorPortfolioTitle': 'Our Portfolio',
      'interiorPortfolioSubtitle': 'Recent interior design projects',
      'interiorDesignProjectFallback': 'Design Project',
      'interiorTestimonialsTitle': 'Client Testimonials',
      'interiorTestimonialsSubtitle': 'What our clients say about us',
      'interiorClientFallback': 'Client',
      'interiorConsultationTitle': 'Free Design Consultation',
      'interiorConsultationSubtitle':
          'Book a free consultation with our expert designers',
      'interiorPropertyTypeLabel': 'Property Type *',
      'interiorAreaSqftLabel': 'Area (sq ft)',
      'interiorBudgetRangeLabel': 'Budget Range *',
      'interiorBookConsultation': 'Book Consultation',
      'typeApartment': 'Apartment',
      'typeVilla': 'Villa',
      'typeOffice': 'Office',
      'budgetUnder50k': 'Under ₹50,000',
      'budget50kTo1L': '₹50,000 - ₹1,00,000',
      'budget1LTo2L': '₹1,00,000 - ₹2,00,000',
      'budget2LTo5L': '₹2,00,000 - ₹5,00,000',
      'budgetAbove5L': '₹5,00,000+',
      'interiorCallUs': 'Call Us',
      'interiorVisitUs': 'Visit Us',
      'interiorCallNow': 'Call Now',
      'interiorProjectDetails': 'Project Details',
      'interiorConsultationSubmitted': 'Consultation request submitted!',
      'interiorSubmitFailedCall': 'Failed to submit. Please call {p} directly.',
      // Leaderboard page
      'leaderboardMetricSales': 'Sales',
      'leaderboardMetricTeam': 'Team',
      'leaderboardEmpty':
          'Is metric ka snapshot abhi empty hai.\nRanking data aate hi yahan dikhega.',
      'leaderboardMemberFallback': 'Member',
      'leaderboardTeamSize': 'Team size: {n}',
      'leaderboardSales': 'Sales: {amt}',
      'leaderboardLoadFailed': 'Leaderboard load nahi hua',
      // Tools hub page
      'toolsHubSubtitle':
          'All calculators, converters & utilities in one place',
      'toolsHubSearchHint':
          'Search tools... (e.g. "EMI", "Stamp Duty", "Area")',
      'toolsCount': '{n} tools',
      // Contact page
      'contactUsTitle': 'Contact Us',
      'contactUsSubtitle':
          'We\'d love to hear from you. Send us a message and we\'ll respond as soon as possible.',
      'getInTouch': 'Get in Touch',
      'callUs': 'Call Us',
      'emailUs': 'Email Us',
      'visitOffice': 'Visit Office',
      'officeHours': 'Mon-Sat 9AM-7PM',
      'responseTime24h': '24hr response time',
      'contactGetDirections': 'Get directions',
      'instantChatSupport': 'Instant chat support',
      'sendUsMessage': 'Send us a Message',
      'sendingEllipsis': 'Sending…',
      'sendMessage': 'Send Message',
      'ourOffices': 'Our Offices',
      'headOffice': 'Head Office',
      'siteOfficeSuryoday': 'Site Office - Suryoday',
      'siteOfficeBrajRadha': 'Site Office - Braj Radha',
      'siteOfficeRaghunath': 'Site Office - Raghunath',
      'enterName': 'Please enter your name',
      'enterValidEmail': 'Please enter a valid email',
      'enterPhone': 'Please enter your phone number',
      'writeMessage': 'Please write a message',
      'messageSentSuccess':
          'Message sent successfully! We\'ll get back to you soon.',
      'couldNotSendMessageTryAgain':
          'Could not send your message. Please try again.',
      'couldNotSendMessageWithError': 'Could not send your message: {e}',
      // FAQ page
      'helpCenter': 'Help Center',
      'faqsLoadError':
          'FAQs load nahi hue. Internet check karke retry karein.',
      'searchQuestions': 'Search questions...',
      'noQuestionsFound': 'No questions found',
      'noFaqsAvailable': 'Abhi koi FAQs available nahi hain',
      'faqHelpTeamNote':
          'Help team jald hi yahan questions add karegi. Tab tak neeche call/email kar sakte hain.',
      'tryDifferentSearch': 'Try a different search term or category',
      'couldNotFindAnswer': 'Couldn\'t find your answer?',
      'emailSupport': 'Email Support',
      // How it works page
      'hiwSubtitle':
          'Your complete guide to finding and owning your dream property',
      'hiwJourneyTitle': 'Your Journey in 6 Steps',
      'hiwUsefulTools': 'Useful Tools',
      'hiwWhoCanUse': 'Who Can Use This App',
      'hiwStep1Desc':
          'Explore our wide range of plots, houses, and commercial properties with advanced filters. Use the map view to find properties near your preferred locations.',
      'hiwStep2Title': 'Shortlist & Compare',
      'hiwStep2Desc':
          'Save your favorite properties and compare them side by side. Set up alerts for new listings that match your criteria.',
      'hiwStep3Title': 'Schedule Site Visit',
      'hiwStep3Desc':
          'Book a site visit directly from the app at a time that suits you. Get reminders and directions to the property location.',
      'hiwStep4Title': 'Book & Pay',
      'hiwStep4Desc':
          'Complete your booking online with secure payment options. Track your EMI schedule and download receipts instantly.',
      'hiwStep5Title': 'Documentation',
      'hiwStep5Desc':
          'Upload and manage all your property documents in the document locker. Track KYC status and download agreements.',
      'hiwStep6Desc':
          'Get possession of your dream property with complete support from our team. Rate and review your experience.',
      'hiwToolPlanFinances': 'Plan your finances',
      'hiwToolEstimateCosts': 'Estimate costs',
      'hiwToolKnowWorth': 'Know your property worth',
      'hiwToolConvertUnits': 'Convert units easily',
      'hiwForBuyers': 'For Buyers',
      'hiwForBuyersDesc':
          'Browse, compare, and book properties with complete transparency. Get expert advice and personalized recommendations.',
      'hiwForAssociates': 'For Associates',
      'hiwForAssociatesDesc':
          'Earn commissions by referring buyers. Track your network, team performance, and payouts in real-time.',
      'hiwForAgents': 'For Agents',
      'hiwForAgentsDesc':
          'Manage leads, deals, and commissions. Access CRM tools, track performance, and grow your business.',
      'hiwForEmployees': 'For Employees',
      'hiwForEmployeesDesc':
          'Attendance tracking, task management, CRM access, and performance dashboards for daily operations.',
      'hiwCtaTitle': 'Ready to Find Your Dream Home?',
      'hiwCtaSubtitle':
          'Start exploring properties and begin your journey today.',
      // Welcome screen
      'welcomeUser': 'Welcome, {name}!',
      'accountAllSet': 'Your account is all set up',
      'welcomeExploreTitle': 'Explore Properties',
      'welcomeExploreDesc':
          'Browse colonies, plots, and premium listings near you',
      'welcomeTrackTitle': 'Track Your Investments',
      'welcomeTrackDesc':
          'Monitor EMI payments, commissions, and wallet balance',
      'welcomeNetworkTitle': 'Build Your Network',
      'welcomeNetworkDesc': 'Refer friends and earn through our MLM program',
      'welcomeStayUpdatedTitle': 'Stay Updated',
      'welcomeStayUpdatedDesc':
          'Get real-time alerts in the app, plus updates on your registered email, SMS and WhatsApp',
      'pushLabel': 'Push',
      'pushTapToEnable': 'Push (tap to enable)',
      'skip': 'Skip',
      'next': 'Next',
      'getStarted': 'Get Started',
      // Privacy policy page
      'privacyHeaderSubtitle':
          'Last updated: July 2026\nYour privacy matters to us.',
      'privacyInfoCollectTitle': 'Information We Collect',
      'privacyInfoCollectBody':
          'We collect information you provide directly to us, such as when you create an account, submit a property inquiry, schedule a site visit, or contact us for support. This may include your name, email address, phone number, address, property preferences, and financial information for booking purposes.',
      'privacyHowUseTitle': 'How We Use Your Information',
      'privacyHowUseBody':
          'We use your information to provide and improve our services, process property bookings and payments, send you updates about your inquiries and bookings, communicate about new properties and offers, and comply with legal obligations. We may also use aggregated data for analytics and service improvement.',
      'privacySharingTitle': 'Information Sharing',
      'privacySharingBody':
          'We do not sell your personal information. We may share your information with: (1) our trusted partners and service providers who assist in delivering our services, (2) property sellers/agents when you inquire about their listings, (3) financial institutions for payment processing, (4) legal authorities when required by law, and (5) in connection with a business transfer or merger.',
      'privacySecurityTitle': 'Data Security',
      'privacySecurityBody':
          'We implement appropriate technical and organizational security measures to protect your personal information against unauthorized access, alteration, disclosure, or destruction. This includes encryption, secure servers, access controls, and regular security assessments. However, no method of transmission over the Internet is 100% secure.',
      'privacyRightsTitle': 'Your Rights',
      'privacyRightsBody':
          'You have the right to access, update, or delete your personal information. You can manage your preferences in your account settings or contact us to exercise your data protection rights. You may also opt-out of marketing communications at any time.',
      'privacyCookiesTitle': 'Cookies & Tracking',
      'privacyCookiesBody':
          'Our website and app use cookies and similar technologies to enhance your experience, analyze usage, and provide personalized content. You can control cookies through your browser settings. Disabling cookies may affect some functionality.',
      'privacyThirdPartyTitle': 'Third-Party Links',
      'privacyThirdPartyBody':
          'Our services may contain links to third-party websites. We are not responsible for the privacy practices or content of these external sites. We encourage you to review their privacy policies.',
      'privacyChildrenTitle': 'Children\'s Privacy',
      'privacyChildrenBody':
          'Our services are not directed to children under 18. We do not knowingly collect personal information from children. If you believe we have collected information from a child, please contact us immediately.',
      'privacyChangesTitle': 'Changes to This Policy',
      'privacyChangesBody':
          'We may update this Privacy Policy from time to time. We will notify you of any material changes by posting the new policy on this page and updating the effective date. Your continued use of our services constitutes acceptance of the updated policy.',
      'privacyContactBody':
          'If you have questions about this Privacy Policy or our data practices, please contact us at:\n\nEmail: privacy@apsdreamhome.com\nPhone: +91 92771 21112\nAddress: APS Dream Home, Gorakhpur, Uttar Pradesh',
      // Terms & conditions page
      'termsHeaderSubtitle':
          'Last updated: July 2026\nPlease read carefully before using our services.',
      'termsAcceptanceTitle': 'Acceptance of Terms',
      'termsAcceptanceBody':
          'By accessing and using APS Dream Home website, mobile application, and services ("Services"), you accept and agree to be bound by the terms and conditions of this agreement. If you do not agree to these terms, please do not use our Services.',
      'termsServicesTitle': 'Description of Services',
      'termsServicesBody':
          'APS Dream Home provides a comprehensive real estate platform including property listings, plot bookings, colony information, financial calculators, legal document management, and associated services. We reserve the right to modify, suspend, or discontinue any part of the Services at any time without prior notice.',
      'termsAccountsTitle': 'User Accounts & Registration',
      'termsAccountsBody':
          'To access certain features, you must register for an account. You agree to provide accurate, current, and complete information during registration and to update such information to keep it accurate. You are responsible for safeguarding your password and for all activities that occur under your account. You must notify us immediately of any unauthorized use of your account.',
      'termsListingsTitle': 'Property Listings & Information',
      'termsListingsBody':
          'All property listings, prices, availability, and specifications are provided for informational purposes only. While we strive for accuracy, we do not warrant that all information is complete, accurate, or up-to-date. Property prices, availability, and terms are subject to change without notice. All bookings and purchases are subject to separate agreements.',
      'termsPaymentsTitle': 'Bookings & Payments',
      'termsPaymentsBody':
          'Property bookings require payment of booking amounts as specified. Payment terms, cancellation policies, and refund procedures are governed by the specific booking agreement. All payments are processed through secure payment gateways. We are not responsible for payment failures due to technical issues beyond our control.',
      'termsIpTitle': 'Intellectual Property',
      'termsIpBody':
          'All content on our Services, including text, graphics, logos, images, software, and trademarks, is the property of APS Dream Home or its licensors and is protected by Indian and international copyright laws. You may not reproduce, distribute, or create derivative works without our prior written consent.',
      'termsConductTitle': 'User Conduct',
      'termsConductBody':
          'You agree not to: (1) use the Services for any unlawful purpose, (2) interfere with or disrupt the Services, (3) attempt to gain unauthorized access to any system or data, (3) transmit any viruses or malicious code, (4) scrape or extract data without permission, (5) post false or misleading information, or (6) harass other users.',
      'termsPrivacyTitle': 'Privacy & Data Protection',
      'termsPrivacyBody':
          'Your use of our Services is also governed by our Privacy Policy, which is incorporated into these Terms by reference. We collect and process your personal information in accordance with applicable data protection laws. By using our Services, you consent to such collection and processing.',
      'termsWarrantyTitle': 'Disclaimer of Warranties',
      'termsWarrantyBody':
          'THE SERVICES ARE PROVIDED "AS IS" AND "AS AVAILABLE" WITHOUT WARRANTIES OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO IMPLIED WARRANTIES OF MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE, AND NON-INFRINGEMENT. WE DO NOT WARRANT THAT THE SERVICES WILL BE UNINTERRUPTED, ERROR-FREE, OR SECURE.',
      'termsLimitationTitle': 'Limitation of Liability',
      'termsLimitationBody':
          'TO THE MAXIMUM EXTENT PERMITTED BY LAW, APS DREAM HOME SHALL NOT BE LIABLE FOR ANY INDIRECT, INCIDENTAL, SPECIAL, CONSEQUENTIAL, OR PUNITIVE DAMAGES, INCLUDING LOSS OF PROFITS, DATA, OR GOODWILL, ARISING OUT OF OR RELATED TO YOUR USE OF THE SERVICES. OUR TOTAL LIABILITY SHALL NOT EXCEED THE AMOUNT PAID BY YOU IN THE 12 MONTHS PRECEDING THE CLAIM.',
      'termsIndemnificationTitle': 'Indemnification',
      'termsIndemnificationBody':
          'You agree to indemnify, defend, and hold harmless APS Dream Home and its officers, directors, employees, and agents from any claims, damages, losses, and expenses (including reasonable attorney fees) arising out of your use of the Services, violation of these Terms, or infringement of any third-party rights.',
      'termsGoverningTitle': 'Governing Law & Jurisdiction',
      'termsGoverningBody':
          'These Terms shall be governed by and construed in accordance with the laws of India. Any disputes arising out of or relating to these Terms shall be subject to the exclusive jurisdiction of the courts in Gorakhpur, Uttar Pradesh.',
      'termsChangesTitle': 'Changes to Terms',
      'termsChangesBody':
          'We may modify these Terms at any time by posting the updated version on this page with a revised effective date. Your continued use of the Services after any changes constitutes acceptance of the new Terms. We encourage you to review these Terms periodically.',
      'termsContactTitle': 'Contact Information',
      'termsContactBody':
          'For questions about these Terms, please contact us at:\n\nEmail: legal@apsdreamhome.com\nPhone: +91 92771 21112\nAddress: APS Dream Home, Gorakhpur, Uttar Pradesh',
      // Disclaimer page
      'disclaimerTitle': 'Disclaimer',
      'disclaimerHeaderSubtitle': 'Please read before using our services.',
      'disclaimerGeneralTitle': 'General Disclaimer',
      'disclaimerGeneralBody':
          'The information provided on APS Dream Home website, mobile application, and associated services ("Platform") is for general informational purposes only. While we endeavor to keep the information up-to-date and correct, we make no representations or warranties of any kind, express or implied, about the completeness, accuracy, reliability, suitability, or availability of the Platform or the information, products, services, or related graphics contained on the Platform for any purpose.',
      'disclaimerPropertyTitle': 'Property Information',
      'disclaimerPropertyBody':
          'Property listings, prices, specifications, floor plans, amenities, and availability are provided by property owners, developers, and agents. APS Dream Home does not independently verify all information and disclaims any liability for inaccuracies, omissions, or changes. All property-related decisions should be based on independent verification and professional advice.',
      'disclaimerCalculatorsTitle': 'Financial Calculators & Tools',
      'disclaimerCalculatorsBody':
          'The financial calculators (EMI, stamp duty, rental yield, etc.) provided on the Platform are for estimation purposes only. Results are based on standard formulas and assumptions and may not reflect actual costs, taxes, or returns. Actual figures may vary based on location, lender policies, government regulations, and individual circumstances. Consult a qualified financial advisor before making financial decisions.',
      'disclaimerLegalTitle': 'Legal & Regulatory Information',
      'disclaimerLegalBody':
          'Legal content including RERA information, stamp duty rates, registration procedures, and compliance requirements is provided for general guidance only. Laws and regulations change frequently and vary by jurisdiction. This information does not constitute legal advice. You should consult a qualified legal professional for advice specific to your situation.',
      'disclaimerThirdPartyTitle': 'Third-Party Links & Services',
      'disclaimerThirdPartyBody':
          'The Platform may contain links to third-party websites, services, and service providers (banks, legal firms, inspection agencies, etc.). We do not endorse, control, or assume responsibility for the content, privacy policies, or practices of any third-party websites or services. Your use of third-party services is at your own risk.',
      'disclaimerNoAdviceTitle': 'No Professional Advice',
      'disclaimerNoAdviceBody':
          'Nothing on the Platform constitutes professional legal, financial, tax, engineering, or real estate advice. The Platform is not a substitute for consultation with qualified professionals. Any reliance you place on information from the Platform is strictly at your own risk.',
      'disclaimerLiabilityBody':
          'In no event shall APS Dream Home, its directors, employees, agents, or affiliates be liable for any direct, indirect, incidental, special, consequential, or punitive damages arising out of or in connection with your use of the Platform, including but not limited to loss of profits, data, goodwill, or business opportunities, even if advised of the possibility of such damages.',
      'disclaimerChangesTitle': 'Changes to Platform',
      'disclaimerChangesBody':
          'We reserve the right to modify, suspend, or discontinue any aspect of the Platform at any time without prior notice. We shall not be liable for any modification, price change, suspension, or discontinuance of the Platform or any part thereof.',
      'disclaimerContactBody':
          'If you have any questions about this Disclaimer, please contact us at:\n\nEmail: legal@apsdreamhome.com\nPhone: +91 92771 21112\nAddress: APS Dream Home, Gorakhpur, Uttar Pradesh',
      // Cancellation policy page
      'cancellationTitle': 'Cancellation Policy',
      'cancellationHeaderSubtitle':
          'Understand your rights and refund eligibility.',
      'cancellationPolicyTitle': 'Booking Cancellation Policy',
      'cancellationPolicyBody':
          'This Cancellation Policy applies to all property and plot bookings made through APS Dream Home platform. By making a booking, you agree to the terms outlined below. Specific booking agreements may contain additional or modified cancellation terms that take precedence over this general policy.',
      'cancellationCustomerTitle': 'Cancellation by Customer',
      'cancellationCustomerBody':
          'You may cancel your booking at any time by submitting a written cancellation request through our platform or by contacting our customer support. The refund amount depends on the timing of cancellation relative to the booking date and the type of property:\n\n• Plot Bookings: Cancellations within 7 days of booking - 90% refund; 8-30 days - 75% refund; 31-60 days - 50% refund; After 60 days - 25% refund (subject to deduction of administrative charges).\n• Property Bookings: As per the specific booking agreement and RERA guidelines.\n• Service Bookings: Cancellable up to 24 hours before scheduled service for full refund.',
      'cancellationCompanyTitle': 'Cancellation by APS Dream Home',
      'cancellationCompanyBody':
          'We reserve the right to cancel any booking under the following circumstances:\n\n• Failure to complete payment within the stipulated time.\n• Discovery of fraudulent information or misrepresentation.\n• Legal or regulatory restrictions preventing the transaction.\n• Force majeure events (natural disasters, government orders, etc.).\n• Project cancellation or regulatory non-compliance by developer.\n\nIn such cases, a full refund of all amounts paid will be processed within 30 business days.',
      'cancellationRefundTitle': 'Refund Processing',
      'cancellationRefundBody':
          'Refunds will be processed to the original payment method within 15-30 business days from the date of cancellation approval. Bank processing times may add additional 5-10 business days. Refund amounts are subject to deduction of:\n\n• Payment gateway charges (as applicable).\n• Administrative charges (up to 2% of booking amount).\n• Any statutory charges already paid to government authorities.\n• TDS deducted at source (if applicable).',
      'cancellationReraTitle': 'RERA Compliance',
      'cancellationReraBody':
          'For properties registered under RERA, cancellation and refund policies shall comply with the Real Estate (Regulation and Development) Act, 2016 and the respective state RERA rules. In case of any conflict between this policy and RERA provisions, RERA provisions shall prevail.',
      'cancellationNonRefundableTitle': 'Non-Refundable Components',
      'cancellationNonRefundableBody':
          'The following components are generally non-refundable:\n\n• Stamp duty and registration charges already paid to government.\n• GST/taxes paid on booking amount.\n• Legal documentation charges incurred.\n• Site visit and inspection charges (if conducted).\n• Any customization or upgrade charges for under-construction properties.',
      'cancellationProcessTitle': 'Cancellation Process',
      'cancellationProcessBody':
          'To initiate cancellation:\n\n1. Log in to your account and navigate to "My Bookings".\n2. Select the booking you wish to cancel and click "Request Cancellation".\n3. Fill in the cancellation reason and submit.\n4. Our team will review and process within 3-5 business days.\n5. You will receive confirmation via email and SMS.\n\nAlternatively, email cancellations@apsdreamhome.com with your booking reference number.',
      'cancellationDisputeTitle': 'Dispute Resolution',
      'cancellationDisputeBody':
          'Any disputes arising out of cancellation or refund shall first be attempted to be resolved through mutual discussion. If unresolved, the matter shall be referred to arbitration under the Arbitration and Conciliation Act, 1996, with the seat of arbitration at Gorakhpur, Uttar Pradesh. The language of arbitration shall be English.',
      'cancellationContactTitle': 'Contact for Cancellations',
      'cancellationContactBody':
          'For cancellation-related queries or assistance:\n\nEmail: cancellations@apsdreamhome.com\nPhone: +91 92771 21112\nWhatsApp: +91 92771 21112\nOffice Hours: Monday-Saturday, 10:00 AM - 6:00 PM',
      // Vastu page
      'vastuHeroTitle': 'Vastu Basics for Buyers',
      'vastuHeroSubtitle':
          'Harmony, prosperity & positive energy — ancient wisdom for modern living',
      'vastuConsultExpert': 'Consult Expert',
      'vastuViewColonies': 'View Colonies',
      'vastuWhyMatters': 'Why Vastu Matters',
      'vastuIntroBody':
          'Vastu Shastra is the ancient Indian science of architecture that harmonizes buildings with natural forces. Buyers commonly look for:',
      'vastuPositiveEnergyTitle': 'Positive Energy',
      'vastuPositiveEnergyDesc': 'Optimal sunlight & airflow in every room',
      'vastuElementBalanceTitle': 'Element Balance',
      'vastuElementBalanceDesc':
          'Five elements (earth, water, fire, air, space) in harmony',
      'vastuProsperityTitle': 'Prosperity',
      'vastuProsperityDesc': 'Wealth-attracting layouts & placements',
      'vastuWellBeingTitle': 'Well-being',
      'vastuWellBeingDesc': 'Health, happiness & peace of mind',
      'vastuCorePrinciples': 'Core Vastu Principles',
      'vastuCorePrinciplesSubtitle':
          'Fundamental guidelines buyers commonly ask about',
      'vastuPrincipleDirectionTitle': 'Direction & Orientation',
      'vastuPrincipleDirectionDesc':
          'Main entrance, rooms & kitchen aligned with cardinal directions',
      'vastuPrincipleShapeTitle': 'Plot Shape & Slope',
      'vastuPrincipleShapeDesc':
          'Square/rectangular plots with NE-SW slope for prosperity',
      'vastuPrincipleElementsTitle': 'Five Elements Balance',
      'vastuPrincipleElementsDesc':
          'Earth, Water, Fire, Air, Space in correct zones',
      'vastuPrincipleKitchenTitle': 'Kitchen in SE (Agni)',
      'vastuPrincipleKitchenDesc':
          'Fire element placement for health & prosperity',
      'vastuPrincipleBedroomTitle': 'Master Bedroom SW',
      'vastuPrincipleBedroomDesc':
          'Stability, restful sleep & authority for head of family',
      'vastuPrincipleWaterTitle': 'Water in NE (Ishan)',
      'vastuPrincipleWaterDesc':
          'Underground tank, borewell & drainage in northeast',
      'vastuPrincipleToiletsTitle': 'Toilets in NW/SE',
      'vastuPrincipleToiletsDesc': 'Avoid NE & SW; proper ventilation & slope',
      'vastuPrincipleOpenSpaceTitle': 'Open Space in NE',
      'vastuPrincipleOpenSpaceDesc':
          'Gardens, lawns & water bodies in northeast for positivity',
      'vastuColoniesTitle': 'Vastu & Our Colonies',
      'vastuColoniesEmptyBody':
          'We don\'t publish a Vastu certification for our colonies. Ask our team about a specific colony or plot, or browse all colonies and check the facing shown on each plot.',
      'vastuViewAllColonies': 'View All Colonies',
      'vastuCompliantColonies': 'Vastu-Compliant Colonies',
      'vastuCompliantNote':
          'Marked Vastu-compliant by our team — please confirm details for a specific plot with us before booking.',
      'vastuVerified': 'Vastu Verified',
      'vastuColonyFallback': 'Colony',
      'vastuConsultationTitle': 'Need Vastu Consultation?',
      'vastuConsultationBody':
          'Call or WhatsApp our team with your Vastu questions about a specific colony or plot.',
      'vastuFaqsTitle': 'Vastu FAQs',
      'vastuFaqsSubtitle': 'Common questions about Vastu compliance',
      'vastuFaqNecessaryQ': 'Is Vastu necessary for property purchase?',
      'vastuFaqNecessaryA':
          'While not mandatory, Vastu compliance brings peace, prosperity, and positive energy to your home and life. Many buyers prefer Vastu-compliant properties for long-term well-being.',
      'vastuFaqModifyQ': 'Can you modify an existing property for Vastu?',
      'vastuFaqModifyA':
          'Yes, simple remedies like adjusting furniture placement, colors, mirror positions, and element balance can correct Vastu issues without major structural changes.',
      'vastuFaqEntranceQ': 'Which direction is best for main entrance?',
      'vastuFaqEntranceA':
          'North, East, or Northeast are considered most auspicious for main entrances as they welcome positive energy and sunlight.',
      'vastuFaqShapeQ': 'What if my plot is not perfectly rectangular?',
      'vastuFaqShapeA':
          'Irregular plots can be corrected with Vastu remedies like pyramids, mirrors, plants, and color therapy. Our team can discuss options for a specific plot — call us to talk it through.',
      'vastuFaqColoniesQ': 'Do all your colonies follow Vastu?',
      'vastuFaqColoniesA':
          'We do not publish a Vastu certification for our colonies, so we cannot claim every colony follows Vastu. Plot facing and layout details are shown for each plot — ask our team about a specific colony or plot before booking.',
      // Buy / sell / rent / resell / services directory pages
      'buyPropertyTitle': 'Buy Property',
      'buyHeroTitle': 'Find Your Dream Home',
      'buyHeroSubtitle': 'Properties across Gorakhpur, Lucknow and Purvanchal',
      'buyStepSearch': 'Search',
      'buyStepSearchDesc': 'Browse properties by location, budget, size, or type',
      'buyStepVisit': 'Visit',
      'buyStepVisitDesc': 'Schedule site visits to shortlisted properties',
      'buyStepSelect': 'Select',
      'buyStepSelectDesc': 'Choose your dream property and book online',
      'buyStepOwn': 'Own',
      'buyStepOwnDesc': 'Complete registration and get your property papers',
      'buyWhyUsTitle': 'Why Buy With Us',
      'buyFeatureDocsTitle': 'Documented Properties',
      'buyFeatureDocsDesc': 'Land-chain documents reviewed before every booking',
      'buyFeaturePricingTitle': 'Transparent Pricing',
      'buyFeaturePricingDesc': 'No hidden charges. What you see is what you pay',
      'buyFeatureLegalTitle': 'Legal Assistance',
      'buyFeatureLegalDesc':
          'Complete legal support for registration and documentation',
      'buyFeatureLoanTitle': 'Home Loan Help',
      'buyFeatureLoanDesc': 'Easy financing options with partner banks',
      'buyStartSearch': 'Start Your Search',
      'sellPropertyTitle': 'Sell Property',
      'sellHeroTitle': 'Sell Your Property Fast',
      'sellHeroSubtitle': 'List your property and connect with serious buyers',
      'sellListProperty': 'List Your Property',
      'sellWhyUsTitle': 'Why Sell With Us',
      'sellBenefitFreeTitle': 'Free Listing',
      'sellBenefitFreeDesc': 'List your property for free with no hidden charges',
      'sellBenefitReachTitle': 'Maximum Reach',
      'sellBenefitReachDesc': 'Get your property seen by thousands of buyers',
      'sellBenefitSupportTitle': 'Expert Support',
      'sellBenefitSupportDesc': 'Dedicated relationship manager for your listing',
      'sellBenefitQuickTitle': 'Quick Sale',
      'sellBenefitQuickDesc':
          'Average sale time reduced by 40% with our platform',
      'sellProcessTitle': 'Selling Process',
      'sellStepListTitle': 'List Property',
      'sellStepListDesc': 'Upload details, photos, and set your price',
      'sellStepVerifyTitle': 'Get Verified',
      'sellStepVerifyDesc': 'Our team verifies your property documents',
      'sellStepBuyersTitle': 'Connect With Buyers',
      'sellStepBuyersDesc': 'Interested buyers contact you directly',
      'sellStepCloseTitle': 'Close Deal',
      'sellStepCloseDesc': 'Complete sale with our legal support',
      'sellStartSelling': 'Start Selling',
      'rentTitle': 'Rentals & Tenants (किराया का घर)',
      'rentRefreshListings': 'Refresh listings',
      'rentPostCta': 'Post Rental (मकान पोस्ट करें)',
      'rentHeaderTitle': 'Gorakhpur Verified Rentals',
      'rentZeroBrokerage': '0% Brokerage',
      'rentSearchHint': 'Search by colony, road, or flat name...',
      'rentVoiceTooltip': 'बोलकर खोजें (Hindi Voice Search)',
      'rentEmptyTitle': 'No rentals matching your criteria',
      'rentEmptyHint': 'Be the first landlord to post in this location!',
      'rentPostHome': 'Post Rental Home',
      'rentPerMonth': '{r} / mo',
      'rentStandardArea': 'Standard Area',
      'rentPropertyFallback': 'Rental Property',
      'rentLocationFallback': 'Gorakhpur, UP',
      'rentCallOwner': 'Call Owner',
      'rentPostSheetTitle': 'Post Rental Home (किराया का घर)',
      'rentPostSheetSubtitle':
          'Free 2-minute landlord posting. Connect directly with tenants.',
      'rentFieldTitleLabel': 'Property / Building Title *',
      'rentFieldTitleHint': 'e.g. 2 BHK Ground Floor House',
      'rentFieldPhoneLabel': 'Owner Phone Number *',
      'rentFieldPhoneHint': '10-digit Mobile',
      'rentFieldRentLabel': 'Monthly Rent (₹) *',
      'rentFieldLocationLabel': 'Location / Landmark in Gorakhpur *',
      'rentFieldLocationHint': 'e.g. Taramandal, Near Nauhar Lake',
      'rentFieldTypeLabel': 'Type',
      'rentFieldFeaturesLabel': 'Key Features / Restrictions',
      'rentFieldFeaturesHint':
          'e.g. For family only, 24h water, parking included',
      'rentPublishCta': 'Publish Rental Listing (तुरंत पोस्ट करें)',
      'rentValidationFields':
          'Please enter property name, 10-digit phone and rent.',
      'rentValidationRent': 'Please enter a valid monthly rent amount.',
      'rentSubmitted':
          'Listing submitted! Our team will review it before it goes live.',
      'rentNotSaved': 'Listing was not saved. Please try again.',
      'rentPublishFailed': 'Failed to publish listing: {e}',
      'resellTitle': 'Resell Properties',
      'resellRefreshTooltip': 'Refresh properties',
      'resellLoadFailed': 'Failed to load properties',
      'resellLoadError': 'Error loading properties: {e}',
      'resellEmptyTitle': 'No Resell Properties Yet',
      'resellEmptyHint': 'Be the first to list your property for resale!',
      'resellFeaturedBadge': 'FEATURED',
      'areaSqft': '{a} sqft',
      'svcSubtitle':
          'Find verified real estate professionals and services near you',
      'svcSearchHint': 'Search for agents, lawyers, designers, contractors...',
      'svcCategoriesTitle': 'Categories ({n})',
      'svcFeaturedProviders': 'Featured Providers',
      'svcJobsTitle': 'Jobs in Real Estate',
      'svcNoCategories': 'No categories available',
      'svcProvidersCount': '{n} providers',
      'svcProviderSingular': '1 provider',
      'svcNoReviewsYet': 'No reviews yet',
      'svcNoFeatured': 'No featured providers yet',
      'svcReviewCount': '⭐ {r} ({n} reviews)',
      'svcNoJobs': 'No jobs available yet',
      'svcViewAllJobsSnack': 'View all jobs on our careers page',
      'svcViewAllJobs': 'View All Jobs',
      'svcListServiceTitle': 'List Your Service',
      'svcListServiceSubtitle':
          'Get discovered by thousands of property seekers',
      'svcListNow': 'List Now',
      'svcListBusinessSnack': 'List your business by contacting 9277121112',
      'svcNegotiable': 'Negotiable',
      'svcUpToSalary': 'Up to ₹{v}K/mo',
      'pubVerifyTitle': 'Document Verification',
      'pubVerifyServiceError':
          'Verification service error ({code}). Try again.',
      'pubVerifyUnreachable':
          'Unable to reach the verification service. Check your connection.',
      'pubVerifyReference': 'Reference',
      'pubVerifyDocumentVerified': 'Document Verified',
      'pubVerifyTypeVerified': '{label} Verified',
      'pubVerifyAuthentic': 'APS Dream Home — authentic document',
      'pubVerifyReferenceId': 'Reference ID: {ref}',
      'pubVerifyNotVerified': 'Not Verified',
      'pubVerifyNotFound':
          'This document was not found in APS Dream Home records.',
      'pubVerifyRef': 'Ref: {ref}',
      'pubVerifyGenuineHint':
          'If this is genuine, contact your APS Dream Home associate or the office.',
      'pubVerifyServiceUnavailable': 'Service Unavailable',
      'qrScanTitle': 'Scan QR Code',
      'qrTorch': 'Torch',
      'qrSwitchCamera': 'Switch camera',
      'qrPointCamera':
          'Point the camera at an APS property or referral QR code',
      'qrCameraPermission':
          'Camera permission is needed to scan QR codes. Please allow camera access in your device settings, then try again.',
      'qrCameraStartError':
          'Could not start the camera ({error}). Please try again.',
      'qrTryAgain': 'Try Again',
      'qrReferralTitle': 'Referral Code',
      'qrReferralBody':
          'This QR code carries a referral code. The registration page does not prefill it automatically — copy the code and enter it while registering.',
      'qrCopyCode': 'Copy Code',
      'qrOpenRegistration': 'Open Registration',
      'qrScannedCode': 'Scanned Code',
      'qrExternalLink':
          'This is an external link. It was not opened automatically — copy it to open it yourself.',
      'qrOpenAsProperty': 'Open as Property',
      'waTemplatesTitle': 'WhatsApp Templates',
      'waTemplatesSubtitle':
          'Pre-approved message templates for automated communication',
      'waTemplateFallback': 'Template',
      'waUsesCount': '{n} uses',
      'waPreview': 'Preview',
      'waNoTemplates': 'No WhatsApp Templates',
      'waApprovedWillAppear': 'Approved templates will appear here',
      'waApprovedBadge': 'APPROVED',
      'waVariablesUsed': 'Variables Used',
      'waNoBodyToCopy': 'This template has no message body to copy',
      'waTemplateCopied': 'Template copied to clipboard',
      'legalServicesTitle': 'Legal Services',
      'legalServicesSubtitle':
          'Expert legal assistance for all your property needs',
      'legalDueDiligenceTitle': 'Property Due Diligence',
      'legalDueDiligenceDesc':
          'Comprehensive legal verification of property titles, ownership history, encumbrances, and regulatory compliance before purchase.',
      'legalSaleDeedTitle': 'Sale Deed Drafting & Registration',
      'legalSaleDeedDesc':
          'End-to-end drafting, review, and registration of sale deeds, conveyance deeds, and transfer documents with stamp duty calculation.',
      'legalReraComplianceTitle': 'RERA Compliance & Filing',
      'legalReraComplianceDesc':
          'Registration of projects under RERA, quarterly compliance filings, and dispute resolution representation before RERA authorities.',
      'legalMutationTitle': 'Property Mutation & Transfer',
      'legalMutationDesc':
          'Legal assistance for mutation of property records, transfer of ownership in revenue records, and updating municipal records.',
      'legalLeaseTitle': 'Lease & Rental Agreements',
      'legalLeaseDesc':
          'Drafting and registration of residential and commercial lease agreements, leave & license agreements, and rent review clauses.',
      'legalHomeLoanTitle': 'Home Loan Documentation',
      'legalHomeLoanDesc':
          'Legal verification for home loans, mortgage deed preparation, and coordination with banks for smooth loan disbursement.',
      'legalDisputeTitle': 'Property Dispute Resolution',
      'legalDisputeDesc':
          'Legal representation in property disputes including title disputes, boundary disputes, eviction proceedings, and partition suits.',
      'legalBuilderBuyerTitle': 'Builder-Buyer Agreements',
      'legalBuilderBuyerDesc':
          'Review and negotiation of builder-buyer agreements, allotment letters, and possession certificates with buyer protection clauses.',
      'legalEStampingTitle': 'E-Stamping & E-Registration',
      'legalEStampingDesc':
          'Digital stamping and online registration services through government portals for faster, paperless property transactions.',
      'legalNoticesTitle': 'Legal Notices & Documentation',
      'legalNoticesDesc':
          'Drafting and serving legal notices for possession, eviction, breach of contract, and other property-related matters.',
      'settingsTitle': 'Settings',
      'settingsGuest': 'Guest',
      'settingsAccount': 'Account',
      'settingsChangePassword': 'Change Password',
      'settingsChangePasswordHint': 'Update your account password',
      'settingsPushHint': 'Receive push alerts on this device',
      'settingsEmailNotifications': 'Email Notifications',
      'settingsEmailHint': 'Receive updates via email',
      'settingsSmsNotifications': 'SMS Notifications',
      'settingsSmsHint': 'Receive alerts via SMS',
      'settingsPerType': 'Per-type Preferences',
      'settingsPerTypeHint':
          'Fine-tune channels per alert type (bookings, receipts, registry…)',
      'settingsAppearance': 'Appearance',
      'settingsLanguage': 'Language',
      'settingsLanguageSubtitle': '{lang} — interface language',
      'settingsDarkMode': 'Dark Mode',
      'settingsDarkModeHint': 'Coming soon — light theme only for now',
      'settingsLanguageNotTranslated':
          'This language is not translated yet. Hindi (Phase 1) and English are available.',
      'settingsLabelSoon': '{label} · Soon',
      'settingsPrivacySecurity': 'Privacy & Security',
      'settingsTwoFactorSubtitle':
          'Set up from the web portal (My Account → Two-Factor)',
      'settingsTwoFactorSnack':
          'Two-factor authentication can be set up from the web portal (My Account → Two-Factor). Mobile setup is not supported yet.',
      'settingsBiometricLogin': 'Biometric Login',
      'settingsBiometricHint': 'Unlock sign-in with fingerprint or face',
      'settingsBiometricRememberFirst':
          'Sign in once with Remember me first — biometric unlock needs saved credentials.',
      'settingsAppLock': 'App Lock',
      'settingsAppLockHint':
          'Require fingerprint, face or device PIN when the app opens',
      'settingsNoBiometricPin':
          'No biometric or device PIN is set up on this device.',
      'settingsClearCache': 'Clear Cache',
      'settingsClearCacheHint': 'Free up storage space',
      'settingsClearCacheConfirm': 'This will clear all cached data. Continue?',
      'settingsCacheCleared': 'Cache cleared successfully',
      'settingsClearNotifHistory': 'Clear Notification History',
      'settingsClearNotifHint':
          'Removes saved push notifications from this device',
      'settingsClearNotifConfirm':
          'Removes the saved push notifications from this device. Server notifications stay in your account. Continue?',
      'settingsNotifHistoryCleared': 'Notification history cleared',
      'settingsRetryUploads': 'Retry Pending Uploads',
      'settingsRetryUploadsHint': 'Offline forms waiting to sync',
      'settingsRetryUploadsResult': '{n} failed item(s) requeued · {msg}',
      'settingsPrivacyConsent': 'Privacy & Consent (DPDP)',
      'settingsMarketingMessages': 'Marketing Messages',
      'settingsMarketingHint': 'Offers and updates on WhatsApp, SMS or email',
      'settingsMarketingGranted': 'Marketing consent granted',
      'settingsMarketingWithdrawn': 'Marketing consent withdrawn',
      'settingsConsentSaveFailed': 'Could not save consent. Please try again.',
      'settingsDownloadData': 'Download My Data',
      'settingsDownloadDataHint':
          'JSON export of your profile, bookings and consent history',
      'settingsExportSubject': 'My APS Dream Home data',
      'settingsExportFailed': 'Could not export your data. Please try again.',
      'settingsRequestDeletion': 'Request Account Deletion',
      'settingsRequestDeletionConfirm':
          'Your data will be anonymized after a 30-day grace period. You can cancel the request any time during that period. Continue?',
      'settingsRequestAction': 'Request',
      'settingsRequestRecorded': 'Request recorded',
      'settingsRequestFailed':
          'Could not record the request. Please try again.',
      'settingsCancelDeletionFailed':
          'Could not cancel the request. Please try again.',
      'settingsDeletionGrace': '30-day grace period, cancelable',
      'settingsCancelDeletion': 'Cancel Deletion Request',
      'settingsDeletionScheduledFor': 'Scheduled for {d}',
      'settingsDeletionUnderReview': 'Under review by our team',
      'settingsDeleteAccount': 'Delete Account',
      'settingsDeleteAccountHint': 'Permanently remove your account and data',
      'settingsDeleteAccountExplain':
          'This deactivates your account and anonymizes your name and email. Financial and KYC records are retained as required by law. This cannot be undone.',
      'settingsCurrentPassword': 'Current password',
      'settingsTypeDeleteConfirm': 'Type DELETE to confirm',
      'settingsPasswordRequired': 'Password is required',
      'settingsDeleteFailed':
          'Could not delete account. Check your password and try again.',
      'settingsContactUsAt': 'Contact us at +91 {p}',
      'settingsReportBug': 'Report a Bug',
      'settingsReportBugHint': 'Send us a detailed report',
      'settingsAppVersion': 'App Version',
      'settingsCompanyTagline': 'Real Estate & Colony Development',
      'settingsHeadOfficeCity': 'Gorakhpur, Uttar Pradesh',
      'settingsDangerZone': 'Danger Zone',
      'settingsSaveNotifServerFailed':
          'Could not save notification preferences on server',
      'settingsSaveNotifLocalOnly':
          'Notification preferences saved locally only (server unreachable)',
      'settingsBugReportSubject': 'Bug Report - APS Dream Home App',

      // Tools - shared
      'propertyDetailsLabel': 'Property Details',

      // Tools - Capital Gains calculator
      'cgTitle': 'Capital Gains Calculator',
      'cgHeaderTitle': 'Capital Gains Tax',
      'cgHeaderSubtitle': 'Estimate tax on property sale profits',
      'cgEnterPrices': 'Enter sale & purchase prices',
      'cgHoldingPeriod': 'Holding Period',
      'cgShortTerm': 'Short-term',
      'cgLongTerm': 'Long-term',
      'cgShortTermHint': 'Held ≤ 24 months: taxed at slab rate (up to 30%)',
      'cgLongTermHint':
          'Held > 24 months: 20% with indexation or 12.5% without',
      'cgIndexation': 'Indexation',
      'cgWithIndexation': 'With Indexation',
      'cgWithoutIndexation': 'Without Indexation',
      'cgWithShort': 'With',
      'cgWithoutShort': 'Without',
      'cgIndexationHint': 'With indexation = 20% tax. Without = 12.5% flat.',
      'cgSalePriceLabel': 'Sale Price (₹)',
      'cgPurchasePriceLabel': 'Purchase Price (₹)',
      'cgImprovementCostLabel': 'Improvement Cost (₹)',
      'cgPurchaseYear': 'Purchase Year',
      'cgSaleYear': 'Sale Year',
      'cgCalculateTax': 'Calculate Tax',
      'cgTaxSummary': 'Tax Summary',
      'cgCapitalGain': 'Capital Gain',
      'cgTaxLiability': 'Tax Liability',
      'cgEffectiveRate': 'Effective Rate',
      'cgNetProceeds': 'Net Proceeds',
      'cgShareText':
          'Capital Gains Tax Calculation\nHolding Period: {hp}\nCapital Gain: ₹{gain}\nTax Liability: ₹{tax}\nNet Proceeds: ₹{net}',

      // Tools - EMI calculator
      'emiCalcTitle': 'EMI Calculator',
      'emiCalcHeaderTitle': 'Plot EMI Calculator',
      'emiCalcHeaderSubtitle':
          'Calculate your monthly EMI for plot purchase with top banks',
      'emiCalcSelectBank': 'Select Bank',
      'emiCalcCustom': 'Custom',
      'emiCalcRatesDisclaimer':
          'Indicative rates for estimation only — confirm the current rate with your bank before applying.',
      'emiCalcPlotPrice': 'Plot Price ({s})',
      'emiCalcDownPayment': 'Down Payment ({s})',
      'emiCalcMinDownPayment': 'Min 20% recommended',
      'emiCalcInterestRate': 'Interest Rate (%)',
      'emiCalcLoanAmount': 'Loan Amount:',
      'emiCalcLoanTenure': 'Loan Tenure',
      'emiCalcTenureYears': '{n} Years',
      'emiCalcMonthlyEmi': 'Monthly EMI',
      'emiCalcPerMonth': 'per month',
      'emiCalcPrincipal': 'Principal',
      'emiCalcInterest': 'Interest',
      'emiCalcTotalPayment': 'Total Payment',
      'emiCalcViewAmortization': 'View Amortization Schedule',
      'emiCalcCompareBanks': 'Compare Banks',
      'emiCalcPerAnnum': '{r}% p.a.',
      'emiCalcPerMonthAmount': '{amt}/mo',
      'emiCalcApplyHomeLoan': 'Apply for Home Loan',
      'emiCalcBankLine': 'Bank: {bank}',
      'emiCalcLoanAmountLine': 'Loan Amount: {amt}',
      'emiCalcEmiLine': 'EMI: {amt}/month',
      'emiCalcTenureLine': 'Tenure: {n} years',
      'emiCalcDocumentsNeeded':
          'Documents needed: Aadhar, PAN, Income Proof, Bank Statements',
      'emiCalcSubmitApplication': 'Submit Application',
      'emiCalcApplicationSubmitted':
          'Loan application submitted! We will contact you soon.',
      'emiCalcAmortizationTitle': 'Amortization Schedule (First 12 Months)',
      'emiCalcMonth': 'Month',
      'emiCalcEmi': 'EMI',
      'emiCalcBalance': 'Balance',

      // Tools - GST calculator
      'gstCalcTitle': 'GST Calculator',
      'gstCalcHeaderSubtitle': 'Calculate GST on property transactions',
      'gstCalcEnterValue': 'Enter property value',
      'gstCalcPropertyValue': 'Property Value',
      'gstCalcPropertyValueLabel': 'Property Value (₹)',
      'gstCalcPropertyType': 'Property Type',
      'gstCalcAffordable': 'Affordable',
      'gstCalcUnderConstruction': 'Under-construction',
      'gstCalcCommercial': 'Commercial',
      'gstCalcReadyToMove': 'Ready-to-move',
      'gstCalcItcOption': 'ITC Option',
      'gstCalcWithItc': 'With ITC',
      'gstCalcWithoutItc': 'Without ITC',
      'gstCalcAffordableInfo':
          'Affordable housing: 1% GST (with or without ITC)',
      'gstCalcUnderConstructionInfo':
          'Under-construction: 1% with ITC, 5% without ITC',
      'gstCalcCommercialInfo': 'Commercial property: 12% GST',
      'gstCalcReadyToMoveInfo':
          'Ready-to-move: 0% GST (no ITC applicable)',
      'gstCalcCalculate': 'Calculate GST',
      'gstCalcAmount': 'GST Amount',
      'gstCalcBaseValue': 'Base Value',
      'gstCalcTotalWithGst': 'Total with GST',
      'gstCalcShareText':
          'GST on Property\nProperty Type: {type}\nGST Rate: {rate}%\nGST Amount: ₹{amount}\nTotal: ₹{total}',

      // Tools - Plot converter
      'plotConvTitle': 'Plot Converter',
      'plotConvSubtitle':
          'Convert between Indian and metric land measurement units',
      'plotConvFrom': 'From',
      'plotConvTo': 'To',
      'plotConvSwap': 'Swap units',
      'plotConvEnterValue': 'Enter value',
      'plotConvRegion': 'Region',
      'plotConvRegionHint': 'Katha and Marla values vary by region',
      'plotConvQuickReference': 'Quick Reference',
      'plotUnitSquareFeet': 'Square Feet',
      'plotUnitSquareMeter': 'Square Meter',
      'plotUnitSquareYard': 'Square Yard (Gaj)',
      'plotUnitBigha': 'Bigha',
      'plotUnitKatha': 'Katha',
      'plotUnitDhur': 'Dhur',
      'plotUnitDecimal': 'Decimal',
      'plotUnitMarla': 'Marla',
      'plotUnitAcre': 'Acre',
      'plotUnitHectare': 'Hectare',
      'plotRegionUp': 'UP',
      'plotRegionBihar': 'Bihar',
      'plotRegionBengal': 'Bengal',
      'plotRefBighaUpLabel': '1 Bigha (UP/Bihar)',
      'plotRefBighaUpValue': '27,225 sq ft',
      'plotRefKathaUpLabel': '1 Katha (UP/Gorakhpur)',
      'plotRefKathaUpValue': '1,361.25 sq ft',
      'plotRefDhurLabel': '1 Dhur (Gorakhpur)',
      'plotRefDhurValue': '68.06 sq ft',
      'plotRefDecimalLabel': '1 Decimal',
      'plotRefDecimalValue': '435.6 sq ft',
      'plotRefGajLabel': '1 Gaj (Sq Yard)',
      'plotRefGajValue': '9 sq ft',
      'plotRefBighaLabel': '1 Bigha',
      'plotRefBighaValue': '20 Katha = 400 Dhur',
      'plotRefAcreLabel': '1 Acre',
      'plotRefAcreValue': '43,560 sq ft (100 Decimals)',
      'plotRefHectareLabel': '1 Hectare',
      'plotRefHectareValue': '1,07,639 sq ft (2.47 Acre)',
      'plotRefMarlaLabel': '1 Marla',
      'plotRefMarlaValue': '272.25 sq ft',

      // Tools - Rental yield calculator
      'rentalYieldTitle': 'Rental Yield Calculator',
      'rentalYieldHeader': 'Rental Yield',
      'rentalYieldSubtitle': 'Calculate ROI on rental property',
      'rentalYieldEnterValues': 'Enter property value and monthly rent',
      'rentalYieldPropertyValue': 'Property Value (₹)',
      'rentalYieldMonthlyRent': 'Monthly Rent (₹)',
      'rentalYieldExpenses': 'Expenses (% of rent)',
      'rentalYieldAnnualMaintenance': 'Annual Maintenance (₹)',
      'rentalYieldCalculate': 'Calculate Yield',
      'rentalYieldAnalysis': 'Yield Analysis',
      'rentalYieldAnnualRent': 'Annual Rent',
      'rentalYieldAnnualExpenses': 'Annual Expenses',
      'rentalYieldNetIncome': 'Net Income',
      'rentalYieldGross': 'Gross Yield',
      'rentalYieldNet': 'Net Yield',
      'rentalYieldRating': 'Yield Rating',
      'rentalYieldExcellent': 'Excellent Yield',
      'rentalYieldGood': 'Good Yield',
      'rentalYieldBelowAverage': 'Below Average Yield',
      // Tools - Home loan eligibility
      'hleAppBarTitle': 'Home Loan Eligibility',
      'hleTitle': 'Home Loan Eligibility Calculator',
      'hleSubtitle': 'Know how much loan you qualify for based on your income',
      'hleCheckEligibility': 'Check Eligibility',
      'hleSelectBank': 'Select Bank',
      'hleCustom': 'Custom',
      'hleMonthlyIncome': 'Monthly Net Income',
      'hlePerMonth': '/month',
      'hleExistingEmi': 'Existing EMI (if any)',
      'hleInterestRate': 'Interest Rate (% p.a.)',
      'hleLoanTenure': 'Loan Tenure',
      'hleYearsShort': '{n} yrs',
      'hleMaxEligibility': 'Maximum Loan Eligibility',
      'hleMaxEmi': 'Max EMI',
      'hleRate': 'Rate',
      'hleIncludesExistingEmi': 'Includes existing EMI of \u20b9{amt}',
      'hleSuggestedLoan': 'Suggested Loan Amount',
      'hleSuggestedEmi': 'EMI: \u20b9{amt}/mo',
      'hleAffordabilityTitle': 'Affordability Analysis',
      'hleIncomeTowardEmi': '{n}% of income goes toward EMI',
      'hleAdviceHigh': '\u26a0\ufe0f Consider a lower loan amount or longer tenure',
      'hleAdviceModerate': '\ud83d\udccb Moderate — within acceptable range',
      'hleAdviceHealthy': '\u2705 Healthy — well within your repayment capacity',

      // Tools - Investment calculator
      'invCalcTitle': 'Investment Calculator',
      'invCalcHeader': 'Investment Calculator',
      'invCalcSubtitle': 'Calculate property investment returns including EMI, ROI, break-even analysis',
      'invCalcPropertyPrice': 'Property Price (\u20b9)',
      'invCalcDownPayment': 'Down Payment',
      'invCalcLoanTerm': 'Loan Term',
      'invCalcYearsSuffix': ' years',
      'invCalcInterestRate': 'Interest Rate',
      'invCalcPerAnnumSuffix': '% p.a.',
      'invCalcExpectedRent': 'Expected Monthly Rent (\u20b9)',
      'invCalcAppreciationRate': 'Appreciation Rate',
      'invCalcSummary': 'Investment Summary',
      'invCalcMonthlyEmi': 'Monthly EMI',
      'invCalcDownPaymentLabel': 'Down Payment',
      'invCalcLoanAmount': 'Loan Amount',
      'invCalcTotalInterest': 'Total Interest',
      'invCalcTotalCost': 'Total Cost',
      'invCalcRoiAnalysis': 'ROI Analysis',
      'invCalc5YearRoi': '5-Year ROI',
      'invCalc10YearRoi': '10-Year ROI',
      'invCalcGrossYield': 'Gross Yield',
      'invCalcNetYield': 'Net Yield',
      'invCalcPropertyValue10Yr': 'Property Value in 10 Years',
      'invCalcAnnualRentIncome': 'Annual Rent Income',
      'invCalcBreakEven': 'Break-Even Analysis',
      'invCalcBreakEvenYears': '{n} Years',
      'invCalcBreakEvenHint': 'Time to recover down payment via rent',
      'invCalcAddRentHint': 'Add monthly rent to calculate break-even',
      'invCalcNan': 'N/A',
      'invCalcMonthlyRent': 'Monthly Rent',
      'invCalcAnnualRent': 'Annual Rent',

      // Tools - Property appreciation
      'propApprTitle': 'Property Appreciation',
      'propApprHeading': 'Property Appreciation Calculator',
      'propApprSubtitle': 'Future me aapki property kitni banegi dekho',
      'propApprCurrentValue': 'Current Value (\u20b9)',
      'propApprRate': 'Appreciation Rate',
      'propApprYears': 'Years',
      'propApprYearsValue': '{n} yrs',
      'propApprRentYield': 'Rent Yield % (optional)',
      'propApprFutureValue': 'Future Value',
      'propApprTotalGain': 'Total Gain',
      'propApprRentIncomeTotal': 'Rent Income Total',
      'propApprRentSummary': '{years} years @ {rate}%',
      'propApprDisclaimer': 'Future = Current × (1+rate)^years. Illustration only — assumes a constant rate you set above; actual market movement varies and past trends do not guarantee future returns.',

      // Tools - Property tax
      'propTaxTitle': 'Property Tax Calculator',
      'propTaxHeader': 'Property Tax',
      'propTaxSubtitle': 'Calculate annual property tax based on area and location',
      'propTaxPropertyValue': 'Property Value',
      'propTaxPropertyValueLabel': 'Property Value (\u20b9)',
      'propTaxBuiltUpArea': 'Built-up Area (sq ft)',
      'propTaxAreaLabel': 'Area in sq ft',
      'propTaxAreaHint': 'Built-up area',
      'propTaxState': 'State',
      'propTaxPropertyType': 'Property Type',
      'propTaxCity': 'City',
      'propTaxZone': 'Zone',
      'propTaxCalculateTax': 'Calculate Tax',
      'propTaxAnnualPropertyTax': 'Annual Property Tax',
      'propTaxRate': 'Rate: \u20b9{rate}/sqft | Base: \u20b9{base}',
      'propTaxRebate': 'Early payment rebate: -\u20b9{amt}',
      'propTaxPenalty': 'Late payment penalty: +\u20b9{amt}',
      'propTaxEnterValue': 'Enter property value',
      'propTaxEnterArea': 'Enter the built-up area in sq ft',
      'propTaxCalcFailed': 'Calculation failed. Please try again.',
      'propTaxConnectionError': 'Could not calculate right now. Please check your connection and try again.',

      // Tools - Stamp duty
      'sdTitle': 'Stamp Duty Calculator',
      'sdHeader': 'Stamp Duty Calculator',
      'sdSubtitle': 'Calculate stamp duty, registration fee and total cost for your property',
      'sdPropertyValue': 'Property Value',
      'sdState': 'State',
      'sdPropertyType': 'Property Type',
      'sdBuyerType': 'Buyer Type',
      'sdCalculate': 'Calculate',
      'sdBreakdown': 'Breakdown',
      'sdPropertyValueLine': 'Property Value: \u20b9{amt}',
      'sdStampDutyLine': 'Stamp Duty ({rate}%)',
      'sdRegistrationFeeLine': 'Registration Fee ({rate}%)',
      'sdSurcharge': 'Surcharge',
      'sdCess': 'Cess',
      'sdTotalCost': 'Total Cost',
      'sdShare': 'Share',
      'sdEnterValidValue': 'Please enter a valid property value',
      'sdCalcError': 'Could not calculate right now. Please check your connection and try again.',
      'rvbTitle': 'Rent vs Buy',
      'rvbHeader': 'Rent vs Buy',
      'rvbSubtitle': 'Which option is better for you?',
      'rvbFinancialDetails': 'Financial Details',
      'rvbPropertyPrice': 'Property Price (₹)',
      'rvbMonthlyRent': 'Monthly Rent (₹)',
      'rvbDownPayment': 'Down Payment (₹)',
      'rvbLoanInterestRate': 'Loan Interest Rate (%)',
      'rvbMonthlyMaintenance': 'Monthly Maintenance (₹)',
      'rvbTenureYears': 'Tenure (years)',
      'rvbRentGrowth': 'Rent Growth (% p.a.)',
      'rvbPropertyAppreciation': 'Property Appreciation (% p.a.)',
      'rvbCompare': 'Compare',
      'rvbBuyingBetter': 'Buying is Better',
      'rvbRentingBetter': 'Renting is Better',
      'rvbBuyingBetterDesc': 'Over {n} years, buying builds more wealth',
      'rvbRentingBetterDesc': 'Over {n} years, renting costs less',
      'rvbTotalRentPaid': 'Total Rent Paid',
      'rvbFuturePropertyValue': 'Property Future Value',
      'rvbTotalBuyingCost': 'Total Buying Cost',
      'rvbNetWealthRent': 'Net Wealth (Rent)',
      'rvbNetWealthBuy': 'Net Wealth (Buy)',
      'rvbEnterPriceRent': 'Enter property price and monthly rent',
      'rvbShareText': 'Rent vs Buy Analysis\nTenure: {years} years\nRent Total: ₹{rent}\nFuture Value: ₹{future}\nBuy Net Wealth: ₹{buy}\nRent Net Wealth: ₹{rentWealth}',
      'sipReTitle': 'SIP vs Real Estate',
      'sipReHeader': 'SIP vs Real Estate',
      'sipReSubtitle': 'Compare investment returns over time',
      'sipReInvestmentDetails': 'Investment Details',
      'sipReMonthlySip': 'Monthly SIP Amount (₹)',
      'sipReLumpsum': 'Lumpsum for Property (₹)',
      'sipReTenureYears': 'Tenure (years)',
      'sipReSipReturn': 'SIP Return (% p.a.)',
      'sipRePropertyAppreciation': 'Property Appreciation (% p.a.)',
      'sipReCompareReturns': 'Compare Returns',
      'sipReSipWins': 'SIP Wins!',
      'sipReRealEstateWins': 'Real Estate Wins!',
      'sipReSipWinsDesc': 'Over {n} years, SIP returns more',
      'sipReRealEstateWinsDesc': 'Over {n} years, property appreciates more',
      'sipReSipInvestment': 'SIP Investment',
      'sipReRealEstateInvestment': 'Real Estate Investment',
      'sipReTotalInvested': 'Total Invested',
      'sipReFinalValue': 'Final Value',
      'sipReTotalGain': 'Total Gain',
      'sipReInitialInvestment': 'Initial Investment',
      'sipReEnterAmount': 'Enter investment amount',
      'sipReShareText': 'SIP vs Real Estate Comparison\nTenure: {years} years\nSIP Final: ₹{sip}\nProperty Final: ₹{property}',
      'ccTitle': 'Construction Cost Estimator',
      'ccHeader': 'Construction Cost',
      'ccSubtitle': 'Estimate building costs for your plot',
      'ccBuildingDetails': 'Building Details',
      'ccBuiltUpArea': 'Built-up Area (sq ft)',
      'ccFloors': 'Number of Floors',
      'ccFinishLevel': 'Finish Level',
      'ccLocation': 'Location',
      'ccEstimateCost': 'Estimate Cost',
      'ccCostBreakdown': 'Cost Breakdown',
      'ccTotalCost': 'Total Cost',
      'ccPerSqft': 'Per SqFt',
      'ccMaterial': 'Material (50%)',
      'ccLabor': 'Labor (40%)',
      'ccMisc': 'Misc (10%)',
      'ccEnterValidArea': 'Enter a valid area',
      'ccDisclaimer': 'Indicative rates for planning only - actual contractor quotes vary by material, design and locality.',
      'ccShareText': 'Construction Cost Estimate\nArea: {area} sqft\nFinish: {finish}\nTotal Cost: ₹{total}\nPer SqFt: ₹{perSqft}',
      'ccFinish_Basic': 'Basic',
      'ccFinish_Standard': 'Standard',
      'ccFinish_Premium': 'Premium',
      'ccFinish_Luxury': 'Luxury',
      'ccLocation_City': 'City',
      'ccLocation_Suburb': 'Suburb',
      'ccLocation_Rural': 'Rural',
      'tpTitle': 'Title Protection',
      'tpHeader': 'Title Protection',
      'tpSubtitle': 'Protect your property from legal disputes and title defects',
      'tpWhatIs': 'What is Title Protection?',
      'tpWhatIsBody': 'Title Protection insurance safeguards property buyers and owners against financial loss due to defects in the property title. It covers legal costs to defend against title claims and compensates for loss of property value if the title is found invalid.',
      'tpNote': 'All APS Dream Home properties come with documented title review by our legal desk. Optional title protection insurance offers additional peace of mind.',
      'tpCoversTitle': 'What Title Insurance Typically Covers',
      'tpCover1': 'Forgery or fraud in previous transactions',
      'tpCover2': 'Undisclosed heirs claiming ownership',
      'tpCover3': 'Errors in public records or surveys',
      'tpCover4': 'Improperly recorded documents',
      'tpCover5': 'Missing signatures on earlier deeds',
      'tpCover6': 'Legal defense costs for covered claims',
      'tpNotCovered': 'Not Covered',
      'tpNot1': 'Title defects you created or knew about',
      'tpNot2': 'Environmental protection laws',
      'tpNot3': 'Eminent domain actions before policy date',
      'tpNot4': 'Zoning or building code violations',
      'tpPlansTitle': 'Before You Enrol: What to Confirm',
      'tpPlansBody': 'Title protection is arranged through insurers and our legal desk. Coverage amount, duration, exclusions and premium vary by insurer and property - confirm all of them in writing before enrolment. Indicative tiers usually structured as:',
      'tpPlanBasic': 'Basic checks',
      'tpPlanBasicSub': 'Document-level review',
      'tpPlanBasicF1': 'Title deed and chain-of-title review',
      'tpPlanBasicF2': 'Encumbrance certificate check',
      'tpPlanLegal': 'Legal review',
      'tpPlanLegalSub': 'Deeper legal scrutiny',
      'tpPlanLegalF1': 'Everything in Basic checks',
      'tpPlanLegalF2': 'Litigation and dispute search',
      'tpPlanLegalF3': 'Legal opinion before registry',
      'tpPlanFull': 'Full assistance',
      'tpPlanFullSub': 'End-to-end support',
      'tpPlanFullF1': 'Everything in Legal review',
      'tpPlanFullF2': 'Document custody and follow-up',
      'tpPlanFullF3': 'Assistance through registry',
      'tpFaqTitle': 'Frequently Asked Questions',
      'tpFaq1Q': 'Is title protection mandatory?',
      'tpFaq1A': 'No. RERA status is colony-wise - verify a specific colony at up-rera.in or ask our legal desk before booking.',
      'tpFaq2Q': 'How long does coverage last?',
      'tpFaq2A': 'Duration depends on the insurer and plan chosen. It is stated in your policy document - confirm it before enrolment.',
      'tpFaq3Q': 'Can I transfer the policy?',
      'tpFaq3A': "Transferability depends on the insurer's terms. Confirm with the insurer before enrolment.",
      'tpFaq4Q': 'When should I buy?',
      'tpFaq4A': 'Discuss options with our legal desk before registry. Premium and terms are confirmed in writing.',
      'pvTitle': 'Property Verification',
      'pvHeader': 'Property Verification',
      'pvSubtitle': 'How our legal team checks a property before listing',
      'pvHowItWorks': 'How It Works',
      'pvStep1Title': 'Owner Submits Documents',
      'pvStep1Desc': 'Title deed, tax receipts, encumbrance certificate, approved plan',
      'pvStep2Title': 'Legal Team Verifies',
      'pvStep2Desc': 'Our experts verify all documents against government records',
      'pvStep3Title': 'On-Site Inspection',
      'pvStep3Desc': 'Physical verification of property condition, boundaries, construction',
      'pvStep4Title': 'Badge Awarded',
      'pvStep4Desc': 'Verified properties are marked on their listing page',
      'pvLevelsTitle': 'Verification Levels',
      'pvLevelsNote': 'Scope grows with each level. Fees for deeper checks are confirmed by our team before work begins.',
      'pvBasicTitle': 'Basic Verified',
      'pvBasicSub': 'Document verification & ownership check',
      'pvBasicF1': 'Title deed verified',
      'pvBasicF2': 'Owner identity confirmed',
      'pvBasicF3': 'No pending disputes',
      'pvBasicPrice': 'Free',
      'pvPremiumTitle': 'Premium Verified',
      'pvPremiumSub': 'Full legal + physical verification',
      'pvPremiumF1': 'All Basic features',
      'pvPremiumF2': 'On-site inspection',
      'pvPremiumF3': 'Measurement verification',
      'pvPremiumF4': 'Encumbrance check',
      'pvGoldTitle': 'Gold Verified',
      'pvGoldSub': 'Comprehensive due diligence + report',
      'pvGoldF1': 'All Premium features',
      'pvGoldF2': 'Title search report',
      'pvGoldF3': 'Approved plan check',
      'pvGoldF4': 'Tax compliance audit',
      'pvGoldF5': 'Neighborhood analysis',
      'pvPlatinumTitle': 'Platinum Verified',
      'pvPlatinumSub': 'Complete assurance + legal cover',
      'pvPlatinumF1': 'All Gold features',
      'pvPlatinumF2': 'Legal indemnity cover',
      'pvPlatinumF3': 'RERA compliance check',
      'pvPlatinumF4': 'Structural engineer report',
      'pvOnRequest': 'On request',
      'pvBenefitsTitle': 'Benefits',
      'pvBenefit1Title': 'Document Checks',
      'pvBenefit1Sub': 'Deed, identity and records verified before listing',
      'pvBenefit2Title': 'Case-by-Case Timelines',
      'pvBenefit2Sub': 'Turnaround depends on records and site checks',
      'pvBenefit3Title': 'Legal Protection',
      'pvBenefit3Sub': 'Indemnity cover available',
      'pvBenefit4Title': 'Clearer Resale',
      'pvBenefit4Sub': 'Verified documents make resale smoother',
      'pvFaqTitle': 'Frequently Asked Questions',
      'pvFaq1Q': 'What documents are needed?',
      'pvFaq1A': 'Title deed, sale deed, tax receipts, encumbrance certificate, approved building plan, and identity proof.',
      'pvFaq2Q': 'How long does verification take?',
      'pvFaq2A': 'Basic verification is completed within 24 hours. Premium and Gold take 2-3 working days. Platinum takes up to 5 working days.',
      'pvFaq3Q': 'Is verification mandatory?',
      'pvFaq3A': 'No, but verified properties get priority listing, a verified badge, and higher buyer trust, leading to faster sales at better prices.',
      'pvFaq4Q': 'What if verification fails?',
      'pvFaq4A': 'We provide a detailed report of issues found. You can address them and re-apply. If the property has serious legal issues, we recommend consulting a lawyer.',
      'qsTitle': 'Quick Send',
      'qsDisclaimer': 'This app does not send the message by itself. The text opens in your phone\'s SMS/WhatsApp app — you press Send there. This keeps your own number and stays within carrier/Play limits.',
      'qsPhoneLabel': 'Customer / Lead mobile',
      'qsMessageLabel': 'Message',
      'qsTemplates': 'Ready templates',
      'qsOpenSms': 'Open SMS app',
      'qsOpenWhatsApp': 'Open WhatsApp',
      'qsCopyMessage': 'Copy message',
      'qsCopied': 'Message copied',
      'qsInvalidPhone': 'Enter a valid 10-digit mobile number first',
      'qsNoSmsApp': 'No SMS app is available on this device',
      'qsNoWhatsApp': 'WhatsApp is not available',
      'qsSmsError': 'Could not open SMS app: {e}',
      'qsWhatsAppError': 'Could not open WhatsApp: {e}',
      'qsTemplateEmi': 'EMI reminder',
      'qsTemplateSiteVisit': 'Site visit',
      'qsTemplateFollowUp': 'Follow-up',
      'qsTemplatePayment': 'Payment received',
      'qsTplEmiBody': 'Namaste! Your EMI due date is approaching. Please check your passbook and pay on time. Thank you. - APS Dream Home',
      'qsTplSiteVisitBody': 'Namaste! A free site visit has been confirmed for you. We are available on Saturday/Sunday. What time works for you? - APS Dream Home',
      'qsTplFollowUpBody': 'Namaste! I wanted to follow up on your property inquiry. Can we talk today? - APS Dream Home',
      'qsTplPaymentBody': 'Thank you! Your payment has been received. The receipt is available in your passbook. - APS Dream Home',
      'reraTitle': 'RERA Lookup',
      'reraHeader': 'RERA Compliance Lookup',
      'reraSubtitle': 'Verify RERA registration status',
      'reraEnterNumber': 'Enter RERA Number',
      'reraHint': 'e.g. UPRERAPRJ12345',
      'reraSearchLabel': 'Search RERA number',
      'reraNoRecord': 'No Record Found',
      'reraNoRecordFor': 'No project found for "{q}". Verify the number and try again.',
      'reraStatus': 'Status',
      'reraBuilder': 'Builder',
      'reraApproved': 'Approved',
      'reraValidTill': 'Valid Till',
      'reraTotalArea': 'Total Area',
      'reraTotalUnits': 'Total Units',
      'reraAddress': 'Address',
      'reraOurProjects': 'Our Projects',
      'reraEnterPrompt': 'Enter a RERA number',
      'reraShareText': 'RERA Lookup Result\nProject: {project}\nRERA: {rera}\nStatus: {status}\nBuilder: {builder}',
      'nhDefaultTitle': 'Neighborhood',
      'nhHeader': 'Neighborhood Analysis',
      'nhAround': 'Everything around {name}',
      'nhWalkScore': 'Walk Score',
      'nhTransitScore': 'Transit Score',
      'nhLifestyle': 'Lifestyle',
      'nhFailedLoad': 'Failed to load landmarks',
      'nhRetry': 'Retry',
      'nhNearby': 'Nearby',
      'nhUnknown': 'Unknown',
      'nhEducation': 'Education',
      'nhHealthcare': 'Healthcare',
      'nhShoppingDining': 'Shopping & Dining',
      'nhTransport': 'Transport',
      'nhBanking': 'Banking & ATMs',
      'nhRecreation': 'Recreation',
      'nhSafety': 'Safety',
      'nhServices': 'Services',
      'newsTitle': 'News & Updates',
      'newsSubmitTooltip': 'Submit news',
      'newsPostFab': 'Post News',
      'newsSearchHint': 'Search news & updates...',
      'newsClearSearch': 'Clear search',
      'newsNoSearchResults': 'No results for your search',
      'newsNoNewsFound': 'No news found',
      'newsReadMore': 'Read more',
      'newsViewsCount': '{count} views',
      'newsSourceLabel': 'Source: {name}',
      'newsOriginalArticle': 'Read original article',
      'newsSubmitTitle': 'Submit news',
      'newsSubmitIntro': 'Your news will be published after admin review (it will go to draft for now).',
      'newsTitleFieldLabel': 'Title *',
      'newsCategoryFieldLabel': 'Category',
      'newsSummaryFieldLabel': 'Short summary',
      'newsContentFieldLabel': 'Full content *',
      'newsCancel': 'Cancel',
      'newsSubmitForReview': 'Submit for review',
      'newsTitleContentRequired': 'Title and content are required',
      'newsSubmitted': 'Submitted',
      'newsSubmitFailed': 'Submission failed',
      'newsSubmitFailedWithError': 'Submission failed: {err}',
      'newsTabNews': 'News',
      'newsTabCompany': 'Company',
      'newsTabRegulatory': 'Regulatory',
      'newsDefaultCategory': 'News',
      'newsCategoryMarketTrends': 'Market Trends',
      'newsCategoryCompany': 'Company',
      'newsCategoryRegulatory': 'Regulatory',
      'newsCategoryBuyerGuide': 'Buyer Guide',
      'newsCategoryLegal': 'Legal',
      'newsCategoryProject': 'Project',
      'newsCategoryPolicy': 'Policy',
      'newsMonthJan': 'Jan',
      'newsMonthFeb': 'Feb',
      'newsMonthMar': 'Mar',
      'newsMonthApr': 'Apr',
      'newsMonthMay': 'May',
      'newsMonthJun': 'Jun',
      'newsMonthJul': 'Jul',
      'newsMonthAug': 'Aug',
      'newsMonthSep': 'Sep',
      'newsMonthOct': 'Oct',
      'newsMonthNov': 'Nov',
      'newsMonthDec': 'Dec',
      'mapTitle': 'Colony Map',
      'mapShowMapView': 'Show Map View',
      'mapShowListView': 'Show List View',
      'mapFilter': 'Filter',
      'mapColonyLocations': 'Colony Locations',
      'mapNoCoordinates': 'No colony coordinates recorded yet\nTap list view for details',
      'mapColoniesOnMap': '{shown} of {total} colonies on map\nTap a pin for details',
      'mapViewDetails': 'View Details',
      'mapDirections': 'Directions',
      'mapPlotsCount': '{count} plots',
      'mapFilterColonies': 'Filter Colonies',
      'mapAllColonies': 'All Colonies',
      'mapActiveProjects': 'Active Projects',
      'mapUpcomingProjects': 'Upcoming Projects',
      'mapContactPrice': 'Contact',
      'svTitle': 'Book Site Visit',
      'svMyVisits': 'My Visits',
      'svConfirmingVisit': 'Confirming your visit...',
      'svFreeSiteVisit': 'Free Site Visit',
      'svExpertAgentSub': 'Visit any colony with our expert agent',
      'svFreePickup': 'Free Pickup',
      'svExpertAgent': 'Expert Agent',
      'svFlexibleTiming': 'Flexible Timing',
      'svYourDetails': 'Your Details',
      'svFullName': 'Full Name *',
      'svPhoneNumber': 'Phone Number *',
      'svEmailOptional': 'Email (optional)',
      'svNumGuests': 'Number of Guests:',
      'svDecreaseGuests': 'Decrease guests',
      'svIncreaseGuests': 'Increase guests',
      'svSelectColony': 'Select Colony to Visit *',
      'svNoColonies': 'No colonies available',
      'svSelectDateTime': 'Select Date & Time *',
      'svVisitDate': 'Visit Date',
      'svSelectDate': 'Select a date',
      'svAvailableSlots': 'Available Time Slots',
      'svNoSlots': 'No slots available for this date',
      'svSlotsLeft': '{n} left',
      'svNeedPickup': 'Need Pickup?',
      'svFreePickupNote': 'We offer free pickup service within city limits',
      'svPickupAddress': 'Pickup Address *',
      'svAdditionalNotes': 'Additional Notes',
      'svNotesHint': 'Any special requirements or questions...',
      'svVisitSummary': 'Visit Summary',
      'svColony': 'Colony',
      'svDate': 'Date',
      'svTime': 'Time',
      'svGuests': 'Guests',
      'svPersonOne': '{n} person',
      'svPersonMany': '{n} people',
      'svPickup': 'Pickup',
      'svYes': 'Yes',
      'svConfirmVisit': 'Confirm Site Visit',
      'svBookingConfirmed': 'Booking Confirmed!',
      'svBookingScheduled': 'Your site visit has been scheduled for {date} at {time}',
      'svVisitId': 'Visit ID: #{id}',
      'svDone': 'Done',
      'svViewMyVisits': 'View My Visits',
      'svFailedLoadColonies': 'Failed to load colonies: {err}',
      'svEnterName': 'Please enter your name',
      'svEnterValidPhone': 'Please enter valid 10-digit phone number',
      'svSelectColonyError': 'Please select a colony to visit',
      'svSelectDateError': 'Please select a date',
      'svSelectTimeError': 'Please select a time slot',
      'svEnterPickupAddress': 'Please enter pickup address',
      'svBookingFailed': 'Booking failed',
      'svBookingFailedWithError': 'Booking failed: {err}',
      'vtTitle': 'Virtual Tour',
      'vtLoading': 'Loading virtual tours...',
      'vtWalkthroughs': 'Colony Walkthroughs',
      'vtHeaderHasTours': 'Watch a colony tour online, or book a free site visit to experience it in person.',
      'vtHeaderNoTours': 'Video tours are coming soon. Meanwhile, book a free site visit to experience a colony in person.',
      'vtAllTours': 'All Tours',
      'vtNoWalkthroughs': 'No walkthroughs available right now. Please try again later.',
      'vtFeaturedTour': 'Featured Tour',
      'vtFeaturedColony': 'Featured Colony',
      'vtWatchTour': 'Watch Tour',
      'vtPlanVisit': 'Plan a Visit',
      'vtViews': 'views',
      'vtPlots': 'plots',
      'vtViewsCount': '{n} views',
      'vtPlotsCount': '{n} plots',
      'vtPlotsAvailable': '{n} plots available',
      'vtCouldNotOpen': 'Could not open the tour link. Please try again.',
      'vtOpenVirtualTour': 'Open Virtual Tour',
      'vtOrBookVisit': 'Or Book a Free Site Visit',
      'vtBookVisit': 'Book a Free Site Visit',
      'vtWalkthroughTitle': '{name} Walkthrough',
      'vtTourDesc': 'Virtual tour of {name}, {district}',
      'vtTourDescNoDistrict': 'Virtual tour of {name}',
      'vtExploreDesc': 'Explore {name}, {district} - book a free site visit',
      'vtExploreDescNoDistrict': 'Explore {name} - book a free site visit',
      'pvaTitle': 'Property Valuation AI',
      'pvaAnalyzing': 'AI Analyzing Market Data...',
      'pvaComparingSales': 'Comparing {n} recent sales\nFetching market trends...',
      'pvaAiValuation': 'AI Property Valuation',
      'pvaAiSubtitle': 'Get accurate price estimates using AI & market data',
      'pvaAccuracy': 'Accuracy',
      'pvaRealTime': 'Real-time',
      'pvaData': 'Data',
      'pvaLocal': 'Local',
      'pvaMarket': 'Market',
      'pvaPropertyDetails': 'Property Details',
      'pvaLoadingRates': 'Loading rates...',
      'pvaCity': 'City',
      'pvaPropertyType': 'Property Type',
      'pvaPlotArea': 'Plot Area (sqft) *',
      'pvaAreaHint': 'e.g., 1000',
      'pvaLocationType': 'Location Type',
      'pvaFrontRoadWidth': 'Front Road Width (ft)',
      'pvaFeet': '{n} feet',
      'pvaAddressLabel': 'Address / Nearby Landmark',
      'pvaAddressHint': 'e.g., Near Railway Station, Gorakhpur',
      'pvaPlotFeatures': 'Plot Features',
      'pvaCornerPlot': 'Corner Plot',
      'pvaCornerValue': '+10% value',
      'pvaParkFacing': 'Park Facing',
      'pvaParkValue': '+5% value',
      'pvaCalculate': 'Calculate Valuation',
      'pvaEstimatedValue': 'Estimated Value',
      'pvaConfidence': '{pct}% Confidence',
      'pvaEstimatedMarketValue': 'Estimated Market Value',
      'pvaExpectedRange': 'Expected Range: {min} - {max}',
      'pvaPricePerSqft': 'Price/sqft',
      'pvaArea': 'Area',
      'pvaTrend': 'Trend',
      'pvaTrendUp': 'Market trending UP by {pct}% in the last 6 months',
      'pvaTrendDown': 'Market trending DOWN by {pct}% in the last 6 months',
      'pvaRecentSalesNearby': 'Recent Sales Nearby',
      'pvaViewAll': 'View All',
      'pvaViewAllWeb': 'View all recent sales on the web portal',
      'pvaValuationTips': 'Valuation Tips',
      'pvaEnterArea': 'Please enter plot area',
      'pvaTypePlot': 'Plot',
      'pvaTypeHouse': 'House',
      'pvaTypeFlat': 'Flat',
      'pvaTypeShop': 'Shop',
      'pvaTypeFarmhouse': 'Farmhouse',
      'pvaLocUrban': 'Urban',
      'pvaLocSemiUrban': 'Semi-Urban',
      'pvaLocRural': 'Rural',
      'lcTitle': 'Live Chat',
      'lcSupportTeam': 'APS Support Team',
      'lcOffline': 'Offline',
      'lcTyping': 'typing...',
      'lcOnline': 'online',
      'lcChatEnded': 'Chat ended',
      'lcCouldNotStart': 'Could not start chat. Please try again.',
      'lcConnectionFailed': 'Connection failed. Please try again.',
      'lcStartConversation': 'Start the conversation',
      'lcTypeToStart': 'Type a message below to get started',
      'lcContinuePrevious': 'Continue previous chat',
      'lcChatWithSupport': 'Chat with APS Support',
      'lcAvailability': 'Our team typically replies within 5 minutes.\nAvailable 10 AM - 7 PM, Mon - Sat',
      'lcStartNewChat': 'Start New Chat',
      'lcCallInstead': 'Call Instead',
      'lcWhatsApp': 'WhatsApp',
      'lcFeatureInstant': 'Instant replies from our team',
      'lcFeaturePrivate': 'Your conversation is private',
      'lcFeatureExpert': 'Expert help with plots, pricing & bookings',
      'lcYou': 'You',
      'lcBotName': 'APS Bot',
      'lcAttachNotSupported': 'Attachments are not supported in live chat yet. Please raise a support ticket from Help for document-related queries.',
      'lcTypeMessage': 'Type a message',
      'lcChatEndedHint': 'Chat ended. Start a new chat for further assistance.',
      'whTitle': 'My Wallet',
      'whRecentTransactions': 'Recent Transactions',
      'whNoTransactions': 'No wallet transactions yet.',
      'whError': 'Error: {err}',
      'whRetry': 'Retry',
      'whAvailableBalance': 'Available Balance',
      'whTransaction': 'Transaction',
      'whLoadFailed': 'Wallet could not be loaded',
      'invTitle': 'Invest in Real Estate',
      'invGrowTitle': 'Grow Your Wealth',
      'invGrowDesc': 'Invest in documented real estate with clear title review and transparent pricing - registration details shared for the specific colony you choose.',
      'invStatEmi': 'EMI',
      'invStatEmiLabel': 'Flexible Plans',
      'invStatTitle': 'Title',
      'invStatTitleLabel': 'Review Before Sale',
      'invStatTransparent': 'Transparent',
      'invStatTransparentLabel': 'Pricing',
      'invOptionsTitle': 'Investment Options',
      'invOptPlotTitle': 'Plot Investment',
      'invOptPlotDesc': 'Buy land in developing colonies - appreciation depends on market conditions',
      'invOptConstructionTitle': 'Under-Construction',
      'invOptConstructionDesc': 'Book early in under-construction projects',
      'invOptRentalTitle': 'Rental Income',
      'invOptRentalDesc': 'Earn rental income from ready properties, subject to occupancy',
      'invOptCommercialTitle': 'Commercial',
      'invOptCommercialDesc': 'Invest in commercial spaces in developing areas',
      'invDisclaimer': 'Returns are not guaranteed and depend on market conditions, location and holding period. Please review colony documents and speak with our team before investing.',
      'invWhyTitle': 'Why Invest With Us',
      'invBullet1': 'Property registration assistance from booking to deed',
      'invBullet2': 'Pricing shown upfront on every listing',
      'invBullet3': 'Legal desk review support before purchase',
      'invBullet4': 'Flexible payment plans and easy financing',
      'invBullet5': 'Resale assistance through our associate network',
      'invBullet6': 'Investment advisor assistance on request',
      'invViewPlans': 'View Investment Plans',
      'invTalkAdvisor': 'Talk to Investment Advisor',
      'pdTitle': 'Privacy & Data',
      'pdRetry': 'Retry',
      'pdMarketingConsent': 'Marketing consent',
      'pdNotSetYet': 'Not set yet',
      'pdGranted': 'Granted',
      'pdWithdrawn': 'Withdrawn',
      'pdMarketingSaved': 'Marketing consent saved',
      'pdMarketingWithdrawn': 'Marketing consent withdrawn',
      'pdCouldNotSave': 'Could not save',
      'pdFailed': 'Failed: {err}',
      'pdExportTitle': 'Your data export',
      'pdCopy': 'Copy',
      'pdShare': 'Share',
      'pdExportCopied': 'Export copied',
      'pdExportShareSubject': 'APS Dream Home - My data export',
      'pdExportFailed': 'Export failed: {err}',
      'pdExportMyData': 'Export my data',
      'pdExportSubtitle': 'View/copy/share the data held about your account',
      'pdDeleteTitle': 'Request account deletion?',
      'pdDeleteRequestBody': 'This records a deletion request. For customer accounts there is a 30-day grace period before anonymization. Staff requests are reviewed by admin. You can cancel during the grace period.',
      'pdNotNow': 'Not now',
      'pdRequestDeletion': 'Request deletion',
      'pdRequestRecorded': 'Request recorded',
      'pdRequestFailed': 'Failed',
      'pdCancelDeletionTitle': 'Cancel deletion request?',
      'pdCancelDeletionBody': 'Your account deletion request will be cancelled.',
      'pdKeepRequest': 'Keep request',
      'pdCancelRequest': 'Cancel request',
      'pdDeletionCancelled': 'Deletion request cancelled',
      'pdAccountDeletion': 'Account deletion',
      'pdDeletionActive': 'Deletion request is active (scheduled: {scheduled}).',
      'pdDeletionActiveNoDate': 'Deletion request is active.',
      'pdDeletionInfo': 'You can request account deletion. This is a serious action.',
      'pdCancelDeletionRequest': 'Cancel deletion request',
      'pdRequestAccountDeletion': 'Request account deletion',
      'pdConsentHistory': 'Consent history',
      'pdConsentRecords': '{n} record(s)',
      'pdNoConsentHistory': 'No consent history yet',
      'pdOpenPrivacyPolicy': 'Open Privacy Policy',
      'appBrandName': 'APS Dream Home',
      'profileRegistryPayouts': 'Registry & Payouts',
      'profileSecuritySection': 'Security',
      'profileMyBookingsRegistry': 'My Bookings & Registry',
      'profileTrackAllotment': 'Track allotment to possession (7 stages)',
      'profileDemandLetters': 'Demand Letters',
      'profileDemandLettersSub': 'EMIs due, overdue + pay link & PDF',
      'profileEmiSchedule': 'EMI Schedule',
      'profileEmiScheduleSub': 'Installments, due dates & online payment',
      'profilePayoutBatches': 'Payout Batches',
      'profilePayoutBatchesSub': 'Commission batches & bank exports (staff)',
      'profileSiteWorkProgress': 'Site Work Progress',
      'profileSiteWorkProgressSub': 'Roads/Drainage/Electricity % + photo',
      'profileMaterialStock': 'Material Stock',
      'profileMaterialStockSub': 'Cement/Bricks/Steel + low-stock alert',
      'profileSiteVisits': 'Site Visits',
      'profileSiteVisitsSub': 'Executive dispatch & colony pin',
      'profileTwoFactor': 'Two-Factor Authentication',
      'profileTwoFactorSub': 'Extra security with authenticator app',
      'profilePrivacyData': 'Privacy & Data',
      'profilePrivacyDataSub': 'Consent, export and account deletion request',
      'profileBecomeAssociate': 'Become Associate Partner',
      'profileBecomeAssociateSub': '₹500 welcome bonus + commissions',
      'offersBookNow': 'BOOK',
      'teamLinkedIn': 'LinkedIn',
      'teamTwitterX': 'Twitter/X',
      'ragAiAssistantTitle': 'RAG AI Assistant',
      'ragTyping': 'Typing...',
      'ragAskHint': 'Ask about colonies, properties, pricing...',
      'arPlotPreviewTitle': 'AR Plot Preview',
      'arBrowseColonies': 'Browse Colonies',
      'ragGreeting': 'Hello! I am your APS Dream Home AI assistant. I can answer questions about our colonies, properties, pricing, and more based on our knowledge base. How can I help you?',
      'ragGreetingShort': 'Hello! I am your APS Dream Home AI assistant. How can I help you?',
      'ragClearChat': 'Clear chat',
      'ragNoResponse': 'No response received',
      'ragUnknownError': 'Unknown error',
      'ragError': 'Sorry, I encountered an error: {err}',
      'rentalYieldShareText':
          'Rental Yield Calculation\nProperty Value: ₹{pv}\nGross Yield: {gross}%\nNet Yield: {net}%',
    },
    'hi': {
      'navHome': 'होम',
      'navColonies': 'कॉलोनियाँ',
      'navPlots': 'प्लॉट',
      'navProperties': 'प्रॉपर्टी',
      'navProfile': 'प्रोफ़ाइल',
      'notifications': 'सूचनाएँ',
      'languageTitle': 'भाषा सेटिंग्स',
      'phaseOneNote':
          'हिंदी अभी ऐप के शेल (नेविगेशन और यह स्क्रीन) में है। बाकी स्क्रीन '
              'का अनुवाद चरणबद्ध तरीके से हो रहा है, इसलिए कुछ जगह अंग्रेज़ी दिखेगी।',
      'notificationsTitle': 'सूचनाएँ',
      'markAllRead': 'सभी पढ़ी हुई करें',
      'readAll': 'सभी पढ़ें',
      'allMarkedRead': 'सभी सूचनाएँ पढ़ी हुई हो गईं',
      'filterAll': 'सभी',
      'filterUnread': 'अनपढ़ी',
      'filterRead': 'पढ़ी हुई',
      'filterBookings': 'बुकिंग',
      'filterPayments': 'भुगतान',
      'filterSystem': 'सिस्टम',
      'allCaughtUp': 'सब पढ़ लिया!',
      'noNotifications': 'अभी कोई सूचना नहीं',
      'allReadHint': 'सारी सूचनाएँ पढ़ी जा चुकी हैं',
      'notificationsHint':
          'बुकिंग, भुगतान और अपडेट की सूचनाएँ यहाँ दिखेंगी।',
      'somethingWentWrong': 'कुछ गलत हो गया',
      'couldNotLoadNotifications':
          'सूचनाएँ लोड नहीं हो सकीं। कनेक्शन जाँचकर दोबारा कोशिश करें।',
      'couldNotLoadTryAgain': 'सूचनाएँ लोड नहीं हो सकीं। दोबारा कोशिश करें।',
      'retry': 'फिर कोशिश करें',
      'failedToRemoveItem': 'हटाने में विफल: {error}',
      'networkErrorWithDetails': 'नेटवर्क त्रुटि: {error}',
      'genericErrorWithDetails': 'त्रुटि: {error}',
      'couldNotLoadAttendanceHistory': 'उपस्थिति इतिहास लोड नहीं हो सका। कृपया फिर से कोशिश करें।',
      'confirmAction': 'पुष्टि करें',
      'saveDeclaration': 'घोषणा सहेजें',
      'saveTaxRegime': 'टैक्स रिजीम सहेजें',
      'pinnedLabel': 'पिन किया गया',
      'markAsRead': 'पढ़ा हुआ मार्क करें',
      'holidayCalendar': 'छुट्टी कैलेंडर',
      'halfDay': 'आधा दिन',
      'previousLabel': 'पिछला',
      'nextLabel': 'अगला',
      'compareProperties': 'प्रॉपर्टी तुलना',
      'addProperty': 'प्रॉपर्टी जोड़ें',
      'postProperty': 'प्रॉपर्टी पोस्ट करें',
      'earnMoreByPostingProperties': 'प्रॉपर्टी पोस्ट करके अधिक कमाएँ!',
      'priceWithValue': 'कीमत: {value}',
      'statusWithValue': 'स्थिति: {value}',
      'resetAllFilters': 'सब रीसेट करें',
      'searchPropertiesHint': 'प्रॉपर्टी खोजें...',
      'maxThreePropertiesCompare': 'तुलना के लिए अधिकतम 3 प्रॉपर्टी',
      'noAppToOpenFile': 'इस फ़ाइल को खोलने के लिए कोई ऐप उपलब्ध नहीं है',
      'couldNotLoadPassbookWithError': 'पासबुक लोड नहीं हो सकी।\n{error}',
      'noInstallmentsRecordedYet': 'अभी तक कोई किस्त दर्ज नहीं है',
      'couldNotReportIssue': 'समस्या रिपोर्ट नहीं हो सकी। {error}',
      'couldNotOpenFilePicker': 'फ़ाइल पिकर नहीं खुल सका: {error}',
      'errorWithValue': 'त्रुटि: {error}',
      'documentCannotBeOpenedYet': 'यह दस्तावेज़ अभी ऐप से नहीं खोला जा सकता',
      'noAppAvailableToOpenFile': 'इस फ़ाइल को खोलने के लिए कोई ऐप उपलब्ध नहीं है',
      'couldNotDownloadDocument': 'दस्तावेज़ डाउनलोड नहीं हो सका: {error}',
      'noFileAvailableForDocument': 'इस दस्तावेज़ के लिए अभी कोई फ़ाइल उपलब्ध नहीं है',
      'couldNotOpenDocument': 'यह दस्तावेज़ नहीं खुल सका',
      'noReceiptDataAvailable': 'रसीद डेटा उपलब्ध नहीं है',
      'receiptTitle': 'रसीद',
      'generatingReceipt': 'रसीद बनाई जा रही है...',
      'failedToGenerateReceipt': 'रसीद बनाना विफल रहा',
      'sharePdf': 'PDF शेयर करें',
      'driveUploadNotSetUpUseSharePdf': 'डायरेक्ट Drive अपलोड अभी सेट नहीं है। इस रसीद को वहाँ सेव करने के लिए ऊपर Share PDF का उपयोग करें और Drive चुनें।',
      'saveToDrive': 'Drive में सेव करें',
      'yourApsDreamHomeReceipt': 'आपकी APS Dream Home रसीद',
      'commissionsTitle': 'कमीशन',
      'monthProjectionEstimate': 'महीने का अनुमान (ESTIMATE)',
      'noApprovedCommissionThisMonthProjection': 'इस महीने अभी कोई अप्रूव्ड कमीशन नहीं है - अनुमान उपलब्ध नहीं।',
      'monthProjectionSummary': 'इस महीने {earned} ({count} पंक्तियाँ) • औसत {avg} प्रति पंक्ति • 2 और समान पंक्तियाँ = {estimate}',
      'projectionDisclaimer': 'यह केवल आपकी अपनी अप्रूव्ड लेजर पंक्तियों का औसत है - गारंटी नहीं।',
      'myCommissionLedger': 'मेरा कमीशन लेजर',
      'noCommissionEntryYet': 'अभी कोई कमीशन एंट्री नहीं है।',
      'leadToCashTitle': 'लीड-टू-कैश',
      'myPipelineFunnel': 'मेरी पाइपलाइन फ़नल',
      'leadsLabel': 'लीड्स',
      'siteVisitLabel': 'साइट विज़िट',
      'convertedLabel': 'कन्वर्टेड',
      'timingLabel': 'समय',
      'leadToSiteVisit': 'लीड → साइट विज़िट',
      'leadToConversion': 'लीड → कन्वर्ज़न',
      'visitToConvertRate': 'विज़िट → कन्वर्ज़न दर',
      'visitsAmongLeadsNote': 'विज़िट वाले लीड्स में से',
      'stuckLeadsUntouchedCount': 'अटकी हुई लीड्स (30+ दिन से संपर्क नहीं) • {count}',
      'noStuckLead': 'कोई अटकी हुई लीड नहीं है।',
      'daysShort': '{value} दिन',
      'daysWithSamples': '{days} दिन (n={samples})',
      'leadFallback': 'लीड',
      'paymentTitle': 'भुगतान',
      'useUpiInstead': 'इसके बजाय UPI का उपयोग करें',
      'useUpiInsteadBody': 'कार्ड और नेट बैंकिंग जल्द उपलब्ध होंगे। अपना भुगतान तुरंत पूरा करने के लिए ऊपर दिए गए UPI विकल्पों (GPay, PhonePe, Paytm) में से किसी एक का उपयोग करें।',
      'okUseUpi': 'ठीक है, UPI का उपयोग करें',
      'cashPaymentTitle': 'नकद भुगतान',
      'visitOfficeToCompletePayment': 'भुगतान पूरा करने के लिए कृपया हमारे कार्यालय आएँ:',
      'cashReceiptSubmitNote': 'नकद जमा करने के बाद मिली रसीद का नंबर अपनी EMI शेड्यूल पेज पर सबमिट करें। भुगतान अकाउंट्स टीम की पुष्टि के बाद ही क्लियर होगा।',
      'noPaymentRecordedYetCashOffice': 'अभी तक कोई भुगतान रिकॉर्ड नहीं हुआ है। कृपया हमारे कार्यालय में नकद भुगतान पूरा करें - पुष्टि के बाद ही आपकी बुकिंग स्थिति अपडेट होगी।',
      'understood': 'समझ गया',
      'paymentSuccessfulTitle': 'भुगतान सफल!',
      'paymentProcessedSuccessfully': 'आपका भुगतान सफलतापूर्वक प्रोसेस हो गया है।',
      'transactionIdValue': 'ट्रांज़ैक्शन ID: {id}',
      'viewConfirmation': 'पुष्टि देखें',
      'viewBookings': 'बुकिंग देखें',
      'payAtOffice': 'ऑफिस में भुगतान करें',
      'propertiesTitle': 'प्रॉपर्टीज़',
      'searchProperties': 'प्रॉपर्टीज़ खोजें...',
      'discoverModeSwipe': 'डिस्कवर मोड (स्वाइप)',
      'filterTooltip': 'फ़िल्टर',
      'clearSearch': 'खोज साफ़ करें',
      'errorLoadingProperties': 'प्रॉपर्टीज़ लोड करने में त्रुटि',
      'filterAndSort': 'फ़िल्टर और सॉर्ट',
      'sortBy': 'इसके अनुसार सॉर्ट करें',
      'allLabel': 'सभी',
      'availableStatus': 'उपलब्ध',
      'bookedStatus': 'बुक्ड',
      'soldStatus': 'बिक गया',
      'holdStatus': 'होल्ड',
      'titleSortLabel': 'शीर्षक',
      'applyLabel': 'लागू करें',
      'propertyStatusUpdated': 'प्रॉपर्टी की स्थिति अपडेट हो गई',
      'statusUpdateFailed': 'स्थिति अपडेट विफल रहा',
      'mlmDashboardTitle': 'MLM डैशबोर्ड',
      'viewTeamGenealogy': 'टीम जीनियालॉजी देखें',
      'monthlyRewardsDashboard': 'मासिक रिवॉर्ड डैशबोर्ड',
      'digitalDocumentLocker': 'डिजिटल डॉक्यूमेंट लॉकर',
      'gpsSiteVisitTracker': 'GPS साइट विज़िट ट्रैकर',
      'autoPayoutPanel': 'ऑटो पेआउट पैनल',
      'requestPayout': 'पेआउट का अनुरोध करें',
      'recentCommissions': 'हाल के कमीशन',
      'noCommissionsYet': 'अभी तक कोई कमीशन नहीं',
      'startMakingSalesToEarn': 'कमीशन कमाने के लिए बिक्री शुरू करें',
      'targetProgress': 'लक्ष्य प्रगति',
      'commissionOverview': 'कमीशन ओवरव्यू',
      'pendingLabel': 'लंबित',
      'mlmBusinessRules': 'MLM बिज़नेस नियम',
      'differentialCommissionSystem': 'डिफरेंशियल कमीशन सिस्टम',
      'yourCommissionFormula': 'आपका कमीशन = (आपकी रैंक %) - (डाउनलाइन रैंक %)',
      'targetWithValue': 'लक्ष्य: {value}',
      'autoDialerTitle': 'ऑटो-डायलर',
      'failedToLoadDataWithError': 'डेटा लोड करने में विफल: {error}',
      'callingName': '{name} को कॉल किया जा रहा है...',
      'cannotOpenPhoneDialer': 'फोन डायलर नहीं खुल सका',
      'whatsappNotInstalled': 'WhatsApp इंस्टॉल नहीं है',
      'openingSmsFor': '{name} के लिए SMS खोला जा रहा है...',
      'callCancelled': 'कॉल रद्द की गई',
      'failedToCancelWithError': 'रद्द करने में विफल: {error}',
      'templatesLabel': 'टेम्पलेट्स',
      'bulkOperations': 'बल्क ऑपरेशन',
      'voiceAiAgent': 'वॉइस AI एजेंट',
      'processQueue': 'क्यू प्रोसेस करें',
      'refreshLabel': 'रीफ्रेश',
      'scheduledLabel': 'शेड्यूल्ड',
      'completedLabel': 'पूर्ण',
      'failedLabel': 'विफल',
      'connectedLabel': 'कनेक्टेड',
      'callAnalytics30d': 'कॉल एनालिटिक्स (30 दिन)',
      'voiceAi': 'वॉइस AI',
      'totalLabel': 'कुल',
      'noScheduledCalls': 'कोई शेड्यूल्ड कॉल नहीं',
      'noCallHistory': 'कोई कॉल इतिहास नहीं',
      'aiSchedulingDone': 'AI शेड्यूलिंग पूरी हुई',
      'aiAgentTitle': 'AI एजेंट',
      'aiAgentsTitle': 'AI एजेंट्स',
      'customerSupportLabel': 'कस्टमर सपोर्ट',
      'handleInquiriesComplaints': 'पूछताछ और शिकायतें संभालें',
      'leadsTitle': 'लीड्स',
      'voiceToLeadTooltip': 'वॉइस-टू-लीड',
      'searchLeadsHint': 'लीड्स खोजें...',
      'noLeadsFound': 'कोई लीड नहीं मिली',
      'tryAdjustingFiltersOrSearch': 'अपने फ़िल्टर या खोज शब्द बदलकर देखें',
      'addYourFirstLeadToGetStarted': 'शुरू करने के लिए अपनी पहली लीड जोड़ें',
      'errorLoadingLeads': 'लीड्स लोड करने में त्रुटि',
      'leadStatusUpdated': 'लीड स्थिति अपडेट हो गई',
      'processingLeadData': 'लीड डेटा प्रोसेस हो रहा है...',
      'markAsNew': 'नया मार्क करें',
      'markAsContacted': 'संपर्क किया मार्क करें',
      'markAsInterested': 'रुचि है मार्क करें',
      'markAsNotInterested': 'रुचि नहीं मार्क करें',
      'markAsConverted': 'कन्वर्टेड मार्क करें',
      'noActiveVisitToConfirm': 'पुष्टि करने के लिए कोई सक्रिय विज़िट नहीं है',
      'confirmVisitTitle': 'विज़िट की पुष्टि करें',
      'feedbackLabel': 'फीडबैक',
      'observationsFromVisitHint': 'विज़िट से जुड़े अवलोकन...',
      'submitWithPhotos': 'फोटो के साथ सबमिट करें',
      'visitConfirmedWithPhotosCount': '{count} फोटो के साथ विज़िट की पुष्टि हुई',
      'visitCompletedWithPhotos': 'फोटो के साथ विज़िट पूरी हुई',
      'visitConfirmationFailed': 'विज़िट पुष्टि विफल रही',
      'gpsSiteTracking': 'GPS साइट ट्रैकिंग',
      'liveLabel': 'LIVE',
      'startTracking': 'ट्रैकिंग शुरू करें',
      'confirmWithAiPhotos': 'AI फोटो से पुष्टि करें',
      'currentLocation': 'वर्तमान लोकेशन',
      'distanceToSite': 'साइट से दूरी',
      'shareOnWhatsApp': 'WhatsApp पर शेयर करें',
      'viewPackages': 'पैकेज देखें',
      'yourNameRequiredHint': 'आपका नाम *',
      'phoneNumberRequiredHint': 'फोन नंबर *',
      'messageOptionalHint': 'संदेश (वैकल्पिक)',
      'nameAndPhoneRequired': 'नाम और फोन आवश्यक हैं',
      'inquirySentSuccessfully': 'पूछताछ सफलतापूर्वक भेज दी गई!',
      'failedToSendWithError': 'भेजने में विफल: {error}',
      'propertyDetailsTitle': 'प्रॉपर्टी विवरण',
      'noPropertyOrPlotFound': 'ID {id} वाली कोई प्रॉपर्टी या प्लॉट मौजूद नहीं है। लिस्टिंग हटाई जा चुकी हो सकती है या लिंक पुराना है।',
      'viewFullGallery': 'पूरी गैलरी देखें',
      'addNewLead': 'नई लीड जोड़ें',
      'addLead': 'लीड जोड़ें',
      'enterLeadName': 'लीड का नाम दर्ज करें',
      'enterPhoneNumber': 'फोन नंबर दर्ज करें',
      'enterEmailAddress': 'ईमेल पता दर्ज करें',
      'propertyInterestHintExample': 'जैसे, 3 BHK अपार्टमेंट, रेजिडेंशियल प्लॉट',
      'enterBudgetAmount': 'बजट राशि दर्ज करें',
      'additionalNotesAboutLead': 'लीड के बारे में अतिरिक्त नोट्स',
      'pleaseEnterLeadName': 'कृपया लीड का नाम दर्ज करें',
      'pleaseEnterValid10DigitPhoneNumber': 'कृपया मान्य 10 अंकों का फोन नंबर दर्ज करें',
      'pleaseEnterValidBudgetAmount': 'कृपया मान्य बजट राशि दर्ज करें',
      'timelineLabel': 'टाइमलाइन',
      'lastUpdatedLabel': 'अंतिम अपडेट',
      'crmPipeline': 'CRM पाइपलाइन',
      'leadManagementFollowUps': 'लीड प्रबंधन और फॉलो-अप',
      'newLead': 'नई लीड',
      'noPipelineStagesConfigured': 'कोई पाइपलाइन स्टेज कॉन्फ़िगर नहीं है',
      'noLeadsInStage': '{stage} में कोई लीड नहीं',
      'searchLeads': 'लीड खोजें...',
      'clearAll': 'सब साफ़ करें',
      'sourceWebsite': 'स्रोत: वेबसाइट',
      'sourceWhatsApp': 'स्रोत: WhatsApp',
      'sourceWalkIn': 'स्रोत: वॉक-इन',
      'priorityHigh': 'प्राथमिकता: उच्च',
      'priorityMedium': 'प्राथमिकता: मध्यम',
      'hotLeads': 'हॉट लीड्स',
      'warmLeads': 'वॉर्म लीड्स',
      'coldLeads': 'कोल्ड लीड्स',
      'noPendingTasks': 'कोई लंबित कार्य नहीं',
      'createFollowUpsFromLeadDetail': 'लीड विवरण से फॉलो-अप बनाएं',
      'taskCompleted': 'कार्य पूरा हुआ',
      'bySource': 'स्रोत के अनुसार',
      'byPriority': 'प्राथमिकता के अनुसार',
      'pipelineOverview': 'पाइपलाइन अवलोकन',
      'leadUpdated': 'लीड अपडेट हो गई',
      'failedToUpdateLeadTryAgain': 'लीड अपडेट नहीं हो सकी। कृपया फिर से कोशिश करें।',
      'sourceLabel': 'स्रोत',
      'budgetRangeExample': 'बजट रेंज (जैसे 10-25L)',
      'locationPreferenceLabel': 'स्थान प्राथमिकता',
      'leadCreatedMessage': 'लीड बनाई गई: {name}',
      'createLead': 'लीड बनाएं',
      'leadAssignTitle': 'लीड असाइन करें',
      'noEmployeeFound': 'कोई कर्मचारी नहीं मिला',
      'noInteractionsYet': 'अभी तक कोई इंटरैक्शन नहीं',
      'addInteractionType': '{type} जोड़ें',
      'outboundLabel': 'आउटबाउंड',
      'inboundLabel': 'इनबाउंड',
      'interactionAdded': 'इंटरैक्शन जोड़ा गया',
      'saveLabel': 'सेव करें',
      'markLeadAsLostTitle': 'लीड को खोया हुआ मार्क करें?',
      'markLeadAsLostBody': '{name} Lost स्टेज में चली जाएगी। आप इसे कभी भी स्टेज स्वाइप या एडिट फॉर्म से वापस ले जा सकते हैं।',
      'markLostAction': 'Lost मार्क करें',
      'couldNotMoveLeadRetry': 'इस लीड को मूव नहीं किया जा सका। कृपया फिर से कोशिश करें।',
      'leadMovedToStage': 'लीड को {stage} में मूव किया गया',
      'cancelLabel': 'रद्द करें',
      'retryLabel': 'फिर से कोशिश करें',
      'budgetRangeLabel': 'बजट रेंज',
      'selectStage': 'स्टेज चुनें',
      'mobileAppLabel': 'मोबाइल ऐप',
      'websiteLabel': 'वेबसाइट',
      'walkInLabel': 'वॉक-इन',
      'referenceLabel': 'रेफरेंस',
      'nameRequiredShort': 'नाम आवश्यक है',
      'candidateSearchHint': 'उम्मीदवार का नाम, ईमेल या आवेदन नंबर खोजें',
      'jobApplicationsDetailHint': 'विवरण, इंटरव्यू और ऑफर देखने के लिए टैप करें',
      'scheduleInterview': 'इंटरव्यू शेड्यूल करें',
      'roundNumber': 'राउंड नंबर *',
      'roundType': 'राउंड प्रकार *',
      'interviewerLabel': 'इंटरव्यूअर *',
      'interviewType': 'इंटरव्यू प्रकार *',
      'scheduledAtLabel': 'शेड्यूल समय *',
      'durationMinutes': 'अवधि (मिनट)',
      'meetingLinkLabel': 'मीटिंग लिंक',
      'interviewerRequired': 'इंटरव्यूअर आवश्यक है',
      'scheduledAtRequired': 'शेड्यूल समय आवश्यक है',
      'interviewFeedback': 'इंटरव्यू फीडबैक',
      'ratingLabel': 'रेटिंग',
      'strongHire': 'स्ट्रॉन्ग हायर',
      'hireLabel': 'हायर',
      'noHire': 'नो हायर',
      'submitFeedback': 'फीडबैक सबमिट करें',
      'createOfferDraft': 'ऑफर बनाएं (ड्राफ्ट)',
      'createDraftOffer': 'ड्राफ्ट ऑफर बनाएं',
      'requiredFieldsFill': 'कृपया आवश्यक फ़ील्ड भरें',
      'noInterviewsScheduled': 'कोई इंटरव्यू शेड्यूल नहीं है',
      'coverLetterLabel': 'कवर लेटर',
      'interviewsLabel': 'इंटरव्यू',
      'scheduleLabel': 'शेड्यूल',
      'sendOffer': 'ऑफर भेजें',
      'acceptOffer': 'ऑफर स्वीकार करें',
      'offerAccepted': 'ऑफर स्वीकार किया गया',
      'createOffer': 'ऑफर बनाएं',
      'offerLetterLabel': 'ऑफर लेटर',
      'updateStatus': 'स्टेटस अपडेट करें',
      'newDisbursementRequest': 'नया डिस्बर्समेंट अनुरोध',
      'approvedRaBill': 'स्वीकृत RA बिल *',
      'milestoneEvidencePhoto': 'माइलस्टोन प्रमाण (फोटो) *',
      'billAndEvidenceRequired': 'बिल और प्रमाण प्रगति दोनों आवश्यक हैं',
      'submitLabel': 'सबमिट करें',
      'submitNotDoneWithError': 'सबमिट नहीं हो सका: {error}',
      'detailAndActionsHint': 'विवरण और कार्रवाई देखने के लिए टैप करें',
      'newSubmissionLabel': 'नया सबमिशन',
      'verifyRequestTitle': 'अनुरोध सत्यापित करें',
      'gpsLatitude': 'GPS अक्षांश',
      'gpsLongitude': 'GPS देशांतर',
      'accuracyMeters': 'सटीकता (मीटर)',
      'geoNote': 'जियो नोट',
      'verifyLabel': 'सत्यापित करें',
      'recordApprovalQuestion': 'स्वीकृति रिकॉर्ड करें?',
      'approvalNoteOptional': 'स्वीकृति नोट (वैकल्पिक)',
      'approveLabel': 'स्वीकृत करें',
      'reasonRequired': 'कारण आवश्यक है',
      'recordBankRelease': 'बैंक रिलीज रिकॉर्ड करें',
      'bankUtrReference': 'बैंक UTR / संदर्भ *',
      'bankUtrReferenceRequired': 'बैंक UTR/संदर्भ आवश्यक है',
      'recordRelease': 'रिलीज रिकॉर्ड करें',
      'actionsLabel': 'कार्रवाइयाँ',
      'returnLabel': 'वापस भेजें',
      'rejectLabel': 'अस्वीकार करें',
      'transitionsLabel': 'ट्रांज़िशन',
      'noTransitionsYet': 'अभी तक कोई ट्रांज़िशन नहीं',
      'noDocumentsInLocker': 'लॉकर में कोई दस्तावेज़ नहीं',
      'digitalRegistryLocker': 'डिजिटल रजिस्ट्री लॉकर',
      'captureDocumentUsingCamera': 'कैमरा से दस्तावेज़ कैप्चर करें',
      'chooseFromGallery': 'गैलरी से चुनें',
      'selectExistingDocumentImage': 'मौजूदा दस्तावेज़ छवि चुनें',
      'documentTypeInfo': 'दस्तावेज़ प्रकार जानकारी',
      'uploadingDocument': 'दस्तावेज़ अपलोड हो रहा है...',
      'documentUploadedSuccessfully': 'दस्तावेज़ सफलतापूर्वक अपलोड हो गया!',
      'uploadFailedWithError': 'अपलोड विफल: {error}',
      'documentTypeLabel': 'दस्तावेज़ प्रकार',
      'paymentReceiptLabel': 'भुगतान रसीद',
      'idProofLabel': 'पहचान प्रमाण',
      'otherLabel': 'अन्य',
      'uploadRegistryOrReceiptsHint': 'अपनी रजिस्ट्री या रसीदें सुरक्षित रखने के लिए अपलोड करें।',
      'closeLabel': 'बंद करें',
      'couldNotOpenFile': 'खोल नहीं सका: {url}',
      'newDepartmentRequest': 'नया विभाग अनुरोध',
      'departmentRequired': 'विभाग *',
      'titleRequiredLabel': 'शीर्षक *',
      'priorityLabelSimple': 'प्राथमिकता',
      'departmentRequiredMsg': 'विभाग आवश्यक है',
      'titleRequiredMsg': 'शीर्षक आवश्यक है',
      'requestSaveFailedWithError': 'अनुरोध सेव नहीं हो सका: {error}',
      'detailCommentsActionsHint': 'विवरण, कमेंट और कार्रवाई देखने के लिए टैप करें',
      'newRequestLabel': 'नया अनुरोध',
      'descriptionHeading': 'विवरण',
      'updateStatusHeading': 'स्टेटस अपडेट करें',
      'commentOptional': 'कमेंट (वैकल्पिक)',
      'assignLabel': 'असाइन करें',
      'commentsAndActivity': 'कमेंट और गतिविधि',
      'noCommentsYet': 'अभी तक कोई कमेंट नहीं',
      'internalLabel': 'आंतरिक',
      'addCommentHint': 'कमेंट जोड़ें...',
      'internalCommentNote': 'आंतरिक कमेंट (अनुरोधकर्ता को दिखाई नहीं देगा)',
      'assignRequestTitle': 'अनुरोध असाइन करें',
      'searchNamePhoneEmail': 'नाम, फोन या ईमेल से खोजें',
      'noUserFound': 'कोई उपयोगकर्ता नहीं मिला',
      'titleLabel': 'शीर्षक',
      'draftContent': 'ड्राफ्ट सामग्री',
      'reasonOptional': 'कारण (वैकल्पिक)',
      'actionSaveFailed': 'कार्रवाई सहेजी नहीं जा सकी',
      'actionSaveFailedWithError': 'कार्रवाई सेव नहीं हो सकी: {error}',
      'newLegalDraft': 'नया कानूनी ड्राफ्ट',
      'targetLivePageRequired': 'लक्षित लाइव पेज *',
      'titleBlankPageTitle': 'शीर्षक (खाली = पेज शीर्षक)',
      'draftContentRequired': 'ड्राफ्ट सामग्री *',
      'reviewNote': 'समीक्षा नोट',
      'targetPageRequired': 'लक्षित पेज आवश्यक है',
      'draftContentRequiredMsg': 'ड्राफ्ट सामग्री आवश्यक है',
      'saveDraft': 'ड्राफ्ट सेव करें',
      'draftSaveFailedWithError': 'ड्राफ्ट सेव नहीं हो सका: {error}',
      'grievanceOfficerAdminDraft': 'शिकायत अधिकारी (एडमिन ड्राफ्ट)',
      'saveFailedWithError': 'सेव नहीं हो सका: {error}',
      'draftText': 'ड्राफ्ट टेक्स्ट',
      'deleteLabel': 'हटाएं',
      'approveAndPublish': 'स्वीकृत करें और प्रकाशित करें',
      'publishedKeptAsHistory': 'प्रकाशित - इतिहास के रूप में रखा गया',
      'grievanceOfficerLabel': 'शिकायत अधिकारी',
      'adminDraftNotPublic': 'एडमिन ड्राफ्ट - सार्वजनिक नहीं',
      'editOfficerDraft': 'अधिकारी ड्राफ्ट संपादित करें',
      'newDraft': 'नया ड्राफ्ट',
      'updatePropertyStatus': 'प्रॉपर्टी स्टेटस अपडेट करें',
      'bulkUpdateProperties': 'बल्क प्रॉपर्टी अपडेट',
      'addNewProperty': 'नई प्रॉपर्टी जोड़ें',
      'addNewPropertyDesc': 'सिस्टम में नई प्रॉपर्टी जोड़ें',
      'deleteProperty': 'प्रॉपर्टी हटाएं',
      'forceSyncStarted': 'फोर्स सिंक शुरू हो गया।',
      'syncFailedWithError': 'सिंक विफल: {error}',
      'clearSyncQueueFailedWithError': 'सिंक क्यू साफ़ करना विफल: {error}',
      'exportFailedWithError': 'एक्सपोर्ट विफल: {error}',
      'refreshFailedWithError': 'रीफ़्रेश विफल: {error}',
      'materialInventoryTitle': 'सामग्री इन्वेंट्री',
      'materialsLowOutOfStock': '{count} सामग्री कम / स्टॉक से बाहर है - रीस्टॉक ज़रूरी',
      'materialsCount': 'सामग्री ({count})',
      'recentUsageCount': 'हाल का उपयोग ({count})',
      'logUsageLabel': 'उपयोग लॉग करें',
      'logMaterialUsageTitle': 'सामग्री उपयोग लॉग करें',
      'materialIdRequired': 'सामग्री आईडी *',
      'quantityRequired': 'मात्रा *',
      'usageLogged': 'उपयोग लॉग हो गया',
      'logFailedWithError': 'विफल: {error}',
      'failedToLoadPendingVisits': 'लंबित विज़िट लोड नहीं हो सके',
      'failedToLoadPendingVisitsWithError': 'लंबित विज़िट लोड नहीं हो सके: {error}',
      'assignExecutiveTitle': 'एग्ज़ीक्यूटिव असाइन करें',
      'executivesCouldNotBeLoaded': 'एग्ज़ीक्यूटिव लोड नहीं हो सके। फिर से कोशिश करने के लिए खींचें।',
      'noActiveExecutivesAvailable': 'अभी कोई सक्रिय एग्ज़ीक्यूटिव उपलब्ध नहीं है।',
      'executiveLabel': 'एग्ज़ीक्यूटिव',
      'cabDetailsOptional': 'कैब विवरण (वैकल्पिक)',
      'pickupTimeOptional': 'पिकअप समय (वैकल्पिक)',
      'pickupTimeHintExample': 'जैसे 10:30 AM',
      'executiveAssignedSuccess': 'एग्ज़ीक्यूटिव असाइन हो गया',
      'assignmentFailed': 'असाइनमेंट विफल',
      'assignmentFailedWithError': 'असाइनमेंट विफल: {error}',
      'assignVisit': 'विज़िट असाइन करें',
      'siteVisitDispatchTitle': 'साइट विज़िट डिस्पैच',
      'pendingDispatchTitle': 'लंबित डिस्पैच',
      'pendingDispatchHint': 'बिना एग्ज़ीक्यूटिव वाली आगामी विज़िट - पिकअप समन्वय के लिए असाइन करें।',
      'noPendingVisits': 'कोई लंबित विज़िट नहीं',
      'noPendingVisitsHint': 'हर आगामी विज़िट पर एग्ज़ीक्यूटिव असाइन है।',
      'visitorFallback': 'विज़िटर',
      'plotPrefix': 'प्लॉट {plot}',
      'assignmentApprovalsLoadFailed': 'असाइनमेंट अनुमोदन लोड नहीं हो सके',
      'assignmentApprovalsTitle': 'असाइनमेंट अनुमोदन',
      'assignmentApprovalsHint': 'अनुमोदन के लिए लंबित लीड री-असाइनमेंट। Approve असाइनमेंट लागू करेगा; Reject अस्वीकृति दर्ज करेगा।',
      'noAssignmentApprovalRequests': 'कोई असाइनमेंट अनुमोदन अनुरोध नहीं।',
      'assignmentActionQuestion': 'असाइनमेंट {action}?',
      'assignmentApproveBody': '{name} का असाइनमेंट अनुरोध अनुमोदित होगा। लीड अनुरोधित असाइनी को असाइन हो जाएगी।',
      'assignmentRejectBody': '{name} का असाइनमेंट अनुरोध अस्वीकार होगा। कारण देना ज़रूरी है।',
      'currentAssigneeLabel': 'वर्तमान असाइनी',
      'requestedAssigneeLabel': 'अनुरोधित असाइनी',
      'requestedByLabel': 'अनुरोधकर्ता',
      'requestedDateLabel': 'अनुरोधित',
      'decidedByLabel': 'निर्णयकर्ता',
      'dateLabel': 'तिथि',
      'commissionRecalculationsLoadFailed': 'कमीशन पुनर्गणना लोड नहीं हो सकी',
      'commissionRecalculationsTitle': 'कमीशन पुनर्गणना',
      'commissionRecalculationsHint': 'रेट्रोएक्टिव कमीशन अनुरोध। Approve एक मनी राइट है (नई लेजर एंट्री + मूल supersede) - पुष्टि डायलॉग में राशि जाँचें।',
      'recalcApproveQuestion': 'पुनर्गणना अनुमोदित करें?',
      'recalcRejectQuestion': 'पुनर्गणना अस्वीकार करें?',
      'recalcApproveMoneyBody': 'यह MONEY एक्शन है: नई pending लेजर एंट्री बनेगी ({newAmount}), मूल ({originalAmount}) supersede होगा और अनुरोध applied मार्क होगा। यह एक ही ट्रांज़ैक्शन में होगा।',
      'recalcRejectBody': 'अनुरोध अस्वीकार हो जाएगा। लेजर में कोई बदलाव नहीं होगा।',
      'adminNotesOptional': 'एडमिन नोट्स (वैकल्पिक)',
      'approveAndApplyLabel': 'अनुमोदित करें और लागू करें',
      'actionFailedGeneric': 'कार्रवाई विफल',
      'actionFailedWithError': 'कार्रवाई विफल: {error}',
      'recalcLedgerLabel': 'रीकैल्क #{recalcId} • लेजर #{ledgerId}',
      'noPendingRecalculation': 'कोई लंबित पुनर्गणना नहीं है।',
      'noRecalculationInFilter': 'इस फ़िल्टर में कोई पुनर्गणना नहीं है।',
      'approvedLabel': 'अनुमोदित',
      'rejectedLabel': 'अस्वीकृत',
      'kycRequestsLoadFailed': 'KYC अनुरोध लोड नहीं हो सके',
      'kycRequestsTitle': 'KYC अनुरोध',
      'kycRequestsHint': 'PAN/Aadhaar मास्क्ड दिखते हैं (आख़िरी 4 अंक)। पूरी दस्तावेज़ इमेज सिर्फ़ वेब डेस्क पर खुलती हैं - यहाँ सिर्फ़ approve/reject होता है।',
      'kycApproveQuestion': 'KYC अनुमोदित करें?',
      'kycRejectQuestion': 'KYC अस्वीकार करें?',
      'kycActionBody': '{name} ({legal}) का KYC {action} होगा। सदस्य को सूचना जाएगी।',
      'rejectionReasonRequiredLabel': 'अस्वीकृति कारण *',
      'rejectionReasonRequiredMsg': 'अस्वीकृति कारण ज़रूरी है',
      'kycApprovedMsg': 'KYC अनुमोदित',
      'kycRejectedMsg': 'KYC अस्वीकृत',
      'noPendingKycRequest': 'कोई लंबित KYC अनुरोध नहीं है।',
      'noKycRequestInFilter': 'इस फ़िल्टर में कोई अनुरोध नहीं है।',
      'documentsCountWebDesk': '{count} फ़ाइल(ें) लगी हैं (वेब डेस्क पर देखें)',
      'decidedByWithDate': '{name} ({date})',
      'legalEnquiriesLoadFailed': 'कानूनी पूछताछ लोड नहीं हो सकी',
      'legalEnquiriesTitle': 'कानूनी पूछताछ',
      'legalEnquiriesHint': 'पूछताछ ट्रैकिंग डेस्क: स्टेटस और आंतरिक नोट्स दर्ज होते हैं। सिस्टम कानूनी सलाह नहीं बनाता।',
      'enquiryUpdateTitle': 'पूछताछ अपडेट करें',
      'enquiryClosedNoTransition': 'यह पूछताछ बंद है - कोई ट्रांज़िशन उपलब्ध नहीं।',
      'noLegalEnquiryInFilter': 'इस फ़िल्टर में कोई कानूनी पूछताछ नहीं है।',
      'preferredDateLabel': 'पसंदीदा',
      'updateWithStatuses': 'अपडेट ({statuses})',
      'inReviewStatus': 'समीक्षा में',
      'respondedStatus': 'जवाब दिया',
      'closedStatus': 'बंद',
      'serviceEnquiriesLoadFailed': 'सर्विस पूछताछ लोड नहीं हो सकी',
      'serviceEnquiriesTitle': 'सर्विस पूछताछ',
      'serviceEnquiriesHint': 'ग्राहक सर्विस रुचियाँ (होम लोन, कानूनी, रजिस्ट्री, इंटीरियर, टैक्स...)। स्टेटस और नोट्स यहाँ प्रबंधित करें।',
      'noServiceEnquiryInFilter': 'इस फ़िल्टर में कोई सर्विस पूछताछ नहीं है।',
      'updateStatusNotes': 'स्टेटस / नोट्स अपडेट करें',
      'contactedStatus': 'संपर्क किया',
      'completedStatus': 'पूर्ण',
      'cancelledStatus': 'रद्द',
      'leaveRequestsLoadFailed': 'छुट्टी अनुरोध लोड नहीं हो सके',
      'leaveManagementTitle': 'छुट्टी प्रबंधन',
      'leaveManagementHint': 'कर्मचारी छुट्टी आवेदनों को approve या reject करें। Reject पर कारण ज़रूरी है।',
      'leaveApproveQuestion': 'छुट्टी अनुमोदित करें?',
      'leaveRejectQuestion': 'छुट्टी अस्वीकार करें?',
      'leaveActionBody': '{name} की छुट्टी {action} होगी।',
      'noLeaveApplication': 'कोई छुट्टी आवेदन नहीं मिला।',
      'noLeaveInFilter': 'इस फ़िल्टर में कोई छुट्टी नहीं है।',
      'datesLabel': 'तिथियाँ',
      'coverageLabel': 'कवरेज',
      'attachmentLabel': 'अटैचमेंट',
      'appliedOnLabel': 'आवेदन किया',
      'daysCount': '{count} दिन',
      'overtimeRequestsLoadFailed': 'ओवरटाइम अनुरोध लोड नहीं हो सके',
      'overtimeRequestsTitle': 'ओवरटाइम अनुरोध',
      'overtimeRequestsHint': 'कर्मचारी ओवरटाइम approve या reject करें। कार्रवाई सिर्फ़ pending अनुरोध पर लागू होती है।',
      'overtimeApproveQuestion': 'ओवरटाइम अनुमोदित करें?',
      'overtimeRejectQuestion': 'ओवरटाइम अस्वीकार करें?',
      'overtimeActionBody': '{name} का ओवरटाइम ({hours} घंटे, {amount}) {action} होगा।',
      'remarksOptionalLabel': 'टिप्पणी (वैकल्पिक)',
      'remarksLabel': 'टिप्पणी',
      'noPendingOvertimeRequest': 'कोई लंबित ओवरटाइम अनुरोध नहीं है।',
      'noOvertimeRequestInFilter': 'इस फ़िल्टर में कोई ओवरटाइम अनुरोध नहीं है।',
      'decidedByName': 'निर्णयकर्ता: {name}',
      'colonyProgressTitle': 'कॉलोनी प्रगति',
      'noColonies': 'कोई कॉलोनी नहीं',
      'viewMilestones': 'माइलस्टोन देखें',
      'noMilestonesFor': '{name} के लिए कोई माइलस्टोन नहीं',
      'milestoneSummary': '{total} माइलस्टोन • {done} पूरे{status}',
      'statusPercent': 'स्थिति: {status} • {percent}',
      'batchTitle': 'बैच {id}',
      'exportCsv': 'CSV एक्सपोर्ट करें',
      'exportBankCsv': 'बैंक CSV एक्सपोर्ट करें',
      'netAmountLine': 'नेट {amount} • {status}',
      'openLinkUrl': 'खोलें: {url}',
      'payoutBatchesTitle': 'पेआउट बैच',
      'noPayoutBatches': 'कोई पेआउट बैच नहीं',
      'payoutBatchMeta': 'ID {id} • {entries}{dateSuffix}',
      'payoutRequestsLoadFailed': 'पेआउट रिक्वेस्ट लोड नहीं हो सकी',
      'payoutRequestsTitle': 'पेआउट रिक्वेस्ट',
      'payoutRequestsSubtitle': 'मेंबर की रेफरल विदड्रॉल रिक्वेस्ट। क्रम रखें: Approve → Processing → Complete; पैसा भेजने के बाद ही Complete करें।',
      'noPendingPayoutRequest': 'कोई पेंडिंग पेआउट रिक्वेस्ट नहीं है।',
      'noPayoutRequestForFilter': 'इस फ़िल्टर में कोई रिक्वेस्ट नहीं है।',
      'payoutActionConfirmTitle': 'पेआउट {action}?',
      'payoutActionConfirmBody': '{member} की {amount} की विदड्रॉल रिक्वेस्ट {action} होगी। मेंबर को नोटिफिकेशन जाएगा।',
      'noteOptionalLabel': 'नोट (वैकल्पिक)',
      'payoutActionSaved': 'हो गया',
      'payoutActionSaveFailed': 'एक्शन सेव नहीं हो सका',
      'payoutActionSaveFailedWithError': 'एक्शन सेव नहीं हो सका: {error}',
      'payoutMemberFallback': 'मेंबर #{id}',
      'payoutRequestedMeta': 'रिक्वेस्ट: {date}{suffix}',
      'payoutLastActionLabel': ' • अंतिम एक्शन: {name} ({date})',
      'lastActionBy': 'अंतिम एक्शन: {name} ({date})',
      'errorLabel': 'त्रुटि',
      'memberLabel': 'मेंबर',
      'statusPending': 'पेंडिंग',
      'statusApproved': 'अप्रूव्ड',
      'statusProcessing': 'प्रोसेसिंग',
      'statusRejected': 'रिजेक्टेड',
      'statusAll': 'सभी',
      'completeLabel': 'पूर्ण',
      'userManagementTitle': 'यूज़र प्रबंधन',
      'userManagementSubtitle': 'सभी प्लेटफ़ॉर्म यूज़र्स देखें और प्रबंधित करें',
      'searchUsersHint': 'नाम, ईमेल या फ़ोन से खोजें...',
      'noUsersFound': 'कोई यूज़र नहीं मिला',
      'customersLabel': 'ग्राहक',
      'agentsLabel': 'एजेंट',
      'staffLabel': 'स्टाफ',
      'plotInventoryTitle': 'प्लॉट इन्वेंटरी',
      'plotInventorySubtitle': 'सभी कॉलोनियों में प्लॉट इन्वेंटरी प्रबंधित करें',
      'allColoniesLabel': 'सभी कॉलोनियाँ',
      'noPlotsFound': 'कोई प्लॉट नहीं मिला',
      'reportsAndAnalyticsTitle': 'रिपोर्ट और एनालिटिक्स',
      'reportsSubtitle': 'बिज़नेस इनसाइट्स और प्रदर्शन मेट्रिक्स',
      'dateFilterThisMonth': 'तिथि फ़िल्टर: इस महीने',
      'thisMonthLabel': 'इस महीने',
      'exportReportViaWebAdminPanel': 'वेब एडमिन पैनल से रिपोर्ट एक्सपोर्ट करें',
      'exportLabel': 'एक्सपोर्ट',
      'reportDetailsOnWeb': '{title} — विवरण वेब एडमिन पैनल पर उपलब्ध है',
      'contentModerationLoadFailed': 'मॉडरेशन डेटा लोड नहीं हो सका',
      'publishConfirmTitle': 'इस आइटम को पब्लिश करें?',
      'archiveConfirmTitle': 'इस आइटम को आर्काइव करें?',
      'publishConfirmBody': 'आइटम पब्लिक फ़ीड में चला जाएगा (न्यूज़ पर published_at स्टैम्प लगेगा)।',
      'archiveConfirmBody': 'आइटम आर्काइव हो जाएगा और पब्लिक फ़ीड से हट जाएगा।',
      'publishActionLabel': 'पब्लिश',
      'archiveActionLabel': 'आर्काइव',
      'contentActionFailed': 'एक्शन नहीं हो सका',
      'contentActionFailedWithError': 'एक्शन नहीं हो सका: {error}',
      'contentModerationTitle': 'कंटेंट मॉडरेशन',
      'contentModerationSubtitle': 'यूज़र-सबमिटेड न्यूज़ और ब्लॉग ड्राफ्ट: पब्लिश करने पर पब्लिक फ़ीड में जाएंगे, आर्काइव से हट जाएंगे।',
      'noPendingDrafts': 'कोई पेंडिंग ड्राफ्ट नहीं है।',
      'contentModerationCounts': 'न्यूज़: {newsDraft} ड्राफ्ट • {newsPublished} पब्लिश्ड • ब्लॉग: {blogDraft} ड्राफ्ट • {blogPublished} पब्लिश्ड',
      'openOnWebsiteLabel': 'वेबसाइट पर खोलें',
      'failedToLoadAnalytics': 'एनालिटिक्स लोड नहीं हो सकी',
      'timeRangeToday': 'आज',
      'timeRangeWeek': 'सप्ताह',
      'timeRangeMonth': 'महीना',
      'timeRangeYear': 'साल',
      'totalUsersLabel': 'कुल यूज़र',
      'revenueLabel': 'रेवेन्यू',
      'totalLeadsLabel': 'कुल लीड्स',
      'pendingCommissionsLabel': 'पेंडिंग कमीशन',
      'hotLeadsCount': '{count} हॉट लीड्स',
      'bookingsTodayCount': 'आज {count} बुकिंग',
      'awaitingApprovalLabel': 'अप्रूवल का इंतज़ार',
      'accessDeniedAdminOnly': 'पहुंच अस्वीकृत - केवल एडमिन',
      'adminPanelLabel': 'एडमिन पैनल',
      'searchMenuHint': 'मेनू खोजें...',
      'moduleDirectoryLabel': 'मॉड्यूल डायरेक्टरी',
      'globalSearchLabel': 'ग्लोबल खोज',
      'profileLabel': 'प्रोफ़ाइल',
      'settingsLabel': 'सेटिंग्स',
      'dashboardLabel': 'डैशबोर्ड',
      'bookingsLabel': 'बुकिंग',
      'reportsLabel': 'रिपोर्ट्स',
      'coloniesLabel': 'कॉलोनियाँ',
      'employeesLabel': 'कर्मचारी',
      'gpsZonesLabel': 'GPS ज़ोन',
      'commissionsLabel': 'कमीशन',
      'payoutsLabel': 'पेआउट',
      'accountsLabel': 'अकाउंट्स',
      'siteVisitsLabel': 'साइट विज़िट',
      'accountsAndFinanceTitle': 'अकाउंट्स और फाइनेंस',
      'accountsAndFinanceSubtitle': 'भुगतान, इनवॉइस और वित्तीय रिकॉर्ड प्रबंधित करें',
      'todaysCollectionLabel': 'आज का कलेक्शन',
      'pendingEmiLabel': 'पेंडिंग EMI',
      'thisMonthLabelShort': 'इस महीने',
      'collectionsTabCount': 'कलेक्शन ({count})',
      'emiScheduleTabCount': 'EMI शेड्यूल ({count})',
      'overviewTabLabel': 'ओवरव्यू',
      'noCollectionsRecordedToday': 'आज कोई कलेक्शन रिकॉर्ड नहीं हुआ',
      'installmentWithBooking': 'किस्त #{installment} • {booking}',
      'installmentWithCustomer': 'किस्त #{installment} • {customer}',
      'ofAmount': '{amount} में से',
      'noPendingEmis': 'कोई पेंडिंग EMI नहीं',
      'dueOnLabel': '{booking} • देय: {date}',
      'overdueLabel': 'ओवरड्यू',
      'inDaysLabel': '{days} दिन में',
      'financialSummaryTitle': 'वित्तीय सारांश',
      'totalBookingsValueLabel': 'कुल बुकिंग मूल्य',
      'collectedThisMonthLabel': 'इस महीने संग्रहित',
      'pendingEmiAmountLabel': 'पेंडिंग EMI राशि',
      'totalOutstandingLabel': 'कुल बकाया',
      'activeEmisLabel': 'सक्रिय EMI',
      'overdueEmisLabel': 'ओवरड्यू EMI',
      'totalVendorsLabel': 'कुल वेंडर',
      'customerHomeLabel': 'कस्टमर होम',
      'recentActivityTitle': 'हाल की गतिविधि',
      'unknownLeadLabel': 'अज्ञात',
      'justNowLabel': 'अभी',

      'recordNotFoundTitle': 'रिकॉर्ड नहीं मिला',
      'recordNotFoundMessage': 'हो सकता है रिकॉर्ड हट गया हो या आपको इसे देखने की अनुमति न हो।',
      'adminActionConfirmBody': 'यह एक्शन रिकॉर्ड #{id} पर लागू होगा: {value}।',
      'confirmLabel': 'कन्फर्म करें',
      'actionDoneLabel': 'एक्शन पूरा हुआ',
      'salesReportTitle': 'सेल्स रिपोर्ट',
      'salesReportSubtitle': 'मासिक बिक्री प्रदर्शन',
      'bookingReportTitle': 'बुकिंग रिपोर्ट',
      'bookingReportSubtitle': 'प्लॉट बुकिंग स्थिति',
      'collectionReportTitle': 'कलेक्शन रिपोर्ट',
      'collectionReportSubtitle': 'भुगतान संग्रह',
      'agentPerformanceReportTitle': 'एजेंट प्रदर्शन',
      'agentPerformanceReportSubtitle': 'शीर्ष प्रदर्शन करने वाले एजेंट',
      'colonyProgressReportTitle': 'कॉलोनी प्रगति',
      'colonyProgressReportSubtitle': 'विकास स्थिति',
      'emiStatusReportTitle': 'EMI स्थिति',
      'emiStatusReportSubtitle': 'लंबित संग्रह',
      'plotStatus_all': 'सभी',
      'plotStatus_available': 'उपलब्ध',
      'plotStatus_booked': 'बुक्ड',
      'plotStatus_sold': 'बिक गया',
      'plotStatus_hold': 'होल्ड',
      'plotStatus_blocked': 'ब्लॉक्ड',
      'role_all': 'सभी',
      'role_customer': 'ग्राहक',
      'role_associate': 'एसोसिएट',
      'role_agent': 'एजेंट',
      'role_employee': 'कर्मचारी',
      'role_admin': 'एडमिन',
      'exportPartialTitle': 'एक्सपोर्ट आंशिक है',
      'exportPartialBody': '5000 से ज़्यादा पंक्तियाँ हैं - CSV में सिर्फ़ पहली 5000 पंक्तियाँ हैं। फ़िल्टर संकरे करें या आंशिक फ़ाइल शेयर करें।',
      'sharePartialLabel': 'आंशिक शेयर करें',
      'shareAppNotFoundCsvSaved': 'शेयर करने के लिए कोई ऐप नहीं मिला। CSV सहेजी गई: {path}',
      'exportCsvTooltip': 'CSV एक्सपोर्ट करें',
      'openFullWorkflowOnWebsite': 'पूरा वर्कफ़्लो वेबसाइट पर खोलें',
      'searchEllipsis': 'खोजें...',
      'allFilterLabel': 'सभी {label}',
      'recordPageSummary': '{total} रिकॉर्ड • पेज {page}/{pages}',
      'systemHealth': 'सिस्टम हेल्थ',
      'gotItLabel': 'समझ गया',
      'addChecklistItem': 'चेकलिस्ट आइटम जोड़ें',
      'itemNameRequired': 'आइटम नाम *',
      'addLabel': 'जोड़ें',
      'reportDefect': 'डिफेक्ट रिपोर्ट करें',
      'defectTypeExample': 'डिफेक्ट प्रकार (जैसे प्लंबिंग)',
      'descriptionRequired': 'विवरण *',
      'reportLabel': 'रिपोर्ट करें',
      'assignVendor': 'वेंडर असाइन करें',
      'resolveDefect': 'डिफेक्ट हल करें',
      'resolutionNotesRequired': 'समाधान नोट्स *',
      'resolveLabel': 'हल करें',
      'noChecklistItems': 'कोई चेकलिस्ट आइटम नहीं',
      'noDefectsReported': 'कोई डिफेक्ट रिपोर्ट नहीं किया गया',
      'reviewNoteOptional': 'समीक्षा नोट (वैकल्पिक)',
      'decisionSaveFailedWithError': 'निर्णय सेव नहीं हो सका: {error}',
      'adminTransferWithoutRequest': 'एडमिन ट्रांसफर (बिना अनुरोध के)',
      'adminNotePrefix': 'एडमिन नोट: {note}',
      'codeChecking': 'कोड जांचा जा रहा है...',
      'codeNotFoundCheck': 'यह कोड नहीं मिला - कोड जांचें।',
      'adminTransfer': 'एडमिन ट्रांसफर',
      'memberCodeRequired': 'मेंबर कोड *',
      'memberOwnReferralCodeHint': 'मेंबर का अपना रेफरल कोड',
      'newSponsorCodeRequired': 'नया स्पॉन्सर कोड *',
      'auditNoteOptional': 'नोट (वैकल्पिक, ऑडिट में जाएगा)',
      'roleRequiredLabel': 'भूमिका *',
      'fullNameRequiredLabel': 'पूरा नाम *',
      'passwordRequiredLabel': 'पासवर्ड *',
      'cityLabel': 'शहर',
      'createUser': 'उपयोगकर्ता बनाएं',
      'gpsWorkZones': 'GPS वर्क ज़ोन',
      'addZone': 'ज़ोन जोड़ें',
      'noZonesConfiguredHint': 'कोई ज़ोन कॉन्फ़िगर नहीं है।\nजियोफेंस्ड अटेंडेंस सक्षम करने के लिए ऑफिस ज़ोन जोड़ें।',
      'editLabel': 'संपादित करें',
      'nameLabel': 'नाम',
      'latitudeLabel': 'अक्षांश',
      'longitudeLabel': 'देशांतर',
      'radiusMetres': 'रेडियस (मीटर)',
      'zoneType': 'ज़ोन प्रकार',
      'officeLabel': 'ऑफिस',
      'fieldSite': 'फील्ड साइट',
      'clientSite': 'क्लाइंट साइट',
      'selfieRequired': 'सेल्फी आवश्यक',
      'agreementUpdate': 'एग्रीमेंट अपडेट',
      'stampDutyRupees': 'स्टाम्प ड्यूटी (₹)',
      'regFeeRupees': 'पंजीकरण शुल्क (₹)',
      'notesInternal': 'नोट्स (आंतरिक)',
      'searchAgreementHint': 'एग्रीमेंट नंबर, पार्टी या प्लॉट खोजें',
      'noAgreementInFilter': 'इस फ़िल्टर में कोई एग्रीमेंट नहीं है।',
      'newCampaign': 'नया कैंपेन',
      'draftLabel': 'ड्राफ्ट',
      'createNewCampaign': 'नया कैंपेन बनाएं',
      'campaignNameLabel': 'कैंपेन नाम',
      'campaignNameHint': 'जैसे, समर ऑफर 2026',
      'campaignTypeLabel': 'कैंपेन प्रकार',
      'smsBlast': 'SMS ब्लास्ट',
      'emailBlast': 'ईमेल ब्लास्ट',
      'referralLabel': 'रेफरल',
      'organicLabel': 'ऑर्गेनिक',
      'eventLabel': 'इवेंट',
      'budgetRupees': 'बजट (₹)',
      'pleaseEnterCampaignName': 'कृपया कैंपेन नाम दर्ज करें',
      'createLabel': 'बनाएं',
      'campaignCreatedSuccessfully': 'कैंपेन सफलतापूर्वक बनाया गया',
      'failedToCreateCampaignWithError': 'कैंपेन नहीं बन सका: {error}',
      'tapToViewItemsWorkflowActions': 'आइटम, वर्कफ़्लो और कार्रवाई देखने के लिए टैप करें',
      'searchClaimNumberOrDescription': 'क्लेम नंबर या विवरण खोजें',
      'markClaimPaidQuestion': 'क्लेम को भुगतान किया गया मार्क करें?',
      'paymentReferenceRequired': 'भुगतान संदर्भ *',
      'paymentMode': 'भुगतान मोड',
      'paymentReferenceRequiredMsg': 'भुगतान संदर्भ आवश्यक है',
      'markPaid': 'भुगतान किया गया मार्क करें',
      'itemsLabel': 'आइटम',
      'noLineItems': 'कोई लाइन आइटम नहीं',
      'approvalWorkflow': 'स्वीकृति वर्कफ़्लो',
      'noWorkflowLevels': 'कोई वर्कफ़्लो स्तर नहीं',
      'searchEmployeesHint': 'कर्मचारी खोजें...',
      'allRoles': 'सभी भूमिकाएँ',
      'employeeRoleLabel': 'कर्मचारी',
      'agentRoleLabel': 'एजेंट',
      'associateRoleLabel': 'एसोसिएट',
      'allStatus': 'सभी स्थिति',
      'inactiveLabel': 'निष्क्रिय',
      'errorLoadingEmployeesWithError': 'कर्मचारी लोड करने में त्रुटि: {error}',
      'employeeColumn': 'कर्मचारी',
      'roleColumn': 'भूमिका',
      'departmentColumn': 'विभाग',
      'contactColumn': 'संपर्क',
      'joinedColumn': 'जॉइन किया',
      'campaignNameRequired': 'कैंपेन नाम आवश्यक है',
      'draftCampaignSaved': 'ड्राफ्ट कैंपेन सेव हो गया। किसी भी ग्राहक को कुछ नहीं भेजा गया है।',
      'couldNotSaveDraftWithError': 'ड्राफ्ट सेव नहीं हो सका: {error}',
      'templateOptional': 'टेम्पलेट (वैकल्पिक)',
      'writeMessageManually': 'मैसेज मैन्युअली लिखें',
      'leadStatusLabel': 'लीड स्थिति',
      'allStatuses': 'सभी स्थितियाँ',
      'leadSourceLabel': 'लीड स्रोत',
      'allSources': 'सभी स्रोत',
      'socialLabel': 'सोशल',
      'campaignLabel': 'कैंपेन',
      'recountLabel': 'फिर से गिनें',
      'noCampaignsYetDrafts': 'अभी तक कोई कैंपेन नहीं। सेव किए गए ड्राफ्ट यहाँ दिखेंगे।',
      'bestPractices': 'सर्वोत्तम प्रथाएँ',
      'newLabel': 'नया',
      'contactedLabel': 'संपर्क किया गया',
      'addColony': 'कॉलोनी जोड़ें',
      'allStates': 'सभी राज्य',
      'launchingLabel': 'लॉन्चिंग',
      'upcomingLabel': 'आगामी',
      'soldOutLabel': 'सोल्ड आउट',
      'plotsLabel': 'प्लॉट',
      'addNewColony': 'नई कॉलोनी जोड़ें',
      'colonyAddFormWillOpenHere': 'कॉलोनी जोड़ने का फॉर्म यहाँ खुलेगा',
      'editOnWebAdminPanel': '"{name}" को वेब एडमिन पैनल पर संपादित करें',
      'noGrievanceInFilter': 'इस फ़िल्टर में कोई शिकायत नहीं है।',
      'statusUpdateTitle': 'स्टेटस अपडेट',
      'chooseAssigneeTitle': 'असाइनी चुनें',
      'commentsLabel': 'कमेंट्स',
      'assignedToLabel': 'असाइन किया गया: {assignee}',
      'rejectionReasonRequired': 'अस्वीकृति कारण *',
      'registryStatusQuestion': 'रजिस्ट्री स्थिति: {status}?',
      'registrationNumberLabel': 'पंजीकरण संख्या',
      'reprocessLabel': 'पुनः प्रक्रिया करें',
      'noNocRequest': 'कोई NOC अनुरोध नहीं मिला।',
      'noRegistryFound': 'कोई रजिस्ट्री नहीं मिली।',
      'regNoPrefix': 'पंजीकरण संख्या: {regNo}',
      'rejectedPrefix': 'अस्वीकृत: {reason}',
      'slaOverdue': 'SLA ओवरड्यू',
      'searchSubjectOrTicketNumber': 'विषय या टिकट नंबर खोजें',
      'showingCountOfTotal': '{total} में से {shown} दिखा रहे हैं',
      'assignTicketTitle': 'टिकट असाइन करें',
      'unassignLabel': 'अनअसाइन करें',
      'messageLabelSimple': 'संदेश',
      'threadLabel': 'थ्रेड',
      'staffReplyHint': 'स्टाफ जवाब...',
      'changeStatus': 'स्टेटस बदलें',
      'approveCreatesLegalTitleVerification': 'Approve करने पर LEGAL title-verification request भी बन जाएगी (वेब जैसा)।',
      'submittedLabel': 'सबमिट किया गया: {date}',
      'notesPrefix': 'नोट्स: {notes}',
      'markSold': 'सोल्ड मार्क करें',
      'searchNamePhoneEmailAddress': 'नाम, फोन, ईमेल या पता खोजें',
      'noListingInFilter': 'इस फ़िल्टर में कोई लिस्टिंग नहीं है।',
      'statusChangeQuestion': 'स्टेटस बदलें?',
      'followUpLabel': 'फॉलो-अप',
      'updateRequest': 'अनुरोध अपडेट करें',
      'currentStatus': 'वर्तमान: {status}',
      'noVendor': 'कोई वेंडर नहीं',
      'adminNotesInternal': 'एडमिन नोट्स (आंतरिक)',
      'vendorPrefix': 'वेंडर: {vendor}',
      'createdPrefix': 'बनाया गया: {date}',
      'legalDisputesAdminTitle': 'कानूनी विवाद',
      'legalDisputesLoadFailed': 'कानूनी विवाद लोड नहीं हो सके',
      'legalDisputeDetailLoadFailed': 'विवाद विवरण लोड नहीं हो सका',
      'disputeBoardHint': 'विवाद बोर्ड। स्टेटस, असाइनी और नोट्स अपडेट करने के लिए कार्ड टैप करें।',
      'totalOpenResolvedSummary': 'कुल: {total} • खुले: {open} • सुलझे: {resolved}',
      'noDisputeInFilter': 'इस फ़िल्टर में कोई विवाद नहीं है।',
      'assignedToFieldLabel': 'असाइन किया गया',
      'unassignedLabel': 'असाइन नहीं',
      'disputePriorityLabel': '{priority} प्राथमिकता',
      'actionTakenLabel': 'की गई कार्रवाई',
      'resolvedAtLabel': 'सुलझाया गया',
      'saveUpdateLabel': 'अपडेट सहेजें',
      'updatedSuccess': 'अपडेट हो गया',
      'updateFailedGeneric': 'अपडेट नहीं हुआ',
      'updateFailedWithError': 'अपडेट नहीं हुआ: {error}',
      'errorPrefix': 'त्रुटि: {error}',
      'disputeOpenStatus': 'खुला',
      'disputeInProgressStatus': 'प्रगति में',
      'disputeResolvedStatus': 'सुलझा हुआ',
      'disputeClosedStatus': 'बंद',
      'onlineLabel': 'ऑनलाइन',
      'aiChatsLabel': 'AI चैट',
      'leadsScoredLabel': 'स्कोर की गई लीड्स',
      'callsHandledLabel': 'हैंडल की गई कॉल्स',
      'interactionsLabel': 'इंटरैक्शन',
      'confidenceLabel': 'विश्वास',
      'satisfactionLabel': 'संतुष्टि',
      'chatWithAi': 'AI से चैट करें',
      'scoreLeadAction': 'लीड स्कोर करें',
      'analyzePropertyAction': 'प्रॉपर्टी विश्लेषण',
      'noAnalyticsDataYet': 'अभी तक कोई एनालिटिक्स डेटा नहीं',
      'topIntents': 'शीर्ष इंटेंट',
      'noActivityYet': 'अभी तक कोई गतिविधि नहीं',
      'startConversationWithAiAgent': 'AI एजेंट से बातचीत शुरू करें',
      'scoreLeadWithAi': 'AI से लीड स्कोर करें',
      'leadNameLabel': 'लीड का नाम',
      'phoneLabel': 'फ़ोन',
      'budgetRupeesLabel': 'बजट (₹)',
      'scoreAction': 'स्कोर करें',
      'leadScoreTitle': 'लीड स्कोर',
      'scoreLabel': 'स्कोर',
      'nextActionLabel': 'अगली कार्रवाई',
      'scoringFailedWithError': 'स्कोरिंग विफल: {error}',
      'analyzePropertyTitle': 'प्रॉपर्टी विश्लेषण',
      'priceRupeesLabel': 'कीमत (₹)',
      'areaSqftLabel': 'क्षेत्रफल (sqft)',
      'analyzeAction': 'विश्लेषण करें',
      'propertyAnalysisTitle': 'प्रॉपर्टी विश्लेषण रिपोर्ट',
      'estimatedValueLabel': 'अनुमानित मूल्य',
      'marketTrendLabel': 'बाज़ार रुझान',
      'investmentPotentialLabel': 'निवेश क्षमता',
      'pricePerSqftLabel': 'कीमत/वर्ग फुट',
      'expectedAppreciationLabel': 'अपेक्षित वृद्धि',
      'recommendationLabel': 'सिफारिश',
      'analysisFailedWithError': 'विश्लेषण विफल: {error}',
      'leadScorerRole': 'लीड स्कोरर',
      'salesAssistantRole': 'सेल्स असिस्टेंट',
      'propertyExpertRole': 'प्रॉपर्टी एक्सपर्ट',
      'investmentAdvisorRole': 'इन्वेस्टमेंट एडवाइज़र',
      'leadScorerDesc': 'लीड्स को अपने-आप स्कोर और प्राथमिकता देता है',
      'salesAssistantDesc': 'लीड्स कन्वर्ट करें और डील बंद करें',
      'propertyExpertDesc': 'प्रॉपर्टी विश्लेषण और वैल्यूएशन',
      'investmentAdvisorDesc': 'ROI और निवेश इनसाइट्स',
      'failedToUpdateAlertsWithError': 'अलर्ट अपडेट करने में विफल: {error}',
      'failedToDeleteWithError': 'हटाने में विफल: {error}',
      'searchSaved': 'खोज सेव हो गई',
      'deleteSearchTitle': 'खोज हटाएँ',
      'deleteSearchConfirm': '"{name}" हटाएँ?',
      'deleteAction': 'हटाएँ',
      'tapToSaveFirstSearch': 'अपनी पहली खोज सेव करने के लिए + टैप करें, वैकल्पिक कीवर्ड, लोकेशन और अधिकतम कीमत के साथ।',
      'currentHighestBid': 'वर्तमान सबसे ऊँची बोली',
      'minNextBid': 'न्यूनतम अगली बोली',
      'yourBidAmountInr': 'आपकी बोली राशि (₹ INR)',
      'enterAmount': 'राशि दर्ज करें',
      'minimumBidRequired': 'न्यूनतम आवश्यक बोली {amount} है',
      'confirmAndPlaceBid': 'पुष्टि करें और बोली लगाएँ',
      'bidPlaced': 'बोली लग गई!',
      'livePropertyAuctions': 'लाइव प्रॉपर्टी नीलामी',
      'liveNow': 'अभी लाइव',
      'upcomingTab': 'आने वाली',
      'pastAuctions': 'पिछली नीलामी',
      'noLiveAuctionsRightNow': 'अभी कोई लाइव नीलामी नहीं है',
      'noUpcomingAuctionsScheduled': 'कोई आने वाली नीलामी शेड्यूल नहीं है',
      'noPastAuctionsRecorded': 'कोई पिछली नीलामी दर्ज नहीं है',
      'liveBidding': 'लाइव बिडिंग',
      'highestBid': 'सबसे ऊँची बोली',
      'placeBid': 'बोली लगाएँ',
      'abovePrice': '{price} से ऊपर',
      'belowPrice': '{price} से नीचे',
      'allProperties': 'सभी प्रॉपर्टीज़',
      'reportIssue': 'समस्या रिपोर्ट करें',
      'newExpenseClaim': 'नया खर्च दावा',
      'addItem': 'आइटम जोड़ें',
      'submitClaim': 'दावा जमा करें',
      'myGoals': 'मेरे लक्ष्य',
      'updateLabel': 'अपडेट करें',
      'saveProgress': 'प्रगति सहेजें',
      'advanceRequestSubmitted': 'एडवांस अनुरोध जमा हो गया',
      'salaryAdvance': 'सैलरी एडवांस',
      'loanEmi': 'लोन (EMI)',
      'submitRequest': 'अनुरोध जमा करें',
      'applyForAdvanceLoan': 'एडवांस / लोन के लिए आवेदन करें',
      'encashmentRequestSubmitted': 'एन्कैशमेंट अनुरोध जमा हो गया',
      'submitEncashment': 'एन्कैशमेंट जमा करें',
      'encashLeave': 'छुट्टी एन्कैश करें',
      'overtimeRequestSubmitted': 'ओवरटाइम अनुरोध जमा हो गया',
      'requestOvertime': 'ओवरटाइम का अनुरोध करें',
      'couldNotEnroll': 'नामांकन नहीं हो सका। {error}',
      'couldNotMarkModuleComplete': 'मॉड्यूल पूरा मार्क नहीं हो सका। {error}',
      'enrollInThisCourse': 'इस कोर्स में नामांकन करें',
      'completeAction': 'पूरा करें',
      'linkCopied': 'लिंक कॉपी हो गया',
      'couldNotOpenTheLink': 'लिंक नहीं खुल सका',
      'openLabel': 'खोलें',
      'yearValue': 'वर्ष {year}',
      'generateLabel': 'जनरेट करें',
      'couldNotGetDownloadLink': 'डाउनलोड लिंक नहीं मिल सका। {error}',
      'downloadLinkNotAvailable': 'डाउनलोड लिंक उपलब्ध नहीं है।',
      'form16DownloadLinkLabel': 'आपका Form 16 डाउनलोड लिंक:',
      'form16LinkPortalNote': 'लिंक कंपनी वेब पोर्टल खोलता है और वहाँ साइन-इन मांग सकता है।',
      'form16Title': 'Form 16 - {year}',
      'rejectAction': 'अस्वीकार करें',
      'acceptAction': 'स्वीकार करें',
      'acceptSwapTitle': 'स्वैप स्वीकार करें?',
      'rejectSwapTitle': 'स्वैप अस्वीकार करें?',
      'acceptSwapMessage': 'आपकी शिफ्ट अनुरोधकर्ता के साथ स्वैप हो जाएगी।',
      'rejectSwapMessage': 'अनुरोधकर्ता को बताया जाएगा कि आपने मना किया।',
      'responseRecorded': 'प्रतिक्रिया दर्ज हो गई',
      'couldNotRespond': 'प्रतिक्रिया नहीं दे सके। {error}',
      'shiftSwapRequested': 'शिफ्ट स्वैप का अनुरोध किया गया',
      'couldNotRequestSwap': 'स्वैप का अनुरोध नहीं हो सका। {error}',
      'couldNotRequestSwapFallback': 'स्वैप का अनुरोध नहीं हो सका।',
      'requestShiftSwap': 'शिफ्ट स्वैप का अनुरोध करें',
      'colleagueEmployeeIdLabel': 'सहकर्मी कर्मचारी ID *',
      'enterValidEmployeeId': 'मान्य कर्मचारी ID दर्ज करें',
      'shiftSwapHint': 'अपने सहकर्मी से उनकी कर्मचारी ID पूछें। उन्हें स्वीकार/अस्वीकार का अनुरोध मिलेगा।',
      'swapDateLabel': 'स्वैप तारीख',
      'reasonLabel': 'कारण',
      'sendRequestLabel': 'अनुरोध भेजें',
      'commentAdded': 'टिप्पणी जोड़ी गई',
      'couldNotAddComment': 'टिप्पणी नहीं जोड़ सके। {error}',
      'grievanceClosed': 'शिकायत बंद की गई',
      'couldNotCloseGrievance': 'शिकायत बंद नहीं हो सकी। {error}',
      'closeAndRate': 'बंद करें और रेट करें',
      'addComment': 'टिप्पणी जोड़ें',
      'closeGrievanceTitle': 'शिकायत बंद करें',
      'closeGrievanceAction': 'शिकायत बंद करें',
      'couldNotSubmitGrievance': 'शिकायत जमा नहीं हो सकी। {error}',
      'submitGrievance': 'शिकायत जमा करें',
      'raiseGrievance': 'शिकायत दर्ज करें',
      'replySent': 'जवाब भेजा गया',
      'couldNotSendReply': 'जवाब नहीं भेज सके। {error}',
      'ticketClosed': 'टिकट बंद किया गया',
      'couldNotCloseTicket': 'टिकट बंद नहीं हो सका। {error}',
      'closeTicket': 'टिकट बंद करें',
      'sendReply': 'जवाब भेजें',
      'couldNotCreateTicket': 'टिकट नहीं बन सका। {error}',
      'createTicket': 'टिकट बनाएं',
      'closeTicketTitle': 'टिकट बंद करें?',
      'closeTicketMessage': 'आप इसे ऐप से दोबारा नहीं खोल पाएंगे।',
      'supportTicketCreatedSuccessfully': 'सपोर्ट टिकट सफलतापूर्वक बनाया गया',
      'failedToCreateTicket': 'टिकट बनाने में विफल: {error}',
      'offlineReplySavedWillSend': 'ऑफ़लाइन - जवाब सहेज लिया गया है और अपने आप भेजा जाएगा।',
      'couldNotSendReplyWithError': 'जवाब नहीं भेज सके: {error}',
      'smartLeadRouting': 'स्मार्ट लीड रूटिंग',
      'noAssociatesAvailable': 'कोई एसोसिएट उपलब्ध नहीं है',
      'routeLead': 'लीड रूट करें',
      'leadRoutedSuccessfully': 'लीड सफलतापूर्वक रूट हो गई',
      'noLeadsAvailableForTask': 'इस कार्य के लिए अभी कोई लीड उपलब्ध नहीं है',
      'aiEmployeeWorking': 'AI कर्मचारी काम कर रहा है...',
      'reviewAction': 'समीक्षा करें',
      'pleaseEnterPlotArea': 'कृपया प्लॉट क्षेत्र दर्ज करें',
      'aiPropertyValuationTitle': 'AI प्रॉपर्टी वैल्यूएशन',
      'additionalFeatures': 'अतिरिक्त सुविधाएँ',
      'calculateValuation': 'वैल्यूएशन निकालें',
      'boostYourListing': 'अपनी लिस्टिंग बूस्ट करें',
      'youAreAlreadyOnFreePlan': 'आप पहले से फ्री प्लान पर हैं',
      'upgradeFailed': 'अपग्रेड विफल: {error}',
      'paymentFailedWithError': 'भुगतान विफल: {error}',
      'paymentCancelled': 'भुगतान रद्द हुआ',
      'autoPayoutCenter': 'ऑटो पेआउट सेंटर',
      'totalPendingPayout': 'कुल लंबित पेआउट',
      'processingPayouts': 'पेआउट प्रोसेस हो रहे हैं...',
      'processAllPayoutsNow': 'अभी सभी पेआउट प्रोसेस करें',
      'failedToProcessPayouts': 'पेआउट प्रोसेस करने में विफल: {error}',
      'pleaseFillNameAndPhone': 'कृपया नाम और फोन नंबर भरें',
      'couldNotCreateLead': 'लीड नहीं बन सकी: {error}',
      'leadCreatedSuccessfully': 'लीड सफलतापूर्वक बनाई गई!',
      'voiceToLeadTitle': 'वॉइस से लीड',
      'createLeadAction': 'लीड बनाएं',
      'documentScannerTitle': 'डॉक्यूमेंट स्कैनर',
      'noDocumentSelected': 'कोई डॉक्यूमेंट चुना नहीं गया',
      'galleryLabel': 'गैलरी',
      'scanWithAi': 'AI से स्कैन करें',
      'noPaymentReceiptsYet': 'अभी कोई भुगतान रसीद नहीं है।',
      'totalCollectedReceipts': 'कुल संग्रह - {count} रसीद(ें)',
      'pleaseEnterPhoneNumber': 'कृपया फोन नंबर दर्ज करें',
      'callEnded': 'कॉल समाप्त हुई',
      'aiVoiceCallTitle': 'AI वॉइस कॉल',
      'startCall': 'कॉल शुरू करें',
      'endCallAction': 'समाप्त करें',
      'congratulationsTitle': 'बधाई हो!',
      'openAssociateDashboard': 'एसोसिएट डैशबोर्ड खोलें',
      'becomeAssociatePartnerTitle': 'एसोसिएट पार्टनर बनें',
      'apsDreamHomeAssociatePartner': 'APS Dream Home एसोसिएट पार्टनर',
      'youAreNowAssociatePartner': 'अब आप एसोसिएट पार्टनर हैं।',
      'upgradeCustomerToAssociateBody': 'अपने कस्टमर अकाउंट को एसोसिएट पार्टनर में अपग्रेड करें - एक ही अकाउंट, पूरा नेटवर्क।',
      'emiCollectionTitle': 'EMI संग्रह',
      'lateFeesLabel': 'लेट फीस',
      'startNavigation': 'नेविगेशन शुरू करें',
      'noLocationDataForCustomer': 'इस ग्राहक के लिए लोकेशन डेटा उपलब्ध नहीं है',
      'messageTemplates': 'संदेश टेम्पलेट',
      'performanceRewards': 'परफॉर्मेंस रिवॉर्ड्स',
      'targetValue': 'लक्ष्य: {value}',
      'markAsAvailable': 'उपलब्ध मार्क करें',
      'markAsSold': 'बिक गया मार्क करें',
      'putOnHold': 'होल्ड पर रखें',
      'markAsPending': 'पेंडिंग मार्क करें',
      'loginWithMobileToChatSeller': 'विक्रेता से चैट करने के लिए कृपया अपने मोबाइल नंबर से लॉगिन करें।',
      'couldNotReachSellerNow': 'अभी विक्रेता तक नहीं पहुँच सके।',
      'sellerNotifiedTapChat': 'विक्रेता को सूचना भेज दी गई है। बातचीत जारी रखने के लिए लिस्टिंग पर चैट टैप करें।',
      'sellerLabel': 'विक्रेता: {name}',
      'restartDiscovery': 'डिस्कवरी फिर से शुरू करें',
      'bookPriorityNriCall': 'प्राथमिकता NRI कॉल बुक करें',
      'nriFaqHeading': 'अक्सर पूछे जाने वाले प्रश्न (FEMA और टैक्स)',
      'pleaseEnterEmailAddress': 'कृपया ईमेल पता दर्ज करें',
      'emailClassificationTitle': 'ईमेल वर्गीकरण',
      'classifyEmail': 'ईमेल वर्गीकृत करें',
      'myColonyHeatmap': 'मेरी कॉलोनी हीटमैप',
      'noLeadsAssignedToColonyYet': 'अभी कोई लीड किसी कॉलोनी में असाइन नहीं हुई है।',
      'noUnreadNotifications': 'कोई अनपढ़ी सूचना नहीं',
      'noReadNotifications': 'कोई पढ़ी हुई सूचना नहीं',
      'readWillAppearHere': 'पढ़ी हुई सूचनाएँ यहाँ दिखेंगी',
      'selectedCount': '{n} चुनी गईं',
      'justNow': 'अभी',
      'yesterday': 'कल',
      'minutesAgo': '{n} मिनट पहले',
      'hoursAgo': '{n} घंटे पहले',
      'searchHint': 'कॉलोनी, प्लॉट, जगह खोजें...',
      'actionColonies': 'कॉलोनियाँ',
      'actionPlots': 'प्लॉट',
      'actionProperties': 'प्रॉपर्टी',
      'actionEmiCalc': 'EMI कैल्क',
      'actionPost': 'पोस्ट',
      'seeAll': 'सभी देखें',
      'freeSiteVisit': 'मुफ़्त साइट विज़िट',
      'bookFreeVisitTitle': 'मुफ़्त साइट विज़िट बुक करें',
      'bookFreeVisitSubtitle':
          'अपनी सुविधा की कॉलोनी और समय चुनें — हमारी टीम विज़िट कन्फर्म करेगी। अपना फ्यूचर प्लॉट खुद देखें।',
      'bookFreeVisitCta': 'मुफ़्त विज़िट बुक करें',
      'maintenance': 'मेंटेनेंस',
      'toolsQuickServices': 'टूल्स और सेवाएँ',
      'featuredColonies': 'चुनिंदा कॉलोनियाँ',
      'explorePremium': 'हमारे प्रीमियम प्रोजेक्ट्स देखें',
      'support': 'सहायता',
      'online': 'ऑनलाइन',
      'offline': 'ऑफ़लाइन',
      'sync': 'सिंक',
      'syncNow': 'अभी सिंक करें',
      'syncing': 'सिंक हो रहा है...',
      'synced': 'सिंक हो गया',
      'syncFailed': 'सिंक फेल',
      'pendingStatus': 'बाकी',
      'idleStatus': 'निष्क्रिय',
      'failedShort': 'फेल',
      'retrySync': 'फिर सिंक करें',
      'pendingSync': 'सिंक बाकी',
      'syncNowLabel': 'अभी सिंक करें',
      'showingCachedData': 'सेव्ड डेटा दिख रहा है। ऑनलाइन होने पर नीचे खींचकर रिफ्रेश करें।',
      'failedUploadsTapRetry': 'कुछ अपलोड फेल - दोबारा कोशिश के लिए टैप करें',
      'noFailedUploads': 'दोबारा कोशिश करने के लिए कोई फेल अपलोड नहीं',
      'retryingUploads': '{n} फेल अपलोड की दोबारा कोशिश हो रही है...',
      'execConsultationScheduler': 'एग्ज़ीक्यूटिव कंसल्टेशन शेड्यूलर',
      'vipExecutiveSession': 'VIP एग्ज़ीक्यूटिव सेशन',
      'vipExecutiveSessionHint':
          'APS कॉर्पोरेट हेडक्वार्टर में सीनियर लीगल काउंसल और डायरेक्टर्स से मिलें।',
      'meetingNotesHint':
          'जैसे: कॉर्नर प्लॉट 14 की रजिस्ट्री प्रक्रिया के बारे में पूछना है',
      'confirmExecAppointment': 'एग्ज़ीक्यूटिव अपॉइंटमेंट कन्फर्म करें',
      'yourScheduledConsultations': 'आपकी शेड्यूल्ड कंसल्टेशन',
      'selectTypeAndSlot': 'कृपया कंसल्टेशन का प्रकार और समय चुनें',
      'appointmentBooked': 'अपॉइंटमेंट बुक हो गया!',
      'nriDeskTitle': 'NRI ग्लोबल इन्वेस्टर डेस्क',
      'investAnywhere': 'दुनिया में कहीं से भी निवेश करें',
      'femaNote':
          'FEMA नियम NRI/OCI को भारत में आवासीय प्रॉपर्टी खरीदने की अनुमति देते हैं। हमारी लीगल डेस्क POA, रेमिटेंस और रजिस्ट्री कागज़ात में मदद करती है।',
      'chatWithNriDesk': 'NRI डेस्क से चैट करें',
      'remoteRegistryPoa': 'पावर ऑफ अटॉर्नी (POA) से रिमोट रजिस्ट्री',
      'requestPriorityConsult': 'प्राथमिकता NRI वीडियो कंसल्टेशन का अनुरोध करें',
      'requestPriorityConsultHint':
          'हमारी NRI डेस्क टीम के साथ 1-on-1 वीडियो कॉल शेड्यूल करें।',
      'countryOfResidence': 'निवास देश',
      'passportOci': 'पासपोर्ट / OCI नंबर (वैकल्पिक)',
      'nriInquiryRegistered': 'पूछताछ दर्ज हो गई! हमारी NRI डेस्क संपर्क करेगी।',
      'nriInquiryNotSaved': 'पूछताछ सेव नहीं हुई। दोबारा कोशिश करें।',
      'indicativeExchangeRates': 'अनुमानित एक्सचेंज रेट',
      'ratesSnapshotHint':
          'ये रेट सिर्फ़ अनुमान हैं - रेमिटेंस के समय आपका बैंक जो रेट कन्फर्म करेगा वही लागू होगा।',
      'farmerDeskTitle': 'किसान और लैंड पार्टनर डेस्क',
      'offerLandParcel': 'अधिग्रहण के लिए ज़मीन का पार्सल दें',
      'directSettlementHint':
          'APS Dream Home के साथ अधिकतम बाज़ार मूल्य पर सीधा निपटान।',
      'khasraLabel': 'खसरा / गाटा संख्या *',
      'khasraHint': 'जैसे 524/1 और 524/2',
      'landAreaLabel': 'क्षेत्रफल *',
      'landAreaHint': 'जैसे 4.5',
      'villageTehsilLabel': 'गाँव और तहसील *',
      'villageTehsilHint': 'जैसे मोहद्दीपुर, तहसील सदर',
      'expectedPriceLabel': 'अपेक्षित कीमत (₹ कुल / एकड़)',
      'expectedPriceHint': 'जैसे 3500000',
      'remarksRoadLabel': 'टिप्पणी / सड़क की चौड़ाई',
      'remarksRoadHint': 'जैसे 40 फीट पक्की सड़क, एक ही मालिक',
      'enterKhasraArea': 'कृपया खसरा संख्या और क्षेत्रफल भरें',
      'submitLandInspection': 'निरीक्षण के लिए ज़मीन भेजें',
      'submitted': 'सबमिट हो गया!',
      'totalLandPartnered': 'कुल भागीदारी वाली ज़मीन',
      'offerLandCta': 'ज़मीन दें',
      'compensationReceived': 'मिला मुआवज़ा',
      'pendingDisbursal': 'बाकी भुगतान',
      'landownerGuarantees': 'ज़मीन मालिक को गारंटी',
      'registeredLandHoldings': 'रजिस्टर्ड ज़मीन',
      'digitalPassbook': 'डिजिटल पासबुक और प्रीपे',
      'couldNotLoadPassbook': 'पासबुक लोड नहीं हो सकी।',
      'plotPassbookSummary': 'प्लॉट पासबुक सारांश',
      'verificationOnRequest': 'माँग पर वेरिफिकेशन',
      'totalPlotValue': 'कुल प्लॉट मूल्य',
      'totalPaidLabel': 'कुल भुगतान',
      'balanceDues': 'बाकी राशि',
      'prepaymentSimulator': 'प्रीपे बचत सिम्युलेटर',
      'prepaymentSimulatorHint':
          'स्लाइड करके देखें कि प्रीपे करने से कितना ब्याज और समय बचेगा:',
      'prepayExtraAmount': 'अतिरिक्त प्रीपे राशि:',
      'calculateSavings': 'बचत निकालें',
      'officialPassbook': 'आधिकारिक पासबुक स्टेटमेंट',
      'caBankVerified': 'CA और बैंक से वेरिफाइड लेजर (बारकोड सहित)',
      'statementUnavailable': 'इस बुकिंग का स्टेटमेंट अभी उपलब्ध नहीं है।',
      'tenureSaved': '{n} महीने की अवधि बची',
      'interestSaved': 'ब्याज बचत: ₹{x}',
      'digitalAllotmentDesk': 'डिजिटल अलॉटमेंट डेस्क',
      'officialAllotmentLetter': 'आधिकारिक प्लॉट अलॉटमेंट लेटर',
      'allotmentLetterHint':
          'प्लॉट का नाप देखें और OTP से पुष्टि करके अपना अलॉटमेंट डीड लॉक करें।',
      'myAllotmentCertificates': 'मेरे अलॉटमेंट सर्टिफिकेट',
      'allottedSigned': 'अलॉट और साइन हो गया',
      'pendingAcceptance': 'स्वीकृति बाकी',
      'plotArea': 'प्लॉट क्षेत्रफल',
      'totalValue': 'कुल मूल्य',
      'downloadSignedLetter': 'साइन किया अलॉटमेंट लेटर डाउनलोड करें (PDF)',
      'downloading': 'डाउनलोड हो रहा है...',
      'authenticateAcceptAllotment': 'OTP से पुष्टि करके अलॉटमेंट स्वीकारें',
      'otpDialogHint':
          'इस अलॉटमेंट की स्वीकृति के लिए आपको भेजा गया 6 अंकों का OTP भरें।',
      'invalidOtp': 'कृपया सही OTP भरें',
      'authenticateSign': 'पुष्टि करके साइन करें',
      'allotmentAccepted': 'अलॉटमेंट सफलतापूर्वक स्वीकार हो गया!',
      'allotmentDownloadError': 'अलॉटमेंट लेटर डाउनलोड नहीं हो सका। दोबारा कोशिश करें।',
      'acceptAllotmentTitle': 'अलॉटमेंट स्वीकारें: {plot}',
      'statProperties': 'प्रॉपर्टी',
      'statBookings': 'बुकिंग',
      'statSaved': 'सेव्ड',
      'kycVerification': 'KYC वेरिफिकेशन',
      'kycVerified': 'KYC वेरिफाइड',
      'kycUnderReview': 'KYC समीक्षा में',
      'kycNotStarted': 'KYC शुरू नहीं हुआ',
      'kycVerifiedHint': 'आपकी पहचान वेरिफाइ हो चुकी है',
      'kycUnderReviewHint': 'डॉक्यूमेंट्स की समीक्षा हो रही है',
      'kycNotStartedHint': 'सभी सुविधाओं के लिए KYC पूरा करें',
      'logout': 'लॉगआउट',
      'logoutConfirm': 'क्या आप लॉगआउट करना चाहते हैं?',
      'cancel': 'रद्द करें',
      'personalInformation': 'व्यक्तिगत जानकारी',
      'fieldFullName': 'पूरा नाम',
      'fieldEmail': 'ईमेल',
      'fieldPhone': 'फोन',
      'saveChanges': 'बदलाव सेव करें',
      'labelName': 'नाम',
      'notSet': 'सेट नहीं',
      'notProvided': 'नहीं दिया',
      'bankDetails': 'बैंक विवरण',
      'editAction': 'बदलें',
      'addAction': 'जोड़ें',
      'bankName': 'बैंक का नाम',
      'accountLast4': 'खाता (आखिरी 4)',
      'ifscCode': 'IFSC कोड',
      'upiId': 'UPI ID',
      'newAccountBlankKeep': 'नया खाता (खाली छोड़ें तो पुराना रहेगा)',
      'accountNumber': 'खाता संख्या',
      'upiOptional': 'UPI ID (वैकल्पिक)',
      'saveBankDetails': 'बैंक विवरण सेव करें',
      'noBankDetails': 'अभी कोई बैंक विवरण नहीं',
      'addBankDetailsHint': 'आसान भुगतान के लिए बैंक विवरण जोड़ें',
      'addressTitle': 'पता',
      'addressLine': 'पता पंक्ति',
      'city': 'शहर',
      'state': 'राज्य',
      'pincode': 'पिनकोड',
      'saveAddress': 'पता सेव करें',
      'noAddressAdded': 'अभी कोई पता नहीं',
      'cityState': 'शहर / राज्य',
      'notificationPreferencesTitle': 'नोटिफिकेशन सेटिंग्स',
      'multiChannelAlertCenter': 'मल्टी-चैनल अलर्ट सेंटर',
      'notificationPreferencesHint':
          'चुनें कि बुकिंग, रसीद और रजिस्ट्री अपडेट किस चैनल से आएँ।',
      'saveAllPreferences': 'सभी सेटिंग्स सेव करें',
      'saving': 'सेव हो रहा है...',
      'confirmRoleTitle': 'अपनी भूमिका कन्फर्म करें',
      'confirmRoleBody':
          'आप {role} के रूप में रजिस्टर कर रहे हैं। अगर गलत है तो वापस जाकर सही कार्ड चुनें।',
      'sponsorCodeRequired': 'एसोसिएट के लिए स्पॉन्सर / रेफरल कोड ज़रूरी है',
      'mySiteVisits': 'मेरी साइट विज़िट',
      'statusScheduled': 'शेड्यूल्ड',
      'statusConfirmed': 'कन्फर्म',
      'statusCompleted': 'पूरी हुई',
      'statusCancelled': 'रद्द',
      'pendingSyncLabel': 'सिंक बाकी',
      'completeVisit': 'पूरा करें',
      'checkIn': 'चेक-इन करें',
      'reschedule': 'रीशेड्यूल',
      'rateVisit': 'विज़िट को रेट करें',
      'noSiteVisits': 'कोई साइट विज़िट नहीं',
      'bookSiteVisit': 'साइट विज़िट बुक करें',
      'supportTickets': 'सपोर्ट टिकट',
      'newTicket': 'नया टिकट',
      'statTotal': 'कुल',
      'statOpen': 'खुले',
      'statInProgress': 'चल रहे',
      'categoryLabel': 'श्रेणी',
      'priorityLabel': 'प्राथमिकता',
      'subjectLabel': 'विषय',
      'messageLabel': 'संदेश',
      'noSupportTickets': 'कोई सपोर्ट टिकट नहीं',
      'statusOpen': 'खुला',
      'statusInProgress': 'चल रहा',
      'statusResolved': 'सुलझा',
      'statusClosed': 'बंद',
      'myFavorites': 'मेरे फेवरेट',
      'signInToViewFavorites': 'फेवरेट देखने के लिए साइन इन करें',
      'favoritesSignInHint':
          'अपनी पसंदीदा प्रॉपर्टी सेव करें और किसी भी डिवाइस से देखें',
      'signIn': 'साइन इन',
      'noFavoritesYet': 'अभी कोई फेवरेट नहीं',
      'favoritesEmptyHint':
          'किसी भी प्रॉपर्टी पर दिल के निशान को दबाकर\nउसे यहाँ सेव करें',
      'browseProperties': 'प्रॉपर्टी देखें',
      'removedFromFavorites': 'फेवरेट से हटा दिया',
      'untitledProperty': 'बिना नाम की प्रॉपर्टी',
      'noFavoritesIn': '{f} में कोई सेव्ड नहीं',
      'paymentNotCompletedTitle': 'भुगतान पूरा नहीं हुआ',
      'paymentNotCompletedBody':
          'आपका प्लॉट अभी hold पर है। आप भुगतान दोबारा शुरू कर सकते हैं या प्लॉट दूसरों के लिए छोड़ सकते हैं।',
      'releasePlotAction': 'प्लॉट छोड़ें',
      'resumePaymentAction': 'भुगतान दोबारा करें',
      'plotReleased': 'प्लॉट छोड़ दिया - अब दोबारा बुकिंग के लिए उपलब्ध है',
      'plotReleaseFailed':
          'प्लॉट का hold नहीं छूटा। यह अपने आप एक्सपायर हो जाएगा।',
      'savedSearches': 'सेव्ड सर्च',
      'saveSearch': 'सर्च सेव करें',
      'searchNameLabel': 'सर्च का नाम *',
      'searchGardensLabel': 'गार्डन / प्रॉपर्टी खोजें',
      'keywordLabel': 'कीवर्ड (वैकल्पिक)',
      'keywordHint': 'जैसे corner, near airport',
      'locationColonyLabel': 'जगह / कॉलोनी (वैकल्पिक)',
      'maxPriceLabel': 'अधिकतम कीमत ₹ (वैकल्पिक)',
      'emailAlerts': 'ईमेल अलर्ट',
      'searchDeleted': 'सर्च हटा दिया',
      'searchNameRequired': 'सर्च का नाम ज़रूरी है',
      'couldNotSaveSearch': 'सर्च सेव नहीं हो सका',
      'noSavedSearches': 'अभी कोई सेव्ड सर्च नहीं',
      'festiveOffers': 'त्योहार ऑफर',
      'noLiveOffers': 'अभी कोई लाइव ऑफर नहीं -\nजल्द फिर देखें।',
      'festivalSpecialDeals': 'त्योहार स्पेशल डील्स',
      'shareCodeHint':
          'कोड परिवार के साथ शेयर करें - बुकिंग के समय छूट अपने-आप लगेगी',
      'noExpiryDate': 'कोई एक्सपायरी नहीं',
      'validTill': '{d} तक मान्य',
      'expired': 'एक्सपायर हो गया',
      'endsToday': 'आज खत्म!',
      'endsTomorrow': 'कल खत्म',
      'endsInDays': '{n} दिनों में खत्म',
      'promoCodeCopied': 'प्रोमो कोड "{code}" कॉपी हो गया - बुकिंग में इस्तेमाल करें!',
      'bookVisitTitle': 'मुफ़्त साइट विज़िट बुक करें',
      'myVisits': 'मेरी विज़िट',
      'freeGuidedVisit': 'मुफ़्त गाइडेड साइट विज़िट',
      'freeGuidedVisitHint':
          'हमारा एग्ज़ीक्यूटिव आपकी विज़िट और पिकअप के लिए कॉल करेगा। प्लॉट सलाहकार के साथ मुफ़्त गाइडेड टाउनशिप वॉकथ्रू।',
      'sectionSelectTownship': '1. टाउनशिप / कॉलोनी चुनें',
      'coloniesLoading': 'कॉलोनियाँ लोड हो रही हैं...',
      'sectionDateTime': '2. पसंदीदा तारीख़ और समय',
      'sectionPickup': '3. पिकअप सहायता',
      'pickupQuestion': 'पिकअप चाहिए?',
      'pickupHint':
          'हमारा एग्ज़ीक्यूटिव आपके और परिवार के लिए पिकअप और ड्रॉप की व्यवस्था के लिए कॉल करेगा',
      'pickupAddressHint': 'गोरखपुर में अपना पिकअप घर / लैंडमार्क पता लिखें',
      'sectionVisitorDetails': '4. विज़िटर की जानकारी',
      'fullNameLabel': 'पूरा नाम *',
      'mobileWhatsappLabel': 'मोबाइल नंबर (WhatsApp) *',
      'confirmFreeVisit': 'मुफ़्त साइट विज़िट कन्फर्म करें',
      'namePhoneRequired': 'कृपया अपना नाम और मोबाइल नंबर भरें',
      'visitScheduled': 'विज़िट शेड्यूल हो गई!',
      'ok': 'ठीक है',
      'visitDateLine': '📅 तारीख़: {date}, समय {slot}',
      'pickupLine': '🚗 पिकअप: {where}',
      'myDocuments': 'मेरे डॉक्यूमेंट्स',
      'uploadDocument': 'डॉक्यूमेंट अपलोड करें',
      'takePhoto': 'फोटो खींचें',
      'takePhotoHint': 'कैमरे से डॉक्यूमेंट की फोटो लें',
      'chooseGallery': 'गैलरी से चुनें',
      'chooseGalleryHint': 'पहले से मौजूद डॉक्यूमेंट इमेज चुनें',
      'chooseFile': 'फाइल चुनें',
      'chooseFileHint': 'फाइलों से PDF, DOC या इमेज',
      'documentType': 'डॉक्यूमेंट का प्रकार',
      'docTypeIdentity': 'पहचान (PAN/आधार)',
      'docTypeAgreement': 'एग्रीमेंट',
      'docTypeReceipt': 'रसीद',
      'docTypeOther': 'अन्य',
      'documentUploaded': 'डॉक्यूमेंट अपलोड हो गया — verification बाकी है',
      'noDocumentsYet': 'अभी कोई डॉक्यूमेंट नहीं',
      'noDocumentsHint': 'अपने KYC और बुकिंग डॉक्यूमेंट्स यहाँ अपलोड करें।',
      'paymentHistoryTitle': 'भुगतान इतिहास',
      'couldNotLoadPaymentHistory':
          'भुगतान इतिहास लोड नहीं हो सका। नीचे खींचकर दोबारा कोशिश करें।',
      'noPaymentsYet': 'अभी कोई भुगतान नहीं',
      'totalPaid': 'कुल भुगतान',
      'paymentTransactions': 'भुगतान लेन-देन',
      'entriesCount': '{n} प्रविष्टियाँ',
      'noEntriesInBatch': 'इस बैच में कोई एंट्री नहीं।',
      'beneficiaryLabel': 'लाभार्थी {id}',
      'labelBooking': 'बुकिंग',
      'labelMethod': 'माध्यम',
      'labelTxnId': 'ट्रांजैक्शन ID',
      'receiptLabel': 'रसीद',
      'labelDate': 'तारीख़',
      'myBookingsTitle': 'मेरी बुकिंग',
      'activeLabel': 'सक्रिय',
      'failedToLoadBookings': 'बुकिंग लोड नहीं हो सकीं',
      'noBookingsFound': 'कोई बुकिंग नहीं मिली',
      'bookPlotToStart': 'शुरू करने के लिए प्लॉट बुक करें',
      'browseColonies': 'कॉलोनियाँ देखें',
      'noActiveBookings': 'कोई सक्रिय बुकिंग नहीं',
      'noCompletedBookings': 'कोई पूरी हुई बुकिंग नहीं',
      'noBookingsAll': 'कोई बुकिंग नहीं',
      'noActiveBookingsHint': 'आपकी कोई सक्रिय बुकिंग नहीं है',
      'completedBookingsHint': 'पूरी हुई बुकिंग यहाँ दिखेंगी',
      'holdExpired': 'प्लॉट होल्ड खत्म — दोबारा ब्लॉक करने के लिए भुगतान करें',
      'holdExpiresIn':
          'प्लॉट होल्ड {h} घंटे {m} मिनट में खत्म — टोकन भरकर पक्का करें',
      'cancelBookingTitle': 'बुकिंग रद्द करें?',
      'cancelBookingBody':
          'बुकिंग #{n} रद्द हो जाएगी। यह कार्रवाई वापस नहीं होती। रिफंड की प्रक्रिया वेब डेस्क पर होती है।',
      'noShort': 'नहीं',
      'cancelBookingAction': 'बुकिंग रद्द करें',
      'bookingCancelled': 'बुकिंग रद्द हो गई',
      'cancelNotDone': 'रद्द नहीं हुआ',
      'cancelFailed': 'रद्द नहीं हो सका: {e}',
      'bookedOn': 'बुकिंग तारीख़: {d}',
      'amountLabel': 'राशि',
      'registryLabel': 'रजिस्ट्री',
      'payNow': 'अभी भुगतान करें',
      'receiptAfterPayment': 'अंतिम भुगतान की पुष्टि के बाद रसीद उपलब्ध होगी',
      'plotBookingFallback': 'प्लॉट बुकिंग',
      'messagesTitle': 'मैसेज',
      'refresh': 'रीफ़्रेश',
      'couldNotLoadMessages': 'मैसेज लोड नहीं हो सके',
      'couldNotLoadMessagesPull':
          'मैसेज लोड नहीं हो सके। नीचे खींचकर दोबारा कोशिश करें।',
      'noMessageThreads': 'अभी कोई मैसेज थ्रेड नहीं',
      'noMessageThreadsHint':
          'आपकी लिस्टेड प्रॉपर्टी पर आई पूछताछ — और जिन प्रॉपर्टी के लिए आपने पूछा, उनके जवाब — यहाँ दिखेंगे।',
      'propertyEnquiry': 'प्रॉपर्टी पूछताछ',
      'noMessagesYet': 'अभी कोई मैसेज नहीं',
      'otherPartyNoAccount':
          'दूसरे पक्ष का अभी अकाउंट नहीं है — उन्हें SMS/WhatsApp से सूचना दी जाएगी।',
      'couldNotSendMessage': 'मैसेज भेजा नहीं जा सका',
      'couldNotSend': 'भेजा नहीं जा सका: {e}',
      'noMessagesSayHello': 'अभी कोई मैसेज नहीं। नीचे हैलो कहें।',
      'you': 'आप',
      'otherParty': 'दूसरा पक्ष',
      'typeMessageHint': 'मैसेज लिखें…',
      'send': 'भेजें',
      'walletFeatEmi': 'वॉलेट से EMI भरें',
      'walletFeatReferral': 'रेफरल कमाई देखें',
      'walletFeatWithdrawal': 'बैंक निकासी का अनुरोध करें',
      'walletFeatBooking': 'नई बुकिंग में वॉलेट लगाएँ',
      'walletFeatSupport': 'प्राथमिक ग्राहक सहायता',
      'walletFeatAutoEmi': 'ऑटो EMI कटौती',
      'walletFeatAnalytics': 'विस्तृत कमाई एनालिटिक्स',
      'walletFeatManager': 'समर्पित रिलेशनशिप मैनेजर',
      'walletFeatVip': 'खास VIP ऑफर',
      'walletFeatZeroFee': 'शून्य निकासी शुल्क',
      'failedToStartPayment': 'भुगतान शुरू नहीं हो सका',
      'paymentOrderIncomplete': 'भुगतान ऑर्डर अधूरा है। दोबारा कोशिश करें।',
      'paymentFailedToStart': 'भुगतान शुरू नहीं हो सका: {e}',
      'walletActivated': 'वॉलेट एक्टिवेट हो गया!',
      'activationFailed': 'एक्टिवेशन फेल: {m}',
      'unknownError': 'अज्ञात गड़बड़ी',
      'verificationFailed': 'वेरिफिकेशन फेल: {e}',
      'paymentFailed': 'भुगतान फेल: {m} (कोड {c})',
      'cancelledLabel': 'रद्द किया गया',
      'externalWalletSelected': 'एक्सटर्नल वॉलेट चुना गया: {w}',
      'activateWallet': 'वॉलेट चालू करें',
      'back': 'वापस',
      'unlockYourWallet': 'अपना वॉलेट अनलॉक करें',
      'unlockWalletHint':
          'वॉलेट से EMI भरें, बैंक में निकासी करें, नई बुकिंग में एडजस्ट करें और हर रेफरल रुपया ट्रैक करें।',
      'activePlan': 'सक्रिय: {name}',
      'walletFallback': 'वॉलेट',
      'activatedOn': 'एक्टिवेट: {d}',
      'packageLabel': 'पैकेज',
      'pricePerYear': '₹{p} / वर्ष',
      'mostPopular': 'सबसे लोकप्रिय',
      'referralReward':
          'दोस्त को रेफर करें — एक्टिवेट होने पर ₹{amt} कमाएँ ({p}%{l2})',
      'referralRewardL2': ' + {p}% L2',
      'alreadyActive': 'पहले से सक्रिय',
      'processing': 'हो रहा है...',
      'activateFor': '₹{amt} में एक्टिवेट करें',
      'walletActivationNote':
          'वॉलेट एक्टिवेशन से EMI भुगतान, निकासी और रेफरल ट्रैकिंग खुलती है। आपके एक्टिवेट करने पर आपका रेफरर इनाम कमाता है।',
      'referralEarningsTitle': 'रेफरल कमाई',
      'shareMessage': 'मेरे रेफरल कोड {c} से APS Dream Home जॉइन करें!',
      'shareMessageWithLink':
          'मेरे रेफरल कोड {c} से APS Dream Home जॉइन करें!\n{url}',
      'referralLinkCopied': 'रेफरल लिंक क्लिपबोर्ड पर कॉपी हो गया',
      'yourReferralCode': 'आपका रेफरल कोड',
      'share': 'शेयर करें',
      'copyLink': 'लिंक कॉपी करें',
      'totalReferrals': 'कुल रेफरल',
      'activeBooked': 'सक्रिय (बुक हुए)',
      'totalEarned': 'कुल कमाई',
      'thisMonth': 'इस महीने',
      'withdrawEarnings': 'कमाई निकालें',
      'withdrawTitle': 'रेफरल कमाई निकालें',
      'totalEarnedSoFar': 'अब तक कुल कमाई: ₹{amt}',
      'withdrawHint':
          'कम से कम ₹100। स्वीकृत कमाई में से उतना ही निकाला जा सकता है जितना उपलब्ध है — सर्वर बैलेंस जाँचेगा।',
      'amountRupeesLabel': 'राशि (₹)',
      'requestWithdrawal': 'निकासी का अनुरोध करें',
      'minWithdrawal': 'कम से कम ₹100 की निकासी हो सकती है',
      'withdrawalSubmitted':
          'निकासी का अनुरोध भेज दिया गया। फाइनेंस इसे आपके बैंक खाते में प्रोसेस करेगा।',
      'couldNotSubmitRequest': 'अनुरोध भेजा नहीं जा सका',
      'couldNotSubmit': 'भेजा नहीं जा सका: {e}',
      'earningsBySource': 'स्रोत के अनुसार कमाई',
      'noReferralEarnings':
          'अभी कोई रेफरल कमाई नहीं।\nअपना कोड शेयर करना शुरू करें!',
      'earningsCountOne': '{n} कमाई',
      'earningsCountMany': '{n} कमाई',
      'recentActivity': 'हाल की गतिविधि',
      'noRecentActivity': 'अभी कोई हाल की रेफरल गतिविधि नहीं',
      'leaderboard': 'लीडरबोर्ड',
      'myRank': 'मेरी रैंक #{n}',
      'noRankings': 'अभी कोई रैंकिंग नहीं — यहाँ दिखने के लिए दोस्तों को रेफर करें।',
      'userLabel': 'यूज़र',
      // Booking confirmation
      'couldNotLoadBookingPull':
          'बुकिंग लोड नहीं हो सकी। दोबारा कोशिश के लिए नीचे खींचें।',
      'bookingConfirmationTitle': 'बुकिंग कन्फर्मेशन',
      'bookingNotFound': 'बुकिंग नहीं मिली',
      'bookingNotFoundHint':
          'यह बुकिंग मौजूद नहीं है या आपके खाते से जुड़ी नहीं है।',
      'viewMyBookings': 'मेरी बुकिंग देखें',
      'bookingNumberLabel': 'बुकिंग नंबर',
      'bookingIdLabel': 'बुकिंग ID',
      'statusLabel': 'स्थिति',
      'paymentStatusLabel': 'भुगतान स्थिति',
      'propertyLabel': 'प्रॉपर्टी',
      'bookedByLabel': 'बुक करने वाला',
      'bookingDateLabel': 'बुकिंग तारीख़',
      'totalAmountLabel': 'कुल राशि',
      'paidSoFarLabel': 'अब तक भुगतान',
      'balanceDueLabel': 'बाकी राशि',
      'nothingDue': 'कुछ बाकी नहीं',
      'bookingCancelledTitle': 'बुकिंग रद्द',
      'bookingReceived': 'बुकिंग मिल गई',
      'bookingConfirmed': 'बुकिंग कन्फर्म',
      'bookingPendingHint':
          'हमारी टीम आपकी बुकिंग और भुगतान जाँचकर उसे कन्फर्म करेगी।',
      'bookingSummaryHint':
          'यह आपकी बुकिंग का सारांश है। इसे संदर्भ के लिए रखें।',
      'payAmount': '{amt} भुगतान करें',
      'trackViaInquiries': 'मेरी पूछताछ से ट्रैक करें',
      'bookingTokenBalance': 'बुकिंग टोकन/बाकी राशि — {ref}',
      // KYC status
      'kycStatusTitle': 'KYC स्थिति',
      'refreshStatus': 'स्थिति रिफ्रेश करें',
      'noKycData': 'कोई KYC डेटा नहीं मिला',
      'startKycHint': 'अपना KYC वेरिफिकेशन शुरू करें',
      'startKyc': 'KYC शुरू करें',
      'kycCompletedTitle': 'KYC पूरा हुआ',
      'kycRejectedTitle': 'KYC रिजेक्ट हुआ',
      'kycInProgressTitle': 'KYC चल रहा है',
      'kycPendingTitle': 'KYC बाकी है',
      'statusLine': 'स्थिति: {s}',
      'verifiedOn': 'वेरिफाइड: {d}',
      'verificationSteps': 'वेरिफिकेशन के चरण',
      'stepPanVerification': 'PAN वेरिफिकेशन',
      'stepAadhaarVerification': 'आधार वेरिफिकेशन',
      'stepDocumentUpload': 'डॉक्यूमेंट अपलोड',
      'stepFaceMatching': 'फेस मैचिंग',
      'stepVideoKyc': 'वीडियो KYC',
      'doneLabel': 'पूरा',
      'kycDetailsTitle': 'KYC विवरण',
      'kycIdLabel': 'KYC ID',
      'createdAtLabel': 'बनाया गया',
      'verifiedAtLabel': 'वेरिफाइ किया गया',
      'panNumberLabel': 'PAN नंबर',
      'aadhaarNumberLabel': 'आधार नंबर',
      'activityTimeline': 'गतिविधि टाइमलाइन',
      'timelineKycInitiated': 'KYC शुरू हुआ',
      'timelineKycInitiatedDesc': 'KYC वेरिफिकेशन प्रक्रिया शुरू हुई',
      'timelinePanVerified': 'PAN वेरिफाइ हुआ',
      'timelinePanVerifiedDesc': 'PAN कार्ड सफलतापूर्वक वेरिफाइ हुआ',
      'timelineAadhaarVerified': 'आधार वेरिफाइ हुआ',
      'timelineAadhaarVerifiedDesc': 'OTP से आधार वेरिफाइ हुआ',
      'timelineDocumentsUploaded': 'डॉक्यूमेंट्स अपलोड हुए',
      'timelineDocumentsUploadedDesc':
          'सभी डॉक्यूमेंट्स सफलतापूर्वक अपलोड हुए',
      'timelineKycCompletedDesc': 'सभी वेरिफिकेशन चरण पूरे हुए',
      'verifiedShort': 'वेरिफाइड',
      'uploadedShort': 'अपलोड हुआ',
      'continueKyc': 'KYC जारी रखें',
      'downloadKycCertificate': 'KYC सर्टिफिकेट डाउनलोड करें',
      'shareKycStatus': 'KYC स्थिति शेयर करें',
      // Plot booking form
      'bookPlotTitle': 'प्लॉट बुक करें',
      'plotNotFound': 'प्लॉट नहीं मिला',
      'customerDetails': 'ग्राहक विवरण',
      'pleaseEnterName': 'कृपया अपना नाम भरें',
      'phoneNumberRequired': 'फोन नंबर *',
      'pleaseEnterPhone': 'कृपया फोन नंबर भरें',
      'pleaseEnter10Digit': 'कृपया सही 10 अंकों का नंबर भरें',
      'emailAddressLabel': 'ईमेल पता',
      'paymentPlan': 'भुगतान योजना',
      'tokenAmount': 'टोकन राशि',
      'tokenSubtitle': 'प्लॉट ब्लॉक करने के लिए 10% भरें',
      'fullPayment': 'पूरा भुगतान',
      'fullPaymentSubtitle': '100% भरें और अतिरिक्त फायदे पाएँ',
      'agreeTerms': 'मैं नियम और शर्तों से सहमत हूँ',
      'agreeTermsHint':
          'बुकिंग करके आप हमारी बुकिंग पॉलिसी और रद्द करने की शर्तों से सहमत होते हैं।',
      'enterPromoCode': 'कृपया प्रोमो कोड भरें',
      'promoApplied': 'प्रोमो कोड लागू हो गया!',
      'invalidPromoCode': 'प्रोमो कोड सही नहीं है',
      'couldNotVerifyPromo':
          'प्रोमो कोड वेरिफाइ नहीं हो सका। कनेक्शन जाँचकर दोबारा कोशिश करें।',
      'festivalPromoCode': 'त्योहार प्रोमो कोड',
      'appliedLabel': 'लागू',
      'promoCodeHint': 'जैसे FESTIVE21',
      'applyAction': 'लागू करें',
      'youSave': 'इस बुकिंग पर आप ₹{amt} बचाते हैं!',
      'agreementValue': 'एग्रीमेंट मूल्य: ₹{a} - ₹{b} = ₹{c}',
      'areaLabel': 'क्षेत्रफल',
      'facingLabel': 'फेसिंग',
      'priceLabel': 'कीमत',
      'plotWithNumber': 'प्लॉट {n}',
      'afterPromoOff': 'प्रोमो के बाद ₹{amt} की छूट',
      'pleaseAgreeTerms': 'कृपया शर्तों से सहमत हों',
      'plotNoLongerAvailable': 'प्लॉट अब उपलब्ध नहीं है',
      'couldNotCreateBooking': 'बुकिंग नहीं बन सकी',
      'bookingFailed': 'बुकिंग फेल: {e}',
      'plotBookingDesc': 'प्लॉट बुकिंग - {p}',
      'promoAppliedSuffix': ' (प्रोमो लागू)',
      // Customer dashboard
      'unknownErrorLabel': 'अज्ञात गड़बड़ी',
      'sessionExpiredRelogin': 'सेशन एक्सपायर - दोबारा लॉगिन करें',
      'customerFallback': 'ग्राहक',
      'welcomeBack': 'वापस स्वागत है,',
      'agreementSignPending': 'एग्रीमेंट पर साइन बाकी है',
      'agreementSignBody':
          'प्लॉट {plot} {colony} के एग्रीमेंट पर आपके साइन बाकी हैं।',
      'signNow': 'साइन करें',
      'emiOverdue': 'EMI ओवरड्यू है',
      'emiOverdueBody': '₹{amt} की EMI {d} को देय थी।',
      'payNowCta': 'अभी भरें',
      'emiDueSoon': 'EMI जल्द देय है',
      'emiDueSoonBody': '₹{amt} की EMI {d} को देय है।',
      'viewSchedule': 'शेड्यूल देखें',
      'emiBalanceDue': 'EMI बैलेंस बाकी है',
      'emiBalanceBody': 'कुल ₹{amt} की EMI बाकी हैं।',
      'activeBookingsStat': 'सक्रिय\nबुकिंग',
      'pendingEmisStat': 'बाकी\nEMI',
      'totalPaidStat': 'कुल\nभुगतान',
      'emisDueNext': '{n} देय · अगली {d}',
      'installmentsDue': '{n} किस्तें देय',
      'balanceDueShort': 'बाकी राशि',
      'ofAmountBooked': '₹{amt} में से बुक',
      'allBookedAmountPaid': 'पूरी बुक राशि भर दी गई',
      'yourBookings': 'आपकी बुकिंग',
      'viewAll': 'सभी देखें',
      'noActiveBookingsYet': 'अभी कोई सक्रिय बुकिंग नहीं',
      'explorePlotsHint': 'उपलब्ध प्लॉट देखें और अपना सपनों का घर बुक करें',
      'needHelp': 'मदद चाहिए?',
      'supportReplyHint':
          'हमारी टीम को कॉल या WhatsApp करें — हम आमतौर पर काम के घंटों में जवाब देते हैं।',
      'callPhone': '+91 {p} पर कॉल करें',
      'whatsappUs': 'WhatsApp करें',
      'whatsappHelpMessage': 'नमस्ते, मुझे अपनी बुकिंग में मदद चाहिए',
      'whatsappInterestMessage': 'नमस्ते, मुझे आपकी कॉलोनियों में रुचि है',
      // Colony detail
      'colonyNotFound': 'कॉलोनी नहीं मिली',
      'colonyNotFoundHint': 'माँगी गई कॉलोनी मौजूद नहीं है',
      'askAiAboutColony': 'इस कॉलोनी के बारे में AI से पूछें',
      'shareColony': 'कॉलोनी शेयर करें',
      'locationLabel': 'जगह',
      'blockWisePricing': 'ब्लॉक-वाइज कीमत (प्रति sqft, शुरुआती)',
      'blockPriceLine': 'ब्लॉक {b} · ₹{p}',
      'premiumCornerNote':
          'ब्लॉक के अंदर प्रीमियम कॉर्नर / कमर्शियल प्लॉट की कीमत ज़्यादा होती है — सही कीमत हर प्लॉट पर दिखती है।',
      'aboutThisColony': 'इस कॉलोनी के बारे में',
      'noDescriptionAvailable': 'कोई विवरण उपलब्ध नहीं',
      'plotAvailability': 'प्लॉट उपलब्धता',
      'amenitiesLabel': 'सुविधाएँ',
      'masterPlanLayout': 'मास्टर प्लान / लेआउट',
      'masterPlan': 'मास्टर प्लान',
      'viewPlotGrid': 'प्लॉट ग्रिड देखें',
      'videoTour': 'वीडियो टूर',
      'watchVideoTour': 'वीडियो टूर देखें',
      'exploreVirtualTour': 'वर्चुअल टूर देखें',
      'documentsLabel': 'डॉक्यूमेंट्स',
      'downloadBrochure': 'ब्रोशर डाउनलोड करें',
      'getDirections': 'Google Maps पर रास्ता देखें',
      'nearbyPlaces': 'आस-पास की जगहें',
      'teamAvailable247':
          'हमारी टीम प्लॉट चुनने और बुकिंग में मदद के लिए 24/7 उपलब्ध है।',
      'callLabel': 'कॉल करें',
      'startingFrom': 'शुरुआत',
      'rateFrom': 'रेट से',
      'viewPlots': '{n} प्लॉट देखें',
      'soldOut': 'सभी बिक गए',
      'availableLabel': 'उपलब्ध',
      'holdLabel': 'होल्ड',
      'bookedLabel': 'बुक्ड',
      'soldLabel': 'बिका',
      'shareColonyIntro': 'APS Dream Home की {c} देखें!',
      'sharePriceFrom': '₹{p}/sqft से कीमत',
      'sharePlotsLine': 'प्लॉट: {t} में से {a} उपलब्ध',
      'shareViewDetails': 'पूरी जानकारी: {url}',
      // Agreement detail
      'agreementLoadError': 'यह एग्रीमेंट लोड नहीं हो सका',
      'agreementLoadErrorDetail': 'यह एग्रीमेंट लोड नहीं हो सका: {e}',
      'agreementSignTitle': 'एग्रीमेंट पर साइन करें',
      'agreementSignConfirmBody':
          'साइन करके आप पुष्टि करते हैं कि आपने यह एग्रीमेंट पढ़ा है और इससे सहमत हैं। आपका साइन, समय और IP दर्ज होता है।',
      'agreementSignedSuccess': 'एग्रीमेंट पर साइन हो गया',
      'signingFailed': 'साइन नहीं हो सका',
      'signingFailedDetail': 'साइन नहीं हो सका: {e}',
      'agreementHash': 'एग्रीमेंट #{id}',
      'plotLabel': 'प्लॉट',
      'colonyLabel': 'कॉलोनी',
      'agreementTotalValue': 'कुल मूल्य',
      'stampDutyLabel': 'स्टांप ड्यूटी',
      'registrationFeeLabel': 'रजिस्ट्री शुल्क',
      'agreementDateLabel': 'एग्रीमेंट की तारीख़',
      'signedAtLabel': 'साइन का समय',
      'viewAgreementDocument': 'एग्रीमेंट डॉक्यूमेंट देखें',
      'agreementSignedNote': 'यह एग्रीमेंट साइन हो चुका है।',
      'agreementLegalDeskNote':
          'साइन की हुई कॉपी चाहिए? लीगल डेस्क से +91 70074 44842 पर संपर्क करें',
      // Customer bookings list
      'bookingsEmptyHint': 'आपकी प्रॉपर्टी बुकिंग यहाँ दिखेंगी।',
      'bookingHash': 'बुकिंग #{n}',
      'propertyNameFallback': 'प्रॉपर्टी का नाम',
      'bookingAmountTitle': 'बुकिंग राशि',
      'viewEmis': 'EMI देखें',
      'errorWith': 'गड़बड़ी: {e}',
      // Customer booking detail
      'bookingLoadFailed': 'बुकिंग लोड नहीं हुई',
      'moneyLabel': 'राशि',
      'registryPossession': 'रजिस्ट्री और कब्ज़ा',
      'customerLabel': 'ग्राहक',
      'labelBookingDate': 'बुकिंग तारीख़',
      'labelBookingAmount': 'बुकिंग राशि',
      'labelTotalAmount': 'कुल राशि',
      'labelPaidSoFar': 'अब तक भुगतान',
      'labelPaymentStatus': 'भुगतान स्थिति',
      'registryStatusLabel': 'रजिस्ट्री स्थिति',
      'registryDateLabel': 'रजिस्ट्री तारीख़',
      'possessionLabel': 'कब्ज़ा',
      'emiSchedulePayLink': 'EMI शेड्यूल / भुगतान',
      'registryTimelineLink': 'रजिस्ट्री टाइमलाइन',
      'passbookLink': 'पासबुक',
      'receiptsDocumentsLink': 'रसीदें / डॉक्यूमेंट्स',
      'constructionProgressLink': 'निर्माण प्रगति',
      'reportDefectLink': 'खामी की शिकायत करें (स्नैगिंग)',
      'nomineeSheetLink': 'नॉमिनी शीट',
      'insuranceClaimsLink': 'बीमा क्लेम',
      // Nominee sheet
      'nomineeSheetTitle': 'नॉमिनी शीट',
      'nomineeLoadFailed': 'नॉमिनी शीट लोड नहीं हुई',
      'noNomineeRows': 'कोई प्लॉट बुकिंग नहीं मिली।',
      'nomineeChangeNote':
          'नॉमिनी बदलने के लिए लीगल डेस्क से संपर्क करें - डॉक्यूमेंट्स (ID प्रूफ, रिश्ते का प्रूफ) वहीं वेरिफाई होते हैं।',
      'relationLabel': 'संबंध',
      'dateOfBirthLabel': 'जन्म तिथि',
      'aadhaarLabel': 'आधार',
      'guardianLabel': 'संरक्षक',
      'noNomineeRegistered': 'नॉमिनी दर्ज नहीं है - लीगल डेस्क से अपडेट करवाएँ।',
      // Insurance claims
      'insuranceClaimsTitle': 'बीमा क्लेम',
      'insuranceLoadFailed': 'बीमा डेटा लोड नहीं हुआ',
      'claimValidation': 'पॉलिसी, घटना की तारीख़ और विवरण ज़रूरी हैं',
      'claimFiled': 'क्लेम दर्ज हो गया',
      'myPolicies': 'मेरी पॉलिसी',
      'noInsurancePolicies': 'कोई बीमा पॉलिसी नहीं है।',
      'myClaims': 'मेरे क्लेम',
      'noClaims': 'कोई क्लेम नहीं है।',
      'policyLabel': 'पॉलिसी',
      'sumInsured': 'बीमा राशि: {amt}',
      'fileAClaim': 'क्लेम दर्ज करें',
      'claimTypeLabel': 'क्लेम का प्रकार',
      'incidentDateLabel': 'घटना की तारीख़',
      'pickDateHint': 'तारीख़ चुनें',
      'estimatedLossLabel': 'अनुमानित नुकसान (₹, वैकल्पिक)',
      'whatHappenedHint': 'क्या हुआ?',
      'fileClaimAction': 'क्लेम दर्ज करें',
      'claimFallback': 'क्लेम',
      'claimTypeDamage': 'क्षति',
      'claimTypeTheft': 'चोरी',
      'claimTypeFire': 'आग',
      'claimTypeWater': 'पानी',
      'claimTypeOther': 'अन्य',
      'incidentLine': 'घटना: {d}',
      'lossLine': 'नुकसान: {amt}',
      'payoutLine': 'भुगतान: {amt}',
      // Customer investments
      'myInvestments': 'मेरे निवेश',
      'newInvestment': 'नया निवेश',
      'noInvestmentsYet': 'अभी कोई निवेश नहीं',
      'startInvestmentJourney': 'आज ही अपनी निवेश यात्रा शुरू करें!',
      'investedLabel': 'निवेशित',
      'currentLabel': 'मौजूदा',
      'returnsLabel': 'रिटर्न',
      'investmentFallback': 'निवेश',
      'cancelInvestment': 'निवेश रद्द करें',
      'cancelInvestmentBody':
          'क्या आप पक्के हैं? जल्दी रद्द करने पर योजना की शर्तों के अनुसार शुल्क लग सकता है।',
      'keepIt': 'रहने दें',
      'yesCancel': 'हाँ, रद्द करें',
      'investmentCancelled': 'निवेश रद्द हो गया',
      'cancellationFailed': 'रद्द नहीं हो सका',
      'investmentRef': 'रेफ़: {ref}',
      // Customer milestone journey
      'milestoneJourneyTitle': 'ग्राहक माइलस्टोन यात्रा',
      'milestoneJourneyLoadFailed':
          'आपकी माइलस्टोन यात्रा लोड नहीं हो सकी। दोबारा कोशिश करें।',
      'journeySubtitle':
          'टोकन बुकिंग से लेकर आधिकारिक कब्ज़े और दाखिल खारिज तक।',
      'stageProgressMilestones': '6 चरणों की प्रगति',
      'viewStageDocument': 'चरण का डॉक्यूमेंट देखें',
      'plotColonyLine': 'प्लॉट #{plot} ({colony})',
      'percentDone': '{n}% पूरा',
      'dateWithValue': 'तारीख़: {d}',
      // Marketplace transactions
      'myTransactions': 'मेरे लेन-देन',
      'roleBuyer': 'खरीदार',
      'roleSeller': 'विक्रेता',
      'roleReferrer': 'रेफ़रर',
      'transactionsLoadFailed': 'लेन-देन लोड नहीं हुए',
      'noTransactions': 'कोई लेन-देन नहीं है।',
      'transactionHash': 'लेन-देन #{n}',
      // Demand letters
      'demandLettersTitle': 'डिमांड लेटर',
      'noDemandLetters': 'कोई डिमांड लेटर नहीं',
      'viewPdf': 'PDF देखें',
      'downloadingShort': 'डाउनलोड हो रहा है…',
      'dueToday': 'आज देय',
      'dueDateLabel': 'देय तारीख़',
      'overdueShort': 'ओवरड्यू',
      'letterDetailsLoadFailed':
          'लेटर की जानकारी लोड नहीं हो सकी। दोबारा कोशिश करें।',
      'pdfDownloadFailed': 'PDF डाउनलोड नहीं हो सका। दोबारा कोशिश करें।',
      'invalidPdfFile': 'PDF फाइल सही नहीं है',
      'overdueDays': '{d} दिन ओवरड्यू',
      'dueWithDate': 'देय: {d}',
      'demandLetterShareText': 'डिमांड लेटर {l}',
      // EMI schedule
      'emiScheduleTitle': 'EMI शेड्यूल',
      'emiScheduleBookingTitle': 'EMI शेड्यूल - बुकिंग #{n}',
      'noEmiScheduleFound': 'इस बुकिंग का EMI शेड्यूल नहीं मिला।',
      'emisPaidProgress': '{t} में से {p} EMI भर दी गईं',
      'paidShort': 'भुगतान हुआ',
      'payEmiNumber': 'EMI #{n} भरें',
      'dueDateValue': 'देय तारीख़: {d}',
      'noUpiAppFound':
          'कोई सपोर्टेड UPI ऐप नहीं मिला। कृपया नीचे UPI ID कॉपी करें।',
      'payViaAnyUpiApp': 'किसी भी UPI ऐप से भरें (GPay / PhonePe / Paytm)',
      'upiIdCopied': 'UPI ID ({v}) क्लिपबोर्ड पर कॉपी हो गई!',
      'copyUpiId': 'UPI ID कॉपी करें: {v}',
      'alreadyPaidSubmitReference':
          'पहले ही भर दिया? ट्रांजैक्शन रेफ़रेंस दर्ज करें',
      'upiReferenceLabel': 'UPI रेफ़रेंस / UTR नंबर',
      'upiReferenceHint': 'जैसे 432156789012',
      'bankTransferNeft': 'बैंक ट्रांसफर / NEFT',
      'transactionUtrLabel': 'ट्रांजैक्शन / UTR नंबर',
      'bankReferenceHint': 'बैंक से मिला रेफ़रेंस नंबर',
      'cashOffice': 'कैश (ऑफिस)',
      'officeReceiptLabel': 'ऑफिस रसीद नंबर',
      'cashReceiptHint': 'कैश जमा करने पर मिली रसीद का नंबर',
      'submitPaymentReferenceTitle': 'EMI #{n} का भुगतान रेफ़रेंस दर्ज करें',
      'amountWithValue': 'राशि: {a}',
      'utrDialogNote':
          'पैसा जमा करने के बाद यहाँ उसका रेफ़रेंस दें। Accounts टीम बैंक स्टेटमेंट से वेरिफाई करके EMI क्लियर करेगी — तब तक EMI बाकी रहेगी।',
      'payToUpi': 'UPI पर भुगतान: {v} ({n})',
      'fieldBank': 'बैंक',
      'fieldAccountName': 'खाताधारक का नाम',
      'fieldAccountNo': 'खाता संख्या',
      'fieldIfsc': 'IFSC',
      'fieldBranch': 'शाखा',
      'invalidTransactionReference':
          'कृपया सही ट्रांजैक्शन रेफ़रेंस भरें (कम से कम 6 अक्षर)',
      'paymentReferenceSubmitted':
          'भुगतान रेफ़रेंस दर्ज हो गया! हमारी Accounts टीम जल्द जाँच करेगी।',
      'submissionRejected': 'सर्वर ने सबमिशन अस्वीकार कर दिया',
      'submitReferenceFailed': 'रेफ़रेंस सबमिट नहीं हो सका। दोबारा कोशिश करें।',
      'submitReference': 'रेफ़रेंस सबमिट करें',
      // Follow-ups
      'myFollowups': 'मेरे फॉलो-अप',
      'followupsLoadFailed': 'फॉलो-अप लोड नहीं हुए',
      'followupCompleteFailed': 'फॉलो-अप पूरा नहीं हुआ',
      'noPendingFollowups': 'कोई पेंडिंग फॉलो-अप नहीं है।',
      'todayLabel': 'आज',
      'followupCompletedSnack': 'फॉलो-अप पूरा हो गया',
      'outcomeFieldLabel': 'नतीजा *',
      'outcomeHint': 'जैसे interested, callback',
      'notesOptional': 'नोट्स (वैकल्पिक)',
      'outcomeRequired': 'नतीजा ज़रूरी है',
      'followupDialogTitle': 'फॉलो-अप: {t}',
      'followupHash': 'फॉलो-अप #{n}',
      'outcomeInterested': 'इच्छुक',
      'outcomeNotInterested': 'इच्छुक नहीं',
      'outcomeCallback': 'कॉलबैक',
      'outcomeVisited': 'विज़िट किया',
      // Snagging (defect reports)
      'snaggingLoadFailed': 'स्नैगिंग लोड नहीं हुई',
      'snaggingFieldsRequired': 'बुकिंग, खामी का प्रकार और विवरण ज़रूरी हैं',
      'snaggingSubmitted': 'रिपोर्ट सबमिट हो गई',
      'reportDefectTitle': 'खामी की शिकायत करें',
      'noBookingForDefect': 'खामी की रिपोर्ट के लिए कोई बुकिंग नहीं मिली।',
      'defectTypeLabel': 'खामी का प्रकार (जैसे leakage, crack)',
      'descriptionLabel': 'विवरण',
      'severityLabel': 'गंभीरता',
      'sevLow': 'कम',
      'sevMedium': 'मध्यम',
      'sevHigh': 'उच्च',
      'sevCritical': 'गंभीर',
      'photoAttachWebHint': 'फोटो जोड़नी हो तो वेब डेस्क पर करें।',
      'submitDefectReport': 'खामी की रिपोर्ट सबमिट करें',
      'myReports': 'मेरी रिपोर्ट',
      'noDefectReports': 'कोई खामी की रिपोर्ट नहीं है।',
      'defectFallback': 'खामी',
      // Construction tracking
      'constructionLoadFailed': 'निर्माण डेटा लोड नहीं हुआ',
      'constructionProgressTitle': 'निर्माण प्रगति',
      'noConstructionBookings':
          'आपकी कोई प्लॉट बुकिंग नहीं है।\nबुकिंग के बाद निर्माण प्रगति यहाँ दिखेगी।',
      'noConstructionStages': 'इस प्लॉट के निर्माण चरण अभी दर्ज नहीं हुए हैं।',
      'stageFallback': 'चरण',
      'expectedDate': 'अनुमानित: {d}',
      // KYC verification
      'enterPanNumber': 'कृपया PAN नंबर भरें',
      'panVerifiedSuccess': 'PAN सफलतापूर्वक वेरिफाइ हुआ!',
      'panVerificationFailed': 'PAN वेरिफिकेशन फेल: {e}',
      'enterAadhaarNumber': 'कृपया आधार नंबर भरें',
      'aadhaarVerifiedSuccess': 'आधार सफलतापूर्वक वेरिफाइ हुआ!',
      'aadhaarVerificationFailed': 'आधार वेरिफिकेशन फेल: {e}',
      'captureSelfieFirst': 'कृपया पहले अपनी सेल्फी लें',
      'faceMatchingSuccess': 'फेस मैचिंग सफलतापूर्वक पूरी हुई!',
      'faceMatchingFailed': 'फेस मैचिंग फेल: {e}',
      'recordVideoFirst': 'कृपया पहले अपना वीडियो रिकॉर्ड करें',
      'videoKycSuccess': 'वीडियो KYC सफलतापूर्वक सबमिट हुआ!',
      'videoKycFailed': 'वीडियो KYC सबमिशन फेल: {e}',
      'faceVideoTab': 'फेस/वीडियो',
      'completeAllStepsKyc': 'KYC पूरा करने के लिए सभी वेरिफिकेशन चरण पूरे करें',
      'verifyPanAction': 'PAN वेरिफाइ करें',
      'verifyAadhaarAction': 'आधार वेरिफाइ करें',
      'matchFaceAction': 'फेस मैच करें',
      'submitVideoKycAction': 'वीडियो KYC सबमिट करें',
      'kycStatusDone': 'पूरा हुआ',
      'kycStatusInProgressValue': 'चल रहा है',
      'nameAsOnPan': 'नाम (PAN पर जैसा है)',
      'aadhaarOtpNote': 'नोट: आपके रजिस्टर्ड मोबाइल नंबर पर OTP आएगा',
      'uploadDocumentFor': '{t} डॉक्यूमेंट अपलोड करें',
      'tapToUploadCard': '{t} कार्ड अपलोड करने के लिए टैप करें',
      'changeAction': 'बदलें',
      'removeAction': 'हटाएँ',
      'selfieCaptureTitle': 'सेल्फी लें',
      'initializingCamera': 'कैमरा शुरू हो रहा है...',
      'cameraOff': 'कैमरा बंद है',
      'enableCamera': 'कैमरा चालू करें',
      'retakeAction': 'दोबारा लें',
      'captureSelfieAction': 'सेल्फी लें',
      'videoKycInstruction':
          '30 सेकंड का वीडियो रिकॉर्ड करें जिसमें अपना नाम और पता बोलें',
      'recordingSeconds': 'रिकॉर्डिंग... {n}/30 सेकंड',
      'stopRecording': 'रिकॉर्डिंग रोकें',
      'tapToStartRecording': 'रिकॉर्डिंग शुरू करने के लिए टैप करें',
      'startRecording': 'रिकॉर्डिंग शुरू करें',
      'videoRecordedSuccess': 'वीडियो सफलतापूर्वक रिकॉर्ड हुआ',
      'recordAgain': 'दोबारा रिकॉर्ड करें',
      'verificationSuccessfulTitle': 'वेरिफिकेशन सफल',
      'verificationFailedTitle': 'वेरिफिकेशन फेल',
      'detailsWith': 'विवरण: {d}',
      // Plot transfers
      'noEligiblePlotsForTransfer':
          'ओनरशिप ट्रांसफर के लिए कोई पात्र सक्रिय प्लॉट नहीं मिला।',
      'applyPlotTransferTitle': 'प्लॉट ट्रांसफर के लिए अप्लाई करें (NOC)',
      'selectPlotForTransfer': 'ट्रांसफर के लिए प्लॉट चुनें:',
      'plotDashColony': 'प्लॉट #{p} — {c}',
      'newBuyerNameLabel': 'नए खरीदार का पूरा नाम *',
      'newBuyerPhoneLabel': 'नए खरीदार का मोबाइल नंबर *',
      'aadhaarDigitsLabel': 'आधार (12 अंक)',
      'panCardLabel': 'PAN कार्ड',
      'agreedResaleValueLabel': 'तय रीसेल मूल्य (₹)',
      'transferReasonLabel': 'ट्रांसफर का कारण',
      'transferFeeNote':
          'ℹ️ लागू ट्रांसफर शुल्क: ₹25,000 + 18% GST। लीगल वेरिफिकेशन के बाद ट्रांसफर NOC जारी होगा।',
      'fillRequiredFields': 'कृपया ज़रूरी फील्ड भरें',
      'transferSubmitted': 'ट्रांसफर एप्लिकेशन सबमिट हो गया!',
      'plotTransferDeskTitle': 'प्लॉट ट्रांसफर और NOC डेस्क',
      'newTransfer': 'नया ट्रांसफर',
      'officialOwnershipTransfer': 'आधिकारिक ओनरशिप ट्रांसफर और NOC',
      'myTransferRequests': 'मेरे ट्रांसफर अनुरोध',
      'noTransferApplications': 'अभी कोई प्लॉट ट्रांसफर एप्लिकेशन नहीं।',
      'transferIntroHint':
          'आप अपने वेरिफाइड प्लॉट की ओनरशिप किसी दूसरे खरीदार या परिवार के सदस्य को ट्रांसफर कर सकते हैं।',
      'applyForTransfer': 'ट्रांसफर के लिए अप्लाई करें',
      'submitTransferRequest': 'ट्रांसफर अनुरोध सबमिट करें',
      'newTransfereeLine': 'नया ट्रांसफरी: {n} ({p})',
      'reasonLine': 'कारण: {r}',
      'feeLine': 'शुल्क: ₹{f}',
      'nocLine': 'NOC: {n}',
      'legalVerificationUnderway': 'लीगल वेरिफिकेशन चल रहा है',
      // Home loan apply
      'homeLoanApplyTitle': 'होम लोन आवेदन',
      'homeLoanIntro':
          'अपने सपनों के प्लॉट के लिए होम लोन आवेदन करें। हमारी टीम वेरिफिकेशन करके बैंक प्रक्रिया आगे बढ़ाएगी।',
      'loanApplicationSubmitted': 'आवेदन जमा हो गया। हमारी टीम आपको कॉल करेगी।',
      'couldNotSubmitApplication': 'आवेदन जमा नहीं हो सका',
      'loanStatusSubmitted': 'जमा हुआ — टीम समीक्षा करेगी',
      'loanStatusUnderReview': 'समीक्षा में',
      'loanStatusApproved': 'स्वीकृत',
      'loanStatusRejected': 'अस्वीकृत',
      'loanAmountLabel': 'कितना लोन चाहिए? (₹) *',
      'enterValidLoanAmount': 'सही लोन राशि दर्ज करें',
      'monthlyIncomeLabel': 'मासिक आय (₹)',
      'tenureYearsLabel': 'अवधि (वर्ष)',
      'yearsCount': '{n} वर्ष',
      'preferredBankOptional': 'पसंदीदा बैंक (वैकल्पिक)',
      'forWhichPlotOptional': 'किस प्लॉट के लिए? (वैकल्पिक)',
      'plotRefHint': 'जैसे Braj Radha Nagri, Plot B-12',
      'contactNumberLine': 'संपर्क नंबर: {p} — टीम इसी पर कॉल करेगी।',
      'takenFromProfile': 'प्रोफ़ाइल से लिया जाएगा',
      'submitApplication': 'आवेदन जमा करें',
      'myApplicationsTitle': 'मेरे आवेदन',
      'noApplicationsYet': 'अभी कोई आवेदन नहीं है।',
      // Investment form & plans
      'investTitle': 'निवेश करें',
      'planNotFound': 'प्लान नहीं मिला',
      'goBack': 'वापस जाएँ',
      'enterValidAmount': 'सही राशि दर्ज करें',
      'minInvestmentAmount': 'कम से कम निवेश ₹{amt} है',
      'investmentSuccessful': 'निवेश सफल हुआ!',
      'investmentFailed': 'निवेश फेल हुआ',
      'investmentPlanFallback': 'निवेश प्लान',
      'expectedReturn': 'अनुमानित रिटर्न',
      'percentPerAnnum': '{n}% प्रतिवर्ष',
      'tenureLabel': 'अवधि',
      'monthsCount': '{n} महीने',
      'investmentAmountLabel': 'निवेश राशि (₹)',
      'enterAmountHint': 'राशि दर्ज करें',
      'paymentModeLabel': 'भुगतान माध्यम',
      'paymentModeWallet': 'वॉलेट बैलेंस',
      'paymentModeRazorpay': 'Razorpay (UPI/कार्ड)',
      'paymentModeBankTransfer': 'बैंक ट्रांसफर',
      'confirmInvestment': 'निवेश कन्फर्म करें',
      'investmentPlansTitle': 'निवेश प्लान',
      'noInvestmentPlans': 'कोई निवेश प्लान उपलब्ध नहीं',
      'featuredBadge': 'फीचर्ड',
      'minAmountSuffix': '₹{amt} न्यूनतम',
      'monthsShort': '{n} माह',
      'viewAndInvest': 'देखें और निवेश करें',
      // Colony drone timelapse
      'colonyTimelapseTitle': 'कॉलोनी ड्रोन और साइट टाइमलैप्स',
      'couldNotLoadColonies': 'कॉलोनियाँ लोड नहीं हो सकीं: {e}',
      'noColoniesYet': 'अभी कोई कॉलोनी उपलब्ध नहीं।',
      'progressUpdatesBySiteTeam': 'साइट टीम द्वारा प्रकाशित प्रगति अपडेट',
      'constructionMilestoneStages': 'निर्माण माइलस्टोन चरण',
      'noConstructionMilestones':
          'इस कॉलोनी के निर्माण माइलस्टोन अभी प्रकाशित नहीं हुए हैं।',
      'targetDate': 'लक्ष्य: {d}',
      'inProgressLower': 'चल रहा है',
      'droneClip': 'ड्रोन क्लिप',
      // Colony plot grid
      'couldNotLoadPlots': 'प्लॉट लोड नहीं हो सके।\nदोबारा कोशिश करें।',
      'plotsSummary': '{t} प्लॉट · {a} उपलब्ध',
      'priceFromSqft': '₹{p}/sq.ft से शुरू',
      'searchPlotNumber': 'प्लॉट नंबर खोजें…',
      'blockHeader': 'ब्लॉक {b}',
      'nearDuplicateWarning':
          '{n} नियर-डुप्लिकेट प्लॉट नंबर ग्रुप इस ब्लॉक में (जैसे A-1 बनाम A-001) — एडमिन डेस्क से साफ़ करवाना होगा',
      'noPlotsMatching': '"{q}" से मिलता कोई प्लॉट नहीं',
      'noPlotsInView': 'इस व्यू में कोई प्लॉट नहीं',
      'sqftValue': '{v} वर्गफुट',
      'onHoldStatus': 'होल्ड पर',
      'dimensionsLabel': 'नाप',
      'shapeLabel': 'आकार',
      'basePriceLabel': 'बेस कीमत',
      'finalPriceLabel': 'अंतिम कीमत',
      'bookedOnLabel': 'बुकिंग तारीख़',
      'holdUntilLabel': 'होल्ड कब तक',
      'whatsappDeal': 'WhatsApp डील',
      'downloadCostSheet': 'कॉस्ट शीट डाउनलोड करें (PDF)',
      'viewFullSpecsEmi': 'पूरी स्पेसिफिकेशन और EMI प्लान देखें',
      'askAiAboutPlot': 'इस प्लॉट के बारे में AI से पूछें',
      'enquireWaitingList': 'वेटिंग लिस्ट / मिलते-जुलते प्लॉट के लिए पूछताछ करें',
      'cornerPlotBadge': 'कॉर्नर प्लॉट',
      'parkFacingBadge': 'पार्क फेसिंग',
      'mainRoadBadge': 'मेन रोड',
      'dimensionsValue': '{w} x {d} फीट',
      'whatsappDealMessage':
          'नमस्ते APS Dream Home! मुझे {c} में प्लॉट #{n} ({price}) में रुचि है। कृपया डील की जानकारी भेजें।',
      'whatsappWaitingMessage':
          'नमस्ते APS Dream Home! क्या {c} का प्लॉट #{n} री-बुकिंग या ट्रांसफर के लिए खुल रहा है?',
      // Customer agreements page
      'myAgreements': 'मेरे एग्रीमेंट',
      'myAgreementsSubtitle': 'अपने प्रॉपर्टी एग्रीमेंट देखें और मैनेज करें',
      'agreementsLoading': 'आपके एग्रीमेंट लोड हो रहे हैं...',
      'agreementsLoadFailed': 'एग्रीमेंट लोड नहीं हो सके',
      'agreementsLoadError': 'एग्रीमेंट लोड करने में गड़बड़ी: {e}',
      'noAgreementsYet': 'अभी कोई एग्रीमेंट नहीं',
      'noAgreementsHint':
          'प्रॉपर्टी बुक करने पर आपके एग्रीमेंट यहाँ दिखेंगे।',
      'agreementSigned': 'साइन हो गया',
      'agreementPendingSignature': 'साइन बाकी',
      'agreementBookingLine': 'बुकिंग: {n}',
      'agreementPlotLine': 'प्लॉट {p}, {c}',
      'agreementValueLine': 'वैल्यू: ₹{v}',
      'agreementCreatedLine': 'बनाया गया: {d}',
      'viewAction': 'देखें',
      'signAction': 'साइन करें',
      'downloadAction': 'डाउनलोड',
      'agreementPdfUnavailable':
          'एग्रीमेंट PDF अभी ऐप में उपलब्ध नहीं है। यहाँ पढ़ने के लिए "देखें" दबाएँ, या साइन की हुई कॉपी के लिए लीगल डेस्क से +91 70074 44842 पर संपर्क करें।',
      // Bank details page
      'bankAccountInformation': 'बैंक खाता जानकारी',
      'accountHolderNameRequired': 'खाताधारक का नाम *',
      'accountNumberRequired': 'खाता संख्या *',
      'ifscCodeRequired': 'IFSC कोड *',
      'ifscMustBe11': 'IFSC 11 अक्षरों का होना चाहिए',
      'bankNameRequired': 'बैंक का नाम *',
      'requiredField': 'ज़रूरी है',
      'editBankDetails': 'बैंक विवरण बदलें',
      'secureEncrypted': 'सुरक्षित और एन्क्रिप्टेड',
      'bankDetailsPrivacy':
          'आपका बैंक विवरण एन्क्रिप्टेड है और तीसरे पक्ष के साथ कभी साझा नहीं किया जाता।',
      'bankDetailsSaved': 'बैंक विवरण सेव हो गया!',
      'bankDetailsRejected': 'सर्वर ने बैंक विवरण स्वीकार नहीं किया',
      'failedToSave': 'सेव नहीं हो सका: {e}',
      // My contacts page
      'myContactsTitle': 'मेरे संपर्क',
      'stageNew': 'नया',
      'stageContacted': 'संपर्क हुआ',
      'stageClosed': 'क्लोज़्ड',
      'contactsLoadFailed': 'संपर्क लोड नहीं हो सके',
      'contactsLoadFailedPull':
          'संपर्क लोड नहीं हो सके। दोबारा कोशिश के लिए खींचें।',
      'addContact': 'संपर्क जोड़ें',
      'contactNameRequired': 'नाम *',
      'mobile10Required': 'मोबाइल (10 अंक) *',
      'emailOptional': 'ईमेल (वैकल्पिक)',
      'propertyRefOptional': 'प्रॉपर्टी संदर्भ (वैकल्पिक)',
      'propertyRefHint': 'जैसे Braj Radha Nagri, Plot B-12',
      'saveAction': 'सेव करें',
      'nameAndMobileRequired': 'नाम और मोबाइल ज़रूरी हैं',
      'contactSaved': 'संपर्क सेव हो गया',
      'contactSaveFailed': 'संपर्क सेव नहीं हो सका',
      'couldNotSaveWithError': 'सेव नहीं हो सका: {e}',
      'stageUpdateFailed': 'स्टेज अपडेट नहीं हो सका',
      'couldNotUpdateWithError': 'अपडेट नहीं हो सका: {e}',
      'contactFallback': 'संपर्क',
      'noContactsYet': 'अभी कोई संपर्क नहीं',
      'noStageContacts': 'कोई {s} संपर्क नहीं',
      'noContactsHint':
          'खरीदार, किरायेदार और आपकी प्रॉपर्टी में रुचि दिखाने वाले लोगों को जोड़ें। पहला संपर्क जोड़ने के लिए + दबाएँ।',
      'tryAnotherStageFilter': 'कोई दूसरा स्टेज फ़िल्टर आज़माएँ।',
      'nextFollowupLine': 'अगला फ़ॉलो-अप: {d}',
      'moveStage': 'स्टेज बदलें',
      'moveToStage': '{s} में ले जाएँ',
      // Registry desk page
      'registryDeskTitle': 'रजिस्ट्री और डीड निष्पादन डेस्क',
      'bookSroSlot': 'Sub-Registrar स्लॉट बुक करें',
      'bookSroSlotHint':
          'अपना गोरखपुर SRO ऑफ़िस चुनें और गवाहों का विवरण भरें।',
      'subRegistrarOffice': 'Sub-Registrar ऑफ़िस',
      'witness1Details': 'गवाह 1 का विवरण',
      'witness2Details': 'गवाह 2 का विवरण',
      'mobileNoHint': 'मोबाइल नंबर',
      'witness1Required': 'गवाह 1 का नाम और मोबाइल नंबर भरें',
      'slotRequested': 'अपॉइंटमेंट स्लॉट का अनुरोध हो गया!',
      'confirmSroSlot': 'SRO अपॉइंटमेंट स्लॉट कन्फर्म करें',
      'officialSroRegistryDesk': 'आधिकारिक SRO रजिस्ट्री डेस्क',
      'upRegisteredSaleDeed': 'उत्तर प्रदेश सरकार से रजिस्टर्ड सेल डीड',
      'stampDutyRate': 'स्टांप ड्यूटी दर',
      'stampDutyFallback': '7% पुरुष, 6% महिला',
      'bookSlot': 'स्लॉट बुक करें',
      'myRegistryAppointments': 'मेरे रजिस्ट्री अपॉइंटमेंट',
      'noPendingSroAppointment':
          'कोई पेंडिंग SRO अपॉइंटमेंट नहीं। रजिस्ट्री अपॉइंटमेंट तय करने के लिए "स्लॉट बुक करें" दबाएँ।',
      'officeLine': 'ऑफ़िस: {o}',
      'preferredDateLine': 'पसंदीदा तारीख़: {d}',
      'requiredDocsGuidelines': 'ज़रूरी दस्तावेज़ और दिशानिर्देश',
      // Registry timeline page
      'registryJourney': 'रजिस्ट्री यात्रा',
      'plotWithColony': 'प्लॉट {p} • {c}',
      'bookingNumberLine': 'बुकिंग {n}',
      'stagesCompletedLine': '{t} में से {d} स्टेज पूरे ({p}%)',
      'subRegistrarAppointment': 'Sub-Registrar अपॉइंटमेंट',
      'whenLine': 'कब: {d}',
      'venueLine': 'जगह: {v}',
      'documentsToCarry': 'साथ में ये दस्तावेज़ लाएँ:',
      'docCarryAllotment': 'ओरिजिनल अलॉटमेंट लेटर + रसीदें',
      'docCarryAgreement': 'सेल एग्रीमेंट (साइन की हुई)',
      'docCarryAadhaarPan': 'आधार + PAN (खरीदार + सह-खरीदार)',
      'docCarryPhotos': 'पासपोर्ट साइज़ फोटो (4-4)',
      'docCarryNoc': 'NOC की कॉपी (अगर लागू हो)',
      'docCarryStampDuty': 'स्टांप ड्यूटी चालान / रसीद',
      'liveProgress': 'लाइव प्रगति',
      'stageNumber': 'स्टेज {n}',
      'onDateLine': 'तारीख़: {d}',
      'possessionCertificate': 'कब्ज़ा सर्टिफिकेट',
      'handoverCompleteDownload':
          'आपका हैंडओवर पूरा हो गया। आधिकारिक सर्टिफिकेट डाउनलोड करें।',
      'certificateUnlocksAfterStage7':
          'स्टेज 7 (म्यूटेशन और कब्ज़ा) पूरा होने के बाद खुलेगा।',
      'downloadPossessionCertificate': 'कब्ज़ा सर्टिफिकेट डाउनलोड करें',
      'lockedUntilHandover': 'हैंडओवर तक लॉक है',
      'openUrl': 'खोलें: {u}',
      'downloadFailed': 'डाउनलोड नहीं हो सका: {e}',
      // Colonies list page
      'searchColoniesHint': 'कॉलोनी खोजें...',
      'couldNotLoadColoniesHint':
          'कॉलोनियाँ लोड नहीं हो सकीं। कृपया अपना इंटरनेट कनेक्शन जाँचें।',
      'noColoniesFound': 'कोई कॉलोनी नहीं मिली',
      'tryAdjustingFilters': 'फ़िल्टर या खोज बदलकर देखें',
      'clearFilters': 'फ़िल्टर हटाएँ',
      'availableCount': '{n} उपलब्ध',
      'reraVerificationOnRequest': 'RERA और 143 वेरिफिकेशन अनुरोध पर',
      'perSqftLabel': 'प्रति वर्गफुट',
      'perBlockSqftLabel': 'प्रति ब्लॉक /वर्गफुट',
      'soldOfTotal': 'बिके: {s}/{t}',
      'viewDetails': 'पूरा विवरण देखें',
      // Plots list page
      'noColoniesAtMoment': 'इस समय कोई कॉलोनी उपलब्ध नहीं',
      'errorLoadingColonies': 'कॉलोनियाँ लोड करने में गड़बड़ी',
      // Plot detail page
      'plotDetailsTitle': 'प्लॉट विवरण',
      'costSheetPdf': 'कॉस्ट शीट (PDF)',
      'failedToLoadPlotDetails': 'प्लॉट विवरण लोड नहीं हो सका',
      'totalDealPrice': 'कुल डील कीमत',
      'enquire': 'पूछताछ करें',
      'plotMayNotExist': 'यह प्लॉट अब उपलब्ध नहीं हो सकता।',
      'premiumLocation': 'प्रीमियम लोकेशन',
      'plotNoLabel': 'प्लॉट नं.',
      'specificationsLabel': 'स्पेसिफिकेशन',
      'frontWidthLabel': 'फ्रंट चौड़ाई',
      'depthLabel': 'गहराई',
      'featuresLabel': 'फीचर्स',
      'mainRoadFacingFeature': 'मेन रोड फेसिंग',
      'priceBreakdownLabel': 'कीमत का ब्यौरा',
      'cornerPremium': 'कॉर्नर प्रीमियम',
      'parkFacingPremium': 'पार्क फेसिंग प्रीमियम',
      'roadFacingPremium': 'रोड फेसिंग प्रीमियम',
      'totalPriceLabel': 'कुल कीमत',
      'smartEmiPlan': 'स्मार्ट EMI और भुगतान प्लान',
      'indicativeEstimateNote':
          'यह केवल अनुमानित आँकड़ा है — आपका सटीक किश्त शेड्यूल बुकिंग के बाद बनेगा।',
      'estMonthlyEmi': 'अनुमानित मासिक EMI',
      'monthlyEmiValue': '₹{amt} / माह',
      'for36Months': '(36 महीने के लिए)',
      'minDownPayment': 'न्यूनतम डाउन पेमेंट',
      'indicativeConfirmAtBooking': '(अनुमानित — बुकिंग पर पुष्टि करें)',
      'aiPropertyAdvisor': 'APS AI प्रॉपर्टी एडवाइज़र',
      'aiAdvisorQuestions':
          'प्लॉट #{n} की लीगल 143 म्यूटेशन स्थिति, सड़क कनेक्टिविटी या कीमत पर मोलभाव को लेकर कोई सवाल है?',
      'consultAiAssistant': 'अभी AI असिस्टेंट से सलाह लें',
      'bookThisPlot': 'यह प्लॉट बुक करें',
      'plotIsBooked': 'यह प्लॉट बुक हो चुका है',
      'bookedByLine': 'बुक करने वाले: {n}',
      // Loan foreclosure page
      'loanForeclosureTitle': 'लोन फोरक्लोज़र और सेटलमेंट',
      'earlyForeclosureOffer': 'अर्ली फोरक्लोज़र ऑफ़र',
      'savePercent': '{n}% बचत',
      'settlementOffer': 'सेटलमेंट ऑफ़र',
      'foreclosureBannerNote':
          'आज ही एक स्टेप में अपना प्लॉट लोन बंद करें और बकाया राशि पर तुरंत छूट पाएँ।',
      'outstandingLabel': 'बकाया',
      'instantDiscount': 'तुरंत छूट',
      'netSettlement': 'नेट सेटलमेंट',
      'settlementBreakdown': 'सेटलमेंट का ब्यौरा',
      'originalPlotValue': 'प्लॉट की मूल कीमत',
      'totalPaidSoFar': 'अब तक कुल भुगतान',
      'remainingPrincipal': 'बाकी मूलधन',
      'foreclosureRebate': 'फोरक्लोज़र छूट',
      'foreclosureRebatePct': 'फोरक्लोज़र छूट ({p}%)',
      'netPayableFullSettlement': 'पूर्ण सेटलमेंट के लिए देय नेट राशि',
      'instantSettlementUpi': '1. UPI से तुरंत सेटलमेंट',
      'launchUpiAppsHint':
          'GPay, PhonePe या Paytm खोलें — राशि और सेटलमेंट नोट पहले से भरे होंगे।',
      'paySettlementViaUpi': 'UPI ऐप से सेटलमेंट भरें',
      'submitPaymentRefUtr': '2. भुगतान रेफ़रेंस सबमिट करें (UTR)',
      'utrExplainHint':
          'NetBanking/IMPS/UPI से भुगतान किया? ज़ीरो-ड्यूज़ सर्टिफिकेट जारी करने के लिए 12 अंकों का ट्रांज़ैक्शन UTR दर्ज करें।',
      'bankRefUtrLabel': 'बैंक रेफ़रेंस / UTR नंबर *',
      'utrExampleHint': 'जैसे 612093847291',
      'confirmSettlementRequest': 'सेटलमेंट अनुरोध कन्फर्म करें',
      'settlementTerms': 'सेटलमेंट की शर्तें और गारंटी',
      'couldNotLaunchUpiUseImps':
          'UPI ऐप नहीं खुल सका। कृपया IMPS/NEFT या QR का उपयोग करें।',
      'enterUtrReference': 'कृपया UPI/बैंक UTR रेफ़रेंस नंबर दर्ज करें।',
      'settlementRequestSubmitted': 'सेटलमेंट अनुरोध सबमिट हो गया!',
      'settlementRequestFailed': 'सेटलमेंट अनुरोध विफल रहा',
      'couldNotLoadSettlementQuote':
          'आपका सेटलमेंट कोटेशन लोड नहीं हो सका।',
      // Maintenance dues page
      'societyMaintenanceDues': 'सोसाइटी मेंटेनेंस बकाया',
      'couldNotLaunchUpiUseNetbanking':
          'UPI ऐप नहीं खुल सका। कृपया NetBanking या QR कोड का उपयोग करें।',
      'paymentDoneQuestion': 'भुगतान हो गया?',
      'paymentDoneDialogHint':
          'UPI भुगतान पूरा करने के बाद उसका UTR / ट्रांज़ैक्शन रेफ़रेंस दर्ज करें ताकि यह बकाये के विरुद्ध दर्ज हो जाए।',
      'utrTransactionRefLabel': 'UTR / ट्रांज़ैक्शन रेफ़रेंस',
      'notYet': 'अभी नहीं',
      'recordPayment': 'भुगतान दर्ज करें',
      'invalidDueRecord':
          'बकाया रिकॉर्ड सही नहीं है। कृपया रीफ़्रेश करके दोबारा कोशिश करें।',
      'paymentRecordedReceipt': 'भुगतान दर्ज हो गया। रसीद {r}',
      'paymentRecordedSuccess': 'भुगतान सफलतापूर्वक दर्ज हो गया!',
      'couldNotRecordPaymentRetry':
          'भुगतान दर्ज नहीं हो सका। कृपया दोबारा कोशिश करें।',
      'couldNotRecordPayment': 'भुगतान दर्ज नहीं हो सका: {e}',
      'totalPending': 'कुल बकाया',
      'summaryUnavailable': 'सारांश उपलब्ध नहीं',
      'dueForPayment': 'भुगतान बाकी',
      'allDuesClear': 'सभी बकाया चुकता',
      'lifetimePaidDues': 'अब तक चुकाया कुल',
      'maintenanceInvoices': 'मेंटेनेंस इनवॉइस',
      'recordsCount': '{n} रिकॉर्ड',
      'noOutstandingDues': 'कोई मेंटेनेंस बकाया नहीं',
      'noOutstandingDuesHint':
          'आपकी टाउनशिप मेंटेनेंस, स्ट्रीट लाइटिंग और सिक्योरिटी सेवा के सभी बकाया पूरी तरह चुकता और अपडेट हैं।',
      'periodLine': 'अवधि: {m}',
      'colonyPlotLine': '{c} • प्लॉट {p}',
      'townshipFallback': 'टाउनशिप',
      'paidBadge': 'चुकता',
      'pendingBadge': 'बाकी',
      'payViaUpi': 'UPI से भरें',
      'receiptInPaymentHistory':
          'हमारी अकाउंट्स टीम के वेरिफिकेशन के बाद आपकी भुगतान रसीद भुगतान इतिहास में उपलब्ध होगी।',
      // PMAY subsidy checker
      'pmayTitle': 'PMAY सब्सिडी चेकर',
      'pmayIntro':
          'प्रधानमंत्री आवास योजना (शहरी) का अनुमानित बैंड और ज़रूरी दस्तावेज़। अंतिम पात्रता बैंक और आधिकारिक PMAY दिशानिर्देशों से कन्फर्म होती है।',
      'pmayIncomeLabel': 'परिवार की सालाना आय (₹)',
      'pmayOwnPuccaQuestion': 'क्या आपका अपना पक्का घर है?',
      'yesLabel': 'हाँ',
      'noLabel': 'नहीं',
      'pmayCheckBand': 'अनुमानित बैंड देखें',
      'pmayIndicativeCategory': 'अनुमानित श्रेणी',
      'pmayDocumentsNeeded': 'आमतौर पर ज़रूरी दस्तावेज़',
      'pmayFillBoth': 'आय और "पक्का घर" दोनों भरें',
      'pmayBandEws': 'EWS (अनुमानित)',
      'pmayBandLig': 'LIG (अनुमानित)',
      'pmayBandMig': 'MIG (अनुमानित)',
      'pmayBandAbove':
          'PMAY-शहरी के आमतौर पर प्रकाशित आय बैंड से ऊपर (अनुमानित)',
      'pmayDocAadhaar': 'परिवार के सदस्यों के आधार कार्ड',
      'pmayDocPan': 'PAN कार्ड (अगर हो)',
      'pmayDocIncome': 'आय प्रमाण / सैलरी स्लिप या आय प्रमाण पत्र',
      'pmayDocBank': 'बैंक पासबुक या कैंसिल चेक',
      'pmayDocProperty':
          'प्रॉपर्टी के दस्तावेज़ (एग्रीमेंट / रजिस्ट्री / अलॉटमेंट लेटर, जो लागू हो)',
      'pmayDocCaste':
          'जाति/श्रेणी प्रमाण पत्र (सिर्फ़ जब श्रेणी लाभ का दावा हो)',
      // Prepayment savings calculator
      'prepayTitle': 'प्रीपेमेंट बचत',
      'prepayIntro':
          'अपने EMI शेड्यूल से संख्याएँ भरें - अनुमान दिखेगा कि अतिरिक्त भुगतान से कितना ब्याज बचेगा और लोन कितनी जल्दी बंद होगा।',
      'prepayBalanceLabel': 'बकाया राशि (₹)',
      'prepayEmiLabel': 'मासिक EMI (₹)',
      'prepayRateLabel': 'सालाना ब्याज दर (%)',
      'prepayAmountLabel': 'प्रीपेमेंट राशि (₹)',
      'prepayCalculate': 'बचत निकालें',
      'prepayEnterAllNumbers': 'सभी संख्याएँ (सही) भरें',
      'prepayCalcFailedNoMsg': 'गणना नहीं हुई',
      'prepayCalcFailed': 'गणना फेल: {e}',
      'prepayEstimateReady': 'अनुमान तैयार',
      'prepayInterestSaved': 'बचा ब्याज',
      'prepayMonthsSaved': 'बचे महीने',
      'prepayNewBalance': 'नई बकाया राशि',
      'prepayOldTenure': 'पुरानी अवधि',
      'prepayNewTenure': 'नई अवधि',
      'prepayNote':
          'यह सिर्फ़ अनुमान है - असली प्रीपेमेंट, चार्ज और सेटलमेंट बैंक/डेस्क कन्फर्म करते हैं।',
      'prepayOpenPassbook': 'पासबुक खोलें',
      // Property alerts
      'propertyAlertsTitle': 'प्रॉपर्टी अलर्ट',
      'alertsSubtitle': 'अपनी पसंद से मिलती प्रॉपर्टी की सूचना पाएँ',
      'alertsSaved': 'अलर्ट सेटिंग्स सेव हो गईं',
      'alertsSaveFailed': 'सेव नहीं हो सका: {e}',
      'savePreferences': 'सेटिंग्स सेव करें',
      'alertTypesTitle': 'अलर्ट के प्रकार',
      'alertNewListings': 'नई लिस्टिंग',
      'alertNewListingsHint': 'जब नई प्रॉपर्टी आपकी शर्तों से मिले',
      'alertPriceDrops': 'कीमत में गिरावट',
      'alertPriceDropsHint': 'जब किसी प्रॉपर्टी की कीमत घटे',
      'alertStatusChanges': 'स्थिति में बदलाव',
      'alertStatusChangesHint': 'जब उपलब्धता की स्थिति बदले',
      'alertWeeklyDigest': 'साप्ताहिक सारांश',
      'alertWeeklyDigestHint': 'मिलती-जुलती प्रॉपर्टी का सारांश',
      'notificationChannelsTitle': 'नोटिफिकेशन चैनल',
      'pushNotifications': 'पुश नोटिफिकेशन',
      'pushNotificationsHint': 'आपके डिवाइस पर तुरंत अलर्ट',
      'emailChannelHint': 'अलर्ट आपके ईमेल पर भेजें',
      'smsLabel': 'SMS',
      'smsChannelHint': 'SMS से अलर्ट',
      'alertFrequencyTitle': 'अलर्ट की आवृत्ति',
      'freqInstant': 'तुरंत',
      'freqDaily': 'रोज़',
      'freqWeekly': 'साप्ताहिक',
      'locationPreferencesTitle': 'जगह की पसंद',
      'addLocationHint': 'जगह जोड़ें',
      'noLocationsAdded':
          'अभी कोई जगह नहीं जोड़ी। खास इलाकों पर नज़र रखने के लिए जगह जोड़ें।',
      'priceRangeTitle': 'कीमत सीमा',
      'anyLabel': 'कोई भी',
      'fiftyCr': '50 करोड़',
      'propertyTypesTitle': 'प्रॉपर्टी के प्रकार',
      'typeHouse': 'मकान',
      'typeFlat': 'फ्लैट',
      'typeShop': 'दुकान',
      // Referral program
      'refTitle': 'रेफर करें, कमाएँ',
      'refShareCode': 'कोड शेयर करें',
      'refMyQr': 'मेरा रेफरल QR',
      'refSignups': 'साइनअप',
      'refEarnings': 'कमाई',
      'whatsappLabel': 'WhatsApp',
      'refMore': 'और',
      'refHowItWorks': 'कैसे काम करता है',
      'refStep1Title': 'अपना कोड शेयर करें',
      'refStep1Sub': 'अपना रेफरल कोड दोस्तों और परिवार को भेजें',
      'refStep2Title': 'दोस्त रजिस्टर करता है',
      'refStep2Sub': 'वे आपका रेफरल कोड लगाकर साइन अप करते हैं',
      'refStep3Title': 'आपको इनाम मिलता है',
      'refStep3Sub': 'उनका पहला ट्रांजैक्शन पूरा होने पर इनाम मिलता है',
      'refHistoryTitle': 'रेफरल इतिहास',
      'refNoReferralsYet': 'अभी कोई रेफरल नहीं',
      'refShareToEarn': 'इनाम कमाने के लिए अपना कोड शेयर करना शुरू करें',
      'refUnknownUser': 'अज्ञात',
      'refTermsTitle': 'नियम और शर्तें',
      'refTerm1':
          'रेफर किए गए यूज़र की पहली बुकिंग पूरी होने के बाद रेफरल इनाम जमा होता है।',
      'refTerm2':
          'रेफर किए गए यूज़र का रजिस्ट्रेशन सही फोन नंबर और ईमेल से होना चाहिए।',
      'refTerm3':
          'इनाम ट्रांसफर योग्य नहीं हैं और लागू टैक्स के अधीन हैं।',
      'refTerm4':
          'APS Dream Home कभी भी रेफरल प्रोग्राम में बदलाव का अधिकार रखता है।',
      'refTerm5': 'खुद को रेफर करना मान्य नहीं है।',
      'refLoadFailed':
          'रेफरल डेटा लोड नहीं हो सका।\nकनेक्शन जाँचकर दोबारा कोशिश करें।',
      'refQrTitle': 'रेफरल QR कोड',
      'closeAction': 'बंद करें',
      'refQrHint':
          'दोस्त और ग्राहक अपने कैमरे से स्कैन करके आपके रेफरल से जुड़ सकते हैं।',
      'refLinkCopiedShort': 'रेफरल लिंक कॉपी हो गया!',
      'refShareMessageWithLink':
          'मेरे रेफरल कोड {c} से APS Dream Home जॉइन करें और खास फायदे पाएँ!\n{url}',
      // Solar subsidy
      'solarTitle': 'PM सूर्य घर सोलर',
      'solarCalculatorTitle': 'सोलर सब्सिडी कैल्कुलेटर',
      'solarSubsidyLine':
          'केंद्र से ₹78,000 तक सब्सिडी + UP राज्य से ₹30,000 तक सब्सिडी',
      'solarRooftopLabel': 'छत / प्लॉट क्षेत्रफल (वर्गफुट)',
      'solarBillLabel': 'मौजूदा मासिक बिजली बिल (₹)',
      'solarCustomCapacityLabel': 'कस्टम क्षमता (kW) — वैकल्पिक',
      'solarLeaveBlankAuto': 'ऑटो के लिए खाली छोड़ें',
      'solarApplyTitle': 'सोलर सब्सिडी के लिए आवेदन करें',
      'solarApplyNeedsInputs':
          'पहले प्लॉट क्षेत्रफल और मासिक बिल भरें, फिर "बचत निकालें" दबाएँ।',
      'solarConsumerNumberLabel': 'बिजली उपभोक्ता संख्या (वैकल्पिक)',
      'solarDiscomLabel': 'DISCOM प्रदाता',
      'solarDeskNote':
          'हमारा सोलर डेस्क व्यवहार्यता जाँचकर आपको कॉल करेगा। आवेदन जमा करने से सब्सिडी मंज़ूरी की गारंटी नहीं होती।',
      'solarSubmitApplication': 'आवेदन सबमिट करें',
      'solarSummaryLine':
          '{capacity} kW सिस्टम · प्रोजेक्ट अनुमान {project} · सब्सिडी {subsidy} · आप दें {pay}',
      'solarApplicationSubmitted':
          'आवेदन {token} सबमिट हो गया। हमारा सोलर डेस्क आपसे संपर्क करेगा।',
      'solarCouldNotSubmitApp': 'आवेदन सबमिट नहीं हो सका',
      'solarMyRequests': 'मेरे सोलर अनुरोध',
      'solarRecommended': '{capacity} kW सिस्टम सुझाया गया',
      'solarRooftopWarning':
          'अनुमानित छत ({a} वर्गफुट) इस क्षमता के लिए ज़रूरी {r} वर्गफुट से कम है। छोटा सिस्टम सोचें।',
      'solarProjectCost': 'प्रोजेक्ट लागत',
      'solarCentralSubsidy': 'केंद्रीय सब्सिडी (PM सूर्य घर)',
      'solarStateSubsidy': 'UP राज्य सब्सिडी',
      'solarTotalSubsidy': 'कुल सब्सिडी',
      'solarNetPayable': 'नेट देय',
      'solarMonthlyGeneration': 'अनुमानित मासिक उत्पादन',
      'solarMonthlySavings': 'अनुमानित मासिक बचत',
      'solarAnnualSavings': 'अनुमानित सालाना बचत',
      'solarPaybackPeriod': 'भुगतान वापसी अवधि',
      'solar25YearSavings': '25 साल की शुद्ध बचत',
      'unitsPerMonth': '{n} यूनिट / माह',
      'yearsValue': '{n} वर्ष',
      'solarNoApplicationsYet': 'अभी सोलर सब्सिडी का कोई आवेदन नहीं',
      'solarNoApplicationsHint':
          'ऊपर अपनी बचत निकालें, फिर वेब पोर्टल से आवेदन करें या अपने एग्ज़ीक्यूटिव से अनुरोध करवाएँ।',
      // Registry appointments, registry slip, township grievances & utility
      // desks
      'networkErrorPullRetry': 'नेटवर्क एरर। दोबारा कोशिश के लिए नीचे खींचें।',
      'networkErrorTryAgain': 'नेटवर्क एरर। दोबारा कोशिश करें।',
      // Registry appointments page
      'regApptLoadFailed': 'अपॉइंटमेंट लोड नहीं हो सके।',
      'regApptInvalidBookingId': 'कृपया सही बुकिंग ID डालें।',
      'regApptRequestFailed': 'अपॉइंटमेंट का अनुरोध फेल हो गया।',
      'regApptTitle': 'रजिस्ट्री अपॉइंटमेंट',
      'regApptBookSlotTitle': 'SRO रजिस्ट्री स्लॉट बुक करें',
      'regApptBookingIdHint': 'अपनी प्लॉट बुकिंग ID डालें',
      'regApptSroOffice': 'SRO ऑफ़िस',
      'regApptPreferredDate1Label': 'पसंदीदा तारीख़ 1 (YYYY-MM-DD)',
      'regApptPreferredDate2Label': 'पसंदीदा तारीख़ 2 (YYYY-MM-DD)',
      'regApptDateExampleHint': 'जैसे 2026-10-25',
      'regApptOptional': 'वैकल्पिक',
      'regApptWitness1Name': 'गवाह 1 का नाम',
      'regApptWitness1Phone': 'गवाह 1 का फ़ोन',
      'regApptWitness1Aadhaar': 'गवाह 1 का आधार',
      'regApptWitness2Name': 'गवाह 2 का नाम',
      'regApptWitness2Phone': 'गवाह 2 का फ़ोन',
      'regApptWitness2Aadhaar': 'गवाह 2 का आधार',
      'regApptNotes': 'नोट्स',
      'regApptSubmit': 'रजिस्ट्री अपॉइंटमेंट का अनुरोध करें',
      'regApptStampDutyNote':
          'स्टांप ड्यूटी और रजिस्ट्रेशन फ़ीस आपकी बुकिंग वैल्यू से अपने आप जुड़ जाती हैं। अनुरोध स्वीकार होते ही आपको अपॉइंटमेंट टोकन मिलेगा।',
      'regApptMyAppointments': 'मेरे अपॉइंटमेंट',
      'regApptEmptyTitle': 'अभी कोई रजिस्ट्री अपॉइंटमेंट नहीं',
      'regApptEmptyHint':
          'ऊपर अपना पहला SRO रजिस्ट्री स्लॉट बुक करें। इसके लिए आपकी प्लॉट बुकिंग ID चाहिए।',
      'regApptCreated': 'बनाया गया',
      'regApptConfirmed': 'कन्फर्म',
      'regApptStampDuty': 'स्टांप ड्यूटी',
      'regApptRegFee': 'रजिस्ट्रेशन फ़ीस',
      'regApptViewSlip': 'स्लिप देखें',
      'regApptRequested': 'अपॉइंटमेंट का अनुरोध हो गया: {token}',
      'regApptColonyPlot': '{c} • प्लॉट {p}',
      // Registry appointment slip page
      'regSlipLoadFailed': 'स्लिप लोड नहीं हो सकी।',
      'regSlipTitle': 'रजिस्ट्री स्लिप',
      'regSlipHeading': 'रजिस्ट्री अपॉइंटमेंट स्लिप',
      'regSlipSubtitle': 'APS Dream Home • Sub-Registrar ऑफ़िस',
      'regSlipAppointmentToken': 'अपॉइंटमेंट टोकन',
      'regSlipBookingDetails': 'बुकिंग विवरण',
      'regSlipPlotNumber': 'प्लॉट नंबर',
      'regSlipCustomerName': 'ग्राहक का नाम',
      'regSlipCustomerPhone': 'ग्राहक का फ़ोन',
      'regSlipAppointmentDetails': 'अपॉइंटमेंट विवरण',
      'regSlipPreferredDate1': 'पसंदीदा तारीख़ 1',
      'regSlipPreferredDate2': 'पसंदीदा तारीख़ 2',
      'regSlipConfirmedDate': 'कन्फर्म तारीख़',
      'regSlipAssignedExecutive': 'असाइन किया गया एग्ज़ीक्यूटिव',
      'regSlipExecutivePhone': 'एग्ज़ीक्यूटिव का फ़ोन',
      'regSlipDeedNumber': 'डीड रजिस्ट्रेशन नंबर',
      'regSlipFees': 'फ़ीस',
      'regSlipRegistrationFee': 'रजिस्ट्रेशन फ़ीस',
      'regSlipTotalPayable': 'कुल देय',
      'regSlipPrint': 'स्लिप प्रिंट करें',
      'regSlipShareWhatsapp': 'WhatsApp पर शेयर करें',
      'regSlipPdfError': 'स्लिप PDF नहीं बन सकी: {e}',
      // Township grievances page
      'townGrievCatWater': 'पानी सप्लाई और STP',
      'townGrievCatLighting': 'स्ट्रीट लाइट और बिजली',
      'townGrievCatDrainage': 'ड्रेनेज और कचरा संग्रह',
      'townGrievCatSecurity': 'सिक्योरिटी और बूम बैरियर',
      'townGrievCatRoads': 'सड़क और सिविल मेंटेनेंस',
      'townGrievCatParks': 'पार्क और हरियाली',
      'townGrievCatOther': 'टाउनशिप की अन्य बात',
      'townGrievLodgeTitle': 'टाउनशिप शिकायत दर्ज करें',
      'townGriev48hNote':
          '48 घंटे का लक्ष्य — APS फ़ील्ड इंजीनियर 48 घंटे में जवाब देते हैं',
      'townGrievPriorityLow': 'कम',
      'townGrievPriorityMedium': 'मध्यम',
      'townGrievPriorityHigh': 'उच्च',
      'townGrievPriorityEmergency': 'आपातकाल',
      'townGrievComplaintTitle': 'शिकायत का शीर्षक',
      'townGrievTitleHint': 'जैसे प्लॉट 42 के पास स्ट्रीट लाइट काम नहीं कर रही',
      'townGrievDescription': 'विस्तृत विवरण',
      'townGrievDescriptionHint':
          'कृपया सटीक जगह, लैंडमार्क और समस्या का विवरण दें...',
      'townGrievSubmit': 'शिकायत जमा करें',
      'townGrievFillBoth': 'कृपया शीर्षक और विवरण दोनों भरें',
      'townGrievHelpdeskTitle': 'टाउनशिप निवासी हेल्पडेस्क',
      'townGrievLodgeComplaint': 'शिकायत दर्ज करें',
      'townGrievEmptyTitle': 'अभी कोई शिकायत दर्ज नहीं',
      'townGrievEmptyHint':
          'आपकी टाउनशिप में सब कुछ ठीक चल रहा है! पानी, बिजली, सिक्योरिटी या सड़क से जुड़ी कोई दिक्कत हो तो नीचे दबाकर शिकायत दर्ज करें।',
      'townGrievLodgeFirst': 'पहली शिकायत दर्ज करें',
      'townGrievFallbackTitle': 'शिकायत',
      'townGrievTarget48h': 'लक्ष्य: 48 घंटे',
      'townGrievSubmitted': 'शिकायत सफलतापूर्वक जमा हो गई! टोकन: {t}',
      'townGrievSubmitFailed': 'शिकायत जमा नहीं हो सकी: {e}',
      // Township operations page
      'townOpsLoadFailed': 'टाउनशिप ऑपरेशन्स लोड नहीं हो सके।',
      'townOpsStaffOnly':
          'यह टाउनशिप ऑपरेशन्स स्टाफ डेस्क है — यह सिर्फ़ स्टाफ/एडमिन अकाउंट से खुलता है। ग्राहकों के लिए उनकी साइट विज़िटें "My Site Visits" में मिलेंगी।',
      'townOpsTitle': 'टाउनशिप ऑपरेशन्स',
      'townOpsNoDesks': 'अभी कोई यूटिलिटी डेस्क सेट नहीं है।',
      'townOpsDesksTitle': 'यूटिलिटी डेस्क',
      'townOpsSummary':
          '{total} में से {live} डेस्क रिपोर्ट कर रहे हैं · {records} रिकॉर्ड',
      'townOpsNoDataYet': 'अभी कोई डेटा नहीं',
      'townOpsDeskFallback': 'यूटिलिटी',
      // Township utility detail page
      'townUtilLoadFailed': 'यह डेस्क लोड नहीं हो सका।',
      'townUtilStaffOnly':
          'यह यूटिलिटी डेस्क सिर्फ़ स्टाफ के लिए है — सिर्फ़ स्टाफ/एडमिन अकाउंट से खुलता है।',
      'townUtilDeskFallback': 'यूटिलिटी डेस्क',
      'townUtilRecords': 'रिकॉर्ड',
      'townUtilColoniesCovered': 'कवर हुई कॉलोनियाँ',
      'townUtilLatestLog': 'ताज़ा लॉग',
      'townUtilEmptyTitle': 'अभी कोई रीडिंग दर्ज नहीं',
      'townUtilEmptyHint':
          'लॉग वेब एडमिन डेस्क से भरे जाते हैं। वे यहाँ अपने आप दिखेंगे।',
      // Shared labels (owner listing, post property, AI suggestions)
      'bedroomLabel': 'बेडरूम',
      'bathroomLabel': 'बाथरूम',
      'furnishedLabel': 'फर्निश्ड',
      'furnishingUnfurnished': 'अनफर्निश्ड',
      'furnishingSemi': 'सेमी-फर्निश्ड',
      'furnishingFully': 'फुली फर्निश्ड',
      'exampleValue': 'जैसे {v}',
      'daysAgoShort': '{n} दिन पहले',
      'hoursAgoShort': '{n} घंटे पहले',
      'minutesAgoShort': '{n} मिनट पहले',
      'weeksAgoShort': '{n} हफ़्ता पहले',
      // Owner property detail page
      'ownerPropTitle': 'मालिक की लिस्टिंग',
      'ownerPropAskAi': 'इस लिस्टिंग के बारे में AI से पूछें',
      'ownerPropListingHash': 'लिस्टिंग #{n}',
      'ownerPropInquiryPrefill':
          'नमस्ते! मुझे आपकी लिस्टिंग "{t}" में रुचि है। कृपया पूरी जानकारी भेजें।',
      'ownerPropDefaultBuyerName': 'इच्छुक खरीदार',
      'ownerPropInquirySent': 'पूछताछ भेज दी गई! विक्रेता जल्द आपसे संपर्क करेंगे।',
      'ownerPropCouldNotSendInquiry': 'पूछताछ नहीं भेजी जा सकी',
      'ownerPropInquiryFailed': 'पूछताछ फेल हुई। दोबारा कोशिश करें।',
      'ownerPropNotFoundTitle': 'लिस्टिंग उपलब्ध नहीं',
      'ownerPropNotFoundHint':
          'यह वेरिफिकेशन में हो सकती है या बिक चुकी हो सकती है।',
      'ownerPropBackToListings': 'लिस्टिंग्स पर वापस',
      'ownerPropUrgentBadge': 'तत्काल',
      'ownerPropFeaturedBadge': 'फीचर्ड',
      'ownerPropOwnerPrice': 'मालिक की कीमत',
      'ownerPropDirectFromOwner': 'सीधे मालिक से',
      'ownerPropSellerPhone':
          'विक्रेता का फ़ोन: {p}। पूछताछ के बाद संपर्क अनलॉक होगा।',
      'ownerPropContactUnlocked': 'पूछताछ के बाद संपर्क अनलॉक होगा।',
      'ownerPropSendInquiryTitle': 'विक्रेता को पूछताछ भेजें',
      'ownerPropSendInquiryHint':
          'विक्रेता को नोटिफिकेशन जाएगा और वे आपसे संपर्क करेंगे।',
      'ownerPropYourPhone': 'आपका फ़ोन',
      'ownerPropValidPhone': 'सही फ़ोन नंबर दर्ज करें',
      'ownerPropYourMessage': 'आपका संदेश',
      'ownerPropShortMessage': 'छोटा संदेश लिखें',
      'ownerPropSending': 'भेजा जा रहा है...',
      'ownerPropSendInquiry': 'पूछताछ भेजें',
      'ownerPropAboutProperty': 'इस प्रॉपर्टी के बारे में',
      'ownerPropCityFallback': 'गोरखपुर',
      // Post property page
      'postPropertyTitle': 'प्रॉपर्टी पोस्ट करें',
      'postPropertyEditTitle': 'लिस्टिंग एडिट करें',
      'postPropSectionDetails': 'प्रॉपर्टी की जानकारी',
      'postPropSectionTypePrice': 'टाइप और कीमत',
      'postPropSectionLocationSize': 'जगह और साइज़',
      'postPropSectionPhotos': 'फोटो',
      'postPropTitleLabel': 'प्रॉपर्टी का नाम',
      'postPropTitleHint': 'जैसे सूर्योदय हाइट्स में 3 BHK मकान',
      'postPropTitleRequired': 'नाम ज़रूरी है',
      'postPropDescHint': 'अपनी प्रॉपर्टी के बारे में लिखें...',
      'postPropDescRequired': 'विवरण ज़रूरी है',
      'postPropPropertyType': 'प्रॉपर्टी टाइप',
      'postPropListingLabel': 'लिस्टिंग',
      'postPropPriceLabel': 'कीमत (₹)',
      'postPropPriceRequired': 'कीमत ज़रूरी है',
      'postPropValidPrice': 'सही कीमत दर्ज करें',
      'postPropLocationHint': 'जैसे सूर्योदय हाइट्स, गोरखपुर',
      'postPropLocationRequired': 'जगह ज़रूरी है',
      'postPropAreaSqft': 'क्षेत्रफल (sqft)',
      'postPropFurnishing': 'फर्निशिंग',
      'postPropPhotosSelected': '{n}/10 फोटो चुनी गईं',
      'postPropAddPhotos': 'फोटो जोड़ें',
      'postPropAddMorePhotos': 'और फोटो जोड़ें',
      'postPropSaveChanges': 'बदलाव सेव करें',
      'postPropSubmit': 'प्रॉपर्टी सबमिट करें',
      'postPropSubmitted': 'प्रॉपर्टी सबमिट हो गई!',
      'postPropSubmitFailed': 'सबमिट नहीं हो सका। दोबारा कोशिश करें।',
      'postPropErrorWith': 'गड़बड़ी: {e}',
      'postPropTypeFarmhouse': 'फार्महाउस',
      'postPropTypeCommercial': 'कमर्शियल',
      'postPropSell': 'बिक्री',
      'postPropRent': 'किराया',
      // User AI suggestions page
      'aiSugTitle': 'AI सुझाव',
      'aiSugEmptyTitle': 'अभी कोई AI सुझाव नहीं',
      'aiSugEmptyHint':
          'जैसे-जैसे आप प्रॉपर्टी देखेंगे, हमारा AI आपके लिए नए सुझाव बनाएगा।',
      'aiSugDetailsUnavailable': 'इस सुझाव की जानकारी उपलब्ध नहीं',
      // User inquiries page
      'inqTitle': 'मेरी पूछताछ',
      'inqMarkAllRead': 'सभी पढ़ी हुई करें',
      'inqBuyerSellerMessages': 'खरीदार-विक्रेता मैसेज',
      'inqLoadFailed': 'पूछताछ लोड नहीं हो सकीं: {e}',
      'inqNewBadge': 'नया',
      'inqEmptyTitle': 'अभी कोई पूछताछ नहीं',
      'inqEmptyHint': 'आपकी प्रॉपर्टी पूछताछ यहाँ दिखेगी',
      // User network page
      'netTitle': 'मेरा नेटवर्क',
      'netOverview': 'ओवरव्यू',
      'netDirectReferrals': 'सीधे रेफरल',
      'netYourReferralCode': 'आपका रेफरल कोड',
      'netReferralCodeHint': 'आपके कोड से जुड़ने वाले दोस्त आपको रेफरर के रूप में जोड़ते हैं',
      'netCopyCode': 'कोड कॉपी करें',
      'netReferralCodeCopied': 'रेफरल कोड कॉपी हो गया',
      'netShareOnWhatsapp': 'WhatsApp पर शेयर करें',
      'netShareMessage':
          'नमस्ते! मेरे रेफरल कोड {c} के साथ APS Dream Home से जुड़ें और गोरखपुर के प्लॉट देखें। कोड: {c}',
      'netNoCodeYet':
          'अभी कोई रेफरल कोड नहीं। नीचे एक क्लिक में अपना कोड बनाएँ — फिर तुरंत शेयर करें।',
      'netCodeReady': 'आपका रेफरल कोड तैयार है: {c}',
      'netCreateCodeFailed': 'कोड नहीं बन सका। दोबारा कोशिश करें।',
      'netCreateCodeError': 'कोड नहीं बन सका: {e}',
      'netCreating': 'बन रहा है…',
      'netCreateMyCode': 'मेरा कोड बनाएँ',
      'netAskOnWhatsapp': 'हाँ, WhatsApp पर पूछें',
      'netWhatsappQuestion': 'नमस्ते, मेरे रेफरल कोड के बारे में एक सवाल है।',
      'netCurrentRank': 'मौजूदा रैंक',
      'netNextRank': 'अगला: {r}',
      'netProgressToRank': '{r} तक प्रगति',
      'netPercentComplete': '{n}% पूरा',
      'netTotalTeam': 'कुल टीम',
      'netActiveMembers': 'सक्रिय सदस्य',
      'netTeamBusiness': 'टीम बिज़नेस',
      'netTeamBusinessVolume': 'टीम बिज़नेस वॉल्यूम',
      'netDownlineHint': 'आपकी डाउनलाइन से हुआ कुल बिज़नेस',
      'netDirectReferralsCount': 'सीधे रेफरल ({n})',
      'netActiveCount': '{n} सक्रिय',
      'netNoReferralsYet': 'अभी कोई सीधा रेफरल नहीं',
      'netShareCodeToBuild': 'टीम बनाने के लिए अपना रेफरल कोड शेयर करें',
      'netJoined': 'जुड़े: {d}',
      // Auth screens (login / register / forgot password) + splash
      'splashTagline': 'आपके सपनों का घर आपका इंतज़ार कर रहा है',
      'loginBiometricReason': 'बायोमेट्रिक्स से APS Dream Home खोलें',
      'authBrandReraLine': 'गोरखपुर टाउनशिप • RERA स्थिति के लिए हमसे पूछें',
      'enterYourEmail': 'अपना ईमेल भरें',
      'pleaseEnterEmail': 'कृपया अपना ईमेल भरें',
      'pleaseEnterValidEmail': 'कृपया सही ईमेल भरें',
      'passwordLabel': 'पासवर्ड',
      'enterYourPassword': 'अपना पासवर्ड भरें',
      'pleaseEnterPassword': 'कृपया अपना पासवर्ड भरें',
      'passwordMinChars': 'पासवर्ड कम से कम {n} अक्षरों का होना चाहिए',
      'rememberMe': 'मुझे याद रखें',
      'signingIn': 'साइन इन हो रहा है...',
      'unlockWith': '{name} से अनलॉक करें',
      'phoneNumberLabel': 'फोन नंबर',
      'loginPhoneHint': '+91 98765 43210',
      'loginPhoneRequired': 'कृपया अपना फोन नंबर भरें',
      'loginPhoneInvalid': 'कृपया सही फोन नंबर भरें',
      'enterOtpTitle': 'OTP भरें',
      'otpSentToPhone': '{phone} पर OTP भेजा गया',
      'sendOtp': 'OTP भेजें',
      'phoneOtpNote': 'हम आपके फोन पर वेरिफिकेशन कोड भेजेंगे',
      'orContinueWith': 'या इसके साथ जारी रखें',
      'googleSignInCancelled':
          'Google Sign-In रद्द हो गया। कृपया दोबारा कोशिश करें।',
      'googleSignInFailed': 'Google Sign-In विफल: {e}',
      'forgotPasswordQuestion': 'पासवर्ड भूल गए?',
      'dontHaveAccount': 'अभी तक खाता नहीं है? ',
      'registerNow': 'अभी रजिस्टर करें',
      'exploreAsGuest': 'गेस्ट के रूप में टाउनशिप देखें • बिना लॉगिन देखे',
      'whatsappSupport': 'WhatsApp सहायता: +91 9277121112',
      'loginErrorInvalidCredentials':
          'ईमेल या पासवर्ड गलत है। जाँच कर दोबारा कोशिश करें।',
      'loginErrorTooManyAttempts':
          'बहुत ज़्यादा कोशिशें। एक मिनट रुककर दोबारा कोशिश करें।',
      'loginErrorNoInternet':
          'इंटरनेट कनेक्शन नहीं है। नेटवर्क जाँच कर दोबारा कोशिश करें।',
      'loginFailedTryAgain': 'लॉगिन नहीं हुआ। कृपया दोबारा कोशिश करें।',
      'genericErrorTryAgain': 'कुछ गलत हो गया। कृपया दोबारा कोशिश करें।',
      'sponsorChecking': 'स्पॉन्सर कोड जाँचा जा रहा है...',
      'sponsorLine': 'स्पॉन्सर: {name}{meta} — नाम सही है तो ही आगे बढ़ें।',
      'sponsorCodeInvalid':
          'यह कोड किसी सक्रिय स्पॉन्सर का नहीं मिला। गलत कोड से रजिस्ट्रेशन रुक जाएगा — कोड जाँचें, या खाली छोड़ दें (कंपनी स्पॉन्सर APS0001)।',
      'createAccount': 'खाता बनाएँ',
      'registerSubtitle':
          'APS Dream Home से जुड़ें और वेरिफाइड टाउनशिप देखें',
      'joinAsLabel': 'मैं इस रूप में जुड़ना चाहता/चाहती हूँ:',
      'roleCustomer': 'ग्राहक',
      'roleCustomerSubtitle': 'प्लॉट खरीदें',
      'roleAssociate': 'एसोसिएट',
      'roleAssociateSubtitle': 'बेचें और कमाएँ',
      'registerFullNameHint': 'अपना पूरा नाम भरें',
      'registerNameMin3': 'नाम कम से कम 3 अक्षरों का होना चाहिए',
      'registerEmailHint': 'अपना ईमेल पता भरें',
      'registerPhoneHint': '10 अंकों का फोन नंबर भरें',
      'registerPhoneInvalid10': 'कृपया सही 10 अंकों का नंबर भरें',
      'registerPasswordHint': 'मज़बूत पासवर्ड बनाएँ',
      'registerPasswordRequired': 'कृपया पासवर्ड भरें',
      'confirmPasswordLabel': 'पासवर्ड दोबारा भरें',
      'registerConfirmPasswordHint': 'अपना पासवर्ड दोबारा भरें',
      'registerConfirmPasswordRequired': 'कृपया पासवर्ड की पुष्टि करें',
      'passwordsDoNotMatch': 'पासवर्ड मेल नहीं खाते',
      'sponsorReferralCodeLabel': 'स्पॉन्सर / रेफरल कोड *',
      'referralCodeOptionalLabel': 'रेफरल कोड (वैकल्पिक)',
      'sponsorCodeHintAssociate':
          'अपना स्पॉन्सर कोड डालें — नहीं है तो कंपनी स्पॉन्सर के अंतर्गत एक्टिवेट हो जाएगा',
      'referralCodeHint':
          'रेफरल कोड भरें (खाली छोड़ने पर APS0001 डिफ़ॉल्ट)',
      'associateSponsorInfo':
          'स्पॉन्सर कोड MLM के लिए ज़रूरी है। अगर आपके पास कोड नहीं है (direct/walk-in), तो खाता कंपनी स्पॉन्सर (APS0001) के अंतर्गत तुरंत एक्टिवेट हो जाएगा। बाद में कारण के साथ स्पॉन्सर बदलने का अनुरोध कर सकते हैं।',
      'customerReferralInfo':
          'रेफरल कोड है? एसोसिएट के अंतर्गत जुड़ने के लिए भरें (या खाली छोड़ें तो APS Dream Home डिफ़ॉल्ट)।',
      'creatingAccount': 'खाता बन रहा है...',
      'alreadyHaveAccount': 'पहले से खाता है? ',
      'termsConsentText':
          'मैं सेवा की शर्तों और प्राइवेसी पॉलिसी से सहमत हूँ, और अपना व्यक्तिगत डेटा रजिस्ट्रेशन व सेवाओं के लिए प्रोसेस करने की सहमति देता/देती हूँ।',
      'termsOfService': 'सेवा की शर्तें',
      'privacyPolicy': 'प्राइवेसी पॉलिसी',
      'registrationSuccessWelcome':
          'रजिस्ट्रेशन सफल! APS Dream Home में आपका स्वागत है।',
      'joinedViaReferral':
          'रेफरल {code} से जुड़े। अपना कोड प्रोफ़ाइल में देखें!',
      'registrationPendingApproval':
          'रजिस्ट्रेशन सफल! एडमिन अप्रूवल बाकी है — अप्रूव होने पर लॉगिन होगा।',
      'forgotPasswordTitle': 'पासवर्ड भूल गए',
      'stepOtp': 'OTP',
      'enterValidEmailAddress': 'कृपया सही ईमेल पता भरें',
      'failedToSendOtp': 'OTP भेजने में विफल',
      'complete6DigitOtp': 'कृपया पूरा 6 अंकों का OTP भरें',
      'invalidOtpCode': 'गलत OTP',
      'failedToResetPassword': 'पासवर्ड रीसेट नहीं हुआ',
      'otpResentSuccess': 'OTP दोबारा भेजा गया',
      'failedToResendOtp': 'OTP दोबारा नहीं भेजा जा सका',
      'resetYourPassword': 'अपना पासवर्ड रीसेट करें',
      'resetPasswordIntro':
          'अपने खाते से जुड़ा ईमेल पता भरें, हम 6 अंकों का वेरिफिकेशन कोड भेजेंगे।',
      'emailExampleHint': 'you@example.com',
      'backToLogin': 'लॉगिन पर वापस जाएँ',
      'enterVerificationCode': 'वेरिफिकेशन कोड भरें',
      'otpSentToEmail': 'हमने 6 अंकों का कोड भेजा है\n{email} पर',
      'verifyOtp': 'OTP वेरिफाई करें',
      'changeEmail': 'ईमेल बदलें',
      'didntReceiveCode': 'कोड नहीं मिला? ',
      'resendOtp': 'OTP दोबारा भेजें',
      'resendInSeconds': '{s} सेकंड में दोबारा भेजें',
      'setNewPassword': 'नया पासवर्ड सेट करें',
      'createStrongPasswordForAccount':
          'अपने खाते के लिए मज़बूत पासवर्ड बनाएँ।',
      'newPasswordLabel': 'नया पासवर्ड',
      'resetPasswordAction': 'पासवर्ड रीसेट करें',
      'hintMin6Chars': 'कम से कम 6 अक्षर',
      'hintContainsNumber': 'एक अंक शामिल हो',
      'hintPasswordsMatch': 'पासवर्ड मेल खाते हैं',
      'passwordResetTitle': 'पासवर्ड रीसेट हुआ',
      'passwordResetSuccessBody':
          'आपका पासवर्ड सफलतापूर्वक रीसेट हो गया।\nअब नए पासवर्ड से लॉगिन करें।',
      'loginAction': 'लॉगिन',
      // Associate portal
      'assocStartMakingSales': 'कमीशन कमाने के लिए बिक्री शुरू करें',
      'assocChangeSponsor': 'स्पॉन्सर बदलें',
      'timeTodayLower': 'आज',
      'timeYesterdayLower': 'कल',
      'timeRecently': 'हाल ही में',
      'timeDaysAgo': '{n} दिन पहले',
      'timeWeeksAgo': '{n} हफ़्ते पहले',
      'timeMonthsAgo': '{n} महीने पहले',
      'assocCommTitle': 'मेरा कमीशन',
      'assocCommNoCommissionsYet': 'अभी कोई कमीशन नहीं',
      'assocCommNotes': 'नोट्स',
      'assocPayTitle': 'मेरी कमाई',
      'assocPayRequestPayout': 'पेआउट का अनुरोध करें',
      'assocPayEarningsLoadFailed': 'कमाई लोड नहीं हुई: {e}',
      'assocPayEarningsOverview': 'कमाई का सारांश',
      'assocPayPendingPayout': 'बाकी पेआउट',
      'assocPayPaidOut': 'भुगतान हो चुका',
      'assocPayProcessingFilter': 'प्रोसेस हो रहा है',
      'assocPayNoEarningsYet': 'अभी कोई कमाई नहीं',
      'assocPayNoFilteredPayouts': 'कोई {f} पेआउट नहीं मिला',
      'assocPayTypeDirectSale': 'डायरेक्ट सेल कमीशन',
      'assocPayTypeTeamBonus': 'टीम बोनस',
      'assocPayTypePerformanceBonus': 'परफ़ॉर्मेंस बोनस',
      'assocPayTypeMilestone': 'माइलस्टोन रिवॉर्ड',
      'assocPayTypeClawback': 'क्लॉबैक',
      'assocPayRefLine': 'रेफ़: {r}',
      'assocTeamTitle': 'मेरी टीम',
      'assocTeamYourSponsor': 'आपका स्पॉन्सर',
      'assocTeamCompanyBadge': 'कंपनी',
      'assocTeamInactiveBadge': 'निष्क्रिय',
      'assocTeamTotalTeam': 'कुल टीम',
      'assocTeamTotalSales': 'कुल बिक्री',
      'assocTeamSearchHint': 'टीम मेंबर खोजें...',
      'assocTeamUnknownMember': 'अज्ञात',
      'assocTeamInactiveStatus': 'निष्क्रिय',
      'assocTeamDownline': 'डाउनलाइन',
      'assocTeamMembersCount': '{n} मेंबर',
      'assocTeamJoined': 'जुड़े',
      'assocTeamNotAvailable': 'उपलब्ध नहीं',
      'assocTeamCallMember': 'मेंबर को कॉल करें',
      'assocTeamNoMatchingMembers': 'कोई मेंबर नहीं मिला',
      'assocTeamNoMembersYet': 'अभी कोई टीम मेंबर नहीं',
      'assocTeamTryDifferentSearch': 'कोई दूसरा शब्द खोजें',
      'assocTeamStartReferring':
          'टीम बनाने के लिए लोगों को रेफर करना शुरू करें',
      'assocLeadTitle': 'मेरी लीड्स',
      'assocLeadSearchHint': 'लीड्स खोजें...',
      'assocLeadImportTooltip': 'लीड्स इम्पोर्ट करें (CSV)',
      'assocLeadExportTooltip': 'लीड्स एक्सपोर्ट करें (CSV)',
      'assocLeadNew': 'नई',
      'assocLeadContacted': 'संपर्क हुआ',
      'assocLeadInterested': 'रुचि है',
      'assocLeadVisited': 'विज़िट की',
      'assocLeadClosed': 'क्लोज़्ड',
      'assocLeadLost': 'लॉस्ट',
      'assocLeadNoLeadsYet': 'अभी कोई लीड नहीं',
      'assocLeadNoStatusLeads': 'कोई {s} लीड नहीं',
      'assocLeadNewAppearHere': 'नई लीड्स यहाँ दिखेंगी',
      'assocLeadTryAdjustFilters': 'फ़िल्टर बदलकर देखें',
      'assocLeadInterestedIn': 'रुचि: {v}',
      'assocLeadBudget': 'बजट',
      'assocLeadNotSpecified': 'नहीं बताया',
      'assocLeadCreated': 'बनाई गई {d}',
      'assocLeadEditTooltip': 'लीड एडिट करें',
      'assocLeadFilterTitle': 'लीड्स फ़िल्टर करें',
      'assocLeadSource': 'स्रोत',
      'assocLeadApplyFilters': 'फ़िल्टर लगाएँ',
      'assocLeadImportTitle': 'लीड्स इम्पोर्ट करें',
      'assocLeadImportHint':
          'CSV लाइनें पेस्ट करें:\nName, Phone, Email\nRajesh, 9876543210, r@mail.com',
      'assocLeadImportAction': 'इम्पोर्ट',
      'assocLeadImportedSummary': '{ok} लीड इम्पोर्ट हुईं, {skip} छोड़ी गईं',
      'assocLeadNoLeadsToExport': 'एक्सपोर्ट करने के लिए कोई लीड नहीं',
      'assocLeadExportSubject': 'लीड्स एक्सपोर्ट ({n})',
      'assocLeadNoPhone': 'इस लीड का फोन नंबर नहीं है',
      'assocLeadNoEmail': 'इस लीड का ईमेल नहीं है',
      'assocLeadMailSubject': 'APS Dream Home — आपकी पूछताछ के संबंध में',
      'assocLeadEditTitle': 'लीड एडिट करें',
      'assocLeadNameRequired': 'नाम *',
      'assocLeadPhoneRequired': 'फ़ोन *',
      'assocLeadPropertyInterest': 'प्रॉपर्टी में रुचि',
      'assocLeadPreferredLocation': 'पसंदीदा जगह',
      'assocLeadBudgetMin': 'बजट न्यूनतम (₹)',
      'assocLeadBudgetMax': 'बजट अधिकतम (₹)',
      'assocLeadNameRequiredMsg': 'नाम ज़रूरी है',
      'assocLeadValidPhoneMsg': 'सही फोन नंबर डालें',
      'assocLeadValidEmailMsg': 'सही ईमेल डालें',
      'assocLeadSaving': 'सेव हो रहा है…',
      'assocLeadSaveChanges': 'बदलाव सेव करें',
      'assocLeadUpdated': 'लीड अपडेट हुई',
      'assocLeadSavedOffline':
          'इस डिवाइस पर सेव हुआ — ऑनलाइन होने पर सिंक होगा',
      'assocLeadCouldNotSave': 'सेव नहीं हो सका: {e}',
      'assocPriorityHigh': 'उच्च',
      'assocPriorityMedium': 'मध्यम',
      'assocPriorityLow': 'निम्न',
      'assocSourceWebsite': 'वेबसाइट',
      'assocSourcePhone': 'फ़ोन',
      'assocSourceEmail': 'ईमेल',
      'assocSourceReferral': 'रेफरल',
      'assocSourceSocial': 'सोशल',
      'assocSourceCampaign': 'कैंपेन',
      'assocDashUserNotFound': 'यूज़र नहीं मिला',
      'assocDashConsentLoadFailed': 'सहमति की स्थिति लोड नहीं हुई।',
      'assocDashRecentCommissions': 'हाल के कमीशन',
      'assocDashNoCommissionsYet': 'अभी कोई कमीशन नहीं',
      'assocDashCommissionsLoadFailed': 'कमीशन लोड नहीं हुए',
      'assocDashYourReferralCode': 'आपका रेफरल कोड',
      'assocDashNotIssuedYet': 'अभी जारी नहीं हुआ',
      'assocDashReferralNotIssuedMsg':
          'आपका रेफरल कोड अभी जारी नहीं हुआ है। अपने एडमिन से कहें कि आपके अकाउंट के लिए रेफरल चालू करें।',
      'assocDashReferralCopied': 'रेफरल कोड कॉपी हो गया!',
      'assocDashCopy': 'कॉपी',
      'assocDashTotalEarnings': 'कुल कमाई',
      'assocDashPendingBalance': 'बाकी (बैलेंस)',
      'assocDashTotalReferrals': 'कुल रेफरल',
      'assocDashQuickActions': 'त्वरित काम',
      'assocDashCommissionFallback': 'कमीशन',
      'assocDashRankLine': 'रैंक: {r}',
      'assocDashMlmInactive':
          'MLM प्रोग्राम प्रोफ़ाइल अभी चालू नहीं हुई है — टीम द्वारा प्रोफ़ाइल बनते ही रेफरल और कमीशन शुरू होंगे।',
      'assocDashCongratulations': 'बधाई हो!',
      'assocDashHighestRank': 'आप सबसे ऊँचे रैंक पर पहुँच गए हैं - {r}!',
      'assocDashRankSummary':
          '₹{c} कमीशन कमाया • {d} डायरेक्ट • {next} तक पहुँचने के लिए ₹{s} बिक्री',
      'assocDashLoadRankData': 'प्रगति देखने के लिए रैंक डेटा लोड करें',
      'assocDashGenealogy': 'जीनियोलॉजी',
      'assocDashCommissions': 'कमीशन',
      'assocDashPayouts': 'पेआउट',
      'assocDashMyWallet': 'मेरा वॉलेट',
      'assocDashFollowups': 'फ़ॉलो-अप',
      'assocDashLeaderboard': 'लीडरबोर्ड',
      'assocDashRankProgress': 'रैंक प्रगति',
      'assocDashSalary': 'सैलरी',
      'assocDashCollections': 'कलेक्शन',
      'assocDashProperties': 'प्रॉपर्टी',
      'assocDashMyCustomers': 'मेरे कस्टमर',
      'assocDashRewards': 'रिवॉर्ड्स',
      'assocDashDisputes': 'विवाद',
      'assocDashAllowances': 'भत्ते',
      'assocDashRecordings': 'रिकॉर्डिंग्स',
      'assocDashWorkflows': 'वर्कफ़्लो',
      'assocDashMyBookings': 'मेरी बुकिंग',
      'assocDashEmiTracker': 'EMI ट्रैकर',
      'assocDashMarketingFlyers': 'मार्केटिंग फ़्लायर',
      'assocDashOffers': 'ऑफर',
      'assocDashAiDashboard': 'AI डैशबोर्ड',
      'assocDashQuickSend': 'क्विक सेंड',
      'assocDashSiteVisits': 'साइट विज़िट',
      'assocDashCustomerDocs': 'कस्टमर डॉक्स',
      'assocDashComplaints': 'शिकायतें',
      'assocDashIdCard': 'ID कार्ड',
      'assocDashPosters': 'पोस्टर',
      'assocDashBonanza': 'बोनांज़ा',
      'assocDashTdsDesk': 'TDS डेस्क',
      'assocDashAdvances': 'एडवांस',
      'assocDashDocuments': 'दस्तावेज़',
      'assocConsentTitle': 'एसोसिएट आचार संहिता',
      'assocConsentFirstTimeNotice':
          'पहला लॉगिन ज़रूरी: एसोसिएट पोर्टल इस्तेमाल करने से पहले आपको यह आचार संहिता पढ़कर स्वीकार करनी होगी। भारतीय सूचना प्रौद्योगिकी अधिनियम, 2000 के तहत यह कानूनी रूप से बाध्यकारी डिजिटल समझौता है।',
      'assocConsentParties':
          'पक्षकार: APS Dream Home (कंपनी) और आप (एसोसिएट)।',
      'assocConsentObligations': 'एसोसिएट के दायित्व',
      'assocConsentOb1':
          'प्रोफेशनल आचरण: सभी लेन-देन पेशेवर, नैतिक और कानूनी तरीके से करें।',
      'assocConsentOb2':
          'फिड्यूशियरी कर्तव्य: कंपनी और क्लाइंट दोनों के सर्वोत्तम हित में काम करें; हर महत्वपूर्ण तथ्य बताएँ।',
      'assocConsentOb3':
          'भ्रष्टाचार-विरोधी: कोई रिश्वत, किकबैक या अनुचित लाभ न दें, न लें।',
      'assocConsentOb4':
          'गोपनीयता: कंपनी की प्रोप्राइटरी जानकारी, क्लाइंट डेटा और प्राइसिंग रणनीतियाँ गोपनीय रखें।',
      'assocConsentOb5':
          'डेटा सुरक्षा: क्लाइंट का व्यक्तिगत डेटा DPDP अधिनियम, 2023 के अनुसार संभालें; बिना अनुमति किसी थर्ड पार्टी से साझा न करें।',
      'assocConsentOb6':
          'मार्केटिंग अनुपालन: सारी मार्केटिंग RERA के अनुसार करें; कोई भ्रामक या झूठा दावा न करें।',
      'assocConsentOb7':
          'कमीशन संरचना: त्रिपक्षीय मास्टर डीड के अनुसार; बदलाव सिर्फ कंपनी की लिखित मंज़ूरी से।',
      'assocConsentOb8':
          'कानूनों का पालन: RERA, भारतीय अनुबंध अधिनियम 1872, संपत्ति हस्तांतरण अधिनियम 1882 और स्टाम्प अधिनियम 1899 का पालन करें।',
      'assocConsentOb9':
          'बिना मंज़ूरी के कोई वचन नहीं: कंपनी की ओर से पूर्व लिखित मंज़ूरी के बिना कोई प्रतिबद्धता न करें।',
      'assocConsentOb10':
          'समाप्ति: दोनों पक्षों से 30 दिन की लिखित सूचना; बकाया कमीशन सेटलमेंट पॉलिसी के अनुसार निपटाए जाएँगे।',
      'assocConsentBreach': 'उल्लंघन के परिणाम',
      'assocConsentBreach1': 'अकाउंट तुरंत सस्पेंड हो सकता है',
      'assocConsentBreach2': 'बकाया कमीशन ज़ब्त हो सकते हैं',
      'assocConsentBreach3': 'एसोसिएशन समाप्त हो सकती है',
      'assocConsentBreach4':
          'नुकसान की वसूली के लिए कानूनी कार्रवाई हो सकती है',
      'assocConsentAgreeText':
          'मैं, एसोसिएट, ने इस एसोसिएट आचार संहिता, त्रिपक्षीय मास्टर डीड और यहाँ उल्लिखित सभी कंपनी पॉलिसियों के सभी नियम और शर्तें ध्यान से पढ़ी, समझी हैं और उनसे कानूनी रूप से बाध्य होने पर सहमत हूँ।',
      'assocConsentDecline': 'मैं असहमत हूँ',
      'assocConsentAccept': 'मैं आचार संहिता स्वीकार करता/करती हूँ',
      'assocConsentCheckRequired':
          'आचार संहिता स्वीकार करने के लिए यह बॉक्स चेक करना ज़रूरी है।',
      'assocConsentRecordFailed': 'स्वीकृति दर्ज नहीं हो सकी। फिर कोशिश करें।',
      // EMI tracker
      'assocEmiUserNotFound': 'उपयोगकर्ता नहीं मिला',
      'assocEmiOfflineTitle': 'आप ऑफ़लाइन हैं',
      'assocEmiOfflineCached':
          '{n} कैश्ड EMI रिकॉर्ड दिख रहे हैं। ऑनलाइन होने पर सिंक हो जाएँगे।',
      'assocEmiOfflineNoCache':
          'कोई कैश्ड डेटा नहीं है। लोड करने के लिए इंटरनेट से जुड़ें।',
      'assocEmiUnknownTime': 'अज्ञात समय',
      'assocEmiStaleBanner':
          '{t} का कैश्ड डेटा दिख रहा है। रीफ़्रेश के लिए नीचे खींचें।',
      'assocEmiCachedShort': 'कैश्ड',
      'assocEmiLoadedFromCache': '{t} पर कैश से लोड हुआ',
      'assocEmiLoadedFromCacheStale': '{t} पर कैश से लोड हुआ (पुराना)',
      'assocEmiSubtitle': 'कस्टमर की EMIs — आने वाली और बकाया',
      'assocEmiUpcoming': 'आने वाली',
      'assocEmiOverdueBadge': 'बकाया',
      'assocEmiPlotLine': 'प्लॉट: {p}',
      'assocEmiPlotBooking': 'प्लॉट: {p}  •  {b}',
      'assocEmiDueLine': 'देय: {d}',
      'assocEmiAllClear': 'सब क्लियर!',
      'assocEmiEmptyHint': 'आपके कस्टमर की कोई आने वाली या बकाया EMI नहीं है',
      'lakhShort': 'लाख',
      'croreShort': 'करोड़',
      // Commission advances & loans
      'assocAdvTitle': 'कमीशन एडवांस और लोन',
      'assocAdvRequestTitle': 'कमीशन एडवांस का अनुरोध करें',
      'assocAdvRequestSubtitle':
          '0% ब्याज वाला इमरजेंसी फंड, जो आगे के कमीशन पेआउट से अपने आप वसूल हो जाता है।',
      'assocAdvAmountLabel': 'एडवांस राशि (₹)',
      'assocAdvTenureLabel': 'चुकाने की अवधि',
      'assocAdvMonths': '{n} महीने',
      'assocAdvPurposeLabel': 'उद्देश्य',
      'assocAdvInvalidAmount': 'कृपया सही राशि डालें',
      'assocAdvSubmittedFallback': 'एडवांस अनुरोध सबमिट हो गया!',
      'assocAdvRejectedFallback': 'सर्वर ने एडवांस अनुरोध अस्वीकार कर दिया',
      'assocAdvSubmitAction': 'एडवांस आवेदन सबमिट करें',
      'assocAdvEmergencyTitle': 'इमरजेंसी वेलफेयर एडवांस',
      'assocAdvInterestFree': 'एसोसिएट्स के लिए ब्याज-मुक्त (0% APR)',
      'assocAdvMaxLimit': 'अधिकतम पात्र सीमा',
      'assocAdvAsPerReview': 'समीक्षा के अनुसार',
      'assocAdvTotalRecovered': 'कुल वसूला गया',
      'assocAdvActiveTracker': 'सक्रिय चुकौती ट्रैकर',
      'assocAdvDisbursed': 'वितरित: ₹{amt}',
      'assocAdvTenureShort': 'अवधि: {n} माह',
      'assocAdvRecoveredLine': 'वसूला: ₹{a} / ₹{b}',
      'assocAdvHistory': 'एडवांस इतिहास',
      'assocAdvNoApplications': 'अभी तक कोई एडवांस आवेदन सबमिट नहीं हुआ।',
      'assocAdvFallbackPurpose': 'एडवांस',
      'assocAdvHistoryTitle': '₹{amt} - {p}',
      'assocAdvStatusLine': 'स्थिति: {s}',
      'assocAdvPolicy': 'एडवांस पॉलिसी दिशानिर्देश',
      // Allowances
      'assocAllowLoadFailedFallback': 'अलाउंस लोड नहीं हुए',
      'assocAllowOfficeSupport': 'ऑफ़िस सपोर्ट · {label}',
      'assocAllowLeadershipFallback': 'लीडरशिप',
      'assocAllowRankLine': 'रैंक {r} · {m}',
      'assocAllowVolumeLine': '{a} / {t} वॉल्यूम · {s}',
      'assocAllowQualified': 'योग्य',
      'assocAllowNotQualified': 'अभी योग्य नहीं',
      'assocAllowSiteVisits': 'साइट विज़िट (फ्यूल क्लेम योग्य)',
      'assocAllowVisitLine': '{d} · {s} {c}',
      'assocAllowClaimedTag': '· क्लेम किया',
      'assocAllowPastClaims': 'पिछले क्लेम',
      'assocAllowClaimLine': '{d} · {amt} · {s}',
      'assocAllowClaimsNote':
          'नए ऑफ़िस/फ्यूल अलाउंस क्लेम वेब डेस्क से सबमिट होते हैं - मंज़ूरी के बाद पेआउट होता है।',
      'assocAllowEmptyRows': 'कुछ नहीं है।',
      // TDS desk
      'assocTdsLoadFailed': 'TDS जानकारी लोड नहीं हो सकी।',
      'assocTdsTitle': 'TDS सर्टिफिकेट और टैक्स डेस्क',
      'assocTdsSummary': 'सालाना TDS सारांश',
      'assocTdsGrossPayout': 'सकल पेआउट',
      'assocTdsDeducted': 'TDS कटा',
      'assocTdsDeductedRate': 'TDS कटा ({n}%)',
      'assocTdsNetReceived': 'नेट मिला',
      'assocTdsDeductorTan': 'डिडक्टर TAN: {tan}',
      'assocTdsNotConfigured': 'अभी कॉन्फ़िगर नहीं है',
      'assocTdsSection': 'सेक्शन: {s}',
      'assocTdsForm16aTitle': 'TRACES Form 16A सर्टिफिकेट',
      'assocTdsForm16aSubtitle': 'डिजिटल सिग्नेचर के साथ तिमाही आयकर विवरण',
      'assocTdsForm16aNote':
          'Form 16A PDF फाइनेंस डेस्क से ईमेल पर भेजा जाएगा। आपका TDS सारांश ऊपर दिख रहा है।',
      'assocTdsCouldNotOpenLink': 'सर्टिफिकेट लिंक नहीं खुल सका।',
      'assocTdsQuarterly': 'तिमाही TDS जमा विवरण',
      'assocTdsDeposited': 'जमा किया गया',
      'assocTdsInProgress': 'प्रक्रिया में',
      'assocTdsCommission': 'कमीशन: ₹{amt}',
      'assocTdsTds': 'TDS: ₹{amt}',
      'assocTdsChallanRef': 'चालान रेफ़: {ref}',
      // ID card
      'assocIdLoadFailed': 'ID कार्ड लोड नहीं हो सका। फिर कोशिश करें।',
      'assocIdCodeReady': 'आपका रेफरल कोड तैयार है: {code}',
      'assocIdCreateCodeFallback': 'कोड नहीं बन सका। फिर कोशिश करें।',
      'assocIdCreateCodeFailed': 'कोड नहीं बन सका: {e}',
      'assocIdTitle': 'आधिकारिक एसोसिएट ID कार्ड',
      'assocIdFlipTooltip': 'कार्ड पलटें',
      'assocIdTapFront': 'सामने का हिस्सा देखने के लिए टैप करें',
      'assocIdTapBack': 'QR / पीछे का हिस्सा देखने के लिए कार्ड पर टैप करें',
      'assocIdShareMessage':
          '👋 नमस्ते! मैं *{name}* हूँ, *APS Dream Home Developers गोरखपुर* में अधिकृत रियल एस्टेट चैनल पार्टनर।\n\n🆔 एसोसिएट कोड: *{code}*\n🌟 रैंक: *{rank}*\n📞 कॉल/WhatsApp: {phone}\n\nAPS Dream Home टाउनशिप देखें: {url}',
      'assocIdActivating': 'कोड एक्टिवेट हो रहा है…',
      'assocIdActivateAction': 'मेरा रेफरल कोड एक्टिवेट करें',
      'assocIdCertificateTitle': 'अधिकृत प्रतिनिधित्व प्रमाणपत्र',
      'assocIdCertificateBody':
          'यह डिजिटल पहचान कार्ड पुष्टि करता है कि {name} ({code}) APS Dream Home Developers Pvt. Ltd. के अधिकृत प्रतिनिधि हैं। क्लाइंट पीछे के QR कोड को स्कैन करके प्रामाणिकता जाँच सकते हैं।',
      'assocIdCertificateBodyPending':
          'यह कार्ड रेफरल कोड एक्टिवेट होने के बाद आधिकारिक वेरिफिकेशन के लिए मान्य होगा। ऊपर "मेरा रेफरल कोड एक्टिवेट करें" दबाएँ।',
      'assocIdOfficialBadge': 'आधिकारिक ID',
      'assocIdAssociateCodeLabel': 'एसोसिएट कोड:',
      'assocIdNotIssuedYet': 'अभी जारी नहीं हुआ',
      'assocIdMobileLabel': 'मोबाइल:',
      'assocIdValidTillLabel': 'मान्य तक:',
      'assocIdSponsorLabel': 'स्पॉन्सर:',
      'assocIdVerificationQr': 'आधिकारिक वेरिफिकेशन QR',
      'assocIdScanToVerify':
          'अधिकृतता जाँचने और इन्वेंटरी देखने के लिए स्कैन करें',
      'assocIdQrPending': 'रेफरल कोड एक्टिवेट होने पर QR मिलेगा',
      'assocIdCodeLine': 'कोड: {code}',
      'assocIdNonTransferable':
          'पूरी तरह अहस्तांतरणीय। दुरुपयोग दंडनीय कानूनी अपराध है।',
      // Bonanza contests
      'assocBonLoadFailed': 'बोनांज़ा रेस लोड नहीं हो सकीं।',
      'assocBonTitle': 'बोनांज़ा कॉन्टेस्ट और लीडरबोर्ड',
      'assocBonActiveRaces': 'सक्रिय बोनांज़ा रेस 2026',
      'assocBonHeaderHint':
          'आपकी असली बुकिंग के आधार पर सक्रिय बोनांज़ा टारगेट की आपकी प्रगति।',
      'assocBonMyProgress': 'मेरे बोनांज़ा टारगेट की प्रगति',
      'assocBonNoRaces':
          'अभी कोई सक्रिय बोनांज़ा रेस नहीं है। नई रेस घोषित होते ही यहाँ दिखेगी।',
      'assocBonRaceFallback': 'बोनांज़ा कॉन्टेस्ट',
      'assocBonDaysLeft': '{n} दिन बाकी',
      'assocBonPrize': '🎁 इनाम: {p}',
      'assocBonAchievedPlots': 'हासिल: {c} / {t} प्लॉट',
      'assocBonPercentCompleted': '{n}% पूरा',
      'assocBonLeaderboard': '🏆 टॉप 5 एसोसिएट सेल्स लीडरबोर्ड',
      'assocBonNoLeaderboardData':
          'अभी लीडरबोर्ड के लिए कोई बुकिंग डेटा नहीं है।',
      'assocBonCity': 'शहर: {c}',
      'assocBonPlots': '{n} प्लॉट',
      'assocBonEarned': '₹{amt} कमाए',
      // Company offers page
      'assocOffersTitle': 'कंपनी ऑफर',
      'assocOffersNoLive': 'अभी कोई लाइव ऑफर नहीं है — जल्द फिर देखें।',
      'assocAchievedLabel': 'हासिल',
      'assocOffersReward': 'इनाम: {r}',
      'assocOffersCommissionBoost': '+{v}% कमीशन',
      'assocOffersGift': 'गिफ्ट: {v}',
      'assocOffersBonus': '₹{amt} बोनस',
      'assocOffersValid': 'मान्य {s} → {e}',
      'assocOffersYourProgress': 'आपकी प्रगति',
      'assocOffersBookingsProgress': '{v} / {t} बुकिंग',
      'assocOffersAmountProgress': '₹{v} / ₹{t}',
      'assocOffersPromoHeading': 'कस्टमर प्रोमो कोड - शेयर करें और कमाएँ',
      'assocOffersFestivalFallback': 'त्योहार स्पेशल',
      'assocOffersCodeCopied': 'कोड {c} कॉपी हो गया',
      'assocOffersShareText':
          '🎁 APS Dream Homes - {f}\n\nकिसी भी APS टाउनशिप में प्लॉट बुकिंग पर ({d}) बचाने के लिए कोड {c} इस्तेमाल करें।\n{min}ऑफर: https://apsdreamhome.com/offers',
      'assocOffersMinBooking': 'न्यूनतम बुकिंग ₹{amt}. ',
      'assocOffersDiscFlat': '₹{v} की छूट',
      'assocOffersDiscPerSqft': '₹{v}/sqft',
      'assocOffersDiscCashback': '₹{v} कैशबैक',
      'assocOffersDiscGift': 'बुकिंग पर गिफ्ट',
      'assocOffersDiscPercent': '{v}% की छूट',
      // Career rewards page
      'assocRewardsLoadFailedFallback': 'रिवॉर्ड्स लोड नहीं हुए',
      'assocRewardsRewardFallback': 'रिवॉर्ड',
      'assocRewardsClaimSubmitted': 'क्लेम सबमिट हो गया',
      'assocRewardsClaimFailed': 'क्लेम नहीं हुआ',
      'assocRewardsTitle': 'करियर रिवॉर्ड्स',
      'assocRewardsEmpty':
          'अभी कोई रिवॉर्ड माइलस्टोन नहीं है।\nरैंक बढ़ने पर रिवॉर्ड्स अनलॉक होंगे।',
      'assocRewardsMilestones': 'रिवॉर्ड माइलस्टोन',
      'assocRewardsOverview': 'रिवॉर्ड्स का सारांश',
      'assocRewardsClaimed': 'क्लेम किया',
      'assocRewardsDelivered': 'डिलीवर हुआ',
      'assocRewardsNext': 'अगला: {r}',
      'assocRewardsClaimAction': 'क्लेम करें',
      'assocRewardsValueTarget': '₹{amt} मूल्य · वॉल्यूम टारगेट {n}',
      'assocRewardsClaimTitle': 'क्लेम: {n}',
      'assocRewardsDeliveryLabel': 'डिलीवरी',
      'assocRewardsDeliveryOffice': 'ऑफ़िस से लें',
      'assocRewardsDeliveryCourier': 'कूरियर',
      'assocRewardsContactPhone': 'संपर्क फ़ोन',
      'assocRewardsShippingAddress': 'शिपिंग पता *',
      'assocRewardsCourierAddressRequired': 'कूरियर के लिए पता ज़रूरी है',
      'assocRewardsSubmitClaim': 'क्लेम सबमिट करें',
      // Genealogy page
      'assocGenInviteMessage':
          'मेरे रेफरल कोड {c} से APS Dream Home जॉइन करें और मेरी टीम का हिस्सा बनें!\nhttps://apsdreamhome.com/ref/{c}\nकोड के साथ रजिस्टर करें: {c}',
      'assocGenInviteTooltip': 'मेंबर इनवाइट करें',
      'assocGenShowAllLevels': 'सभी लेवल दिखाएँ',
      'assocGenShowLevels': '{n} लेवल दिखाएँ',
      'assocGenStartNetwork': 'अपना नेटवर्क बनाना शुरू करें',
      'assocGenPreparingInvite': 'इनवाइट तैयार हो रहा है…',
      'assocGenInviteMembers': 'मेंबर इनवाइट करें',
      'assocGenDirectMembers': 'डायरेक्ट मेंबर',
      'assocGenTotalCommission': 'कुल कमीशन',
      'assocGenJoinedOn': '{d} को जुड़े',
      // Change sponsor page
      'assocSponsorLoadFailedFallback': 'स्पॉन्सर की जानकारी लोड नहीं हुई।',
      'assocSponsorCatWrongCode': 'गलत कोड लग गया था (रजिस्ट्रेशन सुधार)',
      'assocSponsorCatMentorLeft': 'स्पॉन्सर कंपनी छोड़ चुका है',
      'assocSponsorCatMentorInactive':
          'स्पॉन्सर निष्क्रिय है / सपोर्ट नहीं मिलता',
      'assocSponsorCatMentorUnavailable':
          'स्पॉन्सर लंबे समय से उपलब्ध नहीं है',
      'assocSponsorCatCityChange': 'काम का प्रोजेक्ट / शहर बदल गया',
      'assocSponsorCatReassignment': 'कंपनी / एडमिन ने रीअसाइनमेंट किया',
      'assocSponsorCatOther': 'अन्य (कारण में विवरण लिखें)',
      'assocSponsorChecking': 'स्पॉन्सर कोड चेक हो रहा है...',
      'assocSponsorCodeOwner': 'यह कोड इनका है: {name}{meta}',
      'assocSponsorCodeInvalid':
          'यह कोड किसी सक्रिय स्पॉन्सर का नहीं मिला — कोड जाँचकर सही कोड डालें।',
      'assocSponsorEnterCode': 'नया स्पॉन्सर कोड डालें',
      'assocSponsorSelectCategory': 'कैटेगरी चुनें',
      'assocSponsorReasonMin': 'कारण कम से कम {n} अक्षर लिखें',
      'assocSponsorRequestSubmitted':
          'अनुरोध सबमिट हो गया — एडमिन मंज़ूरी के बाद ही स्पॉन्सर बदलेगा',
      'assocSponsorRequestFailed': 'अनुरोध सबमिट नहीं हुआ',
      'assocSponsorRequestFailedWith': 'अनुरोध सबमिट नहीं हुआ: {e}',
      'assocSponsorCancelled': 'अनुरोध कैंसल हो गया',
      'assocSponsorCancelFailed': 'कैंसल नहीं हुआ',
      'assocSponsorCancelFailedWith': 'कैंसल नहीं हुआ: {e}',
      'assocSponsorInfo':
          'स्पॉन्सर अपने आप नहीं बदलता। कारण के साथ अनुरोध भेजें — एडमिन मंज़ूरी देगा तभी बदलाव होगा, और आपकी पूरी टीम साथ जाएगी। दूसरों की टीम तोड़ने के लिए यह रास्ता बंद है।',
      'assocSponsorEarningsRule':
          'कमाई का नियम: ट्रांसफर मंज़ूर होने के बाद आपकी टीम के भविष्य के कमीशन नए स्पॉन्सर के अंतर्गत गिने जाएँगे। पहले कमाए गए कमीशन और गणनाएँ वैसी ही रहेंगी — इतिहास कभी नहीं बदलता।',
      'assocSponsorRequestHistory': 'अनुरोध इतिहास',
      'assocSponsorNoRequests':
          'अभी तक कोई स्पॉन्सर बदलाव अनुरोध नहीं है।',
      'assocSponsorNoneAssigned': 'अभी कोई स्पॉन्सर असाइन नहीं है।',
      'assocSponsorCompanyBadge': 'कंपनी स्पॉन्सर',
      'assocSponsorInactiveWarning':
          'आपके स्पॉन्सर का अकाउंट अब सक्रिय नहीं है। नीचे नए स्पॉन्सर का कोड डालकर ट्रांसफर अनुरोध भेजें — एडमिन मंज़ूर करेगा तो आप नए स्पॉन्सर के अंतर्गत आ जाएँगे।',
      'assocSponsorPendingTitle': 'अनुरोध लंबित है',
      'assocSponsorPendingCode': 'नया स्पॉन्सर कोड: {c}',
      'assocSponsorPendingCategory': 'कैटेगरी: {c}',
      'assocSponsorPendingReason': 'कारण: {r}',
      'assocSponsorPendingSubmitted': 'सबमिट: {d}',
      'assocSponsorCancelling': 'कैंसल हो रहा है...',
      'assocSponsorCancelRequest': 'अनुरोध कैंसल करें',
      'assocSponsorNewRequest': 'नया अनुरोध',
      'assocSponsorCodeLabel': 'नया स्पॉन्सर कोड *',
      'assocSponsorCodeHint': 'जिस स्पॉन्सर के अंतर्गत जाना है उसका कोड',
      'assocSponsorCategoryLabel': 'कैटेगरी *',
      'assocSponsorReasonLabel': 'कारण *',
      'assocSponsorReasonHint':
          'साफ़ लिखें स्पॉन्सर क्यों बदलना है (कम से कम {n} अक्षर)',
      'assocSponsorReasonHelperShort':
          '{len} / {min} अक्षर — और {min} - {len} अक्षर लिखें',
      'assocSponsorReasonHelperOk': '{len} अक्षर — ठीक है',
      'assocSponsorSending': 'भेजा जा रहा है...',
      'assocSponsorSubmit': 'बदलाव अनुरोध भेजें',
      'assocSponsorAdminNote': 'एडमिन नोट: {n}',
      // Call recordings page
      'assocRecTitle': 'कॉल रिकॉर्डिंग्स',
      'assocRecLoadFallback': 'रिकॉर्डिंग्स लोड नहीं हुईं',
      'assocRecNoteSaved': 'नोट सेव हो गया',
      'assocRecEmpty': 'अभी कोई कॉल रिकॉर्डिंग नहीं है।',
      'assocRecRecordingFallback': 'रिकॉर्डिंग',
      'assocRecNoteAction': 'नोट',
      'assocRecNoteDialogTitle': 'रिकॉर्डिंग नोट',
      'assocRecNoteLabel': 'नोट',
      'assocRecDuration': '{m} मिनट {s} सेकंड',
      // Commission disputes page
      'assocDispTitle': 'कमीशन विवाद',
      'assocDispRaiseAction': 'विवाद उठाएँ',
      'assocDispLoadFallback': 'विवाद लोड नहीं हुए',
      'assocDispRaised': 'विवाद दर्ज हो गया',
      'assocDispRaiseFailed': 'विवाद दर्ज नहीं हुआ',
      'assocDispEmpty':
          'कोई कमीशन विवाद नहीं है।\nअगर कमीशन गलत लगे तो "विवाद उठाएँ" पर टैप करें।',
      'assocDispFallbackTitle': 'विवाद',
      'assocDispClaimed': '₹{a} का दावा',
      'assocDispResolution': 'समाधान: {r}',
      'assocDispSheetTitle': 'कमीशन विवाद दर्ज करें',
      'assocDispTitleLabel': 'शीर्षक *',
      'assocDispDescLabel': 'विवरण *',
      'assocDispAmountLabel': 'दावा राशि (₹, वैकल्पिक)',
      'assocDispRequired': 'शीर्षक और विवरण ज़रूरी हैं',
      'assocDispSubmit': 'विवाद सबमिट करें',
      // Complaints page
      'assocCompTitle': 'असाइन की गई शिकायतें',
      'assocCompLoadFailed': 'शिकायतें लोड नहीं हो सकीं।',
      'assocCompTicketFallback': 'टिकट',
      'assocCompBookingId': 'बुकिंग ID: {id}',
      'assocCompSlaDeadline': 'SLA समय-सीमा: {d}',
      'assocCompSlaBreached': '(समय-सीमा टूटी)',
      'assocCompCallCustomer': 'ग्राहक को कॉल करें: {p}',
      'assocCompReadOnlyNote':
          'जवाब और स्टेटस अपडेट एडमिन टिकट डेस्क से होता है — यह स्क्रीन आपको असाइन किए गए टिकट दिखाती है।',
      'assocCompEmptyTitle': 'अभी कोई शिकायत असाइन नहीं हुई है',
      'assocCompEmptyHint':
          'जब एडमिन कोई सपोर्ट टिकट आपको असाइन करेगा, वह यहाँ दिखेगा।',
      // Customer documents page
      'assocCustDocTitle': 'मेरे ग्राहकों के दस्तावेज़',
      'assocCustDocLoadFailed': 'ग्राहक दस्तावेज़ लोड नहीं हो सके।',
      'assocCustDocCannotOpen': 'यह दस्तावेज़ अभी ऐप से नहीं खुल सकता',
      'assocCustDocEmptyFile': 'दस्तावेज़ फ़ाइल खाली है',
      'assocCustDocDownloadFailed': 'दस्तावेज़ डाउनलोड नहीं हो सका: {e}',
      'assocCustDocNoApp': 'इस फ़ाइल को खोलने के लिए कोई ऐप नहीं है',
      'assocCustDocShareFailed': 'दस्तावेज़ शेयर नहीं हो सका: {e}',
      'assocCustDocFallback': 'दस्तावेज़',
      'assocCustDocShareSave': 'शेयर / सेव करें',
      'assocCustDocEmptyTitle': 'अभी कोई ग्राहक दस्तावेज़ नहीं है',
      'assocCustDocEmptyHint':
          'जब आपके ज़रिए बुकिंग करने वाला ग्राहक अपने लॉकर में दस्तावेज़ अपलोड करेगा, वह यहाँ दिखेगा।',
      'assocDocPending': 'लंबित',
      // Official document vault page
      'assocVaultTitle': 'आधिकारिक दस्तावेज़ वॉल्ट',
      'assocVaultDossierTitle': 'अधिकृत एसोसिएट डोज़ियर',
      'assocVaultDossierSubtitle':
          'आपकी एम्पैनलमेंट और कानूनी मान्यता प्रमाणपत्रों की एन्क्रिप्टेड डिजिटल प्रतियाँ।',
      'assocVaultVerifiedCredentials': 'वेरिफाइड क्रेडेंशियल्स',
      'assocVaultEmpty':
          'अभी कोई दस्तावेज़ जारी नहीं हुआ है। कंपनी द्वारा जारी होते ही आपका एम्पैनलमेंट लेटर और प्रमाणपत्र यहाँ दिखेंगे।',
      'assocVaultOpenTooltip': 'दस्तावेज़ खोलें',
      'assocVaultNoFile': 'इस दस्तावेज़ के लिए अभी कोई फ़ाइल नहीं है',
      'assocVaultCouldNotOpen': '{p} नहीं खुल सका',
      // Shared small labels (offline booking / posters / deal pipeline)
      'unknownLabel': 'अज्ञात',
      'valueLabel': 'वैल्यू',
      'probabilityLabel': 'संभावना',
      'notesLabel': 'नोट्स',
      'nameRequiredLabel': 'नाम *',
      'leadNameHint': 'लीड का नाम',
      'emailLabel': 'ईमेल',
      'emailAddressHint': 'ईमेल पता',
      'propertyInterestLabel': 'प्रॉपर्टी रुचि',
      'propertyInterestHint': 'जैसे, 3 BHK अपार्टमेंट',
      'budgetLabel': 'बजट',
      'budgetAmountHint': 'बजट राशि',
      'additionalNotesHint': 'अतिरिक्त नोट्स',
      'endCallShort': 'समाप्त',
      'targetBusinessValue': 'लक्ष्य: {value}',
      // Associate workflows page
      'assocWorkflowsTitle': 'वर्कफ़्लो ऑटोमेशन',
      'assocWorkflowsLoadFallback': 'वर्कफ़्लो लोड नहीं हुए',
      'assocWorkflowsEmpty':
          'कोई ऑटोमेशन रूल नहीं है।\nनए रूल्स वेब बिल्डर से बनाएँ।',
      'assocWorkflowsNumber': 'वर्कफ़्लो #{id}',
      'assocWorkflowsActive': 'सक्रिय',
      'assocWorkflowsPaused': 'रुका हुआ',
      // Associate marketing hub page
      'assocMarketingTitle': 'WhatsApp मार्केटिंग फ्लायर्स',
      'assocMarketingWhatsAppFail':
          'WhatsApp खोलने में समस्या। टेक्स्ट क्लिपबोर्ड पर कॉपी हो गया!',
      'assocMarketingBanner':
          '⚡ 1-क्लिक में अपने नाम व नंबर के साथ प्रचार पोस्टर WhatsApp स्टेटस व ग्रुप्स में भेजें और रोज़ाना ग्राहक पाएँ!',
      'assocMarketingEmptyCategory': 'इस श्रेणी में कोई पोस्टर नहीं मिला',
      'assocMarketingFallbackTitle': 'टाउनशिप',
      'assocMarketingFallbackBadge': 'नया',
      'assocMarketingShareWhatsApp': 'WhatsApp पर शेयर करें',
      'assocMarketingCopyText': 'टेक्स्ट कॉपी करें',
      'assocMarketingCopied': 'पोस्टर टेक्स्ट कॉपी हो गया!',
      // Associate offline booking page
      'assocOfflineTitle': 'ऑफलाइन बुकिंग',
      'assocOfflineSelectColonyPlot': 'कृपया कॉलोनी और प्लॉट चुनें',
      'assocOfflineBookingSubmitted':
          'बुकिंग सर्वर पर सफलतापूर्वक सबमिट हो गई।',
      'assocOfflineSavedNotConfirmed':
          'इस डिवाइस पर सेव हो गई — सर्वर ने अभी पुष्टि नहीं की, ऑनलाइन होने पर दोबारा कोशिश होगी।',
      'assocOfflineSavedOffline':
          'बुकिंग ऑफलाइन सेव हो गई। ऑनलाइन होने पर सिंक होगी।',
      'assocOfflinePendingSync': '{n} बुकिंग सिंक बाकी',
      'assocOfflineAutoSyncing': 'अभी ऑटो-सिंक हो रहा है...',
      'assocOfflineSyncNowCta': 'अभी सिंक करें',
      'assocOfflineSelectColonyPlotTitle': 'कॉलोनी और प्लॉट चुनें',
      'assocOfflineSelectColonyHint': 'कॉलोनी चुनें',
      'assocOfflineColonyLabel': 'कॉलोनी',
      'assocOfflineSelectPlotHint': 'प्लॉट चुनें',
      'assocOfflinePlotLabel': 'प्लॉट',
      'assocOfflinePlotNumber': 'प्लॉट {n}',
      'assocOfflineClientDetails': 'ग्राहक विवरण',
      'assocOfflineClientName': 'ग्राहक का नाम',
      'assocOfflineTokenAmount': 'टोकन राशि',
      'assocOfflineSubmitBooking': 'बुकिंग सबमिट करें',
      'assocOfflineSaveOffline': 'ऑफलाइन सेव करें',
      'assocOfflineRecentBookings': 'हाल की बुकिंग ({n})',
      'assocOfflinePlotTokenLine': 'प्लॉट: {id} - ₹{amount}',
      'assocOfflineSynced': 'सिंक हुआ',
      // Associate posters page
      'assocPostersTitle': 'ऑटो-ब्रांडेड WhatsApp पोस्टर',
      'assocPostersLoadFailed': 'पोस्टर लोड नहीं हुए। कृपया फिर कोशिश करें।',
      'assocPostersContactLine': 'संपर्क: {name} • {phone}',
      'assocPostersShareOnWhatsApp': 'ग्राहक के साथ WhatsApp पर शेयर करें',
      // Agent deal pipeline page
      'agentDealPipelineTitle': 'डील पाइपलाइन',
      'agentDealStageAll': 'सभी डील',
      'agentDealStageLead': 'लीड',
      'agentDealStageQualified': 'योग्य',
      'agentDealStageProposal': 'प्रस्ताव',
      'agentDealStageNegotiation': 'बातचीत',
      'agentDealStageWon': 'जीती',
      'agentDealStageLost': 'हारी',
      'agentDealEmptyTitle': 'कोई डील नहीं मिली',
      'agentDealEmptyHint': 'जैसे ही आप डील बनाएँगे, वे यहाँ दिखेंगी',
      'agentDealFallbackName': 'डील',
      'agentUserNotFound': 'उपयोगकर्ता नहीं मिला',
      'agentDashRecentLeads': 'हाल की लीड्स',
      'agentDashRecentLeadsSubtitle': 'आपको हाल में दी गई लीड्स',
      'agentDashAgentStatus': 'एजेंट स्टेटस',
      'agentDashActiveHandling':
          'सक्रिय • लीड्स प्रोफेशनल तरीके से संभाल रहे हैं',
      'agentDashTotalEarnings': 'कुल कमाई',
      'agentDashPendingPayout': 'बाकी भुगतान',
      'agentDashThisMonth': 'इस महीने',
      'agentDashActiveReferrals': 'सक्रिय रेफरल',
      'agentDashLeadBoard': 'लीड बोर्ड',
      'agentDashPipeline': 'पाइपलाइन',
      'agentDashEarnings': 'कमाई',
      'agentDashAddLead': 'लीड जोड़ें',
      'agentDashLeaderboard': 'लीडरबोर्ड',
      'agentDashWallet': 'वॉलेट',
      'agentDashRank': 'रैंक',
      'agentDashAnalytics': 'एनालिटिक्स',
      'agentDashBookings': 'बुकिंग',
      'agentDashDocuments': 'डॉक्यूमेंट',
      'agentDashFollowUps': 'फॉलो-अप',
      'agentDashQuickSend': 'क्विक सेंड',
      'agentDashProperties': 'प्रॉपर्टी',
      'agentDashSiteVisits': 'साइट विज़िट',
      'agentDashMyTeam': 'मेरी टीम',
      'agentDashOffers': 'ऑफर',
      'agentDashSalary': 'सैलरी',
      'agentDashCollections': 'कलेक्शन',
      'agentDashEmiCollect': 'EMI कलेक्शन',
      'agentDashCrm': 'CRM',
      'agentDashIdCard': 'ID कार्ड',
      'agentDashCustomerDocs': 'ग्राहक डॉक्यूमेंट',
      'agentDashComplaints': 'शिकायतें',
      'agentDashChangeSponsor': 'स्पॉन्सर बदलें',
      'agentDashBonanza': 'बोनान्ज़ा',
      'agentDashPosters': 'पोस्टर',
      'agentDashTdsDesk': 'TDS डेस्क',
      'agentDashQuickActions': 'त्वरित काम',
      'agentDashCouldNotLoadLeads': 'लीड्स लोड नहीं हो सकीं',
      'agentDashPullToRefresh':
          'नीचे खींचकर रिफ्रेश करें या बाद में कोशिश करें',
      'agentDashNoLeadsYet': 'अभी कोई लीड नहीं',
      'agentDashStartAddingLead':
          'पहली लीड जोड़कर शुरुआत करें या बाद में देखें',
      'agentCrmTitle': 'मेरी लीड्स',
      'agentCrmSubtitle': 'आपको दी गई लीड्स और फॉलो-अप',
      'agentCrmNewLead': 'नई लीड',
      'agentCrmTotalLeads': 'कुल लीड्स',
      'agentCrmHotLeads': 'हॉट लीड्स',
      'agentCrmFollowUps': 'फॉलो-अप',
      'agentCrmSearchHint': 'नाम या फोन से लीड खोजें...',
      'agentCrmAllLoaded': 'सभी लीड्स लोड हो गईं ({n})',
      'agentCrmEmptyTitle': 'अभी कोई लीड असाइन नहीं हुई',
      'agentCrmEmptyHint':
          'जब मैनेजर आपको नई लीड्स असाइन करेंगे, वे यहाँ दिखेंगी।',
      'agentCrmNoActivity': 'कोई गतिविधि नहीं',
      'agentCrmAddInteractionTitle': '{t} जोड़ें',
      'agentCrmNoteUpper': 'नोट',
      'agentCrmFollowUpUpper': 'फॉलो-अप',
      'agentCrmLeadLine': 'लीड: {n}',
      'agentCrmOutbound': 'आउटबाउंड',
      'agentCrmInbound': 'इनबाउंड',
      'agentCrmSubjectOrNotes': 'कृपया विषय या नोट्स लिखें',
      'agentCrmInteractionAdded': 'इंटरैक्शन जोड़ा गया',
      'agentCrmAddNewLead': 'नई लीड जोड़ें',
      'agentCrmNameRequired': 'नाम *',
      'agentCrmPhoneRequired': 'फोन *',
      'agentCrmPropertyInterest': 'प्रॉपर्टी में रुचि',
      'agentCrmPropertyHint': 'जैसे गोरखपुर में 2BHK फ्लैट',
      'agentCrmBudgetRange': 'बजट रेंज',
      'agentCrmBudgetHint': 'जैसे 25-35 लाख',
      'agentCrmSource': 'स्रोत',
      'agentCrmInitialNotes': 'शुरुआती नोट्स',
      'agentCrmNamePhoneRequired': 'नाम और फोन ज़रूरी हैं',
      'agentCrmCreateLead': 'लीड बनाएँ',
      'agentCrmLeadCreated': 'लीड बनी: {name}',
      'agentCrmLeadMoved': 'लीड {stage} पर पहुँच गई',
      'agentCrmNoteAction': 'नोट',
      'agentCrmFollowUpAction': 'फॉलो-अप',
      'agentCrmTimeline': 'टाइमलाइन',
      'agentCrmNoInteractions': 'अभी कोई इंटरैक्शन नहीं',
      'agentCrmNow': 'अभी',
      'agentChipHot': 'हॉट',
      'agentChipWarm': 'वार्म',
      'agentChipLukewarm': 'लुकवार्म',
      'agentChipCold': 'कोल्ड',
      'agentChipNew': 'नई',
      'agentBookSubtitle': 'अपनी प्रॉपर्टी बुकिंग देखें और संभालें',
      'agentBookNoInStatus': 'इस स्थिति में कोई बुकिंग नहीं',
      'agentBookFilterPaid': 'भुगतान पूरा',
      'agentBookEmptyTitle': 'अभी कोई बुकिंग नहीं',
      'agentBookEmptyHint':
          'अपने ग्राहकों के लिए प्रॉपर्टी बुक करना शुरू करें',
      'agentBookPropertyFallback': 'प्रॉपर्टी बुकिंग',
      'agentBookPlotLine': 'प्लॉट: {n}',
      'agentBookDue': 'बाकी ₹{x}',
      'agentBookOverdue': '{n} बकाया',
      'agentBookNextDue': 'अगली तारीख: {d}',
      'agentBookConfirm': 'पुष्टि करें',
      'agentBookEsignStatus': 'ई-साइन: {status}',
      'agentBookEsignSignedAt': 'साइन {date}',
      'agentBookNominee': 'नॉमिनी: {name}{relation}',
      'assocCustomersTitle': 'मेरे ग्राहक',
      'assocCustomersSearchHint': 'नाम, फोन या ईमेल...',
      'assocCustomersEmpty': 'अभी कोई ग्राहक आपके कोड से नहीं जुड़ा है।',
      'assocCustomersNoMatch': 'इस खोज से कोई ग्राहक नहीं मिला।',
      'assocCustomersLoadError': 'ग्राहक लोड नहीं हो सके। कृपया फिर से प्रयास करें।',
      'assocCustomersDetailLoadError': 'ग्राहक की बुकिंग लोड नहीं हो सकीं। कनेक्शन जांचें और फिर से प्रयास करें।',
      'assocCustomersNoBookings': 'इस ग्राहक की कोई बुकिंग आपके नाम दर्ज नहीं है।',
      'assocCustomersViewBookings': 'बुकिंग देखें',
      'assocCustomersBookingsCount': '{n} बुकिंग',
      'assocCustomersError': 'त्रुटि: {e}',
      'agentBookConfirmNote':
          'एडमिन टोकन भुगतान जाँचने के बाद अप्रूवल देगा। अपडेटेड स्थिति यहाँ अपने आप दिखेगी।',
      'agentBookLoadFailed': 'बुकिंग लोड नहीं हो सकीं',
      'agentDocsSubtitle': 'अपने प्रॉपर्टी डॉक्यूमेंट देखें और संभालें',
      'agentDocsUploadTooltip': 'डॉक्यूमेंट अपलोड करें',
      'agentDocsEmptyTitle': 'अभी कोई डॉक्यूमेंट नहीं',
      'agentDocsEmptyHint': 'आपके प्रॉपर्टी डॉक्यूमेंट यहाँ दिखेंगे',
      'agentDocsUploaded':
          'डॉक्यूमेंट अपलोड हो गया — जाँच के बाद यहाँ दिखेगा',
      'agentDocsUploadFailed': 'अपलोड नहीं हो सका',
      'agentDocsUploadFailedWith': 'अपलोड नहीं हो सका: {e}',
      'agentDocsStatusVerified': 'सत्यापित',
      'agentDocsStatusRejected': 'अस्वीकृत',
      'agentDocsStatusDraft': 'ड्राफ़्ट',
      'agentDocsUntitled': 'बिना नाम का डॉक्यूमेंट',
      'agentDocsTypeFallback': 'डॉक्यूमेंट',
      'agentDocsCreated': 'बनाया गया: {d}',
      'agentDocsSize': 'साइज़: {s}',
      'agentDocsCannotOpen': 'यह डॉक्यूमेंट अभी ऐप से खोला नहीं जा सकता',
      'agentDocsNoApp': 'इस फ़ाइल को खोलने के लिए कोई ऐप नहीं है',
      'agentDocsDownloadFailed': 'डॉक्यूमेंट डाउनलोड नहीं हो सका: {e}',
      'agentDocsSaveFailed': 'डॉक्यूमेंट सेव नहीं हो सका: {e}',
      'agentDocsShareFailed': 'शेयर शीट नहीं खुल सकी: {e}',
      'agentDocsEmptyFile': 'डॉक्यूमेंट फ़ाइल खाली है',
      'agentDocsShareType': 'प्रकार: {t}',
      'agentDocsTypePaymentReceipt': 'भुगतान रसीद',
      'agentDocsTypeIdProof': 'ID प्रमाण',
      'agentDocsTypeGeneral': 'सामान्य',
      'agentVisitTitle': 'साइट विज़िट',
      'agentVisitSubtitle': 'तय साइट विज़िट देखें और संभालें',
      'agentVisitAppBarSubtitle': 'प्रॉपर्टी की तय साइट विज़िट',
      'agentVisitUpcoming': 'आगामी',
      'agentVisitPast': 'पिछली',
      'agentVisitEmptyTitle': 'अभी कोई साइट विज़िट नहीं',
      'agentVisitEmptyHint': 'आपकी तय साइट विज़िट यहाँ दिखेंगी',
      'agentVisitUnknownLead': 'अज्ञात लीड',
      'agentVisitWhen': 'कब: {d}',
      'agentVisitSendPin': 'पिन भेजें',
      'agentVisitOutcome': 'नतीजा',
      'agentVisitStart': 'विज़िट शुरू करें',
      'agentVisitDetails': 'विवरण',
      'agentVisitOutcomeTitle': 'विज़िट का नतीजा',
      'agentVisitSaveOutcome': 'नतीजा सेव करें',
      'agentVisitOutcomeSaved': 'नतीजा सेव हो गया',
      'agentVisitFailed': 'नहीं हो सका: {e}',
      'agentVisitPinReady': 'पिन तैयार: {url}',
      'agentVisitPinSent': 'पिन भेज दिया',
      'agentVisitSendPinFailed': 'पिन भेजने में विफल: {e}',
      'agentVisitLoadFailed': 'साइट विज़िट लोड नहीं हो सकीं',
      'agentVisitFallbackName': 'साइट विज़िट',
      // Agent portal - field collections page
      'agentCollLoadFailed': 'कलेक्शन लोड नहीं हो सके।',
      'agentCollTitle': 'फील्ड कलेक्शन डेस्क',
      'agentCollNew': 'नया कलेक्शन',
      'agentCollRecordTitle': 'फील्ड कलेक्शन दर्ज करें',
      'agentCollCustomerName': 'ग्राहक का पूरा नाम *',
      'agentCollCustomerPhone': 'ग्राहक का मोबाइल नंबर *',
      'agentCollAmount': 'कलेक्शन राशि (₹) *',
      'agentCollModeCash': 'हाथ में नकद',
      'agentCollModeCheque': 'बैंक चेक',
      'agentCollModeDd': 'डिमांड ड्राफ्ट (DD)',
      'agentCollChequeNumber': 'चेक / DD नंबर *',
      'agentCollRemarks': 'प्लॉट / कॉलोनी / टिप्पणी',
      'agentCollNameAmountRequired': 'कृपया ग्राहक का सही नाम और राशि भरें',
      'agentCollLogged': 'कलेक्शन दर्ज हो गया!',
      'agentCollRejected': 'सर्वर ने कलेक्शन अस्वीकार कर दिया',
      'agentCollLogAction': 'कलेक्शन दर्ज करें',
      'agentCollToday': 'आज का फील्ड कलेक्शन',
      'agentCollPendingAudit': 'H.O. ऑडिट बाकी',
      'agentCollRecent': 'हाल का कलेक्शन इतिहास',
      'agentCollEmptyTitle': 'आज कोई कलेक्शन दर्ज नहीं',
      'agentCollEmptyHint':
          'ग्राहकों से नकद या चेक कलेक्शन दर्ज करें ताकि आधिकारिक रसीद बने।',
      'agentCollPhone': 'फोन: {p}',
      'agentCollReceipt': 'रसीद: {r}',
      // Agent portal - follow-ups page
      'agentFuSubtitle': 'अपनी लीड फॉलो-अप संभालें',
      'agentFuAppBarSubtitle': 'अपने फॉलो-अप देखें और संभालें',
      'agentFuDueToday': 'आज देय',
      'agentFuEmptyTitle': 'अभी कोई फॉलो-अप नहीं',
      'agentFuEmptyHint': 'आपके फॉलो-अप यहाँ दिखेंगे',
      'agentFuLeadFallback': 'लीड',
      'agentFuScheduled': 'तय समय: {d}',
      'agentFuViewLead': 'लीड देखें',
      'agentFuMarkDone': 'पूरा करें',
      'agentFuInvalidId': 'फॉलो-अप ID सही नहीं है',
      'agentFuMarkedDone': '{n} का फॉलो-अप पूरा हो गया',
      'agentFuMarkDoneFailed': 'पूरा नहीं हो सका: {e}',
      'agentFuRescheduleHelp': 'फॉलो-अप रीशेड्यूल करें',
      'agentFuTimeHelp': 'फॉलो-अप का समय',
      'agentFuRescheduled': 'फॉलो-अप {d} पर रीशेड्यूल हो गया',
      'agentFuRescheduleFailed': 'रीशेड्यूल नहीं हो सका: {e}',
      // Agent portal - lead detail page
      'agentLeadDetailTitle': 'लीड विवरण',
      'agentLeadLoadFailedWith': 'यह लीड लोड नहीं हो सकी। {e}',
      'agentLeadNotFound': 'लीड नहीं मिली या अब उपलब्ध नहीं है।',
      'agentLeadLocationInterest': 'लोकेशन में रुचि',
      'agentLeadPropertyInterest': 'प्रॉपर्टी में रुचि',
      'agentLeadScore': 'लीड स्कोर',
      'agentLeadAssignedTo': 'असाइन किया गया',
      'agentLeadNextFollowUp': 'अगला फॉलो-अप',
      'agentLeadCreated': 'बनाया गया',
      // Agent portal - my team page
      'agentTeamMembersTitle': 'टीम मेंबर्स',
      'agentTeamMembersSubtitle': 'आपका सीधा डाउनलाइन नेटवर्क',
      'agentTeamAppBarSubtitle': 'आपके डाउनलाइन नेटवर्क के सदस्य',
      'agentTeamEmptyTitle': 'अभी कोई टीम मेंबर नहीं',
      'agentTeamEmptyHint': 'जो सदस्य आपके रेफरल से जुड़ेंगे वे यहाँ दिखेंगे',
      // Agent portal - properties page
      'agentPropTitle': 'मेरी प्रॉपर्टी',
      'agentPropListings': 'मेरी लिस्टिंग',
      'agentPropSubtitle': 'अपनी प्रॉपर्टी लिस्टिंग संभालें',
      'agentPropEmptyTitle': 'अभी कोई प्रॉपर्टी नहीं',
      'agentPropEmptyHint': 'आपकी प्रॉपर्टी लिस्टिंग यहाँ दिखेंगी',
      'agentPropNoDetailsPage': 'इस लिस्टिंग का डिटेल पेज अभी नहीं है',
      'agentPropEditViaWeb': 'लिस्टिंग एडिट करना वेब एडमिन पैनल में उपलब्ध है',
      // Agent portal - analytics page
      'agentAnalyticsSubtitle': 'अपने परफ़ॉर्मेंस मेट्रिक्स देखें',
      'agentAnalyticsFunnelTitle': 'कन्वर्ज़न फ़नल',
      'agentAnalyticsFunnelSubtitle': 'लीड से सेल तक कन्वर्ज़न पाइपलाइन',
      'agentAnalyticsSourceTitle': 'लीड सोर्स परफ़ॉर्मेंस',
      'agentAnalyticsSourceSubtitle': 'हर लीड सोर्स का परफ़ॉर्मेंस',
      'agentAnalyticsMonthlyTitle': 'महीने-दर-महीने परफ़ॉर्मेंस',
      'agentAnalyticsMonthlySubtitle': '6 महीने का ट्रेंड',
      'agentAnalyticsConverted': 'कन्वर्ट हुए',
      'agentAnalyticsConvRate': 'कन्वर्ज़न दर',
      'agentAnalyticsAvgDeal': 'औसत डील',
      'agentAnalyticsStageNew': 'नई लीड्स',
      'agentAnalyticsStageContacted': 'संपर्क किया',
      'agentAnalyticsStageQualified': 'क्वालिफ़ाइड',
      'agentAnalyticsStageProposal': 'प्रस्ताव',
      'agentAnalyticsStageWon': 'क्लोज़्ड जीत',
      'agentAnalyticsSourceWebsite': 'वेबसाइट',
      'agentAnalyticsSourceReferral': 'रेफरल',
      'agentAnalyticsSourceSocial': 'सोशल मीडिया',
      'agentAnalyticsSourceWalkIn': 'वॉक-इन',
      'agentAnalyticsSourceColdCall': 'कोल्ड कॉल',
      'agentAnalyticsSourceEvent': 'इवेंट',
      'agentAnalyticsTrendTitle': '6 महीने का ट्रेंड',
      'agentAnalyticsLeadsCount': '{n} लीड्स',
      'agentAnalyticsLoadFailed': 'एनालिटिक्स लोड नहीं हो सका',
      // Agent portal - rank progress page
      'agentRankLadderTitle': 'रैंक लैडर',
      'agentRankLadderSubtitle': 'सभी कमीशन रैंक और उनकी ज़रूरतें',
      'agentRankSubtitle': 'टॉप तक अपनी यात्रा देखें',
      'agentRankMoreGbv': ' और GBV अगले रैंक तक पहुँचने के लिए चाहिए',
      'agentRankViewTeam': 'टीम देखें',
      'agentRankGrowNetwork': 'नेटवर्क बढ़ाएँ',
      'agentRankEarned': '₹{amt} कमाए',
      'agentRankTarget': '₹{amt} टारगेट',
      // Agent portal - salary page
      'agentSalaryTitle': 'मेरी सैलरी',
      'agentSalaryCommissionOnly':
          'आप कमीशन-ओनली प्लान पर हैं। अगर HR आपको सैलरी पर शिफ़्ट करता है तो आपकी फ़िक्स्ड सैलरी यहाँ दिखेगी।',
      'agentSalaryActiveStructure': 'एक्टिव स्ट्रक्चर',
      'agentSalaryBasic': 'बेसिक सैलरी',
      'agentSalaryHra': 'HRA',
      'agentSalaryTaDa': 'TA/DA',
      'agentSalaryOtherAllowance': 'अन्य भत्ता',
      'agentSalaryIncentive': 'इंसेंटिव',
      'agentSalaryEffectiveFrom': 'कब से लागू',
      'agentSalaryThisMonthPayroll': 'इस महीने की पेरोल',
      'agentSalaryFixedGross': 'फ़िक्स्ड ग्रॉस',
      'agentSalaryPlotsSold': 'बिके प्लॉट',
      'agentSalarySaleIncentive': 'सेल इंसेंटिव',
      'agentSalaryTdsDeducted': 'TDS कटा',
      'agentSalaryNetPayable': 'नेट देय',
      // Agent portal - lead kanban page
      'kanbanStageNew': 'नई',
      'kanbanStageContacted': 'संपर्क',
      'kanbanStageQualified': 'क्वालिफ़ाइड',
      'kanbanStageViewing': 'व्यूइंग',
      'kanbanStageNegotiation': 'बातचीत',
      'kanbanStageWon': 'जीत',
      'kanbanEmptyTitle': 'इस स्टेज में कोई लीड नहीं',
      'kanbanEmptyHint': 'लीड्स आगे बढ़ने पर यहाँ दिखेंगी',
      'kanbanDragToReorder': 'क्रम बदलने के लिए ड्रैग करें',
      'kanbanLeadCountOne': '{n} लीड',
      'kanbanLeadCountMany': '{n} लीड्स',
      'kanbanEditLead': 'लीड एडिट करें',
      'kanbanCallLead': 'लीड को कॉल करें',
      'kanbanSendMessage': 'मैसेज भेजें',
      'kanbanAdvanceStage': 'स्टेज आगे बढ़ाएँ',
      'kanbanMarkAsLost': 'लॉस्ट मार्क करें',
      'kanbanAlreadyFinalStage': 'लीड पहले ही आख़िरी स्टेज में है',
      'kanbanAdvanceTitle': 'लीड स्टेज आगे बढ़ाएँ',
      'kanbanMoveConfirm': '"{name}" को "{from}" से "{to}" में ले जाएँ?',
      'kanbanAdvance': 'आगे बढ़ाएँ',
      'kanbanAdvancedTo': 'लीड {stage} तक आगे बढ़ी',
      'kanbanNoPhone': 'इस लीड पर कोई फ़ोन नंबर नहीं है',
      'kanbanMarkLostTitle': 'लीड को लॉस्ट मार्क करें?',
      'kanbanMarkLostBody':
          '"{name}" एक्टिव पाइपलाइन से हट जाएगी। बाद में लीड को आगे बढ़ाकर या एडिट करके इसे वापस पाइपलाइन में लाया जा सकता है।',
      'kanbanMarkLost': 'लॉस्ट मार्क करें',
      'kanbanLeadMarkedLost': 'लीड को लॉस्ट मार्क कर दिया गया',
      'kanbanFailed': 'नहीं हो सका: {e}',
      'kanbanFieldName': 'नाम *',
      'kanbanFieldPhone': 'फ़ोन *',
      'kanbanFieldEmail': 'ईमेल',
      'kanbanFieldSource': 'सोर्स',
      'kanbanFieldInterest': 'प्रॉपर्टी में रुचि',
      'kanbanFieldLocation': 'पसंदीदा जगह',
      'kanbanFieldAddress': 'पता',
      'kanbanFieldBudgetMin': 'बजट न्यूनतम (₹)',
      'kanbanFieldBudgetMax': 'बजट अधिकतम (₹)',
      'kanbanNameRequired': 'नाम ज़रूरी है',
      'kanbanValidPhone': 'सही फ़ोन नंबर डालें',
      'kanbanValidEmail': 'सही ईमेल डालें',
      'kanbanSaving': 'सेव हो रहा है…',
      'kanbanSaveChanges': 'बदलाव सेव करें',
      'kanbanLeadUpdated': 'लीड अपडेट हो गई',
      'kanbanSavedOnDevice':
          'इस डिवाइस पर सेव हो गया — ऑनलाइन आने पर सिंक हो जाएगा',
      'kanbanCouldNotSave': 'सेव नहीं हो सका: {e}',
      'kanbanUpTo': '{amount} तक',
      'cashDrawerTitle': 'कैश ड्रॉअर और सेफ क्लोज़िंग',
      'cashDrawerSystemExpected': 'सिस्टम के अनुसार अपेक्षित कैश',
      'cashDrawerRegisterClosed': 'रजिस्टर बंद',
      'cashDrawerRegisterOpen': 'रजिस्टर खुला',
      'cashDrawerOpeningCash': 'ओपनिंग कैश: ₹{amount}',
      'cashDrawerTodayReceipts': 'आज की प्राप्तियाँ: ₹{amount}',
      'cashDrawerPhysicalCount': 'असली नोटों की गिनती',
      'cashDrawerCoinsTotal': 'सिक्कों का कुल (₹)',
      'cashDrawerDenomLabel': '₹{d} के नोट ×',
      'cashDrawerCountedCash': 'गिना गया असली कैश:',
      'cashDrawerDiscrepancy': 'अंतर:',
      'cashDrawerBankDeposit': 'बैंक डिपॉज़िट राशि (₹)',
      'cashDrawerClosingNotes': 'क्लोज़िंग टिप्पणी / वॉल्ट नोट्स',
      'cashDrawerFreezing': 'फ़्रीज़ हो रहा है...',
      'cashDrawerFreezeClose':
          'दिन की क्लोज़िंग फ़्रीज़ करें और ड्रॉअर लॉक करें',
      'cashDrawerClosingRecorded': 'दिन की क्लोज़िंग दर्ज हो गई!',
      'cashDrawerClosingRejected': 'सर्वर ने दिन की क्लोज़िंग अस्वीकार कर दी',
      'commissionTitle': 'मेरी कमाई',
      'commissionTabIncentives': 'इंसेंटिव',
      'commissionReferrals': 'रेफ़रल',
      'commissionEarningsBreakdown': 'कमाई का विवरण',
      'commissionPendingBalance': 'लंबित बैलेंस',
      'commissionActivity': 'गतिविधि',
      'commissionNoCommissionsHint': 'सेल होने पर कमीशन यहाँ दिखेंगे',
      'commissionNoPayoutsYet': 'अभी तक कोई पेआउट नहीं',
      'commissionPayoutHistoryHint': 'पेआउट इतिहास यहाँ दिखेगा',
      'commissionPayoutHash': 'पेआउट #{id}',
      'commissionRequested': 'अनुरोध किया: {date}',
      'commissionNoIncentivesYet': 'अभी तक कोई इंसेंटिव नहीं',
      'commissionIncentivesHint': 'विशेष इंसेंटिव और बोनस यहाँ दिखेंगे',
      'leadCreateNameLabel': 'लीड का नाम *',
      'leadCreateNameHint': 'पूरा नाम लिखें',
      'leadCreatePhoneHint': '10 अंकों का मोबाइल नंबर',
      'leadCreatePhoneRequired': 'फ़ोन नंबर ज़रूरी है',
      'leadCreatePhoneInvalid': '10 अंकों का नंबर डालें',
      'leadCreateEmailOptional': 'ईमेल (वैकल्पिक)',
      'leadCreateFromPhotoTooltip': 'फ़ोटो से लीड बनाएं (AI)',
      'leadCreateHeader':
          'ट्रैक और फ़ॉलो-अप के लिए नई लीड जोड़ें। जो पता हो वह भरें — फ़ोन और नाम ज़रूरी हैं।',
      'leadCreateSourceLabel': 'लीड सोर्स',
      'leadCreateInterestedIn': 'किसमें रुचि है',
      'leadCreateNotesOptional': 'नोट्स (वैकल्पिक)',
      'leadCreateNotesHint': 'इस लीड के बारे में कोई अतिरिक्त जानकारी...',
      'leadCreateSuccess': 'लीड बन गई! #{n}',
      'leadCreateFailed': 'लीड नहीं बन सकी। कृपया फिर कोशिश करें।',
      'leadCreateFromPhotoSuccess': 'फ़ोटो से लीड बन गई! ID: {id}',
      'leadCreateFromPhotoFailed': 'फ़ोटो से लीड नहीं बन सकी',
      'leadCreateFromPhotoError': 'फ़ोटो से लीड बनाने में विफलता: {e}',
      'greetingMorning': 'सुप्रभात',
      'greetingAfternoon': 'शुभ दोपहर',
      'greetingEvening': 'शुभ संध्या',
      'employeeLabel': 'कर्मचारी',
      'employeeDashLoadFailed':
          'डैशबोर्ड लोड नहीं हो सका। कृपया फिर कोशिश करें।',
      'employeeDashCheckedInToday': 'आज चेक-इन किया',
      'employeeDashCheckedInWithHours': 'आज चेक-इन किया — {h} घंटे काम',
      'employeeDashNotCheckedInYet': 'अभी चेक-इन नहीं किया',
      'checkInLabel': 'चेक-इन',
      'checkOutLabel': 'चेक-आउट',
      'employeeDashTasksPending': 'लंबित टास्क',
      'employeeDashOverdue': 'ओवरड्यू',
      'employeeDashStatusIn': 'इन',
      'employeeDashStatusOut': 'आउट',
      'employeeDashHours': 'घंटे',
      'employeeDashAttendance': 'उपस्थिति',
      'employeeDashAnnouncements': 'घोषणाएँ',
      'employeeDashYourWork': 'आपका काम',
      'employeeDashDayComplete': 'दिन पूरा',
      'employeeDashClockedIn': 'क्लॉक इन',
      'employeeDashNotCheckedIn': 'चेक-इन नहीं किया',
      'employeeDashPunchIn': 'इन: {t}',
      'employeeDashPunchOut': 'आउट: {t}',
      'employeeDashHoursWorked': '{h} घंटे काम',
      'employeeDashMyTasks': 'मेरे टास्क',
      'employeeDashQuickSend': 'क्विक सेंड',
      'employeeDashAlerts': 'अलर्ट',
      'employeeDashSelfService': 'सेल्फ सर्विस',
      'employeeDashSelfServiceSubtitle':
          'एडवांस · हेल्पडेस्क · टैक्स · ट्रेनिंग · एसेट्स',
      'employeeDashNoRecentAnnouncements': 'कोई हालिया घोषणा नहीं',
      'loadingEllipsis': 'लोड हो रहा है...',
      'employeeTasksLoadFailed': 'टास्क लोड नहीं हो सके',
      'employeeTasksLoadFailedWith': 'टास्क लोड नहीं हो सके: {e}',
      'employeeTasksMarked': 'टास्क {status} के रूप में चिह्नित',
      'employeeTasksUpdateFailed': 'अपडेट नहीं हो सका',
      'employeeTasksUpdateFailedWith': 'अपडेट नहीं हो सका: {e}',
      'employeeTasksNoTasksAssigned': 'कोई टास्क नहीं सौंपा गया',
      'employeeTasksNonePending': 'कोई लंबित टास्क नहीं',
      'employeeTasksNoneCompleted': 'कोई पूर्ण टास्क नहीं',
      'employeeTasksUntitled': 'बिना नाम का टास्क',
      // Employee CRM page
      'crmTitle': 'कर्मचारी CRM',
      'crmSubtitle': 'आपको सौंपी गई लीड्स और टास्क',
      'crmTotalAssigned': 'कुल सौंपी गई',
      'crmCompletedToday': 'आज पूरे हुए',
      'crmLeadsTab': 'लीड्स ({n})',
      'crmTasksTab': 'टास्क ({n})',
      'crmSearchLeadsHint': 'लीड्स खोजें...',
      'noLeadsAssigned': 'कोई लीड सौंपी नहीं गई',
      'crmLeadsWillAppear': 'आपको सौंपी गई लीड्स यहाँ दिखेंगी',
      'crmFollowupDate': 'फॉलो-अप: {d}',
      'crmTasksAllDone': 'सारे टास्क पूरे हो गए!',
      'crmCreateFollowupsHint': 'लीड की डिटेल से फॉलो-अप बनाएँ',
      'crmMarkComplete': 'पूरा मार्क करें',
      'crmOverdueTag': 'ओवरड्यू',
      'crmTaskMarkedComplete': 'टास्क पूरा मार्क हो गया',
      'crmAddNote': 'नोट जोड़ें',
      'leadLine': 'लीड: {name}',
      'crmPleaseEnterNote': 'कृपया नोट लिखें',
      'crmNoteAdded': 'नोट जोड़ा गया',
      'crmSaveNote': 'नोट सेव करें',
      'crmTypeLabel': 'प्रकार',
      'crmDueLabel': 'देय',
      'crmCompletionNotes': 'पूरा होने के नोट्स',
      'crmAddNotesOptional': 'नोट्स जोड़ें (वैकल्पिक)',
      'crmMarkAsComplete': 'पूरा के रूप में मार्क करें',
      'crmTaskCompleted': 'टास्क पूरा हुआ',
      'crmNoInteractions': 'अभी कोई इंटरैक्शन नहीं',
      'crmTomorrow': 'कल',
      'crmMinutesAgo': '{n} मिनट पहले',
      'crmHoursAgo': '{n} घंटे पहले',
      'crmDaysAgo': '{n} दिन पहले',
      'crmSmsAction': 'SMS',
      'crmNoteAction': 'नोट',
      // Employee profile page
      'empProfileEditProfile': 'प्रोफ़ाइल एडिट करें',
      'empProfileAttendanceHistory': 'उपस्थिति इतिहास',
      'empProfilePayslips': 'पेस्लिप्स',
      'empProfileHelpSupport': 'मदद और सहायता',
      // Team attendance page
      'teamAttLoadError':
          'टीम अटेंडेंस लोड नहीं हो सकी। यह व्यू HR और मैनेजर भूमिकाओं के लिए उपलब्ध है।',
      'teamAttPreviousDay': 'पिछला दिन',
      'teamAttNextDay': 'अगला दिन',
      'teamAttPresent': 'उपस्थित',
      'teamAttAbsent': 'अनुपस्थित',
      'teamAttNoMembers': 'कोई टीम सदस्य नहीं मिला।',
      'teamAttInOut': 'इन {in} · आउट {out}',
      'teamAttNotCheckedIn': 'चेक-इन नहीं किया',
      // Telecaller dashboard page
      'teleDashboardTitle': 'टेलीकॉलर डैशबोर्ड',
      'teleAutoDialer': 'ऑटो-डायलर',
      'teleNavReport': 'रिपोर्ट',
      'teleSiteVisitsTitle': 'मुझे सौंपी गई साइट विज़िट',
      'teleSiteVisitsSubtitle':
          'आपको सौंपी गई विज़िट देखें, पिन भेजें, नतीजा भरें',
      'teleWelcomeBack': 'फिर से स्वागत है!',
      'teleRoleLabel': 'टेलीकॉलर',
      'teleTodaysProgress': 'आज की प्रगति',
      'teleCallsCompleted': '{done} / {target} कॉल पूरे हुए',
      'teleConnected': 'कनेक्टेड',
      'teleValidLeads': 'वैध लीड्स',
      'telePriorityLeads': 'प्राथमिकता वाली लीड्स',
      'teleNoPriorityLeads': 'कोई प्राथमिकता वाली लीड सौंपी नहीं गई',
      'teleClaimablePool': 'लेने योग्य पूल',
      'telePoolHint': 'बिना असाइन की गई लीड्स — एक लेकर कॉलिंग शुरू करें',
      'telePoolUnavailable':
          'पूल अभी उपलब्ध नहीं है — रीफ़्रेश के लिए नीचे खींचें।',
      'teleNoUnassignedLeads': 'अभी कोई बिना असाइन की लीड नहीं',
      'teleClaimAction': 'ले लें',
      'teleLeadClaimed': 'लीड ले ली गई',
      'teleClaimFailed': 'लीड नहीं ले सके',
      'teleClaimFailedWith': 'लीड नहीं ले सके: {e}',
      'teleReleaseLeadTitle': 'लीड छोड़ दें?',
      'teleReleaseConfirm': '{name} को वापस क्लेम करने योग्य पूल में छोड़ दें?',
      'teleThisLead': 'यह लीड',
      'teleReleaseAction': 'छोड़ दें',
      'teleLeadReleased': 'लीड छोड़ दी गई',
      'teleReleaseFailed': 'लीड नहीं छोड़ सके',
      'teleReleaseFailedWith': 'लीड नहीं छोड़ सके: {e}',
      'teleCallLeadTooltip': 'लीड को कॉल करें',
      'teleReleaseToPoolTooltip': 'पूल में छोड़ें',
      'teleStopCalling': 'कॉलिंग रोकें',
      'teleStartCalling': 'कॉलिंग शुरू करें',
      'teleSubmitReport': 'रिपोर्ट सबमिट करें',
      'teleDailyReport': 'दैनिक रिपोर्ट',
      'teleTotalCallsMade': 'कुल किए गए कॉल',
      'teleConnectedCalls': 'कनेक्ट हुए कॉल',
      'teleValidLeadsGenerated': 'बनी वैध लीड्स',
      'teleSiteVisitsScheduled': 'तय की गई साइट विज़िट',
      'teleMonthlyTotalCalls': 'इस महीने के कुल कॉल',
      'teleReportSubmitted': 'रिपोर्ट सबमिट हो गई',
      'teleReportNotSaved':
          'सर्वर ने रिपोर्ट सेव नहीं की। कृपया फिर कोशिश करें।',
      'teleReportSubmitFailed': 'रिपोर्ट सबमिट नहीं हो सकी: {e}',
      'teleThisMonthEarnings': 'इस महीने की कमाई',
      'teleEarningsSummary': 'कमाई का सारांश',
      'teleTotalEarned': 'कुल कमाई',
      'telePendingPayout': 'बाकी पेआउट',
      'teleNoPhone': 'कोई फ़ोन नंबर उपलब्ध नहीं',
      'teleCannotOpenDialer': 'फ़ोन डायलर नहीं खुल सका',
      'teleWhatsAppNotInstalled':
          'WhatsApp इंस्टॉल नहीं है। कृपया WhatsApp इंस्टॉल करें।',
      'teleWhatsAppGreeting': 'नमस्ते {name}, यह APS Dream Home है। ',
      'teleWhatsAppGreetingNoName': 'नमस्ते, यह APS Dream Home है। ',
      'teleWhatsAppInterestMessage':
          'हमारी प्रॉपर्टीज़ में आपकी रुचि के लिए धन्यवाद। आज हम आपकी क्या मदद कर सकते हैं?',
      'teleCallOutcomeTitle': 'कॉल का नतीजा',
      'teleOutcomeInterested': 'कनेक्ट - रुचि है',
      'teleOutcomeNotInterested': 'कनेक्ट - रुचि नहीं',
      'teleOutcomeNotAnswered': 'कॉल नहीं उठा',
      'teleOutcomeBusy': 'व्यस्त',
      'teleOutcomeCallLater': 'बाद में कॉल करें',
      'teleOutcomeWrongNumber': 'गलत नंबर',
      'teleOutcomeSwitchedOff': 'स्विच ऑफ',
      'teleCallLogged': 'कॉल दर्ज: {label}',
      'teleFailedToLogCall': 'कॉल दर्ज नहीं हो सका',
      'teleFailedToLogCallWith': 'कॉल दर्ज नहीं हो सका: {e}',
      'teleTransferAction': 'ट्रांसफर',
      'teleTransferSent': 'मैनेजर को लीड ट्रांसफर का अनुरोध भेज दिया',
      'teleTransferFailed': 'ट्रांसफर नहीं हो सका। कृपया फिर कोशिश करें।',
      'teleTransferFailedWith': 'ट्रांसफर नहीं हो सका: {e}',
      'teleCallingSessionEnded': 'कॉलिंग सेशन खत्म',
      'teleNoLeadsToCall': 'कॉल करने के लिए कोई लीड नहीं',
      'teleCallingSessionStarted':
          'कॉलिंग सेशन शुरू! {n} लीड्स को कॉल करना है',
      // Voice call page
      'voiceTitle': 'AI वॉइस एजेंट',
      'voiceReplay': 'दोबारा सुनें',
      'voiceStopListening': 'सुनना रोकें',
      'voiceStartVoiceInput': 'बोलकर दें',
      // Employee leave page
      'empLeaveLoadError': 'छुट्टी की जानकारी लोड नहीं हो सकी। कृपया फिर कोशिश करें।',
      'empLeaveSelectType': 'कृपया छुट्टी का प्रकार चुनें',
      'empLeaveSubmitted': 'छुट्टी की अर्जी जमा हो गई',
      'empLeaveSubmitFailed': 'छुट्टी की अर्जी जमा नहीं हो सकी। कृपया फिर कोशिश करें।',
      'empLeaveApply': 'छुट्टी के लिए अर्जी दें',
      'empLeaveTypeLabel': 'छुट्टी का प्रकार',
      'empLeaveTypeOption': '{name} ({days} दिन/वर्ष)',
      'empLeaveFromDate': 'कब से',
      'empLeaveToDate': 'कब तक',
      'empLeaveReasonRequired': 'कारण ज़रूरी है',
      'empLeaveEmergencyContact': 'इमरजेंसी संपर्क (वैकल्पिक)',
      'empLeaveBalances': 'छुट्टी का बैलेंस',
      'empLeaveNoBalances': 'इस वर्ष के लिए अभी कोई छुट्टी बैलेंस तय नहीं है।',
      'empLeaveDaysCount': '{n} दिन',
      'empLeaveOfAllocated': '{n} में से आवंटित',
      'empLeaveHistoryTitle': 'मेरी छुट्टी का इतिहास',
      'empLeaveNoHistory': 'अभी कोई छुट्टी की अर्जी नहीं।',
      'empLeaveTypeFallback': 'छुट्टी',
      // Employee payslips page
      'empPayslipLoadError': 'पेस्लिप लोड नहीं हो सकीं। कृपया फिर कोशिश करें।',
      'empPayslipFallback': 'पेस्लिप',
      'empPayslipShareSubject': 'पेस्लिप {month}',
      'empPayslipShareText': 'मेरी पेस्लिप — {month}',
      'empPayslipDownloadFailed':
          'पेस्लिप डाउनलोड नहीं हो सकी। कृपया फिर कोशिश करें।',
      'empPayslipEmptyTitle': 'अभी कोई पेस्लिप नहीं',
      'empPayslipEmptyHint':
          'सैलरी प्रोसेस होने के बाद आपकी सैलरी स्लिप यहाँ दिखेंगी।',
      'empPayslipNet': 'नेट {amount}',
      'empPayslipPaid': 'भुगतान {date}',
      'empPayslipDownloadPdf': 'PDF डाउनलोड करें',
      // Employee reimbursements page
      'empReimbLoadError': 'रिइंबर्समेंट लोड नहीं हो सके। कृपया फिर कोशिश करें।',
      'empReimbSubmitted': 'रिइंबर्समेंट का क्लेम जमा हो गया',
      'empReimbSubmitFailed': 'क्लेम जमा नहीं हो सका। कृपया फिर कोशिश करें।',
      'empReimbNewClaim': 'नया रिइंबर्समेंट क्लेम',
      'empReimbClaimType': 'क्लेम का प्रकार',
      'empReimbAmount': 'रकम (₹) *',
      'empReimbExpenseDate': 'खर्च की तारीख',
      'empReimbAttachReceipt': 'रसीद की फ़ोटो जोड़ें (वैकल्पिक)',
      'empReimbReceiptAttached': 'रसीद जुड़ गई — बदलें',
      'empReimbSubmitClaim': 'क्लेम जमा करें',
      'empReimbEmpty':
          'अभी कोई रिइंबर्समेंट क्लेम नहीं। पहला खर्च जमा करने के लिए “नया रिइंबर्समेंट क्लेम” दबाएँ।',
      'empReimbClaimFallback': 'क्लेम',
      'empReimbTypeMedical': 'मेडिकल रिइंबर्समेंट',
      'empReimbTypeLta': 'छुट्टी यात्रा भत्ता (LTA)',
      'empReimbTypeFuel': 'ईंधन / आवागमन',
      'empReimbTypePhone': 'फ़ोन / मोबाइल',
      'empReimbTypeInternet': 'इंटरनेट / ब्रॉडबैंड',
      'empReimbTypeBooks': 'किताबें और पत्रिकाएँ',
      'empReimbTypeTraining': 'ट्रेनिंग और विकास',
      // Employee site visits page
      'empVisitLoadFailed': 'साइट विज़िट लोड नहीं हो सकीं',
      'empVisitLoadFailedWith': 'साइट विज़िट लोड नहीं हो सकीं: {e}',
      'empVisitDateNotSet': 'तारीख तय नहीं',
      'empVisitCannotCall': 'इस डिवाइस से {phone} पर कॉल नहीं कर सकते',
      'empVisitValuedVisitor': 'सम्मानित विज़िटर',
      'empVisitPlot': 'प्लॉट {p}',
      'empVisitTokenBooked': 'टोकन बुक',
      'empVisitNotInterested': 'रुचि नहीं',
      'empVisitRescheduled': 'रीशेड्यूल',
      'empVisitSubtitle': 'आपको सौंपी गई विज़िट, दिन के हिसाब से',
      'empVisitEmptyTitle': 'कोई साइट विज़िट नहीं सौंपी गई',
      'empVisitEmptyHint': 'आपको सौंपी गई विज़िट यहाँ दिन के हिसाब से दिखेंगी।',
      // Bulk operations page
      'bulkOpsTitle': 'बल्क ऑपरेशन',
      'bulkOpsSelectAll': 'सभी चुनें',
      'bulkOpsDeselectAll': 'सभी हटाएँ',
      'bulkOpsSearchHint': 'नाम या फ़ोन से लीड खोजें...',
      'bulkOpsTemplateHint': 'सेव्ड टेम्पलेट इस्तेमाल करें (वैकल्पिक)',
      'bulkOpsTemplateNone': 'कोई नहीं (खुद लिखें)',
      'bulkOpsSmsHint': 'SMS मैसेज लिखें... नाम जोड़ने के लिए {{name}} लिखें',
      'bulkOpsWhatsAppHint':
          'WhatsApp मैसेज लिखें... नाम जोड़ने के लिए {{name}} लिखें',
      'bulkOpsLeadsSelected': '{n} लीड चुनी गईं',
      'bulkOpsClear': 'हटाएँ',
      'bulkOpsNoLeads': 'कोई लीड नहीं मिली',
      'bulkOpsUnknownLead': 'अज्ञात',
      'bulkOpsSelectLeadsFirst': 'पहले लीड चुनें',
      'bulkOpsCallCount': 'कॉल ({n})',
      'bulkOpsSendSmsCount': 'SMS भेजें ({n})',
      'bulkOpsSendWhatsAppCount': 'WhatsApp भेजें ({n})',
      'bulkOpsSelectAtLeastOne': 'कम से कम एक लीड चुनें',
      'bulkOpsEnterMessage': 'मैसेज लिखें',
      'bulkOpsError': 'गड़बड़ी: {e}',
      'bulkOpsLeadsDialing': '{n} लीड्स पर कॉल शुरू',
      'bulkOpsLeadsSmsSent': '{n} लीड्स को SMS भेजा गया',
      'bulkOpsLeadsWhatsAppSent': '{n} लीड्स को WhatsApp भेजा गया',
      // Common info pages: about / blog / careers / projects / team
      'aboutUsTitle': 'हमारे बारे में',
      'aboutTaglineFallback': 'सपने बनाते हैं, समुदाय रचते हैं',
      'familiesLabel': 'परिवार',
      'projectsLink': 'प्रोजेक्ट्स',
      'careersTitle': 'करियर',
      'contactLink': 'संपर्क',
      'reviewsLink': 'समीक्षाएँ',
      'ourMission': 'हमारा मिशन',
      'aboutMissionFallback':
          'APS Dream Home गोरखपुर में स्थित एक अग्रणी रियल एस्टेट डेवलपमेंट कंपनी है, जो बेहतरीन रेसिडेंशियल और कमर्शियल प्रॉपर्टी देने के लिए प्रतिबद्ध है। गुणवत्ता, पारदर्शिता और ग्राहक संतुष्टि पर हमारा ध्यान है, और हम ऐसे समुदाय बना रहे हैं जो समय की कसौटी पर खरे उतरें।',
      'ourTeam': 'हमारी टीम',
      'ourValues': 'हमारे मूल्य',
      'valueTrustTitle': 'भरोसा और पारदर्शिता',
      'valueTrustDesc': 'स्पष्ट संवाद और ईमानदार व्यवहार',
      'valueQualityTitle': 'गुणवत्ता सर्वोपरि',
      'valueQualityDesc': 'प्रीमियम निर्माण और सामग्री',
      'valueTimelyTitle': 'समय पर डिलीवरी',
      'valueTimelyDesc': 'माइलस्टोन दर्ज और प्रगति ट्रैक की जाती है',
      'valueCustomerTitle': 'ग्राहक केंद्रित',
      'valueCustomerDesc': 'आपकी संतुष्टि हमारी प्राथमिकता है',
      'blogTitle': 'ब्लॉग और समाचार',
      'blogEmptyTitle': 'अभी कोई ब्लॉग पोस्ट नहीं',
      'blogWriteCta': 'ब्लॉग लिखें',
      'blogDialogTitle': 'ब्लॉग लिखें',
      'blogDialogHint':
          'आपका ब्लॉग एडमिन रिव्यू के बाद पब्लिश होगा (अभी ड्राफ्ट में जाएगा)।',
      'blogTitleField': 'शीर्षक *',
      'blogExcerptField': 'छोटा सारांश (वैकल्पिक)',
      'blogContentField': 'ब्लॉग सामग्री *',
      'blogCategoryField': 'श्रेणी (वैकल्पिक)',
      'blogMissingFields': 'शीर्षक और सामग्री ज़रूरी है',
      'blogSubmitReview': 'रिव्यू के लिए भेजें',
      'blogSubmitSuccess': 'भेज दिया गया',
      'blogSubmitFailed': 'सबमिट नहीं हो सका',
      'blogSubmitFailedWith': 'सबमिट नहीं हो सका: {e}',
      'blogMinRead': '{n} मिनट पढ़ें',
      'noImage': 'कोई इमेज नहीं',
      'careersNoOpenings': 'कोई खुली पोज़िशन नहीं',
      'careersJoinTeam': 'हमारी टीम से जुड़ें',
      'careersJoinTeamSubtitle':
          'भारत की बढ़ती रियल एस्टेट सफलता की कहानी का हिस्सा बनें। हम प्रतिभाशाली लोगों की तलाश में हैं।',
      'careersOpenPositions': '{n} खुली पोज़िशन',
      'careersOpeningsChip': '{n} पद',
      'careersPostedOn': '{d} को पोस्ट किया गया',
      'projectsTitle': 'हमारे प्रोजेक्ट्स',
      'projectsSubtitle': 'हमारे प्रीमियम रेसिडेंशियल और कमर्शियल डेवलपमेंट्स देखें',
      'projectsEmptyAll': 'अभी कोई कॉलोनी उपलब्ध नहीं है। रिफ्रेश के लिए नीचे खींचें।',
      'projectsEmptyFiltered': '“{f}” से मेल खाती कोई कॉलोनी नहीं।',
      'projectsViewPlots': 'प्लॉट देखें',
      'projectsPartnerTitle': 'हमारे साथ पार्टनर बनना चाहते हैं?',
      'projectsPartnerSubtitle':
          'हम हमेशा बेहतरीन ज़मीन और डेवलपमेंट पार्टनर्स की तलाश में रहते हैं।',
      'projectsPartnerSnack':
          'जमीन प्रस्ताव भेजने के लिए हमारी टीम से 9277121112 पर संपर्क करें या ऑफिस आएँ',
      'projectsSubmitProposal': 'जमीन का प्रस्ताव भेजें',
      'projectsDetailsUnavailable':
          'कॉलोनी की जानकारी अभी उपलब्ध नहीं है। रिफ्रेश के लिए नीचे खींचें।',
      'projectsPlotsUnavailable':
          'कॉलोनी के प्लॉट अभी उपलब्ध नहीं हैं। रिफ्रेश के लिए नीचे खींचें।',
      'projectsSoldPercent': '{n}% बिके',
      'residentialPlotsType': 'रेसिडेंशियल प्लॉट',
      'contactForPrice': 'कीमत के लिए संपर्क करें',
      'comingSoonStatus': 'जल्द आ रहा है',
      'featuredLabel': 'फ़ीचर्ड',
      'projectsPlotsFeature': '{n} प्लॉट',
      'projectsAvailableFeature': '{n} उपलब्ध',
      'teamTitle': 'हमारा नेतृत्व',
      'teamSubtitle':
          'मिलिए उन जुनूनी प्रोफेशनल्स से जो APS Dream Home को आगे बढ़ा रहे हैं',
      'teamCoreMembers': '{n} कोर टीम मेंबर्स',
      'teamEmptyHint': 'टीम प्रोफाइल पब्लिश होते ही यहाँ दिखेंगी।',
      'teamTapDetails': 'पूरी जानकारी के लिए टैप करें →',
      'teamJoinTitle': 'हमारी टीम से जुड़ना चाहते हैं?',
      'teamJoinSubtitle':
          'हम हमेशा उन जुनूनी प्रोफेशनल्स की तलाश में हैं जो हमारे मिशन से जुड़ें।',
      'teamViewPositions': 'खुली पोज़िशन देखें',
      'aboutSectionTitle': 'परिचय',
      'teamSendEmail': 'ईमेल भेजें',
      'teamExpertise': 'विशेषज्ञता के क्षेत्र',
      // Inbox / chat
      'chatInboxRefreshTooltip': 'मैसेज रीफ़्रेश करें',
      'chatInboxStartHint': 'एजेंट या एसोसिएट से बातचीत शुरू करें',
      'chatUserFallback': 'उपयोगकर्ता',
      'chatTimeNow': 'अभी',
      'chatMinutesShort': '{n} मि',
      'chatHoursShort': '{n} घं',
      'chatDaysShort': '{n} दि',
      'chatYouLabel': 'आप',
      'chatSendFailed': 'भेज नहीं सके: {e}',
      'chatMessageHint': 'मैसेज लिखें...',
      'chatSendSemantics': 'मैसेज भेजें',
      // Legal documents / e-sign
      'legalDocsTitle': 'कानूनी दस्तावेज़',
      'legalDocsLoadFailed': 'दस्तावेज़ लोड नहीं हो सके',
      'legalDocsEmptyTitle': 'अभी कोई कानूनी दस्तावेज़ नहीं',
      'legalDocsEmptyHint': 'दस्तावेज़ बनने के बाद यहाँ दिखेंगे',
      'legalDocsKycVerified': 'KYC सत्यापित',
      'docStatusDraft': 'ड्राफ़्ट',
      'docStatusFinal': 'फ़ाइनल',
      'docStatusSigned': 'हस्ताक्षरित',
      'docStatusExpired': 'एक्सपायर्ड',
      'docStatusArchived': 'संग्रहीत',
      'eSignLoadHint':
          'कोई दस्तावेज़ लोड नहीं हुआ। आप दूसरे पेजों से दस्तावेज़ साइन कर सकते हैं।',
      'eSignUntitled': 'बिना शीर्षक',
      'eSignTypeLine': 'प्रकार: {t}',
      'eSignCreatedLine': 'बनाया गया: {d}',
      'eSignNowAction': 'अभी ई-साइन करें',
      'eSignDocumentFallback': 'दस्तावेज़',
      'eSignEmptyTitle': 'कोई दस्तावेज़ नहीं मिला',
      'eSignEmptyHint': 'दस्तावेज़ बनने के बाद यहाँ दिखेंगे',
      'eSignSearchHint': 'दस्तावेज़ खोजें...',
      // Common document pages (gallery / e-sign / legal previews)
      'galleryTitle': 'फ़ोटो गैलरी',
      'galleryEmpty': 'अभी कोई कॉलोनी फ़ोटो अपलोड नहीं हुई है।',
      'plotsCount': '{n} प्लॉट',
      'colonyNumberFallback': 'कॉलोनी {n}',
      'docGalleryTitle': 'डॉक्यूमेंट गैलरी',
      'docGallerySubtitle': 'सत्यापित दस्तावेज़ देखें और डाउनलोड करें',
      'issuedLabel': 'जारी: {d}',
      'expiresLabel': 'समाप्ति: {d}',
      'viewDocumentTooltip': 'दस्तावेज़ देखें',
      'noDocumentsAvailable': 'कोई दस्तावेज़ उपलब्ध नहीं',
      'docFiltersAdjustHint': 'खोज या फ़िल्टर बदलकर देखें',
      'docGalleryEmptyHint': 'दस्तावेज़ उपलब्ध होने पर यहाँ दिखेंगे',
      'documentWithId': 'दस्तावेज़ {id}',
      'esignLoadFailed': 'दस्तावेज़ का विवरण लोड नहीं हो सका',
      'esignContentUnavailable':
          'दस्तावेज़ की सामग्री लोड नहीं हो सकी। कृपया बाद में फिर कोशिश करें।',
      'esignEnterNameToSign': 'साइन करने के लिए कृपया अपना नाम लिखें',
      'esignSignedSuccess': 'दस्तावेज़ सफलतापूर्वक साइन हो गया',
      'documentIdLine': 'दस्तावेज़ ID: {id}',
      'documentContentTitle': 'दस्तावेज़ की सामग्री',
      'signatureCaptureTitle': 'हस्ताक्षर करें',
      'signatureInstruction':
          'ऊपर दिए दस्तावेज़ पर उँगली या स्टाइलस से हस्ताक्षर करें।',
      'enterYourSignature': 'अपना हस्ताक्षर लिखें',
      'signatureHint': 'अपना नाम ही हस्ताक्षर के रूप में टाइप करें',
      'signingInProgress': 'साइन हो रहा है...',
      'signDocumentAction': 'दस्तावेज़ साइन करें',
      'previousSignatureLine': 'पिछला हस्ताक्षर: {s}',
      'clearAction': 'साफ़ करें',
      'preparingAction': 'तैयार हो रहा है...',
      'anErrorOccurred': 'कुछ गड़बड़ हुई',
      'couldNotPreparePdf': 'PDF तैयार नहीं हो सका: {e}',
      'legalDocDetailsTitle': 'दस्तावेज़ का विवरण',
      'docStatusCancelled': 'रद्द',
      'legalDocLoadError': 'दस्तावेज़ लोड करने में गड़बड़ी',
      'documentNotFound': 'दस्तावेज़ नहीं मिला',
      'entityTypeLabel': 'एंटिटी प्रकार',
      'entityLabel': 'एंटिटी',
      'createdLabel': 'बनाया गया',
      'detailsLabel': 'विवरण',
      'previewFullAction': 'पूरा देखें',
      'contentPreviewTitle': 'सामग्री की झलक',
      'uploadsTitle': 'अपलोड',
      'uploadFallback': 'अपलोड',
      'legalPreviewTitle': 'दस्तावेज़ की झलक',
      'previewUnavailable': 'झलक उपलब्ध नहीं',
      // Testimonials
      'testimonialTitle': 'ग्राहक राय',
      'testimonialLoadError':
          'अभी ग्राहक राय लोड नहीं हो सकीं। कृपया फिर कोशिश करें।',
      'testimonialHeaderTitle': 'हमारे ग्राहक क्या कहते हैं',
      'testimonialHappyCustomers': '{n} खुश ग्राहक',
      'testimonialPostReview': 'राय लिखें',
      'testimonialDataLoadFailed':
          'राय का डेटा लोड नहीं हुआ - लॉगिन करके फिर कोशिश करें',
      'testimonialBuyersOnlyTitle': 'राय सिर्फ़ खरीदारों के लिए',
      'testimonialBuyersOnlyBody':
          'आपके खाते पर कोई प्रॉपर्टी बुकिंग नहीं मिली। प्रॉपर्टी खरीदने के बाद ही राय पोस्ट कर सकते हैं।',
      'testimonialNoActiveProperty':
          'अभी कोई सक्रिय प्रॉपर्टी लिस्टिंग नहीं है',
      'testimonialWriteTitle': 'अपनी राय लिखें',
      'testimonialAlreadySubmitted':
          'आपकी {n} राय पहले ही जमा हैं (स्थिति: {s}).',
      'testimonialPropertyLabel': 'प्रॉपर्टी / कॉलोनी *',
      'testimonialReviewLabel': 'आपकी राय *',
      'testimonialAddPhoto': 'फ़ोटो जोड़ें',
      'testimonialPhotoName': 'फ़ोटो: {name}',
      'testimonialAnonymous': 'गुमनाम पोस्ट करें',
      'testimonialModerationNote':
          'राय एडमिन मॉडरेशन के बाद सार्वजनिक होगी।',
      'testimonialRequiredFields': 'प्रॉपर्टी और राय का टेक्स्ट ज़रूरी है',
      'testimonialSubmit': 'राय जमा करें',
      'testimonialSubmitted': 'जमा हो गया',
      'testimonialSubmitFailed': 'जमा नहीं हुआ',
      'testimonialSubmitFailedWith': 'जमा नहीं हुआ: {e}',
      'testimonialStarFilter': '{n} स्टार',
      'testimonialTotalReviews': 'कुल राय',
      'testimonialAvgRating': 'औसत रेटिंग',
      'testimonialEmptyTitle': 'कोई राय नहीं मिली',
      'testimonialEmptyHint': 'कोई दूसरा फ़िल्टर आज़माएँ',
      'testimonialAnonymousName': 'गुमनाम',
      'testimonialShareStars': '{n}/5 स्टार',
      // Agreements & e-sign page
      'agreementsPageTitle': 'एग्रीमेंट और ई-साइन',
      'agreementsPageSubtitle':
          'अपने सभी प्रॉपर्टी एग्रीमेंट डिजिटल रूप से देखें, साइन करें और मैनेज करें',
      'agreementsPageYourAgreements': 'आपके एग्रीमेंट',
      'agreementsPageEmpty':
          'अभी कोई एग्रीमेंट जारी नहीं हुआ है। आपको जारी किए गए दस्तावेज़ यहाँ दिखेंगे।',
      'agreementsPageHowESignWorks': 'ई-साइन कैसे काम करता है',
      'agreementsPageStatusDraft': 'ड्राफ़्ट',
      'agreementsPageStatusPending': 'लंबित',
      'agreementsPageESignUnavailable':
          'ई-साइन सिर्फ जारी किए गए दस्तावेज़ों के लिए उपलब्ध है',
      'agreementsPageESignNow': 'अभी ई-साइन करें',
      'agreementsPageViewDocumentHint':
          'पूरा दस्तावेज़ लीगल डॉक्यूमेंट्स सेक्शन में देखें।',
      'agreementsPageOpenLegalDocs': 'लीगल डॉक्यूमेंट्स खोलें',
      'agreementsPageSignDocumentsOnline': 'दस्तावेज़ ऑनलाइन साइन करें →',
      'agreementsPageFaqTitle': 'अक्सर पूछे जाने वाले सवाल',
      'agreementsPageStep1': 'एग्रीमेंट दस्तावेज़ ध्यान से पढ़ें',
      'agreementsPageStep2': 'आधार OTP या मोबाइल OTP से वेरिफ़ाई करें',
      'agreementsPageStep3': 'अपना डिजिटल साइन लगाएँ',
      'agreementsPageStep4':
          'साइन की हुई कॉपी ईमेल और डॉक्यूमेंट लॉकर में पाएँ',
      'agreementsPageFaq1Q': 'ई-साइन क्या है?',
      'agreementsPageFaq1A':
          'ई-साइन IT Act, 2000 के तहत कानूनी रूप से मान्य डिजिटल साइन है। यह दस्तावेज़ों को इलेक्ट्रॉनिक रूप से साइन करने के लिए आधार-आधारित वेरिफिकेशन का उपयोग करता है।',
      'agreementsPageFaq2Q': 'क्या ई-साइन कानूनी रूप से मान्य है?',
      'agreementsPageFaq2A':
          'हाँ, Information Technology Act के तहत ई-साइन दस्तावेज़ भारतीय अदालतों में कानूनी रूप से मान्य और लागू करने योग्य हैं।',
      'agreementsPageFaq3Q': 'इसमें कितना समय लगता है?',
      'agreementsPageFaq3A':
          'दस्तावेज़ पढ़ने के बाद पूरी ई-साइन प्रक्रिया में 5 मिनट से कम समय लगता है।',
      'agreementsPageFaq4Q':
          'क्या मैं साइन किए हुए एग्रीमेंट डाउनलोड कर सकता हूँ?',
      'agreementsPageFaq4A':
          'हाँ, सभी साइन किए एग्रीमेंट डॉक्यूमेंट लॉकर सेक्शन से डाउनलोड किए जा सकते हैं।',
      // Bank accounts page
      'bankAccountsTitle': 'बैंक खाते',
      'bankAccountsAddAccount': 'खाता जोड़ें',
      'bankAccountsLoadError': 'बैंक खाते लोड नहीं हुए',
      'bankAccountsSaved': 'बैंक खाता सेव हो गया',
      'bankAccountsSaveFailed': 'सेव नहीं हुआ',
      'bankAccountsDeleteTitle': 'बैंक खाता हटाएँ?',
      'bankAccountsDeleteBody': '{bank} {masked} हट जाएगा।',
      'nahiLabel': 'नहीं',
      'bankAccountsDeleteAction': 'हटाएँ',
      'bankAccountsDeleteFailed': 'हटाया नहीं जा सका',
      'bankAccountsEmpty':
          'कोई बैंक खाता नहीं है।\nपेआउट के लिए एक खाता जोड़ें।',
      'bankAccountsPayoutNote':
          'पेआउट के लिए इस्तेमाल होने वाले खाते (खाता संख्या छिपी हुई)।',
      'bankAccountsFallbackName': 'बैंक खाता',
      'bankAccountsDefaultBadge': 'डिफ़ॉल्ट',
      'bankAccountsDeleteTooltip': 'खाता हटाएँ',
      'bankAccountsNewSheetTitle': 'नया बैंक खाता',
      'bankAccountsHolderLabel': 'खाताधारक का नाम',
      'bankAccountsNumberLabel': 'खाता संख्या',
      'bankAccountsDigitsRange': '6-50 अंक',
      'bankAccountsIfscLabel': 'IFSC कोड',
      'bankAccountsIfscInvalid': 'मान्य IFSC डालें (जैसे SBIN0001234)',
      'bankAccountsBankNameOptional': 'बैंक का नाम (वैकल्पिक)',
      'bankAccountsSaveAction': 'खाता सेव करें',
      // Insurance page
      'insurancePageTitle': 'प्रॉपर्टी बीमा',
      'insurancePageSubtitle':
          'व्यापक बीमा प्लान से अपनी प्रॉपर्टी के निवेश को सुरक्षित रखें',
      'insurancePagePlansTitle': 'बीमा प्लान',
      'insurancePagePlanShieldName': 'Property Shield',
      'insurancePagePlanShieldDesc':
          'आग, चोरी और प्राकृतिक आपदाओं से आपकी प्रॉपर्टी के लिए व्यापक कवरेज।',
      'insurancePagePlanConstructionName': 'Construction Guard',
      'insurancePagePlanConstructionDesc':
          'निर्माण के दौरान कवरेज - मटेरियल चोरी और ढाँचे के नुकसान सहित।',
      'insurancePagePlanTitleName': 'Title Protect',
      'insurancePagePlanTitleDesc':
          'विवादों से आपके मालिकाना अधिकारों की रक्षा करने वाला कानूनी टाइटल इंश्योरेंस।',
      'insurancePagePlanEarthquakeName': 'Earthquake Cover',
      'insurancePagePlanEarthquakeDesc':
          'भूकंप और भूकंपीय घटनाओं से होने वाले नुकसान के लिए विशेष कवरेज।',
      'insurancePageQuoteOnRequest': 'कोटेशन अनुरोध पर',
      'insurancePageBenefitsTitle': 'फ़ायदे',
      'insurancePageBenefit1':
          'ढाँचे के नुकसान के लिए कवरेज विकल्प — सीमाएँ बीमाकर्ता की पॉलिसी पर निर्भर हैं',
      'insurancePageBenefit2': 'ऑफ़िस समय में हमारी टीम से क्लेम सहायता',
      'insurancePageBenefit3':
          'एड-ऑन कवर उपलब्ध हो सकते हैं — शर्तें कोटेशन पर तय होंगी',
      'insurancePageBenefit4':
          'ट्रांसफर की शर्तें बीमाकर्ता की पॉलिसी पर निर्भर हैं',
      'insurancePageBenefit5': 'प्राकृतिक आपदाओं के लिए एड-ऑन कवर',
      'insurancePageNeedHelp': 'चुनने में मदद चाहिए?',
      'insurancePageAdvisorHint':
          'हमारे बीमा सलाहकार सही प्लान चुनने में मदद कर सकते हैं।',
      'insurancePageContactAdvisor': 'सलाहकार से संपर्क करें',
      // NACH / e-mandate page
      'nachTitle': 'NACH / ई-मैंडेट',
      'nachSubtitle':
          'अपने बैंक खाते से सीधे EMI का ऑटोमैटिक भुगतान सेट करें',
      'nachSetupProcess': 'सेटअप प्रक्रिया',
      'nachMajorBanks': 'प्रमुख बैंक',
      'nachYourMandates': 'आपके मैंडेट',
      'nachStep1Title': 'बैंक चुनें',
      'nachStep1Desc': 'नीचे अपना बैंक चुनें, या फ़ॉर्म में लिखें।',
      'nachStep2Title': 'जानकारी भरें',
      'nachStep2Desc': 'अपनी खाता संख्या, IFSC और मासिक राशि दें।',
      'nachStep3Title': 'वेरिफ़ाई और जमा करें',
      'nachStep3Desc':
          'हम आपकी जानकारी वेरिफ़ाई करते हैं; आपका बैंक ई-साइन / आधार OTP मांग सकता है।',
      'nachStep4Desc':
          'बैंक की मंज़ूरी के बाद आपका मैंडेट सक्रिय हो जाता है, आमतौर पर 2-3 कार्यदिवस में।',
      'nachLoadError': 'मैंडेट लोड नहीं हो सके',
      'nachLoadErrorRetry':
          'मैंडेट लोड नहीं हो सके। पेज नीचे खींचें / दोबारा खोलकर कोशिश करें।',
      'nachBookingsLoadError': 'आपकी बुकिंग लोड नहीं हो सकीं',
      'nachNoEligibleBooking':
          'कोई योग्य बुकिंग नहीं मिली। हमारे साथ बुकिंग होने पर NACH सेट हो सकता है — शुरू करने के लिए हमें कॉल करें।',
      'nachCallAction': 'कॉल',
      'nachRegisterTitle': 'NACH मैंडेट रजिस्टर करें',
      'nachBookingLabel': 'बुकिंग',
      'nachBookingFallback': 'बुकिंग #{n}',
      'nachBankNameRequired': 'बैंक का नाम *',
      'nachAccountNumberRequired': 'खाता संख्या * (9-18 अंक)',
      'nachIfscRequired': 'IFSC कोड *',
      'nachHolderRequired': 'खाताधारक का नाम *',
      'nachAmountRequired': 'मासिक मैंडेट राशि (₹) *',
      'nachActivationNote':
          'बैंक की पुष्टि के बाद आपका मैंडेट सक्रिय होता है (आमतौर पर 2-3 कार्यदिवस)। उससे पहले कोई डेबिट नहीं होता।',
      'nachFieldsRequired': 'बुकिंग, बैंक, खाताधारक और राशि ज़रूरी हैं',
      'nachRegisterFailed': 'मैंडेट रजिस्टर नहीं हो सका',
      'nachRegisterError': 'रजिस्टर नहीं हो सका: {e}',
      'nachRegisterAction': 'रजिस्टर करें',
      'nachRegisteredSnack':
          'मैंडेट रजिस्टर हो गया। बैंक की पुष्टि के बाद (आमतौर पर 2-3 कार्यदिवस) यह सक्रिय हो जाएगा।',
      'nachNoMandatesYet': 'अभी कोई मैंडेट नहीं',
      'nachRegisterAnother': 'एक और मैंडेट रजिस्टर करें',
      'nachAutoEmiHint': 'आपके बैंक खाते से अपने-आप EMI कलेक्शन',
      'nachSetUpAutoPay': 'ऑटो-पे सेट करें',
      'nachStatusActive': 'सक्रिय',
      'nachStatusCancelled': 'रद्द',
      'nachStatusCompleted': 'पूर्ण',
      'nachStatusPendingBank': 'बैंक पुष्टि बाकी',
      'nachCardActivationNote':
          'रजिस्टर हो गया — बैंक की पुष्टि के बाद सक्रिय होगा (आमतौर पर 2-3 कार्यदिवस)। उससे पहले कोई डेबिट नहीं।',
      'nachMonthlyFallback': 'मासिक',
      'nachRegulatedTitle': 'नियंत्रित प्रणाली',
      'nachRegulatedBody':
          'NACH को NPCI, RBI की निगरानी में चलाता है। सेटअप हमारी टीम के साथ पूरा होता है।',
      // Two-factor authentication page
      'twoFactorTitle': 'टू-फैक्टर ऑथेंटिकेशन',
      'twoFactorEnter6Digit': '6 अंकों का कोड डालें',
      'twoFactorDisableTitle': '2FA बंद करें?',
      'twoFactorDisableBody': 'अकाउंट की अतिरिक्त सुरक्षा हट जाएगी।',
      'twoFactorDisableAction': 'बंद करें',
      'twoFactorDisabledSnack': '2FA बंद हो गया',
      'twoFactorNoBackupCodes': 'कोई बैकअप कोड नहीं मिला',
      'twoFactorBackupCodesTitle': 'बैकअप कोड',
      'twoFactorBackupCodesNote':
          'इन्हें सुरक्षित जगह सेव करें - ऑथेंटिकेटर खो जाए तो यही काम आएंगे। हर कोड एक ही बार चलता है।',
      'twoFactorOnBanner': '2FA चालू है - लॉगिन पर ऑथेंटिकेटर कोड लगेगा।',
      'twoFactorOffBanner': '2FA बंद है - अकाउंट सिर्फ पासवर्ड से सुरक्षित है।',
      'twoFactorSetup': 'सेटअप',
      'twoFactorSetupHint':
          'अपने ऑथेंटिकेटर ऐप (Google Authenticator, Authy...) में यह की जोड़ें (या otpauth लिंक पेस्ट करें), फिर ऐप का 6 अंकों का कोड डालें।',
      'twoFactorSecretKey': 'सीक्रेट की',
      'twoFactorOtpAuthCopied': 'otpauth लिंक कॉपी हो गया',
      'twoFactorCopyOtpAuth': 'otpauth लिंक कॉपी करें',
      'twoFactorCodeDisableLabel': 'ऑथेंटिकेटर कोड (बंद करने के लिए)',
      'twoFactorCodeLabel': 'ऑथेंटिकेटर कोड (6 अंक)',
      'twoFactorEnableAction': '2FA चालू करें',
      'twoFactorViewBackupCodes': 'बैकअप कोड देखें',
      'twoFactorDisableButton': '2FA बंद करें',
      // Blog detail page
      'blogDetailTitle': 'ब्लॉग',
      'blogPostNotFound': 'ब्लॉग पोस्ट नहीं मिली',
      'blogNoContent': 'कोई सामग्री उपलब्ध नहीं',
      // Career detail page
      'careerDetailsFallback': 'नौकरी का विवरण',
      'careerJobNotFound': 'नौकरी नहीं मिली',
      'requirementsLabel': 'आवश्यकताएँ',
      'careerApplyNow': 'अभी आवेदन करें',
      'careerApplyForPosition': 'इस पद के लिए आवेदन करें',
      'emailRequiredLabel': 'ईमेल *',
      'phoneRequiredLabel': 'फ़ोन *',
      'careerCurrentCompany': 'वर्तमान कंपनी',
      'careerYearsExperience': 'अनुभव के वर्ष',
      'careerCoverLetterOptional': 'कवर लेटर (वैकल्पिक)',
      'careerSubmitApplication': 'आवेदन भेजें',
      'careerApplicationSubmittedTitle': 'आवेदन जमा हो गया!',
      'careerApplicationReviewNote':
          'हम आपका आवेदन देखेंगे और आपसे संपर्क करेंगे।',
      'careerValidationRequired': 'नाम, ईमेल और फ़ोन ज़रूरी हैं',
      'careerSubmitSuccess': 'आवेदन सफलतापूर्वक जमा हो गया!',
      'careerSubmitFailed': 'आवेदन जमा नहीं हो सका',
      'careerVacancies': '{n} रिक्तियाँ',
      // Colony health page
      'colonyHealthTitle': 'कॉलोनी हेल्थ',
      'colonyHealthRefresh': 'कॉलोनी हेल्थ रीफ़्रेश करें',
      'colonyHealthNoData': 'कॉलोनी डेटा उपलब्ध नहीं',
      'colonyHealthLoadFailed': 'हेल्थ डेटा लोड नहीं हो सका',
      'colonyHealthAllColonies': 'सभी कॉलोनियाँ',
      'colonyHealthPortfolioHealth': 'पोर्टफ़ोलियो हेल्थ',
      'colonyHealthTrackedCount': '{n} कॉलोनियाँ ट्रैक',
      'colonyHealthRiskLineOne': '{n} जोखिम — {r}',
      'colonyHealthRiskLineMany': '{n} जोखिम — {r}',
      'colonyHealthNoRisks': 'कोई जोखिम नहीं मिला',
      // Interior design page
      'interiorHeroTitle': 'इंटीरियर डिज़ाइन सेवाएँ',
      'interiorHeroSubtitle':
          'अवार्ड-विनिंग डिज़ाइनरों के साथ अपनी जगह संवारें — 200+ प्रोजेक्ट पूरे हुए',
      'interiorStatDesigners': 'डिज़ाइनर',
      'interiorStatSatisfaction': 'संतुष्टि',
      'interiorDesignServices': 'डिज़ाइन सेवाएँ',
      'interiorDesignServicesHint':
          'हर जगह के लिए पूरा इंटीरियर डिज़ाइन समाधान',
      'interiorDesignServiceFallback': 'डिज़ाइन सेवा',
      'interiorEnquireNow': 'अभी पूछें →',
      'interiorFreeTools': 'मुफ़्त डिज़ाइन टूल',
      'interiorFreeToolsHint':
          'हमारे इंटरैक्टिव कैल्कुलेटर से अपनी जगह की योजना बनाएँ',
      'interiorToolCostEstimator': 'लागत अनुमान',
      'interiorToolCostEstimatorDesc': 'इंटीरियर डिज़ाइन की लागत तुरंत आँकें',
      'interiorToolRoomPlanner': 'रूम प्लानर',
      'interiorToolRoomPlannerDesc': 'माप के साथ कमरे का लेआउट बनाएँ',
      'interiorToolBudgetPlanner': 'बजट प्लानर',
      'interiorToolBudgetPlannerDesc': 'डिज़ाइन श्रेणियों में बजट बाँटें',
      'interiorToolColorPalette': 'रंग पैलेट',
      'interiorToolColorPaletteDesc':
          'कमरे और स्टाइल के हिसाब से रंग योजना बनाएँ',
      'interiorToolFurnitureLayout': 'फर्नीचर लेआउट',
      'interiorToolFurnitureLayoutDesc':
          'किसी भी कमरे के लिए फर्नीचर की जगह तय करें',
      'interiorToolMaterialSelector': 'मटेरियल चयन',
      'interiorToolMaterialSelectorDesc': 'मटेरियल और फिनिश की तुलना करें',
      'interiorPortfolioTitle': 'हमारा पोर्टफ़ोलियो',
      'interiorPortfolioSubtitle': 'हाल के इंटीरियर डिज़ाइन प्रोजेक्ट',
      'interiorDesignProjectFallback': 'डिज़ाइन प्रोजेक्ट',
      'interiorTestimonialsTitle': 'ग्राहक राय',
      'interiorTestimonialsSubtitle': 'हमारे ग्राहक हमारे बारे में क्या कहते हैं',
      'interiorClientFallback': 'ग्राहक',
      'interiorConsultationTitle': 'मुफ़्त डिज़ाइन परामर्श',
      'interiorConsultationSubtitle':
          'हमारे विशेषज्ञ डिज़ाइनरों के साथ मुफ़्त परामर्श बुक करें',
      'interiorPropertyTypeLabel': 'प्रॉपर्टी टाइप *',
      'interiorAreaSqftLabel': 'क्षेत्रफल (वर्ग फुट)',
      'interiorBudgetRangeLabel': 'बजट रेंज *',
      'interiorBookConsultation': 'परामर्श बुक करें',
      'typeApartment': 'अपार्टमेंट',
      'typeVilla': 'विला',
      'typeOffice': 'ऑफ़िस',
      'budgetUnder50k': '₹50,000 से कम',
      'budget50kTo1L': '₹50,000 - ₹1,00,000',
      'budget1LTo2L': '₹1,00,000 - ₹2,00,000',
      'budget2LTo5L': '₹2,00,000 - ₹5,00,000',
      'budgetAbove5L': '₹5,00,000 से ज़्यादा',
      'interiorCallUs': 'हमें कॉल करें',
      'interiorVisitUs': 'हमसे मिलें',
      'interiorCallNow': 'अभी कॉल करें',
      'interiorProjectDetails': 'प्रोजेक्ट विवरण',
      'interiorConsultationSubmitted': 'परामर्श अनुरोध भेज दिया गया!',
      'interiorSubmitFailedCall':
          'सबमिट नहीं हो सका। कृपया सीधे {p} पर कॉल करें।',
      // Leaderboard page
      'leaderboardMetricSales': 'सेल्स',
      'leaderboardMetricTeam': 'टीम',
      'leaderboardEmpty':
          'इस मेट्रिक का स्नैपशॉट अभी खाली है।\nरैंकिंग डेटा आते ही यहाँ दिखेगा।',
      'leaderboardMemberFallback': 'सदस्य',
      'leaderboardTeamSize': 'टीम साइज़: {n}',
      'leaderboardSales': 'सेल्स: {amt}',
      'leaderboardLoadFailed': 'लीडरबोर्ड लोड नहीं हुआ',
      // Tools hub page
      'toolsHubSubtitle': 'सभी कैल्कुलेटर, कन्वर्टर और यूटिलिटी एक ही जगह',
      'toolsHubSearchHint': 'टूल खोजें... (जैसे "EMI", "स्टांप ड्यूटी", "एरिया")',
      'toolsCount': '{n} टूल',
      // Contact page
      'contactUsTitle': 'संपर्क करें',
      'contactUsSubtitle':
          'हम आपसे सुनना चाहेंगे। हमें संदेश भेजें, हम जल्द से जल्द जवाब देंगे।',
      'getInTouch': 'हमसे संपर्क करें',
      'callUs': 'हमें कॉल करें',
      'emailUs': 'हमें ईमेल करें',
      'visitOffice': 'ऑफ़िस आएँ',
      'officeHours': 'सोम-शनि, सुबह 9 से शाम 7',
      'responseTime24h': '24 घंटे में जवाब',
      'contactGetDirections': 'दिशा-निर्देश पाएँ',
      'instantChatSupport': 'तुरंत चैट सहायता',
      'sendUsMessage': 'हमें संदेश भेजें',
      'sendingEllipsis': 'भेजा जा रहा है…',
      'sendMessage': 'संदेश भेजें',
      'ourOffices': 'हमारे ऑफ़िस',
      'headOffice': 'प्रधान कार्यालय',
      'siteOfficeSuryoday': 'साइट ऑफ़िस - Suryoday',
      'siteOfficeBrajRadha': 'साइट ऑफ़िस - Braj Radha',
      'siteOfficeRaghunath': 'साइट ऑफ़िस - Raghunath',
      'enterName': 'कृपया अपना नाम दर्ज करें',
      'enterValidEmail': 'कृपया सही ईमेल दर्ज करें',
      'enterPhone': 'कृपया अपना फोन नंबर दर्ज करें',
      'writeMessage': 'कृपया संदेश लिखें',
      'messageSentSuccess':
          'संदेश सफलतापूर्वक भेजा गया! हम जल्द आपसे संपर्क करेंगे।',
      'couldNotSendMessageTryAgain':
          'आपका संदेश नहीं भेजा जा सका। कृपया फिर कोशिश करें।',
      'couldNotSendMessageWithError': 'आपका संदेश नहीं भेजा जा सका: {e}',
      // FAQ page
      'helpCenter': 'हेल्प सेंटर',
      'faqsLoadError': 'FAQs लोड नहीं हुए। इंटरनेट जाँचकर फिर कोशिश करें।',
      'searchQuestions': 'सवाल खोजें...',
      'noQuestionsFound': 'कोई सवाल नहीं मिला',
      'noFaqsAvailable': 'अभी कोई FAQs उपलब्ध नहीं हैं',
      'faqHelpTeamNote':
          'हेल्प टीम जल्द ही यहाँ सवाल जोड़ेगी। तब तक आप नीचे कॉल/ईमेल कर सकते हैं।',
      'tryDifferentSearch': 'कोई दूसरा सर्च शब्द या श्रेणी आज़माएँ',
      'couldNotFindAnswer': 'अपने सवाल का जवाब नहीं मिला?',
      'emailSupport': 'ईमेल सपोर्ट',
      // How it works page
      'hiwSubtitle': 'अपनी सपनों की प्रॉपर्टी खोजने और पाने की पूरी गाइड',
      'hiwJourneyTitle': 'आपकी यात्रा 6 चरणों में',
      'hiwUsefulTools': 'काम के टूल्स',
      'hiwWhoCanUse': 'यह ऐप कौन इस्तेमाल कर सकता है',
      'hiwStep1Desc':
          'एडवांस फ़िल्टर के साथ हमारे प्लॉट, मकान और कमर्शियल प्रॉपर्टीज़ की विस्तृत रेंज देखें। अपनी पसंदीदा जगहों के पास प्रॉपर्टी खोजने के लिए मैप व्यू का उपयोग करें।',
      'hiwStep2Title': 'शॉर्टलिस्ट और तुलना',
      'hiwStep2Desc':
          'अपनी पसंदीदा प्रॉपर्टी सेव करें और साथ-साथ तुलना करें। अपनी पसंद से मिलती नई लिस्टिंग के लिए अलर्ट सेट करें।',
      'hiwStep3Title': 'साइट विज़िट शेड्यूल करें',
      'hiwStep3Desc':
          'ऐप से सीधे अपने सुविधा के समय पर साइट विज़िट बुक करें। प्रॉपर्टी की जगह के लिए रिमाइंडर और दिशा-निर्देश पाएँ।',
      'hiwStep4Title': 'बुक करें और भुगतान करें',
      'hiwStep4Desc':
          'सुरक्षित भुगतान विकल्पों के साथ ऑनलाइन बुकिंग पूरी करें। अपना EMI शेड्यूल ट्रैक करें और रसीदें तुरंत डाउनलोड करें।',
      'hiwStep5Title': 'डॉक्युमेंटेशन',
      'hiwStep5Desc':
          'डॉक्युमेंट लॉकर में अपनी सभी प्रॉपर्टी दस्तावेज़ अपलोड और मैनेज करें। KYC स्थिति ट्रैक करें और एग्रीमेंट डाउनलोड करें।',
      'hiwStep6Desc':
          'हमारी टीम के पूरे सहयोग के साथ अपनी सपनों की प्रॉपर्टी का कब्ज़ा पाएँ। अपने अनुभव को रेट और रिव्यू करें।',
      'hiwToolPlanFinances': 'अपने फाइनेंस प्लान करें',
      'hiwToolEstimateCosts': 'खर्च का अनुमान',
      'hiwToolKnowWorth': 'अपनी प्रॉपर्टी की कीमत जानें',
      'hiwToolConvertUnits': 'यूनिट आसानी से बदलें',
      'hiwForBuyers': 'खरीदारों के लिए',
      'hiwForBuyersDesc':
          'पूरी पारदर्शिता के साथ प्रॉपर्टी देखें, तुलना करें और बुक करें। एक्सपर्ट सलाह और आपके लिए सुझाव पाएँ।',
      'hiwForAssociates': 'एसोसिएट्स के लिए',
      'hiwForAssociatesDesc':
          'खरीदारों को रेफ़र करके कमीशन कमाएँ। अपना नेटवर्क, टीम परफॉर्मेंस और पेआउट रियल-टाइम में ट्रैक करें।',
      'hiwForAgents': 'एजेंट्स के लिए',
      'hiwForAgentsDesc':
          'लीड, डील और कमीशन मैनेज करें। CRM टूल्स इस्तेमाल करें, परफॉर्मेंस ट्रैक करें और अपना काम बढ़ाएँ।',
      'hiwForEmployees': 'कर्मचारियों के लिए',
      'hiwForEmployeesDesc':
          'रोज़मर्रा के काम के लिए अटेंडेंस ट्रैकिंग, टास्क मैनेजमेंट, CRM एक्सेस और परफॉर्मेंस डैशबोर्ड।',
      'hiwCtaTitle': 'अपना सपनों का घर खोजने के लिए तैयार हैं?',
      'hiwCtaSubtitle': 'आज ही प्रॉपर्टी देखना शुरू करें और अपनी यात्रा आगे बढ़ाएँ।',
      // Welcome screen
      'welcomeUser': 'स्वागत है, {name}!',
      'accountAllSet': 'आपका खाता पूरी तरह तैयार है',
      'welcomeExploreTitle': 'प्रॉपर्टी देखें',
      'welcomeExploreDesc':
          'अपने आस-पास की कॉलोनियाँ, प्लॉट और प्रीमियम लिस्टिंग देखें',
      'welcomeTrackTitle': 'अपने निवेश ट्रैक करें',
      'welcomeTrackDesc': 'EMI भुगतान, कमीशन और वॉलेट बैलेंस देखें',
      'welcomeNetworkTitle': 'अपना नेटवर्क बनाएँ',
      'welcomeNetworkDesc': 'दोस्तों को रेफ़र करें और हमारे MLM प्रोग्राम से कमाएँ',
      'welcomeStayUpdatedTitle': 'अपडेट रहें',
      'welcomeStayUpdatedDesc':
          'ऐप में रियल-टाइम अलर्ट पाएँ, साथ ही अपने रजिस्टर्ड ईमेल, SMS और WhatsApp पर अपडेट पाएँ',
      'pushLabel': 'पुश',
      'pushTapToEnable': 'पुश (चालू करने के लिए टैप करें)',
      'skip': 'छोड़ें',
      'next': 'आगे',
      'getStarted': 'शुरू करें',
      // Privacy policy page
      'privacyHeaderSubtitle':
          'अंतिम अपडेट: जुलाई 2026\nआपकी निजता हमारे लिए महत्वपूर्ण है।',
      'privacyInfoCollectTitle': 'हम कौन-सी जानकारी एकत्र करते हैं',
      'privacyInfoCollectBody':
          'हम वह जानकारी एकत्र करते हैं जो आप सीधे हमें देते हैं, जैसे खाता बनाते समय, प्रॉपर्टी पूछताछ भेजते समय, साइट विज़िट तय करते समय या सहायता के लिए हमसे संपर्क करते समय। इसमें आपका नाम, ईमेल पता, फ़ोन नंबर, पता, प्रॉपर्टी संबंधी पसंद और बुकिंग के लिए वित्तीय जानकारी शामिल हो सकती है।',
      'privacyHowUseTitle': 'हम आपकी जानकारी का उपयोग कैसे करते हैं',
      'privacyHowUseBody':
          'हम आपकी जानकारी अपनी सेवाएँ देने और सुधारने, प्रॉपर्टी बुकिंग और भुगतान संसाधित करने, आपकी पूछताछ और बुकिंग के अपडेट भेजने, नई प्रॉपर्टी और ऑफ़र के बारे में बताने और कानूनी दायित्वों का पालन करने के लिए उपयोग करते हैं। हम विश्लेषण और सेवा सुधार के लिए एकत्रित (aggregated) डेटा का भी उपयोग कर सकते हैं।',
      'privacySharingTitle': 'जानकारी साझा करना',
      'privacySharingBody':
          'हम आपकी व्यक्तिगत जानकारी नहीं बेचते। हम आपकी जानकारी इनके साथ साझा कर सकते हैं: (1) हमारे भरोसेमंद साझेदार और सेवा प्रदाता जो सेवाएँ देने में सहायता करते हैं, (2) प्रॉपर्टी विक्रेता/एजेंट जब आप उनकी लिस्टिंग के बारे में पूछताछ करते हैं, (3) भुगतान प्रसंस्करण के लिए वित्तीय संस्थान, (4) कानून द्वारा अपेक्षित होने पर कानूनी अधिकारी, और (5) किसी व्यवसाय हस्तांतरण या विलय के संबंध में।',
      'privacySecurityTitle': 'डेटा सुरक्षा',
      'privacySecurityBody':
          'हम आपकी व्यक्तिगत जानकारी को अनधिकृत पहुँच, बदलाव, प्रकटीकरण या नष्ट होने से बचाने के लिए उपयुक्त तकनीकी और संगठनात्मक सुरक्षा उपाय करते हैं। इसमें एन्क्रिप्शन, सुरक्षित सर्वर, एक्सेस नियंत्रण और नियमित सुरक्षा आकलन शामिल हैं। हालाँकि, इंटरनेट पर प्रसारण का कोई भी तरीका 100% सुरक्षित नहीं है।',
      'privacyRightsTitle': 'आपके अधिकार',
      'privacyRightsBody':
          'आपको अपनी व्यक्तिगत जानकारी देखने, अपडेट करने या हटाने का अधिकार है। आप अपने खाते की सेटिंग में अपनी प्राथमिकताएँ प्रबंधित कर सकते हैं या अपने डेटा सुरक्षा अधिकारों का उपयोग करने के लिए हमसे संपर्क कर सकते हैं। आप किसी भी समय मार्केटिंग संदेश प्राप्त करना बंद कर सकते हैं।',
      'privacyCookiesTitle': 'कुकीज़ और ट्रैकिंग',
      'privacyCookiesBody':
          'हमारी वेबसाइट और ऐप आपका अनुभव बेहतर बनाने, उपयोग का विश्लेषण करने और व्यक्तिगत सामग्री देने के लिए कुकीज़ और ऐसी ही तकनीकों का उपयोग करते हैं। आप अपने ब्राउज़र की सेटिंग से कुकीज़ नियंत्रित कर सकते हैं। कुकीज़ बंद करने से कुछ सुविधाएँ प्रभावित हो सकती हैं।',
      'privacyThirdPartyTitle': 'तृतीय-पक्ष लिंक',
      'privacyThirdPartyBody':
          'हमारी सेवाओं में तृतीय-पक्ष वेबसाइटों के लिंक हो सकते हैं। हम इन बाहरी साइटों की निजता प्रथाओं या सामग्री के लिए ज़िम्मेदार नहीं हैं। हम आपको इनकी निजता नीतियाँ पढ़ने के लिए प्रोत्साहित करते हैं।',
      'privacyChildrenTitle': 'बच्चों की निजता',
      'privacyChildrenBody':
          'हमारी सेवाएँ 18 वर्ष से कम उम्र के बच्चों के लिए नहीं हैं। हम जानबूझकर बच्चों से व्यक्तिगत जानकारी एकत्र नहीं करते। यदि आपको लगता है कि हमने किसी बच्चे से जानकारी एकत्र की है, तो कृपया तुरंत हमसे संपर्क करें।',
      'privacyChangesTitle': 'इस नीति में बदलाव',
      'privacyChangesBody':
          'हम समय-समय पर यह प्राइवेसी पॉलिसी अपडेट कर सकते हैं। किसी भी महत्वपूर्ण बदलाव की सूचना हम इस पृष्ठ पर नई नीति पोस्ट करके और प्रभावी तिथि अपडेट करके देंगे। हमारी सेवाओं का आपका निरंतर उपयोग अपडेटेड नीति की स्वीकृति माना जाएगा।',
      'privacyContactBody':
          'इस प्राइवेसी पॉलिसी या हमारे डेटा उपयोग के बारे में आपके कोई प्रश्न हों तो हमसे संपर्क करें:\n\nEmail: privacy@apsdreamhome.com\nPhone: +91 92771 21112\nAddress: APS Dream Home, Gorakhpur, Uttar Pradesh',
      // Terms & conditions page
      'termsHeaderSubtitle':
          'अंतिम अपडेट: जुलाई 2026\nहमारी सेवाएँ उपयोग करने से पहले कृपया ध्यान से पढ़ें।',
      'termsAcceptanceTitle': 'शर्तों की स्वीकृति',
      'termsAcceptanceBody':
          'APS Dream Home वेबसाइट, मोबाइल ऐप और सेवाओं ("सेवाएँ") का उपयोग करके आप इस समझौते की शर्तों से बंधे होने के लिए सहमत होते हैं। यदि आप इन शर्तों से सहमत नहीं हैं, तो कृपया हमारी सेवाओं का उपयोग न करें।',
      'termsServicesTitle': 'सेवाओं का विवरण',
      'termsServicesBody':
          'APS Dream Home एक व्यापक रियल एस्टेट प्लेटफ़ॉर्म प्रदान करता है जिसमें प्रॉपर्टी लिस्टिंग, प्लॉट बुकिंग, कॉलोनी जानकारी, वित्तीय कैलकुलेटर, कानूनी दस्तावेज़ प्रबंधन और संबंधित सेवाएँ शामिल हैं। हम बिना पूर्व सूचना के किसी भी समय सेवाओं के किसी भी हिस्से को बदलने, निलंबित करने या बंद करने का अधिकार सुरक्षित रखते हैं।',
      'termsAccountsTitle': 'उपयोगकर्ता खाते और पंजीकरण',
      'termsAccountsBody':
          'कुछ सुविधाओं का उपयोग करने के लिए आपको खाता रजिस्टर करना होगा। आप रजिस्ट्रेशन के दौरान सटीक, वर्तमान और पूरी जानकारी देने और उसे अपडेट रखने के लिए सहमत होते हैं। अपना पासवर्ड सुरक्षित रखना और आपके खाते से होने वाली सभी गतिविधियाँ आपकी ज़िम्मेदारी है। अपने खाते के किसी भी अनधिकृत उपयोग की सूचना आपको तुरंत हमें देनी होगी।',
      'termsListingsTitle': 'प्रॉपर्टी लिस्टिंग और जानकारी',
      'termsListingsBody':
          'सभी प्रॉपर्टी लिस्टिंग, कीमतें, उपलब्धता और विवरण केवल जानकारी के उद्देश्य से दिए गए हैं। सटीकता के लिए हम प्रयास करते हैं, पर हम यह वारंटी नहीं देते कि सभी जानकारी पूरी, सटीक या अद्यतन है। प्रॉपर्टी की कीमतें, उपलब्धता और शर्तें बिना सूचना के बदल सकती हैं। सभी बुकिंग और खरीद अलग समझौतों के अधीन हैं।',
      'termsPaymentsTitle': 'बुकिंग और भुगतान',
      'termsPaymentsBody':
          'प्रॉपर्टी बुकिंग के लिए निर्दिष्ट बुकिंग राशि का भुगतान आवश्यक है। भुगतान शर्तें, रद्दीकरण नीतियाँ और रिफंड प्रक्रिया संबंधित बुकिंग समझौते द्वारा नियंत्रित होती हैं। सभी भुगतान सुरक्षित भुगतान गेटवे से संसाधित होते हैं। हमारे नियंत्रण से बाहर तकनीकी कारणों से भुगतान विफल होने के लिए हम ज़िम्मेदार नहीं हैं।',
      'termsIpTitle': 'बौद्धिक संपदा',
      'termsIpBody':
          'हमारी सेवाओं पर मौजूद सभी सामग्री, जिसमें टेक्स्ट, ग्राफ़िक्स, लोगो, चित्र, सॉफ़्टवेयर और ट्रेडमार्क शामिल हैं, APS Dream Home या उसके लाइसेंसदाताओं की संपत्ति है और भारतीय व अंतरराष्ट्रीय कॉपीराइट कानूनों द्वारा संरक्षित है। आप हमारी पूर्व लिखित सहमति के बिना इसे दोबारा नहीं बना सकते, वितरित नहीं कर सकते या इससे व्युत्पन्न रचना नहीं बना सकते।',
      'termsConductTitle': 'उपयोगकर्ता आचरण',
      'termsConductBody':
          'आप सहमत हैं कि आप: (1) सेवाओं का उपयोग किसी अवैध उद्देश्य के लिए नहीं करेंगे, (2) सेवाओं में बाधा या विघ्न नहीं डालेंगे, (3) किसी सिस्टम या डेटा तक अनधिकृत पहुँच का प्रयास नहीं करेंगे, (3) कोई वायरस या दुर्भावनापूर्ण कोड नहीं भेजेंगे, (4) बिना अनुमति के डेटा स्क्रैप या निकालेंगे नहीं, (5) झूठी या भ्रामक जानकारी पोस्ट नहीं करेंगे, और (6) अन्य उपयोगकर्ताओं को परेशान नहीं करेंगे।',
      'termsPrivacyTitle': 'निजता और डेटा सुरक्षा',
      'termsPrivacyBody':
          'आपकी सेवाओं का उपयोग हमारी प्राइवेसी पॉलिसी द्वारा भी नियंत्रित होता है, जो संदर्भ द्वारा इन शर्तों का हिस्सा है। हम आपकी व्यक्तिगत जानकारी लागू डेटा सुरक्षा कानूनों के अनुसार एकत्र और संसाधित करते हैं। हमारी सेवाओं का उपयोग करके आप ऐसे संग्रह और प्रसंस्करण के लिए सहमति देते हैं।',
      'termsWarrantyTitle': 'वारंटी का अस्वीकरण',
      'termsWarrantyBody':
          'सेवाएँ "जैसी हैं" और "जैसी उपलब्ध हैं" के आधार पर बिना किसी स्पष्ट या निहित वारंटी के दी जाती हैं, जिनमें व्यापारिकता, किसी विशेष उद्देश्य के लिए उपयुक्तता और अहनन (non-infringement) की निहित वारंटियाँ शामिल हैं पर इन्हीं तक सीमित नहीं। हम वारंटी नहीं देते कि सेवाएँ निर्बाध, त्रुटि-मुक्त या सुरक्षित रहेंगी।',
      'termsLimitationTitle': 'देयता की सीमा',
      'termsLimitationBody':
          'कानून द्वारा अनुमत अधिकतम सीमा तक, APS DREAM HOME किसी भी अप्रत्यक्ष, आकस्मिक, विशेष, परिणामी या दंडात्मक क्षति के लिए उत्तरदायी नहीं होगा, जिसमें सेवाओं के आपके उपयोग से उत्पन्न या संबंधित लाभ, डेटा या सद्भावना की हानि शामिल है। हमारी कुल देयता दावे से पहले के 12 महीनों में आपके द्वारा भुगतान की गई राशि से अधिक नहीं होगी।',
      'termsIndemnificationTitle': 'क्षतिपूर्ति',
      'termsIndemnificationBody':
          'आप APS Dream Home और उसके अधिकारियों, निदेशकों, कर्मचारियों और एजेंटों को सेवाओं के आपके उपयोग, इन शर्तों के उल्लंघन या किसी तृतीय-पक्ष अधिकारों के हनन से उत्पन्न किसी भी दावे, क्षति, हानि और व्यय (उचित वकील शुल्क सहित) से क्षतिपूर्ति, बचाव और सुरक्षा देने के लिए सहमत होते हैं।',
      'termsGoverningTitle': 'लागू कानून और क्षेत्राधिकार',
      'termsGoverningBody':
          'ये शर्तें भारत के कानूनों के अनुसार नियंत्रित और व्याख्यायित होंगी। इन शर्तों से उत्पन्न या संबंधित कोई भी विवाद गोरखपुर, उत्तर प्रदेश की अदालतों के विशेष क्षेत्राधिकार के अधीन होगा।',
      'termsChangesTitle': 'शर्तों में बदलाव',
      'termsChangesBody':
          'हम किसी भी समय इस पृष्ठ पर अपडेटेड संस्करण पोस्ट करके और प्रभावी तिथि संशोधित करके इन शर्तों में बदलाव कर सकते हैं। बदलाव के बाद सेवाओं का आपका निरंतर उपयोग नई शर्तों की स्वीकृति माना जाएगा। हम आपको इन शर्तों को समय-समय पर पढ़ने की सलाह देते हैं।',
      'termsContactTitle': 'संपर्क जानकारी',
      'termsContactBody':
          'इन शर्तों के बारे में प्रश्नों के लिए हमसे संपर्क करें:\n\nEmail: legal@apsdreamhome.com\nPhone: +91 92771 21112\nAddress: APS Dream Home, Gorakhpur, Uttar Pradesh',
      // Disclaimer page
      'disclaimerTitle': 'अस्वीकरण',
      'disclaimerHeaderSubtitle': 'हमारी सेवाएँ उपयोग करने से पहले कृपया पढ़ें।',
      'disclaimerGeneralTitle': 'सामान्य अस्वीकरण',
      'disclaimerGeneralBody':
          'APS Dream Home वेबसाइट, मोबाइल ऐप और संबंधित सेवाओं ("प्लेटफ़ॉर्म") पर दी गई जानकारी केवल सामान्य जानकारी के उद्देश्य से है। हम जानकारी को अद्यतन और सही रखने का प्रयास करते हैं, पर प्लेटफ़ॉर्म या उस पर मौजूद जानकारी, उत्पाद, सेवाओं या संबंधित ग्राफ़िक्स की पूर्णता, सटीकता, विश्वसनीयता, उपयुक्तता या उपलब्धता के बारे में हम किसी भी प्रकार की स्पष्ट या निहित वारंटी या प्रतिनिधित्व नहीं देते।',
      'disclaimerPropertyTitle': 'प्रॉपर्टी जानकारी',
      'disclaimerPropertyBody':
          'प्रॉपर्टी लिस्टिंग, कीमतें, विवरण, फ्लोर प्लान, सुविधाएँ और उपलब्धता प्रॉपर्टी मालिकों, डेवलपर्स और एजेंटों द्वारा दी जाती हैं। APS Dream Home स्वतंत्र रूप से सारी जानकारी की पुष्टि नहीं करता और अशुद्धियों, छूट या बदलावों के लिए कोई देयता नहीं लेता। प्रॉपर्टी से जुड़े सभी निर्णय स्वतंत्र सत्यापन और पेशेवर सलाह पर आधारित होने चाहिए।',
      'disclaimerCalculatorsTitle': 'वित्तीय कैलकुलेटर और टूल्स',
      'disclaimerCalculatorsBody':
          'प्लेटफ़ॉर्म पर दिए गए वित्तीय कैलकुलेटर (EMI, स्टांप ड्यूटी, रेंटल यील्ड आदि) केवल अनुमान के उद्देश्य से हैं। परिणाम मानक फ़ॉर्मूलों और मान्यताओं पर आधारित हैं और वास्तविक लागत, कर या रिटर्न न दर्शाएँ। वास्तविक आँकड़े स्थान, ऋणदाता की नीतियों, सरकारी नियमों और व्यक्तिगत परिस्थितियों के अनुसार बदल सकते हैं। वित्तीय निर्णय लेने से पहले योग्य वित्तीय सलाहकार से परामर्श करें।',
      'disclaimerLegalTitle': 'कानूनी और नियामक जानकारी',
      'disclaimerLegalBody':
          'RERA जानकारी, स्टांप ड्यूटी दरें, रजिस्ट्रेशन प्रक्रिया और अनुपालन आवश्यकताओं सहित कानूनी सामग्री केवल सामान्य मार्गदर्शन के लिए दी गई है। कानून और नियम अक्सर बदलते हैं और क्षेत्र के अनुसार अलग होते हैं। यह जानकारी कानूनी सलाह नहीं है। अपनी स्थिति के अनुसार सलाह के लिए योग्य कानूनी पेशेवर से परामर्श करें।',
      'disclaimerThirdPartyTitle': 'तृतीय-पक्ष लिंक और सेवाएँ',
      'disclaimerThirdPartyBody':
          'प्लेटफ़ॉर्म पर तृतीय-पक्ष वेबसाइटों, सेवाओं और सेवा प्रदाताओं (बैंक, कानूनी फर्म, निरीक्षण एजेंसियाँ आदि) के लिंक हो सकते हैं। हम किसी भी तृतीय-पक्ष वेबसाइट या सेवा की सामग्री, निजता नीतियों या प्रथाओं का समर्थन, नियंत्रण या ज़िम्मेदारी नहीं लेते। तृतीय-पक्ष सेवाओं का उपयोग आपके अपने जोखिम पर है।',
      'disclaimerNoAdviceTitle': 'कोई पेशेवर सलाह नहीं',
      'disclaimerNoAdviceBody':
          'प्लेटफ़ॉर्म पर कुछ भी पेशेवर कानूनी, वित्तीय, कर, इंजीनियरिंग या रियल एस्टेट सलाह नहीं है। प्लेटफ़ॉर्म योग्य पेशेवरों से परामर्श का विकल्प नहीं है। प्लेटफ़ॉर्म की जानकारी पर आपका कोई भी भरोसा पूरी तरह आपके अपने जोखिम पर है।',
      'disclaimerLiabilityBody':
          'किसी भी स्थिति में APS Dream Home, उसके निदेशक, कर्मचारी, एजेंट या सहयोगी प्लेटफ़ॉर्म के आपके उपयोग से उत्पन्न या उससे जुड़ी किसी भी प्रत्यक्ष, अप्रत्यक्ष, आकस्मिक, विशेष, परिणामी या दंडात्मक क्षति के लिए उत्तरदायी नहीं होंगे, जिसमें लाभ, डेटा, सद्भावना या व्यावसायिक अवसरों की हानि शामिल है पर इन्हीं तक सीमित नहीं, भले ही ऐसी क्षति की संभावना की सूचना दी गई हो।',
      'disclaimerChangesTitle': 'प्लेटफ़ॉर्म में बदलाव',
      'disclaimerChangesBody':
          'हम बिना पूर्व सूचना के किसी भी समय प्लेटफ़ॉर्म के किसी भी पहलू को बदलने, निलंबित करने या बंद करने का अधिकार सुरक्षित रखते हैं। प्लेटफ़ॉर्म या उसके किसी भाग के बदलाव, कीमत परिवर्तन, निलंबन या बंद होने के लिए हम उत्तरदायी नहीं होंगे।',
      'disclaimerContactBody':
          'इस अस्वीकरण के बारे में आपके कोई प्रश्न हों तो हमसे संपर्क करें:\n\nEmail: legal@apsdreamhome.com\nPhone: +91 92771 21112\nAddress: APS Dream Home, Gorakhpur, Uttar Pradesh',
      // Cancellation policy page
      'cancellationTitle': 'रद्दीकरण नीति',
      'cancellationHeaderSubtitle': 'अपने अधिकार और रिफंड की पात्रता समझें।',
      'cancellationPolicyTitle': 'बुकिंग रद्दीकरण नीति',
      'cancellationPolicyBody':
          'यह रद्दीकरण नीति APS Dream Home प्लेटफ़ॉर्म से की गई सभी प्रॉपर्टी और प्लॉट बुकिंग पर लागू है। बुकिंग करके आप नीचे दी गई शर्तों से सहमत होते हैं। विशिष्ट बुकिंग समझौतों में अतिरिक्त या संशोधित रद्दीकरण शर्तें हो सकती हैं जो इस सामान्य नीति पर प्राथमिकता रखती हैं।',
      'cancellationCustomerTitle': 'ग्राहक द्वारा रद्दीकरण',
      'cancellationCustomerBody':
          'आप कभी भी हमारे प्लेटफ़ॉर्म से लिखित रद्दीकरण अनुरोध भेजकर या हमारी कस्टमर सहायता से संपर्क करके अपनी बुकिंग रद्द कर सकते हैं। रिफंड राशि रद्दीकरण के समय, बुकिंग तिथि के सापेक्ष और प्रॉपर्टी के प्रकार पर निर्भर करती है:\n\n• प्लॉट बुकिंग: बुकिंग के 7 दिनों के भीतर रद्दीकरण - 90% रिफंड; 8-30 दिन - 75% रिफंड; 31-60 दिन - 50% रिफंड; 60 दिनों के बाद - 25% रिफंड (प्रशासनिक शुल्क कटौती के अधीन)।\n• प्रॉपर्टी बुकिंग: विशिष्ट बुकिंग समझौते और RERA दिशानिर्देशों के अनुसार।\n• सेवा बुकिंग: निर्धारित सेवा से 24 घंटे पहले तक रद्द करने पर पूरा रिफंड।',
      'cancellationCompanyTitle': 'APS Dream Home द्वारा रद्दीकरण',
      'cancellationCompanyBody':
          'हम निम्नलिखित परिस्थितियों में कोई भी बुकिंग रद्द करने का अधिकार सुरक्षित रखते हैं:\n\n• निर्धारित समय में भुगतान पूरा न करना।\n• धोखाधड़ी वाली जानकारी या गलत प्रतिनिधित्व का पता चलना।\n• लेन-देन रोकने वाली कानूनी या नियामक बाधाएँ।\n• अपरिहार्य घटनाएँ (प्राकृतिक आपदा, सरकारी आदेश आदि)।\n• डेवलपर द्वारा प्रोजेक्ट रद्द होना या नियामक अनुपालन न होना।\n\nऐसे मामलों में, भुगतान की गई सभी राशि का पूरा रिफंड 30 कार्य दिनों के भीतर किया जाएगा।',
      'cancellationRefundTitle': 'रिफंड प्रक्रिया',
      'cancellationRefundBody':
          'रद्दीकरण स्वीकृति की तारीख से 15-30 कार्य दिनों के भीतर मूल भुगतान विधि में रिफंड किया जाएगा। बैंक प्रक्रिया में 5-10 अतिरिक्त कार्य दिन लग सकते हैं। रिफंड राशि पर कटौती हो सकती है:\n\n• भुगतान गेटवे शुल्क (जैसा लागू हो)।\n• प्रशासनिक शुल्क (बुकिंग राशि का 2% तक)।\n• सरकारी अधिकारियों को पहले से भुगतान किए गए कोई भी वैधानिक शुल्क।\n• स्रोत पर काटा गया TDS (यदि लागू हो)।',
      'cancellationReraTitle': 'RERA अनुपालन',
      'cancellationReraBody':
          'RERA के अंतर्गत पंजीकृत प्रॉपर्टी के लिए, रद्दीकरण और रिफंड नीतियाँ रियल एस्टेट (विनियमन और विकास) अधिनियम, 2016 और संबंधित राज्य के RERA नियमों का पालन करेंगी। इस नीति और RERA प्रावधानों में किसी भी अंतर की स्थिति में RERA प्रावधान प्रभावी होंगे।',
      'cancellationNonRefundableTitle': 'गैर-वापसी योग्य घटक',
      'cancellationNonRefundableBody':
          'निम्नलिखित घटक आम तौर पर गैर-वापसी योग्य हैं:\n\n• सरकार को भुगतान किया गया स्टांप ड्यूटी और रजिस्ट्रेशन शुल्क।\n• बुकिंग राशि पर भुगतान किया गया GST/कर।\n• किए गए कानूनी दस्तावेज़ीकरण शुल्क।\n• साइट विज़िट और निरीक्षण शुल्क (यदि किया गया हो)।\n• निर्माणाधीन प्रॉपर्टी के लिए कस्टमाइज़ेशन या अपग्रेड शुल्क।',
      'cancellationProcessTitle': 'रद्दीकरण प्रक्रिया',
      'cancellationProcessBody':
          'रद्दीकरण शुरू करने के लिए:\n\n1. अपने खाते में लॉग इन करें और "My Bookings" पर जाएँ।\n2. जिस बुकिंग को रद्द करना है उसे चुनें और "Request Cancellation" पर क्लिक करें।\n3. रद्दीकरण का कारण भरें और सबमिट करें।\n4. हमारी टीम 3-5 कार्य दिनों में समीक्षा करके प्रक्रिया करेगी।\n5. आपको ईमेल और SMS द्वारा पुष्टि मिलेगी।\n\nवैकल्पिक रूप से, अपने बुकिंग संदर्भ नंबर के साथ cancellations@apsdreamhome.com पर ईमेल करें।',
      'cancellationDisputeTitle': 'विवाद समाधान',
      'cancellationDisputeBody':
          'रद्दीकरण या रिफंड से उत्पन्न कोई भी विवाद पहले आपसी चर्चा से हल करने का प्रयास किया जाएगा। हल न होने पर मामला मध्यस्थता और सुलह अधिनियम, 1996 के अंतर्गत मध्यस्थता को भेजा जाएगा, जिसकी मध्यस्थता का स्थान गोरखपुर, उत्तर प्रदेश होगा। मध्यस्थता की भाषा अंग्रेज़ी होगी।',
      'cancellationContactTitle': 'रद्दीकरण के लिए संपर्क',
      'cancellationContactBody':
          'रद्दीकरण से जुड़ी पूछताछ या सहायता के लिए:\n\nEmail: cancellations@apsdreamhome.com\nPhone: +91 92771 21112\nWhatsApp: +91 92771 21112\nOffice Hours: सोमवार-शनिवार, सुबह 10:00 - शाम 6:00',
      // Vastu page
      'vastuHeroTitle': 'खरीदारों के लिए Vastu की बुनियादी बातें',
      'vastuHeroSubtitle':
          'सामंजस्य, समृद्धि और सकारात्मक ऊर्जा — आधुनिक जीवन के लिए प्राचीन ज्ञान',
      'vastuConsultExpert': 'विशेषज्ञ से सलाह लें',
      'vastuViewColonies': 'कॉलोनियाँ देखें',
      'vastuWhyMatters': 'Vastu क्यों महत्वपूर्ण है',
      'vastuIntroBody':
          'Vastu Shastra वास्तुकला का प्राचीन भारतीय विज्ञान है जो इमारतों को प्राकृतिक शक्तियों के साथ सामंजस्य में लाता है। खरीदार आम तौर पर ये चीज़ें देखते हैं:',
      'vastuPositiveEnergyTitle': 'सकारात्मक ऊर्जा',
      'vastuPositiveEnergyDesc': 'हर कमरे में बेहतरीन धूप और हवा',
      'vastuElementBalanceTitle': 'तत्वों का संतुलन',
      'vastuElementBalanceDesc':
          'पाँच तत्व (पृथ्वी, जल, अग्नि, वायु, आकाश) सामंजस्य में',
      'vastuProsperityTitle': 'समृद्धि',
      'vastuProsperityDesc': 'धन आकर्षित करने वाला लेआउट और स्थापना',
      'vastuWellBeingTitle': 'कल्याण',
      'vastuWellBeingDesc': 'स्वास्थ्य, खुशी और मन की शांति',
      'vastuCorePrinciples': 'Vastu के मूल सिद्धांत',
      'vastuCorePrinciplesSubtitle':
          'वे बुनियादी दिशानिर्देश जिनके बारे में खरीदार अक्सर पूछते हैं',
      'vastuPrincipleDirectionTitle': 'दिशा और अभिविन्यास',
      'vastuPrincipleDirectionDesc':
          'मुख्य प्रवेश द्वार, कमरे और रसोई दिशाओं के अनुरूप',
      'vastuPrincipleShapeTitle': 'प्लॉट का आकार और ढलान',
      'vastuPrincipleShapeDesc':
          'समृद्धि के लिए वर्गाकार/आयताकार प्लॉट और उत्तर-पूर्व से दक्षिण-पश्चिम ढलान',
      'vastuPrincipleElementsTitle': 'पाँच तत्वों का संतुलन',
      'vastuPrincipleElementsDesc':
          'पृथ्वी, जल, अग्नि, वायु, आकाश सही क्षेत्रों में',
      'vastuPrincipleKitchenTitle': 'रसोई दक्षिण-पूर्व (अग्नि) में',
      'vastuPrincipleKitchenDesc':
          'स्वास्थ्य और समृद्धि के लिए अग्नि तत्व की स्थापना',
      'vastuPrincipleBedroomTitle': 'मुख्य शयनकक्ष दक्षिण-पश्चिम में',
      'vastuPrincipleBedroomDesc':
          'स्थिरता, आरामदायक नींद और परिवार के मुखिया का अधिकार',
      'vastuPrincipleWaterTitle': 'जल उत्तर-पूर्व (ईशान) में',
      'vastuPrincipleWaterDesc':
          'उत्तर-पूर्व में भूमिगत टंकी, बोरवेल और जल निकासी',
      'vastuPrincipleToiletsTitle': 'शौचालय उत्तर-पश्चिम/दक्षिण-पूर्व में',
      'vastuPrincipleToiletsDesc':
          'उत्तर-पूर्व और दक्षिण-पश्चिम से बचें; उचित वेंटिलेशन और ढलान',
      'vastuPrincipleOpenSpaceTitle': 'खुला स्थान उत्तर-पूर्व में',
      'vastuPrincipleOpenSpaceDesc':
          'सकारात्मकता के लिए उत्तर-पूर्व में बगीचे, लॉन और जलाशय',
      'vastuColoniesTitle': 'Vastu और हमारी कॉलोनियाँ',
      'vastuColoniesEmptyBody':
          'हम अपनी कॉलोनियों के लिए Vastu प्रमाणपत्र प्रकाशित नहीं करते। किसी विशेष कॉलोनी या प्लॉट के बारे में हमारी टीम से पूछें, या सभी कॉलोनियाँ देखें और हर प्लॉट पर दिखाई गई दिशा जाँचें।',
      'vastuViewAllColonies': 'सभी कॉलोनियाँ देखें',
      'vastuCompliantColonies': 'Vastu-अनुरूप कॉलोनियाँ',
      'vastuCompliantNote':
          'हमारी टीम द्वारा Vastu-अनुरूप चिह्नित — बुकिंग से पहले किसी विशेष प्लॉट का विवरण हमसे पुष्टि कर लें।',
      'vastuVerified': 'Vastu सत्यापित',
      'vastuColonyFallback': 'कॉलोनी',
      'vastuConsultationTitle': 'Vastu परामर्श चाहिए?',
      'vastuConsultationBody':
          'किसी विशेष कॉलोनी या प्लॉट के बारे में अपने Vastu प्रश्नों के साथ हमारी टीम को कॉल करें या WhatsApp करें।',
      'vastuFaqsTitle': 'Vastu के सामान्य प्रश्न',
      'vastuFaqsSubtitle': 'Vastu अनुपालन के बारे में सामान्य प्रश्न',
      'vastuFaqNecessaryQ': 'क्या प्रॉपर्टी खरीदने के लिए Vastu ज़रूरी है?',
      'vastuFaqNecessaryA':
          'यह अनिवार्य नहीं है, पर Vastu अनुपालन आपके घर और जीवन में शांति, समृद्धि और सकारात्मक ऊर्जा लाता है। कई खरीदार दीर्घकालिक कल्याण के लिए Vastu-अनुरूप प्रॉपर्टी पसंद करते हैं।',
      'vastuFaqModifyQ':
          'क्या मौजूदा प्रॉपर्टी को Vastu के अनुसार बदला जा सकता है?',
      'vastuFaqModifyA':
          'हाँ, फर्नीचर की जगह, रंग, आईने की स्थिति और तत्व संतुलन जैसे सरल उपाय बड़े ढाँचागत बदलावों के बिना Vastu दोषों को ठीक कर सकते हैं।',
      'vastuFaqEntranceQ': 'मुख्य प्रवेश द्वार के लिए कौन-सी दिशा सबसे अच्छी है?',
      'vastuFaqEntranceA':
          'उत्तर, पूर्व या उत्तर-पूर्व मुख्य प्रवेश द्वार के लिए सबसे शुभ माने जाते हैं क्योंकि ये सकारात्मक ऊर्जा और धूप का स्वागत करते हैं।',
      'vastuFaqShapeQ': 'अगर मेरा प्लॉट पूरी तरह आयताकार नहीं है तो क्या?',
      'vastuFaqShapeA':
          'अनियमित प्लॉट को पिरामिड, आईने, पौधे और रंग-चिकित्सा जैसे Vastu उपायों से ठीक किया जा सकता है। हमारी टीम किसी विशेष प्लॉट के लिए विकल्पों पर चर्चा कर सकती है — बात करने के लिए हमें कॉल करें।',
      'vastuFaqColoniesQ': 'क्या आपकी सभी कॉलोनियाँ Vastu का पालन करती हैं?',
      'vastuFaqColoniesA':
          'हम अपनी कॉलोनियों के लिए Vastu प्रमाणपत्र प्रकाशित नहीं करते, इसलिए हम यह दावा नहीं कर सकते कि हर कॉलोनी Vastu का पालन करती है। हर प्लॉट के लिए दिशा और लेआउट विवरण दिखाया जाता है — बुकिंग से पहले किसी विशेष कॉलोनी या प्लॉट के बारे में हमारी टीम से पूछें।',
      // Buy / sell / rent / resell / services directory pages
      'buyPropertyTitle': 'प्रॉपर्टी खरीदें',
      'buyHeroTitle': 'अपना सपनों का घर खोजें',
      'buyHeroSubtitle': 'गोरखपुर, लखनऊ और पूर्वांचल में प्रॉपर्टी',
      'buyStepSearch': 'खोजें',
      'buyStepSearchDesc': 'जगह, बजट, साइज़ या टाइप से प्रॉपर्टी देखें',
      'buyStepVisit': 'विज़िट करें',
      'buyStepVisitDesc': 'पसंद आई प्रॉपर्टी की साइट विज़िट तय करें',
      'buyStepSelect': 'चुनें',
      'buyStepSelectDesc': 'अपनी पसंद की प्रॉपर्टी चुनें और ऑनलाइन बुक करें',
      'buyStepOwn': 'अपना बनाएँ',
      'buyStepOwnDesc': 'रजिस्ट्री पूरी करें और प्रॉपर्टी के कागज़ात पाएँ',
      'buyWhyUsTitle': 'हमसे क्यों खरीदें',
      'buyFeatureDocsTitle': 'दस्तावेज़-सत्यापित प्रॉपर्टी',
      'buyFeatureDocsDesc': 'हर बुकिंग से पहले ज़मीन की चेन के दस्तावेज़ जाँचे जाते हैं',
      'buyFeaturePricingTitle': 'पारदर्शी कीमत',
      'buyFeaturePricingDesc': 'कोई छिपा शुल्क नहीं। जो दिखे, वही चुकाएँ',
      'buyFeatureLegalTitle': 'कानूनी सहायता',
      'buyFeatureLegalDesc': 'रजिस्ट्री और दस्तावेज़ों के लिए पूरी कानूनी सहायता',
      'buyFeatureLoanTitle': 'होम लोन सहायता',
      'buyFeatureLoanDesc': 'पार्टनर बैंकों के साथ आसान फाइनेंसिंग विकल्प',
      'buyStartSearch': 'अपनी खोज शुरू करें',
      'sellPropertyTitle': 'प्रॉपर्टी बेचें',
      'sellHeroTitle': 'अपनी प्रॉपर्टी जल्दी बेचें',
      'sellHeroSubtitle': 'अपनी प्रॉपर्टी लिस्ट करें और गंभीर खरीदारों से जुड़ें',
      'sellListProperty': 'अपनी प्रॉपर्टी लिस्ट करें',
      'sellWhyUsTitle': 'हमसे क्यों बेचें',
      'sellBenefitFreeTitle': 'मुफ़्त लिस्टिंग',
      'sellBenefitFreeDesc':
          'बिना किसी छिपे शुल्क के अपनी प्रॉपर्टी मुफ़्त लिस्ट करें',
      'sellBenefitReachTitle': 'सबसे ज़्यादा पहुँच',
      'sellBenefitReachDesc': 'हज़ारों खरीदारों तक अपनी प्रॉपर्टी दिखाएँ',
      'sellBenefitSupportTitle': 'एक्सपर्ट सहायता',
      'sellBenefitSupportDesc': 'आपकी लिस्टिंग के लिए समर्पित रिलेशनशिप मैनेजर',
      'sellBenefitQuickTitle': 'तेज़ बिक्री',
      'sellBenefitQuickDesc': 'हमारे प्लेटफ़ॉर्म से औसत बिक्री समय 40% कम',
      'sellProcessTitle': 'बिक्री की प्रक्रिया',
      'sellStepListTitle': 'प्रॉपर्टी लिस्ट करें',
      'sellStepListDesc': 'विवरण, फ़ोटो अपलोड करें और कीमत तय करें',
      'sellStepVerifyTitle': 'सत्यापित हों',
      'sellStepVerifyDesc': 'हमारी टीम आपकी प्रॉपर्टी के दस्तावेज़ सत्यापित करती है',
      'sellStepBuyersTitle': 'खरीदारों से जुड़ें',
      'sellStepBuyersDesc': 'इच्छुक खरीदार सीधे आपसे संपर्क करते हैं',
      'sellStepCloseTitle': 'डील पूरी करें',
      'sellStepCloseDesc': 'हमारी कानूनी सहायता से बिक्री पूरी करें',
      'sellStartSelling': 'बेचना शुरू करें',
      'rentTitle': 'किराया और किरायेदार',
      'rentRefreshListings': 'लिस्टिंग रीफ़्रेश करें',
      'rentPostCta': 'मकान पोस्ट करें',
      'rentHeaderTitle': 'गोरखपुर की सत्यापित रेंटल',
      'rentZeroBrokerage': '0% ब्रोकरेज',
      'rentSearchHint': 'कॉलोनी, रोड या फ्लैट के नाम से खोजें...',
      'rentVoiceTooltip': 'बोलकर खोजें (हिंदी वॉइस सर्च)',
      'rentEmptyTitle': 'आपकी शर्तों से मेल खाता कोई किराये का घर नहीं',
      'rentEmptyHint': 'इस जगह पर पोस्ट करने वाले पहले मकान मालिक बनें!',
      'rentPostHome': 'किराये का घर पोस्ट करें',
      'rentPerMonth': '{r} / माह',
      'rentStandardArea': 'स्टैंडर्ड एरिया',
      'rentPropertyFallback': 'किराये की प्रॉपर्टी',
      'rentLocationFallback': 'गोरखपुर, उत्तर प्रदेश',
      'rentCallOwner': 'मालिक को कॉल करें',
      'rentPostSheetTitle': 'किराये का घर पोस्ट करें',
      'rentPostSheetSubtitle':
          'मुफ़्त 2 मिनट की लिस्टिंग। सीधे किरायेदारों से जुड़ें।',
      'rentFieldTitleLabel': 'प्रॉपर्टी / बिल्डिंग का नाम *',
      'rentFieldTitleHint': 'जैसे: 2 BHK ग्राउंड फ्लोर का मकान',
      'rentFieldPhoneLabel': 'मालिक का फ़ोन नंबर *',
      'rentFieldPhoneHint': '10 अंकों का मोबाइल',
      'rentFieldRentLabel': 'मासिक किराया (₹) *',
      'rentFieldLocationLabel': 'गोरखपुर में लोकेशन / लैंडमार्क *',
      'rentFieldLocationHint': 'जैसे: तारामंडल, नौहर झील के पास',
      'rentFieldTypeLabel': 'टाइप',
      'rentFieldFeaturesLabel': 'मुख्य सुविधाएँ / शर्तें',
      'rentFieldFeaturesHint':
          'जैसे: सिर्फ़ परिवार के लिए, 24 घंटे पानी, पार्किंग शामिल',
      'rentPublishCta': 'किराये की लिस्टिंग पोस्ट करें',
      'rentValidationFields':
          'कृपया प्रॉपर्टी का नाम, 10 अंकों का फ़ोन और किराया भरें।',
      'rentValidationRent': 'कृपया सही मासिक किराया राशि भरें।',
      'rentSubmitted':
          'लिस्टिंग सबमिट हो गई! हमारी टीम इसे लाइव करने से पहले जाँचेगी।',
      'rentNotSaved': 'लिस्टिंग सेव नहीं हुई। कृपया दोबारा कोशिश करें।',
      'rentPublishFailed': 'लिस्टिंग पब्लिश नहीं हो सकी: {e}',
      'resellTitle': 'रीसेल प्रॉपर्टी',
      'resellRefreshTooltip': 'प्रॉपर्टी रीफ़्रेश करें',
      'resellLoadFailed': 'प्रॉपर्टी लोड नहीं हो सकीं',
      'resellLoadError': 'प्रॉपर्टी लोड करने में गड़बड़ी: {e}',
      'resellEmptyTitle': 'अभी कोई रीसेल प्रॉपर्टी नहीं',
      'resellEmptyHint': 'अपनी प्रॉपर्टी रीसेल के लिए लिस्ट करने वाले पहले बनें!',
      'resellFeaturedBadge': 'फ़ीचर्ड',
      'areaSqft': '{a} वर्गफुट',
      'svcSubtitle': 'अपने आस-पास सत्यापित रियल एस्टेट पेशेवर और सेवाएँ खोजें',
      'svcSearchHint': 'एजेंट, वकील, डिज़ाइनर, ठेकेदार खोजें...',
      'svcCategoriesTitle': 'श्रेणियाँ ({n})',
      'svcFeaturedProviders': 'फ़ीचर्ड सर्विस प्रोवाइडर',
      'svcJobsTitle': 'रियल एस्टेट में नौकरियाँ',
      'svcNoCategories': 'अभी कोई श्रेणी उपलब्ध नहीं',
      'svcProvidersCount': '{n} प्रोवाइडर',
      'svcProviderSingular': '1 प्रोवाइडर',
      'svcNoReviewsYet': 'अभी कोई समीक्षा नहीं',
      'svcNoFeatured': 'अभी कोई फ़ीचर्ड प्रोवाइडर नहीं',
      'svcReviewCount': '⭐ {r} ({n} रिव्यू)',
      'svcNoJobs': 'अभी कोई नौकरी उपलब्ध नहीं',
      'svcViewAllJobsSnack': 'सभी नौकरियाँ हमारे करियर पेज पर देखें',
      'svcViewAllJobs': 'सभी नौकरियाँ देखें',
      'svcListServiceTitle': 'अपनी सेवा लिस्ट करें',
      'svcListServiceSubtitle': 'हज़ारों प्रॉपर्टी खोजने वालों तक पहुँचें',
      'svcListNow': 'अभी लिस्ट करें',
      'svcListBusinessSnack': '9277121112 पर संपर्क करके अपना बिज़नेस लिस्ट करें',
      'svcNegotiable': 'बातचीत पर',
      'svcUpToSalary': '₹{v}K/माह तक',
      'pubVerifyTitle': 'दस्तावेज़ सत्यापन',
      'pubVerifyServiceError':
          'सत्यापन सेवा में गड़बड़ी ({code})। फिर कोशिश करें।',
      'pubVerifyUnreachable':
          'सत्यापन सेवा तक नहीं पहुँच सके। अपना इंटरनेट कनेक्शन जाँचें।',
      'pubVerifyReference': 'संदर्भ',
      'pubVerifyDocumentVerified':
          'दस्तावेज़ सत्यापित',
      'pubVerifyTypeVerified': '{label} सत्यापित',
      'pubVerifyAuthentic':
          'APS Dream Home — प्रामाणिक दस्तावेज़',
      'pubVerifyReferenceId': 'संदर्भ आईडी: {ref}',
      'pubVerifyNotVerified': 'सत्यापित नहीं',
      'pubVerifyNotFound':
          'यह दस्तावेज़ APS Dream Home के रिकॉर्ड में नहीं मिला।',
      'pubVerifyRef': 'संदर्भ: {ref}',
      'pubVerifyGenuineHint':
          'अगर यह असली है, तो अपने APS Dream Home एसोसिएट या ऑफ़िस से संपर्क करें।',
      'pubVerifyServiceUnavailable':
          'सेवा उपलब्ध नहीं',
      'qrScanTitle': 'QR कोड स्कैन करें',
      'qrTorch': 'टॉर्च',
      'qrSwitchCamera': 'कैमरा बदलें',
      'qrPointCamera':
          'कैमरा APS प्रॉपर्टी या रेफ़रल QR कोड पर रखें',
      'qrCameraPermission':
          'QR कोड स्कैन करने के लिए कैमरा अनुमति ज़रूरी है। डिवाइस सेटिंग्स में कैमरा एक्सेस की अनुमति दें, फिर कोशिश करें।',
      'qrCameraStartError':
          'कैमरा शुरू नहीं हो सका ({error})। फिर कोशिश करें।',
      'qrTryAgain': 'फिर कोशिश करें',
      'qrReferralTitle': 'रेफ़रल कोड',
      'qrReferralBody':
          'इस QR कोड में रेफ़रल कोड है। रजिस्ट्रेशन पेज इसे अपने आप नहीं भरता — कोड कॉपी करें और रजिस्ट्रेशन के समय डालें।',
      'qrCopyCode': 'कोड कॉपी करें',
      'qrOpenRegistration': 'रजिस्ट्रेशन खोलें',
      'qrScannedCode': 'स्कैन किया गया कोड',
      'qrExternalLink':
          'यह बाहरी लिंक है। इसे अपने आप नहीं खोला गया — खुद खोलने के लिए इसे कॉपी करें।',
      'qrOpenAsProperty':
          'प्रॉपर्टी के रूप में खोलें',
      'waTemplatesTitle': 'WhatsApp टेम्पलेट',
      'waTemplatesSubtitle':
          'ऑटोमेटेड संचार के लिए पहले से स्वीकृत मैसेज टेम्पलेट',
      'waTemplateFallback': 'टेम्पलेट',
      'waUsesCount': '{n} बार इस्तेमाल',
      'waPreview': 'प्रीव्यू',
      'waNoTemplates':
          'कोई WhatsApp टेम्पलेट नहीं',
      'waApprovedWillAppear':
          'स्वीकृत टेम्पलेट यहाँ दिखेंगे',
      'waApprovedBadge': 'स्वीकृत',
      'waVariablesUsed':
          'इस्तेमाल किए गए वेरिएबल',
      'waNoBodyToCopy':
          'इस टेम्पलेट में कॉपी करने के लिए कोई मैसेज नहीं है',
      'waTemplateCopied':
          'टेम्पलेट क्लिपबोर्ड पर कॉपी हो गया',
      'legalServicesTitle': 'कानूनी सेवाएँ',
      'legalServicesSubtitle':
          'आपकी सभी प्रॉपर्टी ज़रूरतों के लिए विशेषज्ञ कानूनी सहायता',
      'legalDueDiligenceTitle':
          'प्रॉपर्टी ड्यू डिलिजेंस',
      'legalDueDiligenceDesc':
          'खरीद से पहले प्रॉपर्टी टाइटल, स्वामित्व इतिहास, भार और नियामक अनुपालन की संपूर्ण कानूनी जाँच।',
      'legalSaleDeedTitle':
          'सेल डीड ड्राफ़्टिंग और रजिस्ट्रेशन',
      'legalSaleDeedDesc':
          'स्टांप ड्यूटी गणना के साथ सेल डीड, कन्वेयंस डीड और ट्रांसफर दस्तावेज़ों की पूरी ड्राफ़्टिंग, समीक्षा और रजिस्ट्रेशन।',
      'legalReraComplianceTitle':
          'RERA अनुपालन और फाइलिंग',
      'legalReraComplianceDesc':
          'RERA के तहत प्रोजेक्ट रजिस्ट्रेशन, तिमाही अनुपालन फाइलिंग और RERA अधिकारियों के समक्ष विवाद निपटान में प्रतिनिधित्व।',
      'legalMutationTitle':
          'प्रॉपर्टी म्यूटेशन और ट्रांसफर',
      'legalMutationDesc':
          'प्रॉपर्टी रिकॉर्ड के म्यूटेशन, राजस्व रिकॉर्ड में स्वामित्व हस्तांतरण और नगर निगम रिकॉर्ड अपडेट के लिए कानूनी सहायता।',
      'legalLeaseTitle':
          'लीज़ और किरायानामा समझौते',
      'legalLeaseDesc':
          'आवासीय और व्यावसायिक लीज़ समझौतों, लीव और लाइसेंस समझौतों तथा किराया समीक्षा क्लॉज़ की ड्राफ़्टिंग और रजिस्ट्रेशन।',
      'legalHomeLoanTitle': 'होम लोन दस्तावेज़',
      'legalHomeLoanDesc':
          'होम लोन के लिए कानूनी सत्यापन, मॉर्गेज डीड तैयारी और आसान लोन वितरण के लिए बैंकों के साथ समन्वय।',
      'legalDisputeTitle':
          'प्रॉपर्टी विवाद समाधान',
      'legalDisputeDesc':
          'टाइटल विवाद, सीमा विवाद, बेदखली कार्यवाही और बँटवारा मुकदमों सहित प्रॉपर्टी विवादों में कानूनी प्रतिनिधित्व।',
      'legalBuilderBuyerTitle':
          'बिल्डर-खरीदार समझौते',
      'legalBuilderBuyerDesc':
          'खरीदार संरक्षण क्लॉज़ के साथ बिल्डर-खरीदार समझौतों, अलॉटमेंट लेटर और कब्ज़ा प्रमाणपत्रों की समीक्षा और बातचीत।',
      'legalEStampingTitle':
          'ई-स्टांपिंग और ई-रजिस्ट्रेशन',
      'legalEStampingDesc':
          'तेज़, कागज़-रहित प्रॉपर्टी लेन-देन के लिए सरकारी पोर्टलों से डिजिटल स्टांपिंग और ऑनलाइन रजिस्ट्रेशन सेवाएँ।',
      'legalNoticesTitle':
          'कानूनी नोटिस और दस्तावेज़',
      'legalNoticesDesc':
          'कब्ज़ा, बेदखली, अनुबंध भंग और अन्य प्रॉपर्टी-संबंधी मामलों के लिए कानूनी नोटिस तैयार करना और भेजना।',
      'settingsTitle': 'सेटिंग्स',
      'settingsGuest': 'अतिथि',
      'settingsAccount': 'अकाउंट',
      'settingsChangePassword': 'पासवर्ड बदलें',
      'settingsChangePasswordHint':
          'अपने अकाउंट का पासवर्ड अपडेट करें',
      'settingsPushHint':
          'इस डिवाइस पर पुश अलर्ट पाएँ',
      'settingsEmailNotifications': 'ईमेल सूचनाएँ',
      'settingsEmailHint': 'ईमेल पर अपडेट पाएँ',
      'settingsSmsNotifications': 'SMS सूचनाएँ',
      'settingsSmsHint': 'SMS पर अलर्ट पाएँ',
      'settingsPerType':
          'प्रकार-वार प्राथमिकताएँ',
      'settingsPerTypeHint':
          'हर अलर्ट प्रकार (बुकिंग, रसीद, रजिस्ट्री…) के लिए चैनल बदलें',
      'settingsAppearance': 'दिखावट',
      'settingsLanguage': 'भाषा',
      'settingsLanguageSubtitle':
          '{lang} — इंटरफ़ेस भाषा',
      'settingsDarkMode': 'डार्क मोड',
      'settingsDarkModeHint':
          'जल्द आ रहा है — अभी केवल लाइट थीम',
      'settingsLanguageNotTranslated':
          'यह भाषा अभी अनुवादित नहीं है। हिंदी (चरण 1) और अंग्रेज़ी उपलब्ध हैं।',
      'settingsLabelSoon': '{label} · जल्द',
      'settingsPrivacySecurity':
          'गोपनीयता और सुरक्षा',
      'settingsTwoFactorSubtitle':
          'वेब पोर्टल से सेट करें (My Account → Two-Factor)',
      'settingsTwoFactorSnack':
          'दो-चरणीय प्रमाणीकरण वेब पोर्टल से सेट किया जा सकता है (My Account → Two-Factor)। मोबाइल पर सेटअप अभी समर्थित नहीं है।',
      'settingsBiometricLogin':
          'बायोमेट्रिक लॉगिन',
      'settingsBiometricHint':
          'फ़िंगरप्रिंट या चेहरे से साइन-इन अनलॉक करें',
      'settingsBiometricRememberFirst':
          'पहले Remember me के साथ एक बार साइन इन करें — बायोमेट्रिक अनलॉक के लिए सेव किए गए क्रेडेंशियल ज़रूरी हैं।',
      'settingsAppLock': 'ऐप लॉक',
      'settingsAppLockHint':
          'ऐप खुलने पर फ़िंगरप्रिंट, चेहरा या डिवाइस PIN माँगें',
      'settingsNoBiometricPin':
          'इस डिवाइस पर कोई बायोमेट्रिक या डिवाइस PIN सेट नहीं है।',
      'settingsClearCache': 'कैश साफ़ करें',
      'settingsClearCacheHint':
          'स्टोरेज जगह खाली करें',
      'settingsClearCacheConfirm':
          'इससे सारा कैश डेटा साफ़ हो जाएगा। जारी रखें?',
      'settingsCacheCleared':
          'कैश सफलतापूर्वक साफ़ हो गया',
      'settingsClearNotifHistory':
          'सूचना इतिहास साफ़ करें',
      'settingsClearNotifHint':
          'इस डिवाइस से सेव की गई पुश सूचनाएँ हटाता है',
      'settingsClearNotifConfirm':
          'इस डिवाइस से सेव की गई पुश सूचनाएँ हटाता है। सर्वर की सूचनाएँ आपके अकाउंट में रहेंगी। जारी रखें?',
      'settingsNotifHistoryCleared':
          'सूचना इतिहास साफ़ हो गया',
      'settingsRetryUploads':
          'बाकी अपलोड फिर कोशिश करें',
      'settingsRetryUploadsHint':
          'ऑफ़लाइन फ़ॉर्म जो सिंक होने बाकी हैं',
      'settingsRetryUploadsResult':
          '{n} असफल आइटम फिर कतार में · {msg}',
      'settingsPrivacyConsent':
          'गोपनीयता और सहमति (DPDP)',
      'settingsMarketingMessages':
          'मार्केटिंग संदेश',
      'settingsMarketingHint':
          'WhatsApp, SMS या ईमेल पर ऑफ़र और अपडेट',
      'settingsMarketingGranted':
          'मार्केटिंग सहमति दी गई',
      'settingsMarketingWithdrawn':
          'मार्केटिंग सहमति वापस ली गई',
      'settingsConsentSaveFailed':
          'सहमति सेव नहीं हो सकी। फिर कोशिश करें।',
      'settingsDownloadData':
          'मेरा डेटा डाउनलोड करें',
      'settingsDownloadDataHint':
          'आपकी प्रोफ़ाइल, बुकिंग और सहमति इतिहास का JSON एक्सपोर्ट',
      'settingsExportSubject': 'मेरा APS Dream Home डेटा',
      'settingsExportFailed':
          'आपका डेटा एक्सपोर्ट नहीं हो सका। फिर कोशिश करें।',
      'settingsRequestDeletion':
          'अकाउंट हटाने का अनुरोध करें',
      'settingsRequestDeletionConfirm':
          '30 दिन की अवधि के बाद आपका डेटा अनाम कर दिया जाएगा। इस अवधि में आप कभी भी अनुरोध रद्द कर सकते हैं। जारी रखें?',
      'settingsRequestAction': 'अनुरोध करें',
      'settingsRequestRecorded':
          'अनुरोध दर्ज हो गया',
      'settingsRequestFailed':
          'अनुरोध दर्ज नहीं हो सका। फिर कोशिश करें।',
      'settingsCancelDeletionFailed':
          'अनुरोध रद्द नहीं हो सका। फिर कोशिश करें।',
      'settingsDeletionGrace':
          '30 दिन की अवधि, रद्द करने योग्य',
      'settingsCancelDeletion':
          'हटाने का अनुरोध रद्द करें',
      'settingsDeletionScheduledFor':
          '{d} के लिए निर्धारित',
      'settingsDeletionUnderReview':
          'हमारी टीम समीक्षा कर रही है',
      'settingsDeleteAccount': 'अकाउंट हटाएँ',
      'settingsDeleteAccountHint':
          'अपना अकाउंट और डेटा हमेशा के लिए हटाएँ',
      'settingsDeleteAccountExplain':
          'इससे आपका अकाउंट निष्क्रिय हो जाएगा और नाम व ईमेल अनाम कर दिए जाएँगे। वित्तीय और KYC रिकॉर्ड कानून के अनुसार रखे जाते हैं। इसे वापस नहीं किया जा सकता।',
      'settingsCurrentPassword': 'मौजूदा पासवर्ड',
      'settingsTypeDeleteConfirm':
          'पुष्टि के लिए DELETE लिखें',
      'settingsPasswordRequired':
          'पासवर्ड ज़रूरी है',
      'settingsDeleteFailed':
          'अकाउंट नहीं हट सका। पासवर्ड जाँचें और फिर कोशिश करें।',
      'settingsContactUsAt':
          'हमसे +91 {p} पर संपर्क करें',
      'settingsReportBug': 'बग की रिपोर्ट करें',
      'settingsReportBugHint':
          'हमें विस्तृत रिपोर्ट भेजें',
      'settingsAppVersion': 'ऐप संस्करण',
      'settingsCompanyTagline':
          'रियल एस्टेट और कॉलोनी विकास',
      'settingsHeadOfficeCity':
          'गोरखपुर, उत्तर प्रदेश',
      'settingsDangerZone': 'जोखिम क्षेत्र',
      'settingsSaveNotifServerFailed':
          'सर्वर पर सूचना सेटिंग्स सेव नहीं हो सकीं',
      'settingsSaveNotifLocalOnly':
          'सूचना सेटिंग्स केवल इस डिवाइस पर सेव हुईं (सर्वर उपलब्ध नहीं)',
      'settingsBugReportSubject': 'बग रिपोर्ट - APS Dream Home ऐप',

      // Tools - shared
      'propertyDetailsLabel': 'प्रॉपर्टी विवरण',

      // Tools - Capital Gains calculator
      'cgTitle': 'कैपिटल गेन्स कैल्कुलेटर',
      'cgHeaderTitle': 'कैपिटल गेन्स टैक्स',
      'cgHeaderSubtitle': 'प्रॉपर्टी बेचने के मुनाफ़े पर टैक्स का अनुमान लगाएँ',
      'cgEnterPrices': 'बिक्री और खरीद कीमत दर्ज करें',
      'cgHoldingPeriod': 'होल्डिंग अवधि',
      'cgShortTerm': 'शॉर्ट-टर्म',
      'cgLongTerm': 'लॉन्ग-टर्म',
      'cgShortTermHint': '24 महीने या कम रखा: स्लैब दर पर टैक्स (30% तक)',
      'cgLongTermHint':
          '24 महीने से ज़्यादा रखा: इंडेक्सेशन के साथ 20% या बिना 12.5%',
      'cgIndexation': 'इंडेक्सेशन',
      'cgWithIndexation': 'इंडेक्सेशन के साथ',
      'cgWithoutIndexation': 'इंडेक्सेशन के बिना',
      'cgWithShort': 'साथ',
      'cgWithoutShort': 'बिना',
      'cgIndexationHint':
          'इंडेक्सेशन के साथ = 20% टैक्स। बिना = 12.5% फ्लैट।',
      'cgSalePriceLabel': 'बिक्री कीमत (₹)',
      'cgPurchasePriceLabel': 'खरीद कीमत (₹)',
      'cgImprovementCostLabel': 'सुधार लागत (₹)',
      'cgPurchaseYear': 'खरीद वर्ष',
      'cgSaleYear': 'बिक्री वर्ष',
      'cgCalculateTax': 'टैक्स की गणना करें',
      'cgTaxSummary': 'टैक्स सारांश',
      'cgCapitalGain': 'कैपिटल गेन',
      'cgTaxLiability': 'टैक्स देयता',
      'cgEffectiveRate': 'प्रभावी दर',
      'cgNetProceeds': 'शुद्ध प्राप्ति',
      'cgShareText':
          'कैपिटल गेन्स टैक्स गणना\nहोल्डिंग अवधि: {hp}\nकैपिटल गेन: ₹{gain}\nटैक्स देयता: ₹{tax}\nशुद्ध प्राप्ति: ₹{net}',

      // Tools - EMI calculator
      'emiCalcTitle': 'EMI कैल्कुलेटर',
      'emiCalcHeaderTitle': 'प्लॉट EMI कैल्कुलेटर',
      'emiCalcHeaderSubtitle':
          'टॉप बैंकों के साथ प्लॉट खरीद की मासिक EMI निकालें',
      'emiCalcSelectBank': 'बैंक चुनें',
      'emiCalcCustom': 'कस्टम',
      'emiCalcRatesDisclaimer':
          'दरें सिर्फ़ अनुमान के लिए हैं — आवेदन से पहले बैंक से मौजूदा दर की पुष्टि करें।',
      'emiCalcPlotPrice': 'प्लॉट कीमत ({s})',
      'emiCalcDownPayment': 'डाउन पेमेंट ({s})',
      'emiCalcMinDownPayment': 'कम से कम 20% सुझाया जाता है',
      'emiCalcInterestRate': 'ब्याज दर (%)',
      'emiCalcLoanAmount': 'लोन राशि:',
      'emiCalcLoanTenure': 'लोन अवधि',
      'emiCalcTenureYears': '{n} वर्ष',
      'emiCalcMonthlyEmi': 'मासिक EMI',
      'emiCalcPerMonth': 'प्रति माह',
      'emiCalcPrincipal': 'मूलधन',
      'emiCalcInterest': 'ब्याज',
      'emiCalcTotalPayment': 'कुल भुगतान',
      'emiCalcViewAmortization': 'अमोर्टाइज़ेशन शेड्यूल देखें',
      'emiCalcCompareBanks': 'बैंकों की तुलना करें',
      'emiCalcPerAnnum': '{r}% प्रति वर्ष',
      'emiCalcPerMonthAmount': '{amt}/माह',
      'emiCalcApplyHomeLoan': 'होम लोन के लिए आवेदन करें',
      'emiCalcBankLine': 'बैंक: {bank}',
      'emiCalcLoanAmountLine': 'लोन राशि: {amt}',
      'emiCalcEmiLine': 'EMI: {amt}/माह',
      'emiCalcTenureLine': 'अवधि: {n} वर्ष',
      'emiCalcDocumentsNeeded':
          'ज़रूरी दस्तावेज़: आधार, PAN, आय प्रमाण, बैंक स्टेटमेंट',
      'emiCalcSubmitApplication': 'आवेदन जमा करें',
      'emiCalcApplicationSubmitted':
          'लोन आवेदन जमा हो गया! हम जल्द संपर्क करेंगे।',
      'emiCalcAmortizationTitle': 'अमोर्टाइज़ेशन शेड्यूल (पहले 12 महीने)',
      'emiCalcMonth': 'महीना',
      'emiCalcEmi': 'EMI',
      'emiCalcBalance': 'बैलेंस',

      // Tools - GST calculator
      'gstCalcTitle': 'GST कैल्कुलेटर',
      'gstCalcHeaderSubtitle': 'प्रॉपर्टी लेन-देन पर GST की गणना करें',
      'gstCalcEnterValue': 'प्रॉपर्टी की कीमत दर्ज करें',
      'gstCalcPropertyValue': 'प्रॉपर्टी कीमत',
      'gstCalcPropertyValueLabel': 'प्रॉपर्टी कीमत (₹)',
      'gstCalcPropertyType': 'प्रॉपर्टी प्रकार',
      'gstCalcAffordable': 'किफ़ायती',
      'gstCalcUnderConstruction': 'निर्माणाधीन',
      'gstCalcCommercial': 'कमर्शियल',
      'gstCalcReadyToMove': 'रहने के लिए तैयार',
      'gstCalcItcOption': 'ITC विकल्प',
      'gstCalcWithItc': 'ITC के साथ',
      'gstCalcWithoutItc': 'ITC के बिना',
      'gstCalcAffordableInfo':
          'किफ़ायती आवास: 1% GST (ITC के साथ या बिना)',
      'gstCalcUnderConstructionInfo':
          'निर्माणाधीन: ITC के साथ 1%, ITC के बिना 5%',
      'gstCalcCommercialInfo': 'कमर्शियल प्रॉपर्टी: 12% GST',
      'gstCalcReadyToMoveInfo':
          'रहने के लिए तैयार: 0% GST (ITC लागू नहीं)',
      'gstCalcCalculate': 'GST की गणना करें',
      'gstCalcAmount': 'GST राशि',
      'gstCalcBaseValue': 'मूल कीमत',
      'gstCalcTotalWithGst': 'GST सहित कुल',
      'gstCalcShareText':
          'प्रॉपर्टी पर GST\nप्रॉपर्टी प्रकार: {type}\nGST दर: {rate}%\nGST राशि: ₹{amount}\nकुल: ₹{total}',

      // Tools - Plot converter
      'plotConvTitle': 'प्लॉट कन्वर्टर',
      'plotConvSubtitle': 'भारतीय और मीट्रिक भूमि माप इकाइयों में बदलें',
      'plotConvFrom': 'से',
      'plotConvTo': 'में',
      'plotConvSwap': 'इकाइयाँ बदलें',
      'plotConvEnterValue': 'मान दर्ज करें',
      'plotConvRegion': 'क्षेत्र',
      'plotConvRegionHint': 'कट्ठा और मरला के मान क्षेत्र के अनुसार बदलते हैं',
      'plotConvQuickReference': 'क्विक रेफ़रेंस',
      'plotUnitSquareFeet': 'वर्ग फुट',
      'plotUnitSquareMeter': 'वर्ग मीटर',
      'plotUnitSquareYard': 'वर्ग गज (गज)',
      'plotUnitBigha': 'बीघा',
      'plotUnitKatha': 'कट्ठा',
      'plotUnitDhur': 'धुर',
      'plotUnitDecimal': 'डेसिमल',
      'plotUnitMarla': 'मरला',
      'plotUnitAcre': 'एकड़',
      'plotUnitHectare': 'हेक्टेयर',
      'plotRegionUp': 'UP',
      'plotRegionBihar': 'बिहार',
      'plotRegionBengal': 'बंगाल',
      'plotRefBighaUpLabel': '1 बीघा (UP/बिहार)',
      'plotRefBighaUpValue': '27,225 वर्ग फुट',
      'plotRefKathaUpLabel': '1 कट्ठा (UP/गोरखपुर)',
      'plotRefKathaUpValue': '1,361.25 वर्ग फुट',
      'plotRefDhurLabel': '1 धुर (गोरखपुर)',
      'plotRefDhurValue': '68.06 वर्ग फुट',
      'plotRefDecimalLabel': '1 डेसिमल',
      'plotRefDecimalValue': '435.6 वर्ग फुट',
      'plotRefGajLabel': '1 गज (वर्ग गज)',
      'plotRefGajValue': '9 वर्ग फुट',
      'plotRefBighaLabel': '1 बीघा',
      'plotRefBighaValue': '20 कट्ठा = 400 धुर',
      'plotRefAcreLabel': '1 एकड़',
      'plotRefAcreValue': '43,560 वर्ग फुट (100 डेसिमल)',
      'plotRefHectareLabel': '1 हेक्टेयर',
      'plotRefHectareValue': '1,07,639 वर्ग फुट (2.47 एकड़)',
      'plotRefMarlaLabel': '1 मरला',
      'plotRefMarlaValue': '272.25 वर्ग फुट',

      // Tools - Rental yield calculator
      'rentalYieldTitle': 'रेंटल यील्ड कैल्कुलेटर',
      'rentalYieldHeader': 'रेंटल यील्ड',
      'rentalYieldSubtitle': 'किराए की प्रॉपर्टी पर ROI निकालें',
      'rentalYieldEnterValues': 'प्रॉपर्टी कीमत और मासिक किराया दर्ज करें',
      'rentalYieldPropertyValue': 'प्रॉपर्टी कीमत (₹)',
      'rentalYieldMonthlyRent': 'मासिक किराया (₹)',
      'rentalYieldExpenses': 'खर्च (किराए का %)',
      'rentalYieldAnnualMaintenance': 'सालाना मेंटेनेंस (₹)',
      'rentalYieldCalculate': 'यील्ड निकालें',
      'rentalYieldAnalysis': 'यील्ड विश्लेषण',
      'rentalYieldAnnualRent': 'सालाना किराया',
      'rentalYieldAnnualExpenses': 'सालाना खर्च',
      'rentalYieldNetIncome': 'शुद्ध आय',
      'rentalYieldGross': 'ग्रॉस यील्ड',
      'rentalYieldNet': 'नेट यील्ड',
      'rentalYieldRating': 'यील्ड रेटिंग',
      'rentalYieldExcellent': 'बेहतरीन यील्ड',
      'rentalYieldGood': 'अच्छी यील्ड',
      'rentalYieldBelowAverage': 'औसत से कम यील्ड',
      // Tools - Home loan eligibility
      'hleAppBarTitle': 'होम लोन पात्रता',
      'hleTitle': 'होम लोन पात्रता कैलकुलेटर',
      'hleSubtitle': 'जानें आपकी आय के आधार पर आपको कितना लोन मिल सकता है',
      'hleCheckEligibility': 'पात्रता जाँचें',
      'hleSelectBank': 'बैंक चुनें',
      'hleCustom': 'कस्टम',
      'hleMonthlyIncome': 'मासिक शुद्ध आय',
      'hlePerMonth': '/माह',
      'hleExistingEmi': 'मौजूदा ईएमआई (यदि कोई हो)',
      'hleInterestRate': 'ब्याज दर (% प्रतिवर्ष)',
      'hleLoanTenure': 'लोन अवधि',
      'hleYearsShort': '{n} साल',
      'hleMaxEligibility': 'अधिकतम लोन पात्रता',
      'hleMaxEmi': 'अधिकतम ईएमआई',
      'hleRate': 'दर',
      'hleIncludesExistingEmi': 'मौजूदा ईएमआई ₹{amt} शामिल है',
      'hleSuggestedLoan': 'सुझाई गई लोन राशि',
      'hleSuggestedEmi': 'ईएमआई: ₹{amt}/माह',
      'hleAffordabilityTitle': 'वास्तविकता विश्लेषण',
      'hleIncomeTowardEmi': 'आय का {n}% ईएमआई पर जाता है',
      'hleAdviceHigh': '\u26a0\ufe0f कम लोन राशि या लंबी अवधि पर विचार करें',
      'hleAdviceModerate': '\ud83d\udccb मध्यम — स्वीकार्य सीमा के भीतर',
      'hleAdviceHealthy': '\u2705 स्वस्थ — आपकी चुकौती क्षमता के भीतर आराम से',

      // Tools - Investment calculator
      'invCalcTitle': 'निवेश कैलकुलेटर',
      'invCalcHeader': 'निवेश कैलकुलेटर',
      'invCalcSubtitle': 'प्रॉपर्टी निवेश रिटर्न की गणना करें जिसमें ईएमआई, आरओआई, ब्रेक-इवेन विश्लेषण शामिल है',
      'invCalcPropertyPrice': 'प्रॉपर्टी कीमत (₹)',
      'invCalcDownPayment': 'डाउन पेमेंट',
      'invCalcLoanTerm': 'लोन अवधि',
      'invCalcYearsSuffix': ' साल',
      'invCalcInterestRate': 'ब्याज दर',
      'invCalcPerAnnumSuffix': '% प्रतिवर्ष',
      'invCalcExpectedRent': 'अपेक्षित मासिक किराया (₹)',
      'invCalcAppreciationRate': 'ग्रोथ रेट',
      'invCalcSummary': 'निवेश सारांश',
      'invCalcMonthlyEmi': 'मासिक ईएमआई',
      'invCalcDownPaymentLabel': 'डाउन पेमेंट',
      'invCalcLoanAmount': 'लोन राशि',
      'invCalcTotalInterest': 'कुल ब्याज',
      'invCalcTotalCost': 'कुल लागत',
      'invCalcRoiAnalysis': 'आरओआई विश्लेषण',
      'invCalc5YearRoi': '5-वर्ष आरओआई',
      'invCalc10YearRoi': '10-वर्ष आरओआई',
      'invCalcGrossYield': 'कुल उपज',
      'invCalcNetYield': 'शुद्ध उपज',
      'invCalcPropertyValue10Yr': '10 वर्ष में प्रॉपर्टी मूल्य',
      'invCalcAnnualRentIncome': 'वार्षिक किराया आय',
      'invCalcBreakEven': 'ब्रेक-इवेन विश्लेषण',
      'invCalcBreakEvenYears': '{n} वर्ष',
      'invCalcBreakEvenHint': 'किराये से डाउन पेमेंट वसूल करने में समय',
      'invCalcAddRentHint': 'ब्रेक-इवेन निकालने के लिए मासिक किराया जोड़ें',
      'invCalcNan': 'लागू नहीं',
      'invCalcMonthlyRent': 'मासिक किराया',
      'invCalcAnnualRent': 'वार्षिक किराया',

      // Tools - Property appreciation
      'propApprTitle': 'प्रॉपर्टी वैल्यू ग्रोथ',
      'propApprHeading': 'प्रॉपर्टी वैल्यू ग्रोथ कैलकुलेटर',
      'propApprSubtitle': 'भविष्य में आपकी प्रॉपर्टी कितनी बनेगी देखें',
      'propApprCurrentValue': 'वर्तमान मूल्य (₹)',
      'propApprRate': 'ग्रोथ रेट',
      'propApprYears': 'साल',
      'propApprYearsValue': '{n} साल',
      'propApprRentYield': 'किराया यील्ड % (वैकल्पिक)',
      'propApprFutureValue': 'भविष्य का मूल्य',
      'propApprTotalGain': 'कुल लाभ',
      'propApprRentIncomeTotal': 'कुल किराया आय',
      'propApprRentSummary': '{years} साल @ {rate}%',
      'propApprDisclaimer': 'भविष्य = वर्तमान × (1+rate)^years। केवल उदाहरण — आपके द्वारा सेट किए गए स्थिर दर पर मानता है; वास्तविक बाज़ार उतार-चढ़ाव अलग हो सकता है और पिछले रुझान भविष्य की गारंटी नहीं देते।',

      // Tools - Property tax
      'propTaxTitle': 'प्रॉपर्टी टैक्स कैलकुलेटर',
      'propTaxHeader': 'प्रॉपर्टी टैक्स',
      'propTaxSubtitle': 'क्षेत्र और स्थान के आधार पर वार्षिक प्रॉपर्टी टैक्स की गणना करें',
      'propTaxPropertyValue': 'प्रॉपर्टी मूल्य',
      'propTaxPropertyValueLabel': 'प्रॉपर्टी मूल्य (₹)',
      'propTaxBuiltUpArea': 'निर्मित क्षेत्र (वर्ग फुट)',
      'propTaxAreaLabel': 'वर्ग फुट में क्षेत्रफल',
      'propTaxAreaHint': 'निर्मित क्षेत्र',
      'propTaxState': 'राज्य',
      'propTaxPropertyType': 'प्रॉपर्टी का प्रकार',
      'propTaxCity': 'शहर',
      'propTaxZone': 'ज़ोन',
      'propTaxCalculateTax': 'टैक्स गणना करें',
      'propTaxAnnualPropertyTax': 'वार्षिक प्रॉपर्टी टैक्स',
      'propTaxRate': 'दर: ₹{rate}/वर्ग फुट | आधार: ₹{base}',
      'propTaxRebate': 'शीघ्र भुगतान छूट: -₹{amt}',
      'propTaxPenalty': 'देर से भुगतान जुर्माना: +₹{amt}',
      'propTaxEnterValue': 'प्रॉपर्टी मूल्य दर्ज करें',
      'propTaxEnterArea': 'वर्ग फुट में निर्मित क्षेत्रफल दर्ज करें',
      'propTaxCalcFailed': 'गणना असफल रही। कृपया पुनः प्रयास करें।',
      'propTaxConnectionError': 'अभी गणना नहीं हो सकी। कृपया अपना कनेक्शन जाँचें और पुनः प्रयास करें।',

      // Tools - Stamp duty
      'sdTitle': 'स्टैम्प ड्यूटी कैलकुलेटर',
      'sdHeader': 'स्टैम्प ड्यूटी कैलकुलेटर',
      'sdSubtitle': 'अपनी प्रॉपर्टी के लिए स्टैम्प ड्यूटी, पंजीकरण शुल्क और कुल लागत की गणना करें',
      'sdPropertyValue': 'प्रॉपर्टी मूल्य',
      'sdState': 'राज्य',
      'sdPropertyType': 'प्रॉपर्टी का प्रकार',
      'sdBuyerType': 'क्रेता प्रकार',
      'sdCalculate': 'गणना करें',
      'sdBreakdown': 'विवरण',
      'sdPropertyValueLine': 'प्रॉपर्टी मूल्य: ₹{amt}',
      'sdStampDutyLine': 'स्टैम्प ड्यूटी ({rate}%)',
      'sdRegistrationFeeLine': 'पंजीकरण शुल्क ({rate}%)',
      'sdSurcharge': 'अधिभार',
      'sdCess': 'उपकर',
      'sdTotalCost': 'कुल लागत',
      'sdShare': 'शेयर करें',
      'sdEnterValidValue': 'कृपया एक वैध प्रॉपर्टी मूल्य दर्ज करें',
      'sdCalcError': 'अभी गणना नहीं हो सकी। कृपया अपना कनेक्शन जाँचें और पुनः प्रयास करें।',
      'rvbTitle': 'रेंट बनाम खरीद',
      'rvbHeader': 'रेंट बनाम खरीद',
      'rvbSubtitle': 'आपके लिए कौन सा विकल्प बेहतर है?',
      'rvbFinancialDetails': 'वित्तीय विवरण',
      'rvbPropertyPrice': 'प्रॉपर्टी कीमत (₹)',
      'rvbMonthlyRent': 'मासिक किराया (₹)',
      'rvbDownPayment': 'डाउन पेमेंट (₹)',
      'rvbLoanInterestRate': 'लोन ब्याज दर (%)',
      'rvbMonthlyMaintenance': 'मासिक मेंटेनेंस (₹)',
      'rvbTenureYears': 'अवधि (वर्ष)',
      'rvbRentGrowth': 'किराया वृद्धि (% वार्षिक)',
      'rvbPropertyAppreciation': 'प्रॉपर्टी मूल्य वृद्धि (% वार्षिक)',
      'rvbCompare': 'तुलना करें',
      'rvbBuyingBetter': 'खरीदना बेहतर है',
      'rvbRentingBetter': 'किराए पर रहना बेहतर है',
      'rvbBuyingBetterDesc': '{n} वर्षों में खरीदने से अधिक संपत्ति बनती है',
      'rvbRentingBetterDesc': '{n} वर्षों में किराए पर रहना कम खर्चीला है',
      'rvbTotalRentPaid': 'कुल किराया भुगतान',
      'rvbFuturePropertyValue': 'प्रॉपर्टी का भविष्य मूल्य',
      'rvbTotalBuyingCost': 'खरीद की कुल लागत',
      'rvbNetWealthRent': 'शुद्ध संपत्ति (किराया)',
      'rvbNetWealthBuy': 'शुद्ध संपत्ति (खरीद)',
      'rvbEnterPriceRent': 'प्रॉपर्टी कीमत और मासिक किराया दर्ज करें',
      'rvbShareText': 'रेंट बनाम खरीद विश्लेषण\nअवधि: {years} वर्ष\nकुल किराया: ₹{rent}\nभविष्य मूल्य: ₹{future}\nखरीद शुद्ध संपत्ति: ₹{buy}\nकिराया शुद्ध संपत्ति: ₹{rentWealth}',
      'sipReTitle': 'SIP बनाम रियल एस्टेट',
      'sipReHeader': 'SIP बनाम रियल एस्टेट',
      'sipReSubtitle': 'समय के साथ निवेश रिटर्न की तुलना करें',
      'sipReInvestmentDetails': 'निवेश विवरण',
      'sipReMonthlySip': 'मासिक SIP राशि (₹)',
      'sipReLumpsum': 'प्रॉपर्टी के लिए एकमुश्त राशि (₹)',
      'sipReTenureYears': 'अवधि (वर्ष)',
      'sipReSipReturn': 'SIP रिटर्न (% वार्षिक)',
      'sipRePropertyAppreciation': 'प्रॉपर्टी मूल्य वृद्धि (% वार्षिक)',
      'sipReCompareReturns': 'रिटर्न तुलना करें',
      'sipReSipWins': 'SIP बेहतर है!',
      'sipReRealEstateWins': 'रियल एस्टेट बेहतर है!',
      'sipReSipWinsDesc': '{n} वर्षों में SIP अधिक रिटर्न देता है',
      'sipReRealEstateWinsDesc': '{n} वर्षों में प्रॉपर्टी की कीमत अधिक बढ़ती है',
      'sipReSipInvestment': 'SIP निवेश',
      'sipReRealEstateInvestment': 'रियल एस्टेट निवेश',
      'sipReTotalInvested': 'कुल निवेश',
      'sipReFinalValue': 'अंतिम मूल्य',
      'sipReTotalGain': 'कुल लाभ',
      'sipReInitialInvestment': 'प्रारंभिक निवेश',
      'sipReEnterAmount': 'निवेश राशि दर्ज करें',
      'sipReShareText': 'SIP बनाम रियल एस्टेट तुलना\nअवधि: {years} वर्ष\nSIP अंतिम मूल्य: ₹{sip}\nप्रॉपर्टी अंतिम मूल्य: ₹{property}',
      'ccTitle': 'निर्माण लागत अनुमानक',
      'ccHeader': 'निर्माण लागत',
      'ccSubtitle': 'अपने प्लॉट के लिए निर्माण लागत का अनुमान लगाएँ',
      'ccBuildingDetails': 'निर्माण विवरण',
      'ccBuiltUpArea': 'बिल्ट-अप क्षेत्र (वर्ग फुट)',
      'ccFloors': 'मंज़िलों की संख्या',
      'ccFinishLevel': 'फिनिश स्तर',
      'ccLocation': 'स्थान',
      'ccEstimateCost': 'लागत अनुमान करें',
      'ccCostBreakdown': 'लागत विवरण',
      'ccTotalCost': 'कुल लागत',
      'ccPerSqft': 'प्रति वर्ग फुट',
      'ccMaterial': 'सामग्री (50%)',
      'ccLabor': 'मज़दूरी (40%)',
      'ccMisc': 'विविध (10%)',
      'ccEnterValidArea': 'मान्य क्षेत्रफल दर्ज करें',
      'ccDisclaimer': 'यह दरें केवल योजना के लिए सांकेतिक हैं - वास्तविक ठेकेदार दरें सामग्री, डिज़ाइन और स्थान के अनुसार बदल सकती हैं।',
      'ccShareText': 'निर्माण लागत अनुमान\nक्षेत्र: {area} वर्ग फुट\nफिनिश: {finish}\nकुल लागत: ₹{total}\nप्रति वर्ग फुट: ₹{perSqft}',
      'ccFinish_Basic': 'बेसिक',
      'ccFinish_Standard': 'स्टैंडर्ड',
      'ccFinish_Premium': 'प्रीमियम',
      'ccFinish_Luxury': 'लक्ज़री',
      'ccLocation_City': 'शहर',
      'ccLocation_Suburb': 'उपनगर',
      'ccLocation_Rural': 'ग्रामीण',
      'tpTitle': 'टाइटल सुरक्षा',
      'tpHeader': 'टाइटल सुरक्षा',
      'tpSubtitle': 'कानूनी विवादों और टाइटल दोषों से अपनी प्रॉपर्टी सुरक्षित करें',
      'tpWhatIs': 'टाइटल सुरक्षा क्या है?',
      'tpWhatIsBody': 'टाइटल सुरक्षा बीमा प्रॉपर्टी खरीदारों और मालिकों को टाइटल दोषों से होने वाले आर्थिक नुकसान से बचाता है। इसमें टाइटल दावों के खिलाफ कानूनी रक्षा का खर्च और टाइटल अमान्य होने पर प्रॉपर्टी मूल्य के नुकसान की भरपाई शामिल हो सकती है।',
      'tpNote': 'APS Dream Home की सभी प्रॉपर्टी हमारे लीगल डेस्क द्वारा दस्तावेज़ी टाइटल समीक्षा के साथ आती हैं। वैकल्पिक टाइटल सुरक्षा बीमा अतिरिक्त मानसिक शांति देता है।',
      'tpCoversTitle': 'टाइटल बीमा आमतौर पर क्या कवर करता है',
      'tpCover1': 'पिछले लेन-देन में जालसाज़ी या धोखाधड़ी',
      'tpCover2': 'अघोषित उत्तराधिकारियों का मालिकाना दावा',
      'tpCover3': 'सार्वजनिक रिकॉर्ड या सर्वे में त्रुटियाँ',
      'tpCover4': 'गलत तरीके से दर्ज दस्तावेज़',
      'tpCover5': 'पुराने दस्तावेज़ों में गायब हस्ताक्षर',
      'tpCover6': 'कवर किए गए दावों की कानूनी रक्षा लागत',
      'tpNotCovered': 'कवर नहीं होता',
      'tpNot1': 'जो टाइटल दोष आपने खुद बनाए या पहले से जानते थे',
      'tpNot2': 'पर्यावरण संरक्षण कानून',
      'tpNot3': 'पॉलिसी तिथि से पहले की अधिग्रहण कार्रवाई',
      'tpNot4': 'ज़ोनिंग या बिल्डिंग कोड उल्लंघन',
      'tpPlansTitle': 'नामांकन से पहले क्या पुष्टि करें',
      'tpPlansBody': 'टाइटल सुरक्षा बीमाकर्ताओं और हमारे लीगल डेस्क के माध्यम से व्यवस्थित होती है। कवरेज राशि, अवधि, अपवाद और प्रीमियम बीमाकर्ता व प्रॉपर्टी के अनुसार अलग होते हैं — नामांकन से पहले सब कुछ लिखित में पुष्टि करें। सामान्य रूप से स्तर इस प्रकार हो सकते हैं:',
      'tpPlanBasic': 'बेसिक जाँच',
      'tpPlanBasicSub': 'दस्तावेज़-स्तरीय समीक्षा',
      'tpPlanBasicF1': 'टाइटल डीड और चेन-ऑफ-टाइटल समीक्षा',
      'tpPlanBasicF2': 'एनकम्ब्रेंस सर्टिफिकेट जाँच',
      'tpPlanLegal': 'कानूनी समीक्षा',
      'tpPlanLegalSub': 'गहरी कानूनी जाँच',
      'tpPlanLegalF1': 'बेसिक जाँच की सभी चीज़ें',
      'tpPlanLegalF2': 'मुकदमे और विवाद खोज',
      'tpPlanLegalF3': 'रजिस्ट्री से पहले कानूनी राय',
      'tpPlanFull': 'पूर्ण सहायता',
      'tpPlanFullSub': 'एंड-टू-एंड समर्थन',
      'tpPlanFullF1': 'कानूनी समीक्षा की सभी चीज़ें',
      'tpPlanFullF2': 'दस्तावेज़ कस्टडी और फॉलो-अप',
      'tpPlanFullF3': 'रजिस्ट्री तक सहायता',
      'tpFaqTitle': 'अक्सर पूछे जाने वाले प्रश्न',
      'tpFaq1Q': 'क्या टाइटल सुरक्षा अनिवार्य है?',
      'tpFaq1A': 'नहीं। RERA स्थिति कॉलोनी-वार होती है — बुकिंग से पहले up-rera.in पर संबंधित कॉलोनी सत्यापित करें या हमारे लीगल डेस्क से पूछें।',
      'tpFaq2Q': 'कवरेज कितने समय तक रहता है?',
      'tpFaq2A': 'अवधि बीमाकर्ता और चुनी गई योजना पर निर्भर करती है। यह आपकी पॉलिसी दस्तावेज़ में लिखी होती है — नामांकन से पहले पुष्टि करें।',
      'tpFaq3Q': 'क्या मैं पॉलिसी ट्रांसफर कर सकता/सकती हूँ?',
      'tpFaq3A': 'ट्रांसफर क्षमता बीमाकर्ता की शर्तों पर निर्भर करती है। नामांकन से पहले बीमाकर्ता से पुष्टि करें।',
      'tpFaq4Q': 'मुझे कब खरीदना चाहिए?',
      'tpFaq4A': 'रजिस्ट्री से पहले हमारे लीगल डेस्क से विकल्पों पर चर्चा करें। प्रीमियम और शर्तें लिखित में पुष्टि होती हैं।',
      'pvTitle': 'प्रॉपर्टी सत्यापन',
      'pvHeader': 'प्रॉपर्टी सत्यापन',
      'pvSubtitle': 'लिस्टिंग से पहले हमारी लीगल टीम प्रॉपर्टी कैसे जाँचती है',
      'pvHowItWorks': 'यह कैसे काम करता है',
      'pvStep1Title': 'मालिक दस्तावेज़ जमा करता है',
      'pvStep1Desc': 'टाइटल डीड, टैक्स रसीदें, एनकम्ब्रेंस सर्टिफिकेट, स्वीकृत प्लान',
      'pvStep2Title': 'लीगल टीम सत्यापन करती है',
      'pvStep2Desc': 'हमारे विशेषज्ञ सभी दस्तावेज़ सरकारी रिकॉर्ड से मिलाते हैं',
      'pvStep3Title': 'साइट निरीक्षण',
      'pvStep3Desc': 'प्रॉपर्टी की स्थिति, सीमाएँ और निर्माण का भौतिक सत्यापन',
      'pvStep4Title': 'बैज दिया जाता है',
      'pvStep4Desc': 'सत्यापित प्रॉपर्टी उनके लिस्टिंग पेज पर चिन्हित होती हैं',
      'pvLevelsTitle': 'सत्यापन स्तर',
      'pvLevelsNote': 'हर स्तर के साथ जाँच का दायरा बढ़ता है। गहरी जाँच की फीस काम शुरू होने से पहले हमारी टीम पुष्टि करती है।',
      'pvBasicTitle': 'बेसिक सत्यापित',
      'pvBasicSub': 'दस्तावेज़ सत्यापन और स्वामित्व जाँच',
      'pvBasicF1': 'टाइटल डीड सत्यापित',
      'pvBasicF2': 'मालिक पहचान पुष्टि',
      'pvBasicF3': 'कोई लंबित विवाद नहीं',
      'pvBasicPrice': 'निःशुल्क',
      'pvPremiumTitle': 'प्रीमियम सत्यापित',
      'pvPremiumSub': 'पूर्ण कानूनी + भौतिक सत्यापन',
      'pvPremiumF1': 'बेसिक की सभी सुविधाएँ',
      'pvPremiumF2': 'साइट निरीक्षण',
      'pvPremiumF3': 'माप सत्यापन',
      'pvPremiumF4': 'एनकम्ब्रेंस जाँच',
      'pvGoldTitle': 'गोल्ड सत्यापित',
      'pvGoldSub': 'व्यापक ड्यू डिलिजेंस + रिपोर्ट',
      'pvGoldF1': 'प्रीमियम की सभी सुविधाएँ',
      'pvGoldF2': 'टाइटल सर्च रिपोर्ट',
      'pvGoldF3': 'स्वीकृत प्लान जाँच',
      'pvGoldF4': 'टैक्स अनुपालन ऑडिट',
      'pvGoldF5': 'आस-पास का विश्लेषण',
      'pvPlatinumTitle': 'प्लैटिनम सत्यापित',
      'pvPlatinumSub': 'पूर्ण आश्वासन + कानूनी कवर',
      'pvPlatinumF1': 'गोल्ड की सभी सुविधाएँ',
      'pvPlatinumF2': 'कानूनी क्षतिपूर्ति कवर',
      'pvPlatinumF3': 'RERA अनुपालन जाँच',
      'pvPlatinumF4': 'स्ट्रक्चरल इंजीनियर रिपोर्ट',
      'pvOnRequest': 'अनुरोध पर',
      'pvBenefitsTitle': 'लाभ',
      'pvBenefit1Title': 'दस्तावेज़ जाँच',
      'pvBenefit1Sub': 'लिस्टिंग से पहले डीड, पहचान और रिकॉर्ड सत्यापित',
      'pvBenefit2Title': 'केस-के-हिसाब से समय',
      'pvBenefit2Sub': 'समय रिकॉर्ड और साइट जाँच पर निर्भर करता है',
      'pvBenefit3Title': 'कानूनी सुरक्षा',
      'pvBenefit3Sub': 'क्षतिपूर्ति कवर उपलब्ध',
      'pvBenefit4Title': 'आसान रीसेल',
      'pvBenefit4Sub': 'सत्यापित दस्तावेज़ रीसेल को आसान बनाते हैं',
      'pvFaqTitle': 'अक्सर पूछे जाने वाले प्रश्न',
      'pvFaq1Q': 'कौन से दस्तावेज़ चाहिए?',
      'pvFaq1A': 'टाइटल डीड, सेल डीड, टैक्स रसीदें, एनकम्ब्रेंस सर्टिफिकेट, स्वीकृत बिल्डिंग प्लान और पहचान प्रमाण।',
      'pvFaq2Q': 'सत्यापन में कितना समय लगता है?',
      'pvFaq2A': 'बेसिक सत्यापन 24 घंटे में पूरा होता है। प्रीमियम और गोल्ड में 2-3 कार्य दिवस लगते हैं। प्लैटिनम में 5 कार्य दिवस तक लग सकते हैं।',
      'pvFaq3Q': 'क्या सत्यापन अनिवार्य है?',
      'pvFaq3A': 'नहीं, लेकिन सत्यापित प्रॉपर्टी को प्राथमिकता लिस्टिंग, सत्यापित बैज और अधिक खरीदार भरोसा मिलता है, जिससे बेहतर कीमत पर जल्दी बिक्री हो सकती है।',
      'pvFaq4Q': 'अगर सत्यापन असफल हो जाए तो?',
      'pvFaq4A': 'हम पाई गई समस्याओं की विस्तृत रिपोर्ट देते हैं। आप उन्हें ठीक करके दोबारा आवेदन कर सकते हैं। अगर गंभीर कानूनी समस्या हो, तो हम वकील से सलाह लेने की सलाह देते हैं।',
      'qsTitle': 'क्विक सेंड',
      'qsDisclaimer': 'यह ऐप खुद संदेश नहीं भेजता। टेक्स्ट आपके फोन के SMS/WhatsApp ऐप में तैयार होकर खुलेगा — भेजने के लिए आपको Send दबाना होगा। इससे आपका अपना नंबर उपयोग होता है और carrier/Play सीमाएँ सुरक्षित रहती हैं।',
      'qsPhoneLabel': 'ग्राहक / लीड मोबाइल',
      'qsMessageLabel': 'संदेश',
      'qsTemplates': 'तैयार टेम्पलेट',
      'qsOpenSms': 'SMS ऐप खोलें',
      'qsOpenWhatsApp': 'WhatsApp खोलें',
      'qsCopyMessage': 'संदेश कॉपी करें',
      'qsCopied': 'संदेश कॉपी हो गया',
      'qsInvalidPhone': 'पहले मान्य 10-अंकों का मोबाइल नंबर डालें',
      'qsNoSmsApp': 'इस डिवाइस पर SMS ऐप उपलब्ध नहीं है',
      'qsNoWhatsApp': 'WhatsApp उपलब्ध नहीं है',
      'qsSmsError': 'SMS ऐप खोलने में समस्या: {e}',
      'qsWhatsAppError': 'WhatsApp खोलने में समस्या: {e}',
      'qsTemplateEmi': 'EMI रिमाइंडर',
      'qsTemplateSiteVisit': 'साइट विज़िट',
      'qsTemplateFollowUp': 'फॉलो-अप',
      'qsTemplatePayment': 'भुगतान प्राप्त',
      'qsTplEmiBody': 'नमस्ते! आपकी EMI की देय तिथि नज़दीक है। कृपया अपनी पासबुक देखकर समय पर भुगतान करें। धन्यवाद। - APS Dream Home',
      'qsTplSiteVisitBody': 'नमस्ते! आपके लिए फ्री साइट विज़िट कन्फर्म की गई है। हम शनिवार/रविवार उपलब्ध हैं। आपके लिए कौन सा समय सही रहेगा? - APS Dream Home',
      'qsTplFollowUpBody': 'नमस्ते! आपकी प्रॉपर्टी पूछताछ पर मैं फॉलो-अप करना चाहता/चाहती था। क्या आज बात हो सकती है? - APS Dream Home',
      'qsTplPaymentBody': 'धन्यवाद! आपका भुगतान प्राप्त हो गया है। रसीद आपकी पासबुक में उपलब्ध है। - APS Dream Home',
      'reraTitle': 'RERA खोज',
      'reraHeader': 'RERA अनुपालन खोज',
      'reraSubtitle': 'RERA पंजीकरण स्थिति सत्यापित करें',
      'reraEnterNumber': 'RERA नंबर दर्ज करें',
      'reraHint': 'जैसे UPRERAPRJ12345',
      'reraSearchLabel': 'RERA नंबर खोजें',
      'reraNoRecord': 'कोई रिकॉर्ड नहीं मिला',
      'reraNoRecordFor': '"{q}" के लिए कोई प्रोजेक्ट नहीं मिला। नंबर जांचें और फिर प्रयास करें।',
      'reraStatus': 'स्थिति',
      'reraBuilder': 'बिल्डर',
      'reraApproved': 'स्वीकृत',
      'reraValidTill': 'मान्य तक',
      'reraTotalArea': 'कुल क्षेत्रफल',
      'reraTotalUnits': 'कुल यूनिट',
      'reraAddress': 'पता',
      'reraOurProjects': 'हमारे प्रोजेक्ट्स',
      'reraEnterPrompt': 'RERA नंबर दर्ज करें',
      'reraShareText': 'RERA खोज परिणाम\nप्रोजेक्ट: {project}\nRERA: {rera}\nस्थिति: {status}\nबिल्डर: {builder}',
      'nhDefaultTitle': 'आस-पास का क्षेत्र',
      'nhHeader': 'नेबरहुड विश्लेषण',
      'nhAround': '{name} के आस-पास सब कुछ',
      'nhWalkScore': 'वॉक स्कोर',
      'nhTransitScore': 'ट्रांज़िट स्कोर',
      'nhLifestyle': 'लाइफस्टाइल',
      'nhFailedLoad': 'लैंडमार्क लोड नहीं हो सके',
      'nhRetry': 'फिर से प्रयास करें',
      'nhNearby': 'पास में',
      'nhUnknown': 'अज्ञात',
      'nhEducation': 'शिक्षा',
      'nhHealthcare': 'स्वास्थ्य सेवाएँ',
      'nhShoppingDining': 'खरीदारी और भोजन',
      'nhTransport': 'परिवहन',
      'nhBanking': 'बैंकिंग और ATM',
      'nhRecreation': 'मनोरंजन',
      'nhSafety': 'सुरक्षा',
      'nhServices': 'सेवाएँ',
      'newsTitle': 'समाचार और अपडेट',
      'newsSubmitTooltip': 'समाचार सबमिट करें',
      'newsPostFab': 'समाचार पोस्ट करें',
      'newsSearchHint': 'समाचार और अपडेट खोजें...',
      'newsClearSearch': 'खोज साफ़ करें',
      'newsNoSearchResults': 'आपकी खोज से कुछ नहीं मिला',
      'newsNoNewsFound': 'कोई समाचार नहीं मिला',
      'newsReadMore': 'और पढ़ें',
      'newsViewsCount': '{count} बार देखा गया',
      'newsSourceLabel': 'स्रोत: {name}',
      'newsOriginalArticle': 'मूल लेख पढ़ें',
      'newsSubmitTitle': 'समाचार सबमिट करें',
      'newsSubmitIntro': 'आपका समाचार एडमिन समीक्षा के बाद प्रकाशित होगा (अभी यह ड्राफ्ट में जाएगा)।',
      'newsTitleFieldLabel': 'शीर्षक *',
      'newsCategoryFieldLabel': 'श्रेणी',
      'newsSummaryFieldLabel': 'संक्षिप्त सारांश',
      'newsContentFieldLabel': 'पूरा कंटेंट *',
      'newsCancel': 'रद्द करें',
      'newsSubmitForReview': 'समीक्षा के लिए सबमिट करें',
      'newsTitleContentRequired': 'शीर्षक और कंटेंट ज़रूरी है',
      'newsSubmitted': 'सबमिट हो गया',
      'newsSubmitFailed': 'सबमिट नहीं हुआ',
      'newsSubmitFailedWithError': 'सबमिट नहीं हुआ: {err}',
      'newsTabNews': 'समाचार',
      'newsTabCompany': 'कंपनी',
      'newsTabRegulatory': 'नियामक',
      'newsDefaultCategory': 'समाचार',
      'newsCategoryMarketTrends': 'मार्केट ट्रेंड्स',
      'newsCategoryCompany': 'कंपनी',
      'newsCategoryRegulatory': 'नियामक',
      'newsCategoryBuyerGuide': 'खरीदार गाइड',
      'newsCategoryLegal': 'कानूनी',
      'newsCategoryProject': 'प्रोजेक्ट',
      'newsCategoryPolicy': 'नीति',
      'newsMonthJan': 'जन',
      'newsMonthFeb': 'फर',
      'newsMonthMar': 'मार्च',
      'newsMonthApr': 'अप्रै',
      'newsMonthMay': 'मई',
      'newsMonthJun': 'जून',
      'newsMonthJul': 'जुला',
      'newsMonthAug': 'अग',
      'newsMonthSep': 'सितं',
      'newsMonthOct': 'अक्टू',
      'newsMonthNov': 'नवं',
      'newsMonthDec': 'दिसं',
      'mapTitle': 'कॉलोनी मैप',
      'mapShowMapView': 'मैप व्यू दिखाएँ',
      'mapShowListView': 'लिस्ट व्यू दिखाएँ',
      'mapFilter': 'फ़िल्टर',
      'mapColonyLocations': 'कॉलोनी स्थान',
      'mapNoCoordinates': 'अभी तक कॉलोनी के निर्देशांक दर्ज नहीं हैं\nविवरण के लिए लिस्ट व्यू पर टैप करें',
      'mapColoniesOnMap': 'मैप पर {total} में से {shown} कॉलोनियाँ\nविवरण के लिए पिन पर टैप करें',
      'mapViewDetails': 'विवरण देखें',
      'mapDirections': 'दिशा-निर्देश',
      'mapPlotsCount': '{count} प्लॉट',
      'mapFilterColonies': 'कॉलोनियाँ फ़िल्टर करें',
      'mapAllColonies': 'सभी कॉलोनियाँ',
      'mapActiveProjects': 'सक्रिय प्रोजेक्ट',
      'mapUpcomingProjects': 'आने वाले प्रोजेक्ट',
      'mapContactPrice': 'संपर्क करें',
      'svTitle': 'साइट विज़िट बुक करें',
      'svMyVisits': 'मेरी विज़िट',
      'svConfirmingVisit': 'आपकी विज़िट कन्फर्म की जा रही है...',
      'svFreeSiteVisit': 'मुफ़्त साइट विज़िट',
      'svExpertAgentSub': 'हमारे विशेषज्ञ एजेंट के साथ किसी भी कॉलोनी का दौरा करें',
      'svFreePickup': 'मुफ़्त पिकअप',
      'svExpertAgent': 'विशेषज्ञ एजेंट',
      'svFlexibleTiming': 'लचीला समय',
      'svYourDetails': 'आपका विवरण',
      'svFullName': 'पूरा नाम *',
      'svPhoneNumber': 'फोन नंबर *',
      'svEmailOptional': 'ईमेल (वैकल्पिक)',
      'svNumGuests': 'मेहमानों की संख्या:',
      'svDecreaseGuests': 'मेहमान घटाएँ',
      'svIncreaseGuests': 'मेहमान बढ़ाएँ',
      'svSelectColony': 'विज़िट के लिए कॉलोनी चुनें *',
      'svNoColonies': 'कोई कॉलोनी उपलब्ध नहीं',
      'svSelectDateTime': 'तिथि और समय चुनें *',
      'svVisitDate': 'विज़िट तिथि',
      'svSelectDate': 'तिथि चुनें',
      'svAvailableSlots': 'उपलब्ध समय स्लॉट',
      'svNoSlots': 'इस तिथि के लिए कोई स्लॉट उपलब्ध नहीं',
      'svSlotsLeft': '{n} शेष',
      'svNeedPickup': 'पिकअप चाहिए?',
      'svFreePickupNote': 'हम शहर सीमा के भीतर मुफ़्त पिकअप सेवा देते हैं',
      'svPickupAddress': 'पिकअप पता *',
      'svAdditionalNotes': 'अतिरिक्त नोट्स',
      'svNotesHint': 'कोई विशेष आवश्यकता या प्रश्न...',
      'svVisitSummary': 'विज़िट सारांश',
      'svColony': 'कॉलोनी',
      'svDate': 'तिथि',
      'svTime': 'समय',
      'svGuests': 'मेहमान',
      'svPersonOne': '{n} व्यक्ति',
      'svPersonMany': '{n} लोग',
      'svPickup': 'पिकअप',
      'svYes': 'हाँ',
      'svConfirmVisit': 'साइट विज़िट कन्फर्म करें',
      'svBookingConfirmed': 'बुकिंग कन्फर्म हो गई!',
      'svBookingScheduled': 'आपकी साइट विज़िट {date} को {time} पर निर्धारित है',
      'svVisitId': 'विज़िट आईडी: #{id}',
      'svDone': 'हो गया',
      'svViewMyVisits': 'मेरी विज़िट देखें',
      'svFailedLoadColonies': 'कॉलोनियाँ लोड नहीं हो सकीं: {err}',
      'svEnterName': 'कृपया अपना नाम दर्ज करें',
      'svEnterValidPhone': 'कृपया मान्य 10 अंकों का फोन नंबर दर्ज करें',
      'svSelectColonyError': 'कृपया विज़िट के लिए कॉलोनी चुनें',
      'svSelectDateError': 'कृपया तिथि चुनें',
      'svSelectTimeError': 'कृपया समय स्लॉट चुनें',
      'svEnterPickupAddress': 'कृपया पिकअप पता दर्ज करें',
      'svBookingFailed': 'बुकिंग विफल रही',
      'svBookingFailedWithError': 'बुकिंग विफल रही: {err}',
      'vtTitle': 'वर्चुअल टूर',
      'vtLoading': 'वर्चुअल टूर लोड हो रहे हैं...',
      'vtWalkthroughs': 'कॉलोनी वॉकथ्रू',
      'vtHeaderHasTours': 'ऑनलाइन कॉलोनी टूर देखें, या इसे स्वयं अनुभव करने के लिए मुफ़्त साइट विज़िट बुक करें।',
      'vtHeaderNoTours': 'वीडियो टूर जल्द आ रहे हैं। तब तक, कॉलोनी को स्वयं अनुभव करने के लिए मुफ़्त साइट विज़िट बुक करें।',
      'vtAllTours': 'सभी टूर',
      'vtNoWalkthroughs': 'अभी कोई वॉकथ्रू उपलब्ध नहीं है। कृपया बाद में फिर प्रयास करें।',
      'vtFeaturedTour': 'फ़ीचर्ड टूर',
      'vtFeaturedColony': 'फ़ीचर्ड कॉलोनी',
      'vtWatchTour': 'टूर देखें',
      'vtPlanVisit': 'विज़िट प्लान करें',
      'vtViews': 'व्यू',
      'vtPlots': 'प्लॉट',
      'vtViewsCount': '{n} व्यू',
      'vtPlotsCount': '{n} प्लॉट',
      'vtPlotsAvailable': '{n} प्लॉट उपलब्ध',
      'vtCouldNotOpen': 'टूर लिंक नहीं खुल सका। कृपया फिर प्रयास करें।',
      'vtOpenVirtualTour': 'वर्चुअल टूर खोलें',
      'vtOrBookVisit': 'या मुफ़्त साइट विज़िट बुक करें',
      'vtBookVisit': 'मुफ़्त साइट विज़िट बुक करें',
      'vtWalkthroughTitle': '{name} वॉकथ्रू',
      'vtTourDesc': '{name}, {district} का वर्चुअल टूर',
      'vtTourDescNoDistrict': '{name} का वर्चुअल टूर',
      'vtExploreDesc': '{name}, {district} देखें - मुफ़्त साइट विज़िट बुक करें',
      'vtExploreDescNoDistrict': '{name} देखें - मुफ़्त साइट विज़िट बुक करें',
      'pvaTitle': 'प्रॉपर्टी वैल्यूएशन AI',
      'pvaAnalyzing': 'AI मार्केट डेटा का विश्लेषण कर रहा है...',
      'pvaComparingSales': '{n} हाल की बिक्री की तुलना\nमार्केट ट्रेंड लाए जा रहे हैं...',
      'pvaAiValuation': 'AI प्रॉपर्टी वैल्यूएशन',
      'pvaAiSubtitle': 'AI और मार्केट डेटा से सटीक कीमत अनुमान पाएं',
      'pvaAccuracy': 'सटीकता',
      'pvaRealTime': 'रियल-टाइम',
      'pvaData': 'डेटा',
      'pvaLocal': 'स्थानीय',
      'pvaMarket': 'मार्केट',
      'pvaPropertyDetails': 'प्रॉपर्टी विवरण',
      'pvaLoadingRates': 'रेट लोड हो रहे हैं...',
      'pvaCity': 'शहर',
      'pvaPropertyType': 'प्रॉपर्टी प्रकार',
      'pvaPlotArea': 'प्लॉट क्षेत्रफल (sqft) *',
      'pvaAreaHint': 'जैसे, 1000',
      'pvaLocationType': 'लोकेशन प्रकार',
      'pvaFrontRoadWidth': 'सामने की सड़क चौड़ाई (ft)',
      'pvaFeet': '{n} फीट',
      'pvaAddressLabel': 'पता / नज़दीकी लैंडमार्क',
      'pvaAddressHint': 'जैसे, रेलवे स्टेशन के पास, गोरखपुर',
      'pvaPlotFeatures': 'प्लॉट विशेषताएँ',
      'pvaCornerPlot': 'कॉर्नर प्लॉट',
      'pvaCornerValue': '+10% मूल्य',
      'pvaParkFacing': 'पार्क फेसिंग',
      'pvaParkValue': '+5% मूल्य',
      'pvaCalculate': 'वैल्यूएशन निकालें',
      'pvaEstimatedValue': 'अनुमानित मूल्य',
      'pvaConfidence': '{pct}% भरोसा',
      'pvaEstimatedMarketValue': 'अनुमानित मार्केट वैल्यू',
      'pvaExpectedRange': 'अपेक्षित रेंज: {min} - {max}',
      'pvaPricePerSqft': 'कीमत/sqft',
      'pvaArea': 'क्षेत्रफल',
      'pvaTrend': 'ट्रेंड',
      'pvaTrendUp': 'पिछले 6 महीनों में मार्केट {pct}% ऊपर गया',
      'pvaTrendDown': 'पिछले 6 महीनों में मार्केट {pct}% नीचे गया',
      'pvaRecentSalesNearby': 'पास की हाल की बिक्री',
      'pvaViewAll': 'सभी देखें',
      'pvaViewAllWeb': 'वेब पोर्टल पर हाल की सभी बिक्री देखें',
      'pvaValuationTips': 'वैल्यूएशन टिप्स',
      'pvaEnterArea': 'कृपया प्लॉट क्षेत्रफल दर्ज करें',
      'pvaTypePlot': 'प्लॉट',
      'pvaTypeHouse': 'मकान',
      'pvaTypeFlat': 'फ्लैट',
      'pvaTypeShop': 'दुकान',
      'pvaTypeFarmhouse': 'फार्महाउस',
      'pvaLocUrban': 'शहरी',
      'pvaLocSemiUrban': 'अर्ध-शहरी',
      'pvaLocRural': 'ग्रामीण',
      'lcTitle': 'लाइव चैट',
      'lcSupportTeam': 'APS सपोर्ट टीम',
      'lcOffline': 'ऑफ़लाइन',
      'lcTyping': 'टाइप कर रहे हैं...',
      'lcOnline': 'ऑनलाइन',
      'lcChatEnded': 'चैट समाप्त हुई',
      'lcCouldNotStart': 'चैट शुरू नहीं हो सकी। कृपया फिर प्रयास करें।',
      'lcConnectionFailed': 'कनेक्शन विफल रहा। कृपया फिर प्रयास करें।',
      'lcStartConversation': 'बातचीत शुरू करें',
      'lcTypeToStart': 'शुरू करने के लिए नीचे संदेश लिखें',
      'lcContinuePrevious': 'पिछली चैट जारी रखें',
      'lcChatWithSupport': 'APS सपोर्ट से चैट करें',
      'lcAvailability': 'हमारी टीम आमतौर पर 5 मिनट में जवाब देती है।\nउपलब्ध: सुबह 10 - शाम 7, सोम - शनि',
      'lcStartNewChat': 'नई चैट शुरू करें',
      'lcCallInstead': 'कॉल करें',
      'lcWhatsApp': 'WhatsApp',
      'lcFeatureInstant': 'हमारी टीम से तुरंत जवाब',
      'lcFeaturePrivate': 'आपकी बातचीत निजी है',
      'lcFeatureExpert': 'प्लॉट, कीमत और बुकिंग में विशेषज्ञ मदद',
      'lcYou': 'आप',
      'lcBotName': 'APS बॉट',
      'lcAttachNotSupported': 'लाइव चैट में अभी अटैचमेंट समर्थित नहीं हैं। दस्तावेज़ संबंधी सवाल के लिए Help से सपोर्ट टिकट बनाएं।',
      'lcTypeMessage': 'संदेश लिखें',
      'lcChatEndedHint': 'चैट समाप्त हुई। आगे मदद के लिए नई चैट शुरू करें।',
      'whTitle': 'मेरा वॉलेट',
      'whRecentTransactions': 'हाल के लेनदेन',
      'whNoTransactions': 'अभी कोई वॉलेट लेनदेन नहीं है।',
      'whError': 'त्रुटि: {err}',
      'whRetry': 'फिर से प्रयास करें',
      'whAvailableBalance': 'उपलब्ध बैलेंस',
      'whTransaction': 'लेनदेन',
      'whLoadFailed': 'वॉलेट लोड नहीं हो सका',
      'invTitle': 'रियल एस्टेट में निवेश करें',
      'invGrowTitle': 'अपनी संपत्ति बढ़ाएँ',
      'invGrowDesc': 'स्पष्ट टाइटल समीक्षा और पारदर्शी मूल्य निर्धारण के साथ दस्तावेज़ी रियल एस्टेट में निवेश करें - आपके चुने हुए कॉलोनी के पंजीकरण विवरण साझा किए जाते हैं।',
      'invStatEmi': 'EMI',
      'invStatEmiLabel': 'लचीली योजनाएँ',
      'invStatTitle': 'टाइटल',
      'invStatTitleLabel': 'बिक्री से पहले समीक्षा',
      'invStatTransparent': 'पारदर्शी',
      'invStatTransparentLabel': 'मूल्य निर्धारण',
      'invOptionsTitle': 'निवेश विकल्प',
      'invOptPlotTitle': 'प्लॉट निवेश',
      'invOptPlotDesc': 'विकासशील कॉलोनियों में जमीन खरीदें - मूल्य वृद्धि बाजार स्थितियों पर निर्भर करती है',
      'invOptConstructionTitle': 'निर्माणाधीन',
      'invOptConstructionDesc': 'निर्माणाधीन प्रोजेक्ट्स में जल्दी बुकिंग करें',
      'invOptRentalTitle': 'किराये की आय',
      'invOptRentalDesc': 'तैयार संपत्तियों से किराये की आय कमाएँ, ऑक्यूपेंसी पर निर्भर',
      'invOptCommercialTitle': 'कमर्शियल',
      'invOptCommercialDesc': 'विकासशील क्षेत्रों में कमर्शियल स्पेस में निवेश करें',
      'invDisclaimer': 'रिटर्न की गारंटी नहीं है और यह बाजार स्थितियों, लोकेशन और होल्डिंग अवधि पर निर्भर करता है। निवेश से पहले कॉलोनी दस्तावेज़ देखें और हमारी टीम से बात करें।',
      'invWhyTitle': 'हमारे साथ निवेश क्यों करें',
      'invBullet1': 'बुकिंग से डीड तक संपत्ति पंजीकरण सहायता',
      'invBullet2': 'हर लिस्टिंग पर कीमत पहले से साफ़',
      'invBullet3': 'खरीद से पहले कानूनी डेस्क समीक्षा सहायता',
      'invBullet4': 'लचीली भुगतान योजनाएँ और आसान फाइनेंसिंग',
      'invBullet5': 'हमारे एसोसिएट नेटवर्क के माध्यम से रीसेल सहायता',
      'invBullet6': 'अनुरोध पर निवेश सलाहकार सहायता',
      'invViewPlans': 'निवेश योजनाएँ देखें',
      'invTalkAdvisor': 'निवेश सलाहकार से बात करें',
      'pdTitle': 'गोपनीयता और डेटा',
      'pdRetry': 'फिर से प्रयास करें',
      'pdMarketingConsent': 'मार्केटिंग सहमति',
      'pdNotSetYet': 'अभी सेट नहीं',
      'pdGranted': 'दी गई',
      'pdWithdrawn': 'वापस ली गई',
      'pdMarketingSaved': 'मार्केटिंग सहमति सहेजी गई',
      'pdMarketingWithdrawn': 'मार्केटिंग सहमति वापस ली गई',
      'pdCouldNotSave': 'सहेजा नहीं जा सका',
      'pdFailed': 'विफल: {err}',
      'pdExportTitle': 'आपका डेटा एक्सपोर्ट',
      'pdCopy': 'कॉपी करें',
      'pdShare': 'शेयर करें',
      'pdExportCopied': 'एक्सपोर्ट कॉपी हो गया',
      'pdExportShareSubject': 'APS Dream Home - मेरा डेटा एक्सपोर्ट',
      'pdExportFailed': 'एक्सपोर्ट विफल: {err}',
      'pdExportMyData': 'मेरा डेटा एक्सपोर्ट करें',
      'pdExportSubtitle': 'आपके खाते से जुड़ा डेटा देखें/कॉपी करें/शेयर करें',
      'pdDeleteTitle': 'खाता हटाने का अनुरोध करें?',
      'pdDeleteRequestBody': 'यह हटाने का अनुरोध दर्ज करेगा। ग्राहक खातों के लिए अनामीकरण से पहले 30 दिन की ग्रेस अवधि होती है। स्टाफ अनुरोधों की समीक्षा एडमिन करता है। आप ग्रेस अवधि में रद्द कर सकते हैं।',
      'pdNotNow': 'अभी नहीं',
      'pdRequestDeletion': 'हटाने का अनुरोध करें',
      'pdRequestRecorded': 'अनुरोध दर्ज हो गया',
      'pdRequestFailed': 'विफल',
      'pdCancelDeletionTitle': 'हटाने का अनुरोध रद्द करें?',
      'pdCancelDeletionBody': 'आपका खाता हटाने का अनुरोध रद्द कर दिया जाएगा।',
      'pdKeepRequest': 'अनुरोध रखें',
      'pdCancelRequest': 'अनुरोध रद्द करें',
      'pdDeletionCancelled': 'हटाने का अनुरोध रद्द हुआ',
      'pdAccountDeletion': 'खाता हटाना',
      'pdDeletionActive': 'हटाने का अनुरोध सक्रिय है (निर्धारित: {scheduled})।',
      'pdDeletionActiveNoDate': 'हटाने का अनुरोध सक्रिय है।',
      'pdDeletionInfo': 'आप खाता हटाने का अनुरोध कर सकते हैं। यह एक गंभीर कार्रवाई है।',
      'pdCancelDeletionRequest': 'हटाने का अनुरोध रद्द करें',
      'pdRequestAccountDeletion': 'खाता हटाने का अनुरोध करें',
      'pdConsentHistory': 'सहमति इतिहास',
      'pdConsentRecords': '{n} रिकॉर्ड',
      'pdNoConsentHistory': 'अभी कोई सहमति इतिहास नहीं',
      'pdOpenPrivacyPolicy': 'गोपनीयता नीति खोलें',
      'appBrandName': 'APS Dream Home',
      'profileRegistryPayouts': 'रजिस्ट्री और भुगतान',
      'profileSecuritySection': 'सुरक्षा',
      'profileMyBookingsRegistry': 'मेरी बुकिंग और रजिस्ट्री',
      'profileTrackAllotment': 'आवंटन से कब्ज़े तक ट्रैक करें (7 चरण)',
      'profileDemandLetters': 'डिमांड लेटर',
      'profileDemandLettersSub': 'देय/बकाया EMI + पे लिंक और PDF',
      'profileEmiSchedule': 'EMI शेड्यूल',
      'profileEmiScheduleSub': 'किस्तें, देय तिथियाँ और ऑनलाइन भुगतान',
      'profilePayoutBatches': 'पेआउट बैच',
      'profilePayoutBatchesSub': 'कमीशन बैच और बैंक एक्सपोर्ट (स्टाफ)',
      'profileSiteWorkProgress': 'साइट कार्य प्रगति',
      'profileSiteWorkProgressSub': 'सड़क/ड्रेनेज/बिजली % + फोटो',
      'profileMaterialStock': 'मटेरियल स्टॉक',
      'profileMaterialStockSub': 'सीमेंट/ईंट/स्टील + कम स्टॉक अलर्ट',
      'profileSiteVisits': 'साइट विज़िट',
      'profileSiteVisitsSub': 'एग्जीक्यूटिव डिस्पैच और कॉलोनी पिन',
      'profileTwoFactor': 'टू-फैक्टर ऑथेंटिकेशन',
      'profileTwoFactorSub': 'ऑथेंटिकेटर ऐप से अतिरिक्त सुरक्षा',
      'profilePrivacyData': 'गोपनीयता और डेटा',
      'profilePrivacyDataSub': 'सहमति, एक्सपोर्ट और खाता हटाने का अनुरोध',
      'profileBecomeAssociate': 'एसोसिएट पार्टनर बनें',
      'profileBecomeAssociateSub': '₹500 वेलकम बोनस + कमीशन',
      'offersBookNow': 'बुक करें',
      'teamLinkedIn': 'LinkedIn',
      'teamTwitterX': 'Twitter/X',
      'ragAiAssistantTitle': 'RAG AI सहायक',
      'ragTyping': 'टाइप कर रहे हैं...',
      'ragAskHint': 'कॉलोनियों, प्रॉपर्टी, कीमत के बारे में पूछें...',
      'arPlotPreviewTitle': 'AR प्लॉट प्रीव्यू',
      'arBrowseColonies': 'कॉलोनियाँ देखें',
      'ragGreeting': 'नमस्ते! मैं आपका APS Dream Home AI सहायक हूँ। मैं हमारे ज्ञान आधार के आधार पर कॉलोनियों, प्रॉपर्टी, कीमत और अन्य सवालों के जवाब दे सकता हूँ। मैं आपकी कैसे मदद करूँ?',
      'ragGreetingShort': 'नमस्ते! मैं आपका APS Dream Home AI सहायक हूँ। मैं आपकी कैसे मदद करूँ?',
      'ragClearChat': 'चैट साफ़ करें',
      'ragNoResponse': 'कोई जवाब नहीं मिला',
      'ragUnknownError': 'अज्ञात त्रुटि',
      'ragError': 'माफ़ कीजिए, एक त्रुटि हुई: {err}',
      'rentalYieldShareText':
          'रेंटल यील्ड गणना\nप्रॉपर्टी कीमत: ₹{pv}\nग्रॉस यील्ड: {gross}%\nनेट यील्ड: {net}%',
    },
  };
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  bool isSupported(Locale locale) => AppLocalizations.supportedLocales.any(
    (l) => l.languageCode == locale.languageCode,
  );

  @override
  Future<AppLocalizations> load(Locale locale) async =>
      AppLocalizations(locale);

  @override
  bool shouldReload(covariant LocalizationsDelegate<AppLocalizations> old) =>
      false;
}
