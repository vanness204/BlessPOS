import 'package:flutter/material.dart';
import 'package:mobile_desktop/core/api/api_client.dart';
import 'package:mobile_desktop/core/widgets/brand_gradient.dart';

const Color navy = Color(0xFF142D4E);
const Color teal = Color(0xFF0D9488);

class OutletSelectionPage extends StatefulWidget {
  const OutletSelectionPage({super.key});

  @override
  State<OutletSelectionPage> createState() => _OutletSelectionPageState();
}

class _OutletSelectionPageState extends State<OutletSelectionPage> {
  String? selectedOutlet;
  List<Map<String, String>> outlets = [];
  bool loading = true;
  String? loadError;

  @override
  void initState() {
    super.initState();
    _loadOutlets();
  }

  Future<void> _loadOutlets() async {
    try {
      final result = await ApiClient.get('/outlets');
      final rows = result['data'] as List<dynamic>;
      if (!mounted) return;
      setState(() {
        outlets = rows.map((row) {
          final item = row as Map<String, dynamic>;
          return <String, String>{
            'id': item['id'].toString(),
            'tenant_id': (item['tenant_id'] ?? item['id']).toString(),
            'name': item['name']?.toString() ?? '-',
            'address':
                item['address']?.toString() ?? item['city']?.toString() ?? '-',
            'type':
                item['type']?.toString() ??
                item['category']?.toString() ??
                'Outlet',
          };
        }).toList();
        loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        loading = false;
        loadError = error.toString();
      });
    }
  }

  Future<void> continueSelection() async {
    if (selectedOutlet == null) return;

    final outlet = outlets.firstWhere((item) => item['id'] == selectedOutlet);

    await ApiClient.saveSelectedTenant(outlet['tenant_id']!);
    if (!mounted) return;
    Navigator.pop(context, outlet);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: brandCardSurface,
      body: BrandPageBackground(
        child: SafeArea(
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 650),
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const SizedBox(height: 8),
                    const BrandGradientHeader(
                      icon: Icons.storefront_rounded,
                      title: 'Pilih Outlet',
                      subtitle:
                          'Pilih outlet yang ingin digunakan untuk memulai operasional.',
                    ),
                    const SizedBox(height: 28),
                    const Text(
                      'DAFTAR OUTLET',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFFE7FFF3),
                        letterSpacing: 1,
                      ),
                    ),
                    const SizedBox(height: 14),
                    Expanded(
                      child: loading
                          ? const Center(
                              child: CircularProgressIndicator(
                                color: Colors.white,
                              ),
                            )
                          : loadError != null
                          ? Center(
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(
                                    loadError!,
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(color: Colors.white),
                                  ),
                                  const SizedBox(height: 12),
                                  OutlinedButton(
                                    onPressed: () {
                                      setState(() {
                                        loading = true;
                                        loadError = null;
                                      });
                                      _loadOutlets();
                                    },
                                      style: OutlinedButton.styleFrom(
                                        foregroundColor: Colors.white,
                                        side: const BorderSide(
                                          color: Colors.white70,
                                        ),
                                      ),
                                    child: const Text('Coba Lagi'),
                                  ),
                                ],
                              ),
                            )
                          : outlets.isEmpty
                          ? const Center(
                              child: Text(
                                'Belum ada outlet aktif.',
                                style: TextStyle(color: Colors.white),
                              ),
                            )
                          : ListView.separated(
                              itemCount: outlets.length,
                              separatorBuilder: (context, index) =>
                                  const SizedBox(height: 12),
                              itemBuilder: (context, index) {
                                final outlet = outlets[index];
                              final isSelected = selectedOutlet == outlet['id'];

                                return InkWell(
                                  onTap: () {
                                    setState(() {
                                      selectedOutlet = outlet['id'];
                                    });
                                  },
                                  borderRadius: BorderRadius.circular(16),
                                  child: Container(
                                    padding: const EdgeInsets.all(18),
                                    decoration: BoxDecoration(
                                      gradient: isSelected
                                          ? brandGradient
                                          : null,
                                    color: isSelected ? null : brandCardSurface,
                                      borderRadius: BorderRadius.circular(16),
                                      border: Border.all(
                                        color: isSelected
                                          ? Colors.white.withValues(alpha: 0.4)
                                            : Colors.grey.shade200,
                                        width: isSelected ? 2 : 1,
                                      ),
                                      boxShadow: [
                                        BoxShadow(
                                          color: Colors.black.withValues(
                                            alpha: 0.035,
                                          ),
                                          blurRadius: 12,
                                          offset: const Offset(0, 5),
                                        ),
                                      ],
                                    ),
                                    child: Row(
                                      children: [
                                        Container(
                                          width: 48,
                                          height: 48,
                                          decoration: BoxDecoration(
                                            color: isSelected
                                                ? Colors.white.withValues(
                                                    alpha: 0.18,
                                                  )
                                                : const Color(0xFFE6F4F2),
                                            borderRadius: BorderRadius.circular(
                                              12,
                                            ),
                                          ),
                                          child: Icon(
                                            Icons.store_rounded,
                                            color: isSelected
                                                ? Colors.white
                                                : teal,
                                          ),
                                        ),
                                        const SizedBox(width: 14),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment:
                                                CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                outlet['name']!,
                                                style: TextStyle(
                                                  fontWeight: FontWeight.bold,
                                                  fontSize: 16,
                                                  color: isSelected
                                                      ? Colors.white
                                                      : navy,
                                                ),
                                              ),
                                              const SizedBox(height: 5),
                                              Text(
                                                '${outlet['type']} • ${outlet['address']}',
                                                style: TextStyle(
                                                  fontSize: 12,
                                                  color: isSelected
                                                      ? const Color(0xFFE2F4F4)
                                                      : Colors.black54,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                        Icon(
                                          isSelected
                                              ? Icons.check_circle
                                              : Icons.circle_outlined,
                                          color: isSelected
                                              ? Colors.white
                                              : Colors.grey,
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                    ),
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: BrandGradientButton(
                        height: 52,
                        onPressed: selectedOutlet == null
                            ? null
                            : continueSelection,
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              'Lanjutkan',
                              style: TextStyle(
                                color: selectedOutlet == null
                                    ? Colors.blueGrey
                                    : Colors.white,
                                fontSize: 15,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Icon(
                              Icons.arrow_forward_rounded,
                              size: 19,
                              color: selectedOutlet == null
                                  ? Colors.blueGrey
                                  : Colors.white,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
