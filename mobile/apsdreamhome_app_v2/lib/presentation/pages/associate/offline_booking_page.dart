import 'dart:async';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:intl/intl.dart';

import '../../../core/localization/app_localizations.dart';
import '../../../core/services/database_helper.dart';
import '../../../core/services/api_service.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/providers/auth_provider.dart';
import '../../../data/services/colony_service.dart';
import '../../../data/models/colony_model.dart';
import '../../../data/models/plot_model.dart';
import '../../widgets/glass_card.dart';

class OfflineBookingPage extends ConsumerStatefulWidget {
  const OfflineBookingPage({super.key});

  @override
  ConsumerState<OfflineBookingPage> createState() => _OfflineBookingPageState();
}

class _OfflineBookingPageState extends ConsumerState<OfflineBookingPage> {
  final _formKey = GlobalKey<FormState>();
  final _clientNameController = TextEditingController();
  final _clientPhoneController = TextEditingController();
  final _clientEmailController = TextEditingController();
  final _tokenAmountController = TextEditingController();
  final _notesController = TextEditingController();

  String? _selectedColonyId;
  String? _selectedPlotId;
  bool _isOnline = true;
  bool _isSubmitting = false;

  List<ColonyModel> _colonies = [];
  List<PlotModel> _plots = [];
  List<Map<String, dynamic>> _pendingBookings = [];

  StreamSubscription<List<ConnectivityResult>>? _connectivitySubscription;

  @override
  void initState() {
    super.initState();
    _initConnectivity();
    _loadColonies();
    _loadPendingBookings();
  }

