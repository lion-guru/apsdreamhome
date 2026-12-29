import 'dart:io';
import 'package:flutter/material.dart';
import '../../../core/localization/app_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:printing/printing.dart';

import '../../../data/services/receipt_service.dart';
import '../../../core/utils/parse_helpers.dart';

/// Receipt View Page - Preview, Print, Share receipts
class ReceiptViewPage extends ConsumerStatefulWidget {
  final Map<String, dynamic>? receiptData;
  final String? receiptType;

  const ReceiptViewPage({
    super.key,
    this.receiptData,
    this.receiptType,
  });

  @override
  ConsumerState<ReceiptViewPage> createState() => _ReceiptViewPageState();
}

class _ReceiptViewPageState extends ConsumerState<ReceiptViewPage> {
  final ReceiptService _receiptService = ReceiptService();
  File? _pdfFile;
  bool _isGenerating = false;
  bool _isPrinting = false;

  @override
  void initState() {
    super.initState();
    _generateReceipt();
  }

  Future<void> _generateReceipt() async {
    setState(() => _isGenerating = true);

    try {
      final type = widget.receiptType ?? 'emi';
      if (widget.receiptData == null) {
        if (mounted) {
          setState(() => _isGenerating = false);
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text(AppLocalizations.of(context).noReceiptDataAvailable),
              backgroundColor: Colors.red,
            ),
          );
        }
        return;
      }
      final data = widget.receiptData!;

      switch (type) {
        case 'emi':
          _pdfFile = await _receiptService.generateEMIReceipt(
            receiptNumber: (data['receiptNumber'] as String?) ?? 'EMI-${DateTime.now().millisecondsSinceEpoch}',
            customerName: (data['customerName'] as String?) ?? 'Customer Name',
            customerAddress: (data['customerAddress'] as String?) ?? 'Address',
            customerPhone: (data['customerPhone'] as String?) ?? 'Phone',
            bookingId: (data['bookingId'] as String?) ?? 'B001',
            plotNumber: (data['plotNumber'] as String?) ?? 'P-001',
            colonyName: (data['colonyName'] as String?) ?? 'Colony Name',
            emiNumber: data['emiNumber'] == null ? 1 : parseInt(data['emiNumber']),
            totalEMIs: data['totalEMIs'] == null ? 36 : parseInt(data['totalEMIs']),
            emiAmount: data['emiAmount'] == null ? 5000.0 : parseDouble(data['emiAmount']),
            lateFee: parseDouble(data['lateFee']),
            totalPaid: data['totalPaid'] == null ? 5000.0 : parseDouble(data['totalPaid']),
            paymentDate: (data['paymentDate'] as DateTime?) ?? DateTime.now(),
            paymentMode: (data['paymentMode'] as String?) ?? 'Cash',
            transactionId: data['transactionId'] as String?,
            chequeNumber: data['chequeNumber'] as String?,
            collectedBy: (data['collectedBy'] as String?) ?? 'Agent Name',
            agentName: data['agentName'] as String?,
          );
          break;
        case 'booking':
          _pdfFile = await _receiptService.generateBookingReceipt(
            bookingId: (data['bookingId'] as String?) ?? 'B001',
            customerName: (data['customerName'] as String?) ?? 'Customer Name',
            customerAddress: (data['customerAddress'] as String?) ?? 'Address',
            customerPhone: (data['customerPhone'] as String?) ?? 'Phone',
            customerEmail: (data['customerEmail'] as String?) ?? 'email@example.com',
            plotNumber: (data['plotNumber'] as String?) ?? 'P-001',
            colonyName: (data['colonyName'] as String?) ?? 'Colony Name',
            plotSize: (data['plotSize'] as String?) ?? '100 sq yd',
            plotPrice: data['plotPrice'] == null ? 2500000.0 : parseDouble(data['plotPrice']),
            bookingAmount: data['bookingAmount'] == null ? 250000.0 : parseDouble(data['bookingAmount']),
            totalPrice: data['totalPrice'] == null ? 2500000.0 : parseDouble(data['totalPrice']),
            emiAmount: data['emiAmount'] == null ? 7500.0 : parseDouble(data['emiAmount']),
            totalEMIs: data['totalEMIs'] == null ? 36 : parseInt(data['totalEMIs']),
            bookingDate: (data['bookingDate'] as DateTime?) ?? DateTime.now(),
            paymentMode: (data['paymentMode'] as String?) ?? 'Online',
            transactionId: (data['transactionId'] as String?) ?? 'TXN123456',
            salesPerson: (data['salesPerson'] as String?) ?? 'Sales Executive',
            salesPersonPhone: (data['salesPersonPhone'] as String?) ?? '9876543210',
          );
          break;
      }

