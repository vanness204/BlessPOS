import 'package:material_ui/material_ui.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/utils/api_number.dart';

class SubscriptionPage extends StatefulWidget {
  const SubscriptionPage({super.key});

  @override
  State<SubscriptionPage> createState() => _SubscriptionPageState();
}

class _SubscriptionPageState extends State<SubscriptionPage> {
  final referenceController = TextEditingController();
  bool loading = true;
  bool submitting = false;
  String? error;
  Map<String, dynamic> data = {};
  int? selectedPlanId;
  String paymentMethod = 'cash';

  List<Map<String, dynamic>> get plans =>
      (data['plans'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .toList();

  List<Map<String, dynamic>> get requests =>
      (data['requests'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .toList();

  Map<String, dynamic> get bankAccount =>
      data['bank_account'] is Map<String, dynamic>
      ? data['bank_account'] as Map<String, dynamic>
      : {};

  bool get bankTransferAvailable =>
      (data['payment_methods'] as Map<String, dynamic>?)?['bank_transfer'] ==
      true;

  bool get hasPendingRequest =>
      requests.any((request) => request['status'] == 'pending');

  bool get subscriptionActive {
    final endsAt = _subscriptionEndsAt;
    return endsAt != null && endsAt.isAfter(DateTime.now());
  }

  DateTime? get _subscriptionEndsAt =>
      DateTime.tryParse(data['subscription_ends_at']?.toString() ?? '');

  String get _subscriptionEndDateLabel {
    final date = _subscriptionEndsAt;
    if (date == null) return '-';
    return '${date.day.toString().padLeft(2, '0')}/'
        '${date.month.toString().padLeft(2, '0')}/${date.year}';
  }

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    referenceController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      loading = true;
      error = null;
    });
    try {
      final response = await ApiClient.get('/subscription');
      final responseData = response['data'];
      if (responseData is! Map<String, dynamic>) {
        throw const FormatException('Data paket langganan tidak valid.');
      }
      if (!mounted) return;
      setState(() {
        data = responseData;
        selectedPlanId ??= plans.isEmpty
            ? null
            : apiNumber(plans.first['id']).toInt();
        if (!bankTransferAvailable) paymentMethod = 'cash';
        loading = false;
      });
    } catch (loadError) {
      if (!mounted) return;
      setState(() {
        error = loadError.toString();
        loading = false;
      });
    }
  }

  Future<void> _submit() async {
    if (selectedPlanId == null) return;
    final reference = referenceController.text.trim();
    if (paymentMethod == 'bank_transfer' && reference.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Nomor referensi transfer wajib diisi.')),
      );
      return;
    }

    setState(() => submitting = true);
    try {
      await ApiClient.post('/subscription/requests', {
        'plan_id': selectedPlanId,
        'payment_method': paymentMethod,
        if (paymentMethod == 'bank_transfer') 'reference_number': reference,
      });
      referenceController.clear();
      await _load();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Pengajuan terkirim dan menunggu verifikasi admin.'),
        ),
      );
    } catch (submitError) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(submitError.toString())));
    } finally {
      if (mounted) setState(() => submitting = false);
    }
  }

  String _formatPrice(dynamic value) {
    final amount = apiNumber(value).toInt().toString();
    final grouped = amount.replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (_) => '.',
    );
    return 'Rp $grouped';
  }

  String _statusLabel(String? status) => switch (status) {
    'pending' => 'Menunggu verifikasi',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    _ => status ?? 'Status tidak diketahui',
  };

  @override
  Widget build(BuildContext context) {
    if (loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (error != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              OutlinedButton(onPressed: _load, child: const Text('Coba Lagi')),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          const Text(
            'Paket dan Pembayaran',
            style: TextStyle(fontSize: 24, fontWeight: FontWeight.w900),
          ),
          const SizedBox(height: 6),
          Text(
            subscriptionActive
                ? 'Paket ${(data['active_plan'] as Map<String, dynamic>?)?['plan_name'] ?? 'langganan'} aktif hingga $_subscriptionEndDateLabel.'
                : data['subscription_ends_at'] == null
                ? 'Pilih paket dan metode pembayaran untuk mengaktifkan langganan.'
                : 'Masa langganan berakhir pada $_subscriptionEndDateLabel.',
            style: const TextStyle(color: Color(0xFF64748B)),
          ),
          const SizedBox(height: 18),
          if (hasPendingRequest)
            Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: const Color(0xFFFFF7E6),
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFF4D28D)),
              ),
              child: const Text(
                'Pembayaran sebelumnya masih menunggu verifikasi. Anda dapat mengajukan pembayaran baru setelah admin meninjau pengajuan ini.',
                style: TextStyle(color: Color(0xFF8A5A00), height: 1.4),
              ),
            ),
          const SizedBox(height: 14),
          if (plans.isEmpty)
            const Card(
              child: Padding(
                padding: EdgeInsets.all(18),
                child: Text('Belum ada paket langganan aktif.'),
              ),
            )
          else ...[
            ...plans.map(_buildPlanCard),
            const SizedBox(height: 18),
            _buildPaymentForm(),
          ],
          if (requests.isNotEmpty) ...[
            const SizedBox(height: 24),
            const Text(
              'Riwayat Pengajuan',
              style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            ...requests.map(_buildRequestCard),
          ],
        ],
      ),
    );
  }

  Widget _buildPlanCard(Map<String, dynamic> plan) {
    final planId = apiNumber(plan['id']).toInt();
    final selected = planId == selectedPlanId;
    final period = plan['billing_period'] == 'monthly' ? 'Bulanan' : 'Tahunan';
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(14),
        side: BorderSide(
          color: selected ? const Color(0xFF6245D5) : Colors.transparent,
          width: 1.5,
        ),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: hasPendingRequest
            ? null
            : () => setState(() => selectedPlanId = planId),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      plan['name']?.toString() ?? 'Paket',
                      style: const TextStyle(fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${_formatPrice(plan['price'])} per $period',
                      style: const TextStyle(color: Color(0xFF64748B)),
                    ),
                    if ((plan['description']?.toString().trim().isNotEmpty ??
                        false)) ...[
                      const SizedBox(height: 6),
                      Text(
                        plan['description'].toString(),
                        maxLines: 3,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: Color(0xFF64748B),
                          height: 1.35,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              Icon(
                selected
                    ? Icons.radio_button_checked
                    : Icons.radio_button_unchecked,
                color: selected
                    ? const Color(0xFF6245D5)
                    : const Color(0xFF94A3B8),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPaymentForm() {
    return Card(
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Metode Pembayaran',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
            ),
            Wrap(
              spacing: 8,
              children: [
                ChoiceChip(
                  label: const Text('Tunai'),
                  selected: paymentMethod == 'cash',
                  onSelected: hasPendingRequest
                      ? null
                      : (_) => setState(() => paymentMethod = 'cash'),
                ),
                if (bankTransferAvailable)
                  ChoiceChip(
                    label: const Text('Transfer bank'),
                    selected: paymentMethod == 'bank_transfer',
                    onSelected: hasPendingRequest
                        ? null
                        : (_) =>
                              setState(() => paymentMethod = 'bank_transfer'),
                  ),
              ],
            ),
            if (bankTransferAvailable) ...[
              if (paymentMethod == 'bank_transfer') ...[
                Padding(
                  padding: const EdgeInsets.only(top: 8, bottom: 12),
                  child: Text(
                    'Bank: ${bankAccount['bank_name']}\n'
                    'Nama pemilik: ${bankAccount['account_name']}\n'
                    'Nomor rekening: ${bankAccount['account_number']}',
                    style: const TextStyle(
                      color: Color(0xFF64748B),
                      height: 1.4,
                    ),
                  ),
                ),
                TextField(
                  controller: referenceController,
                  enabled: !hasPendingRequest,
                  decoration: const InputDecoration(
                    labelText: 'Nomor referensi transfer',
                    helperText:
                        'Isi nomor referensi yang tertera pada bukti transfer.',
                    border: OutlineInputBorder(),
                  ),
                ),
              ],
            ] else
              const Padding(
                padding: EdgeInsets.only(bottom: 12),
                child: Text(
                  'Transfer belum tersedia. Admin perlu mengatur rekening pada konfigurasi server.',
                  style: TextStyle(color: Color(0xFF9A6700), fontSize: 12),
                ),
              ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: FilledButton(
                onPressed: submitting || hasPendingRequest ? null : _submit,
                child: submitting
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Text('Ajukan Pembayaran'),
              ),
            ),
            const SizedBox(height: 8),
            const Text(
              'Paket aktif setelah pembayaran diverifikasi oleh admin.',
              style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRequestCard(Map<String, dynamic> request) {
    final status = request['status']?.toString();
    final statusColor = switch (status) {
      'approved' => const Color(0xFF168A66),
      'rejected' => const Color(0xFFC2410C),
      _ => const Color(0xFF9A6700),
    };
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Text(
                    request['plan_name']?.toString() ?? 'Paket langganan',
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  _statusLabel(status),
                  textAlign: TextAlign.end,
                  style: TextStyle(
                    color: statusColor,
                    fontSize: 11,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              _formatPrice(request['amount']),
              style: const TextStyle(
                color: Color(0xFF6245D5),
                fontWeight: FontWeight.w700,
              ),
            ),
            const SizedBox(height: 6),
            Text(
              'Metode: ${request['payment_method'] == 'cash' ? 'Tunai' : 'Transfer bank'}',
              style: const TextStyle(color: Color(0xFF64748B)),
            ),
            if (request['reference_number'] != null) ...[
              const SizedBox(height: 4),
              Text(
                'Referensi: ${request['reference_number']}',
                style: const TextStyle(color: Color(0xFF64748B)),
              ),
            ],
            if (request['review_note'] != null) ...[
              const SizedBox(height: 4),
              Text(
                'Catatan admin: ${request['review_note']}',
                style: const TextStyle(color: Color(0xFF64748B)),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
