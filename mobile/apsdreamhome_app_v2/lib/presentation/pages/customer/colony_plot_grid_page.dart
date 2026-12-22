import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../core/constants/app_constants.dart';
import '../../../core/localization/app_localizations.dart';
import '../../../core/theme/app_theme.dart';
import '../../../data/services/colony_service.dart';
import '../../../data/models/plot_model.dart';
import '../ai/ai_chatbot_page.dart';

class ColonyPlotGridPage extends ConsumerStatefulWidget {
  final int colonyId;
  final String colonyName;

  const ColonyPlotGridPage({
    super.key,
    required this.colonyId,
    required this.colonyName,
  });

  @override
  ConsumerState<ColonyPlotGridPage> createState() => _ColonyPlotGridPageState();
}

class _ColonyPlotGridPageState extends ConsumerState<ColonyPlotGridPage> {
  String _selectedStatus = 'all';
  final _searchController = TextEditingController();

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final plotsAsync = ref.watch(plotsProvider(widget.colonyId.toString()));

    return Scaffold(
      appBar: AppBar(
        title: Text(
          widget.colonyName,
          style: const TextStyle(fontFamily: 'Inter', fontWeight: FontWeight.w600),
        ),
        backgroundColor: AppTheme.primaryColor,
        foregroundColor: Colors.white,
      ),
      body: plotsAsync.when(
        data: (plots) => _buildBody(plots),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (e, _) => Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                const Icon(Icons.error_outline, size: 44, color: Colors.grey),
                const SizedBox(height: 12),
                Text(
                  l10n.couldNotLoadPlots,
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Colors.grey.shade600),
                ),
                const SizedBox(height: 16),
                ElevatedButton(
                  onPressed: () => ref.invalidate(plotsProvider(widget.colonyId.toString())),
                  child: Text(l10n.retry),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildBody(List<PlotModel> plots) {
    final l10n = AppLocalizations.of(context);
    final counts = <String, int>{};
    for (final p in plots) {
      counts[p.status] = (counts[p.status] ?? 0) + 1;
    }
    final available = counts['available'] ?? 0;
    final positive = plots.map((p) => p.pricePerSqft).where((v) => v > 0).toList();
    final minPpsf = positive.isEmpty
        ? 0.0
        : positive.reduce((a, b) => a < b ? a : b);
    final filtered = _selectedStatus == 'all'
        ? plots
        : plots.where((p) => p.status == _selectedStatus).toList();
    final total = plots.length;
    final priceLine = minPpsf > 0
        ? ' · ${l10n.priceFromSqft(minPpsf.toStringAsFixed(0))}'
        : '';

    return Column(
      children: [
        Container(
          width: double.infinity,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          color: Colors.grey.shade100,
          child: Text(
            '${l10n.plotsSummary('$total', '$available')}$priceLine',
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w600,
              color: Colors.grey.shade700,
            ),
          ),
        ),
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 2),
          child: TextField(
            controller: _searchController,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(
              hintText: l10n.searchPlotNumber,
              prefixIcon: const Icon(Icons.search, size: 20),
              isDense: true,
              filled: true,
              fillColor: Colors.grey.shade100,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
                borderSide: BorderSide.none,
              ),
              contentPadding: const EdgeInsets.symmetric(vertical: 10),
            ),
          ),
        ),
        SizedBox(
          height: 46,
          child: ListView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
            children: [
              _filterChip('all', l10n.filterAll, plots.length, AppTheme.primaryColor),
              _filterChip(
                  'available', l10n.availableLabel, counts['available'] ?? 0, AppTheme.plotAvailable),
              _filterChip('hold', l10n.holdLabel, counts['hold'] ?? 0, AppTheme.plotHold),
              _filterChip(
                  'booked', l10n.bookedLabel, counts['booked'] ?? 0, AppTheme.plotBooked),
              _filterChip('sold', l10n.soldLabel, counts['sold'] ?? 0, AppTheme.plotSold),
            ],
          ),
        ),
        Expanded(child: _buildGroupedGrid(filtered)),
      ],
    );
  }

  Widget _filterChip(String value, String label, int count, Color color) {
    final selected = _selectedStatus == value;
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: FilterChip(
        label: Text('$label · $count'),
        selected: selected,
        onSelected: (_) => setState(() => _selectedStatus = value),
        selectedColor: color.withValues(alpha: 0.2),
        checkmarkColor: color,
        labelStyle: TextStyle(
          fontSize: 12,
          fontWeight: selected ? FontWeight.w600 : FontWeight.w500,
          color: selected ? color : Colors.grey.shade700,
        ),
        side: BorderSide(color: color.withValues(alpha: 0.4)),
      ),
    );
  }

  /// Block key derived from the plot number ("A-001" -> A, "RN-C-002" -> C).
  String _blockOf(PlotModel plot) {
    for (final seg in plot.plotNumber.split('-')) {
      if (seg.length == 1 && RegExp(r'^[A-Za-z]$').hasMatch(seg)) {
        return seg.toUpperCase();
      }
    }
    final m = RegExp(r'^([A-Za-z]+)').firstMatch(plot.plotNumber);
    return m?.group(1)?.toUpperCase() ?? 'Plots';
  }

  int _plotSeq(PlotModel plot) {
    final nums = RegExp(r'\d+').allMatches(plot.plotNumber).toList();
    if (nums.isEmpty) return 0;
    return int.tryParse(nums.last.group(0)!) ?? 0;
  }

  Color _statusColorOf(String status) {
    switch (status) {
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

  String _compactPrice(double v) {
    if (v >= 10000000) return '₹${(v / 10000000).toStringAsFixed(2)} Cr';
    if (v >= 100000) return '₹${(v / 100000).toStringAsFixed(1)} L';
    if (v >= 1000) return '₹${(v / 1000).toStringAsFixed(0)}k';
    return '₹${v.toStringAsFixed(0)}';
  }

  Widget _buildGroupedGrid(List<PlotModel> plots) {
    final l10n = AppLocalizations.of(context);
    final query = _searchController.text.trim().toLowerCase();
    var visible = plots;
    if (query.isNotEmpty) {
      visible = visible
          .where((p) => p.plotNumber.toLowerCase().contains(query))
          .toList();
    }
    if (visible.isEmpty) {
      return Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.search_off, size: 44, color: Colors.grey.shade400),
            const SizedBox(height: 10),
            Text(
              query.isNotEmpty
                  ? l10n.noPlotsMatching(query)
                  : l10n.noPlotsInView,
              style: TextStyle(
                  fontFamily: 'Inter',
                  fontSize: 15,
                  color: Colors.grey.shade600),
            ),
          ],
        ),
      );
    }

    final byBlock = <String, List<PlotModel>>{};
    for (final p in visible) {
      (byBlock[_blockOf(p)] ??= []).add(p);
    }
    for (final list in byBlock.values) {
      list.sort((a, b) => _plotSeq(a).compareTo(_plotSeq(b)));
    }
    final blocks = byBlock.keys.toList()..sort();

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
      children: [
        for (final block in blocks) ...[
          _blockHeader(block, byBlock[block]!),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            gridDelegate:
                const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 4,
              mainAxisSpacing: 8,
              crossAxisSpacing: 8,
              childAspectRatio: 0.9,
            ),
            itemCount: byBlock[block]!.length,
            itemBuilder: (_, i) => _plotTile(byBlock[block]![i]),
          ),
          const SizedBox(height: 18),
        ],
      ],
    );
  }

  /// Groups numbers that collide after zero-padding normalization
  /// ("A-001" vs "A-1") - the dev-import left two series; only the owner
  /// can decide which one is canonical, so the UI flags them honestly.
  int _nearDuplicateGroups(List<PlotModel> blockPlots) {
    final seen = <String, Set<String>>{};
    for (final p in blockPlots) {
      final key = p.plotNumber.toUpperCase().replaceAllMapped(
          RegExp(r'\d+'), (m) => (int.tryParse(m[0]!) ?? 0).toString());
      (seen[key] ??= <String>{}).add(p.plotNumber);
    }
    return seen.values.where((s) => s.length > 1).length;
  }

  Widget _blockHeader(String block, List<PlotModel> blockPlots) {
    final l10n = AppLocalizations.of(context);
    final available =
        blockPlots.where((p) => p.status == 'available').length;
    final prices =
        blockPlots.map((p) => p.pricePerSqft).where((v) => v > 0).toList();
    final minPpsf =
        prices.isEmpty ? 0.0 : prices.reduce((a, b) => a < b ? a : b);
    final nearDup = _nearDuplicateGroups(blockPlots);
    final total = blockPlots.length;
    final priceLine = minPpsf > 0
        ? ' · ${l10n.priceFromSqft(minPpsf.toStringAsFixed(0))}'
        : '';
    return Padding(
      padding: const EdgeInsets.only(top: 6, bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                l10n.blockHeader(block),
                style: const TextStyle(
                  fontFamily: 'Inter',
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  '${l10n.plotsSummary('$total', '$available')}$priceLine',
                  style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
          if (nearDup > 0)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(
                l10n.nearDuplicateWarning('$nearDup'),
                style: const TextStyle(fontSize: 10.5, color: Color(0xFF92400E)),
              ),
            ),
        ],
      ),
    );
  }

  Widget _plotTile(PlotModel plot) {
    final l10n = AppLocalizations.of(context);
    final color = _statusColorOf(plot.status);
    final dark = color.computeLuminance() <= 0.35;
    final fg = dark ? Colors.white : const Color(0xFF0B194C);
    return Material(
      color: dark ? color : color.withValues(alpha: 0.18),
      borderRadius: BorderRadius.circular(10),
      child: InkWell(
        borderRadius: BorderRadius.circular(10),
        onTap: () => _showPlotDetail(plot),
        child: Container(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(10),
            border: Border.all(
              color: color,
              width: dark ? 0 : 1.2,
            ),
          ),
          padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 6),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Flexible(
                    child: Text(
                      // Full number, not just the sequence: the data has
                      // near-duplicates like A-001 vs A-01 which looked
                      // identical as bare sequences.
                      plot.plotNumber,
                      style: TextStyle(
                        fontFamily: 'Inter',
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: fg,
                      ),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  if (plot.isCorner == true) ...[
                    const SizedBox(width: 2),
                    Icon(Icons.star, size: 11, color: fg),
                  ],
                ],
              ),
              Text(
                l10n.sqftValue(plot.areaSqft.toStringAsFixed(0)),
                style: TextStyle(
                  fontFamily: 'Inter',
                  fontSize: 10,
                  color: fg.withValues(alpha: 0.75),
                ),
              ),
              Text(
                _compactPrice(plot.totalPrice),
                style: TextStyle(
                  fontFamily: 'Inter',
                  fontSize: 10,
                  fontWeight: FontWeight.w600,
                  color: fg,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  void _showPlotDetail(PlotModel plot) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) => PlotDetailBottomSheet(plot: plot),
    );
  }
}

