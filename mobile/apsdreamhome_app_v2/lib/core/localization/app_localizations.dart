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
  String entriesCount(int n) => _t('entriesCount').replaceFirst('{n}', '$n');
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
          'हिंदी अभी ऐप के shell (navigation और यह स्क्रीन) में है। बाकी स्क्रीन '
              'का अनुवाद चरणबद्ध तरीके से हो रहा है, इसलिए कुछ जगह English दिखेगा।',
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
          'प्लॉट होल्ड {h}घं {m}मि में खत्म — टोकन भरकर पक्का करें',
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