      if (_pdfFile != null) {
        AppLogger.info('Receipt generated: ${_pdfFile!.path}');
      }
    } catch (e) {
      AppLogger.error('Error generating receipt', e);
    } finally {
      setState(() => _isGenerating = false);
    }
  }


  Future<void> _printReceipt() async {
    if (_pdfFile == null) return;

    setState(() => _isPrinting = true);
    
    try {
      await _receiptService.printReceipt(_pdfFile!);
    } catch (e) {
      AppLogger.error('Error printing receipt', e);
    } finally {
      setState(() => _isPrinting = false);
    }
  }

  Future<void> _shareReceipt() async {
    if (_pdfFile == null) return;

    try {
      await _receiptService.shareReceipt(
        _pdfFile!,
        text: AppLocalizations.current.paymentReceiptShareText,
      );
    } catch (e) {
      AppLogger.error('Error sharing receipt', e);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).receiptTitle),
        actions: [
          IconButton(
            icon: const Icon(Icons.share),
            onPressed: _shareReceipt,
          ),
        ],
      ),
      body: _isGenerating
          ? Center(
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  const CircularProgressIndicator(),
                  const SizedBox(height: 16),
                  Text(AppLocalizations.of(context).generatingReceipt),
                ],
              ),
            )
          : _pdfFile == null
              ? Center(
                  child: Text(AppLocalizations.of(context).failedToGenerateReceipt),
                )
              : PdfPreview(
                  build: (format) => _pdfFile!.readAsBytes(),
                  allowPrinting: true,
                  allowSharing: true,
                  canChangePageFormat: false,
                  canChangeOrientation: false,
                  canDebug: false,
                ),
      bottomNavigationBar: _pdfFile == null
          ? null
          : SafeArea(
              child: Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.1),
                      blurRadius: 10,
                      offset: const Offset(0, -5),
                    ),
                  ],
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: ElevatedButton.icon(
                            onPressed: _isPrinting ? null : _printReceipt,
                            icon: _isPrinting
                                ? const SizedBox(
                                    width: 20,
                                    height: 20,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                    ),
                                  )
                                : const Icon(Icons.print),
                            label: Text(_isPrinting ? 'Printing...' : 'Print'),
                            style: ElevatedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(vertical: 16),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: _shareReceipt,
                            icon: const Icon(Icons.share),
                            label: Text(AppLocalizations.of(context).sharePdf),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(vertical: 16),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () {
                              // Direct Drive upload needs Google credentials
                              // configured by the manager (currently
                              // placeholders). The honest path that works
                              // today: Share PDF -> choose Drive there.
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(AppLocalizations.of(context).driveUploadNotSetUpUseSharePdf),
                                ),
                              );
                            },
                            icon: const Icon(Icons.cloud_upload),
                            label: Text(AppLocalizations.of(context).saveToDrive),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(vertical: 16),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () {
                              // Send via WhatsApp
                              _receiptService.shareReceipt(
                                _pdfFile!,
                                text: AppLocalizations.of(context).yourApsDreamHomeReceipt,
                              );
                            },
                            icon: const Icon(Icons.message),
                            label: const Text('WhatsApp'),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(vertical: 16),
                              foregroundColor: Colors.green,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
    );
  }
}

// Simple logger class for the import
class AppLogger {
  static void info(String message) {
    debugPrint('INFO: $message');
  }

  static void error(String message, [dynamic error]) {
    debugPrint('ERROR: $message ${error ?? ''}');
  }

  static void warning(String message) {
    debugPrint('WARNING: $message');
  }
}
