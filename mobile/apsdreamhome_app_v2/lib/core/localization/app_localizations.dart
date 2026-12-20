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
