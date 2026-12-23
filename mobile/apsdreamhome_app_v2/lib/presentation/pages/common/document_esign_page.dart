import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/services/api_service.dart';
import '../../../core/localization/app_localizations.dart';

class DocumentEsignPage extends StatefulWidget {
  const DocumentEsignPage({super.key});

  @override
  State<DocumentEsignPage> createState() => _DocumentEsignPageState();
}

class _DocumentEsignPageState extends State<DocumentEsignPage> {
  final ApiService _apiService = ApiService();
  final _scrollController = ScrollController();
  final _searchController = TextEditingController();
  bool _isLoading = false;
  List<dynamic> _documents = [];
  String _searchQuery = '';
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _loadDocuments();
  }

  @override
  void dispose() {
    _scrollController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _loadDocuments() async {
    setState(() => _isLoading = true);
    try {
      final response = await _apiService.request(
        method: 'GET',
        endpoint: 'document-esign',
      );

       final dynamic data = response['data'];
      // Backend wraps as {data: {documents: [...]}} — unwrap that shape
      // (previously the list always rendered empty).
      final List<dynamic> docs = data is List
          ? List<dynamic>.from(data)
          : (data is Map && data['documents'] is List
              ? List<dynamic>.from(data['documents'] as List)
              : (response['documents'] is List
                  ? List<dynamic>.from(response['documents'] as List)
                  : <dynamic>[]));
      setState(() {
        _documents = docs;
        _isLoading = false;
        _errorMessage = null;
      });
    } catch (e) {
      setState(() {
        _errorMessage = AppLocalizations.current.eSignLoadHint;
        _isLoading = false;
        _documents = [];
      });
    }
  }

  Widget _buildDocumentList() {
    final l10n = AppLocalizations.current;
    if (_isLoading) {
      return const Center(child: CircularProgressIndicator());
    }

      final filteredDocs = _searchQuery.isNotEmpty
        ? _documents.where((dynamic doc) {
            final title = (doc as Map<String, dynamic>)['title']?.toString() ?? '';
            final docType = doc['document_type']?.toString() ?? '';
            return title.toLowerCase().contains(_searchQuery.toLowerCase()) ||
                docType.toLowerCase().contains(_searchQuery.toLowerCase());
          }).toList()
        : _documents;

    if (filteredDocs.isEmpty) {
      return _buildEmptyState();
    }

    return ListView.builder(
      controller: _scrollController,
      padding: const EdgeInsets.all(16),
      itemCount: filteredDocs.length,
      itemBuilder: (context, index) {
        final doc = filteredDocs[index];
        final dynamic status = doc['status'] ?? 'pending';
        final bool isSigned = status is String && status == 'signed';

        return Card(
          margin: const EdgeInsets.only(bottom: 12),
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: isSigned ? Colors.green.shade100 : Colors.orange.shade100,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    isSigned ? l10n.docStatusSigned : l10n.pendingStatus,
                    style: TextStyle(
                      color: isSigned ? Colors.green : Colors.orange,
                      fontSize: 12,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        doc['title']?.toString() ?? l10n.eSignUntitled,
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        l10n.eSignTypeLine(doc['document_type']?.toString() ?? 'N/A'),
                        style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        l10n.eSignCreatedLine(doc['created_at']?.toString() ?? 'N/A'),
                        style: TextStyle(fontSize: 12, color: Colors.grey.shade500),
                      ),
                    ],
                  ),
                ),
                ElevatedButton(
                  onPressed: isSigned
                      ? null
                      : () => _navigateToDetail(doc as Map<String, dynamic>),
                  child: isSigned
                      ? Text(l10n.docStatusSigned)
                      : Text(l10n.eSignNowAction),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  void _navigateToDetail(Map<String, dynamic> doc) {
    final dynamic docId = doc['id'];
    final String idStr = docId is String ? docId : docId?.toString() ?? '';
    final int docIdInt = int.tryParse(idStr) ?? 0;

    GoRouter.of(context).go('/document-esign/$docIdInt', extra: {
      'title': doc['title']?.toString() ??
          AppLocalizations.current.eSignDocumentFallback,
    });
  }

  Widget _buildEmptyState() {
    final l10n = AppLocalizations.current;
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.description_outlined, size: 64, color: Colors.grey.shade300),
          const SizedBox(height: 16),
          Text(l10n.eSignEmptyTitle, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600, color: AppTheme.textPrimaryLight)),
          const SizedBox(height: 8),
          Text(l10n.eSignEmptyHint, style: TextStyle(fontSize: 13, color: Colors.grey.shade500)),
          if (_errorMessage != null) ...[
            const SizedBox(height: 12),
            Text(_errorMessage!, style: const TextStyle(color: Colors.red, fontSize: 12)),
          ],
        ],
      ),
    );
  }

  Widget _buildSearchBar() {
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
      child: TextField(
        controller: _searchController,
        onChanged: (value) => setState(() => _searchQuery = value),
        style: const TextStyle(fontSize: 14),
        decoration: InputDecoration(
          hintText: AppLocalizations.current.eSignSearchHint,
          prefixIcon: const Icon(Icons.search, size: 20, color: AppTheme.primaryColor),
          suffixIcon: _searchQuery.isNotEmpty
              ? IconButton(
                  icon: const Icon(Icons.clear, size: 18),
                  onPressed: () {
                    _searchController.clear();
                    setState(() => _searchQuery = '');
                  },
                )
              : null,
          filled: true,
          fillColor: AppTheme.surfaceColor,
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
          contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(AppLocalizations.of(context).documentsLabel),
      ),
      body: Column(children: [_buildSearchBar(), Expanded(child: _buildDocumentList())]),
    );
  }
}