  @override
  void dispose() {
    _connectivitySubscription?.cancel();
    _clientNameController.dispose();
    _clientPhoneController.dispose();
    _clientEmailController.dispose();
    _tokenAmountController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  void _initConnectivity() {
    _connectivitySubscription = Connectivity().onConnectivityChanged.listen((results) {
      final online = results.isNotEmpty && !results.contains(ConnectivityResult.none);
      if (mounted) setState(() => _isOnline = online);
      if (online) _syncPendingBookings();
    });
    Connectivity().checkConnectivity().then((results) {
      final online = results.isNotEmpty && !results.contains(ConnectivityResult.none);
      if (mounted) setState(() => _isOnline = online);
    });
  }

  Future<void> _loadColonies() async {
    try {
      final colonyService = ref.read(colonyServiceProvider);
      final colonies = await colonyService.getColonies();
      if (mounted) setState(() => _colonies = colonies);
    } catch (e) {
      // silent
    }
  }

  Future<void> _loadPlots(String colonyId) async {
    try {
      final colonyService = ref.read(colonyServiceProvider);
      final plots = await colonyService.getPlotsByColony(colonyId);
      if (mounted) {
        setState(() {
          _plots = plots;
          _selectedPlotId = null;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _plots = []);
    }
  }

  Future<void> _loadPendingBookings() async {
    try {
      final db = await DatabaseHelper().database;
      final results = await db.query('bookings', orderBy: 'created_at DESC');
      if (mounted) setState(() => _pendingBookings = results);
    } catch (e) {
      // silent
    }
  }

  Future<void> _submitBooking() async {
    if (!_formKey.currentState!.validate()) return;
    final l10n = AppLocalizations.of(context);
    if (_selectedColonyId == null || _selectedPlotId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(l10n.assocOfflineSelectColonyPlot), backgroundColor: Colors.orange),
      );
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      final authState = ref.read(authProvider);
      final userId = authState?.id.toString() ?? '0';

      final bookingData = {
        'colony_id': _selectedColonyId,
        'plot_id': _selectedPlotId,
        'user_id': userId,
        'client_name': _clientNameController.text.trim(),
        'client_phone': _clientPhoneController.text.trim(),
        'client_email': _clientEmailController.text.trim(),
        'token_amount': double.tryParse(_tokenAmountController.text) ?? 0.0,
        'notes': _notesController.text.trim(),
        'booking_date': DateTime.now().toIso8601String(),
        'status': _isOnline ? 'pending_sync' : 'offline',
        'is_synced': 0,
        'created_at': DateTime.now().toIso8601String(),
      };

      final db = await DatabaseHelper().database;
      await db.insert('bookings', bookingData);

      bool syncedNow = false;
      if (_isOnline) {
        syncedNow = await _syncBookingNow(bookingData);
      }

      _formKey.currentState!.reset();
      _clientNameController.clear();
      _clientPhoneController.clear();
      _clientEmailController.clear();
      _tokenAmountController.clear();
      _notesController.clear();
      setState(() {
        _selectedPlotId = null;
        _isSubmitting = false;
      });
      await _loadPendingBookings();

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(syncedNow
                ? l10n.assocOfflineBookingSubmitted
                : _isOnline
                    ? l10n.assocOfflineSavedNotConfirmed
                    : l10n.assocOfflineSavedOffline),
            backgroundColor: syncedNow ? Colors.green : Colors.orange,
            duration: const Duration(seconds: 3),
          ),
        );
      }
    } catch (e) {
      setState(() => _isSubmitting = false);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(l10n.errorWith('$e')), backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<bool> _syncBookingNow(Map<String, dynamic> booking) async {
    try {
      final api = ApiService();
      await api.initialize();
      // Backend expects {uploads:[{type,data}]} and answers per-upload
      // results under `upload`. The previous {type,data} shape uploaded
      // nothing yet marked the row synced.
      final res = await api.post('/sync', data: {
        'uploads': [
          {'type': 'booking', 'data': booking},
        ],
      });
      final results = (res['upload'] as List?) ?? const [];
      final ok = res['success'] == true &&
          results.any((r) =>
              r is Map &&
              r['type'] == 'booking' &&
              r['status'] == 'success');
      if (!ok) return false;
      final db = await DatabaseHelper().database;
      await db.rawUpdate(
        'UPDATE bookings SET is_synced = 1, status = ? WHERE created_at = ?',
        ['synced', booking['created_at']],
      );
      return true;
    } catch (e) {
      // Will retry later via periodic sync
      return false;
    }
  }

  Future<void> _syncPendingBookings() async {
    try {
      final db = await DatabaseHelper().database;
      final unsynced = await db.query('bookings', where: 'is_synced = ?', whereArgs: [0]);
      for (final booking in unsynced) {
        await _syncBookingNow(Map<String, dynamic>.from(booking));
      }
      await _loadPendingBookings();
    } catch (e) {
      // Will retry
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    PlotModel? selectedPlot;
    for (final p in _plots) {
      if (p.id.toString() == _selectedPlotId) {
        selectedPlot = p;
        break;
      }
    }

    return GradientBackground(
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: AppBar(
          title: Text(
            l10n.assocOfflineTitle,
            style: const TextStyle(color: Color(0xFF1A237E)),
          ),
          iconTheme: const IconThemeData(color: Color(0xFF1A237E)),
          backgroundColor: Colors.transparent,
          elevation: 0,
          actions: [
            Container(
              margin: const EdgeInsets.only(right: 12),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              decoration: BoxDecoration(
                color: (_isOnline ? Colors.green : Colors.orange).withValues(alpha: 0.2),
                borderRadius: BorderRadius.circular(20),
                border: Border.all(
                  color: _isOnline ? Colors.green : Colors.orange,
                ),
              ),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(
                    _isOnline ? Icons.wifi : Icons.wifi_off,
                    size: 16,
                    color: _isOnline ? Colors.green : Colors.orange,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    _isOnline ? l10n.online : l10n.offline,
                    style: TextStyle(
                      color: _isOnline ? Colors.green : Colors.orange,
                      fontWeight: FontWeight.w600,
                      fontSize: 12,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        body: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Pending sync count
                if (_pendingBookings.any((b) => b['is_synced'] == 0))
                  GlassCard(
                    opacity: 0.1,
                    child: Row(
                      children: [
                        const Icon(Icons.sync_problem, color: Colors.orange, size: 24),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                l10n.assocOfflinePendingSync(_pendingBookings
                                    .where((b) => b['is_synced'] == 0)
                                    .length),
                                style: const TextStyle(
                                  color: Color(0xFF1A237E),
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              if (_isOnline)
                                Text(
                                  l10n.assocOfflineAutoSyncing,
                                  style: const TextStyle(color: Colors.green, fontSize: 12),
                                ),
                            ],
                          ),
                        ),
                        if (_isOnline)
                          TextButton(
                            onPressed: _syncPendingBookings,
                            child: Text(l10n.assocOfflineSyncNowCta, style: const TextStyle(color: Color(0xFF00796B))),
                          ),
                      ],
                    ),
                  ),

                const SizedBox(height: 16),

                // Colony & Plot Selection
                GlassCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l10n.assocOfflineSelectColonyPlotTitle,
                        style: const TextStyle(
                          color: Color(0xFF1A237E),
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(height: 16),
                      DropdownButtonFormField<String>(
                        initialValue: _selectedColonyId,
                        isExpanded: true,
                        hint: Text(
                          l10n.assocOfflineSelectColonyHint,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(color: Color(0xFF757575)),
                        ),
                        decoration: InputDecoration(
                          labelText: l10n.assocOfflineColonyLabel,
                          labelStyle: const TextStyle(color: Color(0xFF616161)),
                          filled: true,
                          fillColor: const Color(0xFFF5F5F5),
                          border: const OutlineInputBorder(),
                          enabledBorder: const OutlineInputBorder(
                            borderSide: BorderSide(color: Color(0xFFE0E0E0)),
                          ),
                        ),
                        dropdownColor: const Color(0xFF1A237E),
                        iconEnabledColor: const Color(0xFF1A237E),
                        style: const TextStyle(color: Color(0xFF1A237E)),
                        items: _colonies.map((colony) {
                          return DropdownMenuItem(
                            value: colony.id.toString(),
                            child: Text(
                              colony.name,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 14,
                              ),
                            ),
                          );
                        }).toList(),
                        // Closed field: navy text on the light fill.
                        // Menu items above are white on the navy dropdownColor.
                        selectedItemBuilder: (context) => _colonies
                            .map((colony) => Text(
                                  colony.name,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    color: Color(0xFF1A237E),
                                  ),
                                ))
                            .toList(),
                        onChanged: (value) {
                          setState(() => _selectedColonyId = value);
                          if (value != null) _loadPlots(value);
                        },
                        validator: (v) =>
                            v == null ? l10n.assocOfflineSelectColonyHint : null,
                      ),
                      const SizedBox(height: 12),
                      DropdownButtonFormField<String>(
                        initialValue: _selectedPlotId,
                        isExpanded: true,
                        hint: Text(
                          l10n.assocOfflineSelectPlotHint,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(color: Color(0xFF757575)),
                        ),
                        decoration: InputDecoration(
                          labelText: l10n.assocOfflinePlotLabel,
                          labelStyle: const TextStyle(color: Color(0xFF616161)),
                          filled: true,
                          fillColor: const Color(0xFFF5F5F5),
                          border: const OutlineInputBorder(),
                          enabledBorder: const OutlineInputBorder(
                            borderSide: BorderSide(color: Color(0xFFE0E0E0)),
                          ),
                        ),
                        dropdownColor: const Color(0xFF1A237E),
                        iconEnabledColor: const Color(0xFF1A237E),
                        style: const TextStyle(color: Color(0xFF1A237E)),
                        items: _plots.map((plot) {
                          return DropdownMenuItem(
                            value: plot.id.toString(),
                            child: Text(
                              _plotLabel(plot),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 13,
                              ),
                            ),
                          );
                        }).toList(),
                        // Same navy-on-light closed state as the colony field.
                        selectedItemBuilder: (context) => _plots
                            .map((plot) => Text(
                                  _plotLabel(plot),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    color: Color(0xFF1A237E),
                                    fontSize: 13,
                                  ),
                                ))
                            .toList(),
                        onChanged: (value) => setState(() => _selectedPlotId = value),
                        validator: (v) =>
                            v == null ? l10n.assocOfflineSelectPlotHint : null,
                      ),
                      if (selectedPlot != null) ...[
                        const SizedBox(height: 12),
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFF00796B).withValues(alpha: 0.1),
                            borderRadius: BorderRadius.circular(8),
                            border: Border.all(
                              color: const Color(0xFF00796B).withValues(alpha: 0.3),
                            ),
                          ),
                          child: Row(
                            children: [
                              Container(
                                width: 12,
                                height: 12,
                                decoration: BoxDecoration(
                                  color: _plotColor(selectedPlot.status),
                                  shape: BoxShape.circle,
                                ),
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      l10n.assocOfflinePlotNumber(
                                          selectedPlot.plotNumber),
                                      style: const TextStyle(color: Color(0xFF1A237E), fontWeight: FontWeight.w600),
                                    ),
                                    Text(
                                      '${selectedPlot.areaSqft.toStringAsFixed(0)} sqft - ${selectedPlot.status}',
                                      style: const TextStyle(color: Color(0xFF616161), fontSize: 12),
                                    ),
                                  ],
                                ),
                              ),
                              Text(
                                '₹${NumberFormat('#,##,###').format(selectedPlot.totalPrice)}',
                                style: const TextStyle(
                                  color: Color(0xFF00796B),
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ],
                  ),
                ),

                const SizedBox(height: 16),

                // Client Details
                GlassCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l10n.assocOfflineClientDetails,
                        style: const TextStyle(
                          color: Color(0xFF1A237E),
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(height: 16),
                      _buildTextField(_clientNameController, l10n.assocOfflineClientName, Icons.person, isRequired: true),
                      const SizedBox(height: 12),
                      _buildTextField(_clientPhoneController, l10n.fieldPhone, Icons.phone, keyboardType: TextInputType.phone),
                      const SizedBox(height: 12),
                      _buildTextField(_clientEmailController, l10n.emailOptional, Icons.email, keyboardType: TextInputType.emailAddress),
                      const SizedBox(height: 12),
                      _buildTextField(_tokenAmountController, l10n.assocOfflineTokenAmount, Icons.currency_rupee, keyboardType: TextInputType.number, isRequired: true),
                      const SizedBox(height: 12),
                      _buildTextField(_notesController, l10n.notesOptional, Icons.notes, maxLines: 2),
                    ],
                  ),
                ),

                const SizedBox(height: 24),

                // Submit Button
                SizedBox(
                  width: double.infinity,
                  height: 56,
                  child: ElevatedButton(
                    onPressed: _isSubmitting ? null : _submitBooking,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: const Color(0xFFFFD700),
                      foregroundColor: const Color(0xFF1A237E),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(16),
                      ),
                      elevation: 4,
                    ),
                    child: _isSubmitting
                        ? const SizedBox(
                            width: 24,
                            height: 24,
                            child: CircularProgressIndicator(
                              strokeWidth: 2.5,
                              color: Color(0xFF1A237E),
                            ),
                          )
                        : Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(_isOnline ? Icons.cloud_upload : Icons.save_alt,
                                  color: const Color(0xFF1A237E)),
                              const SizedBox(width: 8),
                              Text(
                                _isOnline ? l10n.assocOfflineSubmitBooking : l10n.assocOfflineSaveOffline,
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF1A237E),
                                ),
                              ),
                            ],
                          ),
                  ),
                ),

                const SizedBox(height: 24),

                // Pending bookings list
                if (_pendingBookings.isNotEmpty) ...[
                  Text(
                    l10n.assocOfflineRecentBookings(_pendingBookings.length),
                    style: const TextStyle(
                      color: Color(0xFF1A237E),
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  const SizedBox(height: 12),
                  ..._pendingBookings.take(10).map((booking) => _buildBookingTile(booking)),
                ],
                const SizedBox(height: 32),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildTextField(
    TextEditingController controller,
    String label,
    IconData icon, {
    TextInputType keyboardType = TextInputType.text,
    int maxLines = 1,
    bool isRequired = false,
  }) {
    final l10n = AppLocalizations.of(context);
    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      maxLines: maxLines,
      style: const TextStyle(color: Color(0xFF1A237E)),
      decoration: InputDecoration(
        labelText: label,
        labelStyle: const TextStyle(color: Color(0xFF616161)),
        prefixIcon: Icon(icon, color: const Color(0xFF757575)),
        filled: true,
        fillColor: const Color(0xFFF5F5F5),
        border: const OutlineInputBorder(),
        enabledBorder: const OutlineInputBorder(
          borderSide: BorderSide(color: Color(0xFFE0E0E0)),
        ),
        focusedBorder: const OutlineInputBorder(
          borderSide: BorderSide(color: Color(0xFFFFD700), width: 2),
        ),
      ),
      validator: (v) {
        // Only fields explicitly marked required are enforced - the old
        // check treated EVERY single-line field as required, so "Email
        // (optional)" was rejected as empty.
        if (isRequired && (v == null || v.trim().isEmpty)) {
          return l10n.requiredField;
        }
        return null;
      },
    );
  }

  Widget _buildBookingTile(Map<String, dynamic> booking) {
    final l10n = AppLocalizations.of(context);
    final isSynced = booking['is_synced'] == 1;
    final status = booking['status'] ?? 'offline';
    final date = (booking['created_at'] as String?) ?? '';

    return GlassCard(
      opacity: 0.08,
      margin: const EdgeInsets.only(bottom: 8),
      padding: const EdgeInsets.all(12),
      child: Row(
        children: [
          Container(
            width: 10,
            height: 10,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: isSynced ? Colors.green : Colors.orange,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  (booking['client_name'] as String?) ?? l10n.unknownLabel,
                  style: const TextStyle(color: Color(0xFF1A237E), fontWeight: FontWeight.w600),
                ),
                Text(
                  l10n.assocOfflinePlotTokenLine(
                    '${booking['plot_id'] ?? "N/A"}',
                    '${booking['token_amount'] ?? 0}',
                  ),
                  style: const TextStyle(color: Color(0xFF616161), fontSize: 12),
                ),
              ],
            ),
          ),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: (isSynced ? Colors.green : Colors.orange).withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  isSynced ? l10n.assocOfflineSynced : status.toString().toUpperCase(),
                  style: TextStyle(
                    color: isSynced ? Colors.green : Colors.orange,
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
              if (date.isNotEmpty)
                Text(
                  _formatDate(date),
                  style: const TextStyle(color: Color(0xFF757575), fontSize: 10),
                ),
            ],
          ),
        ],
      ),
    );
  }

  String _plotLabel(PlotModel plot) {
    return '${plot.plotNumber} - ${plot.areaSqft.toStringAsFixed(0)} sqft - ₹${NumberFormat('#,##,###').format(plot.totalPrice)}';
  }

  Color _plotColor(String status) {
    switch (status.toLowerCase()) {
      case 'available':
        return AppTheme.plotAvailable;
      case 'hold':
        return AppTheme.plotHold;
      case 'booked':
        return AppTheme.plotBooked;
      case 'sold':
        return AppTheme.plotSold;
      default:
        return Colors.grey;
    }
  }

  String _formatDate(String dateStr) {
    try {
      final dt = DateTime.parse(dateStr);
      return DateFormat('dd MMM, hh:mm a').format(dt);
    } catch (_) {
      return dateStr;
    }
  }
}