class PlotDetailBottomSheet extends StatelessWidget {
  final PlotModel plot;

  const PlotDetailBottomSheet({super.key, required this.plot});

  Color get _statusColor {
    switch (plot.status) {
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

  String get _statusLabel {
    final l10n = AppLocalizations.current;
    switch (plot.status) {
      case 'available':
        return l10n.availableLabel;
      case 'hold':
        return l10n.onHoldStatus;
      case 'booked':
        return l10n.bookedLabel;
      case 'sold':
        return l10n.soldLabel;
      default:
        return plot.status;
    }
  }

  @override
  Widget build(BuildContext context) {
    return DraggableScrollableSheet(
      initialChildSize: 0.6,
      minChildSize: 0.3,
      maxChildSize: 0.9,
      expand: false,
      builder: (context, scrollController) {
        final l10n = AppLocalizations.of(context);
        return Container(
          decoration: const BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
          ),
          child: ListView(
            controller: scrollController,
            padding: const EdgeInsets.all(20),
            children: [
              // Handle bar
              Center(
                child: Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: Colors.grey.shade300,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ),
              const SizedBox(height: 20),

              // Plot number + status badge
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    l10n.plotWithNumber(plot.plotNumber),
                    style: const TextStyle(fontFamily: 'Inter', 
                      fontSize: 22,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.primaryColor,
                    ),
                  ),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: _statusColor.withValues(alpha: 0.15),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: _statusColor, width: 1),
                    ),
                    child: Text(
                      _statusLabel,
                      style: TextStyle(fontFamily: 'Inter', 
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                        color: _statusColor,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                plot.colonyName,
                style: TextStyle(fontFamily: 'Inter', 
                  fontSize: 14,
                  color: Colors.grey.shade600,
                ),
              ),
              const SizedBox(height: 20),

              // Details grid
              _detailRow(Icons.straighten, l10n.areaLabel,
                  l10n.sqftValue(plot.areaSqft.toStringAsFixed(0))),
              _detailRow(Icons.explore, l10n.facingLabel, plot.facing),
              if (plot.frontWidth != null && plot.depth != null)
                _detailRow(
                    Icons.aspect_ratio,
                    l10n.dimensionsLabel,
                    l10n.dimensionsValue(
                        plot.frontWidth!.toStringAsFixed(0),
                        plot.depth!.toStringAsFixed(0))),
              if (plot.shape != null)
                _detailRow(Icons.category, l10n.shapeLabel, plot.shape!),
              const Divider(height: 24),

              // Price
              _detailRow(
                Icons.currency_rupee,
                l10n.basePriceLabel,
                '₹${plot.basePrice.toStringAsFixed(0)}',
              ),
              if (plot.totalPrice != plot.basePrice)
                _detailRow(
                  Icons.price_check,
                  l10n.finalPriceLabel,
                  '₹${plot.totalPrice.toStringAsFixed(0)}',
                  valueColor: AppTheme.primaryColor,
                  valueWeight: FontWeight.w700,
                ),
              const Divider(height: 24),

              // Premium flags
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  if (plot.isCorner == true)
                    _premiumBadge(l10n.cornerPlotBadge, Icons.star),
                  if (plot.isParkFacing == true)
                    _premiumBadge(l10n.parkFacingBadge, Icons.park),
                  if (plot.isMainRoadFacing == true)
                    _premiumBadge(l10n.mainRoadBadge, Icons.route),
                ],
              ),

              // Booked info
              if (plot.status == 'booked' && plot.bookedByName != null) ...[
                const Divider(height: 24),
                _detailRow(Icons.person, l10n.bookedByLabel, plot.bookedByName!),
                if (plot.bookedAt != null)
                  _detailRow(
                      Icons.calendar_today,
                      l10n.bookedOnLabel,
                      '${plot.bookedAt!.day}/${plot.bookedAt!.month}/${plot.bookedAt!.year}'),
              ],

              // Hold info
              if (plot.status == 'hold' && plot.holdUntil != null) ...[
                const Divider(height: 24),
                _detailRow(Icons.access_time, l10n.holdUntilLabel,
                    '${plot.holdUntil!.day}/${plot.holdUntil!.month}/${plot.holdUntil!.year} ${plot.holdUntil!.hour}:${plot.holdUntil!.minute.toString().padLeft(2, '0')}'),
              ],

              const SizedBox(height: 20),

              // Deal & Booking Actions
              if (plot.status == 'available') ...[
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () {
                          Navigator.pop(context);
                          final msg = Uri.encodeComponent(
                            l10n.whatsappDealMessage(plot.plotNumber,
                                plot.colonyName, plot.formattedPrice),
                          );
                          launchUrl(
                            Uri.parse('https://wa.me/919277121112?text=$msg'),
                            mode: LaunchMode.externalApplication,
                          );
                        },
                        icon: const Icon(Icons.chat, color: Color(0xFF25D366), size: 18),
                        label: Text(l10n.whatsappDeal, style: const TextStyle(color: Color(0xFF0B194C))),
                        style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFF25D366), width: 1.5),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: ElevatedButton(
                        onPressed: () {
                          Navigator.pop(context);
                          context.push(
                            '/booking',
                            extra: {
                              'plotId': plot.id,
                              'colonyId': plot.colonyId,
                              'plotNumber': plot.plotNumber,
                              'amount': plot.totalPrice,
                            },
                          );
                        },
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppTheme.primaryColor,
                          foregroundColor: Colors.white,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        child: Text(
                          l10n.bookPlotTitle,
                          style: const TextStyle(fontFamily: 'Inter', 
                            fontSize: 15,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: () {
                      Navigator.pop(context);
                      final pdfUrl = '${AppConstants.baseUrl}/plots/${plot.id}/quotation-pdf';
                      launchUrl(
                        Uri.parse(pdfUrl),
                        mode: LaunchMode.externalApplication,
                      );
                    },
                    icon: const Icon(Icons.picture_as_pdf_outlined, color: Color(0xFF0284C7), size: 18),
                    label: Text(l10n.downloadCostSheet, style: const TextStyle(color: Color(0xFF0284C7), fontWeight: FontWeight.w600)),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0284C7), width: 1.2),
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
                const SizedBox(height: 6),
                SizedBox(
                  width: double.infinity,
                  child: TextButton.icon(
                    onPressed: () {
                      Navigator.pop(context);
                      context.push('/plot-detail/${plot.id}');
                    },
                    icon: const Icon(Icons.info_outline, size: 16),
                    label: Text(l10n.viewFullSpecsEmi),
                  ),
                ),
                const SizedBox(height: 6),
                SizedBox(
                  width: double.infinity,
                  child: TextButton.icon(
                    onPressed: () {
                      final nav = Navigator.of(context);
                      nav.pop();
                      nav.push(
                        MaterialPageRoute(
                          builder: (_) => AIChatbotPage(
                            contextType: 'plot',
                            contextId: int.tryParse(plot.id),
                            contextLabel: '${l10n.plotWithNumber(plot.plotNumber)}${plot.colonyName.isNotEmpty ? ', ${plot.colonyName}' : ''}',
                          ),
                        ),
                      );
                    },
                    icon: const Icon(Icons.auto_awesome, size: 16),
                    label: Text(l10n.askAiAboutPlot),
                  ),
                ),
              ] else ...[
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: () {
                      Navigator.pop(context);
                      final pdfUrl = '${AppConstants.baseUrl}/plots/${plot.id}/quotation-pdf';
                      launchUrl(
                        Uri.parse(pdfUrl),
                        mode: LaunchMode.externalApplication,
                      );
                    },
                    icon: const Icon(Icons.picture_as_pdf_outlined, color: Color(0xFF0284C7), size: 18),
                    label: Text(l10n.downloadCostSheet, style: const TextStyle(color: Color(0xFF0284C7), fontWeight: FontWeight.w600)),
                    style: OutlinedButton.styleFrom(
                      side: const BorderSide(color: Color(0xFF0284C7), width: 1.2),
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: () {
                      Navigator.pop(context);
                      final msg = Uri.encodeComponent(
                        l10n.whatsappWaitingMessage(
                            plot.plotNumber, plot.colonyName),
                      );
                      launchUrl(
                        Uri.parse('https://wa.me/919277121112?text=$msg'),
                        mode: LaunchMode.externalApplication,
                      );
                    },
                    icon: const Icon(Icons.phone_outlined, size: 18),
                    label: Text(l10n.enquireWaitingList),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 12),
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  width: double.infinity,
                  child: TextButton.icon(
                    onPressed: () {
                      final nav = Navigator.of(context);
                      nav.pop();
                      nav.push(
                        MaterialPageRoute(
                          builder: (_) => AIChatbotPage(
                            contextType: 'plot',
                            contextId: int.tryParse(plot.id),
                            contextLabel: '${l10n.plotWithNumber(plot.plotNumber)}${plot.colonyName.isNotEmpty ? ', ${plot.colonyName}' : ''}',
                          ),
                        ),
                      );
                    },
                    icon: const Icon(Icons.auto_awesome, size: 16),
                    label: Text(l10n.askAiAboutPlot),
                  ),
                ),
              ],
            ],
          ),
        );
      },
    );
  }

  Widget _detailRow(IconData icon, String label, String value,
      {Color? valueColor, FontWeight? valueWeight}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 6),
      child: Row(
        children: [
          Icon(icon, size: 18, color: Colors.grey.shade500),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              label,
              style: TextStyle(fontFamily: 'Inter', 
                fontSize: 14,
                color: Colors.grey.shade600,
              ),
            ),
          ),
          Text(
            value,
            style: TextStyle(fontFamily: 'Inter', 
              fontSize: 14,
              fontWeight: valueWeight ?? FontWeight.w600,
              color: valueColor ?? Colors.black87,
            ),
          ),
        ],
      ),
    );
  }

  Widget _premiumBadge(String label, IconData icon) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: AppTheme.accentColor.withValues(alpha: 0.15),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
            color: AppTheme.accentColor.withValues(alpha: 0.4), width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 14, color: AppTheme.accentColor),
          const SizedBox(width: 4),
          Text(
            label,
            style: TextStyle(fontFamily: 'Inter', 
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: Colors.orange.shade800,
            ),
          ),
        ],
      ),
    );
  }
}

